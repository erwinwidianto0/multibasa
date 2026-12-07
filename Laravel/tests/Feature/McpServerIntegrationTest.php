<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Guide;
use App\Models\McpAuditLog;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class McpServerIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Erwin Super Admin',
            'email' => 'admin@multibasa.test',
            'is_admin' => true,
        ]);
    }

    public function test_admin_can_manage_mcp_settings_and_token_lifecycle_securely(): void
    {
        $customer = User::factory()->create(['is_admin' => false]);

        $this->get('/admin/settings/mcp')->assertRedirect('/login');
        $this->actingAs($customer)->get('/admin/settings/mcp')->assertForbidden();
        $this->actingAs($customer)->post('/admin/settings/mcp/token/generate')->assertForbidden();

        // Admin enables MCP with direct publish and generates a Bearer token
        $this->actingAs($this->admin)
            ->post('/admin/settings/mcp', [
                'enabled' => '1',
                'allow_publish' => '1',
                'allow_update' => '1',
                'auto_translate' => '1',
                'default_user_id' => $this->admin->id,
            ])
            ->assertRedirect('/admin/settings/mcp')
            ->assertSessionHas('status');

        $this->actingAs($this->admin)
            ->post('/admin/settings/mcp/token/generate')
            ->assertRedirect('/admin/settings/mcp')
            ->assertSessionHas('mcp_fresh_token');

        $freshToken = (string) session('mcp_fresh_token');
        $this->assertStringStartsWith('mlbs_mcp_', $freshToken);

        // Plaintext token appears ONCE immediately after generation, along with Antigravity JSON snippet
        $this->actingAs($this->admin)
            ->get('/admin/settings/mcp')
            ->assertOk()
            ->assertSee($freshToken, false)
            ->assertSee('/api/mcp', false)
            ->assertDontSee('"type": "http"', false);

        // Subsequent page loads mask token hash, never expose plaintext token again, and emit private no-store + noindex headers
        $adminView = $this->actingAs($this->admin)
            ->get('/admin/settings/mcp')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertDontSee($freshToken, false)
            ->assertSee(substr($freshToken, 0, 12) . '....', false);

        $adminCacheControl = strtolower((string) $adminView->headers->get('Cache-Control', ''));
        $this->assertStringContainsString('no-store', $adminCacheControl);
        $this->assertStringContainsString('private', $adminCacheControl);

        // /robots.txt explicitly blocks crawlers from /api/ and /admin/
        $robotsContent = (string) $this->get('/robots.txt')->assertOk()->getContent();
        $this->assertStringContainsString('Disallow: /api/', $robotsContent);
        $this->assertStringContainsString('Disallow: /admin/', $robotsContent);

        // Stored hash differs from plaintext
        $this->assertSame(hash('sha256', $freshToken), SiteSetting::get('mcp_token_hash'));

        // Self-test runs cleanly
        $this->actingAs($this->admin)
            ->post('/admin/settings/mcp/test')
            ->assertRedirect('/admin/settings/mcp')
            ->assertSessionHas('status');

        // Revoking removes hash and invalidates access
        $this->actingAs($this->admin)
            ->post('/admin/settings/mcp/token/revoke')
            ->assertRedirect('/admin/settings/mcp');
        $this->assertSame('', (string) SiteSetting::get('mcp_token_hash', ''));
    }

    public function test_mcp_endpoint_guards_disabled_state_and_bearer_auth(): void
    {
        $this->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
        ])->assertStatus(503);

        SiteSetting::set('mcp_enabled', '1');
        $token = app(\App\Services\Mcp\McpSettingsService::class)->generateToken();

        // Missing or wrong Bearer token returns 401
        $this->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/list',
        ])->assertStatus(401)
            ->assertHeader('WWW-Authenticate', 'Bearer realm="MultiBasa MCP"');

        $this->withHeader('Authorization', 'Bearer mlbs_mcp_invalid_token')
            ->postJson('/api/mcp', [
                'jsonrpc' => '2.0',
                'id' => 1,
                'method' => 'tools/list',
            ])->assertStatus(401);

        // Stateless GET returns 405 Method Not Allowed with Allow: POST per Streamable HTTP spec
        $this->getJson('/api/mcp')
            ->assertStatus(405)
            ->assertHeader('Allow', 'POST')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

        // Valid handshake + notification + ping
        $initResp = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/mcp', [
                'jsonrpc' => '2.0',
                'id' => 1,
                'method' => 'initialize',
                'params' => ['protocolVersion' => '2025-03-26'],
            ]);
        $initResp->assertOk()
            ->assertHeader('Mcp-Session-Id')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertJsonPath('result.protocolVersion', '2025-03-26')
            ->assertJsonPath('result.serverInfo.name', 'multibasa-guides-mcp');

        $apiCacheControl = strtolower((string) $initResp->headers->get('Cache-Control', ''));
        $this->assertStringContainsString('no-store', $apiCacheControl);
        $this->assertStringContainsString('private', $apiCacheControl);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/mcp', [
                'jsonrpc' => '2.0',
                'method' => 'notifications/initialized',
            ])->assertStatus(202);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/mcp', [
                'jsonrpc' => '2.0',
                'id' => 2,
                'method' => 'ping',
            ])->assertOk();
    }

    public function test_antigravity_mcp_tools_create_translate_and_publish_live_guide_to_website(): void
    {
        Guide::ensureBootstrapped();

        SiteSetting::set('mcp_enabled', '1');
        SiteSetting::set('mcp_allow_publish', '1');
        SiteSetting::set('mcp_allow_update', '1');
        SiteSetting::set('mcp_allow_delete', '0');
        $token = app(\App\Services\Mcp\McpSettingsService::class)->generateToken();

        // Simulate missing audit log table to verify automatic schema auto-heal
        Schema::dropIfExists('mcp_audit_logs');
        $this->assertFalse(Schema::hasTable('mcp_audit_logs'));

        $headers = ['Authorization' => 'Bearer ' . $token];

        // 1. Discover categories & preset images
        $catResp = $this->withHeaders($headers)->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 10,
            'method' => 'tools/call',
            'params' => [
                'name' => 'list_guide_categories',
                'arguments' => [],
            ],
        ])->assertOk();

        $catJson = json_decode((string) $catResp->json('result.content.0.text'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertNotEmpty($catJson['categories']);
        $firstCatId = (int) $catJson['categories'][0]['id'];

        // 2. Create & publish a guide via MCP (with XSS attempt sanitized & English translation included)
        $createResp = $this->withHeaders($headers)->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 11,
            'method' => 'tools/call',
            'params' => [
                'name' => 'create_guide',
                'arguments' => [
                    'title' => 'Panduan Integrasi ABC MultiBasa via MCP',
                    'slug' => 'panduan-abc-mcp',
                    'guide_category_id' => $firstCatId,
                    'status' => 'published',
                    'image_path' => 'images/guides/guide-byok-ai.svg',
                    'focus_keywords' => 'panduan abc, multibasa mcp',
                    'meta_title' => 'Panduan Integrasi ABC MultiBasa via MCP Lengkap',
                    'meta_description' => 'Pelajari langkah lengkap mengatur panduan ABC di MultiBasa menggunakan agen AI Antigravity MCP dengan aman.',
                    'content_html' => '<h2>Pengenalan Panduan ABC</h2><p>Artikel ini membahas panduan abc secara terstruktur.</p><script>alert("xss")</script>',
                    'translations' => [
                        'en' => [
                            'title' => 'Complete ABC Guide via MultiBasa MCP',
                            'slug' => 'abc-guide-mcp',
                            'excerpt' => 'Step-by-step ABC configuration guide created via Antigravity MCP.',
                            'content_html' => '<h2>Introduction to ABC Guide</h2><p>This guide explains the ABC setup cleanly.</p>',
                            'focus_keywords' => 'abc guide, multibasa mcp',
                        ],
                    ],
                ],
            ],
        ])->assertOk();

        $this->assertFalse((bool) $createResp->json('result.isError'));
        $createdPayload = json_decode((string) $createResp->json('result.content.0.text'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertTrue($createdPayload['ok']);
        $guideId = (int) $createdPayload['guide']['id'];
        $this->assertGreaterThan(0, (int) $createdPayload['guide']['seo_score']);

        //XSS sanitized and table auto-healed
        $guide = Guide::query()->findOrFail($guideId);
        $this->assertStringNotContainsString('<script', (string) $guide->content_html);
        $this->assertTrue(Schema::hasTable('mcp_audit_logs'));
        $this->assertGreaterThan(0, McpAuditLog::query()->where('tool_name', 'create_guide')->count());

        // 3. Immediately live on public website (ID, EN, Docs Index, and XML Sitemap)
        $this->get('/id/panduan/panduan-abc-mcp')
            ->assertOk()
            ->assertSee('Panduan Integrasi ABC MultiBasa via MCP')
            ->assertSee('Pengenalan Panduan ABC');

        $this->get('/docs/abc-guide-mcp')
            ->assertOk()
            ->assertSee('Complete ABC Guide via MultiBasa MCP');

        $this->get('/guide-sitemap.xml')
            ->assertOk()
            ->assertSee('/id/panduan/panduan-abc-mcp', false)
            ->assertSee('/docs/abc-guide-mcp', false);

        // 4. Update guide & save additional translation via MCP tools
        $jaResp = $this->withHeaders($headers)->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 12,
            'method' => 'tools/call',
            'params' => [
                'name' => 'save_guide_translations',
                'arguments' => [
                    'slug' => 'panduan-abc-mcp',
                    'translations' => [
                        'ja' => [
                            'title' => 'MultiBasa MCP ABC ガイド',
                            'slug' => 'abc-guide-mcp-ja',
                            'content_html' => '<h2>はじめに</h2><p>日本語ガイド本文。</p>',
                        ],
                    ],
                ],
            ],
        ])->assertOk()->assertJsonPath('result.isError', false);

        $jaPayload = json_decode((string) $jaResp->json('result.content.0.text'), true, 512, JSON_THROW_ON_ERROR);
        $jaUrl = (string) ($jaPayload['guide']['localized_urls']['ja'] ?? '');
        $this->assertNotSame('', $jaUrl);
        $this->get($jaUrl)
            ->assertOk()
            ->assertSee('MultiBasa MCP ABC ガイド');

        // 5. Delete tool is blocked when mcp_allow_delete = 0
        $this->withHeaders($headers)->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 13,
            'method' => 'tools/call',
            'params' => [
                'name' => 'delete_guide',
                'arguments' => ['id' => $guideId],
            ],
        ])->assertOk()->assertJsonPath('result.isError', true);

        // 6. When allow_publish is turned off, new guides from MCP are forced into draft for review
        SiteSetting::set('mcp_allow_publish', '0');
        $draftResp = $this->withHeaders($headers)->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 14,
            'method' => 'tools/call',
            'params' => [
                'name' => 'create_guide',
                'arguments' => [
                    'title' => 'Panduan Review Draft Only',
                    'slug' => 'panduan-review-draft',
                    'status' => 'published',
                    'content_html' => '<h2>Draft Review</h2><p>Konten ditahan sebagai draft.</p>',
                ],
            ],
        ])->assertOk();

        $draftPayload = json_decode((string) $draftResp->json('result.content.0.text'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(Guide::STATUS_DRAFT, $draftPayload['guide']['status']);
        $this->assertNotEmpty($draftPayload['policy_note']);
        $this->get('/id/panduan/panduan-review-draft')->assertNotFound();

        // 7. Create category, update published guide (creates 301 redirect), toggle status, and soft-delete when enabled
        SiteSetting::set('mcp_allow_publish', '1');
        SiteSetting::set('mcp_allow_delete', '1');

        $this->withHeaders($headers)->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 15,
            'method' => 'tools/call',
            'params' => [
                'name' => 'create_guide_category',
                'arguments' => [
                    'name' => 'Otomasi Antigravity',
                    'color' => 'violet',
                ],
            ],
        ])->assertOk()->assertJsonPath('result.isError', false);

        $this->withHeaders($headers)->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 16,
            'method' => 'tools/call',
            'params' => [
                'name' => 'update_guide',
                'arguments' => [
                    'id' => $guideId,
                    'new_slug' => 'panduan-abc-mcp-v2',
                    'title' => 'Panduan Integrasi ABC MultiBasa v2',
                ],
            ],
        ])->assertOk()->assertJsonPath('result.isError', false);

        $this->get('/id/panduan/panduan-abc-mcp')->assertRedirect('/id/panduan/panduan-abc-mcp-v2');

        $this->withHeaders($headers)->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 17,
            'method' => 'tools/call',
            'params' => [
                'name' => 'set_guide_status',
                'arguments' => ['id' => $guideId, 'status' => 'draft'],
            ],
        ])->assertOk()->assertJsonPath('result.isError', false);

        $this->withHeaders($headers)->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 18,
            'method' => 'tools/call',
            'params' => [
                'name' => 'delete_guide',
                'arguments' => ['id' => $guideId],
            ],
        ])->assertOk()->assertJsonPath('result.isError', false);

        $this->assertSoftDeleted('guides', ['id' => $guideId]);
    }
}

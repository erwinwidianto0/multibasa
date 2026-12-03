<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Guide;
use App\Models\GuideTranslation;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\Ai\AiTranslatorService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiTranslatorFeatureTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::query()->where('is_admin', true)->firstOrFail();
    }

    public function test_non_admin_cannot_access_ai_translator_settings_or_auto_translate(): void
    {
        $customer = User::factory()->create(['is_admin' => false]);

        $this->get('/admin/settings/ai-translator')->assertRedirect('/login');
        $this->actingAs($customer)->get('/admin/settings/ai-translator')->assertForbidden();
        $this->actingAs($customer)->post('/admin/settings/ai-translator', [
            'provider' => 'gemini',
            'tone' => 'professional',
        ])->assertForbidden();
        $this->actingAs($customer)->post('/admin/settings/ai-translator/test')->assertForbidden();
        $this->actingAs($customer)->postJson('/admin/guides/auto-translate', [
            'target_locale' => 'en',
            'title' => 'Tes',
        ])->assertForbidden();
    }

    public function test_admin_can_save_encrypted_api_key_mask_clear_and_reject_ssrf(): void
    {
        $rawKey = 'AIzaSyTestSecretKey9876543210';

        // Reject SSRF private IP endpoint
        $this->actingAs($this->admin)
            ->post('/admin/settings/ai-translator', [
                'provider' => 'openai',
                'model' => 'gpt-4o-mini',
                'api_key' => 'sk-test-1234567890',
                'endpoint' => 'https://169.254.169.254/latest/meta-data/',
                'tone' => 'professional',
                'auto_slug' => '1',
            ])
            ->assertSessionHasErrors('endpoint');

        // Reject localhost endpoint
        $this->actingAs($this->admin)
            ->post('/admin/settings/ai-translator', [
                'provider' => 'libretranslate',
                'model' => 'libretranslate',
                'endpoint' => 'http://127.0.0.1:5000/translate',
                'tone' => 'professional',
            ])
            ->assertSessionHasErrors('endpoint');

        // Save valid Gemini config
        $this->actingAs($this->admin)
            ->post('/admin/settings/ai-translator', [
                'provider' => 'gemini',
                'model' => 'gemini-4-hydrogen',
                'api_key' => $rawKey,
                'tone' => 'technical',
                'auto_slug' => '1',
                'glossary' => "MultiBasa\nWordPress\nWooCommerce",
            ])
            ->assertRedirect('/admin/settings/ai-translator')
            ->assertSessionHas('status');

        $storedEnc = (string) SiteSetting::get(AiTranslatorService::SETTING_API_KEY, '');
        $this->assertNotSame('', $storedEnc);
        $this->assertNotSame($rawKey, $storedEnc);
        $this->assertSame($rawKey, Crypt::decryptString($storedEnc));

        // Settings page shows masked key and NEVER exposes raw secret
        $page = $this->actingAs($this->admin)
            ->get('/admin/settings/ai-translator')
            ->assertOk();
        $page->assertDontSee($rawKey);
        $page->assertSee('AIza****************3210');

        // English admin AI settings renders cleanly with zero key leaks
        $enPage = $this->actingAs($this->admin)
            ->get('/en/admin/settings/ai-translator')
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString('admin_ai.', $enPage);
        $this->assertStringNotContainsString($rawKey, $enPage);

        // Saving again with blank api_key preserves existing encrypted key
        $this->actingAs($this->admin)
            ->post('/admin/settings/ai-translator', [
                'provider' => 'gemini',
                'model' => 'gemini-4-argon',
                'api_key' => '',
                'tone' => 'professional',
                'auto_slug' => '1',
            ])
            ->assertRedirect('/admin/settings/ai-translator');

        $this->assertSame($rawKey, Crypt::decryptString((string) SiteSetting::get(AiTranslatorService::SETTING_API_KEY, '')));

        // Clearing API key removes stored secret
        $this->actingAs($this->admin)
            ->post('/admin/settings/ai-translator', [
                'provider' => 'gemini',
                'model' => 'gemini-4-hydrogen',
                'clear_api_key' => '1',
                'tone' => 'professional',
            ])
            ->assertRedirect('/admin/settings/ai-translator');

        $this->assertSame('', (string) SiteSetting::get(AiTranslatorService::SETTING_API_KEY, ''));
    }

    public function test_gemini_interactions_api_v1_test_connection_and_guide_auto_translate_preserve_code_blocks(): void
    {
        $service = app(AiTranslatorService::class);
        $service->saveSettings([
            'provider' => 'gemini',
            'model' => 'gemini-4-hydrogen',
            'api_key' => 'AIzaSyFakeGeminiKey123456',
            'tone' => 'technical',
            'auto_slug' => true,
            'glossary' => "MultiBasa\nWP-CLI",
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/v1/interactions' => function ($request) {
                $this->assertSame('AIzaSyFakeGeminiKey123456', $request->header('x-goog-api-key')[0] ?? '');
                $this->assertSame('2026-05-20', $request->header('Api-Revision')[0] ?? '');
                $body = $request->data();
                $this->assertSame(false, $body['store'] ?? null);
                $this->assertSame('gemini-4-hydrogen', $body['model'] ?? null);
                $this->assertSame('low', $body['generation_config']['thinking_level'] ?? null);
                $this->assertSame('text', $body['response_format']['type'] ?? null);
                $this->assertSame('application/json', $body['response_format']['mime_type'] ?? null);
                $this->assertSame('object', $body['response_format']['schema']['type'] ?? null);

                // Extract input JSON to detect testConnection vs guide translation
                $inputText = (string) ($body['input'] ?? '');
                if (str_contains($inputText, 'koneksi AI MultiBasa berhasil')) {
                    $jsonOut = json_encode(['ping' => 'Hello, MultiBasa AI connection succeeded.'], JSON_UNESCAPED_UNICODE);

                    return Http::response([
                        'id' => 'int_test_steps_123',
                        'steps' => [
                            [
                                'type' => 'model_output',
                                'content' => [
                                    ['type' => 'text', 'text' => $jsonOut],
                                ],
                            ],
                        ],
                    ], 200);
                }

                $jsonOut = json_encode([
                    'title' => 'MultiBasa WP-CLI Setup Guide',
                    'slug_hint' => 'multibasa-wp-cli-setup-guide',
                    'excerpt' => 'Install MultiBasa rapidly using WP-CLI commands.',
                    'content_html' => '<h2 id="install">Installation</h2><p>Run this command:</p>[[MLBS_CODE_0]]<p>Verify with [[MLBS_CODE_1]].</p>',
                    'meta_title' => 'MultiBasa WP-CLI Setup Guide',
                    'meta_description' => 'Step-by-step guide to install MultiBasa via WP-CLI.',
                    'focus_keywords' => 'multibasa, wp-cli',
                    'image_alt' => 'MultiBasa CLI terminal preview',
                    'author_role' => 'Core Plugin Architect',
                ], JSON_UNESCAPED_UNICODE);

                return Http::response([
                    'id' => 'int_test_123',
                    'outputs' => [
                        ['type' => 'text', 'text' => $jsonOut],
                    ],
                ], 200);
            },
        ]);

        // 1. Live Test Connection endpoint
        $this->actingAs($this->admin)
            ->postJson('/admin/settings/ai-translator/test')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('sample', 'Hello, MultiBasa AI connection succeeded.');

        // 2. Guide Auto-Translate endpoint preserves <pre> and <code> verbatim
        $resp = $this->actingAs($this->admin)
            ->postJson('/admin/guides/auto-translate', [
                'target_locale' => 'ja',
                'title' => 'Panduan Setup MultiBasa dengan WP-CLI',
                'slug' => 'panduan-setup-multibasa-wp-cli',
                'excerpt' => 'Pasang MultiBasa dengan cepat melalui WP-CLI.',
                'content_html' => '<h2 id="install">Instalasi</h2><p>Jalankan perintah ini:</p><pre><code>wp plugin activate multibasa --allow-root</code></pre><p>Verifikasi dengan <code>wp mlbs status</code>.</p>',
                'meta_title' => 'Panduan Setup MultiBasa WP-CLI',
                'meta_description' => 'Langkah cepat memasang MultiBasa lewat WP-CLI.',
                'focus_keywords' => 'multibasa, wp-cli',
                'image_alt' => 'Tampilan terminal CLI MultiBasa',
                'author_role' => 'Arsitek Plugin Inti',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('locale', 'ja')
            ->assertJsonPath('translation.slug', 'multibasa-wp-cli-setup-guide');

        $translatedHtml = (string) $resp->json('translation.content_html');
        $this->assertStringContainsString('<pre><code>wp plugin activate multibasa --allow-root</code></pre>', $translatedHtml);
        $this->assertStringContainsString('<code>wp mlbs status</code>', $translatedHtml);
        $this->assertStringNotContainsString('[[MLBS_CODE_', $translatedHtml);
    }

    public function test_deepl_free_key_uses_free_endpoint_and_openai_uses_bearer_auth(): void
    {
        $service = app(AiTranslatorService::class);

        // DeepL Free (:fx suffix)
        $service->saveSettings([
            'provider' => 'deepl',
            'model' => 'deepl-default',
            'api_key' => 'deepl-free-key-123456:fx',
            'tone' => 'professional',
            'auto_slug' => true,
        ]);

        Http::fake([
            'https://api-free.deepl.com/v2/translate' => function ($request) {
                $this->assertSame('DeepL-Auth-Key deepl-free-key-123456:fx', $request->header('Authorization')[0] ?? '');

                return Http::response([
                    'translations' => [
                        ['text' => 'Hello world from MultiBasa'],
                    ],
                ], 200);
            },
            'https://api.openai.com/v1/chat/completions' => function ($request) {
                $this->assertSame('Bearer sk-openai-test-9999', $request->header('Authorization')[0] ?? '');

                return Http::response([
                    'choices' => [
                        [
                            'message' => [
                                'content' => json_encode(['ping' => 'Hello world from MultiBasa']),
                            ],
                        ],
                    ],
                ], 200);
            },
        ]);

        $deeplRes = $service->testConnection();
        $this->assertTrue($deeplRes['ok']);
        $this->assertSame('Hello world from MultiBasa', $deeplRes['sample']);

        // Switch to OpenAI
        $service->saveSettings([
            'provider' => 'openai',
            'model' => 'gpt-4o-mini',
            'api_key' => 'sk-openai-test-9999',
            'tone' => 'professional',
            'auto_slug' => true,
        ]);

        $openaiRes = $service->testConnection();
        $this->assertTrue($openaiRes['ok']);
        $this->assertSame('Hello world from MultiBasa', $openaiRes['sample']);
    }

    public function test_saving_multilingual_guide_translations_persists_all_locales_and_updates_guide_sitemap_and_hreflang(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/guides', [
                'title' => 'Panduan AI Auto-Translate Terbaru',
                'slug' => 'panduan-ai-auto-translate-terbaru',
                'excerpt' => 'Ringkasan panduan AI Auto-Translate multibahasa.',
                'content_html' => '<h2>Ringkasan</h2><p>Konten panduan berbahasa Indonesia lengkap untuk pengujian.</p>',
                'status' => Guide::STATUS_PUBLISHED,
                'submit_action' => 'publish',
                'translations' => [
                    'en' => [
                        'title' => 'Latest AI Auto-Translate Guide',
                        'slug' => 'latest-ai-auto-translate-guide',
                        'excerpt' => 'Summary of multilingual AI Auto-Translate guide.',
                        'content_html' => '<h2>Overview</h2><p>Complete English guide content.</p>',
                    ],
                    'ja' => [
                        'title' => '最新のAI自動翻訳ガイド',
                        'slug' => 'latest-ai-auto-translate-guide-ja',
                        'excerpt' => '多言語AI自動翻訳ガイドの概要。',
                        'content_html' => '<h2>概要</h2><p>日本語ガイドの本文コンテンツです。</p>',
                    ],
                    'ar' => [
                        'title' => 'دليل الترجمة التلقائية بالذكاء الاصطناعي',
                        'slug' => 'latest-ai-auto-translate-guide-ar',
                        'excerpt' => 'ملخص دليل الترجمة التلقائية.',
                        'content_html' => '<h2>نظرة عامة</h2><p>محتوى الدليل باللغة العربية.</p>',
                    ],
                ],
            ])
            ->assertRedirect();

        $guide = Guide::query()->where('slug', 'panduan-ai-auto-translate-terbaru')->firstOrFail();
        $guide->load('translations');

        $this->assertTrue($guide->hasCompleteTranslation('en'));
        $this->assertTrue($guide->hasCompleteTranslation('ja'));
        $this->assertTrue($guide->hasCompleteTranslation('ar'));
        $this->assertFalse($guide->hasCompleteTranslation('ko'));

        // Immediately live in /guide-sitemap.xml with localized slugs & hreflang alternates!
        $sitemap = $this->get('/guide-sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('/panduan/panduan-ai-auto-translate-terbaru', $sitemap);
        $this->assertStringContainsString('/en/docs/latest-ai-auto-translate-guide', $sitemap);
        $this->assertStringContainsString('latest-ai-auto-translate-guide-ja', $sitemap);
        $this->assertStringContainsString('latest-ai-auto-translate-guide-ar', $sitemap);

        // Removing Arabic via explicit delete flag deletes ONLY ar and preserves en & ja
        $this->actingAs($this->admin)
            ->put('/admin/guides/' . $guide->id, [
                'title' => $guide->title,
                'slug' => $guide->slug,
                'excerpt' => $guide->excerpt,
                'content_html' => $guide->content_html,
                'status' => Guide::STATUS_PUBLISHED,
                'submit_action' => 'update',
                'translations' => [
                    'ar' => ['delete' => '1'],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('guide_translations', ['guide_id' => $guide->id, 'locale' => 'en']);
        $this->assertDatabaseHas('guide_translations', ['guide_id' => $guide->id, 'locale' => 'ja']);
        $this->assertDatabaseMissing('guide_translations', ['guide_id' => $guide->id, 'locale' => 'ar']);
    }

    public function test_gemini_auto_retries_on_transient_503_high_demand(): void
    {
        $service = app(AiTranslatorService::class);
        $service->saveSettings([
            'provider' => 'gemini',
            'model' => 'gemini-3.1-flash-lite',
            'api_key' => 'AIzaSyRetryTestKey123456',
            'tone' => 'professional',
            'auto_slug' => true,
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/v1/interactions' => Http::sequence()
                ->push(['error' => ['message' => 'gemini-3.1-flash-lite is currently experiencing high demand']], 503)
                ->push([
                    'id' => 'int_retry_ok',
                    'steps' => [
                        [
                            'type' => 'model_output',
                            'content' => [
                                ['type' => 'text', 'text' => json_encode(['ping' => 'Hello, MultiBasa AI connected after retry.'])],
                            ],
                        ],
                    ],
                ], 200),
        ]);

        $res = $service->testConnection();
        $this->assertTrue($res['ok']);
        $this->assertSame('Hello, MultiBasa AI connected after retry.', $res['sample']);
    }
}

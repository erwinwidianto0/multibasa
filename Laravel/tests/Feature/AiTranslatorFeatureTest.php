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

        // Indonesian admin AI settings (/id/admin/settings/ai-translator) renders cleanly with zero key leaks
        $idPage = $this->actingAs($this->admin)
            ->get('/id/admin/settings/ai-translator')
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString('admin_ai.', $idPage);
        $this->assertStringNotContainsString($rawKey, $idPage);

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
                'target_locale' => 'en',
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
            ->assertJsonPath('locale', 'en')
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
        $this->assertStringContainsString('/id/panduan/panduan-ai-auto-translate-terbaru', $sitemap);
        $this->assertStringContainsString('/docs/latest-ai-auto-translate-guide', $sitemap);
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

    /**
     * Fake Gemini that "translates" by echoing the input JSON with a locale prefix (keeps HTML & tokens intact).
     */
    private function fakeEchoGemini(?callable $mutate = null): void
    {
        Http::fake([
            'https://generativelanguage.googleapis.com/v1/interactions' => function ($request) use ($mutate) {
                $prompt = (string) ($request->data()['input'] ?? '');
                preg_match('/locale code:\s*([a-z]{2})/i', $prompt, $lm);
                $loc = strtolower((string) ($lm[1] ?? 'en'));
                $scriptPrefix = match ($loc) {
                    'ja' => '日本語 ',
                    'ar' => 'العربية ',
                    'zh' => '中文 ',
                    'ko' => '한국어 ',
                    'hi' => 'हिन्दी ',
                    'ru' => 'Русский ',
                    'th' => 'ไทย ',
                    default => '[' . strtoupper($loc) . '] ',
                };
                $json = json_decode(trim((string) substr($prompt, (int) strpos($prompt, 'Input JSON:') + 11)), true) ?: [];
                $out = [];
                foreach ($json as $k => $v) {
                    if ($k === 'slug_hint') {
                        $out[$k] = 'translated-guide-slug';
                    } elseif ($k === 'content_html') {
                        $out[$k] = '<p>' . $scriptPrefix . 'translated</p>' . $v;
                    } else {
                        $out[$k] = $scriptPrefix . $v;
                    }
                }
                if ($mutate) {
                    $out = $mutate($out);
                }

                return Http::response([
                    'steps' => [[
                        'type' => 'model_output',
                        'content' => [['type' => 'text', 'text' => json_encode($out, JSON_UNESCAPED_UNICODE)]],
                    ]],
                ], 200);
            },
        ]);
    }

    private function configureGemini(): void
    {
        app(AiTranslatorService::class)->saveSettings([
            'provider' => 'gemini',
            'model' => 'gemini-4-hydrogen',
            'api_key' => 'AIzaSyChunkTestKey12345',
            'tone' => 'professional',
            'auto_slug' => true,
        ]);
    }

    public function test_long_guides_are_chunked_and_code_blocks_preserved_across_chunks(): void
    {
        $this->configureGemini();
        $this->fakeEchoGemini();

        $paragraph = '<p>' . str_repeat('Kalimat panduan panjang untuk pengujian pemecahan konten. ', 30) . '</p>';
        $html = '<h2 id="intro">Pendahuluan</h2>' . str_repeat($paragraph, 10)
            . '<pre><code>wp plugin install multibasa --activate</code></pre>'
            . str_repeat($paragraph, 10) . '<p>Cek dengan <code>wp mlbs status</code>.</p>';
        $this->assertGreaterThan(AiTranslatorService::CONTENT_CHUNK_CHARS * 2, mb_strlen($html));

        $resp = $this->actingAs($this->admin)
            ->postJson('/admin/guides/auto-translate', [
                'target_locale' => 'ja',
                'title' => 'Panduan Panjang',
                'excerpt' => 'Ringkasan',
                'content_html' => $html,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('translation.title', '日本語 Panduan Panjang')
            ->assertJsonPath('translation.slug', 'translated-guide-slug');

        // 1 metadata request + >= 3 content chunk requests (no single oversized AI call).
        Http::assertSentCount(1 + count(app(AiTranslatorService::class)->splitHtmlIntoChunks(
            app(AiTranslatorService::class)->shieldCodeBlocks($html)[0],
            AiTranslatorService::CONTENT_CHUNK_CHARS
        )));
        $this->assertGreaterThanOrEqual(4, count(Http::recorded()));

        $out = (string) $resp->json('translation.content_html');
        $this->assertStringContainsString('<pre><code>wp plugin install multibasa --activate</code></pre>', $out);
        $this->assertStringContainsString('<code>wp mlbs status</code>', $out);
        $this->assertStringContainsString('Pendahuluan</h2>', $out);
        $this->assertStringNotContainsString('MLBS_CODE', $out);
    }

    public function test_spaced_tokens_are_restored_and_dropped_tokens_trigger_retry(): void
    {
        $this->configureGemini();
        $calls = 0;
        $this->fakeEchoGemini(function (array $out) use (&$calls) {
            $calls++;
            if (isset($out['content_html'])) {
                // 1st attempt drops the placeholder, 2nd attempt returns it with AI-style spacing.
                $out['content_html'] = $calls === 1
                    ? '<p>Jalankan perintah.</p>'
                    : str_replace('[[MLBS_CODE_0]]', '[[ MLBS_CODE_0 ]]', $out['content_html']);
            }

            return $out;
        });

        $resp = $this->actingAs($this->admin)
            ->postJson('/admin/guides/auto-translate', [
                'target_locale' => 'ko',
                'title' => 'Panduan Singkat',
                'content_html' => '<p>Jalankan perintah.</p><pre><code>composer install</code></pre>',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertSame(2, $calls);
        $this->assertStringContainsString('<pre><code>composer install</code></pre>', (string) $resp->json('translation.content_html'));
    }

    public function test_edit_mode_auto_translate_persists_each_language_immediately_into_sitemap(): void
    {
        $this->configureGemini();
        $this->fakeEchoGemini();

        $guide = Guide::query()->create([
            'title' => 'Panduan Persist',
            'slug' => 'panduan-persist',
            'excerpt' => 'Ringkasan persist.',
            'content_html' => '<p>Isi panduan persist.</p>',
            'status' => Guide::STATUS_PUBLISHED,
            'published_at' => now(),
            'author_name' => 'Tim',
        ]);

        // Without persist flag (create mode semantics) nothing is written.
        $this->actingAs($this->admin)
            ->postJson('/admin/guides/auto-translate', [
                'target_locale' => 'de',
                'guide_id' => $guide->id,
                'title' => $guide->title,
                'content_html' => $guide->content_html,
            ])
            ->assertOk()
            ->assertJsonPath('saved', false);
        $this->assertDatabaseMissing('guide_translations', ['guide_id' => $guide->id, 'locale' => 'de']);

        $this->actingAs($this->admin)
            ->postJson('/admin/guides/auto-translate', [
                'target_locale' => 'de',
                'guide_id' => $guide->id,
                'persist' => 1,
                'title' => $guide->title,
                'excerpt' => $guide->excerpt,
                'content_html' => $guide->content_html,
            ])
            ->assertOk()
            ->assertJsonPath('saved', true);

        $row = GuideTranslation::query()->where('guide_id', $guide->id)->where('locale', 'de')->firstOrFail();
        $this->assertSame('[DE] Panduan Persist', $row->title);
        $this->assertSame('translated-guide-slug', $row->slug);
        $this->assertTrue($guide->fresh()->load('translations')->hasCompleteTranslation('de'));
        $this->assertStringContainsString('translated-guide-slug', $this->get('/guide-sitemap.xml')->assertOk()->getContent());
    }

    public function test_auto_translate_validation_and_provider_errors_always_return_json(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/admin/guides/auto-translate', ['target_locale' => 'en', 'title' => 'X'])
            ->assertStatus(422)
            ->assertJsonPath('ok', false);

        $this->configureGemini();
        Http::fake([
            'https://generativelanguage.googleapis.com/v1/interactions' => Http::response(['error' => ['message' => 'API key not valid']], 400),
        ]);

        $this->actingAs($this->admin)
            ->postJson('/admin/guides/auto-translate', ['target_locale' => 'fr', 'title' => 'Judul', 'content_html' => '<p>Isi</p>'])
            ->assertStatus(422)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('locale', 'fr');

        // Non-transient 400 is NOT retried.
        Http::assertSentCount(1);
    }

    private function saveGemini(string $model): void
    {
        app(AiTranslatorService::class)->saveSettings([
            'provider' => 'gemini',
            'model' => $model,
            'api_key' => 'AIzaSyFreeTierKey000111',
            'tone' => 'professional',
            'auto_slug' => true,
        ]);
    }

    private static function pingOk(string $text = 'Hello, MultiBasa AI connection succeeded.'): array
    {
        return ['steps' => [['type' => 'model_output', 'content' => [['type' => 'text', 'text' => json_encode(['ping' => $text])]]]]];
    }

    public function test_free_key_with_paid_only_model_fails_over_to_free_model_and_reports_it(): void
    {
        $this->saveGemini('gemini-4-neon');
        $models = [];
        Http::fake([
            'https://generativelanguage.googleapis.com/v1/interactions' => function ($request) use (&$models) {
                $model = $request->data()['model'];
                $models[] = $model;
                if ($model === 'gemini-4-neon') {
                    return Http::response(['error' => [
                        'code' => 429,
                        'status' => 'RESOURCE_EXHAUSTED',
                        'message' => 'Quota exceeded for metric: generate_content_free_tier_requests, limit: 0, model: gemini-4-neon',
                    ]], 429);
                }

                return Http::response(self::pingOk(), 200);
            },
        ]);

        $res = app(AiTranslatorService::class)->testConnection();
        $this->assertTrue($res['ok']);
        $this->assertTrue($res['fallback_used']);
        $this->assertSame('gemini-4-hydrogen', $res['model']);
        $this->assertSame(['gemini-4-neon', 'gemini-4-hydrogen'], $models);

        // Settings page flash explains the automatic switch.
        $this->actingAs($this->admin)
            ->from('/admin/settings/ai-translator')
            ->post('/admin/settings/ai-translator/test')
            ->assertRedirect('/admin/settings/ai-translator')
            ->assertSessionHas('status', fn ($msg) => str_contains($msg, 'gemini-4-neon') && str_contains($msg, 'gemini-4-hydrogen'));
    }

    public function test_short_google_retry_delay_is_honoured_on_same_model(): void
    {
        $this->saveGemini('gemini-4-hydrogen');
        $models = [];
        $n = 0;
        Http::fake([
            'https://generativelanguage.googleapis.com/v1/interactions' => function ($request) use (&$models, &$n) {
                $models[] = $request->data()['model'];
                if (++$n === 1) {
                    return Http::response(['error' => [
                        'code' => 429, 'status' => 'RESOURCE_EXHAUSTED', 'message' => 'Resource has been exhausted (e.g. check quota).',
                        'details' => [['@type' => 'type.googleapis.com/google.rpc.RetryInfo', 'retryDelay' => '2s']],
                    ]], 429);
                }

                return Http::response(self::pingOk(), 200);
            },
        ]);

        $res = app(AiTranslatorService::class)->testConnection();
        $this->assertTrue($res['ok']);
        $this->assertFalse($res['fallback_used']);
        $this->assertSame(['gemini-4-hydrogen', 'gemini-4-hydrogen'], $models);
    }

    public function test_long_google_retry_delay_switches_model_instead_of_waiting(): void
    {
        $this->saveGemini('gemini-4-hydrogen');
        $models = [];
        Http::fake([
            'https://generativelanguage.googleapis.com/v1/interactions' => function ($request) use (&$models) {
                $model = $request->data()['model'];
                $models[] = $model;
                if ($model === 'gemini-4-hydrogen') {
                    return Http::response(['error' => [
                        'code' => 429, 'status' => 'RESOURCE_EXHAUSTED', 'message' => 'Quota exceeded. Please retry in 45.2s.',
                        'details' => [['@type' => 'type.googleapis.com/google.rpc.RetryInfo', 'retryDelay' => '45s']],
                    ]], 429);
                }

                return Http::response(self::pingOk(), 200);
            },
        ]);

        $res = app(AiTranslatorService::class)->testConnection();
        $this->assertTrue($res['ok']);
        $this->assertSame('gemini-3.8-flash', $res['model']);
        $this->assertSame(['gemini-4-hydrogen', 'gemini-3.8-flash'], $models);
    }

    public function test_free_tier_verification_error_stops_immediately_with_clear_message(): void
    {
        $this->saveGemini('gemini-4-hydrogen');
        Http::fake([
            'https://generativelanguage.googleapis.com/v1/interactions' => Http::response(['error' => [
                'code' => 403, 'status' => 'PERMISSION_DENIED',
                'message' => 'Your project has been denied access. FREE_TIER_VERIFICATION_REQUIRED',
            ]], 403),
        ]);

        $res = app(AiTranslatorService::class)->testConnection();
        $this->assertFalse($res['ok']);
        $this->assertStringContainsString('aistudio.google.com', $res['error']);
        Http::assertSentCount(1);
    }

    public function test_exhausted_free_quota_on_all_models_gives_clear_message_without_request_storm(): void
    {
        $this->saveGemini('gemini-4-hydrogen');
        Http::fake([
            'https://generativelanguage.googleapis.com/v1/interactions' => Http::response(['error' => [
                'code' => 429, 'status' => 'RESOURCE_EXHAUSTED', 'message' => 'Resource has been exhausted (e.g. check quota).',
            ]], 429),
        ]);

        $res = app(AiTranslatorService::class)->testConnection();
        $this->assertFalse($res['ok']);
        $this->assertStringContainsString('HTTP 429', $res['error']);
        // 4 free models x 2 attempts each, and the outer retry loop must NOT multiply this.
        Http::assertSentCount(count(AiTranslatorService::GEMINI_FREE_FALLBACK_CHAIN) * 2);
    }

    public function test_seo_and_translation_quality_guard_rejects_untranslated_or_wrong_script_and_autofills_seo_meta(): void
    {
        $service = app(AiTranslatorService::class);
        $source = [
            'title' => 'Panduan Lengkap SEO WordPress Multibahasa',
            'content_html' => '<p>' . str_repeat('Ini adalah konten panduan berbahasa Indonesia yang cukup panjang untuk diuji oleh validator. ', 3) . '</p>',
        ];

        // 1. Rejects verbatim untranslated title (>= 3 words)
        try {
            $service->assertSeoAndTranslationQuality($source, [
                'title' => 'Panduan Lengkap SEO WordPress Multibahasa',
                'slug' => 'panduan-lengkap-seo',
                'excerpt' => 'Summary',
                'content_html' => '<p>Translated English body.</p>',
            ], 'en');
            $this->fail('Expected untranslated title exception.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('untranslated source title', $e->getMessage());
        }

        // 2. Rejects missing native script for Japanese (ja)
        try {
            $service->assertSeoAndTranslationQuality($source, [
                'title' => 'Complete Multilingual SEO Guide',
                'slug' => 'complete-multilingual-seo-guide',
                'excerpt' => 'English summary',
                'content_html' => '<p>Still written in English instead of Japanese.</p>',
            ], 'ja');
            $this->fail('Expected script validation exception for ja.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('native script', $e->getMessage());
        }

        // 3. Auto-fills missing SEO meta_title, meta_description, image_alt cleanly
        $clean = $service->assertSeoAndTranslationQuality($source, [
            'title' => '多言語SEO完全ガイド',
            'slug' => 'multilingual-seo-complete-guide',
            'excerpt' => 'WordPress多言語サイト向けのSEO実践ガイドです。',
            'content_html' => '<p>日本語の本文コンテンツです。</p>',
            'meta_title' => '',
            'meta_description' => '',
            'image_alt' => '',
        ], 'ja');

        $this->assertSame('多言語SEO完全ガイド', $clean['meta_title']);
        $this->assertSame('WordPress多言語サイト向けのSEO実践ガイドです。', $clean['meta_description']);
        $this->assertSame('多言語SEO完全ガイド', $clean['image_alt']);
    }

    public function test_auto_translate_enforces_serp_length_limits_and_translates_custom_og_tags(): void
    {
        $service = app(AiTranslatorService::class);
        $service->saveSettings([
            'provider' => 'gemini',
            'model' => 'gemini-4-hydrogen',
            'api_key' => 'AIzaSySeoLimitsKey12345',
            'tone' => 'professional',
            'auto_slug' => true,
        ]);

        // 1. Direct guard clamps oversized SERP fields at word boundaries
        $clamped = $service->assertSeoAndTranslationQuality([
            'title' => 'Panduan Lengkap Optimasi SEO WordPress',
            'content_html' => '<p>Konten panduan berbahasa Indonesia.</p>',
        ], [
            'title' => 'Complete WordPress Multilingual SEO Optimization Handbook',
            'slug' => 'complete-wordpress-multilingual-seo-handbook',
            'excerpt' => 'Short summary for readers.',
            'content_html' => '<p>Translated English handbook body.</p>',
            'meta_title' => 'Complete WordPress Multilingual SEO Optimization Architecture Step By Step Playbook For Growing Global Agencies',
            'meta_description' => 'Learn step by step how to configure multilingual URLs, reciprocal hreflang annotations, Open Graph social tags, XML sitemaps, structured JSON-LD schemas, and automated translation caching across every regional market seamlessly.',
            'image_alt' => 'Screenshot of the MultiBasa WordPress multilingual SEO inspector dashboard highlighting meta title, meta description, canonical, and hreflang checks',
        ], 'en');

        $this->assertLessThanOrEqual(65, mb_strlen($clamped['meta_title'], 'UTF-8'));
        $this->assertLessThanOrEqual(160, mb_strlen($clamped['meta_description'], 'UTF-8'));
        $this->assertLessThanOrEqual(125, mb_strlen($clamped['image_alt'], 'UTF-8'));

        Http::fake([
            'https://generativelanguage.googleapis.com/v1/interactions' => function () {
                $jsonOut = json_encode([
                    'title' => 'Complete Multilingual SEO Guide For WordPress',
                    'slug_hint' => 'complete-multilingual-seo-guide-wordpress',
                    'excerpt' => 'Configure hreflang, canonical tags, and sitemaps accurately.',
                    'content_html' => '<p>Follow this multilingual SEO blueprint to rank in every locale.</p>',
                    'meta_title' => 'Complete Multilingual SEO Guide For WordPress Websites And Global WooCommerce Stores 2026',
                    'meta_description' => 'Comprehensive multilingual SEO blueprint explaining reciprocal hreflang tags, localized XML sitemaps, clean UTF-8 slugs, canonical links, Open Graph social metadata, and rich structured snippets for fast WordPress sites.',
                    'focus_keywords' => 'multilingual seo, hreflang, wordpress seo',
                    'image_alt' => 'Detailed screenshot showing MultiBasa Gutenberg SEO sidebar automatically translating meta description, Open Graph tags, and XML sitemap entries',
                    'author_role' => 'SEO Specialist',
                    'og_title' => 'Multilingual SEO Blueprint for WordPress & WooCommerce',
                    'og_description' => 'Translate posts, SEO titles, meta descriptions, and Open Graph tags automatically.',
                ], JSON_UNESCAPED_UNICODE);

                return Http::response([
                    'id' => 'int_seo_test_001',
                    'outputs' => [
                        ['type' => 'text', 'text' => $jsonOut],
                    ],
                ], 200);
            },
        ]);

        // 2. Endpoint translates custom OG tags when supplied and enforces SERP caps
        $withOg = $this->actingAs($this->admin)
            ->postJson('/admin/guides/auto-translate', [
                'target_locale' => 'en',
                'title' => 'Panduan Lengkap SEO Multibahasa WordPress',
                'slug' => 'panduan-lengkap-seo-multibahasa-wordpress',
                'excerpt' => 'Atur hreflang, kanonikal, dan sitemap XML secara akurat.',
                'content_html' => '<p>Ikuti panduan SEO multibahasa ini untuk meningkatkan peringkat global.</p>',
                'meta_title' => 'Panduan SEO WordPress Multibahasa 2026',
                'meta_description' => 'Pelajari pengaturan hreflang dan metadata SEO WordPress multibahasa.',
                'focus_keywords' => 'seo multibahasa, hreflang',
                'image_alt' => 'Tangkapan layar panel SEO MultiBasa',
                'author_role' => 'Spesialis SEO',
                'og_title' => 'Blueprint SEO Multibahasa WordPress',
                'og_description' => 'Terjemahkan artikel, meta deskripsi, dan tag Open Graph secara otomatis.',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('translation.og_title', 'Multilingual SEO Blueprint for WordPress & WooCommerce')
            ->assertJsonPath('translation.og_description', 'Translate posts, SEO titles, meta descriptions, and Open Graph tags automatically.');

        $this->assertLessThanOrEqual(65, mb_strlen((string) $withOg->json('translation.meta_title'), 'UTF-8'));
        $this->assertLessThanOrEqual(160, mb_strlen((string) $withOg->json('translation.meta_description'), 'UTF-8'));
        $this->assertLessThanOrEqual(125, mb_strlen((string) $withOg->json('translation.image_alt'), 'UTF-8'));

        // 3. Endpoint keeps custom og_title / og_description blank when source OG fields are empty
        $this->actingAs($this->admin)
            ->postJson('/admin/guides/auto-translate', [
                'target_locale' => 'en',
                'title' => 'Panduan Lengkap SEO Multibahasa WordPress',
                'excerpt' => 'Ringkasan panduan.',
                'content_html' => '<p>Konten panduan berbahasa Indonesia.</p>',
                'og_title' => '',
                'og_description' => '',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('translation.og_title', '')
            ->assertJsonPath('translation.og_description', '');
    }

    public function test_publishing_guide_with_background_auto_translate_enabled_dispatches_job(): void
    {
        \Illuminate\Support\Facades\Bus::fake();

        $this->actingAs($this->admin)
            ->post('/admin/settings/ai-translator', [
                'provider' => 'gemini',
                'model' => 'gemini-4-hydrogen',
                'api_key' => 'AIzaSyBgQueueKey123456',
                'tone' => 'professional',
                'auto_slug' => '1',
                'auto_bg_enabled' => '1',
            ])
            ->assertRedirect('/admin/settings/ai-translator');

        $this->assertTrue(app(AiTranslatorService::class)->isAutoBackgroundEnabled());

        $this->actingAs($this->admin)
            ->post('/admin/guides', [
                'title' => 'Panduan Terbit Otomatis Latar Belakang',
                'slug' => 'panduan-terbit-otomatis-latar-belakang',
                'excerpt' => 'Ringkasan panduan untuk uji antrean latar belakang.',
                'content_html' => '<p>Konten lengkap berbahasa Indonesia untuk diterjemahkan otomatis.</p>',
                'status' => Guide::STATUS_PUBLISHED,
                'submit_action' => 'publish',
            ])
            ->assertRedirect();

        \Illuminate\Support\Facades\Bus::assertDispatched(\App\Jobs\TranslateMissingGuideLocalesJob::class);

        // Also test the Run Now button in Settings
        $this->actingAs($this->admin)
            ->post('/admin/settings/ai-translator/run-missing')
            ->assertRedirect()
            ->assertSessionHas('status');
    }

    public function test_background_auto_translate_command_translates_missing_locales_and_updates_sitemap(): void
    {
        app(AiTranslatorService::class)->saveSettings([
            'provider' => 'gemini',
            'model' => 'gemini-4-hydrogen',
            'api_key' => 'AIzaSyBgCommandKey12345',
            'tone' => 'professional',
            'auto_slug' => true,
            'auto_bg_enabled' => true,
        ]);

        // Clear all existing translations on a published guide (or create a fresh published guide with 0 translations)
        $guide = Guide::query()->create([
            'title' => 'Panduan Baru Belum Diterjemahkan',
            'slug' => 'panduan-baru-belum-diterjemahkan',
            'excerpt' => 'Ringkasan artikel baru.',
            'content_html' => '<p>Isi panduan berbahasa Indonesia yang akan diterjemahkan di latar belakang.</p>',
            'status' => Guide::STATUS_PUBLISHED,
            'published_at' => now(),
            'author_name' => 'Tim MultiBasa',
        ]);

        $this->fakeEchoGemini();

        $this->artisan('multibasa:auto-translate-guides', [
            '--guide' => $guide->id,
            '--limit' => count(locale_manager()->translationTargetLocales()),
        ])
            ->assertExitCode(0);

        $guide->load('translations');
        foreach (locale_manager()->translationTargetLocales() as $loc) {
            $this->assertTrue($guide->hasCompleteTranslation($loc), "Expected {$loc} to be auto-translated in background");
            $tr = $guide->translation($loc);
            $this->assertNotNull($tr);
            $this->assertNotSame('', trim((string) $tr->meta_title));
            $this->assertNotSame('', trim((string) $tr->meta_description));
        }

        // Verify newly background-translated guide appears in /guide-sitemap.xml
        $sitemap = $this->get('/guide-sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('/id/panduan/panduan-baru-belum-diterjemahkan', $sitemap);
        $this->assertStringContainsString('translated-guide-slug', $sitemap);
    }

    public function test_multi_provider_auto_failover_switches_when_primary_runs_out_of_tokens_or_errors(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/settings/ai-translator', [
                'provider' => 'gemini',
                'model' => 'gemini-4-hydrogen',
                'api_key' => 'AIzaSyPrimaryFailoverKey01',
                'tone' => 'professional',
                'auto_slug' => '1',
                'failover_enabled' => '1',
                'profiles' => [
                    'groq' => [
                        'enabled' => '1',
                        'priority' => '1',
                        'model' => 'llama-3.3-70b-versatile',
                        'api_key' => 'gsk_backup_groq_key_002',
                    ],
                    'openai' => [
                        'enabled' => '1',
                        'priority' => '2',
                        'model' => 'gpt-4o-mini',
                        'api_key' => 'sk-backup-openai-key-003',
                    ],
                ],
            ])
            ->assertRedirect('/admin/settings/ai-translator');

        $cfg = app(AiTranslatorService::class)->getPublicSettings();
        $this->assertTrue($cfg['failover_enabled']);
        $this->assertCount(3, $cfg['failover_chain']);
        $this->assertSame(['gemini', 'groq', 'openai'], array_column($cfg['failover_chain'], 'provider'));

        // Verify raw backup keys are never exposed in HTML
        $html = $this->actingAs($this->admin)->get('/admin/settings/ai-translator')->assertOk()->getContent();
        $this->assertStringNotContainsString('gsk_backup_groq_key_002', $html);
        $this->assertStringNotContainsString('sk-backup-openai-key-003', $html);

        Http::fake([
            // Primary Gemini: 429 quota exhausted across free chain
            'https://generativelanguage.googleapis.com/v1/interactions' => Http::response([
                'error' => ['code' => 429, 'status' => 'RESOURCE_EXHAUSTED', 'message' => 'Quota exhausted'],
            ], 429),
            // Backup #1 Groq: 402/503 error
            'https://api.groq.com/openai/v1/chat/completions' => Http::response([
                'error' => ['message' => 'Token limit reached'],
            ], 402),
            // Backup #2 OpenAI: succeeds!
            'https://api.openai.com/v1/chat/completions' => function ($request) {
                $prompt = (string) ($request->data()['messages'][1]['content'] ?? '');
                if (str_contains($prompt, 'koneksi AI MultiBasa berhasil')) {
                    return Http::response([
                        'choices' => [['message' => ['content' => json_encode(['ping' => 'Failover to OpenAI succeeded!'])]]],
                    ], 200);
                }

                return Http::response([
                    'choices' => [[
                        'message' => [
                            'content' => json_encode([
                                'title' => 'Failover Translation Success',
                                'slug_hint' => 'failover-translation-success',
                                'excerpt' => 'Translated seamlessly via OpenAI backup.',
                                'content_html' => '<p>Translated seamlessly via OpenAI backup provider.</p>',
                                'meta_title' => 'Failover Translation Success',
                                'meta_description' => 'Translated seamlessly via OpenAI backup provider.',
                                'focus_keywords' => 'failover, ai',
                                'image_alt' => 'Failover preview',
                                'author_role' => 'Architect',
                            ]),
                        ],
                    ]],
                ], 200);
            },
        ]);

        // 1. Test Connection automatically fails over Gemini -> Groq -> OpenAI
        $testRes = app(AiTranslatorService::class)->testConnection();
        $this->assertTrue($testRes['ok']);
        $this->assertTrue($testRes['fallback_used']);
        $this->assertSame('openai', $testRes['provider_key']);
        $this->assertSame('gpt-4o-mini', $testRes['model']);
        $this->assertSame('Failover to OpenAI succeeded!', $testRes['sample']);

        // 2. Guide Auto-Translate endpoint also fails over automatically
        $this->actingAs($this->admin)
            ->postJson('/admin/guides/auto-translate', [
                'target_locale' => 'en',
                'title' => 'Panduan Uji Failover Multi Provider',
                'content_html' => '<p>Konten panduan uji failover.</p>',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('provider', 'OpenAI (GPT)')
            ->assertJsonPath('model', 'gpt-4o-mini')
            ->assertJsonPath('translation.title', 'Failover Translation Success');
    }

    public function test_admin_can_auto_translate_guide_category_single_and_all_locales(): void
    {
        $service = app(AiTranslatorService::class);
        $service->saveSettings([
            'provider' => 'openai',
            'model' => 'gpt-4o-mini',
            'api_key' => 'sk-openai-cat-test-1234',
            'tone' => 'professional',
            'auto_slug' => true,
        ]);

        $category = \App\Models\GuideCategory::query()->create([
            'name' => 'Integrasi API & Webhook',
            'slug' => 'integrasi-api-webhook',
            'color' => 'teal',
            'description' => 'Panduan lengkap menghubungkan REST API dan webhook.',
            'sort_order' => 10,
        ]);

        Http::fake([
            'https://api.openai.com/v1/chat/completions' => function ($request) {
                $body = (string) json_encode($request->data(), JSON_UNESCAPED_UNICODE);
                $isJa = str_contains($body, '日本語');
                $payload = $isJa
                    ? [
                        'name' => 'APIとWebhook連携',
                        'slug_hint' => 'api-webhook-integration-ja',
                        'description' => 'REST APIとWebhookの接続ガイド。',
                    ]
                    : [
                        'name' => 'API & Webhook Integration',
                        'slug_hint' => 'api-webhook-integration',
                        'description' => 'Complete guide to connecting REST APIs and webhooks.',
                    ];

                return Http::response([
                    'choices' => [[
                        'message' => [
                            'content' => json_encode($payload),
                        ],
                    ]],
                ], 200);
            },
        ]);

        // 1. Single-locale auto-translate (EN)
        $this->actingAs($this->admin)
            ->postJson('/admin/guides/categories/' . $category->id . '/auto-translate', [
                'target_locale' => 'en',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('translated_count', 1)
            ->assertJsonPath('translated.en.name', 'API & Webhook Integration')
            ->assertJsonPath('translated.en.slug', 'api-webhook-integration');

        $this->assertDatabaseHas('guide_category_translations', [
            'guide_category_id' => $category->id,
            'locale' => 'en',
            'name' => 'API & Webhook Integration',
        ]);

        $totalTargets = count(locale_manager()->translationTargetLocales());

        // 2. All-locales auto-translate (skips already-translated EN, translates remaining target locales)
        $this->actingAs($this->admin)
            ->postJson('/admin/guides/categories/' . $category->id . '/auto-translate', [
                'target_locale' => 'all',
                'force' => false,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('translated_count', $totalTargets - 1)
            ->assertJsonPath('coverage_done', $totalTargets)
            ->assertJsonPath('coverage_total', $totalTargets)
            ->assertJsonPath('translated.ja.name', 'APIとWebhook連携');

        $this->assertDatabaseHas('guide_category_translations', [
            'guide_category_id' => $category->id,
            'locale' => 'ja',
            'name' => 'APIとWebhook連携',
        ]);

        // 3. Categories admin page renders 200 with AI Auto-Translate button and full coverage badge
        $this->actingAs($this->admin)
            ->get('/admin/guides/categories')
            ->assertOk()
            ->assertSee('btnTranslateAllCategories')
            ->assertSee($totalTargets . '/' . $totalTargets);
    }

    public function test_unicode_localized_guide_slugs_are_translated_echo_repaired_and_routable(): void
    {
        // 1. Guide::sanitizeLocalizedSlug preserves non-Latin Unicode scripts and lowercases Latin slugs
        $this->assertSame('クイックスタート-インストール', Guide::sanitizeLocalizedSlug('クイックスタート-インストール', 'ja'));
        $this->assertSame('دليل-التثبيت-السريع', Guide::sanitizeLocalizedSlug('دليل التثبيت السريع', 'ar'));
        $this->assertSame('त्वरित-स्थापना-गाइड', Guide::sanitizeLocalizedSlug('त्वरित स्थापना गाइड', 'hi'));
        $this->assertSame('quickstart-installation', Guide::sanitizeLocalizedSlug('Quickstart Installation!', 'en'));

        $service = app(AiTranslatorService::class);
        $service->saveSettings([
            'provider' => 'openai',
            'model' => 'gpt-4o-mini',
            'api_key' => 'sk-openai-unicode-slug-test',
            'tone' => 'professional',
            'auto_slug' => true,
        ]);

        // 2. When AI echoes the English/source slug verbatim while translating the title,
        //    assertSeoAndTranslationQuality / translateGuidePayload repairs it into the target-language slug.
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => function () {
                return Http::response([
                    'choices' => [[
                        'message' => [
                            'content' => json_encode([
                                'title' => 'クイックスタート インストール',
                                'slug_hint' => 'quickstart-installation',
                                'excerpt' => 'MultiBasaのクイックスタート導入手順。',
                                'content_html' => '<p>MultiBasaのインストール手順を解説します。</p>',
                                'meta_title' => 'クイックスタート インストールガイド',
                                'meta_description' => 'MultiBasaを素早く導入するための日本語ガイド。',
                                'focus_keywords' => 'クイックスタート, インストール',
                                'image_alt' => 'インストール画面のスクリーンショット',
                                'author_role' => 'リードエンジニア',
                                'og_title' => 'クイックスタート インストール',
                                'og_description' => 'MultiBasa導入のクイックガイド。',
                            ], JSON_UNESCAPED_UNICODE),
                        ],
                    ]],
                ], 200);
            },
        ]);

        $autoResp = $this->actingAs($this->admin)
            ->postJson('/admin/guides/auto-translate', [
                'target_locale' => 'ja',
                'title' => 'Quickstart Installation',
                'slug' => 'quickstart-installation',
                'excerpt' => 'Fast quickstart guide for MultiBasa.',
                'content_html' => '<p>Install MultiBasa in minutes.</p>',
                'meta_title' => 'Quickstart Installation Guide',
                'meta_description' => 'Step-by-step quickstart installation tutorial.',
                'focus_keywords' => 'quickstart, installation',
                'image_alt' => 'Installation screenshot',
                'author_role' => 'Lead Engineer',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertSame('クイックスタート-インストール', $autoResp->json('translation.slug'));

        // 3. Stale untranslated English slug copied into Japanese translation is detected by needsSlugTranslation
        $guide = Guide::query()->create([
            'title' => 'Instalasi Cepat MultiBasa',
            'slug' => 'instalasi-cepat-multibasa',
            'excerpt' => 'Panduan instalasi cepat.',
            'content_html' => '<p>Langkah instalasi cepat MultiBasa.</p>',
            'status' => Guide::STATUS_PUBLISHED,
            'published_at' => now(),
            'author_name' => 'Tim MultiBasa',
        ]);

        GuideTranslation::query()->create([
            'guide_id' => $guide->id,
            'locale' => 'en',
            'title' => 'Quickstart Installation',
            'slug' => 'quickstart-installation',
            'excerpt' => 'Quickstart overview.',
            'content_html' => '<p>Quickstart content.</p>',
        ]);

        $jaTranslation = GuideTranslation::query()->create([
            'guide_id' => $guide->id,
            'locale' => 'ja',
            'title' => 'クイックスタート インストール',
            'slug' => 'quickstart-installation',
            'excerpt' => 'クイックスタート概要。',
            'content_html' => '<p>日本語のクイックスタート本文です。</p>',
        ]);

        $guide->load('translations');
        $this->assertTrue(Guide::needsSlugTranslation($guide, 'ja'));

        // Update to genuine Japanese slug -> clean & routable on /ja/ガイド/{slug} + /guide-sitemap.xml
        $jaTranslation->update(['slug' => 'クイックスタート-インストール']);
        $guide->load('translations');
        $this->assertFalse(Guide::needsSlugTranslation($guide, 'ja'));

        $jaUrl = route('ja.docs.show', ['slug' => 'クイックスタート-インストール'], false);
        $this->get($jaUrl)
            ->assertOk()
            ->assertSee('クイックスタート インストール')
            ->assertSee('日本語のクイックスタート本文です。');

        $sitemap = $this->get('/guide-sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString(rawurlencode('クイックスタート-インストール'), $sitemap);
    }

    public function test_admin_guides_index_bulk_auto_translate_translates_posts_slugs_and_seo(): void
    {
        $customer = User::factory()->create(['is_admin' => false]);

        $guide = Guide::query()->create([
            'title' => 'Konfigurasi Lisensi Otomatis',
            'slug' => 'konfigurasi-lisensi-otomatis',
            'excerpt' => 'Panduan lengkap aktivasi lisensi dan SEO otomatis.',
            'content_html' => '<h2>Aktivasi</h2><p>Hubungkan situs WordPress Anda dengan aman.</p>',
            'meta_title' => 'Konfigurasi Lisensi Otomatis MultiBasa',
            'meta_description' => 'Cara mengatur lisensi dan auto-updater Pro di WordPress.',
            'focus_keywords' => 'lisensi multibasa, auto-updater',
            'image_alt' => 'Dashboard lisensi MultiBasa',
            'author_role' => 'Arsitek Sistem',
            'og_title' => 'Setup Lisensi Otomatis',
            'og_description' => 'Aktifkan lisensi MultiBasa Pro dalam hitungan detik.',
            'status' => Guide::STATUS_PUBLISHED,
            'published_at' => now(),
            'author_name' => 'Tim MultiBasa',
        ]);

        // Stale Japanese entry echoing source slug should be flagged in bulk manifest
        GuideTranslation::query()->create([
            'guide_id' => $guide->id,
            'locale' => 'ja',
            'title' => '自動ライセンス設定',
            'slug' => 'konfigurasi-lisensi-otomatis',
            'excerpt' => '設定の概要。',
            'content_html' => '<p>古いスラグの日本語記事。</p>',
        ]);

        // 1. Non-admin guard
        $this->actingAs($customer)
            ->getJson('/admin/guides/auto-translate-manifest')
            ->assertForbidden();
        $this->actingAs($customer)
            ->postJson('/admin/guides/' . $guide->id . '/auto-translate-all', ['target_locale' => 'ja'])
            ->assertForbidden();

        // 2. Admin /admin/guides renders cleanly before AI config, and shows 1-click Bulk Auto Translate button once AI is configured
        $this->actingAs($this->admin)
            ->get('/admin/guides')
            ->assertOk()
            ->assertDontSee('btnTranslateAllGuides');

        $service = app(AiTranslatorService::class);
        $service->saveSettings([
            'provider' => 'openai',
            'model' => 'gpt-4o-mini',
            'api_key' => 'sk-openai-bulk-guides-test',
            'tone' => 'professional',
            'auto_slug' => true,
        ]);

        $this->actingAs($this->admin)
            ->get('/admin/guides')
            ->assertOk()
            ->assertSee('btnTranslateAllGuides')
            ->assertSee('guidesBulkAiPanel');

        // 3. Manifest flags this guide for JA (because slug echoed source) plus missing locales
        $manifestResp = $this->actingAs($this->admin)
            ->getJson('/admin/guides/auto-translate-manifest')
            ->assertOk()
            ->assertJsonPath('ok', true);

        $guides = collect($manifestResp->json('guides'));
        $entry = $guides->firstWhere('id', $guide->id);
        $this->assertNotNull($entry);
        $this->assertContains('ja', $entry['pending_locales']);

        Http::fake([
            'https://api.openai.com/v1/chat/completions' => function ($request) {
                $body = (string) json_encode($request->data(), JSON_UNESCAPED_UNICODE);
                preg_match('/locale code:\s*([a-z]{2})/i', $body, $lm);
                $loc = strtolower((string) ($lm[1] ?? (str_contains($body, '日本語') ? 'ja' : 'en')));
                $scriptMeta = match ($loc) {
                    'ja' => ['prefix' => '日本語 ', 'slug' => '自動ライセンス-設定'],
                    'ar' => ['prefix' => 'العربية ', 'slug' => 'إعداد-الترخيص-التلقائي'],
                    'zh' => ['prefix' => '中文 ', 'slug' => '自动许可证-配置指南'],
                    'ko' => ['prefix' => '한국어 ', 'slug' => '자동-라이선스-설정'],
                    'hi' => ['prefix' => 'हिन्दी ', 'slug' => 'स्वचालित-लाइसेंस-सेटिंग'],
                    'ru' => ['prefix' => 'Русский ', 'slug' => 'авто-настройка-лицензии'],
                    'th' => ['prefix' => 'ไทย ', 'slug' => 'ตั้งค่าไลเซนส์อัตโนมัติ'],
                    default => ['prefix' => '[' . strtoupper($loc) . '] ', 'slug' => 'automatic-license-configuration-' . $loc],
                };
                $payload = $loc === 'ja'
                    ? [
                        'title' => '自動ライセンス設定ガイド',
                        'slug_hint' => '自動ライセンス-設定',
                        'excerpt' => 'ライセンス認証とPro自動更新の手順。',
                        'content_html' => '<h2>有効化</h2><p>WordPressサイトを安全に接続します。</p>',
                        'meta_title' => '自動ライセンス設定 | MultiBasa',
                        'meta_description' => 'WordPressでProライセンスと自動更新を設定する方法。',
                        'focus_keywords' => 'ライセンス, 自動更新',
                        'image_alt' => 'MultiBasaライセンス画面',
                        'author_role' => 'システム設計者',
                        'og_title' => '自動ライセンス設定',
                        'og_description' => '数秒でMultiBasa Proライセンスを有効化。',
                    ]
                    : [
                        'title' => $scriptMeta['prefix'] . 'Automatic License Configuration Guide',
                        'slug_hint' => $scriptMeta['slug'],
                        'excerpt' => $scriptMeta['prefix'] . 'Complete guide for license activation and Pro updates.',
                        'content_html' => '<h2>' . $scriptMeta['prefix'] . 'Activation</h2><p>' . $scriptMeta['prefix'] . 'Connect your WordPress site securely.</p>',
                        'meta_title' => $scriptMeta['prefix'] . 'Automatic License Configuration',
                        'meta_description' => $scriptMeta['prefix'] . 'How to configure license keys and Pro auto-updater.',
                        'focus_keywords' => 'license key, auto-updater',
                        'image_alt' => $scriptMeta['prefix'] . 'MultiBasa license dashboard',
                        'author_role' => $scriptMeta['prefix'] . 'Systems Architect',
                        'og_title' => $scriptMeta['prefix'] . 'Automatic License Setup',
                        'og_description' => $scriptMeta['prefix'] . 'Activate MultiBasa Pro licenses in seconds.',
                    ];

                return Http::response([
                    'choices' => [[
                        'message' => [
                            'content' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                        ],
                    ]],
                ], 200);
            },
        ]);

        // 4. Bulk endpoint translates single locale (JA) repairing slug, content, excerpt, SEO & OG
        $this->actingAs($this->admin)
            ->postJson('/admin/guides/' . $guide->id . '/auto-translate-all', [
                'target_locale' => 'ja',
                'force' => false,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('guide_id', $guide->id)
            ->assertJsonPath('translated_count', 1);

        $this->assertDatabaseHas('guide_translations', [
            'guide_id' => $guide->id,
            'locale' => 'ja',
            'title' => '自動ライセンス設定ガイド',
            'slug' => '自動ライセンス-設定',
            'excerpt' => 'ライセンス認証とPro自動更新の手順。',
            'meta_title' => '自動ライセンス設定 | MultiBasa',
            'meta_description' => 'WordPressでProライセンスと自動更新を設定する方法。',
            'focus_keywords' => 'ライセンス, 自動更新',
            'image_alt' => 'MultiBasaライセンス画面',
            'author_role' => 'システム設計者',
            'og_title' => '自動ライセンス設定',
            'og_description' => '数秒でMultiBasa Proライセンスを有効化。',
        ]);

        // 5. All-locales call finishes remaining missing locales (skipping already-valid JA)
        $totalTargets = count(locale_manager()->translationTargetLocales());
        $allResp = $this->actingAs($this->admin)
            ->postJson('/admin/guides/' . $guide->id . '/auto-translate-all', [
                'target_locale' => 'all',
                'force' => false,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('coverage_done', $totalTargets)
            ->assertJsonPath('coverage_total', $totalTargets);

        $this->assertGreaterThanOrEqual($totalTargets - 1, (int) $allResp->json('translated_count'));
    }
}

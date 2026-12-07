<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Guide;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\Seo\SeoSettingsService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SeoSuiteWaveOneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_nine_seo_submenu_pages_enforce_auth_and_render_200_for_admin(): void
    {
        $routes = [
            'admin.seo',
            'admin.seo.meta',
            'admin.seo.social',
            'admin.seo.scripts',
            'admin.seo.webmaster',
            'admin.seo.schema',
            'admin.seo.sitemap',
            'admin.seo.robots',
            'admin.seo.llms',
        ];

        $user = User::factory()->create(['is_admin' => false]);
        $admin = User::factory()->create(['is_admin' => true]);

        foreach ($routes as $name) {
            $this->get(route($name))->assertRedirect(route('login'));
        }

        foreach ($routes as $name) {
            $this->actingAs($user)->get(route($name))->assertForbidden();
        }

        foreach ($routes as $name) {
            $this->actingAs($admin)->get(route($name))->assertOk();
        }
    }

    public function test_module_toggles_and_export_import_whitelist_work_safely(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->post(route('admin.seo.modules'), [
            'seo_mod_meta' => '1',
            'seo_mod_llms' => '0',
        ])->assertRedirect(route('admin.seo'));

        $this->get('/llms.txt')->assertNotFound();

        $this->actingAs($admin)->post(route('admin.seo.modules'), [
            'seo_mod_meta' => '1',
            'seo_mod_llms' => '1',
            'seo_mod_robots' => '1',
            'seo_mod_sitemap' => '1',
        ])->assertRedirect(route('admin.seo'));

        $this->get('/llms.txt')->assertOk();

        // Import MUST reject non-SEO settings such as smtp_host or free_downloads_total
        $this->actingAs($admin)->post(route('admin.seo.import'), [
            'import_json' => json_encode([
                'settings' => [
                    'meta_title' => 'Imported Title Clean',
                    'smtp_host' => 'evil.example.com',
                    'free_downloads_total' => '99999',
                ],
            ]),
        ])->assertRedirect(route('admin.seo'));

        $this->assertSame('Imported Title Clean', SiteSetting::get('meta_title'));
        $this->assertNull(SiteSetting::get('smtp_host'));
        $this->assertNotSame('99999', (string) SiteSetting::get('free_downloads_total'));
    }

    public function test_per_page_meta_overrides_social_webmaster_schema_and_x_robots_tag(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->post(route('admin.seo.meta.update'), [
            'meta_title' => 'Global Default Title',
            'meta_description' => 'Global default desc',
            'robots_indexing' => 'index, follow',
            'seo_robots_advanced' => 'max-snippet:-1, max-image-preview:large',
            'seo_mod_breadcrumbs' => '1',
            'seo_mod_x_robots_private' => '1',
            'overrides' => [
                'pricing' => [
                    'title' => 'Harga Resmi MultiBasa PRO',
                    'description' => 'Paket lisensi transparan tanpa langganan bulanan.',
                    'robots' => 'index, follow',
                ],
            ],
        ])->assertRedirect(route('admin.seo.meta'));

        $this->actingAs($admin)->post(route('admin.seo.social.update'), [
            'og_image_url' => 'https://multibasa.com/images/social.png',
            'seo_og_site_name' => 'MultiBasa Studio',
            'seo_twitter_card' => 'summary',
            'seo_twitter_site' => '@multibasa',
        ])->assertRedirect(route('admin.seo.social'));

        $this->actingAs($admin)->post(route('admin.seo.webmaster.update'), [
            'seo_verify_google' => 'gsc_token_abc',
            'seo_verify_bing' => 'bing_token_xyz',
            'seo_ga4_measurement_id' => 'G-TEST12345',
            'seo_mod_indexnow' => '1',
            'seo_indexnow_key' => 'Abcd1234Efgh5678',
        ])->assertRedirect(route('admin.seo.webmaster'));

        $pricing = $this->get(lroute('pricing', [], 'id'));
        $pricing->assertOk()
            ->assertSee('<title>Harga Resmi MultiBasa PRO</title>', false)
            ->assertSee('Paket lisensi transparan tanpa langganan bulanan.', false)
            ->assertSee('<meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large">', false)
            ->assertSee('<meta name="google-site-verification" content="gsc_token_abc">', false)
            ->assertSee('<meta name="msvalidate.01" content="bing_token_xyz">', false)
            ->assertSee('<meta name="twitter:card" content="summary">', false)
            ->assertSee('<meta name="twitter:site" content="@multibasa">', false)
            ->assertSee('https://www.googletagmanager.com/gtag/js?id=G-TEST12345', false)
            ->assertSee('"@type":"SoftwareApplication"', false);

        // IndexNow ownership key file route
        $this->get('/Abcd1234Efgh5678.txt')
            ->assertOk()
            ->assertSee('Abcd1234Efgh5678', false);
        $this->get('/WrongKeyValue9999.txt')->assertNotFound();

        // X-Robots-Tag header strictly set on private/auth routes (as guest on /login & as admin on /admin/seo)
        $adminSeo = $this->actingAs($admin)->get(route('admin.seo'));
        $adminSeo->assertOk();
        $this->assertSame('noindex, nofollow', $adminSeo->headers->get('X-Robots-Tag'));

        auth()->logout();
        $login = $this->get(route('login'));
        $login->assertOk();
        $this->assertSame('noindex, nofollow', $login->headers->get('X-Robots-Tag'));
    }

    public function test_schema_kml_and_ssrf_import_guard(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->post(route('admin.seo.schema.update'), [
            'seo_schema_type' => 'LocalBusiness',
            'seo_schema_name' => 'MultiBasa HQ',
            'seo_local_street' => 'Jl. Sudirman No. 1',
            'seo_local_city' => 'Jakarta',
            'seo_local_country' => 'ID',
            'seo_local_lat' => '-6.2088',
            'seo_local_lng' => '106.8456',
            'seo_mod_local_kml' => '1',
            'seo_schema_searchbox' => '1',
            'seo_schema_software_app' => '1',
        ])->assertRedirect(route('admin.seo.schema'));

        $kml = $this->get(route('seo.locations-kml'));
        $kml->assertOk();
        $this->assertStringContainsString('<coordinates>106.8456,-6.2088,0</coordinates>', $kml->getContent());

        // SSRF check must reject localhost/loopback
        $svc = app(SeoSettingsService::class);
        $ssrf = $svc->importSchemaFromUrl('http://127.0.0.1/admin');
        $this->assertFalse($ssrf['ok']);
    }

    public function test_sitemaps_video_news_rss_robots_and_llms_endpoints(): void
    {
        Guide::ensureBootstrapped();

        $admin = User::factory()->create(['is_admin' => true]);

        Guide::query()->create([
            'title' => 'Panduan Video YouTube Terbaru',
            'slug' => 'panduan-video-youtube-terbaru',
            'excerpt' => 'Video tutorial instalasi cepat.',
            'content_html' => '<p>Lihat video:</p><iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ"></iframe>',
            'status' => Guide::STATUS_PUBLISHED,
            'published_at' => now()->subHour(),
            'read_time' => 2,
        ]);

        // Enable News Sitemap + Video Sitemap
        SiteSetting::set('seo_mod_news_sitemap', '1');
        SiteSetting::set('seo_mod_video_sitemap', '1');

        foreach ([
            route('seo.sitemap-index'),
            route('seo.sitemap-xsl'),
            route('seo.page-sitemap'),
            route('seo.guide-sitemap'),
            route('seo.category-sitemap'),
            route('seo.video-sitemap'),
            route('seo.news-sitemap'),
            route('seo.feed'),
        ] as $url) {
            $resp = $this->get($url);
            $resp->assertOk();
            $this->assertNotFalse(@simplexml_load_string($resp->getContent()), "Invalid XML at {$url}");
        }

        $videoXml = $this->get(route('seo.video-sitemap'))->getContent();
        $this->assertStringContainsString('https://www.youtube.com/embed/dQw4w9WgXcQ', $videoXml);

        $newsXml = $this->get(route('seo.news-sitemap'))->getContent();
        $this->assertStringContainsString('panduan-video-youtube-terbaru', $newsXml);

        // Dynamic robots.txt includes automatic sitemap references
        $robots = $this->get(route('seo.robots-txt'));
        $robots->assertOk();
        $this->assertStringContainsString('Sitemap:', $robots->getContent());
        $this->assertStringContainsString('/llms.txt', $robots->getContent());

        // Dynamic llms.txt & llms-full.txt include published guides and exclude drafts
        $draft = Guide::query()->create([
            'title' => 'Draf Rahasia LLM',
            'slug' => 'draf-rahasia-llm',
            'excerpt' => 'Rahasia',
            'content_html' => '<p>Rahasia internal</p>',
            'status' => Guide::STATUS_DRAFT,
            'read_time' => 1,
        ]);

        $llms = $this->get(lroute('seo.llms-txt', [], 'id'))->assertOk()->getContent();
        $this->assertStringContainsString('# MultiBasa', $llms);
        $this->assertStringContainsString('panduan-video-youtube-terbaru', $llms);
        $this->assertStringNotContainsString($draft->slug, $llms);

        $llmsEn = $this->get(route('seo.llms-txt'))->assertOk()->getContent();
        $this->assertStringContainsString('# MultiBasa', $llmsEn);
        $this->assertStringNotContainsString($draft->slug, $llmsEn);

        $llmsFull = $this->get(route('seo.llms-full-txt'))->assertOk()->getContent();
        $this->assertStringContainsString('Complete Documentation Corpus', $llmsFull);
        $this->assertStringContainsString('panduan-video-youtube-terbaru', $llmsFull);
        $this->assertStringNotContainsString($draft->slug, $llmsFull);

        // IndexNow faked ping
        Http::fake(['https://api.indexnow.org/indexnow' => Http::response('', 200)]);
        SiteSetting::set('seo_mod_indexnow', '1');
        SiteSetting::set('seo_indexnow_key', 'TestKeyIndexNow12345');

        $this->actingAs($admin)->post(route('admin.seo.webmaster.ping'), [
            'mode' => 'all_published',
        ])->assertRedirect(route('admin.seo.webmaster'))
          ->assertSessionHas('status');
    }

    public function test_meta_page_uses_default_only_inputs_and_auto_translates_to_target_locales(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        // UI /admin/seo/meta only shows Default fields + Auto Translate Meta button (no manual *_en duplicates)
        $this->actingAs($admin)->get(route('admin.seo.meta'))
            ->assertOk()
            ->assertSee('id="btnAutoTranslateMeta"', false)
            ->assertDontSee('name="seo_meta_title_en"', false)
            ->assertDontSee('name="seo_meta_description_en"', false)
            ->assertDontSee('name="overrides[pricing][en_title]"', false);

        // Configure Gemini BYOK mock
        app(\App\Services\Ai\AiTranslatorService::class)->saveSettings([
            'provider' => 'gemini',
            'model' => 'gemini-4-hydrogen',
            'api_key' => 'AIzaSyFakeTestKey1234567890',
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'outputs' => [[
                        'type' => 'text',
                        'text' => json_encode([
                            'meta_title' => 'MultiBasa - WordPress AI Plugin',
                            'meta_description' => 'Translate WordPress with your own AI API key.',
                            'meta_keywords' => 'wordpress, translation',
                            'seo_guide_title_template' => '%title% %sep% MultiBasa Docs',
                            'seo_breadcrumb_home_label' => 'Home',
                            'page_pricing_title' => 'MultiBasa Pricing Plans',
                            'page_pricing_description' => 'Transparent plans with zero per-word fees.',
                        ]),
                    ]],
                ], 200)
                ->push([
                    'outputs' => [[
                        'type' => 'text',
                        'text' => json_encode([
                            'meta_title' => 'MultiBasa - WordPress AI翻訳プラグイン',
                            'meta_description' => '独自のAI APIキーでWordPressを翻訳します。',
                            'meta_keywords' => 'WordPress, 多言語',
                            'seo_guide_title_template' => '%title% %sep% MultiBasa ガイド',
                            'seo_breadcrumb_home_label' => 'ホーム',
                            'page_pricing_title' => 'MultiBasa 料金プラン',
                            'page_pricing_description' => '単語ごとの従量課金なしの明確な料金プラン。',
                        ]),
                    ]],
                ], 200),
        ]);

        $payload = [
            'meta_title' => 'MultiBasa - Plugin Terjemahan AI WordPress',
            'meta_description' => 'Terjemahkan WordPress dengan API key AI Anda sendiri.',
            'meta_keywords' => 'wordpress, terjemahan',
            'seo_guide_title_template' => '%title% %sep% Panduan %sitename%',
            'seo_breadcrumb_home_label' => 'Beranda',
            'overrides' => [
                'pricing' => [
                    'title' => 'Harga Resmi MultiBasa',
                    'description' => 'Paket transparan tanpa biaya per kata.',
                ],
            ],
        ];

        $resEn = $this->actingAs($admin)->postJson(route('admin.seo.meta.auto-translate'), $payload + ['target_locale' => 'en']);
        $this->assertSame(200, $resEn->status(), $resEn->content());
        $resEn->assertJsonPath('ok', true);

        $resJa = $this->actingAs($admin)->postJson(route('admin.seo.meta.auto-translate'), $payload + ['target_locale' => 'ja']);
        $this->assertSame(200, $resJa->status(), $resJa->content());
        $resJa->assertJsonPath('ok', true);

        $seo = app(\App\Services\Seo\SeoSettingsService::class);
        $all = $seo->allSettings();
        $enMeta = $seo->resolvePageMeta('pricing', $all, 'en');
        $jaMeta = $seo->resolvePageMeta('pricing', $all, 'ja');

        $this->assertSame('MultiBasa Pricing Plans', $enMeta['title']);
        $this->assertSame('MultiBasa 料金プラン', $jaMeta['title']);
        $this->assertSame('Home', $seo->breadcrumbConfig(null, 'en')['home_label']);
        $this->assertSame('ホーム', $seo->breadcrumbConfig(null, 'ja')['home_label']);
    }
}

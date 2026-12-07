<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\SeoPerformanceReportMail;
use App\Models\Guide;
use App\Models\GuideTranslation;
use App\Models\Seo404Log;
use App\Models\SeoRedirect;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeoSuiteWaveTwoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_wave_two_seo_submenus_enforce_auth_and_render_for_admin(): void
    {
        $routes = [
            'admin.seo.links-images',
            'admin.seo.redirects',
            'admin.seo.bulk-editor',
            'admin.seo.analyzer',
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

    public function test_guide_on_page_seo_scoring_og_overrides_schema_and_content_transformer(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->post(route('admin.seo.links-images.update'), [
            'seo_mod_image_seo' => '1',
            'seo_img_auto_alt' => '1',
            'seo_img_auto_title' => '1',
            'seo_img_lazy' => '1',
            'seo_img_alt_template' => '%title% - %filename%',
            'seo_mod_links' => '1',
            'seo_links_nofollow_external' => '1',
            'seo_links_open_new_tab' => '1',
            'seo_links_nofollow_whitelist' => "multibasa.com\nwordpress.org",
        ])->assertRedirect(route('admin.seo.links-images'));

        $longBody = '<h2>Cara Setup Translate WordPress MultiBasa</h2>'
            .'<p>Panduan lengkap translate wordpress dengan MultiBasa BYOK dan API Gemini secara hemat biaya. '
            .str_repeat('Terjemahkan artikel, WooCommerce, dan Elementor secara otomatis dengan kualitas tinggi. ', 20)
            .'<img src="/images/guides/sample-shot.png">'
            .'<a href="https://external-example.net/promo">Link Luar</a> '
            .'<a href="https://wordpress.org/plugins/">WordPress Org</a> '
            .'<a href="/panduan">Panduan Internal</a></p>';

        $this->actingAs($admin)->post(route('admin.guides.store'), [
            'title' => 'Cara Translate WordPress Cepat',
            'slug' => 'cara-translate-wordpress-cepat',
            'excerpt' => 'Pelajari cara translate wordpress secara otomatis tanpa biaya bulanan memakai plugin MultiBasa.',
            'content_html' => $longBody,
            'status' => Guide::STATUS_PUBLISHED,
            'focus_keywords' => 'translate wordpress, multibasa byok',
            'meta_title' => 'Cara Translate WordPress Hemat Biaya | MultiBasa',
            'meta_description' => 'Tutorial lengkap translate wordpress memakai MultiBasa BYOK untuk halaman, produk WooCommerce, dan Elementor dalam hitungan menit.',
            'seo_robots' => 'noindex, follow',
            'canonical_url' => 'https://multibasa.com/panduan/cara-translate-wordpress-cepat',
            'og_title' => 'Judul OG Khusus Translate WordPress',
            'og_description' => 'Deskripsi OG Khusus Sosial Media MultiBasa.',
            'schema_type' => 'HowTo',
        ])->assertRedirect();

        $guide = Guide::query()->where('slug', 'cara-translate-wordpress-cepat')->firstOrFail();
        $this->assertGreaterThan(60, (int) $guide->seo_score);
        $this->assertSame('HowTo', $guide->schema_type);

        $response = $this->get('/id/panduan/cara-translate-wordpress-cepat');
        $response->assertOk();
        $response->assertSee('content="noindex, follow"', false);
        $response->assertSee('property="og:title" content="Judul OG Khusus Translate WordPress"', false);
        $response->assertSee('property="og:description" content="Deskripsi OG Khusus Sosial Media MultiBasa."', false);
        $response->assertSee('"@type":"HowTo"', false);
        $response->assertSee('alt="Cara Translate WordPress Cepat - sample shot"', false);
        $response->assertSee('loading="lazy"', false);
        $response->assertSee('href="https://external-example.net/promo"', false);
        $response->assertSee('nofollow', false);
    }

    public function test_auto_redirect_on_published_slug_change_and_redirect_types_and_404_monitor(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $guide = Guide::query()->create([
            'title' => 'Panduan Slug Lama',
            'slug' => 'panduan-slug-lama',
            'excerpt' => 'Ringkasan panduan slug lama yang diterbitkan.',
            'content_html' => '<p>Isi panduan awal yang cukup informatif untuk pengujian auto redirect.</p>',
            'status' => Guide::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        // Editing slug of published guide must create 301 redirect automatically
        $this->actingAs($admin)->put(route('admin.guides.update', $guide), [
            'title' => 'Panduan Slug Baru',
            'slug' => 'panduan-slug-baru',
            'excerpt' => 'Ringkasan panduan slug baru setelah diubah.',
            'content_html' => '<p>Isi panduan setelah slug diubah di editor admin.</p>',
            'status' => Guide::STATUS_PUBLISHED,
        ])->assertRedirect();

        $this->get('/id/panduan/panduan-slug-lama')
            ->assertStatus(301)
            ->assertRedirect('/id/panduan/panduan-slug-baru');

        // Anti-loop & protected path guard
        $this->actingAs($admin)->post(route('admin.seo.redirects.store'), [
            'source_path' => '/admin/users',
            'match_type' => SeoRedirect::MATCH_EXACT,
            'destination_url' => '/',
            'status_code' => 301,
        ])->assertSessionHas('error');

        $this->actingAs($admin)->post(route('admin.seo.redirects.store'), [
            'source_path' => '/promo-loop',
            'match_type' => SeoRedirect::MATCH_EXACT,
            'destination_url' => '/promo-loop',
            'status_code' => 301,
        ])->assertSessionHas('error');

        // Regex PRO redirect + 410 Gone
        $this->actingAs($admin)->post(route('admin.seo.redirects.store'), [
            'source_path' => '^/legacy-docs/(.*)$',
            'match_type' => SeoRedirect::MATCH_REGEX,
            'destination_url' => '/panduan/$1',
            'status_code' => 302,
        ])->assertRedirect(route('admin.seo.redirects'));

        $this->actingAs($admin)->post(route('admin.seo.redirects.store'), [
            'source_path' => '/halaman-dihapus',
            'match_type' => SeoRedirect::MATCH_EXACT,
            'status_code' => 410,
        ])->assertRedirect(route('admin.seo.redirects'));

        $this->get('/legacy-docs/panduan-slug-baru')
            ->assertStatus(302)
            ->assertRedirect('/panduan/panduan-slug-baru');

        $this->get('/halaman-dihapus')->assertStatus(410);

        // 404 Monitor captures missing public path and converts in 1 click
        $this->get('/url-tidak-ditemukan-unik')->assertNotFound();
        $log = Seo404Log::query()->where('path', '/url-tidak-ditemukan-unik')->first();
        $this->assertNotNull($log);

        $this->actingAs($admin)->post(route('admin.seo.redirects.404.convert', $log), [
            'destination_url' => '/panduan',
            'status_code' => 301,
        ])->assertRedirect(route('admin.seo.redirects'));

        $this->assertDatabaseMissing('seo_404_logs', ['id' => $log->id]);
        $this->get('/url-tidak-ditemukan-unik')->assertStatus(301)->assertRedirect('/panduan');
    }

    public function test_bulk_seo_editor_and_csv_import_export(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        Guide::ensureBootstrapped();
        $guide = Guide::query()->firstOrFail();

        $this->actingAs($admin)->post(route('admin.seo.bulk-editor.update'), [
            'guides' => [
                [
                    'id' => $guide->id,
                    'focus_keywords' => 'bulk keyword seo, wordpress ai',
                    'meta_title' => 'Judul Bulk SEO Terbaru',
                    'meta_description' => 'Deskripsi meta hasil Bulk SEO Editor PRO dengan panjang ideal di atas 90 karakter untuk pengujian.',
                    'seo_robots' => 'index, follow',
                    'schema_type' => 'FAQPage',
                ],
            ],
        ])->assertRedirect();

        $guide->refresh();
        $this->assertSame('Judul Bulk SEO Terbaru', $guide->meta_title);
        $this->assertSame('FAQPage', $guide->schema_type);

        $exportResponse = $this->actingAs($admin)->get(route('admin.seo.bulk-editor.export'));
        $exportResponse->assertOk();
        $this->assertStringContainsString('Judul Bulk SEO Terbaru', $exportResponse->streamedContent());

        $csvBody = "id,slug,title,meta_title,meta_description,focus_keywords,seo_robots,schema_type,seo_score\n"
            ."{$guide->id},{$guide->slug},\"{$guide->title}\",\"Meta Dari CSV\",,\"csv keyword\",,Article,50\n";
        $csvFile = UploadedFile::fake()->createWithContent('bulk.csv', $csvBody);

        $this->actingAs($admin)->post(route('admin.seo.bulk-editor.import'), [
            'bulk_csv' => $csvFile,
        ])->assertRedirect(route('admin.seo.bulk-editor'));

        $this->assertSame('Meta Dari CSV', $guide->fresh()->meta_title);
        $this->assertSame('Article', $guide->fresh()->schema_type);
    }

    public function test_seo_analyzer_competitor_anti_ssrf_and_email_report_command(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'email' => 'seo-admin@example.com']);

        // SSRF check must reject localhost/private targets
        $this->actingAs($admin)->post(route('admin.seo.analyzer.competitor'), [
            'competitor_url' => 'http://127.0.0.1/admin',
        ])->assertRedirect(route('admin.seo.analyzer'))
            ->assertSessionHas('error');

        Http::fake([
            'https://kompetitor-publik.example/*' => Http::response(
                '<html><head><title>Kompetitor Plugin AI</title><meta name="description" content="Plugin terjemahan kompetitor dengan deskripsi meta cukup panjang untuk memenuhi standar SEO.">'
                .'<link rel="canonical" href="https://kompetitor-publik.example/">'
                .'<script type="application/ld+json">{"@type":"SoftwareApplication"}</script></head>'
                .'<body><h1>Plugin Kompetitor</h1><h2>Fitur Utama</h2><h2>Harga</h2></body></html>',
                200
            ),
        ]);

        // Use public non-reserved IP bypass? Note: analyzer checks gethostbynamel; if DNS fails in offline CI it still proceeds when gethostbynamel returns []
        $this->actingAs($admin)->post(route('admin.seo.analyzer.competitor'), [
            'competitor_url' => 'https://kompetitor-publik.example/fitur',
        ])->assertRedirect(route('admin.seo.analyzer'))
            ->assertSessionHas('competitor_result');

        $this->actingAs($admin)->post(route('admin.seo.analyzer.rebuild'))
            ->assertRedirect(route('admin.seo.analyzer'));

        Seo404Log::query()->create([
            'path' => '/very-old-404',
            'hits' => 2,
            'last_hit_at' => now()->subDays(45),
        ]);

        $this->actingAs($admin)->post(route('admin.seo.analyzer.prune404'))
            ->assertRedirect(route('admin.seo.analyzer'));
        $this->assertDatabaseMissing('seo_404_logs', ['path' => '/very-old-404']);

        Mail::fake();
        SiteSetting::set('seo_report_enabled', '1');
        SiteSetting::set('seo_report_email', 'seo-admin@example.com');

        $this->artisan('multibasa:seo-report')->assertSuccessful();
        Mail::assertSent(SeoPerformanceReportMail::class, static function (SeoPerformanceReportMail $mail): bool {
            return $mail->hasTo('seo-admin@example.com');
        });
    }

    public function test_rank_math_parity_sitemap_xsl_noindex_exclusion_templates_breadcrumbs_og_png_and_recommended_preset(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        // 1. Apply 1-click recommended defaults
        $this->actingAs($admin)->post(route('admin.seo.apply-recommended'))
            ->assertRedirect(route('admin.seo'))
            ->assertSessionHas('status');

        // 2. /sitemap.xml permanently redirects (301) to canonical /sitemap_index.xml (exact Rank Math behavior, zero Set-Cookie)
        $legacySitemapResp = $this->get(route('sitemap'));
        $legacySitemapResp->assertStatus(301)
            ->assertRedirect(route('seo.sitemap-index'))
            ->assertHeader('X-Robots-Tag', 'noindex, follow');
        $this->assertEmpty($legacySitemapResp->headers->getCookies());

        // 2b. Sitemap Index & Page Sitemap: strict raw XML for crawlers/fetchers/GSC/?raw=1, plus Chrome 158+-safe clickable HTML viewer for interactive human browser navigation
        $indexResp = $this->get(route('seo.sitemap-index'));
        $indexResp->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, follow')
            ->assertSee('type="text/css" href="/sitemap.css?v=5"', false)
            ->assertSee('/page-sitemap.xml', false)
            ->assertSee('/guide-sitemap.xml', false);
        $this->assertStringContainsString('application/xml', (string) $indexResp->headers->get('Content-Type'));
        $this->assertEmpty($indexResp->headers->getCookies());

        // Search engine bots & Chrome-based inspection tools MUST ALWAYS get pure XML even if Fetch Metadata headers are sent
        foreach ([
            'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
            'Mozilla/5.0 (Linux; Android 6.0.1; Nexus 5X Build/MMB29P) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36 (compatible; Google-InspectionTool/1.0;)',
            'Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)',
            'curl/8.7.1',
        ] as $botUa) {
            $botResp = $this->withHeaders([
                'User-Agent' => $botUa,
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Sec-Fetch-Dest' => 'document',
                'Sec-Fetch-Mode' => 'navigate',
                'Sec-Fetch-User' => '?1',
            ])->get(route('seo.sitemap-index'));
            $botResp->assertOk()
                ->assertHeader('X-Robots-Tag', 'noindex, follow');
            $this->assertStringContainsString('application/xml', (string) $botResp->headers->get('Content-Type'));
            $this->assertNotFalse(@simplexml_load_string($botResp->getContent()), "Bot {$botUa} must receive pure XML");
        }

        // Human interactive Chrome browser gets Light-Mode-Only HTML table with real clickable <a href> links
        $chromeHeaders = [
            'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
            'Sec-Fetch-Dest' => 'document',
            'Sec-Fetch-Mode' => 'navigate',
            'Sec-Fetch-Site' => 'none',
            'Sec-Fetch-User' => '?1',
        ];
        $humanIndexResp = $this->withHeaders($chromeHeaders)->get(route('seo.sitemap-index'));
        $humanIndexResp->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, follow')
            ->assertSee('color-scheme: light only', false)
            ->assertSee('class="sm-loc">', false)
            ->assertSee('/page-sitemap.xml</a>', false)
            ->assertSee('/guide-sitemap.xml</a>', false)
            ->assertDontSee('Lihat XML Murni', false)
            ->assertDontSee('?raw=1', false);
        $this->assertStringContainsString('text/html', (string) $humanIndexResp->headers->get('Content-Type'));
        $this->assertStringContainsString('no-store', (string) $humanIndexResp->headers->get('Cache-Control'));

        // Clients requesting application/xml directly always receive strict XML
        $xmlAcceptResp = $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',
            'Accept' => 'application/xml,text/xml;q=0.9,*/*;q=0.8',
            'Sec-Fetch-Dest' => 'document',
            'Sec-Fetch-Mode' => 'navigate',
            'Sec-Fetch-User' => '?1',
        ])->get(route('seo.sitemap-index'));
        $xmlAcceptResp->assertOk();
        $this->assertStringContainsString('application/xml', (string) $xmlAcceptResp->headers->get('Content-Type'));
        $this->assertNotFalse(@simplexml_load_string($xmlAcceptResp->getContent()));

        // Human interactive Chrome navigation on sub-sitemaps renders clickable URLs + Back link
        $humanPageResp = $this->withHeaders($chromeHeaders)->get(route('seo.page-sitemap'));
        $humanPageResp->assertOk()
            ->assertSee('/fitur</a>', false)
            ->assertSee('href="/sitemap_index.xml"', false);
        $this->assertStringContainsString('text/html', (string) $humanPageResp->headers->get('Content-Type'));

        $humanGuideResp = $this->withHeaders($chromeHeaders)->get(route('seo.guide-sitemap'));
        $humanGuideResp->assertOk()
            ->assertSee('/panduan/quickstart-instalasi</a>', false)
            ->assertSee('>Images</th>', false);

        // Safari macOS navigation (omits Sec-Fetch-User) also receives interactive clickable view
        $safariResp = $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.2 Safari/605.1.15',
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            'Sec-Fetch-Dest' => 'document',
            'Sec-Fetch-Mode' => 'navigate',
        ])->get(route('seo.sitemap-index'));
        $safariResp->assertOk();
        $this->assertStringContainsString('text/html', (string) $safariResp->headers->get('Content-Type'));
        $this->flushHeaders();

        $cssResp = $this->get(route('seo.sitemap-css'));
        $cssResp->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, follow')
            ->assertSee('@namespace "http://www.sitemaps.org/schemas/sitemap/0.9";', false)
            ->assertSee('color-scheme: light only;', false)
            ->assertSee('/sitemap', false)
            ->assertDontSee('prefers-color-scheme: dark', false);
        $this->assertStringContainsString('text/css', (string) $cssResp->headers->get('Content-Type'));
        $this->assertEmpty($cssResp->headers->getCookies());

        $xslResp = $this->get(route('seo.sitemap-xsl'));
        $xslResp->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, follow')
            ->assertSee('version="1.0"', false)
            ->assertSee('Kembali ke Sitemap Index', false);

        $pageResp = $this->get(route('seo.page-sitemap'));
        $pageResp->assertOk()
            ->assertSee('<lastmod>', false)
            ->assertSee('/</loc>', false)
            ->assertDontSee('<changefreq>', false)
            ->assertDontSee('<priority>', false);

        // 3. Noindex guide excluded from XML sitemap, HTML sitemap, & llms.txt; HowTo guide renders HowToStep JSON-LD + custom title template & breadcrumbs
        $hiddenGuide = Guide::query()->create([
            'title' => 'Panduan Rahasia Noindex',
            'slug' => 'panduan-rahasia-noindex',
            'excerpt' => 'Tidak boleh masuk sitemap atau llms.txt.',
            'content_html' => '<p>Konten noindex.</p>',
            'status' => Guide::STATUS_PUBLISHED,
            'published_at' => now(),
            'seo_robots' => 'noindex, follow',
        ]);

        $guideXml = $this->get(route('seo.guide-sitemap'))->assertOk()->getContent();
        $this->assertStringNotContainsString($hiddenGuide->slug, $guideXml);
        $this->assertStringNotContainsString('<changefreq>', $guideXml);
        $this->assertStringNotContainsString('<priority>', $guideXml);
        $this->assertStringNotContainsString('<image:title>', $guideXml);
        $this->assertStringContainsString('<image:loc>', $guideXml);

        // 3b. Clickable HTML Sitemap (/sitemap EN & /id/sitemap ID) lists indexable pages & guides, excludes noindex, and respects admin toggle
        $htmlSitemap = $this->get(lroute('seo.html-sitemap', [], 'id'));
        $htmlSitemap->assertOk()
            ->assertSee('Peta Situs', false)
            ->assertSee('href="/id/fitur"', false)
            ->assertSee('href="/id/panduan/quickstart-instalasi"', false)
            ->assertDontSee($hiddenGuide->slug, false);

        SiteSetting::set('seo_sitemap_html_enabled', '0');
        $this->get(route('seo.html-sitemap'))->assertNotFound();
        SiteSetting::set('seo_sitemap_html_enabled', '1');

        $llmsTxt = $this->get(lroute('seo.llms-txt', [], 'id'))->assertOk()->getContent();
        $this->assertStringNotContainsString($hiddenGuide->slug, $llmsTxt);
        $this->assertStringContainsString('## Paket & Lisensi', $llmsTxt);

        $llmsTxtEn = $this->get(route('seo.llms-txt'))->assertOk()->getContent();
        $this->assertStringNotContainsString($hiddenGuide->slug, $llmsTxtEn);
        $this->assertStringContainsString('## Plans & Licensing', $llmsTxtEn);

        // 4. Custom Guide Title Template + Breadcrumb customization + HowTo JSON-LD + Real GD OG PNG
        SiteSetting::set('seo_title_separator', '|');
        SiteSetting::set('seo_guide_title_template', '%title% %sep% Docs %sitename%');
        SiteSetting::set('seo_breadcrumb_home_label', 'Utama');
        SiteSetting::set('seo_breadcrumb_separator', '»');
        SiteSetting::set('seo_og_watermark_enabled', '1');
        SiteSetting::set('seo_og_watermark_text', 'MULTIBASA.COM');

        $howToGuide = Guide::query()->create([
            'title' => 'Tutorial Pasang MultiBasa',
            'slug' => 'tutorial-pasang-multibasa',
            'excerpt' => 'Langkah memasang plugin MultiBasa pada WordPress.',
            'content_html' => '<h2>Langkah 1 Unduh Plugin</h2><p>Unduh zip dari portal pelanggan.</p><h2>Langkah 2 Aktifkan</h2><p>Unggah dan klik Activate di WP Admin.</p>',
            'status' => Guide::STATUS_PUBLISHED,
            'published_at' => now(),
            'schema_type' => 'HowTo',
        ]);

        $docResp = $this->get('/id/panduan/tutorial-pasang-multibasa')->assertOk();
        $docResp->assertSee('<title>Tutorial Pasang MultiBasa | Docs MultiBasa</title>', false);
        $docResp->assertSee('>Utama</a>', false);
        $docResp->assertSee('»', false);
        $docResp->assertSee('"@type":"HowToStep"', false);
        $docResp->assertSee('/og-image/tutorial-pasang-multibasa.png', false);

        $pngResp = $this->get(route('seo.og-image', ['slug' => 'tutorial-pasang-multibasa']));
        $pngResp->assertOk()
            ->assertHeader('Content-Type', 'image/png');
        $this->assertStringStartsWith("\x89PNG", $pngResp->getContent());

        // 5. Webmaster verification auto-extracts content="..." from pasted <meta> HTML tag
        $this->actingAs($admin)->post(route('admin.seo.webmaster.update'), [
            'seo_verify_google' => '<meta name="google-site-verification" content="AUTO_EXTRACTED_TOKEN_99" />',
        ])->assertRedirect(route('admin.seo.webmaster'));
        $this->assertSame('AUTO_EXTRACTED_TOKEN_99', SiteSetting::get('seo_verify_google'));

        // 6. Human-friendly Schema Template CRUD
        $this->actingAs($admin)->post(route('admin.seo.schema.template.store'), [
            'template_name' => 'FAQ Harga',
            'template_target' => 'pricing',
            'template_json_ld' => '{"@context":"https://schema.org","@type":"FAQPage","mainEntity":[]}',
        ])->assertRedirect(route('admin.seo.schema'))
            ->assertSessionHas('status');

        $this->actingAs($admin)->post(route('admin.seo.schema.template.toggle', 0))
            ->assertRedirect(route('admin.seo.schema'));

        $this->actingAs($admin)->delete(route('admin.seo.schema.template.delete', 0))
            ->assertRedirect(route('admin.seo.schema'));
        // Verify accidental http:// canonical_base_url on live HTTPS / production upgrades cleanly to https:// in sitemaps, robots.txt, canonical & og:url (preventing GSC 0 URL drop)
        SiteSetting::set('canonical_base_url', 'http://multibasa.com');
        SiteSetting::set('og_image_url', 'http://multibasa.com/images/og-multibasa.png');
        $prodIdx = $this->get('https://multibasa.com/sitemap_index.xml')->assertOk()->getContent();
        $this->assertStringContainsString('<loc>https://multibasa.com/page-sitemap.xml</loc>', $prodIdx);
        $this->assertStringNotContainsString('http://multibasa.com/', $prodIdx);

        $prodRobots = $this->get('https://multibasa.com/robots.txt')->assertOk()->getContent();
        $this->assertStringContainsString('Sitemap: https://multibasa.com/sitemap_index.xml', $prodRobots);

        $prodHome = $this->get('https://multibasa.com/')->assertOk();
        $prodHome->assertSee('<link rel="canonical" href="https://multibasa.com/">', false)
            ->assertSee('<meta property="og:url" content="https://multibasa.com/">', false)
            ->assertSee('<meta property="og:image" content="https://multibasa.com/images/og-multibasa.png">', false);
    }

    public function test_sitemap_guide_media_images_never_emit_prefix_or_404_and_all_sitemap_urls_resolve(): void
    {
        Storage::fake('guide_media');
        SiteSetting::set('seo_sitemap_include_categories', '1');

        $filename = 'guide-01m8bz2bnyjzpkrj4ym99cam2.webp';
        Storage::disk('guide_media')->put($filename, 'fake-webp-binary-content');

        // 1. Uploaded cover image stored with guide_media: prefix resolves cleanly without guide_media: in sitemap & frontend
        $uploadedGuide = Guide::query()->create([
            'title' => 'Panduan Upload Sampul WebP',
            'slug' => 'panduan-upload-sampul-webp',
            'excerpt' => 'Panduan dengan gambar upload custom.',
            'content_html' => '<p>Konten panduan dengan gambar upload.</p>',
            'image_path' => 'guide_media:' . $filename,
            'status' => Guide::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        // 2. Soft-deleted guide with colliding slug in another locale must NOT hijack the live guide
        $trashedGuide = Guide::query()->create([
            'title' => 'Panduan Lama Terhapus',
            'slug' => 'panduan-lama-terhapus',
            'excerpt' => 'Terhapus.',
            'content_html' => '<p>Lama.</p>',
            'status' => Guide::STATUS_PUBLISHED,
            'published_at' => now()->subDays(5),
        ]);
        GuideTranslation::query()->create([
            'guide_id' => $trashedGuide->id,
            'locale' => 'en',
            'title' => 'Legacy Uploaded Cover Guide',
            'slug' => 'webpカバー-アップロード',
            'excerpt' => 'Legacy.',
            'content_html' => '<p>Legacy.</p>',
        ]);
        $trashedGuide->delete();

        GuideTranslation::query()->create([
            'guide_id' => $uploadedGuide->id,
            'locale' => 'ja',
            'title' => 'WebPカバー画像のアップロードガイド',
            'slug' => 'webpカバー-アップロード',
            'excerpt' => 'カスタムカバー画像の設定方法。',
            'content_html' => '<p>アップロード画像の表示確認。</p>',
        ]);

        // 3. Guide referencing a missing uploaded cover falls back safely instead of emitting 404 image:loc
        $missingFileGuide = Guide::query()->create([
            'title' => 'Panduan Sampul Hilang',
            'slug' => 'panduan-sampul-hilang',
            'excerpt' => 'Fallback aman saat berkas hilang.',
            'content_html' => '<p>Isi panduan fallback.</p>',
            'image_path' => 'guide_media:guide-missing-on-disk-9999.webp',
            'status' => Guide::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $this->assertStringContainsString('/images/guides/guide-quickstart.svg', $missingFileGuide->resolveImageUrl());

        $guideXml = $this->get(route('seo.guide-sitemap'))->assertOk()->getContent();
        $this->assertStringNotContainsString('guide_media:', $guideXml);
        $this->assertStringContainsString('/media/guides/' . $filename, $guideXml);
        $this->assertStringNotContainsString('guide-missing-on-disk-9999.webp', $guideXml);

        // 4. Legacy broken URL with guide_media: prefix heals via 301 permanent redirect to clean 200 image
        $this->get('/media/guides/guide_media:' . $filename)
            ->assertStatus(301)
            ->assertRedirect(route('media.guides', ['filename' => $filename]));

        $this->get('/media/guides/' . $filename)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp');

        // 5. Full URL & image sweep across page, guide & category XML sitemaps: zero 404s
        foreach (['seo.page-sitemap', 'seo.guide-sitemap', 'seo.category-sitemap'] as $sitemapRoute) {
            $xml = $this->get(route($sitemapRoute))->assertOk()->getContent();
            preg_match_all('/<(?:image:)?loc>([^<]+)<\/(?:image:)?loc>/', $xml, $matches);
            $urls = array_unique($matches[1] ?? []);
            $this->assertNotEmpty($urls);

            foreach ($urls as $fullUrl) {
                $parsed = parse_url(html_entity_decode($fullUrl, ENT_QUOTES | ENT_XML1, 'UTF-8'));
                $reqUri = ($parsed['path'] ?? '/') . (isset($parsed['query']) ? ('?' . $parsed['query']) : '');

                if (str_starts_with($reqUri, '/images/')) {
                    $this->assertFileExists(public_path(ltrim($parsed['path'], '/')), "Static image missing on disk: {$reqUri}");
                } else {
                    $this->get($reqUri)->assertOk();
                }
            }
        }
    }
}

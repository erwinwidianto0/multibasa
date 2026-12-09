<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Plan::query()->create([
            'slug' => 'personal',
            'name' => 'Personal',
            'tagline' => 'Untuk 1 website bisnis atau blog.',
            'price_idr' => 199000,
            'price_usd' => 1900,
            'billing_cycle' => 'yearly',
            'max_activations' => 1,
            'features' => ['unlimited_languages' => true],
            'is_featured' => false,
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    public function test_all_six_storefront_pages_return_successful_response(): void
    {
        // 1. Home Page (English default at /, Indonesian at /id)
        $this->get(lroute('home', [], 'id'))
            ->assertOk()
            ->assertSee('Plugin WordPress Multibahasa Gratis dengan AI Translation dan SEO', false)
            ->assertSee('Download gratis')
            ->assertSee('id="hero-demo-preview"', false)
            ->assertSee('multibasa-preview.gif', false)
            ->assertSee('multibasa-preview-poster.png', false)
            ->assertDontSee('multibasa-preview.mp4', false)
            ->assertDontSee('multibasa-preview.webm', false)
            ->assertDontSee('youtube.com/embed/5wClgjI6qvo', false)
            ->assertDontSee('hm-video-modal', false)
            ->assertDontSee('multibasa-demo.mp4', false)
            ->assertDontSee('multibasa-demo.webm', false)
            ->assertDontSee('bg-rose-400', false)
            ->assertDontSee('avatar-1.svg', false)
            ->assertDontSee('1. Tombol ganti bahasa');

        // Sitemap Index excludes /video-sitemap.xml when no published guides embed video players,
        // while /video-sitemap.xml itself remains a valid XML endpoint.
        $this->get(route('seo.sitemap-index'))
            ->assertOk()
            ->assertDontSee('/video-sitemap.xml', false);
        $this->get(route('seo.video-sitemap'))
            ->assertOk()
            ->assertSee('<urlset', false)
            ->assertDontSee('<video:video>', false);

        // 2. Features Page (ID at /id/fitur & EN default at /features)
        $this->get(lroute('features', [], 'id'))
            ->assertOk()
            ->assertSee('Bahasa tanpa batas di Free, modul lanjutan di add-on Pro')
            ->assertSee('Bebas pilih AI sendiri &amp; kunci API aman', false)
            ->assertSee('Tata letak Elementor v3/v4, Gutenberg &amp; tema tetap terjaga', false)
            ->assertSee('Terjemahkan katalog WooCommerce HPOS &amp; plugin WordPress populer', false)
            ->assertSee('11 modul fitur MultiBasa: Free Core &amp; Add-on Pro', false)
            ->assertSee('Gratis (Core)')
            ->assertSee('Add-on Pro')
            ->assertSee('Analytics Pengunjung &amp; Realtime Lokal (Tanpa Cookie)', false)
            ->assertSee('Antrean Bulk Latar Belakang &amp; Auto-Translate Saat Publish (Add-on Pro)', false)
            ->assertSee('Pilihan model resmi Google AI Studio terbaru + opsi Model Kustom manual', false)
            ->assertSee('Ekspor &amp; impor terjemahan format JSON, CSV, dan XLIFF 1.2 untuk agensi/CAT tools', false)
            ->assertSee('Live Editor', false)
            ->assertSee('Translated URL Slugs', false)
            ->assertSee('Translate All', false)
            ->assertSee('Akses Tim Penerjemah (RBAC), Site Health &amp; WP-CLI', false)
            ->assertDontSee('Gratis + Pro', false)
            ->assertDontSee('SourceStringExtractor :: token_get_all()', false)
            ->assertDontSee('Zero middleman proxy', false)
            ->assertDontSee('hm-subpage-closing', false);

        $this->get('/features')
            ->assertOk()
            ->assertSee('11 MultiBasa feature modules: Free Core &amp; Pro Add-on', false)
            ->assertSee('Free Core')
            ->assertSee('Pro Add-on')
            ->assertSee('Cookieless Local &amp; Realtime Visitor Analytics', false)
            ->assertSee('Async Background Bulk Queue &amp; Auto-Translate on Publish (Pro Add-on)', false)
            ->assertSee('Live Editor', false)
            ->assertSee('Translated URL Slugs', false)
            ->assertSee('Translate All', false)
            ->assertSee('Translator Team Roles (RBAC), Site Health &amp; WP-CLI', false)
            ->assertDontSee('Free + Pro', false);

        // 3. Pricing Page (ID at /id/harga)
        $this->get(lroute('pricing', [], 'id'))
            ->assertOk()
            ->assertSee('Gratis dengan bahasa tanpa batas, tambah add-on Pro saat butuh modul lanjutan')
            ->assertSee('Personal')
            ->assertSee('Download Gratis')
            ->assertSee('Pilih Personal')
            ->assertSee('https://wordpress.org/plugins/multibasa/', false)
            ->assertSee('https://wordpress.org/support/plugin/multibasa/', false)
            ->assertSee('/id/checkout/personal', false)
            ->assertSee('#komparasi-lengkap')
            ->assertSee('Perbandingan lengkap 24 fitur: Free vs Pro')
            ->assertSee('WooCommerce Multi-Currency &amp; Harga Manual per Bahasa', false)
            ->assertSee('SEO Meta, Slug URL UTF-8 &amp; XML Sitemap', false)
            ->assertSee('Translate All', false)
            ->assertSee('Analytics Pengunjung &amp; Realtime Lokal (Add-on Pro)', false)
            ->assertSee('Peran Tim Penerjemah (RBAC), WordPress Site Health &amp; WP-CLI', false)
            ->assertSee('Hitung sendiri penghematan Anda dibanding plugin sewa bulanan')
            ->assertDontSee('Kedaulatan Data')
            ->assertDontSee('Domain hidup');

        // 4. About Page (ID at /id/tentang & EN at /about)
        $this->get(lroute('about', [], 'id'))
            ->assertOk()
            ->assertSee('Plugin multibahasa WordPress yang bekerja dari server Anda sendiri')
            ->assertSee('Apa kegunaan MultiBasa untuk situs Anda')
            ->assertSee('Keunggulan arsitektur MultiBasa')
            ->assertSee('Cocok untuk berbagai skala situs WordPress')
            ->assertSee('Agency (Unlimited situs · Lifetime + White-Label)')
            ->assertDontSee('25 situs')
            ->assertDontSee('Kenapa kami membuat MultiBasa')
            ->assertDontSee('Jaminan 01')
            ->assertDontSee('avatar-1.svg', false)
            ->assertDontSee('hm-subpage-closing', false);

        $this->get('/about')
            ->assertOk()
            ->assertSee('A WordPress multilingual plugin built to run from your own server')
            ->assertSee('What MultiBasa does on your site')
            ->assertSee('Why its architecture stands out')
            ->assertSee('Built for different WordPress workflows')
            ->assertSee('Agency (Unlimited sites · Lifetime + White-Label)')
            ->assertDontSee('25 sites')
            ->assertDontSee('hm-subpage-closing', false);

        // 5. Docs Page (Archive Index: strictly NO hidden article reader, feedback, TOC, or related-guides DOM)
        $this->get(lroute('docs', [], 'id'))
            ->assertOk()
            ->assertSee('Panduan praktis memasang dan memaksimalkan MultiBasa')
            ->assertSee('Panduan cepat 3 langkah')
            ->assertSee('Cara mendapatkan API key gratis')
            ->assertDontSee('arc-blog-reader', false)
            ->assertDontSee('arc-blog-feedback', false)
            ->assertDontSee('id="related-guides"', false)
            ->assertSee('id="troubleshooting-section"', false)
            ->assertDontSee('hm-subpage-closing', false);

        // 6. Contact Page
        $this->get(lroute('contact', [], 'id'))
            ->assertOk()
            ->assertSee('Ada pertanyaan sebelum memilih paket? Tim kami siap membantu')
            ->assertSee('Portal pelanggan MultiBasa')
            ->assertSee('WhatsApp Resmi MultiBasa')
            ->assertSee('info@multibasa.com')
            ->assertDontSee('github.com', false)
            ->assertDontSee('Repositori GitHub');

        // HTML Sitemap renders actual numeric counters and clean jargon-free page card copy
        $sitemapHtml = $this->get('/id/sitemap')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/\d+\s+Tautan Aktif/', $sitemapHtml);
        $this->assertMatchesRegularExpression('/\d+\s+Halaman Utama/', $sitemapHtml);
        $this->assertMatchesRegularExpression('/\d+\s+Artikel Panduan/', $sitemapHtml);
        $this->assertStringNotContainsString('Fitur &amp; Arsitektur', $sitemapHtml);
        $this->assertStringNotContainsString('Bring-Your-Own-Key', $sitemapHtml);

        // Guide SVG illustrations must be valid XML and free of stale jargon or fake macOS dots
        foreach (glob(public_path('images/guides/*.svg')) ?: [] as $svgFile) {
            $svgRaw = (string) file_get_contents($svgFile);
            $this->assertNotFalse(@simplexml_load_string($svgRaw), "Invalid XML in guide SVG: {$svgFile}");
            $this->assertStringNotContainsStringIgnoringCase('daun teks', $svgRaw, "Stale phrase in {$svgFile}");
            $this->assertStringNotContainsStringIgnoringCase('gemini-2.5-flash', $svgRaw, "Outdated model in {$svgFile}");
            $this->assertStringNotContainsString('#EF4444', $svgRaw, "Fake macOS red dot in {$svgFile}");
        }

        // English Pricing Page (default root /pricing) also renders direct Download & Checkout CTAs cleanly
        $this->get('/pricing')
            ->assertOk()
            ->assertSee('Download Free')
            ->assertSee('https://wordpress.org/plugins/multibasa/', false)
            ->assertSee('Get Personal')
            ->assertSee('/checkout/personal', false)
            ->assertSee('Compare all 24 features')
            ->assertSee('Full 24-feature comparison: Free vs Pro')
            ->assertSee('WooCommerce Multi-Currency &amp; Manual Pricing per Language', false)
            ->assertSee('SEO Meta, UTF-8 URL Slugs &amp; XML Sitemaps', false)
            ->assertSee('Translate All', false)
            ->assertSee('Cookieless Local &amp; Realtime Visitor Analytics (Pro Add-on)', false)
            ->assertSee('Translator Team Roles (RBAC), WordPress Site Health &amp; WP-CLI', false);

        // Landing Page Footer must not promote public GitHub links
        $this->get('/')
            ->assertOk()
            ->assertDontSee('github.com', false)
            ->assertDontSee('GitHub Repository');

        $this->get('/id')
            ->assertOk()
            ->assertDontSee('github.com', false)
            ->assertDontSee('Repositori GitHub');
    }

    public function test_public_copy_has_zero_em_dashes_and_admin_views_have_no_duplicate_flash_alerts(): void
    {
        $publicPrefixes = ['nav.', 'home.', 'about.', 'features.', 'pricing.', 'contact.', 'footer.', 'faq.', 'docs.', 'checkout.', 'order.', 'sitemap.', 'portal.'];

        foreach (config('locales.supported', ['id', 'en']) as $code) {
            $file = $code . '.json';
            $map = json_decode((string) file_get_contents(lang_path($file)), true, 512, JSON_THROW_ON_ERROR);
            foreach ($map as $key => $value) {
                foreach ($publicPrefixes as $prefix) {
                    if (str_starts_with($key, $prefix) && is_string($value)) {
                        $this->assertStringNotContainsString(
                            "\u{2014}",
                            $value,
                            "Em-dash found in {$file} key [{$key}]: {$value}"
                        );
                    }
                }
            }

            // Product tour titles must not duplicate the HTML 01..06 prefix
            for ($i = 1; $i <= 6; $i++) {
                $this->assertDoesNotMatchRegularExpression('/^\d+\./', (string) ($map["home.tour{$i}_title"] ?? ''));
            }
        }

        // Seeded ID & EN guide articles must be free of em-dashes and literal machine-translation phrases
        $this->seed(\Database\Seeders\GuideSeeder::class);
        $this->seed(\Database\Seeders\MultilingualContentSeeder::class);
        $forbiddenPhrases = ['daun teks', 'peta kunci titik', 'perute cerdas', 'split-rail', "\u{2014}"];
        foreach (\App\Models\Guide::query()->with('translations')->get() as $guide) {
            $idBlob = $guide->title . ' ' . $guide->excerpt . ' ' . $guide->content_html;
            foreach ($forbiddenPhrases as $bad) {
                $this->assertStringNotContainsStringIgnoringCase($bad, $idBlob, "Forbidden phrase [{$bad}] in ID guide [{$guide->slug}]");
            }
            foreach ($guide->translations as $tr) {
                $enBlob = $tr->title . ' ' . $tr->excerpt . ' ' . $tr->content_html;
                foreach ($forbiddenPhrases as $bad) {
                    $this->assertStringNotContainsStringIgnoringCase($bad, $enBlob, "Forbidden phrase [{$bad}] in EN guide [{$tr->slug}]");
                }
            }
        }

        // Verify Admin views rely on layouts/admin.blade.php for flash alerts (no duplicate banners)
        $adminViews = [
            resource_path('views/admin/settings/smtp.blade.php'),
            resource_path('views/admin/settings/cache.blade.php'),
            resource_path('views/admin/users/index.blade.php'),
            resource_path('views/admin/users/edit.blade.php'),
            resource_path('views/admin/seo/_layout.blade.php'),
        ];

        foreach ($adminViews as $viewPath) {
            $content = (string) file_get_contents($viewPath);
            $this->assertStringNotContainsString("session('status')", $content, "Duplicate flash alert in {$viewPath}");
        }

        // Verify Order localizedStatusLabel() returns human-friendly Indonesian & English text
        $order = new \App\Models\Order(['status' => \App\Models\Order::STATUS_AWAITING_VERIFICATION]);
        app()->setLocale('id');
        $this->assertSame('Menunggu verifikasi', $order->localizedStatusLabel());
        app()->setLocale('en');
        $this->assertSame('Awaiting verification', $order->localizedStatusLabel());
        app()->setLocale('id');
    }

    public function test_canonical_english_url_aliases_redirect_properly(): void
    {
        $this->get('/fitur')->assertRedirect('/id/fitur')->assertStatus(301);
        $this->get('/harga')->assertRedirect('/id/harga')->assertStatus(301);
        $this->get('/tentang')->assertRedirect('/id/tentang')->assertStatus(301);
        $this->get('/panduan')->assertRedirect('/id/panduan')->assertStatus(301);
        $this->get('/kontak')->assertRedirect('/id/kontak')->assertStatus(301);
        $this->get('/daftar')->assertRedirect('/register')->assertStatus(301);
        $this->get('/masuk')->assertRedirect('/login')->assertStatus(301);
        $this->get('/id/daftar')->assertRedirect('/id/register')->assertStatus(301);
        $this->get('/id/masuk')->assertRedirect('/id/login')->assertStatus(301);
        $this->get('/en/daftar')->assertRedirect('/register')->assertStatus(301);
        $this->get('/en/masuk')->assertRedirect('/login')->assertStatus(301);
        $this->get('/en/features')->assertRedirect('/features')->assertStatus(301);

        // Locked single no-trailing-slash URL convention with HTTP 301 across app middleware & .htaccess
        $kernel = $this->app->make(\Illuminate\Contracts\Http\Kernel::class);
        foreach ([
            '/id/' => 'http://localhost/id',
            '/id///' => 'http://localhost/id',
            '/features/' => 'http://localhost/features',
            '/id/fitur/' => 'http://localhost/id/fitur',
            '/id/?utm_source=audit' => 'http://localhost/id?utm_source=audit',
        ] as $rawUri => $expectedLocation) {
            $resp = $kernel->handle(\Illuminate\Http\Request::create($rawUri, 'GET'));
            $this->assertSame(301, $resp->getStatusCode(), "Expected 301 for {$rawUri}");
            $this->assertSame($expectedLocation, $resp->headers->get('Location'), "Unexpected redirect target for {$rawUri}");
        }

        $rootResp = $kernel->handle(\Illuminate\Http\Request::create('/', 'GET'));
        $this->assertSame(200, $rootResp->getStatusCode());

        $this->get('/')
            ->assertOk()
            ->assertSee('/en/wireless-headphones', false)
            ->assertDontSee('/en/wireless-headphones/', false)
            ->assertDontSee('(/en/,', false);

        $htaccess = (string) file_get_contents(public_path('.htaccess'));
        $this->assertStringContainsString('RewriteRule ^ %1 [L,R=301]', $htaccess);
    }

    public function test_active_route_is_highlighted_in_navigation(): void
    {
        $response = $this->get(route('features'));
        $response->assertOk();
        $this->assertStringContainsString('Features</a>', $response->getContent());

        $idResponse = $this->get(lroute('features', [], 'id'));
        $idResponse->assertOk();
        $this->assertStringContainsString('Fitur</a>', $idResponse->getContent());
    }

    public function test_download_free_redirects_to_official_wordpress_org_listing(): void
    {
        $response = $this->get(route('download.free'));
        $response->assertRedirect('https://wordpress.org/plugins/multibasa/');

        // Even when a Pro release archive exists locally, /download strictly redirects to WordPress.org
        $fakeZipContent = 'PKtestzipcontent';
        \Illuminate\Support\Facades\Storage::disk('releases')->put('multibasa-pro-1.0.0.zip', $fakeZipContent);

        \App\Models\PluginRelease::query()->create([
            'plugin_slug' => 'multibasa-pro',
            'version' => '1.0.0',
            'zip_path' => 'multibasa-pro-1.0.0.zip',
            'sha256' => hash('sha256', $fakeZipContent),
            'requires_wp' => '6.4',
            'tested_up_to' => '6.8',
            'requires_php' => '8.0',
            'changelog_html' => '<p>Release</p>',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $this->get(route('download.free'))
            ->assertRedirect('https://wordpress.org/plugins/multibasa/');

        // Non-HTTPS or empty config falls back safely to the official WordPress.org URL
        config(['services.multibasa.wp_org_url' => 'javascript:alert(1)']);
        $this->get(route('download.free'))
            ->assertRedirect('https://wordpress.org/plugins/multibasa/');
    }

    public function test_single_doc_renders_ssr_content_and_correct_adjacent_guide_navigation(): void
    {
        \App\Models\Guide::ensureBootstrapped();

        $guides = \App\Models\Guide::published()
            ->orderByDesc('is_featured')
            ->orderByRaw('COALESCE(published_at, created_at) DESC')
            ->orderByDesc('id')
            ->get();

        $this->assertGreaterThanOrEqual(3, $guides->count());

        $firstGuide = $guides->first();
        $secondGuide = $guides->get(1);
        $lastGuide = $guides->last();

        // 1. First guide (Indonesian /id/panduan/{slug}): no previous guide, next is second guide, archive & troubleshooting DOM absent
        $resFirst = $this->get(lroute('docs.show', ['slug' => $firstGuide->slug], 'id'));
        $resFirst->assertOk();
        $resFirst->assertSee($firstGuide->title);
        $resFirst->assertSee('Tidak ada panduan sebelumnya');
        $resFirst->assertSee($secondGuide->title);
        $resFirst->assertDontSee('id="troubleshooting-section"', false);
        $resFirst->assertDontSee('class="arc-blog-index"', false);

        // 2. Second guide: previous is first guide, next is third guide
        $resSecond = $this->get(lroute('docs.show', ['slug' => $secondGuide->slug], 'id'));
        $resSecond->assertOk();
        $resSecond->assertSee($secondGuide->title);
        $resSecond->assertSee($firstGuide->title);
        $thirdGuide = $guides->get(2);
        if ($thirdGuide) {
            $resSecond->assertSee($thirdGuide->title);
        }

        // 3. Last guide: previous is second-to-last, no next guide
        $resLast = $this->get(lroute('docs.show', ['slug' => $lastGuide->slug], 'id'));
        $resLast->assertOk();
        $resLast->assertSee($lastGuide->title);
        $resLast->assertSee('Tidak ada panduan berikutnya');
        $secondToLast = $guides->get($guides->count() - 2);
        $resLast->assertSee($secondToLast->title);

        // 4. Single post SEO audit: strictly 1 H1 (article title), SSR reader visible, Open Graph article tags, TechArticle + BreadcrumbList
        $html = $resFirst->getContent();
        $this->assertSame(1, preg_match_all('/<h1\b/i', $html), 'Single post must have strictly one <h1> tag');
        $resFirst->assertSee('<h1 class="arc-blog-reader-title">' . e($firstGuide->title) . '</h1>', false);
        $resFirst->assertSee('<article class="arc-blog-reader has-toc" style="display: grid;"', false);
        $resFirst->assertSee('property="og:type" content="article"', false);
        $resFirst->assertSee('property="og:locale" content="id_ID"', false);
        $resFirst->assertSee('property="article:published_time"', false);
        $resFirst->assertSee('property="article:modified_time"', false);
        $resFirst->assertSee('property="article:author"', false);
        $resFirst->assertSee('property="article:section"', false);
        $resFirst->assertSee('"@type":"TechArticle"', false);
        $resFirst->assertSee('"@type":"ImageObject"', false);
        $resFirst->assertSee('"@type":"BreadcrumbList"', false);
        $resFirst->assertSee('class="arc-blog-breadcrumb"', false);
        $resFirst->assertSee('fetchpriority="high"', false);

        // 5. Auto TOC SSR (Google Jump-to Sitelinks): quickstart-instalasi has 3 H3 headings normalized at depth 0
        $resFirst->assertSee('class="arc-blog-reader has-toc"', false);
        $resFirst->assertSee('id="arc-toc-panel"', false);
        $resFirst->assertSee('aria-label="Daftar Isi"', false);
        $resFirst->assertSee('"@type":"WebPageElement"', false);
        $resFirst->assertSee('#langkah-1-mengunggah-plugin-ke-wordpress', false);
        $resFirst->assertSee('id="langkah-1-mengunggah-plugin-ke-wordpress"', false);
        $resFirst->assertSee('class="arc-toc-cta"', false);
        $resFirst->assertSee('data-feedback-root', false);
        $resFirst->assertSee('id="arcImageLightbox"', false);

        // 5b. Freshness date displays only when updated_at is strictly > 1 day newer than published_at
        $freshGuide = \App\Models\Guide::query()->create([
            'title' => 'Panduan Dengan Tanggal Pembaruan',
            'slug' => 'panduan-tanggal-pembaruan',
            'excerpt' => 'Ringkasan pembaruan.',
            'content_html' => '<p>Konten diperbarui.</p>',
            'status' => \App\Models\Guide::STATUS_PUBLISHED,
            'read_time' => 2,
            'published_at' => now()->subDays(10),
        ]);
        $freshGuide->forceFill(['updated_at' => now()->subDays(1)])->saveQuietly();
        $this->get(lroute('docs.show', ['slug' => $freshGuide->slug], 'id'))
            ->assertOk()
            ->assertSee('Diperbarui ' . $freshGuide->formattedUpdatedDate('id'));

        // 6. Auto-Hide TOC when article has 0 headings
        $noTocGuide = \App\Models\Guide::query()->create([
            'title' => 'Panduan Ringkas Tanpa Heading',
            'slug' => 'panduan-ringkas-tanpa-heading',
            'excerpt' => 'Ringkasan singkat.',
            'content_html' => '<p>Paragraf tunggal tanpa subjudul sama sekali.</p>',
            'status' => \App\Models\Guide::STATUS_PUBLISHED,
            'read_time' => 1,
        ]);
        $resNoToc = $this->get(lroute('docs.show', ['slug' => $noTocGuide->slug], 'id'));
        $resNoToc->assertOk();
        $resNoToc->assertDontSee('class="arc-blog-reader has-toc"', false);
        $resNoToc->assertDontSee('class="arc-blog-toc"', false);
        $resNoToc->assertDontSee('"@type":"WebPageElement"', false);
    }

    public function test_sitemap_xml_returns_valid_xml_with_published_guides_and_excludes_drafts(): void
    {
        \App\Models\Guide::ensureBootstrapped();

        $draft = \App\Models\Guide::query()->create([
            'title' => 'Panduan Draf Rahasia Sitemap',
            'slug' => 'panduan-draf-rahasia-sitemap',
            'excerpt' => 'Tidak boleh muncul di sitemap.',
            'content_html' => '<p>Konten draf.</p>',
            'status' => \App\Models\Guide::STATUS_DRAFT,
            'read_time' => 1,
        ]);

        // Exact Rank Math behavior: /sitemap.xml permanently redirects (301) to /sitemap_index.xml
        $redirectResponse = $this->get(route('sitemap'));
        $redirectResponse->assertStatus(301)
            ->assertRedirect(route('seo.sitemap-index'))
            ->assertHeader('X-Robots-Tag', 'noindex, follow');

        // Sub-sitemaps are strict valid XML containing published pages/guides and excluding drafts
        $pageResp = $this->get(route('seo.page-sitemap'))->assertOk();
        $this->assertStringContainsString('application/xml', (string) $pageResp->headers->get('content-type'));
        $this->assertNotFalse(@simplexml_load_string($pageResp->getContent()), 'Page sitemap must be valid XML');
        $this->assertStringContainsString('/features', $pageResp->getContent());
        $this->assertStringContainsString('/id/fitur', $pageResp->getContent());

        $guideResp = $this->get(route('seo.guide-sitemap'))->assertOk();
        $this->assertNotFalse(@simplexml_load_string($guideResp->getContent()), 'Guide sitemap must be valid XML');
        $this->assertStringContainsString('/id/panduan/quickstart-instalasi', $guideResp->getContent());
        $this->assertStringNotContainsString($draft->slug, $guideResp->getContent());

        // Human-readable clickable HTML Sitemap (/sitemap & /id/sitemap) lists published pages & guides and excludes drafts
        $htmlResp = $this->get(route('seo.html-sitemap'))->assertOk();
        $htmlResp->assertSee('href="/features"', false)
            ->assertDontSee($draft->slug, false);

        $idHtmlResp = $this->get(lroute('seo.html-sitemap', [], 'id'))->assertOk();
        $idHtmlResp->assertSee('href="/id/fitur"', false)
            ->assertSee('href="/id/panduan/quickstart-instalasi"', false)
            ->assertDontSee($draft->slug, false);
    }

    public function test_authenticated_header_renders_account_menu_for_customer_and_admin(): void
    {
        $customer = \App\Models\User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.test',
            'is_admin' => false,
        ]);

        $customerResponse = $this->actingAs($customer)->get(lroute('home', [], 'id'));
        $customerResponse->assertOk()
            ->assertSee('id="siteHeaderUserBtn"', false)
            ->assertSee('id="siteHeaderUserMenu"', false)
            ->assertSee('arc-um-panel', false)
            ->assertSee('arc-um-segments', false)
            ->assertSee('Budi Santoso')
            ->assertSee('budi@example.test')
            ->assertSee('BS')
            ->assertSee('<span class="arc-um-plan">Pelanggan</span>', false)
            ->assertSee('Portal')
            ->assertSee('Lisensi Saya')
            ->assertSee('Keluar')
            ->assertDontSee('Panel Admin');

        $admin = \App\Models\User::factory()->create([
            'name' => 'Erwin Widianto',
            'email' => 'admin@example.test',
            'is_admin' => true,
        ]);

        $adminResponse = $this->actingAs($admin)->get(lroute('home', [], 'id'));
        $adminResponse->assertOk()
            ->assertSee('id="siteHeaderUserBtn"', false)
            ->assertSee('EW')
            ->assertSee('Panel Admin')
            ->assertSee('Portal Pelanggan')
            ->assertSee('Lisensi Saya')
            ->assertSee('Keluar')
            ->assertSee('<span class="arc-um-plan">Admin</span>', false)
            ->assertSee('id="siteHeaderLocaleBtn"', false)
            ->assertSee('id="siteHeaderLocaleMenu"', false)
            ->assertDontSee('id="siteHeaderThemeBtn"', false)
            ->assertSee('hreflang="en"', false);

        // Guest storefront header keeps Arc globe locale dropdown on desktop + mobile topbar, hides top CTA on mobile, and uses reference minimal dropdown menu
        $this->post(route('logout'));
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="siteHeaderThemeBtn"', false)
            ->assertSee('id="siteHeaderLocaleBtn"', false)
            ->assertSee('id="siteHeaderLocaleMenu"', false)
            ->assertSee('hm-ref-menu-list', false)
            ->assertDontSee('arc-sheet-preferences', false)
            ->assertSee('class="arc-site-header-action primary arc-site-header-wide-only"', false)
            ->assertDontSee('arc-sheet-lang-segments', false)
            ->assertSee('Switch to dark mode', false)
            ->assertSee('Choose website language', false);

        $this->actingAs($customer)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="portalLocaleMenuBtn"', false)
            ->assertSee('id="portalNotificationBtn"', false)
            ->assertDontSee('id="portalThemeToggleBtn"', false);

        $this->actingAs($admin)
            ->get(route('admin.index'))
            ->assertOk()
            ->assertSee('<html lang="en"', false)
            ->assertSee('id="adminLocaleMenuBtn"', false)
            ->assertSee('id="adminNotificationBtn"', false)
            ->assertSee('Orders &amp; Verification', false)
            ->assertDontSee('id="adminThemeToggleBtn"', false);

        $this->actingAs($admin)
            ->get('/id/admin')
            ->assertOk()
            ->assertSee('<html lang="id"', false)
            ->assertSee('id="adminLocaleMenuBtn"', false)
            ->assertDontSee('id="adminThemeToggleBtn"', false);
    }

    public function test_pagespeed_security_headers_aria_structure_and_htaccess_cache_rules(): void
    {
        $homeResp = $this->get(route('home'))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');

        $this->assertStringContainsString("frame-ancestors 'self'", (string) $homeResp->headers->get('Content-Security-Policy'));

        $html = $homeResp->getContent();
        // ARIA tablist/table/DOM deduplication verified: single marquee list, single #ekosistem hub node list, single 15-language SSR list
        $this->assertStringNotContainsString('class="arc-tour-li"', $html);
        $this->assertStringContainsString('<div class="arc-tour-list" role="tablist"', $html);
        $this->assertStringContainsString('id="hero-demo-preview"', $html);
        $this->assertStringNotContainsString('id="hero-video-toggle"', $html);
        $this->assertStringNotContainsString('arc-hero-video-progress', $html);
        $this->assertSame(1, substr_count($html, 'class="hm-marquee-list"'));
        $this->assertStringNotContainsString('hm-hub-mobile-grid', $html);
        $this->assertSame(10, substr_count($html, 'class="hm-hub-node"'));
        $this->assertStringContainsString('<svg class="hm-hub-svg" viewBox="0 0 1000 360" preserveAspectRatio="none" aria-hidden="true">', $html);
        $this->assertStringContainsString('<div class="hm-hub-center" aria-hidden="true">', $html);
        $this->assertSame(15, substr_count($html, 'class="arc-locale-item '));
        $this->assertSame(15, substr_count($html, 'class="arc-locale-flag"'));
        $this->assertStringContainsString('class="arc-locale-trigger-flag"', $html);
        $this->assertStringContainsString('/images/flags/en.svg', $html);
        foreach (locale_manager()->allMeta() as $locMeta) {
            $flag = (string) ($locMeta['flag'] ?? '');
            $this->assertNotSame('', $flag);
            $this->assertFileExists(public_path("images/flags/{$flag}.svg"));
            $this->assertStringContainsString("/images/flags/{$flag}.svg", $html);
        }
        $this->assertStringContainsString('id="footerLocaleMenuPanel"', $html);
        $this->assertStringContainsString('data-clone-from="siteHeaderLocaleMenu"', $html);
        $this->assertSame(2, substr_count($html, 'aria-hidden="true"') > 0 ? preg_match_all('/class="arc-locale-panel[^"]*"[^>]*aria-hidden="true"/s', $html) : 0);
        $this->assertStringContainsString('id="siteHeaderSheet" aria-hidden="true" inert', $html);

        // Checkout keeps same-origin-allow-popups for Midtrans Snap compatibility
        $this->get(route('checkout.show', ['plan' => 'personal']))
            ->assertOk()
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');

        // .htaccess enforces 1-year immutable caching for Vite build assets
        $htaccess = (string) file_get_contents(public_path('.htaccess'));
        $this->assertStringContainsString('max-age=31536000, immutable', $htaccess);
        $this->assertStringContainsString('ExpiresByType application/javascript', $htaccess);
    }

    public function test_auth_pages_use_aurora_jade_stage_and_preserve_noindex(): void
    {
        $routes = [
            route('login') => 'Sign In',
            route('register') => 'Create Account',
            route('password.request') => 'hm-auth-stage',
            route('password.reset', ['token' => 'sample-token']) => 'hm-auth-stage',
            route('id.login') => 'hm-auth-mode-tabs',
            route('id.register') => 'hm-auth-mode-tabs',
        ];

        foreach ($routes as $url => $expectedMarker) {
            $resp = $this->get($url)
                ->assertOk()
                ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

            $body = $resp->getContent();
            $this->assertStringContainsString('arc-storefront-stage-page', $body, "Missing storefront stage class on {$url}");
            $this->assertStringContainsString('hm-auth-stage', $body, "Missing hm-auth-stage on {$url}");
            $this->assertStringContainsString('hm-footer-watermark', $body, "Missing reference watermark footer on {$url}");
            $this->assertStringNotContainsString('hm-auth-aside', $body, "Right aside panel should stay removed on {$url}");
            $this->assertStringContainsString($expectedMarker, $body, "Missing expected auth UI marker on {$url}");
        }
    }

    public function test_all_layouts_default_to_dark_mode_default_across_routes(): void
    {
        $customer = \App\Models\User::factory()->create(['is_admin' => false]);
        $admin = \App\Models\User::factory()->create(['is_admin' => true]);

        foreach ([route('home'), route('login'), route('register'), route('checkout.show', ['plan' => 'personal'])] as $publicUrl) {
            $html = $this->get($publicUrl)->assertOk()->getContent();
            $this->assertStringContainsString("document.documentElement.dataset.homeDefaultDark = '1'", $html, "Missing homeDefaultDark=1 on {$publicUrl}");
            $this->assertStringContainsString('const isDark = !theme', $html, "Expected !theme dark fallback on {$publicUrl}");
        }

        $portalHtml = $this->actingAs($customer)->get(route('dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('data-theme="dark"', $portalHtml);
        $this->assertStringContainsString('const isDark = !theme', $portalHtml);

        $adminHtml = $this->actingAs($admin)->get(route('admin.index'))->assertOk()->getContent();
        $this->assertStringContainsString('data-theme="dark"', $adminHtml);
        $this->assertStringContainsString('const isDark = !theme', $adminHtml);
    }

    public function test_checkout_and_order_pages_use_aurora_jade_stage(): void
    {
        $checkoutRoutes = [
            route('checkout.show', ['plan' => 'personal']),
            route('id.checkout.show', ['plan' => 'personal']),
        ];

        foreach ($checkoutRoutes as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('arc-storefront-stage-page', $html, "Missing stage class on {$url}");
            $this->assertStringContainsString('data-hero-overlay="true"', $html, "Missing hero overlay header on {$url}");
            $this->assertStringContainsString('hm-subpage-hero', $html, "Missing aurora hero on {$url}");
            $this->assertStringContainsString('hm-sheet-standalone', $html, "Missing seamless sheet on {$url}");
            $this->assertStringContainsString('hm-tx-card', $html, "Missing checkout card on {$url}");
            $this->assertStringContainsString('hm-pay-option', $html, "Missing payment option card on {$url}");
            $this->assertStringContainsString('hm-footer-watermark', $html, "Missing watermark footer on {$url}");
        }

        $plan = \App\Models\Plan::query()->where('slug', 'personal')->firstOrFail();
        $bank = \App\Models\BankAccount::query()->where('is_active', true)->first();
        if (! $bank) {
            $bank = \App\Models\BankAccount::create([
                'bank_name' => 'BCA',
                'account_number' => '1234567890',
                'account_holder' => 'PT MultiBasa Test',
                'is_active' => true,
                'sort_order' => 1,
            ]);
        }

        $order = \App\Models\Order::create([
            'order_number' => 'MB-AURORA-TEST01',
            'plan_id' => $plan->id,
            'customer_name' => 'Aurora Buyer',
            'customer_email' => 'aurora-buyer@example.com',
            'gateway' => 'manual_bank',
            'bank_account_id' => $bank->id,
            'amount_idr' => (int) $plan->price_idr,
            'discount_idr' => 0,
            'unique_code' => 123,
            'payable_amount_idr' => (int) $plan->price_idr + 123,
            'status' => \App\Models\Order::STATUS_PENDING,
        ]);

        foreach ([
            route('orders.show', ['orderNumber' => $order->order_number]),
            route('id.orders.show', ['orderNumber' => $order->order_number]),
        ] as $orderUrl) {
            $orderHtml = $this->get($orderUrl)->assertOk()->getContent();
            $this->assertStringContainsString('arc-storefront-stage-page', $orderHtml);
            $this->assertStringContainsString('hm-subpage-hero', $orderHtml);
            $this->assertStringContainsString('hm-tx-transfer-box', $orderHtml);
            $this->assertStringContainsString('hm-tx-unique-code', $orderHtml);
            $this->assertStringContainsString('hm-footer-watermark', $orderHtml);
        }
    }

    public function test_terms_privacy_and_llms_accurately_reflect_free_features_and_canonical_storage(): void
    {
        $termsId = $this->get('/id/terms')->assertOk()->getContent();
        $this->assertStringContainsString('WooCommerce HPOS', $termsId);
        $this->assertStringContainsString('Elementor v3/v4 Atomic', $termsId);
        $this->assertStringContainsString('.po/.mo/.json', $termsId);
        $this->assertStringContainsString('Slug URL UTF-8', $termsId);
        $this->assertStringContainsString('MultiBasa Free (WordPress.org)', $termsId);
        $this->assertStringContainsString('MultiBasa Pro (Add-on Terpisah)', $termsId);
        $this->assertStringContainsString('tidak pernah menghapus hasil terjemahan', $termsId);
        $this->assertStringContainsString('Customer Portal multibasa.com/dashboard', $termsId);
        $this->assertStringNotContainsString('pembaruan otomatis langsung dari multibasa.com', $termsId);

        $termsEn = $this->get('/terms')->assertOk()->getContent();
        $this->assertStringContainsString('WooCommerce HPOS integration', $termsEn);
        $this->assertStringContainsString('Elementor v3/v4 Atomic', $termsEn);
        $this->assertStringContainsString('.po/.mo/.json', $termsEn);
        $this->assertStringContainsString('UTF-8 URL Slugs', $termsEn);
        $this->assertStringContainsString('interactive browser Translate All', $termsEn);
        $this->assertStringContainsString('MultiBasa Free (WordPress.org)', $termsEn);
        $this->assertStringContainsString('MultiBasa Pro (Separate Add-on)', $termsEn);
        $this->assertStringContainsString('never deletes translations and never disables built-in Free features', $termsEn);
        $this->assertStringContainsString('multibasa.com/dashboard Customer Portal', $termsEn);
        $this->assertStringNotContainsString('self-hosted automatic updates', $termsEn);

        foreach (['/privacy', '/id/privacy'] as $privacyUrl) {
            $privacyHtml = $this->get($privacyUrl)->assertOk()->getContent();
            $this->assertStringContainsString('wp-content/uploads/multibasa/languages/', $privacyHtml);
            $this->assertStringContainsString('SHA-256', $privacyHtml);
            $this->assertStringContainsString('AUTH_KEY', $privacyHtml);
            $this->assertStringContainsString('pending-deletion', $privacyHtml);
        }

        $llms = $this->get('/llms.txt')->assertOk()->getContent();
        $this->assertStringContainsString('WooCommerce HPOS & Multi-Currency Manual Pricing per Language', $llms);
        $this->assertStringContainsString('Translated UTF-8 URL Slugs', $llms);
        $this->assertStringContainsString('Multilingual XML Sitemaps', $llms);
        $this->assertStringContainsString('Interactive Browser Translate All', $llms);
        $this->assertStringContainsString('Elementor v3/v4 Atomic', $llms);
        $this->assertStringContainsString('.po/.mo/.json', $llms);
        $this->assertStringNotContainsString('multibasa-languages', $llms);
        $this->assertStringNotContainsString('Pro companion add-on (SEO Meta', $llms);
    }
}

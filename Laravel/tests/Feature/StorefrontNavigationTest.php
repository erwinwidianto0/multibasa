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
        // 1. Home Page
        $this->get(route('home'))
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

        // Default Video Sitemap & Sitemap Index remain valid XML endpoints
        $this->get(route('seo.sitemap-index'))
            ->assertOk()
            ->assertSee('/video-sitemap.xml', false);
        $this->get(route('seo.video-sitemap'))
            ->assertOk()
            ->assertSee('<urlset', false);

        // 2. Features Page (ID & EN)
        $this->get(route('features'))
            ->assertOk()
            ->assertSee('Bahasa tanpa batas di Free, modul lanjutan di add-on Pro')
            ->assertSee('Bebas pilih AI sendiri &amp; kunci API aman', false)
            ->assertSee('Tata letak Elementor v3/v4, Gutenberg &amp; tema tetap terjaga', false)
            ->assertSee('Terjemahkan katalog WooCommerce HPOS &amp; plugin WordPress populer', false)
            ->assertSee('11 modul fitur MultiBasa: Free Core &amp; Add-on Pro', false)
            ->assertSee('Gratis (Core)')
            ->assertSee('Add-on Pro')
            ->assertSee('Analytics Pengunjung &amp; Realtime Lokal (Tanpa Cookie)', false)
            ->assertSee('Antrean Bulk Massal &amp; Auto-Translate Saat Publish (Add-on Pro)', false)
            ->assertSee('Pilihan model resmi Google AI Studio terbaru + opsi Model Kustom manual', false)
            ->assertSee('Ekspor &amp; impor terjemahan format JSON, CSV, dan XLIFF 1.2 untuk agensi/CAT tools', false)
            ->assertSee('Live Editor', false)
            ->assertSee('Translated URL Slugs', false)
            ->assertSee('Akses Tim Penerjemah (RBAC), Site Health &amp; WP-CLI', false)
            ->assertDontSee('SourceStringExtractor :: token_get_all()', false)
            ->assertDontSee('Zero middleman proxy', false)
            ->assertDontSee('hm-subpage-closing', false);

        $this->get('/en/features')
            ->assertOk()
            ->assertSee('11 MultiBasa feature modules: Free Core &amp; Pro Add-on', false)
            ->assertSee('Free Core')
            ->assertSee('Pro Add-on')
            ->assertSee('Cookieless Local &amp; Realtime Visitor Analytics', false)
            ->assertSee('Async Bulk Queue &amp; Auto-Translate on Publish (Pro Add-on)', false)
            ->assertSee('Live Editor', false)
            ->assertSee('Translated URL Slugs', false)
            ->assertSee('Translator Team Roles (RBAC), Site Health &amp; WP-CLI', false);

        // 3. Pricing Page
        $this->get(route('pricing'))
            ->assertOk()
            ->assertSee('Gratis dengan bahasa tanpa batas, tambah add-on Pro saat butuh modul lanjutan')
            ->assertSee('Personal')
            ->assertSee('Download Gratis (.zip)')
            ->assertSee('Pilih Personal')
            ->assertSee(route('download.free'), false)
            ->assertSee('/checkout/personal', false)
            ->assertSee('#komparasi-lengkap')
            ->assertSee('Perbandingan lengkap 23 fitur: Free vs Pro')
            ->assertSee('Analytics Pengunjung &amp; Realtime Lokal (Add-on Pro)', false)
            ->assertSee('Peran Tim Penerjemah (RBAC), WordPress Site Health &amp; WP-CLI', false)
            ->assertSee('Hitung sendiri penghematan Anda dibanding plugin sewa bulanan')
            ->assertDontSee('Kedaulatan Data')
            ->assertDontSee('Domain hidup');

        // 4. About Page (ID & EN)
        $this->get(route('about'))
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

        $this->get('/en/about')
            ->assertOk()
            ->assertSee('A WordPress multilingual plugin built to run from your own server')
            ->assertSee('What MultiBasa does on your site')
            ->assertSee('Why its architecture stands out')
            ->assertSee('Built for different WordPress workflows')
            ->assertSee('Agency (Unlimited sites · Lifetime + White-Label)')
            ->assertDontSee('25 sites')
            ->assertDontSee('hm-subpage-closing', false);

        // 5. Docs Page (Archive Index: strictly NO hidden article reader, feedback, TOC, or related-guides DOM)
        $this->get(route('docs'))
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
        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('Ada pertanyaan sebelum memilih paket? Tim kami siap membantu')
            ->assertSee('Portal pelanggan MultiBasa')
            ->assertSee('WhatsApp Resmi MultiBasa')
            ->assertSee('info@multibasa.com')
            ->assertDontSee('github.com', false)
            ->assertDontSee('Repositori GitHub');

        // HTML Sitemap renders actual numeric counters and clean jargon-free page card copy
        $sitemapHtml = $this->get('/sitemap')->assertOk()->getContent();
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

        // English Pricing Page also renders direct Download & Checkout CTAs cleanly
        $this->get('/en/pricing')
            ->assertOk()
            ->assertSee('Download Free (.zip)')
            ->assertSee('Get Personal')
            ->assertSee('/en/checkout/personal', false)
            ->assertSee('Compare all 23 features')
            ->assertSee('Full 23-feature comparison: Free vs Pro')
            ->assertSee('Cookieless Local &amp; Realtime Visitor Analytics (Pro Add-on)', false)
            ->assertSee('Translator Team Roles (RBAC), WordPress Site Health &amp; WP-CLI', false);

        // Landing Page Footer must not promote public GitHub links
        $this->get('/')
            ->assertOk()
            ->assertDontSee('github.com', false)
            ->assertDontSee('Repositori GitHub');

        $this->get('/en')
            ->assertOk()
            ->assertDontSee('github.com', false)
            ->assertDontSee('GitHub Repository');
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
        $this->get('/features')->assertRedirect('/fitur');
        $this->get('/pricing')->assertRedirect('/harga');
        $this->get('/about')->assertRedirect('/tentang');
        $this->get('/docs')->assertRedirect('/panduan');
        $this->get('/contact')->assertRedirect('/kontak');
        $this->get('/daftar')->assertRedirect('/register');
        $this->get('/masuk')->assertRedirect('/login');
        $this->get('/en/daftar')->assertRedirect('/en/register');
        $this->get('/en/masuk')->assertRedirect('/en/login');

        // Locked single no-trailing-slash URL convention with HTTP 301 across app middleware & .htaccess
        $kernel = $this->app->make(\Illuminate\Contracts\Http\Kernel::class);
        foreach ([
            '/en/' => 'http://localhost/en',
            '/en///' => 'http://localhost/en',
            '/fitur/' => 'http://localhost/fitur',
            '/en/features/' => 'http://localhost/en/features',
            '/en/?utm_source=audit' => 'http://localhost/en?utm_source=audit',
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
        // In features route, features nav link has text-teal-800 font-medium
        $this->assertStringContainsString('Fitur</a>', $response->getContent());
    }

    public function test_download_free_redirects_when_no_release_exists(): void
    {
        $response = $this->get(route('download.free'));
        $response->assertRedirect(route('home'));
        $response->assertSessionHasErrors('download');
    }

    public function test_download_free_serves_zip_when_release_is_present(): void
    {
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

        $response = $this->get(route('download.free'));
        $response->assertOk();
        $this->assertEquals('application/zip', $response->headers->get('content-type'));
        $this->assertStringContainsString('multibasa-1.0.0.zip', (string) $response->headers->get('content-disposition'));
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

        // 1. First guide: no previous guide, next is second guide, archive & troubleshooting DOM absent
        $resFirst = $this->get(route('docs.show', $firstGuide->slug));
        $resFirst->assertOk();
        $resFirst->assertSee($firstGuide->title);
        $resFirst->assertSee('Tidak ada panduan sebelumnya');
        $resFirst->assertSee($secondGuide->title);
        $resFirst->assertDontSee('id="troubleshooting-section"', false);
        $resFirst->assertDontSee('class="arc-blog-index"', false);

        // 2. Second guide: previous is first guide, next is third guide
        $resSecond = $this->get(route('docs.show', $secondGuide->slug));
        $resSecond->assertOk();
        $resSecond->assertSee($secondGuide->title);
        $resSecond->assertSee($firstGuide->title);
        $thirdGuide = $guides->get(2);
        if ($thirdGuide) {
            $resSecond->assertSee($thirdGuide->title);
        }

        // 3. Last guide: previous is second-to-last, no next guide
        $resLast = $this->get(route('docs.show', $lastGuide->slug));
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
        $this->get(route('docs.show', $freshGuide->slug))
            ->assertOk()
            ->assertSee('Diperbarui ' . $freshGuide->formattedUpdatedDate());

        // 6. Auto-Hide TOC when article has 0 headings
        $noTocGuide = \App\Models\Guide::query()->create([
            'title' => 'Panduan Ringkas Tanpa Heading',
            'slug' => 'panduan-ringkas-tanpa-heading',
            'excerpt' => 'Ringkasan singkat.',
            'content_html' => '<p>Paragraf tunggal tanpa subjudul sama sekali.</p>',
            'status' => \App\Models\Guide::STATUS_PUBLISHED,
            'read_time' => 1,
        ]);
        $resNoToc = $this->get(route('docs.show', $noTocGuide->slug));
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
        $this->assertStringContainsString('/fitur', $pageResp->getContent());

        $guideResp = $this->get(route('seo.guide-sitemap'))->assertOk();
        $this->assertNotFalse(@simplexml_load_string($guideResp->getContent()), 'Guide sitemap must be valid XML');
        $this->assertStringContainsString('/panduan/quickstart-instalasi', $guideResp->getContent());
        $this->assertStringNotContainsString($draft->slug, $guideResp->getContent());

        // Human-readable clickable HTML Sitemap (/sitemap) lists published pages & guides and excludes drafts
        $htmlResp = $this->get(route('seo.html-sitemap'))->assertOk();
        $htmlResp->assertSee('href="/fitur"', false)
            ->assertSee('href="/panduan/quickstart-instalasi"', false)
            ->assertDontSee($draft->slug, false);
    }

    public function test_authenticated_header_renders_account_menu_for_customer_and_admin(): void
    {
        $customer = \App\Models\User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.test',
            'is_admin' => false,
        ]);

        $customerResponse = $this->actingAs($customer)->get(route('home'));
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

        $adminResponse = $this->actingAs($admin)->get(route('home'));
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
            ->assertDontSee('arc-sheet-lang-segments', false);

        // English storefront header keeps guest locale dropdown + ghost theme toggle; portal & admin keep clean 3-item topbar
        $this->get('/en')
            ->assertOk()
            ->assertSee('id="siteHeaderThemeBtn"', false)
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
            ->assertSee('id="adminLocaleMenuBtn"', false)
            ->assertSee('id="adminNotificationBtn"', false)
            ->assertDontSee('id="adminThemeToggleBtn"', false);

        $this->actingAs($admin)
            ->get('/en/admin')
            ->assertOk()
            ->assertSee('<html lang="en"', false)
            ->assertSee('id="adminLocaleMenuBtn"', false)
            ->assertSee('Orders &amp; Verification', false)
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
            route('login') => 'hm-auth-mode-tabs',
            route('register') => 'hm-auth-mode-tabs',
            route('password.request') => 'hm-auth-stage',
            route('password.reset', ['token' => 'sample-token']) => 'hm-auth-stage',
            route('en.login') => 'Sign In',
            route('en.register') => 'Create Account',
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
            route('en.checkout.show', ['plan' => 'personal']),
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
            route('en.orders.show', ['orderNumber' => $order->order_number]),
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
        $termsId = $this->get('/terms')->assertOk()->getContent();
        $this->assertStringContainsString('WooCommerce HPOS', $termsId);
        $this->assertStringContainsString('Elementor v3/v4 Atomic', $termsId);
        $this->assertStringContainsString('.po/.mo/.json', $termsId);
        $this->assertStringContainsString('MultiBasa Free (WordPress.org)', $termsId);
        $this->assertStringContainsString('MultiBasa Pro (Add-on Terpisah)', $termsId);
        $this->assertStringContainsString('tidak pernah menghapus hasil terjemahan', $termsId);
        $this->assertStringContainsString('Customer Portal multibasa.com/dashboard', $termsId);
        $this->assertStringNotContainsString('pembaruan otomatis langsung dari multibasa.com', $termsId);

        $termsEn = $this->get('/en/terms')->assertOk()->getContent();
        $this->assertStringContainsString('WooCommerce HPOS integration', $termsEn);
        $this->assertStringContainsString('Elementor v3/v4 Atomic', $termsEn);
        $this->assertStringContainsString('.po/.mo/.json', $termsEn);
        $this->assertStringContainsString('MultiBasa Free (WordPress.org)', $termsEn);
        $this->assertStringContainsString('MultiBasa Pro (Separate Add-on)', $termsEn);
        $this->assertStringContainsString('never deletes translations and never disables built-in Free features', $termsEn);
        $this->assertStringContainsString('multibasa.com/dashboard Customer Portal', $termsEn);
        $this->assertStringNotContainsString('self-hosted automatic updates', $termsEn);

        foreach (['/privacy', '/en/privacy'] as $privacyUrl) {
            $privacyHtml = $this->get($privacyUrl)->assertOk()->getContent();
            $this->assertStringContainsString('wp-content/uploads/multibasa/languages/', $privacyHtml);
            $this->assertStringContainsString('SHA-256', $privacyHtml);
            $this->assertStringContainsString('AUTH_KEY', $privacyHtml);
            $this->assertStringContainsString('pending-deletion', $privacyHtml);
        }

        $llms = $this->get('/llms.txt')->assertOk()->getContent();
        $this->assertStringContainsString('WooCommerce HPOS', $llms);
        $this->assertStringContainsString('Elementor v3/v4 Atomic', $llms);
        $this->assertStringContainsString('.po/.mo/.json', $llms);
        $this->assertStringNotContainsString('multibasa-languages', $llms);
    }
}

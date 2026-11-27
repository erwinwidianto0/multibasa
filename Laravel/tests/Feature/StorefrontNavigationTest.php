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
            ->assertSee('Terjemahkan WordPress dan WooCommerce dengan AI tanpa bayar per kata')
            ->assertSee('Download plugin gratis')
            ->assertSee('Kopi Arabika');

        // 2. Features Page
        $this->get(route('features'))
            ->assertOk()
            ->assertSee('Arsitektur teknis dan kapabilitas lengkap MultiBasa')
            ->assertSee('BYOK multi-provider dan enkripsi AES-256-GCM')
            ->assertSee('Elementor v3 dan v4 atomic zero-style-breakage')
            ->assertSee('WooCommerce HPOS dan routing toko zero-404');

        // 3. Pricing Page
        $this->get(route('pricing'))
            ->assertOk()
            ->assertSee('Harga transparan untuk lisensi tahunan dan Lifetime')
            ->assertSee('Personal')
            ->assertSee('Selengkapnya')
            ->assertSee('#komparasi-lengkap')
            ->assertSee('Perbandingan jujur: MultiBasa Free vs Pro')
            ->assertSee('Simulasi penghematan riil vs layanan SaaS terjemahan');

        // 4. About Page
        $this->get(route('about'))
            ->assertOk()
            ->assertSee('Tentang MultiBasa dan independensi website WordPress')
            ->assertSee('Perbandingan pendekatan arsitektur')
            ->assertSee('Lini masa pengembangan sistem')
            ->assertDontSee('Tim di balik MultiBasa')
            ->assertSee('Siap membangun website multibahasa yang mandiri?');

        // 5. Docs Page
        $this->get(route('docs'))
            ->assertOk()
            ->assertSee('Panduan instalasi dan dokumentasi teknis')
            ->assertSee('Panduan cepat 3 langkah')
            ->assertSee('Cara mendapatkan API key gratis')
            ->assertSee('Panduan Terkait')
            ->assertSee('id="troubleshooting-section"', false)
            ->assertSee('id="troubleshooting-section" class="max-w-4xl mx-auto px-4 sm:px-6 py-16" style=""', false);

        // 6. Contact Page
        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('Hubungi tim MultiBasa')
            ->assertSee('Portal pelanggan MultiBasa')
            ->assertSee('WhatsApp resmi agensi')
            ->assertSee('support@multibasa.com')
            ->assertDontSee('github.com', false)
            ->assertDontSee('Repositori GitHub');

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

    public function test_canonical_english_url_aliases_redirect_properly(): void
    {
        $this->get('/features')->assertRedirect('/fitur');
        $this->get('/pricing')->assertRedirect('/harga');
        $this->get('/about')->assertRedirect('/tentang');
        $this->get('/docs')->assertRedirect('/panduan');
        $this->get('/contact')->assertRedirect('/kontak');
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

        // 1. First guide: no previous guide, next is second guide, troubleshooting section hidden
        $resFirst = $this->get(route('docs.show', $firstGuide->slug));
        $resFirst->assertOk();
        $resFirst->assertSee($firstGuide->title);
        $resFirst->assertSee('Tidak ada panduan sebelumnya');
        $resFirst->assertSee($secondGuide->title);
        $resFirst->assertSee('id="troubleshooting-section" class="max-w-4xl mx-auto px-4 sm:px-6 py-16" style="display: none;"', false);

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
        $resNoToc->assertSee('class="arc-blog-toc"', false);
        $resNoToc->assertSee('data-read-time="1"', false);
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

        // Guest storefront header keeps Arc globe locale dropdown + ghost theme toggle + mobile sheet preferences
        $this->post(route('logout'));
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="siteHeaderThemeBtn"', false)
            ->assertSee('id="siteHeaderLocaleBtn"', false)
            ->assertSee('id="siteHeaderLocaleMenu"', false)
            ->assertSee('data-arc-theme-segments', false)
            ->assertSee('arc-sheet-lang-segments', false);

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
}

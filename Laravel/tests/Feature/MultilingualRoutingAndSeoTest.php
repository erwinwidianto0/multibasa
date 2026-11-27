<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Guide;
use App\Models\GuideCategory;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultilingualRoutingAndSeoTest extends TestCase
{
    use RefreshDatabase;

    private const HUMAN_BROWSER_UA = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_0) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36';

    protected function setUp(): void
    {
        parent::setUp();
        SiteSetting::flushCache();
        $this->seed(DatabaseSeeder::class);
        SiteSetting::set('canonical_base_url', 'https://multibasa.com');
    }

    public function test_all_bilingual_public_pages_render_with_reciprocal_hreflang_canonical_and_schema(): void
    {
        $pairs = [
            ['id' => '/', 'en' => '/en'],
            ['id' => '/fitur', 'en' => '/en/features'],
            ['id' => '/harga', 'en' => '/en/pricing'],
            ['id' => '/tentang', 'en' => '/en/about'],
            ['id' => '/panduan', 'en' => '/en/docs'],
            ['id' => '/kontak', 'en' => '/en/contact'],
            ['id' => '/sitemap', 'en' => '/en/sitemap'],
        ];

        foreach ($pairs as $pair) {
            $idCanonical = 'https://multibasa.com' . $pair['id'];
            $enCanonical = 'https://multibasa.com' . $pair['en'];

            $idResp = $this->get($pair['id'], [
                'User-Agent' => self::HUMAN_BROWSER_UA,
                'Accept-Language' => 'id-ID,id;q=0.9',
            ]);

            $idResp->assertOk()
                ->assertSee('<html lang="id" dir="ltr">', false)
                ->assertSee('<link rel="canonical" href="' . $idCanonical . '">', false)
                ->assertSee('<link rel="alternate" hreflang="id" href="' . $idCanonical . '">', false)
                ->assertSee('<link rel="alternate" hreflang="en" href="' . $enCanonical . '">', false)
                ->assertSee('<link rel="alternate" hreflang="x-default" href="' . $idCanonical . '">', false)
                ->assertSee('<meta property="og:locale" content="id_ID">', false)
                ->assertSee('<meta property="og:locale:alternate" content="en_US">', false);

            $enResp = $this->get($pair['en'], [
                'User-Agent' => self::HUMAN_BROWSER_UA,
                'Accept-Language' => 'en-US,en;q=0.9',
            ]);

            $enResp->assertOk()
                ->assertSee('<html lang="en" dir="ltr">', false)
                ->assertSee('<link rel="canonical" href="' . $enCanonical . '">', false)
                ->assertSee('<link rel="alternate" hreflang="id" href="' . $idCanonical . '">', false)
                ->assertSee('<link rel="alternate" hreflang="en" href="' . $enCanonical . '">', false)
                ->assertSee('<link rel="alternate" hreflang="x-default" href="' . $idCanonical . '">', false)
                ->assertSee('<meta property="og:locale" content="en_US">', false)
                ->assertSee('<meta property="og:locale:alternate" content="id_ID">', false);
        }

        // Verify JSON-LD language tag switches dynamically
        $this->get('/')->assertOk()->assertSee('"inLanguage":"id-ID"', false);
        $this->get('/en')->assertOk()->assertSee('"inLanguage":"en-US"', false);
    }

    public function test_auto_detection_redirects_english_humans_exempts_crawlers_and_honors_cookie(): void
    {
        SiteSetting::set('seo_auto_detect_locale_mode', 'auto_redirect');

        // 1. Human visitor in UK/US with English Accept-Language -> 302 to /en + Vary header
        $respEn = $this->get('/', [
            'User-Agent' => self::HUMAN_BROWSER_UA,
            'Accept-Language' => 'en-GB,en;q=0.9',
        ]);

        $respEn->assertRedirect(route('en.home'));
        $this->assertStringContainsString('Accept-Language', (string) $respEn->headers->get('Vary'));
        $this->assertStringContainsString('CF-IPCountry', (string) $respEn->headers->get('Vary'));

        // 2. Human visitor with CF-IPCountry fallback (US) when Accept-Language absent -> 302 to /en
        $respGeoUs = $this->get('/', [
            'User-Agent' => self::HUMAN_BROWSER_UA,
            'Accept-Language' => '',
            'CF-IPCountry' => 'US',
        ]);
        $respGeoUs->assertRedirect(route('en.home'));

        // 3. Human visitor with Indonesian Accept-Language stays on /
        $respId = $this->get('/', [
            'User-Agent' => self::HUMAN_BROWSER_UA,
            'Accept-Language' => 'id-ID,id;q=0.9,en;q=0.8',
        ]);
        $respId->assertOk()->assertSee('<html lang="id" dir="ltr">', false);

        // 4. Search bots MUST NEVER receive auto-redirects even with Accept-Language: en-US
        $crawlers = [
            'Googlebot/2.1 (+http://www.google.com/bot.html)',
            'Mozilla/5.0 (compatible; Bingbot/2.0; +http://www.bing.com/bingbot.htm)',
            'AdsBot-Google (+http://www.google.com/adsbot.html)',
        ];
        foreach ($crawlers as $botUa) {
            $botResp = $this->get('/', [
                'User-Agent' => $botUa,
                'Accept-Language' => 'en-US,en;q=0.9',
                'CF-IPCountry' => 'US',
            ]);

            $botResp->assertOk()->assertSee('<html lang="id" dir="ltr">', false);
        }

        // 5. Banner mode suggests English without auto-redirect (before cookie is persisted)
        SiteSetting::set('seo_auto_detect_locale_mode', 'banner');
        $bannerResp = $this->get('/', [
            'User-Agent' => self::HUMAN_BROWSER_UA,
            'Accept-Language' => 'en-US,en;q=0.9',
        ]);
        $bannerResp->assertOk()
            ->assertSee('/lang/en', false)
            ->assertSee('Switch to English (/en)');

        // 6. Off mode neither redirects nor renders banner
        SiteSetting::set('seo_auto_detect_locale_mode', 'off');
        $offResp = $this->get('/', [
            'User-Agent' => self::HUMAN_BROWSER_UA,
            'Accept-Language' => 'en-US,en;q=0.9',
        ]);
        $offResp->assertOk()->assertDontSee('Switch to English (/en)');

        // 7. Explicit language switch sets cookie & protects against open redirect
        SiteSetting::set('seo_auto_detect_locale_mode', 'auto_redirect');
        $switchId = $this->get('/lang/id?redirect=/fitur');
        $switchId->assertRedirect('/fitur');
        $switchId->assertCookie('mlbs_web_lang', 'id');

        // Explicit open redirect attempt stays strictly on local path
        $evilSwitch = $this->get('/lang/en?redirect=https://evil.com/phishing');
        $evilSwitch->assertRedirect('/en');

        // Human with explicit id cookie and en-US Accept-Language stays on Indonesian root '/'
        $respWithCookie = $this->withCookie('mlbs_web_lang', 'id')->get('/', [
            'User-Agent' => self::HUMAN_BROWSER_UA,
            'Accept-Language' => 'en-US,en;q=0.9',
        ]);
        $respWithCookie->assertOk()->assertSee('<html lang="id" dir="ltr">', false);
    }

    public function test_guide_slug_pairing_canonical_redirects_and_untranslated_exclusion(): void
    {
        // 1. Seeded bilingual guide renders properly on both locales with reciprocal hreflang
        $enGuide = $this->get('/en/docs/installation-quickstart');
        $enGuide->assertOk()
            ->assertSee('<html lang="en" dir="ltr">', false)
            ->assertSee('<link rel="canonical" href="https://multibasa.com/en/docs/installation-quickstart">', false)
            ->assertSee('<link rel="alternate" hreflang="id" href="https://multibasa.com/panduan/quickstart-instalasi">', false)
            ->assertSee('<link rel="alternate" hreflang="en" href="https://multibasa.com/en/docs/installation-quickstart">', false)
            ->assertSee('<link rel="alternate" hreflang="x-default" href="https://multibasa.com/panduan/quickstart-instalasi">', false);

        // 2. Cross-locale slug canonicalization -> 301 to canonical localized route
        $this->get('/en/docs/quickstart-instalasi')
            ->assertRedirect(route('en.docs.show', ['slug' => 'installation-quickstart']))
            ->assertStatus(301);

        $this->get('/panduan/installation-quickstart')
            ->assertRedirect(route('en.docs.show', ['slug' => 'installation-quickstart']))
            ->assertStatus(301);

        // 3. Untranslated published Indonesian guide is excluded cleanly from /en/docs & EN sitemap
        $untranslated = Guide::query()->create([
            'title' => 'Panduan Khusus Bahasa Indonesia Saja',
            'slug' => 'panduan-khusus-indonesia',
            'excerpt' => 'Ringkasan hanya bahasa Indonesia.',
            'content_html' => '<p>Hanya tersedia dalam bahasa Indonesia.</p>',
            'status' => Guide::STATUS_PUBLISHED,
            'read_time' => 3,
            'published_at' => now()->subHour(),
        ]);

        // Accessing untranslated guide in English returns 404 (prevents broken/mixed-language index)
        $this->get('/en/docs/' . $untranslated->slug)->assertNotFound();

        // /en/docs directory omits untranslated guide
        $this->get('/en/docs')
            ->assertOk()
            ->assertSee('3-Step Quickstart: Install MultiBasa & Launch a Multilingual WordPress Site')
            ->assertDontSee('Panduan Khusus Bahasa Indonesia Saja');

        // Indonesian guide page emits self + x-default ONLY (omits non-existent EN <link rel="alternate" hreflang="en">)
        $idOnlyPage = $this->get('/panduan/panduan-khusus-indonesia');
        $idOnlyPage->assertOk()
            ->assertSee('<link rel="alternate" hreflang="id" href="https://multibasa.com/panduan/panduan-khusus-indonesia">', false)
            ->assertDontSee('<link rel="alternate" hreflang="en"', false);

        // Guide XML sitemap includes xmlns:xhtml, translates bilingual articles, and omits untranslated EN URL
        $guideSitemap = $this->get('/guide-sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('xmlns:xhtml="http://www.w3.org/1999/xhtml"', $guideSitemap);
        $this->assertStringContainsString('<loc>https://multibasa.com/en/docs/installation-quickstart</loc>', $guideSitemap);
        $this->assertStringContainsString('hreflang="en" href="https://multibasa.com/en/docs/installation-quickstart"', $guideSitemap);
        $this->assertStringContainsString('<loc>https://multibasa.com/panduan/panduan-khusus-indonesia</loc>', $guideSitemap);
        $this->assertStringNotContainsString('/en/docs/panduan-khusus-indonesia', $guideSitemap);
    }

    public function test_multilingual_xml_page_sitemap_rss_feeds_and_llms_txt(): void
    {
        $pageSitemap = $this->get('/page-sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('xmlns:xhtml="http://www.w3.org/1999/xhtml"', $pageSitemap);
        $this->assertStringContainsString('<loc>https://multibasa.com/</loc>', $pageSitemap);
        $this->assertStringContainsString('<loc>https://multibasa.com/en</loc>', $pageSitemap);
        $this->assertStringContainsString('hreflang="en" href="https://multibasa.com/en/features"', $pageSitemap);

        $enFeed = $this->get('/en/feed.xml')->assertOk()->getContent();
        $this->assertStringContainsString('<language>en-us</language>', strtolower($enFeed));
        $this->assertStringContainsString('/en/docs/installation-quickstart', $enFeed);

        $idFeed = $this->get('/feed.xml')->assertOk()->getContent();
        $this->assertStringContainsString('<language>id-id</language>', strtolower($idFeed));
        $this->assertStringContainsString('/panduan/quickstart-instalasi', $idFeed);

        $enLlms = $this->get('/en/llms.txt')->assertOk()->getContent();
        $this->assertStringContainsString('/en/docs/installation-quickstart', $enLlms);
    }

    public function test_admin_can_manage_bilingual_guide_category_and_auto_detect_settings(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        // Update auto-detect mode setting in /admin/seo/meta
        $this->actingAs($admin)
            ->post(route('admin.seo.meta.update'), [
                'seo_auto_detect_locale_mode' => 'banner',
                'meta_title' => 'MultiBasa ID Title',
                'meta_description' => 'MultiBasa ID Desc',
            ])
            ->assertRedirect(route('admin.seo.meta'));

        $this->assertSame('banner', SiteSetting::get('seo_auto_detect_locale_mode'));

        // Create category with English translation
        $this->actingAs($admin)
            ->post(route('admin.guides.categories.store'), [
                'name' => 'Optimasi Performa',
                'en_name' => 'Performance Optimization',
                'en_slug' => 'performance-optimization',
                'description' => 'Panduan performa WP',
                'en_description' => 'WordPress speed tuning guides',
                'color' => 'teal',
            ])
            ->assertRedirect(route('admin.guides.categories'));

        $category = GuideCategory::query()->where('name', 'Optimasi Performa')->firstOrFail();
        $this->assertSame('Performance Optimization', $category->localizedName('en'));

        // Create guide with English translation via Admin CMS
        $this->actingAs($admin)
            ->post(route('admin.guides.store'), [
                'title' => 'Panduan Uji Integrasi',
                'slug' => 'panduan-uji-integrasi',
                'guide_category_id' => $category->id,
                'excerpt' => 'Ringkasan Indonesia',
                'content_html' => '<p>Isi Indonesia lengkap.</p>',
                'status' => Guide::STATUS_PUBLISHED,
                'submit_action' => 'publish',
                'en_title' => 'Integration Testing Guide',
                'en_slug' => 'integration-testing-guide',
                'en_excerpt' => 'English guide excerpt',
                'en_content_html' => '<p>Complete English guide content.</p>',
                'en_meta_title' => 'Integration Testing Guide: MultiBasa',
                'en_meta_description' => 'Learn integration testing in English.',
            ])
            ->assertRedirect();

        $guide = Guide::query()->where('slug', 'panduan-uji-integrasi')->firstOrFail();
        $this->assertTrue($guide->hasCompleteTranslation('en'));

        $this->get('/en/docs/integration-testing-guide')
            ->assertOk()
            ->assertSee('Integration Testing Guide')
            ->assertSee('Complete English guide content.')
            ->assertSee('Performance Optimization');
    }
}

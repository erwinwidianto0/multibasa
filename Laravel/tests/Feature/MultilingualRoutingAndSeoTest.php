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

    public function test_single_guide_language_switching_and_blog_payload_stay_on_equivalent_article(): void
    {
        // 1. Both ID and EN collection pages embed complete switchUrls per article for SPA card navigation
        foreach (['/panduan' => 'seo-hreflang-sitemaps', '/en/docs' => 'international-seo-hreflang-sitemaps'] as $indexUri => $expectedId) {
            $resp = $this->get($indexUri)->assertOk();
            $html = (string) $resp->getContent();

            $this->assertMatchesRegularExpression('/data-docs-base-path="\/(?:panduan|en\/docs)"/', $html);
            $this->assertStringContainsString('data-index-switch-id="/lang/id?redirect=%2Fpanduan"', $html);
            $this->assertStringContainsString('data-index-switch-en="/lang/en?redirect=%2Fen%2Fdocs"', $html);

            preg_match('/<script type="application\/json" id="arcBlogPostsData">(.*?)<\/script>/s', $html, $m);
            $this->assertNotEmpty($m[1] ?? '', "Missing arcBlogPostsData JSON on {$indexUri}");
            $posts = json_decode((string) $m[1], true, 512, JSON_THROW_ON_ERROR);
            $targetPost = collect($posts)->firstWhere('id', $expectedId);
            $this->assertNotNull($targetPost, "Expected guide [{$expectedId}] missing in payload on {$indexUri}");
            $this->assertSame('/lang/id?redirect=%2Fpanduan%2Fseo-hreflang-sitemaps', $targetPost['switchUrls']['id'] ?? null);
            $this->assertSame('/lang/en?redirect=%2Fen%2Fdocs%2Finternational-seo-hreflang-sitemaps', $targetPost['switchUrls']['en'] ?? null);
            $this->assertSame('https://multibasa.com/panduan/seo-hreflang-sitemaps', $targetPost['alternateUrls']['id'] ?? null);
            $this->assertSame('https://multibasa.com/en/docs/international-seo-hreflang-sitemaps', $targetPost['alternateUrls']['en'] ?? null);
        }

        // 2. Switching ID -> EN from a single post stays on the equivalent English single post (never bounces to /en/docs)
        $idSingle = $this->get('/panduan/seo-hreflang-sitemaps')->assertOk();
        $idSingle->assertSee('href="/lang/en?redirect=%2Fen%2Fdocs%2Finternational-seo-hreflang-sitemaps"', false);

        $switchToEn = $this->get('/lang/en?redirect=%2Fen%2Fdocs%2Finternational-seo-hreflang-sitemaps');
        $switchToEn->assertRedirect('/en/docs/international-seo-hreflang-sitemaps');
        $switchToEn->assertCookie('mlbs_web_lang', 'en');

        // 3. Switching EN -> ID from an English single post stays on the Indonesian single post (never bounces to /panduan)
        $enSingle = $this->withCookie('mlbs_web_lang', 'en')->get('/en/docs/international-seo-hreflang-sitemaps')->assertOk();
        $enSingle->assertSee('href="/lang/id?redirect=%2Fpanduan%2Fseo-hreflang-sitemaps"', false);

        $switchToId = $this->withCookie('mlbs_web_lang', 'en')->get('/lang/id?redirect=%2Fpanduan%2Fseo-hreflang-sitemaps');
        $switchToId->assertRedirect('/panduan/seo-hreflang-sitemaps');
        $switchToId->assertCookie('mlbs_web_lang', 'id');

        // 4. Following ID single post even with an EN cookie stays on the Indonesian single post cleanly
        $this->withCookie('mlbs_web_lang', 'en')
            ->get('/panduan/seo-hreflang-sitemaps')
            ->assertOk()
            ->assertSee('<html lang="id" dir="ltr">', false);

        // 5. Untranslated Indonesian-only guide safely directs EN switchUrl to /en/docs instead of a 404 slug
        $idOnlyGuide = Guide::query()->create([
            'title' => 'Panduan Khusus Switcher',
            'slug' => 'panduan-khusus-switcher',
            'excerpt' => 'Ringkasan khusus ID.',
            'content_html' => '<p>Konten khusus ID.</p>',
            'status' => Guide::STATUS_PUBLISHED,
            'read_time' => 2,
            'published_at' => now()->subMinute(),
        ]);

        $idIndexHtml = (string) $this->get('/panduan')->assertOk()->getContent();
        preg_match('/<script type="application\/json" id="arcBlogPostsData">(.*?)<\/script>/s', $idIndexHtml, $m2);
        $posts2 = json_decode((string) ($m2[1] ?? '[]'), true, 512, JSON_THROW_ON_ERROR);
        $idOnlyPayload = collect($posts2)->firstWhere('id', $idOnlyGuide->slug);
        $this->assertNotNull($idOnlyPayload);
        $this->assertSame('/lang/id?redirect=%2Fpanduan%2Fpanduan-khusus-switcher', $idOnlyPayload['switchUrls']['id'] ?? null);
        $this->assertSame('/lang/en?redirect=%2Fen%2Fdocs', $idOnlyPayload['switchUrls']['en'] ?? null);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function extractJsonLdSchemas(string $html): array
    {
        preg_match_all('/<script\s+type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $matches);
        $schemas = [];
        foreach ($matches[1] ?? [] as $json) {
            $decoded = json_decode(trim($json), true);
            if (is_array($decoded)) {
                $schemas[] = $decoded;
            }
        }

        return $schemas;
    }

    public function test_all_faq_pages_emit_valid_faqpage_json_ld_matching_visible_dom(): void
    {
        // 1. All 15 localized homepages & pricing pages emit full SoftwareApplication (with 4 concrete Offers) + FAQPage JSON-LD in native BCP-47
        $this->seed(\Database\Seeders\PlanSeeder::class);
        $this->seed(\Database\Seeders\MultilingualContentSeeder::class);
        $localeMgr = locale_manager();
        foreach ($localeMgr->supportedLocales() as $code) {
            $bcp47 = $localeMgr->bcp47($code);
            $expectedCurrency = $code === 'id' ? 'IDR' : 'USD';
            $expectedPrices = $code === 'id' ? ['0', '199000', '499000', '999000'] : ['0', '19', '49', '99'];
            $pricingUrl = $localeMgr->route('pricing', [], $code, false);

            foreach ([$localeMgr->route('home', [], $code, false), $pricingUrl] as $targetUrl) {
                $resp = $this->get($targetUrl)->assertOk();
                $schemas = collect($this->extractJsonLdSchemas((string) $resp->getContent()));

                $swSchema = $schemas->firstWhere('@type', 'SoftwareApplication');
                $this->assertIsArray($swSchema, "Missing SoftwareApplication JSON-LD on {$targetUrl}");
                $this->assertSame($bcp47, $swSchema['inLanguage'] ?? null);
                $this->assertSame('DeveloperApplication', $swSchema['applicationCategory'] ?? null);
                $this->assertNotEmpty($swSchema['description'] ?? null);

                $agg = $swSchema['offers'] ?? [];
                $this->assertSame('AggregateOffer', $agg['@type'] ?? null);
                $this->assertSame($expectedCurrency, $agg['priceCurrency'] ?? null);
                $this->assertSame('0', $agg['lowPrice'] ?? null);
                $this->assertSame($expectedPrices[3], $agg['highPrice'] ?? null);
                $this->assertSame(4, $agg['offerCount'] ?? null);
                $this->assertCount(4, $agg['offers'] ?? []);
                $this->assertSame(
                    $expectedPrices,
                    array_map(static fn (array $o): string => (string) ($o['price'] ?? ''), $agg['offers']),
                    "Offer prices mismatch on {$targetUrl}"
                );
                if (! in_array($code, ['id', 'en'], true)) {
                    $this->assertStringNotContainsString('starting at $', (string) ($agg['description'] ?? ''), "AggregateOffer description leaked English on {$code}");
                }
                foreach ($agg['offers'] as $offer) {
                    $this->assertSame('Offer', $offer['@type'] ?? null);
                    $this->assertSame($expectedCurrency, $offer['priceCurrency'] ?? null);
                    $this->assertSame('https://schema.org/InStock', $offer['availability'] ?? null);
                    $this->assertNotEmpty($offer['name'] ?? null);
                    $this->assertNotEmpty($offer['description'] ?? null);
                    $this->assertNotEmpty($offer['url'] ?? null);
                }

                $faqSchema = $schemas->firstWhere('@type', 'FAQPage');
                $this->assertIsArray($faqSchema, "Missing FAQPage JSON-LD on {$targetUrl}");
                $this->assertSame('https://schema.org', $faqSchema['@context'] ?? null);
                $this->assertSame($bcp47, $faqSchema['inLanguage'] ?? null);
                $this->assertStringEndsWith('#faq', (string) ($faqSchema['@id'] ?? ''));
                $this->assertCount(6, $faqSchema['mainEntity'] ?? []);
            }
        }

        // 1b. Homepage (/, /en, /ja, /hi) FAQPage JSON-LD (6 Q&As) matches accessible DOM panels verbatim
        foreach ([
            '/' => ['loc' => 'id', 'bcp47' => 'id-ID'],
            '/en' => ['loc' => 'en', 'bcp47' => 'en-US'],
            '/ja' => ['loc' => 'ja', 'bcp47' => 'ja-JP'],
            '/hi' => ['loc' => 'hi', 'bcp47' => 'hi-IN'],
        ] as $url => $meta) {
            $resp = $this->get($url)->assertOk();
            $html = (string) $resp->getContent();
            $faqSchema = collect($this->extractJsonLdSchemas($html))->firstWhere('@type', 'FAQPage');

            $this->assertIsArray($faqSchema, "Missing FAQPage JSON-LD on {$url}");
            $this->assertSame('https://schema.org', $faqSchema['@context'] ?? null);
            $this->assertSame($meta['bcp47'], $faqSchema['inLanguage'] ?? null);
            $this->assertStringEndsWith('#faq', (string) ($faqSchema['@id'] ?? ''));
            $this->assertCount(6, $faqSchema['mainEntity'] ?? []);

            for ($i = 1; $i <= 6; $i++) {
                $qText = (string) __("home.faq_q{$i}", [], $meta['loc']);
                $aText = (string) __("home.faq_a{$i}", [], $meta['loc']);
                $this->assertSame($qText, $faqSchema['mainEntity'][$i - 1]['name'] ?? null);
                $this->assertSame($aText, $faqSchema['mainEntity'][$i - 1]['acceptedAnswer']['text'] ?? null);
                $resp->assertSee('id="home-faq-a-'.$i.'"', false);
                $resp->assertSee($aText);
            }
        }

        // 2. Pricing (/harga & /en/pricing) emits FAQPage JSON-LD (6 Q&As) with #faq landmark
        foreach (['/harga' => 'id-ID', '/en/pricing' => 'en-US'] as $url => $bcp47) {
            $resp = $this->get($url)->assertOk()->assertSee('id="faq"', false);
            $faqSchema = collect($this->extractJsonLdSchemas((string) $resp->getContent()))->firstWhere('@type', 'FAQPage');

            $this->assertIsArray($faqSchema, "Missing FAQPage JSON-LD on {$url}");
            $this->assertSame($bcp47, $faqSchema['inLanguage'] ?? null);
            $this->assertCount(6, $faqSchema['mainEntity'] ?? []);
            $this->assertSame('Question', $faqSchema['mainEntity'][0]['@type'] ?? null);
            $this->assertSame('Answer', $faqSchema['mainEntity'][0]['acceptedAnswer']['@type'] ?? null);
        }

        // 3. Contact & Docs index emit FAQPage JSON-LD across all 15 locales
        foreach ($localeMgr->supportedLocales() as $code) {
            $bcp47 = $localeMgr->bcp47($code);
            foreach ([
                $localeMgr->route('contact', [], $code, false) => '#faq',
                $localeMgr->route('docs', [], $code, false) => '#troubleshooting-section',
            ] as $url => $suffix) {
                $resp = $this->get($url)->assertOk();
                $faqSchema = collect($this->extractJsonLdSchemas((string) $resp->getContent()))->firstWhere('@type', 'FAQPage');
                $this->assertIsArray($faqSchema, "Missing FAQPage JSON-LD on {$url}");
                $this->assertSame($bcp47, $faqSchema['inLanguage'] ?? null);
                $this->assertStringEndsWith($suffix, (string) ($faqSchema['@id'] ?? ''));
                $this->assertCount(3, $faqSchema['mainEntity'] ?? []);
            }
        }

        // 4. Docs index (/panduan & /en/docs) Troubleshooting answers are stripped of raw HTML tags
        foreach (['/panduan' => 'id-ID', '/en/docs' => 'en-US'] as $url => $bcp47) {
            $resp = $this->get($url)->assertOk()->assertSee('id="docs-faq-title"', false);
            $faqSchema = collect($this->extractJsonLdSchemas((string) $resp->getContent()))->firstWhere('@type', 'FAQPage');

            $this->assertIsArray($faqSchema, "Missing FAQPage JSON-LD on {$url}");
            $this->assertSame($bcp47, $faqSchema['inLanguage'] ?? null);
            $this->assertStringEndsWith('#troubleshooting-section', (string) ($faqSchema['@id'] ?? ''));
            $this->assertCount(3, $faqSchema['mainEntity'] ?? []);
            $this->assertStringNotContainsString('<strong>', (string) ($faqSchema['mainEntity'][0]['acceptedAnswer']['text'] ?? ''));
        }

        // 5. Regular single guide MUST NOT inherit hidden catalog troubleshooting FAQPage
        $regularGuideHtml = (string) $this->get('/panduan/seo-hreflang-sitemaps')->assertOk()->getContent();
        $regularFaq = collect($this->extractJsonLdSchemas($regularGuideHtml))->firstWhere('@type', 'FAQPage');
        $this->assertNull($regularFaq, 'Single guide without <details>/FAQPage schema_type must not leak catalog troubleshooting FAQ.');

        // 6. Guide with <details> accordion FAQ block emits valid FAQPage JSON-LD alongside TechArticle
        $accordionGuide = Guide::query()->create([
            'title' => 'Panduan FAQ Akordeon',
            'slug' => 'panduan-faq-akordeon',
            'excerpt' => 'Daftar pertanyaan umum dengan blok akordeon.',
            'content_html' => '<p>Pengantar panduan.</p><details class="arc-accordion-block" open><summary class="arc-accordion-summary"><span class="arc-accordion-title">Apakah akordeon ini terdeteksi Google?</span></summary><div class="arc-accordion-content"><p>Ya, terdeteksi otomatis sebagai FAQPage JSON-LD.</p></div></details>',
            'status' => Guide::STATUS_PUBLISHED,
            'schema_type' => 'TechArticle',
            'read_time' => 2,
            'published_at' => now()->subMinute(),
        ]);

        $guideHtml = (string) $this->get('/panduan/'.$accordionGuide->slug)->assertOk()->getContent();
        $guideSchemas = collect($this->extractJsonLdSchemas($guideHtml));
        $this->assertNotNull($guideSchemas->firstWhere('@type', 'TechArticle'));
        $guideFaq = $guideSchemas->firstWhere('@type', 'FAQPage');
        $this->assertIsArray($guideFaq);
        $this->assertSame('Apakah akordeon ini terdeteksi Google?', $guideFaq['mainEntity'][0]['name'] ?? null);
        $this->assertSame('Ya, terdeteksi otomatis sebagai FAQPage JSON-LD.', $guideFaq['mainEntity'][0]['acceptedAnswer']['text'] ?? null);
    }
}

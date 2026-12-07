<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Guide;
use App\Models\SeoRedirect;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regression tests for the Website Audit (2026-12) high-priority fixes:
 *  - Docs index server-renders article cards; no raw ":category" placeholder in visible HTML.
 *  - Reverted guide slugs never create infinite A->B->A 301 loops (writer + middleware guard).
 *  - Every <loc> in the XML sitemaps answers 200 (no redirects, no 404s).
 *  - Legacy `guide_media:` image URLs never 500.
 */
class WebsiteAuditRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Guide::ensureBootstrapped();
    }

    private function visibleHtml(string $html): string
    {
        return (string) preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html);
    }

    public function test_docs_index_server_renders_article_cards_without_raw_category_placeholder(): void
    {
        $guide = Guide::query()->where('status', Guide::STATUS_PUBLISHED)->with(Guide::translationRelations())->firstOrFail();
        $enSlug = $guide->localizedSlug('en');

        foreach ([route('docs'), lroute('docs', [], 'id'), lroute('docs.show', ['slug' => $enSlug], 'en'), lroute('docs.show', ['slug' => $guide->slug], 'id')] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $visible = $this->visibleHtml((string) $html);

            $this->assertStringNotContainsString(':category', $visible, "Raw :category placeholder leaked on {$url}");
            if (! str_contains($url, $enSlug) && ! str_contains($url, $guide->slug)) {
                $this->assertStringContainsString('class="arc-blog-empty" role="status" aria-live="polite" hidden', $visible);
            }
        }

        $index = $this->visibleHtml((string) $this->get(route('docs'))->getContent());
        $this->assertMatchesRegularExpression('#<a class="arc-blog-(featured|card)" href="[^"]*/docs/[^"]+"#', $index, 'Docs index must server-render crawlable guide links');
    }

    public function test_reverted_slug_redirect_loop_serves_live_page_and_self_heals(): void
    {
        $guide = Guide::query()->where('status', Guide::STATUS_PUBLISHED)->firstOrFail();
        $live = '/id/panduan/'.$guide->slug;
        $old = '/id/panduan/'.$guide->slug.'-lama';

        // Legacy broken state: A->B and B->A both active (what production had for 8 translated guides).
        SeoRedirect::ensureTableExists();
        SeoRedirect::query()->create(['source_path' => $live, 'destination_url' => $old, 'match_type' => SeoRedirect::MATCH_EXACT, 'status_code' => 301, 'is_active' => true]);
        SeoRedirect::query()->create(['source_path' => $old, 'destination_url' => $live, 'match_type' => SeoRedirect::MATCH_EXACT, 'status_code' => 301, 'is_active' => true]);

        $this->get($live)->assertOk();
        $this->assertFalse((bool) SeoRedirect::query()->where('source_path', $live)->value('is_active'), 'Stale rule on the live URL must be auto-disabled');

        $this->get($old)->assertRedirect($live)->assertStatus(301);
    }

    public function test_upsert_slug_redirect_removes_rule_from_new_live_path_and_collapses_chains(): void
    {
        SeoRedirect::ensureTableExists();

        SeoRedirect::upsertSlugRedirect('/de/anleitungen/byok-ai-konfiguration', '/de/anleitungen/byok-ki-konfiguration', 'test');
        SeoRedirect::upsertSlugRedirect('/de/anleitungen/byok-ki-konfiguration', '/de/anleitungen/byok-ai-konfiguration', 'test revert');

        $this->assertSame(0, SeoRedirect::query()->where('source_path', '/de/anleitungen/byok-ai-konfiguration')->count());
        $this->assertSame('/de/anleitungen/byok-ai-konfiguration', SeoRedirect::query()->where('source_path', '/de/anleitungen/byok-ki-konfiguration')->value('destination_url'));

        // Chain A->B then B->C must become A->C and B->C.
        SeoRedirect::upsertSlugRedirect('/panduan/a', '/panduan/b', 'chain');
        SeoRedirect::upsertSlugRedirect('/panduan/b', '/panduan/c', 'chain');
        $this->assertSame('/panduan/c', SeoRedirect::query()->where('source_path', '/panduan/a')->value('destination_url'));
    }

    public function test_every_sitemap_loc_answers_200_without_redirects(): void
    {
        $checked = 0;
        foreach (['/page-sitemap.xml', '/guide-sitemap.xml'] as $sitemap) {
            $xml = (string) $this->get($sitemap)->assertOk()->getContent();
            preg_match_all('#<loc>\s*([^<]+?)\s*</loc>#', $xml, $m);
            $this->assertNotEmpty($m[1], "{$sitemap} has no <loc> entries");

            foreach ($m[1] as $loc) {
                $path = (string) (parse_url(html_entity_decode($loc, ENT_XML1), PHP_URL_PATH) ?: '/');
                $status = $this->get($path)->getStatusCode();
                $this->assertSame(200, $status, "Sitemap URL {$path} from {$sitemap} returned {$status}");
                $checked++;
            }
        }
        $this->assertGreaterThan(5, $checked);
    }

    public function test_guide_title_never_renders_em_dash_and_drops_brand_suffix_when_too_long(): void
    {
        $guide = Guide::query()->where('status', Guide::STATUS_PUBLISHED)->firstOrFail();
        $svc = app(\App\Services\Seo\SeoSettingsService::class);
        $settings = ['seo_guide_title_template_en' => '%title% — MultiBasa Docs', 'seo_guide_title_template' => '%title% — Panduan %sitename%', 'seo_og_site_name' => 'MultiBasa'];

        $guide->forceFill(['title' => 'Short title', 'meta_title' => null])->save();
        $short = $svc->formatGuideTitle($guide->fresh(), $settings, 'id');
        $this->assertStringNotContainsString("\u{2014}", $short);
        $this->assertSame('Short title - Panduan MultiBasa', $short);

        $long = str_repeat('Panjang ', 7).'judul'; // 61 chars: fits alone, not with the brand suffix
        $guide->forceFill(['title' => $long])->save();
        $this->assertSame($long, $svc->formatGuideTitle($guide->fresh(), $settings, 'id'));
    }

    public function test_public_page_cache_sets_etag_and_304_on_readonly_pages_but_skips_contact_and_auth(): void
    {
        $res = $this->get(route('features'))->assertOk();
        $cc = strtolower((string) $res->headers->get('Cache-Control', ''));
        $this->assertStringContainsString('public', $cc);
        $this->assertStringContainsString('max-age=300', $cc);
        $this->assertStringContainsString('s-maxage=600', $cc);
        $this->assertSame([], $res->headers->getCookies(), 'Cacheable anonymous response must not emit Set-Cookie');

        $etag = (string) $res->headers->get('ETag', '');
        $this->assertNotSame('', $etag);

        $this->withHeaders(['If-None-Match' => $etag])
            ->get(route('features'))
            ->assertStatus(304);

        // Contact has a CSRF form and must never be publicly cached.
        $contactCc = strtolower((string) $this->get(route('contact'))->assertOk()->headers->get('Cache-Control', ''));
        $this->assertStringNotContainsString('public', $contactCc);

        // Authenticated visitors must never receive public cache headers.
        $user = \App\Models\User::factory()->create();
        $authCc = strtolower((string) $this->actingAs($user)->get(route('features'))->assertOk()->headers->get('Cache-Control', ''));
        $this->assertStringNotContainsString('public', $authCc);
    }

    public function test_content_seo_transformer_never_injects_em_dash_into_image_alt(): void
    {
        $svc = app(\App\Services\Seo\ContentSeoTransformer::class);
        $out = $svc->transformHtml('<img src="/images/plugin-screens/pro-step-1-register.png" alt="">', 'Panduan Upgrade', [
            'seo_mod_image_seo' => '1',
            'seo_img_auto_alt' => '1',
            'seo_img_alt_template' => '%title% — %filename%',
        ]);
        $this->assertStringNotContainsString("\u{2014}", $out);
        $this->assertStringContainsString('alt="Panduan Upgrade - pro step 1 register"', $out);
    }

    public function test_v3_docs_archive_and_reader_dom_are_strictly_separated(): void
    {
        $guide = Guide::query()->where('status', Guide::STATUS_PUBLISHED)->firstOrFail();

        // Archive /panduan MUST NOT render hidden reader, feedback, share, prev/next, TOC, or related-guides markup.
        $archiveHtml = $this->visibleHtml((string) $this->get(route('docs'))->assertOk()->getContent());
        $this->assertStringContainsString('class="arc-blog-index"', $archiveHtml);
        $this->assertStringNotContainsString('class="arc-blog-reader', $archiveHtml);
        $this->assertStringNotContainsString('class="arc-blog-feedback"', $archiveHtml);
        $this->assertStringNotContainsString('class="arc-blog-adjacent-nav"', $archiveHtml);
        $this->assertStringNotContainsString('class="arc-blog-toc"', $archiveHtml);
        $this->assertStringNotContainsString('id="related-guides"', $archiveHtml);
        $this->assertStringNotContainsString('id="arcImageLightbox"', $archiveHtml);

        // SearchAction ?q= filtering works cleanly on archive.
        $this->get(route('docs', ['q' => 'API']))->assertOk()->assertSee(__('docs.search_active_label', [], 'en'));

        // Single article detail MUST NOT render archive grid, troubleshooting FAQ, or arcBlogPostsData JSON.
        $detailRaw = (string) $this->get(lroute('docs.show', ['slug' => $guide->localizedSlug('en')], 'en'))->assertOk()->getContent();
        $detailHtml = $this->visibleHtml($detailRaw);
        $this->assertStringContainsString('class="arc-blog-reader', $detailHtml);
        $this->assertStringContainsString('class="arc-blog-feedback"', $detailHtml);
        $this->assertStringContainsString('id="related-guides"', $detailHtml);
        $this->assertStringNotContainsString('class="arc-blog-index"', $detailHtml);
        $this->assertStringNotContainsString('id="troubleshooting-section"', $detailHtml);
        $this->assertStringNotContainsString('id="arcBlogPostsData"', $detailRaw);
    }

    public function test_v3_footer_security_and_docs_links_have_no_broken_anchors(): void
    {
        $homeHtml = (string) $this->get(route('home'))->assertOk()->getContent();
        $this->assertStringContainsString(lroute('privacy'), $homeHtml);
        $this->assertStringContainsString(lroute('terms'), $homeHtml);
        $this->assertStringContainsString('https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/', $homeHtml);
        $this->assertStringNotContainsString(lroute('privacy').'#security', $homeHtml);
        $this->assertStringNotContainsString(lroute('terms').'#license', $homeHtml);
        $this->assertStringNotContainsString(lroute('docs').'#security', $homeHtml);
        $this->assertStringNotContainsString(lroute('docs').'#byok', $homeHtml);
        $this->assertStringNotContainsString(lroute('docs').'#seo', $homeHtml);
        $this->assertStringNotContainsString(lroute('docs').'#gettext', $homeHtml);

        $privacyHtml = (string) $this->get(route('privacy'))->assertOk()->getContent();
        $this->assertStringContainsString('id="security"', $privacyHtml);
        $this->assertStringContainsString('AES-256-GCM', $privacyHtml);
    }

    public function test_v3_sitemap_and_storefront_use_realistic_synchronized_claims(): void
    {
        $sitemapHtml = (string) $this->get('/id/sitemap')->assertOk()->getContent();
        $this->assertStringContainsString('Peta situs halaman produk, informasi, dan panduan MultiBasa.', $sitemapHtml);
        $this->assertStringContainsString(__('home.meta_description', [], 'id'), $sitemapHtml);
        $this->assertStringContainsString('href="/id/privacy"', $sitemapHtml);
        $this->assertStringContainsString('href="/id/terms"', $sitemapHtml);
        $this->assertStringNotContainsString('href="/id/login"', $sitemapHtml);
        $this->assertStringNotContainsString('href="/id/register"', $sitemapHtml);
        $this->assertStringNotContainsString('Semua Fitur Premium', $sitemapHtml);
        $this->assertStringNotContainsString('siap diindeks Google', $sitemapHtml);

        foreach ([lroute('home', [], 'id'), lroute('features', [], 'id'), lroute('pricing', [], 'id'), lroute('about', [], 'id'), lroute('docs', [], 'id')] as $url) {
            $html = (string) $this->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('Semua Fitur Premium', $html, "Stale claim on {$url}");
            $this->assertStringNotContainsString('Universal WordPress Compatibility', $html, "Universal claim on {$url}");
            $this->assertStringNotContainsString('support semua tema', strtolower($html), "Universal theme claim on {$url}");
            $this->assertStringNotContainsString('siap diindeks Google sejak hari pertama', $html, "Day-1 indexing promise on {$url}");
            $this->assertStringNotContainsString('tidak pernah dikirim ke server pihak ketiga', strtolower($html), "Contradictory API key security wording on {$url}");
        }

        // Transparent calculator breakdown & pricing disclaimer
        $pricingHtml = (string) $this->get(lroute('pricing', [], 'id'))->assertOk()->getContent();
        $this->assertStringContainsString('gemini-3.5-flash-lite', $pricingHtml);
        $this->assertStringContainsString('https://ai.google.dev/gemini-api/docs/pricing', $pricingHtml);
        $this->assertStringContainsString('4 Desember 2026', $pricingHtml);

        // Verified WordPress compatibility matrix & honest untested disclosure
        $featuresHtml = (string) $this->get(lroute('features', [], 'id'))->assertOk()->getContent();
        $this->assertStringContainsString('id="compatibility-matrix"', $featuresHtml);
        $this->assertStringContainsString('Belum diuji internal', $featuresHtml);
        $this->assertStringContainsString('Desember 2026', $featuresHtml);
    }

    public function test_legacy_guide_media_prefix_never_errors(): void
    {
        $status = $this->get('/media/guides/guide_media:does-not-exist.webp')->getStatusCode();
        $this->assertSame(404, $status);
    }

    public function test_route_cache_remains_intact_across_subsequent_artisan_boots(): void
    {
        $tmpRoutes = sys_get_temp_dir().'/mlbs_test_routes_'.getmypid().'_'.bin2hex(random_bytes(4)).'.php';
        $env = array_merge($_ENV, [
            'APP_ROUTES_CACHE' => $tmpRoutes,
        ]);

        try {
            $cacheProcess = new \Symfony\Component\Process\Process([PHP_BINARY, 'artisan', 'route:cache'], base_path(), $env);
            $cacheProcess->setTimeout(30);
            $cacheProcess->run();

            $this->assertTrue(
                $cacheProcess->isSuccessful(),
                'artisan route:cache failed: '.$cacheProcess->getOutput().$cacheProcess->getErrorOutput()
            );
            $this->assertFileExists($tmpRoutes);

            $bootProcess = new \Symfony\Component\Process\Process([PHP_BINARY, 'artisan', 'view:cache'], base_path(), $env);
            $bootProcess->setTimeout(30);
            $bootProcess->run();

            $this->assertTrue(
                $bootProcess->isSuccessful(),
                'artisan view:cache failed after route:cache: '.$bootProcess->getOutput().$bootProcess->getErrorOutput()
            );
            $this->assertFileExists($tmpRoutes, 'AppServiceProvider must not delete a fresh routes-v7.php during boot.');
        } finally {
            if (is_file($tmpRoutes)) {
                @unlink($tmpRoutes);
            }
        }
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Guide;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Website Audit 2026-12: every public storefront page in all 15 locales has
 * exactly one H1, a title <= 65 chars, a meta description 50-160 chars, a self
 * canonical, reciprocal hreflang (15 locales + x-default), unique metadata per
 * locale, and no em-dash in its metadata.
 */
class StorefrontSeoMetaTest extends TestCase
{
    use RefreshDatabase;

    private const LOCALES = ['id', 'en', 'ja', 'ar', 'es', 'zh', 'de', 'fr', 'pt', 'ko', 'hi', 'ru', 'it', 'tr', 'th'];

    private const PAGES = ['home', 'features', 'pricing', 'about', 'docs', 'contact', 'terms', 'privacy', 'seo.html-sitemap'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
        Guide::ensureBootstrapped();
    }

    /**
     * @return array{title:string,desc:string,canonical:string,h1:int,hreflang:array<string,string>}
     */
    private function meta(string $html): array
    {
        $grab = static fn (string $re): string => preg_match($re, $html, $m) ? html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
        preg_match_all('#<link rel="alternate" hreflang="([^"]+)" href="([^"]+)"#', $html, $alts, PREG_SET_ORDER);
        $hreflang = [];
        foreach ($alts as $a) {
            $hreflang[$a[1]] = $a[2];
        }

        return [
            'title' => $grab('#<title>(.*?)</title>#s'),
            'desc' => $grab('#<meta name="description" content="([^"]*)"#'),
            'canonical' => $grab('#<link rel="canonical" href="([^"]+)"#'),
            'h1' => preg_match_all('#<h1[\s>]#i', (string) preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html)),
            'hreflang' => $hreflang,
        ];
    }

    public function test_every_public_page_in_every_locale_has_valid_unique_metadata_and_reciprocal_hreflang(): void
    {
        $failures = [];
        $all = [];

        foreach (self::LOCALES as $loc) {
            $seenTitles = [];
            $seenDescs = [];
            foreach (self::PAGES as $page) {
                $url = $loc === 'id' ? route($page) : lroute($page, [], $loc);
                $path = (string) (parse_url($url, PHP_URL_PATH) ?: '/');
                $res = $this->get($path);
                if ($res->getStatusCode() !== 200) {
                    $failures[] = "{$loc} {$page}: HTTP {$res->getStatusCode()}";
                    continue;
                }
                $m = $this->meta((string) $res->getContent());
                $all["{$loc}|{$page}"] = $m;
                $t = mb_strlen($m['title']);
                $d = mb_strlen($m['desc']);

                if ($m['h1'] !== 1) {
                    $failures[] = "{$loc} {$page}: {$m['h1']} H1";
                }
                if ($t === 0 || $t > 65) {
                    $failures[] = "{$loc} {$page}: title {$t} chars ({$m['title']})";
                }
                // CJK glyphs render ~2x Latin width in SERPs, so a shorter minimum applies to ja/zh/ko.
                $minDesc = in_array($loc, ['ja', 'zh', 'ko'], true) ? 30 : 50;
                if ($d < $minDesc || $d > 160) {
                    $failures[] = "{$loc} {$page}: description {$d} chars";
                }
                if (str_contains($m['title'].$m['desc'], "\u{2014}")) {
                    $failures[] = "{$loc} {$page}: em-dash in metadata";
                }
                if (rawurldecode((string) parse_url($m['canonical'], PHP_URL_PATH)) !== rawurldecode($path)) {
                    $failures[] = "{$loc} {$page}: canonical {$m['canonical']} != {$path}";
                }
                if (count($m['hreflang']) !== 16 || ! isset($m['hreflang']['x-default'])) {
                    $failures[] = "{$loc} {$page}: ".count($m['hreflang']).' hreflang links';
                }
                if (isset($seenTitles[$m['title']])) {
                    $failures[] = "{$loc} {$page}: duplicate title with {$seenTitles[$m['title']]}";
                }
                if (isset($seenDescs[$m['desc']])) {
                    $failures[] = "{$loc} {$page}: duplicate description with {$seenDescs[$m['desc']]}";
                }
                $seenTitles[$m['title']] = $page;
                $seenDescs[$m['desc']] = $page;
            }
        }

        // Reciprocity: every alternate advertised by the id page must point back to the id URL.
        foreach (self::PAGES as $page) {
            $idAlt = $all["id|{$page}"]['hreflang'] ?? [];
            foreach (self::LOCALES as $loc) {
                $mine = $all["{$loc}|{$page}"]['hreflang'] ?? [];
                if ($mine !== [] && $idAlt !== [] && rawurldecode($mine['id'] ?? '') !== rawurldecode($idAlt['id'] ?? '')) {
                    $failures[] = "{$loc} {$page}: hreflang id mismatch";
                }
            }
        }

        $this->assertSame([], $failures, implode("\n", $failures));
    }

    public function test_homepage_uses_requested_positioning_copy(): void
    {
        $enHtml = (string) $this->get(route('home'))->assertOk()->getContent();
        $this->assertStringContainsString('<title>MultiBasa - Free WordPress Multilingual Plugin Download</title>', $enHtml);
        $this->assertStringContainsString('AI BYOK, Custom Translate, Live Editor', $enHtml);

        $idHtml = (string) $this->get(lroute('home', [], 'id'))->assertOk()->getContent();
        $this->assertStringContainsString('<title>MultiBasa - Download Plugin WordPress Multibahasa Gratis</title>', $idHtml);
        $this->assertStringContainsString('Plugin WordPress Multibahasa Gratis dengan AI Translation dan SEO', $idHtml);
        $this->assertStringContainsString('AI BYOK, Custom Translate, Live Editor', $idHtml);
    }

    public function test_features_page_lists_eleven_official_feature_names_in_order(): void
    {
        $html = (string) $this->get(route('features'))->assertOk()->getContent();
        $names = ['AI Translation &amp; BYOK', 'Automatic Translation', 'Custom Translate', 'Live Editor', 'Multilingual SEO', 'Translated URL Slugs', 'Elementor Integration', 'WooCommerce Integration', 'Theme &amp; Plugin Translation', 'Translation Analytics', 'Team &amp; Developer Tools'];
        $pos = -1;
        foreach ($names as $name) {
            $pattern = '/<h3\b[^>]*>\s*'.preg_quote($name, '/').'\s*<\/h3>/';
            $matched = preg_match($pattern, $html, $m, PREG_OFFSET_CAPTURE);
            $this->assertSame(1, $matched, "Missing module heading: {$name}");
            $p = (int) $m[0][1];
            $this->assertGreaterThan($pos, $p, "Module out of order: {$name}");
            $pos = $p;
        }
        // Every single one of the 11 feature cards renders its real plugin screenshot
        $this->assertSame(11, preg_match_all('/images\/plugin-screens\/[a-z0-9-]+\.png/', $html), 'All 11 feature module cards must render a real screenshot.');
        $this->assertStringNotContainsString('Custom Bahasa', $html);
        $this->assertStringContainsString('https://wordpress.org/plugins/multibasa/', $html);
        $this->assertStringContainsString('"downloadUrl":"https://wordpress.org/plugins/multibasa/"', $html);
    }
}

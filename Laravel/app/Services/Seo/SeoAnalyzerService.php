<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Guide;
use App\Models\Seo404Log;
use App\Models\SeoRedirect;
use Illuminate\Support\Facades\Http;

class SeoAnalyzerService
{
    public function __construct(
        private readonly SeoSettingsService $seo,
        private readonly ContentSeoTransformer $transformer,
    ) {}

    /**
     * Run comprehensive technical SEO health audit across Storefront & published Guides.
     *
     * @return array{
     *     score: int,
     *     passed: int,
     *     warnings: int,
     *     critical: int,
     *     checks: list<array{key: string, status: string, title: string, detail: string, action_url: string, action_label: string}>,
     *     summary: array{guides_published: int, avg_guide_score: int, active_redirects: int, open_404_count: int}
     * }
     */
    public function auditSite(): array
    {
        Guide::ensureBootstrapped();
        SeoRedirect::ensureTableExists();
        Seo404Log::ensureTableExists();

        $settings = $this->seo->allSettings();
        $checks = [];

        $metaTitle = trim((string) ($settings['meta_title'] ?? SeoSettingsService::DEFAULT_SITE_TITLE));
        $titleLen = mb_strlen($metaTitle);
        $checks[] = [
            'key' => 'global_title',
            'category' => __('seo_analyzer.cat_basic'),
            'status' => ($titleLen >= 25 && $titleLen <= 65) ? 'pass' : 'warn',
            'title' => __('seo_analyzer.chk_title_title'),
            'detail' => __('seo_analyzer.chk_title_detail', ['len' => $titleLen]),
            'action_url' => lroute('admin.seo.meta'),
            'action_label' => __('seo_analyzer.chk_title_action'),
        ];

        $metaDesc = trim((string) ($settings['meta_description'] ?? SeoSettingsService::DEFAULT_SITE_DESCRIPTION));
        $descLen = mb_strlen($metaDesc);
        $descOk = $descLen >= 110 && $descLen <= 165;
        $checks[] = [
            'key' => 'global_desc',
            'category' => __('seo_analyzer.cat_basic'),
            'status' => $descOk ? 'pass' : ($descLen === 0 ? 'critical' : 'warn'),
            'title' => __('seo_analyzer.chk_desc_title'),
            'detail' => $descLen === 0 ? __('seo_analyzer.chk_desc_empty') : __('seo_analyzer.chk_desc_detail', ['len' => $descLen]),
            'action_url' => lroute('admin.seo.meta'),
            'action_label' => __('seo_analyzer.chk_desc_action'),
        ];

        $ogImage = trim((string) ($settings['og_image_url'] ?? ''));
        $checks[] = [
            'key' => 'og_image',
            'category' => __('seo_analyzer.cat_basic'),
            'status' => ($this->seo->isModuleEnabled('seo_mod_social', $settings) && $ogImage !== '') ? 'pass' : 'warn',
            'title' => __('seo_analyzer.chk_og_title'),
            'detail' => $ogImage !== '' ? __('seo_analyzer.chk_og_set', ['url' => $ogImage]) : __('seo_analyzer.chk_og_unset'),
            'action_url' => lroute('admin.seo.social'),
            'action_label' => __('seo_analyzer.chk_og_action'),
        ];

        $robotsContent = $this->seo->generateRobotsTxt($settings);
        $blocksRoot = preg_match('/User-agent:\s*\*[\s\S]*?Disallow:\s*\/\s*($|\n)/i', $robotsContent) === 1;
        $checks[] = [
            'key' => 'robots_txt',
            'category' => __('seo_analyzer.cat_advanced'),
            'status' => (! $this->seo->isModuleEnabled('seo_mod_robots', $settings) || $blocksRoot) ? 'critical' : 'pass',
            'title' => __('seo_analyzer.chk_robots_title'),
            'detail' => $blocksRoot ? __('seo_analyzer.chk_robots_blocked') : __('seo_analyzer.chk_robots_ok'),
            'action_url' => lroute('admin.seo.robots'),
            'action_label' => __('seo_analyzer.chk_robots_action'),
        ];

        $canonicalBase = $this->seo->canonicalBase($settings);
        $canonicalHost = strtolower((string) parse_url($canonicalBase, PHP_URL_HOST));
        $isLocalHost = $canonicalHost === '' || in_array($canonicalHost, ['localhost', '127.0.0.1', '::1'], true)
            || str_ends_with($canonicalHost, '.local') || str_ends_with($canonicalHost, '.test');
        $httpsOk = $isLocalHost || str_starts_with(strtolower($canonicalBase), 'https://');
        $checks[] = [
            'key' => 'https_canonical',
            'category' => __('seo_analyzer.cat_tech_security'),
            'status' => $httpsOk ? 'pass' : 'critical',
            'title' => __('seo_analyzer.chk_https_title'),
            'detail' => $httpsOk
                ? __('seo_analyzer.chk_https_ok', ['base' => $canonicalBase])
                : __('seo_analyzer.chk_https_bad', ['base' => $canonicalBase]),
            'action_url' => lroute('admin.seo.meta'),
            'action_label' => __('seo_analyzer.chk_https_action'),
        ];

        $sitemapOn = $this->seo->isModuleEnabled('seo_mod_sitemap', $settings);
        $htmlSitemapOn = $this->seo->isHtmlSitemapEnabled($settings);
        $checks[] = [
            'key' => 'sitemap_xml',
            'category' => __('seo_analyzer.cat_advanced'),
            'status' => $sitemapOn ? 'pass' : 'critical',
            'title' => __('seo_analyzer.chk_sitemap_title'),
            'detail' => $sitemapOn
                ? __('seo_analyzer.chk_sitemap_ok', ['html_note' => $htmlSitemapOn ? __('seo_analyzer.chk_sitemap_html_note') : '.'])
                : __('seo_analyzer.chk_sitemap_off'),
            'action_url' => lroute('admin.seo.sitemap'),
            'action_label' => __('seo_analyzer.chk_sitemap_action'),
        ];

        $llmsOn = $this->seo->isModuleEnabled('seo_mod_llms', $settings);
        $checks[] = [
            'key' => 'llms_txt',
            'category' => __('seo_analyzer.cat_advanced'),
            'status' => $llmsOn ? 'pass' : 'warn',
            'title' => __('seo_analyzer.chk_llms_title'),
            'detail' => $llmsOn ? __('seo_analyzer.chk_llms_ok') : __('seo_analyzer.chk_llms_off'),
            'action_url' => lroute('admin.seo.llms'),
            'action_label' => __('seo_analyzer.chk_llms_action'),
        ];

        $schemaOn = $this->seo->isModuleEnabled('seo_mod_schema', $settings);
        $checks[] = [
            'key' => 'schema_jsonld',
            'category' => __('seo_analyzer.cat_advanced'),
            'status' => $schemaOn ? 'pass' : 'warn',
            'title' => __('seo_analyzer.chk_schema_title'),
            'detail' => $schemaOn ? __('seo_analyzer.chk_schema_ok') : __('seo_analyzer.chk_schema_off'),
            'action_url' => lroute('admin.seo.schema'),
            'action_label' => __('seo_analyzer.chk_schema_action'),
        ];

        $xRobotsOn = $this->seo->isModuleEnabled('seo_mod_x_robots_private', $settings);
        $checks[] = [
            'key' => 'x_robots_private',
            'category' => __('seo_analyzer.cat_security'),
            'status' => $xRobotsOn ? 'pass' : 'warn',
            'title' => __('seo_analyzer.chk_xrobots_title'),
            'detail' => $xRobotsOn ? __('seo_analyzer.chk_xrobots_ok') : __('seo_analyzer.chk_xrobots_off'),
            'action_url' => lroute('admin.seo.meta'),
            'action_label' => __('seo_analyzer.chk_xrobots_action'),
        ];

        $linkReport = $this->transformer->analyzeSiteLinks();
        $brokenCount = (int) $linkReport['totals']['broken_count'];
        $checks[] = [
            'key' => 'broken_links',
            'category' => __('seo_analyzer.cat_security'),
            'status' => $brokenCount === 0 ? 'pass' : 'critical',
            'title' => __('seo_analyzer.chk_links_title'),
            'detail' => $brokenCount === 0 ? __('seo_analyzer.chk_links_ok') : __('seo_analyzer.chk_links_bad', ['count' => $brokenCount]),
            'action_url' => lroute('admin.seo.links-images'),
            'action_label' => __('seo_analyzer.chk_links_action'),
        ];

        $missingKwCount = Guide::published()->where(function ($q): void {
            $q->whereNull('focus_keywords')->orWhere('focus_keywords', '');
        })->count();
        $checks[] = [
            'key' => 'guide_focus_keywords',
            'category' => __('seo_analyzer.cat_basic'),
            'status' => $missingKwCount === 0 ? 'pass' : 'warn',
            'title' => __('seo_analyzer.chk_kw_title'),
            'detail' => $missingKwCount === 0 ? __('seo_analyzer.chk_kw_ok') : __('seo_analyzer.chk_kw_bad', ['count' => $missingKwCount]),
            'action_url' => lroute('admin.seo.bulk-editor', ['filter' => 'missing_kw']),
            'action_label' => __('seo_analyzer.chk_kw_action'),
        ];

        $open404Count = Seo404Log::query()->count();
        $checks[] = [
            'key' => 'monitor_404',
            'category' => __('seo_analyzer.cat_security'),
            'status' => $open404Count === 0 ? 'pass' : 'warn',
            'title' => __('seo_analyzer.chk_404_title'),
            'detail' => $open404Count === 0 ? __('seo_analyzer.chk_404_ok') : __('seo_analyzer.chk_404_bad', ['count' => $open404Count]),
            'action_url' => lroute('admin.seo.redirects'),
            'action_label' => __('seo_analyzer.chk_404_action'),
        ];

        $publishedGuides = Guide::published()->get(['id', 'seo_score']);
        $avgGuideScore = $publishedGuides->isNotEmpty() ? (int) round($publishedGuides->avg('seo_score')) : 0;

        $passed = count(array_filter($checks, static fn (array $c): bool => $c['status'] === 'pass'));
        $warnings = count(array_filter($checks, static fn (array $c): bool => $c['status'] === 'warn'));
        $critical = count(array_filter($checks, static fn (array $c): bool => $c['status'] === 'critical'));

        $points = ($passed * 100) + ($warnings * 55);
        $siteScore = (int) round($points / max(1, count($checks)));

        return [
            'score' => $siteScore,
            'passed' => $passed,
            'warnings' => $warnings,
            'critical' => $critical,
            'checks' => $checks,
            'summary' => [
                'guides_published' => $publishedGuides->count(),
                'avg_guide_score' => $avgGuideScore,
                'active_redirects' => SeoRedirect::query()->where('is_active', true)->count(),
                'open_404_count' => $open404Count,
            ],
        ];
    }

    /**
     * SSRF-hardened Competitor SEO Analyzer (PRO).
     *
     * @return array{ok: bool, message: string, data?: array<string, mixed>}
     */
    public function analyzeCompetitorUrl(string $url): array
    {
        $url = trim($url);
        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return ['ok' => false, 'message' => __('seo_analyzer.comp_invalid_scheme')];
        }

        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return ['ok' => false, 'message' => __('seo_analyzer.comp_ssrf_local')];
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (@gethostbynamel($host) ?: []);
        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return ['ok' => false, 'message' => __('seo_analyzer.comp_ssrf_private')];
            }
        }

        try {
            $resp = Http::timeout(6)
                ->withHeaders(['User-Agent' => 'MultiBasa-CompetitorAnalyzer/1.0'])
                ->get($url);

            if (! $resp->successful()) {
                return ['ok' => false, 'message' => __('seo_analyzer.comp_http_err', ['status' => $resp->status()])];
            }

            $html = substr((string) $resp->body(), 0, 524288);
            preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $tM);
            preg_match('/<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']*)["\']/is', $html, $dM);
            preg_match('/<link[^>]+rel=["\']canonical["\'][^>]+href=["\']([^"\']*)["\']/is', $html, $cM);
            preg_match('/<meta[^>]+property=["\']og:title["\'][^>]+content=["\']([^"\']*)["\']/is', $html, $ogTM);
            preg_match_all('/<h1\b[^>]*>/i', $html, $h1M);
            preg_match_all('/<h2\b[^>]*>/i', $html, $h2M);
            preg_match_all('/<script[^>]*type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $schemaM);

            $schemaTypes = [];
            foreach ($schemaM[1] ?? [] as $rawJson) {
                $decoded = json_decode(trim((string) $rawJson), true);
                if (is_array($decoded) && ! empty($decoded['@type'])) {
                    $schemaTypes[] = is_array($decoded['@type']) ? implode(',', $decoded['@type']) : (string) $decoded['@type'];
                }
            }

            $title = html_entity_decode(trim((string) ($tM[1] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $desc = html_entity_decode(trim((string) ($dM[1] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $h1Count = count($h1M[0] ?? []);
            $h2Count = count($h2M[0] ?? []);

            $score = 0;
            $score += ($title !== '' && mb_strlen($title) <= 65) ? 25 : ($title !== '' ? 15 : 0);
            $score += ($desc !== '' && mb_strlen($desc) >= 90) ? 25 : ($desc !== '' ? 15 : 0);
            $score += ($h1Count === 1) ? 20 : ($h1Count > 0 ? 10 : 0);
            $score += ($h2Count >= 2) ? 15 : 5;
            $score += ($schemaTypes !== []) ? 15 : 0;

            return [
                'ok' => true,
                'message' => __('seo_analyzer.comp_done'),
                'data' => [
                    'url' => $url,
                    'title' => $title ?: __('seo_analyzer.comp_no_title'),
                    'description' => $desc ?: __('seo_analyzer.comp_no_desc'),
                    'canonical' => trim((string) ($cM[1] ?? '-')),
                    'og_title' => trim((string) ($ogTM[1] ?? '-')),
                    'h1_count' => $h1Count,
                    'h2_count' => $h2Count,
                    'schema_types' => $schemaTypes,
                    'score' => min(100, $score),
                ],
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => __('seo_analyzer.comp_failed', ['error' => $e->getMessage()])];
        }
    }
}

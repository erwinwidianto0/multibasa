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

        $metaTitle = trim((string) ($settings['meta_title'] ?? 'MultiBasa: Plugin Terjemahan AI WordPress BYOK'));
        $checks[] = [
            'key' => 'global_title',
            'status' => ($metaTitle !== '' && mb_strlen($metaTitle) <= 65) ? 'pass' : 'warn',
            'title' => 'Global Meta Title Default',
            'detail' => mb_strlen($metaTitle).' karakter (target <= 65 karakter).',
            'action_url' => route('admin.seo.meta'),
            'action_label' => 'Edit Meta Tag',
        ];

        $metaDesc = trim((string) ($settings['meta_description'] ?? ''));
        $descOk = $metaDesc !== '' && mb_strlen($metaDesc) >= 110 && mb_strlen($metaDesc) <= 165;
        $checks[] = [
            'key' => 'global_desc',
            'status' => $descOk ? 'pass' : ($metaDesc === '' ? 'critical' : 'warn'),
            'title' => 'Global Meta Description Default',
            'detail' => $metaDesc === '' ? 'Belum diisi.' : mb_strlen($metaDesc).' karakter (target 110–165 karakter).',
            'action_url' => route('admin.seo.meta'),
            'action_label' => 'Lengkapi Deskripsi',
        ];

        $robotsContent = $this->seo->generateRobotsTxt($settings);
        $blocksRoot = preg_match('/User-agent:\s*\*[\s\S]*?Disallow:\s*\/\s*($|\n)/i', $robotsContent) === 1;
        $checks[] = [
            'key' => 'robots_txt',
            'status' => (! $this->seo->isModuleEnabled('seo_mod_robots', $settings) || $blocksRoot) ? 'critical' : 'pass',
            'title' => 'Robots.txt & Pengindeksan Publik',
            'detail' => $blocksRoot ? 'KRITIS: Disallow: / aktif dan memblokir seluruh mesin pencari!' : 'Robots.txt aktif dan mengizinkan crawling.',
            'action_url' => route('admin.seo.robots'),
            'action_label' => 'Periksa Robots.txt',
        ];

        $sitemapOn = $this->seo->isModuleEnabled('seo_mod_sitemap', $settings);
        $checks[] = [
            'key' => 'sitemap_xml',
            'status' => $sitemapOn ? 'pass' : 'critical',
            'title' => 'Sitemap XML & Sub-Sitemap',
            'detail' => $sitemapOn ? '/sitemap.xml dan /sitemap_index.xml aktif.' : 'Modul Sitemap XML saat ini nonaktif.',
            'action_url' => route('admin.seo.sitemap'),
            'action_label' => 'Kelola Sitemap',
        ];

        $llmsOn = $this->seo->isModuleEnabled('seo_mod_llms', $settings);
        $checks[] = [
            'key' => 'llms_txt',
            'status' => $llmsOn ? 'pass' : 'warn',
            'title' => 'AI Discovery (llms.txt & llms-full.txt)',
            'detail' => $llmsOn ? '/llms.txt & /llms-full.txt aktif untuk ChatGPT/Claude/Gemini.' : 'Modul llms.txt tidak aktif.',
            'action_url' => route('admin.seo.llms'),
            'action_label' => 'Kelola llms.txt',
        ];

        $schemaOn = $this->seo->isModuleEnabled('seo_mod_schema', $settings);
        $checks[] = [
            'key' => 'schema_jsonld',
            'status' => $schemaOn ? 'pass' : 'warn',
            'title' => 'Knowledge Graph Schema JSON-LD',
            'detail' => $schemaOn ? 'Organization, WebSite SearchBox, & SoftwareApplication aktif.' : 'Modul Schema JSON-LD nonaktif.',
            'action_url' => route('admin.seo.schema'),
            'action_label' => 'Atur Schema',
        ];

        $linkReport = $this->transformer->analyzeSiteLinks();
        $brokenCount = (int) $linkReport['totals']['broken_count'];
        $checks[] = [
            'key' => 'broken_links',
            'status' => $brokenCount === 0 ? 'pass' : 'critical',
            'title' => 'Integritas Tautan Internal Panduan',
            'detail' => $brokenCount === 0 ? 'Tidak ada tautan internal /panduan rusak.' : "{$brokenCount} tautan internal rusak ditemukan.",
            'action_url' => route('admin.seo.links-images'),
            'action_label' => 'Tinjau Tautan',
        ];

        $orphanCount = (int) $linkReport['totals']['orphan_count'];
        $checks[] = [
            'key' => 'orphan_guides',
            'status' => $orphanCount <= 2 ? 'pass' : 'warn',
            'title' => 'Orphan Guides (Tanpa Link Masuk)',
            'detail' => "{$orphanCount} panduan belum menerima internal link dari panduan lain.",
            'action_url' => route('admin.seo.links-images'),
            'action_label' => 'Bangun Internal Link',
        ];

        $open404Count = Seo404Log::query()->count();
        $checks[] = [
            'key' => 'monitor_404',
            'status' => $open404Count === 0 ? 'pass' : 'warn',
            'title' => '404 Broken URL Monitor',
            'detail' => $open404Count === 0 ? 'Belum ada URL 404 yang menunggu redirect.' : "{$open404Count} URL 404 terekam dan dapat dialihkan 1-klik.",
            'action_url' => route('admin.seo.redirects'),
            'action_label' => 'Lihat 404 Monitor',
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
            return ['ok' => false, 'message' => 'URL kompetitor harus berupa alamat http atau https yang valid.'];
        }

        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return ['ok' => false, 'message' => 'Demi keamanan anti-SSRF, alamat lokal ditolak.'];
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (@gethostbynamel($host) ?: []);
        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return ['ok' => false, 'message' => 'Host mengarah ke jaringan privat atau tercadang (diblokir).'];
            }
        }

        try {
            $resp = Http::timeout(6)
                ->withHeaders(['User-Agent' => 'MultiBasa-CompetitorAnalyzer/1.0'])
                ->get($url);

            if (! $resp->successful()) {
                return ['ok' => false, 'message' => 'URL target mengembalikan HTTP '.$resp->status().'.'];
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
                'message' => 'Analisis kompetitor selesai.',
                'data' => [
                    'url' => $url,
                    'title' => $title ?: '(tidak ada title)',
                    'description' => $desc ?: '(tidak ada meta description)',
                    'canonical' => trim((string) ($cM[1] ?? '-')),
                    'og_title' => trim((string) ($ogTM[1] ?? '-')),
                    'h1_count' => $h1Count,
                    'h2_count' => $h2Count,
                    'schema_types' => $schemaTypes,
                    'score' => min(100, $score),
                ],
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Gagal menganalisis URL kompetitor: '.$e->getMessage()];
        }
    }
}

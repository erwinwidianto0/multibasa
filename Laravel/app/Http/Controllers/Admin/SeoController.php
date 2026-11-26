<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guide;
use App\Models\GuideCategory;
use App\Models\SiteSetting;
use App\Services\Seo\SeoSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SeoController extends Controller
{
    public function __construct(
        private readonly SeoSettingsService $seo,
    ) {}

    public function dashboard(): View
    {
        SiteSetting::autoMigrateIfMissing();
        $settings = $this->seo->allSettings();

        $modules = [];
        foreach ($this->seo->moduleDefinitions() as $key => $def) {
            $modules[] = array_merge($def, [
                'enabled' => $this->seo->isModuleEnabled($key, $settings),
            ]);
        }

        return view('admin.seo.dashboard', [
            'activeSubmenu' => 'dashboard',
            'settings' => $settings,
            'modules' => $modules,
            'canonicalBase' => $this->seo->canonicalBase($settings),
        ]);
    }

    public function toggleModules(Request $request): RedirectResponse
    {
        SiteSetting::autoMigrateIfMissing();

        foreach (array_keys($this->seo->moduleDefinitions()) as $key) {
            SiteSetting::set($key, $request->boolean($key) ? '1' : '0');
        }

        return redirect()
            ->route('admin.seo')
            ->with('status', 'Status seluruh modul SEO berhasil diperbarui.');
    }

    public function exportSettings(): StreamedResponse
    {
        $payload = json_encode($this->seo->exportAll(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';
        $filename = 'multibasa-seo-settings-'.now()->format('Y-m-d').'.json';

        return response()->streamDownload(function () use ($payload): void {
            echo $payload;
        }, $filename, [
            'Content-Type' => 'application/json; charset=UTF-8',
        ]);
    }

    public function importSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'import_json' => ['required', 'string', 'max:200000'],
        ]);

        $decoded = json_decode((string) $data['import_json'], true);
        if (! is_array($decoded)) {
            return redirect()
                ->route('admin.seo')
                ->withErrors(['import_json' => 'Format JSON tidak valid. Periksa sintaks JSON Anda.']);
        }

        $imported = $this->seo->importAll($decoded);

        return redirect()
            ->route('admin.seo')
            ->with('status', sprintf('Berhasil mengimpor %d konfigurasi SEO dari JSON.', $imported));
    }

    /**
     * Backward-compatible POST /admin/seo handler preserving legacy form submissions & tests.
     */
    public function updateLegacy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'meta_keywords' => ['nullable', 'string', 'max:500'],
            'robots_indexing' => ['nullable', 'string', 'max:50'],
            'canonical_base_url' => ['nullable', 'string', 'max:255'],
            'og_image_url' => ['nullable', 'string', 'max:500'],
            'custom_head_code' => ['nullable', 'string'],
            'custom_body_open_code' => ['nullable', 'string'],
            'custom_footer_code' => ['nullable', 'string'],
        ]);

        foreach (array_keys($data) as $key) {
            $val = isset($data[$key]) ? trim((string) $data[$key]) : null;
            SiteSetting::set($key, $val !== '' ? $val : null);
        }

        return redirect()->route('admin.seo')->with('status', 'Konfigurasi SEO dan skrip web berhasil disimpan.');
    }

    public function meta(): View
    {
        SiteSetting::autoMigrateIfMissing();
        $settings = $this->seo->allSettings();
        $overrides = json_decode((string) ($settings['seo_page_overrides_json'] ?? ''), true);

        return view('admin.seo.meta', [
            'activeSubmenu' => 'meta',
            'settings' => $settings,
            'pages' => $this->seo->storefrontPages(),
            'pageOverrides' => is_array($overrides) ? $overrides : [],
            'canonicalBase' => $this->seo->canonicalBase($settings),
            'breadcrumbsEnabled' => $this->seo->isModuleEnabled('seo_mod_breadcrumbs', $settings),
            'xRobotsPrivateEnabled' => $this->seo->isModuleEnabled('seo_mod_x_robots_private', $settings),
        ]);
    }

    public function updateMeta(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'meta_keywords' => ['nullable', 'string', 'max:500'],
            'robots_indexing' => ['nullable', 'string', 'max:60'],
            'seo_robots_advanced' => ['nullable', 'string', 'max:255'],
            'canonical_base_url' => ['nullable', 'url', 'max:255'],
            'seo_title_separator' => ['nullable', 'string', 'max:10'],
            'seo_guide_title_template' => ['nullable', 'string', 'max:160'],
            'seo_breadcrumb_separator' => ['nullable', 'string', 'max:10'],
            'seo_breadcrumb_home_label' => ['nullable', 'string', 'max:60'],
            'overrides' => ['nullable', 'array'],
        ]);

        foreach ([
            'meta_title',
            'meta_description',
            'meta_keywords',
            'robots_indexing',
            'seo_robots_advanced',
            'canonical_base_url',
            'seo_title_separator',
            'seo_guide_title_template',
            'seo_breadcrumb_separator',
            'seo_breadcrumb_home_label',
        ] as $key) {
            $val = isset($data[$key]) ? trim((string) $data[$key]) : null;
            SiteSetting::set($key, $val !== '' ? $val : null);
        }

        SiteSetting::set('seo_mod_breadcrumbs', $request->boolean('seo_mod_breadcrumbs') ? '1' : '0');
        SiteSetting::set('seo_mod_x_robots_private', $request->boolean('seo_mod_x_robots_private') ? '1' : '0');

        $cleanOverrides = [];
        foreach (array_keys($this->seo->storefrontPages()) as $pageKey) {
            $row = $data['overrides'][$pageKey] ?? [];
            if (! is_array($row)) {
                continue;
            }
            $t = trim((string) ($row['title'] ?? ''));
            $d = trim((string) ($row['description'] ?? ''));
            $r = trim((string) ($row['robots'] ?? ''));
            if ($t !== '' || $d !== '' || $r !== '') {
                $cleanOverrides[$pageKey] = [
                    'title' => substr($t, 0, 255),
                    'description' => substr($d, 0, 500),
                    'robots' => substr($r, 0, 60),
                ];
            }
        }
        SiteSetting::set('seo_page_overrides_json', json_encode($cleanOverrides, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}');

        return redirect()->route('admin.seo.meta')->with('status', 'Pengaturan Meta Tag, Per-Page Override, Breadcrumbs & X-Robots-Tag tersimpan.');
    }

    public function social(): View
    {
        SiteSetting::autoMigrateIfMissing();
        $settings = $this->seo->allSettings();

        return view('admin.seo.social', [
            'activeSubmenu' => 'social',
            'settings' => $settings,
            'canonicalBase' => $this->seo->canonicalBase($settings),
        ]);
    }

    public function updateSocial(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'og_image_url' => ['nullable', 'string', 'max:500'],
            'seo_og_site_name' => ['nullable', 'string', 'max:120'],
            'seo_og_locale' => ['nullable', 'string', 'max:20'],
            'seo_twitter_card' => ['nullable', 'in:summary_large_image,summary'],
            'seo_twitter_site' => ['nullable', 'string', 'max:60'],
            'seo_twitter_creator' => ['nullable', 'string', 'max:60'],
            'seo_fb_app_id' => ['nullable', 'string', 'max:60'],
            'seo_fb_page_url' => ['nullable', 'url', 'max:255'],
            'seo_og_watermark_text' => ['nullable', 'string', 'max:80'],
        ]);

        foreach ($data as $key => $val) {
            $trimmed = $val !== null ? trim((string) $val) : null;
            SiteSetting::set($key, $trimmed !== '' ? $trimmed : null);
        }
        SiteSetting::set('seo_og_watermark_enabled', $request->boolean('seo_og_watermark_enabled') ? '1' : '0');

        return redirect()->route('admin.seo.social')->with('status', 'Pengaturan Social Meta & Open Graph berhasil disimpan.');
    }

    public function scripts(): View
    {
        SiteSetting::autoMigrateIfMissing();
        $settings = $this->seo->allSettings();

        return view('admin.seo.scripts', [
            'activeSubmenu' => 'scripts',
            'settings' => $settings,
        ]);
    }

    public function updateScripts(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'custom_head_code' => ['nullable', 'string'],
            'custom_body_open_code' => ['nullable', 'string'],
            'custom_footer_code' => ['nullable', 'string'],
        ]);

        foreach (['custom_head_code', 'custom_body_open_code', 'custom_footer_code'] as $key) {
            $val = isset($data[$key]) ? trim((string) $data[$key]) : null;
            SiteSetting::set($key, $val !== '' ? $val : null);
        }

        return redirect()->route('admin.seo.scripts')->with('status', 'Skrip Header, Awal Body & Footer berhasil diperbarui.');
    }

    public function webmaster(): View
    {
        SiteSetting::autoMigrateIfMissing();
        $settings = $this->seo->allSettings();
        $logs = json_decode((string) ($settings['seo_indexnow_logs_json'] ?? ''), true);

        return view('admin.seo.webmaster', [
            'activeSubmenu' => 'webmaster',
            'settings' => $settings,
            'canonicalBase' => $this->seo->canonicalBase($settings),
            'indexNowEnabled' => $this->seo->isModuleEnabled('seo_mod_indexnow', $settings),
            'indexNowLogs' => is_array($logs) ? $logs : [],
        ]);
    }

    public function updateWebmaster(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'seo_verify_google' => ['nullable', 'string', 'max:180'],
            'seo_verify_bing' => ['nullable', 'string', 'max:180'],
            'seo_verify_yandex' => ['nullable', 'string', 'max:180'],
            'seo_verify_pinterest' => ['nullable', 'string', 'max:180'],
            'seo_ga4_measurement_id' => ['nullable', 'string', 'max:32', 'regex:/^$|^G-[A-Z0-9]+$/i'],
            'seo_indexnow_key' => ['nullable', 'string', 'max:128', 'regex:/^$|^[a-zA-Z0-9-]{16,128}$/'],
        ], [
            'seo_ga4_measurement_id.regex' => 'Format GA4 Measurement ID harus diawali G- (contoh: G-ABC12345).',
            'seo_indexnow_key.regex' => 'Kunci IndexNow harus 16–128 karakter alfanumerik atau tanda hubung (-).',
        ]);

        foreach ($data as $key => $val) {
            $trimmed = $val !== null ? trim((string) $val) : null;
            if ($key === 'seo_ga4_measurement_id' && $trimmed !== '' && $trimmed !== null) {
                $trimmed = strtoupper($trimmed);
            }
            SiteSetting::set($key, $trimmed !== '' ? $trimmed : null);
        }

        SiteSetting::set('seo_mod_indexnow', $request->boolean('seo_mod_indexnow') ? '1' : '0');

        return redirect()->route('admin.seo.webmaster')->with('status', 'Verifikasi Webmaster & konfigurasi IndexNow tersimpan.');
    }

    public function generateIndexNowKey(): RedirectResponse
    {
        SiteSetting::set('seo_indexnow_key', Str::random(32));
        SiteSetting::set('seo_mod_indexnow', '1');

        return redirect()->route('admin.seo.webmaster')->with('status', 'Kunci API IndexNow baru berhasil dibuat & diaktifkan.');
    }

    public function pingIndexNow(Request $request): RedirectResponse
    {
        $rawUrls = trim((string) $request->input('urls', ''));
        $urls = preg_split('/[\r\n,]+/', $rawUrls) ?: [];

        if ($request->input('mode') === 'all_published') {
            $base = $this->seo->canonicalBase();
            $urls = [$base, $base.'/fitur', $base.'/harga', $base.'/panduan'];
            foreach (Guide::published()->get(['slug']) as $g) {
                $urls[] = $base.'/panduan/'.$g->slug;
            }
        }

        $res = $this->seo->submitIndexNow($urls);
        if (! $res['ok']) {
            return redirect()->route('admin.seo.webmaster')->withErrors(['indexnow' => $res['message']]);
        }

        return redirect()->route('admin.seo.webmaster')->with('status', $res['message']);
    }

    public function schema(): View
    {
        SiteSetting::autoMigrateIfMissing();
        $settings = $this->seo->allSettings();
        $templates = json_decode((string) ($settings['seo_schema_custom_templates_json'] ?? ''), true);
        $previewSchemas = $this->seo->buildGlobalSchemas('home', $settings);

        return view('admin.seo.schema', [
            'activeSubmenu' => 'schema',
            'settings' => $settings,
            'canonicalBase' => $this->seo->canonicalBase($settings),
            'localKmlEnabled' => $this->seo->isModuleEnabled('seo_mod_local_kml', $settings),
            'templates' => is_array($templates) ? $templates : [],
            'previewJsonLd' => json_encode($previewSchemas, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '[]',
        ]);
    }

    public function updateSchema(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'seo_schema_type' => ['required', 'in:Organization,Person,LocalBusiness'],
            'seo_schema_name' => ['nullable', 'string', 'max:160'],
            'seo_schema_logo' => ['nullable', 'string', 'max:500'],
            'seo_schema_email' => ['nullable', 'email', 'max:160'],
            'seo_schema_description' => ['nullable', 'string', 'max:500'],
            'seo_schema_same_as' => ['nullable', 'string', 'max:2000'],
            'seo_local_phone' => ['nullable', 'string', 'max:40'],
            'seo_local_street' => ['nullable', 'string', 'max:200'],
            'seo_local_city' => ['nullable', 'string', 'max:100'],
            'seo_local_postal' => ['nullable', 'string', 'max:20'],
            'seo_local_country' => ['nullable', 'string', 'max:10'],
            'seo_local_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'seo_local_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'seo_local_hours' => ['nullable', 'string', 'max:120'],
            'custom_templates_json' => ['nullable', 'string', 'max:100000'],
        ]);

        foreach ([
            'seo_schema_type',
            'seo_schema_name',
            'seo_schema_logo',
            'seo_schema_email',
            'seo_schema_description',
            'seo_schema_same_as',
            'seo_local_phone',
            'seo_local_street',
            'seo_local_city',
            'seo_local_postal',
            'seo_local_country',
            'seo_local_lat',
            'seo_local_lng',
            'seo_local_hours',
        ] as $key) {
            $val = isset($data[$key]) ? trim((string) $data[$key]) : null;
            SiteSetting::set($key, $val !== '' ? $val : null);
        }

        SiteSetting::set('seo_schema_searchbox', $request->boolean('seo_schema_searchbox') ? '1' : '0');
        SiteSetting::set('seo_schema_software_app', $request->boolean('seo_schema_software_app') ? '1' : '0');
        SiteSetting::set('seo_mod_local_kml', $request->boolean('seo_mod_local_kml') ? '1' : '0');

        if (isset($data['custom_templates_json']) && trim((string) $data['custom_templates_json']) !== '') {
            $decoded = json_decode((string) $data['custom_templates_json'], true);
            if (! is_array($decoded)) {
                return redirect()->route('admin.seo.schema')->withErrors(['custom_templates_json' => 'Format JSON Schema Templates tidak valid.']);
            }
            SiteSetting::set('seo_schema_custom_templates_json', json_encode($decoded, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '[]');
        }

        return redirect()->route('admin.seo.schema')->with('status', 'Knowledge Graph, Local SEO & Multiple Schema JSON-LD tersimpan.');
    }

    public function importSchemaUrl(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'import_url' => ['required', 'url', 'max:500'],
            'import_target' => ['nullable', 'in:all,home,features,pricing,docs,contact'],
        ]);

        $res = $this->seo->importSchemaFromUrl((string) $data['import_url']);
        if (! $res['ok']) {
            return redirect()->route('admin.seo.schema')->withErrors(['import_url' => $res['message']]);
        }

        $settings = $this->seo->allSettings();
        $existing = json_decode((string) ($settings['seo_schema_custom_templates_json'] ?? ''), true);
        if (! is_array($existing)) {
            $existing = [];
        }

        $target = (string) ($data['import_target'] ?? 'all');
        foreach ($res['schemas'] as $idx => $jsonLd) {
            $existing[] = [
                'name' => 'Impor URL #'.(count($existing) + 1).' ('.parse_url((string) $data['import_url'], PHP_URL_HOST).')',
                'target' => $target,
                'enabled' => true,
                'json_ld' => $jsonLd,
            ];
            if ($idx >= 4) {
                break;
            }
        }

        SiteSetting::set('seo_schema_custom_templates_json', json_encode($existing, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '[]');

        return redirect()->route('admin.seo.schema')->with('status', $res['message']);
    }

    public function sitemap(): View
    {
        SiteSetting::autoMigrateIfMissing();
        Guide::ensureBootstrapped();
        $settings = $this->seo->allSettings();

        $counts = [
            'pages' => count($this->seo->storefrontPages()),
            'guides' => Guide::published()->count(),
            'categories' => GuideCategory::query()->count(),
        ];

        return view('admin.seo.sitemap', [
            'activeSubmenu' => 'sitemap',
            'settings' => $settings,
            'canonicalBase' => $this->seo->canonicalBase($settings),
            'counts' => $counts,
            'sitemapEnabled' => $this->seo->isModuleEnabled('seo_mod_sitemap', $settings),
            'videoEnabled' => $this->seo->isModuleEnabled('seo_mod_video_sitemap', $settings),
            'newsEnabled' => $this->seo->isModuleEnabled('seo_mod_news_sitemap', $settings),
            'rssEnabled' => $this->seo->isModuleEnabled('seo_mod_rss', $settings),
        ]);
    }

    public function updateSitemap(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'seo_sitemap_page_freq' => ['required', 'in:daily,weekly,monthly,yearly'],
            'seo_sitemap_guide_freq' => ['required', 'in:daily,weekly,monthly,yearly'],
            'seo_sitemap_exclude_slugs' => ['nullable', 'string', 'max:2000'],
            'seo_news_publication_name' => ['nullable', 'string', 'max:120'],
            'seo_news_language' => ['nullable', 'string', 'max:10'],
            'seo_rss_before' => ['nullable', 'string', 'max:1000'],
            'seo_rss_after' => ['nullable', 'string', 'max:1000'],
        ]);

        foreach ($data as $key => $val) {
            $trimmed = $val !== null ? trim((string) $val) : null;
            SiteSetting::set($key, $trimmed !== '' ? $trimmed : null);
        }

        foreach ([
            'seo_mod_sitemap',
            'seo_mod_video_sitemap',
            'seo_mod_news_sitemap',
            'seo_mod_rss',
            'seo_sitemap_include_pages',
            'seo_sitemap_include_guides',
            'seo_sitemap_include_categories',
            'seo_sitemap_include_images',
        ] as $boolKey) {
            SiteSetting::set($boolKey, $request->boolean($boolKey) ? '1' : '0');
        }

        return redirect()->route('admin.seo.sitemap')->with('status', 'Konfigurasi Sitemap XML, Image/Video/News Sitemap & RSS Feed disimpan.');
    }

    public function robots(): View
    {
        SiteSetting::autoMigrateIfMissing();
        $settings = $this->seo->allSettings();
        $rawContent = trim((string) ($settings['seo_robots_txt'] ?? ''));
        $presets = $this->seo->robotsPresets();

        return view('admin.seo.robots', [
            'activeSubmenu' => 'robots',
            'settings' => $settings,
            'canonicalBase' => $this->seo->canonicalBase($settings),
            'robotsContent' => $rawContent !== '' ? $rawContent : $presets['default']['content'],
            'renderedPreview' => $this->seo->generateRobotsTxt($settings),
            'presets' => $presets,
            'robotsEnabled' => $this->seo->isModuleEnabled('seo_mod_robots', $settings),
        ]);
    }

    public function updateRobots(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'seo_robots_txt' => ['nullable', 'string', 'max:20000'],
        ]);

        $content = trim((string) ($data['seo_robots_txt'] ?? ''));
        SiteSetting::set('seo_robots_txt', $content !== '' ? $content : null);
        SiteSetting::set('seo_mod_robots', $request->boolean('seo_mod_robots') ? '1' : '0');
        SiteSetting::set('seo_robots_auto_sitemap', $request->boolean('seo_robots_auto_sitemap') ? '1' : '0');

        return redirect()->route('admin.seo.robots')->with('status', 'Aturan Robots.txt dinamis berhasil disimpan.');
    }

    public function llms(): View
    {
        SiteSetting::autoMigrateIfMissing();
        $settings = $this->seo->allSettings();

        return view('admin.seo.llms', [
            'activeSubmenu' => 'llms',
            'settings' => $settings,
            'canonicalBase' => $this->seo->canonicalBase($settings),
            'llmsEnabled' => $this->seo->isModuleEnabled('seo_mod_llms', $settings),
            'llmsMode' => (string) ($settings['seo_llms_mode'] ?? 'auto'),
            'livePreview' => $this->seo->generateLlmsTxt($settings),
        ]);
    }

    public function updateLlms(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'seo_llms_mode' => ['required', 'in:auto,custom'],
            'seo_llms_custom_notes' => ['nullable', 'string', 'max:10000'],
            'seo_llms_manual_content' => ['nullable', 'string', 'max:50000'],
        ]);

        SiteSetting::set('seo_mod_llms', $request->boolean('seo_mod_llms') ? '1' : '0');
        SiteSetting::set('seo_llms_mode', (string) $data['seo_llms_mode']);
        SiteSetting::set('seo_llms_custom_notes', trim((string) ($data['seo_llms_custom_notes'] ?? '')) ?: null);
        SiteSetting::set('seo_llms_manual_content', trim((string) ($data['seo_llms_manual_content'] ?? '')) ?: null);

        return redirect()->route('admin.seo.llms')->with('status', 'Konfigurasi llms.txt & llms-full.txt (AI SEO) berhasil disimpan.');
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guide;
use App\Models\GuideCategory;
use App\Models\Seo404Log;
use App\Models\SeoRedirect;
use App\Models\SiteSetting;
use App\Services\Ai\AiTranslatorService;
use App\Services\Seo\ContentSeoTransformer;
use App\Services\Seo\GuideSeoScorer;
use App\Services\Seo\SeoAnalyzerService;
use App\Services\Seo\SeoSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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
            'htmlSitemapEnabled' => $this->seo->isHtmlSitemapEnabled($settings),
        ]);
    }

    public function toggleModules(Request $request): RedirectResponse
    {
        SiteSetting::autoMigrateIfMissing();

        foreach (array_keys($this->seo->moduleDefinitions()) as $key) {
            SiteSetting::set($key, $request->boolean($key) ? '1' : '0');
        }

        return redirect()
            ->to(lroute('admin.seo'))
            ->with('status', __('admin_flash.seo_modules_updated'));
    }

    public function applyRecommended(Request $request): RedirectResponse
    {
        $canonical = trim((string) $request->input('canonical_base_url', ''));
        $result = $this->seo->applyRecommendedDefaults($canonical !== '' ? $canonical : null);

        return redirect()
            ->to(lroute('admin.seo'))
            ->with('status', __('admin_flash.seo_recommended_applied', [
                'settings' => $result['settings_updated'],
                'guides' => $result['guides_optimized'],
            ]));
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
                ->to(lroute('admin.seo'))
                ->withErrors(['import_json' => __('admin_flash.seo_invalid_json')]);
        }

        $imported = $this->seo->importAll($decoded);

        return redirect()
            ->to(lroute('admin.seo'))
            ->with('status', __('admin_flash.seo_imported', ['count' => $imported]));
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
            if ($val !== null && $val !== '' && in_array($key, ['canonical_base_url', 'og_image_url'], true)) {
                $val = $this->seo->normalizeCanonicalUrlScheme($val);
            }
            SiteSetting::set($key, $val !== '' ? $val : null);
        }

        return redirect()->to(lroute('admin.seo'))->with('status', __('admin_flash.seo_saved'));
    }

    public function meta(AiTranslatorService $ai): View
    {
        SiteSetting::autoMigrateIfMissing();
        $settings = $this->seo->allSettings();
        $overrides = json_decode((string) ($settings['seo_page_overrides_json'] ?? ''), true);
        $metaTranslations = $this->seo->metaTranslations($settings);
        $targetLocales = array_values(locale_manager()->translationTargetLocales());
        $translatedLocales = array_values(array_filter(
            $targetLocales,
            static fn (string $code): bool => ! empty($metaTranslations[$code])
        ));

        return view('admin.seo.meta', [
            'activeSubmenu' => 'meta',
            'settings' => $settings,
            'pages' => $this->seo->storefrontPages(),
            'pageOverrides' => is_array($overrides) ? $overrides : [],
            'canonicalBase' => $this->seo->canonicalBase($settings),
            'breadcrumbsEnabled' => $this->seo->isModuleEnabled('seo_mod_breadcrumbs', $settings),
            'xRobotsPrivateEnabled' => $this->seo->isModuleEnabled('seo_mod_x_robots_private', $settings),
            'aiConfigured' => $ai->isConfigured(),
            'targetLocales' => $targetLocales,
            'translatedMetaLocales' => $translatedLocales,
            'metaTranslations' => $metaTranslations,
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
            'seo_auto_detect_locale_mode' => ['nullable', Rule::in(['auto_redirect', 'banner', 'off'])],
            'seo_meta_title_en' => ['nullable', 'string', 'max:255'],
            'seo_meta_description_en' => ['nullable', 'string', 'max:500'],
            'seo_guide_title_template_en' => ['nullable', 'string', 'max:160'],
            'seo_breadcrumb_home_label_en' => ['nullable', 'string', 'max:60'],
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
            'seo_auto_detect_locale_mode',
        ] as $key) {
            $val = isset($data[$key]) ? trim((string) $data[$key]) : null;
            if ($val !== null && $val !== '' && $key === 'canonical_base_url') {
                $val = $this->seo->normalizeCanonicalUrlScheme($val);
            }
            SiteSetting::set($key, $val !== '' ? $val : null);
        }

        // Preserve legacy *_en settings unless explicitly submitted in the request
        foreach ([
            'seo_meta_title_en',
            'seo_meta_description_en',
            'seo_guide_title_template_en',
            'seo_breadcrumb_home_label_en',
        ] as $enKey) {
            if ($request->has($enKey)) {
                $val = isset($data[$enKey]) ? trim((string) $data[$enKey]) : null;
                SiteSetting::set($enKey, $val !== '' ? $val : null);
            }
        }

        SiteSetting::set('seo_mod_breadcrumbs', $request->boolean('seo_mod_breadcrumbs') ? '1' : '0');
        SiteSetting::set('seo_mod_x_robots_private', $request->boolean('seo_mod_x_robots_private') ? '1' : '0');

        $existingOverrides = json_decode((string) SiteSetting::get('seo_page_overrides_json', '{}'), true);
        $existingOverrides = is_array($existingOverrides) ? $existingOverrides : [];

        $cleanOverrides = [];
        foreach (array_keys($this->seo->storefrontPages()) as $pageKey) {
            $row = $data['overrides'][$pageKey] ?? [];
            if (! is_array($row)) {
                continue;
            }
            $prev = is_array($existingOverrides[$pageKey] ?? null) ? $existingOverrides[$pageKey] : [];
            $t = trim((string) ($row['title'] ?? ''));
            $d = trim((string) ($row['description'] ?? ''));
            $r = trim((string) ($row['robots'] ?? ''));
            $enT = array_key_exists('en_title', $row) ? trim((string) ($row['en_title'] ?? '')) : trim((string) ($prev['en_title'] ?? ''));
            $enD = array_key_exists('en_description', $row) ? trim((string) ($row['en_description'] ?? '')) : trim((string) ($prev['en_description'] ?? ''));
            if ($t !== '' || $d !== '' || $r !== '' || $enT !== '' || $enD !== '') {
                $cleanOverrides[$pageKey] = [
                    'title' => substr($t, 0, 255),
                    'description' => substr($d, 0, 500),
                    'robots' => substr($r, 0, 60),
                    'en_title' => substr($enT, 0, 255),
                    'en_description' => substr($enD, 0, 500),
                ];
            }
        }
        SiteSetting::set('seo_page_overrides_json', json_encode($cleanOverrides, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}');

        return redirect()->to(lroute('admin.seo.meta'))->with('status', __('admin_flash.seo_meta_saved'));
    }

    public function autoTranslateMeta(Request $request, AiTranslatorService $ai): JsonResponse
    {
        SiteSetting::autoMigrateIfMissing();
        if (! $ai->isConfigured()) {
            return response()->json([
                'ok' => false,
                'message' => (string) __('admin_ai.err_not_configured'),
            ], 422);
        }

        $targetLocales = array_values(locale_manager()->translationTargetLocales());

        $requestedTarget = trim((string) $request->input('target_locale', 'all'));
        $targetsToRun = $requestedTarget === 'all' || $requestedTarget === ''
            ? $targetLocales
            : (in_array($requestedTarget, $targetLocales, true) ? [$requestedTarget] : []);

        if ($targetsToRun === []) {
            return response()->json(['ok' => false, 'message' => 'Invalid target locale.'], 422);
        }

        $settings = $this->seo->allSettings();
        $overrides = json_decode((string) ($settings['seo_page_overrides_json'] ?? ''), true);
        $overrides = is_array($overrides) ? $overrides : [];

        // Allow passing unsaved default values directly from the form
        $sourceFields = [
            'meta_title' => trim((string) $request->input('meta_title', $settings['meta_title'] ?? SeoSettingsService::DEFAULT_SITE_TITLE)),
            'meta_description' => trim((string) $request->input('meta_description', $settings['meta_description'] ?? SeoSettingsService::DEFAULT_SITE_DESCRIPTION)),
            'meta_keywords' => trim((string) $request->input('meta_keywords', $settings['meta_keywords'] ?? '')),
            'seo_guide_title_template' => trim((string) $request->input('seo_guide_title_template', $settings['seo_guide_title_template'] ?? '%title% %sep% Panduan %sitename%')),
            'seo_breadcrumb_home_label' => trim((string) $request->input('seo_breadcrumb_home_label', $settings['seo_breadcrumb_home_label'] ?? 'Beranda')),
        ];

        $reqOverrides = $request->input('overrides');
        $pageKeys = array_keys($this->seo->storefrontPages());
        foreach ($pageKeys as $pageKey) {
            $row = is_array($reqOverrides[$pageKey] ?? null) ? $reqOverrides[$pageKey] : ($overrides[$pageKey] ?? []);
            $pTitle = trim((string) ($row['title'] ?? ''));
            $pDesc = trim((string) ($row['description'] ?? ''));
            if ($pTitle !== '') {
                $sourceFields['page_'.$pageKey.'_title'] = $pTitle;
            }
            if ($pDesc !== '') {
                $sourceFields['page_'.$pageKey.'_description'] = $pDesc;
            }
        }

        $metaTranslations = $this->seo->metaTranslations($settings);
        $lastMeta = ['provider' => '', 'model' => '', 'latency_ms' => 0];

        try {
            foreach ($targetsToRun as $loc) {
                $res = $ai->translateSeoMetaPayload($sourceFields, $loc, 'id');
                $tr = $res['translation'];
                $locOverrides = [];
                foreach ($pageKeys as $pageKey) {
                    $t = trim((string) ($tr['page_'.$pageKey.'_title'] ?? ''));
                    $d = trim((string) ($tr['page_'.$pageKey.'_description'] ?? ''));
                    if ($t !== '' || $d !== '') {
                        $locOverrides[$pageKey] = [
                            'title' => substr($t, 0, 255),
                            'description' => substr($d, 0, 500),
                        ];
                    }
                }

                $metaTranslations[$loc] = [
                    'meta_title' => substr((string) ($tr['meta_title'] ?? ''), 0, 255),
                    'meta_description' => substr((string) ($tr['meta_description'] ?? ''), 0, 500),
                    'meta_keywords' => substr((string) ($tr['meta_keywords'] ?? ''), 0, 500),
                    'seo_guide_title_template' => substr((string) ($tr['seo_guide_title_template'] ?? '%title% %sep% MultiBasa Docs'), 0, 160),
                    'seo_breadcrumb_home_label' => substr((string) ($tr['seo_breadcrumb_home_label'] ?? ''), 0, 60),
                    'overrides' => $locOverrides,
                    'updated_at' => now()->toIso8601String(),
                ];

                if ($loc === 'en') {
                    SiteSetting::set('seo_meta_title_en', $metaTranslations[$loc]['meta_title'] ?: null);
                    SiteSetting::set('seo_meta_description_en', $metaTranslations[$loc]['meta_description'] ?: null);
                    SiteSetting::set('seo_guide_title_template_en', $metaTranslations[$loc]['seo_guide_title_template'] ?: null);
                    SiteSetting::set('seo_breadcrumb_home_label_en', $metaTranslations[$loc]['seo_breadcrumb_home_label'] ?: null);

                    foreach ($pageKeys as $pageKey) {
                        if (isset($locOverrides[$pageKey])) {
                            $existing = is_array($overrides[$pageKey] ?? null) ? $overrides[$pageKey] : [];
                            $overrides[$pageKey] = [
                                'title' => (string) ($existing['title'] ?? ''),
                                'description' => (string) ($existing['description'] ?? ''),
                                'robots' => (string) ($existing['robots'] ?? ''),
                                'en_title' => $locOverrides[$pageKey]['title'],
                                'en_description' => $locOverrides[$pageKey]['description'],
                            ];
                        }
                    }
                    SiteSetting::set('seo_page_overrides_json', json_encode($overrides, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}');
                }

                $lastMeta = [
                    'provider' => $res['provider'],
                    'model' => $res['model'],
                    'latency_ms' => $res['latency_ms'],
                ];
            }
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        SiteSetting::set(
            'seo_meta_translations_json',
            json_encode($metaTranslations, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}'
        );

        return response()->json([
            'ok' => true,
            'locales' => $targetsToRun,
            'translated_count' => count(array_filter($targetLocales, static fn (string $c): bool => ! empty($metaTranslations[$c]))),
            'total_targets' => count($targetLocales),
            'provider' => $lastMeta['provider'],
            'model' => $lastMeta['model'],
            'latency_ms' => $lastMeta['latency_ms'],
        ]);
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

        return redirect()->to(lroute('admin.seo.social'))->with('status', __('admin_flash.seo_social_saved'));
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

        return redirect()->to(lroute('admin.seo.scripts'))->with('status', __('admin_flash.seo_scripts_saved'));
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
        // Auto-extract content="..." token if admin pastes full HTML <meta> tag (exact Rank Math UX).
        $normalized = [];
        foreach (['seo_verify_google', 'seo_verify_bing', 'seo_verify_yandex', 'seo_verify_pinterest'] as $vKey) {
            $raw = trim((string) $request->input($vKey, ''));
            if ($raw !== '' && str_contains($raw, '<meta') && preg_match('/\bcontent=["\']([^"\']+)["\']/i', $raw, $m) === 1) {
                $raw = trim((string) $m[1]);
            }
            $normalized[$vKey] = $raw;
        }
        $request->merge($normalized);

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

        return redirect()->to(lroute('admin.seo.webmaster'))->with('status', __('admin_flash.seo_webmaster_saved'));
    }

    public function generateIndexNowKey(Request $request): RedirectResponse
    {
        SiteSetting::set('seo_indexnow_key', Str::random(32));
        SiteSetting::set('seo_mod_indexnow', '1');

        $targetRoute = $request->input('redirect_to') === 'analytics'
            ? 'admin.seo.analytics'
            : 'admin.seo.webmaster';

        return redirect()->to(lroute($targetRoute))->with('status', __('admin_flash.seo_indexnow_key_created'));
    }

    public function pingIndexNow(Request $request): RedirectResponse
    {
        $rawUrls = trim((string) $request->input('urls', ''));
        $urls = preg_split('/[\r\n,]+/', $rawUrls) ?: [];

        if ($request->input('mode') === 'all_published') {
            $urls = $this->seo->collectAllPublicUrlsForIndexing();
        }

        $targetRoute = $request->input('redirect_to') === 'analytics'
            ? 'admin.seo.analytics'
            : 'admin.seo.webmaster';

        $res = $this->seo->submitIndexNow($urls);
        if (! $res['ok']) {
            return redirect()->to(lroute($targetRoute))->with('error', $res['message']);
        }

        return redirect()->to(lroute($targetRoute))->with('status', $res['message']);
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
            if ($val !== null && $val !== '' && $key === 'seo_schema_logo') {
                $val = $this->seo->normalizeCanonicalUrlScheme($val);
            }
            SiteSetting::set($key, $val !== '' ? $val : null);
        }

        SiteSetting::set('seo_schema_searchbox', $request->boolean('seo_schema_searchbox') ? '1' : '0');
        SiteSetting::set('seo_schema_software_app', $request->boolean('seo_schema_software_app') ? '1' : '0');
        SiteSetting::set('seo_mod_local_kml', $request->boolean('seo_mod_local_kml') ? '1' : '0');

        if (isset($data['custom_templates_json']) && trim((string) $data['custom_templates_json']) !== '') {
            $decoded = json_decode((string) $data['custom_templates_json'], true);
            if (! is_array($decoded)) {
                return redirect()->to(lroute('admin.seo.schema'))->withErrors(['custom_templates_json' => __('admin_flash.seo_schema_json_invalid')]);
            }
            SiteSetting::set('seo_schema_custom_templates_json', json_encode($decoded, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '[]');
        }

        return redirect()->to(lroute('admin.seo.schema'))->with('status', __('admin_flash.seo_schema_saved'));
    }

    public function importSchemaUrl(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'import_url' => ['required', 'url', 'max:500'],
            'import_target' => ['nullable', 'in:all,home,features,pricing,docs,contact'],
        ]);

        $res = $this->seo->importSchemaFromUrl((string) $data['import_url']);
        if (! $res['ok']) {
            return redirect()->to(lroute('admin.seo.schema'))->withErrors(['import_url' => $res['message']]);
        }

        $settings = $this->seo->allSettings();
        $existing = json_decode((string) ($settings['seo_schema_custom_templates_json'] ?? ''), true);
        if (! is_array($existing)) {
            $existing = [];
        }

        $target = (string) ($data['import_target'] ?? 'all');
        foreach ($res['schemas'] as $idx => $jsonLd) {
            $existing[] = [
                'name' => __('admin_flash.seo_schema_import_label', [
                    'num' => count($existing) + 1,
                    'host' => (string) parse_url((string) $data['import_url'], PHP_URL_HOST),
                ]),
                'target' => $target,
                'enabled' => true,
                'json_ld' => $jsonLd,
            ];
            if ($idx >= 4) {
                break;
            }
        }

        SiteSetting::set('seo_schema_custom_templates_json', json_encode($existing, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '[]');

        return redirect()->to(lroute('admin.seo.schema'))->with('status', $res['message']);
    }

    public function storeSchemaTemplate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'template_name' => ['required', 'string', 'max:120'],
            'template_target' => ['required', 'in:all,home,features,pricing,docs,contact,about'],
            'template_json_ld' => ['required', 'string', 'max:50000'],
        ]);

        $decoded = json_decode(trim((string) $data['template_json_ld']), true);
        if (! is_array($decoded) || empty($decoded['@type'])) {
            return redirect()->to(lroute('admin.seo.schema'))->with('error', __('admin_flash.seo_schema_type_invalid'));
        }

        $settings = $this->seo->allSettings();
        $existing = json_decode((string) ($settings['seo_schema_custom_templates_json'] ?? ''), true);
        if (! is_array($existing)) {
            $existing = [];
        }

        $pretty = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: trim((string) $data['template_json_ld']);
        $existing[] = [
            'name' => trim((string) $data['template_name']),
            'target' => (string) $data['template_target'],
            'enabled' => true,
            'json_ld' => $pretty,
        ];

        SiteSetting::set('seo_schema_custom_templates_json', json_encode(array_values($existing), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '[]');

        return redirect()->to(lroute('admin.seo.schema'))->with('status', __('admin_flash.seo_schema_custom_added', ['name' => trim((string) $data['template_name'])]));
    }

    public function toggleSchemaTemplate(int $index): RedirectResponse
    {
        $settings = $this->seo->allSettings();
        $existing = json_decode((string) ($settings['seo_schema_custom_templates_json'] ?? ''), true);
        if (! is_array($existing) || ! isset($existing[$index]) || ! is_array($existing[$index])) {
            return redirect()->to(lroute('admin.seo.schema'))->with('error', __('admin_flash.seo_schema_not_found'));
        }

        $existing[$index]['enabled'] = empty($existing[$index]['enabled']);
        SiteSetting::set('seo_schema_custom_templates_json', json_encode(array_values($existing), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '[]');

        return redirect()->to(lroute('admin.seo.schema'))->with('status', __('admin_flash.seo_schema_toggled'));
    }

    public function deleteSchemaTemplate(int $index): RedirectResponse
    {
        $settings = $this->seo->allSettings();
        $existing = json_decode((string) ($settings['seo_schema_custom_templates_json'] ?? ''), true);
        if (! is_array($existing) || ! isset($existing[$index])) {
            return redirect()->to(lroute('admin.seo.schema'))->with('error', __('admin_flash.seo_schema_not_found'));
        }

        unset($existing[$index]);
        SiteSetting::set('seo_schema_custom_templates_json', json_encode(array_values($existing), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '[]');

        return redirect()->to(lroute('admin.seo.schema'))->with('status', __('admin_flash.seo_schema_deleted'));
    }

    public function sitemap(): View
    {
        SiteSetting::autoMigrateIfMissing();
        Guide::ensureBootstrapped();
        $settings = $this->seo->allSettings();

        $indexableGuidesCount = Guide::published()
            ->where(function ($q): void {
                $q->whereNull('seo_robots')
                    ->orWhere('seo_robots', '')
                    ->orWhereRaw('LOWER(seo_robots) NOT LIKE ?', ['%noindex%']);
            })
            ->count();

        $counts = [
            'pages' => count($this->seo->storefrontPages()),
            'guides' => $indexableGuidesCount,
            'categories' => GuideCategory::query()->count(),
            'videos' => $this->seo->countVideoGuides($settings),
            'news' => Guide::published()->where('published_at', '>=', now()->subHours(48))->count(),
        ];

        return view('admin.seo.sitemap', [
            'activeSubmenu' => 'sitemap',
            'settings' => $settings,
            'canonicalBase' => $this->seo->canonicalBase($settings),
            'counts' => $counts,
            'sitemapEnabled' => $this->seo->isModuleEnabled('seo_mod_sitemap', $settings),
            'htmlSitemapEnabled' => $this->seo->isHtmlSitemapEnabled($settings),
            'videoEnabled' => $this->seo->isModuleEnabled('seo_mod_video_sitemap', $settings),
            'newsEnabled' => $this->seo->isModuleEnabled('seo_mod_news_sitemap', $settings),
            'rssEnabled' => $this->seo->isModuleEnabled('seo_mod_rss', $settings),
        ]);
    }

    public function updateSitemap(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'seo_sitemap_page_freq' => ['nullable', 'in:daily,weekly,monthly,yearly'],
            'seo_sitemap_guide_freq' => ['nullable', 'in:daily,weekly,monthly,yearly'],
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
            'seo_sitemap_html_enabled',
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

        return redirect()->to(lroute('admin.seo.sitemap'))->with('status', __('admin_flash.seo_sitemap_saved'));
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

        return redirect()->to(lroute('admin.seo.robots'))->with('status', __('admin_flash.seo_robots_saved'));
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

        return redirect()->to(lroute('admin.seo.llms'))->with('status', __('admin_flash.seo_llms_saved'));
    }

    public function linksImages(ContentSeoTransformer $transformer): View
    {
        SiteSetting::autoMigrateIfMissing();
        $settings = $this->seo->allSettings();

        return view('admin.seo.links-images', [
            'activeSubmenu' => 'links-images',
            'settings' => $settings,
            'analysis' => $transformer->analyzeSiteLinks(),
            'imageSeoEnabled' => $this->seo->isModuleEnabled('seo_mod_image_seo', $settings),
            'linksEnabled' => $this->seo->isModuleEnabled('seo_mod_links', $settings),
        ]);
    }

    public function updateLinksImages(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'seo_img_alt_template' => ['nullable', 'string', 'max:120'],
            'seo_links_nofollow_whitelist' => ['nullable', 'string', 'max:2000'],
        ]);

        SiteSetting::set('seo_mod_image_seo', $request->boolean('seo_mod_image_seo') ? '1' : '0');
        SiteSetting::set('seo_img_auto_alt', $request->boolean('seo_img_auto_alt') ? '1' : '0');
        SiteSetting::set('seo_img_auto_title', $request->boolean('seo_img_auto_title') ? '1' : '0');
        SiteSetting::set('seo_img_lazy', $request->boolean('seo_img_lazy') ? '1' : '0');
        SiteSetting::set('seo_img_alt_template', trim((string) ($data['seo_img_alt_template'] ?? '')) ?: '%title% - %filename%');

        SiteSetting::set('seo_mod_links', $request->boolean('seo_mod_links') ? '1' : '0');
        SiteSetting::set('seo_links_nofollow_external', $request->boolean('seo_links_nofollow_external') ? '1' : '0');
        SiteSetting::set('seo_links_open_new_tab', $request->boolean('seo_links_open_new_tab') ? '1' : '0');
        SiteSetting::set('seo_links_nofollow_whitelist', trim((string) ($data['seo_links_nofollow_whitelist'] ?? '')) ?: null);

        return redirect()->to(lroute('admin.seo.links-images'))->with('status', __('admin_flash.seo_links_images_saved'));
    }

    public function redirects(Request $request): View
    {
        SiteSetting::autoMigrateIfMissing();
        SeoRedirect::ensureTableExists();
        Seo404Log::ensureTableExists();

        $settings = $this->seo->allSettings();
        $search = trim((string) $request->query('q', ''));
        $matchFilter = trim((string) $request->query('match', ''));

        $redirectQuery = SeoRedirect::query()->orderByDesc('id');
        if ($search !== '') {
            $redirectQuery->where(function ($q) use ($search): void {
                $q->where('source_path', 'like', '%'.$search.'%')
                    ->orWhere('destination_url', 'like', '%'.$search.'%')
                    ->orWhere('notes', 'like', '%'.$search.'%');
            });
        }
        if (in_array($matchFilter, [SeoRedirect::MATCH_EXACT, SeoRedirect::MATCH_PREFIX, SeoRedirect::MATCH_REGEX], true)) {
            $redirectQuery->where('match_type', $matchFilter);
        }

        $redirects = $redirectQuery->paginate(15)->withQueryString();
        $logs404 = Seo404Log::query()
            ->orderByDesc('hits')
            ->orderByDesc('last_hit_at')
            ->limit(25)
            ->get();

        return view('admin.seo.redirects', [
            'activeSubmenu' => 'redirects',
            'settings' => $settings,
            'redirects' => $redirects,
            'logs404' => $logs404,
            'search' => $search,
            'matchFilter' => $matchFilter,
            'stats' => [
                'total_redirects' => SeoRedirect::query()->count(),
                'active_redirects' => SeoRedirect::query()->where('is_active', true)->count(),
                'total_hits' => (int) SeoRedirect::query()->sum('hits'),
                'open_404' => Seo404Log::query()->count(),
            ],
            'redirectsEnabled' => $this->seo->isModuleEnabled('seo_mod_redirects', $settings),
            'autoRedirectSlug' => $this->seo->isModuleEnabled('seo_mod_auto_redirect_slug', $settings),
            'monitor404Enabled' => $this->seo->isModuleEnabled('seo_mod_404_monitor', $settings),
        ]);
    }

    public function storeRedirect(Request $request): RedirectResponse
    {
        SeoRedirect::ensureTableExists();

        $data = $request->validate([
            'source_path' => ['required', 'string', 'max:500'],
            'match_type' => ['required', 'in:exact,prefix,regex'],
            'destination_url' => ['nullable', 'string', 'max:500'],
            'status_code' => ['required', 'integer', 'in:301,302,307,410,451'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $matchType = (string) $data['match_type'];
        $statusCode = (int) $data['status_code'];
        $rawSource = trim((string) $data['source_path']);
        $sourcePath = $matchType === SeoRedirect::MATCH_REGEX
            ? $rawSource
            : SeoRedirect::normalizePath($rawSource);

        if ($matchType !== SeoRedirect::MATCH_REGEX && SeoRedirect::isProtectedPath($sourcePath)) {
            return back()->withInput()->with('error', __('admin_flash.seo_redirect_protected_source'));
        }

        if ($matchType === SeoRedirect::MATCH_REGEX) {
            $pattern = '#'.str_replace('#', '\#', $sourcePath).'#u';
            if (@preg_match($pattern, '/test') === false) {
                return back()->withInput()->with('error', __('admin_flash.seo_redirect_invalid_regex'));
            }
        }

        $dest = trim((string) ($data['destination_url'] ?? ''));
        if (in_array($statusCode, [301, 302, 307], true)) {
            if ($dest === '' || (! str_starts_with($dest, '/') && ! str_starts_with($dest, 'http://') && ! str_starts_with($dest, 'https://'))) {
                return back()->withInput()->with('error', __('admin_flash.seo_redirect_dest_required'));
            }
            if ($matchType !== SeoRedirect::MATCH_REGEX && SeoRedirect::normalizePath($dest) === $sourcePath) {
                return back()->withInput()->with('error', __('admin_flash.seo_redirect_loop'));
            }
        } else {
            $dest = '';
        }

        SeoRedirect::query()->create([
            'source_path' => $sourcePath,
            'match_type' => $matchType,
            'destination_url' => $dest !== '' ? $dest : null,
            'status_code' => $statusCode,
            'is_active' => true,
            'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
        ]);

        return redirect()->to(lroute('admin.seo.redirects'))->with('status', __('admin_flash.seo_redirect_added'));
    }

    public function toggleRedirect(SeoRedirect $seoRedirect): RedirectResponse
    {
        $seoRedirect->update(['is_active' => ! $seoRedirect->is_active]);

        return redirect()->to(lroute('admin.seo.redirects'))->with('status', __('admin_flash.seo_redirect_toggled'));
    }

    public function deleteRedirect(SeoRedirect $seoRedirect): RedirectResponse
    {
        $seoRedirect->delete();

        return redirect()->to(lroute('admin.seo.redirects'))->with('status', __('admin_flash.seo_redirect_deleted'));
    }

    public function exportRedirects(): StreamedResponse
    {
        SeoRedirect::ensureTableExists();
        $rows = SeoRedirect::query()->orderBy('id')->get();

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }
            fputcsv($handle, ['source_path', 'match_type', 'destination_url', 'status_code', 'is_active', 'hits', 'notes']);
            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->source_path,
                    $row->match_type,
                    (string) ($row->destination_url ?? ''),
                    $row->status_code,
                    $row->is_active ? '1' : '0',
                    $row->hits,
                    (string) ($row->notes ?? ''),
                ]);
            }
            fclose($handle);
        }, 'multibasa-seo-redirects.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function importRedirects(Request $request): RedirectResponse
    {
        SeoRedirect::ensureTableExists();

        $request->validate([
            'redirects_csv' => ['required', 'file', 'mimes:csv,txt', 'max:1024'],
        ]);

        $file = $request->file('redirects_csv');
        $path = $file?->getRealPath();
        if (! is_string($path) || ! is_file($path)) {
            return redirect()->to(lroute('admin.seo.redirects'))->with('error', __('admin_flash.csv_unreadable'));
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            return redirect()->to(lroute('admin.seo.redirects'))->with('error', __('admin_flash.csv_open_failed'));
        }

        $imported = 0;
        $skipped = 0;
        $header = fgetcsv($handle);
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 3) {
                $skipped++;
                continue;
            }
            $sourceRaw = trim((string) ($row[0] ?? ''));
            $matchType = in_array(trim((string) ($row[1] ?? '')), [SeoRedirect::MATCH_EXACT, SeoRedirect::MATCH_PREFIX, SeoRedirect::MATCH_REGEX], true)
                ? trim((string) $row[1])
                : SeoRedirect::MATCH_EXACT;
            $dest = trim((string) ($row[2] ?? ''));
            $code = in_array((int) ($row[3] ?? 301), [301, 302, 307, 410, 451], true) ? (int) $row[3] : 301;
            $active = ! isset($row[4]) || in_array(trim((string) $row[4]), ['1', 'true', 'yes'], true);
            $notes = trim((string) ($row[6] ?? ($row[5] ?? '')));

            if ($sourceRaw === '') {
                $skipped++;
                continue;
            }

            $source = $matchType === SeoRedirect::MATCH_REGEX ? $sourceRaw : SeoRedirect::normalizePath($sourceRaw);
            if ($matchType !== SeoRedirect::MATCH_REGEX && SeoRedirect::isProtectedPath($source)) {
                $skipped++;
                continue;
            }
            if ($matchType === SeoRedirect::MATCH_REGEX && @preg_match('#'.str_replace('#', '\#', $source).'#u', '/test') === false) {
                $skipped++;
                continue;
            }

            if (in_array($code, [301, 302, 307], true)) {
                if ($dest === '' || ($matchType !== SeoRedirect::MATCH_REGEX && SeoRedirect::normalizePath($dest) === $source)) {
                    $skipped++;
                    continue;
                }
            } else {
                $dest = '';
            }

            SeoRedirect::query()->updateOrCreate(
                ['source_path' => $source, 'match_type' => $matchType],
                [
                    'destination_url' => $dest !== '' ? $dest : null,
                    'status_code' => $code,
                    'is_active' => $active,
                    'notes' => $notes !== '' ? Str::limit($notes, 250, '') : null,
                ]
            );
            $imported++;
        }
        fclose($handle);

        return redirect()->to(lroute('admin.seo.redirects'))->with('status', __('admin_flash.seo_redirect_csv_imported', ['imported' => $imported, 'skipped' => $skipped]));
    }

    public function updateRedirectSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'seo_404_exclude_paths' => ['nullable', 'string', 'max:2000'],
        ]);

        SiteSetting::set('seo_mod_redirects', $request->boolean('seo_mod_redirects') ? '1' : '0');
        SiteSetting::set('seo_mod_auto_redirect_slug', $request->boolean('seo_mod_auto_redirect_slug') ? '1' : '0');
        SiteSetting::set('seo_mod_404_monitor', $request->boolean('seo_mod_404_monitor') ? '1' : '0');
        SiteSetting::set('seo_404_exclude_paths', trim((string) ($data['seo_404_exclude_paths'] ?? '')) ?: null);

        return redirect()->to(lroute('admin.seo.redirects'))->with('status', __('admin_flash.seo_redirect_settings_saved'));
    }

    public function convert404ToRedirect(Request $request, Seo404Log $seo404Log): RedirectResponse
    {
        SeoRedirect::ensureTableExists();

        $data = $request->validate([
            'destination_url' => ['nullable', 'string', 'max:500'],
            'status_code' => ['required', 'integer', 'in:301,302,307,410'],
        ]);

        $source = SeoRedirect::normalizePath($seo404Log->path);
        $code = (int) $data['status_code'];
        $dest = trim((string) ($data['destination_url'] ?? ''));

        if ($code === 410) {
            $dest = '';
        } elseif ($dest === '' || SeoRedirect::isProtectedPath($source) || SeoRedirect::normalizePath($dest) === $source) {
            return redirect()->to(lroute('admin.seo.redirects'))->with('error', __('admin_flash.seo_404_invalid_dest'));
        }

        if (SeoRedirect::isProtectedPath($source)) {
            return redirect()->to(lroute('admin.seo.redirects'))->with('error', __('admin_flash.seo_404_protected_path'));
        }

        SeoRedirect::query()->updateOrCreate(
            ['source_path' => $source, 'match_type' => SeoRedirect::MATCH_EXACT],
            [
                'destination_url' => $dest !== '' ? $dest : null,
                'status_code' => $code,
                'is_active' => true,
                'notes' => __('admin_flash.seo_404_note'),
            ]
        );
        $seo404Log->delete();

        $msg = $code === 410
            ? __('admin_flash.seo_404_gone', ['source' => $source])
            : __('admin_flash.seo_404_redirected', ['source' => $source, 'code' => $code, 'dest' => $dest]);

        return redirect()->to(lroute('admin.seo.redirects'))->with('status', $msg);
    }

    public function delete404Log(Seo404Log $seo404Log): RedirectResponse
    {
        $seo404Log->delete();

        return redirect()->to(lroute('admin.seo.redirects'))->with('status', __('admin_flash.seo_404_row_deleted'));
    }

    public function clear404Logs(): RedirectResponse
    {
        Seo404Log::ensureTableExists();
        Seo404Log::query()->delete();

        return redirect()->to(lroute('admin.seo.redirects'))->with('status', __('admin_flash.seo_404_cleared'));
    }

    public function bulkEditor(Request $request): View
    {
        Guide::ensureBootstrapped();

        $search = trim((string) $request->query('q', ''));
        $filter = trim((string) $request->query('filter', ''));

        $query = Guide::query()->orderByDesc('updated_at');
        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', '%'.$search.'%')
                    ->orWhere('slug', 'like', '%'.$search.'%')
                    ->orWhere('focus_keywords', 'like', '%'.$search.'%');
            });
        }
        if ($filter === 'low_score') {
            $query->where('seo_score', '<', 70);
        } elseif ($filter === 'missing_meta') {
            $query->where(function ($q): void {
                $q->whereNull('meta_title')->orWhere('meta_title', '')
                    ->orWhereNull('meta_description')->orWhere('meta_description', '');
            });
        } elseif ($filter === 'missing_kw') {
            $query->where(function ($q): void {
                $q->whereNull('focus_keywords')->orWhere('focus_keywords', '');
            });
        }

        $guides = $query->paginate(12)->withQueryString();

        return view('admin.seo.bulk-editor', [
            'activeSubmenu' => 'bulk-editor',
            'guides' => $guides,
            'search' => $search,
            'filter' => $filter,
            'avgScore' => (int) round((float) Guide::query()->avg('seo_score')),
            'totalGuides' => Guide::query()->count(),
        ]);
    }

    public function updateBulkEditor(Request $request, GuideSeoScorer $scorer): RedirectResponse
    {
        $data = $request->validate([
            'guides' => ['required', 'array', 'min:1'],
            'guides.*.id' => ['required', 'integer', 'exists:guides,id'],
            'guides.*.meta_title' => ['nullable', 'string', 'max:255'],
            'guides.*.meta_description' => ['nullable', 'string', 'max:500'],
            'guides.*.focus_keywords' => ['nullable', 'string', 'max:255'],
            'guides.*.seo_robots' => ['nullable', Rule::in(['index, follow', 'noindex, follow', 'noindex, nofollow', 'index, nofollow', 'index, follow, noarchive'])],
            'guides.*.schema_type' => ['nullable', 'in:TechArticle,Article,HowTo,FAQPage,VideoObject'],
        ]);

        $updated = 0;
        DB::transaction(function () use ($data, $scorer, &$updated): void {
            foreach ($data['guides'] as $item) {
                $guide = Guide::query()->find((int) $item['id']);
                if ($guide === null) {
                    continue;
                }

                $guide->fill([
                    'meta_title' => trim((string) ($item['meta_title'] ?? '')) ?: null,
                    'meta_description' => trim((string) ($item['meta_description'] ?? '')) ?: null,
                    'focus_keywords' => trim((string) ($item['focus_keywords'] ?? '')) ?: null,
                    'seo_robots' => trim((string) ($item['seo_robots'] ?? '')) ?: null,
                    'schema_type' => trim((string) ($item['schema_type'] ?? '')) ?: 'TechArticle',
                ]);
                $score = $scorer->score($guide);
                $guide->seo_score = $score['score'];
                $guide->save();
                $updated++;
            }
        });

        return back()->with('status', __('admin_flash.seo_bulk_updated', ['count' => $updated]));
    }

    public function exportBulkCsv(): StreamedResponse
    {
        Guide::ensureBootstrapped();
        $guides = Guide::query()->orderBy('id')->get();

        return response()->streamDownload(function () use ($guides): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }
            fputcsv($handle, ['id', 'slug', 'title', 'meta_title', 'meta_description', 'focus_keywords', 'seo_robots', 'schema_type', 'seo_score']);
            foreach ($guides as $g) {
                fputcsv($handle, [
                    $g->id,
                    $g->slug,
                    $g->title,
                    (string) ($g->meta_title ?? ''),
                    (string) ($g->meta_description ?? ''),
                    (string) ($g->focus_keywords ?? ''),
                    (string) ($g->seo_robots ?? ''),
                    (string) ($g->schema_type ?? 'TechArticle'),
                    (int) $g->seo_score,
                ]);
            }
            fclose($handle);
        }, 'multibasa-bulk-seo-guides.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function importBulkCsv(Request $request, GuideSeoScorer $scorer): RedirectResponse
    {
        Guide::ensureBootstrapped();

        $request->validate([
            'bulk_csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $path = $request->file('bulk_csv')?->getRealPath();
        if (! is_string($path) || ! is_file($path)) {
            return redirect()->to(lroute('admin.seo.bulk-editor'))->with('error', __('admin_flash.csv_unreadable'));
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            return redirect()->to(lroute('admin.seo.bulk-editor'))->with('error', __('admin_flash.csv_open_failed'));
        }

        $updated = 0;
        fgetcsv($handle);
        DB::transaction(function () use ($handle, $scorer, &$updated): void {
            while (($row = fgetcsv($handle)) !== false) {
                $id = (int) ($row[0] ?? 0);
                $slug = trim((string) ($row[1] ?? ''));
                $guide = $id > 0
                    ? Guide::query()->find($id)
                    : ($slug !== '' ? Guide::query()->where('slug', $slug)->first() : null);

                if ($guide === null) {
                    continue;
                }

                $robots = trim((string) ($row[6] ?? ''));
                $schema = trim((string) ($row[7] ?? 'TechArticle'));

                $guide->fill([
                    'meta_title' => Str::limit(trim((string) ($row[3] ?? '')), 255, '') ?: null,
                    'meta_description' => Str::limit(trim((string) ($row[4] ?? '')), 500, '') ?: null,
                    'focus_keywords' => Str::limit(trim((string) ($row[5] ?? '')), 255, '') ?: null,
                    'seo_robots' => in_array($robots, ['index, follow', 'noindex, follow', 'noindex, nofollow', 'index, nofollow', 'index, follow, noarchive'], true) ? $robots : null,
                    'schema_type' => in_array($schema, ['TechArticle', 'Article', 'HowTo', 'FAQPage', 'VideoObject'], true) ? $schema : 'TechArticle',
                ]);
                $score = $scorer->score($guide);
                $guide->seo_score = $score['score'];
                $guide->save();
                $updated++;
            }
        });
        fclose($handle);

        return redirect()->to(lroute('admin.seo.bulk-editor'))->with('status', __('admin_flash.seo_bulk_csv_imported', ['count' => $updated]));
    }

    public function analyzer(Request $request, SeoAnalyzerService $analyzer): View
    {
        SiteSetting::autoMigrateIfMissing();
        $settings = $this->seo->allSettings();

        return view('admin.seo.analyzer', [
            'activeSubmenu' => 'analyzer',
            'settings' => $settings,
            'audit' => $analyzer->auditSite(),
            'competitorResult' => $request->session()->get('competitor_result'),
        ]);
    }

    public function analyzeCompetitor(Request $request, SeoAnalyzerService $analyzer): RedirectResponse
    {
        $data = $request->validate([
            'competitor_url' => ['required', 'url', 'max:500'],
        ]);

        $result = $analyzer->analyzeCompetitorUrl((string) $data['competitor_url']);
        if (! $result['ok']) {
            return redirect()->to(lroute('admin.seo.analyzer'))->with('error', $result['message']);
        }

        return redirect()
            ->to(lroute('admin.seo.analyzer'))
            ->with('status', $result['message'])
            ->with('competitor_result', $result['data']);
    }

    public function rebuildGuideScores(GuideSeoScorer $scorer): RedirectResponse
    {
        Guide::ensureBootstrapped();
        $count = 0;
        Guide::query()->chunkById(50, function ($guides) use ($scorer, &$count): void {
            foreach ($guides as $guide) {
                $res = $scorer->score($guide);
                $guide->update(['seo_score' => $res['score']]);
                $count++;
            }
        });

        return redirect()->to(lroute('admin.seo.analyzer'))->with('status', __('admin_flash.seo_scores_rebuilt', ['count' => $count]));
    }

    public function pruneOld404Logs(): RedirectResponse
    {
        Seo404Log::ensureTableExists();
        $deleted = Seo404Log::query()
            ->where('last_hit_at', '<', now()->subDays(30))
            ->delete();

        return redirect()->to(lroute('admin.seo.analyzer'))->with('status', __('admin_flash.seo_404_pruned', ['count' => $deleted]));
    }

    public function updateSeoReportSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'seo_report_frequency' => ['required', 'in:weekly,monthly'],
            'seo_report_email' => ['nullable', 'email', 'max:255'],
        ]);

        SiteSetting::set('seo_report_enabled', $request->boolean('seo_report_enabled') ? '1' : '0');
        SiteSetting::set('seo_report_frequency', (string) $data['seo_report_frequency']);
        SiteSetting::set('seo_report_email', trim((string) ($data['seo_report_email'] ?? '')) ?: null);

        return redirect()->to(lroute('admin.seo.analyzer'))->with('status', __('admin_flash.seo_report_saved'));
    }

    public function sendSeoReportNow(): RedirectResponse
    {
        try {
            Artisan::call('multibasa:seo-report', ['--force' => true]);

            return redirect()->to(lroute('admin.seo.analyzer'))->with('status', __('admin_flash.seo_report_sent'));
        } catch (\Throwable $e) {
            return redirect()->to(lroute('admin.seo.analyzer'))->with('error', __('admin_flash.seo_report_failed', ['error' => $e->getMessage()]));
        }
    }

    // -------------------------------------------------------------------------
    // 14. Search Console / GA4 OAuth (BYOK) & Keyword Rank Tracker (/admin/seo/analytics)
    // -------------------------------------------------------------------------

    public function analytics(): View
    {
        \App\Models\SeoTrackedKeyword::ensureTableExists();
        $gsc = app(\App\Services\Seo\GoogleSearchConsoleService::class);
        $publicCfg = $gsc->getPublicConfig();
        if (! empty($publicCfg['is_connected']) && empty($publicCfg['verified_sites'])) {
            try {
                $gsc->fetchVerifiedSites();
                $publicCfg = $gsc->getPublicConfig();
            } catch (\Throwable) {
                // Non-fatal on page render.
            }
        }
        $keywords = \App\Models\SeoTrackedKeyword::query()
            ->orderByRaw('position IS NULL ASC')
            ->orderBy('position')
            ->orderBy('keyword')
            ->get();

        $seoAll = $this->seo->allSettings();
        $indexNowLogs = json_decode((string) ($seoAll['seo_indexnow_logs_json'] ?? ''), true);

        return view('admin.seo.analytics', [
            'activeSubmenu' => 'analytics',
            'gsc' => $publicCfg,
            'keywords' => $keywords,
            'redirectUri' => route('admin.seo.analytics.oauth.callback'),
            'supportedLocales' => config('locales.supported', ['id', 'en']),
            'indexNowEnabled' => $this->seo->isModuleEnabled('seo_mod_indexnow', $seoAll),
            'indexNowKey' => trim((string) ($seoAll['seo_indexnow_key'] ?? '')),
            'indexNowLogs' => is_array($indexNowLogs) ? array_slice($indexNowLogs, 0, 5) : [],
            'canonicalBase' => $this->seo->canonicalBase($seoAll),
        ]);
    }

    public function saveGscConfig(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'client_id' => ['nullable', 'string', 'max:255'],
            'client_secret' => ['nullable', 'string', 'max:255'],
            'clear_client_secret' => ['nullable', 'boolean'],
            'site_url' => ['nullable', 'string', 'max:255'],
            'ga4_property_id' => ['nullable', 'string', 'max:40'],
        ]);

        app(\App\Services\Seo\GoogleSearchConsoleService::class)->saveConfig([
            'client_id' => $data['client_id'] ?? '',
            'client_secret' => $data['client_secret'] ?? '',
            'clear_client_secret' => $request->boolean('clear_client_secret'),
            'site_url' => $data['site_url'] ?? '',
            'ga4_property_id' => $data['ga4_property_id'] ?? '',
        ]);

        return redirect()->to(lroute('admin.seo.analytics'))->with('status', __('admin_seo.gsc_flash_saved'));
    }

    public function redirectGscOAuth(Request $request): RedirectResponse
    {
        $gsc = app(\App\Services\Seo\GoogleSearchConsoleService::class);
        try {
            $state = bin2hex(random_bytes(24));
            $request->session()->put('seo_gsc_oauth_state', $state);
            $url = $gsc->buildAuthUrl(route('admin.seo.analytics.oauth.callback'), $state);

            return redirect()->away($url);
        } catch (\Throwable $e) {
            return redirect()->to(lroute('admin.seo.analytics'))->withErrors(['gsc_oauth' => $e->getMessage()]);
        }
    }

    public function handleGscOAuthCallback(Request $request): RedirectResponse
    {
        $expectedState = (string) $request->session()->pull('seo_gsc_oauth_state', '');
        $givenState = (string) $request->query('state', '');
        if ($expectedState === '' || ! hash_equals($expectedState, $givenState)) {
            return redirect()->to(lroute('admin.seo.analytics'))->withErrors(['gsc_oauth' => __('admin_seo.gsc_err_invalid_state')]);
        }

        if ($request->filled('error')) {
            return redirect()->to(lroute('admin.seo.analytics'))->withErrors(['gsc_oauth' => (string) $request->query('error')]);
        }

        $code = trim((string) $request->query('code', ''));
        if ($code === '') {
            return redirect()->to(lroute('admin.seo.analytics'))->withErrors(['gsc_oauth' => __('admin_seo.gsc_err_missing_code')]);
        }

        $res = app(\App\Services\Seo\GoogleSearchConsoleService::class)
            ->exchangeCode($code, route('admin.seo.analytics.oauth.callback'));

        if (! $res['ok']) {
            return redirect()->to(lroute('admin.seo.analytics'))->withErrors(['gsc_oauth' => (string) ($res['message'] ?? 'OAuth error')]);
        }

        return redirect()->to(lroute('admin.seo.analytics'))->with('status', __('admin_seo.gsc_flash_connected'));
    }

    public function disconnectGsc(): RedirectResponse
    {
        app(\App\Services\Seo\GoogleSearchConsoleService::class)->disconnect();

        return redirect()->to(lroute('admin.seo.analytics'))->with('status', __('admin_seo.gsc_flash_disconnected'));
    }

    public function syncGscAnalytics(Request $request): RedirectResponse
    {
        $days = (int) $request->input('days', 28);
        try {
            $summary = app(\App\Services\Seo\GoogleSearchConsoleService::class)->syncSearchAnalytics($days);

            return redirect()->to(lroute('admin.seo.analytics'))->with('status', __('admin_seo.gsc_flash_synced', [
                'clicks' => $summary['clicks'],
                'impressions' => $summary['impressions'],
                'keywords' => $summary['updated_keywords'] ?? 0,
            ]));
        } catch (\Throwable $e) {
            return redirect()->to(lroute('admin.seo.analytics'))->withErrors(['gsc_sync' => $e->getMessage()]);
        }
    }

    public function inspectGscUrl(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'inspection_url' => ['required', 'url', 'max:500'],
        ]);

        try {
            $res = app(\App\Services\Seo\GoogleSearchConsoleService::class)->inspectUrl((string) $data['inspection_url']);

            return redirect()->to(lroute('admin.seo.analytics'))->with('status', __('admin_seo.gsc_flash_inspected', [
                'verdict' => $res['verdict'],
                'state' => $res['coverage_state'],
            ]));
        } catch (\Throwable $e) {
            return redirect()->to(lroute('admin.seo.analytics'))->withErrors(['gsc_inspect' => $e->getMessage()]);
        }
    }

    public function storeTrackedKeyword(Request $request): RedirectResponse
    {
        \App\Models\SeoTrackedKeyword::ensureTableExists();

        $data = $request->validate([
            'keyword' => ['required', 'string', 'max:255'],
            'target_url' => ['nullable', 'url', 'max:500'],
            'locale' => ['nullable', 'string', 'in:' . implode(',', config('locales.supported', ['id', 'en']))],
        ]);

        $kw = trim((string) $data['keyword']);
        \App\Models\SeoTrackedKeyword::query()->updateOrCreate(
            ['keyword' => $kw],
            [
                'target_url' => trim((string) ($data['target_url'] ?? '')) !== '' ? trim((string) $data['target_url']) : null,
                'locale' => (string) ($data['locale'] ?? 'id'),
            ]
        );

        return redirect()->to(lroute('admin.seo.analytics'))->with('status', __('admin_seo.gsc_kw_saved', ['keyword' => $kw]));
    }

    public function deleteTrackedKeyword(\App\Models\SeoTrackedKeyword $seoTrackedKeyword): RedirectResponse
    {
        $kw = $seoTrackedKeyword->keyword;
        $seoTrackedKeyword->delete();

        return redirect()->to(lroute('admin.seo.analytics'))->with('status', __('admin_seo.gsc_kw_deleted', ['keyword' => $kw]));
    }
}

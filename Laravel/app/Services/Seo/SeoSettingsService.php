<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Guide;
use App\Models\GuideCategory;
use App\Models\Plan;
use App\Models\PluginRelease;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SeoSettingsService
{
    public const DEFAULT_SITE_TITLE = 'MultiBasa - Download Plugin WordPress Multibahasa Gratis';

    public const MAX_TITLE_LENGTH = 65;

    public const DEFAULT_SITE_DESCRIPTION = 'MultiBasa adalah plugin WordPress multibahasa gratis dengan bahasa tanpa batas, WooCommerce, Elementor, editor .po/.mo, AI BYOK, dan Live Editor.';

    public const DEFAULT_ROBOTS_ADVANCED = 'max-snippet:-1, max-image-preview:large, max-video-preview:-1';

    public const HERO_YOUTUBE_ID = '5wClgjI6qvo';

    public const HERO_VIDEO_UPLOAD_DATE = '2026-11-28T16:06:46-08:00';

    public const HERO_VIDEO_DURATION_SECONDS = 52;

    /**
     * Canonical metadata and Google Search Central VideoObject details for the Homepage YouTube demo.
     *
     * @param  array<string, string|null>|null  $settings
     * @return array<string, mixed>
     */
    public function heroVideoMetadata(string $locale = 'id', ?array $settings = null): array
    {
        $all = $settings ?? $this->allSettings();
        $base = $this->canonicalBase($all);
        $isId = $locale === 'id';
        $isEn = $locale === 'en';
        $videoId = self::HERO_YOUTUBE_ID;
        $posterFile = public_path('images/multibasa-demo-poster.png');
        $posterVer = is_file($posterFile) ? (string) @filemtime($posterFile) : '1';
        $localPosterUrl = $this->normalizeCanonicalUrlScheme($base.'/images/multibasa-demo-poster.png');

        $videoTitle = $isId
            ? 'Plugin WordPress Multibahasa Gratis dengan Bahasa Tanpa Batas & AI BYOK'
            : ($isEn
                ? 'Free WordPress Multilingual Plugin with Unlimited Languages & BYOK AI'
                : (string) __('home.page_title', [], $locale));
        $videoDesc = $isId
            ? 'Video demonstrasi MultiBasa untuk WordPress: bahasa target tanpa batas, arsitektur API AI sendiri (BYOK), Live Visual Editor, dukungan Arab RTL, serta SEO hreflang siap diindeks Google.'
            : ($isEn
                ? 'Interactive demonstration of MultiBasa for WordPress: unlimited target languages, Bring-Your-Own-Key (BYOK) AI architecture, Live Visual Editor, RTL Arabic support, and Google-indexable hreflang SEO.'
                : (string) __('home.hero_subtitle', [], $locale));

        return [
            'id' => $videoId,
            'embed_url' => 'https://www.youtube.com/embed/'.$videoId,
            'watch_url' => 'https://www.youtube.com/watch?v='.$videoId,
            'thumbnail_urls' => [
                $localPosterUrl,
                'https://i.ytimg.com/vi/'.$videoId.'/maxresdefault.jpg',
            ],
            'poster_src' => asset('images/multibasa-demo-poster.png').'?v='.$posterVer,
            'upload_date' => self::HERO_VIDEO_UPLOAD_DATE,
            'duration_seconds' => self::HERO_VIDEO_DURATION_SECONDS,
            'duration_iso' => 'PT'.self::HERO_VIDEO_DURATION_SECONDS.'S',
            'width' => 1920,
            'height' => 960,
            'title' => $videoTitle,
            'description' => $videoDesc,
        ];
    }

    /**
     * All Rank Math-parity modular SEO switches grouped by category.
     *
     * @return array<string, array{key: string, default: bool, group: string, label: string, description: string, badge: string, route?: string}>
     */
    public function moduleDefinitions(): array
    {
        return [
            'seo_mod_meta' => [
                'key' => 'seo_mod_meta',
                'default' => true,
                'group' => 'foundation',
                'label' => __('seo_svc.mod_meta_label'),
                'description' => __('seo_svc.mod_meta_desc'),
                'badge' => __('seo_svc.badge_core'),
                'route' => 'admin.seo.meta',
            ],
            'seo_mod_social' => [
                'key' => 'seo_mod_social',
                'default' => true,
                'group' => 'foundation',
                'label' => __('seo_svc.mod_social_label'),
                'description' => __('seo_svc.mod_social_desc'),
                'badge' => __('seo_svc.badge_core'),
                'route' => 'admin.seo.social',
            ],
            'seo_mod_scripts' => [
                'key' => 'seo_mod_scripts',
                'default' => true,
                'group' => 'foundation',
                'label' => __('seo_svc.mod_scripts_label'),
                'description' => __('seo_svc.mod_scripts_desc'),
                'badge' => __('seo_svc.badge_core'),
                'route' => 'admin.seo.scripts',
            ],
            'seo_mod_webmaster' => [
                'key' => 'seo_mod_webmaster',
                'default' => true,
                'group' => 'foundation',
                'label' => __('seo_svc.mod_webmaster_label'),
                'description' => __('seo_svc.mod_webmaster_desc'),
                'badge' => __('seo_svc.badge_core'),
                'route' => 'admin.seo.webmaster',
            ],
            'seo_mod_indexnow' => [
                'key' => 'seo_mod_indexnow',
                'default' => false,
                'group' => 'foundation',
                'label' => __('seo_svc.mod_indexnow_label'),
                'description' => __('seo_svc.mod_indexnow_desc'),
                'badge' => 'PRO',
                'route' => 'admin.seo.webmaster',
            ],
            'seo_mod_breadcrumbs' => [
                'key' => 'seo_mod_breadcrumbs',
                'default' => true,
                'group' => 'foundation',
                'label' => __('seo_svc.mod_breadcrumbs_label'),
                'description' => __('seo_svc.mod_breadcrumbs_desc'),
                'badge' => __('seo_svc.badge_core'),
                'route' => 'admin.seo.meta',
            ],
            'seo_mod_x_robots_private' => [
                'key' => 'seo_mod_x_robots_private',
                'default' => true,
                'group' => 'foundation',
                'label' => __('seo_svc.mod_x_robots_label'),
                'description' => __('seo_svc.mod_x_robots_desc'),
                'badge' => __('seo_svc.badge_security'),
                'route' => 'admin.seo.meta',
            ],
            'seo_mod_schema' => [
                'key' => 'seo_mod_schema',
                'default' => true,
                'group' => 'schema_sitemap',
                'label' => __('seo_svc.mod_schema_label'),
                'description' => __('seo_svc.mod_schema_desc'),
                'badge' => 'PRO',
                'route' => 'admin.seo.schema',
            ],
            'seo_mod_local_kml' => [
                'key' => 'seo_mod_local_kml',
                'default' => false,
                'group' => 'schema_sitemap',
                'label' => __('seo_svc.mod_local_kml_label'),
                'description' => __('seo_svc.mod_local_kml_desc'),
                'badge' => 'PRO',
                'route' => 'admin.seo.schema',
            ],
            'seo_mod_sitemap' => [
                'key' => 'seo_mod_sitemap',
                'default' => true,
                'group' => 'schema_sitemap',
                'label' => __('seo_svc.mod_sitemap_label'),
                'description' => __('seo_svc.mod_sitemap_desc'),
                'badge' => __('seo_svc.badge_core'),
                'route' => 'admin.seo.sitemap',
            ],
            'seo_mod_video_sitemap' => [
                'key' => 'seo_mod_video_sitemap',
                'default' => true,
                'group' => 'schema_sitemap',
                'label' => __('seo_svc.mod_video_sitemap_label'),
                'description' => __('seo_svc.mod_video_sitemap_desc'),
                'badge' => 'PRO',
                'route' => 'admin.seo.sitemap',
            ],
            'seo_mod_news_sitemap' => [
                'key' => 'seo_mod_news_sitemap',
                'default' => false,
                'group' => 'schema_sitemap',
                'label' => __('seo_svc.mod_news_sitemap_label'),
                'description' => __('seo_svc.mod_news_sitemap_desc'),
                'badge' => 'PRO',
                'route' => 'admin.seo.sitemap',
            ],
            'seo_mod_rss' => [
                'key' => 'seo_mod_rss',
                'default' => true,
                'group' => 'schema_sitemap',
                'label' => __('seo_svc.mod_rss_label'),
                'description' => __('seo_svc.mod_rss_desc'),
                'badge' => __('seo_svc.badge_core'),
                'route' => 'admin.seo.sitemap',
            ],
            'seo_mod_robots' => [
                'key' => 'seo_mod_robots',
                'default' => true,
                'group' => 'schema_sitemap',
                'label' => __('seo_svc.mod_robots_label'),
                'description' => __('seo_svc.mod_robots_desc'),
                'badge' => __('seo_svc.badge_core'),
                'route' => 'admin.seo.robots',
            ],
            'seo_mod_llms' => [
                'key' => 'seo_mod_llms',
                'default' => true,
                'group' => 'schema_sitemap',
                'label' => __('seo_svc.mod_llms_label'),
                'description' => __('seo_svc.mod_llms_desc'),
                'badge' => 'AI SEO',
                'route' => 'admin.seo.llms',
            ],
            'seo_mod_image_seo' => [
                'key' => 'seo_mod_image_seo',
                'default' => true,
                'group' => 'operations',
                'label' => __('seo_svc.mod_image_seo_label'),
                'description' => __('seo_svc.mod_image_seo_desc'),
                'badge' => 'PRO',
                'route' => 'admin.seo.links-images',
            ],
            'seo_mod_links' => [
                'key' => 'seo_mod_links',
                'default' => true,
                'group' => 'operations',
                'label' => __('seo_svc.mod_links_label'),
                'description' => __('seo_svc.mod_links_desc'),
                'badge' => 'PRO',
                'route' => 'admin.seo.links-images',
            ],
            'seo_mod_redirects' => [
                'key' => 'seo_mod_redirects',
                'default' => true,
                'group' => 'operations',
                'label' => __('seo_svc.mod_redirects_label'),
                'description' => __('seo_svc.mod_redirects_desc'),
                'badge' => 'PRO',
                'route' => 'admin.seo.redirects',
            ],
            'seo_mod_auto_redirect_slug' => [
                'key' => 'seo_mod_auto_redirect_slug',
                'default' => true,
                'group' => 'operations',
                'label' => __('seo_svc.mod_auto_redirect_slug_label'),
                'description' => __('seo_svc.mod_auto_redirect_slug_desc'),
                'badge' => __('seo_svc.badge_core'),
                'route' => 'admin.seo.redirects',
            ],
            'seo_mod_404_monitor' => [
                'key' => 'seo_mod_404_monitor',
                'default' => true,
                'group' => 'operations',
                'label' => __('seo_svc.mod_404_label'),
                'description' => __('seo_svc.mod_404_desc'),
                'badge' => __('seo_svc.badge_core'),
                'route' => 'admin.seo.redirects',
            ],
        ];
    }

    /**
     * Strict whitelist of SEO keys safe to export & import as JSON.
     *
     * @return list<string>
     */
    public function exportableKeys(): array
    {
        return array_values(array_merge(
            array_keys($this->moduleDefinitions()),
            [
                'meta_title',
                'meta_description',
                'meta_keywords',
                'robots_indexing',
                'canonical_base_url',
                'og_image_url',
                'custom_head_code',
                'custom_body_open_code',
                'custom_footer_code',
                'seo_title_separator',
                'seo_guide_title_template',
                'seo_robots_advanced',
                'seo_breadcrumb_separator',
                'seo_breadcrumb_home_label',
                'seo_auto_detect_locale_mode',
                'seo_meta_title_en',
                'seo_meta_description_en',
                'seo_guide_title_template_en',
                'seo_breadcrumb_home_label_en',
                'seo_meta_translations_json',
                'seo_page_overrides_json',
                'seo_og_site_name',
                'seo_og_locale',
                'seo_twitter_card',
                'seo_twitter_site',
                'seo_twitter_creator',
                'seo_fb_app_id',
                'seo_fb_page_url',
                'seo_og_watermark_enabled',
                'seo_og_watermark_text',
                'seo_verify_google',
                'seo_verify_bing',
                'seo_verify_yandex',
                'seo_verify_pinterest',
                'seo_ga4_measurement_id',
                'seo_indexnow_key',
                'seo_schema_type',
                'seo_schema_name',
                'seo_schema_logo',
                'seo_schema_email',
                'seo_schema_description',
                'seo_schema_same_as',
                'seo_schema_searchbox',
                'seo_schema_software_app',
                'seo_local_phone',
                'seo_local_street',
                'seo_local_city',
                'seo_local_postal',
                'seo_local_country',
                'seo_local_lat',
                'seo_local_lng',
                'seo_local_hours',
                'seo_schema_custom_templates_json',
                'seo_sitemap_html_enabled',
                'seo_sitemap_include_pages',
                'seo_sitemap_include_guides',
                'seo_sitemap_include_categories',
                'seo_sitemap_include_images',
                'seo_sitemap_page_freq',
                'seo_sitemap_guide_freq',
                'seo_sitemap_exclude_slugs',
                'seo_news_publication_name',
                'seo_news_language',
                'seo_rss_before',
                'seo_rss_after',
                'seo_robots_txt',
                'seo_robots_auto_sitemap',
                'seo_llms_mode',
                'seo_llms_custom_notes',
                'seo_llms_manual_content',
                'seo_img_auto_alt',
                'seo_img_alt_template',
                'seo_img_auto_title',
                'seo_img_lazy',
                'seo_links_nofollow_external',
                'seo_links_nofollow_whitelist',
                'seo_links_open_new_tab',
                'seo_404_exclude_paths',
                'seo_report_enabled',
                'seo_report_frequency',
                'seo_report_email',
            ]
        ));
    }

    /**
     * @param  array<string, string|null>|null  $settings
     */
    public function isModuleEnabled(string $key, ?array $settings = null): bool
    {
        $defs = $this->moduleDefinitions();
        $default = $defs[$key]['default'] ?? true;
        $all = $settings ?? $this->allSettings();

        if (! array_key_exists($key, $all) || $all[$key] === null || $all[$key] === '') {
            return $default;
        }

        return in_array((string) $all[$key], ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * @return array<string, string|null>
     */
    public function allSettings(): array
    {
        try {
            return SiteSetting::allCached();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @param  array<string, string|null>|null  $settings
     */
    public function canonicalBase(?array $settings = null): string
    {
        $all = $settings ?? $this->allSettings();
        $base = rtrim((string) ($all['canonical_base_url'] ?? config('app.url')), '/');
        if ($base === '') {
            $base = rtrim(url('/'), '/');
        }

        return $this->normalizeCanonicalUrlScheme($base);
    }

    /**
     * Upgrade accidental http:// URLs to https:// on production / HTTPS non-local hosts so
     * Google Search Console HTTPS properties never drop cross-protocol sitemap or canonical URLs.
     */
    public function normalizeCanonicalUrlScheme(string $url): string
    {
        $trimmed = trim($url);
        if (! str_starts_with(strtolower($trimmed), 'http://')) {
            return $trimmed;
        }

        $host = strtolower((string) parse_url($trimmed, PHP_URL_HOST));
        if ($host === '' || in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || str_ends_with($host, '.local') || str_ends_with($host, '.test')) {
            return $trimmed;
        }

        $appEnv = strtolower((string) config('app.env', 'production'));
        $isHttpsRequest = false;
        try {
            $isHttpsRequest = app()->bound('request') && request()->isSecure();
        } catch (\Throwable) {
            $isHttpsRequest = false;
        }

        if ($appEnv === 'production' || $isHttpsRequest || str_starts_with(strtolower((string) config('app.url')), 'https://')) {
            return 'https://'.substr($trimmed, 7);
        }

        return $trimmed;
    }

    /**
     * Storefront routes eligible for per-page SEO meta overrides.
     *
     * @return array<string, array{label: string, path: string, default_title: string, default_desc: string}>
     */
    public function storefrontPages(): array
    {
        return [
            'home' => [
                'label' => __('seo_svc.page_home'),
                'en_label' => 'Home',
                'path' => '/id',
                'en_path' => '/',
                'default_title' => 'MultiBasa - Download Plugin WordPress Multibahasa Gratis',
                'default_desc' => 'MultiBasa adalah plugin WordPress multibahasa gratis dengan AI BYOK, Custom Translate, Live Editor, serta SEO multilingual dengan slug URL terjemahan.',
                'default_en_title' => 'MultiBasa - Free WordPress Multilingual Plugin Download',
                'default_en_desc' => 'MultiBasa is a free WordPress multilingual plugin with AI BYOK, Custom Translate, Live Editor, and multilingual SEO with translated URL slugs.',
            ],
            'about' => [
                'label' => __('seo_svc.page_about'),
                'en_label' => 'About',
                'path' => '/id/tentang',
                'en_path' => '/about',
                'default_title' => 'Tentang MultiBasa: Plugin WordPress Multibahasa Berbasis AI',
                'default_desc' => 'Kenali MultiBasa: masalah yang diselesaikan, alasan dibuat, siapa penggunanya, dan prinsip produk plugin WordPress multibahasa dengan AI milik Anda.',
                'default_en_title' => 'About MultiBasa: AI-Powered WordPress Multilingual Plugin',
                'default_en_desc' => 'Get to know MultiBasa: the problem it solves, why it was built, who it is for, and the product principles behind this bring-your-own-AI WordPress plugin.',
            ],
            'features' => [
                'label' => __('seo_svc.page_features'),
                'en_label' => 'Key Features',
                'path' => '/id/fitur',
                'en_path' => '/features',
                'default_title' => 'Fitur MultiBasa: Free Core & Add-on Pro WordPress',
                'default_desc' => 'MultiBasa Free: bahasa tanpa batas, SEO Meta, Slug UTF-8, Sitemap, Translate All, WooCommerce, Elementor & .po/.mo. Add-on Pro untuk Bulk & Analytics.',
                'default_en_title' => 'MultiBasa Features: Free Core & Pro Add-on for WordPress',
                'default_en_desc' => 'MultiBasa Free: unlimited languages, SEO Meta, UTF-8 slugs, XML sitemaps, Translate All, WooCommerce & Elementor. Pro adds Async Queue & Analytics.',
            ],
            'pricing' => [
                'label' => __('seo_svc.page_pricing'),
                'en_label' => 'Pricing',
                'path' => '/id/harga',
                'en_path' => '/pricing',
                'default_title' => 'Harga MultiBasa: Edisi Gratis & Add-on Pro WordPress',
                'default_desc' => 'Bandingkan MultiBasa Free (unlimited bahasa, SEO Meta, Slug UTF-8, XML Sitemap, Translate All) dengan add-on Pro Bulk Queue, Analytics & White-Label.',
                'default_en_title' => 'MultiBasa Pricing: Free Core & Pro Add-on Plans',
                'default_en_desc' => 'Compare MultiBasa Free (unlimited languages, SEO Meta, UTF-8 slugs, sitemaps, Translate All) with Pro for Background Bulk Queue, Analytics & White-Label.',
            ],
            'docs' => [
                'label' => __('seo_svc.page_docs'),
                'en_label' => 'Documentation',
                'path' => '/id/panduan',
                'en_path' => '/docs',
                'default_title' => 'Panduan & Tutorial MultiBasa',
                'default_desc' => 'Panduan MultiBasa langkah demi langkah: instalasi, Setup Wizard, kunci API AI, SEO hreflang, WooCommerce, Elementor, serta upgrade dan aktivasi lisensi Pro.',
                'default_en_title' => 'Guides & Tutorials: MultiBasa',
                'default_en_desc' => 'Step-by-step MultiBasa guides: installation, Setup Wizard, AI API keys, hreflang SEO, WooCommerce, Elementor, plus Pro upgrade and license activation.',
            ],
            'contact' => [
                'label' => __('seo_svc.page_contact'),
                'en_label' => 'Contact',
                'path' => '/id/kontak',
                'en_path' => '/contact',
                'default_title' => 'Kontak & Bantuan: MultiBasa',
                'default_desc' => 'Hubungi tim MultiBasa untuk pertanyaan paket, bantuan instalasi, kunci API AI, lisensi agensi, atau kendala teknis. Pesan dibalas langsung oleh tim kami.',
                'default_en_title' => 'Contact & Support: MultiBasa',
                'default_en_desc' => 'Contact the MultiBasa team about plans, installation help, AI API keys, agency licensing, or technical issues. Every message is answered by our team.',
            ],
        ];
    }

    /**
     * Resolve effective meta tags and robots directives for the current storefront route.
     *
     * @param  array<string, string|null>  $settings
     * @return array{title: ?string, description: ?string, robots: string}
     */
    public function resolvePageMeta(string $routeName, array $settings, ?string $locale = null): array
    {
        $baseRoute = locale_manager()->baseRouteName($routeName);
        $targetLocale = $locale ?? current_locale();

        $baseRobots = trim((string) ($settings['robots_indexing'] ?? 'index, follow'));
        if ($baseRobots === '') {
            $baseRobots = 'index, follow';
        }
        $advRobots = trim((string) ($settings['seo_robots_advanced'] ?? ''));

        $overrides = $this->decodeJsonArray((string) ($settings['seo_page_overrides_json'] ?? ''));
        $pageOverride = is_array($overrides[$baseRoute] ?? null) ? $overrides[$baseRoute] : [];

        $overrideRobots = trim((string) ($pageOverride['robots'] ?? ''));
        $effectiveRobots = $overrideRobots !== '' ? $overrideRobots : $baseRobots;
        if ($advRobots !== '' && ! str_contains($effectiveRobots, 'noindex')) {
            $effectiveRobots .= ', '.$advRobots;
        }

        if ($targetLocale === 'id') {
            $title = isset($pageOverride['title']) && trim((string) $pageOverride['title']) !== ''
                ? trim((string) $pageOverride['title'])
                : null;
            $desc = isset($pageOverride['description']) && trim((string) $pageOverride['description']) !== ''
                ? trim((string) $pageOverride['description'])
                : null;
        } else {
            $metaTranslations = $this->metaTranslations($settings);
            $locOv = is_array($metaTranslations[$targetLocale]['overrides'][$baseRoute] ?? null)
                ? $metaTranslations[$targetLocale]['overrides'][$baseRoute]
                : [];
            $title = isset($locOv['title']) && trim((string) $locOv['title']) !== ''
                ? trim((string) $locOv['title'])
                : ($targetLocale === 'en' && isset($pageOverride['en_title']) && trim((string) $pageOverride['en_title']) !== ''
                    ? trim((string) $pageOverride['en_title'])
                    : null);
            $desc = isset($locOv['description']) && trim((string) $locOv['description']) !== ''
                ? trim((string) $locOv['description'])
                : ($targetLocale === 'en' && isset($pageOverride['en_description']) && trim((string) $pageOverride['en_description']) !== ''
                    ? trim((string) $pageOverride['en_description'])
                    : null);
        }

        return [
            'title' => $title,
            'description' => $desc,
            'robots' => $effectiveRobots,
        ];
    }

    /**
     * Format single-guide <title> using configured Rank Math-style template & separator.
     *
     * @param  array<string, string|null>|null  $settings
     */
    public function formatGuideTitle(Guide $guide, ?array $settings = null, ?string $locale = null): string
    {
        $all = $settings ?? $this->allSettings();
        $targetLocale = $locale ?? current_locale();
        $customMetaTitle = $guide->localizedSeo('meta_title', $targetLocale);
        $rawTitle = trim((string) ($customMetaTitle ?: $guide->localizedTitle($targetLocale)));
        $sep = trim((string) ($all['seo_title_separator'] ?? ':')) ?: ':';
        $siteName = trim((string) ($all['seo_og_site_name'] ?? 'MultiBasa')) ?: 'MultiBasa';
        $defaultCategory = $targetLocale !== 'id' ? __('nav.docs') : 'Panduan';
        $category = trim((string) ($guide->category?->localizedName($targetLocale) ?? $defaultCategory)) ?: $defaultCategory;

        if ($targetLocale !== 'id') {
            $metaTranslations = $this->metaTranslations($all);
            $locTpl = trim((string) ($metaTranslations[$targetLocale]['seo_guide_title_template'] ?? ''));
            $template = $locTpl !== ''
                ? $locTpl
                : ($targetLocale === 'en'
                    ? trim((string) ($all['seo_guide_title_template_en'] ?? '%title% %sep% MultiBasa Docs'))
                    : '%title% %sep% MultiBasa Docs');
            if ($template === '') {
                $template = '%title% %sep% MultiBasa Docs';
            }
        } else {
            $template = trim((string) ($all['seo_guide_title_template'] ?? ($sep === ':' ? '%title%: %sitename%' : '%title% %sep% %sitename%')));
            if ($template === '') {
                $template = $sep === ':' ? '%title%: %sitename%' : '%title% %sep% %sitename%';
            }
        }

        // If custom meta_title already explicitly includes the brand name, return verbatim to avoid duplication.
        if (trim((string) ($customMetaTitle ?? '')) !== '' && str_contains(mb_strtolower($rawTitle), mb_strtolower($siteName))) {
            return $rawTitle;
        }

        $formatted = str_replace(
            ['%title%', '%sep%', '%sitename%', '%category%'],
            [$rawTitle, $sep, $siteName, $category],
            $template
        );

        $formatted = trim(preg_replace('/\s+:/', ':', preg_replace('/\s{2,}/', ' ', $formatted) ?? $formatted) ?? $formatted);
        // Typography rule (AGENTS.md): never render em/en-dashes; admin templates like "%title% — %sitename%" become "-".
        $formatted = (string) preg_replace('/\s*[\x{2014}\x{2013}]\s*/u', ' - ', $formatted);

        // Website Audit 2026-12: keep <title> within ~65 chars (SERP truncation). When the brand suffix
        // pushes it over, fall back to the bare guide title (brand still present via og:site_name + schema).
        if (mb_strlen($formatted) > self::MAX_TITLE_LENGTH && mb_strlen($rawTitle) <= self::MAX_TITLE_LENGTH) {
            return $rawTitle;
        }

        return $formatted;
    }

    /**
     * Breadcrumb configuration from Meta Tag & Judul settings.
     *
     * @param  array<string, string|null>|null  $settings
     * @return array{enabled: bool, home_label: string, separator: string}
     */
    public function breadcrumbConfig(?array $settings = null, ?string $locale = null): array
    {
        $all = $settings ?? $this->allSettings();
        $target = $locale ?? current_locale();

        $metaTranslations = $target !== 'id' ? $this->metaTranslations($all) : [];
        $locHomeLabel = $target !== 'id' ? trim((string) ($metaTranslations[$target]['seo_breadcrumb_home_label'] ?? '')) : '';

        return [
            'enabled' => $this->isModuleEnabled('seo_mod_breadcrumbs', $all),
            'home_label' => $target === 'id'
                ? (trim((string) ($all['seo_breadcrumb_home_label'] ?? 'Beranda')) ?: 'Beranda')
                : ($locHomeLabel !== ''
                    ? $locHomeLabel
                    : ($target === 'en'
                        ? (trim((string) ($all['seo_breadcrumb_home_label_en'] ?? 'Home')) ?: 'Home')
                        : __('nav.home'))),
            'separator' => trim((string) ($all['seo_breadcrumb_separator'] ?? '›')) ?: '›',
        ];
    }

    /**
     * Decode per-locale AI-translated meta settings stored in seo_meta_translations_json.
     *
     * @param  array<string, string|null>|null  $settings
     * @return array<string, array<string, mixed>>
     */
    public function metaTranslations(?array $settings = null): array
    {
        $all = $settings ?? $this->allSettings();
        $decoded = $this->decodeJsonArray((string) ($all['seo_meta_translations_json'] ?? ''));

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Build Google Rich Results-valid JSON-LD for a published Guide according to its chosen schema_type.
     *
     * @param  array<int, array{id: string, text: string, level: int}>  $toc
     * @param  array<string, string|null>  $settings
     * @return array<string, mixed>
     */
    public function buildGuideSchema(
        Guide $guide,
        string $canonicalUrl,
        string $imageUrl,
        string $seoDesc,
        array $toc,
        array $settings,
        ?string $locale = null
    ): array {
        $targetLocale = $locale ?? current_locale();
        $base = $this->canonicalBase($settings);
        $siteName = trim((string) ($settings['seo_schema_name'] ?? 'MultiBasa')) ?: 'MultiBasa';
        $logoUrl = trim((string) ($settings['seo_schema_logo'] ?? '')) ?: asset('images/multibasa-logo.png');
        $authorName = $guide->localizedAuthorName($targetLocale);
        $categoryName = $guide->category?->localizedName($targetLocale) ?? (string) __('docs.default_category', [], $targetLocale);
        $publishedIso = ($guide->published_at ?? $guide->created_at ?? now())->toIso8601String();
        $modifiedIso = ($guide->updated_at ?? $guide->published_at ?? $guide->created_at ?? now())->toIso8601String();
        $headline = trim((string) ($guide->localizedSeo('meta_title', $targetLocale) ?: $guide->localizedTitle($targetLocale)));
        $localizedHtml = $guide->localizedContentHtml($targetLocale);
        $contentLocale = ($targetLocale === 'id' || $guide->hasCompleteTranslation($targetLocale)) ? $targetLocale : 'en';
        $inLanguage = locale_manager()->bcp47($contentLocale);
        $schemaType = in_array((string) ($guide->schema_type ?? ''), ['TechArticle', 'Article', 'HowTo', 'FAQPage', 'VideoObject'], true)
            ? (string) $guide->schema_type
            : 'TechArticle';

        if ($schemaType === 'HowTo') {
            $steps = $this->extractHowToSteps($localizedHtml, $canonicalUrl);
            if ($steps === []) {
                $steps[] = [
                    '@type' => 'HowToStep',
                    'position' => 1,
                    'name' => $headline,
                    'text' => $seoDesc,
                    'url' => $canonicalUrl,
                ];
            }

            return [
                '@context' => 'https://schema.org',
                '@type' => 'HowTo',
                'name' => $headline,
                'description' => $seoDesc,
                'inLanguage' => $inLanguage,
                'image' => $imageUrl,
                'totalTime' => 'PT'.max(1, (int) ($guide->read_time ?? 4)).'M',
                'step' => $steps,
            ];
        }

        if ($schemaType === 'FAQPage') {
            $questions = $this->extractFaqQuestions($localizedHtml);
            if ($questions === []) {
                $questions[] = [
                    '@type' => 'Question',
                    'name' => $headline,
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $seoDesc,
                    ],
                ];
            }

            $cleanCanonical = $this->normalizeCanonicalUrlScheme($canonicalUrl);

            return [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                '@id' => rtrim($cleanCanonical, '#') . '#faq',
                'url' => $cleanCanonical,
                'name' => $headline,
                'inLanguage' => $inLanguage,
                'mainEntity' => $questions,
            ];
        }

        if ($schemaType === 'VideoObject') {
            $embedUrl = $this->extractFirstVideoEmbed($localizedHtml);

            return array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'VideoObject',
                'name' => $headline,
                'description' => $seoDesc,
                'inLanguage' => $inLanguage,
                'thumbnailUrl' => [$imageUrl],
                'uploadDate' => $publishedIso,
                'embedUrl' => $embedUrl,
                'contentUrl' => $embedUrl ?: $canonicalUrl,
                'publisher' => [
                    '@type' => 'Organization',
                    'name' => $siteName,
                    'logo' => [
                        '@type' => 'ImageObject',
                        'url' => $logoUrl,
                    ],
                ],
            ], static fn ($v): bool => $v !== null && $v !== '');
        }

        $articleSchema = [
            '@context' => 'https://schema.org',
            '@type' => $schemaType,
            'headline' => $headline,
            'description' => $seoDesc,
            'image' => $imageUrl,
            'datePublished' => $publishedIso,
            'dateModified' => $modifiedIso,
            'inLanguage' => $inLanguage,
            'articleSection' => $categoryName,
            'author' => [
                '@type' => 'Person',
                'name' => $authorName,
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => $siteName,
                'url' => $base,
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => $logoUrl,
                ],
            ],
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => $canonicalUrl,
            ],
        ];

        if ($toc !== []) {
            $articleSchema['hasPart'] = array_map(
                static fn (array $tocItem): array => [
                    '@type' => 'WebPageElement',
                    'name' => $tocItem['text'],
                    'url' => $canonicalUrl.'#'.$tocItem['id'],
                ],
                $toc
            );
        }

        return $articleSchema;
    }

    /**
     * Preset contents for robots.txt.
     *
     * @return array<string, array{label: string, content: string}>
     */
    public function robotsPresets(): array
    {
        return [
            'default' => [
                'label' => __('seo_svc.robots_preset_default'),
                'content' => "User-agent: *\nAllow: /\nDisallow: /api/\nDisallow: /admin/\nDisallow: /dashboard/\nDisallow: /checkout/\nDisallow: /orders/\nDisallow: /login\nDisallow: /register\nDisallow: /password/",
            ],
            'block_ai' => [
                'label' => __('seo_svc.robots_preset_block_ai'),
                'content' => "User-agent: *\nAllow: /\nDisallow: /api/\nDisallow: /admin/\nDisallow: /dashboard/\nDisallow: /checkout/\nDisallow: /orders/\nDisallow: /login\nDisallow: /register\nDisallow: /password/\n\nUser-agent: GPTBot\nDisallow: /\n\nUser-agent: CCBot\nDisallow: /\n\nUser-agent: Google-Extended\nDisallow: /",
            ],
            'staging' => [
                'label' => __('seo_svc.robots_preset_staging'),
                'content' => "User-agent: *\nDisallow: /",
            ],
        ];
    }

    /**
     * @param  array<string, string|null>|null  $settings
     */
    public function generateRobotsTxt(?array $settings = null): string
    {
        $all = $settings ?? $this->allSettings();
        $content = trim((string) ($all['seo_robots_txt'] ?? ''));
        if ($content === '') {
            $content = $this->robotsPresets()['default']['content'];
        }

        $autoAppend = ! array_key_exists('seo_robots_auto_sitemap', $all)
            || in_array((string) $all['seo_robots_auto_sitemap'], ['1', 'true', 'yes', 'on'], true);

        if ($autoAppend && $this->isModuleEnabled('seo_mod_sitemap', $all)) {
            $base = $this->canonicalBase($all);
            $lines = [];
            if (! str_contains(strtolower($content), 'sitemap:')) {
                // Single canonical Sitemap Index declaration per Rank Math / Google best practice.
                $lines[] = 'Sitemap: '.$base.'/sitemap_index.xml';
            }
            if ($this->isModuleEnabled('seo_mod_llms', $all) && ! str_contains(strtolower($content), 'llms.txt')) {
                $lines[] = '# AI Discovery: '.$base.'/llms.txt';
            }
            if ($lines !== []) {
                $content .= "\n\n".implode("\n", $lines);
            }
        }

        return rtrim($content)."\n";
    }

    /**
     * @param  array<string, string|null>|null  $settings
     */
    public function generateLlmsTxt(?array $settings = null, ?string $locale = null): string
    {
        $all = $settings ?? $this->allSettings();
        $targetLocale = $locale ?? current_locale();
        $isId = $targetLocale === 'id';
        $isIntl = ! $isId;
        $localeMgr = locale_manager();
        $isDefault = $targetLocale === $localeMgr->defaultLocale();
        $mode = (string) ($all['seo_llms_mode'] ?? 'auto');

        if ($mode === 'custom' && $isDefault) {
            $manual = trim((string) ($all['seo_llms_manual_content'] ?? ''));
            if ($manual !== '') {
                return $manual."\n";
            }
        }

        Guide::ensureBootstrapped();

        $base = $this->canonicalBase($all);
        $brand = trim((string) ($all['seo_schema_name'] ?? 'MultiBasa')) ?: 'MultiBasa';
        $summary = $isId
            ? trim((string) ($all['meta_description'] ?? 'MultiBasa adalah plugin AI translate WordPress yang memakai API key pilihan Anda sendiri untuk halaman, toko WooCommerce, Elementor, SEO multibahasa, dan teks tema tanpa biaya langganan per kata.'))
            : ($targetLocale === 'en'
                ? trim((string) ($all['seo_meta_description_en'] ?? 'MultiBasa is a self-hosted WordPress AI translation plugin using your own API key (Gemini, DeepL, OpenAI) for pages, WooCommerce stores, Elementor layouts, SEO metadata, and theme strings with zero per-word monthly fees.'))
                : trim((string) __('home.hero_subtitle', [], $targetLocale)));

        $md = "# {$brand}\n\n";
        $md .= "> {$summary}\n\n";
        $md .= '- Sitemap Index: '.$base."/sitemap_index.xml\n";
        $md .= ($isIntl ? '- Full Corpus Documentation: ' : '- Dokumentasi Lengkap (Corpus): ').$base."/llms-full.txt\n\n";

        $md .= $isIntl ? "## Key Pages\n\n" : "## Halaman Utama\n\n";
        $pageTitleKeys = [
            'home' => 'nav.home',
            'features' => 'nav.features',
            'pricing' => 'nav.pricing',
            'about' => 'nav.about',
            'docs' => 'nav.docs',
            'contact' => 'nav.contact',
        ];
        $pageDescKeys = [
            'home' => 'home.hero_subtitle',
            'features' => 'features.hero_subtitle',
            'pricing' => 'pricing.hero_subtitle',
            'about' => 'about.hero_subtitle',
            'docs' => 'docs.hero_subtitle',
            'contact' => 'contact.hero_subtitle',
        ];
        foreach ($this->storefrontPages() as $key => $page) {
            $relPath = $localeMgr->route($key, [], $targetLocale, false);
            $url = ($isDefault && $key === 'home') ? $base.'/' : $base.$relPath;
            $label = $isId
                ? $page['label']
                : ($targetLocale === 'en' ? ($page['en_label'] ?? $page['label']) : (string) __($pageTitleKeys[$key] ?? 'nav.home', [], $targetLocale));
            $desc = $isId
                ? $page['default_desc']
                : ($targetLocale === 'en' ? ($page['default_en_desc'] ?? $page['default_desc']) : (string) __($pageDescKeys[$key] ?? 'home.hero_subtitle', [], $targetLocale));
            $md .= "- [{$label}]({$url}): {$desc}\n";
        }

        try {
            Plan::ensureTranslationsReady();
            $plans = Plan::query()->where('is_active', true)->with(Plan::translationRelations())->orderBy('price_idr')->get(['id', 'name', 'slug', 'price_idr', 'price_usd', 'max_activations', 'billing_cycle']);
            if ($plans->isNotEmpty()) {
                $md .= $isIntl ? "\n## Plans & Licensing\n\n" : "\n## Paket & Lisensi\n\n";
                if ($isIntl) {
                    $md .= "- **Free Edition ($0 / Free Forever):** Unlimited target languages, Posts/Pages/CPTs/Gutenberg/Menus/Widgets, SEO Meta (Yoast SEO, Rank Math, AIOSEO, SEOPress & Core), Translated UTF-8 URL Slugs (Slug URL tab), Multilingual XML Sitemaps, Interactive Browser Translate All, WooCommerce HPOS & Multi-Currency Manual Pricing per Language (Simple, Variations, Cart/Checkout/Order Currency & Gateway Filtering), Elementor v3/v4 Atomic, Theme/Plugin/Core .po/.mo/.json Gettext Editor, Live Visual Editor, Custom Translate, BYOK AI + Failover, Glossary, Switcher < 5 KB, Team RBAC, Export/Import, WP-CLI, and hreflang/RTL SEO.\n";
                    foreach ($plans as $plan) {
                        $price = $plan->formattedPriceUsd();
                        $cycle = $plan->billing_cycle === 'lifetime' ? 'One-time (Lifetime)' : 'Per year';
                        $sites = (int) $plan->max_activations === 0 ? 'Unlimited domains' : ((int) $plan->max_activations.' domain(s)');
                        $md .= "- **{$plan->localizedName($targetLocale)} ({$price}, {$cycle}):** {$sites}, Pro companion add-on (Async Background Bulk Queue via Action Scheduler / WP-Cron, Auto-Translate on Publish/Update + Live Editor Auto-Page, Cookieless Local & Realtime Analytics, Agency White-Label), Customer Portal `.zip` releases.\n";
                    }
                } else {
                    $md .= "- **Free Edition (Rp 0 / Gratis Selamanya):** Bahasa target tanpa batas, Post/Halaman/CPT/Gutenberg/Menu/Widget, SEO Meta (Yoast SEO, Rank Math, AIOSEO, SEOPress & Core), Slug URL UTF-8 Terjemahan (tab Slug URL), XML Sitemap Multibahasa, Translate All Interaktif (Browser), WooCommerce HPOS & Harga Manual Multi-Mata Uang per Bahasa (Simple, Variasi, Cart/Checkout/Order & Filter Gateway), Elementor v3/v4 Atomic, Editor .po/.mo/.json Tema/Plugin/WP Core, Live Visual Editor, Custom Translate, AI BYOK + Failover, Glosarium, Switcher < 5 KB, RBAC Tim, Ekspor/Impor, WP-CLI, dan hreflang/RTL.\n";
                    foreach ($plans as $plan) {
                        $price = 'Rp '.number_format((int) $plan->price_idr, 0, ',', '.');
                        $cycle = $plan->billing_cycle === 'lifetime' ? 'Sekali bayar (Lifetime)' : 'Per tahun';
                        $sites = (int) $plan->max_activations === 0 ? 'Unlimited domain' : ((int) $plan->max_activations.' domain');
                        $md .= "- **{$plan->name} ({$price}, {$cycle}):** {$sites}, add-on Pro (Antrean Bulk Latar Belakang Action Scheduler / WP-Cron, Auto-Translate Publish/Update + Live Editor Auto-Page, Analytics Lokal Tanpa Cookie & Realtime, Agency White-Label), rilis `.zip` via Customer Portal.\n";
                    }
                }
            }
        } catch (\Throwable) {
            // Skip plan block when plans table unavailable.
        }

        Guide::ensureBootstrapped();
        $guides = $this->indexablePublishedGuides()
            ->with(Guide::translationRelations())
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->get(['id', 'title', 'slug', 'excerpt', 'guide_category_id', 'seo_robots', 'canonical_url']);

        if ($guides->isNotEmpty()) {
            $md .= $isIntl ? "\n## Documentation & Guides\n\n" : "\n## Panduan & Dokumentasi\n\n";
            foreach ($guides as $guide) {
                if ($isIntl && ! $guide->hasCompleteTranslation($targetLocale) && ! $guide->hasCompleteTranslation('en')) {
                    continue;
                }
                $canonicalGuideLocale = ($isId || $guide->hasCompleteTranslation($targetLocale)) ? $targetLocale : 'en';
                $gTitle = $guide->localizedTitle($canonicalGuideLocale);
                $gPath = $localeMgr->route('docs.show', ['slug' => $guide->localizedSlug($canonicalGuideLocale)], $canonicalGuideLocale, false);
                $excerpt = trim(strip_tags($guide->localizedExcerpt($canonicalGuideLocale)));
                $catPrefix = $guide->category ? '['.$guide->category->localizedName($targetLocale).'] ' : '';
                $md .= "- [{$gTitle}]({$base}{$gPath}): {$catPrefix}{$excerpt}\n";
            }
        }

        $customNotes = trim((string) ($all['seo_llms_custom_notes'] ?? ''));
        if ($customNotes !== '') {
            $md .= $isIntl ? "\n## Additional Notes\n\n{$customNotes}\n" : "\n## Catatan Tambahan\n\n{$customNotes}\n";
        }

        return $md;
    }

    /**
     * @param  array<string, string|null>|null  $settings
     */
    public function generateLlmsFullTxt(?array $settings = null): string
    {
        $all = $settings ?? $this->allSettings();
        Guide::ensureBootstrapped();

        $base = $this->canonicalBase($all);
        $brand = trim((string) ($all['seo_schema_name'] ?? 'MultiBasa')) ?: 'MultiBasa';

        $md = "# {$brand} — Complete Documentation Corpus\n\n";
        $md .= "Source Index: {$base}/llms.txt\n";
        $md .= "Canonical Base: {$base}\n\n";

        $localeMgr = locale_manager();
        $defaultLocale = $localeMgr->defaultLocale();
        $sourceLocale = $localeMgr->contentSourceLocale();

        $guides = $this->indexablePublishedGuides()
            ->with(Guide::translationRelations())
            ->orderBy('id')
            ->get(['id', 'title', 'slug', 'excerpt', 'content_html', 'updated_at', 'published_at', 'guide_category_id', 'seo_robots', 'canonical_url']);

        foreach ($guides as $guide) {
            $docLocale = ($defaultLocale === $sourceLocale || $guide->hasCompleteTranslation($defaultLocale))
                ? $defaultLocale
                : $sourceLocale;
            $docSlug = $docLocale === $sourceLocale ? (string) $guide->slug : $guide->localizedSlug($docLocale);
            $docPath = $localeMgr->route('docs.show', ['slug' => $docSlug], $docLocale, false);
            $docTitle = $guide->localizedTitle($docLocale);
            $docExcerpt = trim(strip_tags($guide->localizedExcerpt($docLocale)));
            $docHtml = $guide->localizedContentHtml($docLocale);

            $md .= "---\n\n";
            $md .= "## {$docTitle}\n\n";
            $md .= '- URL: '.$base.$docPath."\n";
            if ($guide->category) {
                $md .= '- Category: '.$guide->category->localizedName($docLocale)."\n";
            }
            $updated = ($guide->updated_at ?? $guide->published_at ?? now())->toDateString();
            $md .= "- Updated: {$updated}\n\n";

            if ($docExcerpt !== '') {
                $md .= '> '.$docExcerpt."\n\n";
            }

            $md .= $this->htmlToMarkdown($docHtml)."\n\n";
        }

        return rtrim($md)."\n";
    }

    /**
     * Build global Rank Math-style JSON-LD graph nodes for Storefront pages.
     *
     * @param  array<string, string|null>  $settings
     * @return array<int, array<string, mixed>>
     */
    public function buildGlobalSchemas(string $routeName, array $settings, ?string $locale = null, ?string $pageUrl = null): array
    {
        if (! $this->isModuleEnabled('seo_mod_schema', $settings)) {
            return [];
        }

        $localeMgr = locale_manager();
        $baseRoute = $localeMgr->baseRouteName($routeName);
        $targetLocale = $locale ?? current_locale();
        $isId = $targetLocale === 'id';
        $isEn = $targetLocale === 'en';
        $isDefault = $targetLocale === $localeMgr->defaultLocale();
        $inLanguage = $localeMgr->bcp47($targetLocale);

        $base = $this->canonicalBase($settings);
        $homeRelPath = $localeMgr->route('home', [], $targetLocale, false);
        $localizedHomeUrl = $isDefault ? $base : $base . $homeRelPath;
        $canonicalPageUrl = trim((string) ($pageUrl ?? ''));
        if ($canonicalPageUrl === '') {
            if ($baseRoute === 'home') {
                $canonicalPageUrl = $isDefault ? $base . '/' : $base . $homeRelPath;
            } elseif (in_array($baseRoute, ['pricing', 'contact', 'docs', 'about', 'features', 'terms', 'privacy', 'seo.html-sitemap'], true)) {
                $canonicalPageUrl = $base . $localeMgr->route($baseRoute, [], $targetLocale, false);
            } else {
                $canonicalPageUrl = $localizedHomeUrl;
            }
        }
        $canonicalPageUrl = $this->normalizeCanonicalUrlScheme($canonicalPageUrl);
        $localizedWebsiteId = $isDefault ? $base . '/#website' : $base . $homeRelPath . '/#website';
        $localizedDocsPath = $localeMgr->route('docs', [], $targetLocale, false);
        $orgType = (string) ($settings['seo_schema_type'] ?? 'Organization');
        if (! in_array($orgType, ['Organization', 'Person', 'LocalBusiness'], true)) {
            $orgType = 'Organization';
        }

        $name = trim((string) ($settings['seo_schema_name'] ?? 'MultiBasa')) ?: 'MultiBasa';
        $logo = trim((string) ($settings['seo_schema_logo'] ?? ''));
        if ($logo === '') {
            $logo = ! empty($settings['og_image_url']) ? (string) $settings['og_image_url'] : asset('images/multibasa-logo.png');
        }
        $logo = $this->normalizeCanonicalUrlScheme($logo);
        $desc = $isId
            ? trim((string) ($settings['seo_schema_description'] ?? ($settings['meta_description'] ?? self::DEFAULT_SITE_DESCRIPTION)))
            : ($isEn
                ? trim((string) ($settings['seo_meta_description_en'] ?? __('home.meta_description', [], 'en')))
                : trim((string) __('home.meta_description', [], $targetLocale)));

        $orgNode = [
            '@context' => 'https://schema.org',
            '@type' => $orgType,
            '@id' => $base.'/#organization',
            'name' => $name,
            'url' => $base,
            'description' => $desc,
            'logo' => $logo,
        ];

        $email = trim((string) ($settings['seo_schema_email'] ?? ''));
        if ($email !== '') {
            $orgNode['email'] = $email;
        }

        $sameAsRaw = (string) ($settings['seo_schema_same_as'] ?? '');
        $sameAs = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $sameAsRaw) ?: []), static fn (string $u): bool => filter_var($u, FILTER_VALIDATE_URL) !== false));
        $fbPage = trim((string) ($settings['seo_fb_page_url'] ?? ''));
        if ($fbPage !== '' && filter_var($fbPage, FILTER_VALIDATE_URL) !== false && ! in_array($fbPage, $sameAs, true)) {
            $sameAs[] = $fbPage;
        }
        if ($sameAs !== []) {
            $orgNode['sameAs'] = $sameAs;
        }

        if ($orgType === 'LocalBusiness' || $this->isModuleEnabled('seo_mod_local_kml', $settings)) {
            $phone = trim((string) ($settings['seo_local_phone'] ?? ''));
            $street = trim((string) ($settings['seo_local_street'] ?? ''));
            $city = trim((string) ($settings['seo_local_city'] ?? ''));
            $postal = trim((string) ($settings['seo_local_postal'] ?? ''));
            $country = trim((string) ($settings['seo_local_country'] ?? 'ID'));
            if ($phone !== '') {
                $orgNode['telephone'] = $phone;
            }
            if ($street !== '' || $city !== '') {
                $orgNode['address'] = array_filter([
                    '@type' => 'PostalAddress',
                    'streetAddress' => $street,
                    'addressLocality' => $city,
                    'postalCode' => $postal,
                    'addressCountry' => $country,
                ], static fn ($v): bool => $v !== '');
            }
            $lat = trim((string) ($settings['seo_local_lat'] ?? ''));
            $lng = trim((string) ($settings['seo_local_lng'] ?? ''));
            if (is_numeric($lat) && is_numeric($lng)) {
                $orgNode['geo'] = [
                    '@type' => 'GeoCoordinates',
                    'latitude' => (float) $lat,
                    'longitude' => (float) $lng,
                ];
            }
            $hours = trim((string) ($settings['seo_local_hours'] ?? ''));
            if ($hours !== '') {
                $orgNode['openingHours'] = $hours;
            }
        }

        $schemas = [$orgNode];

        $includeSearchBox = ! array_key_exists('seo_schema_searchbox', $settings)
            || in_array((string) $settings['seo_schema_searchbox'], ['1', 'true', 'yes', 'on'], true);

        if ($includeSearchBox) {
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                '@id' => $localizedWebsiteId,
                'name' => $name,
                'url' => $localizedHomeUrl,
                'inLanguage' => $inLanguage,
                'publisher' => ['@id' => $base.'/#organization'],
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => $base . $localizedDocsPath . '?q={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ];
        }

        $includeSoftware = ! array_key_exists('seo_schema_software_app', $settings)
            || in_array((string) $settings['seo_schema_software_app'], ['1', 'true', 'yes', 'on'], true);

        if ($includeSoftware && in_array($baseRoute, ['home', 'pricing', 'features'], true)) {
            $currencyCode = $isId ? 'IDR' : 'USD';
            $minPaidPrice = 0;
            $maxPaidPrice = 0;
            $pluginVersion = '1.0.0';
            $freeName = trim((string) __('seo_schema.offer_free_name', [], $targetLocale)) ?: 'Free Edition';
            $freeDesc = trim((string) __('home.free_desc', [], $targetLocale));
            $wpOrgUrl = trim((string) config('services.multibasa.wp_org_url', ''));
            if ($wpOrgUrl === '' || ! str_starts_with($wpOrgUrl, 'https://')) {
                $wpOrgUrl = 'https://wordpress.org/plugins/multibasa/';
            }

            $individualOffers = [
                [
                    '@type' => 'Offer',
                    'name' => $freeName,
                    'description' => $freeDesc !== '' ? $freeDesc : (string) __('pricing.free_tagline', [], $targetLocale),
                    'price' => '0',
                    'priceCurrency' => $currencyCode,
                    'availability' => 'https://schema.org/InStock',
                    'url' => $wpOrgUrl,
                ],
            ];

            try {
                Plan::ensureTranslationsReady();
                $paidPlans = Plan::query()
                    ->where('is_active', true)
                    ->where('price_idr', '>', 0)
                    ->with(Plan::translationRelations())
                    ->orderBy('sort_order')
                    ->orderBy('price_idr')
                    ->get(['id', 'slug', 'name', 'tagline', 'price_idr', 'price_usd', 'billing_cycle', 'max_activations', 'is_active']);

                foreach ($paidPlans as $plan) {
                    $unitPrice = $isId
                        ? (int) $plan->price_idr
                        : (int) round(((int) $plan->price_usd) / 100);
                    if ($unitPrice <= 0) {
                        continue;
                    }
                    if ($minPaidPrice === 0 || $unitPrice < $minPaidPrice) {
                        $minPaidPrice = $unitPrice;
                    }
                    if ($unitPrice > $maxPaidPrice) {
                        $maxPaidPrice = $unitPrice;
                    }

                    $exactTrans = $targetLocale === 'id' ? null : $plan->translations->firstWhere('locale', $targetLocale);
                    $planDesc = '';
                    if ($targetLocale === 'id') {
                        $planDesc = trim((string) ($plan->tagline ?? ''));
                    } elseif ($exactTrans && trim((string) ($exactTrans->tagline ?? '')) !== '') {
                        $planDesc = trim((string) $exactTrans->tagline);
                    }
                    if ($planDesc === '') {
                        $fallbackDescKey = match ($plan->slug) {
                            'personal' => 'home.personal_desc',
                            'business' => 'home.business_desc',
                            'agency' => 'home.agency_desc',
                            default => 'pricing.hero_subtitle',
                        };
                        $planDesc = trim((string) __($fallbackDescKey, [], $targetLocale));
                    }

                    $checkoutRel = $localeMgr->route('checkout.show', ['plan' => $plan->slug], $targetLocale, false);
                    $individualOffers[] = [
                        '@type' => 'Offer',
                        'name' => $plan->localizedName($targetLocale),
                        'description' => $planDesc,
                        'price' => (string) $unitPrice,
                        'priceCurrency' => $currencyCode,
                        'availability' => 'https://schema.org/InStock',
                        'url' => $base . $checkoutRel,
                    ];
                }

                $latestVer = PluginRelease::latestPublished(
                    (string) config('services.multibasa.plugin_slug', 'multibasa-pro')
                )?->version;
                if (is_string($latestVer) && trim($latestVer) !== '') {
                    $pluginVersion = trim($latestVer);
                }
            } catch (\Throwable) {
                $minPaidPrice = 0;
                $maxPaidPrice = 0;
            }

            $freeFormatted = $isId ? 'Rp 0' : '$0';
            $minFormatted = $minPaidPrice > 0
                ? ($isId ? 'Rp ' . number_format($minPaidPrice, 0, ',', '.') : '$' . number_format($minPaidPrice, 0))
                : $freeFormatted;
            $offerDesc = trim((string) __('seo_schema.offer_summary', [
                'free' => $freeFormatted,
                'min' => $minFormatted,
            ], $targetLocale));
            $softwareId = ($isDefault ? $base : $localizedHomeUrl) . '/#software';
            $screenshotUrl = $this->normalizeCanonicalUrlScheme(
                ! empty($settings['og_image_url'])
                    ? (string) $settings['og_image_url']
                    : (is_file(public_path('images/og-multibasa.png')) ? asset('images/og-multibasa.png') : $logo)
            );

            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'SoftwareApplication',
                '@id' => $softwareId,
                'name' => $name . ' WordPress Plugin',
                'description' => $desc,
                'applicationCategory' => 'DeveloperApplication',
                'operatingSystem' => 'WordPress 6.4+, PHP 8.0+',
                'softwareRequirements' => 'WordPress 6.4+, PHP 8.0+',
                'inLanguage' => $inLanguage,
                'softwareVersion' => $pluginVersion,
                'url' => $localizedHomeUrl,
                'downloadUrl' => $wpOrgUrl,
                'screenshot' => $screenshotUrl,
                'publisher' => ['@id' => $base . '/#organization'],
                'offers' => [
                    '@type' => 'AggregateOffer',
                    'lowPrice' => '0',
                    'highPrice' => (string) max(0, $maxPaidPrice),
                    'offerCount' => count($individualOffers),
                    'priceCurrency' => $currencyCode,
                    'description' => $offerDesc,
                    'offers' => $individualOffers,
                ],
            ];
        }

        // Page-level FAQPage Schema for every Storefront page rendering visible FAQs
        $faqConfig = $this->storefrontFaqItems($baseRoute, $targetLocale);
        if ($faqConfig['items'] !== []) {
            $fragmentId = $baseRoute === 'docs' ? 'troubleshooting-section' : 'faq';
            $faqSchema = $this->buildFaqPageSchema(
                $faqConfig['name'],
                $faqConfig['items'],
                $canonicalPageUrl,
                $inLanguage,
                $fragmentId
            );
            if ($faqSchema !== null) {
                $schemas[] = $faqSchema;
            }
        }

        // Page-level BreadcrumbList Schema for 7 storefront subpages across all 15 locales
        // (docs.show and seo.html-sitemap emit their own dedicated BreadcrumbList schemas).
        $breadcrumbLabelKeys = [
            'features' => 'nav.features',
            'pricing' => 'nav.pricing',
            'about' => 'nav.about',
            'docs' => 'nav.docs',
            'contact' => 'nav.contact',
            'terms' => 'legal.terms_title',
            'privacy' => 'legal.privacy_title',
        ];
        if (isset($breadcrumbLabelKeys[$baseRoute])) {
            $breadcrumbCfg = $this->breadcrumbConfig($settings, $targetLocale);
            if ($breadcrumbCfg['enabled']) {
                $homeItemUrl = $isDefault ? $base . '/' : $base . $homeRelPath;
                $pageLabel = trim((string) __($breadcrumbLabelKeys[$baseRoute], [], $targetLocale));
                if ($pageLabel !== '') {
                    $schemas[] = [
                        '@context' => 'https://schema.org',
                        '@type' => 'BreadcrumbList',
                        '@id' => $canonicalPageUrl . '#breadcrumb',
                        'itemListElement' => [
                            [
                                '@type' => 'ListItem',
                                'position' => 1,
                                'name' => $breadcrumbCfg['home_label'],
                                'item' => $homeItemUrl,
                            ],
                            [
                                '@type' => 'ListItem',
                                'position' => 2,
                                'name' => $pageLabel,
                                'item' => $canonicalPageUrl,
                            ],
                        ],
                    ];
                }
            }
        }

        // Custom Multiple Schemas (PRO)
        $templates = $this->decodeJsonArray((string) ($settings['seo_schema_custom_templates_json'] ?? ''));
        foreach ($templates as $tpl) {
            if (! is_array($tpl) || empty($tpl['enabled']) || empty($tpl['json_ld'])) {
                continue;
            }
            $target = (string) ($tpl['target'] ?? 'all');
            if ($target !== 'all' && $target !== $baseRoute && $target !== $routeName) {
                continue;
            }
            $decoded = json_decode((string) $tpl['json_ld'], true);
            if (is_array($decoded)) {
                $schemas[] = $decoded;
            }
        }

        return $schemas;
    }

    /**
     * @param  array<string, string|null>|null  $settings
     */
    public function generateLocationsKml(?array $settings = null): string
    {
        $all = $settings ?? $this->allSettings();
        $name = trim((string) ($all['seo_schema_name'] ?? 'MultiBasa')) ?: 'MultiBasa';
        $desc = trim((string) ($all['seo_schema_description'] ?? ($all['meta_description'] ?? 'Kantor Pusat MultiBasa')));
        $street = trim((string) ($all['seo_local_street'] ?? 'Jakarta'));
        $city = trim((string) ($all['seo_local_city'] ?? 'Jakarta'));
        $country = trim((string) ($all['seo_local_country'] ?? 'ID'));
        $address = trim(implode(', ', array_filter([$street, $city, $country])));
        $lat = is_numeric($all['seo_local_lat'] ?? null) ? (string) $all['seo_local_lat'] : '-6.200000';
        $lng = is_numeric($all['seo_local_lng'] ?? null) ? (string) $all['seo_local_lng'] : '106.816666';

        $esc = static fn (string $v): string => htmlspecialchars($v, ENT_XML1 | ENT_COMPAT, 'UTF-8');

        return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
            ."<?xml-stylesheet type=\"text/css\" href=\"/sitemap.css?v=5\"?>\n"
            ."<kml xmlns=\"http://www.opengis.net/kml/2.2\">\n"
            ."  <Document>\n"
            ."    <name>{$esc($name)}</name>\n"
            ."    <Placemark>\n"
            ."      <name>{$esc($name)}</name>\n"
            ."      <description>{$esc($desc)}</description>\n"
            ."      <address>{$esc($address)}</address>\n"
            ."      <Point>\n"
            ."        <coordinates>{$esc($lng)},{$esc($lat)},0</coordinates>\n"
            ."      </Point>\n"
            ."    </Placemark>\n"
            ."  </Document>\n"
            ."</kml>\n";
    }

    /**
     * Safe SSRF-hardened JSON-LD Schema importer from any external webpage URL (PRO).
     *
     * @return array{ok: bool, schemas: array<int, string>, message: string}
     */
    public function importSchemaFromUrl(string $url): array
    {
        $url = trim($url);
        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return ['ok' => false, 'schemas' => [], 'message' => __('seo_svc.schema_import_invalid_scheme')];
        }

        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return ['ok' => false, 'schemas' => [], 'message' => __('seo_svc.schema_import_ssrf_local')];
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (@gethostbynamel($host) ?: []);
        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return ['ok' => false, 'schemas' => [], 'message' => __('seo_svc.schema_import_ssrf_private')];
            }
        }

        try {
            $resp = Http::timeout(6)
                ->withHeaders(['User-Agent' => 'MultiBasa-SchemaImporter/1.0'])
                ->get($url);

            if (! $resp->successful()) {
                return ['ok' => false, 'schemas' => [], 'message' => __('seo_svc.schema_import_http_err', ['status' => $resp->status()])];
            }

            $html = substr((string) $resp->body(), 0, 524288);
            preg_match_all('/<script[^>]*type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $matches);

            $schemas = [];
            foreach ($matches[1] ?? [] as $rawBlock) {
                $decoded = json_decode(trim((string) $rawBlock), true);
                if (is_array($decoded)) {
                    $pretty = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                    if (is_string($pretty)) {
                        $schemas[] = $pretty;
                    }
                }
            }

            if ($schemas === []) {
                return ['ok' => false, 'schemas' => [], 'message' => __('seo_svc.schema_import_empty')];
            }

            return ['ok' => true, 'schemas' => $schemas, 'message' => __('seo_svc.schema_import_success', ['count' => count($schemas)])];
        } catch (\Throwable $e) {
            return ['ok' => false, 'schemas' => [], 'message' => __('seo_svc.schema_import_failed', ['error' => $e->getMessage()])];
        }
    }

    public function sitemapCss(): string
    {
        $titleIndexSvg = rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="1000" height="38" viewBox="0 0 1000 38"><text x="0" y="29" fill="#ffffff" font-family="-apple-system,BlinkMacSystemFont,Segoe UI,Inter,Roboto,Helvetica,Arial,sans-serif" font-size="30" font-weight="700" letter-spacing="-0.6">XML Sitemap Index</text></svg>');
        $titleUrlsetSvg = rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="1000" height="38" viewBox="0 0 1000 38"><text x="0" y="29" fill="#ffffff" font-family="-apple-system,BlinkMacSystemFont,Segoe UI,Inter,Roboto,Helvetica,Arial,sans-serif" font-size="30" font-weight="700" letter-spacing="-0.6">XML Sitemap</text></svg>');
        $titleKmlSvg = rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="1000" height="38" viewBox="0 0 1000 38"><text x="0" y="29" fill="#ffffff" font-family="-apple-system,BlinkMacSystemFont,Segoe UI,Inter,Roboto,Helvetica,Arial,sans-serif" font-size="30" font-weight="700" letter-spacing="-0.6">KML Locations File</text></svg>');

        return <<<CSS
@namespace "http://www.sitemaps.org/schemas/sitemap/0.9";
@namespace image "http://www.google.com/schemas/sitemap-image/1.1";
@namespace video "http://www.google.com/schemas/sitemap-video/1.1";
@namespace news "http://www.google.com/schemas/sitemap-news/0.9";
@namespace kml "http://www.opengis.net/kml/2.2";

* {
    box-sizing: border-box;
}

:root,
sitemapindex,
urlset,
kml|kml {
    color-scheme: light only;
}

sitemapindex,
urlset,
kml|kml {
    display: block;
    min-height: 100vh;
    margin: 0;
    padding: 0 0 80px;
    background: #ffffff;
    color: #334155;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Inter, Roboto, Helvetica, Arial, sans-serif;
    font-size: 14px;
    line-height: 1.6;
    -webkit-font-smoothing: antialiased;
}

sitemapindex::before,
urlset::before,
kml|kml::before {
    display: block;
    margin: 0 0 62px;
    padding: 82px max(24px, calc(50% - 500px)) 32px;
    color: rgba(255, 255, 255, 0.92);
    font-size: 14px;
    font-weight: 400;
    line-height: 1.65;
    white-space: pre-line;
    background-repeat: no-repeat, no-repeat;
    background-position: center 30px, 0 0;
    background-size: 1000px 38px, 100% 100%;
}

sitemapindex::before {
    content: "XML Sitemap Index ini dihasilkan secara otomatis untuk mesin pencari seperti Google dan Bing.\AStandar resmi sitemaps.org — untuk daftar tautan yang dapat diklik langsung, buka halaman /sitemap.";
    background-image: url("data:image/svg+xml,{$titleIndexSvg}"), linear-gradient(68deg, #0f766e 0%, #0d9488 55%, #0284c7 100%);
}

urlset::before {
    content: "XML Sitemap ini dihasilkan secara otomatis agar konten website Anda mudah ditemukan dan diindeks mesin pencari.\AStandar resmi sitemaps.org — untuk daftar tautan yang dapat diklik langsung, buka halaman /sitemap.";
    background-image: url("data:image/svg+xml,{$titleUrlsetSvg}"), linear-gradient(68deg, #0f766e 0%, #0d9488 55%, #0284c7 100%);
}

kml|kml::before {
    content: "File KML lokasi geografis ini dihasilkan otomatis untuk membantu mesin pencari mengenali alamat dan koordinat bisnis Anda.";
    background-image: url("data:image/svg+xml,{$titleKmlSvg}"), linear-gradient(68deg, #0f766e 0%, #0d9488 55%, #0284c7 100%);
}

sitemap,
url {
    position: relative;
    display: grid;
    grid-template-columns: minmax(0, 1fr) 210px;
    align-items: center;
    gap: 4px 24px;
    max-width: 1000px;
    margin: 0 auto;
    padding: 12px 18px;
    background: #ffffff;
    border-bottom: 1px solid #eceff3;
    transition: background-color 110ms ease;
}

sitemap:nth-of-type(even),
url:nth-of-type(even) {
    background-color: #f9fafb;
}

sitemap:hover,
url:hover {
    background-color: #f0fdfa;
}

sitemap:first-of-type,
url:first-of-type {
    padding-top: 56px;
    background-image: linear-gradient(
        to bottom,
        #0f766e 0px,
        #0f766e 42px,
        transparent 42px
    );
    border-top-left-radius: 6px;
    border-top-right-radius: 6px;
}

sitemap:first-of-type::before,
url:first-of-type::before {
    position: absolute;
    top: -36px;
    left: 0;
    right: 0;
    color: #475569;
    font-size: 13.5px;
    font-weight: 400;
    line-height: 1.5;
    pointer-events: none;
}

sitemap:first-of-type::before {
    content: "File XML Sitemap Index ini memuat daftar sub-sitemap aktif yang siap dirayapi mesin pencari:";
}

url:first-of-type::before {
    content: "File XML Sitemap ini memuat daftar URL halaman publik yang siap diindeks mesin pencari:";
}

sitemap:last-of-type,
url:last-of-type {
    border-bottom: 1px solid #dbe2ea;
}

loc {
    display: block;
    color: #0f766e;
    font-size: 13.5px;
    font-weight: 500;
    word-break: break-all;
    cursor: text;
    user-select: all;
}

sitemap:hover loc,
url:hover loc {
    color: #115e59;
}

sitemap:first-of-type loc::before,
url:first-of-type loc::before {
    position: absolute;
    top: 11px;
    left: 18px;
    color: #ffffff;
    font-size: 13px;
    font-weight: 600;
    letter-spacing: 0.01em;
    text-decoration: none;
    pointer-events: none;
}

sitemap:first-of-type loc::before {
    content: "Sitemap";
}

url:first-of-type loc::before {
    content: "URL";
}

lastmod {
    display: block;
    text-align: right;
    color: #64748b;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 12.5px;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}

sitemap:first-of-type lastmod::before,
url:first-of-type lastmod::before {
    content: "Last Modified";
    position: absolute;
    top: 11px;
    right: 18px;
    color: #ffffff;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Inter, Roboto, Helvetica, Arial, sans-serif;
    font-size: 13px;
    font-weight: 600;
    letter-spacing: 0.01em;
    pointer-events: none;
}

image|image,
video|video,
news|news {
    grid-column: 1 / -1;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 4px 10px;
    margin-top: 2px;
    padding: 0;
    font-size: 12px;
    color: #64748b;
}

image|loc {
    word-break: break-all;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 11.5px;
    color: #64748b;
}

image|loc::before {
    content: "Image: ";
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    font-weight: 600;
    color: #475569;
}

video|title::before {
    content: "Video: ";
    font-weight: 600;
    color: #475569;
}

video|description,
video|thumbnail_loc,
video|player_loc,
news|publication,
news|publication_date {
    font-size: 11.5px;
    color: #64748b;
}

news|title::before {
    content: "News: ";
    font-weight: 600;
    color: #475569;
}

kml|Document {
    display: block;
    max-width: 1000px;
    margin: 0 auto;
    padding: 20px 24px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-top: 3px solid #0f766e;
    border-radius: 6px;
}

kml|Placemark {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

kml|name {
    font-weight: 600;
    color: #0f766e;
    font-size: 15px;
}

kml|description,
kml|address,
kml|coordinates {
    display: block;
    font-size: 13px;
    color: #475569;
}

@media (max-width: 1048px) {
    sitemapindex::before,
    urlset::before,
    kml|kml::before {
        padding: 82px 24px 32px;
        background-position: 24px 30px, 0 0;
    }

    sitemap,
    url {
        margin: 0 24px;
    }
}

@media (max-width: 700px) {
    sitemapindex::before,
    urlset::before,
    kml|kml::before {
        padding: 76px 16px 24px;
        background-position: 16px 24px, 0 0;
        background-size: 895px 34px, 100% 100%;
        margin-bottom: 58px;
        font-size: 13px;
    }

    sitemap,
    url {
        grid-template-columns: minmax(0, 1fr);
        margin: 0 12px;
        padding: 12px 14px;
    }

    sitemap:first-of-type,
    url:first-of-type {
        padding-top: 52px;
    }

    sitemap:first-of-type::before,
    url:first-of-type::before {
        top: -42px;
        font-size: 12.5px;
    }

    sitemap:first-of-type loc::before,
    url:first-of-type loc::before {
        left: 14px;
    }

    sitemap:first-of-type lastmod::before,
    url:first-of-type lastmod::before {
        display: none;
    }

    lastmod {
        text-align: left;
        margin-top: 2px;
        font-size: 12px;
    }
}
CSS;
    }

    /**
     * Parse internally generated XML Sitemap / Sitemap Index / KML document into structured rows
     * for Chrome 158+-compatible server-rendered interactive HTML presentation (with real clickable links).
     *
     * @return array{
     *     type: 'sitemapindex'|'urlset'|'kml',
     *     has_images: bool,
     *     has_videos: bool,
     *     has_news: bool,
     *     rows: list<array<string, mixed>>
     * }
     */
    public function parseSitemapForHumanView(string $xmlString): array
    {
        $prevErrors = libxml_use_internal_errors(true);
        $xml = @simplexml_load_string($xmlString, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErrors);

        $formatDate = static function (string $raw): string {
            $raw = trim($raw);
            if ($raw === '') {
                return '—';
            }
            try {
                return \Illuminate\Support\Carbon::parse($raw)->format('Y-m-d H:i P');
            } catch (\Throwable) {
                return $raw;
            }
        };

        if (! $xml instanceof \SimpleXMLElement) {
            return [
                'type' => 'urlset',
                'has_images' => false,
                'has_videos' => false,
                'has_news' => false,
                'rows' => [],
            ];
        }

        $rootName = strtolower($xml->getName());
        $nsSitemaps = 'http://www.sitemaps.org/schemas/sitemap/0.9';
        $nsImage = 'http://www.google.com/schemas/sitemap-image/1.1';
        $nsVideo = 'http://www.google.com/schemas/sitemap-video/1.1';
        $nsNews = 'http://www.google.com/schemas/sitemap-news/0.9';
        $nsKml = 'http://www.opengis.net/kml/2.2';

        if ($rootName === 'kml') {
            $rows = [];
            $kmlDoc = $xml->children($nsKml)->Document ?? null;
            if ($kmlDoc instanceof \SimpleXMLElement) {
                foreach ($kmlDoc->children($nsKml)->Placemark as $placemark) {
                    $point = $placemark->children($nsKml)->Point ?? null;
                    $rows[] = [
                        'name' => trim((string) ($placemark->children($nsKml)->name ?? '')),
                        'address' => trim((string) ($placemark->children($nsKml)->address ?? '')),
                        'coordinates' => trim((string) ($point?->children($nsKml)->coordinates ?? '')),
                    ];
                }
            }

            return [
                'type' => 'kml',
                'has_images' => false,
                'has_videos' => false,
                'has_news' => false,
                'rows' => $rows,
            ];
        }

        if ($rootName === 'sitemapindex') {
            $rows = [];
            foreach ($xml->children($nsSitemaps)->sitemap as $item) {
                $children = $item->children($nsSitemaps);
                $loc = trim((string) ($children->loc ?? ''));
                $lastmod = trim((string) ($children->lastmod ?? ''));
                if ($loc === '') {
                    continue;
                }
                $rows[] = [
                    'loc' => $loc,
                    'lastmod_raw' => $lastmod,
                    'lastmod_display' => $formatDate($lastmod),
                    'images' => [],
                    'videos' => [],
                    'news_title' => null,
                ];
            }

            return [
                'type' => 'sitemapindex',
                'has_images' => false,
                'has_videos' => false,
                'has_news' => false,
                'rows' => $rows,
            ];
        }

        $rows = [];
        $hasImages = false;
        $hasVideos = false;
        $hasNews = false;

        foreach ($xml->children($nsSitemaps)->url as $urlNode) {
            $core = $urlNode->children($nsSitemaps);
            $loc = trim((string) ($core->loc ?? ''));
            if ($loc === '') {
                continue;
            }
            $lastmod = trim((string) ($core->lastmod ?? ''));

            $images = [];
            foreach ($urlNode->children($nsImage)->image as $imgNode) {
                $imgLoc = trim((string) ($imgNode->children($nsImage)->loc ?? ''));
                if ($imgLoc !== '') {
                    $images[] = $imgLoc;
                    $hasImages = true;
                }
            }

            $videos = [];
            foreach ($urlNode->children($nsVideo)->video as $vidNode) {
                $v = $vidNode->children($nsVideo);
                $videos[] = [
                    'title' => trim((string) ($v->title ?? 'Video')),
                    'player_loc' => trim((string) ($v->player_loc ?? '')),
                    'thumbnail_loc' => trim((string) ($v->thumbnail_loc ?? '')),
                ];
                if ($lastmod === '' && trim((string) ($v->publication_date ?? '')) !== '') {
                    $lastmod = trim((string) $v->publication_date);
                }
                $hasVideos = true;
            }

            $newsTitle = null;
            $newsNodes = $urlNode->children($nsNews)->news;
            if ($newsNodes->count() > 0) {
                $n = $newsNodes[0]->children($nsNews);
                $newsTitle = trim((string) ($n->title ?? ''));
                if ($lastmod === '' && trim((string) ($n->publication_date ?? '')) !== '') {
                    $lastmod = trim((string) $n->publication_date);
                }
                if ($newsTitle !== '') {
                    $hasNews = true;
                }
            }

            $rows[] = [
                'loc' => $loc,
                'lastmod_raw' => $lastmod,
                'lastmod_display' => $formatDate($lastmod),
                'images' => $images,
                'videos' => $videos,
                'news_title' => $newsTitle,
            ];
        }

        return [
            'type' => 'urlset',
            'has_images' => $hasImages,
            'has_videos' => $hasVideos,
            'has_news' => $hasNews,
            'rows' => $rows,
        ];
    }

    /**
     * Legacy XSL fallback stylesheet (kept clean, Light-Mode-Only, white-label for non-Chromium XML+XSL clients).
     */
    public function sitemapXsl(): string
    {
        return <<<'XSL'
<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet version="1.0"
    xmlns:html="http://www.w3.org/TR/REC-html40"
    xmlns:sitemap="http://www.sitemaps.org/schemas/sitemap/0.9"
    xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"
    xmlns:video="http://www.google.com/schemas/sitemap-video/1.1"
    xmlns:news="http://www.google.com/schemas/sitemap-news/0.9"
    xmlns:kml="http://www.opengis.net/kml/2.2"
    xmlns:xsl="http://www.w3.org/1999/XSL/Transform">
<xsl:output method="html" version="1.0" encoding="UTF-8" indent="yes"/>
<xsl:template match="/">
<html lang="id" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <xsl:choose>
        <xsl:when test="kml:kml">
            <title>Locations KML — MultiBasa SEO Suite</title>
        </xsl:when>
        <xsl:when test="sitemap:sitemapindex">
            <title>XML Sitemap Index — MultiBasa SEO Suite</title>
        </xsl:when>
        <xsl:otherwise>
            <title>XML Sitemap — MultiBasa SEO Suite</title>
        </xsl:otherwise>
    </xsl:choose>
    <style type="text/css">
        :root { color-scheme: light only; }
        * { box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif; font-size: 14px; color: #334155; background: #ffffff; margin: 0; line-height: 1.55; }
        a { color: #0f766e; text-decoration: none; font-weight: 500; word-break: break-all; }
        a:hover { text-decoration: underline; }
        #description { background: linear-gradient(68deg, #0f766e 0%, #0d9488 55%, #0284c7 100%); color: #ffffff; padding: 34px 24px 32px; }
        #description .inner { max-width: 1000px; margin: 0 auto; }
        #description h1 { margin: 0 0 10px; font-size: 29px; font-weight: 700; letter-spacing: -0.02em; color: #ffffff; }
        #description p { margin: 0; font-size: 14px; color: rgba(255,255,255,0.93); max-width: 760px; }
        #description a { color: #ffffff; text-decoration: underline; text-underline-offset: 2px; }
        #content { max-width: 1000px; margin: 28px auto 72px; padding: 0 24px; }
        .meta-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 14px; font-size: 13.5px; color: #475569; }
        .meta-bar strong { color: #0f172a; }
        .back-link { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 12.5px; color: #0f766e; }
        .back-link:hover { background: #f0fdfa; border-color: #99f6e4; text-decoration: none; }
        .card { background: #ffffff; border: 1px solid #e2e8f0; border-top: none; border-radius: 6px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
        th { background: #0f766e; color: #ffffff; text-align: left; padding: 11px 18px; font-size: 13px; font-weight: 600; letter-spacing: 0.01em; white-space: nowrap; }
        td { padding: 12px 18px; border-bottom: 1px solid #eceff3; vertical-align: middle; }
        tbody tr:nth-child(even) { background: #f9fafb; }
        tbody tr:hover { background: #f0fdfa; }
        tbody tr:last-child td { border-bottom: none; }
        .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 12.5px; color: #64748b; white-space: nowrap; }
        .num { text-align: center; font-variant-numeric: tabular-nums; }
        .empty { padding: 28px 16px; text-align: center; color: #64748b; }
    </style>
</head>
<body>
    <xsl:choose>
        <xsl:when test="kml:kml">
            <div id="description">
                <div class="inner">
                    <h1>Locations KML Sitemap</h1>
                    <p>Berkas KML lokasi bisnis ini dihasilkan otomatis oleh <strong>MultiBasa SEO Suite</strong> untuk membantu Google Maps dan mesin pencari mengenali alamat fisik bisnis Anda.</p>
                </div>
            </div>
            <div id="content">
                <div class="meta-bar">
                    <span>Berkas KML ini berisi <strong><xsl:value-of select="count(kml:kml/kml:Document/kml:Placemark)"/></strong> lokasi.</span>
                    <a class="back-link" href="/sitemap_index.xml">&#8592; Kembali ke Sitemap Index</a>
                </div>
                <div class="card">
                    <table>
                        <thead>
                            <tr>
                                <th width="25%">Nama</th>
                                <th width="45%">Alamat</th>
                                <th width="30%">Koordinat (Lng, Lat)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <xsl:for-each select="kml:kml/kml:Document/kml:Placemark">
                                <tr>
                                    <td><strong><xsl:value-of select="kml:name"/></strong></td>
                                    <td><xsl:value-of select="kml:address"/></td>
                                    <td class="mono"><xsl:value-of select="kml:Point/kml:coordinates"/></td>
                                </tr>
                            </xsl:for-each>
                        </tbody>
                    </table>
                </div>
            </div>
        </xsl:when>

        <xsl:when test="sitemap:sitemapindex">
            <div id="description">
                <div class="inner">
                    <h1>XML Sitemap Index</h1>
                    <p>Sitemap Index ini dihasilkan otomatis oleh <strong>MultiBasa SEO Suite</strong> dan digunakan mesin pencari seperti Google, Bing, dan Yandex untuk mengindeks halaman serta dokumentasi website Anda. Pelajari lebih lanjut di <a href="https://www.sitemaps.org" target="_blank" rel="noopener">sitemaps.org</a>.</p>
                </div>
            </div>
            <div id="content">
                <div class="meta-bar">
                    <span>XML Sitemap Index ini berisi <strong><xsl:value-of select="count(sitemap:sitemapindex/sitemap:sitemap)"/></strong> sub-sitemap aktif.</span>
                </div>
                <div class="card">
                    <table>
                        <thead>
                            <tr>
                                <th width="72%">Sub-Sitemap</th>
                                <th width="28%">Terakhir Diperbarui</th>
                            </tr>
                        </thead>
                        <tbody>
                            <xsl:for-each select="sitemap:sitemapindex/sitemap:sitemap">
                                <xsl:variable name="sitemapURL"><xsl:value-of select="sitemap:loc"/></xsl:variable>
                                <tr>
                                    <td><a href="{$sitemapURL}"><xsl:value-of select="sitemap:loc"/></a></td>
                                    <td class="mono">
                                        <xsl:value-of select="concat(substring(sitemap:lastmod,1,10), ' ', substring(sitemap:lastmod,12,5), ' ', substring(sitemap:lastmod,20,6))"/>
                                    </td>
                                </tr>
                            </xsl:for-each>
                        </tbody>
                    </table>
                </div>
            </div>
        </xsl:when>

        <xsl:otherwise>
            <xsl:variable name="hasImages" select="count(sitemap:urlset/sitemap:url/image:image) &gt; 0"/>
            <xsl:variable name="hasVideos" select="count(sitemap:urlset/sitemap:url/video:video) &gt; 0"/>
            <xsl:variable name="hasNews" select="count(sitemap:urlset/sitemap:url/news:news) &gt; 0"/>
            <div id="description">
                <div class="inner">
                    <h1>XML Sitemap</h1>
                    <p>Sitemap XML ini dihasilkan otomatis oleh <strong>MultiBasa SEO Suite</strong> untuk membantu mesin pencari menemukan dan merayapi seluruh URL publik website Anda secara terstruktur. Pelajari standar resmi di <a href="https://www.sitemaps.org" target="_blank" rel="noopener">sitemaps.org</a>.</p>
                </div>
            </div>
            <div id="content">
                <div class="meta-bar">
                    <span>XML Sitemap ini berisi <strong><xsl:value-of select="count(sitemap:urlset/sitemap:url)"/></strong> URL terindeks.</span>
                    <a class="back-link" href="/sitemap_index.xml">&#8592; Kembali ke Sitemap Index</a>
                </div>
                <div class="card">
                    <table>
                        <thead>
                            <tr>
                                <th>URL Halaman</th>
                                <xsl:if test="$hasImages">
                                    <th class="num" width="90">Gambar</th>
                                </xsl:if>
                                <xsl:if test="$hasVideos">
                                    <th class="num" width="90">Video</th>
                                </xsl:if>
                                <xsl:if test="$hasNews">
                                    <th width="260">Judul Berita</th>
                                </xsl:if>
                                <th width="210">Terakhir Diperbarui</th>
                            </tr>
                        </thead>
                        <tbody>
                            <xsl:choose>
                                <xsl:when test="count(sitemap:urlset/sitemap:url) = 0">
                                    <tr>
                                        <td class="empty" colspan="5">Belum ada URL yang memenuhi syarat untuk sub-sitemap ini.</td>
                                    </tr>
                                </xsl:when>
                                <xsl:otherwise>
                                    <xsl:for-each select="sitemap:urlset/sitemap:url">
                                        <xsl:variable name="itemURL"><xsl:value-of select="sitemap:loc"/></xsl:variable>
                                        <tr>
                                            <td><a href="{$itemURL}"><xsl:value-of select="sitemap:loc"/></a></td>
                                            <xsl:if test="$hasImages">
                                                <td class="mono num"><xsl:value-of select="count(image:image)"/></td>
                                            </xsl:if>
                                            <xsl:if test="$hasVideos">
                                                <td class="mono num"><xsl:value-of select="count(video:video)"/></td>
                                            </xsl:if>
                                            <xsl:if test="$hasNews">
                                                <td><xsl:value-of select="news:news/news:title"/></td>
                                            </xsl:if>
                                            <td class="mono">
                                                <xsl:choose>
                                                    <xsl:when test="sitemap:lastmod">
                                                        <xsl:value-of select="concat(substring(sitemap:lastmod,1,10), ' ', substring(sitemap:lastmod,12,5), ' ', substring(sitemap:lastmod,20,6))"/>
                                                    </xsl:when>
                                                    <xsl:when test="news:news/news:publication_date">
                                                        <xsl:value-of select="concat(substring(news:news/news:publication_date,1,10), ' ', substring(news:news/news:publication_date,12,5))"/>
                                                    </xsl:when>
                                                    <xsl:when test="video:video/video:publication_date">
                                                        <xsl:value-of select="concat(substring(video:video/video:publication_date,1,10), ' ', substring(video:video/video:publication_date,12,5))"/>
                                                    </xsl:when>
                                                    <xsl:otherwise>—</xsl:otherwise>
                                                </xsl:choose>
                                            </td>
                                        </tr>
                                    </xsl:for-each>
                                </xsl:otherwise>
                            </xsl:choose>
                        </tbody>
                    </table>
                </div>
            </div>
        </xsl:otherwise>
    </xsl:choose>
</body>
</html>
</xsl:template>
</xsl:stylesheet>
XSL;
    }

    /**
     * @param  array<string, string|null>|null  $settings
     */
    public function sitemapIndexXml(?array $settings = null): string
    {
        $all = $settings ?? $this->allSettings();
        Guide::ensureBootstrapped();

        $base = $this->canonicalBase($all);
        $appTz = (string) config('app.timezone', 'Asia/Jakarta');
        $excluded = $this->excludedSlugs($all);

        $maxAtom = static function (iterable $dates) use ($appTz): string {
            $latest = null;
            foreach ($dates as $d) {
                if ($d === null || $d === '') {
                    continue;
                }
                $c = $d instanceof \Carbon\CarbonInterface
                    ? $d->copy()
                    : \Illuminate\Support\Carbon::parse((string) $d);
                if ($latest === null || $c->greaterThan($latest)) {
                    $latest = $c;
                }
            }

            return ($latest ?? now())->copy()->setTimezone($appTz)->toAtomString();
        };

        $entries = [];
        if ($this->settingBool('seo_sitemap_include_pages', true, $all)) {
            $pageDates = array_column($this->collectIndexablePages($base, $all), 'lastmod');
            $entries[] = ['loc' => $base.'/page-sitemap.xml', 'lastmod' => $maxAtom($pageDates)];
        }
        if ($this->settingBool('seo_sitemap_include_guides', true, $all)) {
            $guideMax = $this->indexablePublishedGuides($excluded)->max('updated_at');
            $transMax = null;
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('guide_translations')) {
                    $transMax = \App\Models\GuideTranslation::query()
                        ->whereIn('guide_id', $this->indexablePublishedGuides($excluded)->select('id'))
                        ->max('updated_at');
                }
            } catch (\Throwable) {
                $transMax = null;
            }
            $entries[] = ['loc' => $base.'/guide-sitemap.xml', 'lastmod' => $maxAtom([$guideMax, $transMax])];
        }
        if ($this->settingBool('seo_sitemap_include_categories', false, $all)) {
            $catMax = GuideCategory::query()->max('updated_at');
            $entries[] = ['loc' => $base.'/category-sitemap.xml', 'lastmod' => $maxAtom([$catMax])];
        }
        if ($this->isModuleEnabled('seo_mod_video_sitemap', $all) && $this->countVideoGuides($all) > 0) {
            $videoMax = $this->indexablePublishedGuides($excluded)
                ->get(['content_html', 'updated_at', 'published_at'])
                ->filter(static fn (Guide $g): bool => preg_match('/<iframe[^>]+src=["\'][^"\']*(youtube\.com|youtu\.be|youtube-nocookie\.com|vimeo\.com)/i', (string) ($g->content_html ?? '')) === 1)
                ->max('updated_at');
            $videoDates = $videoMax ? [$videoMax] : [];
            $entries[] = ['loc' => $base.'/video-sitemap.xml', 'lastmod' => $maxAtom($videoDates)];
        }
        if ($this->isModuleEnabled('seo_mod_news_sitemap', $all)) {
            $newsMax = $this->indexablePublishedGuides($excluded)
                ->where('published_at', '>=', now()->subHours(48))
                ->max('updated_at');
            $entries[] = ['loc' => $base.'/news-sitemap.xml', 'lastmod' => $maxAtom([$newsMax])];
        }
        if ($this->isModuleEnabled('seo_mod_local_kml', $all)) {
            $kmlUpdated = SiteSetting::query()
                ->whereIn('key', ['seo_local_street', 'seo_local_city', 'seo_local_lat', 'seo_local_lng', 'seo_schema_name'])
                ->max('updated_at');
            $entries[] = ['loc' => $base.'/locations.kml', 'lastmod' => $maxAtom([$kmlUpdated])];
        }

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<?xml-stylesheet type=\"text/css\" href=\"/sitemap.css?v=5\"?>\n";
        $xml .= "<sitemapindex xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($entries as $entry) {
            $loc = htmlspecialchars($entry['loc'], ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $xml .= "  <sitemap>\n    <loc>{$loc}</loc>\n    <lastmod>{$entry['lastmod']}</lastmod>\n  </sitemap>\n";
        }
        $xml .= "</sitemapindex>\n";

        return $xml;
    }

    /**
     * Whether the human-clickable HTML Sitemap (/sitemap) is enabled.
     *
     * @param  array<string, string|null>|null  $settings
     */
    public function isHtmlSitemapEnabled(?array $settings = null): bool
    {
        $all = $settings ?? $this->allSettings();

        return $this->isModuleEnabled('seo_mod_sitemap', $all)
            && $this->settingBool('seo_sitemap_html_enabled', true, $all);
    }

    /**
     * Build structured clickable directory data for the HTML Sitemap (/sitemap),
     * sharing the exact same inclusion, noindex, canonical, and exclusion rules as XML Sitemaps.
     *
     * @param  array<string, string|null>|null  $settings
     * @return array{
     *     pages: list<array{key: string, label: string, path: string, loc: string, description: string, lastmod: string, lastmod_human: string}>,
     *     guides_by_category: list<array{name: string, slug: ?string, items: list<array{title: string, slug: string, path: string, loc: string, excerpt: string, lastmod: string, lastmod_human: string}>}>,
     *     categories: list<array{name: string, slug: string, path: string, loc: string}>,
     *     counts: array{pages: int, guides: int, categories: int, total: int}
     * }
     */
    public function htmlSitemapData(?array $settings = null, ?string $locale = null): array
    {
        $all = $settings ?? $this->allSettings();
        Guide::ensureBootstrapped();

        $targetLocale = $locale ?? current_locale();
        $isId = $targetLocale === 'id';
        $isEn = $targetLocale === 'en';
        $localeMgr = locale_manager();
        $base = $this->canonicalBase($all);
        $appTz = (string) config('app.timezone', 'Asia/Jakarta');

        $pageLabelKeys = [
            'home' => 'nav.home',
            'features' => 'nav.features',
            'pricing' => 'nav.pricing',
            'about' => 'nav.about',
            'docs' => 'nav.docs',
            'contact' => 'nav.contact',
        ];
        $pageDescKeys = [
            'home' => 'home.meta_description',
            'features' => 'features.meta_description',
            'pricing' => 'pricing.meta_description',
            'about' => 'about.meta_description',
            'docs' => 'docs.index_meta_description',
            'contact' => 'contact.meta_description',
        ];

        $pages = [];
        if ($this->settingBool('seo_sitemap_include_pages', true, $all)) {
            $metaDefs = $this->storefrontPages();
            foreach ($this->collectIndexablePages($base, $all) as $item) {
                $def = $metaDefs[$item['key']] ?? null;
                $dt = \Illuminate\Support\Carbon::parse($item['lastmod'])->setTimezone($appTz);
                $relPath = $localeMgr->route($item['key'], [], $targetLocale, false);
                $displayPath = rawurldecode($relPath);
                $locUrl = ($targetLocale === $localeMgr->defaultLocale() && $item['key'] === 'home') ? $base.'/' : $base.$relPath;
                $label = $isId
                    ? ($def['label'] ?? ucfirst($item['key']))
                    : ($isEn ? ($def['en_label'] ?? $def['label'] ?? ucfirst($item['key'])) : (string) __($pageLabelKeys[$item['key']] ?? 'nav.home', [], $targetLocale));
                $descKey = $pageDescKeys[$item['key']] ?? null;
                $description = $descKey !== null
                    ? (string) __($descKey, [], $targetLocale)
                    : ($isId ? ($def['default_desc'] ?? '') : ($def['default_en_desc'] ?? $def['default_desc'] ?? ''));
                $pages[] = [
                    'key' => $item['key'],
                    'label' => $label,
                    'path' => $displayPath,
                    'loc' => $locUrl,
                    'description' => $description,
                    'lastmod' => $item['lastmod'],
                    'lastmod_human' => $dt->format($isId ? 'd M Y' : 'M j, Y'),
                ];
            }

            // Include public legal pages (Privacy Policy & Terms of Service) in HTML Sitemap
            // without altering XML Sitemap strategy or exposing non-indexable auth routes.
            $legalMtime = @filemtime(resource_path('views/storefront/legal.blade.php')) ?: time();
            $legalDt = \Illuminate\Support\Carbon::createFromTimestamp($legalMtime, $appTz);
            foreach ([
                ['key' => 'privacy', 'label_key' => 'footer.privacy_policy', 'desc_key' => 'legal.privacy_meta_desc'],
                ['key' => 'terms', 'label_key' => 'footer.terms_of_service', 'desc_key' => 'legal.terms_meta_desc'],
            ] as $legalDef) {
                $relPath = $localeMgr->route($legalDef['key'], [], $targetLocale, false);
                $pages[] = [
                    'key' => $legalDef['key'],
                    'label' => (string) __($legalDef['label_key'], [], $targetLocale),
                    'path' => rawurldecode($relPath),
                    'loc' => $base.$relPath,
                    'description' => (string) __($legalDef['desc_key'], [], $targetLocale),
                    'lastmod' => $legalDt->toAtomString(),
                    'lastmod_human' => $legalDt->format($isId ? 'd M Y' : 'M j, Y'),
                ];
            }
        }

        Guide::ensureBootstrapped();
        $guidesByCategory = [];
        $guidesCount = 0;
        if ($this->settingBool('seo_sitemap_include_guides', true, $all)) {
            $excluded = $this->excludedSlugs($all);
            $guides = $this->indexablePublishedGuides($excluded)
                ->with(Guide::translationRelations())
                ->orderByDesc('updated_at')
                ->get(['id', 'title', 'slug', 'excerpt', 'guide_category_id', 'updated_at', 'published_at', 'created_at', 'seo_robots', 'canonical_url']);

            $grouped = [];
            foreach ($guides as $guide) {
                if (! $isId && ! $guide->hasCompleteTranslation($targetLocale) && ! $guide->hasCompleteTranslation('en')) {
                    continue;
                }

                $selfUrls = [
                    rtrim($base.$localeMgr->route('docs.show', ['slug' => $guide->slug], 'id', false), '/'),
                    rtrim($base.'/panduan/'.$guide->slug, '/'),
                ];
                if ($guide->hasCompleteTranslation('en')) {
                    $selfUrls[] = rtrim($base.$localeMgr->route('docs.show', ['slug' => $guide->localizedSlug('en')], 'en', false), '/');
                }
                $customCanon = rtrim(trim((string) ($guide->canonical_url ?? '')), '/');
                if ($customCanon !== '' && ! in_array($customCanon, $selfUrls, true)) {
                    continue;
                }

                $catKey = $guide->category ? 'cat-'.$guide->category->id : 'uncategorized';
                if (! isset($grouped[$catKey])) {
                    $grouped[$catKey] = [
                        'name' => $guide->category
                            ? $guide->category->localizedName($targetLocale)
                            : (string) __('js.default_cat_general', [], $targetLocale),
                        'slug' => $guide->category ? $guide->category->localizedSlug($targetLocale) : null,
                        'sort' => $guide->category ? (int) ($guide->category->sort_order ?? 999) : 9999,
                        'items' => [],
                    ];
                }

                // Link to native locale if translated, otherwise link cleanly to canonical /en/docs/{slug}
                $linkLocale = ($isId || $guide->hasCompleteTranslation($targetLocale)) ? $targetLocale : 'en';
                $gSlug = $guide->localizedSlug($linkLocale);
                $gPath = $localeMgr->route('docs.show', ['slug' => $gSlug], $linkLocale, false);
                $dt = ($guide->updated_at ?? $guide->published_at ?? $guide->created_at ?? now())->copy()->setTimezone($appTz);
                $grouped[$catKey]['items'][] = [
                    'title' => $guide->localizedTitle($linkLocale),
                    'slug' => $gSlug,
                    'path' => rawurldecode($gPath),
                    'loc' => $base.$gPath,
                    'excerpt' => trim(strip_tags($guide->localizedExcerpt($linkLocale))),
                    'lastmod' => $dt->toAtomString(),
                    'lastmod_human' => $dt->format($isId ? 'd M Y' : 'M j, Y'),
                ];
                $guidesCount++;
            }

            uasort($grouped, static fn (array $a, array $b): int => $a['sort'] <=> $b['sort']);
            foreach ($grouped as $group) {
                $guidesByCategory[] = [
                    'name' => $group['name'],
                    'slug' => $group['slug'],
                    'items' => $group['items'],
                ];
            }
        }

        $categories = [];
        if ($this->settingBool('seo_sitemap_include_categories', false, $all)) {
            $docsRelBase = $localeMgr->route('docs', [], $targetLocale, false);
            foreach (GuideCategory::query()->with(GuideCategory::translationRelations())->orderBy('sort_order')->get(['id', 'name', 'slug']) as $cat) {
                $cSlug = $cat->localizedSlug($targetLocale);
                $cPath = $docsRelBase.'?category='.$cSlug;
                $categories[] = [
                    'name' => $cat->localizedName($targetLocale),
                    'slug' => $cSlug,
                    'path' => rawurldecode($cPath),
                    'loc' => $base.$cPath,
                ];
            }
        }

        return [
            'pages' => $pages,
            'guides_by_category' => $guidesByCategory,
            'categories' => $categories,
            'counts' => [
                'pages' => count($pages),
                'guides' => $guidesCount,
                'categories' => count($categories),
                'total' => count($pages) + $guidesCount + count($categories),
            ],
        ];
    }

    public function pageSitemapXml(?array $settings = null): string
    {
        $all = $settings ?? $this->allSettings();
        $base = $this->canonicalBase($all);

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<?xml-stylesheet type=\"text/css\" href=\"/sitemap.css?v=5\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\" xmlns:xhtml=\"http://www.w3.org/1999/xhtml\">\n";
        $xml .= $this->renderPageUrlNodes($base, $all);
        $xml .= "</urlset>\n";

        return $xml;
    }

    public function guideSitemapXml(?array $settings = null): string
    {
        $all = $settings ?? $this->allSettings();
        Guide::ensureBootstrapped();
        $base = $this->canonicalBase($all);
        $includeImages = $this->settingBool('seo_sitemap_include_images', true, $all);

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<?xml-stylesheet type=\"text/css\" href=\"/sitemap.css?v=5\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\" xmlns:image=\"http://www.google.com/schemas/sitemap-image/1.1\" xmlns:xhtml=\"http://www.w3.org/1999/xhtml\">\n";
        $xml .= $this->renderGuideUrlNodes($base, $all, $includeImages);
        $xml .= "</urlset>\n";

        return $xml;
    }

    public function categorySitemapXml(?array $settings = null): string
    {
        $all = $settings ?? $this->allSettings();
        Guide::ensureBootstrapped();
        $base = $this->canonicalBase($all);

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<?xml-stylesheet type=\"text/css\" href=\"/sitemap.css?v=5\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        $xml .= $this->renderCategoryUrlNodes($base, $all);
        $xml .= "</urlset>\n";

        return $xml;
    }

    public function videoSitemapXml(?array $settings = null): string
    {
        $all = $settings ?? $this->allSettings();
        Guide::ensureBootstrapped();
        $base = $this->canonicalBase($all);
        $excluded = $this->excludedSlugs($all);

        $guides = $this->indexablePublishedGuides($excluded)
            ->with(Guide::translationRelations(false))
            ->orderByDesc('updated_at')
            ->get(['id', 'title', 'slug', 'excerpt', 'content_html', 'image_path', 'published_at', 'updated_at', 'seo_robots', 'canonical_url']);

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<?xml-stylesheet type=\"text/css\" href=\"/sitemap.css?v=5\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\" xmlns:video=\"http://www.google.com/schemas/sitemap-video/1.1\">\n";

        $localeMgr = locale_manager();
        $defaultCode = $localeMgr->defaultLocale();

        foreach ($guides as $guide) {
            preg_match_all('/<iframe[^>]+src=["\']([^"\']+)["\'][^>]*>/i', (string) $guide->content_html, $matches);
            $videoUrls = [];
            foreach ($matches[1] ?? [] as $src) {
                $src = (string) $src;
                if (preg_match('/(youtube\.com|youtu\.be|youtube-nocookie\.com|vimeo\.com)/i', $src) === 1) {
                    $videoUrls[] = $src;
                }
            }

            if ($videoUrls === []) {
                continue;
            }

            $videoLocale = $guide->hasCompleteTranslation($defaultCode) ? $defaultCode : $localeMgr->contentSourceLocale();
            $videoSlug = $videoLocale === $localeMgr->contentSourceLocale() ? (string) $guide->slug : $guide->localizedSlug($videoLocale);
            $loc = htmlspecialchars($base.$localeMgr->route('docs.show', ['slug' => $videoSlug], $videoLocale, false), ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $title = htmlspecialchars($guide->localizedTitle($videoLocale), ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $desc = htmlspecialchars(substr(trim(strip_tags($guide->localizedExcerpt($videoLocale) ?: $guide->localizedTitle($videoLocale))), 0, 2048), ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $thumb = htmlspecialchars($this->resolveGuideImageUrl($guide, $base), ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $pubDate = ($guide->published_at ?? $guide->updated_at ?? now())->toAtomString();
            $lastmod = ($guide->updated_at ?? $guide->published_at ?? now())->toAtomString();

            $xml .= "  <url>\n    <loc>{$loc}</loc>\n    <lastmod>{$lastmod}</lastmod>\n";
            foreach (array_unique($videoUrls) as $playerLoc) {
                $playerEsc = htmlspecialchars($playerLoc, ENT_XML1 | ENT_COMPAT, 'UTF-8');
                $xml .= "    <video:video>\n";
                $xml .= "      <video:thumbnail_loc>{$thumb}</video:thumbnail_loc>\n";
                $xml .= "      <video:title>{$title}</video:title>\n";
                $xml .= "      <video:description>{$desc}</video:description>\n";
                $xml .= "      <video:player_loc>{$playerEsc}</video:player_loc>\n";
                $xml .= "      <video:publication_date>{$pubDate}</video:publication_date>\n";
                $xml .= "    </video:video>\n";
            }
            $xml .= "  </url>\n";
        }

        $xml .= "</urlset>\n";

        return $xml;
    }

    public function newsSitemapXml(?array $settings = null): string
    {
        $all = $settings ?? $this->allSettings();
        Guide::ensureBootstrapped();
        $base = $this->canonicalBase($all);
        $pubName = htmlspecialchars(trim((string) ($all['seo_news_publication_name'] ?? 'MultiBasa')) ?: 'MultiBasa', ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $localeMgr = locale_manager();
        $rawPubLang = trim((string) ($all['seo_news_language'] ?? $localeMgr->defaultLocale())) ?: $localeMgr->defaultLocale();
        $pubLang = htmlspecialchars($rawPubLang, ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $excluded = $this->excludedSlugs($all);

        $guides = $this->indexablePublishedGuides($excluded)
            ->with(Guide::translationRelations(false))
            ->where('published_at', '>=', now()->subHours(48))
            ->orderByDesc('published_at')
            ->get(['id', 'title', 'slug', 'published_at', 'created_at', 'updated_at', 'seo_robots', 'canonical_url']);

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<?xml-stylesheet type=\"text/css\" href=\"/sitemap.css?v=5\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\" xmlns:news=\"http://www.google.com/schemas/sitemap-news/0.9\">\n";

        foreach ($guides as $guide) {
            $newsLocale = ($rawPubLang === $localeMgr->contentSourceLocale() || $guide->hasCompleteTranslation($rawPubLang))
                ? $rawPubLang
                : $localeMgr->contentSourceLocale();
            $newsSlug = $newsLocale === $localeMgr->contentSourceLocale() ? (string) $guide->slug : $guide->localizedSlug($newsLocale);
            $loc = htmlspecialchars($base.$localeMgr->route('docs.show', ['slug' => $newsSlug], $newsLocale, false), ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $title = htmlspecialchars($guide->localizedTitle($newsLocale), ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $pubDate = ($guide->published_at ?? $guide->created_at ?? now())->toAtomString();

            $xml .= "  <url>\n";
            $xml .= "    <loc>{$loc}</loc>\n";
            $xml .= "    <lastmod>{$pubDate}</lastmod>\n";
            $xml .= "    <news:news>\n";
            $xml .= "      <news:publication>\n";
            $xml .= "        <news:name>{$pubName}</news:name>\n";
            $xml .= "        <news:language>{$pubLang}</news:language>\n";
            $xml .= "      </news:publication>\n";
            $xml .= "      <news:publication_date>{$pubDate}</news:publication_date>\n";
            $xml .= "      <news:title>{$title}</news:title>\n";
            $xml .= "    </news:news>\n";
            $xml .= "  </url>\n";
        }

        $xml .= "</urlset>\n";

        return $xml;
    }

    public function rssFeedXml(?array $settings = null, ?string $locale = null): string
    {
        $all = $settings ?? $this->allSettings();
        Guide::ensureBootstrapped();
        $targetLocale = $locale ?? current_locale();
        $isId = $targetLocale === 'id';
        $isEn = $targetLocale === 'en';
        $localeMgr = locale_manager();
        $base = $this->canonicalBase($all);
        $rawTitle = $isId
            ? trim((string) ($all['meta_title'] ?? 'MultiBasa'))
            : ($isEn ? trim((string) ($all['seo_meta_title_en'] ?? 'MultiBasa — WordPress AI Translation Plugin')) : (string) __('home.page_title', [], $targetLocale));
        $rawDesc = $isId
            ? trim((string) ($all['meta_description'] ?? 'Panduan dan dokumentasi MultiBasa'))
            : ($isEn ? trim((string) ($all['seo_meta_description_en'] ?? 'MultiBasa Documentation and Guides')) : (string) __('docs.hero_subtitle', [], $targetLocale));
        $title = htmlspecialchars($rawTitle, ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $desc = htmlspecialchars($rawDesc, ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $before = trim((string) ($all['seo_rss_before'] ?? ''));
        $after = $isId
            ? trim((string) ($all['seo_rss_after'] ?? 'Sumber resmi: '.$base))
            : 'Read the full guide at: %postlink%';

        Guide::ensureBootstrapped();
        $guides = Guide::published()
            ->with(Guide::translationRelations(false))
            ->orderByDesc('published_at')
            ->limit(25)
            ->get(['id', 'title', 'slug', 'excerpt', 'published_at', 'updated_at', 'author_name']);

        $docsRel = $localeMgr->route('docs', [], $targetLocale, false);
        $isDefaultFeed = $targetLocale === $localeMgr->defaultLocale();
        $feedRel = $isDefaultFeed ? '/feed.xml' : '/' . $targetLocale . '/feed.xml';

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<rss version=\"2.0\" xmlns:atom=\"http://www.w3.org/2005/Atom\">\n";
        $xml .= "  <channel>\n";
        $xml .= "    <title>{$title}</title>\n";
        $xml .= '    <link>'.htmlspecialchars($base.$docsRel, ENT_XML1 | ENT_COMPAT, 'UTF-8')."</link>\n";
        $xml .= '    <atom:link href="'.htmlspecialchars($base.$feedRel, ENT_XML1 | ENT_COMPAT, 'UTF-8')."\" rel=\"self\" type=\"application/rss+xml\" />\n";
        $xml .= "    <description>{$desc}</description>\n";
        $xml .= '    <language>'.htmlspecialchars($localeMgr->bcp47($targetLocale), ENT_XML1 | ENT_COMPAT, 'UTF-8')."</language>\n";

        foreach ($guides as $guide) {
            if (! $isId && ! $guide->hasCompleteTranslation($targetLocale) && ! $guide->hasCompleteTranslation('en')) {
                continue;
            }
            $linkLocale = ($isId || $guide->hasCompleteTranslation($targetLocale)) ? $targetLocale : 'en';
            $gUrl = $base.$localeMgr->route('docs.show', ['slug' => $guide->localizedSlug($linkLocale)], $linkLocale, false);
            $link = htmlspecialchars($gUrl, ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $itemTitle = htmlspecialchars($guide->localizedTitle($linkLocale), ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $bodyParts = array_filter([$before, trim(strip_tags($guide->localizedExcerpt($linkLocale))), str_replace('%postlink%', $gUrl, $after)]);
            $itemDesc = htmlspecialchars(implode("\n\n", $bodyParts), ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $pubDate = ($guide->published_at ?? $guide->updated_at ?? now())->toRssString();

            $xml .= "    <item>\n";
            $xml .= "      <title>{$itemTitle}</title>\n";
            $xml .= "      <link>{$link}</link>\n";
            $xml .= "      <guid isPermaLink=\"true\">{$link}</guid>\n";
            $xml .= "      <pubDate>{$pubDate}</pubDate>\n";
            $xml .= "      <description>{$itemDesc}</description>\n";
            $xml .= "    </item>\n";
        }

        $xml .= "  </channel>\n</rss>\n";

        return $xml;
    }

    /**
     * Submit one or more URLs to IndexNow API and persist concise audit log.
     *
     * @param  array<int, string>  $urls
     * @return array{ok: bool, http_status: int|null, message: string, submitted: int}
     */
    public function submitIndexNow(array $urls): array
    {
        $all = $this->allSettings();
        $key = trim((string) ($all['seo_indexnow_key'] ?? ''));
        if ($key === '' || preg_match('/^[a-zA-Z0-9-]{16,128}$/', $key) !== 1) {
            return ['ok' => false, 'http_status' => null, 'message' => __('seo_svc.indexnow_key_invalid'), 'submitted' => 0];
        }

        $cleanUrls = array_values(array_unique(array_filter(array_map('trim', $urls), static fn (string $u): bool => filter_var($u, FILTER_VALIDATE_URL) !== false)));
        if ($cleanUrls === []) {
            return ['ok' => false, 'http_status' => null, 'message' => __('seo_svc.indexnow_no_urls'), 'submitted' => 0];
        }

        $base = $this->canonicalBase($all);
        $host = (string) (parse_url($base, PHP_URL_HOST) ?: 'multibasa.com');
        $keyLocation = $base.'/'.$key.'.txt';

        $status = null;
        $ok = false;
        $message = '';

        try {
            $res = Http::timeout(5)->post('https://api.indexnow.org/indexnow', [
                'host' => $host,
                'key' => $key,
                'keyLocation' => $keyLocation,
                'urlList' => $cleanUrls,
            ]);
            $status = $res->status();
            $ok = $status >= 200 && $status < 300;
            $message = $ok
                ? __('seo_svc.indexnow_sent', ['count' => count($cleanUrls), 'status' => $status])
                : __('seo_svc.indexnow_http', ['status' => $status]);
        } catch (\Throwable $e) {
            $message = __('seo_svc.indexnow_failed', ['error' => $e->getMessage()]);
        }

        $logs = $this->decodeJsonArray((string) ($all['seo_indexnow_logs_json'] ?? ''));
        array_unshift($logs, [
            'at' => now()->toIso8601String(),
            'urls' => array_slice($cleanUrls, 0, 5),
            'count' => count($cleanUrls),
            'status' => $status,
            'ok' => $ok,
            'message' => $message,
        ]);
        SiteSetting::set('seo_indexnow_logs_json', json_encode(array_slice($logs, 0, 20), JSON_UNESCAPED_SLASHES) ?: '[]');

        return ['ok' => $ok, 'http_status' => $status, 'message' => $message, 'submitted' => count($cleanUrls)];
    }

    public function autoPingGuideIfEnabled(Guide $guide): void
    {
        if (app()->runningUnitTests() || $guide->status !== Guide::STATUS_PUBLISHED) {
            return;
        }

        $all = $this->allSettings();
        if (! $this->isModuleEnabled('seo_mod_indexnow', $all)) {
            return;
        }

        $base = $this->canonicalBase($all);
        $localeMgr = locale_manager();
        $guide->loadMissing(Guide::translationRelations(false));

        $sourceLocale = $localeMgr->contentSourceLocale();
        $urls = [];
        foreach ($localeMgr->supportedLocales() as $code) {
            if ($code !== $sourceLocale && ! $guide->hasCompleteTranslation($code)) {
                continue;
            }
            $slug = $code === $sourceLocale ? (string) $guide->slug : $guide->localizedSlug($code);
            $urls[] = $base.$localeMgr->route('docs.show', ['slug' => $slug], $code, false);
        }

        $this->submitIndexNow(array_values(array_unique($urls)));
    }

    /**
     * Collect all public Storefront and published Guide URLs across every enabled language (up to 15 locales).
     *
     * @return list<string>
     */
    public function collectAllPublicUrlsForIndexing(): array
    {
        $all = $this->allSettings();
        $base = $this->canonicalBase($all);
        $localeMgr = locale_manager();
        $defaultLocale = $localeMgr->defaultLocale();
        $sourceLocale = $localeMgr->contentSourceLocale();
        $urls = [];

        foreach ($this->storefrontPages() as $pageKey => $page) {
            foreach ($localeMgr->supportedLocales() as $loc) {
                $rel = $localeMgr->route($pageKey, [], $loc, false);
                $urls[] = ($loc === $defaultLocale && $pageKey === 'home') ? $base.'/' : $base.$rel;
            }
        }

        $guides = Guide::published()
            ->with(Guide::translationRelations(false))
            ->get(['id', 'slug', 'seo_robots']);

        foreach ($guides as $guide) {
            if (str_contains(strtolower((string) ($guide->seo_robots ?? '')), 'noindex')) {
                continue;
            }
            foreach ($localeMgr->supportedLocales() as $loc) {
                if ($loc !== $sourceLocale && ! $guide->hasCompleteTranslation($loc)) {
                    continue;
                }
                $slug = $loc === $sourceLocale ? (string) $guide->slug : $guide->localizedSlug($loc);
                $urls[] = $base.$localeMgr->route('docs.show', ['slug' => $slug], $loc, false);
            }
        }

        return array_values(array_unique($urls));
    }

    /**
     * @return array<string, mixed>
     */
    public function exportAll(): array
    {
        $all = $this->allSettings();
        $out = [];
        foreach ($this->exportableKeys() as $key) {
            if (array_key_exists($key, $all)) {
                $out[$key] = $all[$key];
            }
        }

        return [
            'schema' => 'multibasa-seo-settings-v1',
            'exported_at' => now()->toIso8601String(),
            'settings' => $out,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function importAll(array $payload): int
    {
        $source = is_array($payload['settings'] ?? null) ? $payload['settings'] : $payload;
        $allowed = array_flip($this->exportableKeys());
        $count = 0;

        foreach ($source as $key => $val) {
            if (! is_string($key) || ! isset($allowed[$key])) {
                continue;
            }
            $clean = $val === null ? null : (is_scalar($val) ? (string) $val : json_encode($val, JSON_UNESCAPED_SLASHES));
            SiteSetting::set($key, $clean === '' ? null : $clean);
            $count++;
        }

        return $count;
    }

    /**
     * Apply Rank Math-aligned best-practice SEO configuration and seed Guide SEO metadata where blank.
     *
     * @return array{settings_updated: int, guides_optimized: int}
     */
    public function applyRecommendedDefaults(?string $canonicalOverride = null): array
    {
        SiteSetting::autoMigrateIfMissing();
        Guide::ensureBootstrapped();

        $current = $this->allSettings();
        $base = rtrim((string) ($canonicalOverride ?: ($current['canonical_base_url'] ?? config('app.url'))), '/');
        if ($base === '') {
            $base = 'https://multibasa.com';
        }
        $base = $this->normalizeCanonicalUrlScheme($base);

        $recommended = [
            'seo_mod_meta' => '1',
            'seo_mod_social' => '1',
            'seo_mod_scripts' => '1',
            'seo_mod_webmaster' => '1',
            'seo_mod_breadcrumbs' => '1',
            'seo_mod_x_robots_private' => '1',
            'seo_mod_schema' => '1',
            'seo_mod_local_kml' => '0',
            'seo_mod_sitemap' => '1',
            'seo_mod_video_sitemap' => $this->countVideoGuides($current) > 0 ? '1' : '0',
            'seo_mod_news_sitemap' => '0',
            'seo_mod_rss' => '1',
            'seo_mod_robots' => '1',
            'seo_mod_llms' => '1',
            'seo_mod_image_seo' => '1',
            'seo_mod_links' => '1',
            'seo_mod_redirects' => '1',
            'seo_mod_auto_redirect_slug' => '1',
            'seo_mod_404_monitor' => '1',
            'meta_title' => self::DEFAULT_SITE_TITLE,
            'meta_description' => self::DEFAULT_SITE_DESCRIPTION,
            'robots_indexing' => 'index, follow',
            'seo_robots_advanced' => self::DEFAULT_ROBOTS_ADVANCED,
            'canonical_base_url' => $base,
            'seo_title_separator' => '—',
            'seo_guide_title_template' => '%title% %sep% Panduan MultiBasa',
            'seo_breadcrumb_home_label' => 'Beranda',
            'seo_auto_detect_locale_mode' => 'auto_redirect',
            'seo_guide_title_template_en' => '%title% %sep% MultiBasa Docs',
            'seo_breadcrumb_home_label_en' => 'Home',
            'seo_breadcrumb_separator' => '›',
            'og_image_url' => $base.'/images/og-multibasa.png',
            'seo_og_site_name' => 'MultiBasa',
            'seo_og_locale' => 'en_US',
            'seo_twitter_card' => 'summary_large_image',
            'seo_schema_type' => 'Organization',
            'seo_schema_name' => 'MultiBasa',
            'seo_schema_logo' => $base.'/images/multibasa-logo.png',
            'seo_schema_email' => trim((string) ($current['seo_schema_email'] ?? '')) ?: 'info@multibasa.com',
            'seo_schema_description' => self::DEFAULT_SITE_DESCRIPTION,
            'seo_schema_same_as' => trim((string) ($current['seo_schema_same_as'] ?? '')) ?: 'https://wordpress.org/plugins/multibasa/',
            'seo_schema_searchbox' => '1',
            'seo_schema_software_app' => '1',
            'seo_sitemap_html_enabled' => '1',
            'seo_sitemap_include_pages' => '1',
            'seo_sitemap_include_guides' => '1',
            'seo_sitemap_include_categories' => '0',
            'seo_sitemap_include_images' => '1',
            'seo_sitemap_page_freq' => 'weekly',
            'seo_sitemap_guide_freq' => 'monthly',
            'seo_rss_after' => 'Baca artikel lengkap dan dokumentasi resmi di: %postlink%',
            'seo_robots_txt' => $this->robotsPresets()['default']['content'],
            'seo_robots_auto_sitemap' => '1',
            'seo_llms_mode' => 'auto',
            'seo_img_auto_alt' => '1',
            'seo_img_alt_template' => '%title% - %filename%',
            'seo_img_auto_title' => '0',
            'seo_img_lazy' => '1',
            'seo_links_nofollow_external' => '1',
            'seo_links_open_new_tab' => '1',
            'seo_links_nofollow_whitelist' => "wordpress.org\ngithub.com\nmultibasa.com\ndevelopers.google.com",
            'seo_404_exclude_paths' => "/wp-login.php\n/xmlrpc.php\n/favicon.ico\n/.env",
        ];

        foreach ($recommended as $k => $v) {
            SiteSetting::set($k, $v);
        }

        // Seed curated Focus Keywords & SEO metadata on seeded/blank guides and recalculate scores.
        $curatedPresets = [
            'quickstart-instalasi' => [
                'focus_keywords' => 'cara pasang multibasa, plugin translate wordpress, website wordpress multibahasa',
                'meta_title' => 'Panduan Cepat 3 Langkah Pasang MultiBasa di WordPress',
                'meta_description' => 'Ikuti panduan 3 langkah memasang MultiBasa di WordPress, jalankan setup 5 menit, dan terbitkan website multibahasa tanpa biaya langganan bulanan.',
                'schema_type' => 'HowTo',
            ],
            'byok-konfigurasi-ai' => [
                'focus_keywords' => 'cara dapat api key gemini gratis, google ai studio wordpress, translate wordpress gratis',
                'meta_title' => 'Cara Mendapatkan API Key Gratis Google Gemini untuk WordPress',
                'meta_description' => 'Panduan lengkap mengklaim API key gratis dari Google AI Studio dan menghubungkannya ke MultiBasa agar terjemahan WordPress hemat dan aman.',
                'schema_type' => 'HowTo',
            ],
            'seo-hreflang-sitemaps' => [
                'focus_keywords' => 'seo website multibahasa wordpress, hreflang wordpress, sitemap multibahasa',
                'meta_title' => 'Panduan SEO Website Multibahasa: URL, Hreflang & Sitemap Google',
                'meta_description' => 'Pelajari cara kerja folder bahasa, terjemahan URL ramah SEO, tag hreflang dua arah, dan XML Sitemap otomatis agar website multibahasa tampil di Google.',
                'schema_type' => 'TechArticle',
            ],
            'woocommerce-hpos' => [
                'focus_keywords' => 'translate woocommerce, toko online multibahasa wordpress, woocommerce multibahasa',
                'meta_title' => 'Cara Membuat Toko Online WooCommerce Multibahasa Tanpa Duplikat Stok',
                'meta_description' => 'Terjemahkan produk, variasi ukuran dan warna, halaman toko, keranjang, hingga checkout WooCommerce secara otomatis dengan stok tetap sinkron.',
                'schema_type' => 'TechArticle',
            ],
            'elementor-zero-breakage' => [
                'focus_keywords' => 'translate elementor, elementor multibahasa, terjemahkan halaman elementor',
                'meta_title' => 'Cara Menerjemahkan Halaman Elementor Tanpa Merusak Desain',
                'meta_description' => 'Pelajari cara MultiBasa menerjemahkan halaman Elementor v3 dan v4 secara otomatis sambil menjaga 100% tampilan, warna, dan responsivitas tetap utuh.',
                'schema_type' => 'TechArticle',
            ],
            'gettext-theme-plugin' => [
                'focus_keywords' => 'translate tema wordpress, terjemahkan tombol woocommerce, translate plugin wordpress',
                'meta_title' => 'Cara Menerjemahkan Teks Tombol Tema & Plugin WordPress Otomatis',
                'meta_description' => 'Ubah teks Read More, Add to Cart, dan label tema WordPress ke bahasa pilihan Anda dalam hitungan detik tanpa menyentuh file kode.',
                'schema_type' => 'TechArticle',
            ],
            'performance-token-shielding' => [
                'focus_keywords' => 'plugin translate wordpress ringan, hemat kuota ai wordpress, performa website multibahasa',
                'meta_title' => 'Mengapa MultiBasa Ringan di Hosting & Hemat Kuota AI Hingga 99%',
                'meta_description' => 'Ketahui bagaimana cache lokal database, pelindung kode HTML, dan fitur glosarium membuat website multibahasa tetap cepat sekaligus hemat kuota AI.',
                'schema_type' => 'TechArticle',
            ],
        ];

        $scorer = app(GuideSeoScorer::class);
        $guidesOptimized = 0;
        foreach (Guide::query()->get() as $guide) {
            $preset = $curatedPresets[$guide->slug] ?? null;
            if ($preset !== null) {
                $guide->focus_keywords = $preset['focus_keywords'];
                $guide->meta_title = $preset['meta_title'];
                $guide->meta_description = $preset['meta_description'];
                $guide->schema_type = $preset['schema_type'];
            }
            $scoreRes = $scorer->score($guide);
            $guide->seo_score = $scoreRes['score'];
            $guide->save();
            $guidesOptimized++;
        }

        return [
            'settings_updated' => count($recommended),
            'guides_optimized' => $guidesOptimized,
        ];
    }

    /**
     * Count published indexable guides containing YouTube/Vimeo video iframes.
     *
     * @param  array<string, string|null>|null  $settings
     */
    public function countVideoGuides(?array $settings = null): int
    {
        $all = $settings ?? $this->allSettings();
        $excluded = $this->excludedSlugs($all);
        $count = 0;

        foreach ($this->indexablePublishedGuides($excluded)->get(['content_html']) as $guide) {
            if (preg_match('/<iframe[^>]+src=["\'][^"\']*(youtube\.com|youtu\.be|youtube-nocookie\.com|vimeo\.com)/i', (string) ($guide->content_html ?? '')) === 1) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Query published guides eligible for search engine & LLM indexing (excludes noindex and custom external canonicals).
     *
     * @param  list<string>  $excludedSlugs
     * @return \Illuminate\Database\Eloquent\Builder<Guide>
     */
    private function indexablePublishedGuides(array $excludedSlugs = []): \Illuminate\Database\Eloquent\Builder
    {
        return Guide::published()
            ->when($excludedSlugs !== [], fn ($q) => $q->whereNotIn('slug', $excludedSlugs))
            ->where(function ($q): void {
                $q->whereNull('seo_robots')
                    ->orWhere('seo_robots', '')
                    ->orWhereRaw('LOWER(seo_robots) NOT LIKE ?', ['%noindex%']);
            });
    }

    /**
     * Collect indexable public storefront pages with accurate per-page <lastmod> timestamps.
     *
     * @param  array<string, string|null>  $all
     * @return list<array{key: string, path: string, loc: string, lastmod: string}>
     */
    private function collectIndexablePages(string $base, array $all): array
    {
        $maxGuideAt = null;
        $maxPlanAt = null;
        try {
            $maxGuide = Guide::published()->max('updated_at');
            if ($maxGuide) {
                $maxGuideAt = \Illuminate\Support\Carbon::parse((string) $maxGuide);
            }
            $maxPlan = Plan::query()->where('is_active', true)->max('updated_at');
            if ($maxPlan) {
                $maxPlanAt = \Illuminate\Support\Carbon::parse((string) $maxPlan);
            }
        } catch (\Throwable) {
            // Keep filemtime / current timestamp fallback.
        }

        $appTz = (string) config('app.timezone', 'Asia/Jakarta');
        $viewLastMod = static function (string $viewFile, ?\Carbon\CarbonInterface ...$dbDates) use ($appTz): string {
            $ts = null;
            $path = resource_path('views/'.$viewFile);
            if (is_file($path)) {
                $mtime = @filemtime($path);
                if (is_int($mtime) && $mtime > 0) {
                    $ts = \Illuminate\Support\Carbon::createFromTimestamp($mtime, $appTz);
                }
            }
            foreach ($dbDates as $d) {
                if ($d !== null && ($ts === null || $d->greaterThan($ts))) {
                    $ts = $d;
                }
            }

            return ($ts ?? now())->copy()->setTimezone($appTz)->toAtomString();
        };

        $overrides = $this->decodeJsonArray((string) ($all['seo_page_overrides_json'] ?? ''));

        // Follow Google Search Central & modern Rank Math: trailing slash on root domain,
        // accurate per-page <lastmod>, omit Google-ignored <changefreq> and <priority>.
        $staticRoutes = [
            ['key' => 'home', 'path' => '/', 'id_path' => '/id', 'loc' => $base.'/', 'id_loc' => $base.'/id', 'lastmod' => $viewLastMod('storefront/home.blade.php', $maxPlanAt, $maxGuideAt)],
            ['key' => 'features', 'path' => '/features', 'id_path' => '/id/fitur', 'loc' => $base.'/features', 'id_loc' => $base.'/id/fitur', 'lastmod' => $viewLastMod('storefront/features.blade.php')],
            ['key' => 'pricing', 'path' => '/pricing', 'id_path' => '/id/harga', 'loc' => $base.'/pricing', 'id_loc' => $base.'/id/harga', 'lastmod' => $viewLastMod('storefront/pricing.blade.php', $maxPlanAt)],
            ['key' => 'about', 'path' => '/about', 'id_path' => '/id/tentang', 'loc' => $base.'/about', 'id_loc' => $base.'/id/tentang', 'lastmod' => $viewLastMod('storefront/about.blade.php')],
            ['key' => 'docs', 'path' => '/docs', 'id_path' => '/id/panduan', 'loc' => $base.'/docs', 'id_loc' => $base.'/id/panduan', 'lastmod' => $viewLastMod('storefront/docs.blade.php', $maxGuideAt)],
            ['key' => 'contact', 'path' => '/contact', 'id_path' => '/id/kontak', 'loc' => $base.'/contact', 'id_loc' => $base.'/id/kontak', 'lastmod' => $viewLastMod('storefront/contact.blade.php')],
        ];

        $pages = [];
        foreach ($staticRoutes as $item) {
            $pageRobots = strtolower((string) ($overrides[$item['key']]['robots'] ?? ''));
            if (str_contains($pageRobots, 'noindex')) {
                continue;
            }
            $pages[] = $item;
        }

        return $pages;
    }

    /**
     * @param  array<string, string|null>  $all
     */
    private function renderPageUrlNodes(string $base, array $all): string
    {
        $localeMgr = locale_manager();
        $defaultCode = $localeMgr->defaultLocale();
        $defaultHreflang = (string) ($localeMgr->meta($defaultCode)['hreflang'] ?? $defaultCode);
        $prefixed = $localeMgr->prefixedLocales();
        $xml = '';

        foreach ($this->collectIndexablePages($base, $all) as $item) {
            $defaultHref = htmlspecialchars($item['loc'], ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $routeKey = (string) ($item['key'] ?? 'home');

            $alternates = [
                $defaultHreflang => $defaultHref,
            ];
            foreach ($prefixed as $code) {
                $hreflang = (string) ($localeMgr->meta($code)['hreflang'] ?? $code);
                $relPath = $localeMgr->route($routeKey, [], $code, false);
                $url = $base . ($relPath === '/' ? '/' : $relPath);
                $alternates[$hreflang] = htmlspecialchars($url, ENT_XML1 | ENT_COMPAT, 'UTF-8');
            }

            foreach ($alternates as $loc) {
                $xml .= "  <url>\n";
                $xml .= "    <loc>{$loc}</loc>\n";
                $xml .= "    <lastmod>{$item['lastmod']}</lastmod>\n";
                foreach ($alternates as $hl => $altHref) {
                    $xml .= "    <xhtml:link rel=\"alternate\" hreflang=\"{$hl}\" href=\"{$altHref}\" />\n";
                }
                $xml .= "    <xhtml:link rel=\"alternate\" hreflang=\"x-default\" href=\"{$defaultHref}\" />\n";
                $xml .= "  </url>\n";
            }
        }

        return $xml;
    }

    /**
     * @param  array<string, string|null>  $all
     */
    private function renderGuideUrlNodes(string $base, array $all, bool $includeImages): string
    {
        Guide::ensureBootstrapped();
        $excluded = $this->excludedSlugs($all);

        $guides = $this->indexablePublishedGuides($excluded)
            ->with(Guide::translationRelations())
            ->orderByDesc('updated_at')
            ->get(['id', 'title', 'slug', 'image_path', 'updated_at', 'published_at', 'created_at', 'seo_robots', 'canonical_url']);

        $localeMgr = locale_manager();
        $defaultCode = $localeMgr->defaultLocale();
        $sourceCode = $localeMgr->contentSourceLocale();

        $xml = '';
        foreach ($guides as $guide) {
            $idRelPath = $localeMgr->route('docs.show', ['slug' => $guide->slug], $sourceCode, false);
            $selfUrls = [
                rtrim($base.$idRelPath, '/'),
                rtrim($base.'/panduan/'.$guide->slug, '/'),
            ];
            if ($guide->hasCompleteTranslation('en')) {
                $selfUrls[] = rtrim($base.$localeMgr->route('docs.show', ['slug' => $guide->localizedSlug('en')], 'en', false), '/');
            }
            $customCanon = rtrim(trim((string) ($guide->canonical_url ?? '')), '/');
            if ($customCanon !== '' && ! in_array($customCanon, $selfUrls, true)) {
                continue;
            }

            $baseLastmod = ($guide->updated_at ?? $guide->published_at ?? $guide->created_at ?? now())->toAtomString();

            // Include ONLY locales with complete native translations (exact 1:1 parity with HTML hreflang)
            $guideLocales = [];
            foreach ($localeMgr->supportedLocales() as $code) {
                $isSource = $code === $sourceCode;
                if (! $isSource && ! $guide->hasCompleteTranslation($code)) {
                    continue;
                }
                $slugForCode = $isSource ? (string) $guide->slug : $guide->localizedSlug($code);
                $relPath = $localeMgr->route('docs.show', ['slug' => $slugForCode], $code, false);
                $tr = $isSource ? null : $guide->translation($code);
                $guideLocales[$code] = [
                    'hreflang' => (string) ($localeMgr->meta($code)['hreflang'] ?? $code),
                    'loc' => htmlspecialchars($base.$relPath, ENT_XML1 | ENT_COMPAT, 'UTF-8'),
                    'lastmod' => ($tr?->updated_at ?? $guide->updated_at ?? $guide->published_at ?? $guide->created_at ?? now())->toAtomString(),
                ];
            }

            if ($guideLocales === []) {
                continue;
            }

            $xDefaultLoc = $guideLocales[$defaultCode]['loc']
                ?? $guideLocales[$sourceCode]['loc']
                ?? reset($guideLocales)['loc'];
            $img = $includeImages ? htmlspecialchars($this->resolveGuideImageUrl($guide, $base), ENT_XML1 | ENT_COMPAT, 'UTF-8') : null;

            foreach ($guideLocales as $entry) {
                $xml .= "  <url>\n";
                $xml .= "    <loc>{$entry['loc']}</loc>\n";
                $xml .= "    <lastmod>{$entry['lastmod']}</lastmod>\n";
                foreach ($guideLocales as $alt) {
                    $xml .= "    <xhtml:link rel=\"alternate\" hreflang=\"{$alt['hreflang']}\" href=\"{$alt['loc']}\" />\n";
                }
                $xml .= "    <xhtml:link rel=\"alternate\" hreflang=\"x-default\" href=\"{$xDefaultLoc}\" />\n";
                if ($img !== null) {
                    $xml .= "    <image:image>\n";
                    $xml .= "      <image:loc>{$img}</image:loc>\n";
                    $xml .= "    </image:image>\n";
                }
                $xml .= "  </url>\n";
            }
        }

        return $xml;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function extractHowToSteps(string $html, string $canonicalUrl): array
    {
        preg_match_all('/<h[2-4][^>]*>(.*?)<\/h[2-4]>(.*?)(?=<h[2-4]\b|$)/is', $html, $matches, PREG_SET_ORDER);
        $steps = [];
        $pos = 1;
        foreach ($matches as $m) {
            $name = trim(html_entity_decode(strip_tags((string) ($m[1] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) ($m[2] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
            if ($name === '') {
                continue;
            }
            $steps[] = [
                '@type' => 'HowToStep',
                'position' => $pos,
                'name' => $name,
                'text' => Str::limit($text !== '' ? $text : $name, 300),
                'url' => $canonicalUrl.'#step-'.$pos,
            ];
            $pos++;
            if ($pos > 12) {
                break;
            }
        }

        return $steps;
    }

    /**
     * Return localized visible FAQ items for Storefront routes containing an FAQ / Troubleshooting section.
     *
     * @return array{name: string, items: list<array{q: string, a: string}>}
     */
    public function storefrontFaqItems(string $baseRoute, ?string $locale = null): array
    {
        $targetLocale = $locale ?? current_locale();

        if ($baseRoute === 'home') {
            $items = [];
            for ($i = 1; $i <= 6; $i++) {
                $items[] = [
                    'q' => (string) __("home.faq_q{$i}", [], $targetLocale),
                    'a' => (string) __("home.faq_a{$i}", [], $targetLocale),
                ];
            }

            return [
                'name' => (string) __('home.faq_heading', [], $targetLocale),
                'items' => $items,
            ];
        }

        if ($baseRoute === 'pricing') {
            $items = [];
            for ($i = 1; $i <= 6; $i++) {
                $items[] = [
                    'q' => (string) __("pricing.faq{$i}_q", [], $targetLocale),
                    'a' => (string) __("pricing.faq{$i}_a", [], $targetLocale),
                ];
            }

            return [
                'name' => (string) __('pricing.faq_title', [], $targetLocale),
                'items' => $items,
            ];
        }

        if ($baseRoute === 'contact') {
            $items = [];
            for ($i = 1; $i <= 3; $i++) {
                $items[] = [
                    'q' => (string) __("contact.faq_{$i}_q", [], $targetLocale),
                    'a' => (string) __("contact.faq_{$i}_a", [], $targetLocale),
                ];
            }

            return [
                'name' => (string) __('contact.faq_title', [], $targetLocale),
                'items' => $items,
            ];
        }

        if ($baseRoute === 'docs') {
            $items = [];
            for ($i = 1; $i <= 3; $i++) {
                $items[] = [
                    'q' => (string) __("docs.ts_{$i}_q", [], $targetLocale),
                    'a' => (string) __("docs.ts_{$i}_a", [], $targetLocale),
                ];
            }

            return [
                'name' => (string) __('docs.troubleshoot_title', [], $targetLocale),
                'items' => $items,
            ];
        }

        return ['name' => '', 'items' => []];
    }

    /**
     * Build a Google Search Central-compliant FAQPage JSON-LD schema node.
     *
     * @param  array<int, array{q?: string, a?: string}>  $qaItems
     * @return array<string, mixed>|null
     */
    public function buildFaqPageSchema(
        string $name,
        array $qaItems,
        string $url,
        string $inLanguage,
        string $fragmentId = 'faq'
    ): ?array {
        $entities = [];
        foreach ($qaItems as $row) {
            $q = $this->sanitizeSchemaText((string) ($row['q'] ?? ''));
            $a = $this->sanitizeSchemaText((string) ($row['a'] ?? ''));
            if ($q === '' || $a === '') {
                continue;
            }
            $entities[] = [
                '@type' => 'Question',
                'name' => $q,
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $a,
                ],
            ];
        }

        if ($entities === []) {
            return null;
        }

        $cleanName = $this->sanitizeSchemaText($name) ?: 'FAQ';
        $cleanUrl = $this->normalizeCanonicalUrlScheme($url);
        $fragment = ltrim(trim($fragmentId), '#') ?: 'faq';

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            '@id' => rtrim($cleanUrl, '#') . '#' . $fragment,
            'url' => $cleanUrl,
            'name' => $cleanName,
            'inLanguage' => $inLanguage,
            'mainEntity' => $entities,
        ];
    }

    /**
     * Extract Question/Answer pairs exclusively from rendered <details> accordion blocks.
     *
     * @return list<array{q: string, a: string}>
     */
    public function extractDetailsFaqPairs(string $html): array
    {
        if (stripos($html, '<details') === false) {
            return [];
        }

        preg_match_all('/<details\b[^>]*>(.*?)<\/details>/is', $html, $detailMatches);
        $pairs = [];
        foreach ($detailMatches[1] ?? [] as $innerHtml) {
            if (preg_match('/<summary\b[^>]*>(.*?)<\/summary>(.*)/is', (string) $innerHtml, $m) !== 1) {
                continue;
            }
            $summaryRaw = preg_replace('/<svg\b[^>]*>.*?<\/svg>/is', '', (string) $m[1]) ?? (string) $m[1];
            $q = $this->sanitizeSchemaText($summaryRaw);
            $a = $this->sanitizeSchemaText((string) $m[2]);
            if ($q === '' || $a === '') {
                continue;
            }
            $pairs[] = ['q' => $q, 'a' => $a];
            if (count($pairs) >= 20) {
                break;
            }
        }

        return $pairs;
    }

    private function sanitizeSchemaText(string $html): string
    {
        $withSpaces = preg_replace('/<\/?(?:p|div|li|br|h[1-6]|tr|td|th|blockquote|pre)[^>]*>/i', ' ', $html) ?? $html;
        $stripped = html_entity_decode(strip_tags($withSpaces), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $stripped) ?? $stripped);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function extractFaqQuestions(string $html): array
    {
        $detailPairs = $this->extractDetailsFaqPairs($html);
        $items = [];
        foreach ($detailPairs as $pair) {
            $items[] = [
                '@type' => 'Question',
                'name' => $pair['q'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $pair['a'],
                ],
            ];
        }

        if ($items !== []) {
            return $items;
        }

        preg_match_all('/<h[2-4][^>]*>(.*?)<\/h[2-4]>(.*?)(?=<h[2-4]\b|$)/is', $html, $matches, PREG_SET_ORDER);
        foreach ($matches as $m) {
            $q = $this->sanitizeSchemaText((string) ($m[1] ?? ''));
            $a = $this->sanitizeSchemaText((string) ($m[2] ?? ''));
            if ($q === '' || $a === '') {
                continue;
            }
            $items[] = [
                '@type' => 'Question',
                'name' => $q,
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $a,
                ],
            ];
            if (count($items) >= 20) {
                break;
            }
        }

        return $items;
    }

    private function extractFirstVideoEmbed(string $html): ?string
    {
        if (preg_match('/<iframe[^>]+src=["\']([^"\']*(?:youtube\.com|youtu\.be|youtube-nocookie\.com|vimeo\.com)[^"\']*)["\']/i', $html, $m) === 1) {
            return trim((string) $m[1]);
        }

        return null;
    }

    /**
     * @param  array<string, string|null>  $all
     */
    private function renderCategoryUrlNodes(string $base, array $all): string
    {
        $localeMgr = locale_manager();
        $defaultLocale = $localeMgr->defaultLocale();
        $docsRel = $localeMgr->route('docs', [], $defaultLocale, false);
        $categories = GuideCategory::query()
            ->with(GuideCategory::translationRelations())
            ->orderBy('sort_order')
            ->get(['id', 'slug', 'updated_at']);
        $xml = '';
        foreach ($categories as $cat) {
            $loc = htmlspecialchars($base.$docsRel.'?category='.$cat->localizedSlug($defaultLocale), ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $lastmod = ($cat->updated_at ?? now())->toAtomString();
            $xml .= "  <url>\n";
            $xml .= "    <loc>{$loc}</loc>\n";
            $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
            $xml .= "  </url>\n";
        }

        return $xml;
    }

    private function resolveGuideImageUrl(Guide $guide, string $base): string
    {
        $path = ltrim(trim((string) ($guide->image_path ?? '')), '/');
        $fallback = is_file(public_path('images/guides/guide-quickstart.svg'))
            ? $base.'/images/guides/guide-quickstart.svg'
            : $base.'/images/multibasa-logo.png';

        if ($path === '') {
            return is_file(public_path('images/multibasa-logo.png'))
                ? $base.'/images/multibasa-logo.png'
                : $fallback;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return (string) (preg_replace('#(/media/guides/)guide_media:([a-zA-Z0-9._-]+)$#i', '$1$2', $path) ?? $path);
        }

        $resolveUploaded = static function (string $rawName) use ($base, $fallback): string {
            $filename = basename($rawName);
            if (str_starts_with($filename, 'guide_media:')) {
                $filename = substr($filename, strlen('guide_media:'));
            }
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            if (
                $filename !== ''
                && preg_match('/^[a-zA-Z0-9._-]+$/', $filename) === 1
                && in_array($ext, $allowed, true)
                && Storage::disk('guide_media')->exists($filename)
            ) {
                return $base.'/media/guides/'.$filename;
            }

            return $fallback;
        };

        if (str_starts_with($path, 'guide_media:')) {
            return $resolveUploaded(substr($path, strlen('guide_media:')));
        }
        if (str_starts_with($path, 'media/guides/') || str_starts_with($path, 'media/')) {
            return $resolveUploaded($path);
        }
        if (str_starts_with($path, 'images/')) {
            return is_file(public_path($path)) ? $base.'/'.$path : $fallback;
        }

        $candidate = basename($path);
        if (preg_match('/^[a-zA-Z0-9._-]+$/', $candidate) === 1 && Storage::disk('guide_media')->exists($candidate)) {
            return $resolveUploaded($candidate);
        }

        return is_file(public_path($path)) ? $base.'/'.$path : $fallback;
    }

    /**
     * @param  array<string, string|null>  $all
     * @return list<string>
     */
    private function excludedSlugs(array $all): array
    {
        $raw = (string) ($all['seo_sitemap_exclude_slugs'] ?? '');
        $items = preg_split('/[\r\n,]+/', $raw) ?: [];

        return array_values(array_filter(array_map('trim', $items), static fn (string $s): bool => $s !== ''));
    }

    /**
     * @param  array<string, string|null>  $all
     */
    private function settingBool(string $key, bool $default, array $all): bool
    {
        if (! array_key_exists($key, $all) || $all[$key] === null || $all[$key] === '') {
            return $default;
        }

        return in_array((string) $all[$key], ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * @return array<int|string, mixed>
     */
    private function decodeJsonArray(string $json): array
    {
        if (trim($json) === '') {
            return [];
        }
        $decoded = json_decode($json, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function htmlToMarkdown(string $html): string
    {
        $text = preg_replace('/<pre[^>]*><code[^>]*>(.*?)<\/code><\/pre>/is', "\n```\n$1\n```\n", $html) ?? $html;
        $text = preg_replace('/<h2[^>]*>(.*?)<\/h2>/is', "\n### $1\n", $text) ?? $text;
        $text = preg_replace('/<h3[^>]*>(.*?)<\/h3>/is', "\n#### $1\n", $text) ?? $text;
        $text = preg_replace('/<h4[^>]*>(.*?)<\/h4>/is', "\n##### $1\n", $text) ?? $text;
        $text = preg_replace('/<li[^>]*>(.*?)<\/li>/is', "- $1\n", $text) ?? $text;
        $text = preg_replace('/<\/p>/i', "\n\n", $text) ?? $text;
        $text = preg_replace('/<br\s*\/?>/i', "\n", $text) ?? $text;
        $plain = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = preg_replace("/\n{3,}/", "\n\n", $plain) ?? $plain;

        return trim($plain);
    }
}

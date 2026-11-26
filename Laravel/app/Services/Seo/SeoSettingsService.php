<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Guide;
use App\Models\GuideCategory;
use App\Models\Plan;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Http;

class SeoSettingsService
{
    /**
     * AllRank Math-parity modular SEO switches (Wave 1 active + Wave 2 ready flags).
     *
     * @return array<string, array{key: string, default: bool, label: string, description: string, badge: string, route?: string}>
     */
    public function moduleDefinitions(): array
    {
        return [
            'seo_mod_meta' => [
                'key' => 'seo_mod_meta',
                'default' => true,
                'label' => 'Meta Tag & Judul',
                'description' => 'Judul meta, deskripsi, canonical base, pemisah judul, & override per halaman Storefront.',
                'badge' => 'Inti',
                'route' => 'admin.seo.meta',
            ],
            'seo_mod_social' => [
                'key' => 'seo_mod_social',
                'default' => true,
                'label' => 'Social & Open Graph',
                'description' => 'Tag Open Graph (WhatsApp/FB), Twitter/X Card, @username, & opsi Watermark OG PRO.',
                'badge' => 'Inti',
                'route' => 'admin.seo.social',
            ],
            'seo_mod_scripts' => [
                'key' => 'seo_mod_scripts',
                'default' => true,
                'label' => 'Header & Footer',
                'description' => 'Injeksi aman skrip analitik, GTM, atau live chat khusus halaman Storefront publik.',
                'badge' => 'Inti',
                'route' => 'admin.seo.scripts',
            ],
            'seo_mod_webmaster' => [
                'key' => 'seo_mod_webmaster',
                'default' => true,
                'label' => 'Webmaster Tools',
                'description' => 'Meta verifikasi Google Search Console, Bing, Yandex, Pinterest, & GA4 Measurement ID.',
                'badge' => 'Inti',
                'route' => 'admin.seo.webmaster',
            ],
            'seo_mod_indexnow' => [
                'key' => 'seo_mod_indexnow',
                'default' => false,
                'label' => 'Instant Indexing (IndexNow)',
                'description' => 'Auto-serve file kunci /{key}.txt dan kirim ping instan ke Bing/Yandex saat Panduan terbit.',
                'badge' => 'PRO',
                'route' => 'admin.seo.webmaster',
            ],
            'seo_mod_schema' => [
                'key' => 'seo_mod_schema',
                'default' => true,
                'label' => 'Schema JSON-LD',
                'description' => 'Knowledge Graph, Sitelinks SearchBox, SoftwareApplication, Multiple Schemas & Import URL.',
                'badge' => 'PRO',
                'route' => 'admin.seo.schema',
            ],
            'seo_mod_local_kml' => [
                'key' => 'seo_mod_local_kml',
                'default' => false,
                'label' => 'Local SEO & KML',
                'description' => 'Tambahan skema LocalBusiness beserta peta lokasi otomatis /locations.kml.',
                'badge' => 'PRO',
                'route' => 'admin.seo.schema',
            ],
            'seo_mod_sitemap' => [
                'key' => 'seo_mod_sitemap',
                'default' => true,
                'label' => 'Sitemap XML & XSL',
                'description' => 'Sitemap Index (/sitemap_index.xml), /sitemap.xml, sub-sitemap, Image Sitemap, & /sitemap.xsl.',
                'badge' => 'Inti',
                'route' => 'admin.seo.sitemap',
            ],
            'seo_mod_video_sitemap' => [
                'key' => 'seo_mod_video_sitemap',
                'default' => true,
                'label' => 'Video Sitemap XML',
                'description' => 'Memindai embed YouTube/Vimeo pada artikel Panduan ke /video-sitemap.xml.',
                'badge' => 'PRO',
                'route' => 'admin.seo.sitemap',
            ],
            'seo_mod_news_sitemap' => [
                'key' => 'seo_mod_news_sitemap',
                'default' => false,
                'label' => 'Google News Sitemap',
                'description' => 'Sitemap berita /news-sitemap.xml untuk artikel Panduan terbit dalam 48 jam terakhir.',
                'badge' => 'PRO',
                'route' => 'admin.seo.sitemap',
            ],
            'seo_mod_rss' => [
                'key' => 'seo_mod_rss',
                'default' => true,
                'label' => 'RSS Feed (/feed.xml)',
                'description' => 'Feed RSS 2.0 untuk artikel Panduan beserta teks header/footer anti-scraper kustom.',
                'badge' => 'Inti',
                'route' => 'admin.seo.sitemap',
            ],
            'seo_mod_robots' => [
                'key' => 'seo_mod_robots',
                'default' => true,
                'label' => 'Robots.txt Dinamis',
                'description' => 'Kelola /robots.txt dinamis dengan preset SEO/AI Blocker & tautan Sitemap otomatis.',
                'badge' => 'Inti',
                'route' => 'admin.seo.robots',
            ],
            'seo_mod_llms' => [
                'key' => 'seo_mod_llms',
                'default' => true,
                'label' => 'llms.txt & llms-full.txt',
                'description' => 'Indeks & korpus Markdown standar llmstxt.org agar ChatGPT/Claude/Gemini akurat membaca produk.',
                'badge' => 'AI SEO',
                'route' => 'admin.seo.llms',
            ],
            'seo_mod_breadcrumbs' => [
                'key' => 'seo_mod_breadcrumbs',
                'default' => true,
                'label' => 'Breadcrumbs Navigasi',
                'description' => 'Konfigurasi pemisah & label Breadcrumb Storefront beserta Schema BreadcrumbList.',
                'badge' => 'Inti',
                'route' => 'admin.seo.meta',
            ],
            'seo_mod_x_robots_private' => [
                'key' => 'seo_mod_x_robots_private',
                'default' => true,
                'label' => 'Proteksi X-Robots-Tag',
                'description' => 'Kirim header X-Robots-Tag: noindex, nofollow pada /login, /checkout, /dashboard, /admin, & preview.',
                'badge' => 'Keamanan',
                'route' => 'admin.seo.meta',
            ],
            'seo_mod_image_seo' => [
                'key' => 'seo_mod_image_seo',
                'default' => true,
                'label' => 'Image SEO Otomatis',
                'description' => 'Isi otomatis atribut alt/title gambar kosong & loading lazy pada konten artikel Panduan.',
                'badge' => 'PRO',
                'route' => 'admin.seo.links-images',
            ],
            'seo_mod_links' => [
                'key' => 'seo_mod_links',
                'default' => true,
                'label' => 'Link Manager & Counter',
                'description' => 'Otomatis nofollow/target _blank tautan eksternal, hitung link internal, & deteksi Orphan/Broken link.',
                'badge' => 'PRO',
                'route' => 'admin.seo.links-images',
            ],
            'seo_mod_redirects' => [
                'key' => 'seo_mod_redirects',
                'default' => true,
                'label' => 'Redirect Manager PRO',
                'description' => 'Aturan redirect 301/302/307/410/451 (Exact, Starts With, Regex PRO) beserta impor/ekspor CSV.',
                'badge' => 'PRO',
                'route' => 'admin.seo.redirects',
            ],
            'seo_mod_auto_redirect_slug' => [
                'key' => 'seo_mod_auto_redirect_slug',
                'default' => true,
                'label' => 'Auto-Redirect Ubah Slug',
                'description' => 'Buat redirect 301 otomatis setiap kali slug artikel Panduan terbit diubah di Editor.',
                'badge' => 'Inti',
                'route' => 'admin.seo.redirects',
            ],
            'seo_mod_404_monitor' => [
                'key' => 'seo_mod_404_monitor',
                'default' => true,
                'label' => '404 Monitor Real-Time',
                'description' => 'Catat URL rusak publik yang memicu 404 beserta referer & konversi 1-klik ke Redirect 301.',
                'badge' => 'Inti',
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

        return $base;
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
                'label' => 'Beranda',
                'path' => '/',
                'default_title' => 'MultiBasa — Plugin AI WordPress Translator (BYOK), Cepat & Milik Sendiri',
                'default_desc' => 'Terjemahkan seluruh website WordPress, WooCommerce HPOS, Elementor v3/v4, Yoast/Rank Math, dan file .po/.mo menggunakan API key Gemini, DeepL, atau OpenAI milik Anda sendiri.',
            ],
            'about' => [
                'label' => 'Tentang Kami',
                'path' => '/tentang',
                'default_title' => 'Tentang MultiBasa — Kedaulatan Data & Terjemahan WordPress BYOK',
                'default_desc' => 'Pelajari filosofi Bring-Your-Own-Key (BYOK) MultiBasa tanpa biaya langganan per kata dan penyimpanan database WordPress lokal.',
            ],
            'features' => [
                'label' => 'Fitur & Arsitektur',
                'path' => '/fitur',
                'default_title' => 'Fitur Lengkap & Arsitektur MultiBasa WordPress Translator',
                'default_desc' => 'Dukungan WooCommerce HPOS, Elementor v3 & v4 Atomic, SEO hreflang, UTF-8 slug, dan compiler .mo/.l10n.php untuk WordPress modern.',
            ],
            'pricing' => [
                'label' => 'Harga & Lisensi',
                'path' => '/harga',
                'default_title' => 'Harga Lisensi MultiBasa Pro — Personal, Business, dan Agency Lifetime',
                'default_desc' => 'Pilih paket MultiBasa Free Edition gratis selamanya atau upgrade ke lisensi Pro Personal, Business, hingga Agency Unlimited Lifetime.',
            ],
            'docs' => [
                'label' => 'Panduan & Dokumentasi',
                'path' => '/panduan',
                'default_title' => 'Panduan & Dokumentasi Teknis MultiBasa WordPress',
                'default_desc' => 'Tutorial instalasi, konfigurasi API key Gemini/DeepL/OpenAI, SEO hreflang, dan praktik terbaik MultiBasa.',
            ],
            'contact' => [
                'label' => 'Kontak & Dukungan',
                'path' => '/kontak',
                'default_title' => 'Kontak & Bantuan Teknis MultiBasa',
                'default_desc' => 'Hubungi tim teknis MultiBasa untuk konsultasi implementasi multibahasa, lisensi agensi, atau bantuan integrasi.',
            ],
        ];
    }

    /**
     * Resolve effective meta tags and robots directives for the current storefront route.
     *
     * @param  array<string, string|null>  $settings
     * @return array{title: ?string, description: ?string, robots: string}
     */
    public function resolvePageMeta(string $routeName, array $settings): array
    {
        $baseRobots = trim((string) ($settings['robots_indexing'] ?? 'index, follow'));
        if ($baseRobots === '') {
            $baseRobots = 'index, follow';
        }
        $advRobots = trim((string) ($settings['seo_robots_advanced'] ?? ''));

        $overrides = $this->decodeJsonArray((string) ($settings['seo_page_overrides_json'] ?? ''));
        $pageOverride = is_array($overrides[$routeName] ?? null) ? $overrides[$routeName] : [];

        $overrideRobots = trim((string) ($pageOverride['robots'] ?? ''));
        $effectiveRobots = $overrideRobots !== '' ? $overrideRobots : $baseRobots;
        if ($advRobots !== '' && ! str_contains($effectiveRobots, 'noindex')) {
            $effectiveRobots .= ', '.$advRobots;
        }

        $title = isset($pageOverride['title']) && trim((string) $pageOverride['title']) !== ''
            ? trim((string) $pageOverride['title'])
            : null;
        $desc = isset($pageOverride['description']) && trim((string) $pageOverride['description']) !== ''
            ? trim((string) $pageOverride['description'])
            : null;

        return [
            'title' => $title,
            'description' => $desc,
            'robots' => $effectiveRobots,
        ];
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
                'label' => 'Standar SEO (Direkomendasikan)',
                'content' => "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /dashboard/\nDisallow: /checkout/\nDisallow: /orders/",
            ],
            'block_ai' => [
                'label' => 'Blokir Crawler AI Pelatihan',
                'content' => "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /dashboard/\nDisallow: /checkout/\nDisallow: /orders/\n\nUser-agent: GPTBot\nDisallow: /\n\nUser-agent: CCBot\nDisallow: /\n\nUser-agent: Google-Extended\nDisallow: /",
            ],
            'staging' => [
                'label' => 'Staging (Blokir Semua Bot)',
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
                $lines[] = 'Sitemap: '.$base.'/sitemap_index.xml';
                $lines[] = 'Sitemap: '.$base.'/sitemap.xml';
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
    public function generateLlmsTxt(?array $settings = null): string
    {
        $all = $settings ?? $this->allSettings();
        $mode = (string) ($all['seo_llms_mode'] ?? 'auto');

        if ($mode === 'custom') {
            $manual = trim((string) ($all['seo_llms_manual_content'] ?? ''));
            if ($manual !== '') {
                return $manual."\n";
            }
        }

        Guide::ensureBootstrapped();

        $base = $this->canonicalBase($all);
        $brand = trim((string) ($all['seo_schema_name'] ?? 'MultiBasa')) ?: 'MultiBasa';
        $summary = trim((string) ($all['meta_description'] ?? 'MultiBasa adalah plugin WordPress Bring-Your-Own-Key (BYOK) untuk menerjemahkan konten, WooCommerce HPOS, Elementor, SEO hreflang, dan file .po/.mo tanpa biaya langganan per kata.'));

        $md = "# {$brand}\n\n";
        $md .= "> {$summary}\n\n";
        $md .= "Dokumentasi lengkap format panjang tersedia di: {$base}/llms-full.txt\n\n";

        $md .= "## Halaman Utama\n\n";
        foreach ($this->storefrontPages() as $key => $page) {
            $url = $key === 'home' ? $base : $base.$page['path'];
            $md .= "- [{$page['label']}]({$url}): {$page['default_desc']}\n";
        }

        $guides = Guide::published()
            ->with('category')
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->get(['title', 'slug', 'excerpt', 'guide_category_id']);

        if ($guides->isNotEmpty()) {
            $md .= "\n## Panduan & Dokumentasi\n\n";
            foreach ($guides as $guide) {
                $excerpt = trim(strip_tags((string) ($guide->excerpt ?? '')));
                $catPrefix = $guide->category ? '['.$guide->category->name.'] ' : '';
                $md .= "- [{$guide->title}]({$base}/panduan/{$guide->slug}): {$catPrefix}{$excerpt}\n";
            }
        }

        $customNotes = trim((string) ($all['seo_llms_custom_notes'] ?? ''));
        if ($customNotes !== '') {
            $md .= "\n## Catatan Tambahan\n\n{$customNotes}\n";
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

        $guides = Guide::published()
            ->with('category')
            ->orderBy('id')
            ->get(['title', 'slug', 'excerpt', 'content_html', 'updated_at', 'published_at', 'guide_category_id']);

        foreach ($guides as $guide) {
            $md .= "---\n\n";
            $md .= "## {$guide->title}\n\n";
            $md .= '- URL: '.$base.'/panduan/'.$guide->slug."\n";
            if ($guide->category) {
                $md .= '- Category: '.$guide->category->name."\n";
            }
            $updated = ($guide->updated_at ?? $guide->published_at ?? now())->toDateString();
            $md .= "- Updated: {$updated}\n\n";

            if (trim((string) $guide->excerpt) !== '') {
                $md .= '> '.trim(strip_tags((string) $guide->excerpt))."\n\n";
            }

            $md .= $this->htmlToMarkdown((string) ($guide->content_html ?? ''))."\n\n";
        }

        return rtrim($md)."\n";
    }

    /**
     * Build global Rank Math-style JSON-LD graph nodes for Storefront pages.
     *
     * @param  array<string, string|null>  $settings
     * @return array<int, array<string, mixed>>
     */
    public function buildGlobalSchemas(string $routeName, array $settings): array
    {
        if (! $this->isModuleEnabled('seo_mod_schema', $settings)) {
            return [];
        }

        $base = $this->canonicalBase($settings);
        $orgType = (string) ($settings['seo_schema_type'] ?? 'Organization');
        if (! in_array($orgType, ['Organization', 'Person', 'LocalBusiness'], true)) {
            $orgType = 'Organization';
        }

        $name = trim((string) ($settings['seo_schema_name'] ?? 'MultiBasa')) ?: 'MultiBasa';
        $logo = trim((string) ($settings['seo_schema_logo'] ?? ''));
        if ($logo === '') {
            $logo = ! empty($settings['og_image_url']) ? (string) $settings['og_image_url'] : asset('images/multibasa-logo.png');
        }
        $desc = trim((string) ($settings['seo_schema_description'] ?? ($settings['meta_description'] ?? 'Plugin terjemahan AI WordPress BYOK untuk konten, WooCommerce, Elementor, dan Gettext.')));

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
                '@id' => $base.'/#website',
                'name' => $name,
                'url' => $base,
                'publisher' => ['@id' => $base.'/#organization'],
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => $base.'/panduan?q={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ];
        }

        $includeSoftware = ! array_key_exists('seo_schema_software_app', $settings)
            || in_array((string) $settings['seo_schema_software_app'], ['1', 'true', 'yes', 'on'], true);

        if ($includeSoftware && in_array($routeName, ['home', 'pricing', 'features'], true)) {
            $minPrice = 0;
            try {
                $paidMin = Plan::query()->where('is_active', true)->where('price_idr', '>', 0)->min('price_idr');
                $minPrice = $paidMin !== null ? (int) $paidMin : 0;
            } catch (\Throwable) {
                $minPrice = 0;
            }

            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'SoftwareApplication',
                'name' => $name.' WordPress Plugin',
                'applicationCategory' => 'DeveloperApplication',
                'operatingSystem' => 'WordPress 6.4+, PHP 8.0+',
                'softwareVersion' => '1.0.0',
                'url' => $base,
                'offers' => [
                    '@type' => 'Offer',
                    'price' => '0',
                    'priceCurrency' => 'IDR',
                    'description' => $minPrice > 0
                        ? 'Tersedia Free Edition (Rp 0) dan paket Pro mulai Rp '.number_format($minPrice, 0, ',', '.')
                        : 'Tersedia Free Edition dan Lisensi Pro',
                ],
            ];
        }

        // Custom Multiple Schemas (PRO)
        $templates = $this->decodeJsonArray((string) ($settings['seo_schema_custom_templates_json'] ?? ''));
        foreach ($templates as $tpl) {
            if (! is_array($tpl) || empty($tpl['enabled']) || empty($tpl['json_ld'])) {
                continue;
            }
            $target = (string) ($tpl['target'] ?? 'all');
            if ($target !== 'all' && $target !== $routeName) {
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
            return ['ok' => false, 'schemas' => [], 'message' => 'URL harus menggunakan skema http atau https yang valid.'];
        }

        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return ['ok' => false, 'schemas' => [], 'message' => 'Demi keamanan anti-SSRF, host lokal tidak diizinkan.'];
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (@gethostbynamel($host) ?: []);
        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return ['ok' => false, 'schemas' => [], 'message' => 'Host mengarah ke jaringan privat atau tercadang (diblokir).'];
            }
        }

        try {
            $resp = Http::timeout(6)
                ->withHeaders(['User-Agent' => 'MultiBasa-SchemaImporter/1.0'])
                ->get($url);

            if (! $resp->successful()) {
                return ['ok' => false, 'schemas' => [], 'message' => 'Gagal mengambil URL (HTTP '.$resp->status().').'];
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
                return ['ok' => false, 'schemas' => [], 'message' => 'Tidak ditemukan blok <script type="application/ld+json"> yang valid pada URL tersebut.'];
            }

            return ['ok' => true, 'schemas' => $schemas, 'message' => sprintf('Berhasil mengimpor %d blok Schema JSON-LD.', count($schemas))];
        } catch (\Throwable $e) {
            return ['ok' => false, 'schemas' => [], 'message' => 'Gagal menghubungi URL target: '.$e->getMessage()];
        }
    }

    public function sitemapXsl(): string
    {
        return <<<'XSL'
<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet version="2.0"
    xmlns:html="http://www.w3.org/TR/REC-html40"
    xmlns:sitemap="http://www.sitemaps.org/schemas/sitemap/0.9"
    xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"
    xmlns:video="http://www.google.com/schemas/sitemap-video/1.1"
    xmlns:news="http://www.google.com/schemas/sitemap-news/0.9"
    xmlns:xsl="http://www.w3.org/1999/XSL/Transform">
<xsl:output method="html" version="1.0" encoding="UTF-8" indent="yes"/>
<xsl:template match="/">
<html lang="id">
<head>
    <meta charset="UTF-8"/>
    <title>XML Sitemap — MultiBasa SEO Suite</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: #0f172a; background: #f8fafc; margin: 0; padding: 32px 20px; }
        .wrap { max-width: 960px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden; box-shadow: 0 1px 3px rgba(15,23,42,.04); }
        .head { padding: 22px 26px; border-bottom: 1px solid #e2e8f0; background: #ffffff; }
        .head h1 { margin: 0; font-size: 18px; font-weight: 600; color: #0f172a; }
        .head p { margin: 6px 0 0; font-size: 13px; color: #475569; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th { text-align: left; padding: 11px 20px; background: #f1f5f9; color: #475569; font-weight: 600; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; border-bottom: 1px solid #e2e8f0; }
        td { padding: 11px 20px; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
        tr:hover td { background: #f8fafc; }
        a { color: #0f766e; text-decoration: none; font-weight: 500; word-break: break-all; }
        a:hover { text-decoration: underline; }
        .mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12px; color: #64748b; }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="head">
            <h1>XML Sitemap — MultiBasa SEO Suite</h1>
            <p>Sitemap terstruktur otomatis untuk mesin pencari (Google, Bing, Yandex) yang dihasilkan oleh Laravel.</p>
        </div>
        <xsl:choose>
            <xsl:when test="sitemap:sitemapindex">
                <table>
                    <thead><tr><th>Sub-Sitemap</th><th>Terakhir Diperbarui</th></tr></thead>
                    <tbody>
                        <xsl:for-each select="sitemap:sitemapindex/sitemap:sitemap">
                            <tr>
                                <td><a href="{sitemap:loc}"><xsl:value-of select="sitemap:loc"/></a></td>
                                <td class="mono"><xsl:value-of select="sitemap:lastmod"/></td>
                            </tr>
                        </xsl:for-each>
                    </tbody>
                </table>
            </xsl:when>
            <xsl:otherwise>
                <table>
                    <thead><tr><th>URL Halaman</th><th>Gambar</th><th>Video</th><th>Frekuensi / Prioritas</th><th>Diperbarui</th></tr></thead>
                    <tbody>
                        <xsl:for-each select="sitemap:urlset/sitemap:url">
                            <tr>
                                <td><a href="{sitemap:loc}"><xsl:value-of select="sitemap:loc"/></a></td>
                                <td class="mono"><xsl:value-of select="count(image:image)"/></td>
                                <td class="mono"><xsl:value-of select="count(video:video)"/></td>
                                <td class="mono"><xsl:value-of select="sitemap:changefreq"/> / <xsl:value-of select="sitemap:priority"/></td>
                                <td class="mono"><xsl:value-of select="sitemap:lastmod"/></td>
                            </tr>
                        </xsl:for-each>
                    </tbody>
                </table>
            </xsl:otherwise>
        </xsl:choose>
    </div>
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
        $xslUrl = htmlspecialchars($base.'/sitemap.xsl', ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $latestGuideDate = (Guide::published()->max('updated_at') ?? now());
        $lastmod = \Illuminate\Support\Carbon::parse((string) $latestGuideDate)->toAtomString();

        $entries = [];
        if ($this->settingBool('seo_sitemap_include_pages', true, $all)) {
            $entries[] = ['loc' => $base.'/page-sitemap.xml', 'lastmod' => $lastmod];
        }
        if ($this->settingBool('seo_sitemap_include_guides', true, $all)) {
            $entries[] = ['loc' => $base.'/guide-sitemap.xml', 'lastmod' => $lastmod];
        }
        if ($this->settingBool('seo_sitemap_include_categories', true, $all)) {
            $entries[] = ['loc' => $base.'/category-sitemap.xml', 'lastmod' => $lastmod];
        }
        if ($this->isModuleEnabled('seo_mod_video_sitemap', $all)) {
            $entries[] = ['loc' => $base.'/video-sitemap.xml', 'lastmod' => $lastmod];
        }
        if ($this->isModuleEnabled('seo_mod_news_sitemap', $all)) {
            $entries[] = ['loc' => $base.'/news-sitemap.xml', 'lastmod' => $lastmod];
        }
        if ($this->isModuleEnabled('seo_mod_local_kml', $all)) {
            $entries[] = ['loc' => $base.'/locations.kml', 'lastmod' => $lastmod];
        }

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<?xml-stylesheet type=\"text/xsl\" href=\"{$xslUrl}\"?>\n";
        $xml .= "<sitemapindex xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($entries as $entry) {
            $loc = htmlspecialchars($entry['loc'], ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $xml .= "  <sitemap>\n    <loc>{$loc}</loc>\n    <lastmod>{$entry['lastmod']}</lastmod>\n  </sitemap>\n";
        }
        $xml .= "</sitemapindex>\n";

        return $xml;
    }

    /**
     * Unified /sitemap.xml (<urlset>) supporting Image Sitemap & exclusion rules.
     *
     * @param  array<string, string|null>|null  $settings
     */
    public function unifiedSitemapXml(?array $settings = null): string
    {
        $all = $settings ?? $this->allSettings();
        Guide::ensureBootstrapped();

        $base = $this->canonicalBase($all);
        $xslUrl = htmlspecialchars($base.'/sitemap.xsl', ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $includeImages = $this->settingBool('seo_sitemap_include_images', true, $all);

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<?xml-stylesheet type=\"text/xsl\" href=\"{$xslUrl}\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\" xmlns:image=\"http://www.google.com/schemas/sitemap-image/1.1\">\n";

        if ($this->settingBool('seo_sitemap_include_pages', true, $all)) {
            $xml .= $this->renderPageUrlNodes($base, $all);
        }

        if ($this->settingBool('seo_sitemap_include_guides', true, $all)) {
            $xml .= $this->renderGuideUrlNodes($base, $all, $includeImages);
        }

        if ($this->settingBool('seo_sitemap_include_categories', true, $all)) {
            $xml .= $this->renderCategoryUrlNodes($base, $all);
        }

        $xml .= "</urlset>\n";

        return $xml;
    }

    public function pageSitemapXml(?array $settings = null): string
    {
        $all = $settings ?? $this->allSettings();
        $base = $this->canonicalBase($all);
        $xslUrl = htmlspecialchars($base.'/sitemap.xsl', ENT_XML1 | ENT_COMPAT, 'UTF-8');

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<?xml-stylesheet type=\"text/xsl\" href=\"{$xslUrl}\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        $xml .= $this->renderPageUrlNodes($base, $all);
        $xml .= "</urlset>\n";

        return $xml;
    }

    public function guideSitemapXml(?array $settings = null): string
    {
        $all = $settings ?? $this->allSettings();
        Guide::ensureBootstrapped();
        $base = $this->canonicalBase($all);
        $xslUrl = htmlspecialchars($base.'/sitemap.xsl', ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $includeImages = $this->settingBool('seo_sitemap_include_images', true, $all);

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<?xml-stylesheet type=\"text/xsl\" href=\"{$xslUrl}\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\" xmlns:image=\"http://www.google.com/schemas/sitemap-image/1.1\">\n";
        $xml .= $this->renderGuideUrlNodes($base, $all, $includeImages);
        $xml .= "</urlset>\n";

        return $xml;
    }

    public function categorySitemapXml(?array $settings = null): string
    {
        $all = $settings ?? $this->allSettings();
        Guide::ensureBootstrapped();
        $base = $this->canonicalBase($all);
        $xslUrl = htmlspecialchars($base.'/sitemap.xsl', ENT_XML1 | ENT_COMPAT, 'UTF-8');

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<?xml-stylesheet type=\"text/xsl\" href=\"{$xslUrl}\"?>\n";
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
        $xslUrl = htmlspecialchars($base.'/sitemap.xsl', ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $excluded = $this->excludedSlugs($all);

        $guides = Guide::published()
            ->whereNotIn('slug', $excluded)
            ->orderByDesc('updated_at')
            ->get(['title', 'slug', 'excerpt', 'content_html', 'image_path', 'published_at', 'updated_at']);

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<?xml-stylesheet type=\"text/xsl\" href=\"{$xslUrl}\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\" xmlns:video=\"http://www.google.com/schemas/sitemap-video/1.1\">\n";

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

            $loc = htmlspecialchars($base.'/panduan/'.$guide->slug, ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $title = htmlspecialchars((string) $guide->title, ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $desc = htmlspecialchars(substr(trim(strip_tags((string) ($guide->excerpt ?: $guide->title))), 0, 2048), ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $thumb = htmlspecialchars($this->resolveGuideImageUrl($guide, $base), ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $pubDate = ($guide->published_at ?? $guide->updated_at ?? now())->toAtomString();

            $xml .= "  <url>\n    <loc>{$loc}</loc>\n";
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
        $xslUrl = htmlspecialchars($base.'/sitemap.xsl', ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $pubName = htmlspecialchars(trim((string) ($all['seo_news_publication_name'] ?? 'MultiBasa')) ?: 'MultiBasa', ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $pubLang = htmlspecialchars(trim((string) ($all['seo_news_language'] ?? 'id')) ?: 'id', ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $excluded = $this->excludedSlugs($all);

        $guides = Guide::published()
            ->whereNotIn('slug', $excluded)
            ->where('published_at', '>=', now()->subHours(48))
            ->orderByDesc('published_at')
            ->get(['title', 'slug', 'published_at', 'created_at']);

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<?xml-stylesheet type=\"text/xsl\" href=\"{$xslUrl}\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\" xmlns:news=\"http://www.google.com/schemas/sitemap-news/0.9\">\n";

        foreach ($guides as $guide) {
            $loc = htmlspecialchars($base.'/panduan/'.$guide->slug, ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $title = htmlspecialchars((string) $guide->title, ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $pubDate = ($guide->published_at ?? $guide->created_at ?? now())->toAtomString();

            $xml .= "  <url>\n";
            $xml .= "    <loc>{$loc}</loc>\n";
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

    public function rssFeedXml(?array $settings = null): string
    {
        $all = $settings ?? $this->allSettings();
        Guide::ensureBootstrapped();
        $base = $this->canonicalBase($all);
        $title = htmlspecialchars(trim((string) ($all['meta_title'] ?? 'MultiBasa')), ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $desc = htmlspecialchars(trim((string) ($all['meta_description'] ?? 'Panduan dan dokumentasi MultiBasa')), ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $before = trim((string) ($all['seo_rss_before'] ?? ''));
        $after = trim((string) ($all['seo_rss_after'] ?? 'Sumber resmi: '.$base));

        $guides = Guide::published()
            ->orderByDesc('published_at')
            ->limit(25)
            ->get(['title', 'slug', 'excerpt', 'published_at', 'updated_at', 'author_name']);

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<rss version=\"2.0\" xmlns:atom=\"http://www.w3.org/2005/Atom\">\n";
        $xml .= "  <channel>\n";
        $xml .= "    <title>{$title}</title>\n";
        $xml .= '    <link>'.htmlspecialchars($base.'/panduan', ENT_XML1 | ENT_COMPAT, 'UTF-8')."</link>\n";
        $xml .= '    <atom:link href="'.htmlspecialchars($base.'/feed.xml', ENT_XML1 | ENT_COMPAT, 'UTF-8')."\" rel=\"self\" type=\"application/rss+xml\" />\n";
        $xml .= "    <description>{$desc}</description>\n";
        $xml .= "    <language>id-ID</language>\n";

        foreach ($guides as $guide) {
            $link = htmlspecialchars($base.'/panduan/'.$guide->slug, ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $itemTitle = htmlspecialchars((string) $guide->title, ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $bodyParts = array_filter([$before, trim(strip_tags((string) ($guide->excerpt ?? ''))), str_replace('%postlink%', $base.'/panduan/'.$guide->slug, $after)]);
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
            return ['ok' => false, 'http_status' => null, 'message' => 'Kunci IndexNow belum dikonfigurasi atau tidak valid.', 'submitted' => 0];
        }

        $cleanUrls = array_values(array_unique(array_filter(array_map('trim', $urls), static fn (string $u): bool => filter_var($u, FILTER_VALIDATE_URL) !== false)));
        if ($cleanUrls === []) {
            return ['ok' => false, 'http_status' => null, 'message' => 'Tidak ada URL valid untuk dikirim ke IndexNow.', 'submitted' => 0];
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
                ? sprintf('Berhasil mengirim %d URL ke IndexNow (HTTP %d).', count($cleanUrls), $status)
                : sprintf('IndexNow merespons HTTP %d.', $status);
        } catch (\Throwable $e) {
            $message = 'Gagal terhubung ke IndexNow: '.$e->getMessage();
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
        $this->submitIndexNow([$base.'/panduan/'.$guide->slug]);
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
     * @param  array<string, string|null>  $all
     */
    private function renderPageUrlNodes(string $base, array $all): string
    {
        $freq = (string) ($all['seo_sitemap_page_freq'] ?? 'weekly');
        $staticRoutes = [
            ['loc' => $base, 'changefreq' => $freq, 'priority' => '1.0'],
            ['loc' => $base.'/fitur', 'changefreq' => 'monthly', 'priority' => '0.9'],
            ['loc' => $base.'/harga', 'changefreq' => 'monthly', 'priority' => '0.9'],
            ['loc' => $base.'/tentang', 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['loc' => $base.'/panduan', 'changefreq' => $freq, 'priority' => '0.9'],
            ['loc' => $base.'/kontak', 'changefreq' => 'yearly', 'priority' => '0.6'],
        ];

        $xml = '';
        foreach ($staticRoutes as $item) {
            $loc = htmlspecialchars($item['loc'], ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $xml .= "  <url>\n";
            $xml .= "    <loc>{$loc}</loc>\n";
            $xml .= "    <changefreq>{$item['changefreq']}</changefreq>\n";
            $xml .= "    <priority>{$item['priority']}</priority>\n";
            $xml .= "  </url>\n";
        }

        return $xml;
    }

    /**
     * @param  array<string, string|null>  $all
     */
    private function renderGuideUrlNodes(string $base, array $all, bool $includeImages): string
    {
        $freq = (string) ($all['seo_sitemap_guide_freq'] ?? 'monthly');
        $excluded = $this->excludedSlugs($all);

        $guides = Guide::published()
            ->whereNotIn('slug', $excluded)
            ->orderByDesc('updated_at')
            ->get(['title', 'slug', 'image_path', 'updated_at', 'published_at', 'created_at']);

        $xml = '';
        foreach ($guides as $guide) {
            $loc = htmlspecialchars($base.'/panduan/'.$guide->slug, ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $lastmod = ($guide->updated_at ?? $guide->published_at ?? $guide->created_at ?? now())->toAtomString();

            $xml .= "  <url>\n";
            $xml .= "    <loc>{$loc}</loc>\n";
            $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
            $xml .= "    <changefreq>{$freq}</changefreq>\n";
            $xml .= "    <priority>0.8</priority>\n";
            if ($includeImages) {
                $img = htmlspecialchars($this->resolveGuideImageUrl($guide, $base), ENT_XML1 | ENT_COMPAT, 'UTF-8');
                $imgTitle = htmlspecialchars((string) $guide->title, ENT_XML1 | ENT_COMPAT, 'UTF-8');
                $xml .= "    <image:image>\n";
                $xml .= "      <image:loc>{$img}</image:loc>\n";
                $xml .= "      <image:title>{$imgTitle}</image:title>\n";
                $xml .= "    </image:image>\n";
            }
            $xml .= "  </url>\n";
        }

        return $xml;
    }

    /**
     * @param  array<string, string|null>  $all
     */
    private function renderCategoryUrlNodes(string $base, array $all): string
    {
        $categories = GuideCategory::query()->orderBy('sort_order')->get(['slug', 'updated_at']);
        $xml = '';
        foreach ($categories as $cat) {
            $loc = htmlspecialchars($base.'/panduan?category='.$cat->slug, ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $lastmod = ($cat->updated_at ?? now())->toAtomString();
            $xml .= "  <url>\n";
            $xml .= "    <loc>{$loc}</loc>\n";
            $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
            $xml .= "    <changefreq>weekly</changefreq>\n";
            $xml .= "    <priority>0.6</priority>\n";
            $xml .= "  </url>\n";
        }

        return $xml;
    }

    private function resolveGuideImageUrl(Guide $guide, string $base): string
    {
        $path = ltrim((string) ($guide->image_path ?? ''), '/');
        if ($path === '') {
            return $base.'/images/multibasa-logo.png';
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        if (str_starts_with($path, 'media/')) {
            return $base.'/'.$path;
        }
        if (str_starts_with($path, 'images/')) {
            return $base.'/'.$path;
        }

        return $base.'/media/guides/'.basename($path);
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

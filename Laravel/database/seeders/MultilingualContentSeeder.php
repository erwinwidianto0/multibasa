<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Guide;
use App\Models\GuideCategory;
use App\Models\GuideCategoryTranslation;
use App\Models\GuideTranslation;
use App\Models\Plan;
use App\Models\PlanTranslation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class MultilingualContentSeeder extends Seeder
{
    public function run(): void
    {
        if (
            ! Schema::hasTable('guide_category_translations')
            || ! Schema::hasTable('guide_translations')
            || ! Schema::hasTable('plan_translations')
        ) {
            return;
        }

        $this->seedPlans();
        $this->seedGuideCategories();
        $this->seedGuides();
    }

    private function seedPlans(): void
    {
        $translations = [
            'personal' => [
                'name' => 'Personal',
                'tagline' => 'Ideal for a single personal website, company profile, or indie WooCommerce shop.',
                'features' => [
                    '1 Active Production Domain',
                    'Unlimited Target Languages',
                    'Unlimited Word Quota (BYOK)',
                    'WooCommerce HPOS & Elementor Native',
                    'WordPress Core & Plugin .po/.mo/.l10n.php AI',
                    'Clean UTF-8 URL Slugs & Bidirectional Hreflang',
                    '1 Year Official Pro Updates & Support',
                ],
            ],
            'business' => [
                'name' => 'Business',
                'tagline' => 'Built for growing brands, multi-store operations, and creative web studios.',
                'features' => [
                    '5 Active Production Domains',
                    'Unlimited Target Languages',
                    'Unlimited Word Quota (BYOK)',
                    'WooCommerce HPOS & Elementor v3/v4 Atomic',
                    'Full Glossary & Visual String Translation',
                    'Auto XML Sitemap + Canonical & Hreflang',
                    '1 Year Priority Updates & Fast Support',
                ],
            ],
            'agency' => [
                'name' => 'Agency',
                'tagline' => 'Lifetime Unlimited license with Agency White-Label for client delivery.',
                'features' => [
                    'Unlimited Client Domains (∞)',
                    'Lifetime License — One-Time Payment',
                    'Unlimited Target Languages Across Every Site',
                    'Full Agency White-Label Branding Mode',
                    'Priority Pro Updates Forever',
                    'WooCommerce HPOS, Elementor v4 & Core i18n',
                    'Dedicated Agency Technical Support',
                ],
            ],
        ];

        foreach ($translations as $slug => $data) {
            $plan = Plan::query()->where('slug', $slug)->first();
            if (! $plan) {
                continue;
            }

            PlanTranslation::query()->updateOrCreate(
                ['plan_id' => $plan->id, 'locale' => 'en'],
                [
                    'name' => $data['name'],
                    'tagline' => $data['tagline'],
                    'features' => $data['features'],
                ]
            );
        }
    }

    private function seedGuideCategories(): void
    {
        $categories = [
            'memulai' => [
                'name' => 'Getting Started',
                'slug' => 'getting-started',
                'description' => 'Server requirements, WordPress plugin installation, and quick setup in under 5 minutes.',
            ],
            'konfigurasi-ai' => [
                'name' => 'AI Providers & BYOK',
                'slug' => 'ai-providers-byok',
                'description' => 'Configure Gemini, DeepL, OpenAI, OpenRouter, Groq, and self-hosted LibreTranslate with AES-256-GCM encryption.',
            ],
            'seo-url' => [
                'name' => 'International SEO & URLs',
                'slug' => 'international-seo-urls',
                'description' => 'Language subdirectory architecture, clean UTF-8 URL slugs, bidirectional hreflang, and XML sitemaps.',
            ],
            'woocommerce-elementor' => [
                'name' => 'WooCommerce & Elementor',
                'slug' => 'woocommerce-elementor',
                'description' => 'Zero-breakage multilingual workflows for WooCommerce HPOS stores and Elementor v3 & v4 Atomic page builders.',
            ],
            'gettext-tema' => [
                'name' => 'Themes, Plugins & Gettext',
                'slug' => 'themes-plugins-gettext',
                'description' => 'Translate WordPress Core, .po/.mo/.l10n.php catalogs, official language packs, and visual theme strings.',
            ],
        ];

        foreach ($categories as $idSlug => $data) {
            $category = GuideCategory::query()->where('slug', $idSlug)->first();
            if (! $category) {
                continue;
            }

            GuideCategoryTranslation::query()->updateOrCreate(
                ['guide_category_id' => $category->id, 'locale' => 'en'],
                [
                    'name' => $data['name'],
                    'slug' => $data['slug'],
                    'description' => $data['description'],
                ]
            );
        }
    }

    private function seedGuides(): void
    {
        $guides = [
            'quickstart-instalasi' => [
                'title' => 'Install MultiBasa & 5-Minute Multilingual Setup',
                'slug' => 'installation-quickstart',
                'excerpt' => 'Complete step-by-step installation guide from ZIP upload, server compatibility verification, default/target language selection, to publishing clean /en/, /ar/, and /ja/ multilingual URLs.',
                'author_role' => 'Core Plugin Architect',
                'image_alt' => 'MultiBasa WordPress plugin quick installation and setup wizard workflow',
                'meta_title' => 'Install MultiBasa WordPress Plugin in 5 Minutes | MultiBasa Docs',
                'meta_description' => 'Step-by-step guide to installing MultiBasa on WordPress 6.5+, configuring PHP 8.0+ requirements, choosing languages, and generating SEO-ready URLs.',
                'focus_keywords' => 'install multibasa wordpress, wordpress ai translator setup, multilingual setup wizard',
                'content_html' => <<<'HTML'
<h2 id="persyaratan-sistem">System Requirements &amp; Compatibility</h2>
<p>MultiBasa is engineered for modern WordPress stacks with lightweight SQL storage and full PHP 8.0–8.5 compatibility. Before installing, make sure your hosting meets these requirements:</p>
<ul>
  <li><strong>WordPress:</strong> Version 6.5 or newer (verified up to 6.8+)</li>
  <li><strong>PHP:</strong> Version 8.0 – 8.5 with extensions <code>openssl</code>, <code>mbstring</code>, <code>json</code>, and <code>curl</code></li>
  <li><strong>Permalinks:</strong> Custom / Pretty Permalinks active (e.g., <code>/%postname%/</code>) so subdirectory routes like <code>/en/</code> resolve cleanly</li>
  <li><strong>Storage:</strong> Write permissions on <code>wp-content/languages/multibasa/</code> for theme &amp; plugin translation catalogs</li>
</ul>

<h2 id="unggah-aktivasi">Upload Plugin ZIP &amp; Activate</h2>
<ol>
  <li>Download MultiBasa Free from <a href="/en/pricing">the Pricing &amp; Download page</a> or download Pro inside your customer portal after checkout.</li>
  <li>Open WordPress Admin &rarr; <strong>Plugins &rarr; Add New &rarr; Upload Plugin</strong> and choose <code>multibasa.zip</code>.</li>
  <li>Click <strong>Install Now</strong> and <strong>Activate Plugin</strong>.</li>
  <li>Navigate to <strong>MultiBasa</strong> in your sidebar to launch the interactive Setup Wizard.</li>
</ol>

<h2 id="wizard-awal">Complete the Initial Setup Wizard</h2>
<p>Inside the wizard, complete four quick steps:</p>
<ul>
  <li><strong>Site Default Language:</strong> Pick the native language of your existing WordPress content (for example, English or Indonesian).</li>
  <li><strong>Target Languages:</strong> Free Edition unlocks 1 active target language; Pro Edition unlocks unlimited languages including Arabic (RTL), Japanese, Korean, French, and German.</li>
  <li><strong>BYOK AI Provider:</strong> Paste your API key (Gemini 4 Hydrogen offers a generous free tier) and test the connection live. See our <a href="/en/docs/byok-ai-provider-setup">BYOK AI Provider Setup guide</a>.</li>
  <li><strong>Translate &amp; Flush Rewrite Rules:</strong> Launch batch translation or inspect translated pages directly in the frontend switcher.</li>
</ol>
<blockquote>Tip: Whenever you enable or add a new target language, MultiBasa automatically flushes WordPress rewrite rules so <code>/id/</code> or <code>/ja/</code> links work with zero manual steps.</blockquote>
HTML,
            ],

            'byok-konfigurasi-ai' => [
                'title' => 'BYOK AI Configuration: Gemini, DeepL, OpenAI, Groq & LibreTranslate',
                'slug' => 'byok-ai-provider-setup',
                'excerpt' => 'Connect your own API key safely with AES-256-GCM encryption, compare official free tiers across providers, and lock brand terminology with MultiBasa Glossary.',
                'author_role' => 'AI Pipeline Engineer',
                'image_alt' => 'MultiBasa BYOK AI Provider Setup supporting Gemini, DeepL, OpenAI, and Groq',
                'meta_title' => 'BYOK AI Setup: Gemini, DeepL, OpenAI & Groq | MultiBasa Docs',
                'meta_description' => 'Configure Bring Your Own Key AI translation providers in WordPress with AES-256-GCM key encryption, HTML token shielding, and terminology glossary.',
                'focus_keywords' => 'byok ai translation wordpress, gemini interactions api wordpress, deepl wordpress byok',
                'content_html' => <<<'HTML'
<h2 id="konsep-byok">Why BYOK Means Zero Recurring Markup</h2>
<p>Unlike SaaS translation plugins that charge monthly per-word markups and hold your translated database hostage if you cancel, <strong>Bring Your Own Key (BYOK)</strong> lets you connect directly to official AI providers using your own account:</p>
<ul>
  <li><strong>100% Ownership:</strong> Every translated post, WooCommerce product, Elementor page, and <code>.l10n.php</code> catalog stays in your own WordPress database forever.</li>
  <li><strong>AES-256-GCM Encryption at Rest:</strong> MultiBasa encrypts all API keys using your site cryptographic salt (<code>AUTH_KEY</code> + <code>SECURE_AUTH_KEY</code>) and never leaks keys to REST responses, logs, or HTML.</li>
  <li><strong>Zero Token Waste:</strong> Combined with HTML token shielding and translation memory caching, unchanged headings or shortcodes are never re-billed.</li>
</ul>

<h2 id="perbandingan-provider">Supported AI Providers &amp; Recommended Tiers</h2>
<table>
  <thead>
    <tr>
      <th>Provider</th>
      <th>Default Model / Endpoint</th>
      <th>Best Use Case</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><strong>Google Gemini</strong></td>
      <td>Interactions API v1 (<code>gemini-4-hydrogen</code> / <code>3.5-flash-lite</code>)</td>
      <td>Generous free tier, ultra-fast JSON structured output, nuanced tone across 100+ languages</td>
    </tr>
    <tr>
      <td><strong>DeepL API</strong></td>
      <td>Official Free / Pro REST v2</td>
      <td>Precision European &amp; Japanese technical phrasing and official glossaries</td>
    </tr>
    <tr>
      <td><strong>OpenAI</strong></td>
      <td><code>gpt-4.1-mini</code> / <code>gpt-4o-mini</code></td>
      <td>Consistent editorial voice for long-form guides and marketing landing pages</td>
    </tr>
    <tr>
      <td><strong>OpenRouter &amp; Groq</strong></td>
      <td>Llama / Qwen / Open-weights LPU</td>
      <td>Ultra-low-latency bulk translation via Groq LPU or multi-model routing</td>
    </tr>
    <tr>
      <td><strong>LibreTranslate</strong></td>
      <td>Self-Hosted Custom URL</td>
      <td>Air-gapped intranet or maximum GDPR privacy with zero external cloud calls</td>
    </tr>
  </tbody>
</table>

<h2 id="glossary-merek">Protect Brand Names with Glossary Rules</h2>
<p>Before running bulk translations, open <strong>MultiBasa &rarr; Glossary</strong> and register brand terms, SaaS feature names, SKU codes, or custom phrases with rules such as <em>Never Translate</em> or <em>Exact Term Mapping</em>. MultiBasa injects glossary constraints directly into the AI prompt schema.</p>
<p>Ready to optimize search visibility across every translated language? Continue to <a href="/en/docs/international-seo-hreflang-sitemaps">International SEO &amp; Hreflang Sitemaps</a>.</p>
HTML,
            ],

            'seo-hreflang-sitemaps' => [
                'title' => 'International SEO: UTF-8 Slugs, Bidirectional Hreflang & XML Sitemaps',
                'slug' => 'international-seo-hreflang-sitemaps',
                'excerpt' => 'How MultiBasa implements Google Search Central multilingual SEO: clean directory URLs, native UTF-8 Arabic/Japanese/Korean slugs, canonical tags, and per-language XML sitemaps.',
                'author_role' => 'Technical SEO Lead',
                'image_alt' => 'International SEO architecture with hreflang and per-language XML sitemaps',
                'meta_title' => 'WordPress International SEO, Hreflang & XML Sitemaps | MultiBasa',
                'meta_description' => 'Configure Google-compliant subdirectories, bidirectional hreflang tags, x-default, Yoast/Rank Math canonical filters, and multilingual XML sitemaps.',
                'focus_keywords' => 'wordpress hreflang plugin, multilingual xml sitemap wordpress, utf8 url slugs seo',
                'content_html' => <<<'HTML'
<h2 id="arsitektur-url">Subdirectory URL Architecture &amp; Clean UTF-8 Slugs</h2>
<p>Search engines strongly favor distinct URLs per language over fragile query strings or cookie-only swaps. MultiBasa maps every active target language into clean subdirectories—using standard ISO 639-1 / BCP 47 codes such as <code>/en/</code>, <code>/ja/</code>, <code>/ko/</code>, and <code>/ar/</code>.</p>
<p>When <strong>Auto Translate URL Slugs</strong> is active, MultiBasa generates readable native UTF-8 Unicode slugs (such as <code>/ar/مرحبًا-بالعالم/</code> or <code>/ja/ハロー-ワールド/</code>) capped cleanly and encoded once per RFC 3986 without double percent-encoding or WordPress canonical redirect loops.</p>

<h2 id="hreflang-canonical">Bidirectional Hreflang &amp; Self-Referencing Canonicals</h2>
<p>On every indexable page and localized archive, MultiBasa automatically emits:</p>
<ul>
  <li><strong>Self-Referencing <code>&lt;link rel="canonical"&gt;</code>:</strong> Stripped of tracking query noise (<code>utm_*</code>, <code>fbclid</code>, <code>gclid</code>) and synchronized with Yoast SEO, Rank Math, and AIOSEO filters.</li>
  <li><strong>Reciprocal <code>hreflang</code> Cluster + <code>x-default</code>:</strong> Every translated variant explicitly cross-links back to all published sibling languages plus <code>x-default</code> pointing to your primary default root URL.</li>
  <li><strong>Clean Noindex Hygiene:</strong> Internal <code>404</code>, search results, feed URLs, and preview pages omit conflicting hreflang clusters automatically.</li>
</ul>

<h2 id="sitemap-multibahasa">Native Multilingual XML Sitemaps</h2>
<p>MultiBasa integrates directly into WordPress Core's sitemap provider (<code>/wp-sitemap.xml</code>), publishing dedicated per-language child sitemaps such as <code>/wp-sitemap-multibasa-en-1.xml</code> with translated titles/slugs and up-to-date <code>&lt;lastmod&gt;</code> timestamps.</p>
<blockquote>Read our <a href="/en/docs/woocommerce-hpos-multilingual">WooCommerce HPOS Multilingual guide</a> next to see how translated product and shop archives behave automatically.</blockquote>
HTML,
            ],

            'woocommerce-hpos' => [
                'title' => 'Translate WooCommerce Stores: HPOS, Products, Checkout & Emails',
                'slug' => 'woocommerce-hpos-multilingual',
                'excerpt' => 'Complete e-commerce localization covering High-Performance Order Storage (HPOS), variable product attributes, Shop grid routing, Cart/Checkout fragments, and official WC language packs.',
                'author_role' => 'WooCommerce Systems Architect',
                'image_alt' => 'WooCommerce HPOS multilingual product and checkout translation diagram',
                'meta_title' => 'WooCommerce HPOS Multilingual Store Guide | MultiBasa Docs',
                'meta_description' => 'Translate WooCommerce products, variable attributes, Shop archives, Cart, Checkout endpoints, and customer order emails with full HPOS compatibility.',
                'focus_keywords' => 'woocommerce hpos multilingual, translate woocommerce checkout, woocommerce ai translator',
                'content_html' => <<<'HTML'
<h2 id="kompatibilitas-hpos">Built for WooCommerce HPOS from Day One</h2>
<p>MultiBasa declares explicit compatibility with WooCommerce <strong>High-Performance Order Storage (HPOS / <code>custom_order_tables</code>)</strong> on <code>before_woocommerce_init</code>. You get zero deprecation notices, zero legacy <code>wp_postmeta</code> fallbacks, and safe storage of order locale context inside dedicated HPOS order metadata.</p>

<h2 id="produk-toko-endpoint">Products, Shop Archives &amp; Zero-404 Checkout Endpoints</h2>
<p>Out of the box, <code>WooCommerceTranslator</code> handles every critical storefront layer:</p>
<ul>
  <li><strong>Products &amp; Attributes:</strong> Titles, short descriptions, long rich descriptions, variation labels, attribute taxonomies, product categories, and tags.</li>
  <li><strong>Shop Grid Routing:</strong> Even when your Shop page slug is translated (for example <code>/en/shop/</code> or <code>/id/toko/</code>), MultiBasa routes directly to <code>post_type = 'product'</code> preserving pagination and sidebar filters cleanly.</li>
  <li><strong>Checkout &amp; My Account Endpoints:</strong> Translated endpoints such as <code>/orders/</code>, <code>/edit-address/</code>, <code>/edit-account/</code>, <code>/order-received/</code>, and <code>/lost-password/</code> resolve cleanly without 404 errors.</li>
  <li><strong>Instant WooCommerce Core UI Strings:</strong> MultiBasa installs official WordPress.org WooCommerce language packs so "Add to cart", "Subtotal", "Place order", and validation alerts translate immediately without burning AI tokens.</li>
</ul>
<p>Also running Elementor on product or landing templates? See <a href="/en/docs/elementor-zero-style-breakage">Elementor v3 &amp; v4 Atomic Zero-Breakage Architecture</a>.</p>
HTML,
            ],

            'elementor-zero-breakage' => [
                'title' => 'Elementor v3 & v4 Atomic: Zero Style Breakage Translation Architecture',
                'slug' => 'elementor-zero-style-breakage',
                'excerpt' => 'Learn why MultiBasa uses a non-destructive strings_map tree overlay for Elementor Free & Pro v3 widgets and v4 Atomic elements without corrupting JSON layout CSS.',
                'author_role' => 'Page Builder Integration Lead',
                'image_alt' => 'Elementor v3 and v4 Atomic non-destructive translation architecture',
                'meta_title' => 'Translate Elementor v3 & v4 Atomic Without Layout Breakage | MultiBasa',
                'meta_description' => 'Discover how MultiBasa translates Elementor Classic v3 widgets and v4 Atomic props non-destructively while keeping CSS, responsive grids, and styling intact.',
                'focus_keywords' => 'translate elementor without breaking layout, elementor v4 atomic translation, multibasa elementor widget',
                'content_html' => <<<'HTML'
<h2 id="masalah-kloning-elementor">Why Naive Elementor Duplication Breaks Layouts</h2>
<p>Many legacy translation plugins clone an entire <code>_elementor_data</code> JSON blob per language or hook raw post meta prematurely—causing stale regenerated CSS caches, mismatched container IDs, lost mobile breakpoints, or corrupted Elementor v4 Atomic prop structures.</p>

<h2 id="arsitektur-strings-map">Non-Destructive <code>strings_map</code> Tree Overlay</h2>
<p>MultiBasa takes a surgical, read-only-layout approach:</p>
<ol>
  <li><strong>Exact Path Extraction:</strong> Only human-readable text leaves are extracted into <code>wp_mlbs_translations</code> as a compact <code>strings_map</code> (<code>{ dot_path =&gt; translated_text }</code>), supporting BOTH Classic v3 settings and Elementor v4 Atomic typed props (<code>$$type: "string"|"html"|"html-v2"|"html-v3"|"escaped-html"</code>).</li>
  <li><strong>Strict CSS &amp; Prop Isolation:</strong> Keys such as <code>styles</code>, <code>classes</code>, <code>variants</code>, <code>custom_css</code>, breakpoints, URLs, and widget IDs are <em>never</em> modified or duplicated.</li>
  <li><strong>Render-Time Injection + Element Cache Bypass:</strong> Translated leaves overlay cleanly via <code>elementor/frontend/builder_content_data</code> while bypassing Elementor's single-language static element cache strictly on secondary languages in memory.</li>
</ol>

<h2 id="widget-switcher-native">Native MultiBasa Elementor Switcher Widget</h2>
<p>MultiBasa also registers an official <strong>MultiBasa</strong> widget inside the Elementor widget drawer (compatible with both Elementor Free and Pro Headers), giving you typography, padding, pill radius, dropdown style, and flag toggle controls directly in the Elementor visual editor.</p>
<p>Want to translate theme strings outside page content? Read <a href="/en/docs/gettext-themes-plugins-l10n">Themes, Plugins &amp; Gettext Compilation</a>.</p>
HTML,
            ],

            'gettext-theme-plugin' => [
                'title' => 'Translate WordPress Core, Themes & Plugins (.po/.mo/.l10n.php)',
                'slug' => 'gettext-themes-plugins-l10n',
                'excerpt' => 'Scan any theme or plugin—even without a .pot file—download official WordPress.org language packs in 1 click, and compile lightning-fast WP 6.5+ .l10n.php catalogs.',
                'author_role' => 'i18n & Gettext Engineer',
                'image_alt' => 'WordPress Core, theme, and plugin .po/.mo/.l10n.php translation workflow',
                'meta_title' => 'Translate WordPress Themes & Plugins (.po/.mo/.l10n.php) | MultiBasa',
                'meta_description' => 'Extract strings from WordPress themes and plugins with pure PHP tokenizer, install official WP.org packs, and compile high-speed .l10n.php catalogs.',
                'focus_keywords' => 'translate wordpress theme without pot, wordpress l10n.php compiler, multibasa gettext translator',
                'content_html' => <<<'HTML'
<h2 id="scanner-tanpa-pot">Built-In Pure-PHP String Scanner (No .POT Required)</h2>
<p>Many custom agency themes or lightweight plugins ship without a <code>.pot</code> file. MultiBasa inspects 100% of installed themes, plugins, MU-plugins, and WordPress Core using a safe pure-PHP <code>token_get_all()</code> + <code>block.json</code> + <code>theme.json</code> scanner—without shell commands or WP-CLI binaries.</p>

<h2 id="pack-resmi-compiler">Official Language Packs &amp; Dual .MO + .l10n.php Compiler</h2>
<ul>
  <li><strong>1-Click Core &amp; Plugin Language Packs:</strong> Fetch verified community translations directly from WordPress.org for WooCommerce, Elementor, Yoast, Astra, Blocksy, and Core dates/weekdays.</li>
  <li><strong>MultiBasa Override Layer:</strong> Every edit you make compiles into BOTH binary <code>.mo</code> and WordPress 6.5+ OPCache-friendly <code>.l10n.php</code> inside <code>wp-content/languages/multibasa/</code>, surviving theme/plugin updates untouched.</li>
  <li><strong>Visual String Catch-All:</strong> Hardcoded footer labels, menu buttons, and block navigation links can also be captured safely with SVG/script/style-shielded replacement.</li>
</ul>
<p>Next, learn how MultiBasa achieves sub-10ms overhead in <a href="/en/docs/performance-token-shielding-cache">Performance &amp; Token Shielding Architecture</a>.</p>
HTML,
            ],

            'performance-token-shielding' => [
                'title' => 'Performance, HTML Token Shielding & Translation Memory Cache',
                'slug' => 'performance-token-shielding-cache',
                'excerpt' => 'How MultiBasa prevents broken Gutenberg blocks, preserves inline scripts and SVGs, avoids DOM parser layout bugs, and serves secondary languages at full native speed.',
                'author_role' => 'Performance & Caching Lead',
                'image_alt' => 'HTML token shielding and PHP OPcache translation architecture',
                'meta_title' => 'WordPress Multilingual Performance & HTML Token Shielding | MultiBasa',
                'meta_description' => 'See how MultiBasa shields Gutenberg blocks, HTML attributes, and inline SVGs before AI translation and leverages OPcache-ready .l10n.php caching.',
                'focus_keywords' => 'wordpress translation performance, html token shielding ai, multibasa caching',
                'content_html' => <<<'HTML'
<h2 id="proteksi-token-html">HTML &amp; Shortcode Token Shielding Before AI Calls</h2>
<p>Sending raw Gutenberg block comments (<code>&lt;!-- wp:paragraph --&gt;</code>), inline SVGs, CSS classes, or shortcodes directly into an LLM risks corrupting markup or burning API quota on non-translatable syntax.</p>
<p>MultiBasa's <code>HtmlTokenizer</code> strips and shields every tag, structural comment, <code>&lt;code&gt;</code> block, and shortcode token into compact numbered placeholders before dispatching to your AI provider—then deterministically re-hydrates your exact markup structure once the translation returns.</p>

<h2 id="tanpa-dom-mangling">Lossless String Replacement Without HTML4 DOM Mangling</h2>
<p>When applying visual UI overrides across full pages, MultiBasa intentionally avoids legacy libxml <code>DOMDocument::loadHTML()</code> re-serialization—which corrupts HTML5 void elements, breaks SVG camelCase attributes (<code>viewBox</code>, <code>clipPath</code>), and reorders late theme stylesheets (such as Blocksy <code>ct-entries-styles</code>). Instead, a single non-overlapping scanner shields protected regions and replaces visible text deterministically.</p>

<h2 id="lapisan-cache-database">Indexed SQL Cache + .l10n.php OPcache</h2>
<ul>
  <li>Translated fields are cached per <code>(object_id, object_type, field_key, target_locale)</code> with composite indexes and source-hash invalidation.</li>
  <li>If an AI response echoes untranslated source text verbatim or the source post changes, MultiBasa automatically flags or refreshes only the affected delta.</li>
  <li>Combined with Redis/Memcached or LiteSpeed Cache page rules segmented by language URL (<code>/en/</code>, <code>/ja/</code>, <code>/ar/</code>), multilingual TTFB remains indistinguishable from single-language WordPress.</li>
</ul>
<p>Have a question about custom enterprise deployments? Reach out anytime via our <a href="/en/contact">Contact &amp; Support page</a>.</p>
HTML,
            ],
        ];

        foreach ($guides as $idSlug => $data) {
            $guide = Guide::query()->where('slug', $idSlug)->first();
            if (! $guide) {
                continue;
            }

            GuideTranslation::query()->updateOrCreate(
                ['guide_id' => $guide->id, 'locale' => 'en'],
                [
                    'title' => $data['title'],
                    'slug' => $data['slug'],
                    'excerpt' => $data['excerpt'],
                    'content_html' => $data['content_html'],
                    'author_role' => $data['author_role'],
                    'image_alt' => $data['image_alt'],
                    'meta_title' => $data['meta_title'],
                    'meta_description' => $data['meta_description'],
                    'focus_keywords' => $data['focus_keywords'],
                    'og_title' => $data['meta_title'],
                    'og_description' => $data['meta_description'],
                ]
            );
        }
    }
}

=== MultiBasa – AI Multilingual & Translator ===
Contributors: multibasa
Tags: multilingual, translate, translation, ai-translation, automatic-translation
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.1.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Translate your WordPress site into unlimited languages with your own AI key. Live visual editor, multilingual SEO, WooCommerce, and Elementor ready.

== Description ==

MultiBasa is a WordPress **AI translator and multilingual plugin** that lets you translate your website into **unlimited target languages** using your own API key (BYOK) — with zero per-word SaaS markups, no license locks, and all core multilingual features unlocked in the free plugin.

Built for speed, clean URLs, and 100% hosting-owned data, MultiBasa translates posts, Gutenberg blocks, WooCommerce HPOS stores, Elementor v3/v4 Atomic layouts, dynamic AJAX fragments, and theme/plugin `.po`/`.mo` catalogs while keeping every translation strictly inside your own WordPress database.

**Key Features (100% Free Core):**

* **Unlimited Languages (102 Locales) & 6 RTL Scripts:** Enable unlimited target languages across 102 built-in languages and regional locales with automatic Right-to-Left (`dir="rtl"`) styling for 6 RTL scripts (Arabic, Hebrew, Persian, Urdu, Pashto, and Dhivehi) plus localized language display names.
* **1-Click On-Demand AI Translation (BYOK), Failover & Smart Cache:** Connect **Google Gemini**, **DeepL Free (`:fx`) / Pro**, **OpenAI**, **OpenRouter**, **Groq**, or **self-hosted/managed LibreTranslate** with custom model IDs, automatic **backup failover provider** switching, **6 Brand Voice presets**, custom AI instructions, SHA-256 source-hash caching (zero duplicate token spend), 30-day API logs, and **AES-256-GCM** encrypted key storage.
* **Complete WordPress Content Coverage:** Translate Posts, Pages, Custom Post Types (CPTs), Gutenberg blocks, Navigation Menus, Widgets, Categories/Tags & custom taxonomies, Media attachments (Alt, Title, Caption & localized images), Site Title & Tagline, approved Comments, Author Biographies, and CPT Archives.
* **Multiple Workspaces & Editor Integration:** Configure easily via the **Setup Wizard**, translate right inside the **Gutenberg Editor Sidebar** or **Posts/Pages/Products list quick modal**, edit side-by-side with `is_manual` human edit locks, and manage Visual Strings or Menus & Media in the WordPress Admin SPA.
* **WooCommerce Multilingual, Multi-Currency & Manual Per-Language Pricing (HPOS Compatible):** Official High-Performance Order Storage (HPOS) compatibility for products, variations, attributes, categories/tags, Shop archive routing, Cart, Checkout, My Account endpoints, and localized customer order emails. Optionally map a WooCommerce currency per target language (for example `IDR` on Indonesian and `USD` on English), enter manual **Regular Price & Sale Price per language** on both Simple products and individual Variations right inside Product Data, sync Cart, Mini-Cart, Checkout, and saved Order currency (`HPOS wc_orders`), filter available payment gateways per checkout currency (such as local gateways for `IDR` and global gateways for `USD`), and keep unpriced products safely on your base store price and currency with zero external exchange-rate API calls.
* **Elementor v3 & v4 Atomic Integration:** Non-destructive render-time text overlay for Classic, Pro, and v4 Atomic widgets keeping CSS and layouts 100% intact, plus a dedicated **Elementor Language Switcher Widget**.
* **Live Visual Page Translator, Zero-Silent-Miss Coverage & Dynamic AJAX DOM:** Hover and click any frontend text, link, image, CSS background, open Shadow DOM widget, same-origin iframe, split-letter animated heading, configurable `aria-*`/`data-*` tooltip attribute, or shared header/footer element to edit manually or translate via 1-click AI (with Parent/Child/Prev/Next element navigation, Alt/Option+click precision picker, hidden mobile-menu/popup toggles, and a 100% local browser **Coverage** tab that explains every excluded or inaccessible element without external telemetry), paired with a lightweight **Dynamic DOM** observer that translates AJAX popups, Shadow DOM, same-origin iframes, and dynamic UI mutations in real time from cached visual translations.
* **Popular Theme & Plugin Compatibility Profiles + `wpml-config.xml` Option Translator:** Ships 20 bundled, E2E-verified compatibility profiles for popular WordPress block/classic themes, Elementor, WooCommerce, forms, popups, cookie banners, sliders, and SEO plugins (handling header/footer regions, mobile menu toggles, price/counter exclusions, and slider clone deduplication), reads safe `wpml-config.xml` files shipped by active themes and plugins for `custom-fields` (`action="translate"`) and `admin-texts`, and provides an administrator-only **Content translations → Theme & Plugin Options** workspace (plus one-click Live Editor theme-option banners) protected by a `pre_update_option_*` guard so frontend writes never overwrite canonical WordPress options.
* **Theme, Plugin & WordPress Core `.po`/`.mo`/`.json` Editor:** Scan, edit, and compile sanitized `.po`, `.mo`, and Jed `.json` catalogs in verified fail-closed `uploads/multibasa/languages/` storage, install official WordPress.org Core language packs in 1 click, and translate missing UI strings with AI on demand.
* **Flexible Routing, Hreflang, Canonical & Multilingual Search:** Choose subdirectory (`/en/`, `/ja/`, `/ar/`) or query (`?lang=en`) URLs with optional default-language prefixing, automatic `<link rel="alternate" hreflang="...">` + `x-default`, self-referencing canonicals, OpenGraph `og:locale`, cache compatibility, and multilingual frontend search.
* **Multilingual SEO Meta & XML Sitemaps (Compatible with Yoast SEO, Rank Math, AIOSEO, SEOPress & Core Fallback):** Translate SEO titles, meta descriptions, focus keywords, OpenGraph (Facebook), and Twitter metadata with template variable shielding, automatic SERP length limits (`65` / `160` chars), localized canonicals & `og:locale`, dedicated **SEO & Meta** workspace in **Content translations**, inline SEO editing in the Live Visual Editor & Side-by-Side Editor, **JSON/CSV/XLIFF** SEO import/export, and native per-language XML Sitemaps across **WordPress Core**, **Yoast SEO**, **Rank Math**, **AIOSEO**, and **SEOPress** (`multibasa-{lang}-sitemap.xml`) complete with localized homepages, translated posts/CPTs, public taxonomies, `noindex` filtering, and bidirectional `<xhtml:link rel="alternate" hreflang="..."/>` + `x-default`.
* **Translated UTF-8 URL Slugs & Dedicated `Slug URL` Manager:** Generate and edit clean native Unicode URL slugs (Latin, Arabic, Japanese, Korean, Chinese, Cyrillic — zero raw `%xx` encoding) across posts, pages, products, and CPTs via the **Slug URL** tab in **Content translations**, Side-by-Side Editor, Post List modal, or Live Visual Editor — complete with 404-safe resolution, collision (`-{post_id}`) protection, legacy slug backfill, and any-locale lookup fallback.
* **Interactive Browser Translate All & Per-Type Bulk Actions:** Run on-demand full-site translations straight from your browser via **"Translate all"** in **Content translations** (with selectable scopes: `Content & Products`, `URL Slugs`, `SEO & Meta`, `Menus & Media`, `Terms & Site`), or click **"Translate all {type}"** directly in the **Content & CPTs** toolbar to translate every matching post, page, product, CPT, taxonomy, comment, author bio, or archive across all pages — complete with single/all-language selection, manual-lock and exclusion preservation, live progress bar, Stop control, and automatic 3-error provider circuit breaker.
* **HTML, Gutenberg & Shortcode Shield + Glossary (CSV):** Protects Gutenberg block comments, shortcodes, URLs, `printf` placeholders (`%s`, `%1$d`), HTML tags, and locked brand terminology via your **Glossary** (including CSV export/import).
* **Granular Exclusions & Conditional Visibility:** Exclude URL paths, CSS selectors (`.notranslate`, `[data-no-translation]`), or specific posts/products, and show or hide content per language with **Gutenberg Conditional Block Visibility**, **WP Nav Menu Per-Language Visibility**, and `[mlbs_lang]` shortcodes.
* **Zero-Bloat Switcher (`< 5 KB`), 10×10 Styles & Auto-Detect Banner:** Embed via Gutenberg block (`multibasa/language-switcher`), Elementor widget, WP Menu integration, `[mlbs_switcher]` shortcode, or floating pill with **10 switcher layouts**, **10 color themes**, bundled local SVG flags (zero jQuery, zero external CDNs), and an optional browser-language **Auto-Detect Banner**.
* **Team Roles (RBAC), Export/Import, WP-CLI, Site Health & GDPR:** Delegate via `MultiBasa Translator` and configurable WP roles while isolating API keys, export/import **JSON, CSV, and XLIFF 1.2** catalogs + JSON settings, selectively purge cache per locale, run `wp multibasa` WP-CLI commands, inspect **Tools → Site Health**, support **Multisite** + WordPress **GDPR Privacy** tools, switch Admin UI (`auto` / `en_US` / `id_ID`), and opt into clean uninstall.

**Optional Companion Add-on (MultiBasa Pro):**
MultiBasa does not lock free features behind paywalls or language caps. All SEO metadata, XML sitemaps, translated UTF-8 URL slugs, and interactive browser Translate All tools are included free. For server-side background automation and agency operations, those workflow add-ons are offered separately in an independent companion plugin (**MultiBasa Pro**, distributed outside WordPress.org at `https://multibasa.com/`):

* **Async Background Bulk Queue (`Action Scheduler` & `WP-Cron`):** Server-side background job queues with admin heartbeat, HTTP `429`/`503` exponential backoff & cooldowns, Pause/Resume/Retry/Cancel, **Post-List Bulk Add-on**, and async background Gettext AI queues.
* **Automatic Background Translation on Publish & Update:** Automatically trigger background translation whenever posts, pages, products, or selected CPTs are published or updated, plus Live Visual Editor full-page 1-click Auto-Translate queued per page.
* **Cookieless Local & Realtime Visitor Analytics:** Zero-cookie, zero-raw-IP tracking (daily rotating HMAC-SHA256 hash) with 5-minute active realtime visitors, per-minute trends, language switch flow attribution, device/browser summaries, admin exclusion, DNT/GPC support, configurable retention (`30`/`90`/`180` days), CSV export, and WordPress GDPR Privacy hooks.
* **Agency White-Label & Signed Pro Updates:** Customize plugin name, WP Admin menu label, and author attribution on client websites, paired with signed WordPress plugin updates and domain slot management (incl. free local/staging) via `https://multibasa.com/`.

== Compatibility ==

MultiBasa bundles 20 lightweight, local PHP compatibility profiles (zero remote downloads or external rule servers) verified end-to-end against real WordPress renders:

* **Block & Classic Themes:** WordPress Core Block Themes (`Twenty Twenty-Five` 1.5, `Twenty Twenty-Four` 1.6, `Twenty Twenty-Three` 1.7), `Astra` (4.14.3), `Blocksy` (2.1.64), `Hello Elementor` (3.5.2), `Kadence` (1.6.0.2), `GeneratePress` (3.6.1), `OceanWP` (4.2.9), and `Neve` (4.2.20).
* **Builders & eCommerce:** `Elementor` (4.4.3) and `WooCommerce` (11.3.1, Classic & Blocks, HPOS compatible).
* **Forms, Popups, Cookie Banners, Sliders & SEO:** `Contact Form 7` (6.2.6), `WPForms Lite` (2.0.5.3), `Fluent Forms` (6.2.18), `Popup Maker` (1.25.0), `CookieYes` (`cookie-law-info` 3.6.0), `Smart Slider 3` (3.5.1.43), generic `Swiper`/`Slick`/`Owl` slider clone deduplication, `Yoast SEO` (29.0), `Rank Math` (1.0.284), and `All in One SEO` (5.0.6.2).
* **Language Configuration (`wpml-config.xml`):** MultiBasa safely reads `wpml-config.xml` files shipped by active themes and plugins (strictly local, XXE-hardened, not affiliated with WPML) to support `<custom-field action="translate">` post meta keys and `<admin-texts>` theme/plugin options. Other `wpml-config.xml` sections (`shortcodes`, `gutenberg-blocks`, `custom-term-fields`, `elementor-widgets`) are not parsed by this reader; `copy` and `ignore` actions are respected without modifying values.

== Data Storage & File Protection ==

MultiBasa keeps sensitive data separate from disk catalogs:

* **WordPress Database (`wp_options` & `wp_mlbs_*` tables):** All plugin settings, encrypted BYOK API keys (`AES-256-GCM`), glossaries, and post/page/WooCommerce/Elementor/visual translations remain strictly inside your WordPress database.
* **Catalog Storage Location:** Compiled Gettext translation catalogs for themes, plugins, and WordPress Core are stored strictly inside `wp_upload_dir()['basedir'] . '/multibasa/languages/'` (typically `wp-content/uploads/multibasa/languages/`, automatically honoring custom `UPLOADS`, outside-document-root setups, and Multisite site upload folders). System temporary directories (`sys_get_temp_dir()`) are never used as permanent storage.
* **Permitted File Types & Non-Public Purpose:** Only `.po`, binary `.mo`, and Jed `.json` localization catalogs are stored in this directory so WordPress can load translated UI labels via `load_translation_file` / `load_textdomain_mofile`. Executable `.php` or `.l10n.php` files are never generated. These catalogs are internal localization files, not intended for public download.
* **Server Access Protection & Fail-Closed Enforcement:** MultiBasa writes and verifies `.htaccess` (Apache / LiteSpeed), `web.config` (IIS), `index.php`, and `index.html` inside both `uploads/multibasa/` and `uploads/multibasa/languages/`, and enforces a strict **fail-closed** policy: catalog writes and migrations are permitted **only** when the resolved storage directory is proven outside the web document root **or** a live direct HTTP probe confirms access denial (HTTP `401`/`403`/`404`/`410`). Marker files or server header heuristics alone never qualify as verified protection, and unverified/exposed/probe-error states halt catalog writing and migration while displaying remediation instructions in **MultiBasa → Theme & Plugin** and **Tools → Site Health**. **Nginx ignores `.htaccess`**, so Nginx deployments storing `uploads/` inside the public web root must configure the explicit `location ~*` deny rule (or move `UPLOADS` outside the web document root) and pass HTTP probe verification before catalogs can be written.
* **Legacy Migration (`wp-content/uploads/multibasa-languages/`):** Installations upgrading from earlier builds that stored catalogs in `wp-content/uploads/multibasa-languages/` first apply deny markers and verify whether the legacy directory exists and is HTTP-protected. If the legacy directory does not exist, checks mark it as not needed; if it exists and is proven protected (or via explicit administrator migration to verified protected storage), valid `.po`, `.mo`, and `.json` files are copied to `wp-content/uploads/multibasa/languages/` after reading back and verifying file size, SHA-256 checksum, and catalog validity. If the legacy directory remains HTTP-exposed or unverified, MultiBasa never marks it safe and alerts administrators with server deny instructions and a one-click migration option. Original files in the legacy directory are never deleted automatically, migration status is recorded (`mlbs_storage_migration_state`), failures alert administrators in the WP Dashboard / Site Health, and migration can be safely re-run on demand without overwriting newer edits.
* **Uninstall Cleanup:** By default, MultiBasa preserves your database translations and catalogs when uninstalled. Enabling **MultiBasa → Switcher & Settings → Purge & Backup → Delete data on uninstall** removes MultiBasa database tables, plugin options/transients, and the `uploads/multibasa/` catalog tree safely (ignoring symlinks and never deleting unrelated upload directories or preserved legacy backups).

== Third-Party Services ==

This plugin connects to external AI translation APIs **only** when explicitly triggered by an administrator or authorized translator using the site's configured API key (BYOK):

* **Google Gemini API** — Used to translate selected text segments when Google Gemini is chosen as provider. Terms: https://ai.google.dev/gemini-api/terms | Privacy: https://policies.google.com/privacy
* **DeepL API** — Used to translate selected text segments when DeepL is chosen. Terms: https://www.deepl.com/en/pro-license | Privacy: https://www.deepl.com/en/privacy
* **OpenAI API** — Used to translate selected text segments when OpenAI is chosen. Terms: https://openai.com/policies/terms-of-use | Privacy: https://openai.com/policies/privacy-policy
* **OpenRouter / Groq (Optional OpenAI-Compatible Endpoints)** — Only contacted if the administrator explicitly enters an OpenRouter or Groq base URL and API key. OpenRouter Terms: https://openrouter.ai/terms & Privacy: https://openrouter.ai/privacy | Groq Terms: https://groq.com/terms-of-use/ & Privacy: https://groq.com/privacy-policy/
* **LibreTranslate (Optional Self-Hosted or Managed Portal)** — Connects strictly to the LibreTranslate URL configured by the site administrator (no default external server is contacted). If the administrator configures the managed LibreTranslate service (https://libretranslate.com/ / https://portal.libretranslate.com/), see its Privacy Policy: https://portal.libretranslate.com/privacy.html. For self-hosted installations, the administrator is responsible for their endpoint operator's terms and privacy policy.
* **WordPress.org Translations API (`api.wordpress.org` & `downloads.wordpress.org`)** — Contacted only when an administrator clicks "Install Official WordPress Language Packs" in **MultiBasa → Theme & Plugins** to query available official Core/Plugin/Theme localization packages and download `.po`/`.mo` files from https://downloads.wordpress.org/. Privacy: https://wordpress.org/about/privacy/
* **Optional Diagnostic Telemetry (`multibasa.com`)** — Disabled by default (strictly opt-in via Setup Wizard or **MultiBasa → Switcher & Settings → Team, Privacy & System**). Only when explicitly enabled by the site administrator does the plugin send non-sensitive technical metadata (`site_hash`, site domain, plugin version, WordPress/PHP version, active default locale, target language count, and active AI provider name) via POST to `/api/v1/telemetry/ping` on https://multibasa.com/. Zero API keys, emails, personal data, or website content are ever sent. Disabling opt-in stops all pings and permanently deletes the record via `/api/v1/telemetry/opt-out`. Terms: https://multibasa.com/terms | Privacy: https://multibasa.com/privacy

No website content is sent to MultiBasa servers. All translations remain strictly inside your WordPress database.

== Installation ==

= 1. Install and Activate =

1. In your WordPress dashboard, go to **Plugins → Add Plugin**, search for **MultiBasa**, and click **Install Now** (or upload the `multibasa` folder to `/wp-content/plugins/`).
2. Click **Activate** to enable the plugin.

= 2. Run the 4-Step Quick Setup Wizard =

Open **MultiBasa → Setup Wizard** in WP Admin to finish initial configuration in under two minutes:

1. **Step 1 — Languages & URLs (See Screenshot 8):** Choose your site's primary (source) language, pick as many target languages as you need from 102 built-in locales (RTL languages such as Arabic, Hebrew, Persian, and Urdu enable `dir="rtl"` automatically), and choose either **Subdirectory** (`/en/`, `/ja/`, `/ar/`) or **Query Parameter** (`?lang=en`) URLs.
2. **Step 2 — AI Provider (See Screenshot 9):** Select your preferred AI provider (**Google Gemini**, **DeepL Free/Pro**, **OpenAI / OpenRouter / Groq**, or **self-hosted LibreTranslate**), follow the built-in official guide link to create your API key, paste the key (stored encrypted with AES-256-GCM in your database), choose a model and Brand Voice preset, and click **Save & Test Connection**.
3. **Step 3 — Switcher & Privacy (See Screenshot 10):** Preview and select from **10 language switcher layouts** and **10 color themes** with bundled local SVG flags, choose your floating switcher placement and optional browser-language suggestion banner, and review optional diagnostic telemetry (disabled by default).
4. **Step 4 — Finish & Activate (See Screenshot 11):** Review your summary (primary language, target languages, AI provider, and URL format) and click **Save & Activate MultiBasa** to apply settings and flush WordPress rewrite rules automatically.

= 3. Start Translating Your Site =

* **Translate in Bulk from Your Browser (See Screenshot 4):** Open **MultiBasa → Content Translations** and click **Translate all** (or **Translate all {type}** inside **Content & CPTs**) to translate posts, pages, WooCommerce products, URL slugs, SEO metadata, menus, media, and taxonomies with a live progress bar.
* **Edit Side-by-Side or Visually (See Screenshots 5 & 6):** Click **Manual Edit** on any item for side-by-side editing with automatic `is_manual` edit locks, or click **Open Live Visual Page Editor** to hover and click any visible text, link, image, header, or footer element directly on your live site.
* **Place Your Switcher:** Use the floating switcher from Step 3, add the **MultiBasa Language Switcher** Gutenberg block or Elementor widget, insert `[mlbs_switcher]`, or attach it to a WordPress Navigation Menu under **MultiBasa → Switcher & Settings**.

= 4. Optional: Nginx Storage Rule for `.po`/`.mo` Editing =

*(Optional — Nginx servers only)* If you use **MultiBasa → Theme & Plugins** to compile `.po`/`.mo` catalogs on an **Nginx** server where `uploads/` is inside the public web root, open **MultiBasa → Theme & Plugins** (or **Tools → Site Health**) and copy the generated Nginx `location` deny rule into your server block, or relocate WordPress `UPLOADS` outside the web document root. Apache/LiteSpeed and IIS protection files are written automatically.

For additional walkthroughs and provider key guides, see https://multibasa.com/guides.

== Frequently Asked Questions ==

= How many languages can I add for free? =
Unlimited. MultiBasa supports 102 built-in locales with unlimited active target languages and never gates built-in features behind license keys or word quotas.

= Do I need MultiBasa Pro to use WooCommerce, SEO, URL Slugs, Elementor, Gettext, Dynamic DOM, or Live Visual Translation? =
No. All core features — including unlimited target languages, SEO meta translation (Yoast SEO, Rank Math, AIOSEO, SEOPress, and Core fallback), multilingual XML sitemaps, translated UTF-8 URL slugs (`Slug URL` tab), interactive browser **Translate All**, WooCommerce HPOS with manual per-language pricing, multi-currency & gateway filtering, Elementor v3/v4 Atomic, Dynamic DOM AJAX translation from cached visual strings, Theme/Plugin/Core `.po`/`.mo` editing, Live Visual Editor, 10 switcher layouts × 10 themes, Gutenberg & WP Menu visibility controls, XLIFF 1.2 export/import, WP-CLI, and BYOK AI failover — are 100% included in the free plugin. The optional **MultiBasa Pro** plugin is a separate standalone companion add-on distributed outside WordPress.org focused on server-side background automation and agency tools: async Action Scheduler / WP-Cron background bulk queues, automatic background translation on publish & update (plus Live Editor full-page Auto-Translate), cookieless local & realtime analytics, and Agency White-Label.

= Which AI providers and failover options are supported? =
MultiBasa supports Bring-Your-Own-Key (BYOK) connections for Google Gemini, DeepL (both DeepL Free `:fx` 500,000 chars/month and Pro), OpenAI, OpenRouter, Groq, and self-hosted or managed LibreTranslate endpoints — including custom model IDs, Brand Voice presets, and automatic backup failover provider switching.

= Does MultiBasa work with WooCommerce HPOS, Elementor, and WordPress caching plugins? =
Yes. MultiBasa declares native WooCommerce High-Performance Order Storage (HPOS) compatibility, lets you assign currencies per language and enter manual Regular/Sale prices on Simple and Variable products with synchronized Cart/Checkout/Order currencies, translates Elementor Classic/Pro/v4 widgets non-destructively, handles dynamic AJAX DOM updates (cart fragments/popups) in real time from cached translations, and serves clean subdirectory (`/en/`, `/ja/`, `/ar/`) or query URLs compatible with standard WordPress page caching.

= Do I need to pay per translated word? =
No. MultiBasa uses Bring-Your-Own-Key (BYOK), connecting directly to your chosen provider with SHA-256 source-hash caching and zero per-word SaaS markups.

= Where are compiled `.po`/`.mo`/`.json` translation catalogs stored and protected? =
Catalogs are stored inside `wp-content/uploads/multibasa/languages/` (using `wp_upload_dir()`). MultiBasa writes `.htaccess` (Apache/LiteSpeed), `web.config` (IIS), `index.php`, and `index.html` on both `uploads/multibasa/` and `uploads/multibasa/languages/` (plus existing legacy `uploads/multibasa-languages/` folders), and enforces strict fail-closed verification: catalog writing and automatic legacy migration only proceed when directories are proven outside the web document root or direct HTTP probing confirms access denial. On Nginx servers `.htaccess` is ignored, so server-level Nginx deny rules (or moving `UPLOADS` outside the document root) and passing verification are required before catalogs can be written. When existing `wp-content/uploads/multibasa-languages/` files are migrated into verified protected storage, copies are SHA-256 + format verified without deleting the legacy backup directory, while alerting administrators if the legacy path remains publicly exposed.

= Will my translations stay intact if I edit them manually? =
Yes. Any manual change saved from the Side-by-Side Editor or Live Visual Editor sets an `is_manual` lock so automated translation runs never overwrite your human edits.

= Can I set manual WooCommerce prices and currencies per language (such as IDR & USD)? =
Yes, 100% free with unlimited languages, currencies, and products. Map each target language to a WooCommerce currency under **MultiBasa → Switcher & Settings → Integrations & WooCommerce** (and optionally choose allowed payment gateways per currency), then enter manual **Regular Price** and **Sale Price** values directly below standard prices on Simple and Variable products. Products left blank for a language safely remain in your base store price and currency without calling any external exchange-rate APIs, while Cart, Checkout, Mini-Cart fragments, and WooCommerce Orders synchronize cleanly to the active currency (and `?wc-api=` webhooks remain protected).

= Are there any elements the Live Visual Editor cannot translate directly? =
Yes — browser security and CSS boundaries apply to every client-side visual editor, and MultiBasa's local **Coverage** tab inside the Live Visual Editor surfaces them transparently without sending any data externally: cross-origin `<iframe>` embeds (third-party domains), `<canvas>` drawings, CSS `::before`/`::after` pseudo-element text, closed Shadow DOM trees, and rapidly changing numeric text (for dynamic numeric strings such as counters or "Showing 1-10 of 25", use **MultiBasa → Theme & Plugins** gettext translation).

= Does MultiBasa remove my data on uninstall? =
By default, your translation tables and language catalogs are kept safe on uninstall. If you opt in via **MultiBasa → Switcher & Settings → Purge & Backup → Delete data on uninstall**, MultiBasa removes its database tables, plugin options/transients, and the `wp-content/uploads/multibasa/` catalog folder (while never deleting symlinks, unrelated upload folders, or preserved legacy `multibasa-languages/` files).

== Screenshots ==

1. MultiBasa Overview dashboard with live translation coverage, active language progress, and system health.
2. Unlimited Language (102 locales) & URL Routing settings with automatic RTL support.
3. BYOK AI Provider configuration with AES-256-GCM encryption, model selection, and backup failover.
4. Content Translations workspace with Content & CPTs, URL Slugs, SEO & Meta tabs, and interactive Translate All.
5. Side-by-Side Translation Editor modal with translated URL slug, SEO fields, and manual edit lock.
6. Live Visual Page Translator and zero-jQuery local SVG language switcher on the frontend.
7. Language Switcher builder (10 styles x 10 themes) organized in clean sub-tabs with Integrations, Privacy & Backup.
8. Quick Setup Wizard — Step 1: Select primary language, unlimited target languages across 102 locales, and URL routing format.
9. Quick Setup Wizard — Step 2: Connect your own AI API key (Gemini, DeepL, OpenAI/OpenRouter/Groq, or LibreTranslate) with model & Brand Voice presets.
10. Quick Setup Wizard — Step 3: Live 1:1 switcher preview across 10 display templates, 10 color themes, floating placement, and privacy preferences.
11. Quick Setup Wizard — Step 4: Review configuration summary, activate MultiBasa, and jump straight into Content Translations or the Live Visual Editor.

== Changelog ==

= 1.1.4 =
* Added unified **Multilingual XML Sitemap** providers for **Yoast SEO**, **Rank Math**, **All in One SEO (AIOSEO)**, **SEOPress**, and **WordPress Core** (`MultilingualSitemapEngine`, `YoastSitemapProvider`, `RankMathSitemapProvider`): secondary-language homepages (such as `/en/`, `/id/`, `/ja/`), translated posts/CPTs, and public taxonomies now appear automatically inside your active SEO plugin's master sitemap index with `noindex` filtering, off-by-one-free pagination, automatic third-party sitemap cache clearing on settings save, clickable sitemap inspection in **Content translations → SEO & Meta**, and Site Health diagnostics.
* Fixed critical REST bugs: replaced a private `OutputFilter::validate_visual_url()` call in `POST /visual-strings/save` with public `OutputFilter::validate_rest_visual_url()`, fixed `POST /admin-texts/ai` persistence (`$persist = true`), `ProviderException` error handling, and array-to-string response extraction.
* Fixed `prefix_default_locale` subdirectory routing in `Router` so prefixed default-language URLs (such as `/id/sample-page/`) resolve cleanly with HTTP 200 without 404 errors, redirect loops, or slug prefix collisions.
* Fixed WooCommerce multi-currency & per-language pricing edge cases: synchronized Cart & Mini-Cart session currency across Secondary ↔ Default language switches, fixed mixed-cart cross-sell `get_price_html()` and Store API `/wc/store/v1/products` base-currency alignment, respected currency thousands separators in `parse_manual_price()` (`1,500` USD → `1500`, `1.500` EUR → `1500`), hashed active currency & decimals inside `woocommerce_get_variation_prices_hash`, enforced `wc_currency_gateways` on default-language `order-pay` invoices, guarded `filter_variation_data()` against non-array values, and added plain-text/failed email locale restoration hooks.
* Fixed SEO archive leakage (`SeoTranslator` now guards non-singular archive queries), hardened `SlugRouter` against taxonomy/archive base paths and CPT/subpath slug collisions with last-segment-only case-insensitive hex matching, and relaxed `OutputFilter::filter_custom_post_meta()` for null/empty meta keys.
* Fixed Admin SPA, Live Visual Editor, and Dynamic DOM issues: diff-only Manual Edit modal saves (never locking empty untouched fields or unrendered Elementor fields), batched status-filtered post scanning up to 2,000 items with per-locale "All languages" filtering and anti-race scan tokens, Browse-mode `languageUrls`/Exit URL updates and repeatable link URL patches in Live Editor, inclusion of SEO fields in the Live Editor **Meta** tab, and per-attribute write budgets in `dynamic-dom.js`.
* Expanded Installation documentation with a step-by-step Quick Setup Wizard walkthrough and 4 real Setup Wizard screenshots.

= 1.1.3 =
* Security & WordPress directory hardening: removed all `ABSPATH`-based HTTP privacy inference from `LanguageStorage::is_path_outside_docroot()` and `resolve_storage_paths()` so custom uploads directories with public URLs or unavailable `DOCUMENT_ROOT` always fail closed until live HTTP access verification confirms access denial.
* Standardized plugin directory resolution in `LanguageConfigReader` and `GettextTranslator` onto WordPress's `plugin_dir_path()` API without relying on hardcoded `WP_PLUGIN_DIR` or literal directory path fallbacks.
* Verified full compatibility with WordPress 7.2 (`Tested up to: 7.2`) and PHP 8.0–8.4+.

= 1.1.2 =
* Fixed Live Visual Page Translator pointer hit-testing inside multi-text containers, hidden/zero-rect elements, and overlaid blocks: switched element indexing from single-entry to per-element textNode coordinate verification (`caretRangeFromPoint` client-rect containment, multi-text `Range` bounding-box matching, visible-element filtering, and 12px tight fallback without jumping to neighboring strings).
* Fixed secondary-language source text resolution accuracy: replaced unstable positional snapshot arrays (`defBucket`) with structural `domPath` + parent signature anchoring, excluded double `<option>` scanning, prioritized active-page rows in `/live-editor/context` `reverse_map`, preserved original source strings in `WeakMap` across live DOM patching/rescans, and prevented unrelated post translations from hijacking untranslated elements.
* Upgraded Live Visual Translator & Dynamic DOM detection layer: added shared `assets/shared/dom-rules.js`, single-source PHP translatable attribute registry with strict allowlist/denylist (`aria-description`, `aria-roledescription`, `aria-valuetext`, `data-tooltip`, `data-tippy-content`, `data-original-title`, `data-bs-original-title`, `data-title`, `data-caption`, configurable under **Languages & URLs**), open Shadow DOM + same-origin iframe support, split-letter animated text merging, `characterData`/attribute mutation handling with anti-loop guards, Parent/Child/Prev/Next element navigation, Alt/Option+click precision picker, hidden element notices/badges, and a 100% local **Coverage** (`Cakupan`) audit tab.
* Added bundled Theme & Plugin Compatibility Registry (`CompatRegistry`) with 20 E2E-verified local profiles (TT5/TT4/TT3, Astra, Blocksy, Hello Elementor, Kadence, GeneratePress, OceanWP, Neve, Elementor, WooCommerce, Contact Form 7, WPForms Lite, Fluent Forms, Popup Maker, CookieYes, Smart Slider 3, generic Swiper/Slick/Owl clones, Yoast SEO, Rank Math, AIOSEO), mobile-menu stage toggles, and an Overview **Compatibility** card with competing-plugin conflict notices scoped strictly inside MultiBasa screens.
* Added XXE-hardened `wpml-config.xml` reader (`LanguageConfigReader`) and `AdminTextTranslator` with `pre_update_option_*` anti-overwrite protection, administrator-only **Content translations → Theme & Plugin Options** workspace (`/admin-texts`, `/admin-texts/save`, `/admin-texts/ai`), Live Editor theme-option banners, and `option` support in JSON/CSV/XLIFF Export/Import.
* Improved Live Visual Translator UX and resilience: added live detected string snippets in the hover pill, kept same-page `#hash` anchor clicks smooth in Browse mode, stripped HTML tags from error notices, normalized non-breaking/zero-width spaces in `OutputFilter::apply_visual_strings_to_html()`, and added per-scan DOM path/visibility caches for large pages.
* Added per-type **"Translate all {type}"** bulk action in **Content translations → Content & CPTs** toolbar (posts, pages, products, CPTs, taxonomies, comments, author bios, and CPT archives) that paginates across every page, honors active filters, skips excluded and manually locked items by default, confirms live counts + target languages before starting, and halts automatically after 3 consecutive AI provider errors.
* Fixed deterministic multi-page pagination ordering across Content, Slugs, SEO Meta, and Media list queries by adding a secondary `ID` tie-breaker alongside `modified`/`date` sorting so posts sharing identical timestamps are never skipped or duplicated across pages.
* Redesigned the informational **MultiBasa → Add-ons** screen into a balanced card layout with concise copy and a Free Core checklist while keeping all core features unlocked and zero notices outside MultiBasa screens.

= 1.1.1 =
* Added a permanently dismissible WordPress.org honest review invitation card (`review_notice_dismissed`) strictly inside the MultiBasa Overview screen for Administrators after active translation milestones.
* Added settings sanitization and unit test coverage for `review_notice_dismissed`.

= 1.1.0 =
* Moved full Multilingual SEO Meta support to Free Core: translate SEO titles, meta descriptions, focus keywords, OpenGraph (Facebook), and Twitter metadata for Yoast SEO, Rank Math, AIOSEO, SEOPress, and WordPress Core fallback, including a dedicated SEO & Meta tab in Content translations, SERP length limits (65 / 160 chars), localized canonicals, Live Visual Editor inline SEO fields, Side-by-Side/Post List SEO toggles, and JSON/CSV/XLIFF SEO export/import.
* Moved Multilingual XML Sitemaps (`wp-sitemap.xml` / `wp-sitemap-multibasa-{lang}-1.xml`) to Free Core, excluding password-protected or excluded posts while serving translated UTF-8 URLs.
* Moved Translated UTF-8 URL Slugs (`SlugRouter`) and a brand-new `Slug URL` management tab under Content translations to Free Core — supporting native Unicode slugs, collision `-{post_id}` protection, legacy slug backfill, Side-by-Side/Post List/Live Visual Editor slug editing, and the `auto_translate_slugs` setting.
* Added Interactive Browser **Translate All** button & scope selection modal (`Content & Products`, `URL Slugs`, `SEO & Meta`, `Menus & Media`, `Terms & Site`, single/all language selection, manual-lock preservation, progress bar, and Stop control) directly inside Free Core Content translations (without requiring server-side WP-Cron queues).
* Organized **MultiBasa → Switcher & Settings** into 4 focused tabs (*Switcher Display*, *Integrations & WooCommerce*, *Team, Privacy & System*, *Purge & Backup*), fixed the **Content & CPTs** horizontal filter toolbar, and moved the informational companion modules directory into a dedicated administrator-only **MultiBasa → Add-ons** page so Overview remains clean.
* Security & compliance hardening: enforced fail-closed capability checks across all newly added Free REST routes (`/translate/site-inventory`, `/translate/item/ai`, `/slugs*`, `/seo-meta*`), strict Live Editor SEO field-key allowlists, `defer` loading strategy on frontend scripts, and clean WordPress.org Guideline 5/11 alignment.

= 1.0.2 =
* Added unlimited manual per-language WooCommerce pricing & multi-currency support to the Free Core plugin: map WooCommerce currencies per target language (for example IDR for Indonesian and USD for English) and optionally restrict available payment gateways per checkout currency under MultiBasa → Switcher & Settings.
* Added native HPOS-compatible Regular Price & Sale Price per-language inputs below standard WooCommerce pricing fields on both Simple products and individual Variations, complete with locale-aware decimal formatting, Cart & Mini-Cart hash recalculation, mixed-cart base currency fallback protection, Classic & Block Store API checkout order currency persistence, and Order Email multi-currency decimal formatting.
* Added a dismissible, non-intrusive "Optional Add-ons" informational card inside the MultiBasa Overview screen outlining external MultiBasa Pro companion modules (SEO Meta, Translated UTF-8 Slugs, Multilingual XML Sitemaps, Async Bulk Queue & Auto-Translate, Cookieless Analytics, and Agency White-Label) while keeping all Free core features 100% unlocked.
* Expanded readme documentation and FAQ covering all Free Core capabilities (102 locales, 6 RTL scripts, WooCommerce per-language pricing, Dynamic AJAX DOM, 10x10 SVG switcher designs, Glossary CSV, XLIFF 1.2 export/import, and WP-CLI) alongside optional companion add-on modules.

= 1.0.1 =
* Updated plugin display name to "MultiBasa – AI Multilingual & Translator", refined short description and directory tags for clearer search discovery, and updated Plugin URI to the canonical features page.

= 1.0.0 =
* Initial release with unlimited target languages, WooCommerce HPOS, Elementor v3/v4 Atomic + switcher widget, fail-closed Theme/Plugin/Core `.po`/`.mo`/`.json` editor (`uploads/multibasa/languages/` with copy-verified legacy migration), BYOK multi-provider AI engine, HTML/Shortcode Shield, hreflang & RTL routing, Live Visual Page Translator, Gutenberg editor sidebar, glossary & team roles, and zero-jQuery SVG switcher.
* Security hardening: Author and Contributor roles can no longer trigger AI translation endpoints (`POST /translate/post` or Live Visual Editor AI) without explicit translator delegation (`mlbs_translate_content`).
* Security hardening: Embeds (`https://`-only `<iframe>` with enforced `sandbox`), HTML forms, and inline SVG in translations are now restricted exclusively to users with the `unfiltered_html` capability; external AI outputs and imported catalogs always pass through `wp_kses_post()`.
* Migration note: A one-time batched migration re-sanitizes existing stored translations containing embeds, forms, or SVG with `wp_kses_post()`. Existing embeds or forms in translations must be re-entered by a user with `unfiltered_html`.
* Security hardening: Site-level translation writes (site identity, widgets, and glossary create/delete/CSV import/lock-term) now require `manage_options`.
* Bug fix: Clearing a translation field in the side-by-side item editor now deletes the stored translation row so the frontend falls back to the source text.

== Source Code ==

Unminified source code for compiled JS/CSS assets (built with `@wordpress/scripts` via `npm install && npm run build`) is publicly available at https://github.com/erwinwidianto0/multibasa. Standalone shared, frontend, and Live Visual Editor scripts (`assets/shared/dom-rules.js`, `assets/frontend/switcher.js`, `assets/frontend/dynamic-dom.js`, `assets/live-editor/live-editor.js`, and `assets/live-editor/live-preview-bridge.js`) are shipped unminified directly inside this plugin package.

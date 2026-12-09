=== MultiBasa – AI Multilingual & Translator ===
Contributors: multibasa
Tags: translate, multilingual, translation, woocommerce, elementor
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Translate your site into unlimited languages with BYOK AI, Live Visual Editor, .po/.mo editor, hreflang & RTL, WooCommerce HPOS & Elementor.

== Description ==

MultiBasa lets you translate your WordPress website into unlimited target languages using your own AI API key (BYOK) — with zero per-word SaaS markups, no license keys, and all core features unlocked in the free plugin.

**Key Features (All Included in Free Core):**

* **Unlimited Target Languages:** Translate your WordPress site into as many languages as you need, including automatic Right-to-Left (`dir="rtl"`) layout support for Arabic, Hebrew, Persian, and Urdu.
* **Core WordPress Content Coverage:** Translate Posts, Pages, Custom Post Types, Gutenberg blocks, Navigation Menus, Widgets, Categories/Tags & custom taxonomies, Site Title & Tagline, approved Comments, Author Biographies, and CPT Archives.
* **WooCommerce Multilingual (HPOS Compatible):** Translate products, variations, attributes, product categories/tags, Shop archive routing, cart, checkout, My Account endpoints, and localized customer order emails without altering prices, SKUs, stock, or payment webhooks.
* **Elementor v3 & v4 Atomic Integration:** Non-destructive render-time text overlay for Classic, Pro, and v4 Atomic widgets that keeps layouts and CSS 100% intact, plus a native Elementor Language Switcher widget.
* **Theme, Plugin & WordPress Core Gettext (`.po`/`.mo`) Editor:** Scan, edit, and compile sanitized `.po`/`.mo`/`.json` translation catalogs to `wp-content/uploads/multibasa/languages/` (or your configured WordPress uploads directory, restricted to Administrators with strict HTML/script/style sanitization), install official WordPress.org Core language packs, and translate missing strings with AI.
* **Live Visual Page Translator:** Hover and click any text, link, or image directly on your frontend pages to translate manually or with 1-click AI, with strict per-page scoping and manual edit locks.
* **BYOK Multi-Provider AI:** Connect Google Gemini, DeepL Free (`:fx`) / Pro, OpenAI / OpenRouter / Groq, or self-hosted LibreTranslate. API keys are encrypted at rest with AES-256-GCM.
* **HTML, Gutenberg & Shortcode Shield:** Protects Gutenberg block comments, shortcodes, URLs, `printf` placeholders (`%s`, `%1$d`), and locked glossary terms so page markup never breaks.
* **Hreflang, Canonical & RTL Routing:** Clean ISO 639-1 `/en/`, `/ja/`, `/ar/` URLs compatible with page caches, automatic `<link rel="alternate" hreflang="...">` + `x-default`, self-referencing canonicals, OpenGraph `og:locale`, and multilingual frontend search.
* **Glossary, Brand Voice & Team Roles:** Lock brand names and terminology across all languages, configure tone presets, and delegate translation work to scoped WordPress roles (`MultiBasa Translator`).
* **Zero-Bloat Language Switcher (`< 5 KB`):** Gutenberg block (`multibasa/language-switcher`), Elementor widget, classic WP Menu switcher, shortcode `[mlbs_switcher]`, conditional `[mlbs_lang]` shortcode & block visibility, and optional floating pill with bundled local SVG flags (zero jQuery, zero external CDN requests).
* **Export / Import (JSON, CSV, XLIFF 1.2):** Export and import translation catalogs cleanly for offline review or backups.

**Optional Companion Add-on Plugin:**
MultiBasa does not lock free features behind a paywall. If you want additional automation and analytics modules — Yoast/Rank Math/AIOSEO SEO metadata & translated UTF-8 URL slugs + Multilingual XML Sitemaps, async background bulk queues with auto-translate on publish/update, cookieless local & realtime visitor analytics, or Agency White-Label — those 4 modules are offered separately in an independent companion plugin (**MultiBasa Pro**, distributed separately via the Customer Portal at `https://multibasa.com/`).

== Data Storage & File Protection ==

MultiBasa keeps sensitive data separate from disk catalogs:

* **WordPress Database (`wp_options` & `wp_mlbs_*` tables):** All plugin settings, encrypted BYOK API keys (`AES-256-GCM`), glossaries, and post/page/WooCommerce/Elementor/visual translations remain strictly inside your WordPress database.
* **Catalog Storage Location:** Compiled Gettext translation catalogs for themes, plugins, and WordPress Core are stored strictly inside `wp_upload_dir()['basedir'] . '/multibasa/languages/'` (typically `wp-content/uploads/multibasa/languages/`, automatically honoring custom `UPLOADS`, outside-document-root setups, and Multisite site upload folders). System temporary directories (`sys_get_temp_dir()`) are never used as permanent storage.
* **Permitted File Types & Non-Public Purpose:** Only `.po`, binary `.mo`, and Jed `.json` localization catalogs are stored in this directory so WordPress can load translated UI labels via `load_translation_file` / `load_textdomain_mofile`. Executable `.php` or `.l10n.php` files are never generated. These catalogs are internal localization files, not intended for public download.
* **Server Access Protection & Fail-Closed Enforcement:** MultiBasa writes and verifies `.htaccess` (Apache / LiteSpeed), `web.config` (IIS), `index.php`, and `index.html` inside both `uploads/multibasa/` and `uploads/multibasa/languages/`, and enforces a strict **fail-closed** policy: catalog writes and migrations are permitted **only** when the resolved storage directory is proven outside the web document root **or** a live direct HTTP probe confirms access denial (HTTP `401`/`403`/`404`/`410`). Marker files or server header heuristics alone never qualify as verified protection, and unverified/exposed/probe-error states halt catalog writing and migration while displaying remediation instructions in **MultiBasa → Theme & Plugin** and **Tools → Site Health**. **Nginx ignores `.htaccess`**, so Nginx deployments storing `uploads/` inside the public web root must configure the explicit `location ~*` deny rule (or move `UPLOADS` outside the web document root) and pass HTTP probe verification before catalogs can be written.
* **Legacy Migration (`wp-content/uploads/multibasa-languages/`):** Installations upgrading from earlier builds that stored catalogs in `wp-content/uploads/multibasa-languages/` first apply deny markers and verify whether the legacy directory exists and is HTTP-protected. If the legacy directory does not exist, checks mark it as not needed; if it exists and is proven protected (or via explicit administrator migration to verified protected storage), valid `.po`, `.mo`, and `.json` files are copied to `wp-content/uploads/multibasa/languages/` after reading back and verifying file size, SHA-256 checksum, and catalog validity. If the legacy directory remains HTTP-exposed or unverified, MultiBasa never marks it safe and alerts administrators with server deny instructions and a one-click migration option. Original files in the legacy directory are never deleted automatically, migration status is recorded (`mlbs_storage_migration_state`), failures alert administrators in the WP Dashboard / Site Health, and migration can be safely re-run on demand without overwriting newer edits.
* **Uninstall Cleanup:** By default, MultiBasa preserves your database translations and catalogs when uninstalled. Enabling **MultiBasa → Switcher & Settings → Delete data on uninstall** removes MultiBasa database tables, plugin options/transients, and the `uploads/multibasa/` catalog tree safely (ignoring symlinks and never deleting unrelated upload directories or preserved legacy backups).

== Third-Party Services ==

This plugin connects to external AI translation APIs **only** when explicitly triggered by an administrator or authorized translator using the site's configured API key (BYOK):

* **Google Gemini API** — Used to translate selected text segments when Google Gemini is chosen as provider. Terms: https://ai.google.dev/gemini-api/terms | Privacy: https://policies.google.com/privacy
* **DeepL API** — Used to translate selected text segments when DeepL is chosen. Terms: https://www.deepl.com/en/pro-license | Privacy: https://www.deepl.com/en/privacy
* **OpenAI API** — Used to translate selected text segments when OpenAI is chosen. Terms: https://openai.com/policies/terms-of-use | Privacy: https://openai.com/policies/privacy-policy
* **OpenRouter / Groq (Optional OpenAI-Compatible Endpoints)** — Only contacted if the administrator explicitly enters an OpenRouter or Groq base URL and API key. OpenRouter Terms: https://openrouter.ai/terms & Privacy: https://openrouter.ai/privacy | Groq Terms: https://groq.com/terms-of-use/ & Privacy: https://groq.com/privacy-policy/
* **LibreTranslate (Optional Self-Hosted or Managed Portal)** — Connects strictly to the LibreTranslate URL configured by the site administrator (no default external server is contacted). If the administrator configures the managed LibreTranslate service (https://libretranslate.com/ / https://portal.libretranslate.com/), see its Privacy Policy: https://portal.libretranslate.com/privacy.html. For self-hosted installations, the administrator is responsible for their endpoint operator's terms and privacy policy.
* **WordPress.org Translations API (`api.wordpress.org` & `downloads.wordpress.org`)** — Contacted only when an administrator clicks "Install Official WordPress Language Packs" in **MultiBasa → Theme & Plugin** to query available official Core/Plugin/Theme localization packages and download `.po`/`.mo` files from https://downloads.wordpress.org/. Privacy: https://wordpress.org/about/privacy/
* **Optional Diagnostic Telemetry (`multibasa.com`)** — Disabled by default (strictly opt-in via Setup Wizard or Switcher & System settings). Only when explicitly enabled by the site administrator does the plugin send non-sensitive technical metadata (`site_hash`, site domain, plugin version, WordPress/PHP version, active default locale, target language count, and active AI provider name) via POST to `/api/v1/telemetry/ping` on https://multibasa.com/. Zero API keys, emails, personal data, or website content are ever sent. Disabling opt-in stops all pings and permanently deletes the record via `/api/v1/telemetry/opt-out`. Terms: https://multibasa.com/terms | Privacy: https://multibasa.com/privacy

No website content is sent to MultiBasa servers. All translations remain strictly inside your WordPress database.

== Source Code ==

The unminified source code for all compiled JavaScript and CSS assets (`assets/build/admin/*`, `assets/build/editor/*`, and `assets/build/blocks/*`) is publicly available in the plugin's official repository:

* Source repository: https://github.com/erwinwidianto0/multibasa (see `wordpress/wp-content/plugins/multibasa/assets/src/` and `package.json`)
* Human-readable frontend and editor scripts (`assets/frontend/switcher.js`, `assets/frontend/dynamic-dom.js`, `assets/live-editor/live-editor.js`, `assets/live-editor/live-preview-bridge.js`) are shipped unminified directly inside the plugin package.
* Build toolchain: `@wordpress/scripts` (`npm install && npm run build`)

== Installation ==

1. Upload the `multibasa` folder to `/wp-content/plugins/` or install via the WordPress Plugins screen.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Open **MultiBasa** in WP Admin, select your target languages, and enter your BYOK API key.
4. If you use the Theme/Plugin/Core `.po`/`.mo` catalog editor on an **Nginx** server with `uploads/` inside the public web root, open **MultiBasa → Theme & Plugin** (or **Tools → Site Health**) and add the displayed Nginx `location` deny rule to your server block, or relocate WordPress `UPLOADS` outside the web document root.

== Frequently Asked Questions ==

= How many languages can I add for free? =
Unlimited. MultiBasa does not cap the number of target languages or restrict any built-in feature with license checks.

= Do I need MultiBasa Pro to use WooCommerce, Elementor, Gettext editing, or Live Visual Translation? =
No. All core features — including unlimited languages, WooCommerce HPOS, Elementor v3/v4 Atomic, Theme/Plugin/Core `.po`/`.mo` editing, Live Visual Editor, BYOK AI providers, glossary, and hreflang/RTL routing — are included 100% unlocked in the free plugin. The optional **MultiBasa Pro** plugin is a separate standalone companion add-on distributed outside WordPress.org for SEO meta/translated UTF-8 slugs/XML sitemaps, async background queue/automation, cookieless analytics, and Agency White-Label.

= Do I need to pay per translated word? =
No. MultiBasa uses Bring-Your-Own-Key (BYOK), so you connect your own Gemini, DeepL Free (500,000 chars/month), OpenAI, or LibreTranslate endpoint directly.

= Where are compiled `.po`/`.mo`/`.json` translation catalogs stored and protected? =
Catalogs are stored inside `wp-content/uploads/multibasa/languages/` (using `wp_upload_dir()`). MultiBasa writes `.htaccess` (Apache/LiteSpeed), `web.config` (IIS), `index.php`, and `index.html` on both `uploads/multibasa/` and `uploads/multibasa/languages/` (plus existing legacy `uploads/multibasa-languages/` folders), and enforces strict fail-closed verification: catalog writing and automatic legacy migration only proceed when directories are proven outside the web document root or direct HTTP probing confirms access denial. On Nginx servers `.htaccess` is ignored, so server-level Nginx deny rules (or moving `UPLOADS` outside the document root) and passing verification are required before catalogs can be written. When existing `wp-content/uploads/multibasa-languages/` files are migrated into verified protected storage, copies are SHA-256 + format verified without deleting the legacy backup directory, while alerting administrators if the legacy path remains publicly exposed.

= Will my translations stay intact if I edit them manually? =
Yes. Any manual change saved from the Side-by-Side Editor or Live Visual Editor sets an `is_manual` lock so automated translation runs never overwrite your human edits.

= Does MultiBasa remove my data on uninstall? =
By default, your translation tables and language catalogs are kept safe on uninstall. If you opt in via **MultiBasa → Switcher & Settings → Delete data on uninstall**, MultiBasa removes its database tables, plugin options/transients, and the `wp-content/uploads/multibasa/` catalog folder (while never deleting symlinks, unrelated upload folders, or preserved legacy `multibasa-languages/` files).

== Screenshots ==

1. MultiBasa Overview dashboard with translation coverage and quick onboarding.
2. Unlimited Language & URL Routing settings with automatic RTL support.
3. BYOK AI Provider setup with AES-256-GCM encryption and connection test.
4. Side-by-Side Translation Editor with manual edit lock.
5. Live Visual Page Translator and zero-jQuery local SVG language switcher.

== Changelog ==

= 1.0.1 =
* Updated plugin display name to "MultiBasa – AI Multilingual & Translator", refined short description and directory tags for clearer search discovery, and updated Plugin URI to the canonical features page.

= 1.0.0 =
* Initial release with unlimited target languages, WooCommerce HPOS, Elementor v3/v4 Atomic + switcher widget, fail-closed Theme/Plugin/Core `.po`/`.mo`/`.json` editor (`uploads/multibasa/languages/` with copy-verified legacy migration), BYOK multi-provider AI engine, HTML/Shortcode Shield, hreflang & RTL routing, Live Visual Page Translator, Gutenberg editor sidebar, glossary & team roles, and zero-jQuery SVG switcher.
* Security hardening: Author and Contributor roles can no longer trigger AI translation endpoints (`POST /translate/post` or Live Visual Editor AI) without explicit translator delegation (`mlbs_translate_content`).
* Security hardening: Embeds (`https://`-only `<iframe>` with enforced `sandbox`), HTML forms, and inline SVG in translations are now restricted exclusively to users with the `unfiltered_html` capability; external AI outputs and imported catalogs always pass through `wp_kses_post()`.
* Migration note: A one-time batched migration re-sanitizes existing stored translations containing embeds, forms, or SVG with `wp_kses_post()`. Existing embeds or forms in translations must be re-entered by a user with `unfiltered_html`.
* Security hardening: Site-level translation writes (site identity, widgets, and glossary create/delete/CSV import/lock-term) now require `manage_options`.
* Bug fix: Clearing a translation field in the side-by-side item editor now deletes the stored translation row so the frontend falls back to the source text.

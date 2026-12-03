=== MultiBasa ===
Contributors: multibasa
Tags: translate, multilingual, ai translator, woocommerce, po mo
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Bring-Your-Own-Key (BYOK) AI translation plugin for WordPress posts, pages, Gutenberg blocks, SEO hreflang, and .po/.mo/.l10n.php catalogs.

== Description ==

MultiBasa lets you translate your WordPress website using your own AI API key (BYOK) — with zero per-word SaaS markups and all translations cached locally in your WordPress database.

**Key Features (Free Edition — Default Language + 1 Target Language):**

* **All Translation Modules Included:** Full support for Posts, Pages, CPTs, Menus, Widgets, **WooCommerce (HPOS)**, **Elementor v3 & v4 Atomic** (non-destructive zero-style-breakage), **Yoast/Rank Math/AIOSEO metadata + native UTF-8 translated URL slugs + per-language XML Sitemaps**, and **WordPress Core / Theme / Plugin `.po`/`.mo`/`.l10n.php` + AI Batch**.
* **BYOK Multi-Provider AI:** Connect Google Gemini, DeepL Free (`:fx`) / Pro, OpenAI / OpenRouter / Groq, or self-hosted LibreTranslate. API keys are encrypted at rest with AES-256-GCM.
* **HTML, Gutenberg & Shortcode Shield:** Protects Gutenberg block comments, shortcodes, URLs, `printf` placeholders (`%s`, `%1$d`), and locked glossary terms so page markup never breaks.
* **SEO Subdirectory & Query Routing:** Clean ISO 639-1 `/en/`, `/ja/`, `/ar/` URLs compatible with page caches, automatic `<link rel="alternate" hreflang="...">` + `x-default`, self-referencing canonicals, OpenGraph `og:locale`, and RTL (`dir="rtl"`) support for Arabic.
* **Manual Edit Lock:** Edit any translation (including Elementor widget blocks) side-by-side and automatically lock it against future AI overwrites.
* **Zero-Bloat Language Switcher (`< 5 KB`):** Gutenberg block (`multibasa/language-switcher`), classic WP Menu switcher, shortcode `[mlbs_switcher]`, and optional floating pill with bundled local SVG flags (zero jQuery, zero external CDN requests).
* **Privacy-First Local Analytics (Opt-In):** Built-in visitor & language-switch insights inside WP Admin (pages opened, `from -> to` switch flows, switcher source, device & browser language) with zero cookies, zero raw IP storage (daily rotating HMAC hash), Do Not Track / GPC / WP Consent API respect, WordPress GDPR Privacy Exporter/Eraser integration, and 100% local database storage.
* **Free Edition Language Scope:** Activate your default site language plus 1 target switcher language (2 languages total). Upgrade to MultiBasa Pro for unlimited target languages and Agency White-Label branding.

== Third-Party Services ==

This plugin connects to external AI translation APIs **only** when explicitly triggered by an administrator using their own configured API key (BYOK):

* **Google Gemini API** — Used to translate selected text segments when Google Gemini is chosen as provider. Terms: https://ai.google.dev/gemini-api/terms | Privacy: https://policies.google.com/privacy
* **DeepL API** — Used to translate selected text segments when DeepL is chosen. Terms: https://www.deepl.com/en/pro-license | Privacy: https://www.deepl.com/en/privacy
* **OpenAI API** — Used to translate selected text segments when OpenAI is chosen. Terms: https://openai.com/policies/terms-of-use | Privacy: https://openai.com/policies/privacy-policy
* **OpenRouter / Groq (Optional OpenAI-Compatible Endpoints)** — Only contacted if the administrator explicitly enters an OpenRouter or Groq base URL and API key. OpenRouter Terms: https://openrouter.ai/terms & Privacy: https://openrouter.ai/privacy | Groq Terms: https://groq.com/terms-of-use/ & Privacy: https://groq.com/privacy-policy/
* **LibreTranslate (Optional Self-Hosted)** — Connects strictly to the custom LibreTranslate URL entered by the site administrator; no default external server is contacted.
* **Optional Diagnostic Telemetry (`multibasa.com`)** — Disabled by default (strictly opt-in via Setup Wizard or Switcher & System settings). Only when explicitly enabled by the site administrator does the plugin send non-sensitive technical metadata (`site_hash`, site domain, plugin edition/version, WordPress/PHP version, active default locale, target language count, and active AI provider name) to `https://multibasa.com/api/v1/telemetry/ping`. Zero API keys, emails, personal data, or website content are ever sent. Disabling opt-in stops all pings and permanently deletes the record via `/api/v1/telemetry/opt-out`. Terms: https://multibasa.com/terms | Privacy: https://multibasa.com/privacy
* **Local Visitor & Switch Analytics (No External Transmission)** — Disabled by default (strictly opt-in inside **MultiBasa → Analytics**). When enabled by an administrator, MultiBasa stores cookieless aggregate page-view and language-switch events exclusively inside the site's own `{prefix}mlbs_analytics` WordPress table (using a daily rotating HMAC visitor hash with zero raw IP storage, automatic DNT/GPC/WP Consent API exclusion, configurable auto-pruning, and WordPress Privacy Policy Guide / Personal Data Exporter & Eraser integration). Zero analytics data ever leaves your website.

No website content is sent to MultiBasa servers. All translations and optional local analytics remain strictly inside your WordPress database.

== Source Code ==

The unminified source code for all compiled JavaScript and CSS assets (`assets/build/admin/*`, `assets/build/editor/*`, and `assets/build/blocks/*`) is publicly available in the plugin's official repository:

* Source repository: https://github.com/erwinwidianto0/multibasa (see `wordpress/wp-content/plugins/multibasa/assets/src/` and `package.json`)
* Human-readable frontend scripts (`assets/frontend/switcher.js`, `assets/frontend/analytics.js`, `assets/frontend/dynamic-dom.js`) are shipped unminified directly inside the plugin package.
* Build toolchain: `@wordpress/scripts` (`npm install && npm run build`)

== Installation ==

1. Upload the `multibasa` folder to `/wp-content/plugins/` or install via the WordPress Plugins screen.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Open **MultiBasa** in WP Admin, choose target languages, and enter your BYOK API key.

== Frequently Asked Questions ==

= Do I need to pay per translated word? =
No. MultiBasa uses Bring-Your-Own-Key (BYOK), so you connect your own Gemini, DeepL Free (500,000 chars/month), OpenAI, or LibreTranslate endpoint directly.

= Will my translations stay intact if I edit them manually? =
Yes. Any manual change saved from the Side-by-Side Editor sets an `is_manual` lock so automated translation runs never overwrite your human edits.

= Does MultiBasa remove my data on uninstall? =
By default, your translation tables are kept safe on uninstall. You can opt in to permanent cleanup via **MultiBasa → Switcher & Sistem → Pembersihan Saat Uninstall**.

== Screenshots ==

1. MultiBasa Dashboard with 3-step onboarding and translation KPIs.
2. Language & URL Routing settings with RTL support.
3. BYOK AI Provider setup with AES-256-GCM encryption and connection test.
4. Side-by-Side Translation Editor with manual edit lock.
5. Theme & Plugin .po/.mo/.l10n.php catalog editor and frontend SVG language switcher.

== Changelog ==

= 1.0.0 =
* Initial release with BYOK multi-provider AI engine, HTML/Shortcode Shield, SEO subdirectory & RTL routing, pure-PHP .po/.mo/.l10n.php compiler, Craftsman Admin React SPA, Gutenberg editor sidebar, and zero-jQuery SVG switcher.

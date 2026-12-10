=== MultiBasa Pro ===
Contributors: multibasa
Tags: translate, multilingual, seo, analytics, white-label
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 1.1.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Pro companion add-on for MultiBasa: Async Bulk Queue (WP-Cron / Action Scheduler), Auto-Translate on Publish/Update, Cookieless Local & Realtime Analytics, and Agency White-Label.

== Description ==

MultiBasa Pro is a separate companion add-on plugin (`Requires Plugins: multibasa`) that extends the free MultiBasa core plugin (which already includes unlimited target languages, Yoast/Rank Math/AIOSEO/SEOPress SEO Meta, clean UTF-8 URL Slugs, XML Sitemaps, WooCommerce HPOS + multi-currency pricing, Elementor v3/v4 Atomic, interactive browser Translate All, and the `.po`/`.mo` Editor) with 4 specialized automation, analytics, and agency capabilities:

1. **Async Bulk Translation Queue (Action Scheduler / WP-Cron):** Server-side background batch queues with automatic API rate-limit cooldowns, Pause/Resume/Retry controls, and background Full-Site Queue runs even when your browser tab is closed.
2. **Auto-Translate on Publish / Update & Live Editor Auto-Page:** Automatically queues background translations whenever posts, pages, products, or CPTs are published or updated, plus 1-click full-page Auto Translate inside Live Visual Editor.
3. **Cookieless Local & Realtime Translation Analytics:** Zero-cookie, zero-raw-IP local visitor & language-switch analytics with realtime active visitor insights and WordPress GDPR Privacy Exporter/Eraser hooks.
4. **Agency White-Label & Pro Updater:** Custom branding for agency client sites with domain quota management and downloadable Pro releases inside the `multibasa.com` Customer Portal.

== Installation ==

1. Install and activate **MultiBasa** (Free core plugin).
2. Upload and activate **MultiBasa Pro** (`multibasa-pro.zip`) via **Plugins → Add New → Upload Plugin**.
3. Open **MultiBasa → License & Pro** to activate your License Key and enable Agency White-Label. New Pro `.zip` releases can be downloaded anytime from your **Customer Portal** at `multibasa.com/dashboard`.

== Changelog ==

= 1.1.2 =
* Harden REST JSON payload guards (`is_array()`) in `ProRestController` and `Bootstrap`, normalize Unicode edge whitespace (`\u00A0` / zero-width characters) across `auto_translate_live_page()`, ensure `(object)` JSON encoding for `visual_map`, and verify full Live Visual Editor Auto-Translate parity with MultiBasa Core 1.1.2 (`<select>`/`<option>`, `<textarea placeholder>`, theme headers/footers, and embedded code blocks).

= 1.1.1 =
* Fix critical PHP fatal error in `ProRestController::auto_translate_live_page()` and analytics endpoints caused by missing `TranslationRepo` and `Settings` namespace imports in v1.1.0.
* Isolate core Post/Elementor/SEO scopes into a dedicated initial step before chunked 40-string Live Visual Editor AI batches, suppress redundant SEO hook passes, and return sanitized JSON errors.

= 1.1.0 =
* Refactored companion modules after promoting SEO Metadata, UTF-8 URL Slugs, XML Sitemaps, and interactive browser Translate All into MultiBasa (Free) core.
* Pro now focuses exclusively on Async Background Bulk Queue (Action Scheduler / WP-Cron), Auto-Translate on Publish / Update, Live Editor Auto-Translate Page, Cookieless Local & Realtime Analytics, and Agency White-Label.

= 1.0.0 =
* Initial companion add-on release bundling SEO Meta & Translated UTF-8 Slugs + XML Sitemaps, Async Bulk Queue & Auto-Translate, Cookieless Local & Realtime Analytics, and Agency White-Label.

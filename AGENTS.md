# Workspace Engineering Rules — WordPress AI Translator & Laravel License Monorepo

These rules are **always active** for every conversation in this workspace, regardless of which skill is loaded.

---

## 0. Mandatory Pre/Post-Change Discipline (ZERO-OVERSIGHT & ANTI-HALLUCINATION RULE)

**WAJIB dijalankan pada SETIAP perubahan kode, perbaikan bug, atau penambahan fitur baru:**

1. **Selalu Baca & Perbarui `AGENTS.md`:** Sebelum merancang perubahan dan sebelum menutup turn, selalu tinjau ulang seluruh aturan di `AGENTS.md`. Setiap kali ada aturan bisnis baru, perubahan kontrak API, penguncian keamanan, atau penambahan fitur baru, **WAJIB langsung memperbarui `AGENTS.md`** agar dokumentasi arsitektur tetap 100% akurat dan mencegah *hallucination* di sesi/fitur berikutnya.
2. **Dilarang Klaim Selesai Tanpa Bukti Kode Nyata (Zero Hallucination):** Jangan pernah mencentang `[x]` di roadmap atau mengklaim fitur sudah ada jika baru ada di setting/komentar tanpa UI, route, controller, dan test nyata. Fitur yang baru sebagian atau belum dibangun **WAJIB** ditulis jujur sebagai `[ ]` di `.agents/ROADMAP-A-TO-Z.md` dan disinkronkan ke `roadmap.html`.
3. **Verifikasi Integrasi Lintas Aplikasi End-to-End (WordPress ↔ Laravel):** Setiap fitur/perbaikan yang menyentuh koneksi antara `wordpress/wp-content/plugins/multibasa/` dan `Laravel/` **WAJIB** diverifikasi sampai lapisan UI di **ketiga titik** (WP Admin SPA — yang melakukan validasi live saat tab `Lisensi & Pro` dibuka, Laravel Customer Portal `/dashboard`, DAN Laravel Admin Panel `/admin/*`), termasuk memastikan counter kuota aktivasi (`activations_used / max_activations`) dan copywriting Storefront konsisten 1:1 di seluruh layar.
4. **Verifikasi Aset, Keamanan & Runtime Nyata:** Pastikan tidak ada berkas dev/skeleton tertinggal (`Laravel/public/hot`, `welcome.blade.php` CDN font), seluruh aset build (`npm run build` di WP & Vite di Laravel + dual `.zip` di `dist/` bila mengubah plugin) terkompilasi bersih (`HTTP 200`), dan jalankan ulang seluruh audit & test suite sebelum melapor selesai.

---

## 1. Monorepo Architecture & Directory Scopes

This workspace houses **two distinct PHP applications** sharing one strict API contract:

```text
/Applications/XAMPP/xamppfiles/htdocs/ide/
├── wordpress/                           # Local WordPress 6.x installation (plugin lives in wp-content/plugins/<slug>/)
├── Laravel/                             # Laravel 11/12 Storefront, License API, Customer Portal & Pro Auto-Updater
├── dist/                                # Built Free .zip, Pro .zip & release-manifest.json
└── roadmap.html                         # Live auto-synced A–Z progress tracker (http://localhost/ide/roadmap.html)
```

> **CRITICAL SCOPE SEPARATION:**
> * Apply **Section 3 (WordPress Rules)** strictly to our custom plugin files under `wordpress/wp-content/plugins/<slug>/` (never modify WordPress core files in `wp-admin/` or `wp-includes/`).
> * Apply **Section 4 (Laravel Rules)** strictly to files under `Laravel/` — **NEVER** put `ABSPATH` guards or `$wpdb` calls inside Laravel files!
> * Apply **Section 2 (Environment & PHP 8.2–8.4+ Compatibility)** to **both** applications.

---

## 2. Local Environment & Modern PHP Compatibility (PHP 8.0–8.4+ / 8.5 Ready)

- **PHP Runtime:** `/Applications/XAMPP/xamppfiles/bin/php` (PHP 8.2.4 NTS — supports both WordPress 6.4–6.8+ and Laravel 11/12). Always verify with `php -l` and `error_reporting(E_ALL)`.
- **Node / npm & Composer:** Node v24 (`node`, `npm`) and `composer` available.
- **macOS Shell Gotcha:** Bare `head` on this machine may resolve to Perl LWP `head`. Always use `/usr/bin/head` (or `jq`/`python3`).
- **Safety Boundary:** Never modify `wp-config.php`, production `.env`, live databases, or unrelated folders outside this workspace without explicit user consent.

All PHP code across **both** our WordPress plugin (`wordpress/wp-content/plugins/<slug>/`) and `Laravel/` must emit **zero warnings and zero `E_DEPRECATED` notices** on PHP 8.2, 8.3, and 8.4+ (with the WordPress plugin also keeping `Requires PHP: 8.0` syntax compatibility):
1. **Explicit Property Declarations (PHP 8.2+):** Never create dynamic properties. Declare every property with visibility and type.
2. **Explicit Nullable Parameter Types (PHP 8.4+):** Never write `function f(string $a = null)`. Always write `function f(?string $a = null)`.
3. **No Removed/Deprecated APIs:** Never use `utf8_encode()`, `utf8_decode()`, `mb_convert_encoding(..., 'HTML-ENTITIES', 'UTF-8')`, `strftime()`, `gmstrftime()`, or `${var}` interpolation (use `{$var}`).
4. **Null-Safe Internal Calls (PHP 8.1+):** Never pass `null` to non-nullable string/array functions (`strlen`, `trim`, `substr`, `strpos`, `strtolower`, `str_replace`, `preg_replace`, `preg_match`, `htmlspecialchars`, `strip_tags`). Coalesce explicitly: `(string) ( $value ?? '' )`.
5. **No Dangerous Execution:** Never use `eval()`, `exec()`, `shell_exec()`, `system()`, `passthru()`, or `unserialize()` on untrusted data.

---

## 3. WordPress Plugin Rules (`plugin/` Scope Only)

1. **Direct Access Guard:** Every PHP file in `plugin/` starts with `if ( ! defined( 'ABSPATH' ) ) { exit; }`, and directories contain silent `index.php`.
2. **Unique Prefixing:** Prefix every global symbol (functions, constants, options, DB tables, REST namespaces, CSS classes, handles, hooks) with the plugin's 4+ char prefix. Use PSR-4 classes.
3. **Auth & Nonces:** Verify nonces (`check_admin_referer()`, `wp_verify_nonce()`) and explicit capabilities (`current_user_can(...)`) on every form, AJAX, and REST route.
4. **Sanitize Early, Escape Late:** Always `wp_unslash()` before sanitizing superglobals; escape late (`esc_html()`, `esc_attr()`, `esc_url()`, `wp_kses_post()`, `wp_json_encode()`).
5. **Prepared SQL Only:** 100% of dynamic queries use `$wpdb->prepare()`.
6. **BYOK Credential Hygiene & Google AI Studio Interactions API:** Encrypt BYOK API keys at rest (`AES-256-GCM`), never leak decrypted keys in HTML/JS/REST/logs, validate custom URLs with `wp_http_validate_url()`, and call external APIs via `wp_safe_remote_post()`. `GeminiAdapter` uses the official Google AI Studio **Interactions API v1** (`POST https://generativelanguage.googleapis.com/v1/interactions`, headers `x-goog-api-key` + `Api-Revision: 2026-05-20`, stateless `store: false`, strict JSON Schema `response_format`, `thinking_level: low` for `gemini-4-*` without deprecated `temperature`), defaulting to `gemini-4-hydrogen` with a built-in official model selector (`gemini-4-hydrogen`, `gemini-3.5-flash-lite`, `gemini-3.1-flash-lite`, `gemini-4-argon`, `gemini-4-neon`, `gemini-4-carbon`, `gemini-3.8-flash`, `gemini-*-latest`, `gemma-4-*`, plus custom model input) in `ProvidersTab` and `SetupWizard`.
7. **Filesystem Safety:** Confine `.po`/`.mo`/`.l10n.php`/`.json` writes strictly to `WP_CONTENT_DIR . '/languages/<slug>/'` verified via `realpath()`.
8. **WordPress 6.5–6.8+ & Ecosystem Compatibility:**
   - **WP 6.7+ i18n Timing:** Never call `load_plugin_textdomain()` or `__()` before `init` (prevents `_load_textdomain_just_in_time` notice).
   - **WP 6.5+ Performant Translations, WordPress Core (`default`) & Live Source Extraction:** Output **both** `.mo` and `.l10n.php`, hook `load_translation_file` and `load_textdomain_mofile`, reload WordPress Core (`default`) translations & `WP_Locale` (months/weekdays/dates/RTL) on `init` priority 1 in `Router::reload_core_locale()` (layering MultiBasa's `default-{locale}` override FIRST before `load_default_textdomain()`), and preload compiled theme/plugin overrides on `init` (`GettextTranslator::preload_compiled_overrides()`). Discover **WordPress Core (`default`)** + 100% of installed Themes, folder/single-file Plugins, and MU-Plugins (Core & active items first), support 1-click official WordPress Core language pack installation (`POST /gettext/install-core-packs` via `wp_download_language_pack()`), and automatically extract translatable strings via pure-PHP `SourceStringExtractor` (`token_get_all()` + `block.json` + `theme.json` + `extract_core_frontend()`, zero dynamic execution/binaries) whenever `.pot`/`.po` files are absent.
   - **WooCommerce HPOS:** Declare `custom_order_tables` compatibility on `before_woocommerce_init`.
   - **Elementor v3 & v4 Atomic Zero-Style-Breakage Architecture:** Store ONLY non-destructive `strings_map` (`{ dot_path => translated_text }`) in `wp_mlbs_translations` (`object_type='elementor'`, `field_key='strings_map'`, HTML-bearing fields protected via `HtmlTokenizer`), support BOTH Classic v3 widgets and Elementor v4 Atomic typed props (`$$type: "escaped-html"|"html"|"html-v2"|"html-v3"|"string"`), strictly skip `styles`/`classes`/`props`/`variants`/`custom_css`, overlay ONLY translated text leaves at render time via `elementor/frontend/builder_content_data` (NEVER hook `get_post_metadata('_elementor_data')` and NEVER delete `_elementor_css` or call `files_manager->clear_cache()`), bypass Elementor's single-language `_elementor_element_cache` in memory on secondary languages ONLY (`pre_option_elementor_element_cache_ttl` → `'disable'`, `elementor/element/is_dynamic_content` → `true`), skip `OutputFilter::filter_post_content()` on `_elementor_edit_mode === 'builder'` documents, and always wrap `wp_json_encode()` with `wp_slash()` whenever writing `_elementor_data` directly.
   - **WordPress.org Guideline #5 & #7/#10 (Free vs Pro & Third-Party Disclosure):** ALL translation modules (**Posts/Pages/CPT, WooCommerce HPOS, Elementor v3/v4 Atomic, SEO Yoast/Rank Math/AIOSEO + UTF-8 Slugs + XML Sitemaps, and WP Core/Theme/Plugin `.po`/`.mo`/`.l10n.php` + AI Batch**) live in `src/Integrations/` and are **100% enabled in Free Edition**, capped at **maximum 1 target language** (1 default language + 1 switcher language = 2 total languages), enforced in `Plugin::is_pro_licensed()`, `Plugin::max_target_locales()`, `Settings::sanitize()`, `RestController::save_settings()`, `Router::get_active_language_map()`, `LanguagesTab`, and `SetupWizard`. Keep ONLY licensing, Agency White-Label, Unlimited Languages unlock, and the self-hosted Pro auto-updater strictly inside `plugin/src/Pro/` & `plugin/assets/src/pro/` so `--edition=free` contains zero locked crippleware controls. Any installation WITHOUT an active verified Pro license displays and runs strictly as **`Free Edition`** (`is_pro_active === false`) — never `Pro Edition` — until a valid license key is activated. Disclose 100% of selectable external AI services (Gemini, DeepL, OpenAI, OpenRouter, Groq, self-hosted LibreTranslate) with Terms & Privacy links in `readme.txt`, and keep `Tested up to:` aligned with valid WordPress.org release tags (`6.8`).
   - **Multisite, RTL, Switcher, Dynamic Internal Links, Technical SEO, Permalinks & Zero CDN Bloat:** Bundle all SVGs/assets locally, support `is_multisite()`, use CSS Logical Properties + `dir="rtl"` for RTL locales, support classic WP Menus via `#mlbs-language-switcher` (`Appearance -> Menus` MetaBox), support SEO-safe non-redirecting browser language suggestion banners (`auto_detect_banner`), and translate Classic/Block Widgets (`widget_title`, `widget_text`, `widget_block_content`), FSE Block Navigation (`render_block_core/navigation-link`, `render_block_core/navigation-submenu`), HTML `<title>` (`document_title_parts`), Taxonomy Archives (`single_term_title`/`single_cat_title`/`single_tag_title`), and Site Identity (`blogname`/`blogdescription`). Enforce strict Google Search Central International SEO standards: ISO 639-1 / BCP 47 language codes (`ja` for Japanese — never country code `jp`, `ko`, `ar`, `zh-Hans`, `id`, `en`, etc.), skip `hreflang`/`canonical` on `404`/`search`/`preview`/`feed` pages, strip tracking query noise (`utm_*`, `fbclid`, `gclid`) from SEO tags, emit self-referencing `<link rel="canonical">` on localized homepages & archive pages plus `og:locale` / `og:locale:alternate` (and hook Yoast/Rank Math/AIOSEO canonical & `og:locale` filters), and expose per-language XML Sitemaps via WordPress Core `MultilingualSitemapProvider` (`/wp-sitemap.xml` → `/wp-sitemap-multibasa-{lang}-1.xml`). Dynamically localize ALL internal `<a href="...">` links (both absolute and root-relative, resolving target Post/Page/CPT translated slugs at render time via `Router::localize_internal_url()` + `OutputFilter::rewrite_internal_links_in_html()`) across `the_content`, `render_block`, `elementor/frontend/the_content`, `widget_text`, `widget_block_content`, and `wp_nav_menu_objects` while skipping external hosts, `wp-admin`/`wc-api`/media files, and Language Switcher links. `TranslationService::translate_field()` invalidates stale AI cache when `source_locale` changes, `force_overwrite_manual` is true, or a prior non-manual AI output echoed the untranslated source verbatim. For translated URL slugs (`auto_translate_slugs`), store and display **clean native UTF-8 Unicode slugs** capped at 80 chars via `Settings::sanitize_unicode_slug()` (e.g., `مرحبًا-بالعالم`, `안녕하세요-세상아`, `ハロー-ワールド`, `halaman-contoh` — NEVER raw `%d9%85...` percent-encoded strings in DB or Editor UI, always persisting the slug row for every translated post/locale), encode **exactly once** (`rawurlencode()`) when emitting RFC 3986 HTTP links/hreflang so browsers render native Arabic/Korean/Japanese scripts cleanly without double-encoding, unset conflicting `name`/`pagename`/`attachment` query vars in `Router::resolve_translated_slug_query()` (preventing Page/CPT 404s), compare decoded UTF-8 URLs in `Router::filter_redirect_canonical()` (preventing redirect loops), emit per-locale translated slugs in `Router::get_language_urls()`, and support 1-click multi-language sequential bulk translation (`Semua Bahasa`) in `BulkTranslateTab`.

---

## 4. Laravel License Server Rules (`Laravel/` Scope Only)

1. **Framework Conventions & Canonical Domain:** Follow Laravel 11/12 conventions (Eloquent ORM / parameterized queries, FormRequest validation, Blade/Inertia XSS escaping, `config()` helper instead of direct `env()` outside `config/*.php`). Canonical production domain is `https://multibasa.com` (used for `Plugin URI`, `Author URI`, `Update URI`, default `LicenseClient` API base URL, `deploy/nginx-multibasa.conf`, `AdminUserSeeder`, and `.env.example`).
2. **Payment Methods & Fulfillment Security (Midtrans + Manual Bank Transfer):**
   - **Midtrans (Automatic):** Verify every Midtrans webhook signature (`hash('sha512', $orderId . $statusCode . $rawGrossAmount . config('services.midtrans.server_key'))` using the **exact raw `gross_amount` string** from Midtrans payload!) via timing-safe `hash_equals()`. Never fulfill orders from client browser redirects (`finish_url`); fulfill **only** on verified server-to-server webhooks (`settlement` or `capture` + `fraud_status === 'accept'`) inside `DB::transaction()` + `lockForUpdate()` (strict idempotency + exact amount check). Auto-revoke licenses on `refund`/`chargeback`.
   - **Manual Bank Transfer:** Support configurable bank accounts (`bank_accounts` table), collision-free 3-digit unique transfer code, and payment proof upload (`jpg`/`jpeg`/`png`/`webp`/`pdf`, max 3 MB) stored strictly in **private storage** (`storage/app/private/payment-proofs/` — never `public/`!). Only authenticated Admins can view proofs (via signed/authorized controller route) and execute 1-click **Approve** (inside `DB::transaction()` + `lockForUpdate()` → generates License Key & queues email) or **Reject** (with reason).
3. **Protected Pro `.zip` & Apache Directory Hardening:** Store release `.zip` archives exclusively in private storage (`storage/app/private/releases/`) and serve downloads only via short-lived `URL::temporarySignedRoute()` requiring a valid active `lid` (`License::isUsable()`) with `Cache-Control: private, no-store, no-cache, must-revalidate`. Keep `storage/app/private/releases/` and `plugin_releases` automatically synchronized with monorepo `dist/release-manifest.json` via `ReleaseSyncService` (`php artisan multibasa:sync-release`, triggered automatically by `build-release.sh` AND checked live before portal/API release downloads so Customer Portal `/dashboard/licenses/{id}/download` ALWAYS serves the exact latest `.zip`). Keep `.htaccess` `Require all denied` guards inside `Laravel/storage/`, `Laravel/database/`, `Laravel/bootstrap/cache/`, and `.env*` protection in `Laravel/.htaccess` for XAMPP/Apache safety. Stream private payment proofs with `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`, and sandbox `Content-Security-Policy`.
4. **Rate Limiting, Mass-Assignment & Order Privacy:** Rate-limit `/api/v1/licenses/*`, `/api/v1/releases/*` (including `download`), `/login`, `/register`, `/checkout/*`, `/orders/*`, and proof upload endpoints. Reject `license_key` in URL query strings (`400` — accept strictly via `POST` JSON body). Never put `is_admin` in `User::$fillable`, never overwrite existing admin passwords in seeders, mask `license_key` on public `/orders/{orderNumber}` unless viewed by the authenticated owner/admin or active checkout session, and block unauthenticated overwrite of `awaiting_verification` payment proofs.
5. **Strict Activation Quota, Agency Unlimited & Lifetime, In-Place Renewal/Upgrade & Housekeeping:** Every active WordPress site activation — including `localhost`, `127.0.0.1`, `*.local`, `*.test`, and `staging.*` — counts directly toward `activations_used / max_activations` (unlimited when `max_activations === 0`). Deactivating a site frees the slot immediately. **Agency** plan is strictly **Unlimited (`max_activations = 0`) & Lifetime (`billing_cycle = 'lifetime'`, `expires_at = null`, one-time payment, no renewal required)**; Personal (`1` domain) & Business (`5` domains) remain yearly. Customer Portal supports Forgot/Reset/Change Password and **in-place Renewal (`+1 year`, blocked on Lifetime licenses) & Prorated Tier Upgrade** (`orders.order_type = 'renewal'|'upgrade'` + `target_license_id`) preserving the existing `license_key` (upgrading to Agency converts `expires_at` to `null` and `max_activations` to `0`, and WP `LicenseClient::validate()` handles explicit `null` `expires_at` via `array_key_exists()`). Scheduled command `php artisan multibasa:housekeeping` (every 15 min in `routes/console.php`) expires stale `pending` orders (`>24h`, recycling 3-digit unique codes) and syncs expired licenses.

---

## 5. UI/UX Craftsmanship Rules (Anti-AI-Slop — Always Active)

Applies to **both** our WordPress plugin (`wordpress/wp-content/plugins/<slug>/` — WP Admin SPA & Frontend Switcher) and `Laravel/` (Storefront, Checkout & Customer Portal):

1. **No AI-Slop Aesthetics:** Never use purple/pink/cyan neon gradients, blurred decorative blobs, heavy colored glow shadows, glassmorphism gimmicks, or emojis (`✨🚀🔥`) inside headings, tabs, buttons, or badges.
2. **Calm, High-Craft Palette:** 90% clean neutral surfaces (`#FFFFFF`, `#F8FAFC`, `#F1F5F9`) with crisp `1px` borders (`#E2E8F0`), WCAG AA+ ink typography (`#0F172A` / `#475569`), and **one** disciplined accent color (`#0F766E` deep teal-emerald).
3. **Simple & Immediately Understandable:** Prioritize progressive disclosure (5-step asymmetric split-rail **Setup Wizard** `admin.php?page=multibasa-wizard` starting with Edition/Plan choice & Pro License activation → Languages & URL preview → BYOK AI Provider & live connection test → Live Switcher preview & WordPress Core pack installer → Summary, **One-Click Full-Site Translate All Languages** live console powered by `GET /wizard/site-inventory` + sequential `QueueWorker` pipeline covering 100% of scopes per language — WordPress Core packs, `site` identity & widgets, `posts` + Elementor + SEO + UTF-8 slugs, `woocommerce` products, `terms`, `menus`, `media` alt/caption, and `gettext` `.po`/`.mo`/`.l10n.php` for WP Core + active Theme + active Plugins — with persistent rate-limit cooldown & auto-resume until completion, & Finish — and once completed (`onboarding_dismissed=true`), automatically opens directly into the Completed Summary + One-Click Console view with an explicit **`Konfigurasi Ulang`** button rather than restarting from Step 1; plus 3-step onboarding card, max 1 primary CTA per view, fluid full-width WP Admin workspace adapting 100% to viewport width without right-side dead space, dedicated WordPress Admin submenus & bookmarkable URLs `admin.php?page=multibasa-*` synced via `history.pushState`/`popstate` with WP's left submenu highlight, persistent global `ActiveProgressCard` rendered across ALL admin tabs & sub-tabs for both background queue jobs and batch AI tasks (`Slug URL`, `SEO & Meta Deskripsi`, `Menu & Media`, `Identitas Situs`, `Tema & Plugin`), clean 2-column settings rows, `tabular-nums` on all prices/counters, monospace for license keys/slugs/placeholders).
4. **Human Microcopy & Clean Icons:** Write short, direct, jargon-free labels (no *"Unleash AI Magic"* fluff). Use consistent `1.5px`-stroke monochrome local SVG icons (`@wordpress/icons` or bundled Lucide SVGs). Read `.agents/skills/wp-admin-ui-react/references/design-system-and-ux.md` before building any screen.

---

## 6. Mandatory Live Roadmap & HTML Progress Sync (ZERO-MISS RULE)

**CRITICAL:** Whenever you write code, complete a task, or start a new phase in `wordpress/wp-content/plugins/<slug>/` or `Laravel/`, you **MUST** keep both the Markdown roadmap and the visual HTML tracker 100% up to date before ending your turn:

1. **Single Source of Truth:** Update checkboxes in [.agents/ROADMAP-A-TO-Z.md](./.agents/ROADMAP-A-TO-Z.md) using:
   - `[ ]` = Pending / belum dimulai
   - `[~]` = In progress / sedang dikerjakan
   - `[x]` = Completed & Gate Verifikasi lulus
2. **Instant HTML Sync:** Run `python3 .agents/scripts/sync-roadmap-html.py` (also triggered automatically by `.agents/hooks/post-roadmap-sync.sh` on every edit to `ROADMAP-A-TO-Z.md`) so [roadmap.html](./roadmap.html) (`http://localhost/ide/roadmap.html`) always reflects exact real-time progress.
3. **Mechanical Enforcement:** The `Stop` hook blocks turn completion if source files under `wordpress/wp-content/plugins/<slug>/` or `Laravel/` were modified without updating `.agents/ROADMAP-A-TO-Z.md` and `roadmap.html`.

---

## 7. Automatic Skill Routing

| Task Focus | Skill to Load |
| :--- | :--- |
| WordPress plugin core, DB schema, BYOK AI adapters, HTML tokenizer, Elementor/WooCommerce/SEO/`.po`-`.mo`-`.l10n.php` | `wp-ai-translator-builder` |
| WordPress Admin React SPA, License & White-Label tab, Gutenberg switcher block, vanilla JS floating switcher | `wp-admin-ui-react` |
| Unit tests, PHP 8.0–8.4+ compatibility verification, security audit, local WordPress E2E testing | `wp-plugin-qa-and-testing` |
| Free vs Pro separation, WordPress.org compliance, `self-hosted-license-client`, dual-edition `.zip` & `release-manifest.json` | `wp-plugin-release-and-monetize` |
| Laravel 12 License Server (`Laravel/`), Storefront, **Midtrans** (QRIS/VA/E-Wallet) + **Manual Bank Transfer**, Customer Portal & Signed Pro Auto-Updater | `laravel-license-server` |

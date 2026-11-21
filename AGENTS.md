# Workspace Engineering Rules — WordPress AI Translator & Laravel License Monorepo

These rules are **always active** for every conversation in this workspace, regardless of which skill is loaded.

---

## 0. Mandatory Pre/Post-Change Discipline (ZERO-OVERSIGHT RULE)

**WAJIB dijalankan pada SETIAP perubahan kode, perbaikan bug, atau penambahan fitur:**

1. **Selalu Cek Ulang `AGENTS.md`:** Sebelum merancang perubahan dan sebelum menutup turn, selalu tinjau ulang seluruh aturan di `AGENTS.md` (Scope Separation, PHP 8.2–8.4+, WP Rules, Laravel Rules, Craftsman UI, dan Roadmap Sync) agar tidak ada satu pun persyaratan atau integrasi yang terlewat.
2. **Verifikasi Integrasi Lintas Aplikasi End-to-End (WordPress ↔ Laravel):** Setiap fitur/perbaikan yang menyentuh koneksi antara `wordpress/wp-content/plugins/multibasa/` dan `Laravel/` **WAJIB** diverifikasi sampai lapisan UI di **kedua sisi** (WP Admin SPA, Laravel Customer Portal `/dashboard`, DAN Laravel Admin Panel `/admin/*`), bukan hanya di API/DB saja — termasuk memastikan counter kuota aktivasi (`activations_used / max_activations`) konsisten di seluruh layar.
3. **Verifikasi Aset & Runtime Nyata:** Pastikan tidak ada berkas dev tertinggal (`Laravel/public/hot`), seluruh aset build (`npm run build` di WP & Vite di Laravel) merender HTTP 200, dan jalankan ulang test suite terkait sebelum melapor selesai.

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
6. **BYOK Credential Hygiene:** Encrypt BYOK API keys at rest (`AES-256-GCM`), never leak decrypted keys in HTML/JS/REST/logs, validate custom URLs with `wp_http_validate_url()`, and call external APIs via `wp_safe_remote_post()`.
7. **Filesystem Safety:** Confine `.po`/`.mo`/`.l10n.php`/`.json` writes strictly to `WP_CONTENT_DIR . '/languages/<slug>/'` verified via `realpath()`.
8. **WordPress 6.5–6.8+ & Ecosystem Compatibility:**
   - **WP 6.7+ i18n Timing:** Never call `load_plugin_textdomain()` or `__()` before `init` (prevents `_load_textdomain_just_in_time` notice).
   - **WP 6.5+ Performant Translations:** Output **both** `.mo` and `.l10n.php` and hook both `load_translation_file` and `load_textdomain_mofile`.
   - **WooCommerce HPOS:** Declare `custom_order_tables` compatibility on `before_woocommerce_init`.
   - **Elementor JSON Safety:** Always wrap `wp_json_encode()` with `wp_slash()` before `update_post_meta( $id, '_elementor_data', ... )`.
   - **WordPress.org Guideline #5 (Free vs Pro):** Keep all Pro-only licensing, auto-updater, and Pro features strictly inside `plugin/src/Pro/` so `--edition=free` builds strip them completely for WordPress.org submission.
   - **Multisite, RTL & Zero CDN Bloat:** Bundle all SVGs/assets locally, support `is_multisite()`, and use CSS Logical Properties + `dir="rtl"` for RTL locales.

---

## 4. Laravel License Server Rules (`Laravel/` Scope Only)

1. **Framework Conventions:** Follow Laravel 11/12 conventions (Eloquent ORM / parameterized queries, FormRequest validation, Blade/Inertia XSS escaping, `config()` helper instead of direct `env()` outside `config/*.php`).
2. **Payment Methods & Fulfillment Security (Midtrans + Manual Bank Transfer):**
   - **Midtrans (Automatic):** Verify every Midtrans webhook signature (`hash('sha512', $orderId . $statusCode . $rawGrossAmount . config('services.midtrans.server_key'))` using the **exact raw `gross_amount` string** from Midtrans payload!) via timing-safe `hash_equals()`. Never fulfill orders from client browser redirects (`finish_url`); fulfill **only** on verified server-to-server webhooks (`settlement` or `capture` + `fraud_status === 'accept'`) inside `DB::transaction()` + `lockForUpdate()` (strict idempotency + exact amount check). Auto-revoke licenses on `refund`/`chargeback`.
   - **Manual Bank Transfer:** Support configurable bank accounts (`bank_accounts` table), collision-free 3-digit unique transfer code, and payment proof upload (`jpg`/`jpeg`/`png`/`webp`/`pdf`, max 3 MB) stored strictly in **private storage** (`storage/app/private/payment-proofs/` — never `public/`!). Only authenticated Admins can view proofs (via signed/authorized controller route) and execute 1-click **Approve** (inside `DB::transaction()` + `lockForUpdate()` → generates License Key & queues email) or **Reject** (with reason).
3. **Protected Pro `.zip` Delivery:** Store release `.zip` archives exclusively in private storage (`storage/app/private/releases/`) and serve downloads only via short-lived `URL::temporarySignedRoute()` after validating an active license.
4. **Rate Limiting & Privacy:** Rate-limit `/api/v1/licenses/*` and `/api/v1/releases/*` endpoints, accept `license_key` strictly via `POST` JSON body (never URL query strings), and never leak secrets into logs or `.env.example`.
5. **Strict Activation Quota (All Domains Counted):** Every active WordPress site activation — including `localhost`, `127.0.0.1`, `*.local`, `*.test`, and `staging.*` — counts directly toward `activations_used / max_activations` (unlimited when `max_activations === 0`). Deactivating a site frees the slot immediately for migration.

---

## 5. UI/UX Craftsmanship Rules (Anti-AI-Slop — Always Active)

Applies to **both** our WordPress plugin (`wordpress/wp-content/plugins/<slug>/` — WP Admin SPA & Frontend Switcher) and `Laravel/` (Storefront, Checkout & Customer Portal):

1. **No AI-Slop Aesthetics:** Never use purple/pink/cyan neon gradients, blurred decorative blobs, heavy colored glow shadows, glassmorphism gimmicks, or emojis (`✨🚀🔥`) inside headings, tabs, buttons, or badges.
2. **Calm, High-Craft Palette:** 90% clean neutral surfaces (`#FFFFFF`, `#F8FAFC`, `#F1F5F9`) with crisp `1px` borders (`#E2E8F0`), WCAG AA+ ink typography (`#0F172A` / `#475569`), and **one** disciplined accent color (`#0F766E` deep teal-emerald).
3. **Simple & Immediately Understandable:** Prioritize progressive disclosure (3-step first-run onboarding card, max 1 primary CTA per view, clean 2-column settings rows, `tabular-nums` on all prices/counters, monospace for license keys/slugs/placeholders).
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

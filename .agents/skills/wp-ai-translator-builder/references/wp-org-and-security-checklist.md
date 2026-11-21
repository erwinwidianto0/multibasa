# Security, WPCS, PHP 8.0–8.4+ & WordPress.org Release Checklist

Every build must pass **all** checks below before being packaged or delivered.

---

## 1. WordPress Security Hardening (Zero Tolerance)
- [ ] **Direct Access Guard:** Every `.php` file starts with `if ( ! defined( 'ABSPATH' ) ) { exit; }`. Every subdirectory contains a silent `index.php` (`<?php // Silence is golden.`).
- [ ] **Capabilities:** Every admin action, AJAX handler, and REST endpoint explicitly verifies `current_user_can( 'manage_options' )` (or `edit_post` for per-post translation). Never use `'__return_true'` on mutating or admin REST routes.
- [ ] **Nonces:** Every form submission verifies `check_admin_referer()`; every AJAX request verifies `check_ajax_referer()`; every REST request validates `X-WP-Nonce` (`wp_rest`).
- [ ] **Sanitize Input Early:** Always call `wp_unslash()` before sanitizing `$_POST`, `$_GET`, `$_REQUEST`, `$_SERVER`. Use typed sanitizers: `sanitize_text_field()`, `sanitize_key()`, `sanitize_textarea_field()`, `absint()`, `esc_url_raw()`, `wp_kses_post()`.
- [ ] **Escape Output Late:** Escape at render time (`esc_html()`, `esc_attr()`, `esc_url()`, `wp_kses_post()`, `wp_json_encode()`). Never echo raw HTML variables without `wp_kses()`.
- [ ] **Prepared SQL Only:** 100% of dynamic queries use `$wpdb->prepare()`. Table names are strictly `$wpdb->prefix . '<hardcoded_suffix>'`.
- [ ] **BYOK API Key Protection:** Encrypt keys at rest with `AES-256-GCM` tied to `AUTH_KEY . SECURE_AUTH_KEY`. Never return decrypted keys in REST responses, `wp_localize_script()`, HTML inputs, or debug logs.
- [ ] **SSRF Protection:** Validate custom AI/LibreTranslate URLs using `wp_http_validate_url()` and make all external calls via `wp_safe_remote_post()` / `wp_safe_remote_get()` (reject localhost/private IP SSRF unless explicitly allowed in local dev mode).
- [ ] **Path Traversal Prevention (`.po`/`.mo`/`.json`):** Validate read targets against `WP_PLUGIN_DIR` / `get_theme_root()` / `WP_LANG_DIR` via `realpath()`. Restrict writes strictly inside `WP_CONTENT_DIR . '/languages/<plugin-slug>/'`.
- [ ] **Forbidden Dangerous Functions:** Never use `eval()`, `create_function()`, `exec()`, `shell_exec()`, `system()`, `passthru()`, `proc_open()`, or `unserialize()` on user/external data (use `json_decode()`).

---

## 2. Modern PHP Compatibility (PHP 8.0, 8.1, 8.2, 8.3, 8.4+ / 8.5 Ready)

Code must execute with **zero errors, zero warnings, and zero `E_DEPRECATED` notices** under `error_reporting(E_ALL)` on PHP 8.0 through PHP 8.4+:

- [ ] **No Dynamic Properties (PHP 8.2+):** Every class property is explicitly declared with visibility and type (`private Settings $settings;`).
- [ ] **No Implicit Nullable Parameters (PHP 8.4+):** Never write `function foo(string $x = null)`. Always write `function foo(?string $x = null)`.
- [ ] **No Deprecated Encoding/String APIs (PHP 8.2+):**
  - Never use `utf8_encode()` or `utf8_decode()`.
  - Never use `mb_convert_encoding( $str, 'HTML-ENTITIES', 'UTF-8' )`. Use `mb_encode_numericentity( $str, [0x80, 0x10FFFF, 0, ~0], 'UTF-8' )` or `<?xml encoding="UTF-8"?>` wrapper for `DOMDocument`.
  - Never use `${var}` string interpolation; use `{$var}`.
  - Never use `strftime()` or `gmstrftime()`; use `wp_date()` or `gmdate()`.
- [ ] **Null-Safe Internal Calls (PHP 8.1+):** Never pass `null` to `strlen()`, `trim()`, `substr()`, `strpos()`, `strtolower()`, `str_replace()`, `preg_replace()`, `preg_match()`, `htmlspecialchars()`, `strip_tags()`. Always guard with `(string) ( $val ?? '' )`.
- [ ] **Safe Syntax Floor:** Set `Requires PHP: 8.0` in main plugin header & `readme.txt`. Avoid PHP 8.4-only syntax (property hooks, asymmetric visibility) in core files so shared hosting on PHP 8.0–8.3 runs cleanly while PHP 8.4+ emits zero deprecations.
- [ ] **No `@` Error Suppression Abuse:** Handle edge cases cleanly instead of silencing errors with `@`.

---

## 3. WordPress.org Official Guidelines & Performance
- [ ] **Unique Prefix (4+ chars):** Every constant, function, DB table, option, cron hook, REST namespace, and handle uses a unique prefix (e.g., `wpait_`).
- [ ] **GPLv2+ Compatible License:** All bundled PHP, JS, CSS, SVG flags, and Composer/npm dependencies are GPL-compatible.
- [ ] **No External CDN Assets:** Bundle all flags (SVG), icons, and built JS/CSS inside the plugin directory.
- [ ] **No Unsolicited Tracking / Trialware:** Zero phone-home telemetry unless explicitly opted in by user action; Free version must be genuinely useful without artificial crippleware or intrusive admin nags.
- [ ] **Third-Party Services Disclosure (`readme.txt`):** Explicitly list Google Gemini API, DeepL API, OpenAI API, and OpenRouter (what data is sent, when it is sent, plus direct links to each provider's Terms of Service and Privacy Policy). WordPress.org reviewers strictly require this.
- [ ] **Scoped Asset Enqueues:** Enqueue Admin React bundles **only** on the plugin's own `$hook_suffix` pages and post editor screens.
- [ ] **Object Caching:** Cache `TranslationRepo` lookups with `wp_cache_get()` / `wp_cache_set()` (cache group `<prefix>_translations`).
- [ ] **Clean Uninstall (`uninstall.php`):** Opt-in setting removes custom tables, options, transients, and scheduled actions cleanly.

---

## 4. Automated Audit Command

Run the bundled verification script before every release or milestone sign-off:

```bash
bash .agents/skills/wp-ai-translator-builder/scripts/verify-plugin.sh <plugin-dir>
```

Additionally, before submitting to WordPress.org, run the official **Plugin Check (PCP)** plugin inside local WordPress until **zero errors** remain.

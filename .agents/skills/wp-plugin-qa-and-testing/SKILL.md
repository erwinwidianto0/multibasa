---
name: wp-plugin-qa-and-testing
description: >-
  Use this skill when writing unit tests, verifying PHP 8.0-8.4+ compatibility,
  running WordPress security & Plugin Check (PCP) audits, or executing local
  XAMPP WordPress integration and browser E2E tests for the AI Translator plugin.
---

# WordPress Plugin QA, PHP 8.0–8.4+ Compatibility & E2E Testing

Use this skill after implementing any major module or before packaging a release. Never declare a plugin "done" until all 4 verification layers pass.

---

## Layer 1: Static Security & PHP 8.0–8.4+ Audit

Run the automated verifier first:
```bash
bash .agents/skills/wp-ai-translator-builder/scripts/verify-plugin.sh <plugin-dir>
```

Confirm **0 failures** across:
- `php -l` syntax across every PHP file.
- PHP 8.4 implicit nullable parameter check (`?Type $param = null`).
- PHP 8.2 deprecated checks (`${var}`, `utf8_encode`, `utf8_decode`, `HTML-ENTITIES`, `strftime`).
- Missing `ABSPATH` guards, forbidden functions (`eval`, `exec`, `unserialize`), and hardcoded API key leaks.

---

## Layer 2: Mandatory Automated Unit Test Suite (`tests/`)

Write self-contained PHP unit tests (runnable with PHPUnit or a lightweight pure-PHP test runner under `error_reporting(E_ALL)` + strict error handler converting any Warning/Deprecated into an exception):

1. **`HtmlTokenizerTest`:**
   - Preserves Gutenberg block comments (`<!-- wp:paragraph {"align":"center"} -->`), nested HTML tags, `alt`/`placeholder` attributes, Indonesian/Japanese/Arabic UTF-8 characters + emoji (`🚀`), shortcodes (`[gallery ids="1,2"]`), and `printf` placeholders (`%1$s`, `%2$d`, `%%`).
   - Detects and reports missing placeholder tokens when a mocked AI drops `[[PH_0]]`.
   - Leaves `<script>`, `<style>`, `<code>`, `<pre>` content 100% untouched.
2. **`CryptoTest`:**
   - Encrypts and decrypts arbitrary API keys via AES-256-GCM round-trip.
   - Rejects tampered ciphertext cleanly (returns empty string / `WP_Error`, never fatal).
   - Produces masked preview (`AIza••••9xQ`) without leaking full key.
3. **`MoBinaryCompilerTest`:**
   - Compiles singular, `msgctxt` contextual, plural (`msgid_plural`), and UTF-8 Indonesian entries into binary `.mo`.
   - Validates magic bytes (`0x950412de`), sorted key offsets, and round-trip parsing back to exact original strings.
   - Verifies path-traversal rejection (`../../wp-config.php` must return `false`).
4. **`ElementorTranslatorTest`:**
   - Recursively translates only text keys (`title`, `editor`, `button_text`, `tab_title`) inside nested sections/columns/containers.
   - Preserves widget IDs, CSS colors (`#ff0000`), URLs, and layout settings verbatim.
5. **`ProviderRetryAndCacheTest`:**
   - Mocks HTTP 429 rate-limit response and verifies exponential backoff state persistence in `jobs` table.
   - Verifies `is_manual = 1` rows in `translations` are **never** overwritten during automated bulk runs unless explicitly forced.

Run tests strictly with deprecations fatalized:
```bash
/Applications/XAMPP/xamppfiles/bin/php -d error_reporting=32767 -d display_errors=1 <plugin-dir>/tests/run-tests.php
```

---

## Layer 3: Local XAMPP WordPress Integration Checks

When a local WordPress test site is available:
1. Activate plugin and verify zero PHP notices in `wp-content/debug.log` (`WP_DEBUG`, `WP_DEBUG_LOG` enabled).
2. Confirm all 4 custom tables (`translations`, `glossary`, `jobs`, `logs`) were created cleanly by `dbDelta()`.
3. Test **Deactivate → Reactivate** idempotency (no duplicate rewrite rules or SQL errors).
4. Test **Clean Uninstall** (`delete_data_on_uninstall = true`) confirms all custom tables and `wp_options` keys are removed.

---

## Layer 4: Browser E2E Verification (Optional Live Site)
Verify in Chrome (or via `browser` subagent on `http://localhost/<wp-site>`):
1. Admin SPA loads cleanly with zero JS console errors and zero 403/500 REST responses.
2. Saving a BYOK key stores it encrypted; reloading page displays masked key only (`has_key: true`), never raw key in DOM or network payload.
3. Translating a Post + WooCommerce Product + `.po/.mo` domain produces live translated output at `/en/...` with valid `<html lang="en-US">` and `<link rel="alternate" hreflang="en" ...>`.
4. Frontend Language Switcher switches cleanly between default and target languages on desktop and mobile viewports.

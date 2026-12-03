---
name: wp-ai-translator-builder
description: >-
  Use this skill when building, extending, auditing, or packaging a full,
  production-grade, zero-operational-cost (BYOK) WordPress AI Translation plugin
  covering Posts/Pages/CPT, Gutenberg/Elementor, WooCommerce, SEO metadata
  (Yoast/RankMath/hreflang), and .po/.mo theme/plugin string translation.
---

# WordPress AI Translator Builder (Full Production Edition)

Use this skill to engineer a **complete, commercial-ready WordPress translation plugin** using a **BYOK (Bring Your Own Key)** architecture so the plugin author incurs **zero API/server operating costs**, while strictly complying with **WordPress.org Plugin Guidelines**, **WordPress Coding Standards (WPCS)**, and **PHP 8.0–8.4+ compatibility**.

This is **not** an MVP workflow. Every build must include full database caching, asynchronous bulk processing, HTML/Elementor/shortcode protection, WooCommerce + SEO integration, pure-PHP `.po/.mo/.json` gettext translation, modern React/WP-Components admin UI, automated tests, and security audit verification.

---

## Companion Skills (Use Alongside This Skill)

Delegate specialized phases to the dedicated companion skills in `.agents/skills/`:
- **Admin SPA & Gutenberg Switcher Block:** `wp-admin-ui-react`
- **Unit Testing, PHP 8.0–8.4 Compatibility & Browser E2E QA:** `wp-plugin-qa-and-testing`
- **WordPress.org Submission, Free/Pro Packaging & Monetization:** `wp-plugin-release-and-monetize`

---

## Reference Documentation & Code Patterns (Read On-Demand)

Before implementing each subsystem, read the corresponding reference or verified code pattern:

1. **Architecture, DB Schema & Routing:**
   [architecture-and-schema.md](./references/architecture-and-schema.md)
2. **BYOK AI Providers, Tokenizer & Queue Engine:**
   [ai-providers-and-engines.md](./references/ai-providers-and-engines.md)
3. **Full Commercial Feature Specification:**
   [features-full-spec.md](./references/features-full-spec.md)
4. **Security, WPCS, PHP 8.0–8.4+ & WordPress.org Checklist:**
   [wp-org-and-security-checklist.md](./references/wp-org-and-security-checklist.md)
5. **Verified Pure-PHP `.mo` & WP 6.5+ `.l10n.php` Compiler Pattern:**
   [mo-binary-compiler.php](./examples/mo-binary-compiler.php)
6. **Verified Pure-PHP `.po`/`.pot` Parser Pattern:**
   [po-parser-pattern.php](./examples/po-parser-pattern.php)
7. **Verified UTF-8 Safe `DOMDocument` HTML Shield Pattern:**
   [html-tokenizer-pattern.php](./examples/html-tokenizer-pattern.php)
8. **Verified AES-256-GCM BYOK Crypto Pattern:**
   [crypto-byok-pattern.php](./examples/crypto-byok-pattern.php)
9. **Verified Elementor `_elementor_data` Recursive JSON Pattern:**
   [elementor-json-pattern.php](./examples/elementor-json-pattern.php)

---

## End-to-End Build Workflow

### Phase 1: Discovery & Scaffolding
1. Confirm with the user (or infer from workspace):
   - Plugin slug (e.g., `ai-lingua-wp`), PHP namespace (e.g., `AiLinguaWP`), short prefix (4+ chars, e.g., `ailw`), and text domain.
   - Target plugin directory (e.g., workspace root for clean VCS dev, symlinked/copied to local XAMPP `wp-content/plugins/`).
   - Monetization mode: Open/All-in-One, Freemium (WordPress.org + Pro), or License-gated (Freemius / Mayar / Lynk.id).
2. Run the scaffolding helper script to generate the complete PSR-4 layout, `index.php` silence guards, `readme.txt`, `uninstall.php`, `composer.json`, and `package.json`:
   ```bash
   bash .agents/skills/wp-ai-translator-builder/scripts/scaffold-plugin.sh <target-parent-dir> <plugin-slug> <Namespace>
   ```
3. Verify PHP (`>= 8.0`, tested cleanly under `E_ALL` for PHP 8.2–8.4+), Composer, and Node/npm availability.

### Phase 2: Core Infrastructure & Database Layer
Read [architecture-and-schema.md](./references/architecture-and-schema.md), then implement:
1. Main plugin bootstrap with activation/deactivation hooks, `load_plugin_textdomain()`, and opt-in cleanup in `uninstall.php`.
2. Custom database tables via `dbDelta()` with version-tracked migrations (`<prefix>_db_version`):
   - `{prefix}_translations` (sha256 source hash, locale, context, `is_manual` lock, status)
   - `{prefix}_glossary` (source term, target term, locale, `lock_term`, `case_sensitive`)
   - `{prefix}_jobs` (async bulk queue state, counters, retry metadata)
   - `{prefix}_logs` (character/token estimates, API diagnostics, 30-day auto-pruning)
3. Encrypted BYOK credential storage (`Crypto.php` using `AES-256-GCM` with `AUTH_KEY . SECURE_AUTH_KEY`, never leaked to frontend/REST).
4. Multilingual URL routing (`/en/`, `/id/`, query fallback `?lang=en`), `determine_locale` hook, canonical URLs, and `<link rel="alternate" hreflang="...">` tags.

### Phase 3: BYOK AI Engine, Tokenizer & Async Queue
Read [ai-providers-and-engines.md](./references/ai-providers-and-engines.md) and [html-tokenizer-pattern.php](./examples/html-tokenizer-pattern.php), then implement:
1. `ProviderInterface` and concrete BYOK adapters using `wp_safe_remote_post()` + `wp_http_validate_url()`:
   - **GeminiAdapter** (Google Gemini REST API — Free & Paid tiers, structured JSON output)
   - **DeepLAdapter** (auto-detects `:fx` Free vs Pro endpoints, `tag_handling=html`)
   - **OpenAICompatibleAdapter** (OpenAI, OpenRouter, Groq, custom self-hosted endpoints)
   - **LibreTranslateAdapter** (optional self-hosted fallback)
2. **Markup & Placeholder Shield (`HtmlTokenizer.php`):**
   - Protect shortcodes, Gutenberg block comments, `printf` placeholders (`%s`, `%1$d`), URLs, `<script>`/`<style>`/`<code>`/`<pre>`, and locked glossary terms.
   - **PHP 8.2–8.4+ Rule:** Never use `utf8_encode()` or `mb_convert_encoding(..., 'HTML-ENTITIES', 'UTF-8')`. Follow [html-tokenizer-pattern.php](./examples/html-tokenizer-pattern.php).
3. **Glossary & Brand Voice Prompt Builder (`PromptBuilder.php`):**
   - Support natural Indonesian tones (Formal Bisnis, Ramah UMKM, Santai, Akademis) and global locales.
4. **Background Queue Worker (`QueueWorker.php`):**
   - Action Scheduler (`as_schedule_single_action`) if available, otherwise WP-Cron + Admin AJAX heartbeat fallback with HTTP 429 exponential backoff and pause/resume/cancel controls.

### Phase 4: Full Feature Modules
Read [features-full-spec.md](./references/features-full-spec.md) and [mo-binary-compiler.php](./examples/mo-binary-compiler.php), then implement all 5 production modules:
1. **Content & Page Builder Translator:** Posts, Pages, CPTs, Taxonomies, Menus, Widgets, Gutenberg blocks, and Elementor `_elementor_data` recursive JSON translator.
2. **WooCommerce Translator:** Product titles, descriptions, short descriptions, attributes, variations, categories, tags (strictly untouched prices/SKUs/stock/checkout callbacks).
3. **SEO Metadata Translator:** Yoast SEO, Rank Math, AIOSEO metadata, translated URL slugs, canonicals, and `hreflang`.
4. **Theme & Plugin `.po`/`.mo`/`.json` AI Translator:** Pure-PHP scanner, parser, AI batch translator, and `.mo`/Jed `.json` compiler writing safely to `WP_CONTENT_DIR . '/languages/<slug>/'` via `realpath()` boundary checks.
5. **Frontend Language Switcher:** Gutenberg Block, Shortcode, Menu Item, and optional Floating Pill with bundled local SVG flags and `< 5 KB` vanilla JS.

### Phase 5: Admin UI & REST API
Load **`wp-admin-ui-react`** skill and implement:
1. Authenticated WP REST API controller (`/wp-json/<slug>/v1/*`) with strict `permission_callback`, `args` schema validation/sanitization, and `X-WP-Nonce`.
2. Modular 7-tab React Admin SPA built with `@wordpress/scripts` and `@wordpress/components`, plus per-post sidebar MetaBox.

### Phase 6: Automated Verification, QA & Packaging
Load **`wp-plugin-qa-and-testing`** and **`wp-plugin-release-and-monetize`**, then verify:
1. Run the automated audit script:
   ```bash
   bash .agents/skills/wp-ai-translator-builder/scripts/verify-plugin.sh <plugin-dir>
   ```
2. Run all PHPUnit / pure-PHP unit tests under `E_ALL` (confirming zero warnings and zero PHP 8.2/8.4 deprecations).
3. Test activation, translation, caching, frontend routing, and clean uninstallation on a local WordPress instance.
4. Build the clean distribution `.zip` using `wp-plugin-release-and-monetize/scripts/build-release.sh`.
5. **Mandatory Storefront / Landing Page Sync (`AGENTS.md` Rule 0.6):** Whenever ANY plugin feature is added, changed, moved, or renamed, **automatically synchronize the Laravel Storefront landing pages** (`Laravel/resources/views/storefront/{home,features,pricing,about}.blade.php`, `Laravel/lang/id.json`, `Laravel/lang/en.json`, and `StorefrontNavigationTest.php`) in both ID & EN and verify `php artisan test` + `verify-laravel.sh` before closing the task — never wait for the user to ask manually.

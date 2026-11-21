# Architecture, Database Schema & Routing Specification

## 1. Plugin Directory Layout (PSR-4)

```text
<plugin-slug>/
├── <plugin-slug>.php              # Main plugin header & bootstrap
├── uninstall.php                  # Clean removal of options & custom tables (if opted in)
├── readme.txt                     # WordPress.org standard readme
├── composer.json                  # PSR-4 autoloading (no heavy runtime deps)
├── package.json                   # @wordpress/scripts for React Admin UI
├── src/
│   ├── Core/
│   │   ├── Plugin.php             # Singleton / service container
│   │   ├── Activator.php          # DB schema creation & rewrite flush
│   │   ├── Deactivator.php        # Cron cleanup & rewrite flush
│   │   ├── Crypto.php             # AES-256-GCM encryption for BYOK API keys
│   │   └── Settings.php           # Typed option wrapper with defaults
│   ├── Database/
│   │   ├── Schema.php             # dbDelta() definitions
│   │   ├── TranslationRepo.php    # CRUD + sha256 hash lookup + bulk upsert
│   │   ├── GlossaryRepo.php       # Glossary CRUD + CSV import/export
│   │   └── JobRepo.php            # Async queue job tracking
│   ├── Providers/
│   │   ├── ProviderInterface.php
│   │   ├── ProviderFactory.php
│   │   ├── GeminiAdapter.php
│   │   ├── DeepLAdapter.php
│   │   ├── OpenAICompatibleAdapter.php
│   │   └── LibreTranslateAdapter.php
│   ├── Engine/
│   │   ├── HtmlTokenizer.php      # Shields HTML, Gutenberg, shortcodes, %s placeholders
│   │   ├── PromptBuilder.php      # Builds system/user prompts with glossary & tone
│   │   ├── TranslationService.php # Orchestrates cache -> tokenize -> AI -> restore -> save
│   │   └── QueueWorker.php        # Action Scheduler / WP-Cron batch processor
│   ├── Integrations/
│   │   ├── ContentTranslator.php  # Posts, Pages, CPTs, Taxonomies, Menus
│   │   ├── ElementorTranslator.php# Recursive _elementor_data JSON text extractor
│   │   ├── WooCommerceTranslator.php # Products, variations, attributes, categories
│   │   ├── SeoTranslator.php      # Yoast SEO, Rank Math, AIOSEO, hreflang, slugs
│   │   └── GettextTranslator.php  # .pot/.po/.mo/.json scanner & compiler
│   ├── Frontend/
│   │   ├── Router.php             # /en/, /id/ URL rewriting & locale switching
│   │   ├── OutputFilter.php       # Filters post content, titles, nav menus, gettext
│   │   └── Switcher.php           # Shortcode, Gutenberg block, menu item, floating widget
│   └── Admin/
│       ├── AdminMenu.php          # Registers WP Admin menu & enqueues built React assets
│       ├── MetaBox.php            # Per-post/product "Translate with AI" sidebar panel
│       └── RestController.php     # /wp-json/<slug>/v1/* REST API endpoints
├── assets/
│   ├── src/                       # React/JSX + SCSS source
│   └── build/                     # Compiled production JS/CSS
└── languages/                     # Plugin's own i18n .pot/.po/.mo
```

---

## 2. Database Schema (`dbDelta`)

All table names use `$wpdb->prefix . '<short_prefix>_'`.

### A. Translations Cache Table (`translations`)
Stores every translated string/block keyed by `source_hash` + `target_locale` + `context` so unchanged content is **never re-translated**.

```sql
CREATE TABLE {prefix}_translations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    object_type VARCHAR(32) NOT NULL DEFAULT 'string',
    object_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    field_key VARCHAR(100) NOT NULL DEFAULT '',
    source_locale VARCHAR(16) NOT NULL,
    target_locale VARCHAR(16) NOT NULL,
    source_hash CHAR(64) NOT NULL,
    source_text LONGTEXT NOT NULL,
    translated_text LONGTEXT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'published',
    is_manual TINYINT(1) NOT NULL DEFAULT 0,
    provider VARCHAR(32) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_hash_locale_ctx (source_hash, target_locale, object_type, object_id, field_key),
    KEY idx_object_locale (object_type, object_id, target_locale),
    KEY idx_status (status)
) {charset_collate};
```

> **Critical Rule:** If `is_manual = 1` (the user edited the translation manually), automated bulk AI runs **must NOT overwrite it** unless the user explicitly checks "Overwrite manual edits".

### B. Glossary Table (`glossary`)
```sql
CREATE TABLE {prefix}_glossary (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    source_term VARCHAR(191) NOT NULL,
    target_term VARCHAR(191) NOT NULL,
    target_locale VARCHAR(16) NOT NULL,
    lock_term TINYINT(1) NOT NULL DEFAULT 0,
    case_sensitive TINYINT(1) NOT NULL DEFAULT 0,
    notes VARCHAR(255) NOT NULL DEFAULT '',
    PRIMARY KEY (id),
    UNIQUE KEY uniq_term_locale (source_term, target_locale)
) {charset_collate};
```

### C. Background Jobs Table (`jobs`)
```sql
CREATE TABLE {prefix}_jobs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    job_type VARCHAR(32) NOT NULL,
    target_locale VARCHAR(16) NOT NULL,
    total_items INT UNSIGNED NOT NULL DEFAULT 0,
    processed_items INT UNSIGNED NOT NULL DEFAULT 0,
    failed_items INT UNSIGNED NOT NULL DEFAULT 0,
    status VARCHAR(20) NOT NULL DEFAULT 'queued',
    payload LONGTEXT NULL,
    last_error TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_status (status)
) {charset_collate};
```

### D. Usage & Diagnostics Log Table (`logs`)
Tracks estimated input/output characters or tokens per provider and API errors (auto-pruned after 30 days).

---

## 3. BYOK Credential Encryption (`Crypto.php`)

Never store raw API keys in `wp_options` as plaintext, and **never** return the decrypted key to frontend/admin REST responses (return masked form like `AIza••••••9xQ` plus a `has_key: true` boolean).

- Derive a 32-byte key from `hash('sha256', AUTH_KEY . SECURE_AUTH_KEY, true)`.
- Encrypt using `openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag)` with random 12-byte `$iv`.
- Store `base64_encode($iv . $tag . $ciphertext)`.
- Gracefully fall back to `aes-256-cbc` + HMAC-SHA256 only if GCM is unavailable in the host PHP build.

---

## 4. Multilingual URL Routing & SEO (`Router.php`)

Support two URL modes (configurable in Settings):
1. **Subdirectory Prefix (Recommended for SEO):**
   - Default language (e.g., `id`): `https://example.com/produk/kopi/` (or optional `/id/` prefix)
   - Secondary language (e.g., `en`): `https://example.com/en/produk/kopi/` (or translated slug `/en/products/coffee/`)
2. **Query Parameter Fallback (Zero-config for tricky permalinks):**
   - `https://example.com/produk/kopi/?lang=en`

### Routing Implementation Rules
- Register rewrite rules on `init` using `add_rewrite_tag('%wpait_lang%', '([a-z]{2}(?:_[A-Z]{2})?)')`.
- Switch WordPress runtime locale via `determine_locale` / `locale` filter early so theme/plugin `.mo` and `.l10n.php` files load automatically for that request.
- Output `<link rel="alternate" hreflang="xx" href="..." />` and `x-default` in `wp_head` for every active language.
- Respect `rel="canonical"` per language version so search engines index each language without duplicate-content penalties.
- **Mandatory Router Bypass Allowlist (CRITICAL):** Never rewrite or redirect requests matching `/wp-admin`, `/wp-login.php`, `/wp-json`, `/wp-cron.php`, `/xmlrpc.php`, `wp_doing_ajax()`, `wp_doing_cron()`, `?wc-api=` (WooCommerce payment gateway webhooks like Midtrans/Tripay/Stripe!), or static asset extensions.
- **Page Cache Compatibility (LiteSpeed Cache, WP Rocket, W3TC, Cloudflare):** Never call `session_start()` on frontend; rely on unique language URLs (`/en/...`) so full-page caches serve each language cleanly at native speed. Never force-redirect search engine crawlers (`Googlebot`, `Bingbot`) via `Accept-Language`.
- **Versioned DB Upgrades:** Check `<prefix>_db_version` on `plugins_loaded` and run incremental `dbDelta()` / schema upgrades cleanly on version bump (works automatically after 1-click Pro updates without requiring deactivate/reactivate).

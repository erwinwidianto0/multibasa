# Full Commercial Feature Specification

A production-ready WordPress AI Translator must go far beyond basic post translation. Implement all 5 core modules cleanly with modular toggles so users only load what they need.

---

## Module 1: Content, CPT & Page Builder Translator
- **Supported Core Objects:** Posts, Pages, any registered public Custom Post Type (CPT), Categories, Tags, Custom Taxonomies, Navigation Menus, and Site Title/Tagline.
- **Gutenberg Support:** Translate inner text of blocks while preserving block JSON attributes and `<!-- wp:... -->` delimiters.
- **Elementor Support (`ElementorTranslator.php`):**
  - Read `_elementor_data` post meta (JSON tree); follow `examples/elementor-json-pattern.php`.
  - Recursively walk widgets, containers, and repeaters (`tabs`, `slides`, `icon_list`, `form_fields`) and extract only known translatable keys — **never** translate IDs, CSS colors, URLs, or layout settings.
  - **Critical WP Rule:** Whenever writing `_elementor_data` via `update_post_meta()`, wrap `wp_json_encode()` with `wp_slash()` so WordPress does not corrupt JSON escapes. Clear Elementor CSS cache on update.
- **Per-Post Editor MetaBox / Sidebar:**
  - Shows translation status per active language (Not Translated / Auto-Translated / Manually Edited / Outdated when source changed).
  - 1-click "Translate Now" button and "Edit Translation" modal side-by-side.

---

## Module 2: WooCommerce Deep Integration
- Automatically detected when `class_exists('WooCommerce')`.
- **HPOS Compatibility (Mandatory):** Declare `custom_order_tables` compatibility on `before_woocommerce_init` via `\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility()`.
- **Translatable Product Fields:**
  - Product Name (`post_title`), Full Description (`post_content`), Short Description (`post_excerpt`).
  - Product Categories, Product Tags, Global & Custom Attributes, and Variation Descriptions.
- **Bulk WooCommerce Filter:**
  - In the Bulk Translator UI, allow filtering products by category, stock status, or "Untranslated only".
- **Checkout & Cart Safety:**
  - Never alter product prices, SKUs, stock quantities, or payment gateway callbacks during translation.
  - Optional currency display helper hook so third-party multi-currency plugins sync with active language.

---

## Module 3: SEO & Multilingual Indexing (`SeoTranslator.php`)
- **Plugin Integrations:**
  - **Yoast SEO:** `_yoast_wpseo_title`, `_yoast_wpseo_metadesc`, `_yoast_wpseo_focuskw`, `_yoast_wpseo_opengraph-title`, `_yoast_wpseo_opengraph-description`.
  - **Rank Math:** `rank_math_title`, `rank_math_description`, `rank_math_focus_keyword`, `rank_math_facebook_title`, `rank_math_facebook_description`.
  - **AIOSEO:** Title & description metadata.
- **Translated Slugs:**
  - Optional AI-generated SEO-friendly URL slug per language (sanitized via `sanitize_title()`), stored in a slug lookup index and resolved in `Router.php`.
- **Technical SEO:**
  - Automatic `<link rel="alternate" hreflang="...">` and `x-default` in `<head>`.
  - Correct `<html lang="...">` (and `dir="rtl"` for RTL languages) via `language_attributes` filter.

---

## Module 4: Theme & Plugin String Translator (`.po` / `.mo` / `.l10n.php` / `.json`)
This is a major selling point for Indonesian WordPress agencies and freelancers (an AI-powered upgrade to Loco Translate):

- **Scanner:** List all installed Themes and Plugins, detect their `Text Domain`, and locate existing `.pot` or `.po` files.
- **Parser & Compiler (WordPress 6.4–6.8+):**
  - Pure-PHP `.po` parser (`examples/po-parser-pattern.php`), `.mo` binary compiler, **and WordPress 6.5+ `.l10n.php` Performant Translations compiler** (`examples/mo-binary-compiler.php`) — zero external system binaries like `msgfmt` required.
  - Also supports WordPress Jed `.json` script translation files for Gutenberg/WooCommerce Blocks.
- **Safe Save Location & WP 6.5+ Hook:**
  - Save compiled `.mo` and `.l10n.php` files strictly into `WP_CONTENT_DIR . '/languages/<slug>/'` (validated via `realpath()`) and hook **both** `load_translation_file` (WP 6.5+) and `load_textdomain_mofile` so **theme/plugin updates never wipe user translations** and WordPress 6.5+ does not bypass `.mo` overrides.
- **AI Auto-Translate UI:**
  - Filter strings by *Untranslated*, *Fuzzy*, or *Translated*.
  - 1-click "Auto-Translate Missing Strings with AI" using the async queue while preserving `%s`, `%1$d`, and plural forms (`msgid_plural`).
  - Inline manual editing + Save & Compile `.mo` + `.l10n.php` in one click.

---

## Module 5: Frontend Language Switcher & UX
- **4 Placement Options:**
  1. Gutenberg Block (`wpait/language-switcher`)
  2. Shortcode (`[wpait_switcher style="dropdown|inline|flags"]`)
  3. WordPress Navigation Menu item
  4. Optional Floating Switcher (bottom-left / bottom-right pill)
- **Customization:**
  - Show/hide SVG flags (bundled locally—no external CDN requests), native language names (e.g., `Bahasa Indonesia`, `English`), or ISO codes (`ID`, `EN`).
  - Optional browser language auto-detection banner (non-intrusive bar, never forced redirect that breaks Googlebot).
- **Performance:**
  - Zero jQuery, `< 5 KB` vanilla JS + CSS, loaded only when switcher is rendered.

---

## Commercialization & Freemium Gating (Optional Architecture)
If building for **Freemium (WordPress.org + Pro)**:
- Keep a clean `License::is_pro(): bool` gate.
- **Free Version (WordPress.org):** Unlimited manual translations, 1–2 target languages, single-post AI translate (BYOK), basic switcher, `.po/.mo` viewer & manual editor.
- **Pro Version (Paid License via Freemius / Mayar / Custom Server):** Unlimited languages, Bulk Async Translator, WooCommerce + Elementor deep sync, SEO Meta & Slug translation, `.po/.mo` 1-click AI auto-translate, Glossary & Brand Voice, and priority updates.

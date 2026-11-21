---
name: wp-admin-ui-react
description: >-
  Use this skill when building or refining the WordPress Admin React SPA
  (@wordpress/scripts, @wordpress/components, @wordpress/api-fetch), the
  per-post Editor Translation Sidebar, the Gutenberg Language Switcher block,
  or the lightweight vanilla JS frontend floating language switcher.
---

# WordPress Admin React SPA & Frontend Switcher UI

Use this skill for all frontend, WP Admin, and Gutenberg block development in the WordPress AI Translator plugin.

## Core Engineering & Visual Craft Rules
0. **Read the Design System First (Mandatory):** Before writing any JSX, CSS/SCSS, or template markup, read [design-system-and-ux.md](./references/design-system-and-ux.md). Strictly enforce its Anti-AI-Slop rules (no purple/pink neon gradients, no emojis in buttons/headings, 90% clean neutral surfaces + 1 disciplined accent `#0F766E`, crisp `1px` borders, `tabular-nums` for counters, 3-step first-run onboarding card, and direct human copywriting).
1. **Native WordPress Stack Only:** Use `@wordpress/scripts`, `@wordpress/element`, `@wordpress/components`, `@wordpress/api-fetch`, and `@wordpress/i18n`. Never bundle jQuery or external CSS CDNs.
2. **Strict Scoped Enqueuing:** Enqueue admin assets **only** on the plugin's own `$hook_suffix` screen (using the auto-generated `index.asset.php` for dependencies & cache-busting version hash).
3. **REST Authentication:** Configure `apiFetch` with WordPress's built-in nonce middleware (`wp_localize_script` passes `restUrl`, `nonce`, `siteLocale`, and `isPro`—**never** pass API keys!).
4. **Full i18n Ready:** Wrap every user-visible string in `__('...', '<text-domain>')` and attach `wp_set_script_translations()`.
5. **Accessible & Responsive:** Every interactive control uses semantic HTML, visible focus outlines, ARIA labels, and works cleanly on WordPress Admin desktop & tablet viewports.

---

## Admin SPA Architecture (7 Core Tabs + Pro License Tab)

Organize `assets/src/admin/` cleanly:
```text
assets/src/admin/
├── index.js                 # Mounts <App /> into #wpait-admin-root
├── App.jsx                  # Header + TabPanel / Router + Global Notice Snackbars
├── api/client.js            # Typed apiFetch wrappers for /wp-json/<slug>/v1/*
├── tabs/
│   ├── DashboardTab.jsx     # KPI cards (Translated Items, Cache Hit %, Est. Chars Saved, Recent Jobs)
│   ├── LanguagesTab.jsx     # Default locale, target languages picker, URL mode (/en/ vs ?lang=en)
│   ├── ProvidersTab.jsx     # BYOK forms (Gemini, DeepL, OpenAI/OpenRouter, LibreTranslate) + "Test Connection"
│   ├── BulkTranslateTab.jsx # Filter by Post Type / WooCommerce / Untranslated + Live Progress Bar + Pause/Resume
│   ├── GettextTab.jsx       # Theme/Plugin selector, .po string search/filter, inline edit, "1-Click AI Translate & Compile .mo/.l10n.php"
│   ├── GlossaryTab.jsx      # Glossary CRUD table, lock_term toggle, Brand Voice preset selector, CSV Import/Export
│   ├── SwitcherTab.jsx      # Live preview of Dropdown / Inline / Floating Pill + Flag/Label/Position settings
│   └── LicenseTab.jsx       # (Pro edition only; loaded when isProBuild) License Key Activate/Deactivate, Domain Quota (e.g. 2/5), Expiry Badge, Update Check & Agency White-Label panel
└── styles/admin.scss        # Scoped under .wpait-admin (never leaks into WP core styles)
```

### Live Async Queue UX (Bulk & Gettext Tabs)
- Start job via `POST /jobs/start` → receives `job_id`.
- Poll `GET /jobs/{id}` every `2500ms` (with automatic `POST /jobs/{id}/tick` AJAX fallback when WP-Cron is disabled on localhost/shared hosting).
- Render accessible progress bar (`processed_items / total_items`), Pause/Resume/Cancel buttons, and expandable error log drawer if any item hits rate limits.

---

## Per-Post / Product Translation Panel
- For Gutenberg (`enqueue_block_editor_assets`): register a `PluginDocumentSettingPanel` (`@wordpress/edit-post` / `@wordpress/editor`) showing per-language status badges (*Untranslated*, *AI Translated*, *Manual*, *Outdated*), 1-click "Translate with AI", and side-by-side manual edit modal.
- For Classic Editor & WooCommerce Products: register a clean PHP MetaBox mounting the same compact React status widget.

---

## Frontend Language Switcher (`< 5 KB` Vanilla JS + CSS)
1. **Gutenberg Dynamic Block** (`assets/src/blocks/language-switcher/`):
   - `block.json` (`apiVersion: 3`, supports style `dropdown | inline | flags`, `showFlags`, `showNativeName`).
   - `render.php` renders escaped HTML on the server using `Router::get_language_urls()` so URLs are always SEO-crawlable `<a href="..." hreflang="...">` links (never JS-only redirects!).
2. **Shortcode & Floating Pill:**
   - Reuse the exact same server-rendered template partial (`Switcher::render( $args )`).
   - Load local SVG flags from `assets/flags/*.svg` (zero remote requests).
   - Vanilla JS handles dropdown toggle + Escape key + outside-click close (`< 1.5 KB` minified).

---

- **Locale Catalog, RTL & Local SVG Flags Reference:** Read [locales-rtl-and-flags.md](./references/locales-rtl-and-flags.md) before building the Languages tab or Switcher CSS (use CSS Logical Properties so RTL languages like Arabic work out-of-the-box).

## Build & Verification
```bash
cd <plugin-dir> && npm install && npm run build && npm run build:blocks
```
Verify `assets/build/admin/index.asset.php` and `assets/build/blocks/language-switcher/block.json` exist and contain zero console warnings on WP Admin load.

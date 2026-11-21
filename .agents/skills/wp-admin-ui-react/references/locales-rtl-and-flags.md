# Supported Locales, RTL Styling & Local SVG Flag Rules

## 1. Priority Locale Catalog (Indonesia + Global)

| WP Locale | URL Code | Native Name | Direction | Default AI Prompt Hint |
| :--- | :--- | :--- | :--- | :--- |
| `id_ID` | `id` | Bahasa Indonesia | LTR | Natural, modern Indonesian (KBBI-aware, avoid stiff word-for-word phrasing) |
| `en_US` | `en` | English | LTR | Clear, natural international English |
| `ms_MY` | `ms` | Bahasa Melayu | LTR | Natural Standard Malay (Malaysian usage, distinct from Indonesian idioms) |
| `ar` | `ar` | العربية | **RTL** | Modern Standard Arabic (`dir="rtl"`) |
| `ja` | `ja` | 日本語 | LTR | Polite business Japanese (Desu/Masu form unless casual tone selected) |
| `ko_KR` | `ko` | 한국어 | LTR | Natural polite Korean (해요체) |
| `zh_CN` | `zh` | 简体中文 | LTR | Natural Simplified Chinese |
| `fr_FR` | `fr` | Français | LTR | Natural French |
| `de_DE` | `de` | Deutsch | LTR | Natural German |
| `es_ES` | `es` | Español | LTR | Neutral Spanish |
| `nl_NL` | `nl` | Nederlands | LTR | Natural Dutch |
| `jv_ID` | `jv` | Basa Jawa | LTR | Respectful Javanese (Ngoko Alus / Krama Madya per tone preset) |
| `su_ID` | `su` | Basa Sunda | LTR | Polite Sundanese (Lemes / Loma per tone preset) |

---

## 2. RTL (Right-to-Left) Language Support

When the active locale is RTL (e.g., `ar`, `he_IL`, `fa_IR`):
1. Ensure `<html dir="rtl" lang="ar">` is emitted via WordPress's `locale` + `language_attributes` filter (switching WP locale cleanly handles `is_rtl()` automatically when core/locale metadata is active; add an explicit fallback filter on `language_attributes` if the RTL language pack isn't installed yet).
2. Write frontend switcher CSS using **CSS Logical Properties** (`margin-inline-start`, `padding-inline-end`, `inset-inline-end`) instead of hardcoded `left`/`right`, so both LTR and RTL render flawlessly without duplicate stylesheets.

---

## 3. Local SVG Flags (Zero External CDNs)
- Bundle minimal, clean geometric `<svg viewBox="0 0 24 16">` flags in `assets/flags/{code}.svg` (all GPL-compatible, `< 600 bytes` each).
- Never load flags from `flagcdn.com`, `jsdelivr`, or `unpkg` (violates WordPress.org external asset guidelines and breaks offline/intranet sites).
- Always render flags with `aria-hidden="true"` alongside visible or screen-reader language labels (`Bahasa Indonesia`, `English`) so accessibility audits pass 100%.

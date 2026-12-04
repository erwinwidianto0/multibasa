# 04 — On-Page SEO & Content Strategy Audit

## 1. Status Audit SEO On-Page (Lokal Branch V3 & Production Live)
- **Title & Meta Description:** `135/135` halaman utama (9 tipe × 15 bahasa) lolos `StorefrontSeoMetaTest` (`title <= 65c`, `desc 50-160c` / `30-160c` CJK, `1` H1 tunggal, unik per locale, `0` em-dash). Di production live, `0` halaman memiliki `title > 65c` dan hanya `1` artikel `fr` (Panduan #9) yang memiliki `desc = 165c`.
- **Sinkronisasi Metadata, Sitemap & Schema:** `SeoSettingsService::DEFAULT_SITE_TITLE`, `DEFAULT_SITE_DESCRIPTION`, `storefrontPages()`, `htmlSitemapData()`, `buildGlobalSchemas()`, `footer.tagline`, dan `lang/*.json` kini 100% konsisten tanpa kontradiksi klaim.
- **Internal Linking:**
  - `Homepage -> /fitur -> /harga -> /download` (terverifikasi, 0 dead link).
  - `/fitur -> 7 panduan teknis spesifik + /harga + /download`.
  - Footer: `"Keamanan & Privasi"` diperbaiki ke `/privacy#security`; `"Standar WordPress.org"` ke `/terms#license`; 4 tautan panduan di footer terhubung langsung ke URL panduan aktif (tidak lagi memakai anchor mati `#byok`, `#seo`, `#gettext`, `#security`).
  - Artikel panduan -> artikel terkait (`#related-guides`), prev/next tanpa `href="#"` mati, serta CTA Download & Harga di sidebar TOC.
  - Orphan pages: `0` di production (`crawl-v3-prod.json`).

## 2. Keyword Cluster Strategy (Zero Cannibalization)

| Cluster | Kata Kunci Utama | Target URL | Intent | Status |
|---|---|---|---|---|
| **Cluster 1 — WordPress Multilingual** | Plugin WordPress Multibahasa, Plugin Translate WordPress, Plugin Terjemahan WordPress Gratis | `/` (primer), `/fitur` (sekunder) | Navigational / Download | `PASS` |
| **Cluster 2 — AI Translation** | AI Translation WordPress, WordPress AI Translation Plugin, WordPress BYOK Translation, Translate WordPress with Gemini API | `/fitur#ai-translation`, `/panduan/byok-konfigurasi-ai` | Commercial / Informational | `PASS` (Perlu sinkronisasi teks model Guide #2 di DB prod) |
| **Cluster 3 — Multilingual SEO** | WordPress Multilingual SEO, Translate URL Slug WordPress, WordPress Hreflang, WordPress Multilingual Indexing | `/fitur#multilingual-seo`, `/fitur#translated-url-slugs`, `/panduan/seo-hreflang-sitemaps` | Informational / Technical | `PASS` |
| **Cluster 4 — Product Features** | WordPress Live Translation Editor, WordPress Custom Translation, Elementor Translation Plugin, WooCommerce Translation Plugin | `/fitur#live-editor`, `/fitur#custom-translate`, `/fitur#elementor`, `/fitur#woocommerce`, `/panduan/elementor-zero-breakage`, `/panduan/woocommerce-hpos` | Commercial / Product Evaluation | `PASS` |

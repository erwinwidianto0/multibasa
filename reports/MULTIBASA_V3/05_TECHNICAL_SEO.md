# 05 — Technical SEO, Caching & Live Production Verification

## 1. Live Production vs Repository & Cache Verification (Section 3)
Pengujian langsung ke origin publik `https://multibasa.com` (2026-12-04 15:52 WIB) dibandingkan dengan repository:
- **Status Deploy Saat Ini:** Production menjalankan commit **`9e26d5c` (V2)**; build assets yang dimuat live (`/build/assets/app-BT76_Rpp.css`, `/build/assets/app-j1UZobxy.js`, `/build/assets/home-stage-rUna9pLf.css`) cocok dengan `main`, sedangkan perbaikan **V3** berada terisolasi pada branch `improvement/multibasa-v3` (**belum live di production**).
- **HTTP Headers & Cache Behavior (Actual Live GET):**
  - `/`, `/fitur`, `/harga`, `/tentang`, `/panduan`, `/sitemap`, `/terms`, `/privacy`: `HTTP 200`, `Cache-Control: max-age=300, public, s-maxage=600`, `X-LiteSpeed-Cache-Control: public, max-age=300`, `Set-Cookie: absent` (aman untuk shared cache).
  - `/kontak`, `/login`, `/register`: `HTTP 200`, `Cache-Control: no-cache, private`, `Set-Cookie: present` (aman untuk CSRF & sesi).
  - `Cf-Cache-Status: DYNAMIC`: Cloudflare saat ini tidak meng-cache HTML secara default (diperlukan Cloudflare Cache Rule opsional bila ingin edge caching). `ETag` terdeteksi di origin lokal (`255` halaman di `crawl-v3-local.json`), tetapi dilepas oleh Cloudflare proxy saat kompresi edge pada mode `DYNAMIC`.
  - **Self-Healing Redirect Loop Terbukti Live:** Seluruh **8 URL** di `guide-sitemap.xml` yang sebelumnya `301` loop kini merespons **`HTTP 200`** di production live (`225/225` sitemap URL = `200 OK`).

## 2. Indexability, Multilingual SEO & Structured Data

| Komponen | Hasil Audit | Status |
|---|---|---|
| `robots.txt` | `200 OK`, mengizinkan `/`, memblokir area privat/auth/checkout, merujuk `sitemap_index.xml` & `llms.txt`. | `PASS` |
| XML Sitemaps (`sitemap_index.xml`, `page-sitemap.xml`, `guide-sitemap.xml`, `category-sitemap.xml`) | `225/225` URL production = `200 OK`; `149/149` URL lokal = `200 OK`. `/sitemap.xml` -> `301` ke `/sitemap_index.xml`. | `PASS` |
| Canonical Tags | Self-referencing valid pada 100% halaman indexable (diverifikasi di 135 halaman utama × 15 bahasa). | `PASS` |
| Multilingual Hreflang | `16` tag resiprokal (`15` bahasa + `x-default`) pada seluruh 9 tipe halaman termasuk `/terms` dan `/privacy` (`0` halaman indexable tanpa hreflang). | `PASS` |
| SearchAction (`WebSite` JSON-LD) | Target `/panduan?q={search_term_string}` kini benar-benar memfilter artikel di server & klien (`StorefrontController::docs` + `blog-grid.js`). | `PASS` |
| Structured Data JSON-LD | `Organization` (deskripsi tersinkron ke `DEFAULT_SITE_DESCRIPTION`/`home.meta_description`), `WebSite`, `SoftwareApplication` (`operatingSystem: WordPress 6.4+, PHP 8.0+`, tanpa rating/review palsu), `BreadcrumbList`, `TechArticle`/`HowTo`, `FAQPage`, `CollectionPage`. | `PASS` |
| Payload Size `/panduan` | Turun dari `212.756` byte (live production) menjadi `80.386` byte (branch V3 lokal, `-62,2%`) berkat pemisahan DOM Archive vs Reader & penghapusan `contentHtml` dari JSON index. | `PASS` |
| Core Web Vitals (CrUX / Lighthouse Field) | Tidak ada akses Lighthouse CLI / PageSpeed API / GSC di sandbox ini — angka LCP/INP/CLS lapangan **tidak dikarang**. | `BLOCKED` |
| Google Search Console Indexation | Membutuhkan akses akun GSC pemilik domain. | `BLOCKED` |

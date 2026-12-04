# CHANGELOG — MULTIBASA.COM V3 (`improvement/multibasa-v3`)

## [2026-12-04] Branch `improvement/multibasa-v3`

### Ringkasan Perubahan
- **Pemisahan Total Archive vs Detail Panduan (P1):** Memisahkan `docs.blade.php` menjadi `partials/docs-archive.blade.php` dan `partials/docs-reader.blade.php`, menambahkan filter `?q=` & `?category=` di `StorefrontController::docs()`, menghapus `contentHtml`/`toc` dari JSON index (`/panduan` turun `-62,2%` dari `212.756` -> `80.386` byte), dan merefaktor `blog-grid.js` (termasuk perbaikan bug TDZ `initialActiveSlug`).
- **Perbaikan Tautan Footer & Anchor Legal (P1):** Mengarahkan `"Keamanan & Privasi"` dari `/panduan#security` ke `/privacy#security` (`id="security"` di `legal.blade.php`), `"Standar WordPress.org"` ke `/terms#license`, serta menyelesaikan 4 tautan panduan footer secara dinamis melalui cache slug-only bebas konflik hostname.
- **Penghapusan Klaim Universal & Sinkronisasi Sitemap/Schema (P1/P2):** Memperbarui `SeoSettingsService.php` (`DEFAULT_SITE_*`, `storefrontPages()`, `htmlSitemapData()`, `buildGlobalSchemas()`), `GuideSeeder.php`, dan `36` kunci copy di seluruh `15` berkas `Laravel/lang/*.json` (`3.604` kunci identik per bahasa, `0` em-dash pada auth & storefront).
- **Transparansi Kalkulator Harga & Matriks AI (P2):** Menambahkan catatan asumsi ilustrasi, tanggung jawab biaya API BYOK, dan tanggal verifikasi **Desember 2026** pada `pricing.blade.php` dan `features.blade.php`, serta mempertegas perbedaan **Custom Translate** vs **Live Editor** dan konsistensi **11 modul inti**.
- **Pengujian & Dokumentasi:** Menambahkan 3 regression test V3 di `WebsiteAuditRegressionTest.php`, memperbarui `StorefrontNavigationTest.php`, `AGENTS.md`, `ROADMAP-A-TO-Z.md`, `roadmap.html`, dan menerbitkan 13 laporan V3 di `reports/`.

### Daftar Berkas Kode yang Dimodifikasi / Ditambahkan

| Status | File |
|---|---|
| `M` | `.agents/ROADMAP-A-TO-Z.md` |
| `M` | `AGENTS.md` |
| `M` | `Laravel/app/Http/Controllers/StorefrontController.php` |
| `M` | `Laravel/app/Services/Seo/SeoSettingsService.php` |
| `M` | `Laravel/database/seeders/GuideSeeder.php` |
| `M` | `Laravel/lang/ar.json` |
| `M` | `Laravel/lang/de.json` |
| `M` | `Laravel/lang/en.json` |
| `M` | `Laravel/lang/es.json` |
| `M` | `Laravel/lang/fr.json` |
| `M` | `Laravel/lang/hi.json` |
| `M` | `Laravel/lang/id.json` |
| `M` | `Laravel/lang/it.json` |
| `M` | `Laravel/lang/ja.json` |
| `M` | `Laravel/lang/ko.json` |
| `M` | `Laravel/lang/pt.json` |
| `M` | `Laravel/lang/ru.json` |
| `M` | `Laravel/lang/th.json` |
| `M` | `Laravel/lang/tr.json` |
| `M` | `Laravel/lang/zh.json` |
| `D` | `Laravel/public/build/assets/app-j1UZobxy.js` |
| `D` | `Laravel/public/build/assets/blog-grid-Dm4Pu4QI.js` |
| `D` | `Laravel/public/build/assets/home-stage-B41s92zk.js` |
| `M` | `Laravel/public/build/manifest.json` |
| `M` | `Laravel/resources/js/modules/blog-grid.js` |
| `M` | `Laravel/resources/views/layouts/app.blade.php` |
| `M` | `Laravel/resources/views/storefront/docs.blade.php` |
| `M` | `Laravel/resources/views/storefront/features.blade.php` |
| `M` | `Laravel/resources/views/storefront/legal.blade.php` |
| `M` | `Laravel/resources/views/storefront/pricing.blade.php` |
| `M` | `Laravel/tests/Feature/StorefrontNavigationTest.php` |
| `M` | `Laravel/tests/Feature/WebsiteAuditRegressionTest.php` |
| `M` | `roadmap.html` |
| `A` | `Laravel/public/build/assets/app-Cgzcbs0w.js` |
| `A` | `Laravel/public/build/assets/blog-grid-Bo4pcfoh.js` |
| `A` | `Laravel/public/build/assets/home-stage-DUcwCAjw.js` |
| `A` | `Laravel/resources/views/storefront/partials/docs-archive.blade.php` |
| `A` | `Laravel/resources/views/storefront/partials/docs-reader.blade.php` |

### Hasil Pengujian
- `verify-laravel.sh Laravel`: **`186 passed (82.413 assertions)`**, `0 failed`, `0 failure(s), 1 warning(s)`.
- `php tests/multibasa/run-tests.php`: **`60 passed, 0 failed`**.
- `npm run build`: bersih (`3.27s`), `0` `public/hot`.
- Local crawl `crawl-v3-local.json`: `0` sitemap non-200, `0` `archive_with_reader_dom`, `0` `/panduan#security`, `272/272` `/privacy#security`, `0` broken assets.
- Browser QA (`1440px`/`768px`/`390px`, `id` & `ar` RTL): `0` console error, `0` horizontal overflow.

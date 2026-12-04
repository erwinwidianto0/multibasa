# 08 — Regression Testing & QA Report (V4)

Semua pengujian dijalankan pada branch **`improvement/multibasa-v4`** setelah seluruh perbaikan P1, P2, 15-locale sync, dan build aset selesai.

## 1. Automated Backend, Security & SEO Test Suites

| Suite / Command | Cakupan | Hasil Aktual | Status |
|---|---|---|---|
| `bash .agents/skills/laravel-license-server/scripts/verify-laravel.sh Laravel` | PHP 8.2 lint (`244` file), deprecation scan, security audit, secret scan, full PHPUnit (`187` tests: Functional, Auth, Checkout, Portal, Admin, SEO, Sitemap, 15-Locale Zero-Miss, V3/V4 Regression, 11-Card Feature Screenshots, Route Cache Boot) | **`187 passed (83.625 assertions)`**, `0 failed`, `45.62s`, `0 failure(s)` | `PASS` |
| `/Applications/XAMPP/xamppfiles/bin/php tests/multibasa/run-tests.php` | WP Plugin unit tests (`Crypto`, `GeminiAdapter` termasuk deprecated `gemini-4-argon` -> `gemini-4-carbon`, `Router`, `SeoTranslator`, `HtmlTokenizer`, `PoMoCompiler`, `Settings`, `Switcher`, `Analytics`, `ExportImport`, `LiveEditor`) | **`60 passed, 0 failed`** | `PASS` |
| `bash .agents/skills/wp-ai-translator-builder/scripts/verify-plugin.sh wordpress/wp-content/plugins/multibasa` | PHP 8.2 lint (`69` file), WP 6.7+ security/SQL/superglobal audit, WordPress.org structure, frontend build | **`0 failure(s), 0 warning(s)`** | `PASS` |
| `npm run build` (Laravel Vite) & `build-release.sh --edition=both` (WP Free + Pro) | Compile CSS/JS (`app-CQ-az3Bx.css`), 11/11 studio PNGs (`1600×1000`), WP SPA (`index.js` 547 KiB), `.pot` (`107` strings), dual ZIP `dist/` + `Laravel/dist/` | `multibasa-1.0.0.zip` (`540K`) + `multibasa-pro-1.0.0.zip` (`428K`) + `release-manifest.json` bersih, nol `public/hot` | `PASS` |

## 2. Browser QA Functional & Multi-Viewport Responsive Audit (`http://localhost/ide/Laravel/public`)
Diverifikasi oleh Browser QA (`visited_origins: http://localhost`, `0` console error, `0` failed network requests):

| Pengujian | Desktop (`1440×900`) | Tablet (`768×1024`) | Mobile (`390×844`) | Hasil |
|---|---|---|---|---|
| **Footer Legal Links** (`/`, `/tentang`, `/fitur`, `/harga`, `/panduan`, `/kontak`, `/login`, `/register`) — 4 tautan unik (`/privacy`, `/terms`, pedoman resmi `developer.wordpress.org`, `/sitemap`), nol duplikat `Keamanan & Privasi` | `1440/1440` (0px overflow) | `768/768` (0px overflow) | `390/390` (0px overflow) | `PASS` |
| **Grid 11 Kartu Fitur (`/fitur`)** — 11/11 screenshot studio `1600×1000` (`HTTP 200`), 5 pasangan kartu 01–10 seragam (`0px` selisih tinggi per baris: `736.74px`, `689.07px`, `694.49px`, `673.37px`, `652.24px`), Kartu 11 split 2 kolom (`1120×400.37px`) | `1440/1440` (0px overflow) | `768/768` (0px overflow) | `390/390` (0px overflow) | `PASS` |
| **Compatibility Matrix** (`/fitur#compatibility-matrix`) — 7 baris `Teruji`, Divi/Bricks `Belum diuji internal`, nol klaim universal | `1440/1440` | `768/768` | `390/390` (tabel scroll mulus di dalam wrapper `350px`) | `PASS` |
| **Kalkulator Penghematan** (`/harga`) — klik 3 preset (`50k`/`200k`/`1M`): `~Rp 206.000` -> `~Rp 239.000` -> `~Rp 401.000`; `#calc-meta-scope` & `#calc-meta-tokens` terbarui dinamis; link `ai.google.dev/gemini-api/docs/pricing` & `4 Desember 2026` tampil | `1440/1440` | `768/768` | `390/390` | `PASS` |
| **Keamanan API Key** (`/tentang`) — sinkron dengan `/privacy`, nol kalimat *"tidak pernah dikirim ke server pihak ketiga"* | `1440/1440` | `768/768` | `390/390` | `PASS` |
| **HTML Sitemap** (`/sitemap`) — deskripsi V4 tepat, memuat `/privacy` & `/terms`, tanpa `/login`/`/register` | `1440/1440` | `768/768` | `390/390` | `PASS` |
| **Multilingual & RTL** (`/en/features` LTR & `/ar/المميزات` RTL `dir="rtl"`) | `1440/1440` | `768/768` | `390/390` | `PASS` |

> **Catatan jujur:** Tidak ada transaksi nyata dan tidak ada email eksternal dikirim selama pengujian; pengujian form kontak, login, register, download, dan pricing CTA divalidasi melalui PHPUnit (`ContactFormAndInboxTest`, `StorefrontNavigationTest`, `UserEmailVerificationTest`, `ManualBankTransferFlowTest`).

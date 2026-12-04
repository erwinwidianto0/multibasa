# 10 — Deployment & Rollback Checklist (`improvement/multibasa-v4`)

> **Status:** Merge `improvement/multibasa-v4` ke `main` + dual-push (`origin` & `laravel-deploy`) telah diotorisasi setelah perbaikan grid 11 kartu `/fitur` selesai; deploy cPanel (`git pull`) dan sinkronisasi artikel DB production via MCP tetap dijalankan manual oleh pemilik server / menunggu izin terpisah.

## A. Pre-Deploy & Merge
1. Merge `improvement/multibasa-v4` ke `main` (`git checkout main && git merge --ff-only improvement/multibasa-v4`).
2. Push monorepo: `git push origin main`.
3. Push Laravel standalone: `git subtree push --prefix=Laravel laravel-deploy main`.

## B. Deploy di Server Production cPanel (`/home/sasanali/multibasa-laravel`)
```bash
cd ~/multibasa-laravel
git pull origin main
php artisan optimize:clear
php artisan config:cache && php artisan route:cache && php artisan view:cache
```
*(Bila aset `public/build/` atau `public/images/plugin-screens/` disalin manual ke `public_html/`, sinkronkan `public/build/manifest.json`, `public/build/assets/app-CQ-az3Bx.css`, serta 6 PNG baru di `public/images/plugin-screens/`: `auto-translate-wizard.png`, `multilingual-seo.png`, `elementor-integration.png`, `woocommerce-integration.png`, `translation-analytics.png`, `developer-tools.png`.)*

## C. Sinkronisasi Artikel Panduan di DB Production (Opsional via MCP `multibasa-guides`, Menunggu Otorisasi)
1. Update Guide #2 (`byok-konfigurasi-ai`) + 14 terjemahan: hapus `gemini-2.5-flash`, `gemini-3-flash`, `15 Request Per Minute`, `jutaan token`; isi endpoint `POST /v1/interactions`, header `x-goog-api-key`, status model aktif/deprecated (`gemini-4-argon` deprecated 15 Des 2026), rate limits dinamis, & tanggal verifikasi `4 Desember 2026`.
2. Update Guide #7 (`performance-token-shielding`) + 14 terjemahan: hapus klaim `0ms JS Overhead` & `< 5ms`, ganti penjelasan arsitektur server-side V4.
3. Update Guide #8 (`panduan-lengkap-setup-wizard-multibasa`), Guide #1 (`quickstart-instalasi`), & Guide #6 (`gettext-theme-plugin`): hapus penyebutan `Argon`, `siap terindeks`, `0ms`, `di bawah 5`.
4. Bersihkan cache setelah update artikel (`/admin/settings/cache`).

## D. Verifikasi Pasca-Deploy di `https://multibasa.com`
- [ ] `curl -sI https://multibasa.com/build/assets/app-CQ-az3Bx.css` → `HTTP 200`
- [ ] `/fitur`: seluruh 11/11 kartu fitur menampilkan screenshot `1600×1000` (`HTTP 200`), 5 pasangan baris kartu 01–10 sejajar, Kartu 11 split 2 kolom rapi di desktop & mobile.
- [ ] Footer di `/`, `/fitur`, `/harga`, `/tentang`, `/panduan`, `/kontak`, `/login`, `/register`: tepat 4 link Legal (`/privacy`, `/terms`, `https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/`, `/sitemap`), nol duplikat `Keamanan & Privasi`.
- [ ] `/fitur#compatibility-matrix` tampil lengkap + `Belum diuji internal` untuk Divi/Bricks.
- [ ] `/harga` kalkulator 3 preset memperbarui rincian asumsi & menampilkan `4 Desember 2026` + link `ai.google.dev/gemini-api/docs/pricing`.
- [ ] `/tentang` & `/privacy` selaras 100% pada penjelasan keamanan API Key.
- [ ] `/sitemap` menampilkan deskripsi `"Peta situs halaman produk, informasi, dan panduan MultiBasa."` + `/privacy` & `/terms`, tanpa `/login`/`/register`.

## E. Mekanisme Rollback Cepat
Jika terjadi kendala pasca-deploy di cPanel:
```bash
cd ~/multibasa-laravel
git checkout a0c9d01 -- .   # atau git reset --hard a0c9d01 (commit main sebelum V4)
php artisan optimize:clear
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

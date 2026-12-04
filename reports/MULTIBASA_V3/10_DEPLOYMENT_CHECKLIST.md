# 10 — Deployment Checklist, Backup & Rollback (`improvement/multibasa-v3`)

> **PENTING:** Branch `improvement/multibasa-v3` **belum** di-merge ke `main` dan **belum** di-deploy ke production. Jalankan langkah berikut hanya setelah persetujuan Anda.

## 1. Backup Sebelum Deploy (di Server cPanel `/home/sasanali/multibasa-laravel`)
```bash
cd /home/sasanali/multibasa-laravel
git rev-parse HEAD > ~/backup-multibasa-v2-commit.txt
mysqldump -u "$DB_USERNAME" -p "$DB_DATABASE" > ~/backup-multibasa-$(date +%Y%m%d-%H%M).sql
```

## 2. Merge & Dual Push dari Lokal (Setelah Review Disetujui)
```bash
cd /Applications/XAMPP/xamppfiles/htdocs/ide
git checkout main
git merge --no-ff improvement/multibasa-v3 -m "Merge branch 'improvement/multibasa-v3' into main"
git push origin main
git subtree push --prefix=Laravel laravel-deploy main
```

## 3. Deploy di Production cPanel
```bash
cd /home/sasanali/multibasa-laravel
git stash push -m "cpanel-htaccess" -- .htaccess
git pull origin main
git stash pop || true
php artisan optimize:clear
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

## 4. Verifikasi Pasca-Deploy di `https://multibasa.com`
1. Buka `view-source:https://multibasa.com/panduan` -> pastikan **tidak ada** `arc-blog-reader`, `arc-blog-feedback`, `arc-blog-adjacent-nav`, `arc-blog-toc`, atau `related-guides`, dan ukuran HTML turun dari ~212 KB ke ~80 KB.
2. Uji filter kategori & pagination di `https://multibasa.com/panduan`, serta uji `https://multibasa.com/panduan?q=API`.
3. Klik tautan footer **"Keamanan & Privasi"** -> pastikan menuju `https://multibasa.com/privacy#security` (Bagian 2).
4. Buka `https://multibasa.com/sitemap` -> pastikan ringkasan Homepage menampilkan positioning baru (`AI BYOK, Custom Translate, Live Editor...`), tanpa `"Semua Fitur Premium"`.
5. Buka `https://multibasa.com/harga` dan `https://multibasa.com/fitur` -> pastikan catatan asumsi BYOK & tanggal verifikasi **Desember 2026** tampil dan aset Vite terbaru (`app-BT76_Rpp.css`, `blog-grid-*.js`) termuat `HTTP 200`.
6. *(Opsional setelah deploy)* Perbarui konten artikel Panduan #2 (`byok-konfigurasi-ai`) di `/admin/guides` (atau via MCP) agar model contoh di DB production mutakhir ke `Gemini 4 Hydrogen` & `Gemini 3.5 Flash Lite`, dan ringkas meta description Panduan #9 bahasa Prancis dari `165` ke `<= 155` karakter.

## 5. Prosedur Rollback Cepat
Tidak ada migrasi skema database pada V3. Jika perlu rollback instan:
```bash
cd /home/sasanali/multibasa-laravel
git checkout $(cat ~/backup-multibasa-v2-commit.txt)
php artisan optimize:clear
```

# MultiBasa — Panduan Peluncuran Production & Publikasi WordPress.org (Fase Y–Z)

Dokumen ini merangkum langkah final untuk meluncurkan **MultiBasa Free** (WordPress.org) dan **MultiBasa Pro + Laravel License Server** ke server production HTTPS.

---

## 1. Artefak Rilis Siap Pakai (`dist/`)

Bangun ulang kapan saja setelah perubahan kode:

```bash
bash .agents/skills/wp-plugin-release-and-monetize/scripts/build-release.sh \
  wordpress/wp-content/plugins/multibasa dist --edition=both --update-uri=https://multibasa.com/
```

| Artefak | Tujuan | Catatan Compliance |
| :--- | :--- | :--- |
| `dist/multibasa-1.0.0.zip` | Submit ke **WordPress.org Plugin Directory** | Folder root `multibasa/`, 0 file `src/Pro/` & `assets/build/pro/`, berisi `languages/multibasa.pot` |
| `dist/multibasa-pro-1.0.0.zip` | Upload ke **Admin Panel Laravel (`/admin/releases`)** | Folder root `multibasa-pro/`, header `Update URI: https://multibasa.com/` (kebal overwrite WP.org) |
| `dist/release-manifest.json` | Metadata rilis (SHA-256, versi, syarat WP/PHP) | Diupload bersamaan saat rilis baru di `/admin/releases` |

---

## 2. Checklist Publikasi Edisi Free ke WordPress.org (Fase Y)

1. Siapkan aset grafis direktori (gaya Craftsman, tanpa gradien AI-slop):
   - `assets/icon-256x256.png` & `assets/icon-128x128.png`
   - `assets/banner-1544x500.png` & `assets/banner-772x250.png`
   - 5 screenshot (`screenshot-1.png` s/d `screenshot-5.png`): Dashboard, Bahasa & URL, Provider BYOK, Editor Side-by-Side, dan Frontend Switcher.
2. Perbarui `Contributors:` di `wordpress/wp-content/plugins/multibasa/readme.txt` sesuai username akun WordPress.org Anda.
3. Jalankan plugin resmi **WordPress Plugin Check (PCP)** pada hasil ekstrak `dist/multibasa-1.0.0.zip` hingga 0 error.
4. Submit `dist/multibasa-1.0.0.zip` di `https://wordpress.org/plugins/developers/add/`.

---

## 3. Checklist Deploy Production Laravel License Server (Fase Y)

1. **Server & HTTPS:** Deploy folder `Laravel/` dengan webroot mengarah ke `Laravel/public/` (HTTPS SSL aktif, PHP 8.2–8.4+, MariaDB/MySQL, Redis/Database queue).
2. **Konfigurasi `.env` Production:**
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://multibasa.com

   QUEUE_CONNECTION=database
   MAIL_MAILER=smtp
   # Pastikan DNS domain memiliki SPF, DKIM, dan DMARC valid agar email License Key tidak masuk Spam.

   MIDTRANS_MERCHANT_ID=Gxxxxxxxxx
   MIDTRANS_CLIENT_KEY=Mid-client-xxxxxxxx
   MIDTRANS_SERVER_KEY=Mid-server-xxxxxxxx
   MIDTRANS_IS_PRODUCTION=true

   MULTIBASA_PRO_SLUG=multibasa-pro
   MULTIBASA_LICENSE_HMAC_SECRET=<random-64-char-hex>
   MULTIBASA_ADMIN_EMAIL=admin@multibasa.com
   ```
3. **Migrasi, Seed & Optimasi Cache:**
   ```bash
   php artisan migrate --force
   php artisan db:seed --force
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   npm ci && npm run build
   ```
4. **Supervisor Queue Worker & Cron Scheduler:**
   - Jalankan worker: `php artisan queue:work --sleep=3 --tries=3 --max-time=3600` (kelola dengan Supervisor).
   - Cron tiap menit: `* * * * * cd /path/to/Laravel && php artisan schedule:run >> /dev/null 2>&1`.
   - Backup database harian otomatis untuk `orders`, `licenses`, dan `license_activations`.
5. **Konfigurasi Midtrans Dashboard (Production):**
   - Set **Payment Notification URL** ke: `https://multibasa.com/api/v1/webhooks/midtrans`
   - Set **Finish Redirect URL** ke: `https://multibasa.com/dashboard`
6. **Upload Rilis Pro & Verifikasi Private Storage:**
   - Login ke `https://multibasa.com/admin/releases` (ganti password admin default segera!).
   - Upload `dist/multibasa-pro-1.0.0.zip` + `dist/release-manifest.json`.
   - Pastikan URL tanpa signature `https://multibasa.com/api/v1/releases/download/1` mengembalikan **HTTP 403**.

---

## 4. Verifikasi Peluncuran & Siklus Update Berkelanjutan (Fase Z)

1. **Uji 1 Transaksi Nyata (QRIS / Kupon uji):**
   - Beli paket dari Storefront HTTPS → bayar via Midtrans QRIS → konfirmasi webhook tercatat valid di `/admin/webhooks`, email berisi License Key masuk ke Inbox (bukan Spam), dan `.zip` Pro terunduh via `/dashboard`.
2. **Uji Aktivasi di WordPress Production:**
   - Install `multibasa-pro-1.0.0.zip` di situs WordPress uji → aktifkan License Key di tab *Lisensi & Pro* → konfirmasi domain muncul di Customer Portal.
3. **Siklus Rilis Versi Baru (`v1.0.1` dst.):**
   - Naikkan `Version:` di `multibasa.php` & `readme.txt` → jalankan audit Fase V + build Fase X → upload `.zip` Pro baru ke `/admin/releases` → seluruh situs Pro pelanggan otomatis menerima notifikasi **Update Now** di WP Admin tanpa konflik dengan WordPress.org.

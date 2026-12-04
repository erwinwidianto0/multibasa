# 05 — API Key Security & Privacy Implementation Audit

Pemeriksaan dilakukan langsung terhadap source code plugin WordPress (`wordpress/wp-content/plugins/multibasa/`) dan Laravel (`Laravel/`).

| Aspek Keamanan | Lokasi Source Code | Hasil Verifikasi Aktual | Status |
|---|---|---|---|
| **Lokasi penyimpanan API Key** | `src/Core/Crypto.php:21,150-165` | Disimpan pada `wp_options` dengan key `mlbs_api_keys` dan `autoload = false` (tidak dimuat ke memori frontend publik). | `PASS` |
| **Implementasi enkripsi** | `src/Core/Crypto.php:39-66` | Enkripsi nyata **AES-256-GCM** (`v1:gcm:`, 12-byte `random_bytes` IV + 16-byte authentication tag, kunci diturunkan via SHA-256 dari WordPress salts), dengan fallback terautentikasi **AES-256-CBC + HMAC-SHA256** (`v1:cbc:`). Bukan base64/plaintext. | `PASS` |
| **Proses dekripsi & tamper check** | `src/Core/Crypto.php:74-113` | `openssl_decrypt` memverifikasi GCM tag / `hash_equals` HMAC; ciphertext rusak/dimodifikasi ditolak bersih (mengembalikan string kosong). | `PASS` |
| **Penggunaan & HTTP Request** | `src/Providers/{Gemini,DeepL,OpenAICompatible,LibreTranslate}Adapter.php` | Server WordPress mengirim teks terpilih langsung via `wp_safe_remote_post()` dengan API Key pada HTTP header (`x-goog-api-key` / `Authorization`), **tidak pernah dikirim ke server `multibasa.com`**. | `PASS` |
| **Logging & Error Handling** | `src/Admin/RestController.php`, `src/Providers/*Adapter.php` | Tidak ada penulisan API Key ke log/response error; pesan error hanya membawa status HTTP dan ringkasan aman. | `PASS` |
| **Telemetri** | `src/Core/TelemetryClient.php`, `src/Core/Settings.php` | `telemetry_opt_in` default `false`; payload hanya memuat versi WP/PHP/plugin & jumlah bahasa, **nol API Key, nol email, nol konten**. | `PASS` |
| **Penghapusan API Key** | `src/Core/Crypto.php:156-162` | Menyimpan string kosong / tombol hapus langsung melakukan `unset($stored[$provider])` dan menulis ulang `wp_options`. | `PASS` |
| **Potensi Exposure Frontend** | `src/Admin/RestController.php` (`get_masked_status()`) | REST API & UI Admin hanya menampilkan status tersimpan / masker; tidak ada output API key di HTML publik, localized script, atau endpoint publik. | `PASS` |
| **Konsistensi Copy Lintas Halaman** | `Laravel/lang/*.json`, `legal.blade.php`, `GuideSeeder.php` | Kontradiksi lama di `/tentang` (*"tidak pernah dikirim ke server pihak ketiga"*) telah disinkronkan 1:1 di 15 bahasa dengan `/privacy` dan dokumentasi BYOK: disimpan terenkripsi AES-256-GCM di DB WordPress, tidak disimpan di server MultiBasa, dipakai server WP untuk autentikasi langsung ke provider AI pilihan pengguna. | `PASS` |

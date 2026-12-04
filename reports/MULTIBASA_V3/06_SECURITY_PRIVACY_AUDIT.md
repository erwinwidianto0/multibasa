# 06 — Security, Privacy (BYOK) & AI Provider Documentation Audit

## 1. Audit Teknis 10 Titik Keamanan API Key BYOK (Berdasarkan Source Code Nyata)
Seluruh poin diverifikasi langsung terhadap `wordpress/wp-content/plugins/multibasa/src/` (bukan dari klaim marketing):

| # | Pertanyaan Audit | Bukti Source Code Nyata | Status |
|---:|---|---|---|
| 1 | Di mana API Key disimpan? | Tabel `wp_options` dengan key `mlbs_api_keys` dan `autoload = false` (`Core/Crypto.php:21,160`). | `PASS` |
| 2 | Bagaimana enkripsi dilakukan? | Enkripsi nyata **AES-256-GCM** (12-byte `random_bytes` IV + 16-byte auth tag, prefix `v1:gcm:`) dengan fallback terautentikasi **AES-256-CBC + HMAC-SHA256** (`v1:cbc:`, verifikasi `hash_equals()`) memakai kunci 32-byte `hash('sha256', AUTH_KEY . '|' . SECURE_AUTH_KEY . '|' . AUTH_SALT, true)` (`Core/Crypto.php:39-113,205-212`). Bukan sekadar Base64/plaintext. | `PASS` |
| 3 | Apakah API Key dikirim ke server MultiBasa? | **Tidak.** `Core/TelemetryClient.php` hanya mengirim metadata versi/bahasa anonim (dan hanya bila opt-in). Tidak ada panggilan ke `multibasa.com` yang membaca `Crypto::get_provider_key()`. | `PASS` |
| 4 | Apakah API Key dikirim dari WordPress ke AI provider? | **Ya, langsung dari server WordPress** via `wp_safe_remote_post()` memakai header auth resmi (`x-goog-api-key` di `GeminiAdapter.php:226`, `Authorization: DeepL-Auth-Key` di `DeepLAdapter.php:199`, `Authorization: Bearer` di `OpenAICompatibleAdapter.php:93`, dan body `api_key` opsional di `LibreTranslateAdapter.php:76`). Teks yang dipilih untuk diterjemahkan memang dikirim ke penyedia AI eksternal (diungkapkan secara jujur di `/privacy#security` & `/terms#byok-ai`). | `PASS` |
| 5 | Apakah log menyimpan API Key? | Tidak ditemukan panggilan `error_log` yang menulis API key di `src/Providers/` atau `src/Core/`; `GeminiAdapter` mengirim key lewat header, bukan query string URL. | `PASS` |
| 6 | Apakah API Key masuk ke browser? | **Tidak.** `Admin/RestController.php:641,1173,1252` hanya mengembalikan `$this->plugin->crypto()->get_masked_status()` (`has_key` boolean + mask `AIza••••••••XYZ` dari `Crypto::mask()`). | `PASS` |
| 7 | Apakah API Key masuk ke error report / Site Health? | Tidak. `ProviderException` hanya mencatat kode HTTP & potongan pesan respons API, bukan header request/key. | `PASS` |
| 8 | Bagaimana API Key dihapus? | Memanggil `Crypto::save_provider_key($provider, '')` menjalankan `unset($all[$provider])` lalu menyimpan ulang `mlbs_api_keys` (`Crypto.php:150-160`). | `PASS` |
| 9 | Apakah pengguna dapat mengganti/rotasi API Key? | Ya, menyimpan nilai baru langsung menimpa ciphertext provider tersebut di `mlbs_api_keys` via endpoint REST ber-nonce + `manage_options`. | `PASS` |
| 10 | Apakah telemetri dikirim secara opt-in? | **Ya.** `Settings.php:78` menetapkan `'telemetry_opt_in' => false` secara default; `TelemetryClient.php:182` menolak kirim bila false; `RestController.php:1212` menjaga status opt-in tidak diam-diam aktif saat impor JSON. | `PASS` |

## 2. Audit AI Provider & Dokumentasi Teknis (Diverifikasi Desember 2026)

| Provider di Kode Plugin | Endpoint / Auth Aktual di Kode | Model Aktual di Kode (`src/Providers/`) | Status Konsistensi Website & Docs |
|---|---|---|---|
| **Google Gemini (`GeminiAdapter.php`)** | `POST https://generativelanguage.googleapis.com/v1/interactions`, header `x-goog-api-key` + `Api-Revision: 2026-05-20`, `store: false`, `response_format` JSON Schema | Default `gemini-4-hydrogen`; daftar resmi: `gemini-4-hydrogen`, `gemini-3.5-flash-lite`, `gemini-3.1-flash-lite`, `gemini-4-argon`, `gemini-4-neon`, `gemini-4-carbon`, `gemini-3.8-flash`, alias `gemini-*-latest`, `gemma-4-*`. Otomatis meng-upgrade input lama `gemini-1.5/2.0/2.5-*`. | `/fitur` & `GuideSeeder.php`: **PASS** (sudah sinkron + disclaimer Desember 2026). **Artikel #2 di DB production**: **PARTIAL** — masih menyebut `gemini-2.5-flash` & `gemini-3-flash` (tercatat di `11_REMAINING_ISSUES.md`). |
| **DeepL (`DeepLAdapter.php`)** | `https://api-free.deepl.com/v2` (suffix `:fx`) atau `https://api.deepl.com/v2`, header `Authorization: DeepL-Auth-Key` | DeepL Free & DeepL Pro | **PASS** (sinkron + disclaimer tarif Desember 2026). |
| **OpenAI-Compatible (`OpenAICompatibleAdapter.php`)** | Default `https://api.openai.com/v1` (dapat dikustomisasi untuk Groq, OpenRouter, dll., divalidasi `wp_http_validate_url()` + `wp_safe_remote_post()`), header `Authorization: Bearer` | Model yang dapat dipilih/dikustomisasi pengguna (mis. `gpt-4o-mini`, `gpt-4.1`, model Groq/OpenRouter) | **PASS** (sinkron + disclaimer Desember 2026). |
| **LibreTranslate (`LibreTranslateAdapter.php`)** | Endpoint self-hosted milik pengguna (`wp_safe_remote_post()`) | Server self-hosted pengguna | **PASS** (sinkron; klaim `"100% gratis tanpa batas"` di seeder diperhalus menjadi `"Tanpa biaya API pihak ketiga"`). |

- **Catatan Keamanan Website Laravel:** CSRF aktif pada seluruh form publik (`/kontak`, `/login`, `/register`, checkout), `PublicPageCache` secara ketat mengecualikan `/kontak`, seluruh rute auth/admin/portal, sesi login, dan respons `no-store`, serta `ApplySeoHeaders` memancarkan `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy`, `Permissions-Policy`, `COOP`, `CSP`, dan `HSTS`.

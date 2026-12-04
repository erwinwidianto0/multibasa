# 04 — AI BYOK Documentation & Model Verification Audit

> **Tanggal Verifikasi Resmi:** 4 Desember 2026  
> **Sumber Resmi yang Diverifikasi:**
> - `https://ai.google.dev/gemini-api/docs/models`
> - `https://ai.google.dev/gemini-api/docs/rate-limits`
> - `https://ai.google.dev/gemini-api/docs/deprecations`
> - `https://ai.google.dev/gemini-api/docs/pricing`

## 1. Status Model Google Gemini pada Engine MultiBasa

| Model ID | Status Resmi (Des 2026) | Harga Resmi Input / Output (per 1M token) | Status di Plugin WP & Laravel (`improvement/multibasa-v4`) |
|---|---|---|---|
| `gemini-4-hydrogen` | **Active / Stable** | `$1.50` / `$7.50` (Free tier tersedia) | **Default direkomendasikan** di `GeminiAdapter.php`, `aiProviders.js`, `AiTranslatorService.php`, `GuideSeeder.php` |
| `gemini-3.5-flash-lite` | **Active / Stable** | `$0.30` / `$2.50` (Free tier tersedia) | **Direkomendasikan (paling hemat volume tinggi)** & acuan resmi kalkulator `/harga` |
| `gemini-3.1-flash-lite` | **Active / Stable** | Tier ekonomis (Free tier tersedia) | Tersedia di katalog dropdown |
| `gemini-3.8-flash` | **Active / Stable** | `$0.75` / `$3.75` s.d. 31 Des 2026 (`$1.50` / `$7.50` mulai 1 Jan 2027) | Tersedia di katalog dropdown & OpenRouter |
| `gemini-4-neon` | **Active / Paid Tier** | Paid tier only | Tersedia dengan label eksplisit `Paid tier` |
| `gemini-4-carbon` | **Active / Paid Tier** | Paid tier only | Tersedia dengan label `Paid tier` & target pengganti `gemini-4-argon` |
| `gemini-flash-latest` / `gemini-flash-lite-latest` / `gemini-pro-latest` | **Active / Floating Alias** | Mengikuti rilis aktif | Tersedia dengan label `Alias otomatis` |
| `gemma-4-31b-it` / `gemma-4-26b-a4b-it` | **Active / Open Model** | Open model tier | Tersedia di katalog WP plugin |
| `gemini-4-argon` | **DEPRECATED (efektif 15 Des 2026)** | Auto-route ke `gemini-4-carbon` | **Dihapus dari rekomendasi baru**; `normalize_model()` otomatis memetakan ke `gemini-4-carbon`; UI menampilkan peringatan deprecated |
| `gemini-2.5-flash` / `gemini-2.5-pro` / `gemini-3-flash` | **Legacy / Restricted / Auto-routed** | Dibatasi ke project historis | Dihapus dari placeholder & default OpenRouter; `normalize_model()` memetakan otomatis ke pengganti aktif |

## 2. Verifikasi Endpoint, Autentikasi & Rate Limits
- **Endpoint aktif:** `POST https://generativelanguage.googleapis.com/v1/interactions` (`GeminiAdapter::ENDPOINT_URL` & `AiTranslatorService::callGeminiInteractions()`).
- **Header Autentikasi & Revisi:** `x-goog-api-key: <key>` (bukan di query string URL) + `Api-Revision: 2026-05-20`, payload stateless `store: false`, `response_format` JSON schema ketat.
- **Rate Limits:** Google menerapkan RPM, TPM, dan RPD (reset midnight Pacific Time) **per project** sesuai model dan usage tier (Free / Tier 1 / Tier 2 / Tier 3). Angka universal lama (`15 RPM`, `jutaan token per hari`) dihapus dari `GuideSeeder.php` dan ditandai untuk pembaruan di live DB Guide #2 pasca-otorisasi.

## 3. Catatan Live Database Production (`BLOCKED` — Menunggu Otorisasi)
Live DB production `/panduan/byok-konfigurasi-ai` (Guide #2) masih memuat `gemini-2.5-flash`, `gemini-3-flash`, `15 Request Per Minute`, dan `jutaan token per hari`, serta Guide #8 (`panduan-lengkap-setup-wizard-multibasa`) masih memuat kata `Argon` di teks langkah 03. Sesuai aturan, DB produksi **tidak dimutasi** selama pengerjaan branch dan siap disinkronkan 15 bahasa via MCP `multibasa-guides` begitu Anda memberi izin.

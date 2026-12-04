# 07 — UI/UX & Responsive Audit (Desktop 1440px, Tablet 768px, Mobile 390px, RTL)

Pengujian browser langsung dijalankan pada `http://localhost/ide/Laravel/public` di 3 viewport (**1440px**, **768px**, **390px**) mencakup `/`, `/fitur`, `/harga`, `/panduan`, `/panduan?q=API`, `/panduan/quickstart-instalasi`, `/privacy#security`, `/sitemap`, dan `/ar/المميزات` (RTL Arab).

| Halaman | Viewport | Console Errors | Failed Assets | Horizontal Overflow | Hasil Observasi | Status |
|---|---|---:|---:|---|---|---|
| `/panduan` | 1440 / 768 / 390 | `0` *(setelah fix TDZ `blog-grid.js`)* | `0` | Tidak ada | `0` DOM reader/feedback/prev-next/TOC/related-guides; filter kategori & pagination berfungsi penuh; klik kartu membuka URL artikel asli. | `PASS` |
| `/panduan?q=API` | 1440 | `0` | `0` | Tidak ada | Menampilkan banner `"Hasil pencarian panduan: API"` dan memfilter ke 2 panduan yang cocok. | `PASS` |
| `/panduan/quickstart-instalasi` | 1440 / 390 | `0` | `0` | Tidak ada | H1, konten, TOC (5 tautan), Feedback, Share, Prev/Next, `#related-guides` rapi; `0` `.arc-blog-index` & `0` `#troubleshooting-section`; tombol `"Semua Panduan"` kembali ke `/panduan`. | `PASS` |
| `/` (Home) | 1440 / 390 | `0` | `0` | Tidak ada | H1, subheading, skenario penggunaan jujur, dan footer tagline baru rapi; tautan `"Keamanan & Privasi"` tepat ke `/privacy#security`. | `PASS` |
| `/privacy#security` | 1440 | `0` | `0` | Tidak ada | Langsung melompat ke Bagian 2 (*Keamanan API Key BYOK & Penyedia AI Pihak Ketiga*) dengan `scroll-mt-28` aman di bawah sticky header. | `PASS` |
| `/sitemap` | 1440 | `0` | `0` | Tidak ada | Kartu ringkasan Homepage sinkron dengan `home.meta_description` baru (`0` `"Semua Fitur Premium"`). | `PASS` |
| `/harga` | 1440 / 390 | `0` | `0` | Tidak ada | Kalkulator 50k/200k/1M interaktif normal dan menampilkan catatan asumsi BYOK + `"Diverifikasi Desember 2026"`. | `PASS` |
| `/fitur` & `/ar/المميزات` | 1440 | `0` | `0` | Tidak ada | 11 modul resmi tampil utuh, perbedaan Custom Translate vs Live Editor jelas, disclaimer Desember 2026 tampil di bawah tabel AI, RTL `dir="rtl"` rapi, dan 4 tautan panduan footer bebas tabrakan hostname (`127.0.0.1:8000` teratasi via cache slug-only). | `PASS` |

**Catatan Khusus Lingkungan Subdirektori Lokal (`/ide/Laravel/public`):** Di XAMPP lokal subdirektori, beberapa tautan root-relative (`/images/plugin-screens/...`, `/panduan/...`) yang tersimpan di konten artikel DB atau HTML sitemap merujuk ke root `/` — di server production domain root (`https://multibasa.com/`) seluruh path tersebut valid `200 OK` (`0` broken assets di `crawl-v3-prod.json`).

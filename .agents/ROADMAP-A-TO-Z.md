# Master Roadmap A–Z — WordPress AI Translator (BYOK) & Laravel License Monorepo

Dokumen ini adalah **rencana eksekusi terpadu dari Fase A sampai Fase Z** untuk membangun, menguji, mengemas, dan meluncurkan kedua aplikasi di monorepo ini (`wordpress/wp-content/plugins/<slug>/` + `Laravel/`) tanpa celah teknis.

> **Cara Menggunakan Roadmap Ini:**
> * Lengkapi tabel **Manifest Identitas Proyek** di bawah terlebih dahulu di Fase A agar tidak terjadi perbedaan nama/slug antara `wordpress/` dan `Laravel/`.
> * Eksekusi berurutan dari **A → Z**, centang `[x]` hanya setelah **Gate Verifikasi** di fase tersebut lulus.
> * Wajib mematuhi [AGENTS.md](../AGENTS.md) dan [design-system-and-ux.md](./skills/wp-admin-ui-react/references/design-system-and-ux.md).

---

## Manifest Identitas Proyek (Diisi di Fase A — 1 Sumber Kebenaran)

| Parameter | Nilai Proyek *(Terkunci — Fase A)* | Keterangan |
| :--- | :--- | :--- |
| **Brand Name** | `MultiBasa` | Terverifikasi 0 duplikat WP.org & Web |
| **Free Plugin Slug (WP.org)** | `multibasa` | Folder: `wordpress/wp-content/plugins/multibasa` |
| **Pro Plugin Slug (Self-Hosted)** | `multibasa-pro` | Memakai `Update URI:` (kebal overwrite WP.org) |
| **PHP Namespace** | `MultiBasa` | PSR-4 root: `src/` |
| **Global Prefix (4+ char)** | `mlbs_` (`MLBS_`) | Tabel DB: `wp_mlbs_*` |
| **Local WP Path & URL** | `/Applications/XAMPP/xamppfiles/htdocs/ide/wordpress` (`http://localhost/ide/wordpress`) | WP 7.1.5 · DB: `ide_wordpress` |
| **Local Laravel Path & URL** | `/Applications/XAMPP/xamppfiles/htdocs/ide/Laravel` (`http://localhost/ide/Laravel/public`) | Laravel 12.73.0 · DB: `ide_laravel` |
| **Production License Domain** | `https://multibasa.com` | Konfigurasi via `.env` / `config` |
| **Payment Methods** | `Midtrans (Snap: QRIS / VA / E-Wallet) + Manual Bank Transfer` | Aktif otomatis & manual approval |

---

## Ringkasan Alur Besar (A → Z)

```mermaid
flowchart LR
    G1["A–C: Fondasi & DB"] --> G2["D–G: AI Engine & Routing"]
    G2 --> G3["H–L: 5 Modul WP Full"]
    G3 --> G4["M–O: React SPA & Pro Client"]
    G4 --> G5["P–U: Laravel License Server"]
    G5 --> G6["V–X: QA, PCP & Dual ZIP"]
    G6 --> G7["Y–Z: Deploy & Launch"]
```

---

## Bagian 1 — Fondasi Monorepo & Identitas Produk (Fase A–C)

### Fase A — Arsitektur Monorepo, Identitas Brand & Inisialisasi Git
* **Skill:** `wp-ai-translator-builder` | **Scope:** Root `/`
* [x] Isi penuh tabel **Manifest Identitas Proyek** di atas (`MultiBasa`, `multibasa` / `multibasa-pro`, `MultiBasa`, `mlbs_`, Midtrans + Manual Bank Transfer).
* [x] Inisialisasi Git (`git init`) di root workspace, pastikan [.gitignore](../.gitignore) aktif melindungi `.env`, `wp-config.php`, `vendor/`, `node_modules/`, inti WordPress, dan `dist/*.zip`, serta push rilis awal `v1.0.0` ke `https://github.com/erwinwidianto0/multibasa`.
* [x] Siapkan 3 folder utama + instalasi penuh & database live: `wordpress/` (WP 7.1.5 + DB `ide_wordpress` 12 tabel + `.htaccess` + admin lokal), `Laravel/` (Laravel 12.73.0 + DB `ide_laravel` 9 tabel + Vite build + izin XAMPP), dan `dist/`.
* **Gate Verifikasi:** `git status` bersih; Manifest Identitas terisi lengkap tanpa nilai `TBD`.

### Fase B — Bootstrap & Scaffolding WordPress Plugin
* **Skill:** `wp-ai-translator-builder` | **Scope:** `wordpress/wp-content/plugins/multibasa/`
* [x] Jalankan script scaffold langsung ke folder plugin WordPress:
  ```bash
  bash .agents/skills/wp-ai-translator-builder/scripts/scaffold-plugin.sh wordpress/wp-content/plugins multibasa MultiBasa
  ```
* [x] Pastikan bootstrap utama (`wordpress/wp-content/plugins/multibasa/multibasa.php`) memuat: `declare(strict_types=1)`, `ABSPATH` guard, deklarasi **WooCommerce HPOS** (`before_woocommerce_init`), `load_plugin_textdomain` pada hook **`init`** (patuh WP 6.7+), dan auto-deactivate edisi Free saat edisi Pro diaktifkan (berbagi tabel DB yang sama).
* [x] Verifikasi silent `index.php` di setiap folder, `phpcs.xml.dist`, `readme.txt` (dengan bagian *Third-Party Services*), dan `tests/run-tests.php`.
* **Gate Verifikasi:** `bash .agents/skills/wp-ai-translator-builder/scripts/verify-plugin.sh wordpress/wp-content/plugins/multibasa` lulus 0 failure.

### Fase C — Core Infrastructure, Skema Database, Migrasi Versi & BYOK Crypto
* **Skill:** `wp-ai-translator-builder` | **Ref:** `architecture-and-schema.md`, `crypto-byok-pattern.php`
* [x] Implementasikan `Core\Plugin`, `Core\Settings` (typed defaults), `Core\Activator` (ramah `is_multisite()` + hook `wp_initialize_site`), dan `Core\Deactivator`.
* [x] Implementasikan `Database\Schema` (`dbDelta()` untuk 4 tabel: `translations`, `glossary`, `jobs`, `logs`) **plus rutinitas auto-upgrade versi DB** pada `plugins_loaded` (`version_compare( $installed_db, DB_VERSION, '<' )`) agar update `v1.1.0+` berjalan otomatis tanpa deactivate/reactivate.
* [x] Implementasikan `Database\TranslationRepo` (hash `sha256`, proteksi `is_manual = 1`, WP Object Cache `wp_cache_get/set`), `GlossaryRepo`, `JobRepo`, dan `LogRepo` (auto-prune 30 hari).
* [x] Implementasikan `Core\Crypto` (`AES-256-GCM` + fallback CBC/HMAC + *tamper rejection* + *key masking*).
* **Gate Verifikasi:** Unit test `CryptoTest` (encrypt/decrypt/tamper/mask) lulus di PHP 8.2+ `E_ALL`.

---

## Bagian 2 — Mesin AI BYOK, Tokenizer & Routing Multilingual (Fase D–G)

### Fase D — Deterministic HTML, Gutenberg, Shortcode & Placeholder Shield
* **Skill:** `wp-ai-translator-builder` | **Ref:** `html-tokenizer-pattern.php`
* [x] Implementasikan `Engine\HtmlTokenizer` berbasis `DOMDocument` + `mb_encode_numericentity()` (tanpa `HTML-ENTITIES`/`utf8_encode` agar bebas deprecation PHP 8.2–8.4+).
* [x] Shield & restore: Shortcode `[...]`, komentar Gutenberg `<!-- wp:... -->`, `printf` (`%s`, `%1$d`), URL/email, tag terlarang (`<script>`, `<style>`, `<code>`, `<pre>`, `<svg>`, `<noscript>`, `<textarea>`), dan istilah Glossary terkunci (`lock_term = 1`).
* [x] Implementasikan validasi integritas token pasca-terjemahan (*retry* 1x jika ada token hilang, atau fallback aman + log warning).
* **Gate Verifikasi:** Unit test `HtmlTokenizerTest` (UTF-8, emoji, Gutenberg, shortcode, `%1$s`, `<script>`) lulus 100%.

### Fase E — Engine Multi-Provider BYOK AI & Prompt Builder
* **Skill:** `wp-ai-translator-builder` | **Ref:** `ai-providers-and-engines.md`
* [x] Implementasikan `Providers\ProviderInterface` & `ProviderFactory`.
* [x] Implementasikan 4 adapter BYOK dengan `wp_safe_remote_post()` + `wp_http_validate_url()`:
  * `GeminiAdapter` (Google AI Studio — Gemini **Interactions API v1** `POST /v1/interactions` + `Api-Revision: 2026-05-20`, structured JSON `response_format`, dropdown model resmi `gemini-4-hydrogen`, `gemini-3.5-flash-lite`, `gemini-4-argon/neon/carbon`, `gemma-4-*`, + input model kustom)
  * `DeepLAdapter` (auto-deteksi Free `:fx` vs Pro, `tag_handling=html`)
  * `OpenAICompatibleAdapter` (OpenAI, OpenRouter, Groq, Ollama custom URL)
  * `LibreTranslateAdapter` (opsional self-hosted)
* [x] Implementasikan `Engine\PromptBuilder` (dukungan *Brand Voice / Tone* Indonesia & Global + injeksi pasangan Glossary) dan `test_connection()`.
* **Gate Verifikasi:** Mock provider test + validasi anti-SSRF lulus tanpa warning PHP.

### Fase F — Full Async Background Queue & Rate-Limit Resilience
* **Skill:** `wp-ai-translator-builder` | **Ref:** `ai-providers-and-engines.md`
* [x] Implementasikan `Engine\TranslationService` (cache lookup → shield → batch chunking 2.000–3.500 char → AI call → restore & verify → upsert DB).
* [x] Implementasikan `Engine\QueueWorker`: otomatis memakai Action Scheduler jika tersedia, atau WP-Cron + Admin AJAX heartbeat fallback (`POST /jobs/{id}/tick`) agar tetap berjalan di XAMPP/shared hosting tanpa cron sistem.
* [x] Implementasikan penanganan HTTP 429 / Token Limit (*Retry-After* + parsing `retryDelay`/`Please retry in Xs` + cooldown bertingkat hingga 12x percobaan otomatis dengan guard `next_run_at` agar polling tidak membakar retry, auto-resume via countdown UI & WP-Cron/Action Scheduler, zero-skip item saat kuota habis → jeda tepat di item tersebut), commit per batch, serta kontrol **Pause / Resume / Cancel**.
* **Gate Verifikasi:** Unit test `QueueAndRetryTest` (mock HTTP 429 + proteksi `is_manual = 1`) lulus.

### Fase G — Global URL Routing, Page-Cache Safety & Technical SEO
* **Skill:** `wp-ai-translator-builder` | **Ref:** `architecture-and-schema.md`, `locales-rtl-and-flags.md`
* [x] Implementasikan `Frontend\Router`: mode subdirectory (`/en/`, `/id/`) + mode fallback query (`?lang=en`), rewrite rules, dan resolusi URL terjemahan.
* [x] Terapkan **Mandatory Router Bypass Allowlist:** jangan pernah mengubah/redirect `/wp-admin`, `/wp-login.php`, `/wp-json`, `/wp-cron.php`, `/xmlrpc.php`, `wp_doing_ajax()`, `wp_doing_cron()`, dan **`?wc-api=`** (webhook payment gateway WooCommerce seperti Midtrans/Tripay/Stripe!).
* [x] Pastikan **Page Cache Safety** (LiteSpeed Cache, WP Rocket, Cloudflare): nol `session_start()` di frontend, URL unik per bahasa, dan jangan pernah auto-redirect crawler (`Googlebot`/`Bingbot`).
* [x] Hook `determine_locale` & `language_attributes` (`dir="rtl"` untuk Arab/RTL), serta inject `<link rel="alternate" hreflang>` (ISO 639-1 / BCP 47 ketat seperti `ja`, `ko`, `ar`, `zh-Hans`), `x-default`, self-referencing `rel="canonical"` di homepage/arsip & singular (dengan strip parameter `utm_*`/`fbclid`/`gclid`), `og:locale` + `og:locale:alternate`, guard bebas `hreflang` di halaman 404/search/preview, dan `Frontend\MultilingualSitemapProvider` (`/wp-sitemap.xml` → `/wp-sitemap-multibasa-{lang}-1.xml`).
* **Gate Verifikasi:** Uji URL `/en/`, bypass `?wc-api=`/`/wp-json/`, serta validitas `lang`, `dir`, `canonical`, dan `hreflang`.

---

## Bagian 3 — 5 Modul Fitur Penuh WordPress Plugin (Fase H–L)

### Fase H — Halaman, Post, CPT, Taxonomy, Menu & Gutenberg Content Translator
* **Skill:** `wp-ai-translator-builder` | **Ref:** `features-full-spec.md`
* [x] Implementasikan `Integrations\ContentTranslator` dan `Frontend\OutputFilter` untuk Posts, Pages, seluruh public CPT, Categories/Tags/Custom Taxonomies (termasuk `term_description`), **Komentar & Ulasan WooCommerce** (`comment_text`/`get_comment_text`), **Biografi User/Penulis** (`get_the_author_description`/`get_user_metadata`), **Arsip Tipe Konten** (`post_type_archive_title`/`get_the_archive_title`/`get_the_archive_description`), Nav Menus, Site Title/Tagline, Media `alt`/caption, dan blok Gutenberg — lengkap dengan queue handlers `QueueWorker` untuk `posts`, `terms`, `comments`, `users`, `archives`, `slugs`, `seo`, `site`, `menus`, dan `media`, **dropdown terpadu `Konten & Produk`** (`<optgroup>` Konten & CPT, Taksonomi & Tag, Komentar/User/Arsip) + Editor Side-by-Side (`/translate/item`), serta **popup checklist cakupan pada tombol `Auto Translate ALL`** (`Konten & Produk`, `Slug URL`, `SEO & Meta`, `Menu & Media`, `Kategori & Situs`) di WP Admin SPA.
* [x] Tambahkan deteksi status *Outdated* otomatis (bandingkan `source_hash` konten terbaru vs hash tersimpan) dan jaga baris `is_manual = 1` agar tidak tertimpa AI.
* [x] **[Gap Audit WP-1]** Tambahkan filter terjemahan **Classic & Block Widgets** (`widget_title`, `widget_text`, `widget_block_content`), **FSE Block Navigation** (`render_block_core/navigation-link`, `navigation-submenu`), **HTML `<title>` (`document_title_parts`)**, & **Taxonomy Archives** (`single_term_title`/`single_cat_title`/`single_tag_title`) di `Frontend\OutputFilter` serta panel terjemahan langsung untuk **Categories/Tags/Taxonomies & Site Title/Tagline (`blogname`/`blogdescription`)** di WP Admin SPA.
* **Gate Verifikasi:** Uji translate Post/Page/CPT/Menu/Taxonomy/Widget end-to-end dengan cache hit 100% pada kunjungan kedua.

### Fase I — Integrasi Elementor & WooCommerce Deep Sync (`src/Integrations/`)
* **Skill:** `wp-ai-translator-builder` | **Ref:** `features-full-spec.md`, `elementor-json-pattern.php`
* [x] Implementasikan `Integrations\ElementorTranslator` non-destruktif untuk **Elementor v3 Classic & Elementor v4 Atomic (`e-flexbox`, `e-paragraph`, `e-heading`, `e-button` bertipe `$$type: escaped-html|html|string`)**: simpan hanya `strings_map` (HTML terproteksi `HtmlTokenizer`), overlay teks murni via `elementor/frontend/builder_content_data` tanpa menyentuh `_elementor_data`/`_elementor_css`/`styles`/`classes`, bypass in-memory `_elementor_element_cache` khusus bahasa sekunder (`pre_option_elementor_element_cache_ttl` = `'disable'`), skip `OutputFilter::filter_post_content()` pada tampilan singular builder sambil tetap menerjemahkan **kartu excerpt arsip/beranda** (`OutputFilter::filter_post_excerpt()` dari `strings_map`/`post_content`), serta deteksi status *outdated* langsung terhadap hash `_elementor_data`.
* [x] Implementasikan `Integrations\WooCommerceTranslator` (nama produk, deskripsi panjang/pendek dengan fallback objek aman, kategori, tag, atribut global `pa_*` & custom, deskripsi variasi, judul halaman Shop/arsip, Cart/Mini-Cart/Order item names, breadcrumbs, lokalisasi URL Shop/Cart/Checkout/My Account/Endpoint, resolusi 0-404 untuk slug terjemahan Shop → `post_type=product` serta seluruh endpoint My Account & Checkout seperti `/ko/내-계정/orders/` dan `/ko/결제하기/order-received/`, dan menjaga bahasa pada AJAX cart fragments — 100% aman tanpa menyentuh harga/SKU/stok/checkout/payment callback, kompatibel HPOS).
* **Gate Verifikasi:** Unit test `ElementorTranslatorTest` lulus; struktur warna/ID/layout JSON & checkout WooCommerce utuh 100%.

### Fase J — Jurnal SEO Metadata, Translated Slugs & Multilingual XML Sitemap (`src/Integrations/`)
* **Skill:** `wp-ai-translator-builder` | **Ref:** `features-full-spec.md`
* [x] Implementasikan `Integrations\SeoTranslator` untuk **Yoast SEO**, **Rank Math**, **AIOSEO**, serta fallback native **WordPress Core** (`<title>` & `<meta name="description">`) (SEO title, meta description, focus keyword, OpenGraph title/description).
* [x] Implementasikan generasi & resolusi **Translated URL Slugs & Dynamic Internal Links** (native UTF-8 Unicode bersih via `Settings::sanitize_unicode_slug()` untuk seluruh bahasa termasuk Arab, Korea, Jepang, Mandarin — tampil asli tanpa kode `%d9%85...` di Editor & browser, single-encode RFC 3986 anti-double-encode, pembersihan konflik `name`/`pagename`/`attachment` agar bebas 404 di Post/Page/CPT, proteksi loop `redirect_canonical`, sinkronisasi slug otomatis pada Switcher & `hreflang`, serta **dynamic runtime internal link rewriting** via `Router::localize_internal_url()` + `OutputFilter::rewrite_internal_links_in_html()` di seluruh konten, blok Gutenberg, Elementor, widget, dan menu navigasi).
* [x] Implementasikan integrasi **Multilingual XML Sitemaps** (WordPress Core `MultilingualSitemapProvider` `/wp-sitemap-multibasa-{lang}-1.xml` per bahasa + `wp_sitemaps_posts_entry`, plus filter canonical & `og:locale` Yoast/Rank Math/AIOSEO) agar mesin pencari menemukan semua URL `/id/`, `/ja/`, `/ar/`, dll. beserta slug terjemahannya secara otomatis.
* **Gate Verifikasi:** Meta tag SEO, URL slug, dan entri XML sitemap memunculkan URL tiap bahasa secara valid.

### Fase K — Katalis Theme & Plugin `.po`/`.mo`/`.l10n.php`/`.json` AI Translator
* **Skill:** `wp-ai-translator-builder` | **Ref:** `po-parser-pattern.php`, `mo-binary-compiler.php`
* [x] Implementasikan `Integrations\GettextTranslator` & `Integrations\SourceStringExtractor`: scanner **WordPress Core (`default`)** + 100% tema (aktif/induk/non-aktif), plugin folder, plugin single-file, dan MU-plugin (diurutkan sistem & aktif di atas), pemasangan 1-klik paket bahasa resmi **WordPress Core + Plugin & Tema aktif WordPress.org** (`wp_download_language_pack()` + `translations_api()` untuk WooCommerce/Astra/Elementor/Yoast via `/gettext/install-core-packs` tanpa membakar kuota AI), layering override MultiBasa di atas paket resmi (agar override parsial tidak pernah jatuh ke bahasa Inggris), reload otomatis `default` textdomain & `WP_Locale` di `Router::reload_core_locale()`, ekstraksi otomatis string langsung dari kode sumber PHP (`token_get_all()`) + `block.json` + `theme.json` + `wp-includes` frontend, `PoParser` pure-PHP, serta editor manual + tombol *Pindai Ulang Sumber* (`rescan=1`).
* [x] Implementasikan compiler output **ganda** `.mo` + **WP 6.5+ `.l10n.php`** + Jed `.json`, tersimpan ketat di `WP_CONTENT_DIR . '/languages/multibasa/'` (divalidasi `realpath()`, anti path-traversal), hook `load_translation_file` + `load_textdomain_mofile`, dan preload override terkompilasi pada `init` (`preload_compiled_overrides()`).
* [x] Implementasikan batch AI 1-klik *"Auto-Translate Missing/Fuzzy Strings"* di `Integrations\GettextAiBatch`.
* **Gate Verifikasi:** Unit test `PoMoCompilerTest` (*round-trip* `.po` → `.mo` + `.l10n.php` + tolak `../../wp-config.php`) lulus.

### Fase L — Language Switcher Frontend (Zero-Bloat & RTL Ready)
* **Skill:** `wp-admin-ui-react` | **Ref:** `design-system-and-ux.md`, `locales-rtl-and-flags.md`
* [x] Bundel bendera SVG lokal minimalis di `assets/flags/*.svg` (nol CDN eksternal).
* [x] Implementasikan `Frontend\Switcher`: Gutenberg Dynamic Block (`block.json` apiVersion 3 + `render.php`), **Widget Native Elementor Free & Pro bernama `MultiBasa`** (`Integrations\ElementorSwitcherWidget` lengkap dengan kontrol Content & Style di Elementor Editor), Shortcode `[mlbs_switcher]`, Floating Switcher `< 5 KB` vanilla JS (nol jQuery, menghormati 100% pilihan `dropdown` / `inline` / `flags`), **CSS defensif anti-konflik semua tema WordPress** (`assets/frontend/switcher.css` di-enqueue identik di frontend & pratinjau interaktif `SwitcherPreview.jsx` lengkap dengan toggle tema terang/gelap), dan **nama bahasa/negara dinamis ringkas sesuai bahasa aktif** (`Settings::get_localized_language_name()` — tanpa awalan berulang `Bahasa`/`Basa`: saat aktif `Indonesia` tampil `Indonesia`, `Inggris`, `Jepang`, `Korea`; saat aktif `English` tampil `English`, `Indonesian`, `Japanese`, dll.).
* [x] Gunakan **CSS Logical Properties** agar tampilan otomatis rapi di mode LTR maupun RTL (Arab).
* [x] **[Gap Audit WP-2]** Tambahkan MetaBox **Appearance → Menus (`nav-menus.php`)** agar pemilih bahasa dapat ditambahkan langsung sebagai item menu navigasi klasik WordPress tanpa shortcode (`#mlbs-language-switcher`).
* [x] **[Gap Audit WP-3]** Implementasikan **Browser Language Auto-Detect Suggestion Banner** (`auto_detect_banner` — bar saran non-intrusif berbasis bahasa browser dengan dismiss `localStorage`, tanpa auto-redirect paksa agar aman bagi Googlebot) beserta toggle di `SwitcherTab`.
* **Gate Verifikasi:** Switcher merender `<a href="..." hreflang="...">` SEO-crawlable, aksesibel via keyboard, dan responsif di mobile/desktop.

---

## Bagian 4 — WordPress Admin React SPA & Pro License Client (Fase M–O)

### Fase M — Manajemen REST API WordPress (`/wp-json/<slug>/v1/*`)
* **Skill:** `wp-ai-translator-builder` + `wp-admin-ui-react`
* [x] Implementasikan `Admin\RestController` dengan `permission_callback` eksplisit (`manage_options` / `edit_post`), validasi & sanitasi schema `args`, dan verifikasi `X-WP-Nonce`.
* [x] Endpoint lengkap: `/stats`, `/settings` (+ Export/Import JSON Settings & Cache Purge), `/providers/test`, `/jobs/start`, `/jobs/{id}`, `/jobs/{id}/tick`, `/jobs/{id}/control`, `/translate/object`, `/gettext/domains`, `/gettext/strings`, `/gettext/compile`, `/glossary` (+ CSV import/export), dan `/license/*` (hanya di Pro).
* **Gate Verifikasi:** Tidak ada API key mentah di respons GET; request tanpa nonce/capability mengembalikan `401`/`403`.

### Fase N — Modern Craftsman Admin React SPA & Editor Sidebar
* **Skill:** `wp-admin-ui-react` | **Ref:** `design-system-and-ux.md`
* [x] Bangun Admin SPA dengan `@wordpress/scripts`, `@wordpress/components`, `@wordpress/api-fetch`, `@wordpress/i18n` (di-enqueue **hanya** di `$hook_suffix` halaman MultiBasa), layout **fluid full-width responsif** tanpa ruang kosong kanan, serta **submenu WordPress & URL permalink tersendiri** per tab (`admin.php?page=multibasa`, `multibasa-languages`, `multibasa-providers`, `multibasa-bulk`, `multibasa-gettext`, `multibasa-glossary`, `multibasa-switcher`, dan `multibasa-license` khusus Pro) yang sinkron dua arah via `history.pushState`/`popstate`.
* [x] Terapkan **Arc UI (`uiarc.dev`) Design System (Anti-AI-Slop)** di seluruh antarmuka plugin WordPress: Admin SPA (`App` shell, `ActiveProgressCard`, `DashboardTab`, `LanguagesTab`, `ProvidersTab`, `BulkTranslateTab`, `GettextTab`, `GlossaryTab`, `SwitcherTab`, `SetupWizard`, & Pro `LicenseTab`) dan **Live Visual Page Translator** (`assets/live-editor/*`) menggunakan 15 komponen & token resmi (`foundation.css`, `live-editor.css`, `live-preview-bridge.css`, `MetricCard`, `AnimatedCounter`, `Button`, `SegmentedControl`, `SortableDataTable`, `Badge`, `Progress`, `Skeleton`, `EmptyState`, `Alert`, `Switch`, `Input`, `Textarea`, `SearchField`, `ConfirmMorph` + `motion` + `lucide-react`), permukaan netral `oklch`, garis `1px`, aksen `--tone-teal`, bobot tipografi `400`/`500`, `tabular-nums`, nol gradien ungu-pink, nol emoji pada tombol/heading.
* [x] Bangun 7 tab inti (`DashboardTab` Command Center berbasis **Arc UI (`uiarc.dev`)** dengan komponen nyata `MetricCard`, `AnimatedCounter`, `Button`, `SegmentedControl`, `SortableDataTable`, `Badge`, `Progress`, `Skeleton`, `EmptyState`, & `Alert`, 4 KPI 30-hari akurat + metrik error API, **Matriks Cakupan Per Bahasa Aktif** beserta pintasan `Situs` & `Live Edit`, **Panel Status Sistem** dengan 1-klik `Tes` AI & `Segarkan` Permalink, panel Aktivitas bertab `SegmentedControl` untuk Riwayat Antrean + detail `last_error` + `Coba ulang`/`Bersihkan riwayat` & **Log API Terbaru**, serta *3-step First-Run Setup Card*, **5-Step Setup Wizard** `SetupWizard.jsx` di `admin.php?page=multibasa-wizard` berarsitektur *split-rail* editorial dimulai dari pemilihan paket & aktivasi lisensi → bahasa & preview URL → provider AI + tes koneksi live → preview switcher live + paket bahasa WP Core → ringkasan + **One-Click Terjemahkan Seluruh Situs ke Semua Bahasa** via `GET /wizard/site-inventory` mencakup 100% cakupan per bahasa: paket WP Core, Identitas Situs & Widget, Post/Halaman/CPT/Elementor/SEO/Slug UTF-8, Produk WooCommerce, Kategori/Tag, Menu Navigasi, Media Alt/Caption, serta string `.po`/`.mo`/`.l10n.php` WP Core + Tema Aktif + Plugin Aktif dengan auto-retry limit AI sampai selesai & tombol hentikan aman, serta otomatis membuka ringkasan selesai + tombol **Konfigurasi Ulang** bila wizard sudah pernah diselesaikan, `LanguagesTab`, `ProvidersTab`, `BulkTranslateTab`, `GettextTab` editor *side-by-side*, `GlossaryTab`, `SwitcherTab` + **Bahasa Plugin (`admin_language`: otomatis mengikuti bahasa WordPress / ID / EN)** + Export/Import Settings & Cache Clear) + `LicenseTab` & panel *Agency White-Label* (khusus build Pro di `assets/src/pro/`), dilengkapi **kartu progress global persisten (`ActiveProgressCard`)** yang selalu tampil di semua tab & sub-tab, serta integrasi langsung di daftar WordPress `wp-admin/edit.php` (**row action `Translate`**, **kolom status bahasa `MultiBasa`**, **Bulk Action `Terjemahkan dengan MultiBasa`**, & modal Translate + Side-by-Side Editor per Post, Page, Produk WooCommerce & CPT), plus **Live Visual Page Translator (`Translate Page` khusus di WordPress Admin Bar)** (`Frontend\LiveEditor` + `assets/live-editor/*` + REST `/live-editor/*` + server-side `OutputFilter::apply_visual_strings_to_html()` berarsitektur *token-based shielding* lossless anti-libxml yang 100% menjaga integritas HTML5 doctype, inline style, SVG camelCase, dan stylesheet late-enqueued tema seperti Blocksy) dengan split-screen point-and-click berstandar **Arc UI**, pemindaian 100% halaman terender (Header, `<head>` Meta/SEO, Konten/Elementor/Produk, Gambar `alt`/`title`, Form `placeholder`, Sidebar & Footer), scope **ketat per halaman** (`page_key`), edit manual real-time, & **Auto Translate Builder** 1-klik.
* [x] Bangun per-post Gutenberg `PluginDocumentSettingPanel` + Classic/WooCommerce MetaBox, serta sembunyikan seluruh toggle khusus Pro di edisi Free (patuh WordPress.org Guideline #5).
* [x] **[Live Editor Full-Page Selection Architecture]** Sempurnakan pendeteksian seleksi elemen di Live Editor (`live-preview-bridge.js` & `live-editor.js`) dengan dukungan Unicode-aware regex (`\p{L}|\p{N}`) untuk teks pendek CJK/Arab/angka, pemindaian atribut lengkap (`alt`, `title`, `placeholder`, `aria-label`, `button`, `option`), deteksi koordinat kursor langsung (`document.caretRangeFromPoint` / `caretPositionFromPoint`), registrasi dinamis instan di tempat (*On-the-Fly Dynamic Registration* `dom_*` + event `mlbs:dynamic-item-added`) saat mengklik elemen baru/tersembunyi/offcanvas/modal/accordion, serta `MutationObserver` DOM 300ms debounce sehingga 100% halaman dapat diseleksi tanpa celah.
* [x] **[Gap Audit WP-4 & User Profile UX]** Lengkapi `BulkTranslateTab` dengan kontrol **Pagination** (`page` > 25 item), filter status (**Belum Diterjemahkan / Perlu Update**), filter kategori/stok khusus produk WooCommerce, tombol 1-klik **Auto Translate ALL** (engine bersama `fullSiteTranslator.js` untuk menerjemahkan 100% seluruh situs tanpa terlewat ke semua bahasa target dengan progress persisten lintas tab & auto-retry limit AI), tombol **Semua Bahasa**, indikator cakupan bahasa (`X/Y bahasa`) per konten, sub-tab khusus **Slug URL** (`/slugs`), **SEO & Meta Deskripsi** (`/seo-meta` — Yoast/RankMath/AIOSEO/WP Core dengan penghitung karakter 60/160), **Menu & Media** (`/menus-media` — label menu navigasi & alt/caption gambar + AI batch 1-klik), serta penanganan cerdas **User & Profil Penulis** (indikator status `Bio kosong`, link cepat `profile.php`, pencegahan antrean kosong, & panduan modal edit berdampingan bila biografi profil di WordPress belum diisi).
* **Gate Verifikasi:** `npm run build && npm run build:blocks` sukses 0 error; tampilan bersih tanpa console error.

### Fase O — Otomasi Pro License Client & 1-Klik Auto-Updater (`plugin/src/Pro/`)
* **Skill:** `wp-plugin-release-and-monetize` | **Ref:** `self-hosted-license-client.php`
* [x] Implementasikan `Pro\Bootstrap`, `Pro\LicenseClient` (`activate`, `deactivate`, `validate` cache 24 jam + validasi live saat tab `Lisensi & Pro` dibuka + *grace period* 7 hari + seluruh domain aktif termasuk `localhost` dihitung ke kuota + auto-deteksi server Laravel monorepo lokal di `localhost` sambil tetap default ke `https://multibasa.com` di production + *graceful expiration*).
* [x] Implementasikan `Pro\SelfHostedUpdater` (`pre_set_site_transient_update_plugins` & `plugins_api` changelog modal terhubung ke `POST /api/v1/releases/check`).
* [x] Pastikan seluruh modul terjemahan (Posts/Pages/CPT, WooCommerce HPOS, Elementor v3/v4, SEO + Slug UTF-8 + XML Sitemap, & Sistem/Tema/Plugin AI Batch) tersedia penuh di **Free Edition** (`src/Integrations/`) dengan batas **maksimal 1 bahasa target** (Default + 1 bahasa switcher) dan tanpa White-Label; hanya lisensi, pembuka bahasa tanpa batas, Agency White-Label, & Auto-Updater yang berada di `plugin/src/Pro/` & `plugin/assets/src/pro/` (`--edition=free` membuangnya total sesuai *WordPress.org Guideline #5*), dan instalasi tanpa lisensi aktif selalu tampil sebagai **Free Edition** (`is_pro_active = false`).
* **Gate Verifikasi:** Unit test `LicenseClientTest` lulus; `--edition=free` berjalan mandiri tanpa error fatal.

---

## Bagian 5 — Laravel 11/12 Self-Hosted License Server & Storefront (Fase P–U)

### Fase P — Pondasi Laravel 12 & Konfigurasi Keamanan (`Laravel/`)
* **Skill:** `laravel-license-server` | **Scope:** `Laravel/`
* [x] Bootstrap Laravel 12 (`v12.12.2` / PHP 8.2–8.4+ compatible) di folder `Laravel/` lengkap dengan Composer, npm, dan koneksi DB `ide_laravel`.
* [x] Konfigurasi private disk `releases` di `Laravel/storage/app/private/releases/` (larangan keras menyimpan `.zip` di `public/`).
* [x] Konfigurasi `RateLimiter` untuk grup `/api/v1/licenses/*` dan `/api/v1/releases/*`, Queue driver (database/redis), Auth/Admin role middleware, dan `.env.example` bersih tanpa secret.
* **Gate Verifikasi:** `bash .agents/skills/laravel-license-server/scripts/verify-laravel.sh Laravel` lulus 0 failure.

### Fase Q — Query & Skema Database License Server (Migrations, Models & Seeders)
* **Skill:** `laravel-license-server` | **Ref:** `api-contract-and-schema.md`
* [x] Buat 7 migrasi & model Eloquent bertipe ketat: `plans`, `bank_accounts` (rekening transfer manual), `orders` (mendukung `midtrans` & `manual_bank`, `unique_code`, `payable_amount_idr`, `payment_proof_path`, `verified_by`, `rejection_reason`), `licenses`, `license_activations`, `plugin_releases`, `webhook_logs` (plus kolom `is_admin` pada `users` dan tabel `coupons`).
* [x] Buat `PlanSeeder` (*Personal* 1 domain tahunan, *Business* 5 domain tahunan, *Agency* Unlimited domain & **Lifetime** sekali bayar + `white_label: true`), `BankAccountSeeder` (BCA/BRI/Mandiri), dan `AdminUserSeeder`.
* [x] Implementasikan `DomainNormalizer` & `LicenseKeyGenerator` (kriptografis via `random_bytes()`, format `XXXXX-XXXX-XXXX-XXXX-XXXX`).
* **Gate Verifikasi:** `php artisan migrate:fresh --seed` di DB testing berjalan bersih 0 error.

### Fase R — REST API Lisensi & Signed Release Auto-Updater (`/api/v1/*`)
* **Skill:** `laravel-license-server` | **Ref:** `api-contract-and-schema.md`
* [x] Implementasikan 5 endpoint sinkron 1:1 dengan `src/Pro/`:
  * `POST /api/v1/licenses/activate`
  * `POST /api/v1/licenses/deactivate`
  * `POST /api/v1/licenses/validate`
  * `POST /api/v1/releases/check` (mengembalikan `URL::temporarySignedRoute()` 10 menit + `sha256`)
  * `GET /api/v1/releases/download/{release}` (`signed` middleware + streaming dari private storage)
* **Gate Verifikasi:** Laravel Feature Tests untuk kuota ketat seluruh domain (termasuk `localhost`), penolakan `license_key` di query string (`400`), kedaluwarsa, dan signed URL `403` lulus 100%.

### Fase S — Storefront, Halaman Harga & Checkout 1-Halaman (Craftsman UI)
* **Skill:** `laravel-license-server` | **Ref:** `design-system-and-ux.md`
* [x] Bangun Landing Page berkelas (Anti-AI-Slop) dengan logo SVG resmi & favicon MultiBasa (`public/images/multibasa-logo.svg` pada navbar, footer, Admin Panel & Invoice): Hero dengan **preview produk interaktif nyata** (switch ID ↔ EN ↔ JA + preview URL `/en/` & SEO), bagian fitur inti, perbandingan jujur Free vs Pro, dokumentasi singkat, dan FAQ.
* [x] Bangun 3 kartu harga transparan (`Personal`, `Business`, `Agency`) dengan `tabular-nums`, tanpa *fake urgency/countdown*.
* [x] **[Storefront Arc UI Standards]** Terapkan sistem desain resmi Arc UI (`uiarc.dev`) di seluruh Storefront Laravel (Home, Interactive Product Demo, Feature Cards, Pricing Grid, FAQ, Checkout 1-halaman, & Order Status / Bank Transfer) dengan token warna OKLCH, netral tenang (`--neutral-0` s.d. `--neutral-11`), aksen *Deep Teal* `oklch(50% .095 182)`, bobot regular 400 & medium 500, serta *sentence case* universal tanpa gradien ungu/pink.
* [x] **[Storefront Multi-Page Architecture & Linear/Arc Studio UI]** Rombak arsitektur Storefront dari single-page panjang menjadi sistem multi-page modular berstandar Arc UI & Linear/Raycast aesthetic: **Beranda (`/`)** dengan Hero Studio Window interaktif (Live Storefront ID/EN/JA/AR RTL, AST Tokenizer code view, & WP Admin queue) + Bento Grid arsitektur; **Fitur & Arsitektur (`/fitur`)** dengan diagram alur BYOK visual & 6 bento cards; **Harga & Lisensi (`/harga`)** dengan kalkulator penghematan interaktif dinamis & akordeon FAQ mulus; **Tentang Kami (`/tentang`)** dengan manifesto kedaulatan data; **Panduan & Dokumentasi (`/panduan`)** dengan roadmap onboarding bertahap & blok Nginx siap salin; dan **Kontak & Dukungan (`/kontak`)** dengan saluran terverifikasi & live SLA indicators, lengkap dengan SEO redirect aliases (`/features`, `/pricing`, `/about`, `/docs`, `/contact`), navigasi active state, dan 4-column engineering footer.
* [x] **[Arc UI About Page Redesign & Storefront Navigation Order]** Sempurnakan urutan navigasi Storefront pada Desktop capsule segmented nav (`.arc-site-header-nav-list`) dan Mobile drawer sheet (`.sheetList`): `Beranda`, `Tentang`, `Fitur`, `Harga`, `Panduan`, `Kontak`. Redesain total halaman **Tentang (`/tentang` & alias `/about`, `about.blade.php`)** berstandar Arc UI (`uiarc.dev`):
  1. **Bebas AI-Slop & Copywriting Bernas:** Meniadakan jargon generik AI, eyebrow badges, dan tanda baca ornamen; menggunakan kalimat lugas bahasa pengembang (*developer-to-developer*) menjelaskan filosofi kedaulatan data WordPress dan independensi dari sewa cloud bulanan berbasis kata.
  2. **Editorial Hero & Tabular Facts Strip:** Judul jernih *Tentang MultiBasa dan independensi website WordPress* dengan 4 metrik tabular (`100% lokal`, `0 rupiah`, `0 ms runtime`, `GPLv2 & PHP 8.4+`).
  3. **Tabel Komparasi Arsitektur (@uiarc/comparison-table):** Mengadopsi tabel komparasi resmi Arc UI persis seperti pada Home Band 4 (`.arc-compare-table-card`) membandingkan 4 aspek evaluasi antara *Plugin Terjemahan SaaS Konvensional* vs *MultiBasa: Kepemilikan Penuh* dengan badge hero, checkmark solid deep teal, chip nilai (*Hemat hingga 98%*, *Kedaulatan Database*, *0ms Script Browser*, *Aktif Seumur Hidup*), footer legend, dan tombol aksi ke paket lisensi.
  4. **Lini Masa Rekayasa Sistem (Arc UI Stepper @uiarc/stepper):** Mengadopsi komponen Stepper resmi Arc UI (`.arc-stepper`) dengan indikator marker disc bernomor & centang teal, lintasan konektor horizontal ke vertikal responsif, halo ring aktif pada tahap live v1.0.0, dan badge monospace merangkum 4 tahapan riil (AST HTML tokenizer, BYOK adapter, WooCommerce HPOS/Elementor Atomic, hingga rilis v1.0.0).
  5. **Transisi Bersih ke Arc Centered CTA (@uiarc/cta-section):** Menghilangkan blok kartu tim dan langsung menghubungkan Stepper ke Centered CTA penutup dengan link langsung ke `/panduan` dan `/harga` tanpa elemen dekoratif berlebih, terverifikasi 100% via Vite build, 19 Laravel tests, 35 WP tests, dan inspeksi visual Playwright desktop + mobile.
* [x] **[Arc UI Features & Technical Architecture Page Redesign]** Redesain total halaman **Fitur & Arsitektur Teknis (`/fitur` & alias `/features`, `features.blade.php`)** berstandar Arc UI (`uiarc.dev`):
  1. **Editorial Hero & 4-Fact Tabular Strip:** Headline bersih tanpa *eyebrow badge* dengan metrik tabular `100% lokal`, `AES-256-GCM`, `0 ms script`, dan `PHP 8.2–8.4+`.
  2. **Topologi Jaringan Mandiri vs Proksi:** Diagram alur 3-stage interaktif (`Server Hosting Anda` -> `Direct AI Request (BYOK)` -> `Google / DeepL / OpenAI`) memverifikasi transmisi langsung HTTPS via `wp_safe_remote_post()`, kunci terenkripsi, zero middleman proxy, dan zero markup token.
  3. **6 Modul Rekayasa Teknis dengan Mockup Kode:** Bento cards dengan dark terminal & JSON schema preview untuk enkripsi AES-256-GCM, Elementor v3/v4 atomic `strings_map` overlay (zero CSS invalidate), WooCommerce HPOS zero-404 route mapping, Google Search Central BCP 47 hreflang cluster dengan UTF-8 slugs, live source string extractor (`.mo` & `.l10n.php`), dan human editorial lock protection.
  4. **Matriks Spesifikasi Model AI (@uiarc/table):** Tabel responsif dengan status dot, ID model monospace, tarif token grosir, dan profil penggunaan, dilengkapi scroll horizontal ramah mobile.
  5. **Persyaratan Server & Centered CTA:** 4 kartu spesifikasi teknis produksi (PHP 8.0-8.4+, WP 6.4-6.8+, MySQL 5.7+, Nginx/LiteSpeed) dan Arc Centered CTA leading to `/download/free` & `/harga`.
* [x] Bangun halaman Checkout 1-halaman yang tenang: form ringkas (Nama, Email, WhatsApp, Kupon opsional), pilihan **Bayar Otomatis via Midtrans** (Snap: QRIS, VA BCA/BRI/BNI/Mandiri, GoPay/ShopeePay) **atau Manual Bank Transfer** (tampilkan rekening tujuan, nominal + kode unik 3 digit, tombol *Copy Nominal*, dan form upload bukti transfer), serta ringkasan order *sticky*.
* **Gate Verifikasi:** Responsif penuh (`375px`–`1440px`), aksesibel, 0 error console/build Vite, dan `StorefrontNavigationTest` lulus 100%.

### Fase T — Transaksi Midtrans (Webhook SHA-512) & Manual Bank Transfer Fulfillment
* **Skill:** `laravel-license-server` | **Ref:** `payment-webhooks-indonesia.md`
* [x] Implementasikan `MidtransService` (Snap Token creation + mode Sandbox/Production via `config('services.midtrans.*')`) dan Webhook Controller di `routes/api.php`: verifikasi signature SHA-512 (pakai raw string `gross_amount`) via `hash_equals()`, cek nominal eksak, fulfillment idempoten di dalam `DB::transaction()` + `lockForUpdate()`, auto-revoke lisensi saat `refund`/`chargeback`, dan simpan audit ke `webhook_logs`.
* [x] Implementasikan `ManualBankTransferService`: generator kode unik 3 digit anti-bentrok untuk order aktif, upload bukti transfer tervalidasi (`jpg`/`png`/`webp`/`pdf` maks. 3 MB) ke private storage `storage/app/private/payment-proofs/` (bukan `public/`), serta alur **Admin Approve** (idempoten di `DB::transaction()` + `lockForUpdate()` → terbitkan License Key) & **Admin Reject** (kirim alasan penolakan agar pembeli bisa upload ulang).
* [x] Dispatch email otomatis (Queued Mailable `after_commit`) untuk instruksi transfer manual, konfirmasi lunas berisi License Key + panduan install + link Customer Portal.
* [x] **[Gap Audit LRV-1]** Buat **Scheduled Housekeeping Command** (`php artisan multibasa:housekeeping` terjadwal tiap 15 menit di `routes/console.php`) untuk menandai order `pending` > 24 jam menjadi `expired` (membebaskan kode unik 3 digit) dan menyinkronkan status lisensi kedaluwarsa.
* [x] **[Gap Audit LRV-2]** Hubungkan konfigurasi `services.multibasa.whatsapp_support` ke tombol bantuan cepat WhatsApp (`wa.me`) di halaman Order & Customer Portal (+ opsional webhook notifikasi WhatsApp).
* **Gate Verifikasi:** Feature Test Midtrans webhook duplikat (idempoten 100%), signature palsu (`403`), refund auto-revoke, upload bukti transfer valid/invalid, dan Admin Approve/Reject lulus semua.

### Fase U — User Customer Portal & Admin Panel Laravel
* **Skill:** `laravel-license-server` | **Ref:** `design-system-and-ux.md`
* [x] Bangun **Customer Portal (`/dashboard`)**: kartu lisensi dengan 1-klik *Copy Key*, tombol *Download Pro vX.Y.Z (.zip)* (signed route), meteran domain (`1 / 5` seragam untuk seluruh domain aktif), 1-klik *Lepas Domain* dengan konfirmasi, status order transfer manual (bisa upload ulang bukti jika ditolak), dan riwayat invoice cetak/PDF.
* [x] Bangun **Admin Panel (`/admin`)**: ringkasan omzet & order, antrean **Verifikasi Transfer Manual** (preview bukti transfer dari private storage ber-header `nosniff` + sandbox CSP + tombol 1-klik *Approve & Terbitkan Lisensi* / *Reject*), CRUD rekening bank (`bank_accounts`), manajemen lisensi manual (otomatis kirim email kredensial) lengkap dengan **daftar domain aktif & tombol 1-klik Lepas**, uploader rilis Pro (`dist/release-manifest.json`), kupon promo, dan inspektor `webhook_logs`.
* [x] **[Gap Audit LRV-3]** Tambahkan fitur **Lupa / Reset Kata Sandi via Email** (`/forgot-password`, `/reset-password/{token}`) dan form **Ubah Kata Sandi** (`/dashboard/password`) bagi Pelanggan & Admin.
* [x] **[Gap Audit LRV-4]** Implementasikan alur **Perpanjangan Lisensi In-Place (`+1 Tahun`) & Upgrade Tier Selisih Harga/Prorata (`Personal → Business → Agency`)** di `/dashboard` tanpa menerbitkan `license_key` terpisah baru.
* [x] **[Gap Audit LRV-5]** Tambahkan **Pencarian & Filter Lisensi** di `/admin/licenses` (cari `license_key`, email pemilik, atau domain aktif) serta aksi edit masa berlaku (`expires_at`) & batas kuota (`max_activations`).
* [x] **[Gap Audit LRV-6]** Tambahkan aksi **Publish/Unpublish Toggle & Hapus Rilis** di `/admin/releases`, serta **Collapsible JSON Payload Viewer** di `/admin/webhooks`.
* [x] **[Customer Portal & Admin Panel Arc UI Transformation]** Terapkan sistem desain resmi Arc UI (`uiarc.dev`) di seluruh Customer Portal (`/dashboard`, invoice cetak profesional), Halaman Autentikasi (`/login`, `/register`, `/forgot-password`, `/reset-password`), dan Admin Panel (`/admin`, `/admin/orders`, `/admin/licenses`, `/admin/releases`, `/admin/coupons`, `/admin/bank-accounts`, `/admin/webhooks`) menggunakan komponen `.arc-bento-card`, `.arc-table`, `.arc-badge`, `.arc-input`, `.arc-btn-*`, tabular numerals, zero em dashes (`:` bukan `—`), bobot font regular 400 & medium 500 saja, serta penanganan tangguh auto-sync rilis (`ReleaseSyncService` try-catch disk storage fallback).
* [x] **[Gap Audit LRV-7 & Coupon Delete Route]** Sempurnakan aksi **Hapus Kupon Promo** di `/admin/coupons` (`DELETE /admin/coupons/{coupon}` via `AdminPanelController::deleteCoupon()`) dan pastikan seluruh rute Admin Panel bebas dari `RouteNotFoundException` via automated feature test `test_all_admin_views_render_with_status_200` dan `test_admin_can_manage_and_delete_coupons`.
* [x] **[Arc UI Motion & Spring Animation System]** Integrasikan sistem animasi & gerak resmi dari `uiarc.dev/motion` di seluruh aplikasi Laravel: critically damped spring tokens (`--ease-spring: linear(...)`), tactile button press feedback (`:active` scale `0.97`), card elevation spring lift (`translateY(-2px)` pada hover), modal/dialog spring entrance (`arc-dialog-panel` naik 8px dan meregang dari scale 0.96 ke 1.0 dengan penutupan Escape / backdrop click), morphing copy button feedback (`Tersalin!` checkmark badge), live status breathing beacon (`.arc-pulse`), serta perlindungan aksesibilitas `prefers-reduced-motion: reduce`.
* [x] **[Storefront Band 3 Interactive Editorial Product Tour & 6 Living UI Illustrations]** Mengganti carousel/grid kartu pada Band 3 Storefront (*Semua yang Anda butuhkan untuk website WordPress multibahasa*) dengan **Product Tour Interaktif asimetris `5 : 7` berbasis *pinned sticky scroll track*** lengkap dengan **animasi masuk berjenjang khas HeroLumen (`arc-hero-rise` & `arc-stage-rise`)**: saat memasuki viewport, judul `h2` (0ms), deskripsi (80ms), panggung ilustrasi (100ms), dan akordeon `01–06` (160ms) terungkap anggun dengan blur halus lalu bertransisi bersih ke `arc-revealed` tanpa mengganggu sticky; pada desktop (`min-width: 1024px` & `min-height: 700px`), `.arc-tour-scroll-track` (`calc(100vh + 5 * 44vh)`) mem-pin `.arc-tour-sticky` di `top: 76px` sehingga menggulir ke bawah (`01 → 06`) maupun ke atas (`06 → 01`) otomatis membuka & menutup item akordeon `01–06` (`grid-template-rows`) selaras dengan garis progres vertikal `2px` (`--tour-progress`) dan indikator langkah `01 / 06 · Scroll` tanpa lonjakan tata letak; klik item maupun navigasi keyboard (`ArrowUp/Down/Home/End`) ikut memilih dan menggulir halus ke segmen fitur tersebut (`scrollToStep()`), sedangkan di layar `< 1024px` atau `< 700px` tinggi otomatis turun menjadi tumpukan statis (`Judul -> Panggung -> Akordeon`). Kolom kanan menampilkan **6 ilustrasi UI interaktif buatan presisi (HTML/CSS/SVG)** di atas kanvas *dot-grid* `20px × 20px` tanpa titik macOS/blob/gradien neon: (01) Live Visual Editor (`Desktop | Tablet | Mobile` + *popover* edit `ID → JA`), (02) Antrean massal & editor *side-by-side* + kunci revisi manual, (03) Diagram routing URL `/en/`, `/ja/`, `/ar/` RTL & Yoast/Rank Math/XML Sitemap, (04) Pipa kompilasi Gettext `.po` → `.mo` + `.l10n.php`, (05) Diagram koneksi langsung BYOK (`Gemini`, `DeepL`, `OpenAI`, `LibreTranslate` + *Brand Voice*), serta (06) Pratinjau Switcher `< 5 KB` (`Terang | Gelap`) + Glosarium Merek; dilengkapi tombol opsional `Lihat tampilan asli plugin` untuk membuka modal Quick Look screenshot 2× Retina, serta terverifikasi via build Vite, 19 Laravel tests, 35 WP tests, dan inspeksi visual CDP desktop (step 01, 03, 06, scroll-up 02) + mobile.
* [x] **[Storefront Band 4 Arc UI Us-vs-Them Comparison Table (@uiarc/comparison-table)]** Mengganti perbandingan pada Band 4 dengan **Tabel Komparasi Resmi Arc UI (@uiarc/comparison-table)** berbalut **Copywriting Jelas, Lugas & Bebas Rancu (*Terjemahkan Sekali. Miliki Selamanya. Tanpa Biaya Berlangganan.*)** dengan **Elevasi Visual Kolom MultiBasa (Seamless High-Craft Framing)**: disajikan dalam kartu panel terpadu (`.arc-compare-table-card`) dan scroller responsif (`.arc-compare-table-scroller`) dengan 3 kolom komparatif (`Aspek Evaluasi`, `Plugin SaaS Konvensional` ber-pill `SISTEM SEWA SAAS`, dan `MultiBasa: Kepemilikan Penuh` yang ditonjolkan secara harmonis tanpa garis atas kaku, menggunakan pembatas hairline 1px alami, tajuk rata panel, badge pill hero pekat, latar kolom arsir emerald-teal 6–9%, checkmark solid deep teal dengan glyph putih, serta chip nilai *Hemat hingga 98%*, *Kedaulatan Database*, *0ms Script Browser*, *Aktif Seumur Hidup*); membandingkan 4 baris aspek evaluasi (*Model Biaya & Langganan*, *Penyimpanan & Privasi Data*, *Performa & Skor SEO*, *Kelangsungan Hasil Terjemahan*) dengan baris footer ber-CTA `Pilih Paket Lisensi`, serta animasi masuk berjenjang khas HeroLumen (`arc-reveal`), terverifikasi lewat build Vite, 19 Laravel tests, 35 WP tests, dan inspeksi visual CDP desktop + mobile.
* [x] **[Storefront Band 5 Arc UI Plan Comparison Table Architecture (@uiarc/comparison-table) & Paket Free Edition]** Mengimplementasikan spesifikasi resmi Arc UI Comparison Table (`@uiarc/comparison-table`) dengan 4 tingkatan paket (`Free Edition`, `Personal`, `Business`, dan `Agency` unggulan) secara tepat guna pada dua tingkat halaman:
  1. **Halaman Beranda (`home.blade.php` Band 5 `#harga`):** Menampilkan versi perbandingan umum yang ringkas (*concise high-conversion edition*, 9 baris inti: *Domain WordPress*, *Masa Aktif Lisensi*, *Biaya Perpanjangan*, *Bahasa Target Aktif*, *WooCommerce & Elementor*, *SEO & Slug UTF-8*, *Auto-Update 1-Klik*, *Agency White-Label*, dan *Prioritas Bantuan*) untuk 4 paket (`Free`, `Personal`, `Business`, `Agency`), lengkap dengan sakelar *Hanya perbedaan* (menyembunyikan baris yang identik), *Mobile Competitor Picker* 2 kolom (`[Free] [Personal] [Business]` vs `Agency`), dan banner callout ber-CTA yang mengarahkan pengunjung ke matriks teknis lengkap di `/harga#komparasi-lengkap`.
  2. **Halaman Harga Khusus (`pricing.blade.php` `/harga` & `#komparasi-lengkap`):** Menampilkan grid 4 kartu harga teratas (`grid-cols-1 md:grid-cols-2 lg:grid-cols-4` mencakup `Free Edition` Rp 0 dengan tombol `Download gratis (.zip)`, `Personal`, `Business`, dan `Agency`), diikuti matriks perbandingan teknis komprehensif seluruh 19 baris dalam 4 seksi terorganisir (*Kapasitas & Lisensi*, *Fitur Penerjemahan & WordPress*, *Penyedia AI BYOK & Kedaulatan Data*, *Fitur Khusus Agensi & Dukungan*) dengan sticky header kartu paket, sakelar *Hanya perbedaan* yang otomatis menyembunyikan seksi kosong, *Mobile Competitor Picker* responsif, serta baris footer ber-legend dan tombol checkout/download.
  3. **Bebas Scroll Trapping (Anti-Freeze Wheel):** Meniadakan jebakan scroll saat kursor berada di atas tabel dengan menyetel `overscroll-behavior: auto;` dan unconstraint desktop `@media (min-width: 1024px) { overflow-x: visible; }`, memastikan mouse wheel dan trackpad selalu menggulir halaman utama secara mulus; terverifikasi via build Vite, 19 Laravel tests (220 assertions), 35 WP tests, dan inspeksi visual CDP desktop + mobile di kedua halaman.
* [x] **[Storefront Band 6 Call to Action Architecture (@uiarc/cta-section)]** Mengganti kotak CTA statis menjadi implementasi resmi blok **Arc UI CTA Section (@uiarc/cta-section)** dengan container query (`container: cta / inline-size;`), sakelar tata letak segmented control interaktif (`[Tampilan Terpusat] [Tampilan Interaktif]`), dan dua format komprehensif:
  1. **Centered Variant (`variant="centered"`):** Format penutup halaman utama pada kanvas terpusat yang tenang (`color-mix(in oklab, var(--surface-muted) 45%, var(--surface))`), radius konsentris 24px/28px, tipografi display seimbang (`clamp(1.875rem, 1rem + 3.4cqi, var(--text-4xl))`), tombol aksi primer beranimasi panah maju (`transform: translateX(3px)` pada hover, `:active scale(0.97)`), tombol sekunder, serta baris bukti sosial dengan 4 avatar SVG gradien lokal dan teks penenang (*100% data tersimpan di server sendiri · Tanpa biaya langganan bulanan*).
  2. **Split Variant (`variant="split"`):** Format editorial dua kolom yang menyandingkan poin nilai di sisi kiri dengan kartu penyiapan interaktif mandiri (*SetupVisual*) di sisi kanan yang otomatis berprogres saat memasuki viewport (mengunggah plugin, memilih bahasa target, menghubungkan AI, animasi progress bar mengisi ke 100%, dan menampilkan avatar anggota tim).
  3. **Konsistensi Lintas Halaman:** Diterapkan seragam pada penutup `home.blade.php`, `features.blade.php`, dan `about.blade.php`; terverifikasi via 19 automated tests, build Vite bersih, dan 4 screenshot visual Playwright (desktop centered, desktop split, mobile, features).
* [x] **[Storefront Site Footer Architecture (@uiarc/site-footer)]** Mengganti footer Tailwind biasa menjadi implementasi resmi blok **Arc UI Site Footer (@uiarc/site-footer)** pada `layouts/app.blade.php` dengan container queries (`container: site-footer / inline-size;`) yang harmonis dengan grid universal `max-w-7xl` (1280px):
  1. **Intro & In-Place Newsletter:** MultiBasa brand lockup + tagline, formulir pendaftaran email satu cangkang (`.arc-footer-newsletter-row`), validasi alamat email seketika, tombol bermutasi taktil (`Berlangganan` &rarr; spinner &rarr; `✓ Terdaftar`), serta pesan konfirmasi in-place tanpa toast mengganggu.
  2. **Navigasi 3 Kolom & Panah Tautan Eksternal:** 3 kelompok link terorganisir (*Produk & Lisensi*, *Dokumentasi*, *Komunitas & Akun*) dengan ikon panah eksternal (`.arc-footer-external`) yang bergeser dinamis `translate(1px, -1px)` saat disentuh kursor.
  3. **Baris Bawah Minimal & Bersih:** Menyederhanakan baris bawah footer menjadi baris copyright dan legal murni (*Privasi & Keamanan*, *Ketentuan Lisensi*, *Kepatuhan WP.org*); menghapus kluster status sistem dan duplikasi tautan sosial di kanan bawah (tautan komunitas tetap rapi pada kolom navigasi *Komunitas & Akun*).
  4. **Geometri Spacing & Token Anti-Collapse:** Mendefinisikan token fondasi `--space-14: 3.5rem;` di `:root` dan menerapkan padding explicit `padding-top: clamp(3.5rem, 3rem + 2vw, 5rem)` serta `padding-bottom: clamp(2.5rem, 2rem + 1vw, 3.5rem)`, menuntaskan bug padding 0px di atas footer; mengalibrasi Band 6 CTA langsung di atasnya menjadi `pt-8 pb-14 sm:pt-12 sm:pb-18` dengan `.arc-cta-centered-wrap !py-0` sehingga irama vertikal di atas dan di bawah garis batas footer seimbang harmonis (~48px–64px); terverifikasi via 19 feature tests, build Vite bersih, dan tangkapan layar Playwright desktop, transisi CTA-to-Footer, mobile, serta newsletter morphing.
* [x] **[Storefront Documentation & Guides Blog Grid (@uiarc/blog-grid)]** Mengintegrasikan implementasi resmi blok **Arc UI Blog Grid (@uiarc/blog-grid)** pada halaman dokumentasi `docs.blade.php` (`/panduan`):
  1. **Indeks Jurnal Editorial:** Header dengan container-query `container: blog / inline-size`, pil filter kategori responsif (`Semua`, `Memulai`, `Konfigurasi AI`, `SEO & URL`, `WooCommerce & Elementor`, `Gettext & Tema`) dengan active pill indicator, kartu unggulan (*Featured Post*) berukuran besar pada halaman 1, dan grid 3-kolom kartu panduan di bawahnya dengan paginasi halus.
  2. **Pembaca Artikel di Tempat (In-Place Reader):** Transisi pembaca instan (`.arc-blog-reader`) dengan tombol kembali `← Semua panduan`, metadata kategori dan tanggal, byline avatar dan peran penulis, estimasi waktu baca, ilustrasi hero 16:10, paragraf lead, konten teknis terformat, blok kode sintaks, dan kotak peringatan/tips; terintegrasi dengan URL hash `#<post-id>` untuk deep linking langsung dan fokus keyboard yang presisi.
  3. **7 Ilustrasi Teknis SVG Kustom:** Membuat 7 gambar SVG editorial 16:10 asli di `public/images/guides/` (`guide-quickstart.svg`, `guide-byok-ai.svg`, `guide-seo-hreflang.svg`, `guide-woocommerce-hpos.svg`, `guide-elementor-atomic.svg`, `guide-gettext-theme.svg`, `guide-performance-cache.svg`) yang merepresentasikan arsitektur teknis MultiBasa tanpa AI-slop; terverifikasi via 19 feature tests dan Playwright capture (desktop index, category filter, in-place reader, dan mobile).
* [x] **[Customer Portal Studio Architecture & Total Arc UI Redesign]** Redesign Customer Portal dengan arsitektur dua kolom studio (`layouts/portal.blade.php`) yang identik dengan Admin Panel (`layouts/admin.blade.php`), dilengkapi header melayang berlatar frosted-glass (`arc-header-glass`), live breathing beacon (`.arc-pulse`), avatar monogram pengguna, sidebar navigasi `<aside>` ber-anchor smooth scroll (`#summary`, `#licenses`, `#domains`, `#orders`, `#security`), 3 top KPI Bento cards (`Lisensi Pro Aktif`, `Domain WordPress Terhubung`, `Total Transaksi`), header navbar storefront berbentuk Segmented Control kapsul tengah (`site-header`), serta footer 4-kolom berstandar rekayasa (`site-footer`), diverifikasi lewat automated test `test_customer_portal_uses_studio_layout_and_kpi_bento_cards`.
* [x] **[Arc UI Strict Design Discipline & MCP Live Verification]** Verifikasi langsung konektivitas server MCP `arc` (398 komponen/blok aktif), terapkan kepatuhan 100% pada checklist resmi Arc UI (`uiarc.dev`): hapus seluruh titik animasi kedip/ping bergaya AI-slop (`animate-ping`, `arc-pulse` di header, hero pill, footer, portal, dan KPI admin), bersihkan seluruh teks all-caps menjadi natural sentence-case, hapus bayangan dekoratif pada kartu istirahat (kartu bertumpu pada hairline border 1px dengan concentric radii 24px/20px/14px), integrasikan latar cincin konsentris halus pada halaman autentikasi (`login-centered` block), dan bersihkan seluruh ikon dalam rounded tiles.
* [x] **[Arc Site Header Specification (@uiarc/site-header)]** Terapkan implementasi resmi blok `@uiarc/site-header` (`https://uiarc.dev/r/site-header.json`) secara konsisten di seluruh shell aplikasi (`layouts/app.blade.php`, `layouts/portal.blade.php`, dan `layouts/admin.blade.php`): layout berbasis container-query (`container: site-header / inline-size`), transisi dinamis `[data-scrolled="true"]` pada scroll > 8px (border 1px, background solid, shadow resting), navbar kapsul tengah (`data-variant="centered"`) dengan `[data-current="true"]` active indicator pill, aksi taktil (`:active` scale 0.97), dan menu lembar seluler (*mobile sheet*) dengan scrim backdrop semi-transparan.
* [x] **[Universal Layout Width Harmonization (max-w-7xl / 1280px)]** Harmonisasi seluruh lebar kontainer aplikasi secara seragam ke `max-w-7xl` (1280px) dengan padding `px-4 sm:px-6` di seluruh Storefront Landing Page (`layouts/app.blade.php`, `home`, `features`, `pricing`, `about`, `docs`, `contact`), Customer Portal (`layouts/portal.blade.php`), Admin Panel (`layouts/admin.blade.php`), dan `.arc-site-header-inner`, meniadakan lonjakan lebar antar-halaman (1152px vs 1200px vs 1280px).
* [x] **[Arc Hero Section Specification (@uiarc/hero-section)]** Terapkan arsitektur resmi blok `@uiarc/hero-section` (Lumen architecture) dari `uiarc.dev` pada Hero Storefront: latar mesh luminescent yang melayang (*ambient drifting mesh canvas*), animasi masuk terungkap baris-demi-baris (*staggered line reveal* `arc-hero-rise` pada kurva pegas `.16, 1, .3, 1`), tipografi headline berimbang (`arc-hero-title`), serta panggung pameran berperspektif 3D (`perspective: 2200px`, `.arc-hero-stage`, `.arc-hero-glow`, dan `.arc-hero-tilt` `rotateX(15deg) -> 0deg`) yang menaungi jendela studio interaktif.
* [x] **[Hero Typography & Width Calibration (@uiarc/hero-section)]** Kalibrasi lebar judul hero (`max-width: 880px` dan kontainer `max-width: 980px`), ukuran font (`font-size: clamp(1.75rem, 1.15rem + 2.2vw, 2.65rem)` dan `line-height: 1.22`), serta responsivitas mobile 1-baris pada pill pengumuman `.arc-hero-announcement` (`white-space: nowrap`, label ringkas di layar `< 640px`), memastikan hero tetap rapi di mobile maupun desktop.
* [x] **[Arc Logo Marquee Specification (@uiarc/logo-marquee)]** Ganti strip teks pill kompatibilitas statis dengan implementasi resmi blok `@uiarc/logo-marquee` dari `uiarc.dev` bergaya terbuka tanpa kotak card (`.arc-logo-marquee-card` transparan tanpa border/shadow, sejajar grid `max-w-7xl` dengan `container: logos / inline-size`), intro dua kolom seimbang, gradien masker tepian halus (`linear-gradient(to right, transparent, #000 7%, #000 93%, transparent)`), animasi track bergulir berkesinambungan tanpa patah (`@keyframes arc-marquee-travel 28s linear infinite` dengan akselerasi GPU `translate3d`), pause interaktif pada hover track (`.arc-marquee-track:hover`) dan tombol Jeda/Putar (`initArcLogoMarquee` di `app.js`), efek spring hover lift brand (`translateY(-2px) scale(1.04)`), animasi auto-tour & crossfade demo studio window (`arc-demo-swap`), halo glow breathing (`arc-halo-breathe`), progress queue bergaris animasi (`arc-queue-progress`), serta pembersihan aturan reduced-motion global yang mematikan animasi di browser macOS.
* [x] **[Arc Architecture Bento Redesign & Seamless Section Bands (@uiarc/card, @uiarc/resizable-panels, @uiarc/rich-text-editor)]** Hapus latar kotak-kotak `.arc-grid-canvas` agar senada 100% dengan kanvas Hero (`.arc-hero-mesh` memudar halus di tepi bawah), perbaiki grouping & pemisah full-bleed antar-section (`bg-[var(--background)]` bergantian dengan `bg-white border-y border-[var(--border)]`) beserta perbaikan stray closing `</div>` tags, tulis ulang seluruh copy seksi fitur utama dengan bahasa marketing yang mudah dipahami & 100% terverifikasi langsung dari source code plugin MultiBasa (Edit berdampingan & kunci manual, Glosarium merek, WooCommerce produk/variasi/checkout, Elementor v3/v4 & Gutenberg & teks tema, SEO Google internasional/RTL/Yoast/Rank Math/AIOSEO, serta 1-klik Auto Translate & Switcher ringan + BYOK AI), serta terapkan animasi scroll berjenjang (`initArcScrollReveal`) ke seluruh halaman.
* [x] **[Storefront Feature Cards with Real Plugin Screenshots (@uiarc/card)]** Ambil 6 screenshot Retina 2× asli langsung dari instalasi WordPress lokal plugin MultiBasa (`live-editor.png`, `bulk-translate.png`, `languages-seo.png`, `gettext-theme.png`, `providers-ai.png`, `switcher.png` di `Laravel/public/images/plugin-screens/`) dan tampilkan pada grid 6 kartu `@uiarc/card` (`.arc-ui-card`) dengan animasi hover zoom gambar `1.04x`, spring lift `-2px`, byline modul, dan Quick Look Modal Dialog interaktif (`#arcCardQuickLook`) beserta rincian fitur nyata 100% sesuai layar plugin.
* [x] **[Storefront Landing Page Comprehensive Polish & Craftsmanship (@uiarc/*)]** Audit dan sempurnakan seluruh bagian Beranda (`http://localhost:8000/`) sesuai standar resmi Arc UI:
  * **Logo Marquee:** Perbaiki aspect ratio SVG WooCommerce menjadi kotak presisi 24×24px dengan simbol resmi Woo dan lengkapi atribut `fill` warna brand pada seluruh 9 logo ekosistem (WordPress, WooCommerce, Elementor, Gemini, DeepL, OpenAI, Yoast, RankMath, PHP).
  * **Hero Section:** Optimasi tipografi mobile (`text-wrap: balance`, `clamp(1.75rem, 1.15rem + 2.2vw, 2.65rem)`), ritme Golden Grid, dan transisi halus announcement pill.
  * **Product Tour (#kapabilitas):** Kalibrasi padding responsif accordion, berikan margin napas yang lega (`clamp(1.5rem, 1.25rem + 1vw, 2.25rem)`) sebelum tombol navigasi fitur, dan selaraskan gap heading & lead paragraph.
  * **Perbandingan & Pricing Matrix (#perbandingan & #harga):** Pastikan scrolling vertikal touchpad/mouse wheel 100% bebas hambatan di atas tabel (`overflow-y: visible; overscroll-behavior-y: auto;`), tambahkan cue swipe horisontal mobile, dan integrasikan paket Free (Rp 0) berdampingan dengan Personal, Business, dan Agency.
  * **Call to Action (@uiarc/cta-section) & Footer:** Kunci layout ke format Centered Signature definitif berkonversi tinggi, hubungkan 4 avatar SVG asli (`avatar-1.svg` s/d `avatar-4.svg`), sertakan jaminan kedaulatan data & lisensi GPLv2, serta pastikan transisi hairline border tunggal ke Site Footer yang bersih tanpa elemen redundan.
* [x] **[Arc UI FAQ Section Specification (@uiarc/faq-section)]** Bangun dan integrasikan blok FAQ resmi Arc UI (`uiarc.dev/r/faq-section.json`) pada halaman Harga (`pricing.blade.php`) dan Beranda (`home.blade.php#faq` ditempatkan tepat setelah CTA penutup): container queries `container: faq / inline-size`, kotak pencarian instan cerdas (`.arc-faq-search-input`) dengan penyorot kata kunci `<mark class="arc-faq-mark">` dan pratinjau cuplikan snippet (`.arc-faq-hint`), ikon Plus yang berputar dinamis 45° menjadi tanda silang saat terbuka, transisi tinggi & opasitas spring yang mulus (`var(--duration-spring) var(--ease-spring)`), navigasi keyboard penuh (ArrowUp, ArrowDown, Home, End), serta kartu kontak bantuan (`.arc-faq-contact`) dengan efek kompresi taktil `scale(0.99)`.
* **Gate Verifikasi:** Seluruh rute portal, preview bukti transfer privat, & admin terlindungi auth/policy/gate dan lulus Feature Tests.

---

## Bagian 6 — Quality Assurance, Keamanan & Dual-Edition Build (Fase V–X)

### Fase V — Verifikasi Unit Test, Static Security Audit & PHP 8.0–8.4+
* **Skill:** `wp-plugin-qa-and-testing` + `laravel-license-server`
* [x] Jalankan seluruh unit test plugin under strict `E_ALL`:
  ```bash
  /Applications/XAMPP/xamppfiles/bin/php -d error_reporting=32767 -d display_errors=1 wordpress/wp-content/plugins/multibasa/tests/run-tests.php
  ```
* [x] Jalankan auditor kedua aplikasi:
  ```bash
  bash .agents/skills/wp-ai-translator-builder/scripts/verify-plugin.sh wordpress/wp-content/plugins/multibasa
  bash .agents/skills/laravel-license-server/scripts/verify-laravel.sh Laravel
  ```
* [x] Jalankan seluruh Laravel test suite:
  ```bash
  cd Laravel && /Applications/XAMPP/xamppfiles/bin/php artisan test
  ```
* **Gate Verifikasi:** **0 failures, 0 warnings, 0 PHP 8.2–8.4+ deprecations** di kedua aplikasi.

### Fase W — WordPress Live Integration, Plugin Check (PCP) & E2E Browser Test
* **Skill:** `wp-plugin-qa-and-testing`
* [x] Aktifkan plugin di `wordpress/` lokal dengan `WP_DEBUG = true` & `WP_DEBUG_LOG = true`; konfirmasi 0 notice di `debug.log` (termasuk nol `_load_textdomain_just_in_time`).
* [x] Jalankan audit standar WordPress.org (`verify-plugin.sh` pada ekstrak build Free `dist/multibasa-1.0.0.zip` — 56 file PHP, 0 error, 0 warning; siap final check PCP di WP.org).
* [x] Tes E2E lintas kedua aplikasi (`wordpress/` ↔ `Laravel/` lokal):
  1. Tes **2 jalur pembayaran** di Laravel: (a) Midtrans SHA-512 webhook `settlement` idempoten & refund auto-revoke, dan (b) Manual Bank Transfer → upload bukti privat → Admin Approve → License Key terbit & email antre.
  2. Input License Key di `Pro\LicenseClient` WP → aktivasi HTTP live ke Laravel sukses (seluruh domain aktif termasuk `localhost` terhitung langsung ke kuota `activations_used / max_activations`) → domain & angka kuota sinkron 1:1 di WP Admin SPA, Customer Portal `/dashboard`, dan Admin Panel `/admin/licenses`.
  3. Tes BYOK API Key (AES-256-GCM & masked di UI/REST), translate Post, Elementor JSON, `.po`/`.mo`/`.l10n.php`, dan seluruh REST endpoint (unauth `401`, auth `200`).
  4. Cek frontend live `/en/hello-world/` (`hreflang="en"`, switcher SVG lokal), `/ar/` (`dir="rtl"`), dan `?wc-api=wc_gateway_midtrans` tetap bypass (`200`).
  5. Upload versi simulasi `1.0.1` di Laravel private storage → WP `SelfHostedUpdater` menerima `new_version: 1.0.1` + signed download URL (`200` valid ZIP) sementara URL tanpa signature ditolak (`403`).
  6. Verifikasi `uninstall.php` opt-in (`delete_data_on_uninstall`) multisite-safe.
* **Gate Verifikasi:** Seluruh 6 alur E2E + audit deep-debugging A–Z (termasuk penghapusan stale `Laravel/public/hot`, hardening tipe parameter hook WordPress PHP 8 `strict_types`, perbaikan urutan auto-deactivate Free→Pro di `multibasa.php`, dan tombol hapus key `ProvidersTab`) berjalan mulus 100% (0 error PHP, 0 broken asset).

### Fase X — eXport Dual-Edition Production `.zip` Releases
* **Skill:** `wp-plugin-release-and-monetize`
* [x] Jalankan script dual-edition packager (dengan `--update-uri` domain production kamu):
  ```bash
  bash .agents/skills/wp-plugin-release-and-monetize/scripts/build-release.sh wordpress/wp-content/plugins/multibasa dist --edition=both --update-uri=https://multibasa.com/
  ```
* [x] Verifikasi 3 artefak di `dist/`:
  1. `dist/multibasa-1.0.0.zip` — folder root `multibasa/`, **0 file `src/Pro/` & `assets/build/pro/`**, berisi `languages/multibasa.pot`, siap submit WordPress.org.
  2. `dist/multibasa-pro-1.0.0.zip` — folder root `multibasa-pro/`, file utama `multibasa-pro.php` memiliki **`Update URI: https://multibasa.com/`** (kebal overwrite WordPress.org), lengkap dengan `src/Pro/` + `assets/build/pro/`, tanpa `node_modules`/`tests`.
  3. `dist/release-manifest.json` — valid JSON dengan `sha256`, `plugin_slug`, versi, dan syarat WP/PHP.
* **Gate Verifikasi:** Kedua `.zip` lulus `unzip -t` dan audit mandiri (`verify-plugin.sh` 0 failure / 0 warning).

---

## Bagian 7 — Distribusi, Peluncuran & Operasi Pasca-Rilis (Fase Y–Z)

### Fase Y — Yield & Publikasi WordPress.org + Deploy Production Laravel
* **Skill:** `wp-plugin-release-and-monetize` + `laravel-license-server`
* [~] Aset visual WordPress.org (`dist/wp-org-assets/icon-{128,256}.png`, `banner-{772x250,1544x500}.png`), `readme.txt` lengkap, template server (`deploy/nginx-multibasa.conf`, `deploy/supervisor-multibasa-worker.conf`), dan `PRODUCTION-LAUNCH-GUIDE.md` sudah siap; tinggal submit `dist/multibasa-1.0.0.zip` ke akun WordPress.org & upload 5 screenshot.
* [~] Deploy `Laravel/` ke server production (HTTPS aktif di `https://multibasa.com`, LiteSpeed Document Root `/home/sasanali/multibasa-laravel/public`, migrasi & database live, Vite production assets, dan repositori mandiri `https://github.com/erwinwidianto0/multibasa-laravel` via `git subtree push`; sementara WordPress & monorepo ke `https://github.com/erwinwidianto0/multibasa`).
* [~] Sinkronisasi & bundel rilis Pro (`dist/multibasa-pro-1.0.0.zip` + manifest) ke repositori Laravel `dist/` & private storage via `ReleaseSyncService` (mendukung standalone `base_path('dist')` dan auto-sync rute `/download` Landing Page serta Customer Portal) dan opsi upload manual di `/admin/releases`.
* [x] **[Arc UI Dark Mode Architecture]** Implementasikan Dark Mode komprehensif di kedua aplikasi: Laravel Storefront (100% halaman `/`, `/tentang`, `/fitur`, `/harga`, `/panduan`, `/kontak` dengan selektor opasitas `[class*="bg-white"]`, `[class*="bg-slate-"]`, `[class*="text-slate-"]`, perbaikan kontras kolom `.col-multibasa` & roadmap stepper `.arc-stepper`, badge status `.arc-badge-ok` gelap-translusen, kontras tombol utama `--accent-foreground` WCAG AAA, tabel paket `.arc-plan-table`, dan accordion FAQ), Customer Portal, dan Admin Panel via `:root[data-theme="dark"]`, `html.dark`, anti-flicker `<script>`, dan `.arc-theme-toggle` (Sun/Moon di header bar dan mobile sheet); serta MultiBasa WordPress Admin SPA via `.mlbs-admin[data-theme="dark"]` dan tombol Terang/Gelap di topbar.
* **Gate Verifikasi:** Storefront HTTPS live di `multibasa.com`, `/download` menyajikan `.zip` rilis resmi, Dark Mode aktif di kedua aplikasi, API lisensi aktif, dan aset build terkompilasi bersih 0 error.

### Fase Z — Zero-Friction Launch, Monitoring & Siklus Rilis Berkelanjutan
* **Skill:** `wp-plugin-release-and-monetize` + `laravel-license-server`
* [x] Simulasi transaksi penuh end-to-end lokal (Checkout HTTP + kupon `LAUNCH20` + bukti transfer privat + Admin Approve + `queue:work` email License Key & kata sandi sementara + login Customer Portal + Invoice + aktivasi WP live; plus Midtrans SHA-512 webhook idempoten & refund auto-revoke teruji).
* [x] Validasi monitoring `webhook_logs` (signature palsu `403` tercatat di `/admin/webhooks`), rate limiter `throttle:license-api` (`HTTP 429` pada request ke-31/menit), dan proteksi private storage (`403` tanpa signed URL).
* [x] Validasi penuh siklus rilis update (`v1.0.0` → `v1.0.1`): build Pro `.zip` `1.0.1` + `release-manifest.json` → upload via form HTTP `/admin/releases` → WP `SelfHostedUpdater` menerima `new_version: 1.0.1` + changelog modal + signed download URL (`HTTP 200`, SHA-256 cocok 100%, `Update URI:` utuh) & Free `.zip` boot mandiri tanpa `src/Pro/`.
* **Gate Verifikasi:** Seluruh alur transaksi, email queue, monitoring, rate limit, Free standalone, dan upgrade Pro `v1.0.1` terverifikasi 100% live di lokal (siap diulang 1x di server production begitu Fase Y dideploy).

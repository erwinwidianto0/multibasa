@extends('layouts.app')

@section('title', 'Panduan Instalasi dan Dokumentasi Teknis: MultiBasa')

@section('content')
{{-- Arc UI Blog Grid Specification (@uiarc/blog-grid) --}}
<section class="arc-blog-root" aria-label="Panduan & Dokumentasi Teknis MultiBasa">
    <div class="arc-blog-inner">
        {{-- Index View: Header, Category Filters, Featured Post, Card Grid, & Pagination --}}
        <div class="arc-blog-index">
            <header class="arc-blog-header">
                <span class="arc-badge arc-badge-accent inline-block w-fit">Pusat Pengetahuan &amp; Onboarding</span>
                <h1 class="arc-blog-title">Panduan instalasi dan dokumentasi teknis</h1>
                <p class="arc-blog-description">
                    Pelajari langkah instalasi, konfigurasi AI tanpa perantara (BYOK), integrasi WooCommerce HPOS, Elementor v3/v4, serta arsitektur SEO internasional Google.
                </p>
            </header>

            {{-- Category Filter Pills (@uiarc/blog-grid) --}}
            <div class="arc-blog-filters" role="group" aria-label="Filter kategori panduan">
                <button type="button" class="arc-blog-filter" data-category="Semua" aria-pressed="true">
                    Semua
                </button>
                <button type="button" class="arc-blog-filter" data-category="Memulai" aria-pressed="false">
                    Memulai
                </button>
                <button type="button" class="arc-blog-filter" data-category="Konfigurasi AI" aria-pressed="false">
                    Konfigurasi AI
                </button>
                <button type="button" class="arc-blog-filter" data-category="SEO &amp; URL" aria-pressed="false">
                    SEO &amp; URL
                </button>
                <button type="button" class="arc-blog-filter" data-category="WooCommerce &amp; Elementor" aria-pressed="false">
                    WooCommerce &amp; Elementor
                </button>
                <button type="button" class="arc-blog-filter" data-category="Gettext &amp; Tema" aria-pressed="false">
                    Gettext &amp; Tema
                </button>
            </div>

            {{-- Post Stack: Featured + Grid + Pagination --}}
            <div class="arc-blog-stack">
                <div class="arc-blog-page">
                    {{-- Featured Slot (Only on Page 1) --}}
                    <div class="arc-blog-featured-slot"></div>

                    {{-- 3-Column Card Grid --}}
                    <div class="arc-blog-grid"></div>

                    {{-- Empty State --}}
                    <p class="arc-blog-empty" style="display: none;">Belum ada panduan dalam kategori ini.</p>
                </div>

                {{-- Pagination Nav --}}
                <nav class="arc-blog-pagination" aria-label="Navigasi halaman panduan" style="display: none;">
                    <button type="button" class="arc-blog-page-step" data-step="prev" aria-label="Halaman sebelumnya">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"></polyline></svg>
                        <span>Sebelumnya</span>
                    </button>
                    <div class="arc-blog-page-numbers"></div>
                    <button type="button" class="arc-blog-page-step" data-step="next" aria-label="Halaman selanjutnya">
                        <span>Selanjutnya</span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>
                    </button>
                </nav>
            </div>
        </div>

        {{-- In-Place Article Reader (@uiarc/blog-grid) --}}
        <article class="arc-blog-reader" style="display: none;" aria-label="Pembaca Panduan">
            <button type="button" class="arc-blog-back">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                <span>Semua panduan</span>
            </button>

            <header class="arc-blog-reader-head">
                <div class="arc-blog-meta">
                    <span class="arc-blog-meta-category"></span>
                    <span aria-hidden="true">·</span>
                    <time class="arc-blog-meta-date"></time>
                </div>
                <h2 class="arc-blog-reader-title"></h2>
                <div class="arc-blog-byline">
                    <img class="arc-blog-avatar" src="" alt="" width="26" height="26">
                    <span class="arc-blog-author-name"></span>
                    <span class="arc-blog-read-time"></span>
                </div>
            </header>

            <div class="arc-blog-reader-image">
                <img class="arc-blog-image" src="" alt="">
            </div>

            <div class="arc-blog-reader-body">
                <p class="arc-blog-lead"></p>
                <div class="arc-blog-reader-content space-y-4"></div>
            </div>
        </article>
    </div>
</section>

{{-- Technical Specifications & Server Configuration Section --}}
<section id="server" class="border-t border-slate-200/80 dark:border-slate-800/80 py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="max-w-2xl mb-8">
            <span class="arc-badge arc-badge-neutral inline-block w-fit mb-2">Infrastruktur &amp; Hosting</span>
            <h2 class="text-2xl font-medium tracking-tight text-slate-900">Persyaratan sistem dan konfigurasi server</h2>
            <p class="text-xs sm:text-sm text-slate-600 mt-1 font-normal">
                MultiBasa berjalan di lingkungan PHP standar tanpa ketergantungan pada ekstensi eksternal yang rumit.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="arc-bento-card p-6 sm:p-7 space-y-3">
                <h3 class="text-base font-medium text-slate-900">Spesifikasi lingkungan yang didukung</h3>
                <ul class="space-y-2 text-xs sm:text-sm text-slate-700 font-normal">
                    <li class="flex items-center justify-between border-b border-slate-100 pb-1.5">
                        <span class="text-slate-600">PHP Version</span>
                        <span class="font-mono-clean text-xs font-semibold text-slate-900">8.0, 8.1, 8.2, 8.3, 8.4+</span>
                    </li>
                    <li class="flex items-center justify-between border-b border-slate-100 pb-1.5">
                        <span class="text-slate-600">WordPress Core</span>
                        <span class="font-mono-clean text-xs font-semibold text-slate-900">6.4 hingga 6.8+</span>
                    </li>
                    <li class="flex items-center justify-between border-b border-slate-100 pb-1.5">
                        <span class="text-slate-600">Database Engine</span>
                        <span class="font-mono-clean text-xs">MySQL 5.7+ / MariaDB 10.3+</span>
                    </li>
                    <li class="flex items-center justify-between border-b border-slate-100 pb-1.5">
                        <span class="text-slate-600">Ekstensi PHP</span>
                        <span class="font-mono-clean text-xs">curl, json, mbstring, openssl</span>
                    </li>
                    <li class="flex items-center justify-between">
                        <span class="text-slate-600">Page Builder</span>
                        <span class="font-mono-clean text-xs">Gutenberg, Elementor v3 &amp; v4</span>
                    </li>
                </ul>
            </div>

            <div class="arc-bento-card p-6 sm:p-7 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-base font-medium text-slate-900">Aturan Nginx untuk subdirektori URL</h3>
                    <button type="button"
                            onclick="mlbsCopyText(this, 'location / {\n    try_files $uri $uri/ /index.php?$args;\n}')"
                            class="arc-btn-secondary !py-1 !px-2.5 !text-xs">
                        Salin
                    </button>
                </div>
                <p class="text-xs text-slate-600 font-normal leading-relaxed">
                    Pastikan blok konfigurasi Nginx mengoper argumen URL secara utuh agar rute bahasa subdirektori (seperti <code>/en/</code> atau <code>/ja/</code>) diteruskan dengan mulus ke index.php:
                </p>
                <pre class="p-3.5 rounded-lg bg-slate-900 text-slate-100 font-mono-clean text-xs overflow-x-auto leading-relaxed border border-slate-800">location / {
    try_files $uri $uri/ /index.php?$args;
}</pre>
                <p class="text-xs text-slate-500 font-normal">
                    Untuk pengguna Apache atau LiteSpeed, berkas <code>.htaccess</code> standar bawaan WordPress langsung bekerja otomatis.
                </p>
            </div>
        </div>
    </div>
</section>

{{-- Troubleshooting Accordion Section --}}
<section class="max-w-4xl mx-auto px-4 sm:px-6 py-16">
    <div class="space-y-2 mb-8 text-center sm:text-left">
        <h2 class="text-2xl font-medium tracking-tight text-slate-900">Pemecahan kendala umum (Troubleshooting)</h2>
        <p class="text-xs sm:text-sm text-slate-600 font-normal">Solusi cepat untuk kendala konfigurasi yang sering ditemui.</p>
    </div>

    <div class="space-y-3">
        <details class="arc-card p-5 arc-accordion group">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-slate-900 select-none cursor-pointer">
                <span>Halaman dalam bahasa sekunder menampilkan galat 404</span>
                <svg class="w-4 h-4 text-slate-400 arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-slate-600 font-normal leading-relaxed pt-3 border-t border-slate-100 mt-3">
                Aturan rewrite WordPress belum diperbarui setelah instalasi plugin. Buka menu <strong>Settings &rarr; Permalinks</strong> di dashboard WordPress, lalu klik tombol <strong>Save Changes</strong> tanpa mengubah apa pun untuk meregenerasi tabel rewrite.
            </p>
        </details>

        <details class="arc-card p-5 arc-accordion group">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-slate-900 select-none cursor-pointer">
                <span>Proses terjemahan berhenti atau mengalami timeout pada shared hosting</span>
                <svg class="w-4 h-4 text-slate-400 arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-slate-600 font-normal leading-relaxed pt-3 border-t border-slate-100 mt-3">
                Gunakan fitur antrean latar belakang (Background Queue) pada tab Terjemah Massal. MultiBasa secara otomatis membagi dokumen menjadi potongan-potongan kecil (batch chunking) dan mengeksekusinya secara asinkron sehingga tidak terpengaruh batas max_execution_time PHP hosting.
            </p>
        </details>

        <details class="arc-card p-5 arc-accordion group">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-slate-900 select-none cursor-pointer">
                <span>Bagaimana cara mengaktifkan lisensi Pro yang baru saya beli?</span>
                <svg class="w-4 h-4 text-slate-400 arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-slate-600 font-normal leading-relaxed pt-3 border-t border-slate-100 mt-3">
                Anda tidak perlu menginstal ulang plugin. Cukup masuk ke menu <strong>MultiBasa &rarr; Lisensi &amp; Pro</strong> di dashboard WordPress Anda, masukkan License Key yang ada di email konfirmasi atau Customer Portal, lalu klik <strong>Aktifkan Lisensi</strong>. Kuota bahasa tanpa batas dan pembaruan 1-klik langsung aktif seketika.
            </p>
        </details>
    </div>
</section>

{{-- Blog Posts Data Payload for In-Place Reader & Filtering --}}
<script type="application/json" id="arcBlogPostsData">
[
    {
        "id": "quickstart-instalasi",
        "title": "Panduan cepat 3 langkah memulai MultiBasa: Dari instalasi hingga website multibahasa siap rilis",
        "excerpt": "Panduan cepat 3 langkah menginstal plugin MultiBasa di WordPress, menjalankan Setup Wizard 5 menit, dan menerjemahkan seluruh halaman website Anda tanpa risiko merusak styling atau struktur database.",
        "category": "Memulai",
        "date": "2026-11-20",
        "formattedDate": "20 Nov 2026",
        "readTime": 4,
        "author": {
            "name": "Rizky Ramadhan",
            "role": "Lead Core Engineer",
            "avatar": "{{ asset('images/avatars/avatar-1.svg') }}"
        },
        "image": {
            "src": "{{ asset('images/guides/guide-quickstart.svg') }}",
            "alt": "MultiBasa Setup Wizard & Quickstart"
        },
        "featured": true,
        "contentHtml": "<p>MultiBasa dirancang dengan filosofi kepemilikan mandiri penuh (Bring Your Own Key / BYOK). Berbeda dengan plugin SaaS konvensional yang membebankan sewa bulanan dan menyimpan terjemahan di server pihak ketiga, MultiBasa berjalan 100% di server hosting Anda sendiri menggunakan PHP native dan database MySQL lokal.</p><h3>Langkah 1: Mengunggah Plugin ke WordPress</h3><p>Buka dashboard WordPress Anda, masuk ke menu <strong>Plugins &rarr; Add New Plugin &rarr; Upload Plugin</strong>. Pilih berkas <code>multibasa-*.zip</code> (Free Edition atau Pro Edition) yang telah diunduh, klik <strong>Install Now</strong> lalu <strong>Activate</strong>. MultiBasa secara otomatis memeriksa kompatibilitas database, membuat tabel translasi <code>wp_mlbs_translations</code>, dan mengamankan direktori bahasa di <code>wp-content/languages/multibasa/</code>.</p><h3>Langkah 2: Menjalankan 5-Step Setup Wizard</h3><p>Buka menu <code>MultiBasa &rarr; Setup Wizard</code> di bilah navigasi admin. Wizard berbasis split-rail editorial akan memandu Anda melalui 5 tahapan terstruktur:</p><ol><li><strong>Verifikasi Lisensi:</strong> Mengaktifkan edisi Free atau memvalidasi lisensi Pro Personal/Business/Agency.</li><li><strong>Pemilihan Bahasa:</strong> Menetapkan bahasa sumber situs (misal: Bahasa Indonesia) dan bahasa target (English, Japanese, Arabic, dsb).</li><li><strong>Penghubungan AI:</strong> Memilih penyedia AI (Google Gemini, DeepL, atau OpenAI) serta menguji konektivitas API secara langsung.</li><li><strong>Pratinjau Language Switcher:</strong> Menyesuaikan format tombol pengalih bahasa (Dropdown, Inline Flags, atau Floating Widget).</li><li><strong>Ringkasan Inventaris:</strong> Memindai seluruh Post, Page, Produk WooCommerce, Elementor widget, dan string tema yang siap diproses.</li></ol><h3>Langkah 3: Menjalankan Auto Translate ALL 1-Klik</h3><p>Pada tahap ringkasan, cukup klik tombol <strong>Mulai Terjemahkan Seluruh Situs</strong>. MultiBasa mengeksekusi penerjemahan secara bertahap di latar belakang (background queue worker). Anda dapat menutup halaman browser kapan saja karena proses penerjemahan ditangani sepenuhnya oleh server WordPress Anda.</p><div class=\"arc-blog-reader-callout\"><svg width=\"18\" height=\"18\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><circle cx=\"12\" cy=\"12\" r=\"10\"></circle><line x1=\"12\" y1=\"8\" x2=\"12\" y2=\"12\"></line><line x1=\"12\" y1=\"16\" x2=\"12.01\" y2=\"16\"></line></svg><div><strong>Kiat Penting:</strong> Setelah proses selesai, kunjungi frontend situs Anda dan klik tombol switcher bahasa untuk melihat hasil terjemahan langsung dengan kecepatan render di bawah 5 milidetik!</div></div>"
    },
    {
        "id": "byok-konfigurasi-ai",
        "title": "Cara mendapatkan API key gratis dari Google AI Studio dan konfigurasi mandiri BYOK AI",
        "excerpt": "Cara mendapatkan API key gratis dari Google AI Studio dan menghubungkannya dengan aman via enkripsi AES-256-GCM ke MultiBasa untuk penghematan biaya terjemahan hingga 99%.",
        "category": "Konfigurasi AI",
        "date": "2026-11-18",
        "formattedDate": "18 Nov 2026",
        "readTime": 5,
        "author": {
            "name": "Dewi Lestari",
            "role": "AI & Platform Architect",
            "avatar": "{{ asset('images/avatars/avatar-2.svg') }}"
        },
        "image": {
            "src": "{{ asset('images/guides/guide-byok-ai.svg') }}",
            "alt": "Konfigurasi BYOK AI Google Gemini & OpenAI"
        },
        "featured": false,
        "contentHtml": "<p>Model bisnis MultiBasa dibangun di atas prinsip transparansi penuh: Anda membayar penggunaan token AI langsung ke penyedia resmi (Google AI Studio, DeepL, atau OpenAI) sesuai pemakaian nyata, tanpa biaya per kata atau markup 1 rupiah pun dari kami. Google AI Studio bahkan menyediakan kuota gratis yang sangat besar (15 Request Per Minute dan jutaan token per hari) untuk model mutakhir seperti <code>gemini-2.5-flash</code> dan <code>gemini-3-flash</code>.</p><h3>Cara Mendapatkan API Key Google AI Studio</h3><ol><li>Kunjungi portal resmi pengembang Google AI di <strong>aistudio.google.com</strong>.</li><li>Masuk menggunakan akun Google Anda dan klik tombol <strong>Get API key</strong> di sudut kiri atas.</li><li>Pilih <strong>Create API key in new project</strong>, lalu salin token yang muncul (berawalan <code>AIzaSy...</code>).</li></ol><h3>Penyimpanan Kredensial dengan Enkripsi AES-256-GCM</h3><p>Di dashboard WordPress Anda, buka menu <strong>MultiBasa &rarr; Pengaturan AI</strong>. Pilih provider <strong>Google Gemini</strong>, tempelkan API key yang telah disalin, lalu klik <strong>Tes Koneksi &amp; Simpan</strong>.</p><pre>// MultiBasa mengamankan API key di database dengan AES-256-GCM\n$encrypted = openssl_encrypt(\n    $plainApiKey,\n    'aes-256-gcm',\n    $encryptionKey,\n    OPENSSL_RAW_DATA,\n    $iv,\n    $authTag\n);</pre><p>MultiBasa mengenkripsi kunci menggunakan cipher AES-256-GCM dengan authentication tag sebelum disimpan ke tabel <code>wp_options</code>. Kunci tidak pernah diekspos dalam format plaintext di HTML, REST API publik, atau log server Anda.</p><h3>Exponential Backoff &amp; Rate Limit Protection</h3><p>Saat Anda menerjemahkan katalog toko besar berisi puluhan ribu kata, MultiBasa secara otomatis menerapkan exponential backoff cerdas jika menerima kode status HTTP 429 (Rate Limit). Antrean akan berhenti sejenak dan melanjutkan secara otomatis sesuai header <code>Retry-After</code> tanpa membuat proses gagal.</p>"
    },
    {
        "id": "seo-hreflang-sitemaps",
        "title": "Standar Internasional SEO: Panduan Implementasi hreflang, XML Sitemaps, dan Slug UTF-8",
        "excerpt": "Kupas tuntas aturan Google Search Central: penerapan tag hreflang dua arah, pencegahan redirect loop pada bahasa sekunder, sitemap multibahasa terindeks cepat, dan slug URL beraksara non-Latin.",
        "category": "SEO & URL",
        "date": "2026-11-15",
        "formattedDate": "15 Nov 2026",
        "readTime": 6,
        "author": {
            "name": "Budi Santoso",
            "role": "Technical SEO Specialist",
            "avatar": "{{ asset('images/avatars/avatar-3.svg') }}"
        },
        "image": {
            "src": "{{ asset('images/guides/guide-seo-hreflang.svg') }}",
            "alt": "International SEO hreflang XML Sitemaps"
        },
        "featured": false,
        "contentHtml": "<p>Membangun website multibahasa yang sukses memerlukan kepatuhan mutlak terhadap Google Search Central Internationalization Guidelines. Kesalahan konfigurasi umum seperti tag hreflang yang tidak saling mereferensikan (missing return tags) atau kanonisasi yang keliru dapat menyebabkan Google mendeteksi halaman Anda sebagai konten duplikat.</p><h3>Implementasi Tag hreflang Dua Arah</h3><p>MultiBasa secara otomatis menyuntikkan tag rel alternate di bagian <code>&lt;head&gt;</code> untuk setiap bahasa aktif:</p><pre>&lt;link rel=\"alternate\" hreflang=\"id\" href=\"https://domain.com/halaman/\" /&gt;\n&lt;link rel=\"alternate\" hreflang=\"en\" href=\"https://domain.com/en/page/\" /&gt;\n&lt;link rel=\"alternate\" hreflang=\"ja\" href=\"https://domain.com/ja/ハロー/\" /&gt;\n&lt;link rel=\"alternate\" hreflang=\"x-default\" href=\"https://domain.com/halaman/\" /&gt;</pre><p>Tag ini dinonaktifkan secara otomatis pada halaman 404, hasil pencarian, dan feed RSS untuk menjaga crawl budget Googlebot Anda tetap efisien.</p><h3>Dukungan Slug UTF-8 Bersih Tanpa Karakter Rusak</h3><p>Untuk bahasa beraksara non-Latin seperti Arab (العربية), Jepang (日本語), atau Korea (한국어), MultiBasa menyimpan slug dalam format UTF-8 Unicode bersih (misal: <code>/ja/ハロー-ワールド</code>) dan mengenkode tepat satu kali (<code>rawurlencode</code>) saat merender tautan RFC 3986, mencegah tampilan karakter persen acak (<code>%d9%85...</code>).</p><h3>XML Sitemap Provider Khusus WordPress Core</h3><p>MultiBasa mengintegrasikan penyedia sitemap bawaan Core (<code>MultilingualSitemapProvider</code>) di <code>/wp-sitemap.xml</code>. Setiap bahasa mendapatkan sitemap terdedikasi (misal: <code>/wp-sitemap-multibasa-en-1.xml</code>) yang mencantumkan seluruh URL terjemahan lengkap dengan tanggal pembaruan terakhir.</p>"
    },
    {
        "id": "woocommerce-hpos",
        "title": "Integrasi WooCommerce HPOS: Menerjemahkan Produk, Variasi, & Endpoint Checkout Tanpa Error",
        "excerpt": "Arsitektur penerjemahan WooCommerce modern: kompatibel 100% dengan High-Performance Order Storage (HPOS), routing checkout tanpa error 404, dan terjemahan atribut variasi produk.",
        "category": "WooCommerce & Elementor",
        "date": "2026-11-12",
        "formattedDate": "12 Nov 2026",
        "readTime": 5,
        "author": {
            "name": "Rizky Ramadhan",
            "role": "Lead Core Engineer",
            "avatar": "{{ asset('images/avatars/avatar-1.svg') }}"
        },
        "image": {
            "src": "{{ asset('images/guides/guide-woocommerce-hpos.svg') }}",
            "alt": "WooCommerce HPOS Translation Architecture"
        },
        "featured": false,
        "contentHtml": "<p>WooCommerce versi 8+ memperkenalkan High-Performance Order Storage (HPOS) yang memindahkan data pesanan dari tabel <code>wp_posts</code> ke tabel terdedikasi <code>wp_woocommerce_orders</code>. MultiBasa secara resmi mendeklarasikan kompatibilitas <code>custom_order_tables</code> pada event <code>before_woocommerce_init</code>, memastikan operasional toko online Anda tetap cepat dan stabil.</p><h3>Penerjemahan Katalog Produk &amp; Variasi</h3><p>MultiBasa menerjemahkan judul produk, deskripsi panjang, ringkasan pendek, dan label atribut variasi (seperti Warna, Ukuran, Bahan) tanpa membuat kloning baris produk baru di database. Pendekatan ini menjaga stok barang tetap tersinkronisasi 1:1 di semua bahasa.</p><h3>Resolusi Rute Toko &amp; Halaman Checkout Mulus</h3><p>Halaman Toko (<code>/shop</code>) dan endpoint dinamis akun pengguna (<code>/my-account/orders</code>, <code>/checkout/order-received</code>) sering kali memicu galat 404 pada plugin terjemahan biasa. MultiBasa menyematkan perute cerdas di <code>Router::resolve_translated_slug_query()</code> yang mempertahankan parameter halaman, filter produk, dan endpoint WooCommerce tanpa konflik.</p>"
    },
    {
        "id": "elementor-zero-breakage",
        "title": "Elementor v3 & v4 Atomic: Cara MultiBasa Menjaga Layout Tetap Utuh Tanpa Merusak Desain",
        "excerpt": "Mengapa penerjemahan berbasis leaf-string map jauh lebih aman dibandingkan menduplikasi layout JSON Elementor yang rentan merusak CSS kustom, responsive padding, dan animasi widget.",
        "category": "WooCommerce & Elementor",
        "date": "2026-11-08",
        "formattedDate": "8 Nov 2026",
        "readTime": 5,
        "author": {
            "name": "Siti Rahma",
            "role": "Frontend & Design Engineer",
            "avatar": "{{ asset('images/avatars/avatar-4.svg') }}"
        },
        "image": {
            "src": "{{ asset('images/guides/guide-elementor-atomic.svg') }}",
            "alt": "Elementor v3 & v4 Atomic Zero Breakage"
        },
        "featured": false,
        "contentHtml": "<p>Salah satu masalah paling ditakuti pengguna WordPress saat menggunakan plugin terjemahan adalah tampilan Elementor yang berantakan (broken layout) di bahasa sekunder: padding tombol hilang, font berubah default, atau efek motion blur tidak berfungsi. Hal ini terjadi karena plugin lain menggandakan seluruh dokumen JSON <code>_elementor_data</code>.</p><h3>Arsitektur Non-Destructive Strings Map</h3><p>MultiBasa memelopori pendekatan isolasi total. Dokumen tata letak JSON Elementor asli tidak pernah diubah atau digandakan. MultiBasa hanya memindai daun teks (leaf strings) dan menyimpannya dalam peta kunci titik sederhana:</p><pre>{\n  \"elements.0.settings.title\": \"Next-Gen AI Solution\",\n  \"elements.1.settings.button_text\": \"Dapatkan Akses Sekarang\"\n}</pre><h3>Overlay Dinamis Saat Render</h3><p>Pada saat pengunjung memuat halaman dalam bahasa target, MultiBasa mengaitkan hook <code>elementor/frontend/builder_content_data</code> dan menumpangkan teks terjemahan tepat di daun teks bersangkutan. Seluruh properti CSS, kelas Tailwind, padding responsif, dan efek interaktif Elementor tetap 100% utuh tanpa kompromi.</p>"
    },
    {
        "id": "gettext-theme-plugin",
        "title": "Kompilasi PO/MO/L10n: Menerjemahkan String Tema & Plugin Eksternal Secara Otomatis",
        "excerpt": "Ekstraksi string Gettext langsung dari source code PHP, integrasi paket bahasa WordPress Core resmi, dan kompilasi instan ke format performant l10n.php modern bawaan WordPress 6.5+.",
        "category": "Gettext & Tema",
        "date": "2026-11-05",
        "formattedDate": "5 Nov 2026",
        "readTime": 4,
        "author": {
            "name": "Budi Santoso",
            "role": "Technical SEO Specialist",
            "avatar": "{{ asset('images/avatars/avatar-3.svg') }}"
        },
        "image": {
            "src": "{{ asset('images/guides/guide-gettext-theme.svg') }}",
            "alt": "Gettext PO MO L10n Theme Translations"
        },
        "featured": false,
        "contentHtml": "<p>Banyak teks penting pada website berasal dari tema (misal: 'Read More', 'Search results for', 'Cart totals') atau plugin pihak ketiga yang tidak tersimpan di postingan biasa. Di WordPress, string ini dikelola melalui sistem i18n Gettext (<code>.po</code> dan <code>.mo</code>).</p><h3>Dukungan Format Modern .l10n.php WordPress 6.5+</h3><p>WordPress 6.5 memperkenalkan sistem translasi berkecepatan tinggi bernama Performant Translations yang menggantikan penguraian file <code>.mo</code> biner yang lambat dengan array PHP terkompilasi (<code>.l10n.php</code>). MultiBasa mengompilasi kedua format ini sekaligus saat Anda menyimpan terjemahan tema.</p><h3>Instalasi 1-Klik Paket Bahasa WordPress Core</h3><p>Anda tidak perlu menerjemahkan istilah bawaan WordPress (seperti nama bulan, tanggal, komentar, dan tombol standar). MultiBasa menyediakan tombol 1-klik untuk mengunduh paket bahasa resmi dari <code>translate.wordpress.org</code> langsung ke hosting Anda.</p>"
    },
    {
        "id": "performance-token-shielding",
        "title": "Optimalisasi Performa & Token Shielding: Menjaga Kecepatan Loading Situs Tetap 0ms JS Overhead",
        "excerpt": "Teknik token-based regex shielding untuk melindungi tag HTML, shortcode, dan variabel dinamis agar tidak boros kuota AI, mencegah error sintaks, dan menjaga waktu muat halaman tetap cepat.",
        "category": "Konfigurasi AI",
        "date": "2026-11-01",
        "formattedDate": "1 Nov 2026",
        "readTime": 4,
        "author": {
            "name": "Dewi Lestari",
            "role": "AI & Platform Architect",
            "avatar": "{{ asset('images/avatars/avatar-2.svg') }}"
        },
        "image": {
            "src": "{{ asset('images/guides/guide-performance-cache.svg') }}",
            "alt": "0ms JS Overhead & Token Shielding"
        },
        "featured": false,
        "contentHtml": "<p>Banyak layanan penerjemah website mengandalkan script JavaScript sisi klien yang mencegat DOM saat halaman dimuat. Pendekatan ini menyebabkan efek teks berkedip (content flash), memperlambat Largest Contentful Paint (LCP), dan sering kali gagal diindeks oleh mesin pencari yang mengevaluasi kecepatan render.</p><h3>Kecepatan 0ms Client-Side JavaScript</h3><p>Seluruh penerjemahan di MultiBasa dilakukan di sisi server (server-side rendering) menggunakan native PHP sebelum HTML dikirim ke browser pengunjung. Hasil terjemahan tersimpan di indeks database lokal MySQL, menghasilkan respons instan di bawah 5 milidetik tanpa beban script JavaScript eksternal.</p><h3>Token-Based Regex Shielding Anti-Rusak</h3><p>Saat mengirimkan teks ke model AI, MultiBasa mengisolasi seluruh tag HTML (<code>&lt;a href&gt;</code>, <code>&lt;svg&gt;</code>, <code>&lt;img&gt;</code>), shortcode WordPress (<code>[gallery]</code>, <code>[contact-form-7]</code>), dan placeholder dinamis (<code>%s</code>, <code>{name}</code>) ke dalam token pelindung aman (misal: <code>[%%MLBS_URL_0%%]</code>). Model AI hanya menerjemahkan teks manusia murni, menjaga struktur HTML tetap aman dan menghemat kuota token AI.</p>"
    }
]
</script>
@endsection

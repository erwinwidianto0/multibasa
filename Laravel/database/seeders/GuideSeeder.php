<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Guide;
use App\Models\GuideCategory;
use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class GuideSeeder extends Seeder
{
    public function run(): void
    {
        $categoriesData = [
            [
                'name' => 'Memulai',
                'slug' => 'memulai',
                'color' => 'teal',
                'description' => 'Panduan instalasi awal, Setup Wizard 5 langkah, dan aktivasi lisensi MultiBasa.',
                'sort_order' => 1,
            ],
            [
                'name' => 'Konfigurasi AI',
                'slug' => 'konfigurasi-ai',
                'color' => 'violet',
                'description' => 'Pengaturan API key BYOK (Google Gemini, DeepL, OpenAI), enkripsi, dan optimalisasi token.',
                'sort_order' => 2,
            ],
            [
                'name' => 'SEO & URL',
                'slug' => 'seo-url',
                'color' => 'sky',
                'description' => 'Implementasi tag hreflang dua arah, XML Sitemaps multibahasa, dan slug UTF-8.',
                'sort_order' => 3,
            ],
            [
                'name' => 'WooCommerce & Elementor',
                'slug' => 'woocommerce-elementor',
                'color' => 'amber',
                'description' => 'Integrasi toko WooCommerce HPOS serta penerjemahan Elementor v3/v4 Atomic tanpa merusak layout.',
                'sort_order' => 4,
            ],
            [
                'name' => 'Gettext & Tema',
                'slug' => 'gettext-tema',
                'color' => 'rose',
                'description' => 'Ekstraksi string PHP tema dan plugin pihak ketiga serta kompilasi .po/.mo/.l10n.php.',
                'sort_order' => 5,
            ],
        ];

        $categoryMap = [];
        foreach ($categoriesData as $cat) {
            $model = GuideCategory::query()->updateOrCreate(
                ['slug' => $cat['slug']],
                [
                    'name' => $cat['name'],
                    'color' => $cat['color'],
                    'description' => $cat['description'],
                    'sort_order' => $cat['sort_order'],
                ]
            );
            $categoryMap[$cat['name']] = $model->id;
        }

        $guides = [
            [
                'slug' => 'quickstart-instalasi',
                'title' => 'Panduan cepat 3 langkah memulai MultiBasa: Dari instalasi hingga website multibahasa siap rilis',
                'excerpt' => 'Panduan cepat 3 langkah menginstal plugin MultiBasa di WordPress, menjalankan Setup Wizard 5 menit, dan menerjemahkan seluruh halaman website Anda tanpa risiko merusak styling atau struktur database.',
                'category' => 'Memulai',
                'published_at' => '2026-11-20 09:00:00',
                'read_time' => 4,
                'author_name' => 'Rizky Ramadhan',
                'author_role' => 'Lead Core Engineer',
                'author_avatar' => 'images/avatars/avatar-1.svg',
                'image_path' => 'images/guides/guide-quickstart.svg',
                'image_alt' => 'MultiBasa Setup Wizard & Quickstart',
                'is_featured' => true,
                'content_html' => '<p>MultiBasa dirancang dengan filosofi kepemilikan mandiri penuh (Bring Your Own Key / BYOK). Berbeda dengan plugin SaaS konvensional yang membebankan sewa bulanan dan menyimpan terjemahan di server pihak ketiga, MultiBasa berjalan 100% di server hosting Anda sendiri menggunakan PHP native dan database MySQL lokal.</p><h3>Langkah 1: Mengunggah Plugin ke WordPress</h3><p>Buka dashboard WordPress Anda, masuk ke menu <strong>Plugins &rarr; Add New Plugin &rarr; Upload Plugin</strong>. Pilih berkas <code>multibasa-*.zip</code> (Free Edition atau Pro Edition) yang telah diunduh, klik <strong>Install Now</strong> lalu <strong>Activate</strong>. MultiBasa secara otomatis memeriksa kompatibilitas database, membuat tabel translasi <code>wp_mlbs_translations</code>, dan mengamankan direktori bahasa di <code>wp-content/languages/multibasa/</code>.</p><h3>Langkah 2: Menjalankan 5-Step Setup Wizard</h3><p>Buka menu <code>MultiBasa &rarr; Setup Wizard</code> di bilah navigasi admin. Wizard berbasis split-rail editorial akan memandu Anda melalui 5 tahapan terstruktur:</p><ol><li><strong>Verifikasi Lisensi:</strong> Mengaktifkan edisi Free atau memvalidasi lisensi Pro Personal/Business/Agency.</li><li><strong>Pemilihan Bahasa:</strong> Menetapkan bahasa sumber situs (misal: Bahasa Indonesia) dan bahasa target (English, Japanese, Arabic, dsb).</li><li><strong>Penghubungan AI:</strong> Memilih penyedia AI (Google Gemini, DeepL, atau OpenAI) serta menguji konektivitas API secara langsung.</li><li><strong>Pratinjau Language Switcher:</strong> Menyesuaikan format tombol pengalih bahasa (Dropdown, Inline Flags, atau Floating Widget).</li><li><strong>Ringkasan Inventaris:</strong> Memindai seluruh Post, Page, Produk WooCommerce, Elementor widget, dan string tema yang siap diproses.</li></ol><h3>Langkah 3: Menjalankan Auto Translate ALL 1-Klik</h3><p>Pada tahap ringkasan, cukup klik tombol <strong>Mulai Terjemahkan Seluruh Situs</strong>. MultiBasa mengeksekusi penerjemahan secara bertahap di latar belakang (background queue worker). Anda dapat menutup halaman browser kapan saja karena proses penerjemahan ditangani sepenuhnya oleh server WordPress Anda.</p><div class="arc-blog-reader-callout"><div><strong>Kiat Penting:</strong> Setelah proses selesai, kunjungi frontend situs Anda dan klik tombol switcher bahasa untuk melihat hasil terjemahan langsung dengan kecepatan render di bawah 5 milidetik!</div></div>',
            ],
            [
                'slug' => 'byok-konfigurasi-ai',
                'title' => 'Cara mendapatkan API key gratis dari Google AI Studio dan konfigurasi mandiri BYOK AI',
                'excerpt' => 'Cara mendapatkan API key gratis dari Google AI Studio dan menghubungkannya dengan aman via enkripsi AES-256-GCM ke MultiBasa untuk penghematan biaya terjemahan hingga 99%.',
                'category' => 'Konfigurasi AI',
                'published_at' => '2026-11-18 09:00:00',
                'read_time' => 5,
                'author_name' => 'Dewi Lestari',
                'author_role' => 'AI & Platform Architect',
                'author_avatar' => 'images/avatars/avatar-2.svg',
                'image_path' => 'images/guides/guide-byok-ai.svg',
                'image_alt' => 'Konfigurasi BYOK AI Google Gemini & OpenAI',
                'is_featured' => false,
                'content_html' => '<p>Model bisnis MultiBasa dibangun di atas prinsip transparansi penuh: Anda membayar penggunaan token AI langsung ke penyedia resmi (Google AI Studio, DeepL, atau OpenAI) sesuai pemakaian nyata, tanpa biaya per kata atau markup 1 rupiah pun dari kami. Google AI Studio bahkan menyediakan kuota gratis yang sangat besar (15 Request Per Minute dan jutaan token per hari) untuk model mutakhir seperti <code>gemini-2.5-flash</code> dan <code>gemini-3-flash</code>.</p><h3>Cara Mendapatkan API Key Google AI Studio</h3><ol><li>Kunjungi portal resmi pengembang Google AI di <strong>aistudio.google.com</strong>.</li><li>Masuk menggunakan akun Google Anda dan klik tombol <strong>Get API key</strong> di sudut kiri atas.</li><li>Pilih <strong>Create API key in new project</strong>, lalu salin token yang muncul (berawalan <code>AIzaSy...</code>).</li></ol><h3>Penyimpanan Kredensial dengan Enkripsi AES-256-GCM</h3><p>Di dashboard WordPress Anda, buka menu <strong>MultiBasa &rarr; Pengaturan AI</strong>. Pilih provider <strong>Google Gemini</strong>, tempelkan API key yang telah disalin, lalu klik <strong>Tes Koneksi &amp; Simpan</strong>.</p><pre>// MultiBasa mengamankan API key di database dengan AES-256-GCM
$encrypted = openssl_encrypt(
    $plainApiKey,
    \'aes-256-gcm\',
    $encryptionKey,
    OPENSSL_RAW_DATA,
    $iv,
    $authTag
);</pre><p>MultiBasa mengenkripsi kunci menggunakan cipher AES-256-GCM dengan authentication tag sebelum disimpan ke tabel <code>wp_options</code>. Kunci tidak pernah diekspos dalam format plaintext di HTML, REST API publik, atau log server Anda.</p><h3>Exponential Backoff &amp; Rate Limit Protection</h3><p>Saat Anda menerjemahkan katalog toko besar berisi puluhan ribu kata, MultiBasa secara otomatis menerapkan exponential backoff cerdas jika menerima kode status HTTP 429 (Rate Limit). Antrean akan berhenti sejenak dan melanjutkan secara otomatis sesuai header <code>Retry-After</code> tanpa membuat proses gagal.</p>',
            ],
            [
                'slug' => 'seo-hreflang-sitemaps',
                'title' => 'Standar Internasional SEO: Panduan Implementasi hreflang, XML Sitemaps, dan Slug UTF-8',
                'excerpt' => 'Kupas tuntas aturan Google Search Central: penerapan tag hreflang dua arah, pencegahan redirect loop pada bahasa sekunder, sitemap multibahasa terindeks cepat, dan slug URL beraksara non-Latin.',
                'category' => 'SEO & URL',
                'published_at' => '2026-11-15 09:00:00',
                'read_time' => 6,
                'author_name' => 'Budi Santoso',
                'author_role' => 'Technical SEO Specialist',
                'author_avatar' => 'images/avatars/avatar-3.svg',
                'image_path' => 'images/guides/guide-seo-hreflang.svg',
                'image_alt' => 'International SEO hreflang XML Sitemaps',
                'is_featured' => false,
                'content_html' => '<p>Membangun website multibahasa yang sukses memerlukan kepatuhan mutlak terhadap Google Search Central Internationalization Guidelines. Kesalahan konfigurasi umum seperti tag hreflang yang tidak saling mereferensikan (missing return tags) atau kanonisasi yang keliru dapat menyebabkan Google mendeteksi halaman Anda sebagai konten duplikat.</p><h3>Implementasi Tag hreflang Dua Arah</h3><p>MultiBasa secara otomatis menyuntikkan tag rel alternate di bagian <code>&lt;head&gt;</code> untuk setiap bahasa aktif:</p><pre>&lt;link rel="alternate" hreflang="id" href="https://domain.com/halaman/" /&gt;
&lt;link rel="alternate" hreflang="en" href="https://domain.com/en/page/" /&gt;
&lt;link rel="alternate" hreflang="ja" href="https://domain.com/ja/ハロー/" /&gt;
&lt;link rel="alternate" hreflang="x-default" href="https://domain.com/halaman/" /&gt;</pre><p>Tag ini dinonaktifkan secara otomatis pada halaman 404, hasil pencarian, dan feed RSS untuk menjaga crawl budget Googlebot Anda tetap efisien.</p><h3>Dukungan Slug UTF-8 Bersih Tanpa Karakter Rusak</h3><p>Untuk bahasa beraksara non-Latin seperti Arab (العربية), Jepang (日本語), atau Korea (한국어), MultiBasa menyimpan slug dalam format UTF-8 Unicode bersih (misal: <code>/ja/ハロー-ワールド</code>) dan mengenkode tepat satu kali (<code>rawurlencode</code>) saat merender tautan RFC 3986, mencegah tampilan karakter persen acak (<code>%d9%85...</code>).</p><h3>XML Sitemap Provider Khusus WordPress Core</h3><p>MultiBasa mengintegrasikan penyedia sitemap bawaan Core (<code>MultilingualSitemapProvider</code>) di <code>/wp-sitemap.xml</code>. Setiap bahasa mendapatkan sitemap terdedikasi (misal: <code>/wp-sitemap-multibasa-en-1.xml</code>) yang mencantumkan seluruh URL terjemahan lengkap dengan tanggal pembaruan terakhir.</p>',
            ],
            [
                'slug' => 'woocommerce-hpos',
                'title' => 'Integrasi WooCommerce HPOS: Menerjemahkan Produk, Variasi, & Endpoint Checkout Tanpa Error',
                'excerpt' => 'Arsitektur penerjemahan WooCommerce modern: kompatibel 100% dengan High-Performance Order Storage (HPOS), routing checkout tanpa error 404, dan terjemahan atribut variasi produk.',
                'category' => 'WooCommerce & Elementor',
                'published_at' => '2026-11-12 09:00:00',
                'read_time' => 5,
                'author_name' => 'Rizky Ramadhan',
                'author_role' => 'Lead Core Engineer',
                'author_avatar' => 'images/avatars/avatar-1.svg',
                'image_path' => 'images/guides/guide-woocommerce-hpos.svg',
                'image_alt' => 'WooCommerce HPOS Translation Architecture',
                'is_featured' => false,
                'content_html' => '<p>WooCommerce versi 8+ memperkenalkan High-Performance Order Storage (HPOS) yang memindahkan data pesanan dari tabel <code>wp_posts</code> ke tabel terdedikasi <code>wp_woocommerce_orders</code>. MultiBasa secara resmi mendeklarasikan kompatibilitas <code>custom_order_tables</code> pada event <code>before_woocommerce_init</code>, memastikan operasional toko online Anda tetap cepat dan stabil.</p><h3>Penerjemahan Katalog Produk &amp; Variasi</h3><p>MultiBasa menerjemahkan judul produk, deskripsi panjang, ringkasan pendek, dan label atribut variasi (seperti Warna, Ukuran, Bahan) tanpa membuat kloning baris produk baru di database. Pendekatan ini menjaga stok barang tetap tersinkronisasi 1:1 di semua bahasa.</p><h3>Resolusi Rute Toko &amp; Halaman Checkout Mulus</h3><p>Halaman Toko (<code>/shop</code>) dan endpoint dinamis akun pengguna (<code>/my-account/orders</code>, <code>/checkout/order-received</code>) sering kali memicu galat 404 pada plugin terjemahan biasa. MultiBasa menyematkan perute cerdas di <code>Router::resolve_translated_slug_query()</code> yang mempertahankan parameter halaman, filter produk, dan endpoint WooCommerce tanpa konflik.</p>',
            ],
            [
                'slug' => 'elementor-zero-breakage',
                'title' => 'Elementor v3 & v4 Atomic: Cara MultiBasa Menjaga Layout Tetap Utuh Tanpa Merusak Desain',
                'excerpt' => 'Mengapa penerjemahan berbasis leaf-string map jauh lebih aman dibandingkan menduplikasi layout JSON Elementor yang rentan merusak CSS kustom, responsive padding, dan animasi widget.',
                'category' => 'WooCommerce & Elementor',
                'published_at' => '2026-11-08 09:00:00',
                'read_time' => 5,
                'author_name' => 'Siti Rahma',
                'author_role' => 'Frontend & Design Engineer',
                'author_avatar' => 'images/avatars/avatar-4.svg',
                'image_path' => 'images/guides/guide-elementor-atomic.svg',
                'image_alt' => 'Elementor v3 & v4 Atomic Zero Breakage',
                'is_featured' => false,
                'content_html' => '<p>Salah satu masalah paling ditakuti pengguna WordPress saat menggunakan plugin terjemahan adalah tampilan Elementor yang berantakan (broken layout) di bahasa sekunder: padding tombol hilang, font berubah default, atau efek motion blur tidak berfungsi. Hal ini terjadi karena plugin lain menggandakan seluruh dokumen JSON <code>_elementor_data</code>.</p><h3>Arsitektur Non-Destructive Strings Map</h3><p>MultiBasa memelopori pendekatan isolasi total. Dokumen tata letak JSON Elementor asli tidak pernah diubah atau digandakan. MultiBasa hanya memindai daun teks (leaf strings) dan menyimpannya dalam peta kunci titik sederhana:</p><pre>{
  "elements.0.settings.title": "Next-Gen AI Solution",
  "elements.1.settings.button_text": "Dapatkan Akses Sekarang"
}</pre><h3>Overlay Dinamis Saat Render</h3><p>Pada saat pengunjung memuat halaman dalam bahasa target, MultiBasa mengaitkan hook <code>elementor/frontend/builder_content_data</code> dan menumpangkan teks terjemahan tepat di daun teks bersangkutan. Seluruh properti CSS, kelas Tailwind, padding responsif, dan efek interaktif Elementor tetap 100% utuh tanpa kompromi.</p>',
            ],
            [
                'slug' => 'gettext-theme-plugin',
                'title' => 'Kompilasi PO/MO/L10n: Menerjemahkan String Tema & Plugin Eksternal Secara Otomatis',
                'excerpt' => 'Ekstraksi string Gettext langsung dari source code PHP, integrasi paket bahasa WordPress Core resmi, dan kompilasi instan ke format performant l10n.php modern bawaan WordPress 6.5+.',
                'category' => 'Gettext & Tema',
                'published_at' => '2026-11-05 09:00:00',
                'read_time' => 4,
                'author_name' => 'Budi Santoso',
                'author_role' => 'Technical SEO Specialist',
                'author_avatar' => 'images/avatars/avatar-3.svg',
                'image_path' => 'images/guides/guide-gettext-theme.svg',
                'image_alt' => 'Gettext PO MO L10n Theme Translations',
                'is_featured' => false,
                'content_html' => '<p>Banyak teks penting pada website berasal dari tema (misal: \'Read More\', \'Search results for\', \'Cart totals\') atau plugin pihak ketiga yang tidak tersimpan di postingan biasa. Di WordPress, string ini dikelola melalui sistem i18n Gettext (<code>.po</code> dan <code>.mo</code>).</p><h3>Dukungan Format Modern .l10n.php WordPress 6.5+</h3><p>WordPress 6.5 memperkenalkan sistem translasi berkecepatan tinggi bernama Performant Translations yang menggantikan penguraian file <code>.mo</code> biner yang lambat dengan array PHP terkompilasi (<code>.l10n.php</code>). MultiBasa mengompilasi kedua format ini sekaligus saat Anda menyimpan terjemahan tema.</p><h3>Instalasi 1-Klik Paket Bahasa WordPress Core</h3><p>Anda tidak perlu menerjemahkan istilah bawaan WordPress (seperti nama bulan, tanggal, komentar, dan tombol standar). MultiBasa menyediakan tombol 1-klik untuk mengunduh paket bahasa resmi dari <code>translate.wordpress.org</code> langsung ke hosting Anda.</p>',
            ],
            [
                'slug' => 'performance-token-shielding',
                'title' => 'Optimalisasi Performa & Token Shielding: Menjaga Kecepatan Loading Situs Tetap 0ms JS Overhead',
                'excerpt' => 'Teknik token-based regex shielding untuk melindungi tag HTML, shortcode, dan variabel dinamis agar tidak boros kuota AI, mencegah error sintaks, dan menjaga waktu muat halaman tetap cepat.',
                'category' => 'Konfigurasi AI',
                'published_at' => '2026-11-01 09:00:00',
                'read_time' => 4,
                'author_name' => 'Dewi Lestari',
                'author_role' => 'AI & Platform Architect',
                'author_avatar' => 'images/avatars/avatar-2.svg',
                'image_path' => 'images/guides/guide-performance-cache.svg',
                'image_alt' => '0ms JS Overhead & Token Shielding',
                'is_featured' => false,
                'content_html' => '<p>Banyak layanan penerjemah website mengandalkan script JavaScript sisi klien yang mencegat DOM saat halaman dimuat. Pendekatan ini menyebabkan efek teks berkedip (content flash), memperlambat Largest Contentful Paint (LCP), dan sering kali gagal diindeks oleh mesin pencari yang mengevaluasi kecepatan render.</p><h3>Kecepatan 0ms Client-Side JavaScript</h3><p>Seluruh penerjemahan di MultiBasa dilakukan di sisi server (server-side rendering) menggunakan native PHP sebelum HTML dikirim ke browser pengunjung. Hasil terjemahan tersimpan di indeks database lokal MySQL, menghasilkan respons instan di bawah 5 milidetik tanpa beban script JavaScript eksternal.</p><h3>Token-Based Regex Shielding Anti-Rusak</h3><p>Saat mengirimkan teks ke model AI, MultiBasa mengisolasi seluruh tag HTML (<code>&lt;a href&gt;</code>, <code>&lt;svg&gt;</code>, <code>&lt;img&gt;</code>), shortcode WordPress (<code>[gallery]</code>, <code>[contact-form-7]</code>), dan placeholder dinamis (<code>%s</code>, <code>{name}</code>) ke dalam token pelindung aman (misal: <code>[%%MLBS_URL_0%%]</code>). Model AI hanya menerjemahkan teks manusia murni, menjaga struktur HTML tetap aman dan menghemat kuota token AI.</p>',
            ],
        ];

        foreach ($guides as $item) {
            Guide::withTrashed()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'guide_category_id' => $categoryMap[$item['category']] ?? null,
                    'title' => $item['title'],
                    'excerpt' => $item['excerpt'],
                    'content_html' => $item['content_html'],
                    'author_name' => $item['author_name'],
                    'author_role' => $item['author_role'],
                    'author_avatar' => $item['author_avatar'],
                    'image_path' => $item['image_path'],
                    'image_alt' => $item['image_alt'],
                    'read_time' => $item['read_time'],
                    'status' => Guide::STATUS_PUBLISHED,
                    'is_featured' => $item['is_featured'],
                    'published_at' => $item['published_at'],
                    'deleted_at' => null,
                ]
            );
        }

        SiteSetting::set(Guide::SEED_FLAG_KEY, '1');
    }
}

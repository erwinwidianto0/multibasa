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
                'description' => 'Langkah cepat memasang plugin MultiBasa, mengatur bahasa pertama, dan mengaktifkan lisensi.',
                'sort_order' => 1,
            ],
            [
                'name' => 'Konfigurasi AI',
                'slug' => 'konfigurasi-ai',
                'color' => 'violet',
                'description' => 'Cara membuat kunci API gratis (Google Gemini, DeepL, OpenAI) dan mengatur biaya terjemahan agar tetap hemat.',
                'sort_order' => 2,
            ],
            [
                'name' => 'SEO & URL',
                'slug' => 'seo-url',
                'color' => 'sky',
                'description' => 'Cara agar halaman bahasa asing cepat terindeks Google dengan URL lokal, tag hreflang, dan XML Sitemap.',
                'sort_order' => 3,
            ],
            [
                'name' => 'WooCommerce & Elementor',
                'slug' => 'woocommerce-elementor',
                'color' => 'amber',
                'description' => 'Panduan menerjemahkan produk toko online WooCommerce dan halaman Elementor tanpa merusak desain.',
                'sort_order' => 4,
            ],
            [
                'name' => 'Gettext & Tema',
                'slug' => 'gettext-tema',
                'color' => 'rose',
                'description' => 'Cara menerjemahkan teks tombol bawaan tema, menu navigasi, dan label plugin langsung dari WordPress.',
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
                'title' => 'Panduan cepat 3 langkah memasang MultiBasa hingga website siap tampil multibahasa',
                'excerpt' => 'Ikuti panduan langkah demi langkah ini untuk menginstal MultiBasa di WordPress, menghubungkan AI gratis, dan menerjemahkan seluruh isi website Anda dalam kurang dari 5 menit.',
                'category' => 'Memulai',
                'published_at' => '2026-11-20 09:00:00',
                'read_time' => 4,
                'author_name' => 'Tim MultiBasa',
                'author_role' => 'Panduan Produk',
                'author_avatar' => 'images/avatars/avatar-1.svg',
                'image_path' => 'images/guides/guide-quickstart.svg',
                'image_alt' => 'Panduan cepat instalasi dan pengaturan awal MultiBasa di WordPress',
                'meta_title' => 'Panduan Cepat 3 Langkah Pasang MultiBasa di WordPress | MultiBasa',
                'meta_description' => 'Cara mudah memasang plugin MultiBasa di WordPress, menjalankan pengaturan awal 5 menit, dan menerjemahkan seluruh halaman tanpa merusak desain.',
                'focus_keywords' => 'cara pasang multibasa, plugin translate wordpress bahasa indonesia, buat website wordpress multibahasa',
                'is_featured' => true,
                'content_html' => '<p>Membuat website WordPress menjadi dua bahasa atau lebih seharusnya tidak rumit dan tidak memaksa Anda membayar sewa bulanan per kata. Dengan MultiBasa, semua halaman terjemahan disimpan langsung di hosting WordPress Anda sendiri, sehingga tetap cepat dibuka pengunjung dan tetap aktif selamanya.</p>'
                    .'<p>Sebelum mulai, pastikan website Anda memakai WordPress 6.4 ke atas, PHP 8.0 ke atas, dan pengaturan <strong>Permalink</strong> sudah aktif (bukan format Plain). Jika sudah siap, ikuti tiga langkah berikut.</p>'
                    .'<h3>Langkah 1: Mengunggah Plugin ke WordPress</h3>'
                    .'<p>Unduh terlebih dahulu file <code>multibasa.zip</code> dari halaman <a href="/harga">Harga &amp; Download</a> (atau file Pro dari Portal Pelanggan jika Anda sudah membeli lisensi). Setelah itu:</p>'
                    .'<ol>'
                    .'<li>Masuk ke dashboard WordPress Anda, lalu buka menu <strong>Plugins &rarr; Add New Plugin</strong>.</li>'
                    .'<li>Klik tombol <strong>Upload Plugin</strong> di bagian atas, pilih file <code>.zip</code> yang sudah diunduh, lalu klik <strong>Install Now</strong>.</li>'
                    .'<li>Setelah proses selesai, klik <strong>Activate Plugin</strong>. MultiBasa otomatis menyiapkan penyimpanan lokal dan folder bahasa khusus tanpa mengubah artikel atau desain tema Anda.</li>'
                    .'</ol>'
                    .'<h3>Langkah 2: Menyelesaikan Setup Wizard 5 Menit</h3>'
                    .'<h4>Lima Bagian Pengaturan Awal</h4>'
                    .'<p>Klik menu <strong>MultiBasa</strong> di sidebar WordPress untuk membuka halaman pengaturan awal. Anda hanya perlu mengisi lima bagian singkat:</p>'
                    .'<ol>'
                    .'<li><strong>Status Lisensi:</strong> Langsung pakai Edisi Gratis (1 bahasa target dengan semua fitur terbuka) atau tempel kunci lisensi Pro untuk bahasa tanpa batas.</li>'
                    .'<li><strong>Pilih Bahasa:</strong> Tentukan bahasa utama website Anda saat ini (misalnya Bahasa Indonesia) dan bahasa tujuan yang ingin ditambahkan (misalnya Inggris, Arab, atau Jepang).</li>'
                    .'<li><strong>Sambungkan Kunci AI:</strong> Pilih layanan AI seperti Google Gemini, DeepL, atau OpenAI, tempel kunci API Anda, lalu klik tombol uji koneksi. Belum punya kunci API? Ikuti <a href="/panduan/byok-konfigurasi-ai">panduan membuat kunci API gratis di sini</a>.</li>'
                    .'<li><strong>Atur Tombol Ganti Bahasa:</strong> Pilih tampilan tombol bahasa yang paling cocok dengan desain website Anda, baik di menu atas, sudut layar melayang, maupun widget Elementor.</li>'
                    .'<li><strong>Cek Daftar Konten:</strong> MultiBasa otomatis menghitung seluruh halaman, artikel, produk WooCommerce, dan teks tema yang siap diterjemahkan.</li>'
                    .'</ol>'
                    .'<h3>Langkah 3: Terjemahkan Seluruh Website dalam 1 Klik</h3>'
                    .'<p>Klik tombol <strong>Mulai Terjemahkan</strong>. MultiBasa akan memproses terjemahan secara bertahap di latar belakang agar server hosting Anda tetap ringan. Anda tidak perlu menunggu di depan layar, bahkan halaman browser bisa ditutup sambil menunggu proses rampung.</p>'
                    .'<h4>Pemeriksaan Hasil &amp; Suntingan Manual</h4>'
                    .'<p>Setelah proses selesai, setiap halaman bisa langsung dilihat di subfolder bahasa tujuan dan disempurnakan melalui editor manual agar perubahan Anda terkunci permanen.</p>'
                    .'<div class="arc-blog-reader-callout"><div><strong>Tips Setelah Selesai:</strong> Buka halaman depan website Anda, klik tombol ganti bahasa ke <code>/en/</code> atau bahasa tujuan lain, lalu cek halaman utama, artikel, dan tombol menu. Jika Anda ingin menyempurnakan kalimat tertentu, cukup edit secara manual di dashboard MultiBasa dan perubahan Anda otomatis terkunci agar tidak tertimpa AI.</div></div>',
            ],
            [
                'slug' => 'byok-konfigurasi-ai',
                'title' => 'Cara mendapatkan API key gratis dari Google AI Studio dan memilih AI paling hemat',
                'excerpt' => 'Belum pernah membuat kunci API AI sebelumnya? Pelajari cara daftar gratis di Google AI Studio dalam 2 menit, perbandingan biaya Gemini vs DeepL vs OpenAI, serta cara menjaga kunci API tetap aman.',
                'category' => 'Konfigurasi AI',
                'published_at' => '2026-11-18 09:00:00',
                'read_time' => 5,
                'author_name' => 'Tim MultiBasa',
                'author_role' => 'Panduan Produk',
                'author_avatar' => 'images/avatars/avatar-2.svg',
                'image_path' => 'images/guides/guide-byok-ai.svg',
                'image_alt' => 'Cara mendapatkan API key gratis Google Gemini dan perbandingan penyedia AI di MultiBasa',
                'meta_title' => 'Cara Mendapatkan API Key Gratis Google AI Studio untuk MultiBasa',
                'meta_description' => 'Panduan pemula membuat kunci API gratis di Google AI Studio, perbandingan biaya Gemini, DeepL, dan OpenAI, serta tips hemat menerjemahkan website WordPress.',
                'focus_keywords' => 'cara mendapatkan api key google gemini gratis, api translate wordpress murah, byok ai multibasa',
                'is_featured' => false,
                'content_html' => '<p>Salah satu alasan utama pengguna memilih MultiBasa adalah karena tidak ada biaya sewa bulanan per kata. Anda cukup menghubungkan akun AI milik Anda sendiri, lalu membayar langsung ke penyedia resmi sesuai pemakaian nyata. Bahkan, untuk sebagian besar blog dan website bisnis skala kecil hingga menengah, Anda bisa mulai tanpa mengeluarkan biaya tambahan sama sekali.</p>'
                    .'<h3>Cara Membuat API Key Gratis di Google AI Studio</h3>'
                    .'<p>Google AI Studio menyediakan kuota gratis resmi yang sangat longgar untuk model modern seperti <strong>Gemini 4 Hydrogen</strong> dan <strong>Gemini 3.5 Flash Lite</strong>. Cara mendapatkannya sangat mudah:</p>'
                    .'<ol>'
                    .'<li>Buka situs resmi <strong>aistudio.google.com</strong> lalu masuk menggunakan akun Google Anda.</li>'
                    .'<li>Di menu sebelah kiri, klik <strong>Get API key</strong> lalu pilih <strong>Create API key</strong>.</li>'
                    .'<li>Salin kode kunci yang muncul (biasanya diawali <code>AIzaSy...</code>).</li>'
                    .'<li>Buka dashboard WordPress Anda, masuk ke <strong>MultiBasa &rarr; Penyedia AI</strong>, pilih <strong>Google Gemini</strong>, tempel kunci tersebut, lalu klik <strong>Tes Koneksi &amp; Simpan</strong>.</li>'
                    .'</ol>'
                    .'<h3>Perbandingan Singkat Penyedia AI di MultiBasa</h3>'
                    .'<h4>Pilihan Penyedia AI Sesuai Kebutuhan Website</h4>'
                    .'<p>Selain Google Gemini, MultiBasa juga mendukung beberapa layanan AI lain yang bisa Anda ganti kapan saja tanpa menghapus terjemahan lama:</p>'
                    .'<ul>'
                    .'<li><strong>Google Gemini (Disarankan untuk mayoritas website):</strong> Tersedia kuota gratis resmi. Jika memakai paket berbayar untuk katalog besar, estimasinya hanya sekitar Rp 1.500 hingga Rp 2.000 per 1 juta karakter.</li>'
                    .'<li><strong>DeepL API:</strong> Memberikan kuota gratis hingga 500.000 karakter setiap bulan. Sangat kuat untuk gaya bahasa Eropa yang halus seperti Inggris, Jerman, Prancis, dan Spanyol.</li>'
                    .'<li><strong>OpenAI, Groq &amp; OpenRouter:</strong> Cocok jika Anda sudah memiliki saldo di akun tersebut atau ingin menyesuaikan gaya bahasa pemasaran secara sangat spesifik.</li>'
                    .'<li><strong>LibreTranslate (Server Pribadi):</strong> 100% gratis tanpa batas bagi perusahaan atau instansi yang ingin menerjemahkan data di server internal sendiri.</li>'
                    .'</ul>'
                    .'<h3>Apakah Kunci API Saya Aman di WordPress?</h3>'
                    .'<p>Ya. Begitu Anda menyimpan kunci API, MultiBasa langsung mengenkripsinya dengan standar keamanan tinggi (AES-256-GCM) di dalam database website Anda. Kunci asli tidak pernah ditampilkan kembali di kode HTML halaman depan, tidak dikirim ke server MultiBasa, dan tidak bisa dibaca oleh pengunjung biasa.</p>'
                    .'<div class="arc-blog-reader-callout"><div><strong>Tips Hemat Kuota:</strong> Sebelum menjalankan terjemahan massal, isi dulu daftar nama merek dan istilah khusus di menu <strong>Glosarium</strong>, lalu pasang paket bahasa resmi WordPress terlebih dahulu di menu <a href="/panduan/gettext-theme-plugin">Teks Tema &amp; Plugin</a> agar kuota AI hanya dipakai untuk konten unik Anda.</div></div>',
            ],
            [
                'slug' => 'seo-hreflang-sitemaps',
                'title' => 'Panduan SEO Website Multibahasa: Agar Halaman Bahasa Asing Cepat Masuk Halaman 1 Google',
                'excerpt' => 'Pelajari mengapa banyak website multibahasa gagal mendapat trafik dari luar negeri, serta cara MultiBasa mengatur URL lokal, tag hreflang, dan XML Sitemap agar cepat terindeks Google.',
                'category' => 'SEO & URL',
                'published_at' => '2026-11-15 09:00:00',
                'read_time' => 6,
                'author_name' => 'Tim MultiBasa',
                'author_role' => 'Spesialis SEO',
                'author_avatar' => 'images/avatars/avatar-3.svg',
                'image_path' => 'images/guides/guide-seo-hreflang.svg',
                'image_alt' => 'Panduan SEO internasional WordPress dengan URL bahasa lokal, hreflang, dan XML Sitemap',
                'meta_title' => 'Panduan SEO Website Multibahasa WordPress: URL, Hreflang & Sitemap',
                'meta_description' => 'Cara mengoptimalkan SEO website WordPress multibahasa agar cepat terindeks Google luar negeri menggunakan folder URL per bahasa, hreflang, dan XML Sitemap.',
                'focus_keywords' => 'seo website multibahasa wordpress, cara setting hreflang wordpress, sitemap multibahasa google',
                'is_featured' => false,
                'content_html' => '<p>Menerjemahkan isi website baru setengah perjalanan. Tujuan akhirnya tentu agar calon pembeli dari luar negeri benar-benar menemukan halaman Anda saat mengetik kata kunci di Google. Sayangnya, banyak plugin penerjemah yang hanya mengganti teks lewat JavaScript di browser sehingga Google tetap menganggap halaman Anda berbahasa Indonesia.</p>'
                    .'<h3>1. Alamat URL Terpisah dan Mudah Dibaca di Setiap Bahasa</h3>'
                    .'<h4>Struktur Folder Bahasa &amp; Terjemahan Slug</h4>'
                    .'<p>Google sangat menyarankan setiap bahasa memiliki alamat URL sendiri yang jelas. MultiBasa otomatis menata website Anda memakai struktur folder yang rapi dan menerjemahkan bagian akhir alamat (slug) ke bahasa tujuan:</p>'
                    .'<ul>'
                    .'<li>Bahasa Indonesia: <code>domainanda.com/produk/kopi-gayo/</code></li>'
                    .'<li>Bahasa Inggris: <code>domainanda.com/en/product/gayo-coffee/</code></li>'
                    .'<li>Bahasa Jepang: <code>domainanda.com/ja/製品/ガヨコーヒー/</code></li>'
                    .'<li>Bahasa Arab: <code>domainanda.com/ar/منتج/قهوة-غايو/</code> (otomatis berubah ke tata letak kanan-ke-kiri)</li>'
                    .'</ul>'
                    .'<h3>2. Tag Bahasa Resmi Google (hreflang) dan Canonical Otomatis</h3>'
                    .'<p>Agar Google tidak mengira halaman bahasa Indonesia dan bahasa Inggris Anda sebagai konten duplikat, MultiBasa otomatis menanamkan tag <code>hreflang</code> dua arah beserta tag <code>canonical</code> di setiap halaman yang layak diindeks.</p>'
                    .'<h4>Kompatibel Yoast SEO, Rank Math &amp; AIOSEO</h4>'
                    .'<p>Anda tidak perlu menulis kode HTML manual, dan semua pengaturan ini bekerja selaras dengan Yoast SEO, Rank Math, maupun All in One SEO termasuk penerjemahan judul SEO dan deskripsi meta.</p>'
                    .'<h3>3. Mendaftarkan Sitemap Multibahasa ke Google Search Console</h3>'
                    .'<p>Setiap bahasa yang Anda aktifkan otomatis mendapatkan peta situs XML terpisah di dalam <code>/wp-sitemap.xml</code>, misalnya <code>/wp-sitemap-multibasa-en-1.xml</code>.</p>'
                    .'<h4>Langkah Mengirim Peta Situs di Search Console</h4>'
                    .'<ol>'
                    .'<li>Buka akun <strong>Google Search Console</strong> untuk domain Anda.</li>'
                    .'<li>Masuk ke menu <strong>Sitemaps</strong> di bilah kiri.</li>'
                    .'<li>Masukkan alamat <code>wp-sitemap.xml</code> lalu klik <strong>Submit</strong>.</li>'
                    .'</ol>'
                    .'<div class="arc-blog-reader-callout"><div><strong>Checklist Praktis SEO:</strong> Setelah menerjemahkan halaman penting seperti Beranda dan produk unggulan, sempatkan meninjau ulang judul SEO dan deskripsi meta di editor MultiBasa agar kata kuncinya sesuai dengan cara orang luar negeri mencari produk Anda. Lanjutkan ke <a href="/panduan/woocommerce-hpos">panduan WooCommerce multibahasa</a> bila Anda mengelola toko online.</div></div>',
            ],
            [
                'slug' => 'woocommerce-hpos',
                'title' => 'Cara Membuat Toko Online WooCommerce Multibahasa Tanpa Menggandakan Stok Produk',
                'excerpt' => 'Panduan lengkap menerjemahkan katalog produk, variasi ukuran dan warna, halaman toko, keranjang, hingga checkout WooCommerce modern (HPOS) dengan stok tetap 100% sinkron.',
                'category' => 'WooCommerce & Elementor',
                'published_at' => '2026-11-12 09:00:00',
                'read_time' => 5,
                'author_name' => 'Tim MultiBasa',
                'author_role' => 'Panduan Produk',
                'author_avatar' => 'images/avatars/avatar-1.svg',
                'image_path' => 'images/guides/guide-woocommerce-hpos.svg',
                'image_alt' => 'Panduan menerjemahkan toko online WooCommerce dengan stok produk tetap satu pintu',
                'meta_title' => 'Cara Membuat Toko WooCommerce Multibahasa Tanpa Duplikasi Stok',
                'meta_description' => 'Terjemahkan produk WooCommerce, variasi warna/ukuran, halaman keranjang, dan checkout tanpa menggandakan data produk dan tanpa error 404.',
                'focus_keywords' => 'woocommerce multibahasa, plugin translate woocommerce, terjemahkan produk woocommerce otomatis',
                'is_featured' => false,
                'content_html' => '<p>Kendala terbesar pemilik toko online WooCommerce saat ingin berjualan ke luar negeri adalah pengelolaan stok. Banyak plugin multibahasa lama bekerja dengan cara menggandakan setiap produk menjadi dua atau tiga entri terpisah di database. Akibatnya, saat ada pembeli dari luar negeri memesan barang, jumlah stok di halaman bahasa Indonesia sering tidak ikut berkurang.</p>'
                    .'<h3>Satu Data Produk, Banyak Bahasa, Stok Selalu Akurat</h3>'
                    .'<p>MultiBasa tidak pernah membuat salinan produk ganda. Anda tetap mengelola satu katalog produk dan satu angka stok saja di WooCommerce. Saat Anda menerjemahkan toko, MultiBasa hanya menyimpan versi terjemahan untuk nama produk, deskripsi singkat, deskripsi lengkap, kategori, tag, serta label variasi seperti <em>Warna</em> dan <em>Ukuran</em>.</p>'
                    .'<h3>Halaman Toko, Keranjang, Checkout &amp; Akun Saya Bebas Error 404</h3>'
                    .'<h4>Kompatibel Penuh dengan Checkout Modern (HPOS)</h4>'
                    .'<p>Pengunjung sering meninggalkan toko jika halaman keranjang atau pembayaran tiba-tiba error saat ganti bahasa. MultiBasa menangani seluruh alur belanja secara menyeluruh:</p>'
                    .'<ul>'
                    .'<li><strong>Halaman Toko (Shop):</strong> Tetap menampilkan daftar produk, filter kategori, dan nomor halaman dengan normal meski alamatnya berubah ke <code>/en/shop/</code> atau <code>/id/toko/</code>.</li>'
                    .'<li><strong>Keranjang &amp; Checkout:</strong> Ringkasan belanja, formulir alamat, dan halaman ucapan terima kasih setelah bayar tetap mengikuti bahasa pilihan pembeli.</li>'
                    .'<li><strong>Halaman Akun Pelanggan:</strong> Tab Riwayat Pesanan, Alamat, dan Ubah Akun tetap bisa dibuka mulus tanpa halaman 404.</li>'
                    .'<li><strong>Kompatibel WooCommerce Terbaru (HPOS):</strong> Siap dipakai di sistem penyimpanan pesanan cepat terbaru dari WooCommerce tanpa peringatan error.</li>'
                    .'</ul>'
                    .'<h3>Langkah Cepat Menerjemahkan Toko WooCommerce</h3>'
                    .'<ol>'
                    .'<li>Buka <strong>MultiBasa &rarr; Teks Tema &amp; Plugin</strong>, lalu klik <strong>Pasang Paket Bahasa Resmi</strong> agar tombol standar seperti <em>Add to cart</em>, <em>Checkout</em>, dan <em>View cart</em> langsung berubah tanpa memakan kuota AI.</li>'
                    .'<li>Masuk ke <strong>MultiBasa &rarr; Terjemah Massal</strong>, pilih tipe konten <strong>Produk WooCommerce</strong> dan <strong>Kategori Produk</strong>, lalu klik <strong>Terjemahkan Semua</strong>.</li>'
                    .'<li>Buka halaman produk dari jendela samaran (Incognito), coba pindah bahasa, lalu tes menambahkan produk ke keranjang untuk memastikan alur belanja terasa mulus.</li>'
                    .'</ol>'
                    .'<div class="arc-blog-reader-callout"><div><strong>Pakai Elementor untuk halaman produk?</strong> Baca <a href="/panduan/elementor-zero-breakage">panduan Elementor multibahasa</a> untuk melihat cara menjaga desain halaman toko Anda tetap rapi 100%.</div></div>',
            ],
            [
                'slug' => 'elementor-zero-breakage',
                'title' => 'Cara Menerjemahkan Halaman Elementor Tanpa Merusak Tata Letak dan Desain',
                'excerpt' => 'Sering mengalami tombol bergeser, font berubah, atau tampilan mobile rusak setelah menerjemahkan halaman Elementor? Ketahui penyebabnya dan cara MultiBasa menjaga desain Anda tetap utuh.',
                'category' => 'WooCommerce & Elementor',
                'published_at' => '2026-11-08 09:00:00',
                'read_time' => 5,
                'author_name' => 'Tim MultiBasa',
                'author_role' => 'Panduan Desain',
                'author_avatar' => 'images/avatars/avatar-4.svg',
                'image_path' => 'images/guides/guide-elementor-atomic.svg',
                'image_alt' => 'Cara menerjemahkan halaman Elementor v3 dan v4 tanpa merusak desain',
                'meta_title' => 'Cara Translate Halaman Elementor Tanpa Merusak Layout | MultiBasa',
                'meta_description' => 'Pelajari mengapa plugin translate biasa merusak desain Elementor dan bagaimana MultiBasa menerjemahkan teks secara bersih di Elementor v3 dan v4.',
                'focus_keywords' => 'translate elementor tanpa rusak layout, plugin multibahasa elementor, cara terjemahkan landing page elementor',
                'is_featured' => false,
                'content_html' => '<p>Bagi pemilik bisnis atau agensi yang merancang landing page dengan Elementor, hal paling menjengkelkan saat memasang plugin terjemahan adalah desain yang mendadak berantakan di bahasa kedua: jarak antar kolom bergeser, warna tombol berubah, atau tampilan mobile menjadi tidak rapi. Lebih merepotkan lagi, setiap kali Anda merevisi desain di bahasa Indonesia, Anda harus mengulang perubahan tata letak yang sama di bahasa Inggris.</p>'
                    .'<h3>Kenapa Desain Elementor di MultiBasa Selalu Tetap Rapi?</h3>'
                    .'<p>MultiBasa memisahkan kata-kata dari kode desain Elementor Anda. Saat Anda menerjemahkan halaman Elementor (baik versi klasik v3 maupun Elementor v4 terbaru), MultiBasa hanya mengambil bagian teks yang dibaca pengunjung seperti judul, paragraf, teks tombol, daftar fitur, dan label tab.</p>'
                    .'<h4>Teks Diterjemahkan Tanpa Mengubah Kode CSS</h4>'
                    .'<p>Pengaturan warna, jenis huruf, jarak margin/padding, gambar latar, hingga responsif mobile sama sekali tidak disentuh atau diduplikasi. Artinya, jika suatu hari Anda mengubah warna tombol atau mengganti tata letak di Elementor, perubahan desain tersebut langsung berlaku rapi di seluruh bahasa sekaligus.</p>'
                    .'<h3>Cara Memasang Tombol Ganti Bahasa di Header Elementor</h3>'
                    .'<h4>Atur Gaya Tombol di Tab Style Elementor</h4>'
                    .'<p>Anda tidak perlu menulis kode shortcode rumit untuk menempatkan pemilih bahasa di header website:</p>'
                    .'<ol>'
                    .'<li>Buka template Header atau halaman Anda di editor <strong>Elementor</strong>.</li>'
                    .'<li>Ketik <strong>MultiBasa</strong> di kolom pencarian widget Elementor.</li>'
                    .'<li>Tarik widget <strong>MultiBasa Language Switcher</strong> ke posisi yang diinginkan di samping menu atau tombol CTA.</li>'
                    .'<li>Sesuaikan gaya tampilan (dropdown atau daftar sebaris), ukuran huruf, warna, dan jarak melalui tab <strong>Style</strong> bawaan Elementor, lalu klik <strong>Publish</strong>.</li>'
                    .'</ol>'
                    .'<div class="arc-blog-reader-callout"><div><strong>Tips Desain Multibahasa:</strong> Kalimat bahasa Jerman atau Indonesia kadang sedikit lebih panjang dibanding bahasa Inggris. Setelah menerjemahkan landing page penting, sempatkan membuka versi bahasa asing di layar HP untuk memastikan teks tombol tetap pas dalam satu baris. Jika terlalu panjang, persingkat langsung melalui editor manual MultiBasa.</div></div>',
            ],
            [
                'slug' => 'gettext-theme-plugin',
                'title' => 'Cara Menerjemahkan Teks Tema, Tombol "Add to Cart", dan Menu Bawaan WordPress',
                'excerpt' => 'Halaman artikel sudah bahasa Indonesia atau Inggris, tetapi tombol "Read More", "Leave a Reply", atau nama bulan masih belum berubah? Begini cara membereskannya dalam 1 klik.',
                'category' => 'Gettext & Tema',
                'published_at' => '2026-11-05 09:00:00',
                'read_time' => 4,
                'author_name' => 'Tim MultiBasa',
                'author_role' => 'Panduan Produk',
                'author_avatar' => 'images/avatars/avatar-3.svg',
                'image_path' => 'images/guides/guide-gettext-theme.svg',
                'image_alt' => 'Cara menerjemahkan teks tema, tombol, dan plugin WordPress secara otomatis',
                'meta_title' => 'Cara Translate Tombol Tema & Plugin WordPress Otomatis | MultiBasa',
                'meta_description' => 'Atasi tombol Read More, Add to Cart, dan label tema yang belum diterjemahkan di WordPress tanpa software tambahan dan aman saat tema di-update.',
                'focus_keywords' => 'cara translate tema wordpress, ubah bahasa tombol woocommerce, terjemahkan plugin wordpress',
                'is_featured' => false,
                'content_html' => '<p>Pernahkah Anda membuka website berbahasa Indonesia atau Inggris, lalu masih menemukan tulisan campur seperti <em>"Read More"</em>, <em>"Search results for"</em>, <em>"Leave a Reply"</em>, atau nama bulan yang belum ikut berubah? Teks-teks kecil seperti itu bukan berasal dari isi artikel, melainkan tertanam di dalam file tema dan plugin WordPress yang Anda pakai.</p>'
                    .'<h3>Langkah 1: Pasang Paket Bahasa Resmi dalam 1 Klik</h3>'
                    .'<p>Anda tidak perlu membuang kuota AI untuk menerjemahkan teks standar WordPress, WooCommerce, Elementor, atau tema populer seperti Astra dan Blocksy. Cukup buka menu <strong>MultiBasa &rarr; Teks Tema &amp; Plugin</strong>, lalu klik tombol <strong>Pasang Paket Bahasa Resmi</strong>. MultiBasa otomatis mengunduh terjemahan resmi dari WordPress.org untuk semua bahasa aktif di situs Anda.</p>'
                    .'<h3>Langkah 2: Pindai &amp; Terjemahkan Teks Tema Kustom</h3>'
                    .'<h4>Pemindaian Otomatis Tanpa File .pot</h4>'
                    .'<p>Jika Anda memakai tema premium atau plugin khusus yang belum memiliki paket bahasa resmi:</p>'
                    .'<ol>'
                    .'<li>Pilih nama tema atau plugin yang ingin diterjemahkan dari daftar di menu <strong>Teks Tema &amp; Plugin</strong>.</li>'
                    .'<li>MultiBasa otomatis memindai seluruh kalimat yang bisa diterjemahkan dari tema tersebut, bahkan jika pembuat temanya tidak menyertakan file <code>.pot</code>.</li>'
                    .'<li>Klik <strong>Terjemahkan dengan AI</strong> atau sunting manual frasa tertentu seperti teks tombol dan formulir, lalu klik <strong>Simpan</strong>.</li>'
                    .'</ol>'
                    .'<h3>Aman Saat Tema atau Plugin Diperbarui</h3>'
                    .'<p>Seluruh hasil terjemahan tema dan plugin disimpan di folder aman terpisah milik MultiBasa (<code>wp-content/languages/multibasa/</code>) dengan format cepat standar WordPress 6.5+. Jadi, kapan pun Anda menekan tombol update pada tema atau WooCommerce, terjemahan Anda tidak akan pernah terhapus atau kembali ke bahasa asal.</p>',
            ],
            [
                'slug' => 'performance-token-shielding',
                'title' => 'Tips Menjaga Website Multibahasa Tetap Cepat di Shared Hosting dan Skor PageSpeed Tinggi',
                'excerpt' => 'Khawatir menambah banyak bahasa akan membuat website WordPress jadi lambat? Pelajari cara kerja penyimpanan lokal MultiBasa dan tips optimalisasi bersama plugin cache Anda.',
                'category' => 'Konfigurasi AI',
                'published_at' => '2026-11-01 09:00:00',
                'read_time' => 4,
                'author_name' => 'Tim MultiBasa',
                'author_role' => 'Panduan Performa',
                'author_avatar' => 'images/avatars/avatar-2.svg',
                'image_path' => 'images/guides/guide-performance-cache.svg',
                'image_alt' => 'Cara menjaga kecepatan loading dan Core Web Vitals pada website WordPress multibahasa',
                'meta_title' => 'Cara Menjaga Website WordPress Multibahasa Tetap Cepat | MultiBasa',
                'meta_description' => 'Pelajari mengapa website multibahasa dengan MultiBasa tetap cepat di shared hosting, bebas efek teks berkedip, dan cocok dengan LiteSpeed Cache serta WP Rocket.',
                'focus_keywords' => 'website multibahasa cepat wordpress, optimasi kecepatan plugin translate, core web vitals wordpress multibahasa',
                'is_featured' => false,
                'content_html' => '<p>Kekhawatiran paling wajar sebelum membuat website multibahasa adalah soal kecepatan loading. Website yang lambat bukan hanya membuat calon pembeli kabur, tetapi juga menurunkan peringkat di Google. Kabar baiknya, menambah 2, 5, atau 10 bahasa di MultiBasa tidak akan membuat website Anda terasa berat.</p>'
                    .'<h3>Kenapa MultiBasa Tidak Memperlambat Website?</h3>'
                    .'<p>Banyak alat terjemahan gratisan atau berbasis cloud mengandalkan skrip JavaScript yang mengganti teks di browser setelah halaman terbuka. Akibatnya, pengunjung sempat melihat teks bahasa asli berkedip sepersekian detik sebelum berubah bahasa, dan skor kecepatan (LCP) ikut turun.</p>'
                    .'<h4>Penyimpanan Lokal Tanpa Panggilan AI Berulang</h4>'
                    .'<p>Di MultiBasa, AI hanya dipanggil <strong>satu kali</strong> saat Anda menekan tombol terjemahkan di dashboard admin. Hasilnya langsung disimpan di database lokal hosting Anda. Begitu pengunjung membuka halaman <code>/en/</code> atau <code>/ja/</code>, server WordPress langsung menyajikan halaman bahasa tersebut secara instan tanpa pernah menghubungi server AI lagi.</p>'
                    .'<h3>Menjaga Shortcode, Tautan, dan Nama Merek Tetap Aman</h3>'
                    .'<p>Sebelum teks dikirim ke AI, MultiBasa secara otomatis melindungi tombol, tautan internal, kode shortcode (seperti formulir kontak atau galeri), serta kata-kata yang Anda daftarkan di <strong>Glosarium</strong>. Selain menjaga tampilan tetap utuh, cara ini membuat pemakaian kuota AI jauh lebih hemat karena hanya kalimat yang dibaca pengunjung saja yang diproses.</p>'
                    .'<h3>Tips Optimalisasi Bersama Plugin Cache</h3>'
                    .'<ul>'
                    .'<li><strong>LiteSpeed Cache, WP Rocket, atau W3 Total Cache:</strong> Karena setiap bahasa punya alamat URL berbeda (<code>/en/</code>, <code>/ja/</code>, <code>/ar/</code>), plugin cache otomatis menyimpan halaman per bahasa dengan rapi tanpa bentrok.</li>'
                    .'<li><strong>Bersihkan Cache Setelah Terjemahan Massal:</strong> Setiap kali selesai menerjemahkan halaman baru dalam jumlah besar, klik <em>Purge All Cache</em> satu kali agar pengunjung langsung melihat pembaruan tercepat.</li>'
                    .'<li><strong>Gunakan Paket Bahasa Resmi Terlebih Dahulu:</strong> Untuk teks standar WordPress dan WooCommerce, selalu jalankan <a href="/panduan/gettext-theme-plugin">paket bahasa resmi 1-klik</a> agar dimuat dengan format super cepat WordPress 6.5+.</li>'
                    .'</ul>',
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
                    'meta_title' => $item['meta_title'],
                    'meta_description' => $item['meta_description'],
                    'focus_keywords' => $item['focus_keywords'],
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

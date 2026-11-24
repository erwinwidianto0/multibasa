@extends('layouts.app')

@section('title', 'Tentang Kami dan Filosofi Rekayasa: MultiBasa')

@section('content')
{{-- Hero Header --}}
<section class="relative pt-12 pb-14 lg:pt-16 lg:pb-16 border-b border-slate-200/80 bg-white/60">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="max-w-3xl space-y-4">
            <span class="arc-badge arc-badge-accent">Kedaulatan data dan perangkat lunak mandiri</span>
            <h1 class="text-3xl sm:text-4xl lg:text-[44px] font-medium tracking-tight text-slate-900 leading-[1.15]">
                Mengapa kami membangun MultiBasa
            </h1>
            <p class="text-base text-slate-600 leading-relaxed font-normal">
                MultiBasa lahir dari rasa frustrasi terhadap plugin terjemahan WordPress konvensional yang memungut biaya bulanan mahal berbasis jumlah kata, memperlambat website, dan menyandera data pelanggan.
            </p>
        </div>
    </div>
</section>

{{-- The Origin Story (Editorial Craft) --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-16">
    <div class="arc-card p-6 sm:p-10 bg-white border-slate-200/90 shadow-2xs space-y-6 max-w-4xl">
        <h2 class="text-2xl font-medium tracking-tight text-slate-900">Kisah di balik layar dan masalah industri</h2>
        <div class="space-y-4 text-xs sm:text-sm text-slate-700 leading-relaxed font-normal">
            <p>
                Sebagai praktisi web development dan agensi yang telah mengelola ratusan situs WordPress dan toko online WooCommerce selama bertahun-tahun, kami menyaksikan masalah yang terus berulang ketika klien ingin merambah pasar internasional: biaya terjemahan yang tidak masuk akal.
            </p>
            <p>
                Layanan SaaS terjemahan populer mengenakan tagihan bulanan berulang berdasarkan jumlah kata yang ada di situs. Jika Anda memiliki 200 produk WooCommerce dan artikel blog dengan total 100.000 kata, Anda dipaksa membayar jutaan rupiah setiap bulan hanya untuk menampilkan teks yang sama dan jarang sekali berubah. Jika Anda terlambat memperpanjang langganan, seluruh terjemahan di website Anda seketika lenyap karena tersimpan di server proxy mereka.
            </p>
            <p>
                Di era model kecerdasan buatan modern seperti Google Gemini, DeepL, dan OpenAI, biaya komputasi penerjemahan sebenarnya telah mendekati nol. Provider AI kelas dunia menyediakan kuota gratis yang sangat besar dan mematok tarif token grosir yang teramat murah. Pertanyaannya: mengapa pemilik website WordPress harus membayar markup ratusan persen ke perantara? Dari keresahan inilah MultiBasa dibangun.
            </p>
        </div>
    </div>
</section>

{{-- The 3 Core Principles Bento --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-16">
    <div class="max-w-2xl mb-8">
        <h2 class="text-2xl font-medium tracking-tight text-slate-900">Manifesto MultiBasa: 3 prinsip rekayasa inti</h2>
        <p class="text-xs sm:text-sm text-slate-600 mt-1 font-normal">
            Komitmen teguh kami terhadap kedaulatan data pengguna, efisiensi biaya, dan kepatuhan standar web.
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8">
        <div class="arc-bento-card p-6 sm:p-7 space-y-3">
            <div class="w-8 h-8 rounded-lg bg-teal-50 border border-teal-200/70 flex items-center justify-center text-teal-800 text-xs font-mono font-medium">
                01
            </div>
            <h3 class="text-base font-medium text-slate-900">Kedaulatan data mutlak (Data sovereignty)</h3>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                Konten terjemahan Anda adalah aset bisnis berharga. MultiBasa menyimpan 100% data terjemahan di tabel database MySQL hosting Anda sendiri. Tidak ada server proxy perantara yang menyandera data Anda. Jika lisensi Anda berakhir, website Anda tetap multibahasa selamanya.
            </p>
        </div>

        <div class="arc-bento-card p-6 sm:p-7 space-y-3">
            <div class="w-8 h-8 rounded-lg bg-teal-50 border border-teal-200/70 flex items-center justify-center text-teal-800 text-xs font-mono font-medium">
                02
            </div>
            <h3 class="text-base font-medium text-slate-900">Akses AI grosir langsung (Wholesale AI)</h3>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                Sistem BYOK (Bring Your Own Key) memberikan kebebasan bagi Anda untuk menghubungkan API key resmi Anda langsung dari Google AI Studio atau DeepL. Anda menikmati tarif langsung dari sumbernya tanpa margin tersembunyi atau biaya per kata.
            </p>
        </div>

        <div class="arc-bento-card p-6 sm:p-7 space-y-3">
            <div class="w-8 h-8 rounded-lg bg-teal-50 border border-teal-200/70 flex items-center justify-center text-teal-800 text-xs font-mono font-medium">
                03
            </div>
            <h3 class="text-base font-medium text-slate-900">Standar WordPress native dan zero bloat</h3>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                Menolak trik injeksi JavaScript di sisi pengunjung yang memperlambat situs. Seluruh konten dirender secara native di sisi server melalui filter WordPress Core, kompatibel dengan sistem caching modern (LiteSpeed, WP Rocket) dan lulus audit Plugin Check (PCP).
            </p>
        </div>
    </div>
</section>

{{-- Engineering Rigor & Security Bento --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-20">
    <div class="max-w-3xl space-y-6">
        <h2 class="text-2xl font-medium tracking-tight text-slate-900">Standar keamanan dan disiplin kode</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="arc-bento-card p-5 space-y-1.5">
                <h3 class="text-sm font-medium text-slate-900">PHP 8.0–8.4+ dan PSR-4</h3>
                <p class="text-xs text-slate-600 font-normal leading-relaxed">
                    Kode ditulis dengan deklarasi tipe eksplisit, kompatibel penuh dengan PHP 8.2 hingga PHP 8.4+, bebas dari fungsi deprecated, dan terstruktur rapi dengan autoloading PSR-4.
                </p>
            </div>
            <div class="arc-bento-card p-5 space-y-1.5">
                <h3 class="text-sm font-medium text-slate-900">Keamanan data terisolasi</h3>
                <p class="text-xs text-slate-600 font-normal leading-relaxed">
                    Kunci API dienkripsi di rest menggunakan AES-256-GCM. 100% kueri database menggunakan prepared statement ($wpdb->prepare) untuk pencegahan injeksi SQL.
                </p>
            </div>
            <div class="arc-bento-card p-5 space-y-1.5">
                <h3 class="text-sm font-medium text-slate-900">Bebas eksekusi berbahaya</h3>
                <p class="text-xs text-slate-600 font-normal leading-relaxed">
                    Tidak pernah menggunakan fungsi eval, shell_exec, system, atau unserialize pada data yang tidak terpercaya. Seluruh input disanitasi ketat dan di-escape saat render.
                </p>
            </div>
            <div class="arc-bento-card p-5 space-y-1.5">
                <h3 class="text-sm font-medium text-slate-900">Dukungan langsung dari pengembang</h3>
                <p class="text-xs text-slate-600 font-normal leading-relaxed">
                    Anda berkomunikasi langsung dengan tim rekayasa perangkat lunak kami, bukan bot otomatis atau perantara yang tidak memahami seluk-beluk WordPress.
                </p>
            </div>
        </div>
    </div>
</section>

{{-- Call to action --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-20">
    <div class="arc-card p-8 sm:p-10 bg-white border-slate-200/90 shadow-2xs flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6">
        <div class="space-y-1.5 max-w-xl">
            <h3 class="text-xl font-medium text-slate-900">Ingin melihat cara kerjanya?</h3>
            <p class="text-xs sm:text-sm text-slate-600 font-normal">
                Pelajari panduan 3 menit untuk menginstal dan menghubungkan API key Anda.
            </p>
        </div>
        <div class="flex items-center gap-3 shrink-0">
            <a href="{{ route('docs') }}" class="arc-btn-primary !text-xs">Baca panduan cepat</a>
            <a href="{{ route('pricing') }}" class="arc-btn-secondary !text-xs">Lihat paket lisensi</a>
        </div>
    </div>
</section>
@endsection

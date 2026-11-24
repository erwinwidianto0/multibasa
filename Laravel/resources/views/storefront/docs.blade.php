@extends('layouts.app')

@section('title', 'Panduan Instalasi dan Dokumentasi Teknis: MultiBasa')

@section('content')
{{-- Hero Header --}}
<section class="relative pt-12 pb-14 lg:pt-16 lg:pb-16 border-b border-slate-200/80 bg-white/60">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="max-w-3xl space-y-4">
            <span class="arc-badge arc-badge-accent">Dokumentasi pengembang dan onboarding</span>
            <h1 class="text-3xl sm:text-4xl lg:text-[44px] font-medium tracking-tight text-slate-900 leading-[1.15]">
                Panduan instalasi dan dokumentasi teknis
            </h1>
            <p class="text-base text-slate-600 leading-relaxed font-normal">
                Mulai dalam 3 menit: dari instalasi berkas plugin hingga website WordPress dan WooCommerce multibahasa pertama Anda siap melayani pengunjung global.
            </p>
        </div>
    </div>
</section>

{{-- 3-Step Quickstart Guide --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-16">
    <div class="max-w-2xl mb-8">
        <h2 class="text-2xl font-medium tracking-tight text-slate-900">Panduan cepat 3 langkah</h2>
        <p class="text-xs sm:text-sm text-slate-600 mt-1 font-normal">
            Ikuti alur praktis berikut untuk mengaktifkan MultiBasa di situs WordPress Anda.
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8">
        {{-- Step 1 --}}
        <div class="arc-bento-card p-6 sm:p-7 space-y-3">
            <div class="w-8 h-8 rounded-lg bg-teal-50 border border-teal-200/70 flex items-center justify-center text-teal-800 text-xs font-mono font-medium">
                01
            </div>
            <h3 class="text-base font-medium text-slate-900">Instalasi plugin di WordPress</h3>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                Buka dashboard WordPress Anda, masuk ke menu <strong>Plugins &rarr; Add New Plugin &rarr; Upload Plugin</strong>. Pilih berkas <code>multibasa-*.zip</code> yang telah Anda download, klik <strong>Install Now</strong> lalu <strong>Activate</strong>. Plugin langsung berjalan dalam Free Edition.
            </p>
        </div>

        {{-- Step 2 --}}
        <div class="arc-bento-card p-6 sm:p-7 space-y-3">
            <div class="w-8 h-8 rounded-lg bg-teal-50 border border-teal-200/70 flex items-center justify-center text-teal-800 text-xs font-mono font-medium">
                02
            </div>
            <h3 class="text-base font-medium text-slate-900">Hubungkan API key penyedia AI</h3>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                Buka menu <strong>MultiBasa &rarr; Pengaturan AI</strong>. Pilih model pilihan Anda (rekomendasi: <strong>Google Gemini</strong> untuk kecepatan tinggi dan kuota besar). Masukkan API key Anda dan simpan. Kunci langsung dienkripsi menggunakan AES-256-GCM.
            </p>
        </div>

        {{-- Step 3 --}}
        <div class="arc-bento-card p-6 sm:p-7 space-y-3">
            <div class="w-8 h-8 rounded-lg bg-teal-50 border border-teal-200/70 flex items-center justify-center text-teal-800 text-xs font-mono font-medium">
                03
            </div>
            <h3 class="text-base font-medium text-slate-900">Pilih bahasa dan jalankan auto-translate</h3>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                Pada tab <strong>Bahasa</strong>, tetapkan bahasa sumber dan bahasa target Anda (misal: English, Japanese, Arabic). Buka tab <strong>Terjemah Massal</strong> dan klik <strong>Mulai Terjemah Otomatis</strong> untuk memproses seluruh konten secara bertahap di latar belakang.
            </p>
        </div>
    </div>
</section>

{{-- Free API Key Acquisition Guide --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-16">
    <div class="max-w-2xl mb-8">
        <h2 class="text-2xl font-medium tracking-tight text-slate-900">Cara mendapatkan API key gratis</h2>
        <p class="text-xs sm:text-sm text-slate-600 mt-1 font-normal">
            Manfaatkan tier gratis resmi dari penyedia AI terkemuka tanpa harus mengeluarkan biaya berlangganan.
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="arc-bento-card p-6 sm:p-7 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h3 class="text-base font-medium text-slate-900">Google AI Studio (Gemini API)</h3>
                <span class="arc-badge arc-badge-ok">Sangat direkomendasikan</span>
            </div>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                Google AI Studio menyediakan kuota gratis yang sangat dermawan untuk model mutakhir seperti <code>gemini-2.5-flash</code> dan <code>gemini-3-flash</code>:
            </p>
            <ol class="list-decimal pl-4 space-y-1.5 text-xs text-slate-600 font-normal">
                <li>Kunjungi portal resmi Google AI Studio di <strong>aistudio.google.com</strong>.</li>
                <li>Masuk dengan akun Google Anda dan klik <strong>Get API key</strong>.</li>
                <li>Pilih <strong>Create API key in new project</strong>, lalu salin kunci yang muncul.</li>
                <li>Tempelkan ke menu <strong>MultiBasa &rarr; Pengaturan AI</strong> di WordPress Anda.</li>
            </ol>
        </div>

        <div class="arc-bento-card p-6 sm:p-7 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h3 class="text-base font-medium text-slate-900">DeepL API Free</h3>
                <span class="arc-badge">500.000 karakter / bulan</span>
            </div>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                DeepL terkenal dengan nuansa tata bahasa Eropa yang sangat alami dan presisi:
            </p>
            <ol class="list-decimal pl-4 space-y-1.5 text-xs text-slate-600 font-normal">
                <li>Buka <strong>deepl.com/pro-api</strong> dan daftarkan akun DeepL API Free.</li>
                <li>Buka dashboard akun Anda pada bagian <strong>Account &rarr; Account Management</strong>.</li>
                <li>Salin Authentication Key Anda (berakhiran <code>:fx</code> untuk tier gratis).</li>
                <li>Pilih DeepL di pengaturan MultiBasa dan masukkan kunci autentikasi tersebut.</li>
            </ol>
        </div>
    </div>
</section>

{{-- Server Configuration (Nginx & Apache) --}}
<section id="server" class="max-w-7xl mx-auto px-4 sm:px-6 pb-16">
    <div class="max-w-2xl mb-8">
        <h2 class="text-2xl font-medium tracking-tight text-slate-900">Persyaratan sistem dan konfigurasi server</h2>
        <p class="text-xs sm:text-sm text-slate-600 mt-1 font-normal">
            MultiBasa dirancang agar kompatibel dengan 99.9% hosting WordPress modern tanpa instalasi paket biner khusus.
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="arc-bento-card p-6 sm:p-7 space-y-3">
            <h3 class="text-base font-medium text-slate-900">Spesifikasi lingkungan yang didukung</h3>
            <ul class="space-y-2 text-xs sm:text-sm text-slate-700 font-normal">
                <li class="flex items-center justify-between border-b border-slate-100 pb-1.5">
                    <span class="text-slate-600">PHP Version</span>
                    <span class="font-mono-clean text-xs">8.0, 8.1, 8.2, 8.3, 8.4+</span>
                </li>
                <li class="flex items-center justify-between border-b border-slate-100 pb-1.5">
                    <span class="text-slate-600">WordPress Core</span>
                    <span class="font-mono-clean text-xs">6.4 hingga 6.8+</span>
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
                Jika Anda menggunakan Nginx, pastikan blok konfigurasi WordPress Anda mengoper argumen URL secara utuh agar rute subdirektori bahasa (seperti <code>/en/</code> atau <code>/ja/</code>) diteruskan dengan mulus ke index.php:
            </p>
            <pre class="p-3.5 rounded-lg bg-slate-900 text-slate-100 font-mono-clean text-xs overflow-x-auto leading-relaxed border border-slate-800">location / {
    try_files $uri $uri/ /index.php?$args;
}</pre>
            <p class="text-xs text-slate-500 font-normal">
                Bagi pengguna Apache dan LiteSpeed, file standar <code>.htaccess</code> bawaan WordPress sudah bekerja otomatis tanpa konfigurasi tambahan.
            </p>
        </div>
    </div>
</section>

{{-- Troubleshooting Accordion --}}
<section class="max-w-4xl mx-auto px-4 sm:px-6 pb-20">
    <div class="space-y-2 mb-8 text-center sm:text-left">
        <h2 class="text-2xl font-medium tracking-tight text-slate-900">Pemecahan kendala umum (Troubleshooting)</h2>
        <p class="text-xs sm:text-sm text-slate-600 font-normal">Panduan cepat saat menghadapi kendala konfigurasi umum.</p>
    </div>

    <div class="space-y-3">
        <details class="arc-card p-5 arc-accordion group">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-slate-900 select-none">
                <span>Halaman dalam bahasa sekunder menampilkan galat 404</span>
                <svg class="w-4 h-4 text-slate-400 arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-slate-600 font-normal leading-relaxed pt-3 border-t border-slate-100 mt-3">
                Masalah ini umumnya terjadi karena aturan rewrite WordPress belum diperbarui setelah plugin diaktifkan. Buka dashboard WordPress Anda, masuk ke menu <strong>Settings &rarr; Permalinks</strong>, lalu cukup klik tombol <strong>Save Changes</strong> tanpa mengubah apa pun untuk me-refresh aturan rute.
            </p>
        </details>

        <details class="arc-card p-5 arc-accordion group">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-slate-900 select-none">
                <span>Proses terjemahan berhenti atau mengalami timeout</span>
                <svg class="w-4 h-4 text-slate-400 arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-slate-600 font-normal leading-relaxed pt-3 border-t border-slate-100 mt-3">
                Jika server hosting Anda memiliki batas eksekusi script yang sangat ketat (misal 30 detik), gunakan fitur antrean latar belakang (Background Queue) di tab Terjemah Massal. MultiBasa secara otomatis membagi dokumen menjadi potongan-potongan kecil (batch chunking) untuk mencegah timeout.
            </p>
        </details>

        <details class="arc-card p-5 arc-accordion group">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-slate-900 select-none">
                <span>Bagaimana cara mengaktifkan lisensi Pro yang baru saya beli?</span>
                <svg class="w-4 h-4 text-slate-400 arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-slate-600 font-normal leading-relaxed pt-3 border-t border-slate-100 mt-3">
                Anda tidak perlu mengunduh ulang plugin. Cukup masuk ke menu <strong>MultiBasa &rarr; Lisensi &amp; Pro</strong> di dashboard WordPress Anda, tempelkan License Key yang Anda dapatkan di email atau Customer Portal, lalu klik <strong>Aktifkan Lisensi</strong>. Seluruh batasan bahasa target akan langsung terbuka seketika.
            </p>
        </details>
    </div>
</section>
@endsection

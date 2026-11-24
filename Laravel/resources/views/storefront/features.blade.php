@extends('layouts.app')

@section('title', 'Fitur dan Arsitektur Teknis: MultiBasa')

@section('content')
{{-- Hero Section --}}
<section class="relative pt-12 pb-14 lg:pt-16 lg:pb-16 border-b border-slate-200/80 bg-white/60">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="max-w-3xl space-y-4">
            <span class="arc-badge arc-badge-accent">Spesifikasi teknis produksi</span>
            <h1 class="text-3xl sm:text-4xl lg:text-[44px] font-medium tracking-tight text-slate-900 leading-[1.15]">
                Arsitektur teknis dan kapabilitas lengkap MultiBasa
            </h1>
            <p class="text-base text-slate-600 leading-relaxed font-normal">
                Dibangun di atas standar kode native WordPress, sistem penyimpanan lokal non-destruktif, dan komunikasi langsung ke model AI tanpa ketergantungan server perantara.
            </p>
        </div>
    </div>
</section>

{{-- Visual BYOK Architecture Flowchart --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-12">
    <div class="arc-card p-6 sm:p-8 bg-white border-slate-200/90 shadow-2xs space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-base font-medium text-slate-900">Topologi jaringan mandiri (BYOK) vs SaaS per kata</h2>
                <p class="text-xs text-slate-500 font-normal mt-0.5">Komunikasi langsung tanpa proxy perantara milik pihak ketiga</p>
            </div>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium text-emerald-800 bg-emerald-50 border border-emerald-200/70">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                <span>Zero middleman proxy</span>
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-center">
            {{-- Node 1: Local WP --}}
            <div class="arc-bento-card p-5 space-y-2 border-slate-200">
                <div class="text-xs font-medium text-slate-500">Titik asal WordPress</div>
                <div class="text-base font-medium text-slate-900">Situs WordPress Anda</div>
                <p class="text-xs text-slate-600 leading-relaxed font-normal">
                    Database MySQL lokal (<code class="font-mono-clean text-[11px]">wp_mlbs_translations</code>). Kunci API dienkripsi via AES-256-GCM.
                </p>
            </div>

            {{-- Connection Arrow --}}
            <div class="hidden md:flex flex-col items-center justify-center text-center space-y-1">
                <span class="font-mono-clean text-[11px] text-teal-800 font-medium bg-teal-50 border border-teal-200/70 px-2.5 py-0.5 rounded-full">
                    Direct HTTPS Call
                </span>
                <div class="w-full flex items-center justify-center">
                    <span class="h-[1.5px] w-full bg-teal-600/40"></span>
                    <span class="text-teal-700 text-sm font-medium">&rarr;</span>
                </div>
                <span class="text-[11px] text-slate-400 font-mono-clean">Tanpa perantara proxy</span>
            </div>

            {{-- Node 2: Official AI --}}
            <div class="arc-bento-card p-5 space-y-2 border-teal-200/90 bg-teal-50/20">
                <div class="text-xs font-medium text-teal-800">Penyedia AI resmi</div>
                <div class="text-base font-medium text-slate-900">Google Gemini / DeepL / OpenAI</div>
                <p class="text-xs text-slate-600 leading-relaxed font-normal">
                    Menerima payload teks yang sudah diproteksi token AST. Menagih biaya token grosir ($0.15/1M char) langsung ke akun developer Anda.
                </p>
            </div>
        </div>

        <div class="bg-rose-50/60 border border-rose-200/70 rounded-xl p-3.5 flex items-center gap-3 text-xs text-rose-900 font-normal">
            <span class="w-4 h-4 rounded-full bg-rose-500 text-white flex items-center justify-center text-[10px] shrink-0 font-mono font-medium">&times;</span>
            <span><strong>Dihilangkan sepenuhnya:</strong> Tidak ada server proxy perantara milik pihak ketiga, tidak ada markup komisi token 500%, dan tidak ada risiko situs mati jika perantara eksternal tumbang.</span>
        </div>
    </div>
</section>

{{-- 6 Deep-Dive Bento Technical Modules --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-16">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 lg:gap-8">
        {{-- Module 1 --}}
        <div class="arc-bento-card p-6 sm:p-7 space-y-3.5">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-lg font-medium text-slate-900">BYOK multi-provider dan enkripsi AES-256-GCM</h2>
                <span class="arc-badge">AES-256-GCM</span>
            </div>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                Hubungkan langsung akun AI resmi Anda: Google AI Studio Interactions API (gemini-2.5-flash, gemini-3-flash, gemini-4), DeepL API Free/Pro, OpenAI GPT-4o, Groq, atau server lokal LibreTranslate. Seluruh API key dienkripsi at rest menggunakan algoritma AES-256-GCM pada tabel <code class="font-mono-clean">wp_options</code> dan tidak pernah dibocorkan ke frontend JavaScript atau log publik.
            </p>
            <div class="pt-2 flex flex-wrap gap-1.5 text-[11px] font-mono-clean text-slate-600">
                <span class="bg-slate-100 px-2 py-0.5 rounded">Google Gemini</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">DeepL Free (:fx)</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">OpenAI GPT-4o</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">LibreTranslate</span>
            </div>
        </div>

        {{-- Module 2 --}}
        <div class="arc-bento-card p-6 sm:p-7 space-y-3.5">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-lg font-medium text-slate-900">Elementor v3 dan v4 atomic zero-style-breakage</h2>
                <span class="arc-badge arc-badge-ok">Non-destructive</span>
            </div>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                Plugin lain sering merusak tata letak Elementor karena menimpa struktur JSON internal (<code class="font-mono-clean">_elementor_data</code>) atau menghapus cache file CSS. MultiBasa menggunakan arsitektur non-destruktif: hanya menyimpan peta string terpisah (<code class="font-mono-clean">strings_map</code>) dan meng-overlay teks saat render melalui hook filter <code class="font-mono-clean">elementor/frontend/builder_content_data</code>. Desain, padding, flexbox, dan custom CSS tetap 100% utuh.
            </p>
            <div class="pt-2 flex flex-wrap gap-1.5 text-[11px] font-mono-clean text-slate-600">
                <span class="bg-slate-100 px-2 py-0.5 rounded">Elementor v3/v4</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">strings_map overlay</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">Zero CSS invalidate</span>
            </div>
        </div>

        {{-- Module 3 --}}
        <div class="arc-bento-card p-6 sm:p-7 space-y-3.5">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-lg font-medium text-slate-900">WooCommerce HPOS dan routing toko zero-404</h2>
                <span class="arc-badge">HPOS Compatible</span>
            </div>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                Dukungan native untuk High-Performance Order Storage (HPOS). Menerjemahkan judul produk, variasi atribut, kategori, dan deskripsi produk. MultiBasa secara cerdas meresolusi slug halaman Toko (/toko/ &rarr; /en/shop/) langsung ke query produk tanpa layar kosong, serta menangani endpoint akun dan checkout (/orders, /downloads, /order-received) tanpa galat 404.
            </p>
            <div class="pt-2 flex flex-wrap gap-1.5 text-[11px] font-mono-clean text-slate-600">
                <span class="bg-slate-100 px-2 py-0.5 rounded">HPOS compatible</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">Zero-404 endpoints</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">Product variations</span>
            </div>
        </div>

        {{-- Module 4 --}}
        <div class="arc-bento-card p-6 sm:p-7 space-y-3.5">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-lg font-medium text-slate-900">International SEO Google Search Central dan slug UTF-8</h2>
                <span class="arc-badge">Google SERP</span>
            </div>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                Mematuhi standar internasional BCP 47 (ja untuk Jepang, bukan jp; ar, ko, zh-Hans, id, en). Menghasilkan tag canonical self-referencing otomatis di halaman terjemahan, tag hreflang lengkap dengan fallback x-default, penyimpanan slug aksara asli UTF-8 bersih (/ar/مرحبًا-بالعالم/), dan penyedia sitemap XML per bahasa yang terdaftar otomatis di /wp-sitemap.xml.
            </p>
            <div class="pt-2 flex flex-wrap gap-1.5 text-[11px] font-mono-clean text-slate-600">
                <span class="bg-slate-100 px-2 py-0.5 rounded">BCP 47 language codes</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">Auto hreflang</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">Clean UTF-8 slugs</span>
            </div>
        </div>

        {{-- Module 5 --}}
        <div class="arc-bento-card p-6 sm:p-7 space-y-3.5">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-lg font-medium text-slate-900">Live source string extractor dan kompilasi PO/MO/L10n</h2>
                <span class="arc-badge arc-badge-ok">~0.1ms Memory Load</span>
            </div>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                Scanner tokenizer AST PHP murni (token_get_all) yang secara otomatis menemukan string gettext pada tema dan plugin aktif tanpa membutuhkan binary gettext di server hosting. Hasil terjemahan dikompilasi ganda ke file .mo standar dan format WordPress 6.5+ Performant Translations (.l10n.php) untuk performa eksekusi memori yang sangat cepat.
            </p>
            <div class="pt-2 flex flex-wrap gap-1.5 text-[11px] font-mono-clean text-slate-600">
                <span class="bg-slate-100 px-2 py-0.5 rounded">AST PHP tokenizer</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">.mo / .l10n.php</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">WP Core packs</span>
            </div>
        </div>

        {{-- Module 6 --}}
        <div class="arc-bento-card p-6 sm:p-7 space-y-3.5">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-lg font-medium text-slate-900">Kunci pengeditan manual (Human editorial lock)</h2>
                <span class="arc-badge">Editorial Lock</span>
            </div>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                Meskipun diterjemahkan otomatis oleh AI, Anda memegang kendali redaksional 100%. Melalui editor side-by-side di WP Admin SPA, Anda dapat menyunting terjemahan manual kapan saja. MultiBasa secara otomatis menandai kolom tersebut sebagai terkunci (locked) agar tidak pernah tertimpa saat proses batch AI berikutnya dijalankan.
            </p>
            <div class="pt-2 flex flex-wrap gap-1.5 text-[11px] font-mono-clean text-slate-600">
                <span class="bg-slate-100 px-2 py-0.5 rounded">Side-by-side editor</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">Editorial lock</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">Zero overwrite</span>
            </div>
        </div>
    </div>
</section>

{{-- AI Provider Comparison Matrix --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-20">
    <div class="arc-card p-6 sm:p-8 bg-white border-slate-200/90 shadow-2xs space-y-6">
        <div class="max-w-2xl">
            <h2 class="text-2xl font-medium tracking-tight text-slate-900">Matriks perbandingan model AI yang didukung</h2>
            <p class="text-sm text-slate-600 mt-1 font-normal">
                Pilih mesin AI yang sesuai dengan preferensi kecepatan, kualitas kontekstual, dan anggaran token Anda.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="arc-table">
                <thead>
                    <tr>
                        <th>Penyedia AI</th>
                        <th>Model yang didukung</th>
                        <th>Batas tier gratis</th>
                        <th>Biaya token grosir</th>
                        <th>Rekomendasi penggunaan</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="font-medium text-slate-900">Google Gemini</td>
                        <td class="font-mono-clean text-xs">gemini-2.5-flash, gemini-3-flash, gemini-4</td>
                        <td>Tersedia kuota gratis dari Google AI Studio</td>
                        <td class="tabular-nums">~$0.10 hingga $0.15 / 1 juta karakter</td>
                        <td>Situs konten masif, e-commerce ribuan produk, kecepatan tinggi</td>
                    </tr>
                    <tr>
                        <td class="font-medium text-slate-900">DeepL API</td>
                        <td class="font-mono-clean text-xs">DeepL Free (:fx) dan DeepL Pro</td>
                        <td>500.000 karakter per bulan gratis</td>
                        <td class="tabular-nums">~$25 / 1 juta karakter (DeepL Pro)</td>
                        <td>Terjemahan bahasa Eropa, teks hukum, dokumen korporat formal</td>
                    </tr>
                    <tr>
                        <td class="font-medium text-slate-900">OpenAI / OpenRouter</td>
                        <td class="font-mono-clean text-xs">gpt-4o, gpt-4o-mini, model OpenRouter</td>
                        <td>Tergantung akun pengembang Anda</td>
                        <td class="tabular-nums">~$0.15 hingga $0.60 / 1 juta karakter</td>
                        <td>Kombinasi fleksibel dan model open-weights via Groq/OpenRouter</td>
                    </tr>
                    <tr>
                        <td class="font-medium text-slate-900">LibreTranslate</td>
                        <td class="font-mono-clean text-xs">Self-hosted offline instance</td>
                        <td>100% gratis tanpa batas kuota</td>
                        <td class="tabular-nums">$0.00 (berjalan di server lokal Anda)</td>
                        <td>Instalasi intranet perbankan, data sensitif, privasi penuh</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

{{-- Next Step CTA --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-20">
    <div class="arc-card p-8 sm:p-10 bg-white border-slate-200/90 shadow-2xs flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
        <div>
            <h3 class="text-xl font-medium text-slate-900">Siap mencoba di website Anda?</h3>
            <p class="text-xs sm:text-sm text-slate-600 mt-1 font-normal">Unduh edisi gratis sekarang atau bandingkan paket lisensi Pro.</p>
        </div>
        <div class="flex items-center gap-3 shrink-0">
            <a href="{{ route('download.free') }}" class="arc-btn-primary !text-xs">Download gratis (.zip)</a>
            <a href="{{ route('pricing') }}" class="arc-btn-secondary !text-xs">Lihat paket harga</a>
        </div>
    </div>
</section>
@endsection

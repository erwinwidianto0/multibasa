@extends('layouts.app')

@section('title', 'MultiBasa: Plugin Terjemahan AI WordPress BYOK Tanpa Biaya Per Kata')

@section('content')
{{-- Hero Section (@uiarc/hero-section Lumen Architecture) --}}
<section class="arc-hero">
    {{-- Ambient Drifting Mesh --}}
    <div class="arc-hero-mesh" aria-hidden="true"></div>

    {{-- Hero Copy with Staggered Entrance Animations --}}
    <div class="arc-hero-copy">
        {{-- Release Announcement Pill --}}
        <div class="arc-hero-rise arc-hero-delay-1">
            <a href="{{ route('features') }}" class="arc-hero-announcement group">
                <span>MultiBasa v{{ $latestRelease?->version ?? '1.0' }}<span class="hidden sm:inline"> rilis stabil</span></span>
                <span class="text-slate-300" aria-hidden="true">&middot;</span>
                <span class="font-medium text-teal-800"><span class="sm:hidden">Lihat fitur baru</span><span class="hidden sm:inline">Jelajahi kapabilitas baru</span></span>
                <svg class="w-3.5 h-3.5 arc-hero-arrow text-slate-400 group-hover:text-teal-800" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                </svg>
            </a>
        </div>

        {{-- Main Headline --}}
        <h1 class="arc-hero-title arc-hero-rise arc-hero-delay-2">
            Terjemahkan WordPress dan WooCommerce dengan AI tanpa bayar per kata
        </h1>

        {{-- Subtitle Description --}}
        <p class="arc-hero-description arc-hero-rise arc-hero-delay-3">
            Hubungkan langsung API key Google Gemini, DeepL, atau OpenAI milik Anda sendiri. Seluruh hasil terjemahan tersimpan permanen di database lokal Anda dengan biaya token grosir.
        </p>

        {{-- Action Buttons --}}
        <div class="arc-hero-actions arc-hero-rise arc-hero-delay-4">
            <a href="{{ route('download.free') }}" class="arc-hero-action primary group">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                <span>Download plugin gratis (.zip){{ $latestRelease ? ' · v'.$latestRelease->version : '' }}</span>
                <svg class="w-4 h-4 arc-hero-arrow text-teal-200 group-hover:text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                </svg>
            </a>
            <a href="{{ route('pricing') }}" class="arc-hero-action secondary group">
                <span>Lihat paket lisensi Pro</span>
                <svg class="w-4 h-4 arc-hero-arrow text-slate-400 group-hover:text-slate-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                </svg>
            </a>
        </div>

        {{-- Meta Checklist --}}
        <ul class="arc-hero-meta arc-hero-rise arc-hero-delay-5">
            <li class="inline-flex items-center gap-1.5">
                <span class="text-teal-700 font-medium">&#10003;</span>
                <span>1 berkas plugin (Free &amp; Pro)</span>
            </li>
            <li class="inline-flex items-center gap-1.5">
                <span class="text-teal-700 font-medium">&#10003;</span>
                <span>WordPress 6.4–6.8+ dan PHP 8.0–8.4+</span>
            </li>
            <li class="inline-flex items-center gap-1.5">
                <span class="text-teal-700 font-medium">&#10003;</span>
                <span>WooCommerce HPOS dan Elementor v4 ready</span>
            </li>
        </ul>
    </div>

    {{-- 3D Perspective Tilt Stage & Glow (HeroLumen Architecture) --}}
    <div class="arc-hero-stage">
        <div class="arc-hero-glow" aria-hidden="true"></div>
        <div class="arc-hero-perspective">
            <div class="arc-hero-tilt">
                <div class="arc-studio-window" id="mlbs-studio-root">
            {{-- Window Header Bar --}}
            <div class="bg-slate-100/90 border-b border-slate-200/80 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-full bg-rose-400/80 border border-rose-500/30 inline-block"></span>
                        <span class="w-3 h-3 rounded-full bg-amber-400/80 border border-amber-500/30 inline-block"></span>
                        <span class="w-3 h-3 rounded-full bg-emerald-400/80 border border-emerald-500/30 inline-block"></span>
                    </div>
                    <div class="hidden sm:flex items-center gap-1.5 bg-white border border-slate-200/90 px-3 py-1 rounded-md text-xs font-mono-clean text-slate-600 shadow-2xs">
                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        <span id="studio-url">https://kopinusantara.id/produk/kopi-gayo/</span>
                    </div>
                </div>

                {{-- Studio Mode Tabs --}}
                <div class="arc-segmented-control" role="tablist" aria-label="Mode studio">
                    <button type="button" data-studio-mode="preview" class="arc-segmented-control-item active" role="tab" aria-selected="true">
                        Toko live
                    </button>
                    <button type="button" data-studio-mode="tokenizer" class="arc-segmented-control-item" role="tab" aria-selected="false">
                        AST tokenizer
                    </button>
                    <button type="button" data-studio-mode="queue" class="arc-segmented-control-item" role="tab" aria-selected="false">
                        WP queue
                    </button>
                </div>
            </div>

            {{-- Mode 1: Live Storefront Preview --}}
            <div id="studio-pane-preview" class="p-6 lg:p-8 space-y-6">
                {{-- Language Selector Pills --}}
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-4">
                    <div class="text-xs text-slate-500 font-normal">
                        Pratinjau render halaman toko e-commerce sekunder secara instan:
                    </div>
                    <div class="flex items-center gap-1.5" role="tablist" aria-label="Pilih bahasa toko">
                        <button type="button" data-demo-lang="id" class="px-3 py-1 rounded-md text-xs font-medium transition-colors bg-teal-800 text-white shadow-2xs">ID (Asli)</button>
                        <button type="button" data-demo-lang="en" class="px-3 py-1 rounded-md text-xs font-normal text-slate-600 hover:text-slate-900 bg-slate-100">EN (Inggris)</button>
                        <button type="button" data-demo-lang="ja" class="px-3 py-1 rounded-md text-xs font-normal text-slate-600 hover:text-slate-900 bg-slate-100">JA (Jepang)</button>
                        <button type="button" data-demo-lang="ar" class="px-3 py-1 rounded-md text-xs font-normal text-slate-600 hover:text-slate-900 bg-slate-100">AR (Arab RTL)</button>
                    </div>
                </div>

                {{-- Product Showcase Card --}}
                <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start" id="demo-card-box">
                    <div class="md:col-span-8 space-y-4">
                        <div>
                            <div class="text-xs font-medium text-teal-800" id="demo-cat">Kopi Arabika · WooCommerce HPOS</div>
                            <h2 class="text-lg sm:text-xl font-medium text-slate-900 mt-1" id="demo-title">Biji Kopi Arabika Gayo Aceh (Sangrai Medium)</h2>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal" id="demo-desc">
                            Dipetik dari dataran tinggi Gayo 1.500 mdpl dengan aroma cokelat hitam, rempah hangat, dan rasa bersih. Cocok untuk V60 maupun espresso.
                        </p>
                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            <span class="inline-flex items-center px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-medium shadow-2xs" id="demo-cta">
                                Tambah ke keranjang
                            </span>
                            <span class="font-mono-clean text-xs text-slate-500 bg-slate-50 border border-slate-200/80 px-2.5 py-1 rounded" id="demo-hreflang">
                                hreflang="id-ID"
                            </span>
                        </div>
                    </div>
                    <div class="md:col-span-4 bg-slate-50/70 border border-slate-200/70 rounded-xl p-4 space-y-3">
                        <div class="text-xs font-medium text-slate-500">Harga lokal</div>
                        <div class="text-2xl font-medium text-slate-900 tabular-nums" id="demo-price">
                            Rp 145.000
                        </div>
                        <div class="border-t border-slate-200/70 pt-2.5 space-y-1">
                            <div class="text-[11px] font-medium text-slate-500">Google Search SERP</div>
                            <div class="text-xs font-medium text-teal-900 truncate" id="demo-seo-title">Jual Kopi Arabika Gayo Aceh Asli: Kopi Nusantara</div>
                            <div class="text-[11px] text-slate-500 line-clamp-2 leading-relaxed" id="demo-seo-desc">Pesan biji kopi Arabika Gayo sangrai segar langsung dari petani Aceh. Pengiriman cepat ke seluruh Indonesia.</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Mode 2: AST Tokenizer Live View --}}
            <div id="studio-pane-tokenizer" class="p-6 lg:p-8 space-y-4 hidden">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="text-xs font-medium text-slate-900">Perisai Token AST: Bagaimana MultiBasa Menjaga Layout Gutenberg &amp; Elementor</div>
                    <span class="arc-badge arc-badge-ok">AST Protected</span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <div class="text-[11px] font-mono-clean text-slate-500">Konten asli (HTML dan tokens)</div>
                        <pre class="p-3.5 rounded-lg bg-slate-900 text-slate-100 font-mono-clean text-xs overflow-x-auto leading-relaxed">&lt;h2 class="wp-block-heading"&gt;
  Selamat datang di &lt;strong&gt;%s&lt;/strong&gt;!
&lt;/h2&gt;
&lt;p&gt;Hemat hingga &lt;span class="badge"&gt;%1$d%%&lt;/span&gt;&lt;/p&gt;</pre>
                    </div>
                    <div class="space-y-1.5">
                        <div class="text-[11px] font-mono-clean text-teal-800 font-medium">Hasil terjemahan (tag dan token 100% utuh)</div>
                        <pre class="p-3.5 rounded-lg bg-slate-900 text-teal-300 font-mono-clean text-xs overflow-x-auto leading-relaxed">&lt;h2 class="wp-block-heading"&gt;
  Welcome to &lt;strong&gt;%s&lt;/strong&gt;!
&lt;/h2&gt;
&lt;p&gt;Save up to &lt;span class="badge"&gt;%1$d%%&lt;/span&gt;&lt;/p&gt;</pre>
                    </div>
                </div>
                <p class="text-xs text-slate-600 font-normal leading-relaxed">
                    AST Tokenizer memisahkan teks murni dari tag HTML, atribut CSS, shortcode, dan placeholder format string (<code class="font-mono-clean">%s</code>, <code class="font-mono-clean">%1$d</code>). Mesin AI hanya menerjemahkan teks, sehingga struktur halaman tidak pernah rusak.
                </p>
            </div>

            {{-- Mode 3: WP Admin Queue View --}}
            <div id="studio-pane-queue" class="p-6 lg:p-8 space-y-4 hidden">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="text-xs font-medium text-slate-900">Simulasi Antrean AI Latar Belakang (WP-Cron / Action Scheduler)</div>
                    <span class="inline-flex items-center gap-1.5 text-xs text-emerald-800 font-medium">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span>Berjalan di latar belakang</span>
                    </span>
                </div>
                <div class="space-y-3">
                    <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-4 space-y-2">
                        <div class="flex items-center justify-between text-xs font-medium text-slate-700">
                            <span>Menerjemahkan 128 Postingan dan Produk ke Bahasa Jepang (JA)</span>
                            <span class="font-mono-clean text-teal-800">125 / 128 selesai (98%)</span>
                        </div>
                        <div class="w-full bg-slate-200 h-2 rounded-full overflow-hidden">
                            <div class="bg-teal-700 arc-queue-progress h-2 rounded-full transition-all duration-500" style="width: 98%;"></div>
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-slate-500 font-mono-clean">
                            <span>Kecepatan: ~0.12s per record</span>
                            <span>Provider: Google Gemini 2.5 Flash</span>
                        </div>
                    </div>
                </div>
            </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Band 2: Ecosystem Logo Marquee (@uiarc/logo-marquee) --}}
<section class="bg-[var(--background)] pt-4 pb-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="arc-logo-marquee-card">
            <div class="arc-marquee-intro">
                <div>
                    <h2>
                        Dirancang untuk ekosistem WordPress dan model kecerdasan buatan modern
                    </h2>
                </div>
                <p>
                    Kompatibel langsung dengan WordPress Core, WooCommerce HPOS, page builder terkemuka, serta provider AI resmi tanpa server perantara.
                </p>
            </div>

            <div class="arc-marquee" role="region" aria-label="Ekosistem WordPress dan model AI">
                <div class="arc-marquee-track" id="marqueeTrack">
                    @php
                        $brands = [
                            ['name' => 'WordPress 6.4–6.8+', 'icon' => 'wordpress.svg', 'color' => '#21759B'],
                            ['name' => 'WooCommerce HPOS', 'icon' => 'woocommerce.svg', 'color' => '#96588A'],
                            ['name' => 'Elementor v3 & v4', 'icon' => 'elementor.svg', 'color' => '#92003B'],
                            ['name' => 'Google Gemini AI', 'icon' => 'gemini.svg', 'color' => '#1A73E8'],
                            ['name' => 'DeepL API', 'icon' => 'deepl.svg', 'color' => '#0F2B46'],
                            ['name' => 'OpenAI GPT-4o', 'icon' => 'openai.svg', 'color' => '#10A37F'],
                            ['name' => 'Yoast SEO', 'icon' => 'yoast.svg', 'color' => '#A4286A'],
                            ['name' => 'Rank Math SEO', 'icon' => 'rankmath.svg', 'color' => '#636EB9'],
                            ['name' => 'PHP 8.0–8.4+', 'icon' => 'php.svg', 'color' => '#777BB4'],
                        ];
                    @endphp
                    <ul class="arc-marquee-brand-list">
                        @foreach($brands as $b)
                            <li class="arc-marquee-brand">
                                <span class="arc-marquee-mark" style="color: {{ $b['color'] }}">
                                    <img src="{{ asset('images/logos/' . $b['icon']) }}" alt="{{ $b['name'] }}" width="24" height="24" loading="lazy" draggable="false">
                                </span>
                                <span class="arc-marquee-name">{{ $b['name'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <ul class="arc-marquee-brand-list" aria-hidden="true">
                        @foreach($brands as $b)
                            <li class="arc-marquee-brand">
                                <span class="arc-marquee-mark" style="color: {{ $b['color'] }}">
                                    <img src="{{ asset('images/logos/' . $b['icon']) }}" alt="" width="24" height="24" loading="lazy" draggable="false">
                                </span>
                                <span class="arc-marquee-name">{{ $b['name'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <div class="arc-marquee-footer">
                <button type="button" class="arc-btn-ghost !text-xs !py-1 !px-2.5 !gap-1.5" id="marqueePauseBtn" aria-label="Jeda animasi logo">
                    <svg class="w-3.5 h-3.5 pause-icon text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <rect x="6" y="4" width="4" height="16" rx="1" />
                        <rect x="14" y="4" width="4" height="16" rx="1" />
                    </svg>
                    <svg class="w-3.5 h-3.5 play-icon hidden text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <polygon points="5 3 19 12 5 21 5 3" />
                    </svg>
                    <span id="marqueePauseText" class="text-slate-500 font-medium text-xs">Jeda</span>
                </button>
            </div>
        </div>
    </div>
</section>

{{-- Band 3: Real plugin capabilities (@uiarc/carousel + @uiarc/card) --}}
<section class="bg-[var(--background)] border-y border-[var(--border)] py-20 lg:py-28" id="kapabilitas">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 space-y-12">
        <div class="arc-section-head">
            <h2 class="arc-section-title">Semua yang Anda butuhkan untuk website WordPress multibahasa</h2>
            <p class="arc-hero-description">Dari artikel, halaman Elementor, katalog toko WooCommerce, hingga SEO Google internasional. Semua diterjemahkan otomatis dengan hasil alami dan desain tetap rapi.</p>
            <a href="{{ route('features') }}" class="arc-section-link">
                <span>Lihat seluruh fitur</span>
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                </svg>
            </a>
        </div>

        @php
            $pluginFeatureCards = [
                [
                    'img' => asset('images/plugin-screens/live-editor.png'),
                    'title' => 'Edit visual langsung di halaman website',
                    'desc' => 'Arahkan kursor dan klik judul, menu, blok Elementor, atau deskripsi produk di pratinjau Desktop, Tablet, dan Mobile untuk menyunting terjemahan secara instan.',
                    'meta' => 'MultiBasa Live',
                    'status' => 'Desktop · Tablet · Mobile',
                    'icon' => 'eye',
                    'points' => [
                        'Mendeteksi otomatis seluruh teks, menu, header, footer, hingga alt gambar pada halaman yang dibuka.',
                        'Pratinjau responsif Desktop, Tablet, dan Mobile langsung di dalam layar editor visual.',
                        'Tombol Auto translate 1-klik atau edit manual per elemen yang otomatis terkunci khusus halaman tersebut.',
                        'Bisa berpindah cepat antara Mode edit visual dan Mode navigasi untuk menjelajahi halaman lain.',
                    ],
                ],
                [
                    'img' => asset('images/plugin-screens/bulk-translate.png'),
                    'title' => 'Terjemahan massal & editor berdampingan',
                    'desc' => 'Kelola terjemahan artikel, produk WooCommerce, blok Elementor, slug URL, metadata SEO, hingga menu dan media dari satu ruang kerja terpadu.',
                    'meta' => 'Terjemahan Massal',
                    'status' => 'Post · Produk · Menu · SEO',
                    'icon' => 'layers',
                    'points' => [
                        'Satu ruang kerja untuk Konten & Produk, Slug URL, SEO & Meta, Menu & Media, hingga Kategori & Situs.',
                        'Tombol Terjemahkan semua bahasa sekaligus di latar belakang tanpa membuat browser macet.',
                        'Mendeteksi blok Elementor secara otomatis dan mendukung tombol Edit berdampingan untuk revisi manual.',
                        'Setiap editan manual otomatis dikunci sehingga tidak akan pernah tertimpa saat AI dijalankan ulang.',
                    ],
                ],
                [
                    'img' => asset('images/plugin-screens/languages-seo.png'),
                    'title' => 'Banyak bahasa, URL ramah SEO & dukungan RTL',
                    'desc' => 'Aktifkan berbagai bahasa internasional maupun daerah, lengkap dengan URL bersih per bahasa, tata letak RTL otomatis, dan slug aksara UTF-8.',
                    'meta' => 'Bahasa & Routing URL',
                    'status' => '/id/ · /ja/ · /ko/ · /ar/ RTL',
                    'icon' => 'globe',
                    'points' => [
                        'Mendukung bahasa populer dunia (Inggris, Jepang, Korea, Mandarin, Arab, Spanyol) hingga Basa Jawa & Sunda.',
                        'Bahasa Arab otomatis mengaktifkan tata letak kanan-ke-kiri (RTL) agar nyaman dibaca.',
                        'Pilihan URL Subdirectory (/en/produk/) yang ramah SEO dan kompatibel penuh dengan LiteSpeed & WP Rocket.',
                        'Terjemahan slug URL otomatis ke aksara asli (Arab, Korea, Jepang) serta terhubung dengan Yoast & Rank Math.',
                    ],
                ],
                [
                    'img' => asset('images/plugin-screens/gettext-theme.png'),
                    'title' => 'Terjemahkan tombol bawaan tema, plugin & sistem',
                    'desc' => 'Ubah teks bawaan WordPress, tombol keranjang WooCommerce, hingga label tema dan plugin langsung dari WP Admin—aman dan tidak hilang saat update.',
                    'meta' => 'Tema & Plugin',
                    'status' => 'WP Core · WooCommerce · Elementor',
                    'icon' => 'languages',
                    'points' => [
                        'Pasang paket bahasa resmi WordPress Core cukup dengan 1 klik langsung dari dashboard.',
                        'Pindai otomatis seluruh string teks pada tema dan plugin aktif tanpa perlu mengunggah file manual.',
                        'Terjemahkan otomatis teks yang masih kosong menggunakan AI lalu simpan & kompilasi langsung.',
                        'Seluruh hasil terjemahan disimpan di folder terpisah agar tidak pernah tertimpa saat tema/plugin diperbarui.',
                    ],
                ],
                [
                    'img' => asset('images/plugin-screens/providers-ai.png'),
                    'title' => 'Bebas pilih AI sendiri & atur gaya bahasa bisnis',
                    'desc' => 'Hubungkan API key Google Gemini, DeepL, OpenAI, atau LibreTranslate milik Anda sendiri dengan enkripsi aman, lalu sesuaikan gaya bahasa merek Anda.',
                    'meta' => 'Provider AI (BYOK)',
                    'status' => 'Gemini · DeepL · OpenAI · Groq',
                    'icon' => 'key',
                    'points' => [
                        'Bebas berpindah antara Google Gemini, DeepL, OpenAI (termasuk OpenRouter/Groq), atau LibreTranslate mandiri.',
                        'Kunci API dienkripsi aman langsung di database WordPress Anda dan hanya dikirim ke provider AI pilihan.',
                        'Pilihan Gaya Bahasa (Brand Voice) serta kolom Instruksi Khusus agar hasil terjemahan sesuai karakter bisnis.',
                        'Dilengkapi tombol Tes koneksi instan untuk memastikan API key aktif sebelum menerjemahkan.',
                    ],
                ],
                [
                    'img' => asset('images/plugin-screens/switcher.png'),
                    'title' => 'Tombol ganti bahasa ringan dengan pratinjau langsung',
                    'desc' => 'Sesuaikan tampilan tombol ganti bahasa (Dropdown, Horizontal, atau Mengambang) dengan pratinjau langsung Tema Terang/Gelap dan bendera lokal.',
                    'meta' => 'Switcher & Sistem',
                    'status' => '< 5 KB · SVG lokal · Glosarium',
                    'icon' => 'sliders',
                    'points' => [
                        'Sangat ringan (di bawah 5 KB tanpa jQuery) dengan bendera SVG lokal yang dimuat langsung dari server Anda.',
                        'Pratinjau langsung 1:1 dalam mode Tema Terang maupun Tema Gelap sebelum dipasang ke halaman.',
                        'Bisa dipasang di mana saja: Menu WordPress, blok Gutenberg, widget Elementor, shortcode, atau tombol mengambang.',
                        'Dilengkapi menu Glosarium khusus untuk mengunci nama merek agar tidak pernah diterjemahkan AI.',
                    ],
                ],
            ];
        @endphp

        <section class="arc-carousel arc-reveal-stage" data-arc-carousel data-interval="6000" data-start="1" aria-roledescription="carousel" aria-label="Kapabilitas plugin MultiBasa" style="--carousel-interval: 6000ms">
            <div class="arc-carousel-viewport" data-carousel-viewport tabindex="0" aria-label="Slide fitur, gunakan tombol panah kiri dan kanan">
                <div class="arc-carousel-track" data-carousel-track>
                    @foreach($pluginFeatureCards as $index => $card)
                        <div
                            class="arc-carousel-slide"
                            id="arc-slide-{{ $index }}"
                            role="tabpanel"
                            aria-roledescription="slide"
                            aria-label="{{ $index + 1 }} dari {{ count($pluginFeatureCards) }}"
                            data-active="{{ $index === 1 ? 'true' : 'false' }}"
                            @if($index !== 1) inert @endif
                        >
                            <article
                                class="arc-ui-card"
                                data-arc-quicklook-card
                                data-ql-img="{{ $card['img'] }}"
                                data-ql-title="{{ $card['title'] }}"
                                data-ql-desc="{{ $card['desc'] }}"
                                data-ql-meta="{{ $card['meta'] }}"
                                data-ql-status="{{ $card['status'] }}"
                                data-ql-points='@json($card["points"])'
                            >
                                <div class="arc-ui-card-media">
                                    <div class="arc-ui-card-zoom">
                                        <img src="{{ $card['img'] }}" alt="Tampilan asli plugin MultiBasa: {{ $card['title'] }}" loading="lazy" width="1262" height="789" draggable="false">
                                    </div>
                                </div>

                                <div class="arc-ui-card-content">
                                    <h3 class="arc-ui-card-title">
                                        <button type="button" class="arc-ui-card-trigger" aria-haspopup="dialog">{{ $card['title'] }}</button>
                                    </h3>
                                    <p class="arc-ui-card-desc">{{ $card['desc'] }}</p>

                                    <div class="arc-ui-card-footer">
                                        <div class="arc-ui-card-byline">
                                            <span class="arc-ui-card-avatar" aria-hidden="true">
                                                @if($card['icon'] === 'eye')
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                                @elseif($card['icon'] === 'layers')
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
                                                @elseif($card['icon'] === 'globe')
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M3.6 9h16.8M3.6 15h16.8M12 3a13.5 13.5 0 010 18M12 3a13.5 13.5 0 000 18"/></svg>
                                                @elseif($card['icon'] === 'languages')
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8l6 6M4 14l6-6 2-3M2 5h12M7 2h1M22 22l-5-10-5 10M14 18h6"/></svg>
                                                @elseif($card['icon'] === 'key')
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z"/></svg>
                                                @else
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75"/></svg>
                                                @endif
                                            </span>
                                            <div class="arc-ui-card-byline-text">
                                                <span class="arc-ui-card-meta">{{ $card['meta'] }}</span>
                                                <span class="arc-ui-card-status">{{ $card['status'] }}</span>
                                            </div>
                                        </div>
                                        <div class="arc-ui-card-action">
                                            <span class="arc-btn-secondary !text-xs !py-1 !px-2.5 pointer-events-none" aria-hidden="true">Pratinjau</span>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="arc-carousel-controls">
                <button type="button" class="arc-carousel-control" data-carousel-play aria-label="Jeda rotasi otomatis">
                    <svg class="w-3.5 h-3.5 arc-icon-pause" fill="currentColor" viewBox="0 0 24 24"><path d="M6 4h4v16H6V4zm8 0h4v16h-4V4z"/></svg>
                    <svg class="w-3.5 h-3.5 arc-icon-play hidden" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                </button>

                <div class="arc-carousel-tabs" role="tablist" aria-label="Pilih slide">
                    @foreach($pluginFeatureCards as $index => $card)
                        <button
                            type="button"
                            role="tab"
                            class="arc-carousel-tab"
                            data-carousel-tab="{{ $index }}"
                            aria-controls="arc-slide-{{ $index }}"
                            aria-selected="{{ $index === 1 ? 'true' : 'false' }}"
                            tabindex="{{ $index === 1 ? '0' : '-1' }}"
                            aria-label="{{ $card['title'] }}"
                        >
                            <span class="arc-carousel-dot"><span class="arc-carousel-dot-drain"></span></span>
                        </button>
                    @endforeach
                </div>

                <div class="arc-carousel-arrows">
                    <button type="button" class="arc-carousel-control" data-carousel-prev aria-label="Slide sebelumnya">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
                    </button>
                    <button type="button" class="arc-carousel-control" data-carousel-next aria-label="Slide berikutnya">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                    </button>
                </div>
            </div>

            <div class="arc-carousel-sr" aria-live="polite" data-carousel-live></div>
        </section>
    </div>
</section>

{{-- @uiarc/card Quick Look Modal Dialog --}}
<div id="arcCardQuickLook" class="arc-ui-card-modal" hidden>
    <div class="arc-ui-card-overlay" data-quicklook-overlay></div>
    <div class="arc-ui-card-panel" role="dialog" aria-modal="true" aria-labelledby="arcQuickLookTitle" aria-describedby="arcQuickLookDesc" tabindex="-1" data-quicklook-panel>
        <div class="arc-ui-card-panel-media">
            <img id="arcQuickLookImg" src="" alt="">
            <button type="button" class="arc-ui-card-close" data-quicklook-close aria-label="Tutup pratinjau">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div class="arc-ui-card-panel-body">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                <span id="arcQuickLookMeta" class="arc-badge arc-badge-ok"></span>
                <span id="arcQuickLookStatus" class="text-xs text-slate-500 font-normal"></span>
            </div>
            <h2 id="arcQuickLookTitle" class="text-xl font-medium text-slate-900 tracking-tight"></h2>
            <p id="arcQuickLookDesc" class="text-sm text-slate-600 mt-2 leading-relaxed font-normal"></p>
            <div class="arc-ui-card-details">
                <div class="text-xs font-medium text-slate-900 mb-3">Yang bisa Anda lakukan di layar ini:</div>
                <ul id="arcQuickLookList" class="space-y-2.5"></ul>
            </div>
        </div>
    </div>
</div>

{{-- Band 4: Problem vs Solution (Side-by-Side Paradigm) --}}
<section class="bg-[var(--background)] py-20 lg:py-24">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="max-w-2xl mb-10">
            <h2 class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900">Perbedaan mendasar: jebakan biaya SaaS vs MultiBasa</h2>
            <p class="text-sm text-slate-600 mt-2.5 font-normal leading-relaxed">
                Plugin multibahasa konvensional menagih biaya berulang untuk kata-kata yang jarang berubah. MultiBasa mengembalikan kendali penuh ke tangan Anda.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="arc-pillar-card p-6 sm:p-7 space-y-4">
                <div class="flex items-center gap-2.5">
                    <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                    <h3 class="text-base font-medium text-slate-900">Plugin terjemahan SaaS konvensional</h3>
                </div>
                <ul class="space-y-3 text-xs sm:text-sm text-slate-600 font-normal">
                    <li class="flex items-start gap-2.5">
                        <span class="text-rose-600 font-mono text-sm leading-none mt-0.5">&times;</span>
                        <span>Biaya bulanan membengkak seiring bertambahnya postingan dan produk baru.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="text-rose-600 font-mono text-sm leading-none mt-0.5">&times;</span>
                        <span>Data terjemahan disandera di server proxy eksternal yang bisa mengalami gangguan.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="text-rose-600 font-mono text-sm leading-none mt-0.5">&times;</span>
                        <span>Injeksi JavaScript berat di frontend yang merusak skor Google Core Web Vitals.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="text-rose-600 font-mono text-sm leading-none mt-0.5">&times;</span>
                        <span>Jika Anda berhenti berlangganan, seluruh terjemahan di website langsung hilang.</span>
                    </li>
                </ul>
            </div>

            <div class="arc-pillar-card p-6 sm:p-7 border-teal-200/80 space-y-4">
                <div class="flex items-center gap-2.5">
                    <span class="w-2 h-2 rounded-full bg-teal-600"></span>
                    <h3 class="text-base font-medium text-slate-900">Pendekatan mandiri MultiBasa (BYOK)</h3>
                </div>
                <ul class="space-y-3 text-xs sm:text-sm text-slate-700 font-normal">
                    <li class="flex items-start gap-2.5">
                        <span class="text-teal-700 font-mono text-sm leading-none mt-0.5">&#10003;</span>
                        <span>Hanya bayar biaya token grosir ke AI ($0 hingga $0.15 per 1 juta karakter).</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="text-teal-700 font-mono text-sm leading-none mt-0.5">&#10003;</span>
                        <span>Data 100% tersimpan aman di tabel database MySQL server hosting Anda sendiri.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="text-teal-700 font-mono text-sm leading-none mt-0.5">&#10003;</span>
                        <span>Rendering native PHP murni di sisi server tanpa beban script JavaScript eksternal.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="text-teal-700 font-mono text-sm leading-none mt-0.5">&#10003;</span>
                        <span>Terjemahan yang sudah dibuat tetap aktif selamanya tanpa ketergantungan langganan.</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</section>

{{-- Band 5: Plan Snapshot with Direct Links --}}
<section class="bg-white border-y border-[var(--border)] py-20 lg:py-24">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
            <div class="max-w-xl">
                <h2 class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900">Pilihan paket lisensi transparan</h2>
                <p class="text-sm text-slate-600 mt-2.5 font-normal leading-relaxed">
                    Lisensi tahunan fleksibel atau paket Agency Lifetime sekali bayar seumur hidup tanpa perpanjangan.
                </p>
            </div>
            <a href="{{ route('pricing') }}" class="arc-btn-secondary !text-xs whitespace-nowrap">
                Bandingkan seluruh fitur &rarr;
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8 items-stretch">
            @foreach($plans as $plan)
                <div class="{{ $plan->isLifetime() ? 'arc-card-premium' : 'arc-card' }} p-6 sm:p-7 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-lg font-medium text-slate-900">{{ $plan->name }}</h3>
                            @if($plan->is_featured)
                                <span class="arc-badge arc-badge-accent">Paling populer</span>
                            @elseif($plan->isLifetime())
                                <span class="arc-badge arc-badge-ok">Unlimited · Lifetime</span>
                            @endif
                        </div>
                        <p class="text-xs sm:text-sm text-slate-600 mt-1.5 font-normal">{{ $plan->tagline }}</p>

                        <div class="mt-5 pb-5 border-b border-slate-200/80">
                            <div class="text-3xl sm:text-4xl font-medium tracking-tight text-slate-900 tabular-nums">
                                {{ $plan->formattedPriceIdr() }}
                            </div>
                            <div class="text-xs text-slate-500 mt-1.5 font-normal">
                                @if($plan->isLifetime())
                                    sekali bayar (Lifetime) · Domain tanpa batas
                                @else
                                    per tahun · {{ $plan->isUnlimited() ? 'Domain tanpa batas' : $plan->max_activations.' domain aktif' }}
                                @endif
                            </div>
                        </div>

                        <ul class="mt-4 space-y-2 text-xs sm:text-sm text-slate-700 font-normal">
                            <li>&#10003; Bahasa target tanpa batas</li>
                            <li>&#10003; Integrasi WooCommerce HPOS dan Elementor</li>
                            <li>&#10003; Pembaruan otomatis 1-klik di WP Admin</li>
                            @if($plan->isLifetime())
                                <li class="font-medium text-teal-800">&#10003; Sekali bayar seumur hidup (tanpa biaya tahunan)</li>
                                <li class="font-medium text-teal-800">&#10003; Agency White-Label di dashboard klien</li>
                            @endif
                        </ul>
                    </div>

                    <div class="mt-6 pt-2">
                        <a href="{{ route('checkout.show', ['plan' => $plan->slug]) }}"
                           class="{{ $plan->is_featured || $plan->isLifetime() ? 'arc-btn-primary' : 'arc-btn-secondary' }} w-full !text-xs sm:!text-sm">
                            Pilih paket {{ $plan->name }}
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Band 6: Bottom Call to Action --}}
<section class="bg-[var(--background)] py-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="arc-card p-8 sm:p-10 bg-white flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
            <div class="space-y-2 max-w-xl">
                <h2 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900">
                    Mulai terjemahkan website WordPress Anda sekarang
                </h2>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                    Download edisi gratis langsung dalam 1 file .zip, atau aktifkan lisensi Pro untuk membuka kuota bahasa tanpa batas dan pembaruan otomatis.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <a href="{{ route('download.free') }}" class="arc-btn-primary !text-xs">
                    Download gratis (.zip)
                </a>
                <a href="{{ route('docs') }}" class="arc-btn-secondary !text-xs">
                    Baca panduan 3 menit
                </a>
            </div>
        </div>
    </div>
</section>

{{-- Interactive Studio JavaScript --}}
<script>
(function () {
    // Mode Switcher (Toko Live / AST Tokenizer / WP Queue)
    const studioRoot = document.getElementById('mlbs-studio-root');
    if (studioRoot) {
        const modeButtons = studioRoot.querySelectorAll('[data-studio-mode]');
        const panePreview = document.getElementById('studio-pane-preview');
        const paneTokenizer = document.getElementById('studio-pane-tokenizer');
        const paneQueue = document.getElementById('studio-pane-queue');
        const studioUrl = document.getElementById('studio-url');

        modeButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const mode = btn.getAttribute('data-studio-mode');
                modeButtons.forEach(b => {
                    const active = b === btn;
                    b.className = active ? 'arc-segmented-control-item active' : 'arc-segmented-control-item';
                    b.setAttribute('aria-selected', active ? 'true' : 'false');
                });

                if (panePreview) panePreview.classList.toggle('hidden', mode !== 'preview');
                if (paneTokenizer) paneTokenizer.classList.toggle('hidden', mode !== 'tokenizer');
                if (paneQueue) paneQueue.classList.toggle('hidden', mode !== 'queue');

                if (studioUrl) {
                    if (mode === 'preview') studioUrl.textContent = 'https://kopinusantara.id/produk/kopi-gayo/';
                    if (mode === 'tokenizer') studioUrl.textContent = 'https://kopinusantara.id/wp-admin/post.php?post=42&action=edit';
                    if (mode === 'queue') studioUrl.textContent = 'https://kopinusantara.id/wp-admin/admin.php?page=multibasa-queue';
                }
            });
        });
    }

    // Language Samples (ID, EN, JA, AR)
    const samples = {
        id: {
            url: 'https://kopinusantara.id/produk/kopi-gayo/',
            cat: 'Kopi Arabika · WooCommerce HPOS',
            title: 'Biji Kopi Arabika Gayo Aceh (Sangrai Medium)',
            price: 'Rp 145.000',
            desc: 'Dipetik dari dataran tinggi Gayo 1.500 mdpl dengan aroma cokelat hitam, rempah hangat, dan rasa bersih. Cocok untuk V60 maupun espresso.',
            cta: 'Tambah ke keranjang',
            hreflang: 'hreflang="id-ID"',
            seoTitle: 'Jual Kopi Arabika Gayo Aceh Asli: Kopi Nusantara',
            seoDesc: 'Pesan biji kopi Arabika Gayo sangrai segar langsung dari petani Aceh. Pengiriman cepat ke seluruh Indonesia.',
            rtl: false
        },
        en: {
            url: 'https://kopinusantara.id/en/product/gayo-coffee/',
            cat: 'Arabica Coffee · WooCommerce HPOS',
            title: 'Aceh Gayo Arabica Coffee Beans (Medium Roast)',
            price: '$9.50',
            desc: 'Harvested from the Gayo highlands at 1,500 masl with dark chocolate notes, warm spice, and a clean finish. Ideal for V60 and espresso.',
            cta: 'Add to cart',
            hreflang: 'hreflang="en-US"',
            seoTitle: 'Authentic Aceh Gayo Arabica Coffee Beans: Kopi Nusantara',
            seoDesc: 'Order freshly roasted Gayo Arabica beans direct from Aceh farmers. Fast nationwide and international shipping.',
            rtl: false
        },
        ja: {
            url: 'https://kopinusantara.id/ja/product/gayo-coffee/',
            cat: 'アラビカコーヒー · WooCommerce HPOS',
            title: 'アチェ・ガヨ アラビカ珈琲豆 (中煎り)',
            price: '¥1,450',
            desc: '標高1,500mのガヨ高原で収穫。ダークチョコレートとほのかなスパイス、すっきりとした後味が特長でハンドドリップにも最適です。',
            cta: 'カートに追加',
            hreflang: 'hreflang="ja"',
            seoTitle: 'アチェ・ガヨ産アラビカ珈琲豆: Kopi Nusantara',
            seoDesc: '自家焙煎の新鮮なガヨ・アラビカ豆を産地直送でお届けします。',
            rtl: false
        },
        ar: {
            url: 'https://kopinusantara.id/ar/product/gayo-coffee/',
            cat: 'قهوة أرابيكا · WooCommerce HPOS',
            title: 'حبوب قهوة غايو أرابيكا آتشيه (تحميص متوسط)',
            price: '٣٥ ر.س',
            desc: 'محصودة من مرتفعات غايو على ارتفاع 1500 متر مع إيحاءات الشوكولاتة الداكنة والتوابل الدافئة ونكهة نظيفة مناسبة للإسبريسو والتقطير.',
            cta: 'أضف إلى السلة',
            hreflang: 'hreflang="ar"',
            seoTitle: 'حبوب قهوة غايو أرابيكا الأصلية: كوفي نوسانتارا',
            seoDesc: 'اطلب حبوب قهوة غايو أرابيكا المحمصة طازجة مباشرة من المزارعين.',
            rtl: true
        }
    };

    const langButtons = document.querySelectorAll('[data-demo-lang]');
    const demoCardBox = document.getElementById('demo-card-box');
    const langs = ['id', 'en', 'ja', 'ar'];
    let currentLangIdx = 0;
    let autoTourTimer = null;
    let userInteracted = false;

    function applyLanguage(lang, smooth = true) {
        const d = samples[lang];
        if (!d) return;

        if (smooth && demoCardBox) {
            demoCardBox.classList.remove('arc-demo-swap');
            void demoCardBox.offsetWidth;
            demoCardBox.classList.add('arc-demo-swap');
        }

        document.getElementById('studio-url').textContent = d.url;
        document.getElementById('demo-cat').textContent = d.cat;
        document.getElementById('demo-title').textContent = d.title;
        document.getElementById('demo-price').textContent = d.price;
        document.getElementById('demo-desc').textContent = d.desc;
        document.getElementById('demo-cta').textContent = d.cta;
        document.getElementById('demo-hreflang').textContent = d.hreflang;
        document.getElementById('demo-seo-title').textContent = d.seoTitle;
        document.getElementById('demo-seo-desc').textContent = d.seoDesc;

        if (demoCardBox) {
            demoCardBox.style.direction = d.rtl ? 'rtl' : 'ltr';
        }

        langButtons.forEach(b => {
            const active = b.getAttribute('data-demo-lang') === lang;
            b.className = active
                ? 'px-3 py-1 rounded-md text-xs font-medium transition-colors bg-teal-800 text-white shadow-2xs'
                : 'px-3 py-1 rounded-md text-xs font-normal text-slate-600 hover:text-slate-900 bg-slate-100';
        });
    }

    langButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            userInteracted = true;
            if (autoTourTimer) clearInterval(autoTourTimer);
            const lang = btn.getAttribute('data-demo-lang');
            currentLangIdx = langs.indexOf(lang);
            applyLanguage(lang, true);
        });
    });

    // Auto-cycle demo languages every 5 seconds until user manually interacts
    autoTourTimer = setInterval(() => {
        if (userInteracted) {
            clearInterval(autoTourTimer);
            return;
        }
        // Only cycle if hero is visible in viewport
        const studioRoot = document.getElementById('mlbs-studio-root');
        if (studioRoot) {
            const rect = studioRoot.getBoundingClientRect();
            if (rect.top < window.innerHeight && rect.bottom > 0) {
                currentLangIdx = (currentLangIdx + 1) % langs.length;
                applyLanguage(langs[currentLangIdx], true);
            }
        }
    }, 4500);
})();
</script>
@endsection

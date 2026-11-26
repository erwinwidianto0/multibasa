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

{{-- Band 3: Interactive Scroll-Driven Product Tour + 6 Living UI Illustrations --}}
<section class="bg-white border-y border-[var(--border)] arc-tour-section" id="kapabilitas">
    <div class="arc-tour-scroll-track" data-tour-track>
        <div class="arc-tour-sticky" data-tour-sticky>
            <div class="max-w-7xl mx-auto px-4 sm:px-6 w-full">
        @php
            $pluginTourItems = [
                [
                    'key' => 'live-editor',
                    'crumb' => 'Admin bar › Translate Page',
                    'img' => asset('images/plugin-screens/live-editor.png'),
                    'title' => 'Edit visual langsung di halaman website',
                    'desc' => 'Arahkan kursor dan klik judul, menu, blok Elementor, atau deskripsi produk di pratinjau Desktop, Tablet, dan Mobile untuk menyunting terjemahan secara instan.',
                    'meta' => 'MultiBasa Live',
                    'status' => 'Desktop · Tablet · Mobile',
                    'points' => [
                        'Mendeteksi otomatis seluruh teks, menu, header, footer, hingga alt gambar pada halaman yang dibuka.',
                        'Pratinjau responsif Desktop, Tablet, dan Mobile langsung di dalam layar editor visual.',
                        'Tombol Auto translate 1-klik atau edit manual per elemen yang otomatis terkunci khusus halaman tersebut.',
                        'Bisa berpindah cepat antara Mode edit visual dan Mode navigasi untuk menjelajahi halaman lain.',
                    ],
                ],
                [
                    'key' => 'bulk-translate',
                    'crumb' => 'WP Admin › MultiBasa › Terjemahan massal',
                    'img' => asset('images/plugin-screens/bulk-translate.png'),
                    'title' => 'Terjemahan massal & editor berdampingan',
                    'desc' => 'Kelola terjemahan artikel, produk WooCommerce, blok Elementor, slug URL, metadata SEO, hingga menu dan media dari satu ruang kerja terpadu.',
                    'meta' => 'Terjemahan Massal',
                    'status' => 'Post · Produk · Menu · SEO',
                    'points' => [
                        'Satu ruang kerja untuk Konten & Produk, Slug URL, SEO & Meta, Menu & Media, hingga Kategori & Situs.',
                        'Tombol Terjemahkan semua bahasa sekaligus di latar belakang tanpa membuat browser macet.',
                        'Mendeteksi blok Elementor secara otomatis dan mendukung tombol Edit berdampingan untuk revisi manual.',
                        'Setiap editan manual otomatis dikunci sehingga tidak akan pernah tertimpa saat AI dijalankan ulang.',
                    ],
                ],
                [
                    'key' => 'languages-seo',
                    'crumb' => 'WP Admin › MultiBasa › Bahasa & URL',
                    'img' => asset('images/plugin-screens/languages-seo.png'),
                    'title' => 'Banyak bahasa, URL ramah SEO & dukungan RTL',
                    'desc' => 'Aktifkan berbagai bahasa internasional maupun daerah, lengkap dengan URL bersih per bahasa, tata letak RTL otomatis, dan slug aksara UTF-8.',
                    'meta' => 'Bahasa & Routing URL',
                    'status' => '/id/ · /ja/ · /ko/ · /ar/ RTL',
                    'points' => [
                        'Mendukung bahasa populer dunia (Inggris, Jepang, Korea, Mandarin, Arab, Spanyol) hingga Basa Jawa & Sunda.',
                        'Bahasa Arab otomatis mengaktifkan tata letak kanan-ke-kiri (RTL) agar nyaman dibaca.',
                        'Pilihan URL Subdirectory (/en/produk/) yang ramah SEO dan kompatibel penuh dengan LiteSpeed & WP Rocket.',
                        'Terjemahan slug URL otomatis ke aksara asli (Arab, Korea, Jepang) serta terhubung dengan Yoast & Rank Math.',
                    ],
                ],
                [
                    'key' => 'gettext-theme',
                    'crumb' => 'WP Admin › MultiBasa › Tema & Plugin',
                    'img' => asset('images/plugin-screens/gettext-theme.png'),
                    'title' => 'Terjemahkan tombol bawaan tema, plugin & sistem',
                    'desc' => 'Ubah teks bawaan WordPress, tombol keranjang WooCommerce, hingga label tema dan plugin langsung dari WP Admin, aman dan tidak hilang saat update.',
                    'meta' => 'Tema & Plugin',
                    'status' => 'WP Core · WooCommerce · Elementor',
                    'points' => [
                        'Pasang paket bahasa resmi WordPress Core cukup dengan 1 klik langsung dari dashboard.',
                        'Pindai otomatis seluruh string teks pada tema dan plugin aktif tanpa perlu mengunggah file manual.',
                        'Terjemahkan otomatis teks yang masih kosong menggunakan AI lalu simpan & kompilasi langsung.',
                        'Seluruh hasil terjemahan disimpan di folder terpisah agar tidak pernah tertimpa saat tema/plugin diperbarui.',
                    ],
                ],
                [
                    'key' => 'providers-ai',
                    'crumb' => 'WP Admin › MultiBasa › Provider AI',
                    'img' => asset('images/plugin-screens/providers-ai.png'),
                    'title' => 'Bebas pilih AI sendiri & atur gaya bahasa bisnis',
                    'desc' => 'Hubungkan API key Google Gemini, DeepL, OpenAI, atau LibreTranslate milik Anda sendiri dengan enkripsi aman, lalu sesuaikan gaya bahasa merek Anda.',
                    'meta' => 'Provider AI (BYOK)',
                    'status' => 'Gemini · DeepL · OpenAI · Groq',
                    'points' => [
                        'Bebas berpindah antara Google Gemini, DeepL, OpenAI (termasuk OpenRouter/Groq), atau LibreTranslate mandiri.',
                        'Kunci API dienkripsi aman langsung di database WordPress Anda dan hanya dikirim ke provider AI pilihan.',
                        'Pilihan Gaya Bahasa (Brand Voice) serta kolom Instruksi Khusus agar hasil terjemahan sesuai karakter bisnis.',
                        'Dilengkapi tombol Tes koneksi instan untuk memastikan API key aktif sebelum menerjemahkan.',
                    ],
                ],
                [
                    'key' => 'switcher',
                    'crumb' => 'WP Admin › MultiBasa › Switcher & Sistem',
                    'img' => asset('images/plugin-screens/switcher.png'),
                    'title' => 'Tombol ganti bahasa ringan dengan pratinjau langsung',
                    'desc' => 'Sesuaikan tampilan tombol ganti bahasa (Dropdown, Horizontal, atau Mengambang) dengan pratinjau langsung Tema Terang/Gelap dan bendera lokal.',
                    'meta' => 'Switcher & Sistem',
                    'status' => '< 5 KB · SVG lokal · Glosarium',
                    'points' => [
                        'Sangat ringan (di bawah 5 KB tanpa jQuery) dengan bendera SVG lokal yang dimuat langsung dari server Anda.',
                        'Pratinjau langsung 1:1 dalam mode Tema Terang maupun Tema Gelap sebelum dipasang ke halaman.',
                        'Bisa dipasang di mana saja: Menu WordPress, blok Gutenberg, widget Elementor, shortcode, atau tombol mengambang.',
                        'Dilengkapi menu Glosarium khusus untuk mengunci nama merek agar tidak pernah diterjemahkan AI.',
                    ],
                ],
            ];
        @endphp

        <div class="arc-tour" data-arc-tour style="--tour-progress: 0.08;">
            {{-- Editorial Header (Left Top on Desktop, Top on Mobile) --}}
            <div class="arc-tour-head">
                <h2 class="arc-section-title arc-reveal" style="--arc-reveal-delay: 0ms;">Semua yang Anda butuhkan untuk website WordPress multibahasa</h2>
                <p class="arc-tour-lead arc-reveal" style="--arc-reveal-delay: 80ms;">Dari artikel, halaman Elementor, katalog toko WooCommerce, hingga SEO Google internasional. Semua diterjemahkan otomatis dengan hasil alami dan desain tetap rapi.</p>
            </div>

            {{-- Numbered 01-06 Feature Accordion List (Left Bottom on Desktop, Bottom on Mobile) --}}
            <div class="arc-tour-list-wrap arc-reveal" style="--arc-reveal-delay: 160ms;">
                <ol class="arc-tour-list" role="tablist" aria-orientation="vertical" aria-label="Daftar kapabilitas MultiBasa">
                    @foreach($pluginTourItems as $index => $item)
                        <li class="arc-tour-li">
                            <button
                                type="button"
                                class="arc-tour-item"
                                role="tab"
                                id="arc-tour-tab-{{ $index }}"
                                aria-controls="arc-tour-panel-{{ $index }}"
                                aria-selected="{{ $index === 0 ? 'true' : 'false' }}"
                                tabindex="{{ $index === 0 ? '0' : '-1' }}"
                                data-tour-tab="{{ $index }}"
                                data-active="{{ $index === 0 ? 'true' : 'false' }}"
                                data-tour-crumb="{{ $item['crumb'] }}"
                                data-ql-img="{{ $item['img'] }}"
                                data-ql-title="{{ $item['title'] }}"
                                data-ql-desc="{{ $item['desc'] }}"
                                data-ql-meta="{{ $item['meta'] }}"
                                data-ql-status="{{ $item['status'] }}"
                                data-ql-points='@json($item["points"])'
                            >
                                <span class="arc-tour-row">
                                    <span class="arc-tour-num">{{ sprintf('%02d', $index + 1) }}</span>
                                    <span class="arc-tour-title">{{ $item['title'] }}</span>
                                </span>
                                <div class="arc-tour-detail" aria-hidden="{{ $index === 0 ? 'false' : 'true' }}">
                                    <div class="arc-tour-detail-inner">
                                        <span class="arc-tour-progress" aria-hidden="true">
                                            <span class="arc-tour-progress-fill"></span>
                                        </span>
                                        <div class="arc-tour-detail-body">
                                            <p class="arc-tour-desc">{{ $item['desc'] }}</p>
                                            <ul class="arc-tour-points">
                                                @foreach(array_slice($item['points'], 0, 3) as $pt)
                                                    <li>
                                                        <span class="arc-tour-check" aria-hidden="true">&#10003;</span>
                                                        <span>{{ $pt }}</span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </button>
                        </li>
                    @endforeach
                </ol>

                <div class="arc-tour-more">
                    <a href="{{ route('features') }}" class="arc-section-link">
                        <span>Lihat seluruh fitur</span>
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </a>
                </div>
            </div>

            {{-- Right Sticky Interactive UI Illustration Stage --}}
            <div class="arc-tour-stage arc-reveal-stage" style="--arc-reveal-delay: 100ms;">
                <figure class="arc-tour-frame">
                    <div class="arc-tour-bar">
                        <span class="arc-tour-crumb font-mono-clean" data-tour-crumb-display>{{ $pluginTourItems[0]['crumb'] }}</span>
                        <span class="arc-tour-step-meta font-mono-clean" aria-hidden="true">
                            <span data-tour-step-display>01 / 06</span>
                            <span class="hidden lg:inline text-slate-400">&middot; Scroll</span>
                        </span>
                    </div>

                    <div class="arc-tour-canvas">
                        {{-- Scene 01: Live Visual Page Editor --}}
                        <div class="arc-tour-scene" id="arc-tour-panel-0" role="tabpanel" aria-labelledby="arc-tour-tab-0" data-tour-scene="0" data-active="true">
                            <div class="arc-illus-toolbar">
                                <span class="arc-illus-label">Pratinjau visual</span>
                                <div class="arc-illus-seg" role="group" aria-label="Ukuran layar pratinjau">
                                    <button type="button" class="arc-illus-seg-btn active" data-illus-viewport="desktop" aria-pressed="true">Desktop</button>
                                    <button type="button" class="arc-illus-seg-btn" data-illus-viewport="tablet" aria-pressed="false">Tablet</button>
                                    <button type="button" class="arc-illus-seg-btn" data-illus-viewport="mobile" aria-pressed="false">Mobile</button>
                                </div>
                            </div>
                            <div class="arc-illus-browser" data-illus-live-canvas data-viewport="desktop">
                                <div class="arc-illus-site-nav">
                                    <span class="arc-illus-site-brand">Kopi Nusantara</span>
                                    <div class="arc-illus-site-links">
                                        <span>Beranda</span>
                                        <span>Katalog</span>
                                        <span>Kontak</span>
                                    </div>
                                </div>
                                <div class="arc-illus-selection">
                                    <span class="arc-illus-tag font-mono-clean">h1 · Terseleksi</span>
                                    <div class="arc-illus-heading">ガヨ・アラビカコーヒー</div>
                                    <div class="arc-illus-subline">Dipetik langsung dari dataran tinggi Aceh 1.500 mdpl.</div>
                                </div>
                                <div class="arc-illus-popover">
                                    <div class="arc-illus-popover-row">
                                        <span class="arc-illus-lang-code font-mono-clean">ID</span>
                                        <span class="arc-illus-popover-src">Kopi Arabika Gayo</span>
                                    </div>
                                    <div class="arc-illus-popover-row is-target">
                                        <span class="arc-illus-lang-code is-accent font-mono-clean">JA</span>
                                        <span class="arc-illus-popover-val">ガヨ・アラビカコーヒー</span>
                                    </div>
                                    <div class="arc-illus-popover-foot">
                                        <span class="arc-illus-chip-teal">Terkunci manual</span>
                                        <span class="arc-illus-muted">Tersimpan</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Scene 02: Bulk Translate & Side-by-Side Editor --}}
                        <div class="arc-tour-scene" id="arc-tour-panel-1" role="tabpanel" aria-labelledby="arc-tour-tab-1" data-tour-scene="1" data-active="false" aria-hidden="true">
                            <div class="arc-illus-stack">
                                <div class="arc-illus-card">
                                    <div class="arc-illus-card-head">
                                        <span>Antrean konten WordPress</span>
                                        <span class="arc-illus-muted font-mono-clean">3 item</span>
                                    </div>
                                    <div class="arc-illus-table">
                                        <div class="arc-illus-tr is-selected">
                                            <span class="arc-illus-name">Kopi Arabika Gayo</span>
                                            <span class="arc-illus-type">Produk WooCommerce</span>
                                            <span class="arc-illus-chip-teal font-mono-clean">8/8 bahasa</span>
                                        </div>
                                        <div class="arc-illus-tr">
                                            <span class="arc-illus-name">Beranda Utama</span>
                                            <span class="arc-illus-type">Elementor · 6 blok</span>
                                            <span class="arc-illus-chip-neutral font-mono-clean">Tersimpan AI</span>
                                        </div>
                                        <div class="arc-illus-tr">
                                            <span class="arc-illus-name">Tentang Kami</span>
                                            <span class="arc-illus-type">Halaman</span>
                                            <span class="arc-illus-chip-teal font-mono-clean">Kunci manual</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="arc-illus-card">
                                    <div class="arc-illus-card-head">
                                        <span>Editor berdampingan · Struktur HTML terjaga</span>
                                        <button type="button" class="arc-illus-lock-btn" data-illus-lock-btn aria-pressed="true">
                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                                            <span data-illus-lock-label>Revisi manual terkunci</span>
                                        </button>
                                    </div>
                                    <div class="arc-illus-split">
                                        <div class="arc-illus-pane">
                                            <span class="arc-illus-pane-label font-mono-clean">ID · Bahasa asli</span>
                                            <p class="arc-illus-pane-text">Sangrai segar dari <code class="arc-illus-code">&lt;strong&gt;</code>Kopi Nusantara<code class="arc-illus-code">&lt;/strong&gt;</code> Aceh.</p>
                                        </div>
                                        <div class="arc-illus-pane is-target">
                                            <span class="arc-illus-pane-label font-mono-clean">EN · Bahasa target</span>
                                            <p class="arc-illus-pane-text">Freshly roasted by <code class="arc-illus-code">&lt;strong&gt;</code>Kopi Nusantara<code class="arc-illus-code">&lt;/strong&gt;</code> Aceh.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Scene 03: Languages, Clean SEO URLs & RTL --}}
                        <div class="arc-tour-scene" id="arc-tour-panel-2" role="tabpanel" aria-labelledby="arc-tour-tab-2" data-tour-scene="2" data-active="false" aria-hidden="true">
                            <div class="arc-illus-routing">
                                <div class="arc-illus-source-node">
                                    <span class="arc-illus-lang-code font-mono-clean">ID</span>
                                    <span class="arc-illus-url-label">URL Asli</span>
                                    <code class="arc-illus-url font-mono-clean">/produk/kopi-gayo/</code>
                                </div>

                                <svg class="arc-illus-branch-svg" viewBox="0 0 360 36" fill="none" aria-hidden="true">
                                    <path d="M180 0 V14 M60 14 H300 M60 14 V36 M180 14 V36 M300 14 V36" stroke="currentColor" stroke-width="1.25"/>
                                </svg>

                                <div class="arc-illus-routes-grid">
                                    <div class="arc-illus-route-card">
                                        <div class="arc-illus-route-top">
                                            <span class="arc-illus-lang-code font-mono-clean">EN</span>
                                            <span class="arc-illus-muted font-mono-clean">hreflang="en-US"</span>
                                        </div>
                                        <code class="arc-illus-route-slug font-mono-clean">/en/product/gayo-coffee/</code>
                                    </div>
                                    <div class="arc-illus-route-card">
                                        <div class="arc-illus-route-top">
                                            <span class="arc-illus-lang-code font-mono-clean">JA</span>
                                            <span class="arc-illus-muted font-mono-clean">hreflang="ja"</span>
                                        </div>
                                        <code class="arc-illus-route-slug font-mono-clean">/ja/製品/ガヨコーヒー/</code>
                                    </div>
                                    <div class="arc-illus-route-card is-rtl">
                                        <div class="arc-illus-route-top">
                                            <span class="arc-illus-lang-code is-accent font-mono-clean">AR</span>
                                            <span class="arc-illus-chip-teal font-mono-clean">RTL</span>
                                        </div>
                                        <code class="arc-illus-route-slug font-mono-clean">/ar/منتج/قهوة-غايو/</code>
                                        <div class="arc-illus-rtl-preview" dir="rtl">
                                            <div class="arc-illus-rtl-title">قهوة أرابيكا غايو</div>
                                            <span class="arc-illus-rtl-btn">أضف إلى السلة</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="arc-illus-seo-strip font-mono-clean">
                                    <span>Yoast SEO</span>
                                    <span>&middot;</span>
                                    <span>Rank Math</span>
                                    <span>&middot;</span>
                                    <span>AIOSEO</span>
                                    <span>&middot;</span>
                                    <span>/wp-sitemap-multibasa.xml</span>
                                </div>
                            </div>
                        </div>

                        {{-- Scene 04: Theme, Plugin & Core Gettext Compilation --}}
                        <div class="arc-tour-scene" id="arc-tour-panel-3" role="tabpanel" aria-labelledby="arc-tour-tab-3" data-tour-scene="3" data-active="false" aria-hidden="true">
                            <div class="arc-illus-pipe">
                                <div class="arc-illus-pipe-sources">
                                    <span class="arc-illus-source-pill">
                                        <img src="{{ asset('images/logos/wordpress.svg') }}" alt="" width="15" height="15">
                                        <span>WP Core</span>
                                    </span>
                                    <span class="arc-illus-source-pill">
                                        <img src="{{ asset('images/logos/woocommerce.svg') }}" alt="" width="15" height="15">
                                        <span>WooCommerce</span>
                                    </span>
                                    <span class="arc-illus-source-pill">
                                        <img src="{{ asset('images/logos/elementor.svg') }}" alt="" width="15" height="15">
                                        <span>Elementor</span>
                                    </span>
                                </div>

                                <div class="arc-illus-pipe-arrow" aria-hidden="true">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m0 0l6.75-6.75M12 19.5l-6.75-6.75"/></svg>
                                    <span class="font-mono-clean">Ekstrak string gettext (.po)</span>
                                </div>

                                <div class="arc-illus-card">
                                    <div class="arc-illus-po-row">
                                        <span class="arc-illus-po-src">Add to cart</span>
                                        <span class="arc-illus-po-arrow">&rarr;</span>
                                        <span class="arc-illus-po-dst">Tambah ke keranjang</span>
                                    </div>
                                    <div class="arc-illus-po-row">
                                        <span class="arc-illus-po-src">Proceed to checkout</span>
                                        <span class="arc-illus-po-arrow">&rarr;</span>
                                        <span class="arc-illus-po-dst">Lanjut ke pembayaran</span>
                                    </div>
                                    <div class="arc-illus-po-row">
                                        <span class="arc-illus-po-src">Search products...</span>
                                        <span class="arc-illus-po-arrow">&rarr;</span>
                                        <span class="arc-illus-po-dst">Cari produk...</span>
                                    </div>
                                </div>

                                <div class="arc-illus-pipe-arrow" aria-hidden="true">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m0 0l6.75-6.75M12 19.5l-6.75-6.75"/></svg>
                                    <span class="font-mono-clean">Kompilasi ganda WP 6.5+</span>
                                </div>

                                <div class="arc-illus-output-box">
                                    <div class="arc-illus-output-files font-mono-clean">
                                        <span class="arc-illus-code">.mo</span>
                                        <span>+</span>
                                        <span class="arc-illus-code">.l10n.php</span>
                                        <span class="arc-illus-output-path">/wp-content/languages/multibasa/</span>
                                    </div>
                                    <span class="arc-illus-chip-teal">Aman saat update tema</span>
                                </div>
                            </div>
                        </div>

                        {{-- Scene 05: Direct BYOK AI Providers & Brand Voice --}}
                        <div class="arc-tour-scene" id="arc-tour-panel-4" role="tabpanel" aria-labelledby="arc-tour-tab-4" data-tour-scene="4" data-active="false" aria-hidden="true">
                            <div class="arc-illus-byok">
                                <div class="arc-illus-byok-flow">
                                    <div class="arc-illus-wp-node">
                                        <img src="{{ asset('images/logos/wordpress.svg') }}" alt="" width="18" height="18">
                                        <div>
                                            <div class="arc-illus-wp-title">Database WordPress</div>
                                            <div class="arc-illus-wp-sub font-mono-clean">Enkripsi AES-256-GCM</div>
                                        </div>
                                    </div>
                                    <div class="arc-illus-direct-link">
                                        <span class="arc-illus-direct-line"></span>
                                        <span class="arc-illus-direct-badge">Koneksi langsung · Tanpa proxy</span>
                                    </div>
                                </div>

                                <div class="arc-illus-providers-grid" role="group" aria-label="Pilih simulasi provider AI">
                                    <button type="button" class="arc-illus-provider-btn is-selected" data-illus-provider="gemini" data-illus-model="Model aktif: gemini-4-hydrogen" aria-pressed="true">
                                        <img src="{{ asset('images/logos/gemini.svg') }}" alt="" width="18" height="18">
                                        <span>Google Gemini</span>
                                    </button>
                                    <button type="button" class="arc-illus-provider-btn" data-illus-provider="deepl" data-illus-model="Model aktif: DeepL API v2" aria-pressed="false">
                                        <img src="{{ asset('images/logos/deepl.svg') }}" alt="" width="18" height="18">
                                        <span>DeepL API</span>
                                    </button>
                                    <button type="button" class="arc-illus-provider-btn" data-illus-provider="openai" data-illus-model="Model aktif: OpenAI / OpenRouter" aria-pressed="false">
                                        <img src="{{ asset('images/logos/openai.svg') }}" alt="" width="18" height="18">
                                        <span>OpenAI / Groq</span>
                                    </button>
                                    <button type="button" class="arc-illus-provider-btn" data-illus-provider="libre" data-illus-model="Model aktif: LibreTranslate Mandiri" aria-pressed="false">
                                        <svg class="w-[18px] h-[18px] text-slate-700 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M5.25 14.25h13.5m-13.5 0a3 3 0 01-3-3m3 3a3 3 0 100 6h13.5a3 3 0 100-6m-16.5-3a3 3 0 013-3h13.5a3 3 0 013 3m-19.5 0a4.5 4.5 0 01.9-2.7L5.737 5.1a3.375 3.375 0 012.7-1.35h7.126c1.062 0 2.062.5 2.7 1.35l2.587 3.45a4.5 4.5 0 01.9 2.7m0 0a3 3 0 01-3 3m0 3h.008v.008h-.008v-.008zm0-6h.008v.008h-.008v-.008z"/></svg>
                                        <span>LibreTranslate</span>
                                    </button>
                                </div>

                                <div class="arc-illus-byok-foot">
                                    <span class="font-mono-clean text-slate-600" data-illus-model-display>Model aktif: gemini-4-hydrogen</span>
                                    <div class="arc-illus-voices" role="group" aria-label="Gaya bahasa merek">
                                        <button type="button" class="arc-illus-voice-btn is-selected" data-illus-voice="Profesional" aria-pressed="true">Profesional</button>
                                        <button type="button" class="arc-illus-voice-btn" data-illus-voice="Ramah" aria-pressed="false">Ramah</button>
                                        <button type="button" class="arc-illus-voice-btn" data-illus-voice="Teknis" aria-pressed="false">Teknis</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Scene 06: Lightweight Language Switcher & Brand Glossary --}}
                        <div class="arc-tour-scene" id="arc-tour-panel-5" role="tabpanel" aria-labelledby="arc-tour-tab-5" data-tour-scene="5" data-active="false" aria-hidden="true">
                            <div class="arc-illus-scene5-grid">
                                <div class="arc-illus-switcher-card">
                                    <div class="arc-illus-card-head">
                                        <span>Switcher &lt; 5 KB</span>
                                        <div class="arc-illus-seg" role="group" aria-label="Tema pratinjau switcher">
                                            <button type="button" class="arc-illus-seg-btn active" data-illus-theme="light" aria-pressed="true">Terang</button>
                                            <button type="button" class="arc-illus-seg-btn" data-illus-theme="dark" aria-pressed="false">Gelap</button>
                                        </div>
                                    </div>
                                    <div class="arc-illus-switcher-preview" data-illus-switcher-box data-theme="light">
                                        <div class="arc-illus-sw-trigger">
                                            <span class="font-mono-clean">ID</span>
                                            <span>Bahasa Indonesia</span>
                                            <svg class="w-3.5 h-3.5 opacity-60 ml-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                                        </div>
                                        <div class="arc-illus-sw-menu">
                                            <div class="arc-illus-sw-opt is-current">
                                                <span class="font-mono-clean">ID</span>
                                                <span>Indonesia</span>
                                            </div>
                                            <div class="arc-illus-sw-opt">
                                                <span class="font-mono-clean">EN</span>
                                                <span>English</span>
                                            </div>
                                            <div class="arc-illus-sw-opt">
                                                <span class="font-mono-clean">JA</span>
                                                <span>日本語</span>
                                            </div>
                                            <div class="arc-illus-sw-opt">
                                                <span class="font-mono-clean">AR</span>
                                                <span>العربية</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="arc-illus-glossary-card">
                                    <div class="arc-illus-card-head">
                                        <span>Glosarium merek</span>
                                        <span class="arc-illus-chip-teal">Terkunci</span>
                                    </div>
                                    <div class="arc-illus-glossary-list">
                                        <div class="arc-illus-gloss-item">
                                            <span class="arc-illus-gloss-term">Kopi Nusantara</span>
                                            <span class="arc-illus-gloss-note font-mono-clean">ID = EN = JA</span>
                                        </div>
                                        <div class="arc-illus-gloss-item">
                                            <span class="arc-illus-gloss-term">MultiBasa</span>
                                            <span class="arc-illus-gloss-note font-mono-clean">Tetap utuh</span>
                                        </div>
                                        <div class="arc-illus-gloss-item">
                                            <span class="arc-illus-gloss-term">WooCommerce HPOS</span>
                                            <span class="arc-illus-gloss-note font-mono-clean">Jangan ubah</span>
                                        </div>
                                    </div>
                                    <p class="arc-illus-gloss-foot">Nama produk dan istilah khusus dipertahankan persis di semua bahasa.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <figcaption class="arc-tour-caption">
                        <div class="arc-tour-caption-meta">
                            <span class="font-medium text-slate-900" data-tour-meta-display>{{ $pluginTourItems[0]['meta'] }}</span>
                            <span class="text-slate-300" aria-hidden="true">&middot;</span>
                            <span class="text-slate-500 font-mono-clean text-xs" data-tour-status-display>{{ $pluginTourItems[0]['status'] }}</span>
                        </div>
                        <button
                            type="button"
                            class="arc-tour-screenshot-btn"
                            data-quicklook-open
                            data-ql-img="{{ $pluginTourItems[0]['img'] }}"
                            data-ql-title="{{ $pluginTourItems[0]['title'] }}"
                            data-ql-desc="{{ $pluginTourItems[0]['desc'] }}"
                            data-ql-meta="{{ $pluginTourItems[0]['meta'] }}"
                            data-ql-status="{{ $pluginTourItems[0]['status'] }}"
                            data-ql-points='@json($pluginTourItems[0]["points"])'
                        >
                            <span>Lihat tampilan asli plugin</span>
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 19.5l15-15m0 0H8.25m11.25 0v11.25" />
                            </svg>
                        </button>
                    </figcaption>
                </figure>

                <div class="arc-tour-sr" aria-live="polite" data-tour-live></div>
            </div>
        </div>
            </div>
        </div>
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

{{-- Band 4: Arc UI Comparison Table (@uiarc/comparison-table) --}}
<section class="bg-[var(--background)] py-20 lg:py-24" id="perbandingan">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        {{-- Section Editorial Header --}}
        <div class="max-w-3xl mb-10 lg:mb-12">
            <h2 class="arc-section-title arc-reveal" style="--arc-reveal-delay: 0ms;">
                Terjemahkan Sekali. Miliki Selamanya. Tanpa Biaya Berlangganan.
            </h2>
            <p class="arc-section-lead arc-reveal mt-5 sm:mt-6" style="--arc-reveal-delay: 80ms;">
                Berhenti membayar biaya bulanan hanya untuk mempertahankan hasil terjemahan website Anda. Dengan MultiBasa, setiap terjemahan menjadi aset digital milik Anda sepenuhnya, tersimpan di server sendiri, dan tetap dapat digunakan tanpa ketergantungan pada layanan SaaS.
            </p>
        </div>

        {{-- Comparison Table Card (@uiarc/comparison-table) --}}
        <div class="arc-compare-table-card arc-reveal" style="--arc-reveal-delay: 100ms;">
            <div class="flex items-center justify-between text-xs text-slate-500 font-mono-clean px-4 py-2 border-b border-slate-100 md:hidden bg-slate-50/60">
                <span>Tabel komparasi</span>
                <span>Geser horizontal &rarr;</span>
            </div>

            <div class="arc-compare-table-scroller">
                <table class="arc-compare-table">
                    <thead>
                        <tr>
                            <th class="col-feature" scope="col">
                                <div class="space-y-1">
                                    <span class="text-[11px] font-mono-clean text-slate-400 uppercase tracking-wider block">Parameter</span>
                                    <span class="text-sm font-medium text-slate-900 dark:text-white block">Aspek Evaluasi</span>
                                </div>
                            </th>
                            <th class="col-saas" scope="col">
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="arc-compare-model-pill saas font-mono-clean shrink-0 whitespace-nowrap">SISTEM SEWA SAAS</span>
                                        <span class="text-xs text-slate-500 dark:text-slate-400 font-mono-clean shrink-0 whitespace-nowrap">Biaya Berulang</span>
                                    </div>
                                    <span class="text-sm sm:text-base font-medium text-slate-900 dark:text-white block">Plugin Terjemahan SaaS Konvensional</span>
                                </div>
                            </th>
                            <th class="col-multibasa" scope="col">
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="arc-compare-pill-hero font-mono-clean shrink-0 whitespace-nowrap">HAK MILIK PENUH (BYOK)</span>
                                        <span class="text-xs text-teal-800 dark:text-teal-300 font-mono-clean font-medium shrink-0 whitespace-nowrap">Aset Mandiri</span>
                                    </div>
                                    <span class="text-sm sm:text-base font-medium text-teal-950 dark:text-teal-100 block">MultiBasa: Kepemilikan Penuh</span>
                                </div>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {{-- Row 1: Model Biaya --}}
                        <tr>
                            <td class="col-feature">
                                <div class="font-medium text-slate-900 text-sm">Model Biaya &amp; Langganan</div>
                                <div class="text-xs text-slate-500 mt-0.5">Skema tarif &amp; kalkulasi kata</div>
                            </td>
                            <td class="col-saas">
                                <div class="flex items-start gap-3">
                                    <span class="arc-compare-icon saas" aria-hidden="true">
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </span>
                                    <div class="arc-compare-item-body">
                                        <div class="arc-compare-item-title">Biaya Berlangganan Tanpa Henti</div>
                                        <div class="arc-compare-item-desc">Biaya terus berjalan setiap bulan dan berpotensi meningkat seiring bertambahnya jumlah konten, halaman, maupun bahasa yang digunakan.</div>
                                    </div>
                                </div>
                            </td>
                            <td class="col-multibasa">
                                <div class="flex items-start gap-3">
                                    <span class="arc-compare-mark check" aria-hidden="true">
                                        <svg class="w-5 h-5 text-teal-700 shrink-0" viewBox="0 0 22 22" fill="none">
                                            <circle cx="11" cy="11" r="10" fill="currentColor"/>
                                            <path d="M6.6 11.3l3 3 5.9-6.4" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </span>
                                    <div class="arc-compare-item-body">
                                        <div class="flex flex-wrap items-center gap-2 mb-1">
                                            <div class="arc-compare-item-title !mb-0">Bayar Sekali, Gunakan Selamanya</div>
                                            <span class="arc-compare-chip">Hemat hingga 98%</span>
                                        </div>
                                        <div class="arc-compare-item-desc">Tidak ada biaya berlangganan per bulan atau biaya per kata dari MultiBasa. Anda hanya membayar penggunaan token AI langsung ke penyedia seperti Google atau OpenAI sesuai pemakaian.</div>
                                    </div>
                                </div>
                            </td>
                        </tr>

                        {{-- Row 2: Kepemilikan Data --}}
                        <tr>
                            <td class="col-feature">
                                <div class="font-medium text-slate-900 text-sm">Penyimpanan &amp; Privasi Data</div>
                                <div class="text-xs text-slate-500 mt-0.5">Lokasi &amp; kedaulatan database</div>
                            </td>
                            <td class="col-saas">
                                <div class="flex items-start gap-3">
                                    <span class="arc-compare-icon saas" aria-hidden="true">
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </span>
                                    <div class="arc-compare-item-body">
                                        <div class="arc-compare-item-title">Data Terjemahan di Server Pihak Ketiga</div>
                                        <div class="arc-compare-item-desc">Seluruh data terjemahan bergantung pada server penyedia layanan. Jika layanan bermasalah atau langganan berakhir, akses ke terjemahan dapat ikut terhenti.</div>
                                    </div>
                                </div>
                            </td>
                            <td class="col-multibasa">
                                <div class="flex items-start gap-3">
                                    <span class="arc-compare-mark check" aria-hidden="true">
                                        <svg class="w-5 h-5 text-teal-700 shrink-0" viewBox="0 0 22 22" fill="none">
                                            <circle cx="11" cy="11" r="10" fill="currentColor"/>
                                            <path d="M6.6 11.3l3 3 5.9-6.4" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </span>
                                    <div class="arc-compare-item-body">
                                        <div class="flex flex-wrap items-center gap-2 mb-1">
                                            <div class="arc-compare-item-title !mb-0">100% Data Milik Anda</div>
                                            <span class="arc-compare-chip">Kedaulatan Database</span>
                                        </div>
                                        <div class="arc-compare-item-desc">Seluruh hasil terjemahan tersimpan langsung di database website sendiri. Anda memiliki kendali penuh atas data tanpa bergantung pada server pihak ketiga.</div>
                                    </div>
                                </div>
                            </td>
                        </tr>

                        {{-- Row 3: Performa SEO --}}
                        <tr>
                            <td class="col-feature">
                                <div class="font-medium text-slate-900 text-sm">Performa &amp; Skor SEO</div>
                                <div class="text-xs text-slate-500 mt-0.5">Beban browser &amp; Core Web Vitals</div>
                            </td>
                            <td class="col-saas">
                                <div class="flex items-start gap-3">
                                    <span class="arc-compare-icon saas" aria-hidden="true">
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </span>
                                    <div class="arc-compare-item-body">
                                        <div class="arc-compare-item-title">Memperlambat Performa Website</div>
                                        <div class="arc-compare-item-desc">Ketergantungan pada script eksternal dapat menambah beban browser, memengaruhi kecepatan website, dan berpotensi menurunkan performa SEO.</div>
                                    </div>
                                </div>
                            </td>
                            <td class="col-multibasa">
                                <div class="flex items-start gap-3">
                                    <span class="arc-compare-mark check" aria-hidden="true">
                                        <svg class="w-5 h-5 text-teal-700 shrink-0" viewBox="0 0 22 22" fill="none">
                                            <circle cx="11" cy="11" r="10" fill="currentColor"/>
                                            <path d="M6.6 11.3l3 3 5.9-6.4" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </span>
                                    <div class="arc-compare-item-body">
                                        <div class="flex flex-wrap items-center gap-2 mb-1">
                                            <div class="arc-compare-item-title !mb-0">Performa Cepat dan SEO-Friendly</div>
                                            <span class="arc-compare-chip">0ms Script Browser</span>
                                        </div>
                                        <div class="arc-compare-item-desc">Proses penerjemahan dilakukan di sisi server menggunakan PHP native. Tanpa script JavaScript eksternal yang harus dimuat oleh browser pengunjung.</div>
                                    </div>
                                </div>
                            </td>
                        </tr>

                        {{-- Row 4: Kelangsungan Lisensi --}}
                        <tr>
                            <td class="col-feature">
                                <div class="font-medium text-slate-900 text-sm">Kelangsungan Hasil Terjemahan</div>
                                <div class="text-xs text-slate-500 mt-0.5">Status konten jika lisensi berakhir</div>
                            </td>
                            <td class="col-saas">
                                <div class="flex items-start gap-3">
                                    <span class="arc-compare-icon saas" aria-hidden="true">
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </span>
                                    <div class="arc-compare-item-body">
                                        <div class="arc-compare-item-title">Terjemahan Hilang Saat Berhenti Berlangganan</div>
                                        <div class="arc-compare-item-desc">Ketika langganan berakhir, fitur multibahasa dapat dinonaktifkan. Anda berisiko kehilangan akses terhadap hasil terjemahan yang sudah dibuat.</div>
                                    </div>
                                </div>
                            </td>
                            <td class="col-multibasa">
                                <div class="flex items-start gap-3">
                                    <span class="arc-compare-mark check" aria-hidden="true">
                                        <svg class="w-5 h-5 text-teal-700 shrink-0" viewBox="0 0 22 22" fill="none">
                                            <circle cx="11" cy="11" r="10" fill="currentColor"/>
                                            <path d="M6.6 11.3l3 3 5.9-6.4" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </span>
                                    <div class="arc-compare-item-body">
                                        <div class="flex flex-wrap items-center gap-2 mb-1">
                                            <div class="arc-compare-item-title !mb-0">Terjemahan Tetap Menjadi Milik Anda</div>
                                            <span class="arc-compare-chip">Aktif Seumur Hidup</span>
                                        </div>
                                        <div class="arc-compare-item-desc">Hasil terjemahan yang sudah tersimpan tetap tersedia meskipun lisensi plugin tidak diperpanjang. Konten multibahasa Anda tidak bergantung pada status langganan.</div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td class="col-feature">
                                <div class="arc-compare-legend">
                                    <span>
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 22 22" fill="none">
                                            <circle cx="11" cy="11" r="10" fill="var(--accent)"/>
                                            <path d="M6.6 11.3l3 3 5.9-6.4" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                        Aset mandiri
                                    </span>
                                    <span>
                                        <span class="inline-flex items-center justify-center w-3.5 h-3.5 rounded-full bg-slate-100 border border-slate-300 text-slate-500">
                                            <svg class="w-2 h-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </span>
                                        Ketergantungan SaaS
                                    </span>
                                </div>
                            </td>
                            <td class="col-saas">
                                <span class="text-xs text-slate-500 font-normal">Konten bergantung pada kelanjutan bayar sewa bulanan</span>
                            </td>
                            <td class="col-multibasa">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div>
                                        <div class="text-xs text-teal-950 font-medium">100% Native PHP &amp; Aset Tetap</div>
                                        <div class="text-[11px] text-teal-800/80 font-normal">Sekali bayar &middot; Bebas biaya sewa kata selamanya</div>
                                    </div>
                                    <a href="#harga" class="arc-btn-primary !text-xs !py-2 !px-4 !w-auto inline-flex items-center gap-1.5 shadow-sm">
                                        <span>Pilih Paket Lisensi</span>
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                        </svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</section>

{{-- Band 5: Arc UI Plan Comparison Table (@uiarc/comparison-table) --}}
<section class="bg-white border-y border-[var(--border)] py-20 lg:py-24" id="harga">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        {{-- Section Editorial Header with Differences Toggle & Full Comparison Link --}}
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-10 lg:mb-12">
            <div class="max-w-2xl">
                <h2 class="arc-section-title arc-reveal" style="--arc-reveal-delay: 0ms;">
                    Pilihan paket lisensi transparan
                </h2>
                <p class="arc-section-lead arc-reveal mt-5 sm:mt-6" style="--arc-reveal-delay: 80ms;">
                    Lisensi tahunan fleksibel atau paket Agency Lifetime sekali bayar seumur hidup tanpa perpanjangan. Seluruh modul penerjemahan aktif 100% di semua paket.
                </p>
            </div>

            {{-- Differences-Only Switch Control & Link to Full Table on /harga --}}
            <div class="hidden sm:flex flex-wrap items-center gap-4 arc-reveal" style="--arc-reveal-delay: 120ms;">
                <label class="arc-plan-toggle" title="Hanya tampilkan fitur yang berbeda antar paket">
                    <span>Hanya perbedaan</span>
                    <input type="checkbox" role="switch" id="planDiffToggle" aria-label="Tampilkan hanya fitur yang berbeda antar paket" />
                    <span class="arc-plan-switch" aria-hidden="true">
                        <span class="arc-plan-thumb"></span>
                    </span>
                </label>
                <a href="{{ route('pricing') }}#komparasi-lengkap" class="text-xs text-teal-800 hover:text-teal-900 font-medium inline-flex items-center gap-1.5 transition-colors">
                    <span>Bandingkan seluruh 19+ fitur</span>
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                </a>
            </div>
        </div>

        {{-- Mobile Plan Showcase (Dedicated Swipeable Carousel + Segmented Switcher for Mobile Screens) --}}
        <div class="block md:hidden arc-reveal space-y-5" id="mobilePricingShowcase" style="--arc-reveal-delay: 100ms;">
            {{-- Segmented Plan Switcher --}}
            <div class="bg-slate-100 dark:bg-[#151924] p-1 rounded-2xl flex items-center justify-between border border-slate-200/80 dark:border-slate-800 arc-mobile-plan-tabs" role="tablist" aria-label="Pilih Paket Lisensi">
                <button type="button" class="arc-mobile-plan-tab flex-1 py-2 px-1 text-center rounded-xl text-xs font-medium transition-all text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white" data-plan="free" role="tab" aria-selected="true">
                    <span>Free</span>
                </button>
                <button type="button" class="arc-mobile-plan-tab flex-1 py-2 px-1 text-center rounded-xl text-xs font-medium transition-all text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white" data-plan="personal" role="tab" aria-selected="false">
                    <span>Personal</span>
                </button>
                <button type="button" class="arc-mobile-plan-tab flex-1 py-2 px-1 text-center rounded-xl text-xs font-medium transition-all text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white relative" data-plan="business" role="tab" aria-selected="false">
                    <span>Business</span>
                    <span class="w-1.5 h-1.5 rounded-full bg-teal-500 inline-block ml-0.5"></span>
                </button>
                <button type="button" class="arc-mobile-plan-tab flex-1 py-2 px-1 text-center rounded-xl text-xs font-medium transition-all text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white" data-plan="agency" role="tab" aria-selected="false">
                    <span>Agency</span>
                </button>
            </div>

            {{-- Swipeable Snap Track --}}
            <div class="arc-mobile-plan-track">
                {{-- Card 0: Free --}}
                <div class="arc-mobile-plan-card arc-card p-6 rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-[#121620] space-y-5" data-plan="free">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xl font-medium text-slate-900 dark:text-white">Free</h3>
                            <span class="arc-badge arc-badge-neutral">Gratis</span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 font-normal">Coba fitur atau website bilingual 1 bahasa target.</p>
                        <div class="mt-4 pb-4 border-b border-slate-100 dark:border-slate-800">
                            <div class="text-3xl font-medium tracking-tight text-slate-900 dark:text-white tabular-nums">Rp 0</div>
                            <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 font-normal">gratis selamanya · Tanpa kartu kredit</div>
                        </div>
                    </div>

                    <div>
                        <a href="{{ route('download.free') }}" class="arc-btn-secondary !text-xs w-full text-center !py-2.5">
                            Download Gratis (.zip)
                        </a>
                    </div>

                    <div class="space-y-2 pt-1 text-xs">
                        <div class="text-[11px] font-mono uppercase tracking-wider text-slate-400 dark:text-slate-500 font-medium pb-1">Spesifikasi Fitur Utama</div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">Domain WordPress aktif</span>
                            <span class="font-medium text-slate-900 dark:text-white font-mono-clean">1 domain</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">Masa aktif lisensi</span>
                            <span class="font-medium text-slate-900 dark:text-white">Selamanya</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">Biaya perpanjangan tahunan</span>
                            <span class="font-medium text-slate-900 dark:text-white font-mono-clean">Rp 0 (Gratis)</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">Jumlah bahasa target</span>
                            <span class="font-medium text-amber-700 dark:text-amber-400 font-mono-clean">1 bahasa target</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">WooCommerce &amp; Elementor</span>
                            <span class="text-teal-700 dark:text-teal-400 font-medium flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span>Tercakup</span>
                            </span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">SEO &amp; Slug URL UTF-8</span>
                            <span class="text-teal-700 dark:text-teal-400 font-medium flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span>Tercakup</span>
                            </span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">Auto-Update 1-klik di WP</span>
                            <span class="text-slate-500 font-normal">Manual (.zip)</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">Agency White-Label</span>
                            <span class="text-slate-400">&minus;</span>
                        </div>
                        <div class="py-2 flex items-center justify-between">
                            <span class="text-slate-600 dark:text-slate-400">Saluran bantuan</span>
                            <span class="text-slate-600 dark:text-slate-300">Komunitas WP</span>
                        </div>
                    </div>
                </div>

                {{-- Card 1: Personal --}}
                <div class="arc-mobile-plan-card arc-card p-6 rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-[#121620] space-y-5" data-plan="personal">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xl font-medium text-slate-900 dark:text-white">Personal</h3>
                            <span class="arc-badge arc-badge-neutral">1 Domain</span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 font-normal">1 situs portofolio atau blog bisnis.</p>
                        <div class="mt-4 pb-4 border-b border-slate-100 dark:border-slate-800">
                            <div class="text-3xl font-medium tracking-tight text-slate-900 dark:text-white tabular-nums">Rp 199.000</div>
                            <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 font-normal">per tahun · 1 domain aktif</div>
                        </div>
                    </div>

                    <div>
                        <a href="{{ route('checkout.show', ['plan' => 'personal']) }}" class="arc-btn-secondary !text-xs w-full text-center !py-2.5">
                            Pilih Personal
                        </a>
                    </div>

                    <div class="space-y-2 pt-1 text-xs">
                        <div class="text-[11px] font-mono uppercase tracking-wider text-slate-400 dark:text-slate-500 font-medium pb-1">Spesifikasi Fitur Utama</div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">Domain WordPress aktif</span>
                            <span class="font-medium text-slate-900 dark:text-white font-mono-clean">1 domain</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">Masa aktif lisensi</span>
                            <span class="font-medium text-slate-900 dark:text-white">1 tahun (Tahunan)</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">Biaya perpanjangan tahunan</span>
                            <span class="font-medium text-slate-900 dark:text-white font-mono-clean">Rp 199.000 / thn</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">Jumlah bahasa target</span>
                            <span class="font-medium text-teal-700 dark:text-teal-400">Tanpa batas</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">WooCommerce &amp; Elementor</span>
                            <span class="text-teal-700 dark:text-teal-400 font-medium flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span>Tercakup</span>
                            </span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">SEO &amp; Slug URL UTF-8</span>
                            <span class="text-teal-700 dark:text-teal-400 font-medium flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span>Tercakup</span>
                            </span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">Auto-Update 1-klik di WP</span>
                            <span class="text-teal-700 dark:text-teal-400 font-medium flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span>Tercakup</span>
                            </span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">Agency White-Label</span>
                            <span class="text-slate-400">&minus;</span>
                        </div>
                        <div class="py-2 flex items-center justify-between">
                            <span class="text-slate-600 dark:text-slate-400">Saluran bantuan</span>
                            <span class="text-slate-600 dark:text-slate-300">Komunitas WP</span>
                        </div>
                    </div>
                </div>

                {{-- Card 2: Business (Featured) --}}
                <div class="arc-mobile-plan-card arc-card p-6 rounded-2xl border-2 border-slate-300 dark:border-slate-700 bg-white dark:bg-[#121620] space-y-5 shadow-xs" data-plan="business">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xl font-medium text-slate-900 dark:text-white">Business</h3>
                            <span class="arc-badge arc-badge-accent">Paling populer</span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 font-normal">Toko WooCommerce &amp; jaringan usaha.</p>
                        <div class="mt-4 pb-4 border-b border-slate-100 dark:border-slate-800">
                            <div class="text-3xl font-medium tracking-tight text-slate-900 dark:text-white tabular-nums">Rp 499.000</div>
                            <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 font-normal">per tahun · 5 domain aktif</div>
                        </div>
                    </div>

                    <div>
                        <a href="{{ route('checkout.show', ['plan' => 'business']) }}" class="arc-btn-primary !text-xs w-full text-center !py-2.5">
                            Pilih Business
                        </a>
                    </div>

                    <div class="space-y-2 pt-1 text-xs">
                        <div class="text-[11px] font-mono uppercase tracking-wider text-slate-400 dark:text-slate-500 font-medium pb-1">Spesifikasi Fitur Utama</div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">Domain WordPress aktif</span>
                            <span class="font-medium text-teal-700 dark:text-teal-400 font-mono-clean">5 domain</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">Masa aktif lisensi</span>
                            <span class="font-medium text-slate-900 dark:text-white">1 tahun (Tahunan)</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">Biaya perpanjangan tahunan</span>
                            <span class="font-medium text-slate-900 dark:text-white font-mono-clean">Rp 499.000 / thn</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">Jumlah bahasa target</span>
                            <span class="font-medium text-teal-700 dark:text-teal-400">Tanpa batas</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">WooCommerce &amp; Elementor</span>
                            <span class="text-teal-700 dark:text-teal-400 font-medium flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span>Tercakup</span>
                            </span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">SEO &amp; Slug URL UTF-8</span>
                            <span class="text-teal-700 dark:text-teal-400 font-medium flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span>Tercakup</span>
                            </span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">Auto-Update 1-klik di WP</span>
                            <span class="text-teal-700 dark:text-teal-400 font-medium flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span>Tercakup</span>
                            </span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">Agency White-Label</span>
                            <span class="text-slate-400">&minus;</span>
                        </div>
                        <div class="py-2 flex items-center justify-between">
                            <span class="text-slate-600 dark:text-slate-400">Saluran bantuan</span>
                            <span class="text-slate-600 dark:text-slate-300">Komunitas WP</span>
                        </div>
                    </div>
                </div>

                {{-- Card 3: Agency (Lifetime) --}}
                <div class="arc-mobile-plan-card p-6 rounded-2xl border-2 border-teal-500/80 dark:border-teal-500 bg-gradient-to-b from-teal-50/50 via-white to-white dark:from-teal-950/20 dark:via-[#121620] dark:to-[#121620] space-y-5 shadow-sm" data-plan="agency">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xl font-medium text-teal-950 dark:text-teal-100">Agency</h3>
                            <span class="arc-badge arc-badge-ok">Unlimited · Lifetime</span>
                        </div>
                        <p class="text-xs text-teal-800/80 dark:text-teal-300/80 mt-1 font-normal">Agensi, developer &amp; multi-klien.</p>
                        <div class="mt-4 pb-4 border-b border-teal-200/60 dark:border-teal-900/60">
                            <div class="text-3xl font-medium tracking-tight text-teal-950 dark:text-white tabular-nums">Rp 999.000</div>
                            <div class="text-xs text-teal-700 dark:text-teal-400 mt-1 font-normal">sekali bayar · Domain tanpa batas</div>
                        </div>
                    </div>

                    <div>
                        <a href="{{ route('checkout.show', ['plan' => 'agency']) }}" class="arc-btn-primary !text-xs w-full text-center !py-2.5 !bg-teal-700 hover:!bg-teal-800">
                            Pilih Agency
                        </a>
                    </div>

                    <div class="space-y-2 pt-1 text-xs">
                        <div class="text-[11px] font-mono uppercase tracking-wider text-teal-700/80 dark:text-teal-400 font-medium pb-1">Spesifikasi Fitur Utama</div>
                        <div class="py-2 flex items-center justify-between border-b border-teal-100 dark:border-teal-900/40">
                            <span class="text-slate-700 dark:text-slate-300">Domain WordPress aktif</span>
                            <span class="font-medium text-teal-800 dark:text-teal-300 font-mono-clean">Tanpa batas (Unlimited)</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-teal-100 dark:border-teal-900/40">
                            <span class="text-slate-700 dark:text-slate-300">Masa aktif lisensi</span>
                            <span class="font-medium text-teal-800 dark:text-teal-300">Seumur hidup (Lifetime)</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-teal-100 dark:border-teal-900/40">
                            <span class="text-slate-700 dark:text-slate-300">Biaya perpanjangan tahunan</span>
                            <span class="font-medium text-teal-800 dark:text-teal-300 font-mono-clean">Rp 0 (Sekali bayar)</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-teal-100 dark:border-teal-900/40">
                            <span class="text-slate-700 dark:text-slate-300">Jumlah bahasa target</span>
                            <span class="font-medium text-teal-800 dark:text-teal-300">Tanpa batas</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-teal-100 dark:border-teal-900/40">
                            <span class="text-slate-700 dark:text-slate-300">WooCommerce &amp; Elementor</span>
                            <span class="text-teal-800 dark:text-teal-300 font-medium flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span>Tercakup</span>
                            </span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-teal-100 dark:border-teal-900/40">
                            <span class="text-slate-700 dark:text-slate-300">SEO &amp; Slug URL UTF-8</span>
                            <span class="text-teal-800 dark:text-teal-300 font-medium flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span>Tercakup</span>
                            </span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-teal-100 dark:border-teal-900/40">
                            <span class="text-slate-700 dark:text-slate-300">Auto-Update 1-klik di WP</span>
                            <span class="text-teal-800 dark:text-teal-300 font-medium flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span>Tercakup</span>
                            </span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-teal-100 dark:border-teal-900/40">
                            <span class="text-slate-700 dark:text-slate-300">Agency White-Label</span>
                            <span class="text-teal-800 dark:text-teal-300 font-medium flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span>Aktif penuh</span>
                            </span>
                        </div>
                        <div class="py-2 flex items-center justify-between">
                            <span class="text-slate-700 dark:text-slate-300">Saluran bantuan</span>
                            <span class="font-medium text-teal-800 dark:text-teal-300">Prioritas VIP Agensi</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Dots & Navigation Indicator --}}
            <div class="flex items-center justify-center gap-1.5 pt-1">
                <button type="button" class="arc-mobile-dot h-1.5 rounded-full transition-all bg-teal-600 w-6" data-plan="free" aria-label="Lihat paket Free" data-active="true"></button>
                <button type="button" class="arc-mobile-dot h-1.5 rounded-full transition-all bg-slate-300 dark:bg-slate-700 w-1.5" data-plan="personal" aria-label="Lihat paket Personal" data-active="false"></button>
                <button type="button" class="arc-mobile-dot h-1.5 rounded-full transition-all bg-slate-300 dark:bg-slate-700 w-1.5" data-plan="business" aria-label="Lihat paket Business" data-active="false"></button>
                <button type="button" class="arc-mobile-dot h-1.5 rounded-full transition-all bg-slate-300 dark:bg-slate-700 w-1.5" data-plan="agency" aria-label="Lihat paket Agency" data-active="false"></button>
            </div>

            {{-- Link to Full Matrix on /harga --}}
            <div class="text-center pt-2">
                <a href="{{ route('pricing') }}#komparasi-lengkap" class="arc-btn-secondary !text-xs !py-2.5 w-full inline-flex items-center justify-center gap-1.5">
                    <span>Bandingkan seluruh 19+ fitur di matriks lengkap &rarr;</span>
                </a>
            </div>
        </div>

        {{-- Comparison Table Card (@uiarc/comparison-table - General Compact Version for Desktop / Tablet) --}}
        <div class="hidden md:block arc-plan-table-card arc-reveal" style="--arc-reveal-delay: 100ms;">
            <div class="arc-plan-table-scroller">
                <div class="arc-plan-table" role="table" aria-label="Tabel perbandingan umum paket lisensi MultiBasa">
                    {{-- Sticky Header Row: Plan Summary Cards as Column Headers --}}
                    <div class="arc-plan-head" role="rowgroup">
                        <div class="arc-plan-head-row" role="row">
                            <div class="arc-plan-head-feature" role="columnheader">
                                <span class="text-xs font-mono-clean text-slate-400 uppercase tracking-wider">Fitur Utama</span>
                            </div>

                            {{-- Column 0: Free --}}
                            <div class="arc-plan-head-cell" role="columnheader" data-col="free">
                                <div>
                                    <div class="flex items-center justify-between gap-2">
                                        <h3 class="text-lg font-medium text-slate-900">Free</h3>
                                        <span class="arc-badge arc-badge-neutral">Gratis</span>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-1 font-normal">Coba fitur atau website bilingual 1 bahasa target.</p>
                                    <div class="mt-4">
                                        <div class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900 tabular-nums">Rp 0</div>
                                        <div class="text-xs text-slate-500 mt-1 font-normal">gratis selamanya · Tanpa kartu kredit</div>
                                    </div>
                                </div>
                                <div class="mt-5">
                                    <a href="{{ route('download.free') }}" class="arc-btn-secondary !text-xs w-full text-center">
                                        Download Gratis
                                    </a>
                                </div>
                            </div>

                            {{-- Column 1: Personal --}}
                            <div class="arc-plan-head-cell" role="columnheader" data-col="personal">
                                <div>
                                    <h3 class="text-lg font-medium text-slate-900">Personal</h3>
                                    <p class="text-xs text-slate-500 mt-1 font-normal">1 situs portofolio atau blog bisnis.</p>
                                    <div class="mt-4">
                                        <div class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900 tabular-nums">Rp 199.000</div>
                                        <div class="text-xs text-slate-500 mt-1 font-normal">per tahun · 1 domain aktif</div>
                                    </div>
                                </div>
                                <div class="mt-5">
                                    <a href="{{ route('checkout.show', ['plan' => 'personal']) }}" class="arc-btn-secondary !text-xs w-full text-center">
                                        Pilih Personal
                                    </a>
                                </div>
                            </div>

                            {{-- Column 2: Business --}}
                            <div class="arc-plan-head-cell" role="columnheader" data-col="business">
                                <div>
                                    <div class="flex items-center justify-between gap-2">
                                        <h3 class="text-lg font-medium text-slate-900">Business</h3>
                                        <span class="arc-badge arc-badge-accent">Paling populer</span>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-1 font-normal">Toko WooCommerce & jaringan usaha.</p>
                                    <div class="mt-4">
                                        <div class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900 tabular-nums">Rp 499.000</div>
                                        <div class="text-xs text-slate-500 mt-1 font-normal">per tahun · 5 domain aktif</div>
                                    </div>
                                </div>
                                <div class="mt-5">
                                    <a href="{{ route('checkout.show', ['plan' => 'business']) }}" class="arc-btn-primary !text-xs w-full text-center">
                                        Pilih Business
                                    </a>
                                </div>
                            </div>

                            {{-- Column 3: Agency (Highlighted with [data-own]) --}}
                            <div class="arc-plan-head-cell" role="columnheader" data-col="agency" data-own="true">
                                <div>
                                    <div class="flex flex-wrap items-center justify-between gap-1.5">
                                        <h3 class="text-lg font-medium text-teal-950">Agency</h3>
                                        <span class="arc-badge arc-badge-ok !text-[10px] !px-1.5 !py-0.5 whitespace-nowrap">Unlimited · Lifetime</span>
                                    </div>
                                    <p class="text-xs text-teal-800/80 mt-1 font-normal">Agensi, developer & multi-klien.</p>
                                    <div class="mt-4">
                                        <div class="text-2xl sm:text-3xl font-medium tracking-tight text-teal-950 tabular-nums">Rp 999.000</div>
                                        <div class="text-xs text-teal-700 mt-1 font-normal">sekali bayar · Domain tanpa batas</div>
                                    </div>
                                </div>
                                <div class="mt-5">
                                    <a href="{{ route('checkout.show', ['plan' => 'agency']) }}" class="arc-btn-primary !text-xs w-full text-center !bg-teal-700 hover:!bg-teal-800">
                                        Pilih Agency
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Body Rows: Concise General Selection for Homepage --}}
                    <div role="rowgroup">
                        {{-- Row 1: Kuota Domain --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>Domain WordPress aktif</span>
                                <span class="arc-plan-hint">Situs terhubung bersamaan (termasuk localhost & staging)</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text">1 domain</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-val-text">1 domain</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-val-text">5 domain</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text text-teal-800 font-medium">Tanpa batas (Unlimited)</span>
                            </div>
                        </div>

                        {{-- Row 2: Siklus Tagihan --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>Masa aktif lisensi</span>
                                <span class="arc-plan-hint">Siklus durasi lisensi plugin</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text">Selamanya</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-val-text">1 tahun (Tahunan)</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-val-text">1 tahun (Tahunan)</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text text-teal-800 font-medium">Seumur hidup (Lifetime)</span>
                            </div>
                        </div>

                        {{-- Row 3: Biaya Perpanjangan --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>Biaya perpanjangan tahun berikutnya</span>
                                <span class="arc-plan-hint">Dibutuhkan untuk pembaruan & rilis fitur baru</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text">Rp 0 (Gratis)</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-val-text">Rp 199.000 / thn</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-val-text">Rp 499.000 / thn</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text text-teal-800 font-medium">Rp 0 (Sekali bayar)</span>
                            </div>
                        </div>

                        {{-- Row 4: Bahasa Target --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>Jumlah bahasa target aktif</span>
                                <span class="arc-plan-hint">Termasuk skrip RTL Arab, Korea, Jepang & aksara dunia</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text font-medium text-slate-700">1 bahasa target</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-val-text">Tanpa batas</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-val-text">Tanpa batas</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text text-teal-800 font-medium">Tanpa batas</span>
                            </div>
                        </div>

                        {{-- Row 5: WooCommerce & Elementor --}}
                        <div class="arc-plan-row" role="row" data-differs="false">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>WooCommerce HPOS & Elementor v3/v4</span>
                                <span class="arc-plan-hint">Katalog toko, variasi produk & layout page builder utuh</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                        </div>

                        {{-- Row 6: SEO & Slug URL --}}
                        <div class="arc-plan-row" role="row" data-differs="false">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>SEO Yoast, RankMath + Slug URL UTF-8</span>
                                <span class="arc-plan-hint">Standar Google Search Central hreflang & sitemap XML otomatis</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                        </div>

                        {{-- Row 7: Auto-Update 1-Klik --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>Pembaruan otomatis 1-klik di WP Admin</span>
                                <span class="arc-plan-hint">Pembaruan resmi tanpa harus unggah ulang file .zip secara manual</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text text-xs text-slate-400 font-normal">Manual (.zip)</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                        </div>

                        {{-- Row 8: Agency White-Label --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>Agency White-Label (Ganti Merek)</span>
                                <span class="arc-plan-hint">Ganti nama, logo, deskripsi & menu plugin di website klien</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-cross" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12" /></svg>
                                    <span class="sr-only">Tidak termasuk</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-cross" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12" /></svg>
                                    <span class="sr-only">Tidak termasuk</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-cross" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12" /></svg>
                                    <span class="sr-only">Tidak termasuk</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text text-teal-800 font-medium">✓ Aktif penuh</span>
                            </div>
                        </div>

                        {{-- Row 9: Prioritas Bantuan --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>Prioritas bantuan & saluran konsultasi</span>
                                <span class="arc-plan-hint">Dukungan teknis via WhatsApp & portal pelanggan resmi</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text text-xs text-slate-500 font-normal">Komunitas WP</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-val-text">Standar</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-val-text font-medium text-slate-800">Prioritas Cepat</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text font-medium text-teal-800">Prioritas VIP Agensi</span>
                            </div>
                        </div>
                    </div>

                    {{-- Banner Callout to Full Comparison on /harga --}}
                    <div class="p-4 sm:p-5 bg-slate-50/90 border-t border-[var(--border-subtle)] flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-2.5 text-xs text-slate-600 font-normal">
                            <span class="w-2 h-2 rounded-full bg-teal-600 shrink-0"></span>
                            <span>Mencakup seluruh 19+ kapabilitas teknis (Gettext .po/.mo, BYOK AI Gemini/DeepL, MySQL lokal, auto-update 1-klik).</span>
                        </div>
                        <a href="{{ route('pricing') }}#komparasi-lengkap" class="arc-btn-secondary !text-xs !py-1.5 inline-flex items-center gap-1.5 whitespace-nowrap shrink-0">
                            <span>Buka matriks lengkap 19+ fitur &rarr;</span>
                        </a>
                    </div>

                    {{-- Table Foot Row: Legend & Repeat CTAs --}}
                    <div role="rowgroup">
                        <div class="arc-plan-foot-row" role="row">
                            <div class="arc-plan-legend" role="cell">
                                <span>
                                    <svg class="arc-plan-check" style="width: 16px; height: 16px;" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    Tercakup
                                </span>
                                <span>
                                    <svg class="arc-plan-cross" style="width: 14px; height: 14px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12" /></svg>
                                    Tidak termasuk
                                </span>
                            </div>

                            <div class="arc-plan-foot-cell" role="cell" data-col="free">
                                <a href="{{ route('download.free') }}" class="arc-btn-secondary !text-xs w-full text-center">
                                    Download Gratis
                                </a>
                            </div>

                            <div class="arc-plan-foot-cell" role="cell" data-col="personal">
                                <a href="{{ route('checkout.show', ['plan' => 'personal']) }}" class="arc-btn-secondary !text-xs w-full text-center">
                                    Pilih Personal
                                </a>
                            </div>

                            <div class="arc-plan-foot-cell" role="cell" data-col="business">
                                <a href="{{ route('checkout.show', ['plan' => 'business']) }}" class="arc-btn-primary !text-xs w-full text-center">
                                    Pilih Business
                                </a>
                            </div>

                            <div class="arc-plan-foot-cell" role="cell" data-col="agency" data-own="true">
                                <a href="{{ route('checkout.show', ['plan' => 'agency']) }}" class="arc-btn-primary !text-xs w-full text-center !bg-teal-700 hover:!bg-teal-800">
                                    Pilih Agency
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <p id="planDiffLive" class="sr-only" aria-live="polite">Menampilkan seluruh fitur paket lisensi</p>
        </div>
    </div>
</section>

{{-- Band 6: Call to Action (@uiarc/cta-section) --}}
<section class="arc-cta pt-12 pb-16 sm:pt-16 sm:pb-20" aria-labelledby="cta-title">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        {{-- Centered Signature Closing Section --}}
        <div class="arc-cta-centered-wrap !py-0">
            <div class="arc-cta-centered">
                <h2 id="cta-title" class="arc-cta-title">
                    Mulai terjemahkan website WordPress Anda sekarang
                </h2>
                <p class="arc-cta-description">
                    Download edisi gratis langsung dalam 1 file .zip, atau aktifkan lisensi Pro untuk membuka kuota bahasa tanpa batas dan pembaruan otomatis langsung dari WP Admin.
                </p>
                <div class="arc-cta-actions">
                    <a href="{{ route('download.free') }}" class="arc-cta-link" data-variant="primary">
                        <span>Download gratis (.zip)</span>
                        <svg class="arc-cta-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                    </a>
                    <a href="{{ route('docs') }}" class="arc-cta-link" data-variant="secondary">
                        <span>Baca panduan 3 menit</span>
                    </a>
                </div>
                <div class="arc-cta-note">
                    <span class="arc-cta-faces" aria-hidden="true">
                        <img src="{{ asset('images/avatars/avatar-1.svg') }}" alt="" width="26" height="26">
                        <img src="{{ asset('images/avatars/avatar-2.svg') }}" alt="" width="26" height="26">
                        <img src="{{ asset('images/avatars/avatar-3.svg') }}" alt="" width="26" height="26">
                        <img src="{{ asset('images/avatars/avatar-4.svg') }}" alt="" width="26" height="26">
                    </span>
                    <span>100% data tersimpan di server sendiri &middot; Tanpa biaya langganan bulanan &middot; Lisensi GPLv2</span>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Band 7: Arc UI Frequently Asked Questions (@uiarc/faq-section) --}}
<section class="arc-faq py-16 lg:py-20 bg-white border-t border-[var(--border)]" id="faq" data-arc-faq data-variant="search" aria-labelledby="home-faq-title">
    <div class="arc-faq-stack">
        <div class="arc-faq-intro">
            <h2 id="home-faq-title" class="arc-faq-title">Pertanyaan yang sering diajukan</h2>
            <p class="arc-faq-description">Semua hal penting yang perlu Anda ketahui sebelum menggunakan atau menginstal plugin MultiBasa.</p>
        </div>

        {{-- Live Instant Search Field --}}
        <div class="arc-faq-search-row">
            <div class="arc-faq-search-box">
                <svg class="arc-faq-search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input
                    type="search"
                    class="arc-faq-search-input"
                    placeholder="Cari pertanyaan seputar biaya, WooCommerce, atau sistem BYOK..."
                    aria-label="Cari pertanyaan"
                >
            </div>
            <p class="arc-faq-result-count" aria-live="polite">6 pertanyaan</p>
        </div>

        {{-- FAQ Items List --}}
        <ul class="arc-faq-list" role="list">
            <li class="arc-faq-item" data-open data-category="Biaya">
                <h3 class="arc-faq-heading">
                    <button type="button" class="arc-faq-trigger" aria-expanded="true">
                        <span class="arc-faq-question">Apakah ada biaya bulanan berdasarkan jumlah kata yang diterjemahkan?</span>
                        <svg class="arc-faq-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                </h3>
                <div class="arc-faq-panel">
                    <div class="arc-faq-panel-inner">
                        <p class="arc-faq-answer">
                            Sama sekali tidak ada. MultiBasa menggunakan model Bring Your Own Key (BYOK) murni di mana Anda menghubungkan langsung API key resmi penyedia AI (Google Gemini, DeepL, atau OpenAI). Anda membayar langsung ke penyedia AI sesuai pemakaian token nyata tanpa markup harga atau sewa bulanan dari kami.
                        </p>
                    </div>
                </div>
            </li>

            <li class="arc-faq-item" data-category="Lisensi">
                <h3 class="arc-faq-heading">
                    <button type="button" class="arc-faq-trigger" aria-expanded="false">
                        <span class="arc-faq-question">Bagaimana jika masa aktif lisensi Pro saya telah habis?</span>
                        <svg class="arc-faq-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                </h3>
                <div class="arc-faq-panel">
                    <div class="arc-faq-panel-inner">
                        <p class="arc-faq-answer">
                            Seluruh hasil terjemahan yang telah tersimpan di database MySQL hosting Anda tetap berfungsi 100% normal tanpa batas waktu. Lisensi Pro hanya diperlukan jika Anda ingin terus menerima pembaruan versi baru, fitur tambahan, dan dukungan prioritas.
                        </p>
                    </div>
                </div>
            </li>

            <li class="arc-faq-item" data-category="Teknis">
                <h3 class="arc-faq-heading">
                    <button type="button" class="arc-faq-trigger" aria-expanded="false">
                        <span class="arc-faq-question">Apakah MultiBasa kompatibel dengan WooCommerce HPOS dan Elementor v4?</span>
                        <svg class="arc-faq-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                </h3>
                <div class="arc-faq-panel">
                    <div class="arc-faq-panel-inner">
                        <p class="arc-faq-answer">
                            Kompatibel penuh. MultiBasa dirancang secara eksplisit mendukung High-Performance Order Storage (HPOS) WooCommerce dan arsitektur Atomic props Elementor v4 tanpa mengubah tata letak layout atau merusak cache CSS builder.
                        </p>
                    </div>
                </div>
            </li>

            <li class="arc-faq-item" data-category="Umum">
                <h3 class="arc-faq-heading">
                    <button type="button" class="arc-faq-trigger" aria-expanded="false">
                        <span class="arc-faq-question">Apakah saya bisa mencoba MultiBasa secara gratis sebelum membeli?</span>
                        <svg class="arc-faq-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                </h3>
                <div class="arc-faq-panel">
                    <div class="arc-faq-panel-inner">
                        <p class="arc-faq-answer">
                            Tentu saja. Anda dapat mengunduh Edisi Gratis (Free Edition) dalam format 1 berkas .zip langsung dari website ini tanpa kartu kredit. Edisi gratis mendukung 1 bahasa target dengan seluruh modul terjemahan (Post, Page, WooCommerce, Elementor, dan SEO) aktif 100%.
                        </p>
                    </div>
                </div>
            </li>

            <li class="arc-faq-item" data-category="SEO">
                <h3 class="arc-faq-heading">
                    <button type="button" class="arc-faq-trigger" aria-expanded="false">
                        <span class="arc-faq-question">Bagaimana cara kerja penerjemahan slug URL dan SEO internasional?</span>
                        <svg class="arc-faq-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                </h3>
                <div class="arc-faq-panel">
                    <div class="arc-faq-panel-inner">
                        <p class="arc-faq-answer">
                            MultiBasa secara otomatis menerjemahkan slug URL ke aksara asli (termasuk huruf Arab, Hangul Korea, Kanji/Kana Jepang) yang bersih tanpa double percent-encoding di database, menyematkan tag hreflang sesuai standar Google Search Central, dan mengekspor sitemap XML per bahasa.
                        </p>
                    </div>
                </div>
            </li>

            <li class="arc-faq-item" data-category="Lisensi">
                <h3 class="arc-faq-heading">
                    <button type="button" class="arc-faq-trigger" aria-expanded="false">
                        <span class="arc-faq-question">Apa keuntungan utama dari paket Agency Lifetime?</span>
                        <svg class="arc-faq-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                </h3>
                <div class="arc-faq-panel">
                    <div class="arc-faq-panel-inner">
                        <p class="arc-faq-answer">
                            Paket Agency bersifat Unlimited domain (dapat diaktifkan di berapa pun jumlah situs klien Anda) dan berlaku seumur hidup (Lifetime) dengan sekali bayar tanpa perpanjangan tahunan. Anda juga mendapatkan modul Agency White-Label untuk menyematkan merek agensi Anda sendiri di dashboard klien.
                        </p>
                    </div>
                </div>
            </li>
        </ul>

        {{-- Empty Search Results State --}}
        <div class="arc-faq-empty" style="display: none;">
            <p>Tidak ada jawaban yang cocok dengan kata kunci pencarian Anda.</p>
            <button type="button" class="arc-faq-clear">Bersihkan pencarian</button>
        </div>

        {{-- Contact Reassurance Card (@uiarc/faq-section) --}}
        <a href="{{ route('contact') }}" class="arc-faq-contact">
            <span class="arc-faq-contact-text">
                <span>Masih memiliki pertanyaan teknis?</span>
                <span>Tim kami siap membantu via WhatsApp atau formulir kontak teknis.</span>
            </span>
            <svg class="arc-faq-contact-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="5" y1="12" x2="19" y2="12"></line>
                <polyline points="12 5 19 12 12 19"></polyline>
            </svg>
        </a>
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

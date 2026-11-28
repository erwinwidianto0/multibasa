@extends('layouts.app')

@section('title', __('home.page_title'))

@section('content')
@php
    $homeEn = is_english();
    $initialStudioSample = $homeEn
        ? [
            'url' => 'https://kopinusantara.id/en/product/gayo-coffee/',
            'cat' => 'Arabica Coffee · WooCommerce Store',
            'title' => 'Aceh Gayo Arabica Coffee Beans (Medium Roast)',
            'price' => '$9.50',
            'desc' => 'Harvested from the Gayo highlands at 1,500 masl with dark chocolate notes, warm spice, and a clean finish. Ideal for V60 and espresso.',
            'cta' => 'Add to cart',
            'hreflang' => 'hreflang="en-US"',
            'seoTitle' => 'Authentic Aceh Gayo Arabica Coffee Beans: Kopi Nusantara',
            'seoDesc' => 'Order freshly roasted Gayo Arabica beans direct from Aceh farmers. Fast nationwide and international shipping.',
        ]
        : [
            'url' => 'https://kopinusantara.id/produk/kopi-gayo/',
            'cat' => 'Kopi Arabika · Toko WooCommerce',
            'title' => 'Biji Kopi Arabika Gayo Aceh (Sangrai Medium)',
            'price' => 'Rp 145.000',
            'desc' => 'Dipetik dari dataran tinggi Gayo 1.500 mdpl dengan aroma cokelat hitam, rempah hangat, dan rasa bersih. Cocok untuk V60 maupun espresso.',
            'cta' => 'Tambah ke keranjang',
            'hreflang' => 'hreflang="id-ID"',
            'seoTitle' => 'Jual Kopi Arabika Gayo Aceh Asli: Kopi Nusantara',
            'seoDesc' => 'Pesan biji kopi Arabika Gayo sangrai segar langsung dari petani Aceh. Pengiriman cepat ke seluruh Indonesia.',
        ];
@endphp
{{-- Hero Section (@uiarc/hero-section Lumen Architecture) --}}
<section class="arc-hero">
    {{-- Ambient Studio Aura & Subtle Multilingual Backdrop --}}
    <div class="arc-hero-mesh" aria-hidden="true">
        <div class="arc-hero-lang-backdrop hidden lg:block">
            <svg class="arc-hero-meridian" viewBox="0 0 1280 440" fill="none" preserveAspectRatio="xMidYMin slice">
                <path d="M-40 310 C 210 120, 420 40, 640 40 C 860 40, 1070 120, 1320 310" stroke="currentColor" stroke-width="1" stroke-dasharray="4 6" />
                <path d="M60 390 C 280 210, 460 135, 640 135 C 820 135, 1000 210, 1220 390" stroke="currentColor" stroke-width="1" opacity="0.65" />
                <circle cx="172" cy="184" r="3" fill="currentColor" opacity="0.55" />
                <circle cx="1108" cy="184" r="3" fill="currentColor" opacity="0.55" />
            </svg>
            <span class="arc-hero-glyph" style="top: 78px; left: 4.5%;">Aa</span>
            <span class="arc-hero-glyph" style="top: 174px; left: 8.5%; font-size: 1.15rem;">あ</span>
            <span class="arc-hero-glyph" style="top: 274px; left: 3.5%; font-size: 1.2rem;">ع</span>
            <span class="arc-hero-glyph" style="top: 84px; right: 5%;">한</span>
            <span class="arc-hero-glyph" style="top: 182px; right: 8.5%; font-size: 1.15rem;">文</span>
            <span class="arc-hero-glyph" style="top: 280px; right: 4%;">É</span>
        </div>
    </div>

    {{-- Hero Copy with Staggered Entrance Animations --}}
    <div class="arc-hero-copy">
        {{-- Release Announcement Pill --}}
        <div class="arc-hero-rise arc-hero-delay-1">
            <a href="{{ lroute('features') }}" class="arc-hero-announcement group">
                <span>MultiBasa v{{ $latestRelease?->version ?? '1.0' }}<span class="hidden sm:inline"> {{ __('home.hero_release_stable') }}</span></span>
                <span class="text-slate-300" aria-hidden="true">&middot;</span>
                <span class="font-medium text-teal-800"><span class="sm:hidden">{{ __('home.hero_release_cta_short') }}</span><span class="hidden sm:inline">{{ __('home.hero_release_cta') }}</span></span>
                <svg class="w-3.5 h-3.5 arc-hero-arrow text-slate-400 group-hover:text-teal-800" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                </svg>
            </a>
        </div>

        {{-- Main Headline --}}
        <h1 class="arc-hero-title arc-hero-rise arc-hero-delay-2">
            {{ __('home.hero_title') }}
        </h1>

        {{-- Subtitle Description --}}
        <p class="arc-hero-description arc-hero-rise arc-hero-delay-3">
            {{ __('home.hero_subtitle') }}
        </p>

        {{-- Action Buttons --}}
        <div class="arc-hero-actions arc-hero-rise arc-hero-delay-4">
            <a href="{{ route('download.free') }}" class="arc-hero-action primary group">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                <span>{{ __('home.hero_btn_free') }}{{ $latestRelease ? ' · v'.$latestRelease->version : '' }}</span>
                <svg class="w-4 h-4 arc-hero-arrow text-teal-200 group-hover:text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                </svg>
            </a>
            <a href="{{ lroute('pricing') }}" class="arc-hero-action secondary group">
                <span>{{ __('home.hero_btn_pro') }}</span>
                <svg class="w-4 h-4 arc-hero-arrow text-slate-400 group-hover:text-slate-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                </svg>
            </a>
        </div>

        {{-- Meta Checklist --}}
        <ul class="arc-hero-meta arc-hero-rise arc-hero-delay-5">
            <li class="inline-flex items-center gap-1.5">
                <span class="text-teal-700 font-medium">&#10003;</span>
                <span>{{ __('home.hero_meta_1') }}</span>
            </li>
            <li class="inline-flex items-center gap-1.5">
                <span class="text-teal-700 font-medium">&#10003;</span>
                <span>{{ __('home.hero_meta_2') }}</span>
            </li>
            <li class="inline-flex items-center gap-1.5">
                <span class="text-teal-700 font-medium">&#10003;</span>
                <span>{{ __('home.hero_meta_3') }}</span>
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
            <div class="bg-slate-50/95 dark:bg-[#151924] border-b border-slate-200/80 dark:border-slate-800 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2 min-w-0">
                    <div class="hidden sm:flex items-center gap-1.5 bg-white dark:bg-[#121620] border border-slate-200/90 dark:border-slate-700/80 px-3 py-1 rounded-md text-xs font-mono-clean text-slate-600 dark:text-slate-300 shadow-2xs truncate max-w-[320px] md:max-w-[380px]">
                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        <span id="studio-url" class="truncate">{{ $initialStudioSample['url'] }}</span>
                    </div>
                </div>

                {{-- Studio Mode Tabs --}}
                <div class="arc-segmented-control" role="tablist" aria-label="{{ __('home.studio_mode_aria') }}">
                    <button type="button" data-studio-mode="preview" class="arc-segmented-control-item active" role="tab" aria-selected="true">
                        {{ __('home.studio_tab_live') }}
                    </button>
                    <button type="button" data-studio-mode="tokenizer" class="arc-segmented-control-item" role="tab" aria-selected="false">
                        {{ __('home.studio_tab_layout') }}
                    </button>
                    <button type="button" data-studio-mode="queue" class="arc-segmented-control-item" role="tab" aria-selected="false">
                        {{ __('home.studio_tab_bulk') }}
                    </button>
                </div>
            </div>

            {{-- Mode 1: Live Storefront Preview --}}
            <div id="studio-pane-preview" class="p-6 lg:p-8 space-y-6">
                {{-- Language Selector Pills --}}
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-4">
                    <div class="text-xs text-slate-500 font-normal">
                        {{ __('home.studio_preview_hint') }}
                    </div>
                    <div class="flex items-center gap-1.5" role="group" aria-label="{{ __('home.studio_lang_tablist_aria') }}">
                        <button type="button" data-demo-lang="id" aria-pressed="{{ ! $homeEn ? 'true' : 'false' }}" class="px-3 py-1 rounded-md text-xs {{ ! $homeEn ? 'font-medium bg-teal-800 text-white shadow-2xs' : 'font-normal text-slate-600 hover:text-slate-900 bg-slate-100' }}">{{ __('home.demo_btn_id') }}</button>
                        <button type="button" data-demo-lang="en" aria-pressed="{{ $homeEn ? 'true' : 'false' }}" class="px-3 py-1 rounded-md text-xs {{ $homeEn ? 'font-medium bg-teal-800 text-white shadow-2xs' : 'font-normal text-slate-600 hover:text-slate-900 bg-slate-100' }}">{{ __('home.demo_btn_en') }}</button>
                        <button type="button" data-demo-lang="ja" aria-pressed="false" class="px-3 py-1 rounded-md text-xs font-normal text-slate-600 hover:text-slate-900 bg-slate-100">{{ __('home.demo_btn_ja') }}</button>
                        <button type="button" data-demo-lang="ar" aria-pressed="false" class="px-3 py-1 rounded-md text-xs font-normal text-slate-600 hover:text-slate-900 bg-slate-100">{{ __('home.demo_btn_ar') }}</button>
                    </div>
                </div>

                {{-- Product Showcase Card --}}
                <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start" id="demo-card-box">
                    <div class="md:col-span-8 space-y-4">
                        <div>
                            <div class="text-xs font-medium text-teal-800" id="demo-cat">{{ $initialStudioSample['cat'] }}</div>
                            <h2 class="text-lg sm:text-xl font-medium text-slate-900 mt-1" id="demo-title">{{ $initialStudioSample['title'] }}</h2>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal" id="demo-desc">
                            {{ $initialStudioSample['desc'] }}
                        </p>
                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            <span class="inline-flex items-center px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-medium shadow-2xs" id="demo-cta">
                                {{ $initialStudioSample['cta'] }}
                            </span>
                            <span class="font-mono-clean text-xs text-slate-500 bg-slate-50 border border-slate-200/80 px-2.5 py-1 rounded" id="demo-hreflang">
                                {{ $initialStudioSample['hreflang'] }}
                            </span>
                        </div>
                    </div>
                    <div class="md:col-span-4 bg-slate-50/70 border border-slate-200/70 rounded-xl p-4 space-y-3">
                        <div class="text-xs font-medium text-slate-500">{{ __('home.demo_local_price') }}</div>
                        <div class="text-2xl font-medium text-slate-900 tabular-nums" id="demo-price">
                            {{ $initialStudioSample['price'] }}
                        </div>
                        <div class="border-t border-slate-200/70 pt-2.5 space-y-1">
                            <div class="text-[11px] font-medium text-slate-500">Google Search SERP</div>
                            <div class="text-xs font-medium text-teal-900 truncate" id="demo-seo-title">{{ $initialStudioSample['seoTitle'] }}</div>
                            <div class="text-[11px] text-slate-500 line-clamp-2 leading-relaxed" id="demo-seo-desc">{{ $initialStudioSample['seoDesc'] }}</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Mode 2: Layout Protection Side-by-Side View --}}
            <div id="studio-pane-tokenizer" class="p-6 lg:p-8 space-y-4 hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
                    <div class="text-xs font-medium text-slate-900 dark:text-white">{{ __('home.studio_tok_title') }}</div>
                    <span class="arc-badge arc-badge-ok">{{ __('home.studio_tok_badge') }}</span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-[#151924] border border-slate-200/80 dark:border-slate-800 space-y-2.5">
                        <div class="text-xs text-slate-500 dark:text-slate-400">{{ __('home.studio_tok_src_heading') }}</div>
                        <div class="text-base font-medium text-slate-900 dark:text-white">{{ __('home.studio_tok_src_h2') }}</div>
                        <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">{{ __('home.studio_tok_src_p') }}</p>
                        <span class="inline-flex items-center px-3 py-1.5 rounded-lg bg-slate-900 dark:bg-slate-700 text-white text-xs font-medium">{{ __('home.studio_tok_src_btn') }}</span>
                    </div>
                    <div class="p-4 rounded-xl bg-teal-50/40 dark:bg-teal-950/20 border border-teal-200/80 dark:border-teal-800/70 space-y-2.5">
                        <div class="text-xs text-teal-800 dark:text-teal-300 font-medium">{{ __('home.studio_tok_dst_heading') }}</div>
                        <div class="text-base font-medium text-slate-900 dark:text-white">{{ __('home.studio_tok_dst_h2') }}</div>
                        <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">{{ __('home.studio_tok_dst_p') }}</p>
                        <span class="inline-flex items-center px-3 py-1.5 rounded-lg bg-slate-900 dark:bg-teal-700 text-white text-xs font-medium">{{ __('home.studio_tok_dst_btn') }}</span>
                    </div>
                </div>
                <p class="text-xs text-slate-600 dark:text-slate-400 font-normal leading-relaxed">
                    {{ __('home.studio_tok_note') }}
                </p>
            </div>

            {{-- Mode 3: Bulk Translation Queue View --}}
            <div id="studio-pane-queue" class="p-6 lg:p-8 space-y-4 hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
                    <div class="text-xs font-medium text-slate-900 dark:text-white">{{ __('home.studio_q_title') }}</div>
                    <span class="arc-badge arc-badge-ok">{{ __('home.studio_q_running') }}</span>
                </div>
                <div class="space-y-3">
                    <div class="bg-slate-50 dark:bg-[#151924] border border-slate-200/80 dark:border-slate-800 rounded-xl p-4 space-y-2.5">
                        <div class="flex items-center justify-between text-xs font-medium text-slate-700 dark:text-slate-200">
                            <span>{{ __('home.studio_q_task') }}</span>
                            <span class="font-mono-clean text-teal-800 dark:text-teal-300">{{ __('home.studio_q_progress') }}</span>
                        </div>
                        <div class="w-full bg-slate-200 dark:bg-slate-800 h-2 rounded-full overflow-hidden">
                            <div class="bg-teal-700 arc-queue-progress h-2 rounded-full transition-all duration-500" style="width: 98%;"></div>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400">
                            <span>{{ __('home.studio_q_speed') }}</span>
                            <span>{{ __('home.studio_q_provider') }}</span>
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
                        {{ __('home.marquee_title') }}
                    </h2>
                </div>
                <p>
                    {{ __('home.marquee_subtitle') }}
                </p>
            </div>

            <div class="arc-marquee" role="region" aria-label="{{ __('home.marquee_aria') }}">
                <div class="arc-marquee-track" id="marqueeTrack">
                    @php
                        $brands = [
                            ['name' => 'WordPress 6.4–6.8+', 'icon' => 'wordpress.svg', 'color' => '#21759B'],
                            ['name' => 'WooCommerce', 'icon' => 'woocommerce.svg', 'color' => '#96588A'],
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
                                    <img src="{{ asset('images/logos/' . $b['icon']) }}" alt="" aria-hidden="true" width="24" height="24" loading="lazy" decoding="async" draggable="false">
                                </span>
                                <span class="arc-marquee-name">{{ $b['name'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <ul class="arc-marquee-brand-list" aria-hidden="true">
                        @foreach($brands as $b)
                            <li class="arc-marquee-brand">
                                <span class="arc-marquee-mark" style="color: {{ $b['color'] }}">
                                    <img src="{{ asset('images/logos/' . $b['icon']) }}" alt="" aria-hidden="true" width="24" height="24" loading="lazy" decoding="async" draggable="false">
                                </span>
                                <span class="arc-marquee-name">{{ $b['name'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <div class="arc-marquee-footer">
                <button type="button" class="arc-btn-ghost !text-xs !py-1 !px-2.5 !gap-1.5" id="marqueePauseBtn" aria-label="{{ __('home.marquee_pause_aria') }}">
                    <svg class="w-3.5 h-3.5 pause-icon text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <rect x="6" y="4" width="4" height="16" rx="1" />
                        <rect x="14" y="4" width="4" height="16" rx="1" />
                    </svg>
                    <svg class="w-3.5 h-3.5 play-icon hidden text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <polygon points="5 3 19 12 5 21 5 3" />
                    </svg>
                    <span id="marqueePauseText" class="text-slate-500 font-medium text-xs">{{ __('home.marquee_pause_btn') }}</span>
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
                    'crumb' => __('home.tour1_crumb'),
                    'img' => asset('images/plugin-screens/live-editor.png'),
                    'title' => __('home.tour1_title'),
                    'desc' => __('home.tour1_desc'),
                    'meta' => 'MultiBasa Live',
                    'status' => __('home.tour1_status'),
                    'points' => [
                        __('home.tour1_pt1'),
                        __('home.tour1_pt2'),
                        __('home.tour1_pt3'),
                        __('home.tour1_pt4'),
                    ],
                ],
                [
                    'key' => 'bulk-translate',
                    'crumb' => __('home.tour2_crumb'),
                    'img' => asset('images/plugin-screens/bulk-translate.png'),
                    'title' => __('home.tour2_title'),
                    'desc' => __('home.tour2_desc'),
                    'meta' => __('home.tour2_meta'),
                    'status' => __('home.tour2_status'),
                    'points' => [
                        __('home.tour2_pt1'),
                        __('home.tour2_pt2'),
                        __('home.tour2_pt3'),
                        __('home.tour2_pt4'),
                    ],
                ],
                [
                    'key' => 'languages-seo',
                    'crumb' => __('home.tour3_crumb'),
                    'img' => asset('images/plugin-screens/languages-seo.png'),
                    'title' => __('home.tour3_title'),
                    'desc' => __('home.tour3_desc'),
                    'meta' => __('home.tour3_meta'),
                    'status' => '/id/ · /ja/ · /ko/ · /ar/ RTL',
                    'points' => [
                        __('home.tour3_pt1'),
                        __('home.tour3_pt2'),
                        __('home.tour3_pt3'),
                        __('home.tour3_pt4'),
                    ],
                ],
                [
                    'key' => 'gettext-theme',
                    'crumb' => __('home.tour4_crumb'),
                    'img' => asset('images/plugin-screens/gettext-theme.png'),
                    'title' => __('home.tour4_title'),
                    'desc' => __('home.tour4_desc'),
                    'meta' => __('home.tour4_meta'),
                    'status' => 'WP Core · WooCommerce · Elementor',
                    'points' => [
                        __('home.tour4_pt1'),
                        __('home.tour4_pt2'),
                        __('home.tour4_pt3'),
                        __('home.tour4_pt4'),
                    ],
                ],
                [
                    'key' => 'providers-ai',
                    'crumb' => __('home.tour5_crumb'),
                    'img' => asset('images/plugin-screens/providers-ai.png'),
                    'title' => __('home.tour5_title'),
                    'desc' => __('home.tour5_desc'),
                    'meta' => __('home.tour5_meta'),
                    'status' => 'Gemini · DeepL · OpenAI · Groq',
                    'points' => [
                        __('home.tour5_pt1'),
                        __('home.tour5_pt2'),
                        __('home.tour5_pt3'),
                        __('home.tour5_pt4'),
                    ],
                ],
                [
                    'key' => 'switcher',
                    'crumb' => __('home.tour6_crumb'),
                    'img' => asset('images/plugin-screens/switcher.png'),
                    'title' => __('home.tour6_title'),
                    'desc' => __('home.tour6_desc'),
                    'meta' => __('home.tour6_meta'),
                    'status' => __('home.tour6_status'),
                    'points' => [
                        __('home.tour6_pt1'),
                        __('home.tour6_pt2'),
                        __('home.tour6_pt3'),
                        __('home.tour6_pt4'),
                    ],
                ],
            ];
        @endphp

        <div class="arc-tour" data-arc-tour style="--tour-progress: 0.08;">
            {{-- Editorial Header (Left Top on Desktop, Top on Mobile) --}}
            <div class="arc-tour-head">
                <h2 class="arc-section-title arc-reveal" style="--arc-reveal-delay: 0ms;">{{ __('home.tour_heading') }}</h2>
                <p class="arc-tour-lead arc-reveal" style="--arc-reveal-delay: 80ms;">{{ __('home.tour_subtitle') }}</p>
            </div>

            {{-- Numbered 01-06 Feature Accordion List (Left Bottom on Desktop, Bottom on Mobile) --}}
            <div class="arc-tour-list-wrap arc-reveal" style="--arc-reveal-delay: 160ms;">
                <div class="arc-tour-list" role="tablist" aria-orientation="vertical" aria-label="{{ __('home.tour_list_aria') }}">
                    @foreach($pluginTourItems as $index => $item)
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
                            <span class="arc-tour-detail" aria-hidden="{{ $index === 0 ? 'false' : 'true' }}">
                                <span class="arc-tour-detail-inner">
                                    <span class="arc-tour-progress" aria-hidden="true">
                                        <span class="arc-tour-progress-fill"></span>
                                    </span>
                                    <span class="arc-tour-detail-body">
                                        <span class="arc-tour-desc block">{{ $item['desc'] }}</span>
                                        <span class="arc-tour-points">
                                            @foreach(array_slice($item['points'], 0, 3) as $pt)
                                                <span class="arc-tour-point">
                                                    <span class="arc-tour-check" aria-hidden="true">&#10003;</span>
                                                    <span>{{ $pt }}</span>
                                                </span>
                                            @endforeach
                                        </span>
                                    </span>
                                </span>
                            </span>
                        </button>
                    @endforeach
                </div>

                <div class="arc-tour-more">
                    <a href="{{ lroute('features') }}" class="arc-section-link">
                        <span>{{ __('home.tour_see_all_features') }}</span>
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
                                <span class="arc-illus-label">{{ __('home.scene1_label') }}</span>
                                <div class="arc-illus-seg" role="group" aria-label="{{ __('home.scene1_viewport_aria') }}">
                                    <button type="button" class="arc-illus-seg-btn active" data-illus-viewport="desktop" aria-pressed="true">Desktop</button>
                                    <button type="button" class="arc-illus-seg-btn" data-illus-viewport="tablet" aria-pressed="false">Tablet</button>
                                    <button type="button" class="arc-illus-seg-btn" data-illus-viewport="mobile" aria-pressed="false">Mobile</button>
                                </div>
                            </div>
                            <div class="arc-illus-browser" data-illus-live-canvas data-viewport="desktop">
                                <div class="arc-illus-site-nav">
                                    <span class="arc-illus-site-brand">Kopi Nusantara</span>
                                    <div class="arc-illus-site-links">
                                        <span>{{ __('nav.home') }}</span>
                                        <span>{{ __('home.scene1_nav_catalog') }}</span>
                                        <span>{{ __('nav.contact') }}</span>
                                    </div>
                                </div>
                                <div class="arc-illus-selection">
                                    <span class="arc-illus-tag font-mono-clean">h1 · {{ __('home.scene1_selected') }}</span>
                                    <div class="arc-illus-heading">ガヨ・アラビカコーヒー</div>
                                    <div class="arc-illus-subline">{{ __('home.scene1_subline') }}</div>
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
                                        <span class="arc-illus-chip-teal">{{ __('home.scene1_manual_lock') }}</span>
                                        <span class="arc-illus-muted">{{ __('home.scene1_saved') }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Scene 02: Bulk Translate & Side-by-Side Editor --}}
                        <div class="arc-tour-scene" id="arc-tour-panel-1" role="tabpanel" aria-labelledby="arc-tour-tab-1" data-tour-scene="1" data-active="false" aria-hidden="true">
                            <div class="arc-illus-stack">
                                <div class="arc-illus-card">
                                    <div class="arc-illus-card-head">
                                        <span>{{ __('home.scene2_queue_title') }}</span>
                                        <span class="arc-illus-muted font-mono-clean">{{ __('home.scene2_3_items') }}</span>
                                    </div>
                                    <div class="arc-illus-table">
                                        <div class="arc-illus-tr is-selected">
                                            <span class="arc-illus-name">Kopi Arabika Gayo</span>
                                            <span class="arc-illus-type">{{ __('home.scene2_type_woo') }}</span>
                                            <span class="arc-illus-chip-teal font-mono-clean">{{ __('home.scene2_8_langs') }}</span>
                                        </div>
                                        <div class="arc-illus-tr">
                                            <span class="arc-illus-name">{{ __('home.scene2_row2_name') }}</span>
                                            <span class="arc-illus-type">{{ __('home.scene2_type_elem') }}</span>
                                            <span class="arc-illus-chip-neutral font-mono-clean">{{ __('home.scene2_ai_saved') }}</span>
                                        </div>
                                        <div class="arc-illus-tr">
                                            <span class="arc-illus-name">{{ __('home.scene2_row3_name') }}</span>
                                            <span class="arc-illus-type">{{ __('home.scene2_type_page') }}</span>
                                            <span class="arc-illus-chip-teal font-mono-clean">{{ __('home.scene2_manual_lock') }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="arc-illus-card">
                                    <div class="arc-illus-card-head">
                                        <span>{{ __('home.scene2_split_head') }}</span>
                                        <button type="button" class="arc-illus-lock-btn" data-illus-lock-btn aria-pressed="true">
                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                                            <span data-illus-lock-label>{{ __('home.scene2_lock_label') }}</span>
                                        </button>
                                    </div>
                                    <div class="arc-illus-split">
                                        <div class="arc-illus-pane">
                                            <span class="arc-illus-pane-label font-mono-clean">ID · {{ __('home.scene2_src_lang') }}</span>
                                            <p class="arc-illus-pane-text">Sangrai segar dari <code class="arc-illus-code">&lt;strong&gt;</code>Kopi Nusantara<code class="arc-illus-code">&lt;/strong&gt;</code> Aceh.</p>
                                        </div>
                                        <div class="arc-illus-pane is-target">
                                            <span class="arc-illus-pane-label font-mono-clean">EN · {{ __('home.scene2_dst_lang') }}</span>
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
                                    <span class="arc-illus-url-label">{{ __('home.scene3_orig_url') }}</span>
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
                                    <span class="font-mono-clean">{{ __('home.scene4_extract') }}</span>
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
                                    <span class="font-mono-clean">{{ __('home.scene4_compile') }}</span>
                                </div>

                                <div class="arc-illus-output-box">
                                    <div class="arc-illus-output-files font-mono-clean">
                                        <span class="arc-illus-code">.mo</span>
                                        <span>+</span>
                                        <span class="arc-illus-code">.l10n.php</span>
                                        <span class="arc-illus-output-path">/wp-content/languages/multibasa/</span>
                                    </div>
                                    <span class="arc-illus-chip-teal">{{ __('home.scene4_safe_update') }}</span>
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
                                            <div class="arc-illus-wp-title">{{ __('home.scene5_wp_db') }}</div>
                                            <div class="arc-illus-wp-sub font-mono-clean">{{ __('home.scene5_aes') }}</div>
                                        </div>
                                    </div>
                                    <div class="arc-illus-direct-link">
                                        <span class="arc-illus-direct-line"></span>
                                        <span class="arc-illus-direct-badge">{{ __('home.scene5_direct') }}</span>
                                    </div>
                                </div>

                                <div class="arc-illus-providers-grid" role="group" aria-label="{{ __('home.scene5_provider_aria') }}">
                                    <button type="button" class="arc-illus-provider-btn is-selected" data-illus-provider="gemini" data-illus-model="{{ __('home.scene5_model_gemini') }}" aria-pressed="true">
                                        <img src="{{ asset('images/logos/gemini.svg') }}" alt="" width="18" height="18">
                                        <span>Google Gemini</span>
                                    </button>
                                    <button type="button" class="arc-illus-provider-btn" data-illus-provider="deepl" data-illus-model="{{ __('home.scene5_model_deepl') }}" aria-pressed="false">
                                        <img src="{{ asset('images/logos/deepl.svg') }}" alt="" width="18" height="18">
                                        <span>DeepL API</span>
                                    </button>
                                    <button type="button" class="arc-illus-provider-btn" data-illus-provider="openai" data-illus-model="{{ __('home.scene5_model_openai') }}" aria-pressed="false">
                                        <img src="{{ asset('images/logos/openai.svg') }}" alt="" width="18" height="18">
                                        <span>OpenAI / Groq</span>
                                    </button>
                                    <button type="button" class="arc-illus-provider-btn" data-illus-provider="libre" data-illus-model="{{ __('home.scene5_model_libre') }}" aria-pressed="false">
                                        <svg class="w-[18px] h-[18px] text-slate-700 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M5.25 14.25h13.5m-13.5 0a3 3 0 01-3-3m3 3a3 3 0 100 6h13.5a3 3 0 100-6m-16.5-3a3 3 0 013-3h13.5a3 3 0 013 3m-19.5 0a4.5 4.5 0 01.9-2.7L5.737 5.1a3.375 3.375 0 012.7-1.35h7.126c1.062 0 2.062.5 2.7 1.35l2.587 3.45a4.5 4.5 0 01.9 2.7m0 0a3 3 0 01-3 3m0 3h.008v.008h-.008v-.008zm0-6h.008v.008h-.008v-.008z"/></svg>
                                        <span>LibreTranslate</span>
                                    </button>
                                </div>

                                <div class="arc-illus-byok-foot">
                                    <span class="font-mono-clean text-slate-600" data-illus-model-display>{{ __('home.scene5_model_gemini') }}</span>
                                    <div class="arc-illus-voices" role="group" aria-label="{{ __('home.scene5_voice_aria') }}">
                                        <button type="button" class="arc-illus-voice-btn is-selected" data-illus-voice="{{ __('home.scene5_voice_pro') }}" aria-pressed="true">{{ __('home.scene5_voice_pro') }}</button>
                                        <button type="button" class="arc-illus-voice-btn" data-illus-voice="{{ __('home.scene5_voice_friendly') }}" aria-pressed="false">{{ __('home.scene5_voice_friendly') }}</button>
                                        <button type="button" class="arc-illus-voice-btn" data-illus-voice="{{ __('home.scene5_voice_tech') }}" aria-pressed="false">{{ __('home.scene5_voice_tech') }}</button>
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
                                        <div class="arc-illus-seg" role="group" aria-label="{{ __('home.scene6_theme_aria') }}">
                                            <button type="button" class="arc-illus-seg-btn active" data-illus-theme="light" aria-pressed="true">{{ __('home.scene6_light') }}</button>
                                            <button type="button" class="arc-illus-seg-btn" data-illus-theme="dark" aria-pressed="false">{{ __('home.scene6_dark') }}</button>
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
                                        <span>{{ __('home.scene6_glossary_title') }}</span>
                                        <span class="arc-illus-chip-teal">{{ __('home.scene6_locked') }}</span>
                                    </div>
                                    <div class="arc-illus-glossary-list">
                                        <div class="arc-illus-gloss-item">
                                            <span class="arc-illus-gloss-term">Kopi Nusantara</span>
                                            <span class="arc-illus-gloss-note font-mono-clean">ID = EN = JA</span>
                                        </div>
                                        <div class="arc-illus-gloss-item">
                                            <span class="arc-illus-gloss-term">MultiBasa</span>
                                            <span class="arc-illus-gloss-note font-mono-clean">{{ __('home.scene6_keep_intact') }}</span>
                                        </div>
                                        <div class="arc-illus-gloss-item">
                                            <span class="arc-illus-gloss-term">Kopi Gayo Aceh</span>
                                            <span class="arc-illus-gloss-note font-mono-clean">{{ __('home.scene6_dont_change') }}</span>
                                        </div>
                                    </div>
                                    <p class="arc-illus-gloss-foot">{{ __('home.scene6_glossary_foot') }}</p>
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
                            <span>{{ __('home.tour_see_real_ui') }}</span>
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
            <img id="arcQuickLookImg" alt="">
            <button type="button" class="arc-ui-card-close" data-quicklook-close aria-label="{{ __('home.ql_close_aria') }}">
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
                <div class="text-xs font-medium text-slate-900 mb-3">{{ __('home.ql_points_title') }}</div>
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
                {{ __('home.compare_title') }}
            </h2>
            <p class="arc-section-lead arc-reveal mt-5 sm:mt-6" style="--arc-reveal-delay: 80ms;">
                {{ __('home.compare_subtitle') }}
            </p>
        </div>

        {{-- Comparison Table Card (@uiarc/comparison-table) --}}
        <div class="arc-compare-table-card arc-reveal" style="--arc-reveal-delay: 100ms;">
            <div class="flex items-center justify-between text-xs text-slate-500 font-mono-clean px-4 py-2 border-b border-slate-100 md:hidden bg-slate-50/60">
                <span>{{ __('about.compare_mobile_label') }}</span>
                <span>{{ __('about.compare_mobile_swipe') }} &rarr;</span>
            </div>

            <div class="arc-compare-table-scroller">
                <table class="arc-compare-table">
                    <thead>
                        <tr>
                            <th class="col-feature" scope="col">
                                <div class="space-y-1">
                                    <span class="text-xs text-slate-500 dark:text-slate-400 block">{{ __('about.col_param') }}</span>
                                    <span class="text-sm font-medium text-slate-900 dark:text-white block">{{ __('about.col_aspect') }}</span>
                                </div>
                            </th>
                            <th class="col-saas" scope="col">
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="arc-compare-model-pill saas font-mono-clean shrink-0 whitespace-nowrap">{{ __('about.saas_pill') }}</span>
                                        <span class="text-xs text-slate-500 dark:text-slate-400 font-mono-clean shrink-0 whitespace-nowrap">{{ __('about.saas_cost_tag') }}</span>
                                    </div>
                                    <span class="text-sm sm:text-base font-medium text-slate-900 dark:text-white block">{{ __('about.saas_title') }}</span>
                                </div>
                            </th>
                            <th class="col-multibasa" scope="col">
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="arc-compare-pill-hero font-mono-clean shrink-0 whitespace-nowrap">{{ __('about.mb_pill') }}</span>
                                        <span class="text-xs text-teal-800 dark:text-teal-300 font-mono-clean font-medium shrink-0 whitespace-nowrap">{{ __('about.mb_asset_tag') }}</span>
                                    </div>
                                    <span class="text-sm sm:text-base font-medium text-teal-950 dark:text-teal-100 block">{{ __('about.mb_title') }}</span>
                                </div>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {{-- Row 1: Model Biaya --}}
                        <tr>
                            <td class="col-feature">
                                <div class="font-medium text-slate-900 text-sm">{{ __('about.row1_feature') }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">{{ __('about.row1_sub') }}</div>
                            </td>
                            <td class="col-saas">
                                <div class="flex items-start gap-3">
                                    <span class="arc-compare-icon saas" aria-hidden="true">
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </span>
                                    <div class="arc-compare-item-body">
                                        <div class="arc-compare-item-title">{{ __('about.row1_saas_title') }}</div>
                                        <div class="arc-compare-item-desc">{{ __('about.row1_saas_desc') }}</div>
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
                                            <div class="arc-compare-item-title !mb-0">{{ __('about.row1_mb_title') }}</div>
                                            <span class="arc-compare-chip">{{ __('about.row1_mb_chip') }}</span>
                                        </div>
                                        <div class="arc-compare-item-desc">{{ __('about.row1_mb_desc') }}</div>
                                    </div>
                                </div>
                            </td>
                        </tr>

                        {{-- Row 2: Kepemilikan Data --}}
                        <tr>
                            <td class="col-feature">
                                <div class="font-medium text-slate-900 text-sm">{{ __('about.row2_feature') }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">{{ __('about.row2_sub') }}</div>
                            </td>
                            <td class="col-saas">
                                <div class="flex items-start gap-3">
                                    <span class="arc-compare-icon saas" aria-hidden="true">
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </span>
                                    <div class="arc-compare-item-body">
                                        <div class="arc-compare-item-title">{{ __('about.row2_saas_title') }}</div>
                                        <div class="arc-compare-item-desc">{{ __('about.row2_saas_desc') }}</div>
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
                                            <div class="arc-compare-item-title !mb-0">{{ __('about.row2_mb_title') }}</div>
                                            <span class="arc-compare-chip">{{ __('about.row2_mb_chip') }}</span>
                                        </div>
                                        <div class="arc-compare-item-desc">{{ __('about.row2_mb_desc') }}</div>
                                    </div>
                                </div>
                            </td>
                        </tr>

                        {{-- Row 3: Performa SEO --}}
                        <tr>
                            <td class="col-feature">
                                <div class="font-medium text-slate-900 text-sm">{{ __('about.row3_feature') }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">{{ __('about.row3_sub') }}</div>
                            </td>
                            <td class="col-saas">
                                <div class="flex items-start gap-3">
                                    <span class="arc-compare-icon saas" aria-hidden="true">
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </span>
                                    <div class="arc-compare-item-body">
                                        <div class="arc-compare-item-title">{{ __('about.row3_saas_title') }}</div>
                                        <div class="arc-compare-item-desc">{{ __('about.row3_saas_desc') }}</div>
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
                                            <div class="arc-compare-item-title !mb-0">{{ __('about.row3_mb_title') }}</div>
                                            <span class="arc-compare-chip">{{ __('about.row3_mb_chip') }}</span>
                                        </div>
                                        <div class="arc-compare-item-desc">{{ __('about.row3_mb_desc') }}</div>
                                    </div>
                                </div>
                            </td>
                        </tr>

                        {{-- Row 4: Kelangsungan Lisensi --}}
                        <tr>
                            <td class="col-feature">
                                <div class="font-medium text-slate-900 text-sm">{{ __('about.row4_feature') }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">{{ __('about.row4_sub') }}</div>
                            </td>
                            <td class="col-saas">
                                <div class="flex items-start gap-3">
                                    <span class="arc-compare-icon saas" aria-hidden="true">
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </span>
                                    <div class="arc-compare-item-body">
                                        <div class="arc-compare-item-title">{{ __('about.row4_saas_title') }}</div>
                                        <div class="arc-compare-item-desc">{{ __('about.row4_saas_desc') }}</div>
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
                                            <div class="arc-compare-item-title !mb-0">{{ __('about.row4_mb_title') }}</div>
                                            <span class="arc-compare-chip">{{ __('about.row4_mb_chip') }}</span>
                                        </div>
                                        <div class="arc-compare-item-desc">{{ __('about.row4_mb_desc') }}</div>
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
                                        {{ __('about.legend_asset') }}
                                    </span>
                                    <span>
                                        <span class="inline-flex items-center justify-center w-3.5 h-3.5 rounded-full bg-slate-100 border border-slate-300 text-slate-500">
                                            <svg class="w-2 h-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </span>
                                        {{ __('about.legend_saas') }}
                                    </span>
                                </div>
                            </td>
                            <td class="col-saas">
                                <span class="text-xs text-slate-500 font-normal">{{ __('about.tfoot_saas_note') }}</span>
                            </td>
                            <td class="col-multibasa">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div>
                                        <div class="text-xs text-teal-950 font-medium">{{ __('about.tfoot_mb_title') }}</div>
                                        <div class="text-[11px] text-teal-800/80 font-normal">{{ __('about.tfoot_mb_sub') }}</div>
                                    </div>
                                    <a href="#harga" class="arc-btn-primary !text-xs !py-2 !px-4 !w-auto inline-flex items-center gap-1.5 shadow-sm">
                                        <span>{{ __('about.choose_plan_cta') }}</span>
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
@php
    $homePlansBySlug = ($plans ?? collect())->keyBy('slug');
    $hpFree = $homePlansBySlug->get('free');
    $hpPersonal = $homePlansBySlug->get('personal');
    $hpBusiness = $homePlansBySlug->get('business');
    $hpAgency = $homePlansBySlug->get('agency');
    $homeLocale = current_locale();

    $freePriceLabel = $hpFree ? $hpFree->formattedPrice($homeLocale) : ($homeLocale === 'en' ? '$0' : 'Rp 0');
    $personalPriceLabel = $hpPersonal ? $hpPersonal->formattedPrice($homeLocale) : ($homeLocale === 'en' ? '$19' : 'Rp 199.000');
    $businessPriceLabel = $hpBusiness ? $hpBusiness->formattedPrice($homeLocale) : ($homeLocale === 'en' ? '$49' : 'Rp 499.000');
    $agencyPriceLabel = $hpAgency ? $hpAgency->formattedPrice($homeLocale) : ($homeLocale === 'en' ? '$99' : 'Rp 999.000');

    $freePlanName = $hpFree ? $hpFree->localizedName($homeLocale) : 'Free';
    $personalPlanName = $hpPersonal ? $hpPersonal->localizedName($homeLocale) : 'Personal';
    $businessPlanName = $hpBusiness ? $hpBusiness->localizedName($homeLocale) : 'Business';
    $agencyPlanName = $hpAgency ? $hpAgency->localizedName($homeLocale) : 'Agency';

    $pricingAnchorUrl = lroute('pricing') . '#komparasi-lengkap';
@endphp
<section class="bg-white border-y border-[var(--border)] py-20 lg:py-24" id="harga">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        {{-- Section Editorial Header with Differences Toggle & Full Comparison Link --}}
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-10 lg:mb-12">
            <div class="max-w-2xl">
                <h2 class="arc-section-title arc-reveal" style="--arc-reveal-delay: 0ms;">
                    {{ __('home.pricing_heading') }}
                </h2>
                <p class="arc-section-lead arc-reveal mt-5 sm:mt-6" style="--arc-reveal-delay: 80ms;">
                    {{ __('home.pricing_lead') }}
                </p>
            </div>

            {{-- Differences-Only Switch Control & Link to Full Table --}}
            <div class="hidden sm:flex flex-wrap items-center gap-4 arc-reveal" style="--arc-reveal-delay: 120ms;">
                <label class="arc-plan-toggle" title="{{ __('home.diff_only_title') }}">
                    <span>{{ __('home.diff_only_label') }}</span>
                    <input type="checkbox" role="switch" id="planDiffToggle" aria-label="{{ __('home.diff_only_aria') }}" />
                    <span class="arc-plan-switch" aria-hidden="true">
                        <span class="arc-plan-thumb"></span>
                    </span>
                </label>
                <a href="{{ $pricingAnchorUrl }}" class="text-xs text-teal-800 hover:text-teal-900 font-medium inline-flex items-center gap-1.5 transition-colors">
                    <span>{{ __('home.compare_all_features') }}</span>
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                </a>
            </div>
        </div>

        {{-- Mobile Plan Showcase (Dedicated Swipeable Carousel + Segmented Switcher for Mobile Screens) --}}
        <div class="block md:hidden arc-reveal space-y-5" id="mobilePricingShowcase" style="--arc-reveal-delay: 100ms;">
            {{-- Segmented Plan Switcher --}}
            <div class="bg-slate-100 dark:bg-[#151924] p-1 rounded-2xl flex items-center justify-between border border-slate-200/80 dark:border-slate-800 arc-mobile-plan-tabs" role="tablist" aria-label="{{ __('home.mobile_tabs_aria') }}">
                <button type="button" class="arc-mobile-plan-tab flex-1 py-2 px-1 text-center rounded-xl text-xs font-medium transition-all text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white" data-plan="free" role="tab" aria-selected="true">
                    <span>{{ $freePlanName }}</span>
                </button>
                <button type="button" class="arc-mobile-plan-tab flex-1 py-2 px-1 text-center rounded-xl text-xs font-medium transition-all text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white" data-plan="personal" role="tab" aria-selected="false">
                    <span>{{ $personalPlanName }}</span>
                </button>
                <button type="button" class="arc-mobile-plan-tab flex-1 py-2 px-1 text-center rounded-xl text-xs font-medium transition-all text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white relative" data-plan="business" role="tab" aria-selected="false">
                    <span>{{ $businessPlanName }}</span>
                    <span class="w-1.5 h-1.5 rounded-full bg-teal-500 inline-block ml-0.5"></span>
                </button>
                <button type="button" class="arc-mobile-plan-tab flex-1 py-2 px-1 text-center rounded-xl text-xs font-medium transition-all text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white" data-plan="agency" role="tab" aria-selected="false">
                    <span>{{ $agencyPlanName }}</span>
                </button>
            </div>

            {{-- Swipeable Snap Track --}}
            <div class="arc-mobile-plan-track">
                {{-- Card 0: Free --}}
                <div class="arc-mobile-plan-card arc-card p-6 rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-[#121620] space-y-5" data-plan="free">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xl font-medium text-slate-900 dark:text-white">{{ $freePlanName }}</h3>
                            <span class="arc-badge arc-badge-neutral">{{ __('home.badge_free') }}</span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 font-normal">{{ __('home.free_desc') }}</p>
                        <div class="mt-4 pb-4 border-b border-slate-100 dark:border-slate-800">
                            <div class="text-3xl font-medium tracking-tight text-slate-900 dark:text-white tabular-nums">{{ $freePriceLabel }}</div>
                            <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 font-normal">{{ __('home.free_cycle_note') }}</div>
                        </div>
                    </div>

                    <div>
                        <a href="{{ route('download.free') }}" class="arc-btn-secondary !text-xs w-full text-center !py-2.5">
                            {{ __('home.download_free_zip') }}
                        </a>
                    </div>

                    <div class="space-y-2 pt-1 text-xs">
                        <div class="text-xs text-slate-500 dark:text-slate-400 font-medium pb-1">{{ __('home.spec_heading') }}</div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('home.row_domains') }}</span>
                            <span class="font-medium text-slate-900 dark:text-white font-mono-clean">{{ __('home.val_1_domain') }}</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('home.row_duration') }}</span>
                            <span class="font-medium text-slate-900 dark:text-white">{{ __('home.val_forever') }}</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('home.row_renewal') }}</span>
                            <span class="font-medium text-slate-900 dark:text-white font-mono-clean">{{ __('home.renewal_free_val') }}</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('home.row_languages') }}</span>
                            <span class="font-medium text-amber-700 dark:text-amber-400 font-mono-clean">{{ __('home.val_1_target_lang') }}</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('home.row_wc_elementor') }}</span>
                            <span class="text-teal-700 dark:text-teal-400 font-medium flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span>{{ __('home.included') }}</span>
                            </span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('home.row_seo_slug') }}</span>
                            <span class="text-teal-700 dark:text-teal-400 font-medium flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span>{{ __('home.included') }}</span>
                            </span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('home.row_autoupdate') }}</span>
                            <span class="text-slate-500 font-normal">{{ __('home.val_manual_zip') }}</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('home.row_whitelabel') }}</span>
                            <span class="text-slate-400">&minus;</span>
                        </div>
                        <div class="py-2 flex items-center justify-between">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('home.row_support') }}</span>
                            <span class="text-slate-600 dark:text-slate-300">{{ __('home.val_wp_community') }}</span>
                        </div>
                    </div>
                </div>

                {{-- Card 1: Personal --}}
                <div class="arc-mobile-plan-card arc-card p-6 rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-[#121620] space-y-5" data-plan="personal">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xl font-medium text-slate-900 dark:text-white">{{ $personalPlanName }}</h3>
                            <span class="arc-badge arc-badge-neutral">{{ __('home.badge_1_domain') }}</span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 font-normal">{{ __('home.personal_desc') }}</p>
                        <div class="mt-4 pb-4 border-b border-slate-100 dark:border-slate-800">
                            <div class="text-3xl font-medium tracking-tight text-slate-900 dark:text-white tabular-nums">{{ $personalPriceLabel }}</div>
                            <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 font-normal">{{ __('home.personal_cycle_note') }}</div>
                        </div>
                    </div>

                    <div>
                        <a href="{{ lroute('checkout.show', ['plan' => 'personal']) }}" class="arc-btn-secondary !text-xs w-full text-center !py-2.5">
                            {{ __('home.choose_personal') }}
                        </a>
                    </div>

                    <div class="space-y-2 pt-1 text-xs">
                        <div class="text-xs text-slate-500 dark:text-slate-400 font-medium pb-1">{{ __('home.spec_heading') }}</div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('home.row_domains') }}</span>
                            <span class="font-medium text-slate-900 dark:text-white font-mono-clean">{{ __('home.val_1_domain') }}</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('home.row_duration') }}</span>
                            <span class="font-medium text-slate-900 dark:text-white">{{ __('home.val_1_year') }}</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('home.row_renewal') }}</span>
                            <span class="font-medium text-slate-900 dark:text-white font-mono-clean">{{ $personalPriceLabel }} {{ __('home.per_year_short') }}</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('home.row_languages') }}</span>
                            <span class="font-medium text-teal-700 dark:text-teal-400">{{ __('home.val_unlimited') }}</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('home.row_wc_elementor') }}</span>
                            <span class="text-teal-700 dark:text-teal-400 font-medium flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span>{{ __('home.included') }}</span>
                            </span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('home.row_seo_slug') }}</span>
                            <span class="text-teal-700 dark:text-teal-400 font-medium flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span>{{ __('home.included') }}</span>
                            </span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('home.row_autoupdate') }}</span>
                            <span class="text-teal-700 dark:text-teal-400 font-medium flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span>{{ __('home.included') }}</span>
                            </span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('home.row_whitelabel') }}</span>
                            <span class="text-slate-400">&minus;</span>
                        </div>
                        <div class="py-2 flex items-center justify-between">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('home.row_support') }}</span>
                            <span class="text-slate-600 dark:text-slate-300">{{ __('home.val_standard_support') }}</span>
                        </div>
                    </div>
                </div>

                {{-- Card 2: Business (Featured) --}}
                <div class="arc-mobile-plan-card arc-card p-6 rounded-2xl border-2 border-slate-300 dark:border-slate-700 bg-white dark:bg-[#121620] space-y-5 shadow-xs" data-plan="business">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xl font-medium text-slate-900 dark:text-white">{{ $businessPlanName }}</h3>
                            <span class="arc-badge arc-badge-accent">{{ __('home.badge_popular') }}</span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 font-normal">{{ __('home.business_desc') }}</p>
                        <div class="mt-4 pb-4 border-b border-slate-100 dark:border-slate-800">
                            <div class="text-3xl font-medium tracking-tight text-slate-900 dark:text-white tabular-nums">{{ $businessPriceLabel }}</div>
                            <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 font-normal">{{ __('home.business_cycle_note') }}</div>
                        </div>
                    </div>

                    <div>
                        <a href="{{ lroute('checkout.show', ['plan' => 'business']) }}" class="arc-btn-primary !text-xs w-full text-center !py-2.5">
                            {{ __('home.choose_business') }}
                        </a>
                    </div>

                    <div class="space-y-2 pt-1 text-xs">
                        <div class="text-xs text-slate-500 dark:text-slate-400 font-medium pb-1">{{ __('home.spec_heading') }}</div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('home.row_domains') }}</span>
                            <span class="font-medium text-teal-700 dark:text-teal-400 font-mono-clean">{{ __('home.val_5_domains') }}</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('home.row_duration') }}</span>
                            <span class="font-medium text-slate-900 dark:text-white">{{ __('home.val_1_year') }}</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('home.row_renewal') }}</span>
                            <span class="font-medium text-slate-900 dark:text-white font-mono-clean">{{ $businessPriceLabel }} {{ __('home.per_year_short') }}</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('home.row_languages') }}</span>
                            <span class="font-medium text-teal-700 dark:text-teal-400">{{ __('home.val_unlimited') }}</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('home.row_wc_elementor') }}</span>
                            <span class="text-teal-700 dark:text-teal-400 font-medium flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span>{{ __('home.included') }}</span>
                            </span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('home.row_seo_slug') }}</span>
                            <span class="text-teal-700 dark:text-teal-400 font-medium flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span>{{ __('home.included') }}</span>
                            </span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('home.row_autoupdate') }}</span>
                            <span class="text-teal-700 dark:text-teal-400 font-medium flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span>{{ __('home.included') }}</span>
                            </span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('home.row_whitelabel') }}</span>
                            <span class="text-slate-400">&minus;</span>
                        </div>
                        <div class="py-2 flex items-center justify-between">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('home.row_support') }}</span>
                            <span class="text-slate-600 dark:text-slate-300">{{ __('home.val_fast_priority') }}</span>
                        </div>
                    </div>
                </div>

                {{-- Card 3: Agency (Lifetime) --}}
                <div class="arc-mobile-plan-card p-6 rounded-2xl border-2 border-teal-600/80 dark:border-teal-500 bg-teal-50/30 dark:bg-[#121620] space-y-5 shadow-xs" data-plan="agency">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xl font-medium text-teal-950 dark:text-teal-100">{{ $agencyPlanName }}</h3>
                            <span class="arc-badge arc-badge-ok">{{ __('home.badge_agency') }}</span>
                        </div>
                        <p class="text-xs text-teal-800/80 dark:text-teal-300/80 mt-1 font-normal">{{ __('home.agency_desc') }}</p>
                        <div class="mt-4 pb-4 border-b border-teal-200/60 dark:border-teal-900/60">
                            <div class="text-3xl font-medium tracking-tight text-teal-950 dark:text-white tabular-nums">{{ $agencyPriceLabel }}</div>
                            <div class="text-xs text-teal-700 dark:text-teal-400 mt-1 font-normal">{{ __('home.agency_cycle_note') }}</div>
                        </div>
                    </div>

                    <div>
                        <a href="{{ lroute('checkout.show', ['plan' => 'agency']) }}" class="arc-btn-primary !text-xs w-full text-center !py-2.5">
                            {{ __('home.choose_agency') }}
                        </a>
                    </div>

                    <div class="space-y-2 pt-1 text-xs">
                        <div class="text-xs text-teal-800 dark:text-teal-400 font-medium pb-1">{{ __('home.spec_heading') }}</div>
                        <div class="py-2 flex items-center justify-between border-b border-teal-100 dark:border-teal-900/40">
                            <span class="text-slate-700 dark:text-slate-300">{{ __('home.row_domains') }}</span>
                            <span class="font-medium text-teal-800 dark:text-teal-300 font-mono-clean">{{ __('home.val_unlimited_full') }}</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-teal-100 dark:border-teal-900/40">
                            <span class="text-slate-700 dark:text-slate-300">{{ __('home.row_duration') }}</span>
                            <span class="font-medium text-teal-800 dark:text-teal-300">{{ __('home.val_lifetime') }}</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-teal-100 dark:border-teal-900/40">
                            <span class="text-slate-700 dark:text-slate-300">{{ __('home.row_renewal') }}</span>
                            <span class="font-medium text-teal-800 dark:text-teal-300 font-mono-clean">{{ __('home.renewal_agency_val') }}</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-teal-100 dark:border-teal-900/40">
                            <span class="text-slate-700 dark:text-slate-300">{{ __('home.row_languages') }}</span>
                            <span class="font-medium text-teal-800 dark:text-teal-300">{{ __('home.val_unlimited') }}</span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-teal-100 dark:border-teal-900/40">
                            <span class="text-slate-700 dark:text-slate-300">{{ __('home.row_wc_elementor') }}</span>
                            <span class="text-teal-800 dark:text-teal-300 font-medium flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span>{{ __('home.included') }}</span>
                            </span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-teal-100 dark:border-teal-900/40">
                            <span class="text-slate-700 dark:text-slate-300">{{ __('home.row_seo_slug') }}</span>
                            <span class="text-teal-800 dark:text-teal-300 font-medium flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span>{{ __('home.included') }}</span>
                            </span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-teal-100 dark:border-teal-900/40">
                            <span class="text-slate-700 dark:text-slate-300">{{ __('home.row_autoupdate') }}</span>
                            <span class="text-teal-800 dark:text-teal-300 font-medium flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span>{{ __('home.included') }}</span>
                            </span>
                        </div>
                        <div class="py-2 flex items-center justify-between border-b border-teal-100 dark:border-teal-900/40">
                            <span class="text-slate-700 dark:text-slate-300">{{ __('home.row_whitelabel') }}</span>
                            <span class="text-teal-800 dark:text-teal-300 font-medium flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span>{{ __('home.val_full_active') }}</span>
                            </span>
                        </div>
                        <div class="py-2 flex items-center justify-between">
                            <span class="text-slate-700 dark:text-slate-300">{{ __('home.row_support') }}</span>
                            <span class="font-medium text-teal-800 dark:text-teal-300">{{ __('home.val_vip_agency') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Dots & Navigation Indicator --}}
            <div class="flex items-center justify-center gap-1.5 pt-1">
                <button type="button" class="arc-mobile-dot h-1.5 rounded-full transition-all bg-teal-600 w-6" data-plan="free" aria-label="{{ __('home.dot_free_aria') }}" data-active="true"></button>
                <button type="button" class="arc-mobile-dot h-1.5 rounded-full transition-all bg-slate-300 dark:bg-slate-700 w-1.5" data-plan="personal" aria-label="{{ __('home.dot_personal_aria') }}" data-active="false"></button>
                <button type="button" class="arc-mobile-dot h-1.5 rounded-full transition-all bg-slate-300 dark:bg-slate-700 w-1.5" data-plan="business" aria-label="{{ __('home.dot_business_aria') }}" data-active="false"></button>
                <button type="button" class="arc-mobile-dot h-1.5 rounded-full transition-all bg-slate-300 dark:bg-slate-700 w-1.5" data-plan="agency" aria-label="{{ __('home.dot_agency_aria') }}" data-active="false"></button>
            </div>

            {{-- Link to Full Matrix on Pricing page --}}
            <div class="text-center pt-2">
                <a href="{{ $pricingAnchorUrl }}" class="arc-btn-secondary !text-xs !py-2.5 w-full inline-flex items-center justify-center gap-1.5">
                    <span>{{ __('home.open_full_matrix_mobile') }} &rarr;</span>
                </a>
            </div>
        </div>

        {{-- Comparison Table Card (@uiarc/comparison-table - General Compact Version for Desktop / Tablet) --}}
        <div class="hidden md:block arc-plan-table-card arc-reveal" style="--arc-reveal-delay: 100ms;">
            <div class="arc-plan-table-scroller">
                <div class="arc-plan-table" role="table" aria-label="{{ __('home.table_aria') }}">
                    {{-- Sticky Header Row: Plan Summary Cards as Column Headers --}}
                    <div class="arc-plan-head" role="rowgroup">
                        <div class="arc-plan-head-row" role="row">
                            <div class="arc-plan-head-feature" role="columnheader">
                                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('home.col_main_features') }}</span>
                            </div>

                            {{-- Column 0: Free --}}
                            <div class="arc-plan-head-cell" role="columnheader" data-col="free">
                                <div>
                                    <div class="flex items-center justify-between gap-2">
                                        <h3 class="text-lg font-medium text-slate-900">{{ $freePlanName }}</h3>
                                        <span class="arc-badge arc-badge-neutral">{{ __('home.badge_free') }}</span>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-1 font-normal">{{ __('home.free_desc') }}</p>
                                    <div class="mt-4">
                                        <div class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900 tabular-nums">{{ $freePriceLabel }}</div>
                                        <div class="text-xs text-slate-500 mt-1 font-normal">{{ __('home.free_cycle_note') }}</div>
                                    </div>
                                </div>
                                <div class="mt-5">
                                    <a href="{{ route('download.free') }}" class="arc-btn-secondary !text-xs w-full text-center">
                                        {{ __('home.download_free_btn') }}
                                    </a>
                                </div>
                            </div>

                            {{-- Column 1: Personal --}}
                            <div class="arc-plan-head-cell" role="columnheader" data-col="personal">
                                <div>
                                    <h3 class="text-lg font-medium text-slate-900">{{ $personalPlanName }}</h3>
                                    <p class="text-xs text-slate-500 mt-1 font-normal">{{ __('home.personal_desc') }}</p>
                                    <div class="mt-4">
                                        <div class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900 tabular-nums">{{ $personalPriceLabel }}</div>
                                        <div class="text-xs text-slate-500 mt-1 font-normal">{{ __('home.personal_cycle_note') }}</div>
                                    </div>
                                </div>
                                <div class="mt-5">
                                    <a href="{{ lroute('checkout.show', ['plan' => 'personal']) }}" class="arc-btn-secondary !text-xs w-full text-center">
                                        {{ __('home.choose_personal') }}
                                    </a>
                                </div>
                            </div>

                            {{-- Column 2: Business --}}
                            <div class="arc-plan-head-cell" role="columnheader" data-col="business">
                                <div>
                                    <div class="flex items-center justify-between gap-2">
                                        <h3 class="text-lg font-medium text-slate-900">{{ $businessPlanName }}</h3>
                                        <span class="arc-badge arc-badge-accent">{{ __('home.badge_popular') }}</span>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-1 font-normal">{{ __('home.business_desc') }}</p>
                                    <div class="mt-4">
                                        <div class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900 tabular-nums">{{ $businessPriceLabel }}</div>
                                        <div class="text-xs text-slate-500 mt-1 font-normal">{{ __('home.business_cycle_note') }}</div>
                                    </div>
                                </div>
                                <div class="mt-5">
                                    <a href="{{ lroute('checkout.show', ['plan' => 'business']) }}" class="arc-btn-primary !text-xs w-full text-center">
                                        {{ __('home.choose_business') }}
                                    </a>
                                </div>
                            </div>

                            {{-- Column 3: Agency (Highlighted with [data-own]) --}}
                            <div class="arc-plan-head-cell" role="columnheader" data-col="agency" data-own="true">
                                <div>
                                    <div class="flex flex-wrap items-center justify-between gap-1.5">
                                        <h3 class="text-lg font-medium text-teal-950">{{ $agencyPlanName }}</h3>
                                        <span class="arc-badge arc-badge-ok !text-[10px] !px-1.5 !py-0.5 whitespace-nowrap">{{ __('home.badge_agency') }}</span>
                                    </div>
                                    <p class="text-xs text-teal-800/80 mt-1 font-normal">{{ __('home.agency_desc') }}</p>
                                    <div class="mt-4">
                                        <div class="text-2xl sm:text-3xl font-medium tracking-tight text-teal-950 tabular-nums">{{ $agencyPriceLabel }}</div>
                                        <div class="text-xs text-teal-700 mt-1 font-normal">{{ __('home.agency_cycle_note') }}</div>
                                    </div>
                                </div>
                                <div class="mt-5">
                                    <a href="{{ lroute('checkout.show', ['plan' => 'agency']) }}" class="arc-btn-primary !text-xs w-full text-center">
                                        {{ __('home.choose_agency') }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Body Rows: Concise General Selection for Homepage --}}
                    <div role="rowgroup">
                        {{-- Row 1: Domain Quota --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('home.row_domains') }}</span>
                                <span class="arc-plan-hint">{{ __('home.row_domains_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text">{{ __('home.val_1_domain') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-val-text">{{ __('home.val_1_domain') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-val-text">{{ __('home.val_5_domains') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text text-teal-800 font-medium">{{ __('home.val_unlimited_full') }}</span>
                            </div>
                        </div>

                        {{-- Row 2: Billing Cycle --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('home.row_duration') }}</span>
                                <span class="arc-plan-hint">{{ __('home.row_duration_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text">{{ __('home.val_forever') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-val-text">{{ __('home.val_1_year') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-val-text">{{ __('home.val_1_year') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text text-teal-800 font-medium">{{ __('home.val_lifetime') }}</span>
                            </div>
                        </div>

                        {{-- Row 3: Renewal Price --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('home.row_renewal_long') }}</span>
                                <span class="arc-plan-hint">{{ __('home.row_renewal_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text">{{ __('home.renewal_free_val') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-val-text">{{ $personalPriceLabel }} {{ __('home.per_year_short') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-val-text">{{ $businessPriceLabel }} {{ __('home.per_year_short') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text text-teal-800 font-medium">{{ __('home.renewal_agency_val') }}</span>
                            </div>
                        </div>

                        {{-- Row 4: Target Languages --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('home.row_languages_long') }}</span>
                                <span class="arc-plan-hint">{{ __('home.row_languages_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text font-medium text-slate-700">{{ __('home.val_1_target_lang') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-val-text">{{ __('home.val_unlimited') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-val-text">{{ __('home.val_unlimited') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text text-teal-800 font-medium">{{ __('home.val_unlimited') }}</span>
                            </div>
                        </div>

                        {{-- Row 5: WooCommerce & Elementor --}}
                        <div class="arc-plan-row" role="row" data-differs="false">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('home.row_wc_elementor_long') }}</span>
                                <span class="arc-plan-hint">{{ __('home.row_wc_elementor_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('home.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('home.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('home.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('home.included') }}</span>
                                </span>
                            </div>
                        </div>

                        {{-- Row 6: SEO & Slug URL --}}
                        <div class="arc-plan-row" role="row" data-differs="false">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('home.row_seo_slug_long') }}</span>
                                <span class="arc-plan-hint">{{ __('home.row_seo_slug_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('home.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('home.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('home.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('home.included') }}</span>
                                </span>
                            </div>
                        </div>

                        {{-- Row 7: 1-Click Auto-Update --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('home.row_autoupdate_long') }}</span>
                                <span class="arc-plan-hint">{{ __('home.row_autoupdate_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text text-xs text-slate-400 font-normal">{{ __('home.val_manual_zip') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('home.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('home.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('home.included') }}</span>
                                </span>
                            </div>
                        </div>

                        {{-- Row 8: Agency White-Label --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('home.row_whitelabel_long') }}</span>
                                <span class="arc-plan-hint">{{ __('home.row_whitelabel_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-cross" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12" /></svg>
                                    <span class="sr-only">{{ __('home.not_included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-cross" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12" /></svg>
                                    <span class="sr-only">{{ __('home.not_included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-cross" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12" /></svg>
                                    <span class="sr-only">{{ __('home.not_included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text text-teal-800 font-medium">&#10003; {{ __('home.val_full_active') }}</span>
                            </div>
                        </div>

                        {{-- Row 9: Priority Support --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('home.row_support_long') }}</span>
                                <span class="arc-plan-hint">{{ __('home.row_support_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text text-xs text-slate-500 font-normal">{{ __('home.val_wp_community') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-val-text">{{ __('home.val_standard_support') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-val-text font-medium text-slate-800">{{ __('home.val_fast_priority') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text font-medium text-teal-800">{{ __('home.val_vip_agency') }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- Banner Callout to Full Comparison (valid ARIA rowgroup/row/cell inside role="table") --}}
                    <div role="rowgroup">
                        <div role="row">
                            <div role="cell" class="p-4 sm:p-5 bg-slate-50/90 border-t border-[var(--border-subtle)] flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                                <div class="flex items-center gap-2.5 text-xs text-slate-600 font-normal">
                                    <span class="w-2 h-2 rounded-full bg-teal-600 shrink-0"></span>
                                    <span>{{ __('home.matrix_callout') }}</span>
                                </div>
                                <a href="{{ $pricingAnchorUrl }}" class="arc-btn-secondary !text-xs !py-1.5 inline-flex items-center gap-1.5 whitespace-nowrap shrink-0">
                                    <span>{{ __('home.open_full_matrix_desktop') }} &rarr;</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    {{-- Table Foot Row: Legend & Repeat CTAs --}}
                    <div role="rowgroup">
                        <div class="arc-plan-foot-row" role="row">
                            <div class="arc-plan-legend" role="cell">
                                <span>
                                    <svg class="arc-plan-check" style="width: 16px; height: 16px;" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    {{ __('home.included') }}
                                </span>
                                <span>
                                    <svg class="arc-plan-cross" style="width: 14px; height: 14px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12" /></svg>
                                    {{ __('home.not_included') }}
                                </span>
                            </div>

                            <div class="arc-plan-foot-cell" role="cell" data-col="free">
                                <a href="{{ route('download.free') }}" class="arc-btn-secondary !text-xs w-full text-center">
                                    {{ __('home.download_free_btn') }}
                                </a>
                            </div>

                            <div class="arc-plan-foot-cell" role="cell" data-col="personal">
                                <a href="{{ lroute('checkout.show', ['plan' => 'personal']) }}" class="arc-btn-secondary !text-xs w-full text-center">
                                    {{ __('home.choose_personal') }}
                                </a>
                            </div>

                            <div class="arc-plan-foot-cell" role="cell" data-col="business">
                                <a href="{{ lroute('checkout.show', ['plan' => 'business']) }}" class="arc-btn-primary !text-xs w-full text-center">
                                    {{ __('home.choose_business') }}
                                </a>
                            </div>

                            <div class="arc-plan-foot-cell" role="cell" data-col="agency" data-own="true">
                                <a href="{{ lroute('checkout.show', ['plan' => 'agency']) }}" class="arc-btn-primary !text-xs w-full text-center">
                                    {{ __('home.choose_agency') }}
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <p id="planDiffLive" class="sr-only" aria-live="polite">{{ __('home.plan_diff_live_default') }}</p>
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
                    {{ __('home.cta_title') }}
                </h2>
                <p class="arc-cta-description">
                    {{ __('home.cta_desc') }}
                </p>
                <div class="arc-cta-actions">
                    <a href="{{ route('download.free') }}" class="arc-cta-link" data-variant="primary">
                        <span>{{ __('home.download_free_zip') }}</span>
                        <svg class="arc-cta-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                    </a>
                    <a href="{{ lroute('docs') }}" class="arc-cta-link" data-variant="secondary">
                        <span>{{ __('home.cta_read_docs') }}</span>
                    </a>
                </div>
                <p class="arc-cta-note">
                    <span>{{ __('home.cta_note') }}</span>
                </p>
            </div>
        </div>
    </div>
</section>

{{-- Band 7: Arc UI Frequently Asked Questions (@uiarc/faq-section) --}}
<section class="arc-faq py-16 lg:py-20 bg-white border-t border-[var(--border)]" id="faq" data-arc-faq data-variant="search" aria-labelledby="home-faq-title">
    <div class="arc-faq-stack">
        <div class="arc-faq-intro">
            <h2 id="home-faq-title" class="arc-faq-title">{{ __('home.faq_heading') }}</h2>
            <p class="arc-faq-description">{{ __('home.faq_desc') }}</p>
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
                    placeholder="{{ __('home.faq_search_placeholder') }}"
                    aria-label="{{ __('home.faq_search_aria') }}"
                >
            </div>
            <p class="arc-faq-result-count" aria-live="polite">{{ __('home.faq_initial_count') }}</p>
        </div>

        {{-- FAQ Items List --}}
        <ul class="arc-faq-list" role="list">
            <li class="arc-faq-item" data-open data-category="{{ __('home.faq_cat_billing') }}">
                <h3 class="arc-faq-heading">
                    <button type="button" class="arc-faq-trigger" aria-expanded="true">
                        <span class="arc-faq-question">{{ __('home.faq_q1') }}</span>
                        <svg class="arc-faq-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                </h3>
                <div class="arc-faq-panel">
                    <div class="arc-faq-panel-inner">
                        <p class="arc-faq-answer">
                            {{ __('home.faq_a1') }}
                        </p>
                    </div>
                </div>
            </li>

            <li class="arc-faq-item" data-category="{{ __('home.faq_cat_license') }}">
                <h3 class="arc-faq-heading">
                    <button type="button" class="arc-faq-trigger" aria-expanded="false">
                        <span class="arc-faq-question">{{ __('home.faq_q2') }}</span>
                        <svg class="arc-faq-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                </h3>
                <div class="arc-faq-panel">
                    <div class="arc-faq-panel-inner">
                        <p class="arc-faq-answer">
                            {{ __('home.faq_a2') }}
                        </p>
                    </div>
                </div>
            </li>

            <li class="arc-faq-item" data-category="{{ __('home.faq_cat_tech') }}">
                <h3 class="arc-faq-heading">
                    <button type="button" class="arc-faq-trigger" aria-expanded="false">
                        <span class="arc-faq-question">{{ __('home.faq_q3') }}</span>
                        <svg class="arc-faq-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                </h3>
                <div class="arc-faq-panel">
                    <div class="arc-faq-panel-inner">
                        <p class="arc-faq-answer">
                            {{ __('home.faq_a3') }}
                        </p>
                    </div>
                </div>
            </li>

            <li class="arc-faq-item" data-category="{{ __('home.faq_cat_general') }}">
                <h3 class="arc-faq-heading">
                    <button type="button" class="arc-faq-trigger" aria-expanded="false">
                        <span class="arc-faq-question">{{ __('home.faq_q4') }}</span>
                        <svg class="arc-faq-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                </h3>
                <div class="arc-faq-panel">
                    <div class="arc-faq-panel-inner">
                        <p class="arc-faq-answer">
                            {{ __('home.faq_a4') }}
                        </p>
                    </div>
                </div>
            </li>

            <li class="arc-faq-item" data-category="{{ __('home.faq_cat_seo') }}">
                <h3 class="arc-faq-heading">
                    <button type="button" class="arc-faq-trigger" aria-expanded="false">
                        <span class="arc-faq-question">{{ __('home.faq_q5') }}</span>
                        <svg class="arc-faq-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                </h3>
                <div class="arc-faq-panel">
                    <div class="arc-faq-panel-inner">
                        <p class="arc-faq-answer">
                            {{ __('home.faq_a5') }}
                        </p>
                    </div>
                </div>
            </li>

            <li class="arc-faq-item" data-category="{{ __('home.faq_cat_license') }}">
                <h3 class="arc-faq-heading">
                    <button type="button" class="arc-faq-trigger" aria-expanded="false">
                        <span class="arc-faq-question">{{ __('home.faq_q6') }}</span>
                        <svg class="arc-faq-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                </h3>
                <div class="arc-faq-panel">
                    <div class="arc-faq-panel-inner">
                        <p class="arc-faq-answer">
                            {{ __('home.faq_a6') }}
                        </p>
                    </div>
                </div>
            </li>
        </ul>

        {{-- Empty Search Results State --}}
        <div class="arc-faq-empty" style="display: none;">
            <p>{{ __('home.faq_empty') }}</p>
            <button type="button" class="arc-faq-clear">{{ __('home.faq_clear') }}</button>
        </div>

        {{-- Contact Reassurance Card (@uiarc/faq-section) --}}
        <a href="{{ lroute('contact') }}" class="arc-faq-contact">
            <span class="arc-faq-contact-text">
                <span>{{ __('home.faq_contact_title') }}</span>
                <span>{{ __('home.faq_contact_desc') }}</span>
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
    const initialStudioLang = @json($homeEn ? 'en' : 'id');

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
                    if (mode === 'preview') studioUrl.textContent = samples[langs[currentLangIdx]]?.url || samples[initialStudioLang].url;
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
            cat: 'Kopi Arabika · Toko WooCommerce',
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
            cat: 'Arabica Coffee · WooCommerce Store',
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
            cat: 'アラビカコーヒー · WooCommerce ストア',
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
            cat: 'قهوة أرابيكا · متجر WooCommerce',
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
    const langs = initialStudioLang === 'en' ? ['en', 'ja', 'ar', 'id'] : ['id', 'en', 'ja', 'ar'];
    let currentLangIdx = 0;
    let autoTourTimer = null;
    let userInteracted = false;

    function applyLanguage(lang, smooth = true) {
        const d = samples[lang];
        if (!d) return;

        if (smooth && demoCardBox) {
            demoCardBox.classList.remove('arc-demo-swap');
            requestAnimationFrame(() => {
                demoCardBox.classList.add('arc-demo-swap');
            });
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
            b.setAttribute('aria-pressed', active ? 'true' : 'false');
            b.className = active
                ? 'px-3 py-1 rounded-md text-xs font-medium bg-teal-800 text-white shadow-2xs'
                : 'px-3 py-1 rounded-md text-xs font-normal text-slate-600 hover:text-slate-900 bg-slate-100';
        });
    }

    langButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            userInteracted = true;
            if (autoTourTimer) clearInterval(autoTourTimer);
            const lang = btn.getAttribute('data-demo-lang');
            const foundIdx = langs.indexOf(lang);
            if (foundIdx !== -1) currentLangIdx = foundIdx;
            applyLanguage(lang, true);
        });
    });

    // Defer auto-cycle start until after initial load/LCP settles, then cycle every 5.5s
    setTimeout(() => {
        if (userInteracted) return;
        autoTourTimer = setInterval(() => {
            if (userInteracted) {
                clearInterval(autoTourTimer);
                return;
            }
            const studioRootEl = document.getElementById('mlbs-studio-root');
            if (studioRootEl) {
                const rect = studioRootEl.getBoundingClientRect();
                if (rect.top < window.innerHeight && rect.bottom > 0) {
                    currentLangIdx = (currentLangIdx + 1) % langs.length;
                    applyLanguage(langs[currentLangIdx], true);
                }
            }
        }, 5500);
    }, 9000);
})();
</script>
@endsection

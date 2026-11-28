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
    {{-- Ambient Drifting Mesh --}}
    <div class="arc-hero-mesh" aria-hidden="true"></div>

    {{-- Hero Copy with Staggered Entrance Animations --}}
    <div class="arc-hero-copy">
        {{-- Release Announcement Inline Strip --}}
        <div class="arc-hero-rise arc-hero-delay-1">
            <a href="{{ lroute('features') }}" class="arc-hero-announcement group">
                <span class="w-1.5 h-1.5 rounded-full bg-[var(--accent)] shrink-0" aria-hidden="true"></span>
                <span>MultiBasa v{{ $latestRelease?->version ?? '1.0' }}<span class="hidden sm:inline"> {{ __('home.hero_release_stable') }}</span></span>
                <span class="opacity-40" aria-hidden="true">&middot;</span>
                <span class="font-medium text-[var(--accent-strong)]"><span class="sm:hidden">{{ __('home.hero_release_cta_short') }}</span><span class="hidden sm:inline">{{ __('home.hero_release_cta') }}</span></span>
                <svg class="w-3.5 h-3.5 arc-hero-arrow opacity-65 group-hover:opacity-100" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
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
                <svg class="w-4 h-4 arc-hero-arrow opacity-80 group-hover:opacity-100" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                </svg>
            </a>
            <a href="{{ lroute('pricing') }}" class="arc-hero-action secondary group">
                <span>{{ __('home.hero_btn_pro') }}</span>
                <svg class="w-4 h-4 arc-hero-arrow opacity-65 group-hover:opacity-100" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                </svg>
            </a>
        </div>

        {{-- Quiet Specification Strip --}}
        <ul class="arc-hero-meta arc-hero-rise arc-hero-delay-5">
            <li>{{ __('home.hero_meta_1') }}</li>
            <li aria-hidden="true" class="hidden sm:inline opacity-40">&middot;</li>
            <li>{{ __('home.hero_meta_2') }}</li>
            <li aria-hidden="true" class="hidden sm:inline opacity-40">&middot;</li>
            <li>{{ __('home.hero_meta_3') }}</li>
        </ul>
    </div>

    {{-- Interactive Product Studio Window --}}
    <div class="arc-hero-stage">
        <div class="arc-hero-perspective">
            <div class="arc-hero-tilt">
                <div class="arc-studio-window" id="mlbs-studio-root">
            {{-- Window Header Bar --}}
            <div class="bg-[var(--surface-muted)] border-b border-[var(--border)] px-4 sm:px-5 py-3 flex flex-wrap items-center justify-between gap-3">
                <div class="hidden sm:flex items-center gap-2 min-w-0 flex-1">
                    <div class="flex items-center gap-2 bg-[var(--surface)] border border-[var(--border)] px-3 py-1.5 rounded-lg text-xs font-mono-clean text-[var(--text-secondary)] truncate max-w-[460px]">
                        <svg class="w-3.5 h-3.5 text-[var(--text-muted)] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        <span id="studio-url" class="truncate">{{ $initialStudioSample['url'] }}</span>
                    </div>
                </div>

                {{-- Studio Mode Tabs --}}
                <div class="arc-segmented-control w-full sm:w-auto sm:shrink-0" role="tablist" aria-label="{{ __('home.studio_mode_aria') }}">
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
                {{-- Language Selector Row --}}
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[var(--border-subtle)] pb-4">
                    <div class="text-xs text-[var(--text-secondary)] font-normal">
                        {{ __('home.studio_preview_hint') }}
                    </div>
                    <div class="flex items-center gap-1.5" role="group" aria-label="{{ __('home.studio_lang_tablist_aria') }}">
                        <button type="button" data-demo-lang="id" aria-pressed="{{ ! $homeEn ? 'true' : 'false' }}" class="arc-studio-lang-btn">{{ __('home.demo_btn_id') }}</button>
                        <button type="button" data-demo-lang="en" aria-pressed="{{ $homeEn ? 'true' : 'false' }}" class="arc-studio-lang-btn">{{ __('home.demo_btn_en') }}</button>
                        <button type="button" data-demo-lang="ja" aria-pressed="false" class="arc-studio-lang-btn">{{ __('home.demo_btn_ja') }}</button>
                        <button type="button" data-demo-lang="ar" aria-pressed="false" class="arc-studio-lang-btn">{{ __('home.demo_btn_ar') }}</button>
                    </div>
                </div>

                {{-- Product Showcase Card --}}
                <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start" id="demo-card-box">
                    <div class="md:col-span-7 space-y-4">
                        <div>
                            <div class="text-xs font-medium text-[var(--accent-strong)]" id="demo-cat">{{ $initialStudioSample['cat'] }}</div>
                            <h2 class="text-lg sm:text-xl font-medium text-[var(--foreground)] mt-1" id="demo-title">{{ $initialStudioSample['title'] }}</h2>
                        </div>
                        <p class="text-xs sm:text-sm text-[var(--text-secondary)] leading-relaxed font-normal" id="demo-desc">
                            {{ $initialStudioSample['desc'] }}
                        </p>
                        <div class="flex flex-wrap items-center gap-4 pt-1">
                            <span class="arc-studio-cta-mock" id="demo-cta">
                                {{ $initialStudioSample['cta'] }}
                            </span>
                            <span class="text-lg font-medium text-[var(--foreground)] tabular-nums" id="demo-price">
                                {{ $initialStudioSample['price'] }}
                            </span>
                        </div>
                    </div>
                    <div class="md:col-span-5 arc-studio-serp-card space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10.5px] font-medium text-[var(--text-muted)] uppercase tracking-wider truncate">Google Search SERP</span>
                            <span class="arc-studio-hreflang font-mono-clean" id="demo-hreflang" dir="ltr">{{ $initialStudioSample['hreflang'] }}</span>
                        </div>
                        <div class="text-xs font-medium text-[var(--accent-strong)] truncate" id="demo-seo-title">{{ $initialStudioSample['seoTitle'] }}</div>
                        <div class="text-[11.5px] text-[var(--text-secondary)] line-clamp-2 leading-relaxed" id="demo-seo-desc">{{ $initialStudioSample['seoDesc'] }}</div>
                        <div class="pt-1 text-[11px] text-[var(--text-muted)]">{{ __('home.demo_local_price') }} <span id="demo-serp-price" class="font-mono-clean text-[var(--text-secondary)]">{{ $initialStudioSample['price'] }}</span> &middot; SEO Meta &amp; Hreflang</div>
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

{{-- Band 2: Curated Static Ecosystem Compatibility Grid (Zero Clipped Marquee) --}}
<section class="bg-[var(--background)] pt-6 pb-20">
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

            @php
                $brands = [
                    ['name' => 'WordPress 6.4–6.8+', 'role' => 'Core & FSE', 'icon' => 'wordpress.svg'],
                    ['name' => 'WooCommerce HPOS', 'role' => 'E-Commerce', 'icon' => 'woocommerce.svg'],
                    ['name' => 'Elementor v3 & v4', 'role' => 'Page Builder', 'icon' => 'elementor.svg'],
                    ['name' => 'Google Gemini AI', 'role' => 'BYOK Engine', 'icon' => 'gemini.svg'],
                    ['name' => 'DeepL API', 'role' => 'BYOK Engine', 'icon' => 'deepl.svg'],
                    ['name' => 'OpenAI & Groq', 'role' => 'BYOK Engine', 'icon' => 'openai.svg'],
                    ['name' => 'Yoast SEO', 'role' => 'Meta & Sitemap', 'icon' => 'yoast.svg'],
                    ['name' => 'Rank Math SEO', 'role' => 'Meta & Sitemap', 'icon' => 'rankmath.svg'],
                    ['name' => 'PHP 8.0–8.4+', 'role' => 'Native Runtime', 'icon' => 'php.svg'],
                ];
            @endphp
            <div class="arc-eco-grid" role="list" aria-label="{{ __('home.marquee_aria') }}">
                @foreach($brands as $b)
                    <div class="arc-eco-item" role="listitem">
                        <span class="arc-eco-logo-wrap">
                            <img src="{{ asset('images/logos/' . $b['icon']) }}" alt="" aria-hidden="true" width="20" height="20" loading="lazy" decoding="async" draggable="false">
                        </span>
                        <div class="min-w-0">
                            <div class="arc-eco-name truncate">{{ $b['name'] }}</div>
                            <div class="arc-eco-role truncate">{{ $b['role'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- Band 3: 1-Screen Interactive Tabbed Product Showcase (Real Plugin UI Screenshots) --}}
<section class="bg-[var(--surface)] border-y border-[var(--border)] arc-tour-section" id="kapabilitas">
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

            {{-- Right Authentic Plugin UI Screenshot Stage --}}
            <div class="arc-tour-stage arc-reveal-stage" style="--arc-reveal-delay: 100ms;">
                <figure class="arc-tour-frame">
                    <div class="arc-tour-bar">
                        <span class="arc-tour-crumb font-mono-clean" data-tour-crumb-display>{{ $pluginTourItems[0]['crumb'] }}</span>
                        <span class="arc-tour-step-meta font-mono-clean" aria-hidden="true">
                            <span data-tour-step-display>01 / 06</span>
                        </span>
                    </div>

                    <div class="arc-tour-canvas">
                        @foreach($pluginTourItems as $index => $item)
                            <div class="arc-tour-scene" id="arc-tour-panel-{{ $index }}" role="tabpanel" aria-labelledby="arc-tour-tab-{{ $index }}" data-tour-scene="{{ $index }}" data-active="{{ $index === 0 ? 'true' : 'false' }}" aria-hidden="{{ $index === 0 ? 'false' : 'true' }}">
                                <button
                                    type="button"
                                    class="arc-tour-screen-trigger"
                                    data-quicklook-open
                                    data-ql-img="{{ $item['img'] }}"
                                    data-ql-title="{{ $item['title'] }}"
                                    data-ql-desc="{{ $item['desc'] }}"
                                    data-ql-meta="{{ $item['meta'] }}"
                                    data-ql-status="{{ $item['status'] }}"
                                    data-ql-points='@json($item["points"])'
                                    aria-label="{{ __('home.tour_see_real_ui') }}: {{ $item['title'] }}"
                                >
                                    <img
                                        src="{{ $item['img'] }}"
                                        alt="{{ $item['title'] }}"
                                        class="arc-tour-screen-img"
                                        loading="lazy"
                                        decoding="async"
                                        width="1280"
                                        height="800"
                                    >
                                </button>
                            </div>
                        @endforeach
                    </div>

                    <figcaption class="arc-tour-caption">
                        <div class="arc-tour-caption-meta">
                            <span class="font-medium text-[var(--foreground)]" data-tour-meta-display>{{ $pluginTourItems[0]['meta'] }}</span>
                            <span class="opacity-35" aria-hidden="true">&middot;</span>
                            <span class="text-[var(--text-secondary)] font-mono-clean text-xs" data-tour-status-display>{{ $pluginTourItems[0]['status'] }}</span>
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
                <span id="arcQuickLookStatus" class="text-xs text-[var(--text-muted)] font-normal"></span>
            </div>
            <h2 id="arcQuickLookTitle" class="text-xl font-medium text-[var(--foreground)] tracking-tight"></h2>
            <p id="arcQuickLookDesc" class="text-sm text-[var(--text-secondary)] mt-2 leading-relaxed font-normal"></p>
            <div class="arc-ui-card-details">
                <div class="text-xs font-medium text-[var(--foreground)] mb-3">{{ __('home.ql_points_title') }}</div>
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

        {{-- Mobile Stacked Comparison Cards (Zero horizontal clipping on phones < 768px) --}}
        @php
            $mobileCompareRows = [
                [
                    'feature' => __('about.row1_feature'),
                    'sub' => __('about.row1_sub'),
                    'saas_title' => __('about.row1_saas_title'),
                    'saas_desc' => __('about.row1_saas_desc'),
                    'mb_title' => __('about.row1_mb_title'),
                    'mb_desc' => __('about.row1_mb_desc'),
                ],
                [
                    'feature' => __('about.row2_feature'),
                    'sub' => __('about.row2_sub'),
                    'saas_title' => __('about.row2_saas_title'),
                    'saas_desc' => __('about.row2_saas_desc'),
                    'mb_title' => __('about.row2_mb_title'),
                    'mb_desc' => __('about.row2_mb_desc'),
                ],
                [
                    'feature' => __('about.row3_feature'),
                    'sub' => __('about.row3_sub'),
                    'saas_title' => __('about.row3_saas_title'),
                    'saas_desc' => __('about.row3_saas_desc'),
                    'mb_title' => __('about.row3_mb_title'),
                    'mb_desc' => __('about.row3_mb_desc'),
                ],
                [
                    'feature' => __('about.row4_feature'),
                    'sub' => __('about.row4_sub'),
                    'saas_title' => __('about.row4_saas_title'),
                    'saas_desc' => __('about.row4_saas_desc'),
                    'mb_title' => __('about.row4_mb_title'),
                    'mb_desc' => __('about.row4_mb_desc'),
                ],
            ];
        @endphp
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 md:gap-4 lg:hidden">
            @foreach($mobileCompareRows as $mRow)
                <div class="rounded-2xl border border-[var(--border)] bg-[var(--surface)] overflow-hidden flex flex-col">
                    <div class="px-4 py-3 border-b border-[var(--border-subtle)] bg-[var(--surface-muted)]">
                        <div class="text-sm font-medium text-[var(--foreground)]">{{ $mRow['feature'] }}</div>
                        <div class="text-xs text-[var(--text-muted)] mt-0.5">{{ $mRow['sub'] }}</div>
                    </div>
                    <div class="divide-y divide-[var(--border-subtle)] flex-1 flex flex-col">
                        <div class="p-4 flex items-start gap-3">
                            <span class="arc-compare-icon saas mt-0.5" aria-hidden="true">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <div class="text-[11px] font-medium uppercase tracking-wider text-[var(--text-muted)] mb-0.5">{{ __('about.saas_title') }}</div>
                                <div class="text-sm font-medium text-[var(--foreground)]">{{ $mRow['saas_title'] }}</div>
                                <div class="text-xs text-[var(--text-secondary)] mt-1 leading-relaxed">{{ $mRow['saas_desc'] }}</div>
                            </div>
                        </div>
                        <div class="p-4 flex items-start gap-3 flex-1 bg-[color-mix(in_oklab,var(--accent)_7%,var(--surface))]">
                            <span class="arc-compare-mark check mt-0.5" aria-hidden="true">
                                <svg class="w-5 h-5 text-teal-700 shrink-0" viewBox="0 0 22 22" fill="none">
                                    <circle cx="11" cy="11" r="10" fill="currentColor"/>
                                    <path d="M6.6 11.3l3 3 5.9-6.4" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 mb-0.5">
                                    <span class="arc-compare-pill-hero font-mono-clean">{{ __('about.mb_pill') }}</span>
                                    <span class="text-[11px] font-medium text-[var(--accent-strong)]">{{ __('about.mb_title') }}</span>
                                </div>
                                <div class="text-sm font-medium text-[var(--foreground)] mt-1">{{ $mRow['mb_title'] }}</div>
                                <div class="text-xs text-[var(--text-secondary)] mt-1 leading-relaxed">{{ $mRow['mb_desc'] }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
            <div class="md:col-span-2 rounded-2xl border border-[var(--border)] bg-[var(--surface)] p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <div class="text-sm font-medium text-[var(--foreground)]">{{ __('about.tfoot_mb_title') }}</div>
                    <div class="text-xs text-[var(--text-secondary)] mt-0.5">{{ __('about.tfoot_mb_sub') }}</div>
                </div>
                <a href="#harga" class="arc-btn-primary !text-xs !py-2.5 sm:!px-5 w-full sm:w-auto whitespace-nowrap shrink-0 inline-flex items-center justify-center gap-1.5">
                    <span>{{ __('about.choose_plan_cta') }}</span>
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </a>
            </div>
        </div>

        {{-- Comparison Table Card (@uiarc/comparison-table — Desktop >= 1024px) --}}
        <div class="hidden lg:block arc-compare-table-card arc-reveal" style="--arc-reveal-delay: 100ms;">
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
                                <div class="font-medium text-[var(--foreground)] text-sm">{{ __('about.row1_feature') }}</div>
                                <div class="text-xs text-[var(--text-muted)] mt-0.5">{{ __('about.row1_sub') }}</div>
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
                                        <div class="arc-compare-item-title">{{ __('about.row1_mb_title') }}</div>
                                        <div class="arc-compare-item-desc">{{ __('about.row1_mb_desc') }}</div>
                                    </div>
                                </div>
                            </td>
                        </tr>

                        {{-- Row 2: Kepemilikan Data --}}
                        <tr>
                            <td class="col-feature">
                                <div class="font-medium text-[var(--foreground)] text-sm">{{ __('about.row2_feature') }}</div>
                                <div class="text-xs text-[var(--text-muted)] mt-0.5">{{ __('about.row2_sub') }}</div>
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
                                        <div class="arc-compare-item-title">{{ __('about.row2_mb_title') }}</div>
                                        <div class="arc-compare-item-desc">{{ __('about.row2_mb_desc') }}</div>
                                    </div>
                                </div>
                            </td>
                        </tr>

                        {{-- Row 3: Performa SEO --}}
                        <tr>
                            <td class="col-feature">
                                <div class="font-medium text-[var(--foreground)] text-sm">{{ __('about.row3_feature') }}</div>
                                <div class="text-xs text-[var(--text-muted)] mt-0.5">{{ __('about.row3_sub') }}</div>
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
                                        <div class="arc-compare-item-title">{{ __('about.row3_mb_title') }}</div>
                                        <div class="arc-compare-item-desc">{{ __('about.row3_mb_desc') }}</div>
                                    </div>
                                </div>
                            </td>
                        </tr>

                        {{-- Row 4: Kelangsungan Lisensi --}}
                        <tr>
                            <td class="col-feature">
                                <div class="font-medium text-[var(--foreground)] text-sm">{{ __('about.row4_feature') }}</div>
                                <div class="text-xs text-[var(--text-muted)] mt-0.5">{{ __('about.row4_sub') }}</div>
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
                                        <div class="arc-compare-item-title">{{ __('about.row4_mb_title') }}</div>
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
                                        <span class="inline-flex items-center justify-center w-3.5 h-3.5 rounded-full bg-[var(--surface-muted)] border border-[var(--border)] text-[var(--text-muted)]">
                                            <svg class="w-2 h-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </span>
                                        {{ __('about.legend_saas') }}
                                    </span>
                                </div>
                            </td>
                            <td class="col-saas">
                                <span class="text-xs text-[var(--text-secondary)] font-normal">{{ __('about.tfoot_saas_note') }}</span>
                            </td>
                            <td class="col-multibasa">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="text-xs text-[var(--foreground)] font-medium">{{ __('about.tfoot_mb_title') }}</div>
                                        <div class="text-[11px] text-[var(--text-secondary)] font-normal">{{ __('about.tfoot_mb_sub') }}</div>
                                    </div>
                                    <a href="#harga" class="arc-btn-primary !text-xs !py-2 !px-4 whitespace-nowrap shrink-0 inline-flex items-center gap-1.5">
                                        <span>{{ __('about.choose_plan_cta') }}</span>
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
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
<section class="bg-[var(--surface)] border-y border-[var(--border)] py-20 lg:py-24" id="harga">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        {{-- Section Editorial Header & Full Comparison Link --}}
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-10 lg:mb-12">
            <div class="max-w-2xl">
                <h2 class="arc-section-title arc-reveal" style="--arc-reveal-delay: 0ms;">
                    {{ __('home.pricing_heading') }}
                </h2>
                <p class="arc-section-lead arc-reveal mt-5 sm:mt-6" style="--arc-reveal-delay: 80ms;">
                    {{ __('home.pricing_lead') }}
                </p>
            </div>

            <div class="hidden sm:flex flex-wrap items-center gap-4 arc-reveal" style="--arc-reveal-delay: 120ms;">
                <a href="{{ $pricingAnchorUrl }}" class="arc-section-link">
                    <span>{{ __('home.compare_all_features') }}</span>
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                </a>
            </div>
        </div>

        {{-- Mobile & Tablet Tabbed Plan Showcase (< 1024px, instant zero-clip switching, Business highlighted by default) --}}
        <div class="block lg:hidden max-w-lg mx-auto space-y-5" id="mobilePricingShowcase">
            {{-- Segmented Plan Switcher --}}
            <div class="bg-[var(--surface-muted)] p-1 rounded-2xl flex items-center justify-between border border-[var(--border)] arc-mobile-plan-tabs" role="tablist" aria-label="{{ __('home.mobile_tabs_aria') }}">
                <button type="button" class="arc-mobile-plan-tab flex-1 py-2 px-1 text-center rounded-xl text-xs font-medium transition-all text-[var(--text-secondary)] hover:text-[var(--foreground)]" data-plan="free" role="tab" aria-selected="false">
                    <span>{{ $freePlanName }}</span>
                </button>
                <button type="button" class="arc-mobile-plan-tab flex-1 py-2 px-1 text-center rounded-xl text-xs font-medium transition-all text-[var(--text-secondary)] hover:text-[var(--foreground)]" data-plan="personal" role="tab" aria-selected="false">
                    <span>{{ $personalPlanName }}</span>
                </button>
                <button type="button" class="arc-mobile-plan-tab flex-1 py-2 px-1 text-center rounded-xl text-xs font-medium transition-all text-[var(--text-secondary)] hover:text-[var(--foreground)] relative" data-plan="business" role="tab" aria-selected="true">
                    <span>{{ $businessPlanName }}</span>
                    <span class="w-1.5 h-1.5 rounded-full bg-teal-500 inline-block ml-0.5"></span>
                </button>
                <button type="button" class="arc-mobile-plan-tab flex-1 py-2 px-1 text-center rounded-xl text-xs font-medium transition-all text-[var(--text-secondary)] hover:text-[var(--foreground)]" data-plan="agency" role="tab" aria-selected="false">
                    <span>{{ $agencyPlanName }}</span>
                </button>
            </div>

            {{-- Instant Tabbed Plan Panel Container (Zero scroll-snap offset bugs) --}}
            <div class="arc-mobile-plan-track">
                {{-- Card 0: Free --}}
                <div class="arc-mobile-plan-card arc-card p-6 rounded-2xl border border-[var(--border)] bg-[var(--surface)] space-y-5" data-plan="free" data-active="false" hidden>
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
                <div class="arc-mobile-plan-card arc-card p-6 rounded-2xl border border-[var(--border)] bg-[var(--surface)] space-y-5" data-plan="personal" data-active="false" hidden>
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

                {{-- Card 2: Business (Single Highlighted Focus — Default Active on Mobile/Tablet) --}}
                <div class="arc-mobile-plan-card arc-card p-6 rounded-2xl border-2 border-[var(--accent)] bg-[var(--surface)] space-y-5 shadow-xs" data-plan="business" data-active="true">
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

                {{-- Card 3: Agency (Lifetime — Calm Neutral Prestige) --}}
                <div class="arc-mobile-plan-card arc-card p-6 rounded-2xl border border-[var(--border)] bg-[var(--surface)] space-y-5" data-plan="agency" data-active="false" hidden>
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xl font-medium text-[var(--foreground)]">{{ $agencyPlanName }}</h3>
                            <span class="arc-badge">{{ __('home.badge_agency') }}</span>
                        </div>
                        <p class="text-xs text-[var(--text-secondary)] mt-1 font-normal">{{ __('home.agency_desc') }}</p>
                        <div class="mt-4 pb-4 border-b border-[var(--border-subtle)]">
                            <div class="text-3xl font-medium tracking-tight text-[var(--foreground)] tabular-nums">{{ $agencyPriceLabel }}</div>
                            <div class="text-xs text-[var(--text-muted)] mt-1 font-normal">{{ __('home.agency_cycle_note') }}</div>
                        </div>
                    </div>

                    <div>
                        <a href="{{ lroute('checkout.show', ['plan' => 'agency']) }}" class="arc-btn-secondary !text-xs w-full text-center !py-2.5">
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
                <button type="button" class="arc-mobile-dot h-1.5 rounded-full transition-all bg-slate-300 dark:bg-slate-700 w-1.5" data-plan="free" aria-label="{{ __('home.dot_free_aria') }}" data-active="false"></button>
                <button type="button" class="arc-mobile-dot h-1.5 rounded-full transition-all bg-slate-300 dark:bg-slate-700 w-1.5" data-plan="personal" aria-label="{{ __('home.dot_personal_aria') }}" data-active="false"></button>
                <button type="button" class="arc-mobile-dot h-1.5 rounded-full transition-all bg-teal-600 w-6" data-plan="business" aria-label="{{ __('home.dot_business_aria') }}" data-active="true"></button>
                <button type="button" class="arc-mobile-dot h-1.5 rounded-full transition-all bg-slate-300 dark:bg-slate-700 w-1.5" data-plan="agency" aria-label="{{ __('home.dot_agency_aria') }}" data-active="false"></button>
            </div>

            {{-- Link to Full Matrix on Pricing page --}}
            <div class="text-center pt-2">
                <a href="{{ $pricingAnchorUrl }}" class="arc-btn-secondary !text-xs !py-2.5 w-full inline-flex items-center justify-center gap-1.5">
                    <span>{{ __('home.open_full_matrix_mobile') }} &rarr;</span>
                </a>
            </div>
        </div>

        {{-- Comparison Table Card (@uiarc/comparison-table — Desktop >= 1024px) --}}
        <div class="hidden lg:block arc-plan-table-card arc-reveal" style="--arc-reveal-delay: 100ms;">
            <div class="arc-plan-table-scroller">
                <div class="arc-plan-table" role="table" aria-label="{{ __('home.table_aria') }}">
                    {{-- Sticky Header Row: Single-Focus Business Highlight + Integrated Differences Switch --}}
                    <div class="arc-plan-head" role="rowgroup">
                        <div class="arc-plan-head-row" role="row">
                            <div class="arc-plan-head-feature gap-3 justify-between" role="columnheader">
                                <span class="text-xs font-medium text-[var(--text-muted)] uppercase tracking-wider">{{ __('home.col_main_features') }}</span>
                                <label class="arc-plan-toggle" title="{{ __('home.diff_only_title') }}">
                                    <input type="checkbox" role="switch" id="planDiffToggle" aria-label="{{ __('home.diff_only_aria') }}" />
                                    <span class="arc-plan-switch" aria-hidden="true">
                                        <span class="arc-plan-thumb"></span>
                                    </span>
                                    <span class="text-xs">{{ __('home.diff_only_label') }}</span>
                                </label>
                            </div>

                            {{-- Column 0: Free --}}
                            <div class="arc-plan-head-cell" role="columnheader" data-col="free">
                                <div>
                                    <div class="flex items-center justify-between gap-2">
                                        <h3 class="text-lg font-medium text-[var(--foreground)]">{{ $freePlanName }}</h3>
                                        <span class="arc-badge">{{ __('home.badge_free') }}</span>
                                    </div>
                                    <p class="text-xs text-[var(--text-secondary)] mt-1 font-normal">{{ __('home.free_desc') }}</p>
                                    <div class="mt-4">
                                        <div class="text-2xl sm:text-3xl font-medium tracking-tight text-[var(--foreground)] tabular-nums">{{ $freePriceLabel }}</div>
                                        <div class="text-xs text-[var(--text-muted)] mt-1 font-normal">{{ __('home.free_cycle_note') }}</div>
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
                                    <h3 class="text-lg font-medium text-[var(--foreground)]">{{ $personalPlanName }}</h3>
                                    <p class="text-xs text-[var(--text-secondary)] mt-1 font-normal">{{ __('home.personal_desc') }}</p>
                                    <div class="mt-4">
                                        <div class="text-2xl sm:text-3xl font-medium tracking-tight text-[var(--foreground)] tabular-nums">{{ $personalPriceLabel }}</div>
                                        <div class="text-xs text-[var(--text-muted)] mt-1 font-normal">{{ __('home.personal_cycle_note') }}</div>
                                    </div>
                                </div>
                                <div class="mt-5">
                                    <a href="{{ lroute('checkout.show', ['plan' => 'personal']) }}" class="arc-btn-secondary !text-xs w-full text-center">
                                        {{ __('home.choose_personal') }}
                                    </a>
                                </div>
                            </div>

                            {{-- Column 2: Business (Single Highlighted Recommended Focus) --}}
                            <div class="arc-plan-head-cell" role="columnheader" data-col="business" data-own="true">
                                <div>
                                    <div class="flex items-center justify-between gap-2">
                                        <h3 class="text-lg font-medium text-[var(--foreground)]">{{ $businessPlanName }}</h3>
                                        <span class="arc-badge arc-badge-accent">{{ __('home.badge_popular') }}</span>
                                    </div>
                                    <p class="text-xs text-[var(--text-secondary)] mt-1 font-normal">{{ __('home.business_desc') }}</p>
                                    <div class="mt-4">
                                        <div class="text-2xl sm:text-3xl font-medium tracking-tight text-[var(--foreground)] tabular-nums">{{ $businessPriceLabel }}</div>
                                        <div class="text-xs text-[var(--text-muted)] mt-1 font-normal">{{ __('home.business_cycle_note') }}</div>
                                    </div>
                                </div>
                                <div class="mt-5">
                                    <a href="{{ lroute('checkout.show', ['plan' => 'business']) }}" class="arc-btn-primary !text-xs w-full text-center">
                                        {{ __('home.choose_business') }}
                                    </a>
                                </div>
                            </div>

                            {{-- Column 3: Agency (Calm Prestige Neutral, No Competing Accent Tint) --}}
                            <div class="arc-plan-head-cell" role="columnheader" data-col="agency">
                                <div>
                                    <div class="flex flex-wrap items-center justify-between gap-1.5">
                                        <h3 class="text-lg font-medium text-[var(--foreground)]">{{ $agencyPlanName }}</h3>
                                        <span class="arc-badge !text-[10px] !px-2 !py-0.5 whitespace-nowrap">{{ __('home.badge_agency') }}</span>
                                    </div>
                                    <p class="text-xs text-[var(--text-secondary)] mt-1 font-normal">{{ __('home.agency_desc') }}</p>
                                    <div class="mt-4">
                                        <div class="text-2xl sm:text-3xl font-medium tracking-tight text-[var(--foreground)] tabular-nums">{{ $agencyPriceLabel }}</div>
                                        <div class="text-xs text-[var(--text-muted)] mt-1 font-normal">{{ __('home.agency_cycle_note') }}</div>
                                    </div>
                                </div>
                                <div class="mt-5">
                                    <a href="{{ lroute('checkout.show', ['plan' => 'agency']) }}" class="arc-btn-secondary !text-xs w-full text-center">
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
                            <div class="arc-plan-cell" role="cell" data-col="business" data-own="true">
                                <span class="arc-plan-val-text font-medium">{{ __('home.val_5_domains') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency">
                                <span class="arc-plan-val-text font-medium text-[var(--foreground)]">{{ __('home.val_unlimited_full') }}</span>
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
                            <div class="arc-plan-cell" role="cell" data-col="business" data-own="true">
                                <span class="arc-plan-val-text">{{ __('home.val_1_year') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency">
                                <span class="arc-plan-val-text font-medium text-[var(--foreground)]">{{ __('home.val_lifetime') }}</span>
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
                            <div class="arc-plan-cell" role="cell" data-col="business" data-own="true">
                                <span class="arc-plan-val-text">{{ $businessPriceLabel }} {{ __('home.per_year_short') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency">
                                <span class="arc-plan-val-text font-medium text-[var(--foreground)]">{{ __('home.renewal_agency_val') }}</span>
                            </div>
                        </div>

                        {{-- Row 4: Target Languages --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('home.row_languages_long') }}</span>
                                <span class="arc-plan-hint">{{ __('home.row_languages_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text">{{ __('home.val_1_target_lang') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-val-text">{{ __('home.val_unlimited') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business" data-own="true">
                                <span class="arc-plan-val-text font-medium">{{ __('home.val_unlimited') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency">
                                <span class="arc-plan-val-text">{{ __('home.val_unlimited') }}</span>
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
                            <div class="arc-plan-cell" role="cell" data-col="business" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('home.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency">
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
                            <div class="arc-plan-cell" role="cell" data-col="business" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('home.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency">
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
                                <span class="arc-plan-val-text text-xs text-[var(--text-muted)] font-normal">{{ __('home.val_manual_zip') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('home.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('home.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('home.included') }}</span>
                                </span>
                            </div>
                        </div>

                        {{-- Row 8: Agency White-Label (Consistent SVG Checkmark) --}}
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
                            <div class="arc-plan-cell" role="cell" data-col="business" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-cross" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12" /></svg>
                                    <span class="sr-only">{{ __('home.not_included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('home.val_full_active') }}</span>
                                </span>
                            </div>
                        </div>

                        {{-- Row 9: Priority Support --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('home.row_support_long') }}</span>
                                <span class="arc-plan-hint">{{ __('home.row_support_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text text-xs text-[var(--text-muted)] font-normal">{{ __('home.val_wp_community') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-val-text">{{ __('home.val_standard_support') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business" data-own="true">
                                <span class="arc-plan-val-text font-medium">{{ __('home.val_fast_priority') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency">
                                <span class="arc-plan-val-text font-medium text-[var(--foreground)]">{{ __('home.val_vip_agency') }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- Banner Callout to Full Comparison (No Redundant 2nd CTA Row) --}}
                    <div role="rowgroup">
                        <div role="row">
                            <div role="cell" class="px-6 py-4 bg-[var(--surface-muted)] border-t border-[var(--border)] flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                                <div class="flex items-center gap-3 text-xs text-[var(--text-secondary)] font-normal">
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="arc-plan-check" style="width: 15px; height: 15px;" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                        <span>{{ __('home.included') }}</span>
                                    </span>
                                    <span class="opacity-35" aria-hidden="true">&middot;</span>
                                    <span>{{ __('home.matrix_callout') }}</span>
                                </div>
                                <a href="{{ $pricingAnchorUrl }}" class="arc-btn-secondary !text-xs !py-1.5 inline-flex items-center gap-1.5 whitespace-nowrap shrink-0">
                                    <span>{{ __('home.open_full_matrix_desktop') }} &rarr;</span>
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

{{-- Band 6: Editorial Split Closing Call to Action (Dedicated .arc-cta-editorial grid) --}}
<section class="arc-cta py-16 lg:py-20" aria-labelledby="cta-title">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="arc-cta-editorial">
            <div class="arc-cta-editorial-copy">
                <h2 id="cta-title" class="arc-cta-title">
                    {{ __('home.cta_title') }}
                </h2>
                <p class="arc-cta-description">
                    {{ __('home.cta_desc') }}
                </p>
                <p class="arc-cta-note">
                    <span>{{ __('home.cta_note') }}</span>
                </p>
            </div>
            <div class="arc-cta-editorial-side">
                <div class="arc-cta-actions">
                    <a href="{{ route('download.free') }}" class="arc-cta-link" data-variant="primary">
                        <span>{{ __('home.download_free_zip') }}</span>
                        <svg class="arc-cta-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                    </a>
                    <a href="{{ lroute('docs') }}" class="arc-cta-link" data-variant="secondary">
                        <span>{{ __('home.cta_read_docs') }}</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Band 7: Editorial 2-Column Frequently Asked Questions (Zero Redundant Search Box) --}}
<section class="arc-faq py-16 lg:py-20 bg-[var(--surface)] border-t border-[var(--border)]" id="faq" data-arc-faq data-variant="accordion" aria-labelledby="home-faq-title">
    <div class="arc-faq-editorial">
        <div class="arc-faq-editorial-aside">
            <h2 id="home-faq-title" class="arc-section-title">{{ __('home.faq_heading') }}</h2>
            <p class="text-sm sm:text-base text-[var(--text-secondary)] leading-relaxed">{{ __('home.faq_desc') }}</p>
            <div class="arc-faq-editorial-contact">
                <div class="text-sm font-medium text-[var(--foreground)]">{{ __('home.faq_contact_title') }}</div>
                <p class="text-xs text-[var(--text-secondary)] leading-relaxed">{{ __('home.faq_contact_desc') }}</p>
                <a href="{{ lroute('contact') }}" class="arc-faq-editorial-link">
                    <span>{{ __('nav.contact') }}</span>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </a>
            </div>
        </div>

        {{-- Clean 6-Item FAQ List --}}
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
        const serpPriceEl = document.getElementById('demo-serp-price');
        if (serpPriceEl) serpPriceEl.textContent = d.price;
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
            b.className = 'arc-studio-lang-btn';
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

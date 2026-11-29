@extends('layouts.app')

@section('title', __('home.page_title'))

@php
    $heroVideo = app(\App\Services\Seo\SeoSettingsService::class)->heroVideoMetadata(current_locale(), $siteSettings ?? []);
    $heroOrigin = rtrim(request()->getSchemeAndHttpHost(), '/');
    $heroEmbedSrc = $heroVideo['embed_url']
        . '?autoplay=1&mute=1&controls=0&disablekb=1&fs=0&iv_load_policy=3'
        . '&loop=1&playlist=' . $heroVideo['id']
        . '&modestbranding=1&playsinline=1&rel=0&cc_load_policy=0&enablejsapi=1'
        . '&origin=' . rawurlencode($heroOrigin);
@endphp

@push('head')
    <link rel="preload" as="image" href="{{ $heroVideo['poster_src'] }}" fetchpriority="high">
    <link rel="preconnect" href="https://www.youtube.com" crossorigin>
    <link rel="preconnect" href="https://i.ytimg.com" crossorigin>
    <link rel="preconnect" href="https://www.google.com" crossorigin>
    <link rel="dns-prefetch" href="https://googlevideo.com">
    <link rel="dns-prefetch" href="https://fonts.gstatic.com">
    <script async src="https://www.youtube.com/iframe_api"></script>
    <meta property="og:video" content="{{ $heroVideo['embed_url'] }}">
    <meta property="og:video:url" content="{{ $heroVideo['embed_url'] }}">
    <meta property="og:video:secure_url" content="{{ $heroVideo['embed_url'] }}">
    <meta property="og:video:type" content="text/html">
    <meta property="og:video:width" content="{{ $heroVideo['width'] }}">
    <meta property="og:video:height" content="{{ $heroVideo['height'] }}">
@endpush

@section('content')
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
    </div>

    {{-- Studio Demo Video Stage (@uiarc/hero-lumen Architecture, Pure Rounded Chromeless YouTube 16:8 Showcase) --}}
    <div class="arc-hero-stage">
        <div class="arc-hero-perspective">
            <div class="arc-hero-tilt" id="mlbs-studio-root">
                <div class="arc-hero-video" data-hero-video-stage data-playing="false" role="region" aria-label="{{ __('home.video_aria') }}">
                    <div class="arc-hero-video-frame" aria-hidden="true">
                        <iframe
                            id="hero-demo-video"
                            src="{{ $heroEmbedSrc }}"
                            title="{{ $heroVideo['title'] }}"
                            width="{{ $heroVideo['width'] }}"
                            height="{{ $heroVideo['height'] }}"
                            tabindex="-1"
                            loading="eager"
                            allow="autoplay; encrypted-media; picture-in-picture"
                            referrerpolicy="strict-origin-when-cross-origin"
                            data-youtube-id="{{ $heroVideo['id'] }}"
                        ></iframe>
                    </div>
                    <img
                        src="{{ $heroVideo['poster_src'] }}"
                        alt="{{ __('home.video_aria') }}"
                        width="{{ $heroVideo['width'] }}"
                        height="{{ $heroVideo['height'] }}"
                        fetchpriority="high"
                        decoding="async"
                        class="arc-hero-video-poster"
                        draggable="false"
                    >
                    <div class="arc-hero-video-curtain" aria-hidden="true">
                        <div class="arc-hero-intro-inner">
                            <span class="arc-hero-intro-eyebrow">MULTIBASA FOR WORDPRESS</span>
                            <span class="arc-hero-intro-title">
                                <span>Turn one WordPress site</span>
                                <span class="arc-hero-intro-accent">into any language you need.</span>
                            </span>
                            <span class="arc-hero-intro-sub">No theme rebuilds, no duplicate sites, and no monthly per-word fees.</span>
                            <div class="arc-hero-intro-pills">
                                <span class="arc-hero-intro-pill" style="--pill-delay: 240ms"><span class="arc-hero-intro-code">EN</span><span>English</span></span>
                                <span class="arc-hero-intro-pill" style="--pill-delay: 420ms"><span class="arc-hero-intro-code">KO</span><span>한국어</span></span>
                                <span class="arc-hero-intro-pill" style="--pill-delay: 600ms"><span class="arc-hero-intro-code">AR</span><span>العربية RTL</span></span>
                                <span class="arc-hero-intro-pill" style="--pill-delay: 780ms"><span class="arc-hero-intro-code">JA</span><span>日本語</span></span>
                                <span class="arc-hero-intro-pill" style="--pill-delay: 960ms"><span class="arc-hero-intro-code">ES</span><span>Español</span></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Band 2: Ecosystem Logo Marquee (@uiarc/logo-marquee — GitHub Reference Style) --}}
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
        </div>
    </div>
</section>

{{-- Band 3: GitHub-Style Sticky Scroll Accordion Tour (Auto-Scroll Synced, Zero Popup) --}}
<section class="bg-[var(--surface)] border-t border-[var(--border)] arc-tour-section" id="kapabilitas">
    <div class="arc-tour-scroll-track" data-tour-track>
        <div class="arc-tour-sticky" data-tour-sticky>
            <div class="max-w-7xl mx-auto px-4 sm:px-6 w-full">
        @php
            $screenAsset = static function (string $file): string {
                $path = public_path('images/plugin-screens/' . $file);
                $ver = is_file($path) ? (string) @filemtime($path) : '1';
                return asset('images/plugin-screens/' . $file) . '?v=' . $ver;
            };
            $pluginTourItems = [
                [
                    'key' => 'live-editor',
                    'crumb' => __('home.tour1_crumb'),
                    'img' => $screenAsset('live-editor.png'),
                    'title' => __('home.tour1_title'),
                    'desc' => __('home.tour1_desc'),
                    'meta' => 'MultiBasa Live',
                    'status' => __('home.tour1_status'),
                ],
                [
                    'key' => 'wizard-oneclick',
                    'crumb' => __('home.tour2_crumb'),
                    'img' => $screenAsset('wizard-oneclick.png'),
                    'title' => __('home.tour2_title'),
                    'desc' => __('home.tour2_desc'),
                    'meta' => __('home.tour2_meta'),
                    'status' => __('home.tour2_status'),
                ],
                [
                    'key' => 'providers-ai',
                    'crumb' => __('home.tour3_crumb'),
                    'img' => $screenAsset('providers-ai.png'),
                    'title' => __('home.tour3_title'),
                    'desc' => __('home.tour3_desc'),
                    'meta' => __('home.tour3_meta'),
                    'status' => __('home.tour3_status'),
                ],
                [
                    'key' => 'seo-slugs',
                    'crumb' => __('home.tour4_crumb'),
                    'img' => $screenAsset('seo-slugs.png'),
                    'title' => __('home.tour4_title'),
                    'desc' => __('home.tour4_desc'),
                    'meta' => __('home.tour4_meta'),
                    'status' => __('home.tour4_status'),
                ],
                [
                    'key' => 'all-languages',
                    'crumb' => __('home.tour5_crumb'),
                    'img' => $screenAsset('all-languages.png'),
                    'title' => __('home.tour5_title'),
                    'desc' => __('home.tour5_desc'),
                    'meta' => __('home.tour5_meta'),
                    'status' => __('home.tour5_status'),
                ],
                [
                    'key' => 'themes-plugins',
                    'crumb' => __('home.tour6_crumb'),
                    'img' => $screenAsset('themes-plugins.png'),
                    'title' => __('home.tour6_title'),
                    'desc' => __('home.tour6_desc'),
                    'meta' => __('home.tour6_meta'),
                    'status' => __('home.tour6_status'),
                ],
                [
                    'key' => 'glossary-rules',
                    'crumb' => __('home.tour7_crumb'),
                    'img' => $screenAsset('glossary-rules.png'),
                    'title' => __('home.tour7_title'),
                    'desc' => __('home.tour7_desc'),
                    'meta' => __('home.tour7_meta'),
                    'status' => __('home.tour7_status'),
                ],
                [
                    'key' => 'switcher-themes',
                    'crumb' => __('home.tour8_crumb'),
                    'img' => $screenAsset('switcher-themes.png'),
                    'title' => __('home.tour8_title'),
                    'desc' => __('home.tour8_desc'),
                    'meta' => __('home.tour8_meta'),
                    'status' => __('home.tour8_status'),
                ],
            ];
        @endphp

        <div class="arc-tour" data-arc-tour style="--tour-progress: 0.08;">
            {{-- Editorial Header (Left Top on Desktop, Top on Mobile) --}}
            <div class="arc-tour-head">
                <h2 class="arc-section-title arc-reveal" style="--arc-reveal-delay: 0ms;">{{ __('home.tour_heading') }}</h2>
                <p class="arc-tour-lead arc-reveal" style="--arc-reveal-delay: 80ms;">{{ __('home.tour_subtitle') }}</p>
            </div>

            {{-- Numbered 01-08 Auto-Scroll Accordion List --}}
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
                            aria-expanded="{{ $index === 0 ? 'true' : 'false' }}"
                            tabindex="{{ $index === 0 ? '0' : '-1' }}"
                            data-tour-tab="{{ $index }}"
                            data-active="{{ $index === 0 ? 'true' : 'false' }}"
                            data-tour-crumb="{{ $item['crumb'] }}"
                            data-tour-title="{{ $item['title'] }}"
                            data-tour-meta="{{ $item['meta'] }}"
                            data-tour-status="{{ $item['status'] }}"
                        >
                            <span class="arc-tour-row">
                                <span class="arc-tour-num">{{ sprintf('%02d', $index + 1) }}</span>
                                <span class="arc-tour-title">{{ $item['title'] }}</span>
                                <svg class="arc-tour-chevron" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
                                </svg>
                            </span>
                            <span class="arc-tour-detail" aria-hidden="{{ $index === 0 ? 'false' : 'true' }}">
                                <span class="arc-tour-detail-inner">
                                    <span class="arc-tour-progress" aria-hidden="true">
                                        <span class="arc-tour-progress-fill"></span>
                                    </span>
                                    <span class="arc-tour-detail-body">
                                        <span class="arc-tour-desc block">{{ $item['desc'] }}</span>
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

            {{-- Right Authentic Plugin UI Screenshot Stage (Sticky, Zero Popup) --}}
            <div class="arc-tour-stage arc-reveal-stage" style="--arc-reveal-delay: 100ms;">
                <figure class="arc-tour-frame">
                    <div class="arc-tour-bar">
                        <span class="arc-tour-crumb font-mono-clean" data-tour-crumb-display>{{ $pluginTourItems[0]['crumb'] }}</span>
                        <span class="arc-tour-step-meta font-mono-clean" aria-hidden="true">
                            <span data-tour-step-display>01 / {{ str_pad((string) count($pluginTourItems), 2, '0', STR_PAD_LEFT) }}</span>
                        </span>
                    </div>

                    <div class="arc-tour-canvas">
                        @foreach($pluginTourItems as $index => $item)
                            <div class="arc-tour-scene" id="arc-tour-panel-{{ $index }}" role="tabpanel" aria-labelledby="arc-tour-tab-{{ $index }}" data-tour-scene="{{ $index }}" data-active="{{ $index === 0 ? 'true' : 'false' }}" aria-hidden="{{ $index === 0 ? 'false' : 'true' }}">
                                <img
                                    src="{{ $item['img'] }}"
                                    alt="{{ $item['title'] }}"
                                    class="arc-tour-screen-img"
                                    loading="{{ $index === 0 ? 'eager' : 'lazy' }}"
                                    decoding="async"
                                    width="1280"
                                    height="800"
                                >
                            </div>
                        @endforeach

                        {{-- Real Euclidean Corner Page-Curl Layers (driven cleanly at 60fps by initArcProductTour) --}}
                        <div class="arc-tour-curl-cast" data-tour-curl-cast aria-hidden="true" hidden>
                            <div class="arc-tour-curl-cast-grad" data-tour-curl-cast-grad></div>
                        </div>
                        <div class="arc-tour-curl-wrap" data-tour-curl-wrap aria-hidden="true" hidden>
                            <div class="arc-tour-curl-flap" data-tour-curl-flap>
                                <img class="arc-tour-curl-back-img" data-tour-curl-back-img src="" alt="" aria-hidden="true">
                                <div class="arc-tour-curl-paper" data-tour-curl-paper></div>
                            </div>
                        </div>
                    </div>

                    <figcaption class="arc-tour-caption">
                        <div class="arc-tour-caption-meta">
                            <span class="font-medium text-[var(--foreground)]" data-tour-meta-display>{{ $pluginTourItems[0]['meta'] }}</span>
                            <span class="opacity-35" aria-hidden="true">&middot;</span>
                            <span class="text-[var(--text-secondary)] font-mono-clean text-xs" data-tour-status-display>{{ $pluginTourItems[0]['status'] }}</span>
                        </div>
                        <div class="arc-tour-nav-group">
                            <button
                                type="button"
                                class="arc-tour-nav-btn"
                                data-tour-prev
                                disabled
                                aria-label="{{ __('home.tour_prev_aria') }}"
                            >
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                                </svg>
                            </button>
                            <button
                                type="button"
                                class="arc-tour-nav-btn"
                                data-tour-next
                                aria-label="{{ __('home.tour_next_aria') }}"
                            >
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                                </svg>
                            </button>
                        </div>
                    </figcaption>
                </figure>

                <div class="arc-tour-sr" aria-live="polite" data-tour-live></div>
            </div>
        </div>
            </div>
        </div>
    </div>
</section>

{{-- Band 4: Arc UI Comparison Table (@uiarc/comparison-table) --}}
<section class="bg-[var(--background)] border-t border-[var(--border)] py-20 lg:py-24" id="perbandingan">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        {{-- Section Editorial Header --}}
        <div class="max-w-2xl mb-10 lg:mb-12">
            <h2 class="arc-section-title arc-reveal" style="--arc-reveal-delay: 0ms;">
                {{ __('home.compare_title') }}
            </h2>
            <p class="arc-section-lead arc-reveal mt-4" style="--arc-reveal-delay: 80ms;">
                {{ __('home.compare_subtitle') }}
            </p>
        </div>

        {{-- Mobile & Tablet Stacked Comparison Cards (< 1024px) --}}
        @php
            $mobileCompareRows = [
                [
                    'feature' => __('about.row1_feature'),
                    'saas_title' => __('about.row1_saas_title'),
                    'saas_desc' => __('about.row1_saas_desc'),
                    'mb_title' => __('about.row1_mb_title'),
                    'mb_desc' => __('about.row1_mb_desc'),
                ],
                [
                    'feature' => __('about.row2_feature'),
                    'saas_title' => __('about.row2_saas_title'),
                    'saas_desc' => __('about.row2_saas_desc'),
                    'mb_title' => __('about.row2_mb_title'),
                    'mb_desc' => __('about.row2_mb_desc'),
                ],
                [
                    'feature' => __('about.row3_feature'),
                    'saas_title' => __('about.row3_saas_title'),
                    'saas_desc' => __('about.row3_saas_desc'),
                    'mb_title' => __('about.row3_mb_title'),
                    'mb_desc' => __('about.row3_mb_desc'),
                ],
                [
                    'feature' => __('about.row4_feature'),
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
                    </div>
                    <div class="divide-y divide-[var(--border-subtle)] flex-1 flex flex-col">
                        <div class="p-4 flex items-start gap-3">
                            <span class="arc-compare-icon saas mt-0.5" aria-hidden="true">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <div class="text-xs font-medium text-[var(--text-muted)] mb-0.5">{{ __('about.saas_title') }}</div>
                                <div class="text-sm font-medium text-[var(--foreground)]">{{ $mRow['saas_title'] }}</div>
                                <div class="text-xs text-[var(--text-secondary)] mt-1 leading-relaxed">{{ $mRow['saas_desc'] }}</div>
                            </div>
                        </div>
                        <div class="p-4 flex items-start gap-3 flex-1 bg-[color-mix(in_oklab,var(--accent)_6%,var(--surface))]">
                            <span class="arc-compare-mark check mt-0.5" aria-hidden="true">
                                <svg class="w-5 h-5 text-teal-700 shrink-0" viewBox="0 0 22 22" fill="none">
                                    <circle cx="11" cy="11" r="10" fill="currentColor"/>
                                    <path d="M6.6 11.3l3 3 5.9-6.4" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 mb-0.5">
                                    <span class="text-xs font-medium text-[var(--accent-strong)]">{{ __('about.mb_title') }}</span>
                                    <span class="arc-compare-pill-hero">{{ __('about.mb_pill') }}</span>
                                </div>
                                <div class="text-sm font-medium text-[var(--foreground)] mt-1">{{ $mRow['mb_title'] }}</div>
                                <div class="text-xs text-[var(--text-secondary)] mt-1 leading-relaxed">{{ $mRow['mb_desc'] }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
            <div class="md:col-span-2 rounded-2xl border border-[var(--border)] bg-[var(--surface)] p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="text-sm font-medium text-[var(--foreground)]">{{ __('about.tfoot_mb_title') }}</div>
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
                                <span class="text-sm font-medium text-[var(--foreground)] block">{{ __('about.col_param') }}</span>
                            </th>
                            <th class="col-saas" scope="col">
                                <span class="text-base font-medium text-[var(--foreground)] block">{{ __('about.saas_title') }}</span>
                                <span class="text-xs text-[var(--text-muted)] font-normal block mt-0.5">{{ __('about.saas_cost_tag') }}</span>
                            </th>
                            <th class="col-multibasa" scope="col">
                                <div class="flex items-center gap-2">
                                    <span class="text-base font-medium text-[var(--foreground)]">{{ __('about.mb_title') }}</span>
                                    <span class="arc-compare-pill-hero shrink-0 whitespace-nowrap">{{ __('about.mb_pill') }}</span>
                                </div>
                                <span class="text-xs text-[var(--accent-strong)] font-normal block mt-0.5">{{ __('about.mb_asset_tag') }}</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {{-- Row 1: Kepemilikan Data --}}
                        <tr>
                            <td class="col-feature">
                                <div class="font-medium text-[var(--foreground)] text-sm">{{ __('about.row1_feature') }}</div>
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

                        {{-- Row 2: Biaya AI --}}
                        <tr>
                            <td class="col-feature">
                                <div class="font-medium text-[var(--foreground)] text-sm">{{ __('about.row2_feature') }}</div>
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

                        {{-- Row 3: Kecepatan & Privasi --}}
                        <tr>
                            <td class="col-feature">
                                <div class="font-medium text-[var(--foreground)] text-sm">{{ __('about.row3_feature') }}</div>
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

                        {{-- Row 4: Desain & SEO --}}
                        <tr>
                            <td class="col-feature">
                                <div class="font-medium text-[var(--foreground)] text-sm">{{ __('about.row4_feature') }}</div>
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
                            <td class="col-feature" colspan="2">
                                <span class="text-xs text-[var(--text-secondary)] font-normal">{{ __('about.tfoot_mb_title') }}</span>
                            </td>
                            <td class="col-multibasa">
                                <div class="flex items-center justify-end">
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
<section class="bg-[var(--surface)] border-t border-[var(--border)] py-20 lg:py-24" id="harga">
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
                <div class="arc-mobile-plan-card arc-card p-6 rounded-2xl border border-[var(--accent-border)] bg-[var(--surface)] space-y-5" data-plan="business" data-active="true">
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
                                <span class="text-xs font-medium text-[var(--text-muted)]">{{ __('home.col_main_features') }}</span>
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

                    {{-- Body Rows: Crisp 1-line Arc Feature Labels (Zero Sub-Paragraph Spam) --}}
                    <div role="rowgroup">
                        {{-- Row 1: Domain Quota --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('home.row_domains') }}</span>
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
                                <span>{{ __('home.row_renewal') }}</span>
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
                                <span>{{ __('home.row_languages') }}</span>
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
                                <span>{{ __('home.row_wc_elementor') }}</span>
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
                                <span>{{ __('home.row_seo_slug') }}</span>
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
                                <span>{{ __('home.row_autoupdate') }}</span>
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

                        {{-- Row 8: Agency White-Label --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('home.row_whitelabel') }}</span>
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
                                <span>{{ __('home.row_support') }}</span>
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

{{-- Band 6: Official Arc Centered Closing Call to Action (@uiarc/cta-section) --}}
<section class="arc-cta bg-[var(--background)] border-t border-[var(--border)] py-16 lg:py-20" data-variant="centered" aria-labelledby="cta-title">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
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
@endsection

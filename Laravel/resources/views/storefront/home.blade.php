@extends('layouts.app')

@section('title', __('home.page_title'))
@section('footer_variant', 'logo')
@section('footer_from', 'background')

@php
    $heroVideo = app(\App\Services\Seo\SeoSettingsService::class)->heroVideoMetadata(current_locale(), $siteSettings ?? []);
    $heroOrigin = rtrim(request()->getSchemeAndHttpHost(), '/');
    $heroEmbedSrc = $heroVideo['embed_url']
        . '?autoplay=1&mute=1&controls=0&disablekb=1&fs=0&iv_load_policy=3'
        . '&loop=1&playlist=' . $heroVideo['id']
        . '&modestbranding=1&playsinline=1&rel=0&cc_load_policy=0&enablejsapi=1'
        . '&origin=' . rawurlencode($heroOrigin);

    $homeLocale = current_locale();
    $homePlansBySlug = ($plans ?? collect())->keyBy('slug');
    $hpFree = $homePlansBySlug->get('free');
    $hpPersonal = $homePlansBySlug->get('personal');
    $hpBusiness = $homePlansBySlug->get('business');
    $hpAgency = $homePlansBySlug->get('agency');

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

@push('styles')
    @vite(['resources/css/home-stage.css'])
@endpush

@section('content')
<div data-home-stage-root>
    {{-- =====================================================================
         Band 1: Scroll-Driven Aurora Stage & 3D Laptop YouTube Demo (#stage)
         ===================================================================== --}}
    <section id="stage" class="hm-hero-stage hm-aurora-stage" aria-label="{{ __('home.video_aria') }}">
        <div class="hm-hero-sticky">
            <div class="hm-aurora-bg" aria-hidden="true">
                <div class="hm-aurora-silk"></div>
                <svg class="hm-stage-contours" viewBox="0 0 1440 900" fill="none" preserveAspectRatio="none">
                    <path d="M-120 740C280 510 560 440 880 500C1140 550 1320 420 1560 210" stroke="url(#hmContourGrad)" stroke-width="1" />
                    <path d="M-80 310C220 470 590 480 910 310C1160 175 1340 120 1520 160" stroke="url(#hmContourGrad)" stroke-width="1" />
                    <defs>
                        <linearGradient id="hmContourGrad" x1="0" y1="0" x2="1440" y2="900" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#9aeccd" stop-opacity="0" />
                            <stop offset="50%" stop-color="#9aeccd" stop-opacity="0.55" />
                            <stop offset="100%" stop-color="#52e5ab" stop-opacity="0" />
                        </linearGradient>
                    </defs>
                </svg>
            </div>

            <canvas class="hm-streak-canvas" aria-hidden="true"></canvas>

            <div class="hm-hero-wordmark" aria-hidden="true">MultiBasa</div>

            {{-- Centered Atmospheric Headline & Action Pills --}}
            <div class="hm-hero-copy">
                <a href="{{ lroute('features') }}" class="hm-announcement">
                    <span class="hm-announcement-dot" aria-hidden="true"></span>
                    <span>MultiBasa v{{ $latestRelease?->version ?? '1.0' }}<span class="hidden sm:inline"> {{ __('home.hero_release_stable') }}</span></span>
                    <span class="opacity-45" aria-hidden="true">&middot;</span>
                    <span class="font-medium text-[#bdf3df]"><span class="sm:hidden">{{ __('home.hero_release_cta_short') }}</span><span class="hidden sm:inline">{{ __('home.hero_release_cta') }}</span></span>
                    <svg class="w-3.5 h-3.5 opacity-80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </a>

                <h1 class="hm-hero-title">
                    {{ __('home.hero_title') }}
                </h1>

                <p class="hm-hero-sub">
                    {{ __('home.hero_subtitle') }}
                </p>

                <div class="hm-hero-actions">
                    <a href="{{ route('download.free') }}" class="hm-pill-white">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <span>{{ __('home.hero_btn_free') }}{{ $latestRelease ? ' · v'.$latestRelease->version : '' }}</span>
                    </a>
                    <a href="{{ lroute('pricing') }}" class="hm-pill-ghost">
                        <span>{{ __('home.hero_btn_pro') }}</span>
                        <svg class="w-4 h-4 opacity-80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </a>
                </div>
            </div>

            <button type="button" class="hm-scroll-cue" data-hm-scroll-open>
                <span>{{ __('home.stage_scroll_open') }}</span>
            </button>

            {{-- 3D Opening Laptop Stage with Chromeless YouTube Demo Video --}}
            <div class="hm-laptop-rig">
                <div class="hm-laptop-3d">
                    <div class="hm-laptop-lid" id="mlbs-studio-root" data-hm-stage-managed="1">
                        <div class="hm-laptop-lid-face">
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
                        <div class="hm-laptop-lid-back" aria-hidden="true"></div>
                    </div>

                    <div class="hm-laptop-deck-3d" aria-hidden="true">
                        <div class="hm-kb-hinge"></div>
                        <div class="hm-kb-well">
                            <div class="hm-kb-row hm-kb-r1">@for($k = 0; $k < 13; $k++)<span></span>@endfor</div>
                            <div class="hm-kb-row hm-kb-r2">@for($k = 0; $k < 13; $k++)<span></span>@endfor</div>
                            <div class="hm-kb-row hm-kb-r3">@for($k = 0; $k < 12; $k++)<span></span>@endfor</div>
                            <div class="hm-kb-row hm-kb-r4">@for($k = 0; $k < 11; $k++)<span></span>@endfor</div>
                            <div class="hm-kb-row hm-kb-r5"><span></span><span></span><span class="hm-kb-space"></span><span></span><span></span></div>
                        </div>
                        <div class="hm-kb-trackpad"></div>
                        <div class="hm-kb-lip"></div>
                    </div>
                </div>
            </div>

            <div class="hm-stage-watch-bar">
                <a href="#fitur-utama" class="hm-stage-watch-btn">
                    <span>{{ __('home.stage_watch_cta') }}</span>
                </a>
            </div>
        </div>
    </section>

    {{-- =====================================================================
         Middle Overlapping Rounded Sheet (#030605 Dark / #F1F7F6 Light)
         ===================================================================== --}}
    <div class="hm-sheet">
        {{-- Band 2: Continuous Ecosystem Marquee --}}
        <section class="hm-marquee-section" aria-label="{{ __('home.marquee_aria') }}">
            <div class="hm-container">
                <p class="hm-marquee-caption">{{ __('home.marquee_title') }}</p>
            </div>
            @php
                $brands = [
                    ['name' => 'WordPress 6.4–6.8+', 'icon' => 'wordpress.svg'],
                    ['name' => 'WooCommerce', 'icon' => 'woocommerce.svg'],
                    ['name' => 'Elementor v3 & v4', 'icon' => 'elementor.svg'],
                    ['name' => 'Google Gemini AI', 'icon' => 'gemini.svg'],
                    ['name' => 'DeepL API', 'icon' => 'deepl.svg'],
                    ['name' => 'OpenAI GPT-4o', 'icon' => 'openai.svg'],
                    ['name' => 'Yoast SEO', 'icon' => 'yoast.svg'],
                    ['name' => 'Rank Math SEO', 'icon' => 'rankmath.svg'],
                    ['name' => 'PHP 8.0–8.4+', 'icon' => 'php.svg'],
                ];
            @endphp
            <div class="hm-marquee-viewport">
                <div class="hm-marquee-track">
                    <ul class="hm-marquee-list">
                        @foreach($brands as $b)
                            <li class="hm-marquee-item">
                                <img src="{{ asset('images/logos/' . $b['icon']) }}" alt="" aria-hidden="true" width="22" height="22" loading="lazy" decoding="async">
                                <span>{{ $b['name'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <ul class="hm-marquee-list" aria-hidden="true">
                        @foreach($brands as $b)
                            <li class="hm-marquee-item">
                                <img src="{{ asset('images/logos/' . $b['icon']) }}" alt="" aria-hidden="true" width="22" height="22" loading="lazy" decoding="async">
                                <span>{{ $b['name'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </section>

        {{-- Band 3: Interactive Scroll-Driven 3D Cube Showcase (#fitur-utama) --}}
        <section id="fitur-utama" class="hm-stack-section" data-hm-stack>
            <div class="hm-stack-sticky">
                <div class="hm-container w-full">
                    <div class="hm-stack-grid">
                        {{-- Left Sticky Controls --}}
                        <div class="hm-stack-nav-col">
                            <h2 class="hm-section-title">{{ __('home.stack_title') }}</h2>

                            <div class="arc-tour-list" role="tablist" data-hm-stack-tabs aria-orientation="vertical" aria-label="{{ __('home.tour_list_aria') }}">
                                @php
                                    $stackItems = [
                                        ['title' => __('home.stack1_title'), 'desc' => __('home.stack1_desc')],
                                        ['title' => __('home.stack2_title'), 'desc' => __('home.stack2_desc')],
                                        ['title' => __('home.stack3_title'), 'desc' => __('home.stack3_desc')],
                                        ['title' => __('home.stack4_title'), 'desc' => __('home.stack4_desc')],
                                    ];
                                @endphp
                                @foreach($stackItems as $idx => $sItem)
                                    @php $sNum = $idx + 1; @endphp
                                    <button
                                        type="button"
                                        class="hm-stack-tab"
                                        role="tab"
                                        id="hm-stack-tab-{{ $sNum }}"
                                        aria-controls="hm-stack-card-{{ $sNum }}"
                                        aria-selected="{{ $sNum === 1 ? 'true' : 'false' }}"
                                        aria-expanded="{{ $sNum === 1 ? 'true' : 'false' }}"
                                        tabindex="{{ $sNum === 1 ? '0' : '-1' }}"
                                        data-stack-tab="{{ $idx }}"
                                        data-active="{{ $sNum === 1 ? 'true' : 'false' }}"
                                    >
                                        <span class="hm-stack-num">{{ $sNum }}</span>
                                        <span>
                                            <span class="hm-stack-tab-title">{{ $sItem['title'] }}</span>
                                            <span class="hm-stack-tab-desc">
                                                <span>{{ $sItem['desc'] }}</span>
                                            </span>
                                        </span>
                                    </button>
                                @endforeach
                            </div>

                            <a href="{{ lroute('features') }}" class="hm-quiet-link">
                                <span>{{ __('home.tour_see_all_features') }}</span>
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                </svg>
                            </a>
                        </div>

                        {{-- Right Scroll-Driven 3D Cube Drum --}}
                        <div class="hm-stack-stage">
                            <div class="hm-cube-drum" data-hm-cube-drum>
                                {{-- Face 1: Free Forever & Live EN/JA/AR Switch --}}
                                <div class="hm-card hm-stack-card" id="hm-stack-card-1" role="tabpanel" aria-labelledby="hm-stack-tab-1" data-stack-card="0" data-pos="active">
                                    <div class="hm-card-bar">
                                        <div class="hm-window-dots" aria-hidden="true"><span></span><span></span><span></span></div>
                                        <span class="hm-card-bar-title">MultiBasa Free Edition · {{ $freePriceLabel }}</span>
                                    </div>
                                    <div class="hm-card-body">
                                        <div class="hm-prompt-box">
                                            <span>{{ __('home.stack1_prompt') }}</span>
                                            <span class="hm-prompt-send" aria-hidden="true">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m0 0-6 6m6-6 6 6"/></svg>
                                            </span>
                                        </div>

                                        <div class="hm-editor-surface" data-stack-surface dir="ltr">
                                            <div class="hm-editor-subject" data-stack-subject>{{ __('home.stack1_subject_en') }}</div>
                                            <div class="hm-editor-copy" data-stack-body>{{ __('home.stack1_body_en') }}</div>
                                        </div>

                                        <div class="hm-tone-row" role="group" aria-label="{{ __('nav.language_switcher') }}">
                                            <button type="button" class="hm-tone-pill" data-stack-lang="en" data-dir="ltr" data-subject="{{ __('home.stack1_subject_en') }}" data-body="{{ __('home.stack1_body_en') }}" aria-pressed="true">English</button>
                                            <button type="button" class="hm-tone-pill" data-stack-lang="ja" data-dir="ltr" data-subject="{{ __('home.stack1_subject_ja') }}" data-body="{{ __('home.stack1_body_ja') }}" aria-pressed="false">日本語</button>
                                            <button type="button" class="hm-tone-pill" data-stack-lang="ar" data-dir="rtl" data-subject="{{ __('home.stack1_subject_ar') }}" data-body="{{ __('home.stack1_body_ar') }}" aria-pressed="false">العربية RTL</button>
                                        </div>
                                    </div>
                                </div>

                                {{-- Face 2: Easy 5-Step Setup Wizard --}}
                                <div class="hm-card hm-stack-card" id="hm-stack-card-2" role="tabpanel" aria-labelledby="hm-stack-tab-2" data-stack-card="1" data-pos="after" aria-hidden="true">
                                    <div class="hm-card-bar">
                                        <div class="hm-window-dots" aria-hidden="true"><span></span><span></span><span></span></div>
                                        <span class="hm-card-bar-title">Setup Wizard &amp; 1-Click Translate</span>
                                    </div>
                                    <div class="hm-card-body">
                                        <div class="hm-chip-row">
                                            <div class="hm-mini-row">
                                                <span>{{ __('home.stack2_chip1') }}</span>
                                                <span class="hm-mini-badge">Easy</span>
                                            </div>
                                            <div class="hm-mini-row">
                                                <span>{{ __('home.stack2_chip2') }}</span>
                                                <span class="hm-mini-badge">AES-256</span>
                                            </div>
                                            <div class="hm-mini-row">
                                                <span>{{ __('home.stack2_chip3') }}</span>
                                                <span class="hm-mini-badge">1-Click</span>
                                            </div>
                                        </div>
                                        <div class="hm-editor-surface">
                                            <div class="hm-editor-subject">{{ __('home.stack2_title') }}</div>
                                            <div class="hm-editor-copy">{{ __('home.stack2_desc') }}</div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Face 3: Google Index & Multilingual SEO --}}
                                <div class="hm-card hm-stack-card" id="hm-stack-card-3" role="tabpanel" aria-labelledby="hm-stack-tab-3" data-stack-card="2" data-pos="far" aria-hidden="true">
                                    <div class="hm-card-bar">
                                        <div class="hm-window-dots" aria-hidden="true"><span></span><span></span><span></span></div>
                                        <span class="hm-card-bar-title">Google SEO &amp; Hreflang Index</span>
                                    </div>
                                    <div class="hm-card-body">
                                        <div class="hm-editor-surface">
                                            <div class="hm-editor-subject">{{ __('home.stack3_url_label') }}</div>
                                            <div class="hm-chip-row mt-2">
                                                <div class="hm-mini-row"><code>/en/wireless-headphones/</code><span class="hm-mini-badge">hreflang="en"</span></div>
                                                <div class="hm-mini-row"><code>/ja/ワイヤレス音響/</code><span class="hm-mini-badge">hreflang="ja"</span></div>
                                                <div class="hm-mini-row"><code>/wp-sitemap-multibasa.xml</code><span class="hm-mini-badge">Google Index</span></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Face 4: Universal Theme, Builder & Plugin Compatibility --}}
                                <div class="hm-card hm-stack-card" id="hm-stack-card-4" role="tabpanel" aria-labelledby="hm-stack-tab-4" data-stack-card="3" data-pos="far" aria-hidden="true">
                                    <div class="hm-card-bar">
                                        <div class="hm-window-dots" aria-hidden="true"><span></span><span></span><span></span></div>
                                        <span class="hm-card-bar-title">Universal WordPress Compatibility</span>
                                    </div>
                                    <div class="hm-card-body">
                                        <div class="hm-chip-row">
                                            <div class="hm-mini-row"><span>{{ __('home.stack4_item1') }}</span><span class="hm-toggle-pill" aria-hidden="true"></span></div>
                                            <div class="hm-mini-row"><span>{{ __('home.stack4_item2') }}</span><span class="hm-toggle-pill" aria-hidden="true"></span></div>
                                            <div class="hm-mini-row"><span>{{ __('home.stack4_item3') }}</span><span class="hm-toggle-pill" aria-hidden="true"></span></div>
                                        </div>
                                        <div class="hm-editor-surface">
                                            <div class="hm-editor-subject">{{ __('home.stack4_title') }}</div>
                                            <div class="hm-editor-copy">{{ __('home.stack4_desc') }}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Band 4: Scroll-Driven 3D Isometric Layers (#cara-kerja) --}}
        <section id="cara-kerja" class="hm-layers-section" data-hm-layers>
            <div class="hm-layers-sticky">
                <div class="hm-container w-full">
                    <div class="hm-layers-grid">
                        {{-- 3D Isometric Planes Stack --}}
                        <div class="hm-iso-stage" aria-hidden="true">
                            <div class="hm-iso-stack">
                                <div class="hm-iso-plane" data-layer="1">
                                    <div class="hm-iso-tiles">
                                        <div class="hm-iso-tile is-lit"></div>
                                        <div class="hm-iso-tile"></div>
                                        <div class="hm-iso-tile is-lit"></div>
                                        <div class="hm-iso-tile"></div>
                                    </div>
                                    <span class="hm-iso-plane-title">{{ __('home.layer1_title') }}</span>
                                </div>

                                <div class="hm-iso-plane" data-layer="2">
                                    <div class="hm-iso-dots">
                                        @for($d = 0; $d < 16; $d++)
                                            <span class="hm-iso-dot {{ in_array($d, [1, 6, 9, 14], true) ? 'is-glow' : '' }}"></span>
                                        @endfor
                                    </div>
                                    <span class="hm-iso-plane-title">{{ __('home.layer2_title') }}</span>
                                </div>

                                <div class="hm-iso-plane" data-layer="3">
                                    <div class="hm-iso-lines">
                                        <span class="hm-iso-line is-accent"></span>
                                        <span class="hm-iso-line" style="width: 82%;"></span>
                                        <span class="hm-iso-line" style="width: 68%;"></span>
                                    </div>
                                    <span class="hm-iso-plane-title">{{ __('home.layer3_title') }}</span>
                                </div>
                            </div>
                        </div>

                        {{-- Right 3 Sequential Steps --}}
                        <div>
                            <h2 class="hm-section-title">{{ __('home.layers_title') }}</h2>
                            <div class="hm-layer-steps">
                                @php
                                    $layerSteps = [
                                        ['title' => __('home.layer_step1_title'), 'desc' => __('home.layer_step1_desc')],
                                        ['title' => __('home.layer_step2_title'), 'desc' => __('home.layer_step2_desc')],
                                        ['title' => __('home.layer_step3_title'), 'desc' => __('home.layer_step3_desc')],
                                    ];
                                @endphp
                                @foreach($layerSteps as $idx => $lStep)
                                    @php $lNum = $idx + 1; @endphp
                                    <div class="hm-layer-step" data-layer-step="{{ $idx }}" data-active="{{ $lNum === 2 ? 'true' : 'false' }}">
                                        <span class="hm-step-badge">{{ $lNum }}</span>
                                        <div>
                                            <h3 class="hm-layer-step-title">{{ $lStep['title'] }}</h3>
                                            <p class="hm-layer-step-desc">{{ $lStep['desc'] }}</p>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Band 5: Animated SVG Hub-and-Spoke Ecosystem (#ekosistem) --}}
        <section id="ekosistem" class="hm-hub-section">
            <div class="hm-container">
                <div class="hm-split-head">
                    <h2 class="hm-section-title">{{ __('home.hub_title') }}</h2>
                    <p class="hm-section-lead">{{ __('home.hub_subtitle') }}</p>
                </div>

                @php
                    $hubNodes = [
                        ['name' => 'WordPress Core', 'icon' => 'wordpress.svg', 'x' => 17, 'y' => 18, 'path' => 'M170,68 C310,68 360,180 500,180', 'delay' => '0s'],
                        ['name' => 'WooCommerce', 'icon' => 'woocommerce.svg', 'x' => 10, 'y' => 50, 'path' => 'M100,180 C250,180 340,180 500,180', 'delay' => '0.6s'],
                        ['name' => 'Elementor v3/v4', 'icon' => 'elementor.svg', 'x' => 17, 'y' => 82, 'path' => 'M170,295 C310,295 360,180 500,180', 'delay' => '1.2s'],
                        ['name' => 'Yoast SEO', 'icon' => 'yoast.svg', 'x' => 33, 'y' => 30, 'path' => 'M330,108 C400,108 425,180 500,180', 'delay' => '1.8s'],
                        ['name' => 'Rank Math SEO', 'icon' => 'rankmath.svg', 'x' => 33, 'y' => 70, 'path' => 'M330,252 C400,252 425,180 500,180', 'delay' => '2.4s'],
                        ['name' => 'Google Gemini', 'icon' => 'gemini.svg', 'x' => 67, 'y' => 30, 'path' => 'M670,108 C600,108 575,180 500,180', 'delay' => '0.3s'],
                        ['name' => 'DeepL API', 'icon' => 'deepl.svg', 'x' => 67, 'y' => 70, 'path' => 'M670,252 C600,252 575,180 500,180', 'delay' => '1.5s'],
                        ['name' => 'OpenAI GPT-4o', 'icon' => 'openai.svg', 'x' => 83, 'y' => 18, 'path' => 'M830,68 C690,68 640,180 500,180', 'delay' => '0.9s'],
                        ['name' => 'PHP 8.0–8.4+', 'icon' => 'php.svg', 'x' => 90, 'y' => 50, 'path' => 'M900,180 C750,180 660,180 500,180', 'delay' => '2.1s'],
                        ['name' => 'Gutenberg Blocks', 'icon' => 'wordpress.svg', 'x' => 83, 'y' => 82, 'path' => 'M830,295 C690,295 640,180 500,180', 'delay' => '2.7s'],
                    ];
                @endphp

                <div class="hm-hub-diagram" aria-hidden="true">
                    <svg class="hm-hub-svg" viewBox="0 0 1000 360" preserveAspectRatio="none">
                        @foreach($hubNodes as $node)
                            <path class="hm-hub-line-base" d="{{ $node['path'] }}" pathLength="1" />
                            <path class="hm-hub-line-beam" d="{{ $node['path'] }}" pathLength="1" style="--hm-dash: 1.24; animation-delay: {{ $node['delay'] }};" />
                        @endforeach
                    </svg>

                    <div class="hm-hub-center">
                        <span class="hm-hub-ripple"></span>
                        <img src="{{ asset('images/multibasa-logo.svg') }}" alt="" width="40" height="40">
                    </div>

                    @foreach($hubNodes as $node)
                        <div class="hm-hub-node" style="left: {{ $node['x'] }}%; top: {{ $node['y'] }}%; --flash-delay: {{ $node['delay'] }};">
                            <div class="hm-hub-tile">
                                <img src="{{ asset('images/logos/' . $node['icon']) }}" alt="" width="24" height="24" loading="lazy">
                            </div>
                            <span class="hm-hub-label">{{ $node['name'] }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="hm-hub-mobile-grid">
                    @foreach($hubNodes as $node)
                        <div class="hm-hub-mobile-chip">
                            <img src="{{ asset('images/logos/' . $node['icon']) }}" alt="" aria-hidden="true" width="20" height="20" loading="lazy">
                            <span>{{ $node['name'] }}</span>
                        </div>
                    @endforeach
                </div>

                <a href="{{ lroute('features') }}" class="hm-quiet-link">
                    <span>{{ __('home.hub_link') }}</span>
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </a>
            </div>
        </section>

        {{-- Band 6: 4-Column 3D Tilt Privacy & Architecture Cards (#keamanan) --}}
        <section id="keamanan" class="hm-trust-section">
            <div class="hm-container">
                <div class="hm-split-head">
                    <h2 class="hm-section-title">{{ __('home.trust_title') }}</h2>
                    <p class="hm-section-lead">{{ __('home.trust_subtitle') }}</p>
                </div>

                <div class="hm-trust-grid">
                    <article class="hm-card hm-tilt-card" data-hm-tilt>
                        <div class="hm-trust-icon" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/></svg>
                        </div>
                        <h3 class="hm-trust-card-title">{{ __('home.trust1_title') }}</h3>
                        <p class="hm-trust-card-desc">{{ __('home.trust1_desc') }}</p>
                    </article>

                    <article class="hm-card hm-tilt-card" data-hm-tilt>
                        <div class="hm-trust-icon" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m15.5 7.5 2.3 2.3a1 1 0 0 0 1.4 0l2.1-2.1a1 1 0 0 0 0-1.4L19 4"/><path d="m21 2-9.6 9.6"/><circle cx="7.5" cy="15.5" r="5.5"/></svg>
                        </div>
                        <h3 class="hm-trust-card-title">{{ __('home.trust2_title') }}</h3>
                        <p class="hm-trust-card-desc">{{ __('home.trust2_desc') }}</p>
                    </article>

                    <article class="hm-card hm-tilt-card" data-hm-tilt>
                        <div class="hm-trust-icon" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/></svg>
                        </div>
                        <h3 class="hm-trust-card-title">{{ __('home.trust3_title') }}</h3>
                        <p class="hm-trust-card-desc">{{ __('home.trust3_desc') }}</p>
                    </article>

                    <article class="hm-card hm-tilt-card" data-hm-tilt>
                        <div class="hm-trust-icon" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/><path d="m9 12 2 2 4-4"/></svg>
                        </div>
                        <h3 class="hm-trust-card-title">{{ __('home.trust4_title') }}</h3>
                        <p class="hm-trust-card-desc">{{ __('home.trust4_desc') }}</p>
                    </article>
                </div>
            </div>
        </section>

        {{-- Band 7: Animated Word-by-Word Quote Showcase & Stats (#pengguna) --}}
        <section id="pengguna" class="hm-voices-section" data-hm-voices>
            <div class="hm-container">
                <div class="hm-split-head">
                    <h2 class="hm-section-title">{{ __('home.voices_title') }}</h2>
                    <p class="hm-section-lead">{{ __('home.voices_subtitle') }}</p>
                </div>

                @php
                    $voices = [
                        ['initials' => 'SW', 'name' => __('home.voice1_name'), 'role' => __('home.voice1_role'), 'quote' => __('home.voice1_quote')],
                        ['initials' => 'AP', 'name' => __('home.voice2_name'), 'role' => __('home.voice2_role'), 'quote' => __('home.voice2_quote')],
                        ['initials' => 'RN', 'name' => __('home.voice3_name'), 'role' => __('home.voice3_role'), 'quote' => __('home.voice3_quote')],
                        ['initials' => 'DK', 'name' => __('home.voice4_name'), 'role' => __('home.voice4_role'), 'quote' => __('home.voice4_quote')],
                    ];
                @endphp

                <div class="hm-voices-layout">
                    <blockquote class="hm-quote-block" data-voice-quote>
                        “{{ $voices[0]['quote'] }}”
                    </blockquote>

                    <div class="hm-voice-pills" role="group" aria-label="{{ __('home.voices_title') }}">
                        @foreach($voices as $idx => $voice)
                            <button
                                type="button"
                                class="hm-voice-pill"
                                data-voice-pill="{{ $idx }}"
                                data-quote="{{ $voice['quote'] }}"
                                data-active="{{ $idx === 0 ? 'true' : 'false' }}"
                                aria-pressed="{{ $idx === 0 ? 'true' : 'false' }}"
                            >
                                <span class="hm-voice-avatar" aria-hidden="true">
                                    {{ $voice['initials'] }}
                                    <svg class="hm-voice-ring" viewBox="0 0 50 50"><circle cx="25" cy="25" r="23" /></svg>
                                </span>
                                <span>
                                    <span class="hm-voice-name">{{ $voice['name'] }}</span>
                                    <span class="hm-voice-role">{{ $voice['role'] }}</span>
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="hm-stats-row">
                    @php
                        $homeStats = [
                            ['value' => __('home.stat1_value'), 'label' => __('home.stat1_label')],
                            ['value' => __('home.stat2_value'), 'label' => __('home.stat2_label')],
                            ['value' => __('home.stat3_value'), 'label' => __('home.stat3_label')],
                            ['value' => __('home.stat4_value'), 'label' => __('home.stat4_label')],
                        ];
                    @endphp
                    @foreach($homeStats as $hStat)
                        <div>
                            <div class="hm-stat-val">{{ $hStat['value'] }}</div>
                            <p class="hm-stat-desc">{{ $hStat['label'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Band 8: Gradient Pro Pricing Grid (#harga) --}}
        <section id="harga" class="hm-pricing-section">
            <div class="hm-container">
                <div class="hm-split-head">
                    <h2 class="hm-section-title">{{ __('home.pricing_heading') }}</h2>
                    <p class="hm-section-lead">{{ __('home.pricing_lead') }}</p>
                </div>

                <div class="hm-pricing-grid">
                    {{-- Plan 1: Free --}}
                    <article class="hm-card hm-price-card">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-xl font-medium tracking-tight">{{ $freePlanName }}</h3>
                                <span class="hm-mini-badge">{{ __('home.badge_free') }}</span>
                            </div>
                            <p class="hm-price-desc text-sm mt-2 text-[var(--hm-fg-muted)]">{{ __('home.free_desc') }}</p>
                            <div class="hm-price-figure">
                                <span class="hm-price-num">{{ $freePriceLabel }}</span>
                                <span class="hm-price-cycle">{{ __('home.free_cycle_note') }}</span>
                            </div>
                            <a href="{{ route('download.free') }}" class="hm-price-cta">
                                <span>{{ __('home.download_free_btn') }}</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                            <ul class="hm-price-features">
                                <li><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg><span>{{ __('home.val_1_domain') }}</span></li>
                                <li><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg><span>{{ __('home.val_1_target_lang') }}</span></li>
                                <li><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg><span>{{ __('home.row_wc_elementor') }}</span></li>
                                <li><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg><span>{{ __('home.row_seo_slug') }}</span></li>
                            </ul>
                        </div>
                    </article>

                    {{-- Plan 2: Personal --}}
                    <article class="hm-card hm-price-card">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-xl font-medium tracking-tight">{{ $personalPlanName }}</h3>
                                <span class="hm-mini-badge">{{ __('home.badge_1_domain') }}</span>
                            </div>
                            <p class="hm-price-desc text-sm mt-2 text-[var(--hm-fg-muted)]">{{ __('home.personal_desc') }}</p>
                            <div class="hm-price-figure">
                                <span class="hm-price-num">{{ $personalPriceLabel }}</span>
                                <span class="hm-price-cycle">{{ __('home.personal_cycle_note') }}</span>
                            </div>
                            <a href="{{ lroute('checkout.show', ['plan' => 'personal']) }}" class="hm-price-cta">
                                <span>{{ __('home.choose_personal') }}</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                            <ul class="hm-price-features">
                                <li><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg><span>{{ __('home.val_1_domain') }}</span></li>
                                <li><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg><span>{{ __('home.val_unlimited') }} ({{ __('home.row_languages') }})</span></li>
                                <li><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg><span>{{ __('home.row_autoupdate') }}</span></li>
                                <li><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg><span>{{ __('home.val_standard_support') }}</span></li>
                            </ul>
                        </div>
                    </article>

                    {{-- Plan 3: Business (Jade Silk Mesh Highlighted Card) --}}
                    <article class="hm-card hm-price-card" data-popular="true">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-xl font-medium tracking-tight text-white">{{ $businessPlanName }}</h3>
                                <span class="hm-price-badge">{{ __('home.badge_popular') }}</span>
                            </div>
                            <p class="hm-price-desc text-sm mt-2">{{ __('home.business_desc') }}</p>
                            <div class="hm-price-figure">
                                <span class="hm-price-num text-white">{{ $businessPriceLabel }}</span>
                                <span class="hm-price-cycle">{{ __('home.business_cycle_note') }}</span>
                            </div>
                            <a href="{{ lroute('checkout.show', ['plan' => 'business']) }}" class="hm-price-cta">
                                <span>{{ __('home.choose_business') }}</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                            <ul class="hm-price-features">
                                <li><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg><span>{{ __('home.val_5_domains') }}</span></li>
                                <li><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg><span>{{ __('home.val_unlimited') }} ({{ __('home.row_languages') }})</span></li>
                                <li><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg><span>{{ __('home.row_autoupdate') }}</span></li>
                                <li><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg><span>{{ __('home.val_fast_priority') }}</span></li>
                            </ul>
                        </div>
                    </article>

                    {{-- Plan 4: Agency Lifetime --}}
                    <article class="hm-card hm-price-card">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-xl font-medium tracking-tight">{{ $agencyPlanName }}</h3>
                                <span class="hm-mini-badge">{{ __('home.badge_agency') }}</span>
                            </div>
                            <p class="hm-price-desc text-sm mt-2 text-[var(--hm-fg-muted)]">{{ __('home.agency_desc') }}</p>
                            <div class="hm-price-figure">
                                <span class="hm-price-num">{{ $agencyPriceLabel }}</span>
                                <span class="hm-price-cycle">{{ __('home.agency_cycle_note') }}</span>
                            </div>
                            <a href="{{ lroute('checkout.show', ['plan' => 'agency']) }}" class="hm-price-cta">
                                <span>{{ __('home.choose_agency') }}</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                            <ul class="hm-price-features">
                                <li><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg><span>{{ __('home.val_unlimited_full') }}</span></li>
                                <li><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg><span>{{ __('home.val_lifetime') }}</span></li>
                                <li><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg><span>{{ __('home.row_whitelabel') }}</span></li>
                                <li><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg><span>{{ __('home.val_vip_agency') }}</span></li>
                            </ul>
                        </div>
                    </article>
                </div>

                <div class="hm-matrix-callout">
                    <span>{{ __('home.matrix_callout') }}</span>
                    <a href="{{ $pricingAnchorUrl }}" class="hm-quiet-link !mt-0">
                        <span>{{ __('home.compare_all_features') }}</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>
            </div>
        </section>

        {{-- Band 9: Interactive Typewriter FAQ Help Window (#faq) --}}
        <section id="faq" class="hm-faq-section" data-hm-faq aria-labelledby="home-faq-title">
            <div class="hm-container">
                <div class="hm-faq-grid">
                    <div>
                        <h2 id="home-faq-title" class="hm-section-title">{{ __('home.faq_heading') }}</h2>
                        <p class="hm-section-lead mt-4">{{ __('home.faq_desc') }}</p>

                        <div class="hm-faq-pills" role="group" aria-label="{{ __('home.faq_heading') }}">
                            @php
                                $homeFaqs = [
                                    ['q' => __('home.faq_q1'), 'a' => __('home.faq_a1')],
                                    ['q' => __('home.faq_q2'), 'a' => __('home.faq_a2')],
                                    ['q' => __('home.faq_q3'), 'a' => __('home.faq_a3')],
                                    ['q' => __('home.faq_q4'), 'a' => __('home.faq_a4')],
                                    ['q' => __('home.faq_q5'), 'a' => __('home.faq_a5')],
                                    ['q' => __('home.faq_q6'), 'a' => __('home.faq_a6')],
                                ];
                            @endphp
                            @foreach($homeFaqs as $idx => $faqItem)
                                @php $qNum = $idx + 1; @endphp
                                <button
                                    type="button"
                                    class="hm-faq-pill"
                                    data-hm-faq-q="{{ $qNum }}"
                                    data-question="{{ $faqItem['q'] }}"
                                    data-answer="{{ $faqItem['a'] }}"
                                    aria-pressed="{{ $qNum === 1 ? 'true' : 'false' }}"
                                >
                                    <span>{{ $faqItem['q'] }}</span>
                                    <span class="opacity-65 shrink-0" aria-hidden="true">&#8627;</span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="hm-card hm-faq-window">
                        <div class="hm-card-bar">
                            <div class="hm-window-dots" aria-hidden="true"><span></span><span></span><span></span></div>
                            <span class="hm-card-bar-title">{{ __('home.faq_chat_title') }}</span>
                        </div>

                        <div class="hm-faq-chat-body">
                            <div class="hm-faq-user-bubble" data-hm-faq-bubble>{{ __('home.faq_q1') }}</div>

                            <div class="hm-faq-answer-card">
                                <div data-hm-faq-answer>{{ __('home.faq_a1') }}</div>
                                <span class="hm-faq-source">
                                    <span class="hm-faq-source-num">1</span>
                                    <span>{{ __('home.faq_chat_source') }}</span>
                                </span>
                            </div>
                        </div>

                        <div class="hm-faq-foot">
                            <a href="{{ lroute('contact') }}">{{ __('home.faq_chat_more') }} &#8599;</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    {{-- =====================================================================
         Band 10: Closing Aurora CTA Stage + Closing 3D Laptop (#get-started)
         ===================================================================== --}}
    <section id="get-started" class="hm-closing-stage hm-aurora-stage" aria-labelledby="cta-title">
        <div class="hm-closing-sticky">
            <div class="hm-aurora-bg" aria-hidden="true">
                <div class="hm-aurora-silk"></div>
                <svg class="hm-stage-contours" viewBox="0 0 1440 600" fill="none" preserveAspectRatio="none">
                    <path d="M-80 420C280 220 660 220 960 320C1220 400 1380 280 1520 120" stroke="#9aeccd" stroke-opacity="0.32" stroke-width="1" />
                </svg>
            </div>

            <div class="hm-closing-wordmark" aria-hidden="true">MultiBasa</div>

            <div class="hm-closing-inner">
                <h2 id="cta-title" class="hm-closing-title">
                    {{ __('home.cta_title') }}
                </h2>
                <p class="hm-closing-sub">
                    {{ __('home.cta_desc') }}
                </p>
                <div class="hm-hero-actions">
                    <a href="{{ route('download.free') }}" class="hm-pill-white">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <span>{{ __('home.download_free_zip') }}</span>
                    </a>
                    <a href="{{ lroute('docs') }}" class="hm-pill-ghost">
                        <span>{{ __('home.cta_read_docs') }}</span>
                    </a>
                </div>
                <p class="mt-6 text-xs text-[#bdf3df]/75">
                    {{ __('home.cta_note') }}
                </p>
            </div>

            {{-- Closing 3D MacBook Hardware Stage --}}
            <div class="hm-closing-laptop-rig" aria-hidden="true">
                <div class="hm-laptop-3d hm-closing-laptop-3d">
                    <div class="hm-closing-lid">
                        <div class="hm-closing-lid-face">
                            <img
                                src="{{ $heroVideo['poster_src'] }}"
                                alt=""
                                loading="lazy"
                                decoding="async"
                                draggable="false"
                            >
                        </div>
                        <div class="hm-laptop-lid-back"></div>
                    </div>

                    <div class="hm-laptop-deck-3d">
                        <div class="hm-kb-hinge"></div>
                        <div class="hm-kb-well">
                            <div class="hm-kb-row hm-kb-r1">@for($k = 0; $k < 13; $k++)<span></span>@endfor</div>
                            <div class="hm-kb-row hm-kb-r2">@for($k = 0; $k < 13; $k++)<span></span>@endfor</div>
                            <div class="hm-kb-row hm-kb-r3">@for($k = 0; $k < 12; $k++)<span></span>@endfor</div>
                            <div class="hm-kb-row hm-kb-r4">@for($k = 0; $k < 11; $k++)<span></span>@endfor</div>
                            <div class="hm-kb-row hm-kb-r5"><span></span><span></span><span class="hm-kb-space"></span><span></span><span></span></div>
                        </div>
                        <div class="hm-kb-trackpad"></div>
                        <div class="hm-kb-lip"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@section('footer_watermark')
<div class="hm-footer-watermark" aria-hidden="true"><span>MultiBasa</span></div>
@endsection

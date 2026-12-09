@extends('layouts.app')

@section('title', __('features.page_title'))
@section('meta_description', __('features.meta_description'))
@section('footer_from', 'background')

@section('content')
<div data-storefront-stage-root>
{{-- Editorial Aurora Hero Section + Ruled Key Facts --}}
<section class="hm-subpage-hero hm-aurora-stage" aria-labelledby="features-hero-title">
    @include('storefront.partials.aurora-backdrop')
    <div class="hm-subpage-hero-inner">
        <div class="max-w-3xl space-y-4">
            <h1 id="features-hero-title" class="hm-subpage-title hm-hero-enter">
                {{ __('features.hero_title') }}
            </h1>
            <p class="hm-subpage-sub hm-hero-enter-d1">
                {{ __('features.hero_subtitle') }}
            </p>
        </div>

        <dl class="hm-subpage-metrics hm-hero-enter-d2">
            <div>
                <dd class="hm-subpage-metric-val">{{ __('features.fact1_val') }}</dd>
                <dt class="hm-subpage-metric-desc font-normal !mt-1">{{ __('features.fact1_desc') }}</dt>
            </div>
            <div>
                <dd class="hm-subpage-metric-val">{{ __('features.fact2_val') }}</dd>
                <dt class="hm-subpage-metric-desc font-normal !mt-1">{{ __('features.fact2_desc') }}</dt>
            </div>
            <div>
                <dd class="hm-subpage-metric-val">{{ __('features.fact3_val') }}</dd>
                <dt class="hm-subpage-metric-desc font-normal !mt-1">{{ __('features.fact3_desc') }}</dt>
            </div>
            <div>
                <dd class="hm-subpage-metric-val">{{ __('features.fact4_val') }}</dd>
                <dt class="hm-subpage-metric-desc font-normal !mt-1">{{ __('features.fact4_desc') }}</dt>
            </div>
        </dl>
    </div>
</section>

<div class="hm-sheet">
{{-- Band 2: Direct 3-Step Flow (Rounded Pointer-Tilt Cards) --}}
<section class="arc-band hm-first-band py-16 lg:py-24" aria-labelledby="features-flow-title" data-hm-reveal>
    <div class="hm-container">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 mb-8 lg:mb-10">
            <div class="max-w-2xl space-y-2">
                <h2 id="features-flow-title" class="hm-section-title arc-section-title">
                    {{ __('features.topo_title') }}
                </h2>
                <p class="hm-section-lead arc-section-lead">
                    {{ __('features.topo_subtitle') }}
                </p>
            </div>
            <span class="arc-badge arc-badge-ok w-fit shrink-0">{{ __('features.pipe_badge') }}</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <article class="hm-card p-6 sm:p-7 flex flex-col justify-between gap-5" data-hm-tilt>
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2 text-xs text-[var(--text-muted)]">
                        <span class="font-mono tabular-nums">{{ __('features.node1_label') }}</span>
                        <span>{{ __('features.node1_badge') }}</span>
                    </div>
                    <h3 class="text-base sm:text-lg font-medium text-[var(--foreground)] leading-snug">{{ __('features.node1_title') }}</h3>
                    <p class="text-sm text-[var(--text-secondary)] leading-relaxed font-normal">
                        {{ __('features.node1_desc') }}
                    </p>
                </div>
                <p class="pt-4 border-t border-[var(--border-subtle)] text-xs text-[var(--text-muted)]">
                    {{ __('features.node1_foot') }}
                </p>
            </article>

            <article class="hm-card p-6 sm:p-7 flex flex-col justify-between gap-5 !border-[var(--accent)]/40" data-hm-tilt>
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="font-mono tabular-nums text-[var(--accent-strong)]">{{ __('features.pipe2_label') }}</span>
                        <span class="text-[var(--accent-strong)] font-medium">{{ __('features.pipe2_badge') }}</span>
                    </div>
                    <h3 class="text-base sm:text-lg font-medium text-[var(--foreground)] leading-snug">{{ __('features.pipe2_title') }}</h3>
                    <p class="text-sm text-[var(--text-secondary)] leading-relaxed font-normal">
                        {{ __('features.pipe2_desc') }}
                    </p>
                </div>
                <p class="pt-4 border-t border-[var(--border-subtle)] text-xs text-[var(--accent-strong)] font-medium">
                    {{ __('features.pipe2_foot') }}
                </p>
            </article>

            <article class="hm-card p-6 sm:p-7 flex flex-col justify-between gap-5" data-hm-tilt>
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2 text-xs text-[var(--text-muted)]">
                        <span class="font-mono tabular-nums">{{ __('features.node3_label') }}</span>
                        <span>{{ __('features.node3_badge') }}</span>
                    </div>
                    <h3 class="text-base sm:text-lg font-medium text-[var(--foreground)] leading-snug">{{ __('features.node3_title') }}</h3>
                    <p class="text-sm text-[var(--text-secondary)] leading-relaxed font-normal">
                        {{ __('features.node3_desc') }}
                    </p>
                </div>
                <p class="pt-4 border-t border-[var(--border-subtle)] text-xs text-[var(--text-muted)]">
                    {{ __('features.node3_foot') }}
                </p>
            </article>
        </div>

        <div class="mt-7 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-sm text-[var(--text-secondary)]">
            <p class="leading-relaxed">{{ __('features.topo_guarantee') }}</p>
            <a href="{{ lroute('docs') }}" class="hm-quiet-link !mt-0 text-sm shrink-0">
                <span>{{ __('features.topo_docs_link') }}</span>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
            </a>
        </div>
    </div>
</section>

{{-- Band 3: 11 Official Feature Modules (Website Audit 2026-12: official names, real screenshots, guide links & pricing CTA) --}}
@php
    $docLocale = current_locale();
    $guideUrlFor = static function (string $idSlug) use ($docLocale): ?string {
        static $cache = [];
        if (array_key_exists($idSlug, $cache)) {
            return $cache[$idSlug];
        }
        try {
            $g = \App\Models\Guide::query()
                ->with(\App\Models\Guide::translationRelations())
                ->where('slug', $idSlug)
                ->where('status', \App\Models\Guide::STATUS_PUBLISHED)
                ->first();
        } catch (\Throwable) {
            $g = null;
        }
        if (! $g) {
            return $cache[$idSlug] = null;
        }
        if ($docLocale === 'id') {
            return $cache[$idSlug] = route('docs.show', ['slug' => $g->slug]);
        }

        return $cache[$idSlug] = $g->hasCompleteTranslation($docLocale)
            ? lroute('docs.show', ['slug' => $g->localizedSlug($docLocale)], $docLocale)
            : null;
    };
    $featureModules = [
        ['anchor' => 'ai-translation', 'edition' => 'free', 'name' => 'AI Translation & BYOK', 'title' => __('features.mod1_title'), 'desc' => __('features.mod1_desc'),
            'points' => [__('features.mod1_pt1'), __('features.mod1_pt2'), __('features.mod1_pt3'), __('features.mod9_pt2')],
            'guide' => 'byok-konfigurasi-ai', 'shot' => 'providers-ai.png'],
        ['anchor' => 'automatic-translation', 'edition' => 'pro', 'name' => 'Automatic Translation', 'title' => __('features.mod8_title'), 'desc' => __('features.mod8_desc'),
            'points' => [__('features.mod8_pt1'), __('features.mod8_pt2'), __('features.mod8_pt3')],
            'guide' => 'panduan-lengkap-setup-wizard-multibasa', 'shot' => 'auto-translate-wizard.png'],
        ['anchor' => 'custom-translate', 'edition' => 'free', 'name' => 'Custom Translate', 'title' => __('features.mod6_title'), 'desc' => __('features.mod6_desc'),
            'points' => [__('features.mod6_pt1'), __('features.mod6_pt2'), __('features.mod6_pt3')],
            'guide' => null, 'shot' => 'glossary-rules.png'],
        ['anchor' => 'live-editor', 'edition' => 'free', 'name' => 'Live Editor', 'title' => __('features.mod_live_title'), 'desc' => __('features.mod_live_desc'),
            'points' => [__('features.mod_live_pt1'), __('features.mod_live_pt2'), __('features.mod_live_pt3')],
            'guide' => null, 'shot' => 'live-editor.png'],
        ['anchor' => 'multilingual-seo', 'edition' => 'core_pro', 'name' => 'Multilingual SEO', 'title' => __('features.mod4_title'), 'desc' => __('features.mod4_desc'),
            'points' => [__('features.mod4_pt1'), __('features.mod4_pt2'), __('features.mod4_pt3')],
            'guide' => 'seo-hreflang-sitemaps', 'shot' => 'multilingual-seo.png'],
        ['anchor' => 'translated-url-slugs', 'edition' => 'pro', 'name' => 'Translated URL Slugs', 'title' => __('features.mod_slugs_title'), 'desc' => __('features.mod_slugs_desc'),
            'points' => [__('features.mod_slugs_pt1'), __('features.mod_slugs_pt2'), __('features.mod_slugs_pt3')],
            'guide' => 'seo-hreflang-sitemaps', 'shot' => 'seo-slugs.png'],
        ['anchor' => 'elementor', 'edition' => 'free', 'name' => 'Elementor Integration', 'title' => __('features.mod2_title'), 'desc' => __('features.mod2_desc'),
            'points' => [__('features.mod2_pt1'), __('features.mod2_pt2'), __('features.mod2_pt3')],
            'guide' => 'elementor-zero-breakage', 'shot' => 'elementor-integration.png'],
        ['anchor' => 'woocommerce', 'edition' => 'free', 'name' => 'WooCommerce Integration', 'title' => __('features.mod3_title'), 'desc' => __('features.mod3_desc'),
            'points' => [__('features.mod3_pt1'), __('features.mod3_pt2'), __('features.mod3_pt3')],
            'guide' => 'woocommerce-hpos', 'shot' => 'woocommerce-integration.png'],
        ['anchor' => 'theme-plugin-translation', 'edition' => 'free', 'name' => 'Theme & Plugin Translation', 'title' => __('features.mod5_title'), 'desc' => __('features.mod5_desc'),
            'points' => [__('features.mod5_pt1'), __('features.mod5_pt2'), __('features.mod5_pt3')],
            'guide' => 'gettext-theme-plugin', 'shot' => 'themes-plugins.png'],
        ['anchor' => 'translation-analytics', 'edition' => 'pro', 'name' => 'Translation Analytics', 'title' => __('features.mod7_title'), 'desc' => __('features.mod7_desc'),
            'points' => [__('features.mod7_pt1'), __('features.mod7_pt2'), __('features.mod7_pt3')],
            'guide' => null, 'shot' => 'translation-analytics.png'],
        ['anchor' => 'developer-tools', 'edition' => 'free', 'name' => 'Team & Developer Tools', 'title' => __('features.mod10_title'), 'desc' => __('features.mod10_desc'),
            'points' => [__('features.mod10_pt1'), __('features.mod10_pt2'), __('features.mod10_pt3'), __('features.mod9_pt3')],
            'guide' => 'performance-token-shielding', 'shot' => 'developer-tools.png'],
    ];
@endphp
<section class="arc-band py-16 lg:py-24" aria-labelledby="features-modules-title" data-hm-reveal>
    <div class="hm-container">
        <div class="max-w-2xl mb-10 space-y-2">
            <h2 id="features-modules-title" class="hm-section-title arc-section-title">
                {{ __('features.modules_title') }}
            </h2>
            <p class="hm-section-lead arc-section-lead">
                {{ __('features.modules_subtitle') }}
            </p>
        </div>

        <nav class="flex flex-wrap gap-2 mb-8" aria-label="{{ __('features.modules_title') }}">
            @foreach($featureModules as $module)
                <a href="#{{ $module['anchor'] }}" class="arc-badge hover:text-[var(--foreground)] transition-colors">{{ $module['name'] }}</a>
            @endforeach
        </nav>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-stretch">
            @foreach($featureModules as $idx => $module)
                @php
                    $guideUrl = $module['guide'] ? $guideUrlFor($module['guide']) : null;
                    $shotPath = $module['shot'] ? 'images/plugin-screens/' . $module['shot'] : null;
                    $hasShot = $shotPath && is_file(public_path($shotPath));
                    $shotDims = $hasShot ? (@getimagesize(public_path($shotPath)) ?: [1600, 1000]) : [1600, 1000];
                    $isWideLast = $loop->last && $loop->count % 2 === 1;
                    $editionType = $module['edition'] ?? 'free';
                    $editionBadgeClass = match ($editionType) {
                        'pro' => 'arc-badge arc-badge-accent',
                        'core_pro' => 'arc-badge arc-badge-neutral',
                        default => 'arc-badge arc-badge-ok',
                    };
                    $editionBadgeLabel = match ($editionType) {
                        'pro' => __('features.badge_pro_addon'),
                        'core_pro' => __('features.badge_free_and_pro'),
                        default => __('features.badge_free_core'),
                    };
                @endphp
                @if($isWideLast)
                    <article id="{{ $module['anchor'] }}" class="hm-card group p-6 sm:p-7 md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-6 lg:gap-8 md:items-center scroll-mt-28" data-hm-tilt>
                        <div class="flex flex-col justify-between gap-5 order-2 md:order-1">
                            <div class="space-y-2">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-baseline gap-2.5">
                                        <span class="font-mono text-xs text-[var(--hm-accent)] tabular-nums shrink-0">{{ sprintf('%02d', $idx + 1) }}</span>
                                        <h3 class="text-base sm:text-lg font-medium text-[var(--foreground)] leading-snug">
                                            {{ $module['name'] }}
                                        </h3>
                                    </div>
                                    <span class="{{ $editionBadgeClass }} !text-[11px] whitespace-nowrap">{{ $editionBadgeLabel }}</span>
                                </div>
                                <p class="text-sm font-medium text-[var(--foreground)]">{{ $module['title'] }}</p>
                                <p class="text-sm text-[var(--text-secondary)] leading-relaxed font-normal">
                                    {{ $module['desc'] }}
                                </p>
                            </div>

                            <ul class="pt-4 border-t border-[var(--border-subtle)] space-y-2">
                                @foreach($module['points'] as $point)
                                    <li class="flex items-start gap-2.5 text-xs sm:text-sm text-[var(--foreground)] leading-relaxed">
                                        <span class="text-[var(--hm-accent)] select-none shrink-0" aria-hidden="true">&#10003;</span>
                                        <span>{{ $point }}</span>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="pt-3 border-t border-[var(--border-subtle)] flex flex-wrap items-center justify-between gap-3">
                                <span class="text-xs text-[var(--text-muted)]">{{ __('features.mod_screenshot_label') }}</span>
                                @if($guideUrl)
                                    <a href="{{ $guideUrl }}" class="hm-quiet-link !mt-0 text-sm w-fit">
                                        <span>{{ __('features.mod_guide_link') }}</span>
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                                    </a>
                                @endif
                            </div>
                        </div>

                        @if($hasShot)
                            <figure class="order-1 md:order-2 overflow-hidden rounded-xl border border-[var(--border-subtle)] bg-[var(--surface-muted)] aspect-[16/10]">
                                <img src="{{ asset($shotPath) }}" alt="{{ $module['name'] }}: {{ $module['title'] }}" loading="lazy" decoding="async"
                                     class="w-full h-full object-cover object-top transition-transform duration-500 ease-out group-hover:scale-[1.02]" width="{{ (int) $shotDims[0] }}" height="{{ (int) $shotDims[1] }}">
                            </figure>
                        @endif
                    </article>
                @else
                    <article id="{{ $module['anchor'] }}" class="hm-card group p-5 sm:p-6 flex flex-col gap-5 scroll-mt-28" data-hm-tilt>
                        @if($hasShot)
                            <figure class="overflow-hidden rounded-xl border border-[var(--border-subtle)] bg-[var(--surface-muted)] aspect-[16/10]">
                                <img src="{{ asset($shotPath) }}" alt="{{ $module['name'] }}: {{ $module['title'] }}" loading="lazy" decoding="async"
                                     class="w-full h-full object-cover object-top transition-transform duration-500 ease-out group-hover:scale-[1.02]" width="{{ (int) $shotDims[0] }}" height="{{ (int) $shotDims[1] }}">
                            </figure>
                        @endif

                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-baseline gap-2.5">
                                    <span class="font-mono text-xs text-[var(--hm-accent)] tabular-nums shrink-0">{{ sprintf('%02d', $idx + 1) }}</span>
                                    <h3 class="text-base sm:text-lg font-medium text-[var(--foreground)] leading-snug">
                                        {{ $module['name'] }}
                                    </h3>
                                </div>
                                <span class="{{ $editionBadgeClass }} !text-[11px] whitespace-nowrap">{{ $editionBadgeLabel }}</span>
                            </div>
                            <p class="text-sm font-medium text-[var(--foreground)]">{{ $module['title'] }}</p>
                            <p class="text-sm text-[var(--text-secondary)] leading-relaxed font-normal">
                                {{ $module['desc'] }}
                            </p>
                        </div>

                        <ul class="flex-1 pt-4 border-t border-[var(--border-subtle)] space-y-2">
                            @foreach($module['points'] as $point)
                                <li class="flex items-start gap-2.5 text-xs sm:text-sm text-[var(--foreground)] leading-relaxed">
                                    <span class="text-[var(--hm-accent)] select-none shrink-0" aria-hidden="true">&#10003;</span>
                                    <span>{{ $point }}</span>
                                </li>
                            @endforeach
                        </ul>

                        <div class="pt-3 border-t border-[var(--border-subtle)] flex flex-wrap items-center justify-between gap-3">
                            <span class="text-xs text-[var(--text-muted)]">{{ __('features.mod_screenshot_label') }}</span>
                            @if($guideUrl)
                                <a href="{{ $guideUrl }}" class="hm-quiet-link !mt-0 text-sm w-fit">
                                    <span>{{ __('features.mod_guide_link') }}</span>
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                                </a>
                            @endif
                        </div>
                    </article>
                @endif
            @endforeach
        </div>

        <div class="mt-10 hm-card p-6 sm:p-7 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <p class="text-sm sm:text-base text-[var(--foreground)] leading-relaxed max-w-2xl">{{ __('features.modules_cta_title') }}</p>
            <div class="flex flex-wrap gap-3 shrink-0">
                <a href="{{ config('services.multibasa.wp_org_url', 'https://wordpress.org/plugins/multibasa/') }}" target="_blank" rel="noopener noreferrer" class="arc-btn-primary !px-5 !py-2.5 !text-sm">{{ __('features.modules_cta_download') }}</a>
                <a href="{{ lroute('pricing') }}" class="arc-btn-secondary !px-5 !py-2.5 !text-sm">{{ __('features.modules_cta_pricing') }}</a>
            </div>
        </div>
    </div>
</section>

{{-- Band 4: AI Provider Comparison Matrix (@uiarc/table) --}}
<section class="arc-band py-16 lg:py-24" aria-labelledby="features-matrix-title" data-hm-reveal>
    <div class="hm-container">
        <div class="max-w-2xl mb-8 space-y-2">
            <h2 id="features-matrix-title" class="hm-section-title arc-section-title">
                {{ __('features.matrix_title') }}
            </h2>
            <p class="hm-section-lead arc-section-lead">
                {{ __('features.matrix_subtitle') }}
            </p>
        </div>

        <div class="flex items-center justify-end text-xs text-[var(--text-muted)] mb-2 sm:hidden">
            <span>{{ __('about.compare_mobile_swipe') }} &rarr;</span>
        </div>

        <div class="arc-plan-table-card">
            <div class="arc-plan-table-scroller">
                <table class="arc-table min-w-[740px]">
                    <thead>
                        <tr>
                            <th class="text-left font-medium text-[var(--foreground)]">{{ __('features.col_provider') }}</th>
                            <th class="text-left font-medium text-[var(--foreground)]">{{ __('features.col_models') }}</th>
                            <th class="text-left font-medium text-[var(--foreground)]">{{ __('features.col_free_tier') }}</th>
                            <th class="text-left font-medium text-[var(--foreground)]">{{ __('features.col_token_cost') }}</th>
                            <th class="text-left font-medium text-[var(--foreground)]">{{ __('features.col_best_for') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="font-medium text-[var(--foreground)] whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-[var(--accent)]" aria-hidden="true"></span>
                                    <span>Google Gemini</span>
                                </div>
                            </td>
                            <td class="text-xs text-[var(--text-secondary)]">
                                {{ __('features.gemini_models') }}
                            </td>
                            <td class="text-xs text-[var(--text-secondary)]">
                                {{ __('features.gemini_free') }}
                            </td>
                            <td class="font-mono text-xs text-[var(--accent-strong)] font-medium whitespace-nowrap">
                                {{ __('features.gemini_cost') }}
                            </td>
                            <td class="text-xs text-[var(--text-secondary)] leading-relaxed">
                                {{ __('features.gemini_use') }}
                            </td>
                        </tr>
                        <tr>
                            <td class="font-medium text-[var(--foreground)] whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-[var(--text-muted)]" aria-hidden="true"></span>
                                    <span>DeepL API</span>
                                </div>
                            </td>
                            <td class="text-xs text-[var(--text-secondary)]">
                                {{ __('features.deepl_models') }}
                            </td>
                            <td class="text-xs text-[var(--text-secondary)]">
                                {{ __('features.deepl_free') }}
                            </td>
                            <td class="font-mono text-xs text-[var(--foreground)] whitespace-nowrap">
                                {{ __('features.deepl_cost') }}
                            </td>
                            <td class="text-xs text-[var(--text-secondary)] leading-relaxed">
                                {{ __('features.deepl_use') }}
                            </td>
                        </tr>
                        <tr>
                            <td class="font-medium text-[var(--foreground)] whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-[var(--text-muted)]" aria-hidden="true"></span>
                                    <span>OpenAI / OpenRouter</span>
                                </div>
                            </td>
                            <td class="text-xs text-[var(--text-secondary)]">
                                {{ __('features.openai_models') }}
                            </td>
                            <td class="text-xs text-[var(--text-secondary)]">
                                {{ __('features.openai_free') }}
                            </td>
                            <td class="font-mono text-xs text-[var(--foreground)] whitespace-nowrap">
                                {{ __('features.openai_cost') }}
                            </td>
                            <td class="text-xs text-[var(--text-secondary)] leading-relaxed">
                                {{ __('features.openai_use') }}
                            </td>
                        </tr>
                        <tr>
                            <td class="font-medium text-[var(--foreground)] whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-[var(--success)]" aria-hidden="true"></span>
                                    <span>LibreTranslate</span>
                                </div>
                            </td>
                            <td class="text-xs text-[var(--text-secondary)]">
                                {{ __('features.libre_models') }}
                            </td>
                            <td class="text-xs text-[var(--accent-strong)] font-medium">
                                {{ __('features.libre_free') }}
                            </td>
                            <td class="font-mono text-xs text-[var(--accent-strong)] font-medium whitespace-nowrap">
                                {{ __('features.libre_cost') }}
                            </td>
                            <td class="text-xs text-[var(--text-secondary)] leading-relaxed">
                                {{ __('features.libre_use') }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <p class="mt-4 text-xs text-[var(--text-muted)] leading-relaxed">
            {{ __('features.matrix_disclaimer') }}
        </p>
    </div>
</section>

{{-- Band 5: Hosting Compatibility Spec Group --}}
<section class="arc-band py-16 lg:py-24" aria-labelledby="features-req-title" data-hm-reveal>
    <div class="hm-container">
        <div class="max-w-2xl mb-8 space-y-2">
            <h2 id="features-req-title" class="hm-section-title arc-section-title">
                {{ __('features.req_title') }}
            </h2>
            <p class="hm-section-lead arc-section-lead">
                {{ __('features.req_subtitle') }}
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="hm-card p-6 space-y-2" data-hm-tilt>
                <h3 class="text-base font-medium text-[var(--foreground)]">{{ __('features.req1_title') }}</h3>
                <p class="text-sm text-[var(--text-secondary)] leading-relaxed font-normal">
                    {{ __('features.req1_desc') }}
                </p>
            </div>
            <div class="hm-card p-6 space-y-2" data-hm-tilt>
                <h3 class="text-base font-medium text-[var(--foreground)]">{{ __('features.req2_title') }}</h3>
                <p class="text-sm text-[var(--text-secondary)] leading-relaxed font-normal">
                    {{ __('features.req2_desc') }}
                </p>
            </div>
            <div class="hm-card p-6 space-y-2" data-hm-tilt>
                <h3 class="text-base font-medium text-[var(--foreground)]">{{ __('features.req3_title') }}</h3>
                <p class="text-sm text-[var(--text-secondary)] leading-relaxed font-normal">
                    {{ __('features.req3_desc') }}
                </p>
            </div>
            <div class="hm-card p-6 space-y-2" data-hm-tilt>
                <h3 class="text-base font-medium text-[var(--foreground)]">{{ __('features.req4_title') }}</h3>
                <p class="text-sm text-[var(--text-secondary)] leading-relaxed font-normal">
                    {{ __('features.req4_desc') }}
                </p>
            </div>
        </div>

        @php
            $compatRows = [
                [
                    'name' => 'WordPress Core',
                    'version' => __('features.compat_wp_ver'),
                    'status' => __('features.compat_status_tested'),
                    'tested' => true,
                    'notes' => __('features.compat_wp_notes'),
                ],
                [
                    'name' => 'PHP Runtime',
                    'version' => __('features.compat_php_ver'),
                    'status' => __('features.compat_status_tested'),
                    'tested' => true,
                    'notes' => __('features.compat_php_notes'),
                ],
                [
                    'name' => 'Gutenberg (Block Editor)',
                    'version' => __('features.compat_gutenberg_ver'),
                    'status' => __('features.compat_status_tested'),
                    'tested' => true,
                    'notes' => __('features.compat_gutenberg_notes'),
                ],
                [
                    'name' => 'WooCommerce (HPOS)',
                    'version' => __('features.compat_wc_ver'),
                    'status' => __('features.compat_status_tested'),
                    'tested' => true,
                    'notes' => __('features.compat_wc_notes'),
                ],
                [
                    'name' => 'Elementor',
                    'version' => __('features.compat_elementor_ver'),
                    'status' => __('features.compat_status_tested'),
                    'tested' => true,
                    'notes' => __('features.compat_elementor_notes'),
                ],
                [
                    'name' => 'Yoast SEO · Rank Math · AIOSEO',
                    'version' => __('features.compat_seo_ver'),
                    'status' => __('features.compat_status_tested'),
                    'tested' => true,
                    'notes' => __('features.compat_seo_notes'),
                ],
                [
                    'name' => 'Astra · Blocksy · Twenty Twenty-Five',
                    'version' => __('features.compat_themes_ver'),
                    'status' => __('features.compat_status_tested'),
                    'tested' => true,
                    'notes' => __('features.compat_themes_notes'),
                ],
                [
                    'name' => 'Divi · Bricks Builder',
                    'version' => __('features.compat_untested_ver'),
                    'status' => __('features.compat_status_untested'),
                    'tested' => false,
                    'notes' => __('features.compat_untested_notes'),
                ],
            ];
        @endphp
        <div id="compatibility-matrix" class="mt-12 scroll-mt-28">
            <div class="max-w-2xl mb-5 space-y-1.5">
                <h3 class="text-lg sm:text-xl font-medium tracking-tight text-[var(--foreground)]">
                    {{ __('features.compat_matrix_title') }}
                </h3>
                <p class="text-sm text-[var(--text-secondary)] leading-relaxed">
                    {{ __('features.compat_matrix_subtitle') }}
                </p>
            </div>
            <div class="arc-plan-table-card">
                <div class="arc-plan-table-scroller">
                    <table class="arc-table min-w-[740px]">
                        <thead>
                            <tr>
                                <th class="text-left font-medium text-[var(--foreground)]">{{ __('features.compat_col_name') }}</th>
                                <th class="text-left font-medium text-[var(--foreground)]">{{ __('features.compat_col_version') }}</th>
                                <th class="text-left font-medium text-[var(--foreground)]">{{ __('features.compat_col_status') }}</th>
                                <th class="text-left font-medium text-[var(--foreground)]">{{ __('features.compat_col_notes') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($compatRows as $cRow)
                                <tr>
                                    <td class="font-medium text-[var(--foreground)] whitespace-nowrap">{{ $cRow['name'] }}</td>
                                    <td class="font-mono text-xs text-[var(--text-secondary)] whitespace-nowrap">{{ $cRow['version'] }}</td>
                                    <td class="whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium {{ $cRow['tested'] ? 'bg-teal-500/10 text-[var(--accent-strong)]' : 'bg-[var(--surface-muted)] text-[var(--text-muted)]' }}">
                                            {{ $cRow['status'] }}
                                        </span>
                                    </td>
                                    <td class="text-xs text-[var(--text-secondary)] leading-relaxed">{{ $cRow['notes'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <p class="mt-3 text-xs text-[var(--text-muted)] leading-relaxed">
                {{ __('features.compat_matrix_footnote') }}
            </p>
        </div>
    </div>
</section>
</div>
</div>
@endsection

@extends('layouts.app')

@section('title', __('features.page_title'))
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
                <dt class="hm-subpage-metric-label font-normal !text-xs text-[#bdf3df]/80">{{ __('features.fact1_desc') }}</dt>
            </div>
            <div>
                <dd class="hm-subpage-metric-val">{{ __('features.fact2_val') }}</dd>
                <dt class="hm-subpage-metric-label font-normal !text-xs text-[#bdf3df]/80">{{ __('features.fact2_desc') }}</dt>
            </div>
            <div>
                <dd class="hm-subpage-metric-val">{{ __('features.fact3_val') }}</dd>
                <dt class="hm-subpage-metric-label font-normal !text-xs text-[#bdf3df]/80">{{ __('features.fact3_desc') }}</dt>
            </div>
            <div>
                <dd class="hm-subpage-metric-val">{{ __('features.fact4_val') }}</dd>
                <dt class="hm-subpage-metric-label font-normal !text-xs text-[#bdf3df]/80">{{ __('features.fact4_desc') }}</dt>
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

{{-- Band 3: 6 Core Modules (Joined 2x3 Hairline Matrix, Zero Eyebrow Kickers) --}}
@php
    $featureModules = [
        [
            'title' => __('features.mod1_title'),
            'desc' => __('features.mod1_desc'),
            'points' => [__('features.mod1_pt1'), __('features.mod1_pt2'), __('features.mod1_pt3')],
        ],
        [
            'title' => __('features.mod2_title'),
            'desc' => __('features.mod2_desc'),
            'points' => [__('features.mod2_pt1'), __('features.mod2_pt2'), __('features.mod2_pt3')],
        ],
        [
            'title' => __('features.mod3_title'),
            'desc' => __('features.mod3_desc'),
            'points' => [__('features.mod3_pt1'), __('features.mod3_pt2'), __('features.mod3_pt3')],
        ],
        [
            'title' => __('features.mod4_title'),
            'desc' => __('features.mod4_desc'),
            'points' => [__('features.mod4_pt1'), __('features.mod4_pt2'), __('features.mod4_pt3')],
        ],
        [
            'title' => __('features.mod5_title'),
            'desc' => __('features.mod5_desc'),
            'points' => [__('features.mod5_pt1'), __('features.mod5_pt2'), __('features.mod5_pt3')],
        ],
        [
            'title' => __('features.mod6_title'),
            'desc' => __('features.mod6_desc'),
            'points' => [__('features.mod6_pt1'), __('features.mod6_pt2'), __('features.mod6_pt3')],
        ],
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

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @foreach($featureModules as $idx => $module)
                <article class="hm-card p-6 sm:p-7 flex flex-col justify-between gap-5" data-hm-tilt>
                    <div class="space-y-2">
                        <div class="flex items-baseline gap-3">
                            <span class="font-mono text-xs text-[var(--hm-accent)] tabular-nums shrink-0">{{ sprintf('%02d', $idx + 1) }}</span>
                            <h3 class="text-base sm:text-lg font-medium text-[var(--foreground)] leading-snug">
                                {{ $module['title'] }}
                            </h3>
                        </div>
                        <p class="text-sm text-[var(--text-secondary)] leading-relaxed font-normal pl-7">
                            {{ $module['desc'] }}
                        </p>
                    </div>

                    <ul class="pt-4 border-t border-[var(--border-subtle)] space-y-2 pl-7">
                        @foreach($module['points'] as $point)
                            <li class="flex items-start gap-2.5 text-xs sm:text-sm text-[var(--foreground)] leading-relaxed">
                                <span class="text-[var(--hm-accent)] select-none shrink-0" aria-hidden="true">&#10003;</span>
                                <span>{{ $point }}</span>
                            </li>
                        @endforeach
                    </ul>
                </article>
            @endforeach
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
    </div>
</section>
</div>

{{-- Band 6: Aurora Jade Closing CTA --}}
<section class="hm-subpage-closing hm-aurora-stage" aria-labelledby="features-cta-title">
    @include('storefront.partials.aurora-backdrop')
    <div class="hm-closing-wordmark" aria-hidden="true">MultiBasa</div>

    <div class="hm-closing-inner">
        <h2 id="features-cta-title" class="hm-closing-title">
            {{ __('features.cta_title') }}
        </h2>
        <p class="hm-closing-sub">
            {{ __('features.cta_subtitle') }}
        </p>
        <div class="hm-hero-actions">
            <a href="{{ route('download.free') }}" class="hm-pill-white">
                <span>{{ __('footer.download_free') }}</span>
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
            </a>
            <a href="{{ lroute('pricing') }}" class="hm-pill-ghost">
                <span>{{ __('features.cta_pricing_btn') }}</span>
            </a>
        </div>
        <p class="mt-6 text-xs text-[#bdf3df]/75">
            {{ __('features.cta_note') }}
        </p>
    </div>
</section>
</div>
@endsection

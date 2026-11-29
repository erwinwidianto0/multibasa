@extends('layouts.app')

@section('title', __('features.page_title'))
@section('footer_from', 'surface')

@section('content')
{{-- Editorial Hero Section + Ruled Key Facts --}}
<section class="arc-page-hero bg-[var(--background)]" aria-labelledby="features-hero-title">
    <div class="arc-hero-mesh" aria-hidden="true"></div>
    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6">
        <div class="max-w-3xl space-y-4">
            <h1 id="features-hero-title" class="arc-hero-title text-left">
                {{ __('features.hero_title') }}
            </h1>
            <p class="arc-hero-description text-left mx-0">
                {{ __('features.hero_subtitle') }}
            </p>
        </div>

        <dl class="mt-10 grid grid-cols-2 md:grid-cols-4 gap-6 lg:gap-8 py-8 border-y border-[var(--border-subtle)]">
            <div class="space-y-1">
                <dd class="font-mono text-2xl font-medium tracking-tight text-[var(--foreground)] tabular-nums">{{ __('features.fact1_val') }}</dd>
                <dt class="text-xs text-[var(--text-secondary)] font-normal">{{ __('features.fact1_desc') }}</dt>
            </div>
            <div class="space-y-1">
                <dd class="font-mono text-2xl font-medium tracking-tight text-[var(--foreground)] tabular-nums">{{ __('features.fact2_val') }}</dd>
                <dt class="text-xs text-[var(--text-secondary)] font-normal">{{ __('features.fact2_desc') }}</dt>
            </div>
            <div class="space-y-1">
                <dd class="font-mono text-2xl font-medium tracking-tight text-[var(--foreground)] tabular-nums">{{ __('features.fact3_val') }}</dd>
                <dt class="text-xs text-[var(--text-secondary)] font-normal">{{ __('features.fact3_desc') }}</dt>
            </div>
            <div class="space-y-1">
                <dd class="font-mono text-2xl font-medium tracking-tight text-[var(--foreground)] tabular-nums">{{ __('features.fact4_val') }}</dd>
                <dt class="text-xs text-[var(--text-secondary)] font-normal">{{ __('features.fact4_desc') }}</dt>
            </div>
        </dl>
    </div>
</section>

{{-- Band 2: Direct 3-Step Flow (Flat Single Hairline Grid — Zero Nested Cards) --}}
<section class="arc-band arc-band-surface py-16 lg:py-24" aria-labelledby="features-flow-title">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 mb-8 lg:mb-10">
            <div class="max-w-2xl space-y-2">
                <h2 id="features-flow-title" class="arc-section-title">
                    {{ __('features.topo_title') }}
                </h2>
                <p class="arc-section-lead">
                    {{ __('features.topo_subtitle') }}
                </p>
            </div>
            <span class="arc-badge arc-badge-ok w-fit shrink-0">{{ __('features.pipe_badge') }}</span>
        </div>

        <div class="arc-hairline-group cols-3">
            <article class="arc-hairline-cell justify-between">
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2 text-xs text-[var(--text-muted)]">
                        <span class="font-mono tabular-nums">{{ __('features.node1_label') }}</span>
                        <span>{{ __('features.node1_badge') }}</span>
                    </div>
                    <h3 class="text-base font-medium text-[var(--foreground)] leading-snug">{{ __('features.node1_title') }}</h3>
                    <p class="text-sm text-[var(--text-secondary)] leading-relaxed font-normal">
                        {{ __('features.node1_desc') }}
                    </p>
                </div>
                <p class="pt-4 mt-2 border-t border-[var(--border-subtle)] text-xs text-[var(--text-muted)]">
                    {{ __('features.node1_foot') }}
                </p>
            </article>

            <article class="arc-hairline-cell justify-between" data-featured="true">
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="font-mono tabular-nums text-[var(--accent-strong)]">{{ __('features.pipe2_label') }}</span>
                        <span class="text-[var(--accent-strong)] font-medium">{{ __('features.pipe2_badge') }}</span>
                    </div>
                    <h3 class="text-base font-medium text-[var(--foreground)] leading-snug">{{ __('features.pipe2_title') }}</h3>
                    <p class="text-sm text-[var(--text-secondary)] leading-relaxed font-normal">
                        {{ __('features.pipe2_desc') }}
                    </p>
                </div>
                <p class="pt-4 mt-2 border-t border-[var(--border-subtle)] text-xs text-[var(--accent-strong)] font-medium">
                    {{ __('features.pipe2_foot') }}
                </p>
            </article>

            <article class="arc-hairline-cell justify-between">
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2 text-xs text-[var(--text-muted)]">
                        <span class="font-mono tabular-nums">{{ __('features.node3_label') }}</span>
                        <span>{{ __('features.node3_badge') }}</span>
                    </div>
                    <h3 class="text-base font-medium text-[var(--foreground)] leading-snug">{{ __('features.node3_title') }}</h3>
                    <p class="text-sm text-[var(--text-secondary)] leading-relaxed font-normal">
                        {{ __('features.node3_desc') }}
                    </p>
                </div>
                <p class="pt-4 mt-2 border-t border-[var(--border-subtle)] text-xs text-[var(--text-muted)]">
                    {{ __('features.node3_foot') }}
                </p>
            </article>
        </div>

        <div class="mt-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-sm text-[var(--text-secondary)]">
            <p class="leading-relaxed">{{ __('features.topo_guarantee') }}</p>
            <a href="{{ lroute('docs') }}" class="arc-section-link text-sm shrink-0">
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
<section class="arc-band arc-band-base py-16 lg:py-24" aria-labelledby="features-modules-title">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="max-w-2xl mb-10 space-y-2">
            <h2 id="features-modules-title" class="arc-section-title">
                {{ __('features.modules_title') }}
            </h2>
            <p class="arc-section-lead">
                {{ __('features.modules_subtitle') }}
            </p>
        </div>

        <div class="arc-hairline-group cols-2">
            @foreach($featureModules as $idx => $module)
                <article class="arc-hairline-cell justify-between gap-5" data-surface="muted">
                    <div class="space-y-2">
                        <div class="flex items-baseline gap-3">
                            <span class="font-mono text-xs text-[var(--text-muted)] tabular-nums shrink-0">{{ sprintf('%02d', $idx + 1) }}</span>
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
                                <span class="text-[var(--text-muted)] select-none shrink-0" aria-hidden="true">&middot;</span>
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
<section class="arc-band arc-band-surface py-16 lg:py-24" aria-labelledby="features-matrix-title">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="max-w-2xl mb-8 space-y-2">
            <h2 id="features-matrix-title" class="arc-section-title">
                {{ __('features.matrix_title') }}
            </h2>
            <p class="arc-section-lead">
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
<section class="arc-band arc-band-base py-16 lg:py-24" aria-labelledby="features-req-title">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="max-w-2xl mb-8 space-y-2">
            <h2 id="features-req-title" class="arc-section-title">
                {{ __('features.req_title') }}
            </h2>
            <p class="arc-section-lead">
                {{ __('features.req_subtitle') }}
            </p>
        </div>

        <div class="arc-hairline-group cols-4">
            <div class="arc-hairline-cell" data-surface="muted">
                <h3 class="text-base font-medium text-[var(--foreground)]">{{ __('features.req1_title') }}</h3>
                <p class="text-sm text-[var(--text-secondary)] leading-relaxed font-normal">
                    {{ __('features.req1_desc') }}
                </p>
            </div>
            <div class="arc-hairline-cell" data-surface="muted">
                <h3 class="text-base font-medium text-[var(--foreground)]">{{ __('features.req2_title') }}</h3>
                <p class="text-sm text-[var(--text-secondary)] leading-relaxed font-normal">
                    {{ __('features.req2_desc') }}
                </p>
            </div>
            <div class="arc-hairline-cell" data-surface="muted">
                <h3 class="text-base font-medium text-[var(--foreground)]">{{ __('features.req3_title') }}</h3>
                <p class="text-sm text-[var(--text-secondary)] leading-relaxed font-normal">
                    {{ __('features.req3_desc') }}
                </p>
            </div>
            <div class="arc-hairline-cell" data-surface="muted">
                <h3 class="text-base font-medium text-[var(--foreground)]">{{ __('features.req4_title') }}</h3>
                <p class="text-sm text-[var(--text-secondary)] leading-relaxed font-normal">
                    {{ __('features.req4_desc') }}
                </p>
            </div>
        </div>
    </div>
</section>

{{-- Band 6: Next Step CTA (@uiarc/cta-section) --}}
<section class="arc-cta arc-band arc-band-surface py-16 lg:py-20" data-variant="centered" aria-labelledby="features-cta-title">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="arc-cta-centered">
            <h2 id="features-cta-title" class="arc-cta-title">
                {{ __('features.cta_title') }}
            </h2>
            <p class="arc-cta-description">
                {{ __('features.cta_subtitle') }}
            </p>
            <div class="arc-cta-actions">
                <a href="{{ route('download.free') }}" class="arc-cta-link" data-variant="primary">
                    <span>{{ __('footer.download_free') }}</span>
                    <svg class="arc-cta-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                </a>
                <a href="{{ lroute('pricing') }}" class="arc-cta-link" data-variant="secondary">
                    <span>{{ __('features.cta_pricing_btn') }}</span>
                </a>
            </div>
            <p class="arc-cta-note">
                <span>{{ __('features.cta_note') }}</span>
            </p>
        </div>
    </div>
</section>
@endsection

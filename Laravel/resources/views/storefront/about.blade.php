@extends('layouts.app')

@section('title', __('about.page_title'))

@section('content')
{{-- Editorial Header --}}
<section class="relative pt-12 pb-14 lg:pt-16 lg:pb-16 border-b border-slate-200/80 dark:border-slate-800/80">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="max-w-3xl space-y-4">
            <h1 class="text-3xl sm:text-4xl lg:text-[42px] font-medium tracking-tight text-slate-900 leading-[1.18]">
                {{ __('about.hero_title') }}
            </h1>
            <p class="text-base text-slate-600 leading-relaxed font-normal">
                {{ __('about.hero_subtitle') }}
            </p>
        </div>

        {{-- Tabular Facts Strip --}}
        <div class="mt-10 grid grid-cols-2 md:grid-cols-4 gap-4 pt-8 border-t border-slate-200/80">
            <div class="space-y-1">
                <div class="text-xl sm:text-2xl font-mono font-medium text-slate-900 tracking-tight">{{ __('about.fact1_val') }}</div>
                <p class="text-xs text-slate-600 font-normal leading-relaxed">
                    {!! __('about.fact1_desc') !!}
                </p>
            </div>
            <div class="space-y-1">
                <div class="text-xl sm:text-2xl font-mono font-medium text-slate-900 tracking-tight">{{ __('about.fact2_val') }}</div>
                <p class="text-xs text-slate-600 font-normal leading-relaxed">
                    {{ __('about.fact2_desc') }}
                </p>
            </div>
            <div class="space-y-1">
                <div class="text-xl sm:text-2xl font-mono font-medium text-slate-900 tracking-tight">{{ __('about.fact3_val') }}</div>
                <p class="text-xs text-slate-600 font-normal leading-relaxed">
                    {{ __('about.fact3_desc') }}
                </p>
            </div>
            <div class="space-y-1">
                <div class="text-xl sm:text-2xl font-mono font-medium text-slate-900 tracking-tight">GPLv2 &amp; PHP 8.4+</div>
                <p class="text-xs text-slate-600 font-normal leading-relaxed">
                    {{ __('about.fact4_desc') }}
                </p>
            </div>
        </div>
    </div>
</section>

{{-- Contrast Section: Traditional SaaS vs MultiBasa (Arc UI Comparison Table) --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-16 lg:py-20">
    <div class="max-w-2xl mb-10 space-y-2">
        <h2 class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900">
            {{ __('about.compare_title') }}
        </h2>
        <p class="text-sm text-slate-600 font-normal leading-relaxed">
            {{ __('about.compare_subtitle') }}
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
                                <span class="text-[11px] font-mono-clean text-slate-400 uppercase tracking-wider block">{{ __('about.col_param') }}</span>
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
                                <a href="{{ lroute('pricing') }}" class="arc-btn-primary !text-xs !py-2 !px-4 !w-auto inline-flex items-center gap-1.5 shadow-sm">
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
</section>

{{-- Engineering Ledger Timeline --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-16 lg:pb-20">
    <div class="max-w-2xl mb-10 space-y-2">
        <h2 class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900">
            {{ __('about.timeline_title') }}
        </h2>
        <p class="text-sm text-slate-600 font-normal leading-relaxed">
            {{ __('about.timeline_subtitle') }}
        </p>
    </div>

    <div class="arc-card p-6 sm:p-8 lg:p-10 bg-white border-slate-200/90 shadow-2xs">
        <div class="arc-stepper horizontal responsive-stepper" data-interactive="true" aria-label="{{ __('about.timeline_aria') }}">
            <ol class="arc-stepper-list">
                {{-- Step 1 --}}
                <li class="arc-stepper-item" data-status="complete">
                    <span class="arc-stepper-connector" aria-hidden="true">
                        <span class="arc-stepper-fill"></span>
                    </span>
                    <div class="arc-stepper-head" data-reachable="true">
                        <span class="arc-stepper-marker" aria-hidden="true">
                            <span class="arc-stepper-disc">
                                <span class="arc-stepper-glyph">
                                    <svg class="arc-stepper-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M5.5 12.5l4.25 4.25L18.5 8" />
                                    </svg>
                                </span>
                            </span>
                        </span>
                        <div class="arc-stepper-text">
                            <div class="flex items-center gap-2 mb-1.5">
                                <span class="arc-stepper-badge">{{ __('about.step1_badge') }}</span>
                                <span class="arc-stepper-sublabel">AST &amp; Parser</span>
                            </div>
                            <span class="arc-stepper-label">{{ __('about.step1_title') }}</span>
                            <span class="arc-stepper-description">
                                {!! __('about.step1_desc') !!}
                            </span>
                        </div>
                    </div>
                </li>

                {{-- Step 2 --}}
                <li class="arc-stepper-item" data-status="complete">
                    <span class="arc-stepper-connector" aria-hidden="true">
                        <span class="arc-stepper-fill"></span>
                    </span>
                    <div class="arc-stepper-head" data-reachable="true">
                        <span class="arc-stepper-marker" aria-hidden="true">
                            <span class="arc-stepper-disc">
                                <span class="arc-stepper-glyph">
                                    <svg class="arc-stepper-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M5.5 12.5l4.25 4.25L18.5 8" />
                                    </svg>
                                </span>
                            </span>
                        </span>
                        <div class="arc-stepper-text">
                            <div class="flex items-center gap-2 mb-1.5">
                                <span class="arc-stepper-badge">{{ __('about.step2_badge') }}</span>
                                <span class="arc-stepper-sublabel">BYOK Integration</span>
                            </div>
                            <span class="arc-stepper-label">{{ __('about.step2_title') }}</span>
                            <span class="arc-stepper-description">
                                {{ __('about.step2_desc') }}
                            </span>
                        </div>
                    </div>
                </li>

                {{-- Step 3 --}}
                <li class="arc-stepper-item" data-status="complete">
                    <span class="arc-stepper-connector" aria-hidden="true">
                        <span class="arc-stepper-fill"></span>
                    </span>
                    <div class="arc-stepper-head" data-reachable="true">
                        <span class="arc-stepper-marker" aria-hidden="true">
                            <span class="arc-stepper-disc">
                                <span class="arc-stepper-glyph">
                                    <svg class="arc-stepper-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M5.5 12.5l4.25 4.25L18.5 8" />
                                    </svg>
                                </span>
                            </span>
                        </span>
                        <div class="arc-stepper-text">
                            <div class="flex items-center gap-2 mb-1.5">
                                <span class="arc-stepper-badge">{{ __('about.step3_badge') }}</span>
                                <span class="arc-stepper-sublabel">Ecosystem Support</span>
                            </div>
                            <span class="arc-stepper-label">{{ __('about.step3_title') }}</span>
                            <span class="arc-stepper-description">
                                {{ __('about.step3_desc') }}
                            </span>
                        </div>
                    </div>
                </li>

                {{-- Step 4 --}}
                <li class="arc-stepper-item" data-status="current">
                    <div class="arc-stepper-head" aria-current="step">
                        <span class="arc-stepper-marker" aria-hidden="true">
                            <span class="arc-stepper-ring"></span>
                            <span class="arc-stepper-disc">
                                <span class="arc-stepper-glyph">
                                    <span class="font-mono text-xs font-semibold">4</span>
                                </span>
                            </span>
                        </span>
                        <div class="arc-stepper-text">
                            <div class="flex items-center gap-2 mb-1.5">
                                <span class="arc-stepper-badge !bg-teal-600 !text-white !border-teal-700">{{ __('about.step4_badge') }}</span>
                                <span class="arc-stepper-sublabel">Release v1.0.0</span>
                            </div>
                            <span class="arc-stepper-label">{{ __('about.step4_title') }}</span>
                            <span class="arc-stepper-description">
                                {{ __('about.step4_desc') }}
                            </span>
                        </div>
                    </div>
                </li>
            </ol>
        </div>
    </div>
</section>

{{-- Call to Action (@uiarc/cta-section) --}}
<section class="arc-cta pb-20" data-variant="centered" aria-labelledby="about-cta-title">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="arc-cta-centered-wrap !py-0">
            <div class="arc-cta-centered">
                <h2 id="about-cta-title" class="arc-cta-title">
                    {{ __('about.cta_title') }}
                </h2>
                <p class="arc-cta-description">
                    {{ __('about.cta_subtitle') }}
                </p>
                <div class="arc-cta-actions">
                    <a href="{{ lroute('docs') }}" class="arc-cta-link" data-variant="primary">
                        <span>{{ __('about.cta_docs_btn') }}</span>
                        <svg class="arc-cta-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                    </a>
                    <a href="{{ lroute('pricing') }}" class="arc-cta-link" data-variant="secondary">
                        <span>{{ __('about.cta_pricing_btn') }}</span>
                    </a>
                </div>
                <p class="arc-cta-note">
                    <span class="arc-cta-faces" aria-hidden="true">
                        <img src="{{ asset('images/avatars/avatar-1.svg') }}" alt="" width="26" height="26">
                        <img src="{{ asset('images/avatars/avatar-2.svg') }}" alt="" width="26" height="26">
                        <img src="{{ asset('images/avatars/avatar-3.svg') }}" alt="" width="26" height="26">
                        <img src="{{ asset('images/avatars/avatar-4.svg') }}" alt="" width="26" height="26">
                    </span>
                    <span>{{ __('about.cta_note') }}</span>
                </p>
            </div>
        </div>
    </div>
</section>
@endsection

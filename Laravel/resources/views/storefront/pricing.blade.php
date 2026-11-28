@extends('layouts.app')

@section('title', __('pricing.page_title'))

@section('content')
@php
    $planMap = $plans->keyBy('slug');
    $pPersonal = $planMap->get('personal');
    $pBusiness = $planMap->get('business');
    $pAgency = $planMap->get('agency');
    $priceFree = is_english() ? '$0' : 'Rp 0';
    $pricePersonal = $pPersonal ? $pPersonal->formattedPrice() : (is_english() ? '$19' : 'Rp 199.000');
    $priceBusiness = $pBusiness ? $pBusiness->formattedPrice() : (is_english() ? '$49' : 'Rp 499.000');
    $priceAgency = $pAgency ? $pAgency->formattedPrice() : (is_english() ? '$99' : 'Rp 999.000');
@endphp
{{-- Hero Header --}}
<section class="relative overflow-hidden pt-12 pb-14 lg:pt-16 lg:pb-16 border-b border-slate-200/80 dark:border-slate-800/80">
    <div class="arc-hero-mesh" aria-hidden="true"></div>
    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 text-center space-y-4">
        <h1 class="text-3xl sm:text-4xl lg:text-[44px] font-medium tracking-tight text-slate-900 dark:text-white leading-[1.15]">
            {{ __('pricing.hero_title') }}
        </h1>
        <p class="text-base text-slate-600 dark:text-slate-400 leading-relaxed max-w-2xl mx-auto font-normal">
            {{ __('pricing.hero_subtitle') }}
        </p>
    </div>
</section>

{{-- Plan Cards Grid --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-16">
    <div class="arc-pricing-cards-grid">
        {{-- Card 0: Free Edition --}}
        <div class="arc-card arc-pricing-card p-6 sm:p-7">
            <div class="arc-pricing-card-head">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-lg font-medium text-slate-900">Free Edition</h2>
                    <span class="arc-badge arc-badge-neutral">{{ __('pricing.free_badge') }}</span>
                </div>
                <p class="text-xs sm:text-sm text-slate-600 mt-1.5 font-normal">{{ __('pricing.free_tagline') }}</p>
            </div>

            <div class="arc-pricing-card-price mt-5 pb-5 border-b border-slate-200/80 dark:border-slate-800">
                <div class="text-3xl sm:text-4xl font-medium tracking-tight text-slate-900 tabular-nums">
                    {{ $priceFree }}
                </div>
                <div class="text-xs text-slate-500 mt-1.5 font-normal">
                    {{ __('pricing.free_price_sub') }}
                </div>
            </div>

            <ul class="arc-pricing-card-features mt-5 space-y-2.5 text-xs sm:text-sm text-slate-700 font-normal">
                <li class="flex items-start gap-2">
                    <span class="text-teal-700 dark:text-teal-400 shrink-0">&#10003;</span>
                    <span>{{ __('pricing.free_feat_1') }}</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-teal-700 dark:text-teal-400 shrink-0">&#10003;</span>
                    <span>{{ __('pricing.free_feat_2') }}</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-teal-700 dark:text-teal-400 shrink-0">&#10003;</span>
                    <span>{{ __('pricing.shared_feat_woo') }}</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-teal-700 dark:text-teal-400 shrink-0">&#10003;</span>
                    <span>{{ __('pricing.shared_feat_seo') }}</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-teal-700 dark:text-teal-400 shrink-0">&#10003;</span>
                    <span>{{ __('pricing.shared_feat_gettext') }}</span>
                </li>
                <li class="flex items-start gap-2 text-slate-400 dark:text-slate-500">
                    <span class="shrink-0">&minus;</span>
                    <span>{{ __('pricing.free_limit_update') }}</span>
                </li>
                <li class="flex items-start gap-2 text-slate-400 dark:text-slate-500">
                    <span class="shrink-0">&minus;</span>
                    <span>{{ __('pricing.shared_limit_whitelabel') }}</span>
                </li>
            </ul>

            <div class="arc-pricing-card-cta">
                <a href="{{ route('download.free') }}"
                   class="arc-btn-secondary w-full !text-xs sm:!text-sm text-center inline-flex items-center justify-center gap-1.5">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                    <span>{{ __('pricing.btn_download_free') }}</span>
                </a>
            </div>
        </div>

        @foreach($plans as $plan)
            @php
                $locName = $plan->localizedName();
                $locTagline = $plan->localizedTagline();
                $cardTagline = ($plan->slug === 'agency' && mb_strlen($locTagline) > 65)
                    ? __('pricing.agency_short_tagline')
                    : $locTagline;
            @endphp
            <div class="{{ $plan->isLifetime() ? 'arc-card-premium' : 'arc-card' }} arc-pricing-card p-6 sm:p-7" @if($plan->slug === 'agency') id="agency" @endif>
                <div class="arc-pricing-card-head">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-lg font-medium text-slate-900">{{ $locName }}</h2>
                        @if($plan->is_featured)
                            <span class="arc-badge arc-badge-accent">{{ __('pricing.most_popular') }}</span>
                        @elseif($plan->isLifetime())
                            <span class="arc-badge arc-badge-ok">{{ __('pricing.unlimited_lifetime_badge') }}</span>
                        @endif
                    </div>
                    <p class="text-xs sm:text-sm text-slate-600 mt-1.5 font-normal">{{ $cardTagline }}</p>
                </div>

                <div class="arc-pricing-card-price mt-5 pb-5 border-b border-slate-200/80 dark:border-slate-800">
                    <div class="text-3xl sm:text-4xl font-medium tracking-tight text-slate-900 tabular-nums">
                        {{ $plan->formattedPrice() }}
                    </div>
                    <div class="text-xs text-slate-500 mt-1.5 font-normal">
                        @php
                            $domainsPhrase = $plan->isUnlimited()
                                ? __('pricing.unlimited_domains_phrase')
                                : ($plan->max_activations === 1
                                    ? __('pricing.single_domain_phrase')
                                    : __('pricing.active_domains_phrase', ['count' => $plan->max_activations]));
                        @endphp
                        @if($plan->isLifetime())
                            {{ __('pricing.lifetime_billing_note', ['domains' => $domainsPhrase]) }}
                        @else
                            {{ __('pricing.yearly_billing_note', ['domains' => $domainsPhrase]) }}
                        @endif
                    </div>
                </div>

                <ul class="arc-pricing-card-features mt-5 space-y-2.5 text-xs sm:text-sm text-slate-700 font-normal">
                    <li class="flex items-start gap-2">
                        <span class="text-teal-700 dark:text-teal-400 shrink-0">&#10003;</span>
                        <span>{{ __('pricing.pro_feat_langs') }}</span>
                    </li>
                    @if($plan->isLifetime())
                        <li class="flex items-start gap-2 font-medium text-teal-800 dark:text-teal-300">
                            <span class="shrink-0">&#10003;</span>
                            <span>{{ __('pricing.agency_feat_domains') }}</span>
                        </li>
                    @else
                        <li class="flex items-start gap-2">
                            <span class="text-teal-700 dark:text-teal-400 shrink-0">&#10003;</span>
                            <span>{{ $plan->max_activations === 1 ? __('pricing.pro_feat_domain_single') : __('pricing.pro_feat_domains', ['count' => $plan->max_activations]) }}</span>
                        </li>
                    @endif
                    <li class="flex items-start gap-2">
                        <span class="text-teal-700 dark:text-teal-400 shrink-0">&#10003;</span>
                        <span>{{ __('pricing.shared_feat_woo') }}</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="text-teal-700 dark:text-teal-400 shrink-0">&#10003;</span>
                        <span>{{ __('pricing.shared_feat_seo') }}</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="text-teal-700 dark:text-teal-400 shrink-0">&#10003;</span>
                        <span>{{ __('pricing.shared_feat_gettext') }}</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="text-teal-700 dark:text-teal-400 shrink-0">&#10003;</span>
                        <span>{{ __('pricing.pro_feat_autoupdate') }}</span>
                    </li>
                    @if($plan->isLifetime())
                        <li class="flex items-start gap-2 font-medium text-teal-800 dark:text-teal-300">
                            <span class="shrink-0">&#10003;</span>
                            <span>{{ __('pricing.agency_feat_whitelabel') }}</span>
                        </li>
                    @else
                        <li class="flex items-start gap-2 text-slate-400 dark:text-slate-500">
                            <span class="shrink-0">&minus;</span>
                            <span>{{ __('pricing.shared_limit_whitelabel') }}</span>
                        </li>
                    @endif
                </ul>

                @php
                    $planCtaLabel = match ($plan->slug) {
                        'agency' => __('pricing.btn_choose_agency'),
                        'business' => __('pricing.btn_choose_business'),
                        default => __('pricing.btn_choose_personal'),
                    };
                @endphp
                <div class="arc-pricing-card-cta">
                    <a href="{{ lroute('checkout.show', ['plan' => $plan->slug]) }}"
                       class="{{ $plan->is_featured || $plan->isLifetime() ? 'arc-btn-primary' : 'arc-btn-secondary' }} w-full !text-xs sm:!text-sm text-center inline-flex items-center justify-center gap-1.5">
                        <span>{{ $planCtaLabel }}</span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                    </a>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-8 text-center flex flex-wrap items-center justify-center gap-2 text-xs sm:text-sm text-slate-600 dark:text-slate-400">
        <span>{{ __('pricing.see_full_compare_note') }}</span>
        <a href="#komparasi-lengkap"
           data-scroll-compare
           class="text-teal-800 dark:text-teal-400 hover:text-teal-900 dark:hover:text-teal-300 font-medium inline-flex items-center gap-1 underline underline-offset-4">
            <span>{{ __('pricing.learn_more') }}</span>
            <span aria-hidden="true">&darr;</span>
        </a>
    </div>
</section>

{{-- Interactive Real-Time Savings Calculator --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-16">
    <div class="arc-card p-6 sm:p-8 bg-white border-slate-200/90 shadow-2xs space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-slate-100 pb-5">
            <div>
                <h2 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900">
                    {{ __('pricing.calc_title') }}
                </h2>
                <p class="text-xs sm:text-sm text-slate-600 mt-1 font-normal">
                    {{ __('pricing.calc_subtitle') }}
                </p>
            </div>

            {{-- Preset Buttons --}}
            <div class="flex items-center gap-1.5" role="group" aria-label="{{ __('pricing.calc_tablist_aria') }}">
                <button type="button" data-calc-words="50000" aria-pressed="true" class="px-3 py-1.5 rounded-md text-xs font-medium bg-teal-800 text-white shadow-2xs">{{ __('pricing.calc_btn_50k') }}</button>
                <button type="button" data-calc-words="200000" aria-pressed="false" class="px-3 py-1.5 rounded-md text-xs font-normal text-slate-600 hover:text-slate-900 bg-slate-100">{{ __('pricing.calc_btn_200k') }}</button>
                <button type="button" data-calc-words="1000000" aria-pressed="false" class="px-3 py-1.5 rounded-md text-xs font-normal text-slate-600 hover:text-slate-900 bg-slate-100">{{ __('pricing.calc_btn_1m') }}</button>
            </div>
        </div>

        {{-- Interactive Comparison Grid --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-center">
            {{-- Box 1: SaaS Cost --}}
            <div class="bg-rose-50/50 border border-rose-200/60 rounded-xl p-5 space-y-2">
                <div class="text-xs font-medium text-rose-800">{{ __('pricing.calc_box1_label') }}</div>
                <div class="text-2xl sm:text-3xl font-medium text-rose-950 tabular-nums" id="calc-saas-price">
                    {{ __('pricing.calc_50k_saas') }}
                </div>
                <div class="text-xs text-rose-700/80 font-normal">{{ __('pricing.calc_box1_sub') }}</div>
            </div>

            {{-- Box 2: MultiBasa BYOK Cost --}}
            <div class="bg-teal-50/50 border border-teal-200/60 rounded-xl p-5 space-y-2">
                <div class="text-xs font-medium text-teal-800">{{ __('pricing.calc_box2_label') }}</div>
                <div class="text-2xl sm:text-3xl font-medium text-teal-950 tabular-nums" id="calc-byok-price">
                    {{ __('pricing.calc_50k_byok') }}
                </div>
                <div class="text-xs text-teal-700/80 font-normal" id="calc-byok-note">{{ __('pricing.calc_50k_note') }}</div>
            </div>

            {{-- Box 3: Total Savings --}}
            <div class="bg-slate-900 text-white rounded-xl p-5 space-y-2 shadow-xs">
                <div class="text-xs font-medium text-teal-300">{{ __('pricing.calc_box3_label') }}</div>
                <div class="text-2xl sm:text-3xl font-medium text-white tabular-nums" id="calc-savings-price">
                    {{ __('pricing.calc_50k_savings') }}
                </div>
                <div class="text-xs text-slate-300 font-normal" id="calc-savings-detail">{{ __('pricing.calc_50k_detail') }}</div>
            </div>
        </div>
    </div>
</section>

{{-- Comparison: Full Arc UI Plan Comparison Table (@uiarc/comparison-table) --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-20" id="komparasi-lengkap">
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-8">
        <div class="max-w-2xl">
            <h2 class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900">
                {{ __('pricing.compare_title') }}
            </h2>
            <p class="text-sm text-slate-600 mt-2 font-normal leading-relaxed">
                {{ __('pricing.compare_subtitle') }}
            </p>
        </div>

        {{-- Differences-Only Switch Control --}}
        <div class="flex items-center gap-4">
            <label class="arc-plan-toggle" title="{{ __('pricing.diff_toggle_title') }}">
                <span>{{ __('pricing.diff_toggle_label') }}</span>
                <input type="checkbox" role="switch" id="planDiffToggle" aria-label="{{ __('pricing.diff_toggle_title') }}" />
                <span class="arc-plan-switch" aria-hidden="true">
                    <span class="arc-plan-thumb"></span>
                </span>
            </label>
        </div>
    </div>

    {{-- Mobile Swipe Hint Banner --}}
    <div class="flex items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400 font-mono-clean px-4 py-2.5 rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-900/50 mb-3 md:hidden">
        <div class="flex items-center gap-1.5 min-w-0">
            <svg class="w-4 h-4 text-teal-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 15L12 18.75 15.75 15m-7.5-6L12 5.25 15.75 9"/></svg>
            <span>{{ __('pricing.matrix_19_mobile') }}</span>
        </div>
        <span class="text-teal-700 dark:text-teal-400 font-medium whitespace-nowrap shrink-0">{{ __('about.compare_mobile_swipe') }} &rarr;</span>
    </div>

    {{-- Comparison Table Card (@uiarc/comparison-table) --}}
    <div class="arc-plan-table-card">
        <div class="arc-plan-table-scroller">
            <div class="arc-plan-table" role="table" aria-label="{{ __('pricing.table_aria') }}">
                {{-- Sticky Header Row: Plan Summary Cards as Column Headers --}}
                <div class="arc-plan-head" role="rowgroup">
                    <div class="arc-plan-head-row" role="row">
                        <div class="arc-plan-head-feature" role="columnheader">
                            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('pricing.col_features') }}</span>
                        </div>

                        {{-- Column 0: Free --}}
                        <div class="arc-plan-head-cell" role="columnheader" data-col="free">
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-1.5">
                                    <h3 class="text-lg font-medium text-slate-900">Free</h3>
                                    <span class="arc-badge arc-badge-neutral whitespace-nowrap">{{ __('pricing.free_badge') }}</span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1 font-normal">{{ __('pricing.free_tagline') }}</p>
                                <div class="mt-4">
                                    <div class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900 tabular-nums">{{ $priceFree }}</div>
                                    <div class="text-xs text-slate-500 mt-1 font-normal">{{ __('pricing.free_head_sub') }}</div>
                                </div>
                            </div>
                            <div class="mt-5">
                                <a href="{{ route('download.free') }}" class="arc-btn-secondary !text-xs w-full text-center whitespace-nowrap">
                                    {{ __('pricing.btn_download_free') }}
                                </a>
                            </div>
                        </div>

                        {{-- Column 1: Personal --}}
                        <div class="arc-plan-head-cell" role="columnheader" data-col="personal">
                            <div>
                                <h3 class="text-lg font-medium text-slate-900">Personal</h3>
                                <p class="text-xs text-slate-500 mt-1 font-normal">{{ __('pricing.personal_head_desc') }}</p>
                                <div class="mt-4">
                                    <div class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900 tabular-nums">{{ $pricePersonal }}</div>
                                    <div class="text-xs text-slate-500 mt-1 font-normal">{{ __('pricing.personal_head_sub') }}</div>
                                </div>
                            </div>
                            <div class="mt-5">
                                <a href="{{ lroute('checkout.show', ['plan' => 'personal']) }}" class="arc-btn-secondary !text-xs w-full text-center whitespace-nowrap">
                                    {{ __('pricing.btn_choose_personal') }}
                                </a>
                            </div>
                        </div>

                        {{-- Column 2: Business --}}
                        <div class="arc-plan-head-cell" role="columnheader" data-col="business">
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-1.5">
                                    <h3 class="text-lg font-medium text-slate-900">Business</h3>
                                    <span class="arc-badge arc-badge-accent whitespace-nowrap">{{ __('pricing.most_popular') }}</span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1 font-normal">{{ __('pricing.business_head_desc') }}</p>
                                <div class="mt-4">
                                    <div class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900 tabular-nums">{{ $priceBusiness }}</div>
                                    <div class="text-xs text-slate-500 mt-1 font-normal">{{ __('pricing.business_head_sub') }}</div>
                                </div>
                            </div>
                            <div class="mt-5">
                                <a href="{{ lroute('checkout.show', ['plan' => 'business']) }}" class="arc-btn-primary !text-xs w-full text-center whitespace-nowrap">
                                    {{ __('pricing.btn_choose_business') }}
                                </a>
                            </div>
                        </div>

                        {{-- Column 3: Agency (Highlighted with [data-own]) --}}
                        <div class="arc-plan-head-cell" role="columnheader" data-col="agency" data-own="true">
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-1.5">
                                    <h3 class="text-lg font-medium text-teal-950">Agency</h3>
                                    <span class="arc-badge arc-badge-ok !text-[10px] !px-1.5 !py-0.5 whitespace-nowrap">{{ __('pricing.unlimited_lifetime_badge') }}</span>
                                </div>
                                <p class="text-xs text-teal-800/80 mt-1 font-normal">{{ __('pricing.agency_head_desc') }}</p>
                                <div class="mt-4">
                                    <div class="text-2xl sm:text-3xl font-medium tracking-tight text-teal-950 tabular-nums">{{ $priceAgency }}</div>
                                    <div class="text-xs text-teal-700 mt-1 font-normal">{{ __('pricing.agency_head_sub') }}</div>
                                </div>
                            </div>
                            <div class="mt-5">
                                <a href="{{ lroute('checkout.show', ['plan' => 'agency']) }}" class="arc-btn-primary !text-xs w-full text-center whitespace-nowrap">
                                    {{ __('pricing.btn_choose_agency') }}
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Body Row Groups: 4 Organized Sections --}}
                <div role="rowgroup">
                    {{-- SECTION 1: Kapasitas & Lisensi --}}
                    <div class="arc-plan-section-group">
                        <div class="arc-plan-section-row" role="row">
                            <div class="arc-plan-section-title" role="rowheader">{{ __('pricing.sec1_title') }}</div>
                            <div class="arc-plan-section-band" data-col="free"></div>
                            <div class="arc-plan-section-band" data-col="personal"></div>
                            <div class="arc-plan-section-band" data-col="business"></div>
                            <div class="arc-plan-section-band" data-col="agency" data-own="true"></div>
                        </div>

                        {{-- Row 1: Kuota Domain --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('pricing.r1_title') }}</span>
                                <span class="arc-plan-hint">{{ __('pricing.r1_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text">{{ __('pricing.domain_1') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-val-text">{{ __('pricing.domain_1') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-val-text">{{ __('pricing.domain_5') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text text-teal-800 font-medium">{{ __('pricing.domain_unlimited') }}</span>
                            </div>
                        </div>

                        {{-- Row 2: Siklus Tagihan --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('pricing.r2_title') }}</span>
                                <span class="arc-plan-hint">{{ __('pricing.r2_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text">{{ __('pricing.cycle_forever') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-val-text">{{ __('pricing.cycle_yearly') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-val-text">{{ __('pricing.cycle_yearly') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text text-teal-800 font-medium">{{ __('pricing.cycle_lifetime') }}</span>
                            </div>
                        </div>

                        {{-- Row 3: Biaya Perpanjangan --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('pricing.r3_title') }}</span>
                                <span class="arc-plan-hint">{{ __('pricing.r3_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text">{{ __('pricing.renew_free', ['price' => $priceFree]) }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-val-text">{{ __('pricing.renew_per_yr', ['price' => $pricePersonal]) }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-val-text">{{ __('pricing.renew_per_yr', ['price' => $priceBusiness]) }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text text-teal-800 font-medium">{{ __('pricing.renew_once', ['price' => $priceFree]) }}</span>
                            </div>
                        </div>

                        {{-- Row 4: Status Terjemahan Jika Lisensi Habis --}}
                        <div class="arc-plan-row" role="row" data-differs="false">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('pricing.r4_title') }}</span>
                                <span class="arc-plan-hint">{{ __('pricing.r4_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text">{{ __('pricing.active_forever') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-val-text">{{ __('pricing.active_forever') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-val-text">{{ __('pricing.active_forever') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text text-teal-800 font-medium">{{ __('pricing.active_forever') }}</span>
                            </div>
                        </div>

                        {{-- Row 5: Pindah Lisensi Antar-Domain --}}
                        <div class="arc-plan-row" role="row" data-differs="false">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('pricing.r5_title') }}</span>
                                <span class="arc-plan-hint">{{ __('pricing.r5_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text text-xs text-slate-500 font-normal">{{ __('pricing.manual_free') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- SECTION 2: Fitur Penerjemahan & WordPress --}}
                    <div class="arc-plan-section-group">
                        <div class="arc-plan-section-row" role="row">
                            <div class="arc-plan-section-title" role="rowheader">{{ __('pricing.sec2_title') }}</div>
                            <div class="arc-plan-section-band" data-col="free"></div>
                            <div class="arc-plan-section-band" data-col="personal"></div>
                            <div class="arc-plan-section-band" data-col="business"></div>
                            <div class="arc-plan-section-band" data-col="agency" data-own="true"></div>
                        </div>

                        {{-- Row 6: Bahasa Target --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('pricing.r6_title') }}</span>
                                <span class="arc-plan-hint">{{ __('pricing.r6_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text font-medium text-slate-700">{{ __('pricing.one_target_lang') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-val-text">{{ __('pricing.unlimited') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-val-text">{{ __('pricing.unlimited') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text text-teal-800 font-medium">{{ __('pricing.unlimited') }}</span>
                            </div>
                        </div>

                        {{-- Row 7: Post, Page, CPT & Slug URL --}}
                        <div class="arc-plan-row" role="row" data-differs="false">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('pricing.r7_title') }}</span>
                                <span class="arc-plan-hint">{{ __('pricing.r7_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                        </div>

                        {{-- Row 8: WooCommerce HPOS --}}
                        <div class="arc-plan-row" role="row" data-differs="false">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('pricing.r8_title') }}</span>
                                <span class="arc-plan-hint">{{ __('pricing.r8_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                        </div>

                        {{-- Row 9: Elementor v3 & v4 --}}
                        <div class="arc-plan-row" role="row" data-differs="false">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('pricing.r9_title') }}</span>
                                <span class="arc-plan-hint">{{ __('pricing.r9_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                        </div>

                        {{-- Row 10: SEO Multibahasa --}}
                        <div class="arc-plan-row" role="row" data-differs="false">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('pricing.r10_title') }}</span>
                                <span class="arc-plan-hint">{{ __('pricing.r10_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                        </div>

                        {{-- Row 11: Editor Gettext --}}
                        <div class="arc-plan-row" role="row" data-differs="false">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('pricing.r11_title') }}</span>
                                <span class="arc-plan-hint">{{ __('pricing.r11_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- SECTION 3: Penyedia AI (BYOK) & Kedaulatan Data --}}
                    <div class="arc-plan-section-group">
                        <div class="arc-plan-section-row" role="row">
                            <div class="arc-plan-section-title" role="rowheader">{{ __('pricing.sec3_title') }}</div>
                            <div class="arc-plan-section-band" data-col="free"></div>
                            <div class="arc-plan-section-band" data-col="personal"></div>
                            <div class="arc-plan-section-band" data-col="business"></div>
                            <div class="arc-plan-section-band" data-col="agency" data-own="true"></div>
                        </div>

                        {{-- Row 12: Dukungan AI --}}
                        <div class="arc-plan-row" role="row" data-differs="false">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('pricing.r12_title') }}</span>
                                <span class="arc-plan-hint">{{ __('pricing.r12_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                        </div>

                        {{-- Row 13: LibreTranslate Self-Hosted --}}
                        <div class="arc-plan-row" role="row" data-differs="false">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('pricing.r13_title') }}</span>
                                <span class="arc-plan-hint">{{ __('pricing.r13_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                        </div>

                        {{-- Row 14: Brand Voice & Glosarium --}}
                        <div class="arc-plan-row" role="row" data-differs="false">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('pricing.r14_title') }}</span>
                                <span class="arc-plan-hint">{{ __('pricing.r14_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                        </div>

                        {{-- Row 15: Kedaulatan Data Lokal --}}
                        <div class="arc-plan-row" role="row" data-differs="false">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('pricing.r15_title') }}</span>
                                <span class="arc-plan-hint">{{ __('pricing.r15_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- SECTION 4: Fitur Agensi & Dukungan Teknis --}}
                    <div class="arc-plan-section-group">
                        <div class="arc-plan-section-row" role="row">
                            <div class="arc-plan-section-title" role="rowheader">{{ __('pricing.sec4_title') }}</div>
                            <div class="arc-plan-section-band" data-col="free"></div>
                            <div class="arc-plan-section-band" data-col="personal"></div>
                            <div class="arc-plan-section-band" data-col="business"></div>
                            <div class="arc-plan-section-band" data-col="agency" data-own="true"></div>
                        </div>

                        {{-- Row 16: Agency White-Label --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('pricing.r16_title') }}</span>
                                <span class="arc-plan-hint">{{ __('pricing.r16_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-cross" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12" /></svg>
                                    <span class="sr-only">{{ __('pricing.not_included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-cross" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12" /></svg>
                                    <span class="sr-only">{{ __('pricing.not_included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-cross" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12" /></svg>
                                    <span class="sr-only">{{ __('pricing.not_included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text text-teal-800 font-medium">{{ __('pricing.full_active') }}</span>
                            </div>
                        </div>

                        {{-- Row 17: Kustomisasi Logo & Author --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('pricing.r17_title') }}</span>
                                <span class="arc-plan-hint">{{ __('pricing.r17_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-cross" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12" /></svg>
                                    <span class="sr-only">{{ __('pricing.not_included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-cross" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12" /></svg>
                                    <span class="sr-only">{{ __('pricing.not_included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-cross" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12" /></svg>
                                    <span class="sr-only">{{ __('pricing.not_included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text text-teal-800 font-medium">{{ __('pricing.full_active') }}</span>
                            </div>
                        </div>

                        {{-- Row 18: Auto Update 1-Klik --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('pricing.r18_title') }}</span>
                                <span class="arc-plan-hint">{{ __('pricing.r18_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text text-xs text-slate-400 font-normal">Manual (.zip)</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">{{ __('pricing.included') }}</span>
                                </span>
                            </div>
                        </div>

                        {{-- Row 19: Prioritas Bantuan --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>{{ __('pricing.r19_title') }}</span>
                                <span class="arc-plan-hint">{{ __('pricing.r19_hint') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text text-xs text-slate-500 font-normal">{{ __('pricing.supp_wporg') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-val-text">{{ __('pricing.supp_standard') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-val-text font-medium text-slate-800">{{ __('pricing.supp_fast') }}</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text font-medium text-teal-800">{{ __('pricing.supp_vip') }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Table Foot Row: Legend & Repeat CTAs --}}
                <div role="rowgroup">
                    <div class="arc-plan-foot-row" role="row">
                        <div class="arc-plan-legend" role="cell">
                            <span>
                                <svg class="arc-plan-check" style="width: 16px; height: 16px;" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                {{ __('pricing.included') }}
                            </span>
                            <span>
                                <svg class="arc-plan-cross" style="width: 14px; height: 14px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12" /></svg>
                                {{ __('pricing.not_included') }}
                            </span>
                        </div>

                        <div class="arc-plan-foot-cell" role="cell" data-col="free">
                            <a href="{{ route('download.free') }}" class="arc-btn-secondary !text-xs w-full text-center whitespace-nowrap">
                                {{ __('pricing.btn_download_free') }}
                            </a>
                        </div>

                        <div class="arc-plan-foot-cell" role="cell" data-col="personal">
                            <a href="{{ lroute('checkout.show', ['plan' => 'personal']) }}" class="arc-btn-secondary !text-xs w-full text-center whitespace-nowrap">
                                {{ __('pricing.btn_choose_personal') }}
                            </a>
                        </div>

                        <div class="arc-plan-foot-cell" role="cell" data-col="business">
                            <a href="{{ lroute('checkout.show', ['plan' => 'business']) }}" class="arc-btn-primary !text-xs w-full text-center whitespace-nowrap">
                                {{ __('pricing.btn_choose_business') }}
                            </a>
                        </div>

                        <div class="arc-plan-foot-cell" role="cell" data-col="agency" data-own="true">
                            <a href="{{ lroute('checkout.show', ['plan' => 'agency']) }}" class="arc-btn-primary !text-xs w-full text-center whitespace-nowrap">
                                {{ __('pricing.btn_choose_agency') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <p id="planDiffLive" class="sr-only" aria-live="polite">{{ __('pricing.diff_live_all') }}</p>
    </div>
</section>

{{-- Payment Methods Bento --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-16">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="arc-bento-card p-6 sm:p-7 space-y-2.5">
            <h3 class="text-base font-medium text-slate-900">{{ __('pricing.pay_midtrans_title') }}</h3>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                {{ __('pricing.pay_midtrans_desc') }}
            </p>
        </div>

        <div class="arc-bento-card p-6 sm:p-7 space-y-2.5">
            <h3 class="text-base font-medium text-slate-900">{{ __('pricing.pay_manual_title') }}</h3>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                {{ __('pricing.pay_manual_desc') }}
            </p>
        </div>
    </div>
</section>

{{-- Arc UI FAQ Section (@uiarc/faq-section) --}}
<section class="arc-faq py-16 lg:py-20 border-t border-[var(--border)]" data-arc-faq data-variant="search" aria-labelledby="faq-title">
    <div class="arc-faq-stack">
        <div class="arc-faq-intro">
            <h2 id="faq-title" class="arc-faq-title">{{ __('pricing.faq_title') }}</h2>
            <p class="arc-faq-description">{{ __('pricing.faq_subtitle') }}</p>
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
                    placeholder="{{ __('pricing.faq_search_placeholder') }}"
                    aria-label="{{ __('pricing.faq_search_aria') }}"
                >
            </div>
            <p class="arc-faq-result-count" aria-live="polite">{{ __('pricing.faq_initial_count') }}</p>
        </div>

        {{-- FAQ Items List --}}
        <ul class="arc-faq-list" role="list">
            <li class="arc-faq-item" data-open data-category="{{ __('pricing.faq_cat_license') }}">
                <h3 class="arc-faq-heading">
                    <button type="button" class="arc-faq-trigger" aria-expanded="true">
                        <span class="arc-faq-question">{{ __('pricing.faq1_q') }}</span>
                        <svg class="arc-faq-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                </h3>
                <div class="arc-faq-panel">
                    <div class="arc-faq-panel-inner">
                        <p class="arc-faq-answer">
                            {{ __('pricing.faq1_a') }}
                        </p>
                    </div>
                </div>
            </li>

            <li class="arc-faq-item" data-category="{{ __('pricing.faq_cat_license') }}">
                <h3 class="arc-faq-heading">
                    <button type="button" class="arc-faq-trigger" aria-expanded="false">
                        <span class="arc-faq-question">{{ __('pricing.faq2_q') }}</span>
                        <svg class="arc-faq-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                </h3>
                <div class="arc-faq-panel">
                    <div class="arc-faq-panel-inner">
                        <p class="arc-faq-answer">
                            {{ __('pricing.faq2_a') }}
                        </p>
                    </div>
                </div>
            </li>

            <li class="arc-faq-item" data-category="{{ __('pricing.faq_cat_license') }}">
                <h3 class="arc-faq-heading">
                    <button type="button" class="arc-faq-trigger" aria-expanded="false">
                        <span class="arc-faq-question">{{ __('pricing.faq3_q') }}</span>
                        <svg class="arc-faq-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                </h3>
                <div class="arc-faq-panel">
                    <div class="arc-faq-panel-inner">
                        <p class="arc-faq-answer">
                            {{ __('pricing.faq3_a') }}
                        </p>
                    </div>
                </div>
            </li>

            <li class="arc-faq-item" data-category="{{ __('pricing.faq_cat_license') }}">
                <h3 class="arc-faq-heading">
                    <button type="button" class="arc-faq-trigger" aria-expanded="false">
                        <span class="arc-faq-question">{{ __('pricing.faq4_q') }}</span>
                        <svg class="arc-faq-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                </h3>
                <div class="arc-faq-panel">
                    <div class="arc-faq-panel-inner">
                        <p class="arc-faq-answer">
                            {{ __('pricing.faq4_a') }}
                        </p>
                    </div>
                </div>
            </li>

            <li class="arc-faq-item" data-category="{{ __('pricing.faq_cat_tech') }}">
                <h3 class="arc-faq-heading">
                    <button type="button" class="arc-faq-trigger" aria-expanded="false">
                        <span class="arc-faq-question">{{ __('pricing.faq5_q') }}</span>
                        <svg class="arc-faq-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                </h3>
                <div class="arc-faq-panel">
                    <div class="arc-faq-panel-inner">
                        <p class="arc-faq-answer">
                            {{ __('pricing.faq5_a') }}
                        </p>
                    </div>
                </div>
            </li>

            <li class="arc-faq-item" data-category="{{ __('pricing.faq_cat_general') }}">
                <h3 class="arc-faq-heading">
                    <button type="button" class="arc-faq-trigger" aria-expanded="false">
                        <span class="arc-faq-question">{{ __('pricing.faq6_q') }}</span>
                        <svg class="arc-faq-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                </h3>
                <div class="arc-faq-panel">
                    <div class="arc-faq-panel-inner">
                        <p class="arc-faq-answer">
                            {{ __('pricing.faq6_a') }}
                        </p>
                    </div>
                </div>
            </li>
        </ul>

        {{-- Empty Search Results State --}}
        <div class="arc-faq-empty" style="display: none;">
            <p>{{ __('pricing.faq_empty') }}</p>
            <button type="button" class="arc-faq-clear">{{ __('pricing.faq_clear') }}</button>
        </div>

        {{-- Contact Reassurance Card (@uiarc/faq-section) --}}
        <a href="{{ lroute('contact') }}" class="arc-faq-contact">
            <span class="arc-faq-contact-text">
                <span>{{ __('pricing.faq_contact_q') }}</span>
                <span>{{ __('pricing.faq_contact_desc') }}</span>
            </span>
            <svg class="arc-faq-contact-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="5" y1="12" x2="19" y2="12"></line>
                <polyline points="12 5 19 12 12 19"></polyline>
            </svg>
        </a>
    </div>
</section>

{{-- Interactive Savings Calculator Script --}}
@php
    $pricingCalcDataset = [
        50000 => [
            'saas' => __('pricing.calc_50k_saas'),
            'byok' => __('pricing.calc_50k_byok'),
            'byokNote' => __('pricing.calc_50k_note'),
            'savings' => __('pricing.calc_50k_savings'),
            'detail' => __('pricing.calc_50k_detail'),
        ],
        200000 => [
            'saas' => __('pricing.calc_200k_saas'),
            'byok' => __('pricing.calc_200k_byok'),
            'byokNote' => __('pricing.calc_200k_note'),
            'savings' => __('pricing.calc_200k_savings'),
            'detail' => __('pricing.calc_200k_detail'),
        ],
        1000000 => [
            'saas' => __('pricing.calc_1m_saas'),
            'byok' => __('pricing.calc_1m_byok'),
            'byokNote' => __('pricing.calc_1m_note'),
            'savings' => __('pricing.calc_1m_savings'),
            'detail' => __('pricing.calc_1m_detail'),
        ],
    ];
@endphp
<script>
(function () {
    const calcData = @json($pricingCalcDataset);

    const calcButtons = document.querySelectorAll('[data-calc-words]');
    const saasPrice = document.getElementById('calc-saas-price');
    const byokPrice = document.getElementById('calc-byok-price');
    const byokNote = document.getElementById('calc-byok-note');
    const savingsPrice = document.getElementById('calc-savings-price');
    const savingsDetail = document.getElementById('calc-savings-detail');

    calcButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const words = btn.getAttribute('data-calc-words');
            const d = calcData[words];
            if (!d) return;

            if (saasPrice) saasPrice.textContent = d.saas;
            if (byokPrice) byokPrice.textContent = d.byok;
            if (byokNote) byokNote.textContent = d.byokNote;
            if (savingsPrice) savingsPrice.textContent = d.savings;
            if (savingsDetail) savingsDetail.textContent = d.detail;

            calcButtons.forEach(b => {
                const active = b === btn;
                b.setAttribute('aria-pressed', active ? 'true' : 'false');
                b.className = active
                    ? 'px-3 py-1.5 rounded-md text-xs font-medium bg-teal-800 text-white shadow-2xs'
                    : 'px-3 py-1.5 rounded-md text-xs font-normal text-slate-600 hover:text-slate-900 bg-slate-100';
            });
        });
    });
})();
</script>
@endsection

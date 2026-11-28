@extends('layouts.app')

@section('title', __('features.page_title'))

@section('content')
{{-- Editorial Hero Section (@uiarc/hero-simple) --}}
<section class="relative overflow-hidden pt-12 pb-14 lg:pt-16 lg:pb-16 border-b border-slate-200/80 dark:border-slate-800/80">
    <div class="arc-hero-mesh" aria-hidden="true"></div>
    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6">
        <div class="max-w-3xl space-y-4">
            <h1 class="text-3xl sm:text-4xl lg:text-[44px] font-medium tracking-tight text-slate-900 dark:text-white leading-[1.15]">
                {{ __('features.hero_title') }}
            </h1>
            <p class="text-base text-slate-600 dark:text-slate-400 leading-relaxed font-normal">
                {{ __('features.hero_subtitle') }}
            </p>
        </div>

        {{-- 4-Fact Tabular Strip --}}
        <div class="mt-10 pt-8 border-t border-slate-200/80 dark:border-slate-800/80 grid grid-cols-2 md:grid-cols-4 gap-6 lg:gap-8">
            <div class="space-y-1">
                <div class="font-mono text-2xl font-medium tracking-tight text-slate-900 dark:text-white tabular-nums">{{ __('features.fact1_val') }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-400 font-normal">{{ __('features.fact1_desc') }}</div>
            </div>
            <div class="space-y-1">
                <div class="font-mono text-2xl font-medium tracking-tight text-slate-900 dark:text-white tabular-nums">{{ __('features.fact2_val') }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-400 font-normal">{{ __('features.fact2_desc') }}</div>
            </div>
            <div class="space-y-1">
                <div class="font-mono text-2xl font-medium tracking-tight text-slate-900 dark:text-white tabular-nums">{{ __('features.fact3_val') }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-400 font-normal">{{ __('features.fact3_desc') }}</div>
            </div>
            <div class="space-y-1">
                <div class="font-mono text-2xl font-medium tracking-tight text-slate-900 dark:text-white tabular-nums">{{ __('features.fact4_val') }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-400 font-normal">{{ __('features.fact4_desc') }}</div>
            </div>
        </div>
    </div>
</section>

{{-- Simple 3-Step Direct Translation Flow --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-10 lg:py-12">
    <div class="max-w-2xl mb-6 space-y-2">
        <h2 class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900 dark:text-white">
            {{ __('features.topo_title') }}
        </h2>
        <p class="text-sm text-slate-600 dark:text-slate-400 font-normal leading-relaxed">
            {{ __('features.topo_subtitle') }}
        </p>
    </div>

    <div class="arc-card p-6 sm:p-7 bg-white dark:bg-[#121620] border-slate-200/90 dark:border-slate-800 shadow-2xs space-y-5">
        {{-- Section Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-4">
            <div>
                <h3 class="text-base font-medium text-slate-900 dark:text-white">{{ __('features.pipe_title') }}</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5">{{ __('features.pipe_subtitle') }}</p>
            </div>
            <span class="arc-badge arc-badge-ok w-fit">{{ __('features.pipe_badge') }}</span>
        </div>

        {{-- 3-Step Plain-Language Cards --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-stretch">
            {{-- Step 1 --}}
            <div class="p-5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-[#151924] space-y-3 flex flex-col justify-between">
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('features.node1_label') }}</span>
                        <span class="arc-badge arc-badge-neutral !text-[11px]">{{ __('features.node1_badge') }}</span>
                    </div>
                    <div class="text-base font-medium text-slate-900 dark:text-white">{{ __('features.node1_title') }}</div>
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed font-normal">
                        {{ __('features.node1_desc') }}
                    </p>
                </div>
                <div class="pt-3 border-t border-slate-200/60 dark:border-slate-800 text-xs text-slate-500 dark:text-slate-400">
                    {{ __('features.node1_foot') }}
                </div>
            </div>

            {{-- Step 2 --}}
            <div class="p-5 rounded-xl border border-teal-200/90 dark:border-teal-800/70 bg-teal-50/30 dark:bg-teal-950/20 space-y-3 flex flex-col justify-between">
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-teal-800 dark:text-teal-300">{{ __('features.pipe2_label') }}</span>
                        <span class="arc-badge arc-badge-ok !text-[11px]">{{ __('features.pipe2_badge') }}</span>
                    </div>
                    <div class="text-base font-medium text-slate-900 dark:text-white">{{ __('features.pipe2_title') }}</div>
                    <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed font-normal">
                        {{ __('features.pipe2_desc') }}
                    </p>
                </div>
                <div class="pt-3 border-t border-teal-200/60 dark:border-teal-800/60 text-xs text-teal-800 dark:text-teal-300">
                    {{ __('features.pipe2_foot') }}
                </div>
            </div>

            {{-- Step 3 --}}
            <div class="p-5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-[#151924] space-y-3 flex flex-col justify-between">
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('features.node3_label') }}</span>
                        <span class="arc-badge arc-badge-ok !text-[11px]">{{ __('features.node3_badge') }}</span>
                    </div>
                    <div class="text-base font-medium text-slate-900 dark:text-white">{{ __('features.node3_title') }}</div>
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed font-normal">
                        {{ __('features.node3_desc') }}
                    </p>
                </div>
                <div class="pt-3 border-t border-slate-200/60 dark:border-slate-800 text-xs text-slate-500 dark:text-slate-400">
                    {{ __('features.node3_foot') }}
                </div>
            </div>
        </div>

        {{-- Guarantee Callout Box --}}
        <div class="p-4 rounded-xl bg-slate-50 dark:bg-[#151924] border border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-600 dark:text-slate-300">
            <div class="flex items-start sm:items-center gap-2.5">
                <svg class="w-4 h-4 text-teal-700 dark:text-teal-400 shrink-0 mt-0.5 sm:mt-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                </svg>
                <span>{{ __('features.topo_guarantee') }}</span>
            </div>
            <a href="{{ lroute('docs') }}" class="text-teal-800 dark:text-teal-400 hover:text-teal-900 dark:hover:text-teal-300 font-medium underline underline-offset-2 shrink-0">{{ __('features.topo_docs_link') }} &rarr;</a>
        </div>
    </div>
</section>

{{-- 6 Clean Benefit Modules --}}
@php
    $featureModules = [
        [
            'tag' => __('features.mod1_tag'),
            'title' => __('features.mod1_title'),
            'desc' => __('features.mod1_desc'),
            'points' => [__('features.mod1_pt1'), __('features.mod1_pt2'), __('features.mod1_pt3')],
        ],
        [
            'tag' => __('features.mod2_tag'),
            'title' => __('features.mod2_title'),
            'desc' => __('features.mod2_desc'),
            'points' => [__('features.mod2_pt1'), __('features.mod2_pt2'), __('features.mod2_pt3')],
        ],
        [
            'tag' => __('features.mod3_tag'),
            'title' => __('features.mod3_title'),
            'desc' => __('features.mod3_desc'),
            'points' => [__('features.mod3_pt1'), __('features.mod3_pt2'), __('features.mod3_pt3')],
        ],
        [
            'tag' => __('features.mod4_tag'),
            'title' => __('features.mod4_title'),
            'desc' => __('features.mod4_desc'),
            'points' => [__('features.mod4_pt1'), __('features.mod4_pt2'), __('features.mod4_pt3')],
        ],
        [
            'tag' => __('features.mod5_tag'),
            'title' => __('features.mod5_title'),
            'desc' => __('features.mod5_desc'),
            'points' => [__('features.mod5_pt1'), __('features.mod5_pt2'), __('features.mod5_pt3')],
        ],
        [
            'tag' => __('features.mod6_tag'),
            'title' => __('features.mod6_title'),
            'desc' => __('features.mod6_desc'),
            'points' => [__('features.mod6_pt1'), __('features.mod6_pt2'), __('features.mod6_pt3')],
        ],
    ];
@endphp
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-20">
    <div class="max-w-2xl mb-10 space-y-2">
        <h2 class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900 dark:text-white">
            {{ __('features.modules_title') }}
        </h2>
        <p class="text-sm text-slate-600 dark:text-slate-400 font-normal leading-relaxed">
            {{ __('features.modules_subtitle') }}
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 lg:gap-8">
        @foreach($featureModules as $module)
            <article class="arc-card p-6 sm:p-7 bg-white dark:bg-[#121620] border-slate-200/90 dark:border-slate-800 shadow-2xs flex flex-col justify-between gap-5">
                <div class="space-y-2.5">
                    <span class="text-xs font-medium text-teal-800 dark:text-teal-400">{{ $module['tag'] }}</span>
                    <h3 class="text-lg font-medium text-slate-900 dark:text-white leading-snug">
                        {{ $module['title'] }}
                    </h3>
                    <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed font-normal">
                        {{ $module['desc'] }}
                    </p>
                </div>

                <ul class="pt-4 border-t border-slate-100 dark:border-slate-800/80 space-y-2.5">
                    @foreach($module['points'] as $point)
                        <li class="flex items-start gap-2.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 leading-relaxed">
                            <svg class="w-4 h-4 text-teal-700 dark:text-teal-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                            </svg>
                            <span>{{ $point }}</span>
                        </li>
                    @endforeach
                </ul>
            </article>
        @endforeach
    </div>
</section>

{{-- AI Provider Comparison Matrix (@uiarc/table) --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-20">
    <div class="arc-card p-6 sm:p-8 bg-white dark:bg-[#121620] border-slate-200/90 dark:border-slate-800 shadow-2xs space-y-6">
        <div class="max-w-2xl space-y-2">
            <h2 class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900 dark:text-white">
                {{ __('features.matrix_title') }}
            </h2>
            <p class="text-sm text-slate-600 dark:text-slate-400 font-normal leading-relaxed">
                {{ __('features.matrix_subtitle') }}
            </p>
        </div>

        <div class="flex items-center justify-end text-xs text-slate-500 dark:text-slate-400 sm:hidden">
            <span>{{ __('about.compare_mobile_swipe') }} &rarr;</span>
        </div>
        <div class="overflow-x-auto -mx-6 sm:mx-0">
            <table class="arc-table min-w-[740px]">
                <thead>
                    <tr>
                        <th class="text-left font-medium text-slate-900 dark:text-white">{{ __('features.col_provider') }}</th>
                        <th class="text-left font-medium text-slate-900 dark:text-white">{{ __('features.col_models') }}</th>
                        <th class="text-left font-medium text-slate-900 dark:text-white">{{ __('features.col_free_tier') }}</th>
                        <th class="text-left font-medium text-slate-900 dark:text-white">{{ __('features.col_token_cost') }}</th>
                        <th class="text-left font-medium text-slate-900 dark:text-white">{{ __('features.col_best_for') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="font-medium text-slate-900 dark:text-white whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-teal-600" aria-hidden="true"></span>
                                <span>Google Gemini</span>
                            </div>
                        </td>
                        <td class="text-xs text-slate-700 dark:text-slate-300">
                            {{ __('features.gemini_models') }}
                        </td>
                        <td class="text-xs text-slate-600 dark:text-slate-400">
                            {{ __('features.gemini_free') }}
                        </td>
                        <td class="font-mono text-xs text-teal-800 dark:text-teal-400 font-medium whitespace-nowrap">
                            {{ __('features.gemini_cost') }}
                        </td>
                        <td class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                            {{ __('features.gemini_use') }}
                        </td>
                    </tr>
                    <tr>
                        <td class="font-medium text-slate-900 dark:text-white whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-slate-400" aria-hidden="true"></span>
                                <span>DeepL API</span>
                            </div>
                        </td>
                        <td class="text-xs text-slate-700 dark:text-slate-300">
                            {{ __('features.deepl_models') }}
                        </td>
                        <td class="text-xs text-slate-600 dark:text-slate-400">
                            {{ __('features.deepl_free') }}
                        </td>
                        <td class="font-mono text-xs text-slate-700 dark:text-slate-300 whitespace-nowrap">
                            {{ __('features.deepl_cost') }}
                        </td>
                        <td class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                            {{ __('features.deepl_use') }}
                        </td>
                    </tr>
                    <tr>
                        <td class="font-medium text-slate-900 dark:text-white whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-slate-400" aria-hidden="true"></span>
                                <span>OpenAI / OpenRouter</span>
                            </div>
                        </td>
                        <td class="text-xs text-slate-700 dark:text-slate-300">
                            {{ __('features.openai_models') }}
                        </td>
                        <td class="text-xs text-slate-600 dark:text-slate-400">
                            {{ __('features.openai_free') }}
                        </td>
                        <td class="font-mono text-xs text-slate-700 dark:text-slate-300 whitespace-nowrap">
                            {{ __('features.openai_cost') }}
                        </td>
                        <td class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                            {{ __('features.openai_use') }}
                        </td>
                    </tr>
                    <tr>
                        <td class="font-medium text-slate-900 dark:text-white whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-emerald-600" aria-hidden="true"></span>
                                <span>LibreTranslate</span>
                            </div>
                        </td>
                        <td class="text-xs text-slate-700 dark:text-slate-300">
                            {{ __('features.libre_models') }}
                        </td>
                        <td class="text-xs text-emerald-800 dark:text-emerald-400 font-medium">
                            {{ __('features.libre_free') }}
                        </td>
                        <td class="font-mono text-xs text-emerald-800 dark:text-emerald-400 font-medium whitespace-nowrap">
                            {{ __('features.libre_cost') }}
                        </td>
                        <td class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                            {{ __('features.libre_use') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

{{-- Hosting Compatibility Section --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-20">
    <div class="max-w-2xl mb-8 space-y-2">
        <h2 class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900 dark:text-white">
            {{ __('features.req_title') }}
        </h2>
        <p class="text-sm text-slate-600 dark:text-slate-400 font-normal leading-relaxed">
            {{ __('features.req_subtitle') }}
        </p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="arc-card p-6 bg-white dark:bg-[#121620] border-slate-200/90 dark:border-slate-800 shadow-2xs space-y-2.5">
            <span class="text-xs text-teal-800 dark:text-teal-400 font-medium">{{ __('features.req1_tag') }}</span>
            <h3 class="text-base font-medium text-slate-900 dark:text-white">{{ __('features.req1_title') }}</h3>
            <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed font-normal">
                {{ __('features.req1_desc') }}
            </p>
        </div>

        <div class="arc-card p-6 bg-white dark:bg-[#121620] border-slate-200/90 dark:border-slate-800 shadow-2xs space-y-2.5">
            <span class="text-xs text-teal-800 dark:text-teal-400 font-medium">{{ __('features.req2_tag') }}</span>
            <h3 class="text-base font-medium text-slate-900 dark:text-white">{{ __('features.req2_title') }}</h3>
            <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed font-normal">
                {{ __('features.req2_desc') }}
            </p>
        </div>

        <div class="arc-card p-6 bg-white dark:bg-[#121620] border-slate-200/90 dark:border-slate-800 shadow-2xs space-y-2.5">
            <span class="text-xs text-teal-800 dark:text-teal-400 font-medium">{{ __('features.req3_tag') }}</span>
            <h3 class="text-base font-medium text-slate-900 dark:text-white">{{ __('features.req3_title') }}</h3>
            <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed font-normal">
                {{ __('features.req3_desc') }}
            </p>
        </div>

        <div class="arc-card p-6 bg-white dark:bg-[#121620] border-slate-200/90 dark:border-slate-800 shadow-2xs space-y-2.5">
            <span class="text-xs text-teal-800 dark:text-teal-400 font-medium">{{ __('features.req4_tag') }}</span>
            <h3 class="text-base font-medium text-slate-900 dark:text-white">{{ __('features.req4_title') }}</h3>
            <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed font-normal">
                {{ __('features.req4_desc') }}
            </p>
        </div>
    </div>
</section>

{{-- Next Step CTA (@uiarc/cta-section) --}}
<section class="arc-cta pb-20" data-variant="centered" aria-labelledby="features-cta-title">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="arc-cta-centered-wrap !py-0">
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
    </div>
</section>
@endsection

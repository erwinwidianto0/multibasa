@extends('layouts.app')

@section('title', __('about.page_title'))

@section('content')
{{-- Editorial Header --}}
<section class="relative overflow-hidden pt-12 pb-14 lg:pt-16 lg:pb-16 border-b border-slate-200/80 dark:border-slate-800/80">
    <div class="arc-hero-mesh" aria-hidden="true"></div>
    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6">
        <div class="max-w-3xl space-y-4">
            <h1 class="text-3xl sm:text-4xl lg:text-[42px] font-medium tracking-tight text-slate-900 dark:text-white leading-[1.18]">
                {{ __('about.hero_title') }}
            </h1>
            <p class="text-base text-slate-600 dark:text-slate-400 leading-relaxed font-normal">
                {{ __('about.hero_subtitle') }}
            </p>
        </div>

        {{-- Tabular Facts Strip --}}
        <div class="mt-10 grid grid-cols-2 md:grid-cols-4 gap-6 pt-8 border-t border-slate-200/80 dark:border-slate-800/80">
            <div class="space-y-1">
                <div class="text-xl sm:text-2xl font-mono font-medium text-slate-900 dark:text-white tracking-tight tabular-nums">{{ __('about.fact1_val') }}</div>
                <p class="text-xs text-slate-600 dark:text-slate-400 font-normal leading-relaxed">
                    {{ __('about.fact1_desc') }}
                </p>
            </div>
            <div class="space-y-1">
                <div class="text-xl sm:text-2xl font-mono font-medium text-slate-900 dark:text-white tracking-tight tabular-nums">{{ __('about.fact2_val') }}</div>
                <p class="text-xs text-slate-600 dark:text-slate-400 font-normal leading-relaxed">
                    {{ __('about.fact2_desc') }}
                </p>
            </div>
            <div class="space-y-1">
                <div class="text-xl sm:text-2xl font-mono font-medium text-slate-900 dark:text-white tracking-tight tabular-nums">{{ __('about.fact3_val') }}</div>
                <p class="text-xs text-slate-600 dark:text-slate-400 font-normal leading-relaxed">
                    {{ __('about.fact3_desc') }}
                </p>
            </div>
            <div class="space-y-1">
                <div class="text-xl sm:text-2xl font-mono font-medium text-slate-900 dark:text-white tracking-tight">{{ __('about.fact4_val') }}</div>
                <p class="text-xs text-slate-600 dark:text-slate-400 font-normal leading-relaxed">
                    {{ __('about.fact4_desc') }}
                </p>
            </div>
        </div>
    </div>
</section>

{{-- Why We Built MultiBasa --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-16 lg:py-20">
    <div class="max-w-2xl mb-10 space-y-2">
        <h2 class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900 dark:text-white">
            {{ __('about.story_title') }}
        </h2>
        <p class="text-sm text-slate-600 dark:text-slate-400 font-normal leading-relaxed">
            {{ __('about.story_subtitle') }}
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <article class="arc-card p-6 sm:p-7 bg-white dark:bg-[#121620] border-slate-200/90 dark:border-slate-800 shadow-2xs space-y-3">
            <span class="font-mono text-xs font-medium text-teal-800 dark:text-teal-400">01</span>
            <h3 class="text-base sm:text-lg font-medium text-slate-900 dark:text-white leading-snug">
                {{ __('about.story1_title') }}
            </h3>
            <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed font-normal">
                {{ __('about.story1_desc') }}
            </p>
        </article>

        <article class="arc-card p-6 sm:p-7 bg-white dark:bg-[#121620] border-slate-200/90 dark:border-slate-800 shadow-2xs space-y-3">
            <span class="font-mono text-xs font-medium text-teal-800 dark:text-teal-400">02</span>
            <h3 class="text-base sm:text-lg font-medium text-slate-900 dark:text-white leading-snug">
                {{ __('about.story2_title') }}
            </h3>
            <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed font-normal">
                {{ __('about.story2_desc') }}
            </p>
        </article>

        <article class="arc-card p-6 sm:p-7 bg-white dark:bg-[#121620] border-slate-200/90 dark:border-slate-800 shadow-2xs space-y-3">
            <span class="font-mono text-xs font-medium text-teal-800 dark:text-teal-400">03</span>
            <h3 class="text-base sm:text-lg font-medium text-slate-900 dark:text-white leading-snug">
                {{ __('about.story3_title') }}
            </h3>
            <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed font-normal">
                {{ __('about.story3_desc') }}
            </p>
        </article>
    </div>
</section>

{{-- 4 Core Guarantees Stepper --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-16 lg:pb-20">
    <div class="max-w-2xl mb-10 space-y-2">
        <h2 class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900 dark:text-white">
            {{ __('about.timeline_title') }}
        </h2>
        <p class="text-sm text-slate-600 dark:text-slate-400 font-normal leading-relaxed">
            {{ __('about.timeline_subtitle') }}
        </p>
    </div>

    <div class="arc-card p-6 sm:p-8 lg:p-10 bg-white dark:bg-[#121620] border-slate-200/90 dark:border-slate-800 shadow-2xs">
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
                                <span class="arc-stepper-sublabel">{{ __('about.step1_sub') }}</span>
                            </div>
                            <span class="arc-stepper-label">{{ __('about.step1_title') }}</span>
                            <span class="arc-stepper-description">
                                {{ __('about.step1_desc') }}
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
                                <span class="arc-stepper-sublabel">{{ __('about.step2_sub') }}</span>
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
                                <span class="arc-stepper-sublabel">{{ __('about.step3_sub') }}</span>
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
                                    <span class="font-mono text-xs font-medium">4</span>
                                </span>
                            </span>
                        </span>
                        <div class="arc-stepper-text">
                            <div class="flex items-center gap-2 mb-1.5">
                                <span class="arc-stepper-badge !bg-teal-600 !text-white !border-teal-700">{{ __('about.step4_badge') }}</span>
                                <span class="arc-stepper-sublabel">{{ __('about.step4_sub') }}</span>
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
                    <a href="{{ route('download.free') }}" class="arc-cta-link" data-variant="primary">
                        <span>{{ __('about.cta_docs_btn') }}</span>
                        <svg class="arc-cta-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                    </a>
                    <a href="{{ lroute('pricing') }}" class="arc-cta-link" data-variant="secondary">
                        <span>{{ __('about.cta_pricing_btn') }}</span>
                    </a>
                </div>
                <p class="arc-cta-note">
                    <span>{{ __('about.cta_note') }}</span>
                </p>
            </div>
        </div>
    </div>
</section>
@endsection

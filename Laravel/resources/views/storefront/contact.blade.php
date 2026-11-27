@extends('layouts.app')

@section('title', __('contact.page_title'))

@section('content')
{{-- Hero Header --}}
<section class="relative pt-12 pb-14 lg:pt-16 lg:pb-16 border-b border-slate-200/80 dark:border-slate-800/80">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="max-w-3xl space-y-3">
            <h1 class="text-3xl sm:text-4xl lg:text-[44px] font-medium tracking-tight text-slate-900 leading-[1.15]">
                {{ __('contact.hero_title') }}
            </h1>
            <p class="text-base text-slate-600 leading-relaxed font-normal">
                {{ __('contact.hero_subtitle') }}
            </p>
        </div>
    </div>
</section>

{{-- 4 Verified Contact Channels Bento --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-16">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 lg:gap-8">
        {{-- Channel 1: Customer Portal --}}
        <div class="arc-bento-card p-6 sm:p-7 flex flex-col justify-between space-y-4">
            <div class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-lg font-medium text-slate-900">{{ __('contact.ch_portal_title') }}</h2>
                    <span class="arc-badge arc-badge-ok">{{ __('contact.ch_portal_badge') }}</span>
                </div>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                    {{ __('contact.ch_portal_desc') }}
                </p>
            </div>
            <div class="pt-2">
                <a href="{{ lroute('dashboard') }}" class="arc-btn-primary !text-xs">
                    {{ __('contact.ch_portal_cta') }}
                </a>
            </div>
        </div>

        {{-- Channel 2: WhatsApp Agency & Manual Transfer --}}
        <div class="arc-bento-card p-6 sm:p-7 flex flex-col justify-between space-y-4">
            <div class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-lg font-medium text-slate-900">{{ __('contact.ch_wa_title') }}</h2>
                    <span class="arc-badge">{{ __('contact.ch_wa_badge') }}</span>
                </div>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                    {{ __('contact.ch_wa_desc') }}
                </p>
            </div>
            <div class="pt-2">
                <a href="https://wa.me/6281234567890?text={{ rawurlencode(__('contact.wa_prefill')) }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="arc-btn-secondary !text-xs">
                    {{ __('contact.ch_wa_cta') }}
                </a>
            </div>
        </div>

        {{-- Channel 3: Email Technical Support --}}
        <div class="arc-bento-card p-6 sm:p-7 flex flex-col justify-between space-y-4">
            <div class="space-y-2">
                <h2 class="text-lg font-medium text-slate-900">{{ __('contact.ch_email_title') }}</h2>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                    {{ __('contact.ch_email_desc') }}
                </p>
            </div>
            <div class="pt-2">
                <a href="mailto:support@multibasa.com" class="arc-btn-secondary !text-xs">
                    {{ __('contact.ch_email_cta') }}
                </a>
            </div>
        </div>

        {{-- Channel 4: GitHub Issues --}}
        <div class="arc-bento-card p-6 sm:p-7 flex flex-col justify-between space-y-4">
            <div class="space-y-2">
                <h2 class="text-lg font-medium text-slate-900">{{ __('contact.ch_github_title') }}</h2>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                    {{ __('contact.ch_github_desc') }}
                </p>
            </div>
            <div class="pt-2">
                <a href="https://github.com/multibasa/multibasa/issues"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="arc-btn-secondary !text-xs">
                    {{ __('contact.ch_github_cta') }}
                </a>
            </div>
        </div>
    </div>
</section>

{{-- SLA & Service Hours --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-16">
    <div class="arc-card p-6 sm:p-8 bg-white border-slate-200/90 shadow-2xs space-y-6">
        <div class="max-w-2xl">
            <h2 class="text-2xl font-medium tracking-tight text-slate-900">{{ __('contact.sla_title') }}</h2>
            <p class="text-xs sm:text-sm text-slate-600 mt-1 font-normal">
                {{ __('contact.sla_subtitle') }}
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="arc-bento-card p-5 space-y-2">
                <div class="text-xs font-medium text-slate-500">{{ __('contact.sla_hours_label') }}</div>
                <div class="text-base font-medium text-slate-900">{{ __('contact.sla_hours_value') }}</div>
                <p class="text-xs text-slate-600 font-normal">{{ __('contact.sla_hours_desc') }}</p>
            </div>
            <div class="arc-bento-card p-5 space-y-2">
                <div class="text-xs font-medium text-slate-500">{{ __('contact.sla_avg_label') }}</div>
                <div class="text-base font-medium text-slate-900">{{ __('contact.sla_avg_value') }}</div>
                <p class="text-xs text-slate-600 font-normal">{{ __('contact.sla_avg_desc') }}</p>
            </div>
            <div class="arc-bento-card p-5 space-y-2">
                <div class="text-xs font-medium text-slate-500">{{ __('contact.sla_max_label') }}</div>
                <div class="text-base font-medium text-slate-900">{{ __('contact.sla_max_value') }}</div>
                <p class="text-xs text-slate-600 font-normal">{{ __('contact.sla_max_desc') }}</p>
            </div>
        </div>
    </div>
</section>

{{-- FAQ Dukungan --}}
<section class="max-w-4xl mx-auto px-4 sm:px-6 pb-20">
    <div class="space-y-2 mb-8 text-center sm:text-left">
        <h2 class="text-2xl font-medium tracking-tight text-slate-900">{{ __('contact.faq_title') }}</h2>
        <p class="text-xs sm:text-sm text-slate-600 font-normal">{{ __('contact.faq_subtitle') }}</p>
    </div>

    <div class="space-y-3">
        <details class="arc-card p-5 arc-accordion group">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-slate-900 select-none">
                <span>{{ __('contact.faq_1_q') }}</span>
                <svg class="w-4 h-4 text-slate-400 arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-slate-600 font-normal leading-relaxed pt-3 border-t border-slate-100 mt-3">
                {{ __('contact.faq_1_a') }}
            </p>
        </details>

        <details class="arc-card p-5 arc-accordion group">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-slate-900 select-none">
                <span>{{ __('contact.faq_2_q') }}</span>
                <svg class="w-4 h-4 text-slate-400 arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-slate-600 font-normal leading-relaxed pt-3 border-t border-slate-100 mt-3">
                {{ __('contact.faq_2_a') }}
            </p>
        </details>

        <details class="arc-card p-5 arc-accordion group">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-slate-900 select-none">
                <span>{{ __('contact.faq_3_q') }}</span>
                <svg class="w-4 h-4 text-slate-400 arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-slate-600 font-normal leading-relaxed pt-3 border-t border-slate-100 mt-3">
                {{ __('contact.faq_3_a') }}
            </p>
        </details>
    </div>
</section>
@endsection

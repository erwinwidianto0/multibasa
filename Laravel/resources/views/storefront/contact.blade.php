@extends('layouts.app')

@section('title', __('contact.page_title'))

@section('content')
{{-- Hero Header --}}
<section class="relative pt-12 pb-12 lg:pt-16 lg:pb-14 border-b border-slate-200/80 dark:border-slate-800/80">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="max-w-3xl space-y-3">
            <h1 class="text-3xl sm:text-4xl lg:text-[44px] font-medium tracking-tight text-slate-900 dark:text-white leading-[1.15]">
                {{ __('contact.hero_title') }}
            </h1>
            <p class="text-base text-slate-600 dark:text-slate-300 leading-relaxed font-normal">
                {{ __('contact.hero_subtitle') }}
            </p>
        </div>
    </div>
</section>

{{-- Interactive Contact Form + Direct Verified Channels --}}
<section id="contact-form-section" class="max-w-7xl mx-auto px-4 sm:px-6 py-12 lg:py-16">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        {{-- Left Column (7 cols): Interactive Contact Form --}}
        <div class="lg:col-span-7 arc-bento-card p-6 sm:p-8 bg-white dark:bg-[#121620] space-y-6">
            <div class="space-y-1.5 border-b border-slate-100 dark:border-slate-800/80 pb-4">
                <h2 class="text-xl font-medium tracking-tight text-slate-900 dark:text-white">
                    {{ __('contact.form_heading') }}
                </h2>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 font-normal leading-relaxed">
                    {{ __('contact.form_sub') }}
                </p>
            </div>

            <form method="POST" action="{{ lroute('contact.submit') }}" class="space-y-4">
                @csrf
                {{-- Honeypot trap against automated spam bots --}}
                <div style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;" aria-hidden="true">
                    <label for="contact-website-trap">Website</label>
                    <input type="text" id="contact-website-trap" name="website" value="" tabindex="-1" autocomplete="off">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="contact_name" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('contact.form_name_label') }} <span class="text-rose-500">*</span>
                        </label>
                        <input id="contact_name" name="name" type="text" required maxlength="120"
                               value="{{ old('name', auth()->user()?->name ?? '') }}"
                               placeholder="{{ __('contact.form_name_ph') }}"
                               class="arc-input text-sm">
                        @error('name')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="contact_email" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('contact.form_email_label') }} <span class="text-rose-500">*</span>
                        </label>
                        <input id="contact_email" name="email" type="email" required maxlength="180"
                               value="{{ old('email', auth()->user()?->email ?? '') }}"
                               placeholder="{{ __('contact.form_email_ph') }}"
                               class="arc-input text-sm">
                        @error('email')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="contact_category" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('contact.form_category_label') }} <span class="text-rose-500">*</span>
                        </label>
                        <select id="contact_category" name="category" required class="arc-input text-sm">
                            @php
                                $selectedCategory = old('category', 'general');
                            @endphp
                            <option value="general" {{ $selectedCategory === 'general' ? 'selected' : '' }}>{{ __('contact.cat_general') }}</option>
                            <option value="support" {{ $selectedCategory === 'support' ? 'selected' : '' }}>{{ __('contact.cat_support') }}</option>
                            <option value="sales" {{ $selectedCategory === 'sales' ? 'selected' : '' }}>{{ __('contact.cat_sales') }}</option>
                            <option value="billing" {{ $selectedCategory === 'billing' ? 'selected' : '' }}>{{ __('contact.cat_billing') }}</option>
                            <option value="bug" {{ $selectedCategory === 'bug' ? 'selected' : '' }}>{{ __('contact.cat_bug') }}</option>
                        </select>
                        @error('category')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="contact_whatsapp" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('contact.form_wa_label') }}
                            <span class="font-normal text-slate-400 dark:text-slate-500">({{ __('contact.form_wa_optional') }})</span>
                        </label>
                        <input id="contact_whatsapp" name="whatsapp" type="text" maxlength="40"
                               value="{{ old('whatsapp', auth()->user()?->whatsapp ?? '') }}"
                               placeholder="{{ __('contact.form_wa_ph') }}"
                               class="arc-input text-sm">
                        @error('whatsapp')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="contact_subject" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                        {{ __('contact.form_subject_label') }} <span class="text-rose-500">*</span>
                    </label>
                    <input id="contact_subject" name="subject" type="text" required minlength="3" maxlength="200"
                           value="{{ old('subject') }}"
                           placeholder="{{ __('contact.form_subject_ph') }}"
                           class="arc-input text-sm">
                    @error('subject')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="contact_message" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                        {{ __('contact.form_message_label') }} <span class="text-rose-500">*</span>
                    </label>
                    <textarea id="contact_message" name="message" rows="5" required minlength="10" maxlength="4000"
                              placeholder="{{ __('contact.form_message_ph') }}"
                              class="arc-input text-sm leading-relaxed">{{ old('message') }}</textarea>
                    @error('message')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-2 border-t border-slate-100 dark:border-slate-800/80">
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 font-normal leading-relaxed max-w-sm">
                        {{ __('contact.form_privacy_note') }}
                    </p>
                    <button type="submit" class="arc-btn-primary !px-5 !py-2.5 !text-xs shrink-0 inline-flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                        </svg>
                        <span>{{ __('contact.form_submit_btn') }}</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Right Column (5 cols): 4 Verified Channels Stack --}}
        <div class="lg:col-span-5 space-y-4">
            {{-- Channel 1: Customer Portal --}}
            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('contact.ch_portal_title') }}</h2>
                    <span class="arc-badge arc-badge-ok">{{ __('contact.ch_portal_badge') }}</span>
                </div>
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed font-normal">
                    {{ __('contact.ch_portal_desc') }}
                </p>
                <div class="pt-1">
                    <a href="{{ lroute('dashboard') }}" class="arc-btn-primary !text-xs !py-2 !px-3.5">
                        {{ __('contact.ch_portal_cta') }}
                    </a>
                </div>
            </div>

            {{-- Channel 2: WhatsApp Agency & Manual Transfer --}}
            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('contact.ch_wa_title') }}</h2>
                    <span class="arc-badge">{{ __('contact.ch_wa_badge') }}</span>
                </div>
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed font-normal">
                    {{ __('contact.ch_wa_desc') }}
                </p>
                <div class="pt-1">
                    <a href="https://wa.me/6281234567890?text={{ rawurlencode(__('contact.wa_prefill')) }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="arc-btn-secondary !text-xs !py-2 !px-3.5">
                        {{ __('contact.ch_wa_cta') }}
                    </a>
                </div>
            </div>

            {{-- Channel 3: Email Technical Support --}}
            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-2.5">
                <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('contact.ch_email_title') }}</h2>
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed font-normal">
                    {{ __('contact.ch_email_desc') }}
                </p>
                <div class="pt-1">
                    <a href="mailto:support@multibasa.com" class="arc-btn-secondary !text-xs !py-2 !px-3.5">
                        {{ __('contact.ch_email_cta') }}
                    </a>
                </div>
            </div>

            {{-- Channel 4: GitHub Issues --}}
            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-2.5">
                <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('contact.ch_github_title') }}</h2>
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed font-normal">
                    {{ __('contact.ch_github_desc') }}
                </p>
                <div class="pt-1">
                    <a href="https://github.com/multibasa/multibasa/issues"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="arc-btn-secondary !text-xs !py-2 !px-3.5">
                        {{ __('contact.ch_github_cta') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- SLA & Service Hours --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-16">
    <div class="arc-card p-6 sm:p-8 bg-white dark:bg-[#121620] border-slate-200/90 dark:border-slate-800/80 shadow-2xs space-y-6">
        <div class="max-w-2xl">
            <h2 class="text-2xl font-medium tracking-tight text-slate-900 dark:text-white">{{ __('contact.sla_title') }}</h2>
            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 mt-1 font-normal">
                {{ __('contact.sla_subtitle') }}
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="arc-bento-card p-5 space-y-2 bg-slate-50/50 dark:bg-slate-900/40">
                <div class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('contact.sla_hours_label') }}</div>
                <div class="text-base font-medium text-slate-900 dark:text-white">{{ __('contact.sla_hours_value') }}</div>
                <p class="text-xs text-slate-600 dark:text-slate-400 font-normal">{{ __('contact.sla_hours_desc') }}</p>
            </div>
            <div class="arc-bento-card p-5 space-y-2 bg-slate-50/50 dark:bg-slate-900/40">
                <div class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('contact.sla_avg_label') }}</div>
                <div class="text-base font-medium text-slate-900 dark:text-white">{{ __('contact.sla_avg_value') }}</div>
                <p class="text-xs text-slate-600 dark:text-slate-400 font-normal">{{ __('contact.sla_avg_desc') }}</p>
            </div>
            <div class="arc-bento-card p-5 space-y-2 bg-slate-50/50 dark:bg-slate-900/40">
                <div class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('contact.sla_max_label') }}</div>
                <div class="text-base font-medium text-slate-900 dark:text-white">{{ __('contact.sla_max_value') }}</div>
                <p class="text-xs text-slate-600 dark:text-slate-400 font-normal">{{ __('contact.sla_max_desc') }}</p>
            </div>
        </div>
    </div>
</section>

{{-- FAQ Dukungan --}}
<section class="max-w-4xl mx-auto px-4 sm:px-6 pb-20">
    <div class="space-y-2 mb-8 text-center sm:text-left">
        <h2 class="text-2xl font-medium tracking-tight text-slate-900 dark:text-white">{{ __('contact.faq_title') }}</h2>
        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 font-normal">{{ __('contact.faq_subtitle') }}</p>
    </div>

    <div class="space-y-3">
        <details class="arc-card p-5 arc-accordion group bg-white dark:bg-[#121620]">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-slate-900 dark:text-white select-none">
                <span>{{ __('contact.faq_1_q') }}</span>
                <svg class="w-4 h-4 text-slate-400 arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 font-normal leading-relaxed pt-3 border-t border-slate-100 dark:border-slate-800/80 mt-3">
                {{ __('contact.faq_1_a') }}
            </p>
        </details>

        <details class="arc-card p-5 arc-accordion group bg-white dark:bg-[#121620]">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-slate-900 dark:text-white select-none">
                <span>{{ __('contact.faq_2_q') }}</span>
                <svg class="w-4 h-4 text-slate-400 arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 font-normal leading-relaxed pt-3 border-t border-slate-100 dark:border-slate-800/80 mt-3">
                {{ __('contact.faq_2_a') }}
            </p>
        </details>

        <details class="arc-card p-5 arc-accordion group bg-white dark:bg-[#121620]">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-slate-900 dark:text-white select-none">
                <span>{{ __('contact.faq_3_q') }}</span>
                <svg class="w-4 h-4 text-slate-400 arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 font-normal leading-relaxed pt-3 border-t border-slate-100 dark:border-slate-800/80 mt-3">
                {{ __('contact.faq_3_a') }}
            </p>
        </details>
    </div>
</section>
@endsection

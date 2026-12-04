@extends('layouts.app')

@section('title', __('contact.page_title'))
@section('meta_description', __('contact.meta_description'))
@section('footer_from', 'background')

@section('content')
<div data-storefront-stage-root>
{{-- Aurora Jade Hero Header --}}
<section class="hm-subpage-hero hm-aurora-stage">
    @include('storefront.partials.aurora-backdrop')
    <div class="hm-subpage-hero-inner">
        <div class="max-w-3xl space-y-3">
            <h1 class="hm-subpage-title hm-hero-enter">
                {{ __('contact.hero_title') }}
            </h1>
            <p class="hm-subpage-sub hm-hero-enter-d1">
                {{ __('contact.hero_subtitle') }}
            </p>
        </div>
    </div>
</section>

<div class="hm-sheet hm-sheet-standalone">
{{-- Band 2: Interactive Contact Form + Unified Support Channels --}}
<section id="contact-form-section" class="arc-band hm-first-band py-14 lg:py-20" data-hm-reveal>
    <div class="hm-container">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            {{-- Left Column (7 cols): Interactive Contact Form --}}
            <div class="lg:col-span-7 hm-card p-6 sm:p-8 space-y-6">
                <div class="space-y-1.5 border-b border-[var(--border-subtle)] pb-4">
                    <h2 class="text-xl font-medium tracking-tight text-[var(--foreground)]">
                        {{ __('contact.form_heading') }}
                    </h2>
                    <p class="text-xs sm:text-sm text-[var(--text-secondary)] font-normal leading-relaxed">
                        {{ __('contact.form_sub') }}
                    </p>
                </div>

                <form method="POST" action="{{ lroute('contact.submit') }}" class="space-y-4" data-submit-once>
                    @csrf
                    {{-- Honeypot trap against automated spam bots --}}
                    <div style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;" aria-hidden="true">
                        <label for="contact-website-trap">Website</label>
                        <input type="text" id="contact-website-trap" name="website" value="" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="contact_name" class="block text-xs font-medium text-[var(--foreground)] mb-1.5">
                                {{ __('contact.form_name_label') }} <span class="text-[var(--danger)]">*</span>
                            </label>
                            <input id="contact_name" name="name" type="text" required maxlength="120"
                                   value="{{ old('name', auth()->user()?->name ?? '') }}"
                                   placeholder="{{ __('contact.form_name_ph') }}"
                                   class="arc-input text-sm">
                            @error('name')
                                <p class="mt-1 text-xs text-[var(--danger)]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="contact_email" class="block text-xs font-medium text-[var(--foreground)] mb-1.5">
                                {{ __('contact.form_email_label') }} <span class="text-[var(--danger)]">*</span>
                            </label>
                            <input id="contact_email" name="email" type="email" required maxlength="180"
                                   value="{{ old('email', auth()->user()?->email ?? '') }}"
                                   placeholder="{{ __('contact.form_email_ph') }}"
                                   class="arc-input text-sm">
                            @error('email')
                                <p class="mt-1 text-xs text-[var(--danger)]">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="contact_category" class="block text-xs font-medium text-[var(--foreground)] mb-1.5">
                                {{ __('contact.form_category_label') }} <span class="text-[var(--danger)]">*</span>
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
                                <p class="mt-1 text-xs text-[var(--danger)]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="contact_whatsapp" class="block text-xs font-medium text-[var(--foreground)] mb-1.5">
                                {{ __('contact.form_wa_label') }}
                                <span class="font-normal text-[var(--text-muted)]">({{ __('contact.form_wa_optional') }})</span>
                            </label>
                            <input id="contact_whatsapp" name="whatsapp" type="text" maxlength="40"
                                   value="{{ old('whatsapp', auth()->user()?->whatsapp ?? '') }}"
                                   placeholder="{{ __('contact.form_wa_ph') }}"
                                   class="arc-input text-sm">
                            @error('whatsapp')
                                <p class="mt-1 text-xs text-[var(--danger)]">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="contact_subject" class="block text-xs font-medium text-[var(--foreground)] mb-1.5">
                            {{ __('contact.form_subject_label') }} <span class="text-[var(--danger)]">*</span>
                        </label>
                        <input id="contact_subject" name="subject" type="text" required minlength="3" maxlength="200"
                               value="{{ old('subject') }}"
                               placeholder="{{ __('contact.form_subject_ph') }}"
                               class="arc-input text-sm">
                        @error('subject')
                            <p class="mt-1 text-xs text-[var(--danger)]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="contact_message" class="block text-xs font-medium text-[var(--foreground)] mb-1.5">
                            {{ __('contact.form_message_label') }} <span class="text-[var(--danger)]">*</span>
                        </label>
                        <textarea id="contact_message" name="message" rows="5" required minlength="10" maxlength="4000"
                                  placeholder="{{ __('contact.form_message_ph') }}"
                                  class="arc-input text-sm leading-relaxed">{{ old('message') }}</textarea>
                        @error('message')
                            <p class="mt-1 text-xs text-[var(--danger)]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-4 border-t border-[var(--border-subtle)]">
                        <p class="text-xs text-[var(--text-muted)] font-normal leading-relaxed max-w-sm">
                            {{ __('contact.form_privacy_note') }}
                        </p>
                        <button type="submit" class="arc-btn-primary !px-5 !py-2.5 !text-xs shrink-0 inline-flex items-center justify-center gap-2">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                            </svg>
                            <span>{{ __('contact.form_submit_btn') }}</span>
                        </button>
                    </div>
                </form>
            </div>

            {{-- Right Column (5 cols): One Joined Hairline Channels Surface --}}
            <div class="lg:col-span-5 arc-channel-group">
                <div class="arc-channel-row">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-medium text-[var(--foreground)]">{{ __('contact.ch_portal_title') }}</h2>
                        <span class="arc-badge arc-badge-ok">{{ __('contact.ch_portal_badge') }}</span>
                    </div>
                    <p class="text-sm text-[var(--text-secondary)] leading-relaxed font-normal">
                        {{ __('contact.ch_portal_desc') }}
                    </p>
                    <div>
                        <a href="{{ lroute('dashboard') }}" class="arc-section-link text-sm">
                            <span>{{ __('contact.ch_portal_cta') }}</span>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                                <polyline points="12 5 19 12 12 19"></polyline>
                            </svg>
                        </a>
                    </div>
                </div>

                <div class="arc-channel-row">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-medium text-[var(--foreground)]">{{ __('contact.ch_wa_title') }}</h2>
                        <span class="arc-badge arc-badge-neutral">{{ __('contact.ch_wa_badge') }}</span>
                    </div>
                    <p class="text-sm text-[var(--text-secondary)] leading-relaxed font-normal">
                        {{ __('contact.ch_wa_desc') }}
                    </p>
                    <div>
                        <a href="https://wa.me/{{ config('services.multibasa.whatsapp_support', '6285314934782') }}?text={{ rawurlencode(__('contact.wa_prefill')) }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="arc-section-link text-sm">
                            <span>{{ __('contact.ch_wa_cta') }} (+62 853-1493-4782)</span>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                                <polyline points="12 5 19 12 12 19"></polyline>
                            </svg>
                        </a>
                    </div>
                </div>

                <div class="arc-channel-row">
                    <h2 class="text-base font-medium text-[var(--foreground)]">{{ __('contact.ch_email_title') }}</h2>
                    <p class="text-sm text-[var(--text-secondary)] leading-relaxed font-normal">
                        {{ __('contact.ch_email_desc') }}
                    </p>
                    <div>
                        <a href="mailto:{{ config('services.multibasa.admin_email', 'info@multibasa.com') }}" class="arc-section-link text-sm">
                            <span>{{ __('contact.ch_email_cta') }} ({{ config('services.multibasa.admin_email', 'info@multibasa.com') }})</span>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                                <polyline points="12 5 19 12 12 19"></polyline>
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Band 3: Rounded Tilt SLA Spec Cards --}}
<section class="arc-band py-16 lg:py-20" aria-labelledby="contact-sla-title" data-hm-reveal>
    <div class="hm-container">
        <div class="max-w-2xl mb-8 space-y-2">
            <h2 id="contact-sla-title" class="hm-section-title arc-section-title">{{ __('contact.sla_title') }}</h2>
            <p class="hm-section-lead arc-section-lead">
                {{ __('contact.sla_subtitle') }}
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="hm-card p-6 sm:p-7 space-y-2" data-hm-tilt>
                <div class="text-xs font-medium text-[var(--text-muted)]">{{ __('contact.sla_hours_label') }}</div>
                <div class="text-xl font-medium text-[var(--foreground)] tabular-nums">{{ __('contact.sla_hours_value') }}</div>
                <p class="text-sm text-[var(--text-secondary)] font-normal leading-relaxed">{{ __('contact.sla_hours_desc') }}</p>
            </div>
            <div class="hm-card p-6 sm:p-7 space-y-2" data-hm-tilt>
                <div class="text-xs font-medium text-[var(--text-muted)]">{{ __('contact.sla_avg_label') }}</div>
                <div class="text-xl font-medium text-[var(--foreground)] tabular-nums">{{ __('contact.sla_avg_value') }}</div>
                <p class="text-sm text-[var(--text-secondary)] font-normal leading-relaxed">{{ __('contact.sla_avg_desc') }}</p>
            </div>
            <div class="hm-card p-6 sm:p-7 space-y-2" data-hm-tilt>
                <div class="text-xs font-medium text-[var(--text-muted)]">{{ __('contact.sla_max_label') }}</div>
                <div class="text-xl font-medium text-[var(--foreground)] tabular-nums">{{ __('contact.sla_max_value') }}</div>
                <p class="text-sm text-[var(--text-secondary)] font-normal leading-relaxed">{{ __('contact.sla_max_desc') }}</p>
            </div>
        </div>
    </div>
</section>

{{-- Band 4: Support FAQ (@uiarc/faq-section) --}}
<section id="faq" class="arc-faq arc-band py-16 lg:py-20" data-arc-faq data-variant="accordion" aria-labelledby="contact-faq-title" data-hm-reveal>
    <div class="arc-faq-stack">
        <div class="arc-faq-intro">
            <h2 id="contact-faq-title" class="arc-faq-title">{{ __('contact.faq_title') }}</h2>
            <p class="arc-faq-description">{{ __('contact.faq_subtitle') }}</p>
        </div>

        <ul class="arc-faq-list" role="list">
            <li class="arc-faq-item" data-open>
                <h3 class="arc-faq-heading">
                    <button type="button" class="arc-faq-trigger" aria-expanded="true">
                        <span class="arc-faq-question">{{ __('contact.faq_1_q') }}</span>
                        <svg class="arc-faq-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                </h3>
                <div class="arc-faq-panel">
                    <div class="arc-faq-panel-inner">
                        <p class="arc-faq-answer">{{ __('contact.faq_1_a') }}</p>
                    </div>
                </div>
            </li>

            <li class="arc-faq-item">
                <h3 class="arc-faq-heading">
                    <button type="button" class="arc-faq-trigger" aria-expanded="false">
                        <span class="arc-faq-question">{{ __('contact.faq_2_q') }}</span>
                        <svg class="arc-faq-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                </h3>
                <div class="arc-faq-panel">
                    <div class="arc-faq-panel-inner">
                        <p class="arc-faq-answer">{{ __('contact.faq_2_a') }}</p>
                    </div>
                </div>
            </li>

            <li class="arc-faq-item">
                <h3 class="arc-faq-heading">
                    <button type="button" class="arc-faq-trigger" aria-expanded="false">
                        <span class="arc-faq-question">{{ __('contact.faq_3_q') }}</span>
                        <svg class="arc-faq-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                </h3>
                <div class="arc-faq-panel">
                    <div class="arc-faq-panel-inner">
                        <p class="arc-faq-answer">{{ __('contact.faq_3_a') }}</p>
                    </div>
                </div>
            </li>
        </ul>
    </div>
</section>
</div>
</div>
@endsection

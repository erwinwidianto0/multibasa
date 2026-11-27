@extends('layouts.admin')

@section('title', __('admin_smtp.page_title'))
@section('page_title', __('admin_smtp.page_header'))

@section('admin_content')
<div class="space-y-6">
    {{-- Header Banner --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200/80">
        <div>
            <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900">
                {{ __('admin_smtp.heading') }}
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 font-normal mt-0.5">
                {{ __('admin_smtp.subtitle') }}
            </p>
        </div>
    </div>

    {{-- Status Alert --}}
    @if(session('status'))
        <div class="p-4 rounded-2xl bg-teal-50 border border-teal-200 text-teal-900 text-xs flex items-center gap-2.5">
            <svg class="w-4 h-4 text-teal-700 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span class="font-medium leading-relaxed">{{ session('status') }}</span>
        </div>
    @endif

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs space-y-1">
            <div class="font-medium">{{ __('admin_common.validation_short') }}</div>
            <ul class="list-disc list-inside space-y-0.5 text-rose-700">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        {{-- Left Form Column (2 Cols): SMTP Settings Form --}}
        <form method="POST" action="{{ lroute('admin.smtp.update') }}" class="lg:col-span-2 space-y-6">
            @csrf

            {{-- Card 1: Driver & Connection Server --}}
            <div class="arc-card p-6 bg-white border border-slate-200/90 shadow-2xs space-y-5">
                <div class="border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="p-1.5 rounded-lg bg-teal-50 text-teal-800 border border-teal-200/80">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 14.25h13.5m-13.5 0a3 3 0 01-3-3m3 3a3 3 0 100 6h13.5a3 3 0 100-6m-16.5-3a3 3 0 013-3h13.5a3 3 0 013 3m-19.5 0a4.5 4.5 0 01.9-2.7L5.75 5.1a2.25 2.25 0 011.8-1.1h8.9a2.25 2.25 0 011.8 1.1l2.1 3.45a4.5 4.5 0 01.9 2.7" />
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-sm font-medium text-slate-900">{{ __('admin_smtp.conn_heading') }}</h2>
                            <p class="text-xs text-slate-500 font-normal">{{ __('admin_smtp.conn_sub') }}</p>
                        </div>
                    </div>
                </div>

                <div class="space-y-4 text-xs">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1" for="mail_mailer">
                            {{ __('admin_smtp.driver_label') }} <span class="text-rose-500">*</span>
                        </label>
                        <select id="mail_mailer" name="mail_mailer" required class="arc-input">
                            <option value="smtp" {{ old('mail_mailer', $settings['mail_mailer'] ?? 'smtp') === 'smtp' ? 'selected' : '' }}>{{ __('admin_smtp.driver_smtp') }}</option>
                            <option value="sendmail" {{ old('mail_mailer', $settings['mail_mailer'] ?? 'smtp') === 'sendmail' ? 'selected' : '' }}>{{ __('admin_smtp.driver_sendmail') }}</option>
                            <option value="log" {{ old('mail_mailer', $settings['mail_mailer'] ?? 'smtp') === 'log' ? 'selected' : '' }}>{{ __('admin_smtp.driver_log') }}</option>
                        </select>
                        <p class="text-[11px] text-slate-400 mt-1">{{ __('admin_smtp.driver_help') }}</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block font-medium text-slate-700 mb-1" for="mail_host">
                                {{ __('admin_smtp.host_label') }}
                            </label>
                            <input id="mail_host" name="mail_host" type="text"
                                   value="{{ old('mail_host', $settings['mail_host'] ?? '') }}"
                                   placeholder="{{ __('admin_smtp.host_ph') }}"
                                   class="arc-input font-mono !text-xs">
                            <p class="text-[11px] text-slate-400 mt-1">{{ __('admin_smtp.host_help') }}</p>
                        </div>

                        <div>
                            <label class="block font-medium text-slate-700 mb-1" for="mail_port">
                                {{ __('admin_smtp.port_label') }}
                            </label>
                            <input id="mail_port" name="mail_port" type="number" min="1" max="65535"
                                   value="{{ old('mail_port', $settings['mail_port'] ?? '587') }}"
                                   placeholder="587"
                                   class="arc-input font-mono !text-xs">
                            <p class="text-[11px] text-slate-400 mt-1">{{ __('admin_smtp.port_help') }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="block font-medium text-slate-700 mb-1" for="mail_encryption">
                            {{ __('admin_smtp.enc_label') }}
                        </label>
                        <select id="mail_encryption" name="mail_encryption" class="arc-input">
                            <option value="tls" {{ old('mail_encryption', $settings['mail_encryption'] ?? 'tls') === 'tls' ? 'selected' : '' }}>{{ __('admin_smtp.enc_tls') }}</option>
                            <option value="ssl" {{ old('mail_encryption', $settings['mail_encryption'] ?? 'tls') === 'ssl' ? 'selected' : '' }}>{{ __('admin_smtp.enc_ssl') }}</option>
                            <option value="none" {{ old('mail_encryption', $settings['mail_encryption'] ?? 'tls') === 'none' ? 'selected' : '' }}>{{ __('admin_smtp.enc_none') }}</option>
                        </select>
                        <p class="text-[11px] text-slate-400 mt-1">{{ __('admin_smtp.enc_help') }}</p>
                    </div>
                </div>
            </div>

            {{-- Card 2: SMTP Auth Credentials --}}
            <div class="arc-card p-6 bg-white border border-slate-200/90 shadow-2xs space-y-5">
                <div class="border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="p-1.5 rounded-lg bg-teal-50 text-teal-800 border border-teal-200/80">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-sm font-medium text-slate-900">{{ __('admin_smtp.auth_heading') }}</h2>
                            <p class="text-xs text-slate-500 font-normal">{{ __('admin_smtp.auth_sub') }}</p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1" for="mail_username">
                            {{ __('admin_smtp.user_label') }}
                        </label>
                        <input id="mail_username" name="mail_username" type="text"
                               value="{{ old('mail_username', $settings['mail_username'] ?? '') }}"
                               placeholder="{{ __('admin_smtp.user_ph') }}"
                               class="arc-input font-mono !text-xs">
                        <p class="text-[11px] text-slate-400 mt-1">{{ __('admin_smtp.user_help') }}</p>
                    </div>

                    <div>
                        <label class="block font-medium text-slate-700 mb-1" for="mail_password">
                            {{ __('admin_smtp.pw_label') }}
                        </label>
                        <input id="mail_password" name="mail_password" type="password"
                               placeholder="{{ !empty($settings['mail_password']) ? __('admin_smtp.pw_ph_saved') : __('admin_smtp.pw_ph_empty') }}"
                               class="arc-input font-mono !text-xs">
                        <p class="text-[11px] text-slate-400 mt-1">
                            {{ !empty($settings['mail_password']) ? __('admin_smtp.pw_help_saved') : __('admin_smtp.pw_help_empty') }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Card 3: From Header --}}
            <div class="arc-card p-6 bg-white border border-slate-200/90 shadow-2xs space-y-5">
                <div class="border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="p-1.5 rounded-lg bg-teal-50 text-teal-800 border border-teal-200/80">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0017.25 4.5h-10.5A2.25 2.25 0 004.5 6.75m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-sm font-medium text-slate-900">{{ __('admin_smtp.from_heading') }}</h2>
                            <p class="text-xs text-slate-500 font-normal">{{ __('admin_smtp.from_sub') }}</p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1" for="mail_from_address">
                            {{ __('admin_smtp.from_addr_label') }}
                        </label>
                        <input id="mail_from_address" name="mail_from_address" type="email"
                               value="{{ old('mail_from_address', $settings['mail_from_address'] ?? 'noreply@multibasa.com') }}"
                               placeholder="noreply@multibasa.com"
                               class="arc-input font-mono !text-xs">
                        <p class="text-[11px] text-slate-400 mt-1">{{ __('admin_smtp.from_addr_help') }}</p>
                    </div>

                    <div>
                        <label class="block font-medium text-slate-700 mb-1" for="mail_from_name">
                            {{ __('admin_smtp.from_name_label') }}
                        </label>
                        <input id="mail_from_name" name="mail_from_name" type="text"
                               value="{{ old('mail_from_name', $settings['mail_from_name'] ?? 'MultiBasa') }}"
                               placeholder="{{ __('admin_smtp.from_name_ph') }}"
                               class="arc-input !text-xs">
                        <p class="text-[11px] text-slate-400 mt-1">{{ __('admin_smtp.from_name_help') }}</p>
                    </div>

                    <div class="sm:col-span-2 pt-3 mt-1 border-t border-slate-100 dark:border-slate-800/80">
                        <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1" for="contact_recipient_email">
                            {{ __('admin_smtp.contact_recipient_label') }}
                        </label>
                        <input id="contact_recipient_email" name="contact_recipient_email" type="email"
                               value="{{ old('contact_recipient_email', $settings['contact_recipient_email'] ?? '') }}"
                               placeholder="support@multibasa.com"
                               class="arc-input font-mono !text-xs">
                        <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1">
                            {{ __('admin_smtp.contact_recipient_help', ['resolved' => $resolvedContactRecipient ?? 'support@multibasa.com']) }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Submit Button --}}
            <div class="flex items-center justify-end gap-3 pt-2">
                <button type="submit" class="arc-btn-primary !px-5 !py-2.5 !text-xs inline-flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                    <span>{{ __('admin_smtp.save_btn') }}</span>
                </button>
            </div>
        </form>

        {{-- Right Column (1 Col): Test Email Card & Setup Tips --}}
        <div class="space-y-6">
            {{-- Card: Send Test Email --}}
            <div class="arc-card p-6 bg-white border border-slate-200/90 shadow-2xs space-y-4">
                <div class="border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="p-1.5 rounded-lg bg-teal-50 text-teal-800 border border-teal-200/80">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-sm font-medium text-slate-900">{{ __('admin_smtp.test_heading') }}</h2>
                            <p class="text-xs text-slate-500 font-normal">{{ __('admin_smtp.test_sub') }}</p>
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ lroute('admin.smtp.test') }}" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-medium text-slate-700 mb-1" for="test_email">
                            {{ __('admin_smtp.test_email_label') }} <span class="text-rose-500">*</span>
                        </label>
                        <input id="test_email" name="test_email" type="email" required
                               value="{{ old('test_email', auth()->user()->email) }}"
                               placeholder="{{ __('admin_smtp.test_email_ph') }}"
                               class="arc-input font-mono !text-xs">
                        <p class="text-[11px] text-slate-400 mt-1">{{ __('admin_smtp.test_email_help') }}</p>
                    </div>

                    <button type="submit" class="arc-btn-secondary !w-full !py-2.5 !text-xs text-center inline-flex items-center justify-center gap-2">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                        </svg>
                        <span>{{ __('admin_smtp.test_btn') }}</span>
                    </button>
                </form>
            </div>

            {{-- Card: Popular Setup Guides --}}
            <div class="arc-card p-6 bg-slate-50/70 border border-slate-200/90 shadow-2xs space-y-4">
                <div class="border-b border-slate-200/80 pb-2">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('admin_smtp.guides_heading') }}</h3>
                </div>

                <div class="space-y-3 text-[11px] text-slate-600">
                    <div class="p-3 bg-white rounded-xl border border-slate-200/70 space-y-1">
                        <div class="font-medium text-slate-900">{{ __('admin_smtp.guide_gmail') }}</div>
                        <p class="text-slate-500 leading-relaxed">
                            {!! __('admin_smtp.guide_gmail_desc_html') !!}
                        </p>
                    </div>

                    <div class="p-3 bg-white rounded-xl border border-slate-200/70 space-y-1">
                        <div class="font-medium text-slate-900">{{ __('admin_smtp.guide_cpanel') }}</div>
                        <p class="text-slate-500 leading-relaxed">
                            {!! __('admin_smtp.guide_cpanel_desc_html') !!}
                        </p>
                    </div>

                    <div class="p-3 bg-white rounded-xl border border-slate-200/70 space-y-1">
                        <div class="font-medium text-slate-900">{{ __('admin_smtp.guide_brevo') }}</div>
                        <p class="text-slate-500 leading-relaxed">
                            {!! __('admin_smtp.guide_brevo_desc_html') !!}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

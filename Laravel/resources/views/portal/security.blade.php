@extends('layouts.portal')

@section('title', __('portal.security_page_title'))
@section('page_title', __('portal.security_heading'))

@section('portal_content')
<div class="space-y-8">
    {{-- Page Header --}}
    <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-2xs">
        <div class="space-y-1">
            <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900 dark:text-white">{{ __('portal.security_full_heading') }}</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-normal leading-relaxed">
                {{ __('portal.security_subtitle') }}
            </p>
        </div>
        <div class="flex items-center gap-2.5 shrink-0">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-mono-clean text-emerald-800 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200/80 dark:border-emerald-800/60">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                <span>{{ __('portal.session_authenticated') }}</span>
            </span>
        </div>
    </div>

    {{-- Profile Details & Editor Bento Card --}}
    <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-6 sm:p-7 space-y-5 shadow-2xs">
        <div class="border-b border-slate-100 dark:border-slate-800 pb-4">
            <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('portal.profile_editor_title') }}</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 font-normal">{{ __('portal.profile_editor_sub') }}</p>
        </div>

        <form method="POST" action="{{ lroute('portal.profile.update') }}" class="space-y-5 max-w-xl">
            @csrf

            <div class="space-y-1.5">
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300" for="profile_name">
                    {{ __('auth.full_name_label') }} <span class="text-red-500">*</span>
                </label>
                <input id="profile_name" name="name" type="text" value="{{ old('name', $user->name) }}" required
                       class="arc-input !rounded-xl"
                       placeholder="{{ __('auth.full_name_placeholder') }}">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300" for="profile_email">
                            {{ __('auth.email_label') }} <span class="text-red-500">*</span>
                        </label>
                        @if($user->hasVerifiedEmail())
                            <span class="inline-flex items-center gap-1 text-[10px] font-mono-clean font-medium text-emerald-600 dark:text-emerald-400">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                {{ __('portal.email_verified_badge') }}
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 text-[10px] font-mono-clean font-medium text-amber-600 dark:text-amber-400">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                {{ __('portal.email_unverified_badge') }}
                            </span>
                        @endif
                    </div>
                    <input id="profile_email" name="email" type="email" value="{{ old('email', $user->email) }}" required
                           class="arc-input !rounded-xl font-mono-clean"
                           placeholder="{{ __('auth.email_placeholder') }}">
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300" for="profile_whatsapp">
                        {{ __('portal.whatsapp_number_label') }}
                    </label>
                    <input id="profile_whatsapp" name="whatsapp" type="text" value="{{ old('whatsapp', $user->whatsapp) }}"
                           class="arc-input !rounded-xl font-mono-clean"
                           placeholder="08123456789">
                </div>
            </div>

            <div class="text-[11px] text-slate-400 dark:text-slate-500 font-normal">
                {{ __('portal.registered_since') }} <span class="tabular-nums text-slate-700 dark:text-slate-300">{{ $user->created_at->format((current_locale() !== 'id') ? 'M j, Y' : 'd M Y') }}</span>
            </div>

            <div class="pt-1">
                <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs !rounded-xl">
                    {{ __('portal.update_profile_btn') }}
                </button>
            </div>
        </form>
    </div>

    {{-- Change Password Form Card --}}
    <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-6 sm:p-7 space-y-5 shadow-2xs">
        <div class="border-b border-slate-100 dark:border-slate-800 pb-4">
            <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('portal.change_password_title') }}</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 font-normal">
                {{ __('portal.change_password_sub') }}
            </p>
        </div>

        <form method="POST" action="{{ lroute('portal.password.update') }}" class="space-y-5 max-w-xl">
            @csrf

            <div class="space-y-1.5">
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300" for="current_password">
                    {{ __('portal.current_password_label') }} <span class="text-red-500">*</span>
                </label>
                <input id="current_password" name="current_password" type="password" required
                       class="arc-input !rounded-xl"
                       placeholder="{{ __('portal.current_password_placeholder') }}">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300" for="new_password">
                        {{ __('portal.new_password_label') }} <span class="text-red-500">*</span>
                    </label>
                    <input id="new_password" name="password" type="password" required minlength="8"
                           class="arc-input !rounded-xl"
                           placeholder="{{ __('portal.min_8_chars_placeholder') }}">
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300" for="new_password_confirmation">
                        {{ __('portal.confirm_new_password_label') }} <span class="text-red-500">*</span>
                    </label>
                    <input id="new_password_confirmation" name="password_confirmation" type="password" required minlength="8"
                           class="arc-input !rounded-xl"
                           placeholder="{{ __('portal.repeat_new_password_placeholder') }}">
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs !rounded-xl">
                    {{ __('portal.update_password_btn') }}
                </button>
            </div>
        </form>
    </div>

    {{-- Security Best Practices Card --}}
    <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-6 sm:p-7 space-y-4 shadow-2xs">
        <div class="space-y-1">
            <h3 class="text-sm font-medium text-slate-900 dark:text-white">{{ __('portal.sec_principles_title') }}</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 font-normal">
                {{ __('portal.sec_principles_sub') }}
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
            <div class="p-4 rounded-xl border border-slate-100 dark:border-slate-800/80 bg-slate-50/60 dark:bg-[#151924] space-y-1.5">
                <div class="font-medium text-slate-900 dark:text-white">{{ __('portal.sec_card1_title') }}</div>
                <p class="text-slate-600 dark:text-slate-400 font-normal">
                    {{ __('portal.sec_card1_desc') }}
                </p>
            </div>

            <div class="p-4 rounded-xl border border-slate-100 dark:border-slate-800/80 bg-slate-50/60 dark:bg-[#151924] space-y-1.5">
                <div class="font-medium text-slate-900 dark:text-white">{{ __('portal.sec_card2_title') }}</div>
                <p class="text-slate-600 dark:text-slate-400 font-normal">
                    {{ __('portal.sec_card2_desc') }}
                </p>
            </div>

            <div class="p-4 rounded-xl border border-slate-100 dark:border-slate-800/80 bg-slate-50/60 dark:bg-[#151924] space-y-1.5">
                <div class="font-medium text-slate-900 dark:text-white">{{ __('portal.sec_card3_title') }}</div>
                <p class="text-slate-600 dark:text-slate-400 font-normal">
                    {{ __('portal.sec_card3_desc') }}
                </p>
            </div>
        </div>
    </div>
</div>
@endsection

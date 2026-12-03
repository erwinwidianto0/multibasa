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

    {{-- Google / Gmail Account Linking Card --}}
    @if(! empty($googleLoginReady) || ! empty($user->google_id))
        <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-6 sm:p-7 space-y-5 shadow-2xs">
            <div class="border-b border-slate-100 dark:border-slate-800 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('portal.google_link_title') }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal">{{ __('portal.google_link_sub') }}</p>
                </div>
                @if(! empty($user->google_id))
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-mono-clean font-medium text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200/80 dark:border-emerald-800/60 self-start sm:self-auto">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        {{ __('portal.google_connected_badge') }}
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-mono-clean font-medium text-slate-600 dark:text-slate-400 bg-slate-100 dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700 self-start sm:self-auto">
                        {{ __('portal.google_disconnected_badge') }}
                    </span>
                @endif
            </div>

            @if(! empty($user->google_id))
                <div class="max-w-xl rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-[#151924] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-start gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-lg bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" aria-hidden="true">
                                <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                                <path fill="#34A853" d="M12 24c3.3 0 6.08-1.09 8.1-2.96l-3.88-3.05c-1.09.73-2.49 1.16-4.22 1.16-3.24 0-5.98-2.19-6.96-5.13H1.04v3.14C3.05 21.14 7.21 24 12 24Z"/>
                                <path fill="#FBBC05" d="M5.04 14.02A7.18 7.18 0 0 1 4.66 12c0-.7.13-1.38.38-2.02V6.84H1.04A11.98 11.98 0 0 0 0 12c0 1.93.46 3.76 1.04 5.16l4-3.14Z"/>
                                <path fill="#EA4335" d="M12 4.75c1.8 0 3.41.62 4.68 1.83l3.51-3.51C18.07 1.19 15.3 0 12 0 7.21 0 3.05 2.86 1.04 6.84l4 3.14C6.02 6.94 8.76 4.75 12 4.75Z"/>
                            </svg>
                        </span>
                        <div class="min-w-0 space-y-0.5">
                            <div class="text-xs font-medium text-slate-900 dark:text-white truncate font-mono-clean">
                                {{ $user->google_email ?: $user->email }}
                            </div>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 font-normal leading-relaxed">
                                {{ __('portal.google_connected_note', ['primary' => $user->email]) }}
                            </p>
                        </div>
                    </div>

                    <form method="POST" action="{{ lroute('portal.profile.google.disconnect') }}" class="shrink-0">
                        @csrf
                        <button type="submit" class="arc-btn-secondary !py-2 !px-3.5 !text-xs !rounded-xl text-red-600 dark:text-red-400 border-red-200/80 dark:border-red-900/60 hover:bg-red-50 dark:hover:bg-red-950/30">
                            {{ __('portal.google_disconnect_btn') }}
                        </button>
                    </form>
                </div>
            @elseif(! empty($googleLoginReady))
                <div class="max-w-xl rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-[#151924] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <p class="text-xs text-slate-600 dark:text-slate-400 font-normal leading-relaxed">
                        {{ __('portal.google_connect_note', ['primary' => $user->email]) }}
                    </p>
                    <a href="{{ lroute('portal.profile.google.connect') }}"
                       class="shrink-0 inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 px-4 py-2 text-xs font-medium text-slate-800 dark:text-slate-100 shadow-2xs transition-colors">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                            <path fill="#34A853" d="M12 24c3.3 0 6.08-1.09 8.1-2.96l-3.88-3.05c-1.09.73-2.49 1.16-4.22 1.16-3.24 0-5.98-2.19-6.96-5.13H1.04v3.14C3.05 21.14 7.21 24 12 24Z"/>
                            <path fill="#FBBC05" d="M5.04 14.02A7.18 7.18 0 0 1 4.66 12c0-.7.13-1.38.38-2.02V6.84H1.04A11.98 11.98 0 0 0 0 12c0 1.93.46 3.76 1.04 5.16l4-3.14Z"/>
                            <path fill="#EA4335" d="M12 4.75c1.8 0 3.41.62 4.68 1.83l3.51-3.51C18.07 1.19 15.3 0 12 0 7.21 0 3.05 2.86 1.04 6.84l4 3.14C6.02 6.94 8.76 4.75 12 4.75Z"/>
                        </svg>
                        <span>{{ __('portal.google_connect_btn') }}</span>
                    </a>
                </div>
            @endif
        </div>
    @endif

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

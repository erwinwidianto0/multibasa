@extends('layouts.app')

@section('title', __('auth.register_page_title'))

@section('content')
<div class="relative min-h-[82vh] flex items-center justify-center px-4 py-12 overflow-hidden">
    {{-- Arc Subtle Background Concentric Rings (login-centered block) --}}
    <div class="absolute inset-0 flex items-center justify-center pointer-events-none -z-10" aria-hidden="true">
        <svg class="w-[840px] h-[840px] opacity-[0.045] dark:opacity-[0.08] text-slate-900 dark:text-teal-400 arc-hero-rise" viewBox="0 0 840 840" fill="none">
            <circle cx="420" cy="420" r="140" stroke="currentColor" stroke-width="1" />
            <circle cx="420" cy="420" r="260" stroke="currentColor" stroke-width="1" stroke-dasharray="4 6" />
            <circle cx="420" cy="420" r="380" stroke="currentColor" stroke-width="1" />
        </svg>
    </div>

    {{-- Arc Unified Centered Registration Card --}}
    <div class="w-full max-w-[420px] border border-slate-200/90 dark:border-slate-800 rounded-[24px] bg-white dark:bg-[#121620] p-7 sm:p-8 space-y-6 shadow-sm dark:shadow-teal-950/20 arc-hero-rise">
        <div class="space-y-2">
            <div class="flex items-center gap-2 mb-2">
                <img src="{{ asset('images/multibasa-logo.svg') }}" alt="MultiBasa" class="w-7 h-7 rounded-lg shrink-0" width="28" height="28">
                <span class="font-medium text-[15px] tracking-tight text-slate-900 dark:text-white">MultiBasa</span>
            </div>
            <h1 class="text-xl font-medium tracking-tight text-slate-900 dark:text-white">{{ __('auth.register_heading') }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 font-normal leading-relaxed">
                {{ __('auth.register_subtitle') }}
            </p>
        </div>

        <form method="POST" action="{{ lroute('register.submit') }}" class="space-y-4">
            @csrf

            @if($errors->any())
                <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-xs text-rose-800 dark:text-rose-200 flex items-start gap-2.5">
                    <svg class="w-4 h-4 text-rose-600 dark:text-rose-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <div class="space-y-1">
                        @foreach($errors->all() as $error)
                            <div class="leading-relaxed">{{ $error }}</div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1" for="name">{{ __('auth.full_name_label') }}</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required placeholder="{{ __('auth.full_name_placeholder') }}" class="arc-input !rounded-[14px]">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1" for="email">{{ __('auth.email_label') }}</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required placeholder="{{ __('auth.email_placeholder') }}" class="arc-input !rounded-[14px]">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1" for="whatsapp">{{ __('auth.whatsapp_optional_label') }}</label>
                <input id="whatsapp" name="whatsapp" type="text" value="{{ old('whatsapp') }}" placeholder="0812xxxxxxxx" class="arc-input !rounded-[14px]">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1" for="password">{{ __('auth.password_min8_label') }}</label>
                <input id="password" name="password" type="password" required minlength="8" placeholder="••••••••" class="arc-input !rounded-[14px]">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1" for="password_confirmation">{{ __('auth.password_confirm_label') }}</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" placeholder="••••••••" class="arc-input !rounded-[14px]">
            </div>
            <button type="submit" class="arc-btn-primary w-full !py-2.5 !text-xs !rounded-[14px]">{{ __('auth.register_submit') }}</button>
        </form>

        <div class="text-xs text-slate-500 dark:text-slate-400 pt-3 border-t border-slate-100 dark:border-slate-800/80 text-center font-normal">
            {{ __('auth.already_have_account') }} <a href="{{ lroute('login') }}" class="text-teal-700 dark:text-teal-400 font-medium hover:underline">{{ __('auth.login_here') }}</a>
        </div>
    </div>
</div>
@endsection

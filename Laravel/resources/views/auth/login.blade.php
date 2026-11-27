@extends('layouts.app')

@section('title', __('auth.login_page_title'))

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

    {{-- Arc Unified Centered Login Card --}}
    <div class="w-full max-w-[400px] border border-slate-200/90 dark:border-slate-800 rounded-[24px] bg-white dark:bg-[#121620] p-7 sm:p-8 space-y-6 shadow-sm dark:shadow-teal-950/20 arc-hero-rise">
        <div class="space-y-2">
            <div class="flex items-center gap-2 mb-2">
                <img src="{{ asset('images/multibasa-logo.svg') }}" alt="MultiBasa" class="w-7 h-7 rounded-lg shrink-0" width="28" height="28">
                <span class="font-medium text-[15px] tracking-tight text-slate-900 dark:text-white">MultiBasa</span>
            </div>
            <h1 class="text-xl font-medium tracking-tight text-slate-900 dark:text-white">{{ __('auth.login_heading') }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 font-normal leading-relaxed">
                {{ __('auth.login_subtitle') }}
            </p>
        </div>

        <form method="POST" action="{{ lroute('login.submit') }}" class="space-y-4">
            @csrf

            @if(session('status'))
                <div class="p-3.5 rounded-xl bg-teal-50 dark:bg-teal-950/50 border border-teal-200 dark:border-teal-800 text-xs text-teal-800 dark:text-teal-200 flex items-start gap-2.5">
                    <svg class="w-4 h-4 text-teal-600 dark:text-teal-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="leading-relaxed">{{ session('status') }}</span>
                </div>
            @endif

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
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1" for="email">{{ __('auth.email_label') }}</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus placeholder="{{ __('auth.email_placeholder') }}" class="arc-input !rounded-[14px]">
            </div>
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300" for="password">{{ __('auth.password_label') }}</label>
                    <a href="{{ lroute('password.request') }}" class="text-xs font-medium text-teal-700 dark:text-teal-400 hover:underline">{{ __('auth.forgot_password_link') }}</a>
                </div>
                <input id="password" name="password" type="password" required placeholder="••••••••" class="arc-input !rounded-[14px]">
            </div>
            <div class="pt-0.5">
                <label class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300 font-normal cursor-pointer select-none">
                    <input type="checkbox" name="remember" value="1" class="text-teal-600 focus:ring-teal-500 rounded">
                    <span>{{ __('auth.remember_me') }}</span>
                </label>
            </div>
            <button type="submit" class="arc-btn-primary w-full !py-2.5 !text-xs !rounded-[14px]">{{ __('auth.login_submit') }}</button>
        </form>

        <div class="text-xs text-slate-500 dark:text-slate-400 pt-3 border-t border-slate-100 dark:border-slate-800/80 text-center font-normal">
            {{ __('auth.no_license_prompt') }} <a href="{{ lroute('register') }}" class="text-teal-700 dark:text-teal-400 font-medium hover:underline">{{ __('auth.register_link') }}</a> {{ __('auth.or_conjunction') }} <a href="{{ lroute('pricing') }}" class="text-teal-700 dark:text-teal-400 font-medium hover:underline">{{ __('auth.buy_new_license') }}</a>
        </div>
    </div>
</div>
@endsection

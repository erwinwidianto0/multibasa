@extends('layouts.app')

@section('title', __('auth.register_page_title'))

@section('content')
<div class="arc-auth-shell">
    <div class="arc-auth-card">
        <div class="arc-auth-form-pane">
            <div class="space-y-1.5">
                <h1 class="text-2xl font-medium tracking-tight text-[var(--foreground)]">{{ __('auth.register_heading') }}</h1>
                <p class="text-xs text-[var(--text-secondary)] font-normal leading-relaxed">
                    {{ __('auth.register_subtitle') }}
                </p>
            </div>

            <form method="POST" action="{{ lroute('register.submit') }}" class="space-y-3.5">
                @csrf

                @if($errors->any())
                    <div class="p-3.5 rounded-[10px] bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-xs text-rose-800 dark:text-rose-200 flex items-start gap-2.5">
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
                    <label class="block text-xs font-medium text-[var(--foreground)] mb-1.5" for="name">{{ __('auth.full_name_label') }}</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required autocomplete="name" placeholder="{{ __('auth.full_name_placeholder') }}" class="arc-input h-[42px]">
                </div>

                <div>
                    <label class="block text-xs font-medium text-[var(--foreground)] mb-1.5" for="email">{{ __('auth.email_label') }}</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" placeholder="{{ __('auth.email_placeholder') }}" class="arc-input h-[42px]">
                </div>

                <div>
                    <label class="block text-xs font-medium text-[var(--foreground)] mb-1.5" for="whatsapp">{{ __('auth.whatsapp_optional_label') }}</label>
                    <input id="whatsapp" name="whatsapp" type="text" value="{{ old('whatsapp') }}" autocomplete="tel" placeholder="0812xxxxxxxx" class="arc-input h-[42px]">
                </div>

                <div>
                    <label class="block text-xs font-medium text-[var(--foreground)] mb-1.5" for="password">{{ __('auth.password_min8_label') }}</label>
                    <div class="arc-pw-wrap">
                        <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" placeholder="{{ __('auth.password_new_placeholder') }}" class="arc-input h-[42px]">
                        <button type="button" class="arc-pw-toggle" data-pw-toggle="password" aria-label="{{ __('auth.toggle_password_aria') }}" aria-pressed="false">
                            <svg class="w-4 h-4 pw-eye-open" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <svg class="w-4 h-4 pw-eye-closed hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-[var(--foreground)] mb-1.5" for="password_confirmation">{{ __('auth.password_confirm_label') }}</label>
                    <div class="arc-pw-wrap">
                        <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" placeholder="{{ __('auth.password_confirm_placeholder') }}" class="arc-input h-[42px]">
                        <button type="button" class="arc-pw-toggle" data-pw-toggle="password_confirmation" aria-label="{{ __('auth.toggle_password_aria') }}" aria-pressed="false">
                            <svg class="w-4 h-4 pw-eye-open" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <svg class="w-4 h-4 pw-eye-closed hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="arc-btn-primary w-full h-[42px] mt-1">{{ __('auth.register_submit') }}</button>
            </form>

            <div class="text-xs text-[var(--text-secondary)] pt-4 border-t border-[var(--border-subtle)] font-normal">
                {{ __('auth.already_have_account') }}
                <a href="{{ lroute('login') }}" class="text-[var(--accent-strong)] font-medium hover:underline">{{ __('auth.login_here') }}</a>
            </div>
        </div>

        @include('auth.partials.aside')
    </div>
</div>
@endsection

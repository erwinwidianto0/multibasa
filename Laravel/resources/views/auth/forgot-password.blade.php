@extends('layouts.app')

@section('title', __('auth.forgot_page_title'))

@section('content')
<div class="arc-auth-shell">
    <div class="arc-auth-card">
        <div class="arc-auth-form-pane">
            <div class="space-y-1.5">
                <h1 class="text-2xl font-medium tracking-tight text-[var(--foreground)]">{{ __('auth.forgot_heading') }}</h1>
                <p class="text-xs text-[var(--text-secondary)] font-normal leading-relaxed">
                    {{ __('auth.forgot_subtitle') }}
                </p>
            </div>

            <form method="POST" action="{{ lroute('password.email') }}" class="space-y-4">
                @csrf

                @if(session('status'))
                    <div class="p-3.5 rounded-[10px] bg-teal-50 dark:bg-teal-950/50 border border-teal-200 dark:border-teal-800 text-xs text-teal-800 dark:text-teal-200 flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-teal-600 dark:text-teal-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span class="leading-relaxed">{{ session('status') }}</span>
                    </div>
                @endif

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
                    <label class="block text-xs font-medium text-[var(--foreground)] mb-1.5" for="email">{{ __('auth.registered_email_label') }}</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" placeholder="{{ __('auth.email_placeholder') }}" class="arc-input h-[42px]">
                </div>

                <button type="submit" class="arc-btn-primary w-full h-[42px]">{{ __('auth.forgot_submit') }}</button>
            </form>

            <div class="text-xs text-[var(--text-secondary)] pt-4 border-t border-[var(--border-subtle)] font-normal">
                {{ __('auth.remembered_password') }}
                <a href="{{ lroute('login') }}" class="text-[var(--accent-strong)] font-medium hover:underline">{{ __('auth.back_to_login') }}</a>
            </div>
        </div>

        @include('auth.partials.aside')
    </div>
</div>
@endsection

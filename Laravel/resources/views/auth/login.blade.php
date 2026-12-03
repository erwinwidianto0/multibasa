@extends('layouts.app')

@section('title', __('auth.login_page_title'))
@section('footer_from', 'background')

@section('content')
<div data-storefront-stage-root>
<section class="hm-auth-stage hm-aurora-stage">
    @include('storefront.partials.aurora-backdrop')
    <div class="hm-auth-shell">
        <div class="hm-auth-card hm-hero-enter">
            <div class="hm-auth-form-pane">
                @include('auth.partials.mode-tabs', ['active' => 'login'])

                <div class="space-y-1.5">
                    <h1 class="hm-auth-title">{{ __('auth.login_heading') }}</h1>
                    <p class="hm-auth-subtitle">
                        {{ __('auth.login_subtitle') }}
                    </p>
                </div>

                <form method="POST" action="{{ lroute('login.submit') }}" class="space-y-4">
                    @csrf

                    @include('auth.partials.alerts')

                    <div>
                        <label class="hm-auth-label" for="email">{{ __('auth.email_label') }}</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" placeholder="{{ __('auth.email_placeholder') }}" class="arc-input">
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="hm-auth-label mb-0" for="password">{{ __('auth.password_label') }}</label>
                            <a href="{{ lroute('password.request') }}" class="hm-auth-link text-xs">{{ __('auth.forgot_password_link') }}</a>
                        </div>
                        <div class="arc-pw-wrap">
                            <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="{{ __('auth.password_placeholder') }}" class="arc-input">
                            <button type="button" class="arc-pw-toggle" data-pw-toggle="password" aria-label="{{ __('auth.toggle_password_aria') }}" aria-pressed="false">
                                <svg class="w-4 h-4 pw-eye-open" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <svg class="w-4 h-4 pw-eye-closed hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="pt-0.5">
                        <label class="hm-auth-check-row">
                            <input type="checkbox" name="remember" value="1" class="rounded">
                            <span>{{ __('auth.remember_me') }}</span>
                        </label>
                    </div>

                    <button type="submit" class="hm-auth-submit">{{ __('auth.login_submit') }}</button>
                </form>

                @include('auth.partials.google-button')

                <div class="hm-auth-foot">
                    {{ __('auth.no_license_prompt') }}
                    <a href="{{ lroute('register') }}" class="hm-auth-link hover:underline">{{ __('auth.register_link') }}</a>
                    {{ __('auth.or_conjunction') }}
                    <a href="{{ lroute('pricing') }}" class="hm-auth-link hover:underline">{{ __('auth.buy_new_license') }}</a>
                </div>
            </div>
        </div>
    </div>
</section>
</div>
@endsection

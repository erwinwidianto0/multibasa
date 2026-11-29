@extends('layouts.app')

@section('title', __('auth.forgot_page_title'))
@section('footer_from', 'background')

@section('content')
<div data-storefront-stage-root>
<section class="hm-auth-stage hm-aurora-stage">
    @include('storefront.partials.aurora-backdrop')
    <div class="hm-auth-shell">
        <div class="hm-auth-card hm-hero-enter">
            <div class="hm-auth-form-pane">
                <div class="space-y-1.5">
                    <h1 class="hm-auth-title">{{ __('auth.forgot_heading') }}</h1>
                    <p class="hm-auth-subtitle">
                        {{ __('auth.forgot_subtitle') }}
                    </p>
                </div>

                <form method="POST" action="{{ lroute('password.email') }}" class="space-y-4">
                    @csrf

                    @include('auth.partials.alerts')

                    <div>
                        <label class="hm-auth-label" for="email">{{ __('auth.registered_email_label') }}</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" placeholder="{{ __('auth.email_placeholder') }}" class="arc-input">
                    </div>

                    <button type="submit" class="hm-auth-submit">{{ __('auth.forgot_submit') }}</button>
                </form>

                <div class="hm-auth-foot">
                    {{ __('auth.remembered_password') }}
                    <a href="{{ lroute('login') }}" class="hm-auth-link hover:underline">{{ __('auth.back_to_login') }}</a>
                </div>
            </div>

            @include('auth.partials.aside')
        </div>
    </div>
</section>
</div>
@endsection

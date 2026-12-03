@extends('layouts.app')

@section('title', __('checkout.page_title', ['plan' => $plan->localizedName()]))
@section('footer_from', 'background')

@section('content')
@php
    $isLicenseAction = isset($targetLicense) && isset($actionType);
    $effectiveBasePrice = isset($overridePriceIdr) ? (int) $overridePriceIdr : (int) $plan->price_idr;
    $creditAmount = isset($proratedCreditIdr) ? (int) $proratedCreditIdr : 0;
    $formattedEffectivePrice = 'Rp '.number_format($effectiveBasePrice, 0, ',', '.');
    $localizedPlanName = $plan->localizedName();
    $checkoutHeading = match (true) {
        $isLicenseAction && $actionType === 'renewal' => __('checkout.heading_renewal', ['plan' => $localizedPlanName]),
        $isLicenseAction && $actionType === 'upgrade' => __('checkout.heading_upgrade', ['plan' => $localizedPlanName]),
        default => __('checkout.heading_new', ['plan' => $localizedPlanName]),
    };
@endphp

<div data-storefront-stage-root>
{{-- Aurora Jade Compact Transactional Header --}}
<section class="hm-subpage-hero hm-subpage-hero-compact hm-aurora-stage">
    @include('storefront.partials.aurora-backdrop')
    <div class="hm-subpage-hero-inner">
        <div class="hm-subpage-breadcrumb hm-hero-enter">
            <a href="{{ $isLicenseAction ? lroute('dashboard') : lroute('pricing') }}" class="inline-flex items-center gap-1.5">
                <span aria-hidden="true">&larr;</span>
                <span>{{ $isLicenseAction ? __('checkout.back_portal') : __('checkout.back_plans') }}</span>
            </a>
        </div>

        <div class="max-w-3xl space-y-3">
            <h1 class="hm-subpage-title hm-hero-enter">
                {{ $checkoutHeading }}
            </h1>
            @if($isLicenseAction)
                <p class="hm-subpage-sub hm-hero-enter-d1">
                    {!! __('checkout.same_key_note', ['key' => '<code class="hm-hero-chip hm-hero-chip-accent font-mono-clean !py-0.5 !px-2.5 text-xs sm:text-sm">'.e($targetLicense->license_key).'</code>']) !!}
                </p>
            @else
                <p class="hm-subpage-sub hm-hero-enter-d1">
                    {{ $plan->isUnlimited() ? __('checkout.unlimited_domains') : __('checkout.active_domains_count', ['count' => $plan->max_activations]) }} · {{ $plan->isLifetime() ? __('checkout.lifetime_license') : __('checkout.yearly_license') }}
                </p>
            @endif
        </div>
    </div>
</section>

<div class="hm-sheet hm-sheet-standalone">
<section class="arc-band hm-first-band py-10 lg:py-14">
    <div class="hm-container max-w-6xl mx-auto">
        @if(session('status') || $errors->any())
            <div class="mb-6 space-y-3">
                @include('auth.partials.alerts')
            </div>
        @endif

        <form method="POST" action="{{ $isLicenseAction ? lroute('portal.licenses.checkout', ['license' => $targetLicense->id]) : lroute('checkout.store', ['plan' => $plan->slug]) }}" class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">
            @csrf
            @if($isLicenseAction)
                <input type="hidden" name="action_type" value="{{ $actionType }}">
                <input type="hidden" name="plan_slug" value="{{ $plan->slug }}">
            @endif

            {{-- Left Column: Customer Info & Payment Gateway --}}
            <div class="lg:col-span-7 space-y-6">
                <div class="hm-card hm-tx-card p-6 sm:p-8 space-y-5">
                    <div class="hm-tx-card-head">
                        <span class="hm-tx-step-num" aria-hidden="true">01</span>
                        <h2 class="hm-tx-card-title">{{ __('checkout.step1_title') }}</h2>
                    </div>

                    <div>
                        <label class="hm-auth-label" for="customer_name">{{ __('checkout.full_name') }}</label>
                        <input id="customer_name" name="customer_name" type="text" required {{ $isLicenseAction ? 'readonly' : '' }}
                               value="{{ old('customer_name', auth()->user()?->name) }}" class="arc-input hm-tx-input">
                    </div>

                    <div>
                        <label class="hm-auth-label" for="customer_email">{{ __('checkout.email_for_license') }}</label>
                        <input id="customer_email" name="customer_email" type="email" required {{ $isLicenseAction ? 'readonly' : '' }}
                               value="{{ old('customer_email', auth()->user()?->email) }}" class="arc-input hm-tx-input">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="hm-auth-label" for="customer_whatsapp">{{ __('checkout.whatsapp_optional') }}</label>
                            <input id="customer_whatsapp" name="customer_whatsapp" type="text"
                                   value="{{ old('customer_whatsapp', auth()->user()?->whatsapp) }}"
                                   placeholder="0812xxxxxxxx" class="arc-input hm-tx-input">
                        </div>
                        <div>
                            <label class="hm-auth-label" for="coupon_code">{{ __('checkout.coupon_optional') }}</label>
                            <input id="coupon_code" name="coupon_code" type="text"
                                   value="{{ old('coupon_code') }}"
                                   placeholder="{{ __('checkout.coupon_placeholder') }}" class="arc-input hm-tx-input font-mono-clean">
                        </div>
                    </div>
                </div>

                <div class="hm-card hm-tx-card p-6 sm:p-8 space-y-4">
                    <div class="hm-tx-card-head">
                        <span class="hm-tx-step-num" aria-hidden="true">02</span>
                        <h2 class="hm-tx-card-title">{{ __('checkout.step2_title') }}</h2>
                    </div>

                    @php $selectedGateway = old('gateway', $midtransReady ? 'midtrans' : 'manual_bank'); @endphp

                    <label class="hm-pay-option" id="opt-midtrans" data-selected="{{ $selectedGateway === 'midtrans' ? 'true' : 'false' }}">
                        <div class="flex items-start gap-3">
                            <input type="radio" name="gateway" value="midtrans" class="mt-1 shrink-0" {{ $selectedGateway === 'midtrans' ? 'checked' : '' }}>
                            <div class="min-w-0">
                                <div class="font-medium text-sm text-[var(--hm-fg)]">{{ __('checkout.gateway_midtrans_title') }}</div>
                                <div class="text-xs text-[var(--hm-fg-sec)] mt-1 font-normal leading-relaxed">
                                    {{ __('checkout.gateway_midtrans_desc') }}
                                </div>
                            </div>
                        </div>
                    </label>

                    <label class="hm-pay-option" id="opt-manual" data-selected="{{ $selectedGateway === 'manual_bank' ? 'true' : 'false' }}">
                        <div class="flex items-start gap-3">
                            <input type="radio" name="gateway" value="manual_bank" class="mt-1 shrink-0" {{ $selectedGateway === 'manual_bank' ? 'checked' : '' }}>
                            <div class="w-full min-w-0">
                                <div class="font-medium text-sm text-[var(--hm-fg)]">{{ __('checkout.gateway_manual_title') }}</div>
                                <div class="text-xs text-[var(--hm-fg-sec)] mt-1 font-normal leading-relaxed">
                                    {{ __('checkout.gateway_manual_desc') }}
                                </div>

                                <div id="bank-picker" class="mt-3.5 space-y-2 {{ $selectedGateway === 'manual_bank' ? '' : 'hidden' }}">
                                    <div class="text-xs font-medium text-[var(--hm-fg-sec)]">{{ __('checkout.choose_bank') }}</div>
                                    @foreach($banks as $idx => $bank)
                                        <label class="hm-bank-option">
                                            <span class="flex items-center gap-2 min-w-0">
                                                <input type="radio" name="bank_account_id" value="{{ $bank->id }}"
                                                       {{ (int) old('bank_account_id', $idx === 0 ? $bank->id : 0) === $bank->id ? 'checked' : '' }}>
                                                <strong class="font-medium text-[var(--hm-fg)]">{{ $bank->bank_name }}</strong>
                                                <span class="font-mono-clean text-[var(--hm-fg-sec)]">{{ $bank->account_number }}</span>
                                            </span>
                                            <span class="text-[var(--hm-fg-muted)] font-normal">{{ $bank->account_holder }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </label>
                </div>
            </div>

            {{-- Right Column: Sticky Aurora Summary Card --}}
            <aside class="lg:col-span-5 lg:sticky lg:top-24">
                <div class="hm-card hm-tx-card p-6 sm:p-8 space-y-5">
                    <div class="hm-tx-card-head">
                        <h2 class="hm-tx-card-title">{{ __('checkout.summary_title') }}</h2>
                    </div>

                    <div class="flex items-start justify-between gap-4 text-sm font-normal">
                        <div>
                            <div class="font-medium text-[var(--hm-fg)]">
                                @if($isLicenseAction && $actionType === 'renewal')
                                    {{ __('checkout.summary_renewal', ['plan' => $localizedPlanName]) }}
                                @elseif($isLicenseAction && $actionType === 'upgrade')
                                    {{ __('checkout.summary_upgrade', ['plan' => $localizedPlanName]) }}
                                @else
                                    {{ __('checkout.summary_new', ['plan' => $localizedPlanName]) }}
                                @endif
                            </div>
                            <div class="text-xs text-[var(--hm-fg-muted)] mt-1">
                                {{ $plan->isUnlimited() ? __('checkout.unlimited_domains') : __('checkout.active_domains_count', ['count' => $plan->max_activations]) }} · {{ $plan->isLifetime() ? __('checkout.lifetime_license') : __('checkout.yearly_license') }}
                            </div>
                        </div>
                        @php $isIntl = current_locale() !== 'id'; @endphp
                        <div class="text-right shrink-0">
                            <div class="font-medium tabular-nums text-[var(--hm-fg)]">
                                {{ $isIntl ? $plan->formattedPrice() : $plan->formattedPriceIdr() }}
                            </div>
                            @if($isIntl && (int) $plan->price_idr > 0)
                                <div class="text-[11px] tabular-nums text-[var(--hm-fg-muted)] mt-0.5">{{ $plan->formattedPriceIdr() }}</div>
                            @endif
                        </div>
                    </div>

                    @if($creditAmount > 0)
                        <div class="hm-tx-callout-ok flex items-center justify-between gap-2 tabular-nums">
                            <span>{{ __('checkout.prorated_credit') }}</span>
                            <span class="font-medium">- Rp {{ number_format($creditAmount, 0, ',', '.') }}</span>
                        </div>
                    @endif

                    <div class="border-t border-[var(--hm-border-strong)] pt-4 flex items-center justify-between gap-4">
                        <span class="text-sm font-medium text-[var(--hm-fg)]">{{ __('checkout.total_due') }}</span>
                        <div class="text-right">
                            <span class="text-2xl font-medium tabular-nums text-[var(--hm-accent-ink)]">{{ $formattedEffectivePrice }}</span>
                            @if($isIntl)
                                <div class="text-[11px] text-[var(--hm-fg-muted)] tabular-nums mt-0.5">{{ __('checkout.settled_in_idr_ref', ['usd' => $plan->formattedPriceUsd()]) }}</div>
                            @endif
                        </div>
                    </div>

                    @if($isIntl)
                        <div class="hm-tx-callout-ok font-normal">
                            {{ __('checkout.idr_settlement_notice') }}
                        </div>
                    @endif

                    <p class="text-xs text-[var(--hm-fg-muted)] leading-relaxed font-normal m-0">
                        {{ __('checkout.unique_code_hint') }}
                    </p>

                    <button type="submit" class="arc-btn-primary hm-tx-submit">{{ __('checkout.submit_btn') }}</button>

                    <div class="hm-tx-callout-muted font-normal">
                        {!! __('checkout.instant_delivery_hint') !!}
                    </div>
                </div>
            </aside>
        </form>
    </div>
</section>
</div>
</div>

<script>
(function () {
    const radios = document.querySelectorAll('input[name="gateway"]');
    const bankPicker = document.getElementById('bank-picker');
    const optMidtrans = document.getElementById('opt-midtrans');
    const optManual = document.getElementById('opt-manual');
    function sync() {
        const checked = document.querySelector('input[name="gateway"]:checked');
        if (!checked) return;
        const isManual = checked.value === 'manual_bank';
        if (bankPicker) bankPicker.classList.toggle('hidden', !isManual);
        if (optMidtrans) optMidtrans.setAttribute('data-selected', !isManual ? 'true' : 'false');
        if (optManual) optManual.setAttribute('data-selected', isManual ? 'true' : 'false');
    }
    radios.forEach(function (r) { r.addEventListener('change', sync); });
})();
</script>
@endsection

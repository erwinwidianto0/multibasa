@extends('layouts.app')

@section('title', __('checkout.page_title', ['plan' => $plan->localizedName()]))

@section('content')
@php
    $isLicenseAction = isset($targetLicense) && isset($actionType);
    $effectiveBasePrice = isset($overridePriceIdr) ? (int) $overridePriceIdr : (int) $plan->price_idr;
    $creditAmount = isset($proratedCreditIdr) ? (int) $proratedCreditIdr : 0;
    $formattedEffectivePrice = 'Rp '.number_format($effectiveBasePrice, 0, ',', '.');
    $localizedPlanName = $plan->localizedName();
@endphp
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-10">
    <div class="mb-6">
        <a href="{{ $isLicenseAction ? lroute('dashboard') : lroute('pricing') }}" class="text-sm text-slate-500 hover:text-slate-900 font-normal">
            &larr; {{ $isLicenseAction ? __('checkout.back_portal') : __('checkout.back_plans') }}
        </a>
        <h1 class="text-2xl font-medium tracking-tight text-slate-900 mt-2">
            @if($isLicenseAction && $actionType === 'renewal')
                {{ __('checkout.heading_renewal', ['plan' => $localizedPlanName]) }}
            @elseif($isLicenseAction && $actionType === 'upgrade')
                {{ __('checkout.heading_upgrade', ['plan' => $localizedPlanName]) }}
            @else
                {{ __('checkout.heading_new', ['plan' => $localizedPlanName]) }}
            @endif
        </h1>
        @if($isLicenseAction)
            <p class="text-sm text-slate-600 mt-1 font-normal">
                {!! __('checkout.same_key_note', ['key' => '<code class="font-mono-clean font-medium text-slate-900 bg-slate-100 px-2 py-0.5 rounded">'.e($targetLicense->license_key).'</code>']) !!}
            </p>
        @endif
    </div>

    <form method="POST" action="{{ $isLicenseAction ? lroute('portal.licenses.checkout', ['license' => $targetLicense->id]) : lroute('checkout.store', ['plan' => $plan->slug]) }}" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf
        @if($isLicenseAction)
            <input type="hidden" name="action_type" value="{{ $actionType }}">
            <input type="hidden" name="plan_slug" value="{{ $plan->slug }}">
        @endif
        <div class="lg:col-span-7 space-y-5">
            <div class="arc-card p-6 space-y-4">
                <h2 class="text-base font-medium text-slate-900 border-b border-slate-200 pb-3">{{ __('checkout.step1_title') }}</h2>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1" for="customer_name">{{ __('checkout.full_name') }}</label>
                    <input id="customer_name" name="customer_name" type="text" required {{ $isLicenseAction ? 'readonly' : '' }}
                           value="{{ old('customer_name', auth()->user()?->name) }}" class="arc-input {{ $isLicenseAction ? 'bg-slate-50' : '' }}">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1" for="customer_email">{{ __('checkout.email_for_license') }}</label>
                    <input id="customer_email" name="customer_email" type="email" required {{ $isLicenseAction ? 'readonly' : '' }}
                           value="{{ old('customer_email', auth()->user()?->email) }}" class="arc-input {{ $isLicenseAction ? 'bg-slate-50' : '' }}">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1" for="customer_whatsapp">{{ __('checkout.whatsapp_optional') }}</label>
                        <input id="customer_whatsapp" name="customer_whatsapp" type="text"
                               value="{{ old('customer_whatsapp', auth()->user()?->whatsapp) }}"
                               placeholder="0812xxxxxxxx" class="arc-input">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1" for="coupon_code">{{ __('checkout.coupon_optional') }}</label>
                        <input id="coupon_code" name="coupon_code" type="text"
                               value="{{ old('coupon_code') }}"
                               placeholder="{{ __('checkout.coupon_placeholder') }}" class="arc-input font-mono-clean">
                    </div>
                </div>
            </div>

            <div class="arc-card p-6 space-y-4">
                <h2 class="text-base font-medium text-slate-900 border-b border-slate-200 pb-3">{{ __('checkout.step2_title') }}</h2>

                @php $selectedGateway = old('gateway', $midtransReady ? 'midtrans' : 'manual_bank'); @endphp

                <label class="block p-4 rounded-lg border cursor-pointer transition-colors {{ $selectedGateway === 'midtrans' ? 'border-teal-600 bg-teal-50/40' : 'border-slate-200' }}" id="opt-midtrans">
                    <div class="flex items-start gap-3">
                        <input type="radio" name="gateway" value="midtrans" class="mt-1 text-teal-600 focus:ring-teal-500" {{ $selectedGateway === 'midtrans' ? 'checked' : '' }}>
                        <div>
                            <div class="font-medium text-sm text-slate-900">{{ __('checkout.gateway_midtrans_title') }}</div>
                            <div class="text-xs text-slate-600 mt-1 font-normal">
                                {{ __('checkout.gateway_midtrans_desc') }}
                            </div>
                        </div>
                    </div>
                </label>

                <label class="block p-4 rounded-lg border cursor-pointer transition-colors {{ $selectedGateway === 'manual_bank' ? 'border-teal-600 bg-teal-50/40' : 'border-slate-200' }}" id="opt-manual">
                    <div class="flex items-start gap-3">
                        <input type="radio" name="gateway" value="manual_bank" class="mt-1 text-teal-600 focus:ring-teal-500" {{ $selectedGateway === 'manual_bank' ? 'checked' : '' }}>
                        <div class="w-full">
                            <div class="font-medium text-sm text-slate-900">{{ __('checkout.gateway_manual_title') }}</div>
                            <div class="text-xs text-slate-600 mt-1 font-normal">
                                {{ __('checkout.gateway_manual_desc') }}
                            </div>

                            <div id="bank-picker" class="mt-3 space-y-2 {{ $selectedGateway === 'manual_bank' ? '' : 'hidden' }}">
                                <div class="text-xs font-medium text-slate-700">{{ __('checkout.choose_bank') }}</div>
                                @foreach($banks as $idx => $bank)
                                    <label class="flex flex-wrap items-center justify-between gap-2 p-2.5 rounded-md border border-slate-200 bg-white text-xs cursor-pointer">
                                        <span class="flex items-center gap-2">
                                            <input type="radio" name="bank_account_id" value="{{ $bank->id }}"
                                                   {{ (int) old('bank_account_id', $idx === 0 ? $bank->id : 0) === $bank->id ? 'checked' : '' }}>
                                            <strong class="font-medium text-slate-900">{{ $bank->bank_name }}</strong>
                                            <span class="font-mono-clean text-slate-600">{{ $bank->account_number }}</span>
                                        </span>
                                        <span class="text-slate-500 font-normal">{{ $bank->account_holder }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </label>
            </div>
        </div>

        <aside class="lg:col-span-5 lg:sticky lg:top-24">
            <div class="arc-card p-6 space-y-4">
                <h2 class="text-base font-medium text-slate-900 border-b border-slate-200 pb-3">{{ __('checkout.summary_title') }}</h2>
                <div class="flex items-start justify-between gap-3 text-sm font-normal">
                    <div>
                        <div class="font-medium text-slate-900">
                            @if($isLicenseAction && $actionType === 'renewal')
                                {{ __('checkout.summary_renewal', ['plan' => $localizedPlanName]) }}
                            @elseif($isLicenseAction && $actionType === 'upgrade')
                                {{ __('checkout.summary_upgrade', ['plan' => $localizedPlanName]) }}
                            @else
                                {{ __('checkout.summary_new', ['plan' => $localizedPlanName]) }}
                            @endif
                        </div>
                        <div class="text-xs text-slate-500 mt-0.5">
                            {{ $plan->isUnlimited() ? __('checkout.unlimited_domains') : __('checkout.active_domains_count', ['count' => $plan->max_activations]) }} · {{ $plan->isLifetime() ? __('checkout.lifetime_license') : __('checkout.yearly_license') }}
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="font-medium tabular-nums text-slate-900">
                            {{ is_english() ? $plan->formattedPrice('en') : $plan->formattedPriceIdr() }}
                        </div>
                        @if(is_english() && (int) $plan->price_idr > 0)
                            <div class="text-[11px] tabular-nums text-slate-500">{{ $plan->formattedPriceIdr() }}</div>
                        @endif
                    </div>
                </div>

                @if($creditAmount > 0)
                    <div class="flex items-center justify-between text-xs text-teal-800 bg-teal-50 border border-teal-200 rounded-md px-3 py-2 tabular-nums">
                        <span>{{ __('checkout.prorated_credit') }}</span>
                        <span class="font-medium">- Rp {{ number_format($creditAmount, 0, ',', '.') }}</span>
                    </div>
                @endif

                <div class="border-t border-slate-200 pt-3 flex items-center justify-between">
                    <span class="text-sm font-medium text-slate-900">{{ __('checkout.total_due') }}</span>
                    <div class="text-right">
                        <span class="text-xl font-medium tabular-nums text-teal-800">{{ $formattedEffectivePrice }}</span>
                        @if(is_english())
                            <div class="text-[11px] text-slate-500 tabular-nums">{{ __('checkout.settled_in_idr_ref', ['usd' => $plan->formattedPriceUsd()]) }}</div>
                        @endif
                    </div>
                </div>

                @if(is_english())
                    <div class="text-xs text-teal-900 bg-teal-50/70 border border-teal-200 rounded-lg p-3 font-normal leading-relaxed">
                        {{ __('checkout.idr_settlement_notice') }}
                    </div>
                @endif

                <p class="text-xs text-slate-500 leading-relaxed font-normal">
                    {{ __('checkout.unique_code_hint') }}
                </p>

                <button type="submit" class="arc-btn-primary w-full">{{ __('checkout.submit_btn') }}</button>

                <div class="text-xs text-slate-500 bg-[var(--surface-muted)] border border-[var(--border)] rounded-lg p-3 font-normal">
                    {!! __('checkout.instant_delivery_hint') !!}
                </div>
            </div>
        </aside>
    </form>
</div>

<script>
(function () {
    const radios = document.querySelectorAll('input[name="gateway"]');
    const bankPicker = document.getElementById('bank-picker');
    const optMidtrans = document.getElementById('opt-midtrans');
    const optManual = document.getElementById('opt-manual');
    function toggleCard(el, active) {
        if (!el) return;
        el.classList.toggle('border-teal-600', active);
        el.classList.toggle('bg-teal-50/40', active);
        el.classList.toggle('border-slate-200', !active);
    }
    function sync() {
        const checked = document.querySelector('input[name="gateway"]:checked');
        if (!checked) return;
        const isManual = checked.value === 'manual_bank';
        if (bankPicker) bankPicker.classList.toggle('hidden', !isManual);
        toggleCard(optMidtrans, !isManual);
        toggleCard(optManual, isManual);
    }
    radios.forEach(function (r) { r.addEventListener('change', sync); });
})();
</script>
@endsection

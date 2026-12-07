@extends('layouts.app')

@section('title', __('order.page_title', ['order' => $order->order_number]))
@section('footer_from', 'background')

@section('content')
@php
    $badgeClass = match ($order->status) {
        'paid' => 'arc-badge-ok',
        'awaiting_verification', 'pending' => 'arc-badge-warn',
        'rejected', 'expired', 'refunded' => 'arc-badge-err',
        default => '',
    };
    $statusLabel = match ($order->status) {
        'paid' => __('order.status_paid'),
        'awaiting_verification' => __('order.status_awaiting_verification'),
        'pending' => __('order.status_pending'),
        'rejected' => __('order.status_rejected'),
        'expired' => __('order.status_expired'),
        'refunded' => __('order.status_refunded'),
        default => $order->status,
    };
    $lic = $effectiveLicense ?? $order->license;
@endphp

<div data-storefront-stage-root>
{{-- Aurora Jade Order Header --}}
<section class="hm-subpage-hero hm-subpage-hero-compact hm-aurora-stage">
    @include('storefront.partials.aurora-backdrop')
    <div class="hm-subpage-hero-inner">
        <div class="hm-subpage-breadcrumb hm-hero-enter">
            <a href="{{ auth()->check() ? lroute('dashboard') : lroute('pricing') }}" class="inline-flex items-center gap-1.5">
                <span aria-hidden="true">&larr;</span>
                <span>{{ auth()->check() ? __('checkout.back_portal') : __('checkout.back_plans') }}</span>
            </a>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1.5">
                <div class="text-xs font-medium text-[var(--hm-stage-tint)] opacity-85 hm-hero-enter">
                    {{ __('order.order_number') }}
                </div>
                <h1 class="hm-subpage-title !text-2xl sm:!text-4xl font-mono-clean hm-hero-enter">
                    {{ $order->order_number }}
                </h1>
            </div>
            <span class="arc-badge {{ $badgeClass }} hm-hero-enter-d1">{{ $statusLabel }}</span>
        </div>
    </div>
</section>

<div class="hm-sheet hm-sheet-standalone">
<section class="arc-band hm-first-band py-10 lg:py-14">
    <div class="hm-container max-w-4xl mx-auto space-y-6">
        @if(session('status') || $errors->any())
            @include('auth.partials.alerts')
        @endif

        <div class="hm-card hm-tx-card p-6 sm:p-8 space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 pb-5 border-b border-[var(--hm-border-strong)] text-sm font-normal">
                <div>
                    <div class="text-xs text-[var(--hm-fg-muted)]">{{ __('order.plan_label') }}</div>
                    <div class="font-medium text-[var(--hm-fg)] mt-1">MultiBasa Pro: {{ $order->plan?->localizedName() }}</div>
                </div>
                <div>
                    <div class="text-xs text-[var(--hm-fg-muted)]">{{ __('order.method_label') }}</div>
                    <div class="font-medium text-[var(--hm-fg)] mt-1">
                        {{ $order->gateway === 'midtrans' ? __('order.method_midtrans') : __('order.method_manual') }}
                    </div>
                </div>
                <div>
                    <div class="text-xs text-[var(--hm-fg-muted)]">{{ __('order.amount_label') }}</div>
                    <div class="font-medium text-[var(--hm-accent-ink)] tabular-nums text-lg mt-0.5">{{ $order->formattedPayableIdr() }}</div>
                    @if(current_locale() !== 'id')
                        <div class="text-[11px] text-[var(--hm-fg-muted)]">{{ __('order.idr_settlement_tag') }}</div>
                    @endif
                </div>
            </div>

            @if($order->status === 'paid' && $lic)
                <div class="hm-tx-license-box space-y-3.5">
                    <div class="text-xs font-medium text-[var(--hm-accent-ink)]">{{ __('order.license_active') }}</div>
                    @if(!empty($canViewFullKey))
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <code class="font-mono-clean text-lg font-medium text-[var(--hm-fg)]" id="issued-key">{{ $lic->license_key }}</code>
                            <button type="button" class="arc-btn-secondary !py-1.5 !px-3.5 !text-xs" onclick="window.mlbsCopyText(this, document.getElementById('issued-key').textContent)">{{ __('order.copy_key') }}</button>
                        </div>
                    @else
                        <div class="space-y-1.5">
                            <code class="font-mono-clean text-base font-medium text-[var(--hm-fg)]">{{ $maskedLicenseKey }}</code>
                            <p class="text-xs text-[var(--hm-fg-sec)] font-normal m-0">{{ __('order.masked_key_hint') }}</p>
                        </div>
                    @endif
                    <div class="pt-1 flex flex-wrap gap-3">
                        <a href="{{ lroute('dashboard') }}" class="arc-btn-primary">{{ __('order.open_portal_download') }}</a>
                    </div>
                </div>
            @elseif($order->gateway === 'midtrans')
                <div class="space-y-4 font-normal">
                    <p class="text-sm text-[var(--hm-fg-sec)] m-0 leading-relaxed">
                        {{ __('order.midtrans_desc') }}
                    </p>
                    @if($order->snap_token && $midtransClientKey)
                        <button type="button" id="pay-midtrans-btn" class="arc-btn-primary">{{ __('order.pay_midtrans_btn') }}</button>
                        <script data-cfasync="false" src="{{ $midtransSnapJsUrl }}" data-client-key="{{ $midtransClientKey }}"></script>
                        <script data-cfasync="false">
                            document.getElementById('pay-midtrans-btn')?.addEventListener('click', function () {
                                if (window.snap) {
                                    window.snap.pay(@json($order->snap_token), {
                                        onSuccess: function () { window.location.reload(); },
                                        onPending: function () { window.location.reload(); },
                                        onError: function () { alert(@json(__('order.midtrans_error'))); }
                                    });
                                }
                            });
                        </script>
                    @elseif($order->payment_url)
                        <a href="{{ $order->payment_url }}" class="arc-btn-primary">{{ __('order.continue_midtrans_btn') }}</a>
                    @else
                        <div class="hm-tx-callout-warn">
                            {!! __('order.midtrans_local_hint') !!}
                        </div>
                    @endif
                </div>
            @else
                {{-- Manual Bank Transfer Instructions + Proof Upload --}}
                <div class="space-y-5">
                    @if($order->status === 'rejected' && $order->rejection_reason)
                        <div class="hm-auth-alert hm-auth-alert-err" role="alert">
                            <div><strong class="font-medium">{{ __('order.rejection_reason_label') }}</strong> {{ $order->rejection_reason }}</div>
                        </div>
                    @endif

                    <div class="hm-tx-transfer-box space-y-4">
                        <div class="text-xs font-medium text-[var(--hm-fg-muted)]">{{ __('order.transfer_instructions') }}</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm font-normal">
                            <div>
                                <div class="text-xs text-[var(--hm-fg-muted)]">{{ __('order.dest_bank') }}</div>
                                <div class="font-medium text-[var(--hm-fg)] mt-0.5">{{ $order->bankAccount?->bank_name ?? 'Bank' }}</div>
                                <div class="text-xs text-[var(--hm-fg-sec)] mt-0.5">{{ __('order.account_holder_prefix') }} {{ $order->bankAccount?->account_holder }}</div>
                            </div>
                            <div>
                                <div class="text-xs text-[var(--hm-fg-muted)]">{{ __('order.account_number') }}</div>
                                <div class="flex flex-wrap items-center gap-2 mt-0.5">
                                    <code class="font-mono-clean font-medium text-[var(--hm-fg)] text-base" id="bank-acc">{{ $order->bankAccount?->account_number }}</code>
                                    <button type="button" class="arc-btn-secondary !py-1 !px-2.5 !text-xs" onclick="window.mlbsCopyText(this, document.getElementById('bank-acc').textContent)">{{ __('js.copy_btn') }}</button>
                                </div>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-[var(--hm-border-strong)] flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="text-xs text-[var(--hm-fg-muted)] tabular-nums font-normal">{{ __('order.exact_amount_label', ['code' => $order->unique_code]) }}</div>
                                @php
                                    $formatted = number_format((int) $order->payable_amount_idr, 0, ',', '.');
                                    $prefix = substr($formatted, 0, -3);
                                    $last3 = substr($formatted, -3);
                                @endphp
                                <div class="text-2xl font-medium tabular-nums text-[var(--hm-fg)] mt-1">
                                    Rp {{ $prefix }}<span class="hm-tx-unique-code">{{ $last3 }}</span>
                                </div>
                            </div>
                            <button type="button" class="arc-btn-secondary !py-1.5 !px-3.5 !text-xs tabular-nums" onclick="window.mlbsCopyText(this, '{{ (int) $order->payable_amount_idr }}')">
                                {{ __('order.copy_amount_btn', ['amount' => (int) $order->payable_amount_idr]) }}
                            </button>
                        </div>
                    </div>

                    @if(!empty($canUploadProof))
                        <form method="POST" action="{{ lroute('orders.upload-proof', ['orderNumber' => $order->order_number]) }}" enctype="multipart/form-data" class="hm-tx-upload-form space-y-3.5">
                            @csrf
                            <h2 class="text-sm font-medium text-[var(--hm-fg)] m-0">
                                {{ $order->status === 'awaiting_verification' ? __('order.proof_sent_heading') : __('order.proof_upload_heading') }}
                            </h2>
                            <p class="text-xs text-[var(--hm-fg-sec)] font-normal m-0">{{ __('order.proof_format_hint') }}</p>
                            <input type="file" name="proof" accept=".jpg,.jpeg,.png,.webp,.pdf" required class="hm-tx-file-input">
                            <div>
                                <button type="submit" class="arc-btn-primary">{{ __('order.proof_submit_btn') }}</button>
                            </div>
                        </form>
                    @endif
                </div>
            @endif
        </div>
    </div>
</section>
</div>
</div>
@endsection

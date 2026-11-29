@extends('layouts.app')

@section('title', __('order.page_title', ['order' => $order->order_number]))

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-10 space-y-5">
    <div class="arc-card p-6">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-4">
            <div>
                <div class="text-xs text-slate-500 font-normal">{{ __('order.order_number') }}</div>
                <h1 class="text-xl font-medium font-mono-clean text-slate-900">{{ $order->order_number }}</h1>
            </div>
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
            @endphp
            <span class="arc-badge {{ $badgeClass }}">{{ $statusLabel }}</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 py-4 border-b border-slate-200 text-sm font-normal">
            <div>
                <div class="text-xs text-slate-500">{{ __('order.plan_label') }}</div>
                <div class="font-medium text-slate-900 mt-0.5">MultiBasa Pro: {{ $order->plan?->localizedName() }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-500">{{ __('order.method_label') }}</div>
                <div class="font-medium text-slate-900 mt-0.5">
                    {{ $order->gateway === 'midtrans' ? __('order.method_midtrans') : __('order.method_manual') }}
                </div>
            </div>
            <div>
                <div class="text-xs text-slate-500">{{ __('order.amount_label') }}</div>
                <div class="font-medium text-teal-800 tabular-nums text-base mt-0.5">{{ $order->formattedPayableIdr() }}</div>
                @if(is_english())
                    <div class="text-[11px] text-slate-500">{{ __('order.idr_settlement_tag') }}</div>
                @endif
            </div>
        </div>

        @php $lic = $effectiveLicense ?? $order->license; @endphp
        @if($order->status === 'paid' && $lic)
            <div class="mt-5 p-5 rounded-xl bg-teal-50/60 border border-teal-200 space-y-3">
                <div class="text-xs font-medium text-teal-900">{{ __('order.license_active') }}</div>
                @if(!empty($canViewFullKey))
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <code class="font-mono-clean text-lg font-medium text-slate-900" id="issued-key">{{ $lic->license_key }}</code>
                        <button type="button" class="arc-btn-secondary !py-1.5 !px-3 !text-xs" onclick="window.mlbsCopyText(this, document.getElementById('issued-key').textContent)">{{ __('order.copy_key') }}</button>
                    </div>
                @else
                    <div class="space-y-1.5">
                        <code class="font-mono-clean text-base font-medium text-slate-900">{{ $maskedLicenseKey }}</code>
                        <p class="text-xs text-teal-900 font-normal">{{ __('order.masked_key_hint') }}</p>
                    </div>
                @endif
                <div class="pt-1 flex flex-wrap gap-3">
                    <a href="{{ lroute('dashboard') }}" class="arc-btn-primary">{{ __('order.open_portal_download') }}</a>
                </div>
            </div>
        @elseif($order->gateway === 'midtrans')
            <div class="mt-5 space-y-3 font-normal">
                <p class="text-sm text-slate-600">
                    {{ __('order.midtrans_desc') }}
                </p>
                @if($order->snap_token && $midtransClientKey)
                    <button type="button" id="pay-midtrans-btn" class="arc-btn-primary">{{ __('order.pay_midtrans_btn') }}</button>
                    <script src="{{ $midtransSnapJsUrl }}" data-client-key="{{ $midtransClientKey }}"></script>
                    <script>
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
                    <div class="p-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-sm">
                        {!! __('order.midtrans_local_hint') !!}
                    </div>
                @endif
            </div>
        @else
            {{-- Manual Bank Transfer Instructions + Proof Upload --}}
            <div class="mt-5 space-y-5">
                @if($order->status === 'rejected' && $order->rejection_reason)
                    <div class="p-4 rounded-lg bg-red-50 border border-red-200 text-red-800 text-sm font-normal">
                        <strong class="font-medium">{{ __('order.rejection_reason_label') }}</strong> {{ $order->rejection_reason }}
                    </div>
                @endif

                <div class="p-5 rounded-xl bg-[var(--surface-muted)] border border-[var(--border)] space-y-3">
                    <div class="text-xs font-medium text-slate-500">{{ __('order.transfer_instructions') }}</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm font-normal">
                        <div>
                            <div class="text-xs text-slate-500">{{ __('order.dest_bank') }}</div>
                            <div class="font-medium text-slate-900 mt-0.5">{{ $order->bankAccount?->bank_name ?? 'Bank' }}</div>
                            <div class="text-xs text-slate-600">{{ __('order.account_holder_prefix') }} {{ $order->bankAccount?->account_holder }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-slate-500">{{ __('order.account_number') }}</div>
                            <div class="flex items-center gap-2 mt-0.5">
                                <code class="font-mono-clean font-medium text-slate-900 text-base" id="bank-acc">{{ $order->bankAccount?->account_number }}</code>
                                <button type="button" class="arc-btn-secondary !py-1 !px-2 !text-xs" onclick="window.mlbsCopyText(this, document.getElementById('bank-acc').textContent)">{{ __('js.copy_btn') }}</button>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="text-xs text-slate-500 tabular-nums font-normal">{{ __('order.exact_amount_label', ['code' => $order->unique_code]) }}</div>
                            @php
                                $formatted = number_format((int) $order->payable_amount_idr, 0, ',', '.');
                                $prefix = substr($formatted, 0, -3);
                                $last3 = substr($formatted, -3);
                            @endphp
                            <div class="text-2xl font-medium tabular-nums text-slate-900 mt-0.5">
                                Rp {{ $prefix }}<span class="bg-teal-100 text-teal-900 px-1 rounded">{{ $last3 }}</span>
                            </div>
                        </div>
                        <button type="button" class="arc-btn-secondary !py-1.5 !px-3 !text-xs tabular-nums" onclick="window.mlbsCopyText(this, '{{ (int) $order->payable_amount_idr }}')">
                            {{ __('order.copy_amount_btn', ['amount' => (int) $order->payable_amount_idr]) }}
                        </button>
                    </div>
                </div>

                @if(!empty($canUploadProof))
                    <form method="POST" action="{{ lroute('orders.upload-proof', ['orderNumber' => $order->order_number]) }}" enctype="multipart/form-data" class="p-5 rounded-xl border border-slate-200 bg-white space-y-3">
                        @csrf
                        <h2 class="text-sm font-medium text-slate-900">
                            {{ $order->status === 'awaiting_verification' ? __('order.proof_sent_heading') : __('order.proof_upload_heading') }}
                        </h2>
                        <p class="text-xs text-slate-600 font-normal">{{ __('order.proof_format_hint') }}</p>
                        <input type="file" name="proof" accept=".jpg,.jpeg,.png,.webp,.pdf" required class="arc-input">
                        <button type="submit" class="arc-btn-primary">{{ __('order.proof_submit_btn') }}</button>
                    </form>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection

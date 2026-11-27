@extends('layouts.admin')

@section('title', __('admin_orders.page_title'))
@section('page_title', __('admin_orders.page_header'))

@section('admin_content')
<div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-5">
    {{-- Top Filter Bar --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-slate-100 dark:border-slate-800/80 pb-5">
        <div>
            <h1 class="text-lg font-medium text-slate-900 dark:text-white">{{ __('admin_orders.heading') }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5">{{ __('admin_orders.subtitle') }}</p>
        </div>
        <form method="GET" action="{{ lroute('admin.orders') }}" class="flex flex-wrap items-center gap-2">
            <select name="gateway" class="arc-input !w-auto !py-1.5 text-xs">
                <option value="">{{ __('admin_orders.all_gateways') }}</option>
                <option value="midtrans" {{ $gatewayFilter === 'midtrans' ? 'selected' : '' }}>{{ __('admin_common.gateway_midtrans') }}</option>
                <option value="manual_bank" {{ $gatewayFilter === 'manual_bank' ? 'selected' : '' }}>{{ __('admin_common.manual_transfer_short') }}</option>
            </select>
            <select name="status" class="arc-input !w-auto !py-1.5 text-xs">
                <option value="">{{ __('admin_common.all_statuses') }}</option>
                <option value="awaiting_verification" {{ $statusFilter === 'awaiting_verification' ? 'selected' : '' }}>{{ __('admin_orders.status_awaiting_verification') }}</option>
                <option value="pending" {{ $statusFilter === 'pending' ? 'selected' : '' }}>{{ __('admin_orders.status_pending') }}</option>
                <option value="paid" {{ $statusFilter === 'paid' ? 'selected' : '' }}>{{ __('admin_orders.status_paid') }}</option>
                <option value="rejected" {{ $statusFilter === 'rejected' ? 'selected' : '' }}>{{ __('admin_orders.status_rejected') }}</option>
                <option value="expired" {{ $statusFilter === 'expired' ? 'selected' : '' }}>{{ __('admin_orders.status_expired') }}</option>
                <option value="refunded" {{ $statusFilter === 'refunded' ? 'selected' : '' }}>{{ __('admin_orders.status_refunded') }}</option>
            </select>
            <button type="submit" class="arc-btn-secondary !py-1.5 !px-3.5 !text-xs">{{ __('admin_common.filter') }}</button>
        </form>
    </div>

    {{-- Orders List --}}
    <div class="space-y-3.5">
        @forelse($orders as $ord)
            <div class="border border-slate-200/80 dark:border-slate-800 rounded-xl p-4 sm:p-5 bg-white dark:bg-[#151924] space-y-3.5 transition-colors hover:border-slate-300 dark:hover:border-slate-700">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono-clean font-medium text-slate-900 dark:text-white text-sm">{{ $ord->order_number }}</span>
                            <span class="arc-badge {{ $ord->status === 'paid' ? 'arc-badge-ok' : (in_array($ord->status, ['rejected', 'expired', 'refunded'], true) ? 'arc-badge-err' : 'arc-badge-warn') }}">
                                {{ $ord->localizedStatusLabel() }}
                            </span>
                            <span class="arc-badge text-[11px]">{{ $ord->gateway === 'midtrans' ? __('admin_common.gateway_midtrans') : __('admin_common.gateway_manual') }}</span>
                        </div>
                        <div class="text-xs text-slate-600 dark:text-slate-400 font-normal">
                            {{ $ord->customer_name }} · {{ $ord->customer_email }} · {{ __('admin_orders.plan_name') }} <strong class="font-medium text-slate-900 dark:text-white">{{ $ord->plan?->name }}</strong>
                            @if($ord->bankAccount)
                                · {{ __('admin_common.account_prefix') }}: {{ $ord->bankAccount->bank_name }} ({{ $ord->bankAccount->account_number }})
                            @endif
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="font-medium text-teal-800 dark:text-teal-400 text-base tabular-nums">{{ $ord->formattedPayableIdr() }}</div>
                        @if($ord->unique_code > 0)
                            <div class="text-xs text-slate-500 dark:text-slate-400 tabular-nums font-normal">{{ __('admin_orders.unique_code_line', ['code' => $ord->unique_code]) }}</div>
                        @endif
                    </div>
                </div>

                @if($ord->license)
                    <div class="text-xs bg-teal-50/70 dark:bg-teal-950/30 border border-teal-200/80 dark:border-teal-800/70 rounded-lg px-3.5 py-2 font-normal flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="text-teal-900 dark:text-teal-300 font-medium">{{ __('admin_orders.license_key_label') }}</span>
                            <code class="font-mono-clean font-medium text-slate-900 dark:text-white bg-white dark:bg-[#121620] px-2 py-0.5 rounded border border-teal-200/60 dark:border-teal-800/60 ml-1">{{ $ord->license->license_key }}</code>
                        </div>
                        <span class="text-slate-500 dark:text-slate-400 text-[11px] tabular-nums">{{ __('admin_orders.validity_prefix') }} {{ $ord->license->expires_at ? $ord->license->expires_at->locale(current_locale())->translatedFormat('d M Y') : __('admin_common.lifetime') }}</span>
                    </div>
                @endif

                <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-100 dark:border-slate-800/80">
                    <div class="flex flex-wrap items-center gap-2">
                        @if($ord->payment_proof_path)
                            <a href="{{ lroute('admin.orders.proof', ['order' => $ord->id]) }}" target="_blank" class="arc-btn-secondary !py-1.5 !px-3 !text-xs">
                                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <span>{{ __('admin_orders.view_proof_private') }}</span>
                            </a>
                        @endif
                        @if(!in_array($ord->status, ['paid', 'refunded'], true))
                            <form method="POST" action="{{ lroute('admin.orders.approve', ['order' => $ord->id]) }}" class="inline" onsubmit="return confirm(@js(__('admin_orders.approve_confirm', ['order' => $ord->order_number])));">
                                @csrf
                                <button type="submit" class="arc-btn-primary !py-1.5 !px-3.5 !text-xs shadow-xs">{{ __('admin_orders.approve_issue') }}</button>
                            </form>
                            <button type="button" class="arc-btn-danger !py-1.5 !px-3 !text-xs" onclick="openRejectModal({{ $ord->id }}, @js($ord->order_number))">
                                {{ __('admin_orders.reject_btn') }}
                            </button>
                        @endif
                    </div>
                    <div class="text-xs text-slate-500 dark:text-slate-400 tabular-nums font-normal">
                        {{ __('admin_orders.created_at', ['date' => $ord->created_at?->locale(current_locale())->translatedFormat('d M Y H:i')]) }}
                    </div>
                </div>
            </div>
        @empty
            <div class="py-12 text-center text-slate-500 dark:text-slate-400 font-normal text-sm bg-slate-50/50 dark:bg-[#151924] rounded-xl border border-dashed border-slate-200 dark:border-slate-800">
                {{ __('admin_orders.empty') }}
            </div>
        @endforelse
    </div>

    @if($orders->hasPages())
        <div class="pt-4 border-t border-slate-100 dark:border-slate-800/80">{{ $orders->links() }}</div>
    @endif
</div>

{{-- Reject Proof Modal (Arc Dialog Animation) --}}
<div id="reject-modal" class="fixed inset-0 bg-slate-950/40 backdrop-blur-xs flex items-center justify-center p-4 z-50 hidden" onclick="if(event.target === this) closeRejectModal();">
    <div class="arc-card arc-dialog-panel max-w-md w-full p-6 space-y-4 bg-white dark:bg-[#121620] shadow-xl border border-slate-200/90 dark:border-slate-800 rounded-2xl">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
            <h3 class="text-base font-medium text-slate-900 dark:text-white">{{ __('admin_orders.reject_modal_title') }}</h3>
            <button type="button" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-1" onclick="closeRejectModal()" aria-label="{{ __('admin_common.close_dialog') }}">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <p class="text-xs text-slate-500 dark:text-slate-400 font-normal" id="reject-modal-order-text">{{ __('admin_orders.reject_modal_default') }}</p>
        <form method="POST" id="reject-form" action="" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('admin_orders.reject_reason_label') }}</label>
                <textarea name="rejection_reason" required rows="3" class="arc-input" placeholder="{{ __('admin_orders.reject_placeholder') }}"></textarea>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                <button type="button" class="arc-btn-secondary !py-1.5 !px-3.5 !text-xs" onclick="closeRejectModal()">{{ __('admin_common.cancel') }}</button>
                <button type="submit" class="arc-btn-danger !py-1.5 !px-3.5 !text-xs">{{ __('admin_orders.reject_submit') }}</button>
            </div>
        </form>
    </div>
</div>

<script>
    const rejectOrderBaseUrl = @json(rtrim(lroute('admin.orders'), '/'));
    const rejectReasonTpl = @json(__('admin_orders.reject_modal_order_tpl'));
    function openRejectModal(orderId, orderNumber) {
        const modal = document.getElementById('reject-modal');
        const form = document.getElementById('reject-form');
        const desc = document.getElementById('reject-modal-order-text');
        if (!modal || !form) return;
        form.action = rejectOrderBaseUrl + "/" + orderId + "/reject";
        if (desc) desc.textContent = rejectReasonTpl.replace(':order', orderNumber);
        modal.classList.remove('hidden');
        modal.classList.add('arc-dialog-backdrop');
    }
    function closeRejectModal() {
        const modal = document.getElementById('reject-modal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('arc-dialog-backdrop');
        }
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeRejectModal();
    });
</script>
@endsection

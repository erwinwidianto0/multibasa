@extends('layouts.admin')

@section('title', __('admin_dash.page_title'))
@section('page_title', __('admin_dash.heading'))

@section('admin_content')
{{-- Page Header Banner --}}
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/80 dark:border-slate-800/80">
    <div class="space-y-1">
        <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900 dark:text-white">{{ __('admin_dash.heading') }}</h1>
        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-normal">
            {{ __('admin_dash.subtitle') }}
        </p>
    </div>
    <div class="flex items-center gap-2.5 shrink-0">
        <a href="{{ lroute('admin.orders') }}" class="arc-btn-secondary !text-xs !py-2 !px-3.5">
            {{ __('admin_dash.btn_orders') }}
        </a>
        <a href="{{ lroute('admin.releases') }}" class="arc-btn-primary !text-xs !py-2 !px-4">
            {{ __('admin_dash.btn_upload_release') }}
        </a>
    </div>
</div>

{{-- 4 KPI Bento Cards --}}
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
    <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-2">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('admin_dash.total_revenue') }}</span>
        </div>
        <div class="text-2xl font-medium text-slate-900 dark:text-white tabular-nums">Rp {{ number_format($stats['revenue_idr'], 0, ',', '.') }}</div>
        <div class="text-xs text-slate-500 dark:text-slate-400 tabular-nums font-normal flex items-center justify-between gap-2 pt-1 border-t border-slate-100 dark:border-slate-800/80">
            <span>{{ __('admin_dash.paid_orders') }}</span>
            <span class="font-medium text-slate-700 dark:text-slate-200 whitespace-nowrap shrink-0">{{ __('admin_dash.order_count', ['count' => $stats['paid_orders']]) }}</span>
        </div>
    </div>

    <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-2">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('admin_dash.transfer_queue') }}</span>
        </div>
        <div class="text-2xl font-medium tabular-nums {{ $stats['pending_manual'] > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-slate-900 dark:text-white' }}">
            {{ $stats['pending_manual'] }}
        </div>
        <div class="text-xs text-slate-500 dark:text-slate-400 font-normal flex items-center justify-between gap-2 pt-1 border-t border-slate-100 dark:border-slate-800/80">
            <span>{{ __('admin_dash.awaiting_proof') }}</span>
            @if($stats['pending_manual'] > 0)
                <span class="arc-badge arc-badge-warn !text-[10px] !py-0 whitespace-nowrap shrink-0">{{ __('admin_dash.needs_action') }}</span>
            @else
                <span class="text-slate-400 dark:text-slate-500 whitespace-nowrap shrink-0">{{ __('admin_dash.clean') }}</span>
            @endif
        </div>
    </div>

    <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-2">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('admin_dash.active_licenses') }}</span>
        </div>
        <div class="text-2xl font-medium text-slate-900 dark:text-white tabular-nums">{{ $stats['active_licenses'] }}</div>
        <div class="text-xs text-slate-500 dark:text-slate-400 font-normal flex items-center justify-between gap-2 pt-1 border-t border-slate-100 dark:border-slate-800/80">
            <span>{{ __('admin_dash.pro_verified') }}</span>
            <span class="font-medium text-slate-700 dark:text-slate-200 whitespace-nowrap shrink-0">{{ __('admin_common.active') }}</span>
        </div>
    </div>

    <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-2">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('admin_dash.connected_sites') }}</span>
        </div>
        <div class="text-2xl font-medium text-slate-900 dark:text-white tabular-nums">{{ $stats['active_domains'] }}</div>
        <div class="text-xs text-slate-500 dark:text-slate-400 font-normal flex items-center justify-between gap-2 pt-1 border-t border-slate-100 dark:border-slate-800/80">
            <span>{{ __('admin_dash.prod_staging') }}</span>
            <span class="font-medium text-slate-700 dark:text-slate-200 whitespace-nowrap shrink-0">{{ __('admin_dash.live_ping') }}</span>
        </div>
    </div>
</div>

{{-- Pending Manual Bank Transfer Queue --}}
<div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800/80 pb-4">
        <div>
            <div class="flex items-center gap-2">
                <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('admin_dash.queue_heading') }}</h2>
                @if($pendingQueue->isNotEmpty())
                    <span class="arc-badge arc-badge-warn">{{ __('admin_dash.pending_badge', ['count' => $pendingQueue->count()]) }}</span>
                @endif
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 font-normal">{{ __('admin_dash.queue_desc') }}</p>
        </div>
        <a href="{{ lroute('admin.orders', ['status' => 'awaiting_verification']) }}" class="arc-btn-secondary !py-1.5 !px-3 !text-xs self-start sm:self-auto">
            {{ __('admin_dash.all_orders') }}
        </a>
    </div>

    @if($pendingQueue->isEmpty())
        <div class="py-8 text-center space-y-2">
            <div class="w-8 h-8 rounded-full bg-slate-100 dark:bg-slate-800 flex items-center justify-center mx-auto text-slate-400">
                <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <p class="text-sm text-slate-600 dark:text-slate-300 font-medium">{{ __('admin_dash.queue_clean_title') }}</p>
            <p class="text-xs text-slate-400 dark:text-slate-500 font-normal">{{ __('admin_dash.queue_clean_desc') }}</p>
        </div>
    @else
        <div class="space-y-3">
            @foreach($pendingQueue as $ord)
                <div class="p-4 rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/60 dark:bg-[#151924] flex flex-wrap items-center justify-between gap-4 transition-colors hover:bg-slate-50 dark:hover:bg-slate-900/60">
                    <div class="space-y-1 text-sm">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono-clean font-medium text-slate-900 dark:text-white">{{ $ord->order_number }}</span>
                            <span class="arc-badge arc-badge-warn">{{ $ord->localizedStatusLabel() }}</span>
                            <span class="text-xs text-slate-500 dark:text-slate-400 font-normal">{{ __('admin_dash.plan_label', ['plan' => $ord->plan?->name]) }}</span>
                        </div>
                        <div class="text-xs text-slate-600 dark:text-slate-400 font-normal">
                            {{ $ord->customer_name }} ({{ $ord->customer_email }}) · {{ __('admin_common.account_prefix') }}: {{ $ord->bankAccount?->bank_name ?? __('admin_common.bank') }}
                        </div>
                        <div class="text-sm font-medium text-teal-800 dark:text-teal-400 tabular-nums">
                            {{ $ord->formattedPayableIdr() }}
                            <span class="text-xs font-normal text-slate-500 dark:text-slate-400 tabular-nums">{{ __('admin_dash.unique_code', ['code' => $ord->unique_code]) }}</span>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @if($ord->payment_proof_path)
                            <a href="{{ lroute('admin.orders.proof', ['order' => $ord->id]) }}" target="_blank" class="arc-btn-secondary !py-1.5 !px-3 !text-xs">
                                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <span>{{ __('admin_dash.view_proof') }}</span>
                            </a>
                        @endif
                        <form method="POST" action="{{ lroute('admin.orders.approve', ['order' => $ord->id]) }}" class="inline">
                            @csrf
                            <button type="submit" class="arc-btn-primary !py-1.5 !px-3.5 !text-xs shadow-xs">{{ __('admin_dash.approve_issue') }}</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

{{-- Recent Orders Table --}}
<div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
    <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80 pb-3">
        <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('admin_dash.recent_orders') }}</h2>
        <a href="{{ lroute('admin.orders') }}" class="text-xs text-teal-700 dark:text-teal-400 font-medium hover:underline">{{ __('admin_dash.view_all_orders') }} &rarr;</a>
    </div>
    <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-xl">
        <table class="arc-table">
            <thead>
                <tr>
                    <th>{{ __('admin_dash.col_order') }}</th>
                    <th>{{ __('admin_dash.buyer') }}</th>
                    <th>{{ __('admin_dash.col_payment') }}</th>
                    <th>{{ __('admin_dash.col_total') }}</th>
                    <th>{{ __('admin_common.status') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentOrders as $ord)
                    <tr>
                        <td class="font-mono-clean font-medium text-xs text-slate-900 dark:text-white">{{ $ord->order_number }}</td>
                        <td class="text-xs font-normal">
                            <div class="font-medium text-slate-900 dark:text-white">{{ $ord->customer_name }}</div>
                            <div class="text-slate-500 dark:text-slate-400">{{ $ord->customer_email }}</div>
                        </td>
                        <td class="text-xs font-normal text-slate-600 dark:text-slate-300">{{ $ord->gateway === 'midtrans' ? __('admin_common.gateway_midtrans') : __('admin_common.gateway_manual') }}</td>
                        <td class="tabular-nums font-medium text-xs text-slate-900 dark:text-white">{{ $ord->formattedPayableIdr() }}</td>
                        <td>
                            <span class="arc-badge {{ $ord->status === 'paid' ? 'arc-badge-ok' : (in_array($ord->status, ['rejected', 'expired', 'refunded'], true) ? 'arc-badge-err' : 'arc-badge-warn') }}">
                                {{ $ord->localizedStatusLabel() }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-6 px-3 text-center text-slate-500 dark:text-slate-400 font-normal text-xs">{{ __('admin_dash.no_orders') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

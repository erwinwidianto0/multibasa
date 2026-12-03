@extends('layouts.portal')

@section('title', __('portal.orders_page_title'))
@section('page_title', __('portal.orders_heading'))

@section('portal_content')
<div class="space-y-8">
    {{-- Page Header --}}
    <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-2xs">
        <div class="space-y-1">
            <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900 dark:text-white">{{ __('portal.orders_heading') }}</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-normal leading-relaxed">
                {{ __('portal.orders_subtitle') }}
            </p>
        </div>
        <div class="flex items-center gap-2.5 shrink-0">
            <a href="{{ lroute('pricing') }}" class="arc-btn-primary !py-2 !px-4 !text-xs">{{ __('portal.buy_license') }}</a>
        </div>
    </div>

    {{-- Orders Table Card --}}
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div class="space-y-0.5">
                <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('portal.orders_table_title') }}</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal">{{ __('portal.orders_table_sub') }}</p>
            </div>
            <span class="text-xs font-mono-clean text-slate-500 dark:text-slate-400">{{ __('portal.total_orders_count', ['count' => $orders->total()]) }}</span>
        </div>

        <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] overflow-x-auto shadow-2xs">
            <table class="arc-table">
                <thead>
                    <tr>
                        <th>{{ __('portal.col_order_number') }}</th>
                        <th>{{ __('portal.col_plan_type') }}</th>
                        <th>{{ __('portal.col_pay_method') }}</th>
                        <th>{{ __('portal.col_total_paid') }}</th>
                        <th>{{ __('portal.col_status') }}</th>
                        <th>{{ __('portal.col_order_date') }}</th>
                        <th class="text-right">{{ __('portal.col_action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $ord)
                        <tr>
                            <td class="font-mono-clean font-medium text-slate-900 dark:text-white text-xs">
                                <a href="{{ lroute('orders.show', ['orderNumber' => $ord->order_number]) }}" class="hover:text-teal-700 dark:hover:text-teal-400 hover:underline">
                                    {{ $ord->order_number }}
                                </a>
                            </td>
                            <td>
                                <div class="text-xs font-medium text-slate-800 dark:text-slate-200">{{ $ord->plan?->localizedName() ?? __('portal.pro_license_fallback') }}</div>
                                <div class="text-[10px] text-slate-500 dark:text-slate-400 uppercase font-mono-clean">
                                    {{ $ord->order_type === 'renewal' ? __('portal.ord_type_renewal') : ($ord->order_type === 'upgrade' ? __('portal.ord_type_upgrade') : __('portal.ord_type_new')) }}
                                </div>
                            </td>
                            <td class="text-xs text-slate-600 dark:text-slate-400 font-normal">
                                @if($ord->gateway === 'midtrans')
                                    <span class="inline-flex items-center gap-1">
                                        <span>Midtrans</span>
                                        <span class="text-[10px] text-slate-400 font-mono-clean">({{ __('portal.auto_tag') }})</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1">
                                        <span>{{ __('portal.bank_transfer_label') }}</span>
                                        <span class="text-[10px] text-slate-400 font-mono-clean">({{ $ord->bankAccount?->bank_name ?? 'Manual' }})</span>
                                    </span>
                                @endif
                            </td>
                            <td class="tabular-nums font-medium text-xs text-slate-900 dark:text-white">
                                {{ $ord->formattedPayableIdr() }}
                            </td>
                            <td>
                                <span class="arc-badge {{ $ord->status === 'paid' ? 'arc-badge-ok' : (in_array($ord->status, ['rejected', 'expired', 'refunded'], true) ? 'arc-badge-err' : 'arc-badge-warn') }}">
                                    {{ __('portal.ord_status_' . $ord->status) !== 'portal.ord_status_' . $ord->status ? __('portal.ord_status_' . $ord->status) : ucfirst($ord->status) }}
                                </span>
                            </td>
                            <td class="text-slate-500 dark:text-slate-400 tabular-nums font-normal text-xs">
                                {{ $ord->created_at->format((current_locale() !== 'id') ? 'M j, Y H:i' : 'd M Y H:i') }}
                            </td>
                            <td class="text-right space-x-2 text-xs">
                                <a href="{{ lroute('orders.show', ['orderNumber' => $ord->order_number]) }}" class="text-teal-700 dark:text-teal-400 font-medium hover:underline">
                                    {{ in_array($ord->status, ['pending', 'rejected'], true) ? __('portal.upload_proof') : __('portal.details') }}
                                </a>
                                @if($ord->status === 'paid')
                                    <a href="{{ lroute('portal.orders.invoice', ['order' => $ord->id]) }}" class="text-slate-700 dark:text-slate-300 font-medium hover:underline">
                                        {{ __('portal.invoice') }}
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 px-4 text-center text-slate-500 dark:text-slate-400 font-normal">
                                {{ __('portal.no_orders_recorded') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination Links --}}
        @if($orders->hasPages())
            <div class="pt-2">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

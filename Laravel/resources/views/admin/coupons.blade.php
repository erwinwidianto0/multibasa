@extends('layouts.admin')

@section('title', __('admin_coupons.page_title'))
@section('page_title', __('admin_coupons.page_header'))

@section('admin_content')
{{-- Create Promo Coupon Form Bento Card --}}
<div class="arc-bento-card p-6 bg-white space-y-4">
    <div>
        <h1 class="text-base font-medium text-slate-900">{{ __('admin_coupons.add_heading') }}</h1>
        <p class="text-xs text-slate-500 mt-0.5 font-normal">{{ __('admin_coupons.add_subtitle') }}</p>
    </div>

    <form method="POST" action="{{ lroute('admin.coupons.store') }}" class="grid grid-cols-1 sm:grid-cols-5 gap-4 pt-1">
        @csrf
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('admin_coupons.field_code') }}</label>
            <input type="text" name="code" required placeholder="PROMO25" class="arc-input font-mono-clean uppercase">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('admin_coupons.field_type') }}</label>
            <select name="discount_type" class="arc-input">
                <option value="percent">{{ __('admin_coupons.type_percent') }}</option>
                <option value="fixed">{{ __('admin_coupons.type_fixed') }}</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('admin_coupons.field_value') }}</label>
            <input type="number" name="discount_value" required min="1" placeholder="25" class="arc-input tabular-nums">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('admin_coupons.field_max_uses') }}</label>
            <input type="number" name="max_uses" value="0" min="0" class="arc-input tabular-nums">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('admin_coupons.field_expires') }}</label>
            <input type="date" name="expires_at" class="arc-input tabular-nums">
        </div>
        <div class="sm:col-span-5 pt-1">
            <button type="submit" class="arc-btn-primary !py-2 !px-4 !text-xs shadow-xs">{{ __('admin_coupons.save_btn') }}</button>
        </div>
    </form>
</div>

{{-- Coupons List Bento Card --}}
<div class="arc-bento-card p-6 bg-white space-y-4">
    <div class="border-b border-slate-100 pb-3">
        <h2 class="text-base font-medium text-slate-900">{{ __('admin_coupons.list_heading') }}</h2>
        <p class="text-xs text-slate-500 mt-0.5 font-normal">{{ __('admin_coupons.list_subtitle') }}</p>
    </div>

    <div class="overflow-x-auto border border-slate-200/80 rounded-xl">
        <table class="arc-table">
            <thead>
                <tr>
                    <th>{{ __('admin_coupons.col_code') }}</th>
                    <th>{{ __('admin_coupons.col_discount') }}</th>
                    <th>{{ __('admin_coupons.col_usage') }}</th>
                    <th>{{ __('admin_coupons.col_expiry') }}</th>
                    <th>{{ __('admin_common.status') }}</th>
                    <th class="text-right">{{ __('admin_common.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($coupons as $c)
                    <tr>
                        <td class="font-mono-clean font-medium text-xs text-slate-900">{{ $c->code }}</td>
                        <td class="tabular-nums font-medium text-xs text-teal-800">
                            {{ $c->discount_type === 'percent' ? $c->discount_value.'%' : 'Rp '.number_format($c->discount_value, 0, ',', '.') }}
                        </td>
                        <td class="tabular-nums text-xs font-normal text-slate-700">
                            {{ $c->used_count }} / {{ $c->max_uses === 0 ? __('admin_common.unlimited') : $c->max_uses }}
                        </td>
                        <td class="tabular-nums text-xs font-normal text-slate-500">
                            {{ $c->expires_at?->locale(current_locale())->translatedFormat('d M Y') ?? __('admin_common.no_limit') }}
                        </td>
                        <td>
                            <span class="arc-badge {{ $c->is_active ? 'arc-badge-ok' : '' }}">
                                {{ $c->is_active ? __('admin_common.active') : __('admin_common.inactive') }}
                            </span>
                        </td>
                        <td class="text-right space-x-1.5 whitespace-nowrap">
                            <form method="POST" action="{{ lroute('admin.coupons.toggle', ['coupon' => $c->id]) }}" class="inline">
                                @csrf
                                <button type="submit" class="arc-btn-secondary !py-1 !px-2.5 !text-xs">
                                    {{ $c->is_active ? __('admin_common.deactivate') : __('admin_common.activate') }}
                                </button>
                            </form>
                            <form method="POST" action="{{ lroute('admin.coupons.delete', ['coupon' => $c->id]) }}" class="inline" onsubmit="return confirm(@js(__('admin_coupons.delete_confirm', ['code' => $c->code])));">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="arc-btn-danger !py-1 !px-2.5 !text-xs">{{ __('admin_common.delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 px-4 text-center text-slate-500 font-normal text-xs">
                            {{ __('admin_coupons.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

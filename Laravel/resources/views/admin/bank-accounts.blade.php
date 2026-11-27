@extends('layouts.admin')

@section('title', __('admin_banks.page_title'))
@section('page_title', __('admin_banks.page_header'))

@section('admin_content')
{{-- Add Bank Account Form Bento Card --}}
<div class="arc-bento-card p-6 bg-white space-y-4">
    <div>
        <h1 class="text-base font-medium text-slate-900">{{ __('admin_banks.add_heading') }}</h1>
        <p class="text-xs text-slate-500 mt-0.5 font-normal">{{ __('admin_banks.add_subtitle') }}</p>
    </div>

    <form method="POST" action="{{ lroute('admin.bank-accounts.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
        @csrf
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('admin_banks.field_name') }}</label>
            <input type="text" name="bank_name" required placeholder="{{ __('admin_banks.ph_name') }}" class="arc-input">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('admin_banks.field_number') }}</label>
            <input type="text" name="account_number" required placeholder="8210459901" class="arc-input font-mono-clean">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('admin_banks.field_holder') }}</label>
            <input type="text" name="account_holder" required placeholder="{{ __('admin_banks.ph_holder') }}" class="arc-input">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('admin_banks.field_branch') }}</label>
            <input type="text" name="branch" placeholder="{{ __('admin_banks.ph_branch') }}" class="arc-input">
        </div>
        <div class="sm:col-span-2 pt-1">
            <button type="submit" class="arc-btn-primary !py-2 !px-4 !text-xs shadow-xs">{{ __('admin_banks.save_btn') }}</button>
        </div>
    </form>
</div>

{{-- Bank Accounts List Bento Card --}}
<div class="arc-bento-card p-6 bg-white space-y-4">
    <div class="border-b border-slate-100 pb-3">
        <h2 class="text-base font-medium text-slate-900">{{ __('admin_banks.list_heading') }}</h2>
        <p class="text-xs text-slate-500 mt-0.5 font-normal">{{ __('admin_banks.list_subtitle') }}</p>
    </div>

    <div class="overflow-x-auto border border-slate-200/80 rounded-xl">
        <table class="arc-table">
            <thead>
                <tr>
                    <th>{{ __('admin_banks.col_bank') }}</th>
                    <th>{{ __('admin_banks.col_account') }}</th>
                    <th>{{ __('admin_banks.col_holder') }}</th>
                    <th>{{ __('admin_common.status') }}</th>
                    <th class="text-right">{{ __('admin_common.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($accounts as $acc)
                    <tr>
                        <td class="font-medium text-xs text-slate-900">{{ $acc->bank_name }}</td>
                        <td class="font-mono-clean text-xs text-slate-700">{{ $acc->account_number }}</td>
                        <td class="text-xs text-slate-600 font-normal">
                            {{ $acc->account_holder }}
                            @if($acc->branch)
                                <span class="text-slate-400">· {{ $acc->branch }}</span>
                            @endif
                        </td>
                        <td>
                            <span class="arc-badge {{ $acc->is_active ? 'arc-badge-ok' : '' }}">
                                {{ $acc->is_active ? __('admin_common.active') : __('admin_common.inactive') }}
                            </span>
                        </td>
                        <td class="text-right space-x-2">
                            <form method="POST" action="{{ lroute('admin.bank-accounts.toggle', ['bankAccount' => $acc->id]) }}" class="inline">
                                @csrf
                                <button type="submit" class="arc-btn-secondary !py-1 !px-2.5 !text-xs">
                                    {{ $acc->is_active ? __('admin_common.deactivate') : __('admin_common.activate') }}
                                </button>
                            </form>
                            <form method="POST" action="{{ lroute('admin.bank-accounts.delete', ['bankAccount' => $acc->id]) }}" class="inline" onsubmit="return confirm(@js(__('admin_banks.delete_confirm', ['bank' => $acc->bank_name])));">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="arc-btn-danger !py-1 !px-2.5 !text-xs">{{ __('admin_common.delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-6 px-3 text-center text-slate-500 font-normal text-xs">
                            {{ __('admin_banks.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@extends('layouts.portal')

@section('title', __('portal.domains_page_title'))
@section('page_title', __('portal.domains_heading'))

@section('portal_content')
<div class="space-y-8">
    {{-- Page Header --}}
    <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-2xs">
        <div class="space-y-1">
            <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900 dark:text-white">{{ __('portal.domains_heading') }}</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-normal leading-relaxed">
                {{ __('portal.domains_subtitle') }}
            </p>
        </div>
        <div class="flex items-center gap-2.5 shrink-0">
            <a href="{{ lroute('portal.licenses') }}" class="arc-btn-secondary !py-2 !px-3.5 !text-xs">{{ __('portal.view_license_keys') }}</a>
            <a href="{{ lroute('pricing') }}" class="arc-btn-primary !py-2 !px-4 !text-xs">{{ __('portal.buy_license') }}</a>
        </div>
    </div>

    {{-- Domain Statistics Bento Cards --}}
    @php
        $totalDomains = $activations->count();
        $prodDomains = $activations->where('is_local', false)->count();
        $localDomains = $activations->where('is_local', true)->count();
    @endphp
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-5 space-y-1.5 shadow-2xs">
            <div class="flex items-center justify-between text-slate-500 dark:text-slate-400 text-xs font-normal">
                <span>{{ __('portal.kpi_total_domains') }}</span>
                <span class="w-2 h-2 rounded-full {{ $totalDomains > 0 ? 'bg-teal-500' : 'bg-slate-300 dark:bg-slate-700' }}"></span>
            </div>
            <div class="text-2xl font-mono-clean font-medium text-slate-900 dark:text-white tabular-nums">{{ $totalDomains }}</div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 font-normal">{{ __('portal.kpi_total_domains_sub') }}</div>
        </div>

        <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-5 space-y-1.5 shadow-2xs">
            <div class="flex items-center justify-between text-slate-500 dark:text-slate-400 text-xs font-normal">
                <span>{{ __('portal.kpi_prod_domains') }}</span>
                <span class="w-2 h-2 rounded-full {{ $prodDomains > 0 ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-700' }}"></span>
            </div>
            <div class="text-2xl font-mono-clean font-medium text-slate-900 dark:text-white tabular-nums">{{ $prodDomains }}</div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 font-normal">{{ __('portal.kpi_prod_domains_sub') }}</div>
        </div>

        <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-5 space-y-1.5 shadow-2xs">
            <div class="flex items-center justify-between text-slate-500 dark:text-slate-400 text-xs font-normal">
                <span>{{ __('portal.kpi_local_domains') }}</span>
                <span class="w-2 h-2 rounded-full {{ $localDomains > 0 ? 'bg-blue-500' : 'bg-slate-300 dark:bg-slate-700' }}"></span>
            </div>
            <div class="text-2xl font-mono-clean font-medium text-slate-900 dark:text-white tabular-nums">{{ $localDomains }}</div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 font-normal">{{ __('portal.kpi_local_domains_sub') }}</div>
        </div>
    </div>

    {{-- Main Activations Table --}}
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div class="space-y-0.5">
                <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('portal.active_domains_inventory') }}</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal">{{ __('portal.active_domains_inventory_sub') }}</p>
            </div>
            <span class="text-xs font-mono-clean text-slate-500 dark:text-slate-400">{{ __('portal.total_domains_count', ['count' => $activations->count()]) }}</span>
        </div>

        <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] overflow-x-auto shadow-2xs">
            <table class="arc-table">
                <thead>
                    <tr>
                        <th>{{ __('portal.col_site_domain') }}</th>
                        <th>{{ __('portal.col_environment') }}</th>
                        <th>{{ __('portal.col_license_plan') }}</th>
                        <th>{{ __('portal.col_license_key') }}</th>
                        <th>{{ __('portal.col_plugin_version') }}</th>
                        <th>{{ __('portal.col_last_seen') }}</th>
                        <th class="text-right">{{ __('portal.col_action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($activations as $act)
                        <tr>
                            <td class="font-mono-clean font-medium text-slate-900 dark:text-white text-xs">
                                <a href="http://{{ $act->domain }}" target="_blank" rel="noopener noreferrer" class="hover:text-teal-700 dark:hover:text-teal-400 hover:underline flex items-center gap-1.5">
                                    <span>{{ $act->domain }}</span>
                                    <svg class="w-3 h-3 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                                    </svg>
                                </a>
                            </td>
                            <td>
                                <span class="arc-badge {{ $act->is_local ? 'arc-badge-accent' : '' }}">
                                    {{ $act->is_local ? __('portal.env_local') : __('portal.env_prod') }}
                                </span>
                            </td>
                            <td class="text-xs text-slate-700 dark:text-slate-300">
                                {{ $act->license?->plan?->localizedName() ?? 'Pro' }}
                            </td>
                            <td class="font-mono-clean text-xs text-slate-500 dark:text-slate-400">
                                {{ substr($act->license?->license_key ?? '', 0, 14) }}...
                            </td>
                            <td class="font-mono-clean text-xs">v{{ $act->plugin_version }}</td>
                            <td class="text-slate-500 dark:text-slate-400 tabular-nums font-normal text-xs">
                                {{ $act->last_seen_at?->format((current_locale() !== 'id') ? 'M j, Y H:i' : 'd M Y H:i') ?? '-' }}
                            </td>
                            <td class="text-right">
                                <form method="POST" action="{{ lroute('portal.activations.revoke', ['activation' => $act->id]) }}" class="inline" onsubmit="return confirm(this.dataset.confirm);" data-confirm="{{ __('portal.confirm_revoke_domain_slot', ['domain' => $act->domain]) }}">
                                    @csrf
                                    <button type="submit" class="arc-btn-danger !py-1 !px-2.5 !text-xs">{{ __('portal.detach_domain_btn') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 px-4 text-center text-slate-500 dark:text-slate-400 font-normal">
                                {{ __('portal.no_domains_connected') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Setup Guide Card --}}
    <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-6 sm:p-7 space-y-4 shadow-2xs">
        <div class="space-y-1">
            <h3 class="text-sm font-medium text-slate-900 dark:text-white">{{ __('portal.domain_guide_title') }}</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 font-normal">
                {{ __('portal.domain_guide_sub') }}
            </p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
            <div class="p-4 rounded-xl border border-slate-100 dark:border-slate-800/80 bg-slate-50/60 dark:bg-[#151924] space-y-1.5">
                <div class="font-medium text-teal-800 dark:text-teal-400 font-mono-clean">{{ __('portal.domain_step_1_title') }}</div>
                <p class="text-slate-600 dark:text-slate-400 font-normal">
                    {!! __('portal.domain_step_1_desc', ['url' => lroute('portal.licenses')]) !!}
                </p>
            </div>
            <div class="p-4 rounded-xl border border-slate-100 dark:border-slate-800/80 bg-slate-50/60 dark:bg-[#151924] space-y-1.5">
                <div class="font-medium text-teal-800 dark:text-teal-400 font-mono-clean">{{ __('portal.domain_step_2_title') }}</div>
                <p class="text-slate-600 dark:text-slate-400 font-normal">
                    {!! __('portal.domain_step_2_desc') !!}
                </p>
            </div>
            <div class="p-4 rounded-xl border border-slate-100 dark:border-slate-800/80 bg-slate-50/60 dark:bg-[#151924] space-y-1.5">
                <div class="font-medium text-teal-800 dark:text-teal-400 font-mono-clean">{{ __('portal.domain_step_3_title') }}</div>
                <p class="text-slate-600 dark:text-slate-400 font-normal">
                    {!! __('portal.domain_step_3_desc') !!}
                </p>
            </div>
        </div>
    </div>
</div>
@endsection

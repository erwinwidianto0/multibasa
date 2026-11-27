@extends('layouts.admin')

@section('title', __('admin_licenses.page_title'))
@section('page_title', __('admin_licenses.page_header'))

@section('admin_content')
@php
    $tab = ($activeTab ?? 'pro') === 'free' ? 'free' : 'pro';
    $downloadsLastAt = null;
    if (!empty($freeKpis['downloads_last_at'])) {
        try {
            $downloadsLastAt = \Illuminate\Support\Carbon::parse((string) $freeKpis['downloads_last_at']);
        } catch (\Throwable) {
            $downloadsLastAt = null;
        }
    }
    $hasFreeFilters = ($freeSearch ?? '') !== '' || ($freeStatusFilter ?? '') !== '' || ($freeEnvFilter ?? '') !== '' || ($freeVersionFilter ?? '') !== '';
@endphp

<div class="space-y-6">
    {{-- Segmented Navigation Bar: Paid Pro Licenses vs Opt-In Free Installations --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <nav class="arc-segmented-control overflow-x-auto max-w-full shrink-0" role="tablist" aria-label="{{ __('admin_licenses.tablist_aria') }}">
            <a href="{{ lroute('admin.licenses', ['tab' => 'pro']) }}"
               role="tab"
               aria-selected="{{ $tab === 'pro' ? 'true' : 'false' }}"
               class="arc-segmented-control-item {{ $tab === 'pro' ? 'active' : '' }}">
                <span>{{ __('admin_licenses.hint_pro_tab') }}</span>
                <span class="ml-1.5 text-[11px] opacity-75 tabular-nums">{{ number_format((int) ($proTotalCount ?? 0)) }}</span>
            </a>
            <a href="{{ lroute('admin.licenses', ['tab' => 'free']) }}"
               role="tab"
               aria-selected="{{ $tab === 'free' ? 'true' : 'false' }}"
               class="arc-segmented-control-item {{ $tab === 'free' ? 'active' : '' }}">
                <span>{{ __('admin_licenses.hint_free_tab') }}</span>
                <span class="ml-1.5 text-[11px] opacity-75 tabular-nums">{{ number_format((int) ($freeTotalCount ?? 0)) }}</span>
            </a>
        </nav>

        <div class="text-xs text-slate-500 dark:text-slate-400 font-normal">
            @if($tab === 'free')
                {{ __('admin_licenses.free_note') }}
            @else
                {{ __('admin_licenses.pro_note') }}
            @endif
        </div>
    </div>

    @if($tab === 'pro')
        {{-- Issue License Form Bento Card --}}
        <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
            <div>
                <h1 class="text-base font-medium text-slate-900 dark:text-white">{{ __('admin_licenses.issue_heading') }}</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 font-normal">{{ __('admin_licenses.issue_sub') }}</p>
            </div>

            <form method="POST" action="{{ lroute('admin.licenses.issue') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('admin_licenses.field_name') }}</label>
                    <input type="text" name="customer_name" required placeholder="{{ __('admin_licenses.ph_name') }}" class="arc-input">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('admin_licenses.field_email') }}</label>
                    <input type="email" name="customer_email" required placeholder="{{ __('admin_licenses.ph_email') }}" class="arc-input">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('admin_licenses.field_plan') }}</label>
                    <select name="plan_id" id="admin-issue-plan" class="arc-input">
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}" data-lifetime="{{ $plan->isLifetime() ? '1' : '0' }}">
                                {{ $plan->name }} ({{ $plan->isUnlimited() ? __('admin_common.unlimited') : $plan->max_activations.' '.__('admin_licenses.domain_suffix') }} · {{ $plan->isLifetime() ? __('admin_licenses.cycle_lifetime') : __('admin_licenses.cycle_yearly') }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('admin_licenses.field_days') }}</label>
                    <input type="number" name="expires_days" id="admin-issue-days" value="365" min="0" class="arc-input tabular-nums">
                </div>
                <div class="sm:col-span-2 pt-1">
                    <button type="submit" class="arc-btn-primary !py-2 !px-4 !text-xs shadow-xs">{{ __('admin_licenses.issue_btn') }}</button>
                </div>
            </form>
            <script>
                (function () {
                    var sel = document.getElementById('admin-issue-plan');
                    var days = document.getElementById('admin-issue-days');
                    if (!sel || !days) return;
                    function syncDays() {
                        var opt = sel.options[sel.selectedIndex];
                        if (!opt) return;
                        days.value = opt.getAttribute('data-lifetime') === '1' ? '0' : '365';
                    }
                    sel.addEventListener('change', syncDays);
                    syncDays();
                })();
            </script>
        </div>

        {{-- License List & Activation Management Bento Card --}}
        <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-4">
                <div>
                    <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('admin_licenses.list_heading') }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 font-normal">{{ __('admin_licenses.list_sub') }}</p>
                </div>

                <form method="GET" action="{{ lroute('admin.licenses') }}" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="tab" value="pro">
                    <input type="search" name="q" value="{{ $search ?? '' }}" placeholder="{{ __('admin_licenses.search_ph') }}" class="arc-input !w-48 sm:!w-56 !py-1.5 !text-xs">
                    <select name="status" class="arc-input !w-auto !py-1.5 !text-xs">
                        <option value="">{{ __('admin_common.all_statuses') }}</option>
                        <option value="active" {{ ($statusFilter ?? '') === 'active' ? 'selected' : '' }}>{{ __('admin_licenses.active') }}</option>
                        <option value="expired" {{ ($statusFilter ?? '') === 'expired' ? 'selected' : '' }}>{{ __('admin_licenses.expired') }}</option>
                        <option value="revoked" {{ ($statusFilter ?? '') === 'revoked' ? 'selected' : '' }}>{{ __('admin_licenses.revoked') }}</option>
                    </select>
                    <select name="plan_id" class="arc-input !w-auto !py-1.5 !text-xs">
                        <option value="0">{{ __('admin_licenses.all_plans') }}</option>
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}" {{ (int) ($planFilter ?? 0) === (int) $plan->id ? 'selected' : '' }}>{{ $plan->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="arc-btn-secondary !py-1.5 !px-3.5 !text-xs">{{ __('admin_common.search_btn') }}</button>
                </form>
            </div>

            <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-xl">
                <table class="arc-table">
                    <thead>
                        <tr>
                            <th>{{ __('admin_licenses.col_key') }}</th>
                            <th>{{ __('admin_licenses.col_owner_plan') }}</th>
                            <th>{{ __('admin_licenses.col_quota_domains') }}</th>
                            <th>{{ __('admin_common.status') }}</th>
                            <th class="text-right">{{ __('admin_common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($licenses as $lic)
                            @php
                                $activeCount = $lic->activeActivations->count();
                            @endphp
                            <tr class="align-top">
                                <td>
                                    <code class="font-mono-clean font-medium text-xs text-slate-900 dark:text-slate-100 bg-slate-100 dark:bg-slate-800 px-2 py-0.5 rounded border border-slate-200/70 dark:border-slate-700">{{ $lic->license_key }}</code>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5 tabular-nums font-normal">
                                        {{ __('admin_licenses.valid_until', ['date' => $lic->expires_at ? $lic->expires_at->locale(current_locale())->translatedFormat('d M Y') : __('admin_licenses.lifetime_full')]) }}
                                    </div>
                                </td>
                                <td class="text-xs font-normal">
                                    <div class="font-medium text-slate-900 dark:text-white">{{ $lic->user?->name }}</div>
                                    <div class="text-slate-500 dark:text-slate-400">{{ $lic->user?->email }}</div>
                                    <div class="mt-1"><span class="arc-badge">{{ $lic->plan?->name }}</span></div>
                                </td>
                                <td class="text-xs space-y-2 font-normal">
                                    <div class="flex flex-wrap items-center gap-1.5 tabular-nums">
                                        <span class="font-medium text-slate-900 dark:text-white">
                                            {{ $activeCount }} / {{ $lic->isUnlimited() ? __('admin_common.unlimited') : $lic->max_activations }}
                                        </span>
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ __('admin_licenses.connected_domains') }}</span>
                                    </div>

                                    @if($lic->activeActivations->isEmpty())
                                        <div class="text-[11px] text-slate-400 dark:text-slate-500">{{ __('admin_licenses.no_sites') }}</div>
                                    @else
                                        <div class="space-y-1.5">
                                            @foreach($lic->activeActivations as $act)
                                                <div class="flex flex-wrap items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg border border-slate-200/80 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/50">
                                                    <div>
                                                        <span class="font-mono-clean font-medium text-slate-900 dark:text-slate-100 text-xs">{{ $act->domain }}</span>
                                                        <span class="arc-badge {{ $act->is_local ? 'arc-badge-accent' : '' }} !text-[10px] !py-0 ml-1">
                                                            {{ $act->is_local ? __('admin_common.local') : __('admin_common.production') }}
                                                        </span>
                                                        <div class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums mt-0.5">
                                                            v{{ $act->plugin_version }} · WP {{ $act->wp_version ?? '-' }} · {{ __('admin_licenses.ping_prefix', ['date' => $act->last_seen_at?->locale(current_locale())->translatedFormat('d M H:i') ?? '-']) }}
                                                        </div>
                                                    </div>
                                                    <form method="POST" action="{{ lroute('admin.activations.revoke', ['activation' => $act->id]) }}" class="inline" onsubmit="return confirm(@js(__('admin_licenses.release_confirm', ['domain' => $act->domain])));">
                                                        @csrf
                                                        <button type="submit" class="arc-btn-danger !py-0.5 !px-2 !text-xs">{{ __('admin_licenses.release_btn') }}</button>
                                                    </form>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <span class="arc-badge {{ $lic->isUsable() ? 'arc-badge-ok' : 'arc-badge-err' }}">
                                        {{ $lic->isRevoked() ? 'revoked' : ($lic->isExpired() ? 'expired' : 'active') }}
                                    </span>
                                </td>
                                <td class="text-right space-y-2">
                                    <form method="POST" action="{{ lroute('admin.licenses.status', ['license' => $lic->id]) }}" class="inline" onsubmit="return confirm(@js(__('admin_licenses.status_confirm', ['key' => $lic->license_key])));">
                                        @csrf
                                        <input type="hidden" name="status" value="{{ $lic->status === 'active' ? 'revoked' : 'active' }}">
                                        <button type="submit" class="arc-btn-secondary !py-1 !px-2.5 !text-xs">
                                            {{ $lic->status === 'active' ? __('admin_licenses.revoke') : __('admin_common.activate') }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 px-4 text-center text-slate-500 dark:text-slate-400 font-normal text-xs">
                                    {{ __('admin_licenses.empty_pro') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($licenses->hasPages())
                <div class="pt-3 border-t border-slate-100 dark:border-slate-800">{{ $licenses->links() }}</div>
            @endif
        </div>
    @else
        {{-- KPI Summary Bento Grid for Free Installations & Anonymous Downloads --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-1.5">
                <span class="text-xs font-medium text-teal-700 dark:text-teal-400">{{ __('admin_licenses.free_active_title') }}</span>
                <div class="text-2xl font-medium text-slate-900 dark:text-white tabular-nums">
                    {{ number_format((int) ($freeKpis['active_count'] ?? 0)) }}
                </div>
                <div class="text-xs text-slate-500 dark:text-slate-400 font-normal">
                    {{ __('admin_licenses.free_active_sub') }}
                </div>
            </div>

            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-1.5">
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('admin_licenses.free_prod_local') }}</span>
                <div class="text-2xl font-medium text-slate-900 dark:text-white tabular-nums">
                    {{ number_format((int) ($freeKpis['production_count'] ?? 0)) }}
                    <span class="text-sm font-normal text-slate-400">/</span>
                    <span class="text-lg font-medium text-slate-600 dark:text-slate-300">{{ number_format((int) ($freeKpis['local_count'] ?? 0)) }}</span>
                </div>
                <div class="text-xs text-slate-500 dark:text-slate-400 font-normal tabular-nums">
                    {{ __('admin_licenses.free_prod_local_sub', ['prod' => (int) ($freeKpis['production_count'] ?? 0), 'local' => (int) ($freeKpis['local_count'] ?? 0)]) }}
                </div>
            </div>

            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-1.5">
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('admin_licenses.free_dl_title') }}</span>
                <div class="text-2xl font-medium text-slate-900 dark:text-white tabular-nums">
                    {{ number_format((int) ($freeKpis['downloads_total'] ?? 0)) }}
                </div>
                <div class="text-xs text-slate-500 dark:text-slate-400 font-normal tabular-nums">
                    {{ $downloadsLastAt ? __('admin_licenses.free_dl_last', ['date' => $downloadsLastAt->locale(current_locale())->translatedFormat('d M Y H:i')]) : __('admin_licenses.free_dl_none') }}
                </div>
            </div>

            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-1.5">
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('admin_licenses.free_conv_title') }}</span>
                <div class="text-2xl font-medium text-slate-900 dark:text-white tabular-nums">
                    {{ number_format((int) ($freeKpis['upgraded_count'] ?? 0)) }}
                </div>
                <div class="text-xs text-slate-500 dark:text-slate-400 font-normal">
                    {{ __('admin_licenses.free_conv_sub') }}
                </div>
            </div>
        </div>

        {{-- WordPress.org Compliance Transparency Banner --}}
        <div class="arc-bento-card px-4 py-3 bg-teal-50/60 dark:bg-teal-950/25 border-teal-200/70 dark:border-teal-800/60 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
            <div class="text-teal-900 dark:text-teal-200 font-normal">
                {!! __('admin_licenses.compliance_html') !!}
            </div>
        </div>

        {{-- Free Installations Table Card --}}
        <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-4">
                <div>
                    <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('admin_licenses.free_list_heading') }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 font-normal">{{ __('admin_licenses.free_list_sub') }}</p>
                </div>

                <form method="GET" action="{{ lroute('admin.licenses') }}" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="tab" value="free">
                    <input type="search" name="fq" value="{{ $freeSearch ?? '' }}" placeholder="{{ __('admin_licenses.free_search_ph') }}" class="arc-input !w-44 sm:!w-52 !py-1.5 !text-xs">
                    <select name="fstatus" class="arc-input !w-auto !py-1.5 !text-xs">
                        <option value="">{{ __('admin_common.all_statuses') }}</option>
                        <option value="active" {{ ($freeStatusFilter ?? '') === 'active' ? 'selected' : '' }}>{{ __('admin_licenses.active') }}</option>
                        <option value="upgraded" {{ ($freeStatusFilter ?? '') === 'upgraded' ? 'selected' : '' }}>{{ __('admin_licenses.upgraded_pro') }}</option>
                        <option value="inactive" {{ ($freeStatusFilter ?? '') === 'inactive' ? 'selected' : '' }}>{{ __('admin_licenses.inactive') }}</option>
                    </select>
                    <select name="fenv" class="arc-input !w-auto !py-1.5 !text-xs">
                        <option value="">{{ __('admin_licenses.all_envs') }}</option>
                        <option value="production" {{ ($freeEnvFilter ?? '') === 'production' ? 'selected' : '' }}>{{ __('admin_licenses.env_prod') }}</option>
                        <option value="local" {{ ($freeEnvFilter ?? '') === 'local' ? 'selected' : '' }}>{{ __('admin_licenses.env_local') }}</option>
                    </select>
                    <select name="fversion" class="arc-input !w-auto !py-1.5 !text-xs">
                        <option value="">{{ __('admin_licenses.all_versions') }}</option>
                        @foreach($freeVersions ?? [] as $ver)
                            <option value="{{ $ver }}" {{ ($freeVersionFilter ?? '') === $ver ? 'selected' : '' }}>v{{ $ver }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="arc-btn-secondary !py-1.5 !px-3.5 !text-xs">{{ __('admin_common.filter') }}</button>
                    @if($hasFreeFilters)
                        <a href="{{ lroute('admin.licenses', ['tab' => 'free']) }}" class="arc-btn-ghost !py-1.5 !px-2.5 !text-xs">{{ __('admin_common.reset') }}</a>
                    @endif
                </form>
            </div>

            <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-xl">
                <table class="arc-table">
                    <thead>
                        <tr>
                            <th>{{ __('admin_licenses.col_free_domain') }}</th>
                            <th>{{ __('admin_licenses.col_free_stack') }}</th>
                            <th>{{ __('admin_licenses.col_free_lang_ai') }}</th>
                            <th>{{ __('admin_licenses.col_free_status') }}</th>
                            <th class="text-right">{{ __('admin_common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($freeInstallations as $inst)
                            @php
                                $statusBadgeClass = match ($inst->status) {
                                    \App\Models\FreeInstallation::STATUS_ACTIVE => 'arc-badge-ok',
                                    \App\Models\FreeInstallation::STATUS_UPGRADED => 'arc-badge-accent',
                                    default => '',
                                };
                            @endphp
                            <tr class="align-top">
                                <td class="text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-mono-clean font-medium text-slate-900 dark:text-white">{{ $inst->domain }}</span>
                                        <span class="arc-badge {{ $inst->is_local ? 'arc-badge-accent' : '' }} !text-[10px] !py-0">
                                            {{ $inst->is_local ? __('admin_common.local') : __('admin_common.production') }}
                                        </span>
                                        <span class="arc-badge !text-[10px] !py-0">
                                            {{ strtoupper((string) $inst->edition) }}
                                        </span>
                                    </div>
                                    <div class="text-[11px] text-slate-400 dark:text-slate-500 font-mono-clean mt-1">
                                        #{{ substr((string) $inst->site_hash, 0, 12) }}
                                    </div>
                                </td>
                                <td class="text-xs text-slate-700 dark:text-slate-300 tabular-nums font-normal">
                                    <div class="font-medium text-slate-900 dark:text-white">MultiBasa v{{ $inst->plugin_version }}</div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                        WP {{ $inst->wp_version ?: '-' }} · PHP {{ $inst->php_version ?: '-' }}
                                    </div>
                                </td>
                                <td class="text-xs text-slate-700 dark:text-slate-300 font-normal">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="arc-badge">{{ $inst->ai_provider ?: __('admin_licenses.provider_unset') }}</span>
                                    </div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 tabular-nums">
                                        {{ $inst->default_locale ?: '-' }} · {{ __('admin_licenses.free_target_count', ['count' => (int) $inst->target_locales_count]) }}
                                    </div>
                                </td>
                                <td class="text-xs font-normal">
                                    <span class="arc-badge {{ $statusBadgeClass }}">
                                        {{ $inst->status }}
                                    </span>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums mt-1.5">
                                        {{ __('admin_licenses.free_first_seen', ['date' => $inst->first_seen_at?->locale(current_locale())->translatedFormat('d M Y') ?? '-']) }}
                                    </div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">
                                        {{ __('admin_licenses.ping_prefix', ['date' => $inst->last_seen_at?->locale(current_locale())->translatedFormat('d M Y H:i') ?? '-']) }}
                                    </div>
                                </td>
                                <td class="text-right">
                                    <form method="POST" action="{{ lroute('admin.licenses.free.delete', ['freeInstallation' => $inst->id]) }}" class="inline" onsubmit="return confirm(@js(__('admin_licenses.free_delete_confirm', ['domain' => $inst->domain])));">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="arc-btn-danger !py-1 !px-2.5 !text-xs">{{ __('admin_common.delete') }}</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 px-4 text-center text-slate-500 dark:text-slate-400 font-normal text-xs">
                                    {{ __('admin_licenses.empty_free') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($freeInstallations->hasPages())
                <div class="pt-3 border-t border-slate-100 dark:border-slate-800">{{ $freeInstallations->links() }}</div>
            @endif
        </div>
    @endif
</div>
@endsection

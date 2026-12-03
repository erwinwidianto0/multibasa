@extends('layouts.portal')

@section('title', __('portal.dash_page_title'))
@section('page_title', __('portal.dash_heading'))

@section('portal_content')
<div class="space-y-8" id="summary">
    {{-- Header Profile & Actions --}}
    <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-2xs">
        <div class="space-y-1">
            <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900 dark:text-white">{{ __('portal.dash_welcome', ['name' => $user->name]) }}</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-normal leading-relaxed">
                {{ __('portal.dash_subtitle') }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            @if(!empty($whatsappSupport))
                <a href="https://wa.me/{{ $whatsappSupport }}?text={{ urlencode(__('portal.wa_help_prefill', ['email' => $user->email])) }}"
                   target="_blank" rel="noopener noreferrer" class="arc-btn-secondary !py-2 !px-3.5 !text-xs flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.312.045-.697.073-2.146-.525-1.745-.722-2.882-2.484-2.969-2.599-.087-.116-.708-.94-0.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.007c.106.005.249-.04.39.299.144.347.491 1.2.534 1.287.043.087.072.188.014.303-.058.116-.087.188-.173.289l-.26.303c-.087.087-.179.182-.077.357.101.174.453.747.971 1.209.668.594 1.232.781 1.406.868.174.087.275.072.376-.044.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.203c.043.072.043.419-.101.824z"/>
                    </svg>
                    <span>{{ __('portal.wa_support') }}</span>
                </a>
            @endif
            <a href="{{ lroute('pricing') }}" class="arc-btn-primary !py-2 !px-4 !text-xs">{{ __('portal.buy_license') }}</a>
        </div>
    </div>

    {{-- Top Bento KPI Cards (Arc metric-card pattern) --}}
    @php
        $activeLicensesCount = $licenses->filter(fn($l) => $l->isUsable())->count();
        $totalActivationsCount = $licenses->sum(fn($l) => $l->activeActivations->count());
        $paidOrdersCount = $orders->where('status', 'paid')->count();
    @endphp
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <a href="{{ lroute('portal.licenses') }}" class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-5 space-y-1.5 block hover:border-teal-500/50 transition-all shadow-2xs group">
            <div class="flex items-center justify-between text-slate-500 dark:text-slate-400 text-xs font-normal">
                <span class="group-hover:text-teal-700 dark:group-hover:text-teal-300 font-medium transition-colors">{{ __('portal.kpi_active_licenses') }}</span>
                <span class="w-2 h-2 rounded-full {{ $activeLicensesCount > 0 ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-700' }}"></span>
            </div>
            <div class="text-2xl font-mono-clean font-medium text-slate-900 dark:text-white tabular-nums">{{ $activeLicensesCount }}</div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 font-normal">{{ __('portal.kpi_total_licenses', ['count' => $licenses->count()]) }} &rarr;</div>
        </a>

        <a href="{{ lroute('portal.domains') }}" class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-5 space-y-1.5 block hover:border-teal-500/50 transition-all shadow-2xs group">
            <div class="flex items-center justify-between text-slate-500 dark:text-slate-400 text-xs font-normal">
                <span class="group-hover:text-teal-700 dark:group-hover:text-teal-300 font-medium transition-colors">{{ __('portal.kpi_connected_domains') }}</span>
                <span class="w-2 h-2 rounded-full {{ $totalActivationsCount > 0 ? 'bg-teal-500' : 'bg-slate-300 dark:bg-slate-700' }}"></span>
            </div>
            <div class="text-2xl font-mono-clean font-medium text-slate-900 dark:text-white tabular-nums">{{ $totalActivationsCount }}</div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 font-normal">{{ __('portal.kpi_synced_sites') }} &rarr;</div>
        </a>

        <a href="{{ lroute('portal.orders') }}" class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-5 space-y-1.5 block hover:border-teal-500/50 transition-all shadow-2xs group">
            <div class="flex items-center justify-between text-slate-500 dark:text-slate-400 text-xs font-normal">
                <span class="group-hover:text-teal-700 dark:group-hover:text-teal-300 font-medium transition-colors">{{ __('portal.kpi_paid_orders') }}</span>
                <span class="w-2 h-2 rounded-full {{ $paidOrdersCount > 0 ? 'bg-blue-500' : 'bg-slate-300 dark:bg-slate-700' }}"></span>
            </div>
            <div class="text-2xl font-mono-clean font-medium text-slate-900 dark:text-white tabular-nums">{{ $paidOrdersCount }}</div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 font-normal">{{ __('portal.kpi_official_invoices') }} &rarr;</div>
        </a>
    </div>

    {{-- Latest Release Card (If Usable License Exists) --}}
    @php
        $primaryUsableLicense = $licenses->first(fn($l) => $l->isUsable());
    @endphp
    @if($latestRelease && $primaryUsableLicense)
        <div class="border border-teal-200/80 dark:border-teal-800/60 rounded-[20px] bg-teal-50/50 dark:bg-teal-950/20 p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-2xs">
            <div class="flex items-start gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-teal-100 dark:bg-teal-900/60 text-teal-800 dark:text-teal-300 border border-teal-200 dark:border-teal-700/60 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10" />
                    </svg>
                </div>
                <div class="space-y-0.5">
                    <div class="flex items-center gap-2">
                        <span class="font-medium text-sm text-slate-900 dark:text-white">{{ __('portal.release_available', ['version' => $latestRelease->version]) }}</span>
                        <span class="arc-badge arc-badge-ok">{{ __('portal.official_release') }}</span>
                    </div>
                    <p class="text-xs text-slate-600 dark:text-slate-400 font-normal">
                        {{ __('portal.release_desc') }}
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ lroute('portal.licenses.download', ['license' => $primaryUsableLicense->id]) }}" class="arc-btn-primary !py-2 !px-4 !text-xs whitespace-nowrap">
                    {{ __('portal.download_pro_zip', ['version' => $latestRelease->version]) }}
                </a>
            </div>
        </div>
    @endif

    {{-- Active Licenses Preview Section --}}
    <section class="space-y-4" id="licenses">
        <div class="flex items-center justify-between">
            <div class="space-y-0.5">
                <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('portal.my_pro_licenses') }}</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal">{{ __('portal.licenses_encrypted_sub') }}</p>
            </div>
            @if($licenses->isNotEmpty())
                <a href="{{ lroute('portal.licenses') }}" class="text-xs font-medium text-teal-700 dark:text-teal-400 hover:underline flex items-center gap-1">
                    <span>{{ __('portal.manage_all_licenses', ['count' => $licenses->count()]) }}</span>
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </a>
            @endif
        </div>

        @if($licenses->isEmpty())
            <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-8 text-center space-y-3 shadow-2xs">
                <svg class="w-8 h-8 text-slate-400 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                </svg>
                <div class="text-sm font-medium text-slate-900 dark:text-white">{{ __('portal.no_active_license_title') }}</div>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto font-normal">
                    {{ __('portal.no_active_license_desc') }}
                </p>
                <div class="pt-2">
                    <a href="{{ lroute('pricing') }}" class="arc-btn-primary !py-2 !px-4 !text-xs">{{ __('portal.view_pricing_plans') }}</a>
                </div>
            </div>
        @else
            @foreach($licenses as $license)
                @php
                    $usedAct = $license->activeActivations->count();
                    $maxAct = $license->isUnlimited() ? 0 : (int) $license->max_activations;
                    $pct = $maxAct > 0 ? min(100, (int) round(($usedAct / $maxAct) * 100)) : 0;
                @endphp
                <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-6 sm:p-7 space-y-6 shadow-2xs">
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-5">
                        <div class="space-y-1.5">
                            <div class="flex items-center gap-2">
                                <span class="font-medium text-base text-slate-900 dark:text-white">{{ __('portal.plan_prefix', ['plan' => $license->plan?->localizedName() ?? 'Pro']) }}</span>
                                <span class="arc-badge {{ $license->isUsable() ? 'arc-badge-ok' : 'arc-badge-err' }}">
                                    {{ $license->isRevoked() ? __('portal.status_revoked') : ($license->isExpired() ? __('portal.status_expired') : __('portal.status_active')) }}
                                </span>
                                @if($license->expires_at === null)
                                    <span class="arc-badge arc-badge-accent">Lifetime</span>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                <code class="font-mono-clean text-sm sm:text-base font-medium bg-slate-100 dark:bg-[#181d29] border border-slate-200/80 dark:border-slate-800 px-3 py-1 rounded-lg text-slate-900 dark:text-white" id="key-{{ $license->id }}">{{ $license->license_key }}</code>
                                <button type="button" class="arc-btn-secondary !py-1 !px-2.5 !text-xs" onclick="window.mlbsCopyText(this, document.getElementById('key-{{ $license->id }}').textContent)">{{ __('portal.copy_license_key') }}</button>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if(! $license->isRevoked() && $license->expires_at !== null)
                                <a href="{{ lroute('portal.licenses.renew', ['license' => $license->id]) }}" class="arc-btn-secondary !py-1.5 !px-3 !text-xs">
                                    {{ __('portal.renew_license_btn') }}
                                </a>
                            @endif
                            @if(! $license->isRevoked())
                                @foreach($plans as $upPlan)
                                    @if((int) $upPlan->price_idr > (int) ($license->plan?->price_idr ?? 0))
                                        <a href="{{ lroute('portal.licenses.upgrade', ['license' => $license->id, 'plan' => $upPlan->slug]) }}" class="arc-btn-secondary !py-1.5 !px-3 !text-xs">
                                            {{ __('portal.upgrade_to_btn', ['plan' => $upPlan->localizedName()]) }}
                                        </a>
                                    @endif
                                @endforeach
                            @endif
                            @if($license->isUsable() && $latestRelease)
                                <a href="{{ lroute('portal.licenses.download', ['license' => $license->id]) }}" class="arc-btn-primary !py-1.5 !px-3.5 !text-xs">
                                    {{ __('portal.download_pro_zip', ['version' => $latestRelease->version]) }}
                                </a>
                            @endif
                        </div>
                    </div>

                    {{-- Quota Meter --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 items-center text-sm font-normal">
                        <div>
                            <div class="flex items-center justify-between text-xs text-slate-600 dark:text-slate-400 tabular-nums">
                                <span>
                                    {{ __('portal.active_domain_quota') }} <strong class="font-medium text-slate-900 dark:text-white">{{ $usedAct }} / {{ $license->isUnlimited() ? 'Unlimited' : $maxAct }}</strong>
                                </span>
                                <span class="text-slate-500 dark:text-slate-400 text-[11px]">{{ __('portal.detach_anytime') }}</span>
                            </div>
                            @if(! $license->isUnlimited())
                                <div class="h-2 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden mt-2 border border-slate-200/60 dark:border-slate-700/60">
                                    <div class="h-full bg-teal-700 dark:bg-teal-500 transition-all duration-300" style="width: {{ $pct }}%"></div>
                                </div>
                            @endif
                        </div>
                        <div class="text-xs text-slate-600 dark:text-slate-400 md:text-right">
                            {{ __('portal.validity_label') }}
                            <strong class="font-medium text-slate-900 dark:text-white tabular-nums">
                                {{ $license->expires_at ? $license->expires_at->format((current_locale() !== 'id') ? 'M j, Y' : 'd M Y') : __('portal.lifetime_valid') }}
                            </strong>
                        </div>
                    </div>

                    {{-- Activated Domains Table Preview --}}
                    <div id="domains">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('portal.domains_on_license') }}</span>
                            <a href="{{ lroute('portal.domains') }}" class="text-xs text-teal-700 dark:text-teal-400 hover:underline">{{ __('portal.manage_all_domains') }} &rarr;</a>
                        </div>
                        @if($license->activeActivations->isEmpty())
                            <p class="text-xs text-slate-500 dark:text-slate-400 font-normal py-2">{{ __('portal.no_wp_site_activated') }}</p>
                        @else
                            <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-xl">
                                <table class="arc-table">
                                    <thead>
                                        <tr>
                                            <th>{{ __('portal.col_domain') }}</th>
                                            <th>{{ __('portal.col_environment') }}</th>
                                            <th>{{ __('portal.col_plugin_version') }}</th>
                                            <th>{{ __('portal.col_last_seen') }}</th>
                                            <th class="text-right">{{ __('portal.col_action') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($license->activeActivations as $act)
                                            <tr>
                                                <td class="font-mono-clean font-medium text-slate-900 dark:text-white text-xs">{{ $act->domain }}</td>
                                                <td>
                                                    <span class="arc-badge {{ $act->is_local ? 'arc-badge-accent' : '' }}">
                                                        {{ $act->is_local ? __('portal.env_local') : __('portal.env_prod') }}
                                                    </span>
                                                </td>
                                                <td class="font-mono-clean text-xs">v{{ $act->plugin_version }}</td>
                                                <td class="text-slate-500 dark:text-slate-400 tabular-nums font-normal text-xs">{{ $act->last_seen_at?->format((current_locale() !== 'id') ? 'M j, Y H:i' : 'd M Y H:i') ?? '-' }}</td>
                                                <td class="text-right">
                                                    <form method="POST" action="{{ lroute('portal.activations.revoke', ['activation' => $act->id]) }}" class="inline" onsubmit="return confirm(this.dataset.confirm);" data-confirm="{{ __('portal.confirm_revoke_domain', ['domain' => $act->domain]) }}">
                                                        @csrf
                                                        <button type="submit" class="arc-btn-danger !py-1 !px-2.5 !text-xs">{{ __('portal.detach_domain_btn') }}</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        @endif
    </section>

    {{-- Order & Invoice History Bento --}}
    <section class="space-y-4" id="orders">
        <div class="flex items-center justify-between">
            <div class="space-y-0.5">
                <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('portal.order_history_title') }}</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal">{{ __('portal.order_history_sub') }}</p>
            </div>
            @if($orders->isNotEmpty())
                <a href="{{ lroute('portal.orders') }}" class="text-xs font-medium text-teal-700 dark:text-teal-400 hover:underline flex items-center gap-1">
                    <span>{{ __('portal.view_all_orders', ['count' => $orders->count()]) }}</span>
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </a>
            @endif
        </div>

        <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] overflow-x-auto shadow-2xs">
            <table class="arc-table">
                <thead>
                    <tr>
                        <th>{{ __('portal.col_order') }}</th>
                        <th>{{ __('portal.col_plan') }}</th>
                        <th>{{ __('portal.col_method') }}</th>
                        <th>{{ __('portal.col_total') }}</th>
                        <th>{{ __('portal.col_status') }}</th>
                        <th class="text-right">{{ __('portal.col_action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders->take(5) as $ord)
                        <tr>
                            <td class="font-mono-clean font-medium text-slate-900 dark:text-white text-xs">{{ $ord->order_number }}</td>
                            <td class="text-xs text-slate-700 dark:text-slate-300">{{ $ord->plan?->localizedName() }}</td>
                            <td class="text-xs text-slate-600 dark:text-slate-400 font-normal">{{ $ord->gateway === 'midtrans' ? 'Midtrans' : __('portal.method_manual') }}</td>
                            <td class="tabular-nums font-medium text-xs text-slate-900 dark:text-white">{{ $ord->formattedPayableIdr() }}</td>
                            <td>
                                <span class="arc-badge {{ $ord->status === 'paid' ? 'arc-badge-ok' : (in_array($ord->status, ['rejected', 'expired', 'refunded'], true) ? 'arc-badge-err' : 'arc-badge-warn') }}">
                                    {{ __('portal.ord_status_' . $ord->status) !== 'portal.ord_status_' . $ord->status ? __('portal.ord_status_' . $ord->status) : ucfirst($ord->status) }}
                                </span>
                            </td>
                            <td class="text-right space-x-2 text-xs">
                                <a href="{{ lroute('orders.show', ['orderNumber' => $ord->order_number]) }}" class="text-teal-700 dark:text-teal-400 font-medium hover:underline">
                                    {{ $ord->status === 'rejected' ? __('portal.reupload_proof') : __('portal.detail') }}
                                </a>
                                @if($ord->status === 'paid')
                                    <a href="{{ lroute('portal.orders.invoice', ['order' => $ord->id]) }}" class="text-slate-700 dark:text-slate-300 font-medium hover:underline">{{ __('portal.invoice') }}</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 px-4 text-center text-slate-500 dark:text-slate-400 font-normal">{{ __('portal.no_orders_yet') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Account Security Bento Card --}}
    <section class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-6 sm:p-7 space-y-4 shadow-2xs" id="security">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('portal.account_security_title') }}</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 font-normal">{{ __('portal.account_security_sub') }}</p>
            </div>
            <a href="{{ lroute('portal.security') }}" class="text-xs font-medium text-teal-700 dark:text-teal-400 hover:underline">
                {{ __('portal.open_security_settings') }} &rarr;
            </a>
        </div>
        <form method="POST" action="{{ lroute('portal.password.update') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1" for="current_password">{{ __('portal.current_password_label') }}</label>
                <input id="current_password" name="current_password" type="password" required class="arc-input !rounded-[14px]">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1" for="new_password">{{ __('auth.new_password_min8_label') }}</label>
                <input id="new_password" name="password" type="password" required minlength="8" class="arc-input !rounded-[14px]">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1" for="new_password_confirmation">{{ __('auth.confirm_new_password_label') }}</label>
                <input id="new_password_confirmation" name="password_confirmation" type="password" required minlength="8" class="arc-input !rounded-[14px]">
            </div>
            <div class="sm:col-span-3">
                <button type="submit" class="arc-btn-secondary !py-2 !px-4 !text-xs !rounded-[14px]">{{ __('auth.reset_submit') }}</button>
            </div>
        </form>
    </section>
</div>
@endsection

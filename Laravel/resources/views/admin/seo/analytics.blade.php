@extends('admin.seo._layout')

@php
    $seoPageTitle = __('admin_seo.gsc_page_title');
    $seoBreadcrumb = __('admin_seo.gsc_breadcrumb');
    $summary = $gsc['summary'] ?? [];
    $ga4 = is_array($summary['ga4'] ?? null) ? $summary['ga4'] : null;
    $topQueries = is_array($summary['top_queries'] ?? null) ? $summary['top_queries'] : [];
    $topPages = is_array($summary['top_pages'] ?? null) ? $summary['top_pages'] : [];
    $inspections = is_array($gsc['inspections'] ?? null) ? $gsc['inspections'] : [];
@endphp

@section('seo_heading', __('admin_seo.gsc_heading'))
@section('seo_subheading', __('admin_seo.gsc_subheading'))

@section('seo_content')
<div class="space-y-6">
    {{-- KPI Summary Bento Grid --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="arc-bento-card p-5 bg-white dark:bg-[#121620]">
            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ __('admin_seo.gsc_kpi_clicks') }}</p>
            <p class="mt-1.5 text-2xl font-semibold text-slate-900 dark:text-white tabular-nums">
                {{ number_format((int) ($summary['clicks'] ?? 0)) }}
            </p>
            <p class="mt-1 text-[11px] text-slate-400">{{ __('admin_seo.gsc_kpi_window', ['days' => (int) ($summary['days'] ?? 28)]) }}</p>
        </div>

        <div class="arc-bento-card p-5 bg-white dark:bg-[#121620]">
            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ __('admin_seo.gsc_kpi_impressions') }}</p>
            <p class="mt-1.5 text-2xl font-semibold text-slate-900 dark:text-white tabular-nums">
                {{ number_format((int) ($summary['impressions'] ?? 0)) }}
            </p>
            <p class="mt-1 text-[11px] text-slate-400">{{ __('admin_seo.gsc_kpi_window', ['days' => (int) ($summary['days'] ?? 28)]) }}</p>
        </div>

        <div class="arc-bento-card p-5 bg-white dark:bg-[#121620]">
            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ __('admin_seo.gsc_kpi_ctr') }}</p>
            <p class="mt-1.5 text-2xl font-semibold text-teal-700 dark:text-teal-400 tabular-nums">
                {{ number_format((float) ($summary['ctr'] ?? 0), 2) }}%
            </p>
            <p class="mt-1 text-[11px] text-slate-400">Google Search Console</p>
        </div>

        <div class="arc-bento-card p-5 bg-white dark:bg-[#121620]">
            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ __('admin_seo.gsc_kpi_position') }}</p>
            <p class="mt-1.5 text-2xl font-semibold text-slate-900 dark:text-white tabular-nums">
                {{ (float) ($summary['position'] ?? 0) > 0 ? number_format((float) $summary['position'], 1) : '-' }}
            </p>
            <p class="mt-1 text-[11px] text-slate-400">
                @if($ga4)
                    GA4: {{ number_format((int) $ga4['sessions']) }} {{ __('admin_seo.gsc_ga4_sessions') }}
                @else
                    {{ $gsc['last_sync_at'] ? __('admin_seo.gsc_last_sync', ['time' => $gsc['last_sync_at']]) : __('admin_seo.gsc_not_synced') }}
                @endif
            </p>
        </div>
    </div>

    {{-- Row 2: Google OAuth BYOK Config + URL Indexation Inspector --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        {{-- Left: Google Cloud OAuth 2.0 (BYOK) Connection --}}
        <div class="xl:col-span-7 arc-bento-card p-5 sm:p-6 bg-white dark:bg-[#121620] space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('admin_seo.gsc_oauth_title') }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ __('admin_seo.gsc_oauth_sub') }}</p>
                </div>
                @if(! empty($gsc['is_connected']))
                    <span class="arc-badge arc-badge-ok">{{ __('admin_seo.gsc_status_connected') }}</span>
                @elseif(! empty($gsc['is_credentials_ready']))
                    <span class="arc-badge bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300">{{ __('admin_seo.gsc_status_ready') }}</span>
                @else
                    <span class="arc-badge bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">{{ __('admin_seo.gsc_status_disconnected') }}</span>
                @endif
            </div>

            <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-[#0f131c] p-3.5 text-xs space-y-1">
                <span class="font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.gsc_redirect_uri_label') }}</span>
                <div class="font-mono-clean text-[11px] text-teal-700 dark:text-teal-300 break-all select-all">{{ $redirectUri }}</div>
            </div>

            <form method="POST" action="{{ lroute('admin.seo.analytics.config') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label for="gscClientId" class="block text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.gsc_client_id_label') }}</label>
                        <input id="gscClientId" type="text" name="client_id" value="{{ old('client_id', $gsc['client_id']) }}" placeholder="xxxx.apps.googleusercontent.com" class="arc-input !text-xs font-mono-clean">
                    </div>
                    <div class="space-y-1.5">
                        <label for="gscClientSecret" class="block text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.gsc_client_secret_label') }}</label>
                        <input id="gscClientSecret" type="password" name="client_secret" value="" autocomplete="new-password" placeholder="{{ $gsc['has_client_secret'] ? '•••••••••••••••• (Encrypted)' : 'GOCSPX-...' }}" class="arc-input !text-xs font-mono-clean">
                        @if($gsc['has_client_secret'])
                            <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-500 mt-1">
                                <input type="checkbox" name="clear_client_secret" value="1" class="rounded border-slate-300">
                                <span>{{ __('admin_seo.gsc_clear_secret') }}</span>
                            </label>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label for="gscSiteUrl" class="block text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.gsc_site_url_label') }}</label>
                        <input id="gscSiteUrl" type="text" name="site_url" value="{{ old('site_url', $gsc['site_url']) }}" placeholder="https://multibasa.com/ or sc-domain:multibasa.com" class="arc-input !text-xs font-mono-clean">
                        @if(! empty($gsc['verified_sites']))
                            @php
                                $appHost = strtolower((string) parse_url((string) config('app.url', 'https://multibasa.com'), PHP_URL_HOST));
                                $appHost = str_starts_with($appHost, 'www.') ? substr($appHost, 4) : $appHost;
                                $sortedSites = collect($gsc['verified_sites'])->sortByDesc(function (array $vs) use ($appHost): int {
                                    $u = strtolower((string) ($vs['site_url'] ?? ''));
                                    return ($appHost !== '' && str_contains($u, $appHost)) ? 1 : 0;
                                })->values();
                            @endphp
                            <select aria-label="{{ __('admin_seo.gsc_detected_sites') }}"
                                    onchange="if(this.value){document.getElementById('gscSiteUrl').value=this.value;}"
                                    class="arc-input !py-1.5 !text-[11px] font-mono-clean text-slate-600 dark:text-slate-300">
                                <option value="">{{ __('admin_seo.gsc_detected_sites') }} ({{ $sortedSites->count() }})</option>
                                @foreach($sortedSites as $vs)
                                    <option value="{{ $vs['site_url'] }}" @selected(($gsc['site_url'] ?? '') === ($vs['site_url'] ?? ''))>
                                        {{ $vs['site_url'] }}
                                    </option>
                                @endforeach
                            </select>
                        @elseif(! empty($gsc['is_connected']))
                            <p class="text-[11px] text-amber-600 dark:text-amber-400 pt-1">{{ __('admin_seo.gsc_no_sites_detected') }}</p>
                        @endif
                    </div>
                    <div class="space-y-1.5">
                        <label for="ga4PropertyId" class="block text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.gsc_ga4_label') }}</label>
                        <input id="ga4PropertyId" type="text" name="ga4_property_id" value="{{ old('ga4_property_id', $gsc['ga4_property_id']) }}" placeholder="123456789" class="arc-input !text-xs font-mono-clean">
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-2">
                    <button type="submit" class="arc-btn-primary !py-2 !px-4 !text-xs">{{ __('admin_seo.gsc_save_btn') }}</button>

                    @if(! empty($gsc['is_credentials_ready']))
                        <a href="{{ lroute('admin.seo.analytics.oauth.redirect') }}" class="arc-btn-secondary !py-2 !px-4 !text-xs">
                            {{ ! empty($gsc['is_connected']) ? __('admin_seo.gsc_reconnect_btn') : __('admin_seo.gsc_connect_btn') }}
                        </a>
                    @endif
                </div>
            </form>

            @if(! empty($gsc['is_connected']))
                <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                    <form method="POST" action="{{ lroute('admin.seo.analytics.sync') }}" class="inline-flex items-center gap-2">
                        @csrf
                        <select name="days" class="arc-input !py-1.5 !text-xs !w-auto">
                            <option value="7">7 {{ __('admin_seo.gsc_days') }}</option>
                            <option value="28" selected>28 {{ __('admin_seo.gsc_days') }}</option>
                            <option value="90">90 {{ __('admin_seo.gsc_days') }}</option>
                        </select>
                        <button type="submit" class="arc-btn-primary !py-1.5 !px-3.5 !text-xs">{{ __('admin_seo.gsc_sync_btn') }}</button>
                    </form>

                    <form method="POST" action="{{ lroute('admin.seo.analytics.oauth.disconnect') }}">
                        @csrf
                        <button type="submit" class="text-xs text-rose-600 dark:text-rose-400 hover:underline">{{ __('admin_seo.gsc_disconnect_btn') }}</button>
                    </form>
                </div>
            @endif
        </div>

        {{-- Right: Google URL Indexation Inspector --}}
        <div class="xl:col-span-5 arc-bento-card p-5 sm:p-6 bg-white dark:bg-[#121620] space-y-4">
            <div class="pb-3 border-b border-slate-100 dark:border-slate-800">
                <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('admin_seo.gsc_inspect_title') }}</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ __('admin_seo.gsc_inspect_sub') }}</p>
            </div>

            <form method="POST" action="{{ lroute('admin.seo.analytics.inspect') }}" class="flex flex-col sm:flex-row gap-2">
                @csrf
                <input type="url" name="inspection_url" required placeholder="https://multibasa.com/features" class="arc-input !text-xs font-mono-clean flex-1">
                <button type="submit" class="arc-btn-primary !py-2 !px-3.5 !text-xs shrink-0" @if(empty($gsc['is_connected'])) disabled @endif>
                    {{ __('admin_seo.gsc_inspect_btn') }}
                </button>
            </form>

            @if($inspections !== [])
                <div class="space-y-2.5 max-h-72 overflow-y-auto pr-1">
                    @foreach($inspections as $ins)
                        @php
                            $verdict = strtoupper((string) ($ins['verdict'] ?? 'NEUTRAL'));
                            $badgeClass = $verdict === 'PASS'
                                ? 'arc-badge-ok'
                                : ($verdict === 'FAIL' ? 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300');
                        @endphp
                        <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 p-3 text-xs space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono-clean text-[11px] text-slate-700 dark:text-slate-300 truncate">{{ $ins['url'] ?? '' }}</span>
                                <span class="arc-badge !text-[10px] {{ $badgeClass }}">{{ $verdict }}</span>
                            </div>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $ins['coverage_state'] ?? '' }}</p>
                            @if(! empty($ins['last_crawl_time']))
                                <p class="text-[10px] text-slate-400 font-mono-clean">{{ $ins['last_crawl_time'] }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-xs text-slate-400">{{ __('admin_seo.gsc_inspect_empty') }}</p>
            @endif
        </div>
    </div>

    {{-- Row 2.5: Bing Auto-Submit Index (IndexNow 10 Languages) --}}
    <div class="arc-bento-card p-5 sm:p-6 bg-white dark:bg-[#121620] space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100 dark:border-slate-800">
            <div>
                <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('admin_seo.gsc_bing_title') }}</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ __('admin_seo.gsc_bing_sub') }}</p>
            </div>
            <div class="flex items-center gap-2">
                @if(! empty($indexNowEnabled) && ! empty($indexNowKey))
                    <span class="arc-badge arc-badge-ok">{{ __('admin_seo.gsc_bing_active') }}</span>
                @else
                    <span class="arc-badge bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300">{{ __('admin_seo.gsc_bing_inactive') }}</span>
                @endif
            </div>
        </div>

        @if(empty($indexNowKey) || empty($indexNowEnabled))
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200/80 dark:border-amber-800/60 bg-amber-50/70 dark:bg-amber-950/30 p-3.5 text-xs">
                <p class="text-amber-900 dark:text-amber-200">{{ __('admin_seo.gsc_bing_setup_hint') }}</p>
                <form method="POST" action="{{ lroute('admin.seo.webmaster.key') }}">
                    @csrf
                    <input type="hidden" name="redirect_to" value="analytics">
                    <button type="submit" class="arc-btn-primary !py-1.5 !px-3.5 !text-xs shrink-0">
                        {{ __('admin_seo.gsc_bing_enable_btn') }}
                    </button>
                </form>
            </div>
        @endif

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
            <div class="xl:col-span-7 space-y-3">
                <form method="POST" action="{{ lroute('admin.seo.webmaster.ping') }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="redirect_to" value="analytics">
                    <div>
                        <label for="bingIndexUrls" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                            {{ __('admin_seo.wm_bulk_urls') }}
                        </label>
                        <textarea id="bingIndexUrls" name="urls" rows="2" placeholder="{{ $canonicalBase ?? 'https://multibasa.com' }}/features" class="arc-input font-mono-clean !text-xs"></textarea>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <button type="submit" name="mode" value="all_published" class="arc-btn-primary !py-2 !px-4 !text-xs" @if(empty($indexNowKey)) disabled @endif>
                            {{ __('admin_seo.gsc_bing_submit_all_btn') }}
                        </button>
                        <button type="submit" name="mode" value="custom" class="arc-btn-secondary !py-2 !px-4 !text-xs" @if(empty($indexNowKey)) disabled @endif>
                            {{ __('admin_seo.wm_custom_btn') }}
                        </button>
                    </div>
                </form>
            </div>

            <div class="xl:col-span-5 space-y-2">
                <div class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.wm_logs_heading') }}</div>
                @if(empty($indexNowLogs))
                    <p class="text-xs text-slate-400">{{ __('admin_seo.wm_logs_empty') }}</p>
                @else
                    <div class="space-y-2 max-h-40 overflow-y-auto pr-1">
                        @foreach($indexNowLogs as $entry)
                            <div class="p-2.5 rounded-lg border border-slate-200/80 dark:border-slate-800 text-[11px] flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-slate-700 dark:text-slate-300 truncate">{{ $entry['message'] ?? '-' }}</div>
                                    <div class="text-[10px] text-slate-400 font-mono-clean">{{ $entry['at'] ?? '' }}</div>
                                </div>
                                <span class="arc-badge shrink-0 {{ ! empty($entry['ok']) ? 'arc-badge-ok' : 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' }} !text-[10px]">
                                    {{ $entry['count'] ?? 0 }} URL
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Row 3: Keyword Rank Tracker --}}
    <div class="arc-bento-card p-5 sm:p-6 bg-white dark:bg-[#121620] space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100 dark:border-slate-800">
            <div>
                <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('admin_seo.gsc_kw_title') }}</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ __('admin_seo.gsc_kw_sub') }}</p>
            </div>
        </div>

        <form method="POST" action="{{ lroute('admin.seo.analytics.keywords.store') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3">
            @csrf
            <div class="md:col-span-4">
                <input type="text" name="keyword" required maxlength="255" placeholder="{{ __('admin_seo.gsc_kw_ph') }}" class="arc-input !text-xs">
            </div>
            <div class="md:col-span-4">
                <input type="url" name="target_url" maxlength="500" placeholder="https://multibasa.com/features" class="arc-input !text-xs font-mono-clean">
            </div>
            <div class="md:col-span-2">
                <select name="locale" class="arc-input !text-xs">
                    @foreach($supportedLocales as $loc)
                        <option value="{{ $loc }}">{{ strtoupper($loc) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <button type="submit" class="arc-btn-primary w-full !py-2 !text-xs justify-center">{{ __('admin_seo.gsc_kw_add_btn') }}</button>
            </div>
        </form>

        @if($keywords->isEmpty())
            <p class="text-xs text-slate-400 py-2">{{ __('admin_seo.gsc_kw_empty') }}</p>
        @else
            <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-xl">
                <table class="arc-table">
                    <thead>
                        <tr>
                            <th scope="col" class="!px-3">{{ __('admin_seo.gsc_col_keyword') }}</th>
                            <th scope="col" class="!px-3">{{ __('admin_seo.gsc_col_position') }}</th>
                            <th scope="col" class="!px-3">{{ __('admin_seo.gsc_col_clicks') }}</th>
                            <th scope="col" class="!px-3">{{ __('admin_seo.gsc_col_impressions') }}</th>
                            <th scope="col" class="!px-3">CTR</th>
                            <th scope="col" class="!px-3 text-right">{{ __('admin_common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($keywords as $kw)
                            @php $delta = $kw->positionDelta(); @endphp
                            <tr>
                                <td class="!px-3">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-medium text-xs text-slate-900 dark:text-white">{{ $kw->keyword }}</span>
                                        <span class="arc-badge !text-[10px] bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ strtoupper($kw->locale) }}</span>
                                    </div>
                                    @if($kw->target_url)
                                        <p class="text-[11px] font-mono-clean text-slate-400 truncate max-w-xs">{{ $kw->target_url }}</p>
                                    @endif
                                </td>
                                <td class="!px-3 text-xs tabular-nums whitespace-nowrap">
                                    <span class="font-semibold text-slate-900 dark:text-white">{{ $kw->position !== null ? number_format($kw->position, 1) : '-' }}</span>
                                    @if($delta !== null && $delta != 0.0)
                                        <span class="ml-1 text-[11px] font-medium {{ $delta > 0 ? 'text-teal-600 dark:text-teal-400' : 'text-rose-600 dark:text-rose-400' }}">
                                            {{ $delta > 0 ? '+' . $delta : $delta }}
                                        </span>
                                    @endif
                                </td>
                                <td class="!px-3 text-xs tabular-nums">{{ number_format($kw->clicks) }}</td>
                                <td class="!px-3 text-xs tabular-nums">{{ number_format($kw->impressions) }}</td>
                                <td class="!px-3 text-xs tabular-nums">{{ number_format($kw->ctr * 100, 2) }}%</td>
                                <td class="!px-3 text-right">
                                    <form method="POST" action="{{ lroute('admin.seo.analytics.keywords.delete', $kw) }}" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-rose-600 dark:text-rose-400 hover:underline">{{ __('admin_common.delete') }}</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Row 4: Top Queries & Top Pages from GSC --}}
    @if($topQueries !== [] || $topPages !== [])
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3">
                <h3 class="text-sm font-medium text-slate-900 dark:text-white">{{ __('admin_seo.gsc_top_queries') }}</h3>
                <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-xl">
                    <table class="arc-table">
                        <thead>
                            <tr>
                                <th class="!px-3">{{ __('admin_seo.gsc_col_keyword') }}</th>
                                <th class="!px-3">{{ __('admin_seo.gsc_col_clicks') }}</th>
                                <th class="!px-3">{{ __('admin_seo.gsc_col_impressions') }}</th>
                                <th class="!px-3">{{ __('admin_seo.gsc_col_position') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($topQueries as $q)
                                <tr>
                                    <td class="!px-3 text-xs text-slate-800 dark:text-slate-200">{{ $q['query'] }}</td>
                                    <td class="!px-3 text-xs tabular-nums">{{ number_format((int) $q['clicks']) }}</td>
                                    <td class="!px-3 text-xs tabular-nums">{{ number_format((int) $q['impressions']) }}</td>
                                    <td class="!px-3 text-xs tabular-nums">{{ number_format((float) $q['position'], 1) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3">
                <h3 class="text-sm font-medium text-slate-900 dark:text-white">{{ __('admin_seo.gsc_top_pages') }}</h3>
                <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-xl">
                    <table class="arc-table">
                        <thead>
                            <tr>
                                <th class="!px-3">URL</th>
                                <th class="!px-3">{{ __('admin_seo.gsc_col_clicks') }}</th>
                                <th class="!px-3">{{ __('admin_seo.gsc_col_impressions') }}</th>
                                <th class="!px-3">{{ __('admin_seo.gsc_col_position') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($topPages as $p)
                                <tr>
                                    <td class="!px-3 text-[11px] font-mono-clean text-slate-700 dark:text-slate-300 truncate max-w-xs">{{ $p['page'] }}</td>
                                    <td class="!px-3 text-xs tabular-nums">{{ number_format((int) $p['clicks']) }}</td>
                                    <td class="!px-3 text-xs tabular-nums">{{ number_format((int) $p['impressions']) }}</td>
                                    <td class="!px-3 text-xs tabular-nums">{{ number_format((float) $p['position'], 1) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@extends('admin.seo._layout', [
    'seoPageTitle' => __('admin_seo.an_page_title'),
    'seoBreadcrumb' => __('admin_seo.an_breadcrumb'),
])

@section('seo_heading', __('admin_seo.an_heading'))
@section('seo_subheading', __('admin_seo.an_sub'))

@section('seo_content')
@php
    $siteScore = (int) ($audit['score'] ?? 0);
    $summary = $audit['summary'] ?? ['guides_published' => 0, 'avg_guide_score' => 0, 'active_redirects' => 0, 'open_404_count' => 0];
    $reportEnabled = !empty($settings['seo_report_enabled']) && $settings['seo_report_enabled'] === '1';
    $reportFreq = $settings['seo_report_frequency'] ?? 'weekly';
    $reportEmail = $settings['seo_report_email'] ?? '';
    $circumference = 251.2;
    $dashOffset = round($circumference * (1 - max(0, min(100, $siteScore)) / 100), 1);
    $scoreColor = $siteScore >= 85 ? '#0f766e' : ($siteScore >= 60 ? '#d97706' : '#e11d48');
    $groupedChecks = collect($audit['checks'] ?? [])->groupBy(fn ($c) => $c['category'] ?? 'Basic SEO');
@endphp

<div class="arc-bento-card p-6 bg-white dark:bg-[#121620] mb-6">
    <div class="flex flex-col md:flex-row items-center justify-between gap-6">
        <div class="flex items-center gap-5">
            <div class="relative w-24 h-24 shrink-0">
                <svg class="w-24 h-24 -rotate-90" viewBox="0 0 96 96" aria-hidden="true">
                    <circle cx="48" cy="48" r="40" fill="none" stroke="currentColor" stroke-width="8" class="text-slate-100 dark:text-slate-800"></circle>
                    <circle cx="48" cy="48" r="40" fill="none" stroke="{{ $scoreColor }}" stroke-width="8" stroke-linecap="round"
                            stroke-dasharray="{{ $circumference }}" stroke-dashoffset="{{ $dashOffset }}"></circle>
                </svg>
                <div class="absolute inset-0 flex flex-col items-center justify-center">
                    <span class="text-2xl font-semibold text-slate-900 dark:text-white tabular-nums leading-none">{{ $siteScore }}</span>
                    <span class="text-[10px] text-slate-400 mt-0.5">/ 100</span>
                </div>
            </div>
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('admin_seo.an_health_title') }}</h2>
                    <span class="arc-badge {{ $siteScore >= 85 ? 'arc-badge-ok' : ($siteScore >= 60 ? 'arc-badge-accent' : 'arc-badge-err') }} !text-[10px]">
                        {{ $siteScore >= 85 ? __('admin_seo.an_grade_good') : ($siteScore >= 60 ? __('admin_seo.an_grade_mid') : __('admin_seo.an_grade_bad')) }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    <strong class="text-teal-700 dark:text-teal-400">{{ __('admin_seo.an_pass_count', ['count' => $audit['passed'] ?? 0]) }}</strong> ·
                    <strong class="text-amber-600 dark:text-amber-400">{{ __('admin_seo.an_warn_count', ['count' => $audit['warnings'] ?? 0]) }}</strong> ·
                    <strong class="text-rose-600 dark:text-rose-400">{{ __('admin_seo.an_crit_count', ['count' => $audit['critical'] ?? 0]) }}</strong>
                </p>
                <div class="flex flex-wrap gap-3 text-[11px] text-slate-400 pt-0.5">
                    <span>{{ __('admin_seo.an_pub_guides') }} <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ $summary['guides_published'] }}</strong></span>
                    <span>{{ __('admin_seo.an_avg_score') }} <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ $summary['avg_guide_score'] }}/100</strong></span>
                    <span>{{ __('admin_seo.an_redir_count') }} <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ $summary['active_redirects'] }}</strong></span>
                    <span>{{ __('admin_seo.an_logs_404') }} <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ $summary['open_404_count'] }}</strong></span>
                </div>
            </div>
        </div>
        @if($siteScore < 95)
            <form method="POST" action="{{ lroute('admin.seo.apply-recommended') }}" class="shrink-0">
                @csrf
                <button type="submit" class="arc-btn-primary !py-2 !px-4 !text-xs">{{ __('admin_seo.an_opt_btn') }}</button>
            </form>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    <div class="lg:col-span-2 space-y-6">
        <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-5">
            <h3 class="text-sm font-medium text-slate-900 dark:text-white pb-2 border-b border-slate-100 dark:border-slate-800">{{ __('admin_seo.an_checks_heading') }}</h3>
            @foreach($groupedChecks as $category => $items)
                <div class="space-y-2.5">
                    <div class="text-[11px] font-medium uppercase tracking-wider text-slate-400">{{ $category }}</div>
                    @foreach($items as $check)
                        @php
                            $badge = match($check['status']) {
                                'pass' => ['cls' => 'arc-badge-ok', 'txt' => __('admin_seo.an_badge_pass')],
                                'warn' => ['cls' => 'arc-badge-accent', 'txt' => __('admin_seo.an_badge_warn')],
                                default => ['cls' => 'arc-badge-err', 'txt' => __('admin_seo.an_badge_crit')],
                            };
                        @endphp
                        <div class="flex flex-wrap items-center justify-between gap-3 p-3 rounded-xl border border-slate-100 dark:border-slate-800/80">
                            <div class="space-y-0.5 min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="arc-badge {{ $badge['cls'] }} !text-[10px] shrink-0">{{ $badge['txt'] }}</span>
                                    <span class="text-xs font-medium text-slate-900 dark:text-white">{{ $check['title'] }}</span>
                                </div>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $check['detail'] }}</p>
                            </div>
                            <a href="{{ $check['action_url'] }}" class="arc-btn-secondary !py-1.5 !px-3 !text-xs shrink-0">{{ $check['action_label'] }}</a>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>

        <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
            <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h3 class="text-sm font-medium text-slate-900 dark:text-white">{{ __('admin_seo.an_comp_heading') }}</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ __('admin_seo.an_comp_sub') }}</p>
                </div>
                <span class="arc-badge arc-badge-accent !text-[10px]">Anti-SSRF</span>
            </div>

            <form method="POST" action="{{ lroute('admin.seo.analyzer.competitor') }}" class="flex flex-wrap sm:flex-nowrap gap-2">
                @csrf
                <input type="url" name="competitor_url" required placeholder="https://example.com/competitor-guide" class="arc-input !text-xs font-mono-clean flex-1">
                <button type="submit" class="arc-btn-primary !py-2 !px-4 !text-xs shrink-0">{{ __('admin_seo.an_comp_btn') }}</button>
            </form>

            @if(!empty($competitorResult))
                <div class="p-4 rounded-xl bg-slate-50 dark:bg-[#0f131c] border border-slate-200/80 dark:border-slate-800 space-y-2 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono-clean text-teal-700 dark:text-teal-400 truncate">{{ $competitorResult['url'] ?? '' }}</span>
                        <span class="arc-badge arc-badge-ok tabular-nums shrink-0">{{ __('admin_seo.an_comp_score', ['score' => $competitorResult['score'] ?? 0]) }}</span>
                    </div>
                    <div><strong class="text-slate-700 dark:text-slate-200">Title:</strong> {{ $competitorResult['title'] ?? '-' }}</div>
                    <div><strong class="text-slate-700 dark:text-slate-200">Description:</strong> {{ $competitorResult['description'] ?? '-' }}</div>
                    <div class="flex flex-wrap gap-3 text-[11px] text-slate-500 pt-1">
                        <span>H1: {{ $competitorResult['h1_count'] ?? 0 }}</span>
                        <span>H2: {{ $competitorResult['h2_count'] ?? 0 }}</span>
                        <span>Canonical: <code class="font-mono-clean">{{ $competitorResult['canonical'] ?? '-' }}</code></span>
                        <span>Schema: {{ !empty($competitorResult['schema_types']) ? implode(', ', $competitorResult['schema_types']) : __('admin_seo.an_comp_no_schema') }}</span>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <div class="space-y-5 lg:sticky lg:top-20">
        <form method="POST" action="{{ lroute('admin.seo.analyzer.report.update') }}" class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3.5">
            @csrf
            <h3 class="text-xs font-medium text-slate-900 dark:text-white pb-2 border-b border-slate-100 dark:border-slate-800">{{ __('admin_seo.an_rep_heading') }}</h3>
            <label class="flex items-center justify-between gap-3 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                <span>{{ __('admin_seo.an_rep_enable') }}</span>
                <input type="checkbox" name="seo_report_enabled" value="1" {{ $reportEnabled ? 'checked' : '' }} class="arc-seo-toggle">
            </label>
            <div class="space-y-1">
                <label for="seo_report_frequency" class="text-[11px] font-medium text-slate-600 dark:text-slate-300">{{ __('admin_seo.an_rep_freq') }}</label>
                <select id="seo_report_frequency" name="seo_report_frequency" class="arc-input !text-xs">
                    <option value="weekly" {{ $reportFreq === 'weekly' ? 'selected' : '' }}>{{ __('admin_seo.an_rep_freq_weekly') }}</option>
                    <option value="monthly" {{ $reportFreq === 'monthly' ? 'selected' : '' }}>{{ __('admin_seo.an_rep_freq_monthly') }}</option>
                </select>
            </div>
            <div class="space-y-1">
                <label for="seo_report_email" class="text-[11px] font-medium text-slate-600 dark:text-slate-300">{{ __('admin_seo.an_rep_email') }}</label>
                <input id="seo_report_email" name="seo_report_email" type="email" value="{{ $reportEmail }}" placeholder="{{ __('admin_seo.an_rep_email_ph') }}" class="arc-input !text-xs">
            </div>
            <button type="submit" class="arc-btn-primary w-full !py-2 !text-xs">{{ __('admin_seo.an_rep_save') }}</button>
        </form>

        <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-2.5">
            <h3 class="text-xs font-medium text-slate-900 dark:text-white pb-2 border-b border-slate-100 dark:border-slate-800">{{ __('admin_seo.an_tools_heading') }}</h3>
            <form method="POST" action="{{ lroute('admin.seo.analyzer.report.send') }}">
                @csrf
                <button type="submit" class="arc-btn-secondary w-full !py-2 !text-xs">{{ __('admin_seo.an_tool_send') }}</button>
            </form>
            <form method="POST" action="{{ lroute('admin.seo.analyzer.rebuild') }}">
                @csrf
                <button type="submit" class="arc-btn-secondary w-full !py-2 !text-xs">{{ __('admin_seo.an_tool_rebuild') }}</button>
            </form>
            <form method="POST" action="{{ lroute('admin.seo.analyzer.prune404') }}">
                @csrf
                <button type="submit" class="arc-btn-secondary w-full !py-2 !text-xs">{{ __('admin_seo.an_tool_prune') }}</button>
            </form>
        </div>
    </div>
</div>
@endsection

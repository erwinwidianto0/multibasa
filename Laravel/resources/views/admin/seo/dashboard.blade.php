@extends('admin.seo._layout', [
    'seoPageTitle' => __('admin_seo.dash_page_title'),
    'seoBreadcrumb' => __('admin_seo.dash_breadcrumb'),
])

@section('seo_heading', __('admin_seo.dash_heading'))
@section('seo_subheading', __('admin_seo.dash_sub'))

@section('seo_content')
@php
    $modMap = collect($modules)->keyBy('key');
    $activeCount = collect($modules)->where('enabled', true)->count();
    $totalCount = count($modules);
    $groups = [
        'foundation' => [
            'title' => __('admin_seo.dash_g1_title'),
            'desc' => __('admin_seo.dash_g1_desc'),
        ],
        'schema_sitemap' => [
            'title' => __('admin_seo.dash_g2_title'),
            'desc' => __('admin_seo.dash_g2_desc'),
        ],
        'operations' => [
            'title' => __('admin_seo.dash_g3_title'),
            'desc' => __('admin_seo.dash_g3_desc'),
        ],
    ];
    $endpoints = [
        ['label' => 'Sitemap Index (GSC)', 'path' => '/sitemap_index.xml', 'route' => 'seo.sitemap-index', 'localized' => false, 'on' => (bool) ($modMap['seo_mod_sitemap']['enabled'] ?? true)],
        ['label' => 'HTML Sitemap', 'path' => rawurldecode(locale_manager()->route('seo.html-sitemap', [], current_locale(), false)), 'route' => 'seo.html-sitemap', 'localized' => true, 'on' => (bool) ($htmlSitemapEnabled ?? true)],
        ['label' => 'Robots.txt', 'path' => '/robots.txt', 'route' => 'seo.robots-txt', 'localized' => false, 'on' => (bool) ($modMap['seo_mod_robots']['enabled'] ?? true)],
        ['label' => 'llms.txt (AI SEO)', 'path' => '/llms.txt', 'route' => 'seo.llms-txt', 'localized' => false, 'on' => (bool) ($modMap['seo_mod_llms']['enabled'] ?? true)],
        ['label' => 'RSS 2.0 Feed', 'path' => '/feed.xml', 'route' => 'seo.feed', 'localized' => false, 'on' => (bool) ($modMap['seo_mod_rss']['enabled'] ?? true)],
    ];
@endphp

<div class="space-y-6">
    {{-- 1-Click Recommended Best-Practice Banner --}}
    <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] border-teal-200/80 dark:border-teal-900/60 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-sm font-medium text-slate-900 dark:text-white">{{ __('admin_seo.dash_preset_heading') }}</h2>
                <span class="arc-badge arc-badge-ok !text-[10px] tabular-nums">{{ __('admin_seo.dash_active_mods', ['active' => $activeCount, 'total' => $totalCount]) }}</span>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed max-w-3xl">
                {{ __('admin_seo.dash_preset_desc') }}
            </p>
        </div>
        <form method="POST" action="{{ lroute('admin.seo.apply-recommended') }}" class="shrink-0" onsubmit="return confirm(@js(__('admin_seo.dash_apply_confirm')));">
            @csrf
            <button type="submit" class="arc-btn-primary !py-2.5 !px-4 !text-xs whitespace-nowrap">
                {{ __('admin_seo.dash_apply_btn') }}
            </button>
        </form>
    </div>

    {{-- Quick Endpoint Status Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
        @foreach($endpoints as $ep)
            <a href="{{ !empty($ep['localized']) ? lroute($ep['route']) : route($ep['route']) }}" target="_blank" rel="noopener"
               class="arc-bento-card p-3.5 bg-white dark:bg-[#121620] flex flex-col justify-between gap-2 hover:border-teal-500/60 transition-colors">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-slate-900 dark:text-white truncate">{{ $ep['label'] }}</span>
                    <span class="arc-badge {{ $ep['on'] ? 'arc-badge-ok' : '' }} !text-[10px] shrink-0">
                        {{ $ep['on'] ? __('admin_common.active') : __('admin_common.inactive') }}
                    </span>
                </div>
                <code class="text-[11px] font-mono-clean text-teal-700 dark:text-teal-400 truncate">{{ $ep['path'] }} &rarr;</code>
            </a>
        @endforeach
    </div>

    {{-- Modular Feature Toggles Form --}}
    <form method="POST" action="{{ lroute('admin.seo.modules') }}" class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-6">
        @csrf
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-4">
            <div>
                <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('admin_seo.dash_mods_heading') }}</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5">{{ __('admin_seo.dash_mods_sub') }}</p>
            </div>
            <button type="submit" class="arc-btn-primary !py-2 !px-4 !text-xs shrink-0">{{ __('admin_seo.dash_save_mods') }}</button>
        </div>

        @foreach($groups as $groupKey => $groupMeta)
            @php $groupMods = array_filter($modules, fn ($m) => ($m['group'] ?? 'foundation') === $groupKey); @endphp
            @if(!empty($groupMods))
                <div class="space-y-3">
                    <div>
                        <h3 class="text-xs font-medium text-slate-600 dark:text-slate-300">{{ $groupMeta['title'] }}</h3>
                        <p class="text-[11px] text-slate-400 dark:text-slate-500">{{ $groupMeta['desc'] }}</p>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                        @foreach($groupMods as $mod)
                            <div class="p-4 rounded-xl border transition-colors flex flex-col justify-between gap-3 {{ $mod['enabled'] ? 'border-teal-200/90 dark:border-teal-900/60 bg-teal-50/25 dark:bg-teal-950/15' : 'border-slate-200/80 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/30 opacity-85' }}">
                                <div class="space-y-2">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                                            <h4 class="text-xs font-medium text-slate-900 dark:text-white">{{ $mod['label'] }}</h4>
                                            <span class="arc-badge {{ $mod['badge'] === 'PRO' ? 'arc-badge-accent' : ($mod['badge'] === 'AI SEO' ? 'arc-badge-ok' : '') }} !text-[10px] !py-0">{{ $mod['badge'] }}</span>
                                        </div>
                                        <input type="checkbox"
                                               name="{{ $mod['key'] }}"
                                               value="1"
                                               {{ $mod['enabled'] ? 'checked' : '' }}
                                               aria-label="{{ __('admin_seo.dash_enable_aria', ['label' => $mod['label']]) }}"
                                               class="arc-seo-toggle">
                                    </div>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 leading-relaxed font-normal">
                                        {{ $mod['description'] }}
                                    </p>
                                </div>
                                @if(!empty($mod['route']))
                                    <div class="pt-2.5 border-t border-slate-200/60 dark:border-slate-800/80 flex items-center justify-between">
                                        <span class="text-[10px] font-medium {{ $mod['enabled'] ? 'text-teal-700 dark:text-teal-400' : 'text-slate-400' }}">
                                            {{ $mod['enabled'] ? __('admin_common.active') : __('admin_common.inactive') }}
                                        </span>
                                        <a href="{{ lroute($mod['route']) }}" class="text-[11px] font-medium text-teal-700 dark:text-teal-400 hover:underline">
                                            {{ __('admin_seo.dash_settings_link') }} &rarr;
                                        </a>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </form>

    {{-- Export & Import SEO Settings JSON --}}
    <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-4">
            <div>
                <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('admin_seo.dash_backup_heading') }}</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5">{{ __('admin_seo.dash_backup_sub') }}</p>
            </div>
            <a href="{{ lroute('admin.seo.export') }}" class="arc-btn-secondary !py-1.5 !px-3.5 !text-xs shrink-0">{{ __('admin_seo.dash_export_btn') }}</a>
        </div>

        <form method="POST" action="{{ lroute('admin.seo.import') }}" class="space-y-3">
            @csrf
            <div>
                <label for="import_json" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">{{ __('admin_seo.dash_import_label') }}</label>
                <textarea id="import_json"
                          name="import_json"
                          rows="3"
                          required
                          placeholder='{"schema":"multibasa-seo-settings-v1","settings":{...}}'
                          class="arc-input font-mono-clean !text-xs"></textarea>
            </div>
            <button type="submit" class="arc-btn-secondary !py-2 !px-4 !text-xs">{{ __('admin_seo.dash_import_btn') }}</button>
        </form>
    </div>
</div>
@endsection

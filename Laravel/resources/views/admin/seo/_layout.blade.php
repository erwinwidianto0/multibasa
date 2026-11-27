@extends('layouts.admin')

@section('title', $seoPageTitle ?? __('admin_seo.layout_page_title_default'))
@section('page_title', $seoBreadcrumb ?? __('admin_seo.layout_page_header_default'))

@section('admin_content')
@php
    $sub = $activeSubmenu ?? 'dashboard';
    $navTabs = [
        ['key' => 'dashboard', 'route' => 'admin.seo', 'label' => __('admin_seo.tab_dashboard')],
        ['key' => 'meta', 'route' => 'admin.seo.meta', 'label' => __('admin_seo.tab_meta')],
        ['key' => 'social', 'route' => 'admin.seo.social', 'label' => __('admin_seo.tab_social')],
        ['key' => 'scripts', 'route' => 'admin.seo.scripts', 'label' => __('admin_seo.tab_scripts')],
        ['key' => 'webmaster', 'route' => 'admin.seo.webmaster', 'label' => __('admin_seo.tab_webmaster')],
        ['key' => 'schema', 'route' => 'admin.seo.schema', 'label' => __('admin_seo.tab_schema')],
        ['key' => 'sitemap', 'route' => 'admin.seo.sitemap', 'label' => __('admin_seo.tab_sitemap')],
        ['key' => 'robots', 'route' => 'admin.seo.robots', 'label' => __('admin_seo.tab_robots')],
        ['key' => 'llms', 'route' => 'admin.seo.llms', 'label' => __('admin_seo.tab_llms')],
        ['key' => 'links-images', 'route' => 'admin.seo.links-images', 'label' => __('admin_seo.tab_links')],
        ['key' => 'redirects', 'route' => 'admin.seo.redirects', 'label' => __('admin_seo.tab_redirects')],
        ['key' => 'bulk-editor', 'route' => 'admin.seo.bulk-editor', 'label' => __('admin_seo.tab_bulk')],
        ['key' => 'analyzer', 'route' => 'admin.seo.analyzer', 'label' => __('admin_seo.tab_analyzer')],
    ];
@endphp

<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-2 border-b border-slate-200/80 dark:border-slate-800">
        <div class="min-w-0">
            <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900 dark:text-white">
                @yield('seo_heading', __('admin_seo.layout_heading_default'))
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-normal mt-0.5">
                @yield('seo_subheading', __('admin_seo.layout_sub_default'))
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ lroute('home') }}" target="_blank" rel="noopener" class="arc-btn-secondary !text-xs !py-1.5 !px-3 inline-flex items-center gap-1.5">
                <span>{{ __('admin_seo.layout_preview_storefront') }}</span>
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                </svg>
            </a>
        </div>
    </div>

    {{-- Responsive Quick Submenu Strip --}}
    <nav class="arc-segmented-control overflow-x-auto max-w-full" aria-label="{{ __('admin_seo.layout_submenu_aria') }}">
        @foreach($navTabs as $item)
            <a href="{{ lroute($item['route']) }}"
               class="arc-segmented-control-item whitespace-nowrap {{ $sub === $item['key'] ? 'active' : '' }}"
               @if($sub === $item['key']) aria-current="page" @endif>
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>

    {{-- Flash Status --}}
    @if(session('status'))
        <div class="p-3.5 rounded-xl bg-teal-50/90 dark:bg-teal-950/35 border border-teal-200 dark:border-teal-800/70 text-teal-900 dark:text-teal-200 text-xs flex items-center gap-2.5">
            <svg class="w-4 h-4 text-teal-700 dark:text-teal-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span class="font-medium">{{ session('status') }}</span>
        </div>
    @endif

    {{-- Flash Error --}}
    @if(session('error'))
        <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/35 border border-rose-200 dark:border-rose-800/70 text-rose-900 dark:text-rose-200 text-xs flex items-center gap-2.5">
            <svg class="w-4 h-4 text-rose-600 dark:text-rose-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
            </svg>
            <span class="font-medium">{{ session('error') }}</span>
        </div>
    @endif

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/35 border border-rose-200 dark:border-rose-800/70 text-rose-900 dark:text-rose-200 text-xs space-y-1">
            <div class="font-medium">{{ __('admin_common.validation_short') }}</div>
            <ul class="list-disc list-inside space-y-0.5 text-rose-700 dark:text-rose-300">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('seo_content')
</div>
@endsection

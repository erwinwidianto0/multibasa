@extends('layouts.admin')

@section('title', $seoPageTitle ?? 'SEO Suite: MultiBasa Admin')
@section('page_title', $seoBreadcrumb ?? 'SEO Suite')

@section('admin_content')
@php
    $sub = $activeSubmenu ?? 'dashboard';
    $navTabs = [
        ['key' => 'dashboard', 'route' => 'admin.seo', 'label' => 'Dashboard Modul'],
        ['key' => 'meta', 'route' => 'admin.seo.meta', 'label' => 'Meta Tag'],
        ['key' => 'social', 'route' => 'admin.seo.social', 'label' => 'Social & OG'],
        ['key' => 'scripts', 'route' => 'admin.seo.scripts', 'label' => 'Header & Footer'],
        ['key' => 'webmaster', 'route' => 'admin.seo.webmaster', 'label' => 'Webmaster & IndexNow'],
        ['key' => 'schema', 'route' => 'admin.seo.schema', 'label' => 'Schema JSON-LD'],
        ['key' => 'sitemap', 'route' => 'admin.seo.sitemap', 'label' => 'Sitemap & RSS'],
        ['key' => 'robots', 'route' => 'admin.seo.robots', 'label' => 'Robots.txt'],
        ['key' => 'llms', 'route' => 'admin.seo.llms', 'label' => 'llms.txt'],
        ['key' => 'links-images', 'route' => 'admin.seo.links-images', 'label' => 'Image SEO & Links'],
        ['key' => 'redirects', 'route' => 'admin.seo.redirects', 'label' => 'Redirects & 404'],
        ['key' => 'bulk-editor', 'route' => 'admin.seo.bulk-editor', 'label' => 'Bulk SEO Editor'],
        ['key' => 'analyzer', 'route' => 'admin.seo.analyzer', 'label' => 'Analyzer & Tools'],
    ];
@endphp

<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-2 border-b border-slate-200/80 dark:border-slate-800">
        <div class="min-w-0">
            <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900 dark:text-white">
                @yield('seo_heading', 'MultiBasa SEO Suite')
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-normal mt-0.5">
                @yield('seo_subheading', 'Pusat kendali SEO modular berstandar Rank Math untuk Storefront publik & CMS Panduan.')
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="arc-btn-secondary !text-xs !py-1.5 !px-3 inline-flex items-center gap-1.5">
                <span>Pratinjau Storefront</span>
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                </svg>
            </a>
        </div>
    </div>

    {{-- Responsive Quick Submenu Strip (works seamlessly even when Sidebar Rail is collapsed) --}}
    <nav class="arc-segmented-control overflow-x-auto max-w-full" aria-label="Submenu SEO Suite">
        @foreach($navTabs as $item)
            <a href="{{ route($item['route']) }}"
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
            <div class="font-medium">Terdapat kesalahan pada isian form:</div>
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

@extends('layouts.app')

@section('title', __('sitemap.page_title'))
@section('meta_description', __('sitemap.meta_description'))
@section('footer_from', 'surface')

@push('head')
@php
    $homeUrl = lroute('home');
    $sitemapUrl = locale_manager()->canonicalUrlForRequest(request());
    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => __('nav.home'),
                'item' => $homeUrl,
            ],
            [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => __('sitemap.heading'),
                'item' => $sitemapUrl,
            ],
        ],
    ];
    $collectionSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => __('sitemap.page_title'),
        'inLanguage' => locale_manager()->bcp47(),
        'url' => $sitemapUrl,
        'description' => __('sitemap.schema_description'),
    ];
@endphp
<script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
<script type="application/ld+json">{!! json_encode($collectionSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
@php
    $pages = $sitemapData['pages'] ?? [];
    $guidesByCategory = $sitemapData['guides_by_category'] ?? [];
    $categories = $sitemapData['categories'] ?? [];
    $counts = $sitemapData['counts'] ?? ['pages' => 0, 'guides' => 0, 'categories' => 0, 'total' => 0];
@endphp

{{-- Editorial Header --}}
<section class="arc-page-hero">
    <div class="arc-hero-mesh" aria-hidden="true"></div>
    <div class="relative z-10 max-w-5xl mx-auto px-4 sm:px-6 space-y-5">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
            <a href="{{ lroute('home') }}" class="hover:text-teal-700 dark:hover:text-teal-400 transition-colors">{{ __('nav.home') }}</a>
            <span aria-hidden="true">&rsaquo;</span>
            <span class="text-slate-800 dark:text-slate-200 font-medium">{{ __('sitemap.heading') }}</span>
        </nav>

        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div class="max-w-2xl space-y-2.5">
                <h1 class="text-3xl sm:text-4xl font-medium tracking-tight text-slate-900 dark:text-white leading-[1.18]">
                    {{ __('sitemap.heading') }}
                </h1>
                <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed font-normal">
                    {{ __('sitemap.subtitle') }}
                </p>
            </div>
            <a href="{{ route('seo.sitemap-index') }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-2 self-start md:self-auto px-3.5 py-2 rounded-lg border border-slate-200/90 dark:border-slate-700 bg-white dark:bg-[#121620] text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-teal-500/70 hover:text-teal-700 dark:hover:text-teal-400 transition-colors shrink-0">
                <span class="font-mono-clean">XML Sitemap Index</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>

        {{-- Summary Pills --}}
        <div class="flex flex-wrap items-center gap-2.5 pt-1 text-xs">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-teal-50 dark:bg-teal-950/60 text-teal-800 dark:text-teal-300 border border-teal-200/70 dark:border-teal-800/70 font-medium tabular-nums">
                {{ __('sitemap.count_total', ['count' => $counts['total']]) }}
            </span>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[var(--surface-muted)] dark:bg-slate-800/80 text-slate-700 dark:text-slate-300 border border-[var(--border)] dark:border-slate-700 tabular-nums">
                {{ __('sitemap.count_pages', ['count' => $counts['pages']]) }}
            </span>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[var(--surface-muted)] dark:bg-slate-800/80 text-slate-700 dark:text-slate-300 border border-[var(--border)] dark:border-slate-700 tabular-nums">
                {{ __('sitemap.count_guides', ['count' => $counts['guides']]) }}
            </span>
        </div>
    </div>
</section>

<div class="arc-band arc-band-surface">
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-12 lg:py-16 space-y-12">
    {{-- Section 1: Storefront Pages --}}
    @if(!empty($pages))
        <section aria-labelledby="sitemap-pages-heading" class="space-y-4">
            <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-200/80 dark:border-slate-800">
                <h2 id="sitemap-pages-heading" class="text-lg font-medium text-slate-900 dark:text-white">
                    {{ __('sitemap.section_pages') }}
                </h2>
                <span class="text-xs text-slate-500 dark:text-slate-400 font-mono-clean tabular-nums">{{ __('sitemap.pages_badge', ['count' => count($pages)]) }}</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                @foreach($pages as $page)
                    <a href="{{ $page['path'] }}"
                       class="group block rounded-xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-[#121620] p-4 sm:p-5 hover:border-teal-500/70 dark:hover:border-teal-600/70 hover:shadow-sm transition-all">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-medium text-slate-900 dark:text-white group-hover:text-teal-700 dark:group-hover:text-teal-400 transition-colors">
                                        {{ $page['label'] }}
                                    </span>
                                    <code class="text-[11px] font-mono-clean px-1.5 py-0.5 rounded bg-[var(--surface-muted)] dark:bg-slate-800 text-slate-600 dark:text-slate-400">{{ $page['path'] }}</code>
                                </div>
                                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed line-clamp-2">
                                    {{ $page['description'] }}
                                </p>
                            </div>
                            <span class="text-slate-400 group-hover:text-teal-600 dark:group-hover:text-teal-400 group-hover:translate-x-0.5 transition-all shrink-0 text-sm" aria-hidden="true">&rarr;</span>
                        </div>
                        <div class="mt-3 pt-2.5 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
                            <span>{{ __('sitemap.updated_prefix') }} {{ $page['lastmod_human'] }}</span>
                            <span class="font-mono-clean text-teal-700/80 dark:text-teal-400/80">{{ __('sitemap.open_page') }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Section 2: Guides Grouped by Category --}}
    @if(!empty($guidesByCategory))
        <section aria-labelledby="sitemap-guides-heading" class="space-y-6">
            <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-200/80 dark:border-slate-800">
                <h2 id="sitemap-guides-heading" class="text-lg font-medium text-slate-900 dark:text-white">
                    {{ __('sitemap.section_guides') }}
                </h2>
                <span class="text-xs text-slate-500 dark:text-slate-400 font-mono-clean tabular-nums">{{ __('sitemap.articles_badge', ['count' => $counts['guides']]) }}</span>
            </div>

            <div class="space-y-6">
                @foreach($guidesByCategory as $group)
                    <div class="rounded-xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-[#121620] overflow-hidden">
                        <div class="px-5 py-3.5 bg-[var(--surface-muted)] dark:bg-slate-900/50 border-b border-slate-200/80 dark:border-slate-800 flex items-center justify-between gap-3">
                            <h3 class="text-xs font-medium text-slate-700 dark:text-slate-300">
                                {{ $group['name'] }}
                            </h3>
                            <span class="text-[11px] font-mono-clean text-slate-500 dark:text-slate-400 tabular-nums">
                                {{ __('sitemap.guides_badge', ['count' => count($group['items'])]) }}
                            </span>
                        </div>
                        <ul class="divide-y divide-slate-100 dark:divide-slate-800/80">
                            @foreach($group['items'] as $guide)
                                <li>
                                    <a href="{{ $guide['path'] }}"
                                       class="group flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-5 py-3.5 hover:bg-teal-50/40 dark:hover:bg-teal-950/20 transition-colors">
                                        <div class="min-w-0 space-y-0.5">
                                            <div class="text-sm font-medium text-slate-900 dark:text-white group-hover:text-teal-700 dark:group-hover:text-teal-400 transition-colors">
                                                {{ $guide['title'] }}
                                            </div>
                                            @if(!empty($guide['excerpt']))
                                                <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-1">
                                                    {{ $guide['excerpt'] }}
                                                </p>
                                            @endif
                                        </div>
                                        <div class="flex items-center gap-3 shrink-0 text-[11px] font-mono-clean text-slate-500 dark:text-slate-400 tabular-nums">
                                            <span>{{ $guide['lastmod_human'] }}</span>
                                            <span class="text-teal-700 dark:text-teal-400 group-hover:translate-x-0.5 transition-transform" aria-hidden="true">&rarr;</span>
                                        </div>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Section 3: Optional Category Filter Links --}}
    @if(!empty($categories))
        <section aria-labelledby="sitemap-categories-heading" class="space-y-4">
            <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-200/80 dark:border-slate-800">
                <h2 id="sitemap-categories-heading" class="text-lg font-medium text-slate-900 dark:text-white">
                    {{ __('sitemap.section_categories') }}
                </h2>
                <span class="text-xs text-slate-500 dark:text-slate-400 font-mono-clean tabular-nums">{{ __('sitemap.categories_badge', ['count' => count($categories)]) }}</span>
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach($categories as $cat)
                    <a href="{{ $cat['path'] }}"
                       class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-[#121620] text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-teal-500/70 hover:text-teal-700 dark:hover:text-teal-400 transition-colors">
                        <span>{{ $cat['name'] }}</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>
</div>
@endsection

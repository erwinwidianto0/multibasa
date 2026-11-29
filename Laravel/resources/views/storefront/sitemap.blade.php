@extends('layouts.app')

@section('title', __('sitemap.page_title'))
@section('meta_description', __('sitemap.meta_description'))
@section('footer_from', 'background')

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

<div data-storefront-stage-root>
{{-- Editorial Aurora Hero Header --}}
<section class="hm-subpage-hero hm-aurora-stage">
    @include('storefront.partials.aurora-backdrop')
    <div class="hm-subpage-hero-inner space-y-5">
        <nav aria-label="Breadcrumb" class="hm-subpage-breadcrumb !mb-2">
            <a href="{{ lroute('home') }}">{{ __('nav.home') }}</a>
            <span aria-hidden="true">&rsaquo;</span>
            <span class="text-[#f5fbf8] font-medium">{{ __('sitemap.heading') }}</span>
        </nav>

        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div class="max-w-2xl space-y-2.5">
                <h1 class="hm-subpage-title hm-hero-enter">
                    {{ __('sitemap.heading') }}
                </h1>
                <p class="hm-subpage-sub hm-hero-enter-d1">
                    {{ __('sitemap.subtitle') }}
                </p>
            </div>
            <a href="{{ route('seo.sitemap-index') }}" target="_blank" rel="noopener"
               class="hm-pill-ghost !py-2.5 !px-4 !text-xs shrink-0 self-start md:self-auto">
                <span class="font-mono-clean">XML Sitemap Index</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>

        {{-- Summary Pills --}}
        <div class="flex flex-wrap items-center gap-2.5 pt-1 text-xs hm-hero-enter-d2">
            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-white/10 text-[#bdf3df] border border-[#9aeccd]/25 font-medium tabular-nums">
                {{ __('sitemap.count_total', ['count' => $counts['total']]) }}
            </span>
            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-white/5 text-[#f5fbf8]/85 border border-white/15 tabular-nums">
                {{ __('sitemap.count_pages', ['count' => $counts['pages']]) }}
            </span>
            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-white/5 text-[#f5fbf8]/85 border border-white/15 tabular-nums">
                {{ __('sitemap.count_guides', ['count' => $counts['guides']]) }}
            </span>
        </div>
    </div>
</section>

<div class="hm-sheet hm-sheet-standalone">
<div class="hm-container py-12 lg:py-16 space-y-12">
    {{-- Section 1: Storefront Pages --}}
    @if(!empty($pages))
        <section aria-labelledby="sitemap-pages-heading" class="space-y-5" data-hm-reveal>
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-[var(--border)]">
                <h2 id="sitemap-pages-heading" class="text-xl font-normal tracking-tight text-[var(--foreground)]">
                    {{ __('sitemap.section_pages') }}
                </h2>
                <span class="text-xs text-[var(--text-muted)] font-mono-clean tabular-nums">{{ __('sitemap.pages_badge', ['count' => count($pages)]) }}</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($pages as $page)
                    <a href="{{ $page['path'] }}"
                       data-hm-tilt
                       class="hm-card group block p-5 sm:p-6 hover:border-[var(--hm-accent)] transition-colors">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0 space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-medium text-[var(--foreground)] group-hover:text-[var(--hm-accent)] transition-colors">
                                        {{ $page['label'] }}
                                    </span>
                                    <code class="text-[11px] font-mono-clean px-2 py-0.5 rounded-full bg-[var(--hm-card-muted)] text-[var(--text-secondary)]">{{ $page['path'] }}</code>
                                </div>
                                <p class="text-xs text-[var(--text-secondary)] leading-relaxed line-clamp-2">
                                    {{ $page['description'] }}
                                </p>
                            </div>
                            <span class="text-[var(--text-muted)] group-hover:text-[var(--hm-accent)] group-hover:translate-x-0.5 transition-all shrink-0 text-sm" aria-hidden="true">&rarr;</span>
                        </div>
                        <div class="mt-3.5 pt-2.5 border-t border-[var(--border-subtle)] flex items-center justify-between text-[11px] text-[var(--text-muted)]">
                            <span>{{ __('sitemap.updated_prefix') }} {{ $page['lastmod_human'] }}</span>
                            <span class="font-mono-clean text-[var(--hm-accent-strong)]">{{ __('sitemap.open_page') }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Section 2: Guides Grouped by Category --}}
    @if(!empty($guidesByCategory))
        <section aria-labelledby="sitemap-guides-heading" class="space-y-6" data-hm-reveal>
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-[var(--border)]">
                <h2 id="sitemap-guides-heading" class="text-xl font-normal tracking-tight text-[var(--foreground)]">
                    {{ __('sitemap.section_guides') }}
                </h2>
                <span class="text-xs text-[var(--text-muted)] font-mono-clean tabular-nums">{{ __('sitemap.articles_badge', ['count' => $counts['guides']]) }}</span>
            </div>

            <div class="space-y-6">
                @foreach($guidesByCategory as $group)
                    <div class="hm-card overflow-hidden">
                        <div class="px-6 py-4 bg-[var(--hm-card-muted)] border-b border-[var(--border)] flex items-center justify-between gap-3">
                            <h3 class="text-xs font-medium text-[var(--foreground)]">
                                {{ $group['name'] }}
                            </h3>
                            <span class="text-[11px] font-mono-clean text-[var(--text-muted)] tabular-nums">
                                {{ __('sitemap.guides_badge', ['count' => count($group['items'])]) }}
                            </span>
                        </div>
                        <ul class="divide-y divide-[var(--border-subtle)]">
                            @foreach($group['items'] as $guide)
                                <li>
                                    <a href="{{ $guide['path'] }}"
                                       class="group flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-6 py-4 hover:bg-[var(--hm-accent-soft)]/45 transition-colors">
                                        <div class="min-w-0 space-y-0.5">
                                            <div class="text-sm font-medium text-[var(--foreground)] group-hover:text-[var(--hm-accent)] transition-colors">
                                                {{ $guide['title'] }}
                                            </div>
                                            @if(!empty($guide['excerpt']))
                                                <p class="text-xs text-[var(--text-secondary)] line-clamp-1">
                                                    {{ $guide['excerpt'] }}
                                                </p>
                                            @endif
                                        </div>
                                        <div class="flex items-center gap-3 shrink-0 text-[11px] font-mono-clean text-[var(--text-muted)] tabular-nums">
                                            <span>{{ $guide['lastmod_human'] }}</span>
                                            <span class="text-[var(--hm-accent)] group-hover:translate-x-0.5 transition-transform" aria-hidden="true">&rarr;</span>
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
        <section aria-labelledby="sitemap-categories-heading" class="space-y-4" data-hm-reveal>
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-[var(--border)]">
                <h2 id="sitemap-categories-heading" class="text-xl font-normal tracking-tight text-[var(--foreground)]">
                    {{ __('sitemap.section_categories') }}
                </h2>
                <span class="text-xs text-[var(--text-muted)] font-mono-clean tabular-nums">{{ __('sitemap.categories_badge', ['count' => count($categories)]) }}</span>
            </div>
            <div class="flex flex-wrap gap-2.5">
                @foreach($categories as $cat)
                    <a href="{{ $cat['path'] }}"
                       class="inline-flex items-center gap-2 px-4 py-2 rounded-full border border-[var(--border)] bg-[var(--hm-card)] text-xs font-medium text-[var(--foreground)] hover:border-[var(--hm-accent)] hover:text-[var(--hm-accent)] transition-colors">
                        <span>{{ $cat['name'] }}</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>
</div>
</div>
@endsection

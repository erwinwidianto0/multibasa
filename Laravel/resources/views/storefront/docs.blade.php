@extends('layouts.app')

@section('footer_from', 'background')

@push('head')
    @vite(['resources/css/docs.css'])
@endpush

@php
    $docSeoSvc = app(\App\Services\Seo\SeoSettingsService::class);
    $docLocale = current_locale();
    $docLocaleMgr = locale_manager();
    $docSiteSettings = $docSeoSvc->allSettings();
    $docCanonicalBase = $docSeoSvc->canonicalBase($docSiteSettings);
    $docsIndexIdPath = $docLocaleMgr->route('docs', [], 'id', false);
    $docsIndexEnPath = $docLocaleMgr->route('docs', [], 'en', false);
    $docsIndexPath = $docLocaleMgr->route('docs', [], $docLocale, false);
    $docsIndexSwitchId = $docLocaleMgr->switchUrlForRelativePath(request(), 'id', $docsIndexIdPath);
    $docsIndexSwitchEn = $docLocaleMgr->switchUrlForRelativePath(request(), 'en', $docsIndexEnPath);
    $docsIndexSwitchMap = [];
    foreach ($docLocaleMgr->supportedLocales() as $locCode) {
        $locIdxPath = $docLocaleMgr->route('docs', [], $locCode, false);
        $docsIndexSwitchMap[$locCode] = $docLocaleMgr->switchUrlForRelativePath(request(), $locCode, $locIdxPath);
    }
    $docsIndexAltId = $docCanonicalBase . $docsIndexIdPath;
    $docsIndexAltEn = $docCanonicalBase . $docsIndexEnPath;
    $docsIndexCanonical = $docCanonicalBase . $docsIndexPath;
@endphp

@if(!empty($activeGuide))
    @php
        $breadcrumbCfg = $docSeoSvc->breadcrumbConfig($docSiteSettings, $docLocale);
        $renderedActive = $activeGuide->renderWithToc($docLocale);
        $activeToc = count($renderedActive['items']) >= 2 ? $renderedActive['items'] : [];
        $activeTitle = $activeGuide->localizedTitle($docLocale);
        $activeExcerpt = $activeGuide->localizedExcerpt($docLocale);
        $activeSlug = $activeGuide->localizedSlug($docLocale);
        $transformedActiveHtml = app(\App\Services\Seo\ContentSeoTransformer::class)->transformHtml($renderedActive['html'], $activeTitle);
        $isGuideFallbackLocale = $docLocale !== 'id' && ! $activeGuide->hasCompleteTranslation($docLocale);
        $guideCanonicalUrl = trim((string) ($activeGuide->canonical_url ?? '')) ?: locale_manager()->canonicalUrlForRequest(request(), $activeGuide);
        $docsCanonicalUrl = lroute('docs');
        $guideSeoTitle = $docSeoSvc->formatGuideTitle($activeGuide, $docSiteSettings, $docLocale);
        $guideSeoDesc = $activeGuide->localizedSeo('meta_description', $docLocale) ?: $activeExcerpt;
        $guideOgTitle = trim((string) ($activeGuide->localizedSeo('og_title', $docLocale) ?? '')) ?: $guideSeoTitle;
        $guideOgDesc = trim((string) ($activeGuide->localizedSeo('og_description', $docLocale) ?? '')) ?: $guideSeoDesc;
        $guideAuthorName = $activeGuide->localizedAuthorName($docLocale);
        $guideCategoryName = $activeGuide->category?->localizedName($docLocale) ?? __('docs.default_category');
        $ogWatermarkOn = !empty($docSiteSettings['seo_og_watermark_enabled']) && $docSiteSettings['seo_og_watermark_enabled'] === '1';
        $guideImageUrl = trim((string) ($activeGuide->og_image ?? ''))
            ?: ($ogWatermarkOn ? ($docCanonicalBase . '/og-image/' . $activeGuide->slug . '.png') : $activeGuide->resolveImageUrl());
        $guideImageAlt = $activeGuide->localizedImageAlt($docLocale);
        $guidePublishedIso = ($activeGuide->published_at ?? $activeGuide->created_at)?->toIso8601String();
        $guideModifiedIso = ($activeGuide->updated_at ?? $activeGuide->published_at ?? $activeGuide->created_at)?->toIso8601String();
    @endphp
    @section('title', $guideSeoTitle)
    @section('meta_description', $guideSeoDesc)
    @section('og_type', 'article')
    @section('og_title', $guideOgTitle)
    @section('og_description', $guideOgDesc)
    @section('og_image', $guideImageUrl)
    @section('og_image_alt', $guideImageAlt)
    @section('canonical_url', $guideCanonicalUrl)
    @section('article_published_time', $guidePublishedIso)
    @section('article_modified_time', $guideModifiedIso)
    @section('article_author', $guideAuthorName)
    @section('article_section', $guideCategoryName)
    @if(!empty($isPreview))
        @section('robots', 'noindex, nofollow')
    @elseif(!empty($isGuideFallbackLocale))
        @section('robots', 'noindex, follow')
    @elseif(!empty($activeGuide->seo_robots))
        @section('robots', $activeGuide->seo_robots)
    @endif

    @push('head')
        @php
            $articleSchema = $docSeoSvc->buildGuideSchema(
                $activeGuide,
                $guideCanonicalUrl,
                $guideImageUrl,
                (string) $guideSeoDesc,
                $activeToc,
                $docSiteSettings,
                $docLocale
            );

            $breadcrumbSchema = $breadcrumbCfg['enabled'] ? [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    [
                        '@type' => 'ListItem',
                        'position' => 1,
                        'name' => $breadcrumbCfg['home_label'],
                        'item' => lroute('home'),
                    ],
                    [
                        '@type' => 'ListItem',
                        'position' => 2,
                        'name' => __('nav.docs'),
                        'item' => $docsCanonicalUrl,
                    ],
                    [
                        '@type' => 'ListItem',
                        'position' => 3,
                        'name' => $activeTitle,
                        'item' => $guideCanonicalUrl,
                    ],
                ],
            ] : null;

            $inlineFaqSchema = null;
            if ((string) ($activeGuide->schema_type ?? '') !== 'FAQPage' && $docSeoSvc->isModuleEnabled('seo_mod_schema', $docSiteSettings)) {
                $inlineFaqItems = $docSeoSvc->extractDetailsFaqPairs((string) ($transformedActiveHtml ?? $renderedActive['html']));
                if ($inlineFaqItems !== []) {
                    $inlineFaqLocale = ($docLocale === 'id' || $activeGuide->hasCompleteTranslation($docLocale)) ? $docLocale : 'en';
                    $inlineFaqSchema = $docSeoSvc->buildFaqPageSchema(
                        $activeTitle,
                        $inlineFaqItems,
                        $guideCanonicalUrl,
                        $docLocaleMgr->bcp47($inlineFaqLocale)
                    );
                }
            }
        @endphp
        <script type="application/ld+json">{!! json_encode($articleSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
        @if($breadcrumbSchema !== null)
            <script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
        @endif
        @if($inlineFaqSchema !== null)
            <script type="application/ld+json">{!! json_encode($inlineFaqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
        @endif
    @endpush
@else
    @php
        $docSeoSvc = app(\App\Services\Seo\SeoSettingsService::class);
        $breadcrumbCfg = $docSeoSvc->breadcrumbConfig($docSiteSettings, $docLocale);
        $renderedActive = ['html' => '', 'items' => []];
        $activeToc = [];
        $activeTitle = '';
        $activeExcerpt = '';
        $activeSlug = '';
    @endphp
    @section('title', __('docs.index_page_title'))
    @section('meta_description', __('docs.index_meta_description'))
@endif

@section('content')
<div data-storefront-stage-root>
@if(!empty($isPreview) && !empty($activeGuide))
    <div class="border-b border-amber-500/40 bg-amber-950/90 text-amber-100 relative z-20">
        <div class="hm-container py-2.5 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-2">
                <span class="arc-badge arc-badge-warn">{{ __('docs.preview_badge') }}</span>
                <span>{{ __('docs.preview_notice') }}</span>
            </div>
            <a href="{{ route('admin.guides.edit', $activeGuide) }}" class="arc-btn-secondary !py-1 !px-3 !text-xs">
                {{ __('docs.back_to_editor') }}
            </a>
        </div>
    </div>
@endif

{{-- Arc UI Blog Grid Specification (@uiarc/blog-grid) harmonized with Aurora Jade Stage --}}
<section class="arc-blog-root relative overflow-x-clip"
         aria-label="{{ __('docs.section_aria') }}"
         data-active-slug="{{ $activeSlug }}"
         data-docs-base-url="{{ lroute('docs') }}"
         data-docs-base-path="{{ $docsIndexPath }}"
         data-index-switch-id="{{ $docsIndexSwitchId }}"
         data-index-switch-en="{{ $docsIndexSwitchEn }}"
         data-index-switch-map='@json($docsIndexSwitchMap)'
         data-index-canonical="{{ $docsIndexCanonical }}"
         data-index-alt-id="{{ $docsIndexAltId }}"
         data-index-alt-en="{{ $docsIndexAltEn }}">
    <div class="arc-blog-inner relative z-10">
        @if(empty($activeGuide))
            @include('storefront.partials.docs-archive')
        @else
            @include('storefront.partials.docs-reader')
        @endif
    </div>
</section>

<div class="hm-docs-lower-sheet">
@if(!empty($activeGuide))
{{-- Related Guides Section (Rendered ONLY on single article detail view) --}}
<section id="related-guides" class="arc-blog-related-section arc-band py-16" aria-label="{{ __('docs.related_heading') }}">
    <div class="hm-container">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
            <div class="max-w-2xl">
                <span class="arc-badge arc-badge-accent inline-block w-fit mb-2 arc-related-badge">{{ __('docs.related_badge') }}</span>
                <h2 class="text-2xl sm:text-3xl font-normal tracking-tight text-[var(--foreground)] arc-related-heading">{{ __('docs.related_heading') }}</h2>
                <p class="text-xs sm:text-sm text-[var(--text-secondary)] mt-1 font-normal arc-related-description">
                    {{ str_replace(':category', $guideCategoryName, __('js.related_desc_tpl')) }}
                </p>
            </div>
            <a href="{{ lroute('docs') }}" class="arc-btn-secondary !py-2 !px-4 !text-xs shrink-0 inline-flex items-center gap-1.5 w-fit">
                <span>{{ __('docs.related_all_link') }}</span>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
            </a>
        </div>

        <div class="arc-blog-related-grid grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse(($relatedGuides ?? collect()) as $related)
                @php
                    $relTitle = $related->localizedTitle($docLocale);
                    $relSlug = $related->localizedSlug($docLocale);
                @endphp
                <a class="arc-blog-card" href="{{ lroute('docs.show', ['guide' => $related]) }}" data-post-id="{{ $relSlug }}">
                    <div class="arc-blog-image-frame">
                        <img class="arc-blog-image" src="{{ $related->resolveImageUrl() }}" alt="{{ $related->localizedImageAlt($docLocale) }}" loading="lazy">
                    </div>
                    <div class="arc-blog-card-body">
                        <div class="arc-blog-meta">
                            <span class="arc-blog-meta-category">{{ $related->category?->localizedName($docLocale) ?? __('docs.general_category') }}</span>
                            <span aria-hidden="true">·</span>
                            <time datetime="{{ $related->published_at?->format('Y-m-d') ?? now()->format('Y-m-d') }}">{{ $related->formattedDate($docLocale) }}</time>
                        </div>
                        <h3 class="arc-blog-card-title">{{ $relTitle }}</h3>
                        <p class="arc-blog-excerpt">{{ $related->localizedExcerpt($docLocale) }}</p>
                        <div class="arc-blog-byline">
                            <img class="arc-blog-avatar" src="{{ $related->resolveAvatarUrl() }}" alt="" width="26" height="26" loading="lazy">
                            <span class="arc-blog-author-name">{{ $related->localizedAuthorName($docLocale) }}</span>
                            <span class="arc-blog-read-time">{{ $related->read_time }} {{ __('docs.min_read') }}</span>
                        </div>
                    </div>
                </a>
            @empty
                <p class="text-sm text-[var(--text-muted)] col-span-3">{{ __('docs.no_related_guides') }}</p>
            @endforelse
        </div>
    </div>
</section>
@else
{{-- Troubleshooting Accordion Section (Rendered ONLY on archive index view) --}}
<section id="troubleshooting-section" class="max-w-4xl mx-auto px-4 sm:px-6 py-16" aria-label="{{ __('docs.troubleshoot_aria') }}">
    <div class="space-y-2 mb-8 text-center sm:text-left">
        <h2 id="docs-faq-title" class="hm-section-title arc-section-title text-2xl sm:text-3xl font-normal tracking-tight text-[var(--foreground)]">{{ __('docs.troubleshoot_title') }}</h2>
        <p class="hm-section-lead arc-section-lead text-xs sm:text-sm text-[var(--text-secondary)] font-normal">{{ __('docs.troubleshoot_subtitle') }}</p>
    </div>

    <div class="space-y-3">
        <details class="hm-card p-5 arc-accordion group">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-[var(--foreground)] select-none cursor-pointer">
                <span>{{ __('docs.ts_1_q') }}</span>
                <svg class="w-4 h-4 text-[var(--text-muted)] arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-[var(--text-secondary)] font-normal leading-relaxed pt-3 border-t border-[var(--border-subtle)] mt-3">
                {!! __('docs.ts_1_a') !!}
            </p>
        </details>

        <details class="hm-card p-5 arc-accordion group">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-[var(--foreground)] select-none cursor-pointer">
                <span>{{ __('docs.ts_2_q') }}</span>
                <svg class="w-4 h-4 text-[var(--text-muted)] arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-[var(--text-secondary)] font-normal leading-relaxed pt-3 border-t border-[var(--border-subtle)] mt-3">
                {{ __('docs.ts_2_a') }}
            </p>
        </details>

        <details class="hm-card p-5 arc-accordion group">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-[var(--foreground)] select-none cursor-pointer">
                <span>{{ __('docs.ts_3_q') }}</span>
                <svg class="w-4 h-4 text-[var(--text-muted)] arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-[var(--text-secondary)] font-normal leading-relaxed pt-3 border-t border-[var(--border-subtle)] mt-3">
                {!! __('docs.ts_3_a') !!}
            </p>
        </details>
    </div>
</section>
@endif
</div>

@if(!empty($activeGuide))
{{-- Accessible Image Lightbox Preview (Single article detail only) --}}
<div id="arcImageLightbox" class="arc-lightbox" role="dialog" aria-modal="true" aria-label="{{ __('docs.lightbox_aria') }}" hidden>
    <button type="button" class="arc-lightbox-close" aria-label="{{ __('docs.lightbox_close_aria') }}">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
    </button>
    <figure class="arc-lightbox-figure">
        <img class="arc-lightbox-img" alt="">
        <figcaption class="arc-lightbox-caption" hidden></figcaption>
    </figure>
</div>
@else
{{-- Lightweight Index-Only JSON Payload for Client-Side Category Filter & Pagination (No full article HTML bloat) --}}
<script type="application/json" id="arcBlogPostsData">@json($guidesPayload ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE)</script>
@endif
</div>
@endsection

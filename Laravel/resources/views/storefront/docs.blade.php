@extends('layouts.app')

@php
    try {
        $docSiteSettings = \App\Models\SiteSetting::allCached();
    } catch (\Throwable) {
        $docSiteSettings = [];
    }
    $docCanonicalBase = rtrim((string) ($docSiteSettings['canonical_base_url'] ?? config('app.url')), '/');
@endphp

@if(!empty($activeGuide))
    @php
        $renderedActive = $activeGuide->renderWithToc();
        $activeToc = count($renderedActive['items']) >= 2 ? $renderedActive['items'] : [];
        $transformedActiveHtml = app(\App\Services\Seo\ContentSeoTransformer::class)->transformHtml($renderedActive['html'], (string) $activeGuide->title);
        $guideCanonicalUrl = trim((string) ($activeGuide->canonical_url ?? '')) ?: ($docCanonicalBase . '/panduan/' . $activeGuide->slug);
        $docsCanonicalUrl = $docCanonicalBase . '/panduan';
        $guideSeoTitle = ($activeGuide->meta_title ?: $activeGuide->title) . ': MultiBasa';
        $guideSeoDesc = $activeGuide->meta_description ?: $activeGuide->excerpt;
        $guideOgTitle = trim((string) ($activeGuide->og_title ?? '')) ?: $guideSeoTitle;
        $guideOgDesc = trim((string) ($activeGuide->og_description ?? '')) ?: $guideSeoDesc;
        $guideAuthorName = $activeGuide->author_name ?: 'Tim MultiBasa';
        $guideCategoryName = $activeGuide->category?->name ?? 'Dokumentasi';
        $guideImageUrl = trim((string) ($activeGuide->og_image ?? '')) ?: $activeGuide->resolveImageUrl();
        $guideImageAlt = $activeGuide->image_alt ?: $activeGuide->title;
        $guidePublishedIso = ($activeGuide->published_at ?? $activeGuide->created_at)?->toIso8601String();
        $guideModifiedIso = ($activeGuide->updated_at ?? $activeGuide->published_at ?? $activeGuide->created_at)?->toIso8601String();
        $guideSchemaType = in_array((string) ($activeGuide->schema_type ?? ''), ['TechArticle', 'Article', 'HowTo', 'FAQPage', 'VideoObject'], true)
            ? (string) $activeGuide->schema_type
            : 'TechArticle';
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
    @elseif(!empty($activeGuide->seo_robots))
        @section('robots', $activeGuide->seo_robots)
    @endif

    @push('head')
        @php
            $articleSchema = [
                '@context' => 'https://schema.org',
                '@type' => $guideSchemaType,
                'headline' => $activeGuide->meta_title ?: $activeGuide->title,
                'description' => $guideSeoDesc,
                'image' => $guideImageUrl,
                'datePublished' => $guidePublishedIso,
                'dateModified' => $guideModifiedIso,
                'inLanguage' => 'id-ID',
                'articleSection' => $guideCategoryName,
                'author' => [
                    '@type' => 'Person',
                    'name' => $guideAuthorName,
                ],
                'publisher' => [
                    '@type' => 'Organization',
                    'name' => 'MultiBasa',
                    'url' => $docCanonicalBase,
                    'logo' => [
                        '@type' => 'ImageObject',
                        'url' => asset('images/multibasa-logo.png'),
                    ],
                ],
                'mainEntityOfPage' => [
                    '@type' => 'WebPage',
                    '@id' => $guideCanonicalUrl,
                ],
            ];

            if (!empty($activeToc)) {
                $articleSchema['hasPart'] = array_map(
                    static fn (array $tocItem): array => [
                        '@type' => 'WebPageElement',
                        'name' => $tocItem['text'],
                        'url' => $guideCanonicalUrl . '#' . $tocItem['id'],
                    ],
                    $activeToc
                );
            }

            $breadcrumbSchema = [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    [
                        '@type' => 'ListItem',
                        'position' => 1,
                        'name' => 'Beranda',
                        'item' => $docCanonicalBase,
                    ],
                    [
                        '@type' => 'ListItem',
                        'position' => 2,
                        'name' => 'Panduan',
                        'item' => $docsCanonicalUrl,
                    ],
                    [
                        '@type' => 'ListItem',
                        'position' => 3,
                        'name' => $activeGuide->title,
                        'item' => $guideCanonicalUrl,
                    ],
                ],
            ];
        @endphp
        <script type="application/ld+json">{!! json_encode($articleSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
        <script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    @endpush
@else
    @php
        $renderedActive = ['html' => '', 'items' => []];
        $activeToc = [];
    @endphp
    @section('title', 'Panduan Instalasi dan Dokumentasi Teknis: MultiBasa')
@endif

@section('content')
@if(!empty($isPreview) && !empty($activeGuide))
    <div class="border-b border-amber-200 dark:border-amber-800/70 bg-amber-50/90 dark:bg-amber-950/40 text-amber-950 dark:text-amber-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-2.5 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-2">
                <span class="arc-badge arc-badge-warn">Pratinjau draf</span>
                <span>Panduan ini masih berstatus draf dan hanya terlihat oleh Administrator.</span>
            </div>
            <a href="{{ route('admin.guides.edit', $activeGuide) }}" class="arc-btn-secondary !py-1 !px-3 !text-xs">
                Kembali ke editor
            </a>
        </div>
    </div>
@endif

{{-- Arc UI Blog Grid Specification (@uiarc/blog-grid) --}}
<section class="arc-blog-root"
         aria-label="Panduan dan Dokumentasi Teknis MultiBasa"
         data-active-slug="{{ $activeGuide?->slug ?? '' }}"
         data-docs-base-url="{{ route('docs') }}">
    <div class="arc-blog-inner">
        {{-- Index View: Header, Category Filters, Featured Post, Card Grid, & Pagination --}}
        <div class="arc-blog-index" style="{{ !empty($activeGuide) ? 'display: none;' : '' }}">
            <header class="arc-blog-header">
                <span class="arc-badge arc-badge-accent inline-block w-fit">Pusat Pengetahuan &amp; Onboarding</span>
                @if(empty($activeGuide))
                    <h1 class="arc-blog-title">Panduan instalasi dan dokumentasi teknis</h1>
                @else
                    <p class="arc-blog-title" aria-hidden="true">Panduan instalasi dan dokumentasi teknis</p>
                @endif
                <p class="arc-blog-description">
                    Pelajari langkah instalasi, konfigurasi AI tanpa perantara (BYOK), integrasi WooCommerce HPOS, Elementor v3/v4, serta arsitektur SEO internasional Google.
                </p>
            </header>

            {{-- Category Filter Pills (@uiarc/blog-grid — Dynamic from Database) --}}
            <div class="arc-blog-filters" role="group" aria-label="Filter kategori panduan">
                <button type="button" class="arc-blog-filter" data-category="Semua" aria-pressed="true">
                    Semua
                </button>
                @foreach(($categories ?? collect()) as $cat)
                    <button type="button" class="arc-blog-filter" data-category="{{ $cat->name }}" aria-pressed="false">
                        {{ $cat->name }}
                    </button>
                @endforeach
            </div>

            {{-- Post Stack: Featured + Grid + Pagination --}}
            <div class="arc-blog-stack">
                <div class="arc-blog-page">
                    {{-- Featured Slot (Only on Page 1) --}}
                    <div class="arc-blog-featured-slot"></div>

                    {{-- 3-Column Card Grid --}}
                    <div class="arc-blog-grid"></div>

                    {{-- Empty State --}}
                    <p class="arc-blog-empty" style="display: none;">Belum ada panduan dalam kategori ini.</p>
                </div>

                {{-- Pagination Nav --}}
                <nav class="arc-blog-pagination" aria-label="Navigasi halaman panduan" style="display: none;">
                    <button type="button" class="arc-blog-page-step" data-step="prev" aria-label="Halaman sebelumnya">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"></polyline></svg>
                        <span>Sebelumnya</span>
                    </button>
                    <div class="arc-blog-page-numbers"></div>
                    <button type="button" class="arc-blog-page-step" data-step="next" aria-label="Halaman selanjutnya">
                        <span>Selanjutnya</span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>
                    </button>
                </nav>
            </div>
        </div>

        {{-- In-Place Article Reader (@uiarc/blog-grid) --}}
        <article class="arc-blog-reader {{ !empty($activeToc) ? 'has-toc' : '' }}" style="{{ !empty($activeGuide) ? 'display: grid;' : 'display: none;' }}" aria-label="Pembaca Panduan">
            <div class="arc-blog-reader-topbar">
                <button type="button" class="arc-blog-back">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                    <span>Semua panduan</span>
                </button>

                <nav class="arc-blog-breadcrumb" aria-label="Breadcrumb">
                    <ol class="arc-blog-breadcrumb-list">
                        <li><a href="{{ route('home') }}">Beranda</a></li>
                        <li aria-hidden="true" class="arc-blog-breadcrumb-sep">/</li>
                        <li><a href="{{ route('docs') }}">Panduan</a></li>
                        <li aria-hidden="true" class="arc-blog-breadcrumb-sep">/</li>
                        <li class="arc-breadcrumb-category" aria-current="page">{{ $activeGuide?->category?->name ?? 'Umum' }}</li>
                    </ol>
                </nav>
            </div>

            <header class="arc-blog-reader-head">
                <div class="arc-blog-meta">
                    @php $updatedLabel = $activeGuide?->formattedUpdatedDate(); @endphp
                    <span class="arc-blog-meta-category {{ $activeGuide ? 'arc-category-' . ($activeGuide->category?->color ?? 'teal') : '' }}">{{ $activeGuide ? ($activeGuide->category?->name ?? 'Umum') : '' }}</span>
                    <span aria-hidden="true">·</span>
                    <time class="arc-blog-meta-date" datetime="{{ $activeGuide ? ($activeGuide->published_at?->format('Y-m-d') ?? now()->format('Y-m-d')) : '' }}">{{ $activeGuide ? $activeGuide->formattedDate() : '' }}</time>
                    <span class="arc-blog-meta-updated-sep" aria-hidden="true" style="{{ $updatedLabel ? '' : 'display: none;' }}">·</span>
                    <span class="arc-blog-meta-updated" style="{{ $updatedLabel ? '' : 'display: none;' }}">{{ $updatedLabel ? 'Diperbarui ' . $updatedLabel : '' }}</span>
                </div>
                @if(!empty($activeGuide))
                    <h1 class="arc-blog-reader-title">{{ $activeGuide->title }}</h1>
                @else
                    <h2 class="arc-blog-reader-title"></h2>
                @endif
                <div class="arc-blog-byline">
                    <img class="arc-blog-avatar" @if($activeGuide && $activeGuide->resolveAvatarUrl()) src="{{ $activeGuide->resolveAvatarUrl() }}" @endif alt="{{ $activeGuide ? ($activeGuide->author_name ?: 'Tim MultiBasa') : '' }}" width="26" height="26" loading="lazy">
                    <span class="arc-blog-author-name">{{ $activeGuide ? trim(($activeGuide->author_name ?: 'Tim MultiBasa') . ($activeGuide->author_role ? ' · ' . $activeGuide->author_role : '')) : '' }}</span>
                    <span class="arc-blog-read-time">{{ $activeGuide ? ($activeGuide->read_time . ' min baca') : '' }}</span>
                </div>
            </header>

            <div class="arc-blog-reader-layout">
                <div class="arc-blog-reader-main">
                    <div class="arc-blog-reader-image" style="{{ $activeGuide && $activeGuide->resolveImageUrl() ? '' : 'display: none;' }}">
                        <img class="arc-blog-image" @if($activeGuide && $activeGuide->resolveImageUrl()) src="{{ $activeGuide->resolveImageUrl() }}" @endif alt="{{ $activeGuide ? ($activeGuide->image_alt ?: $activeGuide->title) : '' }}" fetchpriority="high">
                    </div>

                    <div class="arc-blog-reader-body">
                        <p class="arc-blog-lead">{{ $activeGuide?->excerpt }}</p>
                        <div class="arc-blog-reader-content">
                            @if($activeGuide)
                                {!! $transformedActiveHtml ?? $renderedActive['html'] !!}
                            @endif
                        </div>
                    </div>

            {{-- Article Helpful Feedback Widget --}}
            <div class="arc-blog-feedback" data-feedback-root data-contact-url="{{ route('contact') }}" aria-label="Umpan balik panduan">
                <div class="arc-feedback-prompt" data-feedback-prompt>
                    <span class="arc-feedback-question">Apakah panduan ini membantu?</span>
                    <div class="arc-feedback-actions">
                        <button type="button" class="arc-feedback-btn" data-feedback-vote="yes">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"/></svg>
                            <span>Ya, membantu</span>
                        </button>
                        <button type="button" class="arc-feedback-btn" data-feedback-vote="no">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 15v4a3 3 0 0 0 3 3l4-9V2H5.72a2 2 0 0 0-2 1.7l-1.38 9a2 2 0 0 0 2 2.3zm7-13h2.67A2.31 2.31 0 0 1 22 4v7a2.31 2.31 0 0 1-2.33 2H17"/></svg>
                            <span>Belum</span>
                        </button>
                    </div>
                </div>
                <div class="arc-feedback-thanks" data-feedback-thanks hidden role="status" aria-live="polite"></div>
            </div>

            {{-- Social Media Share Bar --}}
            <div class="arc-blog-share-section" aria-label="Bagikan panduan ini">
                <div class="arc-blog-share-card">
                    <div class="arc-blog-share-label">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="18" cy="5" r="3"></circle>
                            <circle cx="6" cy="12" r="3"></circle>
                            <circle cx="18" cy="19" r="3"></circle>
                            <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line>
                            <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line>
                        </svg>
                        <span>Bagikan panduan ini:</span>
                    </div>
                    <div class="arc-blog-share-actions">
                        <button type="button" class="arc-share-btn arc-share-whatsapp" data-platform="whatsapp" data-url="{{ $activeGuide ? route('docs.show', $activeGuide->slug) : '' }}" data-title="{{ $activeGuide?->title ?? '' }}" title="Bagikan ke WhatsApp" aria-label="Bagikan ke WhatsApp">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91C2.13 13.66 2.59 15.36 3.45 16.86L2.05 22L7.3 20.62C8.75 21.41 10.38 21.83 12.04 21.83C17.5 21.83 21.95 17.38 21.95 11.92C21.95 9.27 20.92 6.78 19.05 4.91C17.18 3.03 14.69 2 12.04 2M12.05 3.67C14.25 3.67 16.31 4.53 17.87 6.09C19.42 7.65 20.28 9.72 20.28 11.92C20.28 16.46 16.58 20.15 12.04 20.15C10.56 20.15 9.11 19.76 7.85 19L7.55 18.83L4.43 19.65L5.26 16.61L5.06 16.29C4.24 15 3.8 13.47 3.8 11.91C3.81 7.37 7.5 3.67 12.05 3.67M9.53 7.03C9.36 7.03 9.09 7.1 8.87 7.33C8.65 7.57 8.02 8.16 8.02 9.36C8.02 10.56 8.9 11.72 9.02 11.89C9.15 12.06 10.73 14.5 13.15 15.54C15.16 16.41 15.57 16.24 16.02 16.2C16.46 16.15 17.44 15.61 17.65 15.03C17.85 14.45 17.85 13.95 17.79 13.85C17.73 13.75 17.57 13.69 17.32 13.56C17.07 13.43 15.86 12.84 15.63 12.76C15.41 12.67 15.24 12.63 15.08 12.88C14.91 13.13 14.44 13.69 14.29 13.85C14.15 14.02 14.01 14.04 13.76 13.92C13.51 13.79 12.72 13.53 11.77 12.69C11.04 12.04 10.54 11.23 10.4 10.99C10.25 10.74 10.38 10.6 10.51 10.48C10.62 10.37 10.76 10.19 10.88 10.05C11.01 9.91 11.05 9.8 11.13 9.64C11.21 9.47 11.17 9.33 11.11 9.21C11.05 9.08 10.56 7.89 10.35 7.39C10.16 6.9 9.96 6.97 9.8 6.96C9.66 6.96 9.5 6.96 9.34 6.96L9.53 7.03Z"/>
                            </svg>
                            <span>WhatsApp</span>
                        </button>
                        <button type="button" class="arc-share-btn arc-share-x" data-platform="x" data-url="{{ $activeGuide ? route('docs.show', $activeGuide->slug) : '' }}" data-title="{{ $activeGuide?->title ?? '' }}" title="Bagikan ke X (Twitter)" aria-label="Bagikan ke X">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
                            </svg>
                            <span>X</span>
                        </button>
                        <button type="button" class="arc-share-btn arc-share-facebook" data-platform="facebook" data-url="{{ $activeGuide ? route('docs.show', $activeGuide->slug) : '' }}" data-title="{{ $activeGuide?->title ?? '' }}" title="Bagikan ke Facebook" aria-label="Bagikan ke Facebook">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                            </svg>
                            <span>Facebook</span>
                        </button>
                        <button type="button" class="arc-share-btn arc-share-linkedin" data-platform="linkedin" data-url="{{ $activeGuide ? route('docs.show', $activeGuide->slug) : '' }}" data-title="{{ $activeGuide?->title ?? '' }}" title="Bagikan ke LinkedIn" aria-label="Bagikan ke LinkedIn">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"/>
                            </svg>
                            <span>LinkedIn</span>
                        </button>
                        <button type="button" class="arc-share-btn arc-share-telegram" data-platform="telegram" data-url="{{ $activeGuide ? route('docs.show', $activeGuide->slug) : '' }}" data-title="{{ $activeGuide?->title ?? '' }}" title="Bagikan ke Telegram" aria-label="Bagikan ke Telegram">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm4.64 6.8c-.15 1.58-.8 5.42-1.13 7.19-.14.75-.42 1-.68 1.03-.58.05-1.02-.38-1.58-.75-.88-.58-1.38-.94-2.23-1.5-.99-.65-.35-1.01.22-1.59.15-.15 2.71-2.48 2.76-2.69a.2.2 0 0 0-.05-.18c-.06-.05-.14-.03-.21-.02-.09.02-1.49.95-4.22 2.79-.4.27-.76.41-1.08.4-.36-.01-1.04-.2-1.55-.37-.63-.2-1.12-.31-1.08-.66.02-.18.27-.36.74-.55 2.92-1.27 4.86-2.11 5.83-2.51 2.78-1.16 3.35-1.36 3.73-1.36.08 0 .27.02.39.12.1.08.13.19.14.27-.01.06.01.24 0 .38z"/>
                            </svg>
                            <span>Telegram</span>
                        </button>
                        <button type="button" class="arc-share-btn arc-share-copy" data-platform="copy" data-url="{{ $activeGuide ? route('docs.show', $activeGuide->slug) : '' }}" data-title="{{ $activeGuide?->title ?? '' }}" title="Salin tautan ke clipboard" aria-label="Salin tautan">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                                <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                            </svg>
                            <span class="arc-share-copy-text">Salin Tautan</span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Adjacent Guides Navigation (Next & Previous) --}}
            <nav class="arc-blog-adjacent-nav" aria-label="Navigasi panduan terkait">
                <a href="{{ $prevGuide ? route('docs.show', $prevGuide->slug) : '#' }}"
                   class="arc-adjacent-card arc-adjacent-prev {{ $prevGuide ? '' : 'arc-adjacent-disabled' }}"
                   data-post-id="{{ $prevGuide?->slug ?? '' }}">
                    <span class="arc-adjacent-direction">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                        <span>Panduan Sebelumnya</span>
                    </span>
                    <span class="arc-adjacent-title">{{ $prevGuide?->title ?? 'Tidak ada panduan sebelumnya' }}</span>
                    <span class="arc-adjacent-meta">{{ $prevGuide ? (($prevGuide->category?->name ?? 'Umum') . ' · ' . $prevGuide->read_time . ' min baca') : '' }}</span>
                </a>

                <a href="{{ $nextGuide ? route('docs.show', $nextGuide->slug) : '#' }}"
                   class="arc-adjacent-card arc-adjacent-next {{ $nextGuide ? '' : 'arc-adjacent-disabled' }}"
                   data-post-id="{{ $nextGuide?->slug ?? '' }}">
                    <span class="arc-adjacent-direction">
                        <span>Panduan Selanjutnya</span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                    </span>
                    <span class="arc-adjacent-title">{{ $nextGuide?->title ?? 'Tidak ada panduan berikutnya' }}</span>
                    <span class="arc-adjacent-meta">{{ $nextGuide ? (($nextGuide->category?->name ?? 'Umum') . ' · ' . $nextGuide->read_time . ' min baca') : '' }}</span>
                </a>
            </nav>

            <div class="arc-blog-reader-foot">
                <button type="button" class="arc-blog-back arc-blog-back-bottom">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                    <span>Kembali ke semua panduan</span>
                </button>
            </div>
                </div>{{-- /.arc-blog-reader-main --}}

                {{-- Auto Table of Contents Progress (Arc UI toc-progress style) --}}
                <aside class="arc-blog-toc"
                       data-read-time="{{ $activeGuide ? max(1, (int) $activeGuide->read_time) : 1 }}"
                       style="{{ !empty($activeToc) ? '' : 'display: none;' }}">
                    <div class="arc-toc-box">
                        <button type="button" class="arc-toc-toggle" aria-expanded="false" aria-controls="arc-toc-panel">
                            <span class="arc-toc-title-group">
                                <span class="arc-toc-title-text">Daftar Isi</span>
                            </span>
                            <span class="arc-toc-meta-right">
                                <span class="arc-toc-time-left" data-state="reading">
                                    {{ $activeGuide ? max(1, (int) $activeGuide->read_time) : 1 }} mnt tersisa
                                </span>
                                <svg class="arc-toc-chevron" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="6 9 12 15 18 9"></polyline>
                                </svg>
                            </span>
                        </button>
                        <nav id="arc-toc-panel" class="arc-toc-nav" aria-label="Daftar Isi">
                            <div class="arc-toc-body">
                                <svg class="arc-toc-svg" width="38" height="0" viewBox="0 0 38 0" fill="none" aria-hidden="true">
                                    <path class="arc-toc-track" d="" />
                                    <path class="arc-toc-fill" d="" />
                                    <circle class="arc-toc-marker" cx="6" cy="0" r="3.5" />
                                </svg>
                                <ol class="arc-toc-list">
                                    @foreach($activeToc as $tocItem)
                                        <li class="arc-toc-item arc-toc-depth-{{ $tocItem['depth'] }}" data-depth="{{ $tocItem['depth'] }}">
                                            <a class="arc-toc-link {{ $loop->first ? 'is-active' : 'is-upcoming' }}"
                                               href="#{{ $tocItem['id'] }}"
                                               data-toc-target="{{ $tocItem['id'] }}"
                                               @if($loop->first) aria-current="location" @endif>{{ $tocItem['text'] }}</a>
                                        </li>
                                    @endforeach
                                </ol>
                            </div>
                        </nav>
                    </div>

                    <div class="arc-toc-cta">
                        <p class="arc-toc-cta-title">Coba MultiBasa di situs Anda</p>
                        <p class="arc-toc-cta-desc">Terjemahkan WordPress, WooCommerce, dan Elementor memakai API AI sendiri tanpa biaya per kata.</p>
                        <div class="arc-toc-cta-actions">
                            <a href="{{ route('download.free') }}" class="arc-btn-primary arc-toc-cta-primary">Download gratis</a>
                            <a href="{{ route('pricing') }}" class="arc-toc-cta-link">Lihat paket lisensi &rarr;</a>
                        </div>
                    </div>
                </aside>
            </div>{{-- /.arc-blog-reader-layout --}}
        </article>
    </div>
</section>

{{-- Related Guides Section (Replacing Server Specs) --}}
<section id="related-guides" class="arc-blog-related-section border-t border-slate-200/80 dark:border-slate-800/80 py-16" style="{{ $activeGuide ? '' : 'display: none;' }}" aria-label="Panduan Terkait">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
            <div class="max-w-2xl">
                <span class="arc-badge arc-badge-accent inline-block w-fit mb-2 arc-related-badge">Rekomendasi Terkait</span>
                <h2 class="text-2xl font-medium tracking-tight text-slate-900 dark:text-white arc-related-heading">Panduan Terkait</h2>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 mt-1 font-normal arc-related-description">
                    Pelajari topik dan panduan teknis lainnya untuk memperdalam konfigurasi dan optimasi MultiBasa.
                </p>
            </div>
            <a href="{{ route('docs') }}" class="arc-btn-secondary !py-2 !px-3.5 !text-xs shrink-0 inline-flex items-center gap-1.5 w-fit">
                <span>Lihat Semua Panduan</span>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
            </a>
        </div>

        <div class="arc-blog-related-grid grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse(($relatedGuides ?? collect()) as $related)
                <a class="arc-blog-card" href="{{ route('docs.show', $related->slug) }}" data-post-id="{{ $related->slug }}">
                    <div class="arc-blog-image-frame">
                        <img class="arc-blog-image" src="{{ $related->resolveImageUrl() }}" alt="{{ $related->image_alt ?: $related->title }}" loading="lazy">
                    </div>
                    <div class="arc-blog-card-body">
                        <div class="arc-blog-meta">
                            <span class="arc-blog-meta-category">{{ $related->category?->name ?? 'Umum' }}</span>
                            <span aria-hidden="true">·</span>
                            <time datetime="{{ $related->published_at?->format('Y-m-d') ?? now()->format('Y-m-d') }}">{{ $related->formattedDate() }}</time>
                        </div>
                        <h3 class="arc-blog-card-title">{{ $related->title }}</h3>
                        <p class="arc-blog-excerpt">{{ $related->excerpt }}</p>
                        <div class="arc-blog-byline">
                            <img class="arc-blog-avatar" src="{{ $related->resolveAvatarUrl() }}" alt="" width="26" height="26" loading="lazy">
                            <span class="arc-blog-author-name">{{ $related->author_name ?: 'Tim MultiBasa' }}</span>
                            <span class="arc-blog-read-time">{{ $related->read_time }} min baca</span>
                        </div>
                    </div>
                </a>
            @empty
                <p class="text-sm text-slate-500 col-span-3">Belum ada panduan terkait lainnya.</p>
            @endforelse
        </div>
    </div>
</section>

{{-- Troubleshooting Accordion Section (Visible on catalog index, hidden on single post reader) --}}
<section id="troubleshooting-section" class="max-w-4xl mx-auto px-4 sm:px-6 py-16" style="{{ $activeGuide ? 'display: none;' : '' }}" aria-label="Pemecahan Kendala Umum">
    <div class="space-y-2 mb-8 text-center sm:text-left">
        <h2 class="text-2xl font-medium tracking-tight text-slate-900 dark:text-white">Pemecahan kendala umum (Troubleshooting)</h2>
        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 font-normal">Solusi cepat untuk kendala konfigurasi yang sering ditemui.</p>
    </div>

    <div class="space-y-3">
        <details class="arc-card p-5 arc-accordion group">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-slate-900 dark:text-white select-none cursor-pointer">
                <span>Halaman dalam bahasa sekunder menampilkan galat 404</span>
                <svg class="w-4 h-4 text-slate-400 arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 font-normal leading-relaxed pt-3 border-t border-slate-100 dark:border-slate-800 mt-3">
                Aturan rewrite WordPress belum diperbarui setelah instalasi plugin. Buka menu <strong>Settings &rarr; Permalinks</strong> di dashboard WordPress, lalu klik tombol <strong>Save Changes</strong> tanpa mengubah apa pun untuk meregenerasi tabel rewrite.
            </p>
        </details>

        <details class="arc-card p-5 arc-accordion group">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-slate-900 dark:text-white select-none cursor-pointer">
                <span>Proses terjemahan berhenti atau mengalami timeout pada shared hosting</span>
                <svg class="w-4 h-4 text-slate-400 arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 font-normal leading-relaxed pt-3 border-t border-slate-100 dark:border-slate-800 mt-3">
                Gunakan fitur antrean latar belakang (Background Queue) pada tab Terjemah Massal. MultiBasa secara otomatis membagi dokumen menjadi potongan-potongan kecil (batch chunking) dan mengeksekusinya secara asinkron sehingga tidak terpengaruh batas max_execution_time PHP hosting.
            </p>
        </details>

        <details class="arc-card p-5 arc-accordion group">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-slate-900 dark:text-white select-none cursor-pointer">
                <span>Bagaimana cara mengaktifkan lisensi Pro yang baru saya beli?</span>
                <svg class="w-4 h-4 text-slate-400 arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 font-normal leading-relaxed pt-3 border-t border-slate-100 dark:border-slate-800 mt-3">
                Anda tidak perlu menginstal ulang plugin. Cukup masuk ke menu <strong>MultiBasa &rarr; Lisensi &amp; Pro</strong> di dashboard WordPress Anda, masukkan License Key yang ada di email konfirmasi atau Customer Portal, lalu klik <strong>Aktifkan Lisensi</strong>. Kuota bahasa tanpa batas dan pembaruan 1-klik langsung aktif seketika.
            </p>
        </details>
    </div>
</section>

{{-- Accessible Image Lightbox Preview --}}
<div id="arcImageLightbox" class="arc-lightbox" role="dialog" aria-modal="true" aria-label="Pratinjau gambar panduan" hidden>
    <button type="button" class="arc-lightbox-close" aria-label="Tutup pratinjau gambar">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
    </button>
    <figure class="arc-lightbox-figure">
        <img class="arc-lightbox-img" alt="">
        <figcaption class="arc-lightbox-caption" hidden></figcaption>
    </figure>
</div>

{{-- Dynamic Blog Posts Data Payload from Database (Safely Hex-Encoded against </script> Breakout) --}}
<script type="application/json" id="arcBlogPostsData">@json($guidesPayload ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE)</script>
@endsection

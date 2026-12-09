{{-- Standalone Single Article Detail Reader (Rendered ONLY when $activeGuide is present — never inside /panduan archive) --}}
<article class="arc-blog-reader {{ !empty($activeToc) ? 'has-toc' : '' }}" style="display: grid;" aria-label="{{ __('docs.reader_aria') }}">
    <div class="hm-docs-reader-hero hm-subpage-hero hm-aurora-stage">
        @include('storefront.partials.aurora-backdrop')
        <div class="hm-container relative z-[6] grid gap-6">
            <div class="arc-blog-reader-topbar">
                <a href="{{ lroute('docs') }}" class="arc-blog-back">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                    <span>{{ __('docs.all_guides_btn') }}</span>
                </a>

                @if($breadcrumbCfg['enabled'] ?? true)
                    <nav class="arc-blog-breadcrumb" aria-label="Breadcrumb">
                        <ol class="arc-blog-breadcrumb-list">
                            <li><a href="{{ lroute('home') }}">{{ $breadcrumbCfg['home_label'] ?? __('nav.home') }}</a></li>
                            <li aria-hidden="true" class="arc-blog-breadcrumb-sep">{{ $breadcrumbCfg['separator'] ?? '›' }}</li>
                            <li><a href="{{ lroute('docs') }}">{{ __('nav.docs') }}</a></li>
                            <li aria-hidden="true" class="arc-blog-breadcrumb-sep">{{ $breadcrumbCfg['separator'] ?? '›' }}</li>
                            <li class="arc-breadcrumb-category" aria-current="page">{{ $guideCategoryName }}</li>
                        </ol>
                    </nav>
                @endif
            </div>

            <header class="arc-blog-reader-head">
                <div class="arc-blog-meta">
                    @php $updatedLabel = $activeGuide->formattedUpdatedDate($docLocale); @endphp
                    <span class="arc-blog-meta-category arc-category-{{ $activeGuide->category?->color ?? 'teal' }}">{{ $guideCategoryName }}</span>
                    <span aria-hidden="true">·</span>
                    <time class="arc-blog-meta-date" datetime="{{ $activeGuide->published_at?->format('Y-m-d') ?? $activeGuide->created_at?->format('Y-m-d') ?? now()->format('Y-m-d') }}">{{ $activeGuide->formattedDate($docLocale) }}</time>
                    @if($updatedLabel)
                        <span class="arc-blog-meta-updated-sep" aria-hidden="true">·</span>
                        <span class="arc-blog-meta-updated">{{ __('docs.updated_prefix') }} {{ $updatedLabel }}</span>
                    @endif
                </div>
                <h1 class="arc-blog-reader-title">{{ $activeTitle }}</h1>
                <div class="arc-blog-byline">
                    @if($activeGuide->resolveAvatarUrl())
                        <img class="arc-blog-avatar" src="{{ $activeGuide->resolveAvatarUrl() }}" alt="{{ $guideAuthorName }}" width="26" height="26" loading="lazy">
                    @endif
                    <span class="arc-blog-author-name">{{ trim($guideAuthorName . ($activeGuide->localizedAuthorRole($docLocale) ? ' · ' . $activeGuide->localizedAuthorRole($docLocale) : '')) }}</span>
                    <span class="arc-blog-read-time">{{ max(1, (int) $activeGuide->read_time) }} {{ __('docs.min_read') }}</span>
                </div>
            </header>
        </div>
    </div>

    <div class="hm-docs-sheet">
        <div class="hm-container">
            <div class="arc-blog-reader-layout">
                <div class="arc-blog-reader-main">
                    @if($activeGuide->resolveImageUrl())
                        <div class="arc-blog-reader-image">
                            <img class="arc-blog-image" src="{{ $activeGuide->resolveImageUrl() }}" alt="{{ $guideImageAlt }}" fetchpriority="high">
                        </div>
                    @endif

                    <div class="arc-blog-reader-body">
                        <p class="arc-blog-lead">{{ $activeExcerpt }}</p>
                        <div class="arc-blog-reader-content">
                            {!! $transformedActiveHtml ?? $renderedActive['html'] !!}
                        </div>
                    </div>

                    {{-- Article Helpful Feedback Widget --}}
                    <div class="arc-blog-feedback" data-feedback-root data-contact-url="{{ lroute('contact') }}" aria-label="{{ __('docs.feedback_aria') }}">
                        <div class="arc-feedback-prompt" data-feedback-prompt>
                            <span class="arc-feedback-question">{{ __('docs.feedback_question') }}</span>
                            <div class="arc-feedback-actions">
                                <button type="button" class="arc-feedback-btn" data-feedback-vote="yes">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"/></svg>
                                    <span>{{ __('docs.feedback_yes') }}</span>
                                </button>
                                <button type="button" class="arc-feedback-btn" data-feedback-vote="no">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 15v4a3 3 0 0 0 3 3l4-9V2H5.72a2 2 0 0 0-2 1.7l-1.38 9a2 2 0 0 0 2 2.3zm7-13h2.67A2.31 2.31 0 0 1 22 4v7a2 2 0 0 1-2.33 2H17"/></svg>
                                    <span>{{ __('docs.feedback_no') }}</span>
                                </button>
                            </div>
                        </div>
                        <div class="arc-feedback-thanks" data-feedback-thanks hidden role="status" aria-live="polite"></div>
                    </div>

                    {{-- Social Media Share Bar --}}
                    @php $shareUrl = lroute('docs.show', ['guide' => $activeGuide]); @endphp
                    <div class="arc-blog-share-section" aria-label="{{ __('docs.share_aria') }}">
                        <div class="arc-blog-share-card">
                            <div class="arc-blog-share-label">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="18" cy="5" r="3"></circle>
                                    <circle cx="6" cy="12" r="3"></circle>
                                    <circle cx="18" cy="19" r="3"></circle>
                                    <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line>
                                    <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line>
                                </svg>
                                <span>{{ __('docs.share_label') }}</span>
                            </div>
                            <div class="arc-blog-share-actions">
                                <button type="button" class="arc-share-btn arc-share-whatsapp" data-platform="whatsapp" data-url="{{ $shareUrl }}" data-title="{{ $activeTitle }}" title="{{ __('docs.share_wa_title') }}" aria-label="{{ __('docs.share_wa_title') }}">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91C2.13 13.66 2.59 15.36 3.45 16.86L2.05 22L7.3 20.62C8.75 21.41 10.38 21.83 12.04 21.83C17.5 21.83 21.95 17.38 21.95 11.92C21.95 9.27 20.92 6.78 19.05 4.91C17.18 3.03 14.69 2 12.04 2M12.05 3.67C14.25 3.67 16.31 4.53 17.87 6.09C19.42 7.65 20.28 9.72 20.28 11.92C20.28 16.46 16.58 20.15 12.04 20.15C10.56 20.15 9.11 19.76 7.85 19L7.55 18.83L4.43 19.65L5.26 16.61L5.06 16.29C4.24 15 3.8 13.47 3.8 11.91C3.81 7.37 7.5 3.67 12.05 3.67M9.53 7.03C9.36 7.03 9.09 7.1 8.87 7.33C8.65 7.57 8.02 8.16 8.02 9.36C8.02 10.56 8.9 11.72 9.02 11.89C9.15 12.06 10.73 14.5 13.15 15.54C15.16 16.41 15.57 16.24 16.02 16.2C16.46 16.15 17.44 15.61 17.65 15.03C17.85 14.45 17.85 13.95 17.79 13.85C17.73 13.75 17.57 13.69 17.32 13.56C17.07 13.43 15.86 12.84 15.63 12.76C15.41 12.67 15.24 12.63 15.08 12.88C14.91 13.13 14.44 13.69 14.29 13.85C14.15 14.02 14.01 14.04 13.76 13.92C13.51 13.79 12.72 13.53 11.77 12.69C11.04 12.04 10.54 11.23 10.4 10.99C10.25 10.74 10.38 10.6 10.51 10.48C10.62 10.37 10.76 10.19 10.88 10.05C11.01 9.91 11.05 9.8 11.13 9.64C11.21 9.47 11.17 9.33 11.11 9.21C11.05 9.08 10.56 7.89 10.35 7.39C10.16 6.9 9.96 6.97 9.8 6.96C9.66 6.96 9.5 6.96 9.34 6.96L9.53 7.03Z"/></svg>
                                    <span>WhatsApp</span>
                                </button>
                                <button type="button" class="arc-share-btn arc-share-x" data-platform="x" data-url="{{ $shareUrl }}" data-title="{{ $activeTitle }}" title="{{ __('docs.share_x_title') }}" aria-label="{{ __('docs.share_x_title') }}">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                                    <span>X</span>
                                </button>
                                <button type="button" class="arc-share-btn arc-share-facebook" data-platform="facebook" data-url="{{ $shareUrl }}" data-title="{{ $activeTitle }}" title="{{ __('docs.share_fb_title') }}" aria-label="{{ __('docs.share_fb_title') }}">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                                    <span>Facebook</span>
                                </button>
                                <button type="button" class="arc-share-btn arc-share-linkedin" data-platform="linkedin" data-url="{{ $shareUrl }}" data-title="{{ $activeTitle }}" title="{{ __('docs.share_li_title') }}" aria-label="{{ __('docs.share_li_title') }}">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"/></svg>
                                    <span>LinkedIn</span>
                                </button>
                                <button type="button" class="arc-share-btn arc-share-telegram" data-platform="telegram" data-url="{{ $shareUrl }}" data-title="{{ $activeTitle }}" title="{{ __('docs.share_tg_title') }}" aria-label="{{ __('docs.share_tg_title') }}">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm4.64 6.8c-.15 1.58-.8 5.42-1.13 7.19-.14.75-.42 1-.68 1.03-.58.05-1.02-.38-1.58-.75-.88-.58-1.38-.94-2.23-1.5-.99-.65-.35-1.01.22-1.59.15-.15 2.71-2.48 2.76-2.69a.2.2 0 0 0-.05-.18c-.06-.05-.14-.03-.21-.02-.09.02-1.49.95-4.22 2.79-.4.27-.76.41-1.08.4-.36-.01-1.04-.2-1.55-.37-.63-.2-1.12-.31-1.08-.66.02-.18.27-.36.74-.55 2.92-1.27 4.86-2.11 5.83-2.51 2.78-1.16 3.35-1.36 3.73-1.36.08 0 .27.02.39.12.1.08.13.19.14.27-.01.06.01.24 0 .38z"/></svg>
                                    <span>Telegram</span>
                                </button>
                                <button type="button" class="arc-share-btn arc-share-copy" data-platform="copy" data-url="{{ $shareUrl }}" data-title="{{ $activeTitle }}" title="{{ __('docs.share_copy_title') }}" aria-label="{{ __('docs.share_copy_title') }}">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                                    <span class="arc-share-copy-text">{{ __('js.copy_link_btn') }}</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Adjacent Guides Navigation (Next & Previous) --}}
                    @if($prevGuide || $nextGuide)
                        <nav class="arc-blog-adjacent-nav" aria-label="{{ __('docs.adjacent_aria') }}">
                            @if($prevGuide)
                                <a href="{{ lroute('docs.show', ['guide' => $prevGuide]) }}" class="arc-adjacent-card arc-adjacent-prev">
                                    <span class="arc-adjacent-direction">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                                        <span>{{ __('docs.prev_guide') }}</span>
                                    </span>
                                    <span class="arc-adjacent-title">{{ $prevGuide->localizedTitle($docLocale) }}</span>
                                    <span class="arc-adjacent-meta">{{ ($prevGuide->category?->localizedName($docLocale) ?? __('docs.general_category')) . ' · ' . $prevGuide->read_time . ' ' . __('docs.min_read') }}</span>
                                </a>
                            @else
                                <div class="arc-adjacent-card arc-adjacent-prev arc-adjacent-disabled" aria-disabled="true">
                                    <span class="arc-adjacent-direction">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                                        <span>{{ __('docs.prev_guide') }}</span>
                                    </span>
                                    <span class="arc-adjacent-title">{{ __('docs.no_prev_guide') }}</span>
                                </div>
                            @endif

                            @if($nextGuide)
                                <a href="{{ lroute('docs.show', ['guide' => $nextGuide]) }}" class="arc-adjacent-card arc-adjacent-next">
                                    <span class="arc-adjacent-direction">
                                        <span>{{ __('docs.next_guide') }}</span>
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                                    </span>
                                    <span class="arc-adjacent-title">{{ $nextGuide->localizedTitle($docLocale) }}</span>
                                    <span class="arc-adjacent-meta">{{ ($nextGuide->category?->localizedName($docLocale) ?? __('docs.general_category')) . ' · ' . $nextGuide->read_time . ' ' . __('docs.min_read') }}</span>
                                </a>
                            @else
                                <div class="arc-adjacent-card arc-adjacent-next arc-adjacent-disabled" aria-disabled="true">
                                    <span class="arc-adjacent-direction">
                                        <span>{{ __('docs.next_guide') }}</span>
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                                    </span>
                                    <span class="arc-adjacent-title">{{ __('docs.no_next_guide') }}</span>
                                </div>
                            @endif
                        </nav>
                    @endif

                    <div class="arc-blog-reader-foot">
                        <a href="{{ lroute('docs') }}" class="arc-blog-back arc-blog-back-bottom">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                            <span>{{ __('docs.back_to_all_guides') }}</span>
                        </a>
                    </div>
                </div>{{-- /.arc-blog-reader-main --}}

                {{-- Auto Table of Contents Progress (Rendered ONLY when article has >= 2 headings) --}}
                @if(!empty($activeToc))
                    <aside class="arc-blog-toc" data-read-time="{{ max(1, (int) $activeGuide->read_time) }}">
                        <div class="arc-toc-box">
                            <button type="button" class="arc-toc-toggle" aria-expanded="false" aria-controls="arc-toc-panel">
                                <span class="arc-toc-title-group">
                                    <span class="arc-toc-title-text">{{ __('docs.toc_title') }}</span>
                                </span>
                                <span class="arc-toc-meta-right">
                                    <span class="arc-toc-time-left" data-state="reading">
                                        {{ max(1, (int) $activeGuide->read_time) }} {{ __('docs.min_left_suffix') }}
                                    </span>
                                    <svg class="arc-toc-chevron" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                </span>
                            </button>
                            <nav id="arc-toc-panel" class="arc-toc-nav" aria-label="{{ __('docs.toc_title') }}">
                                <div class="arc-toc-body">
                                    <svg class="arc-toc-svg" width="38" height="0" viewBox="0 0 38 0" fill="none" aria-hidden="true">
                                        <path class="arc-toc-track" d="" />
                                        <path class="arc-toc-fill" d="" />
                                        <circle class="arc-toc-marker-halo" cx="6" cy="0" r="6.5" />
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
                            <p class="arc-toc-cta-title">{{ __('docs.toc_cta_title') }}</p>
                            <p class="arc-toc-cta-desc">{{ __('docs.toc_cta_desc') }}</p>
                            <div class="arc-toc-cta-actions">
                                <a href="{{ config('services.multibasa.wp_org_url', 'https://wordpress.org/plugins/multibasa/') }}" target="_blank" rel="noopener noreferrer" class="arc-btn-primary arc-toc-cta-primary">{{ __('docs.toc_cta_download') }}</a>
                                <a href="{{ lroute('pricing') }}" class="arc-toc-cta-link">{{ __('docs.toc_cta_pricing') }} &rarr;</a>
                            </div>
                        </div>
                    </aside>
                @endif
            </div>{{-- /.arc-blog-reader-layout --}}
        </div>{{-- /.hm-container --}}
    </div>{{-- /.hm-docs-sheet --}}
</article>

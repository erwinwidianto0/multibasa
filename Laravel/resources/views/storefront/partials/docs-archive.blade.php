{{-- Archive Index View: Aurora Hero, Category Filters, SSR Featured + Card Grid, Pagination & Troubleshooting FAQ --}}
<div class="arc-blog-index">
    <div class="hm-docs-hero-wrap hm-subpage-hero hm-aurora-stage">
        @include('storefront.partials.aurora-backdrop')
        <div class="hm-container relative z-[6]">
            <header class="arc-blog-header">
                <span class="arc-badge arc-badge-accent inline-block w-fit hm-hero-enter">{{ __('docs.hero_badge') }}</span>
                <h1 class="arc-blog-title hm-hero-enter-d1">{{ __('docs.hero_title') }}</h1>
                <p class="arc-blog-description hm-hero-enter-d2">
                    {{ __('docs.hero_subtitle') }}
                </p>
            </header>
        </div>
    </div>

    <div class="hm-docs-sheet">
        <div class="hm-container space-y-8">
            {{-- Category Filter Pills (@uiarc/blog-grid — Dynamic from Database) --}}
            <div class="arc-blog-filters" role="group" aria-label="{{ __('docs.filters_aria') }}">
                <button type="button" class="arc-blog-filter" data-category="{{ __('docs.filter_all') }}" data-filter-all="true" aria-pressed="{{ empty($initialCategory) ? 'true' : 'false' }}">
                    {{ __('docs.filter_all') }}
                </button>
                @foreach(($categories ?? collect()) as $cat)
                    @php
                        $catLabel = $cat->localizedName($docLocale);
                        $isSelectedCat = !empty($initialCategory) && mb_strtolower($initialCategory) === mb_strtolower($catLabel);
                    @endphp
                    <button type="button" class="arc-blog-filter" data-category="{{ $catLabel }}" data-category-slug="{{ $cat->slug }}" aria-pressed="{{ $isSelectedCat ? 'true' : 'false' }}">
                        {{ $catLabel }}
                    </button>
                @endforeach
            </div>

            @if(!empty($initialSearchQuery))
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[var(--border)] bg-[var(--hm-card-muted)] px-4 py-2.5 text-xs text-[var(--text-secondary)]">
                    <span>{{ __('docs.search_active_label') }}: <strong class="text-[var(--foreground)]">{{ $initialSearchQuery }}</strong></span>
                    <a href="{{ lroute('docs') }}" class="text-[var(--hm-accent-strong)] hover:underline">{{ __('docs.filter_all') }}</a>
                </div>
            @endif

            {{-- Post Stack: Featured + Grid + Pagination --}}
            <div class="arc-blog-stack">
                @php
                    $ssrPosts = collect($guidesPayload ?? [])
                        ->sortByDesc(fn ($p) => (string) ($p['date'] ?? ''))
                        ->values();
                    if (!empty($initialCategory)) {
                        $needleCat = mb_strtolower($initialCategory);
                        $ssrPosts = $ssrPosts->filter(fn ($p) => mb_strtolower((string) ($p['category'] ?? '')) === $needleCat)->values();
                    }
                    if (!empty($initialSearchQuery)) {
                        $needleQ = mb_strtolower($initialSearchQuery);
                        $ssrPosts = $ssrPosts->filter(fn ($p) => str_contains(mb_strtolower((string) ($p['title'] ?? '') . ' ' . (string) ($p['excerpt'] ?? '') . ' ' . (string) ($p['category'] ?? '')), $needleQ))->values();
                    }
                    $ssrFeatured = $ssrPosts->first(fn ($p) => !empty($p['featured']))
                        ?? ($ssrPosts->count() > 1 ? $ssrPosts->first() : null);
                    $ssrRest = $ssrFeatured
                        ? $ssrPosts->reject(fn ($p) => ($p['id'] ?? null) === ($ssrFeatured['id'] ?? null))->values()
                        : $ssrPosts;
                    $ssrPage = $ssrRest->take(6);
                @endphp
                <div class="arc-blog-page">
                    {{-- Featured Slot (Only on Page 1) --}}
                    <div class="arc-blog-featured-slot" @if(!$ssrFeatured) style="display: none;" @endif>
                        @if($ssrFeatured)
                            @include('storefront.partials.blog-card', ['post' => $ssrFeatured, 'isFeatured' => true])
                        @endif
                    </div>

                    {{-- 3-Column Card Grid --}}
                    <div class="arc-blog-grid" @if($ssrPage->isEmpty()) style="display: none;" @endif>
                        @foreach($ssrPage as $ssrPost)
                            @include('storefront.partials.blog-card', ['post' => $ssrPost, 'isFeatured' => false])
                        @endforeach
                    </div>

                    {{-- Empty State: populated by blog-grid.js only when a filter yields zero guides --}}
                    <p class="arc-blog-empty" role="status" aria-live="polite"{{ $ssrPosts->isNotEmpty() ? ' hidden' : '' }}>@if($ssrPosts->isEmpty()){{ str_replace(':category', $initialCategory ?: ($initialSearchQuery ?: __('docs.filter_all')), __('docs.empty_category')) }}@endif</p>
                </div>

                {{-- Pagination Nav --}}
                <nav class="arc-blog-pagination" aria-label="{{ __('docs.pagination_aria') }}" style="display: none;">
                    <button type="button" class="arc-blog-page-step" data-step="prev" aria-label="{{ __('docs.prev_page_aria') }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"></polyline></svg>
                        <span>{{ __('docs.prev_label') }}</span>
                    </button>
                    <div class="arc-blog-page-numbers"></div>
                    <button type="button" class="arc-blog-page-step" data-step="next" aria-label="{{ __('docs.next_page_aria') }}">
                        <span>{{ __('docs.next_label') }}</span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>
                    </button>
                </nav>
            </div>
        </div>
    </div>
</div>

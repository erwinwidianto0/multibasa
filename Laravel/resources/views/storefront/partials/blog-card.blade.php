{{-- Server-rendered blog card (mirrors renderCardHtml() in resources/js/modules/blog-grid.js 1:1 so JS hydration causes zero layout shift). --}}
@php
    $isFeatured = !empty($isFeatured);
    $cardHref = (string) ($post['url'] ?? '');
@endphp
<a class="{{ $isFeatured ? 'arc-blog-featured' : 'arc-blog-card' }}" href="{{ $cardHref }}" data-post-id="{{ $post['id'] ?? '' }}">
    <div class="arc-blog-image-frame">
        <img class="arc-blog-image" src="{{ $post['image']['src'] ?? '' }}" alt="{{ $post['image']['alt'] ?? '' }}" loading="{{ $isFeatured ? 'eager' : 'lazy' }}">
    </div>
    <div class="arc-blog-card-body">
        <div class="arc-blog-meta">
            <span class="arc-blog-meta-category">{{ $post['category'] ?? '' }}</span>
            <span aria-hidden="true">·</span>
            <time datetime="{{ $post['date'] ?? '' }}">{{ $post['formattedDate'] ?? '' }}</time>
        </div>
        <h3 class="{{ $isFeatured ? 'arc-blog-featured-title' : 'arc-blog-card-title' }}">{{ $post['title'] ?? '' }}</h3>
        <p class="arc-blog-excerpt">{{ $post['excerpt'] ?? '' }}</p>
        <div class="arc-blog-byline">
            <img class="arc-blog-avatar" src="{{ $post['author']['avatar'] ?? '' }}" alt="" width="26" height="26" loading="lazy">
            <span class="arc-blog-author-name">{{ $post['author']['name'] ?? '' }}</span>
            <span class="arc-blog-read-time">{{ $post['readTime'] ?? '' }} {{ __('docs.min_read') }}</span>
        </div>
    </div>
</a>

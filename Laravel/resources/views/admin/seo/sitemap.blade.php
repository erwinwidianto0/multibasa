@extends('admin.seo._layout', [
    'seoPageTitle' => __('admin_seo.sm_page_title'),
    'seoBreadcrumb' => __('admin_seo.sm_breadcrumb'),
])

@section('seo_heading', __('admin_seo.sm_heading'))
@section('seo_subheading', __('admin_seo.sm_sub'))

@section('seo_content')
@php
    $incPages = !array_key_exists('seo_sitemap_include_pages', $settings) || $settings['seo_sitemap_include_pages'] === '1';
    $incGuides = !array_key_exists('seo_sitemap_include_guides', $settings) || $settings['seo_sitemap_include_guides'] === '1';
    $incCats = !empty($settings['seo_sitemap_include_categories']) && $settings['seo_sitemap_include_categories'] === '1';
    $incImgs = !array_key_exists('seo_sitemap_include_images', $settings) || $settings['seo_sitemap_include_images'] === '1';
    $htmlEnabled = (bool) ($htmlSitemapEnabled ?? (!array_key_exists('seo_sitemap_html_enabled', $settings) || $settings['seo_sitemap_html_enabled'] === '1'));
    $indexUrl = rtrim($canonicalBase, '/') . '/sitemap_index.xml';
    $copyUrlText = __('admin_seo.sm_copy_url');
    $copiedText = __('admin_seo.sm_copied');
@endphp

<div class="space-y-6">
    {{-- Primary Sitemap Index Banner --}}
    <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] border-teal-200/80 dark:border-teal-900/60 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-1 min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-medium text-slate-900 dark:text-white">{{ __('admin_seo.sm_banner_title') }}</span>
                <span class="arc-badge {{ $sitemapEnabled ? 'arc-badge-ok' : 'arc-badge-err' }} !text-[10px]">
                    {{ $sitemapEnabled ? __('admin_seo.sm_banner_badge_on') : __('admin_seo.sm_banner_badge_off') }}
                </span>
            </div>
            <div class="text-xs font-mono-clean text-teal-700 dark:text-teal-400 truncate">{{ $indexUrl }}</div>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                {!! __('admin_seo.sm_banner_desc_html') !!}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button type="button"
                    onclick="if(navigator.clipboard){navigator.clipboard.writeText(@js($indexUrl));this.textContent=@js($copiedText);setTimeout(()=>this.textContent=@js($copyUrlText),1800);}"
                    class="arc-btn-secondary !py-2 !px-3.5 !text-xs">
                {{ $copyUrlText }}
            </button>
            @if($sitemapEnabled && $htmlEnabled)
                <a href="{{ lroute('seo.html-sitemap') }}" target="_blank" rel="noopener" class="arc-btn-secondary !py-2 !px-3.5 !text-xs">
                    HTML Sitemap &rarr;
                </a>
            @endif
            @if($sitemapEnabled)
                <a href="{{ route('seo.sitemap-index') }}" target="_blank" rel="noopener" class="arc-btn-primary !py-2 !px-4 !text-xs">
                    {{ __('admin_seo.sm_open_index') }} &rarr;
                </a>
            @endif
        </div>
    </div>

    {{-- Live Sub-Sitemap Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
        @php
            $htmlTotal = ($incPages ? ($counts['pages'] ?? 0) : 0) + ($incGuides ? ($counts['guides'] ?? 0) : 0);
            $subCards = [
                [
                    'title' => __('admin_seo.sm_card_html_title'),
                    'path' => rawurldecode(locale_manager()->route('seo.html-sitemap', [], current_locale(), false)),
                    'route' => 'seo.html-sitemap',
                    'localized' => true,
                    'active' => $sitemapEnabled && $htmlEnabled,
                    'meta' => __('admin_seo.sm_card_html_meta', ['count' => $htmlTotal]),
                ],
                [
                    'title' => 'Page Sitemap',
                    'path' => '/page-sitemap.xml',
                    'route' => 'seo.page-sitemap',
                    'active' => $sitemapEnabled && $incPages,
                    'meta' => __('admin_seo.sm_card_page_meta', ['count' => $counts['pages'] ?? 0]),
                ],
                [
                    'title' => 'Guide Sitemap (+ Images)',
                    'path' => '/guide-sitemap.xml',
                    'route' => 'seo.guide-sitemap',
                    'active' => $sitemapEnabled && $incGuides,
                    'meta' => __('admin_seo.sm_card_guide_meta', ['count' => $counts['guides'] ?? 0]),
                ],
                [
                    'title' => 'RSS 2.0 Feed',
                    'path' => '/feed.xml',
                    'route' => 'seo.feed',
                    'active' => $rssEnabled,
                    'meta' => __('admin_seo.sm_card_rss_meta', ['count' => $counts['guides'] ?? 0]),
                ],
                [
                    'title' => 'Video Sitemap (PRO)',
                    'path' => '/video-sitemap.xml',
                    'route' => 'seo.video-sitemap',
                    'active' => $sitemapEnabled && $videoEnabled,
                    'meta' => __('admin_seo.sm_card_video_meta', ['count' => $counts['videos'] ?? 0]),
                ],
                [
                    'title' => 'Google News Sitemap (PRO)',
                    'path' => '/news-sitemap.xml',
                    'route' => 'seo.news-sitemap',
                    'active' => $sitemapEnabled && $newsEnabled,
                    'meta' => __('admin_seo.sm_card_news_meta', ['count' => $counts['news'] ?? 0]),
                ],
                [
                    'title' => __('admin_seo.sm_card_cat_title'),
                    'path' => '/category-sitemap.xml',
                    'route' => 'seo.category-sitemap',
                    'active' => $sitemapEnabled && $incCats,
                    'meta' => __('admin_seo.sm_card_cat_meta', ['count' => $counts['categories'] ?? 0]),
                ],
            ];
        @endphp
        @foreach($subCards as $sc)
            <div class="arc-bento-card p-4 bg-white dark:bg-[#121620] flex flex-col justify-between gap-2 {{ $sc['active'] ? '' : 'opacity-70' }}">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-slate-900 dark:text-white">{{ $sc['title'] }}</span>
                    <span class="arc-badge {{ $sc['active'] ? 'arc-badge-ok' : '' }} !text-[10px]">
                        {{ $sc['active'] ? __('admin_common.active') : __('admin_common.inactive') }}
                    </span>
                </div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">{{ $sc['meta'] }}</div>
                <div class="flex items-center justify-between pt-1.5 border-t border-slate-100 dark:border-slate-800">
                    <code class="text-[11px] font-mono-clean text-slate-500 dark:text-slate-400">{{ $sc['path'] }}</code>
                    @if($sc['active'])
                        <a href="{{ !empty($sc['localized']) ? lroute($sc['route']) : route($sc['route']) }}" target="_blank" rel="noopener" class="text-[11px] font-medium text-teal-700 dark:text-teal-400 hover:underline">{{ __('admin_seo.sm_card_view') }} &rarr;</a>
                    @else
                        <span class="text-[10px] text-slate-400">{{ __('admin_seo.sm_card_off') }}</span>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <form method="POST" action="{{ lroute('admin.seo.sitemap.update') }}" class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-6">
        @csrf

        <div class="space-y-3">
            <h2 class="text-sm font-medium text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-800 pb-2">{{ __('admin_seo.sm_mod_heading') }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label class="flex items-start justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 cursor-pointer">
                    <span class="text-xs">
                        <span class="font-medium text-slate-900 dark:text-white block">{{ __('admin_seo.sm_mod_xml_title') }}</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ __('admin_seo.sm_mod_xml_desc') }}</span>
                    </span>
                    <input type="checkbox" name="seo_mod_sitemap" value="1" {{ $sitemapEnabled ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
                </label>
                <label class="flex items-start justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 cursor-pointer">
                    <span class="text-xs">
                        <span class="font-medium text-slate-900 dark:text-white block">{{ __('admin_seo.sm_mod_html_title') }}</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ __('admin_seo.sm_mod_html_desc') }}</span>
                    </span>
                    <input type="checkbox" name="seo_sitemap_html_enabled" value="1" {{ $htmlEnabled ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
                </label>
                <label class="flex items-start justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 cursor-pointer">
                    <span class="text-xs">
                        <span class="font-medium text-slate-900 dark:text-white block">{{ __('admin_seo.sm_mod_rss_title') }}</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ __('admin_seo.sm_mod_rss_desc') }}</span>
                    </span>
                    <input type="checkbox" name="seo_mod_rss" value="1" {{ $rssEnabled ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
                </label>
                <label class="flex items-start justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 cursor-pointer">
                    <span class="text-xs">
                        <span class="font-medium text-slate-900 dark:text-white block">{{ __('admin_seo.sm_mod_video_title') }}</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ __('admin_seo.sm_mod_video_desc', ['count' => $counts['videos'] ?? 0]) }}</span>
                    </span>
                    <input type="checkbox" name="seo_mod_video_sitemap" value="1" {{ $videoEnabled ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
                </label>
                <label class="flex items-start justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 cursor-pointer">
                    <span class="text-xs">
                        <span class="font-medium text-slate-900 dark:text-white block">{{ __('admin_seo.sm_mod_news_title') }}</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ __('admin_seo.sm_mod_news_desc') }}</span>
                    </span>
                    <input type="checkbox" name="seo_mod_news_sitemap" value="1" {{ $newsEnabled ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
                </label>
            </div>
        </div>

        <div class="space-y-3">
            <h2 class="text-sm font-medium text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-800 pb-2">{{ __('admin_seo.sm_content_heading') }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label class="flex items-start justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 cursor-pointer">
                    <span class="text-xs">
                        <span class="font-medium text-slate-900 dark:text-white block">{{ __('admin_seo.sm_inc_pages_title') }}</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ __('admin_seo.sm_inc_pages_desc') }}</span>
                    </span>
                    <input type="checkbox" name="seo_sitemap_include_pages" value="1" {{ $incPages ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
                </label>
                <label class="flex items-start justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 cursor-pointer">
                    <span class="text-xs">
                        <span class="font-medium text-slate-900 dark:text-white block">{{ __('admin_seo.sm_inc_guides_title') }}</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">{!! __('admin_seo.sm_inc_guides_desc_html') !!}</span>
                    </span>
                    <input type="checkbox" name="seo_sitemap_include_guides" value="1" {{ $incGuides ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
                </label>
                <label class="flex items-start justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 cursor-pointer">
                    <span class="text-xs">
                        <span class="font-medium text-slate-900 dark:text-white block">{{ __('admin_seo.sm_inc_imgs_title') }}</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ __('admin_seo.sm_inc_imgs_desc') }}</span>
                    </span>
                    <input type="checkbox" name="seo_sitemap_include_images" value="1" {{ $incImgs ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
                </label>
                <label class="flex items-start justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 cursor-pointer">
                    <span class="text-xs">
                        <span class="font-medium text-slate-900 dark:text-white block">{{ __('admin_seo.sm_inc_cats_title') }}</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">{!! __('admin_seo.sm_inc_cats_desc_html') !!}</span>
                    </span>
                    <input type="checkbox" name="seo_sitemap_include_categories" value="1" {{ $incCats ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
                </label>
            </div>
        </div>

        <div class="space-y-1.5">
            <label for="seo_sitemap_exclude_slugs" class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.sm_exc_slugs') }}</label>
            <textarea id="seo_sitemap_exclude_slugs" name="seo_sitemap_exclude_slugs" rows="2" placeholder="{{ __('admin_seo.sm_exc_slugs_ph') }}" class="arc-input font-mono-clean !text-xs">{{ old('seo_sitemap_exclude_slugs', $settings['seo_sitemap_exclude_slugs'] ?? '') }}</textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100 dark:border-slate-800">
            <div class="space-y-1.5">
                <label class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.sm_rss_before') }}</label>
                <input type="text" name="seo_rss_before" value="{{ old('seo_rss_before', $settings['seo_rss_before'] ?? '') }}" placeholder="{{ ucfirst(__('admin_common.optional')) }}" class="arc-input !text-xs">
            </div>
            <div class="space-y-1.5">
                <label class="text-xs font-medium text-slate-700 dark:text-slate-300">{!! __('admin_seo.sm_rss_after_html') !!}</label>
                <input type="text" name="seo_rss_after" value="{{ old('seo_rss_after', $settings['seo_rss_after'] ?? __('admin_seo.sm_rss_after_default')) }}" class="arc-input !text-xs">
            </div>
        </div>

        <details class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/30 p-3.5">
            <summary class="cursor-pointer text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.sm_news_section') }}</summary>
            <div class="mt-3 pt-3 border-t border-slate-200/70 dark:border-slate-800 space-y-3">
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    {!! __('admin_seo.sm_news_std_html') !!}
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label class="text-[11px] font-medium text-slate-600 dark:text-slate-300">{{ __('admin_seo.sm_news_pub') }}</label>
                        <input type="text" name="seo_news_publication_name" value="{{ old('seo_news_publication_name', $settings['seo_news_publication_name'] ?? 'MultiBasa') }}" class="arc-input !text-xs">
                    </div>
                    <div class="space-y-1">
                        <label class="text-[11px] font-medium text-slate-600 dark:text-slate-300">{{ __('admin_seo.sm_news_lang') }}</label>
                        <input type="text" name="seo_news_language" value="{{ old('seo_news_language', $settings['seo_news_language'] ?? 'id') }}" class="arc-input !text-xs font-mono-clean">
                    </div>
                </div>
            </div>
        </details>

        <div class="flex justify-end">
            <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs">{{ __('admin_seo.sm_save_btn') }}</button>
        </div>
    </form>
</div>
@endsection

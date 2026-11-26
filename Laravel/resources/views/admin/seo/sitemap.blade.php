@extends('admin.seo._layout', [
    'seoPageTitle' => 'Sitemap XML, Video/News Sitemap PRO & RSS: MultiBasa Admin',
    'seoBreadcrumb' => 'SEO / Sitemap & RSS',
])

@section('seo_heading', 'Sitemap XML, Video/News Sitemap (PRO) & RSS Feed')
@section('seo_subheading', 'Kelola Sitemap Index, stylesheet XSL, sub-sitemap halaman/panduan/kategori, Image/Video/News Sitemap, pengecualian slug, dan RSS Feed.')

@section('seo_content')
<div class="space-y-6">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <a href="{{ route('seo.sitemap-index') }}" target="_blank" rel="noopener" class="arc-bento-card p-4 bg-white dark:bg-[#121620] space-y-1">
            <div class="text-xs font-medium text-slate-900 dark:text-white">Sitemap Index</div>
            <code class="text-[11px] font-mono-clean text-teal-700 dark:text-teal-400">/sitemap_index.xml</code>
        </a>
        <a href="{{ route('sitemap') }}" target="_blank" rel="noopener" class="arc-bento-card p-4 bg-white dark:bg-[#121620] space-y-1">
            <div class="text-xs font-medium text-slate-900 dark:text-white">Unified Sitemap ({{ $counts['pages'] + $counts['guides'] }} URL)</div>
            <code class="text-[11px] font-mono-clean text-teal-700 dark:text-teal-400">/sitemap.xml</code>
        </a>
        <a href="{{ route('seo.video-sitemap') }}" target="_blank" rel="noopener" class="arc-bento-card p-4 bg-white dark:bg-[#121620] space-y-1">
            <div class="text-xs font-medium text-slate-900 dark:text-white">Video Sitemap (PRO)</div>
            <code class="text-[11px] font-mono-clean text-teal-700 dark:text-teal-400">/video-sitemap.xml</code>
        </a>
        <a href="{{ route('seo.feed') }}" target="_blank" rel="noopener" class="arc-bento-card p-4 bg-white dark:bg-[#121620] space-y-1">
            <div class="text-xs font-medium text-slate-900 dark:text-white">RSS 2.0 Feed ({{ $counts['guides'] }} Panduan)</div>
            <code class="text-[11px] font-mono-clean text-teal-700 dark:text-teal-400">/feed.xml</code>
        </a>
    </div>

    <form method="POST" action="{{ route('admin.seo.sitemap.update') }}" class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-5">
        @csrf
        @php
            $incPages = !array_key_exists('seo_sitemap_include_pages', $settings) || $settings['seo_sitemap_include_pages'] === '1';
            $incGuides = !array_key_exists('seo_sitemap_include_guides', $settings) || $settings['seo_sitemap_include_guides'] === '1';
            $incCats = !array_key_exists('seo_sitemap_include_categories', $settings) || $settings['seo_sitemap_include_categories'] === '1';
            $incImgs = !array_key_exists('seo_sitemap_include_images', $settings) || $settings['seo_sitemap_include_images'] === '1';
        @endphp

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200/80 dark:border-slate-800 text-xs cursor-pointer">
                <input type="checkbox" name="seo_mod_sitemap" value="1" {{ $sitemapEnabled ? 'checked' : '' }} class="rounded text-teal-700">
                <span class="font-medium text-slate-900 dark:text-white">Aktifkan Sitemap XML</span>
            </label>
            <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200/80 dark:border-slate-800 text-xs cursor-pointer">
                <input type="checkbox" name="seo_mod_video_sitemap" value="1" {{ $videoEnabled ? 'checked' : '' }} class="rounded text-teal-700">
                <span class="font-medium text-slate-900 dark:text-white">Video Sitemap (PRO)</span>
            </label>
            <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200/80 dark:border-slate-800 text-xs cursor-pointer">
                <input type="checkbox" name="seo_mod_news_sitemap" value="1" {{ $newsEnabled ? 'checked' : '' }} class="rounded text-teal-700">
                <span class="font-medium text-slate-900 dark:text-white">News Sitemap 48h (PRO)</span>
            </label>
            <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200/80 dark:border-slate-800 text-xs cursor-pointer">
                <input type="checkbox" name="seo_mod_rss" value="1" {{ $rssEnabled ? 'checked' : '' }} class="rounded text-teal-700">
                <span class="font-medium text-slate-900 dark:text-white">Aktifkan RSS /feed.xml</span>
            </label>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200/80 dark:border-slate-800 text-xs cursor-pointer">
                <input type="checkbox" name="seo_sitemap_include_pages" value="1" {{ $incPages ? 'checked' : '' }} class="rounded text-teal-700">
                <span class="text-slate-700 dark:text-slate-300">Sertakan Halaman Storefront</span>
            </label>
            <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200/80 dark:border-slate-800 text-xs cursor-pointer">
                <input type="checkbox" name="seo_sitemap_include_guides" value="1" {{ $incGuides ? 'checked' : '' }} class="rounded text-teal-700">
                <span class="text-slate-700 dark:text-slate-300">Sertakan Artikel Panduan</span>
            </label>
            <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200/80 dark:border-slate-800 text-xs cursor-pointer">
                <input type="checkbox" name="seo_sitemap_include_categories" value="1" {{ $incCats ? 'checked' : '' }} class="rounded text-teal-700">
                <span class="text-slate-700 dark:text-slate-300">Sertakan Kategori Panduan</span>
            </label>
            <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200/80 dark:border-slate-800 text-xs cursor-pointer">
                <input type="checkbox" name="seo_sitemap_include_images" value="1" {{ $incImgs ? 'checked' : '' }} class="rounded text-teal-700">
                <span class="text-slate-700 dark:text-slate-300">Tag Gambar (&lt;image:image&gt;)</span>
            </label>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="space-y-1.5">
                <label class="text-xs font-medium text-slate-700 dark:text-slate-300">Changefreq Halaman</label>
                @php $pf = old('seo_sitemap_page_freq', $settings['seo_sitemap_page_freq'] ?? 'weekly'); @endphp
                <select name="seo_sitemap_page_freq" class="arc-input">
                    @foreach(['daily', 'weekly', 'monthly', 'yearly'] as $f)
                        <option value="{{ $f }}" {{ $pf === $f ? 'selected' : '' }}>{{ $f }}</option>
                    @endforeach
                </select>
            </div>
            <div class="space-y-1.5">
                <label class="text-xs font-medium text-slate-700 dark:text-slate-300">Changefreq Panduan</label>
                @php $gf = old('seo_sitemap_guide_freq', $settings['seo_sitemap_guide_freq'] ?? 'monthly'); @endphp
                <select name="seo_sitemap_guide_freq" class="arc-input">
                    @foreach(['daily', 'weekly', 'monthly', 'yearly'] as $f)
                        <option value="{{ $f }}" {{ $gf === $f ? 'selected' : '' }}>{{ $f }}</option>
                    @endforeach
                </select>
            </div>
            <div class="space-y-1.5">
                <label class="text-xs font-medium text-slate-700 dark:text-slate-300">Nama Publikasi News (PRO)</label>
                <input type="text" name="seo_news_publication_name" value="{{ old('seo_news_publication_name', $settings['seo_news_publication_name'] ?? 'MultiBasa') }}" class="arc-input">
            </div>
            <div class="space-y-1.5">
                <label class="text-xs font-medium text-slate-700 dark:text-slate-300">Kode Bahasa News</label>
                <input type="text" name="seo_news_language" value="{{ old('seo_news_language', $settings['seo_news_language'] ?? 'id') }}" class="arc-input font-mono-clean">
            </div>
        </div>

        <div class="space-y-1.5">
            <label for="seo_sitemap_exclude_slugs" class="text-xs font-medium text-slate-700 dark:text-slate-300">Kecualikan Slug Panduan dari Sitemap (1 slug per baris)</label>
            <textarea id="seo_sitemap_exclude_slugs" name="seo_sitemap_exclude_slugs" rows="2" placeholder="slug-internal-tidak-diindeks" class="arc-input font-mono-clean !text-xs">{{ old('seo_sitemap_exclude_slugs', $settings['seo_sitemap_exclude_slugs'] ?? '') }}</textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100 dark:border-slate-800">
            <div class="space-y-1.5">
                <label class="text-xs font-medium text-slate-700 dark:text-slate-300">Teks Sebelum Konten RSS</label>
                <input type="text" name="seo_rss_before" value="{{ old('seo_rss_before', $settings['seo_rss_before'] ?? '') }}" placeholder="Opsional" class="arc-input">
            </div>
            <div class="space-y-1.5">
                <label class="text-xs font-medium text-slate-700 dark:text-slate-300">Teks Sesudah Konten RSS (mendukung %postlink%)</label>
                <input type="text" name="seo_rss_after" value="{{ old('seo_rss_after', $settings['seo_rss_after'] ?? 'Baca selengkapnya di: %postlink%') }}" class="arc-input">
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs">Simpan Konfigurasi Sitemap &amp; RSS</button>
        </div>
    </form>
</div>
@endsection

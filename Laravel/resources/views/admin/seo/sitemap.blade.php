@extends('admin.seo._layout', [
    'seoPageTitle' => 'Sitemap XML, Video/News Sitemap PRO & RSS: MultiBasa Admin',
    'seoBreadcrumb' => 'SEO / Sitemap & RSS',
])

@section('seo_heading', 'Sitemap XML, HTML Sitemap & RSS Feed')
@section('seo_subheading', 'Berstandar Rank Math: 1 Sitemap Index XML (/sitemap_index.xml) dengan 301 redirect otomatis dari /sitemap.xml, plus HTML Sitemap (/sitemap) yang dapat diklik pengunjung.')

@section('seo_content')
@php
    $incPages = !array_key_exists('seo_sitemap_include_pages', $settings) || $settings['seo_sitemap_include_pages'] === '1';
    $incGuides = !array_key_exists('seo_sitemap_include_guides', $settings) || $settings['seo_sitemap_include_guides'] === '1';
    $incCats = !empty($settings['seo_sitemap_include_categories']) && $settings['seo_sitemap_include_categories'] === '1';
    $incImgs = !array_key_exists('seo_sitemap_include_images', $settings) || $settings['seo_sitemap_include_images'] === '1';
    $htmlEnabled = (bool) ($htmlSitemapEnabled ?? (!array_key_exists('seo_sitemap_html_enabled', $settings) || $settings['seo_sitemap_html_enabled'] === '1'));
    $indexUrl = rtrim($canonicalBase, '/') . '/sitemap_index.xml';
@endphp

<div class="space-y-6">
    {{-- Primary Rank Math-Style Sitemap Index Banner --}}
    <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] border-teal-200/80 dark:border-teal-900/60 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-1 min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-medium text-slate-900 dark:text-white">URL Sitemap Index Utama (Daftarkan ini ke Google Search Console)</span>
                <span class="arc-badge {{ $sitemapEnabled ? 'arc-badge-ok' : 'arc-badge-err' }} !text-[10px]">
                    {{ $sitemapEnabled ? 'Aktif · Bot XML + Klik Langsung Browser' : 'Nonaktif' }}
                </span>
            </div>
            <div class="text-xs font-mono-clean text-teal-700 dark:text-teal-400 truncate">{{ $indexUrl }}</div>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                Googlebot/GSC menerima XML murni <code class="font-mono-clean">application/xml</code> secara ketat (tambahkan <code class="font-mono-clean">?raw=1</code> untuk inspeksi mentah), sedangkan browser manusia otomatis menerima tabel interaktif bertautan klik langsung bebas error XSLT Chrome terbaru, <code class="font-mono-clean">/sitemap.xml</code> redirect 301 ke <code class="font-mono-clean">/sitemap_index.xml</code>, dan direktori publik tersedia di <code class="font-mono-clean">/sitemap</code>.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button type="button"
                    onclick="if(navigator.clipboard){navigator.clipboard.writeText('{{ $indexUrl }}');this.textContent='✓ Tersalin';setTimeout(()=>this.textContent='Salin URL',1800);}"
                    class="arc-btn-secondary !py-2 !px-3.5 !text-xs">
                Salin URL
            </button>
            @if($sitemapEnabled && $htmlEnabled)
                <a href="{{ route('seo.html-sitemap') }}" target="_blank" rel="noopener" class="arc-btn-secondary !py-2 !px-3.5 !text-xs">
                    HTML Sitemap &rarr;
                </a>
            @endif
            @if($sitemapEnabled)
                <a href="{{ route('seo.sitemap-index') }}" target="_blank" rel="noopener" class="arc-btn-primary !py-2 !px-4 !text-xs">
                    Buka Sitemap Index &rarr;
                </a>
            @endif
        </div>
    </div>

    {{-- Live Sub-Sitemap Cards with Real Counts & Active/Inactive Status --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
        @php
            $htmlTotal = ($incPages ? ($counts['pages'] ?? 0) : 0) + ($incGuides ? ($counts['guides'] ?? 0) : 0);
            $subCards = [
                [
                    'title' => 'HTML Sitemap (Bisa Diklik)',
                    'path' => '/sitemap',
                    'route' => 'seo.html-sitemap',
                    'active' => $sitemapEnabled && $htmlEnabled,
                    'meta' => $htmlTotal . ' tautan halaman & panduan',
                ],
                [
                    'title' => 'Page Sitemap',
                    'path' => '/page-sitemap.xml',
                    'route' => 'seo.page-sitemap',
                    'active' => $sitemapEnabled && $incPages,
                    'meta' => ($counts['pages'] ?? 0) . ' halaman publik',
                ],
                [
                    'title' => 'Guide Sitemap (+ Images)',
                    'path' => '/guide-sitemap.xml',
                    'route' => 'seo.guide-sitemap',
                    'active' => $sitemapEnabled && $incGuides,
                    'meta' => ($counts['guides'] ?? 0) . ' panduan terindeks',
                ],
                [
                    'title' => 'RSS 2.0 Feed',
                    'path' => '/feed.xml',
                    'route' => 'seo.feed',
                    'active' => $rssEnabled,
                    'meta' => ($counts['guides'] ?? 0) . ' artikel terbaru',
                ],
                [
                    'title' => 'Video Sitemap (PRO)',
                    'path' => '/video-sitemap.xml',
                    'route' => 'seo.video-sitemap',
                    'active' => $sitemapEnabled && $videoEnabled,
                    'meta' => ($counts['videos'] ?? 0) . ' embed video terdeteksi',
                ],
                [
                    'title' => 'Google News Sitemap (PRO)',
                    'path' => '/news-sitemap.xml',
                    'route' => 'seo.news-sitemap',
                    'active' => $sitemapEnabled && $newsEnabled,
                    'meta' => ($counts['news'] ?? 0) . ' terbit 48 jam terakhir',
                ],
                [
                    'title' => 'Category Sitemap (Opsional)',
                    'path' => '/category-sitemap.xml',
                    'route' => 'seo.category-sitemap',
                    'active' => $sitemapEnabled && $incCats,
                    'meta' => ($counts['categories'] ?? 0) . ' kategori filter',
                ],
            ];
        @endphp
        @foreach($subCards as $sc)
            <div class="arc-bento-card p-4 bg-white dark:bg-[#121620] flex flex-col justify-between gap-2 {{ $sc['active'] ? '' : 'opacity-70' }}">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-slate-900 dark:text-white">{{ $sc['title'] }}</span>
                    <span class="arc-badge {{ $sc['active'] ? 'arc-badge-ok' : '' }} !text-[10px]">
                        {{ $sc['active'] ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">{{ $sc['meta'] }}</div>
                <div class="flex items-center justify-between pt-1.5 border-t border-slate-100 dark:border-slate-800">
                    <code class="text-[11px] font-mono-clean text-slate-500 dark:text-slate-400">{{ $sc['path'] }}</code>
                    @if($sc['active'])
                        <a href="{{ route($sc['route']) }}" target="_blank" rel="noopener" class="text-[11px] font-medium text-teal-700 dark:text-teal-400 hover:underline">Lihat &rarr;</a>
                    @else
                        <span class="text-[10px] text-slate-400">Tidak ditayangkan</span>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <form method="POST" action="{{ route('admin.seo.sitemap.update') }}" class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-6">
        @csrf

        <div class="space-y-3">
            <h2 class="text-sm font-medium text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-800 pb-2">Modul Sitemap &amp; RSS</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label class="flex items-start justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 cursor-pointer">
                    <span class="text-xs">
                        <span class="font-medium text-slate-900 dark:text-white block">Aktifkan Sitemap XML &amp; Index</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">Menyajikan /sitemap_index.xml &amp; sub-sitemap (/sitemap.xml otomatis 301 redirect ke /sitemap_index.xml).</span>
                    </span>
                    <input type="checkbox" name="seo_mod_sitemap" value="1" {{ $sitemapEnabled ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
                </label>
                <label class="flex items-start justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 cursor-pointer">
                    <span class="text-xs">
                        <span class="font-medium text-slate-900 dark:text-white block">Aktifkan HTML Sitemap (/sitemap)</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">Halaman peta situs ramah pengunjung berisi daftar tautan Halaman &amp; Panduan yang dapat diklik langsung.</span>
                    </span>
                    <input type="checkbox" name="seo_sitemap_html_enabled" value="1" {{ $htmlEnabled ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
                </label>
                <label class="flex items-start justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 cursor-pointer">
                    <span class="text-xs">
                        <span class="font-medium text-slate-900 dark:text-white block">Aktifkan RSS Feed (/feed.xml)</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">Menyediakan feed RSS 2.0 untuk pembaca &amp; agregator.</span>
                    </span>
                    <input type="checkbox" name="seo_mod_rss" value="1" {{ $rssEnabled ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
                </label>
                <label class="flex items-start justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 cursor-pointer">
                    <span class="text-xs">
                        <span class="font-medium text-slate-900 dark:text-white block">Video Sitemap (PRO)</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">Hanya perlu aktif bila artikel Panduan memuat embed YouTube/Vimeo (saat ini: {{ $counts['videos'] ?? 0 }}).</span>
                    </span>
                    <input type="checkbox" name="seo_mod_video_sitemap" value="1" {{ $videoEnabled ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
                </label>
                <label class="flex items-start justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 cursor-pointer">
                    <span class="text-xs">
                        <span class="font-medium text-slate-900 dark:text-white block">Google News Sitemap 48 Jam (PRO)</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">Khusus situs berita yang terdaftar di Google Publisher Center.</span>
                    </span>
                    <input type="checkbox" name="seo_mod_news_sitemap" value="1" {{ $newsEnabled ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
                </label>
            </div>
        </div>

        <div class="space-y-3">
            <h2 class="text-sm font-medium text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-800 pb-2">Konten yang Disertakan ke Sitemap</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label class="flex items-start justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 cursor-pointer">
                    <span class="text-xs">
                        <span class="font-medium text-slate-900 dark:text-white block">Halaman Utama Storefront</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">Beranda, Fitur, Harga, Tentang, Panduan, Kontak (halaman noindex dikecualikan otomatis).</span>
                    </span>
                    <input type="checkbox" name="seo_sitemap_include_pages" value="1" {{ $incPages ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
                </label>
                <label class="flex items-start justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 cursor-pointer">
                    <span class="text-xs">
                        <span class="font-medium text-slate-900 dark:text-white block">Artikel Panduan Terbit</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">Draf, artikel <code class="font-mono-clean">noindex</code>, dan canonical eksternal otomatis dikecualikan.</span>
                    </span>
                    <input type="checkbox" name="seo_sitemap_include_guides" value="1" {{ $incGuides ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
                </label>
                <label class="flex items-start justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 cursor-pointer">
                    <span class="text-xs">
                        <span class="font-medium text-slate-900 dark:text-white block">Tag Gambar (&lt;image:image&gt;)</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">Direkomendasikan aktif agar gambar sampul Panduan tampil di Google Images.</span>
                    </span>
                    <input type="checkbox" name="seo_sitemap_include_images" value="1" {{ $incImgs ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
                </label>
                <label class="flex items-start justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 cursor-pointer">
                    <span class="text-xs">
                        <span class="font-medium text-slate-900 dark:text-white block">Kategori Filter (?category=...)</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">Disarankan <strong>Nonaktif</strong> agar Google tidak melaporkan duplikat canonical dengan /panduan.</span>
                    </span>
                    <input type="checkbox" name="seo_sitemap_include_categories" value="1" {{ $incCats ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
                </label>
            </div>
        </div>

        <div class="space-y-1.5">
            <label for="seo_sitemap_exclude_slugs" class="text-xs font-medium text-slate-700 dark:text-slate-300">Kecualikan Slug Panduan Tertentu (1 slug per baris)</label>
            <textarea id="seo_sitemap_exclude_slugs" name="seo_sitemap_exclude_slugs" rows="2" placeholder="slug-internal-tidak-diindeks" class="arc-input font-mono-clean !text-xs">{{ old('seo_sitemap_exclude_slugs', $settings['seo_sitemap_exclude_slugs'] ?? '') }}</textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100 dark:border-slate-800">
            <div class="space-y-1.5">
                <label class="text-xs font-medium text-slate-700 dark:text-slate-300">Teks Sebelum Konten RSS</label>
                <input type="text" name="seo_rss_before" value="{{ old('seo_rss_before', $settings['seo_rss_before'] ?? '') }}" placeholder="Opsional" class="arc-input !text-xs">
            </div>
            <div class="space-y-1.5">
                <label class="text-xs font-medium text-slate-700 dark:text-slate-300">Teks Sesudah Konten RSS (mendukung <code class="font-mono-clean">%postlink%</code>)</label>
                <input type="text" name="seo_rss_after" value="{{ old('seo_rss_after', $settings['seo_rss_after'] ?? 'Baca artikel lengkap dan dokumentasi resmi di: %postlink%') }}" class="arc-input !text-xs">
            </div>
        </div>

        <details class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/30 p-3.5">
            <summary class="cursor-pointer text-xs font-medium text-slate-700 dark:text-slate-300">Pengaturan Publikasi Google News (PRO)</summary>
            <div class="mt-3 pt-3 border-t border-slate-200/70 dark:border-slate-800 space-y-3">
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    XML Sitemap MultiBasa mengikuti standar modern Google Search Central &amp; Rank Math (<code class="font-mono-clean">&lt;loc&gt;</code>, <code class="font-mono-clean">&lt;lastmod&gt;</code> akurat per halaman, dan <code class="font-mono-clean">&lt;image:loc&gt;</code>; tag usang <code class="font-mono-clean">&lt;changefreq&gt;</code>/<code class="font-mono-clean">&lt;priority&gt;</code>/<code class="font-mono-clean">&lt;image:title&gt;</code> tidak disertakan).
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label class="text-[11px] font-medium text-slate-600 dark:text-slate-300">Nama Publikasi News</label>
                        <input type="text" name="seo_news_publication_name" value="{{ old('seo_news_publication_name', $settings['seo_news_publication_name'] ?? 'MultiBasa') }}" class="arc-input !text-xs">
                    </div>
                    <div class="space-y-1">
                        <label class="text-[11px] font-medium text-slate-600 dark:text-slate-300">Kode Bahasa News</label>
                        <input type="text" name="seo_news_language" value="{{ old('seo_news_language', $settings['seo_news_language'] ?? 'id') }}" class="arc-input !text-xs font-mono-clean">
                    </div>
                </div>
            </div>
        </details>

        <div class="flex justify-end">
            <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs">Simpan Konfigurasi Sitemap &amp; RSS</button>
        </div>
    </form>
</div>
@endsection

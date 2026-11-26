@extends('layouts.app')

@if(!empty($activeGuide))
    @section('title', ($activeGuide->meta_title ?: $activeGuide->title) . ': MultiBasa')
    @section('meta_description', $activeGuide->meta_description ?: $activeGuide->excerpt)
    @section('og_type', 'article')
    @section('og_image', $activeGuide->resolveImageUrl())
    @section('canonical_url', route('docs.show', ['slug' => $activeGuide->slug]))

    @push('head')
        @php
            $articleSchema = [
                '@context' => 'https://schema.org',
                '@type' => 'TechArticle',
                'headline' => $activeGuide->meta_title ?: $activeGuide->title,
                'description' => $activeGuide->meta_description ?: $activeGuide->excerpt,
                'image' => $activeGuide->resolveImageUrl(),
                'datePublished' => ($activeGuide->published_at ?? $activeGuide->created_at)?->toIso8601String(),
                'dateModified' => $activeGuide->updated_at?->toIso8601String(),
                'author' => [
                    '@type' => 'Person',
                    'name' => $activeGuide->author_name ?: 'Tim MultiBasa',
                ],
                'publisher' => [
                    '@type' => 'Organization',
                    'name' => 'MultiBasa',
                ],
                'mainEntityOfPage' => route('docs.show', ['slug' => $activeGuide->slug]),
            ];
        @endphp
        <script type="application/ld+json">{!! json_encode($articleSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    @endpush
@else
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
        <div class="arc-blog-index">
            <header class="arc-blog-header">
                <span class="arc-badge arc-badge-accent inline-block w-fit">Pusat Pengetahuan &amp; Onboarding</span>
                <h1 class="arc-blog-title">Panduan instalasi dan dokumentasi teknis</h1>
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
        <article class="arc-blog-reader" style="display: none;" aria-label="Pembaca Panduan">
            <button type="button" class="arc-blog-back">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                <span>Semua panduan</span>
            </button>

            <header class="arc-blog-reader-head">
                <div class="arc-blog-meta">
                    <span class="arc-blog-meta-category"></span>
                    <span aria-hidden="true">·</span>
                    <time class="arc-blog-meta-date"></time>
                </div>
                <h2 class="arc-blog-reader-title"></h2>
                <div class="arc-blog-byline">
                    <img class="arc-blog-avatar" src="" alt="" width="26" height="26">
                    <span class="arc-blog-author-name"></span>
                    <span class="arc-blog-read-time"></span>
                </div>
            </header>

            <div class="arc-blog-reader-image">
                <img class="arc-blog-image" src="" alt="">
            </div>

            <div class="arc-blog-reader-body">
                <p class="arc-blog-lead"></p>
                <div class="arc-blog-reader-content space-y-4"></div>
            </div>

            <div class="arc-blog-reader-foot">
                <button type="button" class="arc-blog-back arc-blog-back-bottom">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                    <span>Kembali ke semua panduan</span>
                </button>
            </div>
        </article>
    </div>
</section>

{{-- Technical Specifications & Server Configuration Section --}}
<section id="server" class="border-t border-slate-200/80 dark:border-slate-800/80 py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="max-w-2xl mb-8">
            <span class="arc-badge arc-badge-neutral inline-block w-fit mb-2">Infrastruktur &amp; Hosting</span>
            <h2 class="text-2xl font-medium tracking-tight text-slate-900">Persyaratan sistem dan konfigurasi server</h2>
            <p class="text-xs sm:text-sm text-slate-600 mt-1 font-normal">
                MultiBasa berjalan di lingkungan PHP standar tanpa ketergantungan pada ekstensi eksternal yang rumit.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="arc-bento-card p-6 sm:p-7 space-y-3">
                <h3 class="text-base font-medium text-slate-900">Spesifikasi lingkungan yang didukung</h3>
                <ul class="space-y-2 text-xs sm:text-sm text-slate-700 font-normal">
                    <li class="flex items-center justify-between border-b border-slate-100 pb-1.5">
                        <span class="text-slate-600">PHP Version</span>
                        <span class="font-mono-clean text-xs font-medium text-slate-900">8.0, 8.1, 8.2, 8.3, 8.4+</span>
                    </li>
                    <li class="flex items-center justify-between border-b border-slate-100 pb-1.5">
                        <span class="text-slate-600">WordPress Core</span>
                        <span class="font-mono-clean text-xs font-medium text-slate-900">6.4 hingga 6.8+</span>
                    </li>
                    <li class="flex items-center justify-between border-b border-slate-100 pb-1.5">
                        <span class="text-slate-600">Database Engine</span>
                        <span class="font-mono-clean text-xs">MySQL 5.7+ / MariaDB 10.3+</span>
                    </li>
                    <li class="flex items-center justify-between border-b border-slate-100 pb-1.5">
                        <span class="text-slate-600">Ekstensi PHP</span>
                        <span class="font-mono-clean text-xs">curl, json, mbstring, openssl</span>
                    </li>
                    <li class="flex items-center justify-between">
                        <span class="text-slate-600">Page Builder</span>
                        <span class="font-mono-clean text-xs">Gutenberg, Elementor v3 &amp; v4</span>
                    </li>
                </ul>
            </div>

            <div class="arc-bento-card p-6 sm:p-7 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-base font-medium text-slate-900">Aturan Nginx untuk subdirektori URL</h3>
                    <button type="button"
                            onclick="mlbsCopyText(this, 'location / {\n    try_files $uri $uri/ /index.php?$args;\n}')"
                            class="arc-btn-secondary !py-1 !px-2.5 !text-xs">
                        Salin
                    </button>
                </div>
                <p class="text-xs text-slate-600 font-normal leading-relaxed">
                    Pastikan blok konfigurasi Nginx mengoper argumen URL secara utuh agar rute bahasa subdirektori (seperti <code>/en/</code> atau <code>/ja/</code>) diteruskan dengan mulus ke index.php:
                </p>
                <pre class="p-3.5 rounded-lg bg-slate-900 text-slate-100 font-mono-clean text-xs overflow-x-auto leading-relaxed border border-slate-800">location / {
    try_files $uri $uri/ /index.php?$args;
}</pre>
                <p class="text-xs text-slate-500 font-normal">
                    Untuk pengguna Apache atau LiteSpeed, berkas <code>.htaccess</code> standar bawaan WordPress langsung bekerja otomatis.
                </p>
            </div>
        </div>
    </div>
</section>

{{-- Troubleshooting Accordion Section --}}
<section class="max-w-4xl mx-auto px-4 sm:px-6 py-16">
    <div class="space-y-2 mb-8 text-center sm:text-left">
        <h2 class="text-2xl font-medium tracking-tight text-slate-900">Pemecahan kendala umum (Troubleshooting)</h2>
        <p class="text-xs sm:text-sm text-slate-600 font-normal">Solusi cepat untuk kendala konfigurasi yang sering ditemui.</p>
    </div>

    <div class="space-y-3">
        <details class="arc-card p-5 arc-accordion group">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-slate-900 select-none cursor-pointer">
                <span>Halaman dalam bahasa sekunder menampilkan galat 404</span>
                <svg class="w-4 h-4 text-slate-400 arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-slate-600 font-normal leading-relaxed pt-3 border-t border-slate-100 mt-3">
                Aturan rewrite WordPress belum diperbarui setelah instalasi plugin. Buka menu <strong>Settings &rarr; Permalinks</strong> di dashboard WordPress, lalu klik tombol <strong>Save Changes</strong> tanpa mengubah apa pun untuk meregenerasi tabel rewrite.
            </p>
        </details>

        <details class="arc-card p-5 arc-accordion group">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-slate-900 select-none cursor-pointer">
                <span>Proses terjemahan berhenti atau mengalami timeout pada shared hosting</span>
                <svg class="w-4 h-4 text-slate-400 arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-slate-600 font-normal leading-relaxed pt-3 border-t border-slate-100 mt-3">
                Gunakan fitur antrean latar belakang (Background Queue) pada tab Terjemah Massal. MultiBasa secara otomatis membagi dokumen menjadi potongan-potongan kecil (batch chunking) dan mengeksekusinya secara asinkron sehingga tidak terpengaruh batas max_execution_time PHP hosting.
            </p>
        </details>

        <details class="arc-card p-5 arc-accordion group">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-slate-900 select-none cursor-pointer">
                <span>Bagaimana cara mengaktifkan lisensi Pro yang baru saya beli?</span>
                <svg class="w-4 h-4 text-slate-400 arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-slate-600 font-normal leading-relaxed pt-3 border-t border-slate-100 mt-3">
                Anda tidak perlu menginstal ulang plugin. Cukup masuk ke menu <strong>MultiBasa &rarr; Lisensi &amp; Pro</strong> di dashboard WordPress Anda, masukkan License Key yang ada di email konfirmasi atau Customer Portal, lalu klik <strong>Aktifkan Lisensi</strong>. Kuota bahasa tanpa batas dan pembaruan 1-klik langsung aktif seketika.
            </p>
        </details>
    </div>
</section>

{{-- Dynamic Blog Posts Data Payload from Database (Safely Hex-Encoded against </script> Breakout) --}}
<script type="application/json" id="arcBlogPostsData">@json($guidesPayload ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE)</script>
@endsection

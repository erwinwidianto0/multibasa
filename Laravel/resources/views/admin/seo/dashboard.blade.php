@extends('admin.seo._layout', [
    'seoPageTitle' => 'SEO Dashboard Modul: MultiBasa Admin',
    'seoBreadcrumb' => 'SEO / Dashboard Modul',
])

@section('seo_heading', 'Dashboard Modul SEO')
@section('seo_subheading', 'Aktifkan hanya modul SEO yang Anda butuhkan agar situs tetap cepat, atau terapkan konfigurasi rekomendasi terbaik dalam satu klik.')

@section('seo_content')
@php
    $modMap = collect($modules)->keyBy('key');
    $activeCount = collect($modules)->where('enabled', true)->count();
    $totalCount = count($modules);
    $groups = [
        'foundation' => [
            'title' => 'Fondasi, Meta & Verifikasi',
            'desc' => 'Pengaturan inti judul, Open Graph sosial, skrip analitik, verifikasi mesin pencari, dan keamanan indeks.',
        ],
        'schema_sitemap' => [
            'title' => 'Schema JSON-LD, Sitemap XML/HTML & AI Discovery',
            'desc' => 'Data terstruktur Google Rich Results, Sitemap Index XML, HTML Sitemap (/sitemap), Robots.txt dinamis, RSS, dan llms.txt.',
        ],
        'operations' => [
            'title' => 'Operasional PRO (Image SEO, Link Manager, Redirects & 404)',
            'desc' => 'Otomatisasi alt gambar, perlindungan tautan eksternal, pengalihan URL 301/Regex, dan pemantauan 404.',
        ],
    ];
    $endpoints = [
        ['label' => 'Sitemap Index (GSC)', 'path' => '/sitemap_index.xml', 'route' => 'seo.sitemap-index', 'on' => (bool) ($modMap['seo_mod_sitemap']['enabled'] ?? true)],
        ['label' => 'HTML Sitemap', 'path' => '/sitemap', 'route' => 'seo.html-sitemap', 'on' => (bool) ($htmlSitemapEnabled ?? true)],
        ['label' => 'Robots.txt', 'path' => '/robots.txt', 'route' => 'seo.robots-txt', 'on' => (bool) ($modMap['seo_mod_robots']['enabled'] ?? true)],
        ['label' => 'llms.txt (AI SEO)', 'path' => '/llms.txt', 'route' => 'seo.llms-txt', 'on' => (bool) ($modMap['seo_mod_llms']['enabled'] ?? true)],
        ['label' => 'RSS 2.0 Feed', 'path' => '/feed.xml', 'route' => 'seo.feed', 'on' => (bool) ($modMap['seo_mod_rss']['enabled'] ?? true)],
    ];
@endphp

<div class="space-y-6">
    {{-- 1-Click Recommended Best-Practice Banner --}}
    <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] border-teal-200/80 dark:border-teal-900/60 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-sm font-medium text-slate-900 dark:text-white">Preset Pengaturan Terbaik MultiBasa (Rekomendasi Rank Math)</h2>
                <span class="arc-badge arc-badge-ok !text-[10px] tabular-nums">{{ $activeCount }}/{{ $totalCount }} Modul Aktif</span>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed max-w-3xl">
                Mengatur otomatis Meta Title (49 karakter), Meta Description (141 karakter), banner OG 1200×630, Sitemap Index bersih tanpa duplikat, Robots.txt optimal, Schema Organization + SoftwareApplication, Image SEO, Redirects + 404 Monitor, serta mengoptimalkan Focus Keyword &amp; skor Panduan yang masih kosong.
            </p>
        </div>
        <form method="POST" action="{{ route('admin.seo.apply-recommended') }}" class="shrink-0" onsubmit="return confirm('Terapkan pengaturan SEO terbaik? Pengaturan yang sudah diisi khusus seperti verifikasi Webmaster dan Redirect tetap aman.');">
            @csrf
            <button type="submit" class="arc-btn-primary !py-2.5 !px-4 !text-xs whitespace-nowrap">
                Terapkan Pengaturan Terbaik
            </button>
        </form>
    </div>

    {{-- Quick Endpoint Status Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
        @foreach($endpoints as $ep)
            <a href="{{ route($ep['route']) }}" target="_blank" rel="noopener"
               class="arc-bento-card p-3.5 bg-white dark:bg-[#121620] flex flex-col justify-between gap-2 hover:border-teal-500/60 transition-colors">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-slate-900 dark:text-white truncate">{{ $ep['label'] }}</span>
                    <span class="arc-badge {{ $ep['on'] ? 'arc-badge-ok' : '' }} !text-[10px] shrink-0">
                        {{ $ep['on'] ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
                <code class="text-[11px] font-mono-clean text-teal-700 dark:text-teal-400 truncate">{{ $ep['path'] }} &rarr;</code>
            </a>
        @endforeach
    </div>

    {{-- Modular Feature Toggles Form --}}
    <form method="POST" action="{{ route('admin.seo.modules') }}" class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-6">
        @csrf
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-4">
            <div>
                <h2 class="text-base font-medium text-slate-900 dark:text-white">Modul SEO Rank Math-Style</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5">Geser sakelar untuk mengaktifkan atau menonaktifkan modul, lalu klik Simpan Status Modul.</p>
            </div>
            <button type="submit" class="arc-btn-primary !py-2 !px-4 !text-xs shrink-0">Simpan Status Modul</button>
        </div>

        @foreach($groups as $groupKey => $groupMeta)
            @php $groupMods = array_filter($modules, fn ($m) => ($m['group'] ?? 'foundation') === $groupKey); @endphp
            @if(!empty($groupMods))
                <div class="space-y-3">
                    <div>
                        <h3 class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ $groupMeta['title'] }}</h3>
                        <p class="text-[11px] text-slate-400 dark:text-slate-500">{{ $groupMeta['desc'] }}</p>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                        @foreach($groupMods as $mod)
                            <div class="p-4 rounded-xl border transition-colors flex flex-col justify-between gap-3 {{ $mod['enabled'] ? 'border-teal-200/90 dark:border-teal-900/60 bg-teal-50/25 dark:bg-teal-950/15' : 'border-slate-200/80 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/30 opacity-85' }}">
                                <div class="space-y-2">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                                            <h4 class="text-xs font-medium text-slate-900 dark:text-white">{{ $mod['label'] }}</h4>
                                            <span class="arc-badge {{ $mod['badge'] === 'PRO' ? 'arc-badge-accent' : ($mod['badge'] === 'AI SEO' ? 'arc-badge-ok' : '') }} !text-[10px] !py-0">{{ $mod['badge'] }}</span>
                                        </div>
                                        <input type="checkbox"
                                               name="{{ $mod['key'] }}"
                                               value="1"
                                               {{ $mod['enabled'] ? 'checked' : '' }}
                                               aria-label="Aktifkan {{ $mod['label'] }}"
                                               class="arc-seo-toggle">
                                    </div>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 leading-relaxed font-normal">
                                        {{ $mod['description'] }}
                                    </p>
                                </div>
                                @if(!empty($mod['route']))
                                    <div class="pt-2.5 border-t border-slate-200/60 dark:border-slate-800/80 flex items-center justify-between">
                                        <span class="text-[10px] font-medium {{ $mod['enabled'] ? 'text-teal-700 dark:text-teal-400' : 'text-slate-400' }}">
                                            {{ $mod['enabled'] ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                        <a href="{{ route($mod['route']) }}" class="text-[11px] font-medium text-teal-700 dark:text-teal-400 hover:underline">
                                            Pengaturan &rarr;
                                        </a>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </form>

    {{-- Export & Import SEO Settings JSON --}}
    <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-4">
            <div>
                <h2 class="text-base font-medium text-slate-900 dark:text-white">Cadangkan &amp; Pulihkan Pengaturan SEO (JSON)</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5">Ekspor seluruh konfigurasi SEO ke berkas JSON atau impor kembali antar-lingkungan staging dan produksi.</p>
            </div>
            <a href="{{ route('admin.seo.export') }}" class="arc-btn-secondary !py-1.5 !px-3.5 !text-xs shrink-0">Unduh JSON Pengaturan</a>
        </div>

        <form method="POST" action="{{ route('admin.seo.import') }}" class="space-y-3">
            @csrf
            <div>
                <label for="import_json" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Tempel JSON Pengaturan SEO</label>
                <textarea id="import_json"
                          name="import_json"
                          rows="3"
                          required
                          placeholder='{"schema":"multibasa-seo-settings-v1","settings":{...}}'
                          class="arc-input font-mono-clean !text-xs"></textarea>
            </div>
            <button type="submit" class="arc-btn-secondary !py-2 !px-4 !text-xs">Impor Konfigurasi SEO</button>
        </form>
    </div>
</div>
@endsection

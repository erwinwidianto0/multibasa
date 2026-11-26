@extends('admin.seo._layout', [
    'seoPageTitle' => 'SEO Dashboard Modul: MultiBasa Admin',
    'seoBreadcrumb' => 'SEO / Dashboard Modul',
])

@section('seo_heading', 'Dashboard Modul SEO')
@section('seo_subheading', 'Aktifkan atau nonaktifkan fitur SEO sesuai kebutuhan website Anda agar tetap ringan, ditambah ekspor/impor JSON konfigurasi.')

@section('seo_content')
<div class="space-y-6">
    {{-- Quick Endpoint Status Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
        @php
            $endpoints = [
                ['label' => 'Sitemap Index', 'path' => '/sitemap_index.xml', 'route' => 'seo.sitemap-index', 'on' => !empty($modules) && collect($modules)->firstWhere('key', 'seo_mod_sitemap')['enabled']],
                ['label' => 'Sitemap XML', 'path' => '/sitemap.xml', 'route' => 'sitemap', 'on' => !empty($modules) && collect($modules)->firstWhere('key', 'seo_mod_sitemap')['enabled']],
                ['label' => 'Robots.txt', 'path' => '/robots.txt', 'route' => 'seo.robots-txt', 'on' => !empty($modules) && collect($modules)->firstWhere('key', 'seo_mod_robots')['enabled']],
                ['label' => 'llms.txt (AI)', 'path' => '/llms.txt', 'route' => 'seo.llms-txt', 'on' => !empty($modules) && collect($modules)->firstWhere('key', 'seo_mod_llms')['enabled']],
                ['label' => 'RSS Feed', 'path' => '/feed.xml', 'route' => 'seo.feed', 'on' => !empty($modules) && collect($modules)->firstWhere('key', 'seo_mod_rss')['enabled']],
            ];
        @endphp
        @foreach($endpoints as $ep)
            <a href="{{ route($ep['route']) }}" target="_blank" rel="noopener"
               class="arc-bento-card p-3.5 bg-white dark:bg-[#121620] flex flex-col justify-between gap-2 hover:border-teal-500/60 transition-colors">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-slate-900 dark:text-white">{{ $ep['label'] }}</span>
                    <span class="arc-badge {{ $ep['on'] ? 'arc-badge-ok' : '' }} !text-[10px]">
                        {{ $ep['on'] ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
                <code class="text-[11px] font-mono-clean text-slate-500 dark:text-slate-400 truncate">{{ $ep['path'] }}</code>
            </a>
        @endforeach
    </div>

    {{-- Modular Feature Toggles Form --}}
    <form method="POST" action="{{ route('admin.seo.modules') }}" class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-5">
        @csrf
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-4">
            <div>
                <h2 class="text-base font-medium text-slate-900 dark:text-white">Modul SEO Rank Math-Style</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5">Matikan modul yang tidak digunakan untuk menyembunyikan endpoint publik terkait.</p>
            </div>
            <button type="submit" class="arc-btn-primary !py-2 !px-4 !text-xs shrink-0">Simpan Status Modul</button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @foreach($modules as $mod)
                <div class="p-4 rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/40 flex flex-col justify-between gap-3">
                    <div class="space-y-1.5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                                <h3 class="text-xs font-medium text-slate-900 dark:text-white">{{ $mod['label'] }}</h3>
                                <span class="arc-badge {{ $mod['badge'] === 'PRO' ? 'arc-badge-accent' : '' }} !text-[10px] !py-0">{{ $mod['badge'] }}</span>
                            </div>
                            <label class="inline-flex items-center cursor-pointer shrink-0">
                                <input type="checkbox"
                                       name="{{ $mod['key'] }}"
                                       value="1"
                                       {{ $mod['enabled'] ? 'checked' : '' }}
                                       class="h-4 w-4 rounded border-slate-300 dark:border-slate-700 text-teal-700 focus:ring-teal-600">
                            </label>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 leading-relaxed font-normal">
                            {{ $mod['description'] }}
                        </p>
                    </div>
                    @if(!empty($mod['route']))
                        <div class="pt-2 border-t border-slate-200/60 dark:border-slate-800/80 flex justify-end">
                            <a href="{{ route($mod['route']) }}" class="text-[11px] font-medium text-teal-700 dark:text-teal-400 hover:underline">
                                Konfigurasi &rarr;
                            </a>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </form>

    {{-- Export & Import SEO Settings JSON --}}
    <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-4">
            <div>
                <h2 class="text-base font-medium text-slate-900 dark:text-white">Ekspor &amp; Impor Konfigurasi SEO (JSON)</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5">Salin pengaturan meta, skema, sitemap, robots.txt, dan llms.txt antar-lingkungan staging dan produksi.</p>
            </div>
            <a href="{{ route('admin.seo.export') }}" class="arc-btn-secondary !py-1.5 !px-3.5 !text-xs shrink-0">Unduh JSON Pengaturan</a>
        </div>

        <form method="POST" action="{{ route('admin.seo.import') }}" class="space-y-3">
            @csrf
            <div>
                <label for="import_json" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Tempel JSON Pengaturan SEO</label>
                <textarea id="import_json"
                          name="import_json"
                          rows="4"
                          required
                          placeholder='{"schema":"multibasa-seo-settings-v1","settings":{...}}'
                          class="arc-input font-mono-clean !text-xs"></textarea>
            </div>
            <button type="submit" class="arc-btn-secondary !py-2 !px-4 !text-xs">Impor Konfigurasi SEO</button>
        </form>
    </div>
</div>
@endsection

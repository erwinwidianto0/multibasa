@extends('admin.seo._layout', [
    'seoPageTitle' => 'Schema JSON-LD & Local SEO PRO: MultiBasa Admin',
    'seoBreadcrumb' => 'SEO / Schema JSON-LD',
])

@section('seo_heading', 'Schema JSON-LD, Local KML & Multiple Schemas (PRO)')
@section('seo_subheading', 'Kelola Knowledge Graph merek, WebSite SearchBox, SoftwareApplication AggregateOffer, Local SEO (/locations.kml), dan Schema kustom per halaman.')

@section('seo_content')
@php
    $st = old('seo_schema_type', $settings['seo_schema_type'] ?? 'Organization');
    $searchboxOn = !array_key_exists('seo_schema_searchbox', $settings) || $settings['seo_schema_searchbox'] === '1';
    $softwareOn = !array_key_exists('seo_schema_software_app', $settings) || $settings['seo_schema_software_app'] === '1';
    $showLocalInitially = $st === 'LocalBusiness' || $localKmlEnabled;
@endphp
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    <div class="lg:col-span-2 space-y-6">
        <form method="POST" action="{{ route('admin.seo.schema.update') }}" class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-5">
            @csrf
            <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                <h2 class="text-sm font-medium text-slate-900 dark:text-white">Identitas Knowledge Graph Google</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Membantu Google mengenali entitas resmi brand, logo, situs web, dan profil sosial Anda.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="seo_schema_type" class="text-xs font-medium text-slate-700 dark:text-slate-300">Tipe Entitas Utama</label>
                    <select id="seo_schema_type" name="seo_schema_type" class="arc-input">
                        <option value="Organization" {{ $st === 'Organization' ? 'selected' : '' }}>Organization (Perusahaan / Produk Software · Direkomendasikan)</option>
                        <option value="LocalBusiness" {{ $st === 'LocalBusiness' ? 'selected' : '' }}>LocalBusiness (Bisnis dengan Alamat Fisik &amp; Peta)</option>
                        <option value="Person" {{ $st === 'Person' ? 'selected' : '' }}>Person (Personal Brand)</option>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label for="seo_schema_name" class="text-xs font-medium text-slate-700 dark:text-slate-300">Nama Brand / Organisasi</label>
                    <input type="text" id="seo_schema_name" name="seo_schema_name"
                           value="{{ old('seo_schema_name', $settings['seo_schema_name'] ?? 'MultiBasa') }}"
                           class="arc-input">
                </div>
            </div>

            <div class="space-y-1.5">
                <label for="seo_schema_description" class="text-xs font-medium text-slate-700 dark:text-slate-300">Deskripsi Singkat Entitas</label>
                <textarea id="seo_schema_description" name="seo_schema_description" rows="2"
                          class="arc-input !text-xs">{{ old('seo_schema_description', $settings['seo_schema_description'] ?? \App\Services\Seo\SeoSettingsService::DEFAULT_SITE_DESCRIPTION) }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="seo_schema_logo" class="text-xs font-medium text-slate-700 dark:text-slate-300">URL Logo Schema</label>
                    <input type="text" id="seo_schema_logo" name="seo_schema_logo"
                           value="{{ old('seo_schema_logo', $settings['seo_schema_logo'] ?? asset('images/multibasa-logo.png')) }}"
                           class="arc-input font-mono-clean !text-xs">
                </div>
                <div class="space-y-1.5">
                    <label for="seo_schema_email" class="text-xs font-medium text-slate-700 dark:text-slate-300">Email Resmi Organisasi</label>
                    <input type="email" id="seo_schema_email" name="seo_schema_email"
                           value="{{ old('seo_schema_email', $settings['seo_schema_email'] ?? 'info@multibasa.com') }}"
                           placeholder="info@multibasa.com"
                           class="arc-input font-mono-clean !text-xs">
                </div>
            </div>

            <div class="space-y-1.5">
                <label for="seo_schema_same_as" class="text-xs font-medium text-slate-700 dark:text-slate-300">Profil Resmi (<code class="font-mono-clean">sameAs</code> — 1 URL per baris)</label>
                <textarea id="seo_schema_same_as" name="seo_schema_same_as" rows="2" placeholder="https://github.com/erwinwidianto0/multibasa&#10;https://wordpress.org/plugins/multibasa/" class="arc-input font-mono-clean !text-xs">{{ old('seo_schema_same_as', $settings['seo_schema_same_as'] ?? '') }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <label class="flex items-start justify-between gap-2 p-3 rounded-xl border border-slate-200/80 dark:border-slate-800 text-xs cursor-pointer">
                    <span>
                        <span class="font-medium text-slate-900 dark:text-white block">WebSite SearchBox</span>
                        <span class="text-[10px] text-slate-400">Kolom cari Sitelinks Google</span>
                    </span>
                    <input type="checkbox" name="seo_schema_searchbox" value="1" {{ $searchboxOn ? 'checked' : '' }} class="arc-seo-toggle">
                </label>
                <label class="flex items-start justify-between gap-2 p-3 rounded-xl border border-slate-200/80 dark:border-slate-800 text-xs cursor-pointer">
                    <span>
                        <span class="font-medium text-slate-900 dark:text-white block">SoftwareApplication</span>
                        <span class="text-[10px] text-slate-400">Harga paket &amp; versi plugin</span>
                    </span>
                    <input type="checkbox" name="seo_schema_software_app" value="1" {{ $softwareOn ? 'checked' : '' }} class="arc-seo-toggle">
                </label>
                <label class="flex items-start justify-between gap-2 p-3 rounded-xl border border-slate-200/80 dark:border-slate-800 text-xs cursor-pointer">
                    <span>
                        <span class="font-medium text-slate-900 dark:text-white block">Local KML</span>
                        <span class="text-[10px] text-slate-400">Aktifkan /locations.kml</span>
                    </span>
                    <input type="checkbox" id="seo_mod_local_kml" name="seo_mod_local_kml" value="1" {{ $localKmlEnabled ? 'checked' : '' }} class="arc-seo-toggle">
                </label>
            </div>

            {{-- Local SEO Coordinates & Address (auto-shown when LocalBusiness or Local KML is active) --}}
            <div id="localBusinessPanel" class="{{ $showLocalInitially ? '' : 'hidden' }} p-4 rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/30 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-900 dark:text-white">Detail Alamat LocalBusiness &amp; Peta KML (PRO)</span>
                    @if($localKmlEnabled)
                        <a href="{{ route('seo.locations-kml') }}" target="_blank" rel="noopener" class="text-[11px] text-teal-700 dark:text-teal-400 hover:underline font-mono-clean">/locations.kml &rarr;</a>
                    @endif
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <input type="text" name="seo_local_phone" value="{{ old('seo_local_phone', $settings['seo_local_phone'] ?? '') }}" placeholder="Telepon (+62...)" class="arc-input !text-xs">
                    <input type="text" name="seo_local_street" value="{{ old('seo_local_street', $settings['seo_local_street'] ?? '') }}" placeholder="Alamat Jalan" class="arc-input !text-xs sm:col-span-2">
                    <input type="text" name="seo_local_city" value="{{ old('seo_local_city', $settings['seo_local_city'] ?? '') }}" placeholder="Kota" class="arc-input !text-xs">
                    <input type="text" name="seo_local_postal" value="{{ old('seo_local_postal', $settings['seo_local_postal'] ?? '') }}" placeholder="Kode Pos" class="arc-input !text-xs">
                    <input type="text" name="seo_local_country" value="{{ old('seo_local_country', $settings['seo_local_country'] ?? 'ID') }}" placeholder="Negara (ID)" class="arc-input !text-xs">
                    <input type="text" name="seo_local_lat" value="{{ old('seo_local_lat', $settings['seo_local_lat'] ?? '') }}" placeholder="Latitude (-6.200)" class="arc-input !text-xs font-mono-clean">
                    <input type="text" name="seo_local_lng" value="{{ old('seo_local_lng', $settings['seo_local_lng'] ?? '') }}" placeholder="Longitude (106.816)" class="arc-input !text-xs font-mono-clean">
                    <input type="text" name="seo_local_hours" value="{{ old('seo_local_hours', $settings['seo_local_hours'] ?? '') }}" placeholder="Mo-Fr 09:00-17:00" class="arc-input !text-xs font-mono-clean">
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs">Simpan Knowledge Graph &amp; Schema</button>
            </div>
        </form>

        {{-- Human-Friendly Custom Schema Manager (no raw double-escaped JSON!) --}}
        <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-5">
            <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-medium text-slate-900 dark:text-white">Multiple Custom Schema Templates</h2>
                    <span class="arc-badge arc-badge-accent !text-[10px]">PRO</span>
                </div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Tambahkan blok JSON-LD kustom tambahan (mis. FAQPage, Product, Event) atau impor otomatis dari URL publik.</p>
            </div>

            @if(!empty($templates))
                <div class="space-y-2.5">
                    @foreach($templates as $idx => $tpl)
                        @php $isEnabled = !empty($tpl['enabled']); @endphp
                        <div class="p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3 {{ $isEnabled ? '' : 'opacity-60' }}">
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-medium text-slate-900 dark:text-white">{{ $tpl['name'] ?? 'Schema #'.($idx + 1) }}</span>
                                    <span class="arc-badge !text-[10px]">Halaman: {{ $tpl['target'] ?? 'all' }}</span>
                                    <span class="arc-badge {{ $isEnabled ? 'arc-badge-ok' : '' }} !text-[10px]">{{ $isEnabled ? 'Aktif' : 'Nonaktif' }}</span>
                                </div>
                                <div class="text-[11px] font-mono-clean text-slate-400 truncate max-w-md">{{ \Illuminate\Support\Str::limit((string) ($tpl['json_ld'] ?? ''), 90) }}</div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <form method="POST" action="{{ route('admin.seo.schema.template.toggle', $idx) }}">
                                    @csrf
                                    <button type="submit" class="text-xs text-slate-600 dark:text-slate-300 hover:underline">{{ $isEnabled ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.seo.schema.template.delete', $idx) }}" onsubmit="return confirm('Hapus template schema ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-rose-600 dark:text-rose-400 hover:underline">Hapus</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-xs text-slate-400">Belum ada template schema kustom tambahan. Schema inti (Organization, WebSite SearchBox, SoftwareApplication, dan TechArticle/HowTo/FAQPage per Panduan) sudah aktif otomatis.</p>
            @endif

            <details class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/30 p-4">
                <summary class="cursor-pointer text-xs font-medium text-slate-900 dark:text-white">+ Tambah Blok JSON-LD Kustom Baru</summary>
                <form method="POST" action="{{ route('admin.seo.schema.template.store') }}" class="mt-3 pt-3 border-t border-slate-200/70 dark:border-slate-800 space-y-3">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input type="text" name="template_name" required placeholder="Nama Schema (mis. FAQ Halaman Harga)" class="arc-input !text-xs">
                        <select name="template_target" class="arc-input !text-xs">
                            <option value="all">Semua Halaman Storefront</option>
                            <option value="home">Beranda (/)</option>
                            <option value="pricing">Harga (/harga)</option>
                            <option value="features">Fitur (/fitur)</option>
                            <option value="docs">Panduan (/panduan)</option>
                            <option value="about">Tentang (/tentang)</option>
                            <option value="contact">Kontak (/kontak)</option>
                        </select>
                    </div>
                    <textarea name="template_json_ld" rows="4" required spellcheck="false"
                              placeholder='{"&#64;context": "https://schema.org", "&#64;type": "FAQPage", "mainEntity": []}'
                              class="w-full text-xs font-mono-clean px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-900 text-slate-100"></textarea>
                    <button type="submit" class="arc-btn-primary !py-2 !px-4 !text-xs">Tambahkan Schema</button>
                </form>
            </details>

            <form method="POST" action="{{ route('admin.seo.schema.import') }}" class="pt-3 border-t border-slate-100 dark:border-slate-800 space-y-2.5">
                @csrf
                <h3 class="text-xs font-medium text-slate-900 dark:text-white">Impor Schema JSON-LD dari URL Publik (Anti-SSRF)</h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <input type="url" name="import_url" required placeholder="https://example.com/produk" class="arc-input !text-xs font-mono-clean sm:col-span-2">
                    <select name="import_target" class="arc-input !text-xs">
                        <option value="all">Semua Halaman</option>
                        <option value="home">Beranda</option>
                        <option value="pricing">Harga</option>
                        <option value="features">Fitur</option>
                        <option value="docs">Panduan</option>
                    </select>
                </div>
                <button type="submit" class="arc-btn-secondary !py-2 !px-4 !text-xs">Ambil &amp; Impor JSON-LD</button>
            </form>
        </div>
    </div>

    <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3 lg:sticky lg:top-20">
        <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-slate-800">
            <h3 class="text-xs font-medium text-slate-900 dark:text-white">Pratinjau JSON-LD Beranda</h3>
            <span class="arc-badge arc-badge-ok !text-[10px]">Valid JSON</span>
        </div>
        <pre class="p-3 rounded-xl bg-slate-900 text-slate-100 font-mono-clean text-[11px] overflow-x-auto max-h-[460px] leading-relaxed">{{ $previewJsonLd }}</pre>
        <a href="https://search.google.com/test/rich-results" target="_blank" rel="noopener" class="inline-block text-[11px] text-teal-700 dark:text-teal-400 hover:underline">
            Uji di Google Rich Results Test &rarr;
        </a>
    </div>
</div>

<script>
(function() {
    var typeSel = document.getElementById('seo_schema_type');
    var kmlChk = document.getElementById('seo_mod_local_kml');
    var panel = document.getElementById('localBusinessPanel');
    function syncLocal() {
        if (!panel) return;
        var show = (typeSel && typeSel.value === 'LocalBusiness') || (kmlChk && kmlChk.checked);
        panel.classList.toggle('hidden', !show);
    }
    if (typeSel) typeSel.addEventListener('change', syncLocal);
    if (kmlChk) kmlChk.addEventListener('change', syncLocal);
})();
</script>
@endsection

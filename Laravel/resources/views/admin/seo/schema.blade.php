@extends('admin.seo._layout', [
    'seoPageTitle' => 'Schema JSON-LD & Local SEO PRO: MultiBasa Admin',
    'seoBreadcrumb' => 'SEO / Schema JSON-LD',
])

@section('seo_heading', 'Schema JSON-LD, Local KML & Impor Schema (PRO)')
@section('seo_subheading', 'Kelola Knowledge Graph merek, WebSite Sitelinks SearchBox, SoftwareApplication, Local SEO (/locations.kml), serta multiple custom schemas.')

@section('seo_content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    <div class="lg:col-span-2 space-y-6">
        <form method="POST" action="{{ route('admin.seo.schema.update') }}" class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-5">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="seo_schema_type" class="text-xs font-medium text-slate-700 dark:text-slate-300">Tipe Entitas Utama</label>
                    @php $st = old('seo_schema_type', $settings['seo_schema_type'] ?? 'Organization'); @endphp
                    <select id="seo_schema_type" name="seo_schema_type" class="arc-input">
                        <option value="Organization" {{ $st === 'Organization' ? 'selected' : '' }}>Organization (Perusahaan / Brand)</option>
                        <option value="LocalBusiness" {{ $st === 'LocalBusiness' ? 'selected' : '' }}>LocalBusiness (+ Alamat &amp; Geo)</option>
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

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="seo_schema_logo" class="text-xs font-medium text-slate-700 dark:text-slate-300">URL Logo Schema</label>
                    <input type="text" id="seo_schema_logo" name="seo_schema_logo"
                           value="{{ old('seo_schema_logo', $settings['seo_schema_logo'] ?? asset('images/multibasa-logo.png')) }}"
                           class="arc-input font-mono-clean">
                </div>
                <div class="space-y-1.5">
                    <label for="seo_schema_email" class="text-xs font-medium text-slate-700 dark:text-slate-300">Email Resmi Organisasi</label>
                    <input type="email" id="seo_schema_email" name="seo_schema_email"
                           value="{{ old('seo_schema_email', $settings['seo_schema_email'] ?? '') }}"
                           placeholder="support@multibasa.com"
                           class="arc-input font-mono-clean">
                </div>
            </div>

            <div class="space-y-1.5">
                <label for="seo_schema_same_as" class="text-xs font-medium text-slate-700 dark:text-slate-300">Profil Resmi (`sameAs` — 1 URL per baris)</label>
                <textarea id="seo_schema_same_as" name="seo_schema_same_as" rows="2" placeholder="https://github.com/erwinwidianto0/multibasa" class="arc-input font-mono-clean !text-xs">{{ old('seo_schema_same_as', $settings['seo_schema_same_as'] ?? '') }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                @php
                    $searchboxOn = !array_key_exists('seo_schema_searchbox', $settings) || $settings['seo_schema_searchbox'] === '1';
                    $softwareOn = !array_key_exists('seo_schema_software_app', $settings) || $settings['seo_schema_software_app'] === '1';
                @endphp
                <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200/80 dark:border-slate-800 text-xs cursor-pointer">
                    <input type="checkbox" name="seo_schema_searchbox" value="1" {{ $searchboxOn ? 'checked' : '' }} class="rounded text-teal-700">
                    <span class="text-slate-800 dark:text-slate-200 font-medium">WebSite SearchBox</span>
                </label>
                <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200/80 dark:border-slate-800 text-xs cursor-pointer">
                    <input type="checkbox" name="seo_schema_software_app" value="1" {{ $softwareOn ? 'checked' : '' }} class="rounded text-teal-700">
                    <span class="text-slate-800 dark:text-slate-200 font-medium">SoftwareApplication</span>
                </label>
                <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200/80 dark:border-slate-800 text-xs cursor-pointer">
                    <input type="checkbox" name="seo_mod_local_kml" value="1" {{ $localKmlEnabled ? 'checked' : '' }} class="rounded text-teal-700">
                    <span class="text-slate-800 dark:text-slate-200 font-medium">Local KML (/locations.kml)</span>
                </label>
            </div>

            {{-- Local SEO Coordinates & Address --}}
            <div class="p-4 rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/30 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-900 dark:text-white">Detail LocalBusiness &amp; Peta KML (PRO)</span>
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

            {{-- Multiple Schema Templates JSON (PRO) --}}
            <div class="space-y-1.5">
                <label for="custom_templates_json" class="text-xs font-medium text-slate-700 dark:text-slate-300">Multiple Custom Schema Templates JSON (PRO)</label>
                <textarea id="custom_templates_json" name="custom_templates_json" rows="4" spellcheck="false"
                          placeholder='[{"name":"FAQ Produk","target":"pricing","enabled":true,"json_ld":"{\"&#64;context\":\"https://schema.org\",\"&#64;type\":\"FAQPage\"}"}]'
                          class="arc-input font-mono-clean !text-xs">{{ old('custom_templates_json', $settings['seo_schema_custom_templates_json'] ?? '[]') }}</textarea>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs">Simpan Schema JSON-LD</button>
            </div>
        </form>

        {{-- Import Schema From URL (PRO) --}}
        <form method="POST" action="{{ route('admin.seo.schema.import') }}" class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-3">
            @csrf
            <h2 class="text-sm font-medium text-slate-900 dark:text-white">Impor Schema JSON-LD dari URL (PRO)</h2>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">Ekstrak blok <code class="font-mono-clean">application/ld+json</code> dari URL publik (dilengkapi validasi anti-SSRF).</p>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <input type="url" name="import_url" required placeholder="https://example.com/produk" class="arc-input !text-xs font-mono-clean sm:col-span-2">
                <select name="import_target" class="arc-input !text-xs">
                    <option value="all">Semua Halaman</option>
                    <option value="home">Beranda</option>
                    <option value="pricing">Harga</option>
                    <option value="features">Fitur</option>
                    <option value="docs">Panduan</option>
                </select>
            </div>
            <button type="submit" class="arc-btn-secondary !py-2 !px-4 !text-xs">Ambil &amp; Tambahkan Schema</button>
        </form>
    </div>

    <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3">
        <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-slate-800">
            <h3 class="text-xs font-medium text-slate-900 dark:text-white">Pratinjau JSON-LD Beranda</h3>
            <span class="arc-badge arc-badge-ok !text-[10px]">Valid JSON</span>
        </div>
        <pre class="p-3 rounded-xl bg-slate-900 text-slate-100 font-mono-clean text-[11px] overflow-x-auto max-h-[420px] leading-relaxed">{{ $previewJsonLd }}</pre>
    </div>
</div>
@endsection

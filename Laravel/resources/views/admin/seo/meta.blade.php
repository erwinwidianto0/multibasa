@extends('admin.seo._layout', [
    'seoPageTitle' => 'Meta Tag & Judul SEO: MultiBasa Admin',
    'seoBreadcrumb' => 'SEO / Meta Tag & Judul',
])

@section('seo_heading', 'Meta Tag & Judul (Titles & Meta)')
@section('seo_subheading', 'Atur judul fallback, deskripsi, pemisah judul, direktif robot lanjutan, override tiap halaman Storefront, Breadcrumbs, dan X-Robots-Tag.')

@section('seo_content')
<form method="POST" action="{{ route('admin.seo.meta.update') }}" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    @csrf

    <div class="lg:col-span-2 space-y-6">
        {{-- Global Titles & Meta --}}
        <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
            <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                <h2 class="text-sm font-medium text-slate-900 dark:text-white">Pengaturan Meta Global &amp; Robots</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 font-normal">Berlaku otomatis untuk seluruh halaman Storefront yang tidak memiliki override khusus.</p>
            </div>

            <div class="space-y-1.5">
                <div class="flex items-center justify-between">
                    <label for="meta_title" class="text-xs font-medium text-slate-700 dark:text-slate-300">Judul Meta Default</label>
                    <span class="text-[11px] text-slate-400 font-mono-clean" id="titleCount">0 / 60</span>
                </div>
                <input type="text" id="meta_title" name="meta_title"
                       value="{{ old('meta_title', $settings['meta_title'] ?? 'MultiBasa: Plugin Terjemahan AI WordPress BYOK') }}"
                       class="arc-input" maxlength="255">
            </div>

            <div class="space-y-1.5">
                <div class="flex items-center justify-between">
                    <label for="meta_description" class="text-xs font-medium text-slate-700 dark:text-slate-300">Deskripsi Meta Default</label>
                    <span class="text-[11px] text-slate-400 font-mono-clean" id="descCount">0 / 160</span>
                </div>
                <textarea id="meta_description" name="meta_description" rows="3" class="arc-input">{{ old('meta_description', $settings['meta_description'] ?? 'MultiBasa adalah plugin WordPress Bring-Your-Own-Key (BYOK) untuk menerjemahkan konten, WooCommerce HPOS, Elementor, dan Gettext tanpa biaya sewa per kata.') }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="meta_keywords" class="text-xs font-medium text-slate-700 dark:text-slate-300">Meta Keywords</label>
                    <input type="text" id="meta_keywords" name="meta_keywords"
                           value="{{ old('meta_keywords', $settings['meta_keywords'] ?? 'wordpress plugin, translate wordpress, ai translation, byok, woocommerce multilingual') }}"
                           class="arc-input">
                </div>
                <div class="space-y-1.5">
                    <label for="canonical_base_url" class="text-xs font-medium text-slate-700 dark:text-slate-300">Canonical Base URL</label>
                    <input type="url" id="canonical_base_url" name="canonical_base_url"
                           value="{{ old('canonical_base_url', $settings['canonical_base_url'] ?? config('app.url')) }}"
                           class="arc-input font-mono-clean">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="space-y-1.5">
                    <label for="seo_title_separator" class="text-xs font-medium text-slate-700 dark:text-slate-300">Pemisah Judul</label>
                    @php $sep = old('seo_title_separator', $settings['seo_title_separator'] ?? ':'); @endphp
                    <select id="seo_title_separator" name="seo_title_separator" class="arc-input">
                        @foreach([':', '|', '—', '-', '·'] as $optSep)
                            <option value="{{ $optSep }}" {{ $sep === $optSep ? 'selected' : '' }}>{{ $optSep }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1.5 sm:col-span-2">
                    <label for="seo_guide_title_template" class="text-xs font-medium text-slate-700 dark:text-slate-300">Format Judul Panduan</label>
                    <input type="text" id="seo_guide_title_template" name="seo_guide_title_template"
                           value="{{ old('seo_guide_title_template', $settings['seo_guide_title_template'] ?? '%title% %sep% Panduan MultiBasa') }}"
                           class="arc-input font-mono-clean">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="robots_indexing" class="text-xs font-medium text-slate-700 dark:text-slate-300">Robots Meta Dasar</label>
                    @php $currRobots = old('robots_indexing', $settings['robots_indexing'] ?? 'index, follow'); @endphp
                    <select id="robots_indexing" name="robots_indexing" class="arc-input">
                        <option value="index, follow" {{ $currRobots === 'index, follow' ? 'selected' : '' }}>index, follow (Publik)</option>
                        <option value="noindex, follow" {{ $currRobots === 'noindex, follow' ? 'selected' : '' }}>noindex, follow</option>
                        <option value="noindex, nofollow" {{ $currRobots === 'noindex, nofollow' ? 'selected' : '' }}>noindex, nofollow (Staging)</option>
                        <option value="index, nofollow" {{ $currRobots === 'index, nofollow' ? 'selected' : '' }}>index, nofollow</option>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label for="seo_robots_advanced" class="text-xs font-medium text-slate-700 dark:text-slate-300">Direktif Lanjutan Google</label>
                    <input type="text" id="seo_robots_advanced" name="seo_robots_advanced"
                           value="{{ old('seo_robots_advanced', $settings['seo_robots_advanced'] ?? 'max-snippet:-1, max-image-preview:large, max-video-preview:-1') }}"
                           placeholder="max-snippet:-1, max-image-preview:large"
                           class="arc-input font-mono-clean">
                </div>
            </div>
        </div>

        {{-- Breadcrumbs & Private Route X-Robots-Tag --}}
        <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
            <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                <h2 class="text-sm font-medium text-slate-900 dark:text-white">Breadcrumbs &amp; Proteksi Indeks Privat</h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <label class="flex items-start gap-2.5 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 cursor-pointer">
                    <input type="checkbox" name="seo_mod_breadcrumbs" value="1" {{ $breadcrumbsEnabled ? 'checked' : '' }} class="mt-0.5 rounded text-teal-700">
                    <span class="text-xs">
                        <span class="font-medium text-slate-900 dark:text-white block">Aktifkan Konfigurasi Breadcrumbs</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">Standarkan pemisah dan label beranda breadcrumb halaman Panduan.</span>
                    </span>
                </label>

                <label class="flex items-start gap-2.5 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 cursor-pointer">
                    <input type="checkbox" name="seo_mod_x_robots_private" value="1" {{ $xRobotsPrivateEnabled ? 'checked' : '' }} class="mt-0.5 rounded text-teal-700">
                    <span class="text-xs">
                        <span class="font-medium text-slate-900 dark:text-white block">Proteksi X-Robots-Tag: noindex, nofollow</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">Kirim HTTP header noindex otomatis pada /login, /checkout, /dashboard, /admin, &amp; pratinjau draf.</span>
                    </span>
                </label>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="seo_breadcrumb_home_label" class="text-xs font-medium text-slate-700 dark:text-slate-300">Label Beranda Breadcrumb</label>
                    <input type="text" id="seo_breadcrumb_home_label" name="seo_breadcrumb_home_label"
                           value="{{ old('seo_breadcrumb_home_label', $settings['seo_breadcrumb_home_label'] ?? 'Beranda') }}"
                           class="arc-input">
                </div>
                <div class="space-y-1.5">
                    <label for="seo_breadcrumb_separator" class="text-xs font-medium text-slate-700 dark:text-slate-300">Pemisah Breadcrumb</label>
                    <input type="text" id="seo_breadcrumb_separator" name="seo_breadcrumb_separator"
                           value="{{ old('seo_breadcrumb_separator', $settings['seo_breadcrumb_separator'] ?? '›') }}"
                           class="arc-input font-mono-clean">
                </div>
            </div>
        </div>

        {{-- Per-Page Storefront Overrides --}}
        <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
            <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                <h2 class="text-sm font-medium text-slate-900 dark:text-white">Override Meta per Halaman Storefront</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 font-normal">Kosongkan kolom tertentu untuk menggunakan bawaan halaman tersebut.</p>
            </div>

            <div class="space-y-3">
                @foreach($pages as $pageKey => $pageInfo)
                    @php $ov = $pageOverrides[$pageKey] ?? []; @endphp
                    <details class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/30 p-3.5" @if($loop->first) open @endif>
                        <summary class="cursor-pointer flex items-center justify-between gap-2 text-xs font-medium text-slate-900 dark:text-white">
                            <span>{{ $pageInfo['label'] }} <code class="ml-1 text-[11px] font-mono-clean text-slate-500 dark:text-slate-400">{{ $pageInfo['path'] }}</code></span>
                            @if(!empty($ov['title']) || !empty($ov['description']) || !empty($ov['robots']))
                                <span class="arc-badge arc-badge-ok !text-[10px]">Override Aktif</span>
                            @endif
                        </summary>
                        <div class="mt-3 pt-3 border-t border-slate-200/70 dark:border-slate-800 grid grid-cols-1 gap-3">
                            <div>
                                <label class="block text-[11px] font-medium text-slate-700 dark:text-slate-300 mb-1">Meta Title ({{ $pageInfo['path'] }})</label>
                                <input type="text" name="overrides[{{ $pageKey }}][title]"
                                       value="{{ old('overrides.'.$pageKey.'.title', $ov['title'] ?? '') }}"
                                       placeholder="{{ $pageInfo['default_title'] }}"
                                       class="arc-input !text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-700 dark:text-slate-300 mb-1">Meta Description</label>
                                <textarea name="overrides[{{ $pageKey }}][description]" rows="2" placeholder="{{ $pageInfo['default_desc'] }}" class="arc-input !text-xs">{{ old('overrides.'.$pageKey.'.description', $ov['description'] ?? '') }}</textarea>
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-700 dark:text-slate-300 mb-1">Robots Override (opsional)</label>
                                @php $pageRobots = old('overrides.'.$pageKey.'.robots', $ov['robots'] ?? ''); @endphp
                                <select name="overrides[{{ $pageKey }}][robots]" class="arc-input !text-xs">
                                    <option value="">Ikuti Pengaturan Global</option>
                                    <option value="index, follow" {{ $pageRobots === 'index, follow' ? 'selected' : '' }}>index, follow</option>
                                    <option value="noindex, follow" {{ $pageRobots === 'noindex, follow' ? 'selected' : '' }}>noindex, follow</option>
                                    <option value="noindex, nofollow" {{ $pageRobots === 'noindex, nofollow' ? 'selected' : '' }}>noindex, nofollow</option>
                                </select>
                            </div>
                        </div>
                    </details>
                @endforeach
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs">Simpan Meta Tag &amp; Override</button>
        </div>
    </div>

    {{-- Live SERP Preview --}}
    <div class="space-y-6">
        <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-4">
            <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-slate-800">
                <h3 class="text-xs font-medium text-slate-900 dark:text-white">Pratinjau Google SERP</h3>
                <span class="arc-badge !text-[10px]">Live</span>
            </div>
            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200/80 dark:border-slate-800 space-y-1.5">
                <div class="text-[11px] text-slate-500 dark:text-slate-400 font-mono-clean truncate" id="previewUrl">{{ $canonicalBase }}</div>
                <div class="text-sm font-medium text-teal-800 dark:text-teal-400 leading-snug line-clamp-1" id="previewTitle">
                    {{ $settings['meta_title'] ?? 'MultiBasa: Plugin Terjemahan AI WordPress BYOK' }}
                </div>
                <div class="text-[11px] text-slate-600 dark:text-slate-400 leading-relaxed line-clamp-2" id="previewDesc">
                    {{ $settings['meta_description'] ?? 'MultiBasa adalah plugin WordPress BYOK...' }}
                </div>
            </div>
        </div>
    </div>
</form>

<script>
(function() {
    var titleInput = document.getElementById('meta_title');
    var descInput = document.getElementById('meta_description');
    var canonicalInput = document.getElementById('canonical_base_url');
    var titleCount = document.getElementById('titleCount');
    var descCount = document.getElementById('descCount');
    var previewTitle = document.getElementById('previewTitle');
    var previewDesc = document.getElementById('previewDesc');
    var previewUrl = document.getElementById('previewUrl');

    function sync() {
        if (titleInput && titleCount) {
            titleCount.textContent = titleInput.value.length + ' / 60';
            if (previewTitle) previewTitle.textContent = titleInput.value.trim() || 'MultiBasa';
        }
        if (descInput && descCount) {
            descCount.textContent = descInput.value.length + ' / 160';
            if (previewDesc) previewDesc.textContent = descInput.value.trim() || 'MultiBasa Storefront';
        }
        if (canonicalInput && previewUrl) {
            previewUrl.textContent = canonicalInput.value.trim() || 'https://multibasa.com';
        }
    }
    [titleInput, descInput, canonicalInput].forEach(function(el) { if (el) el.addEventListener('input', sync); });
    sync();
})();
</script>
@endsection

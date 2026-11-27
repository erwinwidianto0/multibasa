@extends('admin.seo._layout', [
    'seoPageTitle' => 'Meta Tag & Judul SEO: MultiBasa Admin',
    'seoBreadcrumb' => 'SEO / Meta Tag & Judul',
])

@section('seo_heading', 'Meta Tag & Judul (Titles & Meta)')
@section('seo_subheading', 'Atur judul default, deskripsi pencarian Google, pola judul Panduan, Breadcrumbs, proteksi X-Robots-Tag, dan override khusus per halaman Storefront.')

@section('seo_content')
<form method="POST" action="{{ route('admin.seo.meta.update') }}" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    @csrf

    <div class="lg:col-span-2 space-y-6">
        {{-- Global Titles & Meta --}}
        <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-5">
            <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                <h2 class="text-sm font-medium text-slate-900 dark:text-white">Pengaturan Meta Global &amp; Robots</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 font-normal">Dipakai otomatis sebagai standar seluruh halaman Storefront yang tidak memiliki override khusus.</p>
            </div>

            <div class="space-y-1.5">
                <div class="flex items-center justify-between">
                    <label for="meta_title" class="text-xs font-medium text-slate-700 dark:text-slate-300">Judul Meta Default (disarankan 35–60 karakter)</label>
                    <span class="text-[11px] font-mono-clean tabular-nums" id="titleCount">0 / 60</span>
                </div>
                <input type="text" id="meta_title" name="meta_title"
                       value="{{ old('meta_title', $settings['meta_title'] ?? \App\Services\Seo\SeoSettingsService::DEFAULT_SITE_TITLE) }}"
                       class="arc-input" maxlength="255">
                <div class="h-1.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                    <div id="titleBar" class="h-full bg-teal-600 transition-all duration-150" style="width: 0%;"></div>
                </div>
            </div>

            <div class="space-y-1.5">
                <div class="flex items-center justify-between">
                    <label for="meta_description" class="text-xs font-medium text-slate-700 dark:text-slate-300">Deskripsi Meta Default (disarankan 115–158 karakter)</label>
                    <span class="text-[11px] font-mono-clean tabular-nums" id="descCount">0 / 160</span>
                </div>
                <textarea id="meta_description" name="meta_description" rows="3" class="arc-input">{{ old('meta_description', $settings['meta_description'] ?? \App\Services\Seo\SeoSettingsService::DEFAULT_SITE_DESCRIPTION) }}</textarea>
                <div class="h-1.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                    <div id="descBar" class="h-full bg-teal-600 transition-all duration-150" style="width: 0%;"></div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="canonical_base_url" class="text-xs font-medium text-slate-700 dark:text-slate-300">Canonical Base URL (Domain Utama)</label>
                    <input type="url" id="canonical_base_url" name="canonical_base_url"
                           value="{{ old('canonical_base_url', $settings['canonical_base_url'] ?? config('app.url')) }}"
                           placeholder="https://multibasa.com"
                           class="arc-input font-mono-clean">
                    <p class="text-[11px] text-slate-400">Di produksi gunakan domain HTTPS resmi (mis. <code class="font-mono-clean">https://multibasa.com</code>) tanpa garis miring akhir.</p>
                </div>
                <div class="space-y-1.5">
                    <label for="meta_keywords" class="text-xs font-medium text-slate-700 dark:text-slate-300">Meta Keywords (Opsional)</label>
                    <input type="text" id="meta_keywords" name="meta_keywords"
                           value="{{ old('meta_keywords', $settings['meta_keywords'] ?? 'wordpress plugin, translate wordpress, ai translation, byok, woocommerce multilingual') }}"
                           class="arc-input">
                    <p class="text-[11px] text-slate-400">Google tidak lagi memakai meta keywords; gunakan Focus Keyword di Editor Panduan untuk optimasi utama.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 border-t border-slate-100 dark:border-slate-800">
                <div class="space-y-1.5">
                    <label for="seo_title_separator" class="text-xs font-medium text-slate-700 dark:text-slate-300">Pemisah Judul (%sep%)</label>
                    @php $sep = old('seo_title_separator', $settings['seo_title_separator'] ?? '—'); @endphp
                    <select id="seo_title_separator" name="seo_title_separator" class="arc-input">
                        @foreach(['—' => '— (Em Dash · Direkomendasikan)', '|' => '| (Pipe)', '-' => '- (Hyphen)', ':' => ': (Colon)', '·' => '· (Middle Dot)'] as $optVal => $optLabel)
                            <option value="{{ $optVal }}" {{ $sep === $optVal ? 'selected' : '' }}>{{ $optLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1.5 sm:col-span-2">
                    <label for="seo_guide_title_template" class="text-xs font-medium text-slate-700 dark:text-slate-300">Pola Judul Artikel Panduan</label>
                    <input type="text" id="seo_guide_title_template" name="seo_guide_title_template"
                           value="{{ old('seo_guide_title_template', $settings['seo_guide_title_template'] ?? '%title% %sep% Panduan MultiBasa') }}"
                           class="arc-input font-mono-clean">
                    <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                        <span class="text-[11px] text-slate-400">Klik sisipkan:</span>
                        @foreach(['%title%', '%sep%', '%sitename%', '%category%'] as $tok)
                            <button type="button" data-insert-token="{{ $tok }}" class="px-1.5 py-0.5 rounded-md text-[10px] font-mono-clean bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-teal-50 dark:hover:bg-teal-950/50 hover:text-teal-700">{{ $tok }}</button>
                        @endforeach
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Contoh hasil: <strong id="guideTitlePreview" class="font-medium text-slate-800 dark:text-slate-200">—</strong></p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100 dark:border-slate-800">
                <div class="space-y-1.5">
                    <label for="robots_indexing" class="text-xs font-medium text-slate-700 dark:text-slate-300">Robots Meta Global</label>
                    @php $currRobots = old('robots_indexing', $settings['robots_indexing'] ?? 'index, follow'); @endphp
                    <select id="robots_indexing" name="robots_indexing" class="arc-input">
                        <option value="index, follow" {{ $currRobots === 'index, follow' ? 'selected' : '' }}>index, follow (Direkomendasikan · Publik)</option>
                        <option value="noindex, follow" {{ $currRobots === 'noindex, follow' ? 'selected' : '' }}>noindex, follow</option>
                        <option value="noindex, nofollow" {{ $currRobots === 'noindex, nofollow' ? 'selected' : '' }}>noindex, nofollow (Mode Staging)</option>
                        <option value="index, nofollow" {{ $currRobots === 'index, nofollow' ? 'selected' : '' }}>index, nofollow</option>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label for="seo_robots_advanced" class="text-xs font-medium text-slate-700 dark:text-slate-300">Direktif Cuplikan Google (Rich Preview)</label>
                    <input type="text" id="seo_robots_advanced" name="seo_robots_advanced"
                           value="{{ old('seo_robots_advanced', $settings['seo_robots_advanced'] ?? \App\Services\Seo\SeoSettingsService::DEFAULT_ROBOTS_ADVANCED) }}"
                           placeholder="max-snippet:-1, max-image-preview:large, max-video-preview:-1"
                           class="arc-input font-mono-clean">
                    <p class="text-[11px] text-slate-400">Mengizinkan Google Discover &amp; hasil pencarian menampilkan thumbnail gambar besar secara penuh.</p>
                </div>
            </div>
        </div>

        {{-- Breadcrumbs & Private Route X-Robots-Tag --}}
        <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
            <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                <h2 class="text-sm font-medium text-slate-900 dark:text-white">Breadcrumbs Navigasi &amp; Proteksi Rute Privat</h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <label class="flex items-start justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 cursor-pointer">
                    <span class="text-xs">
                        <span class="font-medium text-slate-900 dark:text-white block">Aktifkan Breadcrumbs Panduan</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">Tampilkan navigasi jalur + Schema BreadcrumbList pada halaman artikel Panduan.</span>
                    </span>
                    <input type="checkbox" name="seo_mod_breadcrumbs" value="1" {{ $breadcrumbsEnabled ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
                </label>

                <label class="flex items-start justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 cursor-pointer">
                    <span class="text-xs">
                        <span class="font-medium text-slate-900 dark:text-white block">Proteksi X-Robots-Tag Privat</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">Kirim header HTTP <code class="font-mono-clean">noindex, nofollow</code> di /login, /checkout, /dashboard, /admin, &amp; preview draf.</span>
                    </span>
                    <input type="checkbox" name="seo_mod_x_robots_private" value="1" {{ $xRobotsPrivateEnabled ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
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
            <div class="text-[11px] text-slate-500 dark:text-slate-400">
                Pratinjau Breadcrumb: <span id="bcPreview" class="font-medium text-slate-800 dark:text-slate-200">Beranda › Panduan › Memulai</span>
            </div>
        </div>

        {{-- Per-Page Storefront Overrides --}}
        <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
            <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                <h2 class="text-sm font-medium text-slate-900 dark:text-white">Override Meta per Halaman Storefront</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 font-normal">Atur judul atau deskripsi unik untuk halaman tertentu. Biarkan kosong untuk memakai bawaan halaman tersebut.</p>
            </div>

            <div class="space-y-3">
                @foreach($pages as $pageKey => $pageInfo)
                    @php $ov = $pageOverrides[$pageKey] ?? []; @endphp
                    <details class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/30 p-3.5" @if($loop->first) open @endif>
                        <summary class="cursor-pointer flex items-center justify-between gap-2 text-xs font-medium text-slate-900 dark:text-white">
                            <span>{{ $pageInfo['label'] }} <code class="ml-1 text-[11px] font-mono-clean text-slate-500 dark:text-slate-400">{{ $pageInfo['path'] }}</code></span>
                            @if(!empty($ov['title']) || !empty($ov['description']) || !empty($ov['robots']))
                                <span class="arc-badge arc-badge-ok !text-[10px]">Override Aktif</span>
                            @else
                                <span class="text-[10px] text-slate-400">Default</span>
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
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-2 border-t border-slate-200/70 dark:border-slate-800">
                                <div>
                                    <label class="block text-[11px] font-medium text-teal-700 dark:text-teal-400 mb-1">English Meta Title ({{ $pageInfo['en_path'] ?? '/en' }})</label>
                                    <input type="text" name="overrides[{{ $pageKey }}][en_title]"
                                           value="{{ old('overrides.'.$pageKey.'.en_title', $ov['en_title'] ?? '') }}"
                                           placeholder="{{ $pageInfo['default_en_title'] ?? $pageInfo['default_title'] }}"
                                           class="arc-input !text-xs">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-teal-700 dark:text-teal-400 mb-1">English Meta Description</label>
                                    <input type="text" name="overrides[{{ $pageKey }}][en_description]"
                                           value="{{ old('overrides.'.$pageKey.'.en_description', $ov['en_description'] ?? '') }}"
                                           placeholder="{{ $pageInfo['default_en_desc'] ?? $pageInfo['default_desc'] }}"
                                           class="arc-input !text-xs">
                                </div>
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

        {{-- Multilingual Auto-Detect & Global English Defaults --}}
        <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
            <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                <h2 class="text-sm font-medium text-slate-900 dark:text-white">Website Multibahasa &amp; Deteksi Bahasa Otomatis (<code class="font-mono-clean text-xs">ID | EN</code>)</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Crawler mesin pencari (Googlebot, Bingbot, Yandex, dll.) selalu bebas merayapi <code>/</code> dan <code>/en</code> tanpa pernah dialihkan oleh redirect otomatis.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="seo_auto_detect_locale_mode" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Mode Deteksi Bahasa Pengunjung Pertama Kali di <code>/</code></label>
                    @php $detectMode = old('seo_auto_detect_locale_mode', $settings['seo_auto_detect_locale_mode'] ?? 'auto_redirect'); @endphp
                    <select id="seo_auto_detect_locale_mode" name="seo_auto_detect_locale_mode" class="arc-input !text-xs">
                        <option value="auto_redirect" {{ $detectMode === 'auto_redirect' ? 'selected' : '' }}>Auto-Redirect Manusia (Accept-Language / Lokasi Inggris &rarr; /en)</option>
                        <option value="banner" {{ $detectMode === 'banner' ? 'selected' : '' }}>Tampilkan Banner Saran Bahasa (Tanpa Redirect)</option>
                        <option value="off" {{ $detectMode === 'off' ? 'selected' : '' }}>Nonaktif (Hanya Tombol Switcher Manual)</option>
                    </select>
                </div>

                <div>
                    <label for="seo_breadcrumb_home_label_en" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">English Breadcrumb Home Label</label>
                    <input type="text" id="seo_breadcrumb_home_label_en" name="seo_breadcrumb_home_label_en"
                           value="{{ old('seo_breadcrumb_home_label_en', $settings['seo_breadcrumb_home_label_en'] ?? 'Home') }}"
                           maxlength="60" placeholder="Home" class="arc-input !text-xs">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="seo_meta_title_en" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Default Global Meta Title (English)</label>
                    <input type="text" id="seo_meta_title_en" name="seo_meta_title_en"
                           value="{{ old('seo_meta_title_en', $settings['seo_meta_title_en'] ?? '') }}"
                           maxlength="255" placeholder="MultiBasa — Zero-Cost BYOK WordPress AI Translation Plugin" class="arc-input !text-xs">
                </div>

                <div>
                    <label for="seo_guide_title_template_en" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">English Guide Title Template</label>
                    <input type="text" id="seo_guide_title_template_en" name="seo_guide_title_template_en"
                           value="{{ old('seo_guide_title_template_en', $settings['seo_guide_title_template_en'] ?? '%title% %sep% MultiBasa Docs') }}"
                           maxlength="160" placeholder="%title% %sep% MultiBasa Docs" class="arc-input !text-xs font-mono-clean">
                </div>
            </div>

            <div>
                <label for="seo_meta_description_en" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Default Global Meta Description (English)</label>
                <textarea id="seo_meta_description_en" name="seo_meta_description_en" rows="2" maxlength="500" placeholder="Translate WordPress posts, WooCommerce HPOS, Elementor v3/v4, SEO metadata, and .po/.mo/.l10n.php files using your own AI API key." class="arc-input !text-xs">{{ old('seo_meta_description_en', $settings['seo_meta_description_en'] ?? '') }}</textarea>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs">Simpan Meta Tag &amp; Override</button>
        </div>
    </div>

    {{-- Live Desktop / Mobile SERP Preview --}}
    <div class="space-y-6 lg:sticky lg:top-20">
        <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-4">
            <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-slate-800">
                <h3 class="text-xs font-medium text-slate-900 dark:text-white">Pratinjau Google SERP</h3>
                <div class="inline-flex rounded-lg border border-slate-200 dark:border-slate-700 p-0.5 text-[10px]">
                    <button type="button" data-serp-mode="desktop" class="px-2 py-0.5 rounded-md bg-teal-700 text-white font-medium">Desktop</button>
                    <button type="button" data-serp-mode="mobile" class="px-2 py-0.5 rounded-md text-slate-500 dark:text-slate-400">Mobile</button>
                </div>
            </div>
            <div id="serpCard" class="p-4 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200/80 dark:border-slate-800 space-y-1.5 transition-all">
                <div class="flex items-center gap-2">
                    <img src="{{ asset('images/multibasa-logo.svg') }}" alt="" class="w-4 h-4 rounded-sm">
                    <div class="min-w-0">
                        <div class="text-[11px] font-medium text-slate-700 dark:text-slate-300 leading-tight">MultiBasa</div>
                        <div class="text-[10px] text-slate-500 dark:text-slate-400 font-mono-clean truncate" id="previewUrl">{{ $canonicalBase }}</div>
                    </div>
                </div>
                <div class="text-sm font-medium text-teal-800 dark:text-teal-400 leading-snug line-clamp-2 pt-0.5" id="previewTitle">
                    {{ $settings['meta_title'] ?? \App\Services\Seo\SeoSettingsService::DEFAULT_SITE_TITLE }}
                </div>
                <div class="text-[11px] text-slate-600 dark:text-slate-400 leading-relaxed line-clamp-3" id="previewDesc">
                    {{ $settings['meta_description'] ?? \App\Services\Seo\SeoSettingsService::DEFAULT_SITE_DESCRIPTION }}
                </div>
            </div>
            <p class="text-[11px] text-slate-400 leading-relaxed">
                Google memotong judul sekitar ~60 karakter (~580px) dan deskripsi sekitar ~158 karakter. Hijau berarti panjang ideal.
            </p>
        </div>
    </div>
</form>

<script>
(function() {
    var titleInput = document.getElementById('meta_title');
    var descInput = document.getElementById('meta_description');
    var canonicalInput = document.getElementById('canonical_base_url');
    var sepSelect = document.getElementById('seo_title_separator');
    var tplInput = document.getElementById('seo_guide_title_template');
    var bcHome = document.getElementById('seo_breadcrumb_home_label');
    var bcSep = document.getElementById('seo_breadcrumb_separator');
    var titleCount = document.getElementById('titleCount');
    var descCount = document.getElementById('descCount');
    var titleBar = document.getElementById('titleBar');
    var descBar = document.getElementById('descBar');
    var previewTitle = document.getElementById('previewTitle');
    var previewDesc = document.getElementById('previewDesc');
    var previewUrl = document.getElementById('previewUrl');
    var guideTitlePreview = document.getElementById('guideTitlePreview');
    var bcPreview = document.getElementById('bcPreview');
    var serpCard = document.getElementById('serpCard');

    function setBar(bar, countEl, len, minOk, maxOk) {
        if (!bar || !countEl) return;
        countEl.textContent = len + ' / ' + maxOk;
        var pct = Math.min(100, Math.round((len / maxOk) * 100));
        bar.style.width = pct + '%';
        bar.className = 'h-full transition-all duration-150 ' + (len > maxOk ? 'bg-rose-500' : (len >= minOk ? 'bg-teal-600' : 'bg-amber-500'));
        countEl.className = 'text-[11px] font-mono-clean tabular-nums ' + (len > maxOk ? 'text-rose-600 dark:text-rose-400 font-medium' : (len >= minOk ? 'text-teal-700 dark:text-teal-400' : 'text-amber-600 dark:text-amber-400'));
    }

    function sync() {
        if (titleInput) {
            setBar(titleBar, titleCount, titleInput.value.length, 25, 60);
            if (previewTitle) previewTitle.textContent = titleInput.value.trim() || 'MultiBasa';
        }
        if (descInput) {
            setBar(descBar, descCount, descInput.value.length, 110, 160);
            if (previewDesc) previewDesc.textContent = descInput.value.trim() || 'MultiBasa Storefront';
        }
        if (canonicalInput && previewUrl) {
            previewUrl.textContent = canonicalInput.value.trim() || 'https://multibasa.com';
        }
        if (tplInput && sepSelect && guideTitlePreview) {
            var tpl = tplInput.value.trim() || '%title% %sep% Panduan MultiBasa';
            guideTitlePreview.textContent = tpl
                .replace(/%title%/g, 'Panduan Instalasi MultiBasa')
                .replace(/%sep%/g, sepSelect.value || '—')
                .replace(/%sitename%/g, 'MultiBasa')
                .replace(/%category%/g, 'Memulai');
        }
        if (bcHome && bcSep && bcPreview) {
            var s = bcSep.value.trim() || '›';
            bcPreview.textContent = (bcHome.value.trim() || 'Beranda') + ' ' + s + ' Panduan ' + s + ' Memulai';
        }
    }

    document.querySelectorAll('[data-insert-token]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (!tplInput) return;
            var tok = btn.getAttribute('data-insert-token');
            tplInput.value = (tplInput.value.trim() ? tplInput.value.trim() + ' ' : '') + tok;
            sync();
        });
    });

    document.querySelectorAll('[data-serp-mode]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var mode = btn.getAttribute('data-serp-mode');
            document.querySelectorAll('[data-serp-mode]').forEach(function(b) {
                var active = b.getAttribute('data-serp-mode') === mode;
                b.className = active ? 'px-2 py-0.5 rounded-md bg-teal-700 text-white font-medium' : 'px-2 py-0.5 rounded-md text-slate-500 dark:text-slate-400';
            });
            if (serpCard) {
                serpCard.style.maxWidth = mode === 'mobile' ? '330px' : '100%';
            }
        });
    });

    [titleInput, descInput, canonicalInput, sepSelect, tplInput, bcHome, bcSep].forEach(function(el) {
        if (el) { el.addEventListener('input', sync); el.addEventListener('change', sync); }
    });
    sync();
})();
</script>
@endsection

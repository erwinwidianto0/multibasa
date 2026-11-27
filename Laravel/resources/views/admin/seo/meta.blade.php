@extends('admin.seo._layout', [
    'seoPageTitle' => __('admin_seo.meta_page_title'),
    'seoBreadcrumb' => __('admin_seo.meta_breadcrumb'),
])

@section('seo_heading', __('admin_seo.meta_heading'))
@section('seo_subheading', __('admin_seo.meta_sub'))

@section('seo_content')
<form method="POST" action="{{ lroute('admin.seo.meta.update') }}" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    @csrf

    <div class="lg:col-span-2 space-y-6">
        {{-- Global Titles & Meta --}}
        <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-5">
            <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                <h2 class="text-sm font-medium text-slate-900 dark:text-white">{{ __('admin_seo.meta_global_heading') }}</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 font-normal">{{ __('admin_seo.meta_global_sub') }}</p>
            </div>

            <div class="space-y-1.5">
                <div class="flex items-center justify-between">
                    <label for="meta_title" class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.meta_title_label') }}</label>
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
                    <label for="meta_description" class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.meta_desc_label') }}</label>
                    <span class="text-[11px] font-mono-clean tabular-nums" id="descCount">0 / 160</span>
                </div>
                <textarea id="meta_description" name="meta_description" rows="3" class="arc-input">{{ old('meta_description', $settings['meta_description'] ?? \App\Services\Seo\SeoSettingsService::DEFAULT_SITE_DESCRIPTION) }}</textarea>
                <div class="h-1.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                    <div id="descBar" class="h-full bg-teal-600 transition-all duration-150" style="width: 0%;"></div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="canonical_base_url" class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.meta_canonical_label') }}</label>
                    <input type="url" id="canonical_base_url" name="canonical_base_url"
                           value="{{ old('canonical_base_url', $settings['canonical_base_url'] ?? config('app.url')) }}"
                           placeholder="https://multibasa.com"
                           class="arc-input font-mono-clean">
                    <p class="text-[11px] text-slate-400">{!! __('admin_seo.meta_canonical_help_html') !!}</p>
                </div>
                <div class="space-y-1.5">
                    <label for="meta_keywords" class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.meta_keywords_label') }}</label>
                    <input type="text" id="meta_keywords" name="meta_keywords"
                           value="{{ old('meta_keywords', $settings['meta_keywords'] ?? 'wordpress plugin, translate wordpress, ai translation, byok, woocommerce multilingual') }}"
                           class="arc-input">
                    <p class="text-[11px] text-slate-400">{{ __('admin_seo.meta_keywords_help') }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 border-t border-slate-100 dark:border-slate-800">
                <div class="space-y-1.5">
                    <label for="seo_title_separator" class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.meta_sep_label') }}</label>
                    @php $sep = old('seo_title_separator', $settings['seo_title_separator'] ?? '—'); @endphp
                    <select id="seo_title_separator" name="seo_title_separator" class="arc-input">
                        @foreach(['—' => '— (Em Dash)', '|' => '| (Pipe)', '-' => '- (Hyphen)', ':' => ': (Colon)', '·' => '· (Middle Dot)'] as $optVal => $optLabel)
                            <option value="{{ $optVal }}" {{ $sep === $optVal ? 'selected' : '' }}>{{ $optLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1.5 sm:col-span-2">
                    <label for="seo_guide_title_template" class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.meta_guide_tpl') }}</label>
                    <input type="text" id="seo_guide_title_template" name="seo_guide_title_template"
                           value="{{ old('seo_guide_title_template', $settings['seo_guide_title_template'] ?? '%title% %sep% Panduan MultiBasa') }}"
                           class="arc-input font-mono-clean">
                    <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                        <span class="text-[11px] text-slate-400">{{ __('admin_seo.meta_insert_token') }}</span>
                        @foreach(['%title%', '%sep%', '%sitename%', '%category%'] as $tok)
                            <button type="button" data-insert-token="{{ $tok }}" class="px-1.5 py-0.5 rounded-md text-[10px] font-mono-clean bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-teal-50 dark:hover:bg-teal-950/50 hover:text-teal-700">{{ $tok }}</button>
                        @endforeach
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ __('admin_seo.meta_guide_preview') }} <strong id="guideTitlePreview" class="font-medium text-slate-800 dark:text-slate-200">—</strong></p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100 dark:border-slate-800">
                <div class="space-y-1.5">
                    <label for="robots_indexing" class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.meta_robots_global') }}</label>
                    @php $currRobots = old('robots_indexing', $settings['robots_indexing'] ?? 'index, follow'); @endphp
                    <select id="robots_indexing" name="robots_indexing" class="arc-input">
                        <option value="index, follow" {{ $currRobots === 'index, follow' ? 'selected' : '' }}>{{ __('admin_seo.meta_robots_index_follow') }}</option>
                        <option value="noindex, follow" {{ $currRobots === 'noindex, follow' ? 'selected' : '' }}>noindex, follow</option>
                        <option value="noindex, nofollow" {{ $currRobots === 'noindex, nofollow' ? 'selected' : '' }}>{{ __('admin_seo.meta_robots_noindex_nofollow') }}</option>
                        <option value="index, nofollow" {{ $currRobots === 'index, nofollow' ? 'selected' : '' }}>index, nofollow</option>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label for="seo_robots_advanced" class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.meta_robots_adv') }}</label>
                    <input type="text" id="seo_robots_advanced" name="seo_robots_advanced"
                           value="{{ old('seo_robots_advanced', $settings['seo_robots_advanced'] ?? \App\Services\Seo\SeoSettingsService::DEFAULT_ROBOTS_ADVANCED) }}"
                           placeholder="max-snippet:-1, max-image-preview:large, max-video-preview:-1"
                           class="arc-input font-mono-clean">
                    <p class="text-[11px] text-slate-400">{{ __('admin_seo.meta_robots_adv_help') }}</p>
                </div>
            </div>
        </div>

        {{-- Breadcrumbs & Private Route X-Robots-Tag --}}
        <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
            <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                <h2 class="text-sm font-medium text-slate-900 dark:text-white">{{ __('admin_seo.meta_bc_heading') }}</h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <label class="flex items-start justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 cursor-pointer">
                    <span class="text-xs">
                        <span class="font-medium text-slate-900 dark:text-white block">{{ __('admin_seo.meta_bc_enable') }}</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ __('admin_seo.meta_bc_desc') }}</span>
                    </span>
                    <input type="checkbox" name="seo_mod_breadcrumbs" value="1" {{ $breadcrumbsEnabled ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
                </label>

                <label class="flex items-start justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 cursor-pointer">
                    <span class="text-xs">
                        <span class="font-medium text-slate-900 dark:text-white block">{{ __('admin_seo.meta_priv_enable') }}</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">{!! __('admin_seo.meta_priv_desc_html') !!}</span>
                    </span>
                    <input type="checkbox" name="seo_mod_x_robots_private" value="1" {{ $xRobotsPrivateEnabled ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
                </label>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="seo_breadcrumb_home_label" class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.meta_bc_home') }}</label>
                    <input type="text" id="seo_breadcrumb_home_label" name="seo_breadcrumb_home_label"
                           value="{{ old('seo_breadcrumb_home_label', $settings['seo_breadcrumb_home_label'] ?? 'Beranda') }}"
                           class="arc-input">
                </div>
                <div class="space-y-1.5">
                    <label for="seo_breadcrumb_separator" class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.meta_bc_sep') }}</label>
                    <input type="text" id="seo_breadcrumb_separator" name="seo_breadcrumb_separator"
                           value="{{ old('seo_breadcrumb_separator', $settings['seo_breadcrumb_separator'] ?? '›') }}"
                           class="arc-input font-mono-clean">
                </div>
            </div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400">
                {{ __('admin_seo.meta_bc_preview') }} <span id="bcPreview" class="font-medium text-slate-800 dark:text-slate-200">{{ __('admin_seo.meta_bc_preview_tpl', ['home' => current_locale() === 'en' ? 'Home' : 'Beranda', 'sep' => '›']) }}</span>
            </div>
        </div>

        {{-- Per-Page Storefront Overrides --}}
        <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
            <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                <h2 class="text-sm font-medium text-slate-900 dark:text-white">{{ __('admin_seo.meta_ov_heading') }}</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 font-normal">{{ __('admin_seo.meta_ov_sub') }}</p>
            </div>

            <div class="space-y-3">
                @foreach($pages as $pageKey => $pageInfo)
                    @php $ov = $pageOverrides[$pageKey] ?? []; @endphp
                    <details class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/30 p-3.5" @if($loop->first) open @endif>
                        <summary class="cursor-pointer flex items-center justify-between gap-2 text-xs font-medium text-slate-900 dark:text-white">
                            <span>{{ $pageInfo['label'] }} <code class="ml-1 text-[11px] font-mono-clean text-slate-500 dark:text-slate-400">{{ current_locale() === 'en' ? ($pageInfo['en_path'] ?? $pageInfo['path']) : $pageInfo['path'] }}</code></span>
                            @if(!empty($ov['title']) || !empty($ov['description']) || !empty($ov['robots']) || !empty($ov['en_title']) || !empty($ov['en_description']))
                                <span class="arc-badge arc-badge-ok !text-[10px]">{{ __('admin_seo.meta_ov_active') }}</span>
                            @else
                                <span class="text-[10px] text-slate-400">{{ __('admin_seo.meta_ov_default') }}</span>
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
                                <label class="block text-[11px] font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('admin_seo.meta_ov_desc') }}</label>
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
                                    <label class="block text-[11px] font-medium text-teal-700 dark:text-teal-400 mb-1">{{ __('admin_seo.meta_ov_en_desc') }}</label>
                                    <input type="text" name="overrides[{{ $pageKey }}][en_description]"
                                           value="{{ old('overrides.'.$pageKey.'.en_description', $ov['en_description'] ?? '') }}"
                                           placeholder="{{ $pageInfo['default_en_desc'] ?? $pageInfo['default_desc'] }}"
                                           class="arc-input !text-xs">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('admin_seo.meta_ov_robots') }}</label>
                                @php $pageRobots = old('overrides.'.$pageKey.'.robots', $ov['robots'] ?? ''); @endphp
                                <select name="overrides[{{ $pageKey }}][robots]" class="arc-input !text-xs">
                                    <option value="">{{ __('admin_seo.meta_ov_follow_global') }}</option>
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
                <h2 class="text-sm font-medium text-slate-900 dark:text-white">{!! __('admin_seo.meta_multi_heading_html') !!}</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    {!! __('admin_seo.meta_multi_desc') !!}
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="seo_auto_detect_locale_mode" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">{!! __('admin_seo.meta_multi_mode_label_html') !!}</label>
                    @php $detectMode = old('seo_auto_detect_locale_mode', $settings['seo_auto_detect_locale_mode'] ?? 'auto_redirect'); @endphp
                    <select id="seo_auto_detect_locale_mode" name="seo_auto_detect_locale_mode" class="arc-input !text-xs">
                        <option value="auto_redirect" {{ $detectMode === 'auto_redirect' ? 'selected' : '' }}>{{ __('admin_seo.meta_multi_mode_redirect') }}</option>
                        <option value="banner" {{ $detectMode === 'banner' ? 'selected' : '' }}>{{ __('admin_seo.meta_multi_mode_banner') }}</option>
                        <option value="off" {{ $detectMode === 'off' ? 'selected' : '' }}>{{ __('admin_seo.meta_multi_mode_off') }}</option>
                    </select>
                </div>

                <div>
                    <label for="seo_breadcrumb_home_label_en" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">{{ __('admin_seo.meta_bc_home_en') }}</label>
                    <input type="text" id="seo_breadcrumb_home_label_en" name="seo_breadcrumb_home_label_en"
                           value="{{ old('seo_breadcrumb_home_label_en', $settings['seo_breadcrumb_home_label_en'] ?? 'Home') }}"
                           maxlength="60" placeholder="Home" class="arc-input !text-xs">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="seo_meta_title_en" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">{{ __('admin_seo.meta_global_title_en') }}</label>
                    <input type="text" id="seo_meta_title_en" name="seo_meta_title_en"
                           value="{{ old('seo_meta_title_en', $settings['seo_meta_title_en'] ?? '') }}"
                           maxlength="255" placeholder="{{ __('admin_seo.meta_en_title_ph') }}" class="arc-input !text-xs">
                </div>

                <div>
                    <label for="seo_guide_title_template_en" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">{{ __('admin_seo.meta_guide_tpl_en') }}</label>
                    <input type="text" id="seo_guide_title_template_en" name="seo_guide_title_template_en"
                           value="{{ old('seo_guide_title_template_en', $settings['seo_guide_title_template_en'] ?? '%title% %sep% MultiBasa Docs') }}"
                           maxlength="160" placeholder="%title% %sep% MultiBasa Docs" class="arc-input !text-xs font-mono-clean">
                </div>
            </div>

            <div>
                <label for="seo_meta_description_en" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">{{ __('admin_seo.meta_global_desc_en') }}</label>
                <textarea id="seo_meta_description_en" name="seo_meta_description_en" rows="2" maxlength="500" placeholder="{{ __('admin_seo.meta_en_desc_ph') }}" class="arc-input !text-xs">{{ old('seo_meta_description_en', $settings['seo_meta_description_en'] ?? '') }}</textarea>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs">{{ __('admin_seo.meta_save_btn') }}</button>
        </div>
    </div>

    {{-- Live Desktop / Mobile SERP Preview --}}
    <div class="space-y-6 lg:sticky lg:top-20">
        <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-4">
            <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-slate-800">
                <h3 class="text-xs font-medium text-slate-900 dark:text-white">{{ __('admin_seo.meta_serp_heading') }}</h3>
                <div class="inline-flex rounded-lg border border-slate-200 dark:border-slate-700 p-0.5 text-[10px]">
                    <button type="button" data-serp-mode="desktop" class="px-2 py-0.5 rounded-md bg-teal-700 text-white font-medium">{{ __('admin_seo.meta_serp_desktop') }}</button>
                    <button type="button" data-serp-mode="mobile" class="px-2 py-0.5 rounded-md text-slate-500 dark:text-slate-400">{{ __('admin_seo.meta_serp_mobile') }}</button>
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
                {{ __('admin_seo.meta_serp_hint') }}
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
    var defaultTplFallback = @json(current_locale() === 'en' ? '%title% %sep% MultiBasa Docs' : '%title% %sep% Panduan MultiBasa');
    var sampleGuideTitle = @json(__('admin_seo.meta_guide_preview_tpl'));
    var sampleGuideCat = @json(__('admin_seo.meta_guide_preview_cat'));
    var sampleHomeLabel = @json(current_locale() === 'en' ? 'Home' : 'Beranda');
    var sampleDocsCrumb = @json(current_locale() === 'en' ? 'Guides' : 'Panduan');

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
            var tpl = tplInput.value.trim() || defaultTplFallback;
            guideTitlePreview.textContent = tpl
                .replace(/%title%/g, sampleGuideTitle)
                .replace(/%sep%/g, sepSelect.value || '—')
                .replace(/%sitename%/g, 'MultiBasa')
                .replace(/%category%/g, sampleGuideCat);
        }
        if (bcHome && bcSep && bcPreview) {
            var s = bcSep.value.trim() || '›';
            bcPreview.textContent = (bcHome.value.trim() || sampleHomeLabel) + ' ' + s + ' ' + sampleDocsCrumb + ' ' + s + ' ' + sampleGuideCat;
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

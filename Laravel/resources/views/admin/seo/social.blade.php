@extends('admin.seo._layout', [
    'seoPageTitle' => __('admin_seo.soc_page_title'),
    'seoBreadcrumb' => __('admin_seo.soc_breadcrumb'),
])

@section('seo_heading', __('admin_seo.soc_heading'))
@section('seo_subheading', __('admin_seo.soc_sub'))

@section('seo_content')
@php
    $defaultOgUrl = rtrim($canonicalBase, '/') . '/images/og-multibasa.png';
    $currOg = old('og_image_url', $settings['og_image_url'] ?? $defaultOgUrl);
    $watermarkOn = !empty($settings['seo_og_watermark_enabled']) && $settings['seo_og_watermark_enabled'] === '1';
@endphp
<form method="POST" action="{{ lroute('admin.seo.social.update') }}" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    @csrf

    <div class="lg:col-span-2 arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-5">
        <div class="space-y-1.5">
            <div class="flex items-center justify-between gap-2">
                <label for="og_image_url" class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.soc_og_img_label') }}</label>
                <button type="button" id="resetOgBtn" data-default-og="{{ $defaultOgUrl }}" class="text-[11px] text-teal-700 dark:text-teal-400 hover:underline">{{ __('admin_seo.soc_og_img_reset') }}</button>
            </div>
            <input type="text" id="og_image_url" name="og_image_url"
                   value="{{ $currOg }}"
                   class="arc-input font-mono-clean">
            <p class="text-[11px] text-slate-400">{{ __('admin_seo.soc_og_img_help') }}</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="space-y-1.5">
                <label for="seo_og_site_name" class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.soc_og_site_name') }}</label>
                <input type="text" id="seo_og_site_name" name="seo_og_site_name"
                       value="{{ old('seo_og_site_name', $settings['seo_og_site_name'] ?? 'MultiBasa') }}"
                       class="arc-input">
            </div>
            <div class="space-y-1.5">
                <label for="seo_og_locale" class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.soc_og_locale') }}</label>
                <input type="text" id="seo_og_locale" name="seo_og_locale"
                       value="{{ old('seo_og_locale', $settings['seo_og_locale'] ?? 'id_ID') }}"
                       placeholder="id_ID / en_US"
                       class="arc-input font-mono-clean">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-3 border-t border-slate-100 dark:border-slate-800">
            <div class="space-y-1.5">
                <label for="seo_twitter_card" class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.soc_tw_card') }}</label>
                @php $tc = old('seo_twitter_card', $settings['seo_twitter_card'] ?? 'summary_large_image'); @endphp
                <select id="seo_twitter_card" name="seo_twitter_card" class="arc-input">
                    <option value="summary_large_image" {{ $tc === 'summary_large_image' ? 'selected' : '' }}>{{ __('admin_seo.soc_tw_large') }}</option>
                    <option value="summary" {{ $tc === 'summary' ? 'selected' : '' }}>{{ __('admin_seo.soc_tw_compact') }}</option>
                </select>
            </div>
            <div class="space-y-1.5">
                <label for="seo_twitter_site" class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.soc_tw_site') }}</label>
                <input type="text" id="seo_twitter_site" name="seo_twitter_site" placeholder="@multibasa"
                       value="{{ old('seo_twitter_site', $settings['seo_twitter_site'] ?? '') }}"
                       class="arc-input font-mono-clean">
            </div>
            <div class="space-y-1.5">
                <label for="seo_twitter_creator" class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.soc_tw_creator') }}</label>
                <input type="text" id="seo_twitter_creator" name="seo_twitter_creator" placeholder="@multibasa"
                       value="{{ old('seo_twitter_creator', $settings['seo_twitter_creator'] ?? '') }}"
                       class="arc-input font-mono-clean">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="space-y-1.5">
                <label for="seo_fb_app_id" class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.soc_fb_app') }}</label>
                <input type="text" id="seo_fb_app_id" name="seo_fb_app_id"
                       value="{{ old('seo_fb_app_id', $settings['seo_fb_app_id'] ?? '') }}"
                       class="arc-input font-mono-clean">
            </div>
            <div class="space-y-1.5">
                <label for="seo_fb_page_url" class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.soc_fb_page') }}</label>
                <input type="url" id="seo_fb_page_url" name="seo_fb_page_url"
                       placeholder="https://facebook.com/multibasa"
                       value="{{ old('seo_fb_page_url', $settings['seo_fb_page_url'] ?? '') }}"
                       class="arc-input font-mono-clean">
            </div>
        </div>

        <div class="p-4 rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/40 space-y-3">
            <div class="flex items-start justify-between gap-3">
                <div class="text-xs">
                    <div class="flex items-center gap-1.5">
                        <span class="font-medium text-slate-900 dark:text-white">{{ __('admin_seo.soc_wm_title') }}</span>
                        <span class="arc-badge arc-badge-accent !text-[10px] !py-0">PRO</span>
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                        {!! __('admin_seo.soc_wm_desc_html') !!}
                    </p>
                </div>
                <input type="checkbox" name="seo_og_watermark_enabled" value="1"
                       {{ $watermarkOn ? 'checked' : '' }}
                       class="arc-seo-toggle mt-0.5">
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <input type="text" name="seo_og_watermark_text" id="seo_og_watermark_text"
                       value="{{ old('seo_og_watermark_text', $settings['seo_og_watermark_text'] ?? 'MULTIBASA.COM') }}"
                       placeholder="{{ __('admin_seo.soc_wm_ph') }}"
                       class="arc-input !text-xs font-mono-clean flex-1 min-w-[200px]">
                <a href="{{ route('seo.og-image', ['slug' => 'quickstart-instalasi']) }}" target="_blank" rel="noopener" class="arc-btn-secondary !py-2 !px-3 !text-xs shrink-0">
                    {{ __('admin_seo.soc_og_example_btn') }} &rarr;
                </a>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs">{{ __('admin_seo.soc_save_btn') }}</button>
        </div>
    </div>

    <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3 lg:sticky lg:top-20">
        <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-slate-800">
            <h3 class="text-xs font-medium text-slate-900 dark:text-white">{{ __('admin_seo.soc_preview_heading') }}</h3>
            <div class="inline-flex rounded-lg border border-slate-200 dark:border-slate-700 p-0.5 text-[10px]">
                <button type="button" data-social-tab="fb" class="px-2 py-0.5 rounded-md bg-teal-700 text-white font-medium">FB / WA</button>
                <button type="button" data-social-tab="x" class="px-2 py-0.5 rounded-md text-slate-500 dark:text-slate-400">X Card</button>
            </div>
        </div>
        <div id="socialPreviewBox" class="rounded-xl border border-slate-200/80 dark:border-slate-800 overflow-hidden bg-slate-50 dark:bg-slate-900/60">
            <div id="socialImgWrap" class="aspect-[1200/630] bg-slate-900 flex items-center justify-center overflow-hidden">
                <img id="socialImgPreview"
                     src="{{ $currOg }}"
                     alt="OG Preview"
                     class="h-full w-full object-cover"
                     onerror="this.src='{{ asset('images/og-multibasa.png') }}'">
            </div>
            <div class="p-3 space-y-1">
                <div id="socialHostLabel" class="text-[10px] font-mono-clean uppercase text-slate-400">{{ parse_url($canonicalBase, PHP_URL_HOST) ?: 'multibasa.com' }}</div>
                <div class="text-xs font-medium text-slate-900 dark:text-white line-clamp-1">{{ $settings['meta_title'] ?? \App\Services\Seo\SeoSettingsService::DEFAULT_SITE_TITLE }}</div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-2">{{ $settings['meta_description'] ?? \App\Services\Seo\SeoSettingsService::DEFAULT_SITE_DESCRIPTION }}</div>
            </div>
        </div>
    </div>
</form>

<script>
(function() {
    var imgInput = document.getElementById('og_image_url');
    var imgEl = document.getElementById('socialImgPreview');
    var imgWrap = document.getElementById('socialImgWrap');
    var cardSelect = document.getElementById('seo_twitter_card');
    var resetBtn = document.getElementById('resetOgBtn');

    if (resetBtn && imgInput) {
        resetBtn.addEventListener('click', function() {
            imgInput.value = resetBtn.getAttribute('data-default-og');
            if (imgEl) imgEl.src = imgInput.value;
        });
    }
    if (imgInput && imgEl) {
        imgInput.addEventListener('input', function() {
            if (imgInput.value.trim()) imgEl.src = imgInput.value.trim();
        });
    }
    document.querySelectorAll('[data-social-tab]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var tab = btn.getAttribute('data-social-tab');
            document.querySelectorAll('[data-social-tab]').forEach(function(b) {
                var active = b.getAttribute('data-social-tab') === tab;
                b.className = active ? 'px-2 py-0.5 rounded-md bg-teal-700 text-white font-medium' : 'px-2 py-0.5 rounded-md text-slate-500 dark:text-slate-400';
            });
            if (imgWrap) {
                var compact = tab === 'x' && cardSelect && cardSelect.value === 'summary';
                imgWrap.className = compact ? 'h-24 bg-slate-900 flex items-center justify-center overflow-hidden' : 'aspect-[1200/630] bg-slate-900 flex items-center justify-center overflow-hidden';
            }
        });
    });
})();
</script>
@endsection

@extends('admin.seo._layout', [
    'seoPageTitle' => __('admin_seo.llms_page_title'),
    'seoBreadcrumb' => __('admin_seo.llms_breadcrumb'),
])

@section('seo_heading', __('admin_seo.llms_heading'))
@section('seo_subheading', __('admin_seo.llms_sub'))

@section('seo_content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    <form method="POST" action="{{ lroute('admin.seo.llms.update') }}" class="lg:col-span-2 arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-5">
        @csrf

        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100 dark:border-slate-800">
            <label class="flex items-center gap-3 text-xs cursor-pointer">
                <input type="checkbox" name="seo_mod_llms" value="1" {{ $llmsEnabled ? 'checked' : '' }} class="arc-seo-toggle">
                <span>
                    <span class="font-medium text-slate-900 dark:text-white block">{{ __('admin_seo.llms_enable_title') }}</span>
                    <span class="text-[11px] text-slate-400">{!! __('admin_seo.llms_enable_desc_html') !!}</span>
                </span>
            </label>
            <div class="flex items-center gap-3 text-xs font-mono-clean">
                <a href="{{ route('seo.llms-txt') }}" target="_blank" rel="noopener" class="text-teal-700 dark:text-teal-400 hover:underline">/llms.txt &rarr;</a>
                <a href="{{ route('seo.llms-full-txt') }}" target="_blank" rel="noopener" class="text-teal-700 dark:text-teal-400 hover:underline">/llms-full.txt &rarr;</a>
            </div>
        </div>

        <div class="space-y-1.5">
            <label for="seo_llms_mode" class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.llms_mode_label') }}</label>
            <select id="seo_llms_mode" name="seo_llms_mode" class="arc-input">
                <option value="auto" {{ $llmsMode === 'auto' ? 'selected' : '' }}>{{ __('admin_seo.llms_mode_auto') }}</option>
                <option value="custom" {{ $llmsMode === 'custom' ? 'selected' : '' }}>{{ __('admin_seo.llms_mode_custom') }}</option>
            </select>
        </div>

        <div id="llmsAutoWrap" class="{{ $llmsMode === 'auto' ? '' : 'hidden' }} space-y-1.5">
            <label for="seo_llms_custom_notes" class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.llms_auto_label') }}</label>
            <textarea id="seo_llms_custom_notes" name="seo_llms_custom_notes" rows="4"
                      placeholder="{{ __('admin_seo.llms_auto_ph') }}"
                      class="arc-input font-mono-clean !text-xs">{{ old('seo_llms_custom_notes', $settings['seo_llms_custom_notes'] ?? '') }}</textarea>
            <p class="text-[11px] text-slate-400">{!! __('admin_seo.llms_auto_desc_html') !!}</p>
        </div>

        <div id="llmsManualWrap" class="{{ $llmsMode === 'custom' ? '' : 'hidden' }} space-y-2">
            <div class="flex items-center justify-between gap-2">
                <label for="seo_llms_manual_content" class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.llms_manual_label') }}</label>
                <button type="button" id="copyAutoToManualBtn" class="text-[11px] text-teal-700 dark:text-teal-400 hover:underline">{{ __('admin_seo.llms_copy_btn') }}</button>
            </div>
            <textarea id="seo_llms_manual_content" name="seo_llms_manual_content" rows="10"
                      placeholder="{{ __('admin_seo.llms_manual_ph') }}"
                      class="w-full text-xs font-mono-clean px-3.5 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-900 text-slate-100 leading-relaxed">{{ old('seo_llms_manual_content', $settings['seo_llms_manual_content'] ?? '') }}</textarea>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs">{{ __('admin_seo.llms_save_btn') }}</button>
        </div>
    </form>

    <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3 lg:sticky lg:top-20">
        <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-slate-800">
            <h3 class="text-xs font-medium text-slate-900 dark:text-white">{{ __('admin_seo.llms_preview_heading') }}</h3>
            <span class="arc-badge arc-badge-ok !text-[10px]">Markdown</span>
        </div>
        <pre id="llmsPreviewPre" class="p-3 rounded-xl bg-slate-900 text-slate-100 font-mono-clean text-[11px] overflow-x-auto max-h-[480px] leading-relaxed whitespace-pre-wrap">{{ $livePreview }}</pre>
    </div>
</div>

<script>
(function() {
    var modeSel = document.getElementById('seo_llms_mode');
    var autoWrap = document.getElementById('llmsAutoWrap');
    var manualWrap = document.getElementById('llmsManualWrap');
    var copyBtn = document.getElementById('copyAutoToManualBtn');
    var manualBox = document.getElementById('seo_llms_manual_content');
    var previewPre = document.getElementById('llmsPreviewPre');

    function syncMode() {
        var isCustom = modeSel && modeSel.value === 'custom';
        if (autoWrap) autoWrap.classList.toggle('hidden', isCustom);
        if (manualWrap) manualWrap.classList.toggle('hidden', !isCustom);
    }
    if (modeSel) modeSel.addEventListener('change', syncMode);
    if (copyBtn && manualBox && previewPre) {
        copyBtn.addEventListener('click', function() {
            manualBox.value = previewPre.textContent || '';
        });
    }
})();
</script>
@endsection

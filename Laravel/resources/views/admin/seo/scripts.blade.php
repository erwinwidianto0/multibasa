@extends('admin.seo._layout', [
    'seoPageTitle' => __('admin_seo.scr_page_title'),
    'seoBreadcrumb' => __('admin_seo.scr_breadcrumb'),
])

@section('seo_heading', __('admin_seo.scr_heading'))
@section('seo_subheading', __('admin_seo.scr_sub'))

@section('seo_content')
<form method="POST" action="{{ lroute('admin.seo.scripts.update') }}" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    @csrf

    <div class="lg:col-span-2 arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-5">
        <div class="space-y-1.5">
            <div class="flex items-center justify-between">
                <label for="custom_head_code" class="text-xs font-medium text-slate-700 dark:text-slate-300">
                    {!! __('admin_seo.scr_head_label_html') !!}
                </label>
                <span class="arc-badge {{ !empty($settings['custom_head_code']) ? 'arc-badge-ok' : '' }} !text-[10px]">
                    {{ !empty($settings['custom_head_code']) ? __('admin_common.active') : __('admin_seo.scr_empty') }}
                </span>
            </div>
            <textarea id="custom_head_code" name="custom_head_code" rows="6" spellcheck="false"
                      class="w-full text-xs font-mono-clean px-3.5 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-900 text-slate-100 leading-relaxed"
                      placeholder="<!-- Google Tag Manager / Meta Pixel / Custom CSS -->">{{ old('custom_head_code', $settings['custom_head_code'] ?? '') }}</textarea>
            <p class="text-[11px] text-slate-400">{!! __('admin_seo.scr_head_help_html') !!}</p>
        </div>

        <div class="space-y-1.5">
            <div class="flex items-center justify-between">
                <label for="custom_body_open_code" class="text-xs font-medium text-slate-700 dark:text-slate-300">
                    {!! __('admin_seo.scr_body_label_html') !!}
                </label>
                <span class="arc-badge {{ !empty($settings['custom_body_open_code']) ? 'arc-badge-ok' : '' }} !text-[10px]">
                    {{ !empty($settings['custom_body_open_code']) ? __('admin_common.active') : __('admin_seo.scr_empty') }}
                </span>
            </div>
            <textarea id="custom_body_open_code" name="custom_body_open_code" rows="4" spellcheck="false"
                      class="w-full text-xs font-mono-clean px-3.5 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-900 text-slate-100 leading-relaxed"
                      placeholder="<!-- GTM noscript iframe -->">{{ old('custom_body_open_code', $settings['custom_body_open_code'] ?? '') }}</textarea>
            <p class="text-[11px] text-slate-400">{!! __('admin_seo.scr_body_help_html') !!}</p>
        </div>

        <div class="space-y-1.5">
            <div class="flex items-center justify-between">
                <label for="custom_footer_code" class="text-xs font-medium text-slate-700 dark:text-slate-300">
                    {!! __('admin_seo.scr_footer_label_html') !!}
                </label>
                <span class="arc-badge {{ !empty($settings['custom_footer_code']) ? 'arc-badge-ok' : '' }} !text-[10px]">
                    {{ !empty($settings['custom_footer_code']) ? __('admin_common.active') : __('admin_seo.scr_empty') }}
                </span>
            </div>
            <textarea id="custom_footer_code" name="custom_footer_code" rows="5" spellcheck="false"
                      class="w-full text-xs font-mono-clean px-3.5 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-900 text-slate-100 leading-relaxed"
                      placeholder="<!-- Live Chat (Crisp/Tawk.to) / Custom Footer JS -->">{{ old('custom_footer_code', $settings['custom_footer_code'] ?? '') }}</textarea>
            <p class="text-[11px] text-slate-400">{!! __('admin_seo.scr_footer_help_html') !!}</p>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs">{{ __('admin_seo.scr_save_btn') }}</button>
        </div>
    </div>

    <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3">
        <h3 class="text-xs font-medium text-slate-900 dark:text-white">{{ __('admin_seo.scr_sec_heading') }}</h3>
        <ul class="text-[11px] text-slate-600 dark:text-slate-400 space-y-2 list-disc list-inside leading-relaxed">
            <li>{!! __('admin_seo.scr_sec_1_html') !!}</li>
            <li>{!! __('admin_seo.scr_sec_2_html') !!}</li>
            <li>{!! __('admin_seo.scr_sec_3_html', ['url' => e(lroute('admin.seo.webmaster'))]) !!}</li>
        </ul>
    </div>
</form>
@endsection

@extends('admin.seo._layout', [
    'seoPageTitle' => __('admin_seo.wm_page_title'),
    'seoBreadcrumb' => __('admin_seo.wm_breadcrumb'),
])

@section('seo_heading', __('admin_seo.wm_heading'))
@section('seo_subheading', __('admin_seo.wm_sub'))

@section('seo_content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    <div class="lg:col-span-2 space-y-6">
        <form method="POST" action="{{ lroute('admin.seo.webmaster.update') }}" class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-5">
            @csrf
            <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                <h2 class="text-sm font-medium text-slate-900 dark:text-white">{{ __('admin_seo.wm_section_heading') }}</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 font-normal">
                    {!! __('admin_seo.wm_desc_html') !!}
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label for="seo_verify_google" class="text-xs font-medium text-slate-700 dark:text-slate-300">Google Search Console</label>
                        <a href="https://search.google.com/search-console" target="_blank" rel="noopener" class="text-[10px] text-teal-700 dark:text-teal-400 hover:underline">{{ __('admin_seo.wm_open_gsc') }} &rarr;</a>
                    </div>
                    <input type="text" id="seo_verify_google" name="seo_verify_google"
                           value="{{ old('seo_verify_google', $settings['seo_verify_google'] ?? '') }}"
                           placeholder="{{ __('admin_seo.wm_google_ph') }}"
                           class="arc-input font-mono-clean !text-xs">
                </div>
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label for="seo_verify_bing" class="text-xs font-medium text-slate-700 dark:text-slate-300">Bing Webmaster Tools</label>
                        <a href="https://www.bing.com/webmasters" target="_blank" rel="noopener" class="text-[10px] text-teal-700 dark:text-teal-400 hover:underline">{{ __('admin_seo.wm_open_bing') }} &rarr;</a>
                    </div>
                    <input type="text" id="seo_verify_bing" name="seo_verify_bing"
                           value="{{ old('seo_verify_bing', $settings['seo_verify_bing'] ?? '') }}"
                           placeholder="msvalidate.01 token"
                           class="arc-input font-mono-clean !text-xs">
                </div>
                <div class="space-y-1.5">
                    <label for="seo_verify_yandex" class="text-xs font-medium text-slate-700 dark:text-slate-300">Yandex Webmaster</label>
                    <input type="text" id="seo_verify_yandex" name="seo_verify_yandex"
                           value="{{ old('seo_verify_yandex', $settings['seo_verify_yandex'] ?? '') }}"
                           placeholder="yandex-verification token"
                           class="arc-input font-mono-clean !text-xs">
                </div>
                <div class="space-y-1.5">
                    <label for="seo_verify_pinterest" class="text-xs font-medium text-slate-700 dark:text-slate-300">Pinterest Claim</label>
                    <input type="text" id="seo_verify_pinterest" name="seo_verify_pinterest"
                           value="{{ old('seo_verify_pinterest', $settings['seo_verify_pinterest'] ?? '') }}"
                           placeholder="p:domain_verify token"
                           class="arc-input font-mono-clean !text-xs">
                </div>
            </div>

            <div class="space-y-1.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                <label for="seo_ga4_measurement_id" class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.wm_ga4_label') }}</label>
                <input type="text" id="seo_ga4_measurement_id" name="seo_ga4_measurement_id"
                       value="{{ old('seo_ga4_measurement_id', $settings['seo_ga4_measurement_id'] ?? '') }}"
                       placeholder="G-XXXXXXXXXX"
                       class="arc-input font-mono-clean sm:max-w-xs">
                <p class="text-[11px] text-slate-400">{!! __('admin_seo.wm_ga4_help_html') !!}</p>
            </div>

            <div class="p-4 rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/40 space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="text-xs">
                        <div class="flex items-center gap-1.5">
                            <span class="font-medium text-slate-900 dark:text-white">{{ __('admin_seo.wm_in_title') }}</span>
                            <span class="arc-badge arc-badge-accent !text-[10px] !py-0">PRO</span>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{!! __('admin_seo.wm_in_desc_html') !!}</p>
                    </div>
                    <input type="checkbox" name="seo_mod_indexnow" value="1" {{ $indexNowEnabled ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
                </div>

                <div class="space-y-1.5">
                    <label for="seo_indexnow_key" class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_seo.wm_in_key_label') }}</label>
                    <div class="flex flex-wrap items-center gap-2">
                        <input type="text" id="seo_indexnow_key" name="seo_indexnow_key"
                               value="{{ old('seo_indexnow_key', $settings['seo_indexnow_key'] ?? '') }}"
                               placeholder="{{ __('admin_seo.wm_in_key_ph') }}"
                               class="arc-input font-mono-clean !text-xs flex-1 min-w-[200px]">
                        @if(!empty($settings['seo_indexnow_key']) && $indexNowEnabled)
                            <a href="{{ route('seo.indexnow-key', ['key' => $settings['seo_indexnow_key']]) }}" target="_blank" rel="noopener" class="arc-btn-secondary !py-2 !px-3 !text-xs shrink-0">
                                {{ __('admin_seo.wm_check_key', ['prefix' => substr((string) $settings['seo_indexnow_key'], 0, 8)]) }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <button type="submit" form="generateIndexNowForm" class="arc-btn-secondary !py-2 !px-3.5 !text-xs">{{ __('admin_seo.wm_gen_btn') }}</button>
                <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs">{{ __('admin_seo.wm_save_btn') }}</button>
            </div>
        </form>
        <form id="generateIndexNowForm" method="POST" action="{{ lroute('admin.seo.webmaster.key') }}" class="hidden">@csrf</form>

        {{-- Manual / Bulk IndexNow Ping --}}
        <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
            <div>
                <h2 class="text-sm font-medium text-slate-900 dark:text-white">{{ __('admin_seo.wm_bulk_heading') }}</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ __('admin_seo.wm_bulk_desc') }}</p>
            </div>
            <form method="POST" action="{{ lroute('admin.seo.webmaster.ping') }}" class="space-y-3">
                @csrf
                <div>
                    <label for="indexnow_urls" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('admin_seo.wm_bulk_urls') }}</label>
                    <textarea id="indexnow_urls" name="urls" rows="3" placeholder="{{ $canonicalBase }}/panduan/quickstart-instalasi" class="arc-input font-mono-clean !text-xs"></textarea>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="submit" name="mode" value="custom" class="arc-btn-primary !py-2 !px-4 !text-xs">{{ __('admin_seo.wm_custom_btn') }}</button>
                    <button type="submit" name="mode" value="all_published" class="arc-btn-secondary !py-2 !px-4 !text-xs">{{ __('admin_seo.wm_all_btn') }}</button>
                </div>
            </form>
        </div>
    </div>

    <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3 lg:sticky lg:top-20">
        <h3 class="text-xs font-medium text-slate-900 dark:text-white pb-2 border-b border-slate-100 dark:border-slate-800">{{ __('admin_seo.wm_logs_heading') }}</h3>
        @if(empty($indexNowLogs))
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">{{ __('admin_seo.wm_logs_empty') }}</p>
        @else
            <div class="space-y-2.5">
                @foreach(array_slice($indexNowLogs, 0, 8) as $entry)
                    <div class="p-2.5 rounded-lg border border-slate-200/80 dark:border-slate-800 text-[11px] space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="arc-badge {{ !empty($entry['ok']) ? 'arc-badge-ok' : 'arc-badge-err' }} !text-[10px]">
                                {{ !empty($entry['ok']) ? 'OK '.($entry['status'] ?? '') : __('admin_seo.wm_failed') }}
                            </span>
                            <span class="text-slate-400 font-mono-clean">{{ $entry['count'] ?? 0 }} URL</span>
                        </div>
                        <div class="text-slate-700 dark:text-slate-300">{{ $entry['message'] ?? '-' }}</div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection

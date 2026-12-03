@extends('layouts.admin')

@section('title', __('admin_guides.cat_page_title'))
@section('page_title', __('admin_guides.cat_page_header'))

@section('admin_content')
@php
    $targetLocaleCodes = array_keys($targetLocales ?? []);
    $totalTargetLocales = count($targetLocaleCodes);
@endphp
<div class="space-y-6">
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/80 dark:border-slate-800">
        <div>
            <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900 dark:text-white">
                {{ __('admin_guides.cat_heading') }}
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-normal mt-0.5">
                {{ __('admin_guides.cat_sub') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @if(! empty($aiConfigured) && $categories->isNotEmpty())
                <button type="button"
                        id="btnTranslateAllCategories"
                        class="arc-btn-primary !py-2 !px-3.5 !text-xs inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m5 8 6 6"/><path d="m4 14 6-6 2-3"/><path d="M2 5h12"/><path d="M7 2h1"/><path d="m22 22-5-10-5 10"/><path d="M14 18h6"/>
                    </svg>
                    <span>{{ __('admin_guides.cat_ai_translate_all_btn', ['count' => $totalTargetLocales]) }}</span>
                </button>
            @elseif(empty($aiConfigured))
                <a href="{{ lroute('admin.ai-translator') }}" class="arc-btn-secondary !py-2 !px-3.5 !text-xs inline-flex items-center gap-1.5">
                    <span>{{ __('admin_guides.cat_ai_configure_link') }}</span>
                </a>
            @endif
            <a href="{{ lroute('admin.guides.index') }}" class="arc-btn-secondary !py-2 !px-3.5 !text-xs inline-flex items-center gap-1.5">
                <span>{{ __('admin_guides.back_to_all') }}</span>
            </a>
        </div>
    </div>

    {{-- Live AI Translation Status Banner --}}
    <div id="catAiStatusBanner"
         class="hidden rounded-xl border border-teal-200 dark:border-teal-800/70 bg-teal-50/80 dark:bg-teal-950/40 px-4 py-3 text-xs text-teal-900 dark:text-teal-200 flex items-center justify-between gap-3"
         role="status"
         aria-live="polite">
        <span id="catAiStatusText"></span>
        <span id="catAiStatusBadge" class="font-mono-clean text-[11px] font-medium shrink-0"></span>
    </div>

    {{-- 2-Column Layout --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        {{-- Left Column: Create New Category (4 Cols) --}}
        <div class="xl:col-span-4 arc-bento-card p-5 sm:p-6 bg-white dark:bg-[#121620] space-y-4">
            <div class="pb-3 border-b border-slate-100 dark:border-slate-800">
                <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('admin_guides.cat_add_heading') }}</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5">
                    {{ __('admin_guides.cat_add_sub') }}
                </p>
            </div>

            <form method="POST" action="{{ lroute('admin.guides.categories.store') }}" class="space-y-4">
                @csrf

                <div class="space-y-1.5">
                    <label for="catName" class="block text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_guides.cat_name_label') }}</label>
                    <input type="text" id="catName" name="name" value="{{ old('name') }}" required maxlength="100" placeholder="{{ __('admin_guides.cat_name_ph') }}" class="arc-input !text-xs">
                </div>

                <div class="space-y-1.5">
                    <label for="catSlug" class="block text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_guides.cat_slug_label') }}</label>
                    <input type="text" id="catSlug" name="slug" value="{{ old('slug') }}" maxlength="120" placeholder="integrasi-api" class="arc-input !text-xs font-mono-clean">
                    <p class="text-[11px] text-slate-400">{{ __('admin_guides.cat_slug_help') }}</p>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label for="catColor" class="block text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_guides.cat_color_label') }}</label>
                        <select id="catColor" name="color" class="arc-input !text-xs">
                            @foreach($colors as $ckey => $clabel)
                                <option value="{{ $ckey }}" {{ old('color', 'teal') === $ckey ? 'selected' : '' }}>{{ $clabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label for="catOrder" class="block text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_guides.cat_order_label') }}</label>
                        <input type="number" id="catOrder" name="sort_order" min="0" max="999" value="{{ old('sort_order', ($categories->max('sort_order') ?? 0) + 1) }}" class="arc-input !text-xs tabular-nums">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label for="catDesc" class="block text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_guides.cat_desc_label') }}</label>
                    <textarea id="catDesc" name="description" rows="2" maxlength="500" placeholder="{{ __('admin_guides.cat_desc_ph') }}" class="arc-input !text-xs">{{ old('description') }}</textarea>
                </div>

                <div class="pt-2 border-t border-slate-100 dark:border-slate-800 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-medium text-teal-700 dark:text-teal-400">{{ __('admin_guides.cat_en_section') }}</span>
                    </div>
                    <div class="space-y-1.5">
                        <label for="catEnName" class="block text-[11px] font-medium text-slate-700 dark:text-slate-300">{{ __('admin_guides.cat_en_name') }}</label>
                        <input type="text" id="catEnName" name="en_name" value="{{ old('en_name') }}" maxlength="120" placeholder="{{ __('admin_guides.cat_en_name_ph') }}" class="arc-input !text-xs">
                    </div>
                    <div class="space-y-1.5">
                        <label for="catEnSlug" class="block text-[11px] font-medium text-slate-700 dark:text-slate-300">{{ __('admin_guides.cat_en_slug') }}</label>
                        <input type="text" id="catEnSlug" name="en_slug" value="{{ old('en_slug') }}" maxlength="120" placeholder="api-integration" class="arc-input !text-xs font-mono-clean">
                    </div>
                    <div class="space-y-1.5">
                        <label for="catEnDesc" class="block text-[11px] font-medium text-slate-700 dark:text-slate-300">{{ __('admin_guides.cat_en_desc') }}</label>
                        <textarea id="catEnDesc" name="en_description" rows="2" maxlength="500" placeholder="{{ __('admin_guides.cat_en_desc_ph') }}" class="arc-input !text-xs">{{ old('en_description') }}</textarea>
                    </div>
                </div>

                <button type="submit" class="arc-btn-primary w-full !py-2 !text-xs justify-center">
                    {{ __('admin_guides.cat_add_btn') }}
                </button>
            </form>
        </div>

        {{-- Right Column: Categories Table (8 Cols) --}}
        <div class="xl:col-span-8 arc-bento-card p-5 sm:p-6 bg-white dark:bg-[#121620] space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('admin_guides.cat_list_heading') }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5">
                        {{ __('admin_guides.cat_list_sub') }}
                    </p>
                </div>
                <span class="text-xs text-slate-500 dark:text-slate-400 tabular-nums">{{ __('admin_guides.cat_count_label', ['count' => $categories->count()]) }}</span>
            </div>

            @if($categories->isEmpty())
                <section class="arc-empty-state" aria-label="{{ __('admin_guides.cat_empty_aria') }}">
                    <h3 class="arc-empty-state-title">{{ __('admin_guides.cat_empty_title') }}</h3>
                    <p class="arc-empty-state-description">{{ __('admin_guides.cat_empty_desc') }}</p>
                </section>
            @else
                <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-xl">
                    <table class="arc-table">
                        <caption class="sr-only">{{ __('admin_guides.cat_table_caption') }}</caption>
                        <thead>
                            <tr>
                                <th scope="col" class="!px-3">{{ __('admin_guides.col_category') }}</th>
                                <th scope="col" class="!px-3">{{ __('admin_guides.col_slug') }}</th>
                                <th scope="col" class="!px-3">{{ __('admin_guides.col_guides') }}</th>
                                <th scope="col" class="!px-3">{{ __('admin_guides.cat_order_short') }}</th>
                                <th scope="col" class="!px-3 text-right">{{ __('admin_common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($categories as $category)
                                @php
                                    $transByLocale = $category->translations->keyBy('locale');
                                    $translatedCount = 0;
                                    foreach ($targetLocaleCodes as $lc) {
                                        if ($transByLocale->has($lc) && trim((string) $transByLocale->get($lc)->name) !== '') {
                                            $translatedCount++;
                                        }
                                    }
                                    $translateUrl = lroute('admin.guides.categories.auto-translate', $category);
                                @endphp
                                <tr class="align-top" data-cat-row="{{ $category->id }}" data-cat-name="{{ $category->name }}" data-cat-translate-url="{{ $translateUrl }}">
                                    <td class="!px-3">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="arc-badge arc-badge-cat-{{ $category->color }}">
                                                {{ $category->name }}
                                            </span>
                                            <span data-cat-coverage="{{ $category->id }}"
                                                  class="arc-badge !text-[10px] {{ $translatedCount >= $totalTargetLocales ? 'arc-badge-ok' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300' }}">
                                                {{ $translatedCount }}/{{ $totalTargetLocales }} {{ __('admin_guides.cat_ai_langs_unit') }}
                                            </span>
                                        </div>

                                        {{-- Compact Locale Coverage Pills --}}
                                        <div class="flex flex-wrap gap-1 mt-1.5" data-cat-pills="{{ $category->id }}">
                                            @foreach($targetLocales as $locCode => $locMeta)
                                                @php
                                                    $locRow = $transByLocale->get($locCode);
                                                    $hasLoc = $locRow && trim((string) $locRow->name) !== '';
                                                @endphp
                                                <span data-cat-pill="{{ $category->id }}-{{ $locCode }}"
                                                      title="{{ $locMeta['native_name'] ?? strtoupper($locCode) }}{{ $hasLoc ? ': ' . $locRow->name : '' }}"
                                                      class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-mono-clean font-medium border {{ $hasLoc ? 'bg-teal-50 border-teal-200 text-teal-700 dark:bg-teal-950/60 dark:border-teal-800 dark:text-teal-300' : 'bg-slate-50 border-slate-200 text-slate-400 dark:bg-slate-900 dark:border-slate-800 dark:text-slate-500' }}">
                                                    {{ strtoupper($locCode) }}
                                                </span>
                                            @endforeach
                                        </div>

                                        @if($category->description)
                                            <p class="text-[11.5px] text-slate-500 dark:text-slate-400 font-normal mt-1.5 max-w-[260px] leading-relaxed">
                                                {{ $category->localizedDescription(current_locale()) }}
                                            </p>
                                        @endif

                                        {{-- Collapsible Inline Edit Form with 9-Locale Tabs --}}
                                        <details class="mt-2 group">
                                            <summary class="text-xs font-medium text-teal-700 dark:text-teal-400 hover:underline cursor-pointer list-none inline-flex items-center gap-1">
                                                <span>{{ __('admin_guides.cat_edit_btn') }}</span>
                                            </summary>
                                            <form method="POST" action="{{ lroute('admin.guides.categories.update', $category) }}" class="mt-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-[#0f131c] space-y-3 max-w-lg" data-cat-edit-form="{{ $category->id }}">
                                                @csrf
                                                @method('PUT')
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                                    <div>
                                                        <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('admin_guides.cat_name_short') }} (ID)</label>
                                                        <input type="text" name="name" value="{{ $category->name }}" required maxlength="100" class="arc-input !py-1.5 !text-xs" data-cat-src-name>
                                                    </div>
                                                    <div>
                                                        <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('admin_guides.col_slug') }} (ID)</label>
                                                        <input type="text" name="slug" value="{{ $category->slug }}" maxlength="120" class="arc-input !py-1.5 !text-xs font-mono-clean" data-cat-src-slug>
                                                    </div>
                                                    <div>
                                                        <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('admin_guides.col_color') }}</label>
                                                        <select name="color" class="arc-input !py-1.5 !text-xs">
                                                            @foreach($colors as $ckey => $clabel)
                                                                <option value="{{ $ckey }}" {{ $category->color === $ckey ? 'selected' : '' }}>{{ $clabel }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('admin_guides.cat_order_short') }}</label>
                                                        <input type="number" name="sort_order" min="0" max="999" value="{{ $category->sort_order }}" class="arc-input !py-1.5 !text-xs tabular-nums">
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('admin_guides.cat_desc_short') }} (ID)</label>
                                                    <input type="text" name="description" value="{{ $category->description }}" maxlength="500" class="arc-input !py-1.5 !text-xs" data-cat-src-desc>
                                                </div>

                                                {{-- 9-Locale Translation Tabs --}}
                                                <div class="pt-2.5 border-t border-slate-200/80 dark:border-slate-800 space-y-2.5" data-cat-tabs-wrap="{{ $category->id }}">
                                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                                        <span class="text-[11px] font-medium text-teal-700 dark:text-teal-400">{{ __('admin_guides.cat_ai_translations_heading') }}</span>
                                                        @if(! empty($aiConfigured))
                                                            <button type="button"
                                                                    class="text-[11px] font-medium text-teal-700 dark:text-teal-300 hover:underline inline-flex items-center gap-1"
                                                                    data-cat-ai-trigger="{{ $category->id }}"
                                                                    data-target-locale="all"
                                                                    data-force="1">
                                                                <span>{{ __('admin_guides.cat_ai_retranslate_all') }}</span>
                                                            </button>
                                                        @endif
                                                    </div>

                                                    <div class="flex flex-wrap gap-1" role="tablist">
                                                        @foreach($targetLocales as $locCode => $locMeta)
                                                            <button type="button"
                                                                    role="tab"
                                                                    data-cat-tab-btn="{{ $category->id }}-{{ $locCode }}"
                                                                    data-cat-tab-group="{{ $category->id }}"
                                                                    data-cat-tab-locale="{{ $locCode }}"
                                                                    class="px-2 py-1 rounded-md text-[11px] font-mono-clean font-medium transition-colors {{ $loop->first ? 'bg-teal-600 text-white' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800 hover:border-teal-400' }}">
                                                                {{ strtoupper($locCode) }}
                                                            </button>
                                                        @endforeach
                                                    </div>

                                                    @foreach($targetLocales as $locCode => $locMeta)
                                                        @php $locRow = $transByLocale->get($locCode); @endphp
                                                        <div data-cat-tab-panel="{{ $category->id }}-{{ $locCode }}"
                                                             data-cat-panel-group="{{ $category->id }}"
                                                             class="space-y-2 {{ $loop->first ? '' : 'hidden' }}"
                                                             dir="{{ ($locMeta['dir'] ?? 'ltr') === 'rtl' ? 'rtl' : 'ltr' }}">
                                                            <div class="flex items-center justify-between gap-2" dir="ltr">
                                                                <span class="text-[11px] font-medium text-slate-600 dark:text-slate-400">
                                                                    {{ $locMeta['native_name'] ?? strtoupper($locCode) }} ({{ strtoupper($locCode) }})
                                                                </span>
                                                                @if(! empty($aiConfigured))
                                                                    <button type="button"
                                                                            class="text-[11px] font-medium text-teal-700 dark:text-teal-300 hover:underline"
                                                                            data-cat-ai-trigger="{{ $category->id }}"
                                                                            data-target-locale="{{ $locCode }}"
                                                                            data-force="1">
                                                                        {{ __('admin_guides.cat_ai_translate_one', ['lang' => strtoupper($locCode)]) }}
                                                                    </button>
                                                                @endif
                                                            </div>
                                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                                <div>
                                                                    <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1" dir="ltr">{{ __('admin_guides.cat_name_short') }}</label>
                                                                    <input type="text"
                                                                           name="translations[{{ $locCode }}][name]"
                                                                           value="{{ $locRow?->name ?? '' }}"
                                                                           maxlength="120"
                                                                           data-cat-input="{{ $category->id }}-{{ $locCode }}-name"
                                                                           class="arc-input !py-1.5 !text-xs">
                                                                </div>
                                                                <div dir="ltr">
                                                                    <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('admin_guides.col_slug') }}</label>
                                                                    <input type="text"
                                                                           name="translations[{{ $locCode }}][slug]"
                                                                           value="{{ $locRow?->slug ?? '' }}"
                                                                           maxlength="120"
                                                                           data-cat-input="{{ $category->id }}-{{ $locCode }}-slug"
                                                                           class="arc-input !py-1.5 !text-xs font-mono-clean">
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1" dir="ltr">{{ __('admin_guides.cat_desc_short') }}</label>
                                                                <input type="text"
                                                                       name="translations[{{ $locCode }}][description]"
                                                                       value="{{ $locRow?->description ?? '' }}"
                                                                       maxlength="500"
                                                                       data-cat-input="{{ $category->id }}-{{ $locCode }}-description"
                                                                       class="arc-input !py-1.5 !text-xs">
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>

                                                <div class="flex justify-end">
                                                    <button type="submit" class="arc-btn-primary !py-1.5 !px-3.5 !text-xs">{{ __('admin_guides.cat_save_btn') }}</button>
                                                </div>
                                            </form>
                                        </details>
                                    </td>

                                    <td class="!px-3 font-mono-clean text-xs text-slate-500 dark:text-slate-400 whitespace-nowrap">
                                        {{ $category->localizedSlug(current_locale()) }}
                                    </td>

                                    <td class="!px-3 text-xs tabular-nums whitespace-nowrap">
                                        <a href="{{ lroute('admin.guides.index', ['category' => $category->id]) }}" class="text-slate-700 dark:text-slate-300 hover:text-teal-700 dark:hover:text-teal-400 hover:underline">
                                            {{ $category->guides_count }}
                                        </a>
                                    </td>

                                    <td class="!px-3 text-xs tabular-nums text-slate-500 dark:text-slate-400 whitespace-nowrap">
                                        {{ $category->sort_order }}
                                    </td>

                                    <td class="!px-3 text-right whitespace-nowrap space-x-2">
                                        @if(! empty($aiConfigured))
                                            <button type="button"
                                                    class="text-xs font-medium text-teal-700 dark:text-teal-400 hover:underline disabled:opacity-50"
                                                    data-cat-ai-trigger="{{ $category->id }}"
                                                    data-target-locale="all"
                                                    data-force="0">
                                                {{ __('admin_guides.cat_ai_btn_short') }}
                                            </button>
                                        @endif
                                        <form method="POST"
                                              action="{{ lroute('admin.guides.categories.destroy', $category) }}"
                                              class="inline-flex justify-end"
                                              data-confirm-morph
                                              data-confirm-prompt="{{ __('admin_guides.cat_delete_prompt') }}"
                                              data-confirm-yes="{{ __('admin_guides.cat_delete_btn') }}"
                                              data-confirm-cancel="{{ __('admin_common.cancel') }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="text-xs text-rose-600 dark:text-rose-400 hover:underline" data-confirm-trigger>
                                                {{ __('admin_guides.cat_delete_btn') }}
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
(function () {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const banner = document.getElementById('catAiStatusBanner');
    const bannerText = document.getElementById('catAiStatusText');
    const bannerBadge = document.getElementById('catAiStatusBadge');
    const langsUnit = @json(__('admin_guides.cat_ai_langs_unit'));
    const msgWorking = @json(__('admin_guides.cat_ai_working'));
    const msgDoneRow = @json(__('admin_guides.cat_ai_done_row'));
    const msgDoneAll = @json(__('admin_guides.cat_ai_done_all'));
    const msgSkipped = @json(__('admin_guides.cat_ai_already_done'));
    const msgErr = @json(__('admin_guides.cat_ai_error'));

    function setBanner(text, badge, isError) {
        if (!banner || !bannerText) return;
        banner.classList.remove('hidden', 'border-rose-200', 'bg-rose-50/80', 'text-rose-900', 'dark:border-rose-800/70', 'dark:bg-rose-950/40', 'dark:text-rose-200', 'border-teal-200', 'bg-teal-50/80', 'text-teal-900', 'dark:border-teal-800/70', 'dark:bg-teal-950/40', 'dark:text-teal-200');
        if (isError) {
            banner.classList.add('border-rose-200', 'bg-rose-50/80', 'text-rose-900', 'dark:border-rose-800/70', 'dark:bg-rose-950/40', 'dark:text-rose-200');
        } else {
            banner.classList.add('border-teal-200', 'bg-teal-50/80', 'text-teal-900', 'dark:border-teal-800/70', 'dark:bg-teal-950/40', 'dark:text-teal-200');
        }
        bannerText.textContent = text;
        if (bannerBadge) bannerBadge.textContent = badge || '';
    }

    // Locale tab switcher inside each category's inline edit form
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-cat-tab-btn]');
        if (!btn) return;
        const group = btn.getAttribute('data-cat-tab-group');
        const loc = btn.getAttribute('data-cat-tab-locale');
        document.querySelectorAll('[data-cat-tab-group="' + group + '"]').forEach(function (b) {
            const active = b.getAttribute('data-cat-tab-locale') === loc;
            b.className = active
                ? 'px-2 py-1 rounded-md text-[11px] font-mono-clean font-medium transition-colors bg-teal-600 text-white'
                : 'px-2 py-1 rounded-md text-[11px] font-mono-clean font-medium transition-colors bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800 hover:border-teal-400';
        });
        document.querySelectorAll('[data-cat-panel-group="' + group + '"]').forEach(function (p) {
            const match = p.getAttribute('data-cat-tab-panel') === group + '-' + loc;
            p.classList.toggle('hidden', !match);
        });
    });

    function applyCategoryResponse(catId, data) {
        const translated = data.translated || {};
        Object.keys(translated).forEach(function (loc) {
            const row = translated[loc];
            const nameIn = document.querySelector('[data-cat-input="' + catId + '-' + loc + '-name"]');
            const slugIn = document.querySelector('[data-cat-input="' + catId + '-' + loc + '-slug"]');
            const descIn = document.querySelector('[data-cat-input="' + catId + '-' + loc + '-description"]');
            if (nameIn && row.name) nameIn.value = row.name;
            if (slugIn && row.slug) slugIn.value = row.slug;
            if (descIn && typeof row.description === 'string') descIn.value = row.description;

            const pill = document.querySelector('[data-cat-pill="' + catId + '-' + loc + '"]');
            if (pill) {
                pill.className = 'inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-mono-clean font-medium border bg-teal-50 border-teal-200 text-teal-700 dark:bg-teal-950/60 dark:border-teal-800 dark:text-teal-300';
                if (row.name) pill.setAttribute('title', loc.toUpperCase() + ': ' + row.name);
            }
        });

        const cov = document.querySelector('[data-cat-coverage="' + catId + '"]');
        if (cov && typeof data.coverage_done === 'number' && typeof data.coverage_total === 'number') {
            cov.textContent = data.coverage_done + '/' + data.coverage_total + ' ' + langsUnit;
            cov.className = data.coverage_done >= data.coverage_total
                ? 'arc-badge !text-[10px] arc-badge-ok'
                : 'arc-badge !text-[10px] bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300';
        }
    }

    async function translateCategory(catId, targetLocale, force) {
        const row = document.querySelector('[data-cat-row="' + catId + '"]');
        if (!row) return null;
        const url = row.getAttribute('data-cat-translate-url');
        const form = row.querySelector('[data-cat-edit-form="' + catId + '"]');
        const payload = {
            target_locale: targetLocale,
            force: Boolean(force),
        };
        if (form) {
            const n = form.querySelector('[data-cat-src-name]')?.value;
            const s = form.querySelector('[data-cat-src-slug]')?.value;
            const d = form.querySelector('[data-cat-src-desc]')?.value;
            if (n) payload.source_name = n;
            if (s) payload.source_slug = s;
            if (typeof d === 'string') payload.source_description = d;
        }

        const resp = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(payload),
        });
        const data = await resp.json().catch(function () { return { ok: false, message: 'Invalid JSON response' }; });
        if (!resp.ok || !data.ok) {
            throw new Error(data.message || ('HTTP ' + resp.status));
        }
        applyCategoryResponse(catId, data);
        return data;
    }

    // Per-category or per-locale AI button
    document.addEventListener('click', async function (e) {
        const btn = e.target.closest('[data-cat-ai-trigger]');
        if (!btn || btn.disabled) return;
        const catId = btn.getAttribute('data-cat-ai-trigger');
        const targetLocale = btn.getAttribute('data-target-locale') || 'all';
        const force = btn.getAttribute('data-force') === '1';
        const row = document.querySelector('[data-cat-row="' + catId + '"]');
        const catName = row?.getAttribute('data-cat-name') || ('#' + catId);
        const origText = btn.textContent;

        btn.disabled = true;
        btn.textContent = '...';
        setBanner(msgWorking.replace(':name', catName), targetLocale.toUpperCase(), false);

        try {
            const data = await translateCategory(catId, targetLocale, force);
            if (data.translated_count === 0) {
                setBanner(msgSkipped.replace(':name', catName), data.coverage_done + '/' + data.coverage_total, false);
            } else {
                setBanner(
                    msgDoneRow.replace(':name', catName).replace(':count', String(data.translated_count)),
                    (data.provider || 'AI') + ' · ' + data.coverage_done + '/' + data.coverage_total,
                    false
                );
            }
        } catch (err) {
            setBanner(msgErr.replace(':error', err.message || 'Unknown error'), 'ERR', true);
        } finally {
            btn.disabled = false;
            btn.textContent = origText;
        }
    });

    // Top button: Auto-Translate ALL categories sequentially (zero timeouts!)
    const allBtn = document.getElementById('btnTranslateAllCategories');
    if (allBtn) {
        allBtn.addEventListener('click', async function () {
            if (allBtn.disabled) return;
            const rows = Array.from(document.querySelectorAll('[data-cat-row]'));
            if (rows.length === 0) return;
            allBtn.disabled = true;

            let totalTranslated = 0;
            let failedCount = 0;
            for (let i = 0; i < rows.length; i++) {
                const catId = rows[i].getAttribute('data-cat-row');
                const catName = rows[i].getAttribute('data-cat-name') || ('#' + catId);
                setBanner(msgWorking.replace(':name', catName), (i + 1) + '/' + rows.length, false);
                try {
                    const data = await translateCategory(catId, 'all', false);
                    totalTranslated += (data?.translated_count || 0);
                } catch (err) {
                    failedCount++;
                }
            }

            if (failedCount > 0 && totalTranslated === 0) {
                setBanner(msgErr.replace(':error', failedCount + ' category failed'), 'ERR', true);
            } else {
                setBanner(
                    msgDoneAll.replace(':count', String(totalTranslated)).replace(':cats', String(rows.length)),
                    rows.length + '/' + rows.length,
                    false
                );
            }
            allBtn.disabled = false;
        });
    }
})();
</script>
@endsection

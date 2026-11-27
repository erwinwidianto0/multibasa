@extends('layouts.admin')

@section('title', __('admin_guides.cat_page_title'))
@section('page_title', __('admin_guides.cat_page_header'))

@section('admin_content')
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

        <a href="{{ lroute('admin.guides.index') }}" class="arc-btn-secondary !py-2 !px-3.5 !text-xs inline-flex items-center gap-1.5 shrink-0">
            <span>{{ __('admin_guides.back_to_all') }}</span>
        </a>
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
                                @php $enCat = $category->translation('en'); @endphp
                                <tr class="align-top">
                                    <td class="!px-3">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="arc-badge arc-badge-cat-{{ $category->color }}">
                                                {{ $category->name }}
                                            </span>
                                            @if($enCat && trim((string) $enCat->name) !== '')
                                                <span class="arc-badge arc-badge-ok !text-[10px]">EN: {{ $enCat->name }}</span>
                                            @else
                                                <span class="arc-badge !text-[10px] bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">{{ __('admin_guides.badge_id_only') }}</span>
                                            @endif
                                        </div>
                                        @if($category->description)
                                            <p class="text-[11.5px] text-slate-500 dark:text-slate-400 font-normal mt-1 max-w-[210px] leading-relaxed">
                                                {{ $category->localizedDescription(current_locale()) }}
                                            </p>
                                        @endif

                                        {{-- Collapsible Inline Edit Form --}}
                                        <details class="mt-2 group">
                                            <summary class="text-xs font-medium text-teal-700 dark:text-teal-400 hover:underline cursor-pointer list-none inline-flex items-center gap-1">
                                                <span>{{ __('admin_guides.cat_edit_btn') }}</span>
                                            </summary>
                                            <form method="POST" action="{{ lroute('admin.guides.categories.update', $category) }}" class="mt-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-[#0f131c] space-y-3 max-w-md">
                                                @csrf
                                                @method('PUT')
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                                    <div>
                                                        <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('admin_guides.cat_name_short') }}</label>
                                                        <input type="text" name="name" value="{{ $category->name }}" required maxlength="100" class="arc-input !py-1.5 !text-xs">
                                                    </div>
                                                    <div>
                                                        <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('admin_guides.col_slug') }}</label>
                                                        <input type="text" name="slug" value="{{ $category->slug }}" maxlength="120" class="arc-input !py-1.5 !text-xs font-mono-clean">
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
                                                    <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('admin_guides.cat_desc_short') }}</label>
                                                    <input type="text" name="description" value="{{ $category->description }}" maxlength="500" class="arc-input !py-1.5 !text-xs">
                                                </div>
                                                <div class="pt-2 border-t border-slate-200/80 dark:border-slate-800 space-y-2.5">
                                                    <div class="text-[11px] font-medium text-teal-700 dark:text-teal-400">{{ __('admin_guides.cat_en_edit_section') }}</div>
                                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                                        <div>
                                                            <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('admin_guides.cat_en_name') }}</label>
                                                            <input type="text" name="en_name" value="{{ $enCat?->name ?? '' }}" maxlength="120" class="arc-input !py-1.5 !text-xs">
                                                        </div>
                                                        <div>
                                                            <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('admin_guides.cat_en_slug_short') }}</label>
                                                            <input type="text" name="en_slug" value="{{ $enCat?->slug ?? '' }}" maxlength="120" class="arc-input !py-1.5 !text-xs font-mono-clean">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('admin_guides.cat_en_desc') }}</label>
                                                        <input type="text" name="en_description" value="{{ $enCat?->description ?? '' }}" maxlength="500" class="arc-input !py-1.5 !text-xs">
                                                    </div>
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

                                    <td class="!px-3 text-right whitespace-nowrap">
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
@endsection

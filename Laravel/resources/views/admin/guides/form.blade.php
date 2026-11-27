@extends('layouts.admin')

@section('title', $isEdit ? __('admin_guides.form_edit_page_title', ['title' => $guide->title]) : __('admin_guides.form_create_page_title'))
@section('page_title', $isEdit ? __('admin_guides.form_edit_page_header') : __('admin_guides.form_create_page_header'))

@section('admin_content')
@php
    $formAction = $isEdit ? lroute('admin.guides.update', $guide) : lroute('admin.guides.store');
    $currentStatus = old('status', $guide->status ?? \App\Models\Guide::STATUS_DRAFT);
    $currentImagePath = trim((string) old('image_path', $guide->image_path ?? ''));
    $hasCoverImage = $currentImagePath !== '';
    $currentImageUrl = '';
    if ($hasCoverImage) {
        if (array_key_exists($currentImagePath, $presetImages)) {
            $currentImageUrl = asset($currentImagePath);
        } elseif (str_starts_with($currentImagePath, 'guide_media:')) {
            $fn = substr($currentImagePath, strlen('guide_media:'));
            if ($fn !== '') {
                $currentImageUrl = route('media.guides', ['filename' => $fn]);
            }
        } else {
            $currentImageUrl = $guide->resolveImageUrl();
        }
    }
    $currentAvatar = old('author_avatar', $guide->author_avatar ?? 'images/avatars/avatar-1.svg');
    $publishedValue = old('published_at', $guide->published_at ? $guide->published_at->format('Y-m-d\TH:i') : '');
    $docsBase = rtrim(lroute('docs'), '/');
@endphp

<div class="space-y-6" data-arc-guide-editor data-is-edit="{{ $isEdit ? 'true' : 'false' }}">
    {{-- Top Editor Bar --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/80 dark:border-slate-800">
        <div class="min-w-0">
            <a href="{{ lroute('admin.guides.index') }}" class="inline-flex items-center gap-1.5 text-xs text-slate-500 hover:text-slate-900 dark:hover:text-white mb-1.5 transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                <span>{{ __('admin_guides.back_to_all') }}</span>
            </a>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900 dark:text-white">
                    {{ $isEdit ? __('admin_guides.form_edit_heading') : __('admin_guides.form_create_heading') }}
                </h1>
                @if($isEdit)
                    @if($guide->status === \App\Models\Guide::STATUS_PUBLISHED)
                        <span class="arc-badge arc-badge-ok">{{ __('admin_guides.published') }}</span>
                    @else
                        <span class="arc-badge">{{ __('admin_guides.draft') }}</span>
                    @endif
                @endif
            </div>
        </div>

        @if($isEdit)
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @php $dispSlug = $guide->localizedSlug(current_locale()); @endphp
                @if($guide->status === \App\Models\Guide::STATUS_PUBLISHED)
                    <a href="{{ lroute('docs.show', ['slug' => $dispSlug]) }}" data-permalink-link target="_blank" rel="noopener" class="arc-btn-secondary !py-1.5 !px-3.5 !text-xs inline-flex items-center gap-1.5">
                        <span>{{ __('admin_guides.form_view_web') }}</span>
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                        </svg>
                    </a>
                @else
                    <a href="{{ lroute('docs.show', ['slug' => $dispSlug, 'preview' => 1]) }}" target="_blank" rel="noopener" class="arc-btn-secondary !py-1.5 !px-3.5 !text-xs inline-flex items-center gap-1.5">
                        <span>{{ __('admin_guides.form_preview_draft') }}</span>
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </a>
                @endif
            </div>
        @endif
    </div>

    <form method="POST"
          action="{{ $formAction }}"
          enctype="multipart/form-data"
          id="guideEditorForm"
          class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif

        {{-- LEFT COLUMN: Main Writing Canvas (8 Cols) --}}
        <div class="xl:col-span-8 space-y-6 min-w-0">
            {{-- Title & Inline Permalink Card --}}
            <div class="arc-bento-card p-5 sm:p-6 bg-white dark:bg-[#121620] space-y-4">
                <div class="space-y-1.5">
                    <label for="guideTitleInput" class="block text-xs font-medium text-slate-700 dark:text-slate-300">
                        {{ __('admin_guides.form_title_label') }}
                    </label>
                    <input type="text"
                           id="guideTitleInput"
                           name="title"
                           value="{{ old('title', $guide->title) }}"
                           required
                           maxlength="255"
                           placeholder="{{ __('admin_guides.form_title_ph') }}"
                           data-guide-title
                           class="arc-input !text-base sm:!text-lg !py-2.5 font-medium">
                </div>

                {{-- Arc Inline Edit Permalink Slug --}}
                <div class="arc-inline-edit" data-inline-slug data-base-url="{{ $docsBase }}">
                    <span class="text-xs text-slate-500 dark:text-slate-400 shrink-0">Permalink:</span>
                    <span class="text-xs font-mono-clean text-slate-500 dark:text-slate-400 truncate">{{ $docsBase }}/</span>
                    <button type="button"
                            class="arc-inline-edit-trigger font-mono-clean text-xs text-teal-700 dark:text-teal-400"
                            data-slug-display-btn
                            aria-label="{{ __('admin_guides.form_slug_aria') }}">
                        <span data-slug-display>{{ old('slug', $guide->slug ?: __('admin_guides.form_slug_fallback')) }}</span>
                        <svg class="w-3 h-3 opacity-60 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L6.832 19.82a4.5 4.5 0 01-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 011.13-1.897L16.863 4.487z" />
                        </svg>
                    </button>

                    <div class="hidden items-center gap-1.5 flex-1 min-w-[180px]" data-slug-editor-wrap>
                        <input type="text"
                               id="guideSlugInput"
                               name="slug"
                               value="{{ old('slug', $guide->slug) }}"
                               placeholder="panduan-instalasi"
                               aria-label="{{ __('admin_guides.form_slug_input_aria') }}"
                               data-slug-input
                               class="arc-input !py-1 !px-2 !text-xs font-mono-clean flex-1">
                        <button type="button" class="arc-btn-secondary !py-1 !px-2.5 !text-xs" data-slug-done>{{ __('admin_guides.form_slug_done') }}</button>
                    </div>
                </div>

                {{-- Excerpt --}}
                <div class="space-y-1.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                    <div class="flex items-center justify-between gap-2">
                        <label for="guideExcerptInput" class="block text-xs font-medium text-slate-700 dark:text-slate-300">
                            {{ __('admin_guides.form_excerpt_label') }}
                        </label>
                        <span class="text-[11px] text-slate-400 dark:text-slate-500 tabular-nums" data-excerpt-counter>{{ __('admin_guides.form_excerpt_counter') }}</span>
                    </div>
                    <textarea id="guideExcerptInput"
                              name="excerpt"
                              rows="2"
                              required
                              maxlength="600"
                              data-guide-excerpt
                              placeholder="{{ __('admin_guides.form_excerpt_ph') }}"
                              class="arc-input !text-sm leading-relaxed">{{ old('excerpt', $guide->excerpt) }}</textarea>
                </div>
            </div>

            {{-- Arc UI Rich Text Editor --}}
            <div class="arc-bento-card p-5 sm:p-6 bg-white dark:bg-[#121620] space-y-4" data-arc-rte>
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('admin_guides.form_content_heading') }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 font-normal">
                            {!! __('admin_guides.form_content_hint_html') !!}
                        </p>
                    </div>

                    {{-- Arc Tabs for Editor View Modes --}}
                    <div class="arc-tabs" role="tablist" aria-label="{{ __('admin_guides.form_tabs_aria') }}">
                        <button type="button" role="tab" aria-selected="true" class="arc-tab-trigger active" data-rte-tab="visual">{{ __('admin_guides.form_tab_visual') }}</button>
                        <button type="button" role="tab" aria-selected="false" class="arc-tab-trigger" data-rte-tab="html">{{ __('admin_guides.form_tab_html') }}</button>
                        <button type="button" role="tab" aria-selected="false" class="arc-tab-trigger" data-rte-tab="preview">{{ __('admin_guides.form_tab_preview') }}</button>
                    </div>
                </div>

                {{-- Visual Editor Panel --}}
                <div class="arc-rte-shell relative"
                     data-rte-panel="visual"
                     data-upload-url="{{ lroute('admin.guides.upload-image') }}"
                     data-csrf="{{ csrf_token() }}">
                    <input type="file"
                           accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                           class="sr-only"
                           tabindex="-1"
                           data-rte-file-input
                           aria-hidden="true">

                    {{-- Sticky head: formatting toolbar + inline contextual subbars --}}
                    <div class="arc-rte-head">
                    <div class="arc-rte-toolbar" role="toolbar" aria-label="{{ __('admin_guides.rte_toolbar_aria') }}">
                        <div class="arc-rte-toolbar-group">
                            <button type="button" class="arc-rte-btn" data-rte-cmd="undo" title="{{ __('admin_guides.rte_undo_title') }}" aria-label="{{ __('admin_guides.rte_undo') }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" /></svg>
                            </button>
                            <button type="button" class="arc-rte-btn" data-rte-cmd="redo" title="{{ __('admin_guides.rte_redo_title') }}" aria-label="{{ __('admin_guides.rte_redo') }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 15l6-6m0 0l-6-6m6 6H9a6 6 0 000 12h3" /></svg>
                            </button>
                        </div>

                        <span class="arc-rte-divider" aria-hidden="true"></span>

                        <div class="arc-rte-toolbar-group">
                            <button type="button" class="arc-rte-btn" data-rte-block="h2" title="{{ __('admin_guides.rte_h2_title') }}" aria-label="{{ __('admin_guides.rte_h2_aria') }}">H2</button>
                            <button type="button" class="arc-rte-btn" data-rte-block="h3" title="{{ __('admin_guides.rte_h3_title') }}" aria-label="{{ __('admin_guides.rte_h3_aria') }}">H3</button>
                            <button type="button" class="arc-rte-btn" data-rte-block="p" title="{{ __('admin_guides.rte_p_title') }}" aria-label="{{ __('admin_guides.rte_p_aria') }}">P</button>
                        </div>

                        <span class="arc-rte-divider" aria-hidden="true"></span>

                        <div class="arc-rte-toolbar-group">
                            <button type="button" class="arc-rte-btn" data-rte-cmd="bold" title="{{ __('admin_guides.rte_bold_title') }}" aria-label="{{ __('admin_guides.rte_bold') }}"><strong class="font-medium">B</strong></button>
                            <button type="button" class="arc-rte-btn" data-rte-cmd="italic" title="{{ __('admin_guides.rte_italic_title') }}" aria-label="{{ __('admin_guides.rte_italic') }}"><em>I</em></button>
                            <button type="button" class="arc-rte-btn" data-rte-cmd="strikeThrough" title="{{ __('admin_guides.rte_strike_title') }}" aria-label="{{ __('admin_guides.rte_strike') }}"><s>S</s></button>
                            <button type="button" class="arc-rte-btn font-mono-clean" data-rte-inline="code" title="{{ __('admin_guides.rte_code_inline_title') }}" aria-label="{{ __('admin_guides.rte_code_inline') }}">&lt;/&gt;</button>
                            <button type="button" class="arc-rte-btn" data-rte-link title="{{ __('admin_guides.rte_link_title') }}" aria-label="{{ __('admin_guides.rte_link_aria') }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244" /></svg>
                            </button>
                        </div>

                        <span class="arc-rte-divider" aria-hidden="true"></span>

                        <div class="arc-rte-toolbar-group">
                            <button type="button" class="arc-rte-btn" data-rte-cmd="insertUnorderedList" title="{{ __('admin_guides.rte_ul') }}" aria-label="{{ __('admin_guides.rte_ul') }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zM3.75 12h.007v.008H3.75V12zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm-.375 5.25h.007v.008H3.75v-.008zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" /></svg>
                            </button>
                            <button type="button" class="arc-rte-btn" data-rte-cmd="insertOrderedList" title="{{ __('admin_guides.rte_ol') }}" aria-label="{{ __('admin_guides.rte_ol') }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8.242 5.992h12m-12 6.003H20.24m-12 5.999h12M4.117 7.495v-3.75H2.99m1.125 3.75H2.99m1.125 0H5.24m-1.92 2.577a1.125 1.125 0 111.591 1.59l-1.83 1.83h2.16M2.99 15.745h1.125a1.125 1.125 0 010 2.25H3.74m0-.002h.375a1.125 1.125 0 010 2.25H2.99" /></svg>
                            </button>
                            <button type="button" class="arc-rte-btn" data-rte-block="blockquote" title="{{ __('admin_guides.rte_quote') }}" aria-label="{{ __('admin_guides.rte_quote') }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z" /></svg>
                            </button>
                            <button type="button" class="arc-rte-btn" data-rte-insert="pre" title="{{ __('admin_guides.rte_code_block') }}" aria-label="{{ __('admin_guides.rte_code_block') }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17.25 6.75L22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3l-4.5 16.5" /></svg>
                            </button>
                            <button type="button" class="arc-rte-btn" data-rte-insert="hr" title="{{ __('admin_guides.rte_hr') }}" aria-label="{{ __('admin_guides.rte_hr') }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14" /></svg>
                            </button>
                        </div>

                        <span class="arc-rte-divider" aria-hidden="true"></span>

                        {{-- Core Blocks Group --}}
                        <div class="arc-rte-toolbar-group">
                            <button type="button" class="arc-rte-btn" data-rte-open-subbar="image" title="{{ __('admin_guides.rte_img_title') }}" aria-label="{{ __('admin_guides.rte_img_aria') }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" /></svg>
                            </button>
                            <button type="button" class="arc-rte-btn" data-rte-open-subbar="table" title="{{ __('admin_guides.rte_tbl_title') }}" aria-label="{{ __('admin_guides.rte_tbl_aria') }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.375 19.5h17.25m-17.25 0a1.125 1.125 0 01-1.125-1.125M3.375 19.5h7.5c.621 0 1.125-.504 1.125-1.125m-8.625 0V5.625m0 12.75v-1.5c0-.621.504-1.125 1.125-1.125m17.25 2.625a1.125 1.125 0 001.125-1.125M20.625 19.5h-7.5c-.621 0-1.125-.504-1.125-1.125m8.625 0V5.625m0 12.75v-1.5c0-.621-.504-1.125-1.125-1.125m-17.25 0h7.5m-7.5 0V5.625m17.25 8.25h-7.5m7.5 0V5.625m-17.25 0a1.125 1.125 0 011.125-1.125h15a1.125 1.125 0 011.125 1.125M3.375 5.625h7.5m8.625 0h-7.5m0 0v12.75" /></svg>
                            </button>
                            <button type="button" class="arc-rte-btn" data-rte-open-subbar="video" title="{{ __('admin_guides.rte_toolbar_vid') }}" aria-label="{{ __('admin_guides.rte_vid_aria') }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15.91 11.672a.375.375 0 010 .656l-5.603 3.113a.375.375 0 01-.557-.328V8.887c0-.286.307-.466.557-.327l5.603 3.112z" /></svg>
                            </button>
                            <button type="button" class="arc-rte-btn" data-rte-insert="accordion" title="{{ __('admin_guides.rte_toolbar_acc') }}" aria-label="{{ __('admin_guides.rte_slash_acc_title') }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5m15 6l-7.5 7.5-7.5-7.5" /></svg>
                            </button>
                            <button type="button" class="arc-rte-btn" data-rte-open-subbar="button" title="{{ __('admin_guides.rte_toolbar_btn') }}" aria-label="{{ __('admin_guides.rte_toolbar_btn') }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.042 21.672L13.684 16.6m0 0l-2.51 2.225.569-9.47 8.613 4.07-3.69 1.408M13.684 16.6l3.987-1.42M3 13.5a9 9 0 1118 0 9 9 0 01-18 0z" /></svg>
                            </button>
                            <button type="button" class="arc-rte-btn" data-rte-open-subbar="alert" title="{{ __('admin_guides.rte_toolbar_alert') }}" aria-label="{{ __('admin_guides.rte_toolbar_alert') }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" /></svg>
                            </button>
                            <button type="button" class="arc-rte-btn" data-rte-insert="columns-2" title="{{ __('admin_guides.rte_toolbar_cols') }}" aria-label="{{ __('admin_guides.rte_toolbar_cols') }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 4.5v15m6-15v15m-10.875 0h15.75c.621 0 1.125-.504 1.125-1.125V5.625c0-.621-.504-1.125-1.125-1.125H4.125C3.504 4.5 3 5.004 3 5.625v12.75c0 .621.504 1.125 1.125 1.125z" /></svg>
                            </button>
                            <button type="button" class="arc-rte-btn" data-rte-insert="checklist" title="{{ __('admin_guides.rte_toolbar_chk') }}" aria-label="{{ __('admin_guides.rte_toolbar_chk') }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            </button>
                        </div>
                    </div>

                    {{-- 1. Inline Link Subbar --}}
                    <div class="arc-rte-linkbar hidden" role="group" aria-label="{{ __('admin_guides.rte_link_subbar_aria') }}" data-rte-subbar="link" data-rte-float>
                        <div class="flex items-center gap-2 w-full" data-rte-float-link>
                            <svg class="w-4 h-4 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244" /></svg>
                            <input type="text" inputmode="url" placeholder="{{ __('admin_guides.rte_link_ph') }}" class="arc-rte-link-input" data-rte-link-input aria-label="{{ __('admin_guides.rte_link_subbar_aria') }}">
                            <button type="button" class="arc-rte-float-btn active" data-rte-link-apply>{{ __('admin_guides.rte_link_apply') }}</button>
                            <button type="button" class="arc-rte-float-btn arc-rte-float-btn-danger hidden" data-rte-link-unlink>{{ __('admin_guides.rte_link_unlink') }}</button>
                            <button type="button" class="arc-rte-float-btn" data-rte-subbar-cancel>{{ __('admin_common.cancel') }}</button>
                        </div>
                    </div>

                    {{-- 2. Inline Image Subbar --}}
                    <div class="arc-rte-linkbar hidden" role="group" aria-label="{{ __('admin_guides.rte_img_aria') }}" data-rte-subbar="image">
                        <div class="flex flex-wrap items-center gap-2 w-full">
                            <button type="button" class="arc-rte-float-btn active shrink-0 flex items-center gap-1.5" data-rte-image-pick>
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" /></svg>
                                <span>{{ __('admin_guides.rte_img_upload') }}</span>
                            </button>
                            <span class="text-xs text-slate-400">{{ __('admin_guides.rte_img_or') }}</span>
                            <input type="text" inputmode="url" placeholder="{{ __('admin_guides.rte_img_url_ph') }}" class="arc-rte-link-input flex-1 min-w-[200px]" data-rte-image-url aria-label="Image URL">
                            <input type="text" placeholder="{{ __('admin_guides.rte_img_cap_ph') }}" class="arc-rte-link-input w-44 hidden sm:block" data-rte-image-caption aria-label="Caption">
                            <button type="button" class="arc-rte-float-btn active" data-rte-image-apply>{{ __('admin_guides.rte_img_apply') }}</button>
                            <button type="button" class="arc-rte-float-btn" data-rte-subbar-cancel>{{ __('admin_common.cancel') }}</button>
                        </div>
                    </div>

                    {{-- 3. Inline Table Subbar --}}
                    <div class="arc-rte-linkbar hidden" role="group" aria-label="{{ __('admin_guides.rte_tbl_aria') }}" data-rte-subbar="table">
                        <div class="flex flex-wrap items-center gap-2.5 w-full text-xs">
                            <div class="flex items-center gap-1.5 text-slate-700 dark:text-slate-300">
                                <span>{{ __('admin_guides.rte_tbl_rows') }}</span>
                                <input type="number" min="1" max="25" value="3" class="arc-input !w-16 !py-1 !px-2 !text-xs font-mono-clean" data-rte-table-rows aria-label="Rows">
                            </div>
                            <div class="flex items-center gap-1.5 text-slate-700 dark:text-slate-300">
                                <span>{{ __('admin_guides.rte_tbl_cols') }}</span>
                                <input type="number" min="1" max="10" value="3" class="arc-input !w-16 !py-1 !px-2 !text-xs font-mono-clean" data-rte-table-cols aria-label="Columns">
                            </div>
                            <label class="flex items-center gap-1.5 cursor-pointer text-slate-700 dark:text-slate-300 select-none">
                                <input type="checkbox" checked class="arc-checkbox" data-rte-table-header>
                                <span>{{ __('admin_guides.rte_tbl_header') }}</span>
                            </label>
                            <button type="button" class="arc-rte-float-btn active" data-rte-table-apply>{{ __('admin_guides.rte_tbl_apply') }}</button>
                            <button type="button" class="arc-rte-float-btn" data-rte-subbar-cancel>{{ __('admin_common.cancel') }}</button>
                        </div>
                    </div>

                    {{-- 4. Inline Video Embed Subbar --}}
                    <div class="arc-rte-linkbar hidden" role="group" aria-label="{{ __('admin_guides.rte_vid_aria') }}" data-rte-subbar="video">
                        <div class="flex items-center gap-2 w-full">
                            <svg class="w-4 h-4 shrink-0 text-red-500" fill="currentColor" viewBox="0 0 24 24"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                            <input type="text" inputmode="url" placeholder="{{ __('admin_guides.rte_vid_ph') }}" class="arc-rte-link-input" data-rte-video-url aria-label="Video URL">
                            <button type="button" class="arc-rte-float-btn active" data-rte-video-apply>{{ __('admin_guides.rte_vid_apply') }}</button>
                            <button type="button" class="arc-rte-float-btn" data-rte-subbar-cancel>{{ __('admin_common.cancel') }}</button>
                        </div>
                    </div>

                    {{-- 5. Inline CTA Button Subbar --}}
                    <div class="arc-rte-linkbar hidden" role="group" aria-label="{{ __('admin_guides.rte_btn_subbar_aria') }}" data-rte-subbar="button">
                        <div class="flex flex-wrap items-center gap-2 w-full text-xs">
                            <input type="text" placeholder="{{ __('admin_guides.rte_btn_text_ph') }}" value="{{ __('admin_guides.rte_btn_default_text') }}" class="arc-rte-link-input !w-44" data-rte-btn-text aria-label="Button label">
                            <input type="text" inputmode="url" placeholder="{{ __('admin_guides.rte_btn_url_ph') }}" class="arc-rte-link-input flex-1 min-w-[180px]" data-rte-btn-url aria-label="Target URL">
                            <select class="arc-input !py-1 !px-2 !text-xs !w-28" data-rte-btn-style aria-label="{{ __('admin_guides.rte_btn_style_aria') }}">
                                <option value="arc-btn-primary">{{ __('admin_guides.rte_btn_primary') }}</option>
                                <option value="arc-btn-secondary">{{ __('admin_guides.rte_btn_outline') }}</option>
                                <option value="arc-btn-dark">{{ __('admin_guides.rte_btn_dark') }}</option>
                            </select>
                            <select class="arc-input !py-1 !px-2 !text-xs !w-28" data-rte-btn-align aria-label="{{ __('admin_guides.rte_btn_align_aria') }}">
                                <option value="center">{{ __('admin_guides.rte_btn_align_c') }}</option>
                                <option value="left">{{ __('admin_guides.rte_btn_align_l') }}</option>
                                <option value="right">{{ __('admin_guides.rte_btn_align_r') }}</option>
                            </select>
                            <button type="button" class="arc-rte-float-btn active" data-rte-btn-apply>{{ __('admin_guides.rte_btn_apply') }}</button>
                            <button type="button" class="arc-rte-float-btn" data-rte-subbar-cancel>{{ __('admin_common.cancel') }}</button>
                        </div>
                    </div>

                    {{-- 6. Inline Alert Tone Subbar --}}
                    <div class="arc-rte-linkbar hidden" role="group" aria-label="{{ __('admin_guides.rte_alert_tone_aria') }}" data-rte-subbar="alert">
                        <div class="flex items-center gap-2 w-full text-xs">
                            <span class="text-slate-500 dark:text-slate-400">{{ __('admin_guides.rte_alert_tone_prompt') }}</span>
                            <button type="button" class="arc-rte-float-btn text-teal-700 dark:text-teal-400 bg-teal-50 dark:bg-teal-950/40" data-rte-alert-tone="info">{{ __('admin_guides.rte_alert_info') }}</button>
                            <button type="button" class="arc-rte-float-btn text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/40" data-rte-alert-tone="warning">{{ __('admin_guides.rte_alert_warning') }}</button>
                            <button type="button" class="arc-rte-float-btn text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/40" data-rte-alert-tone="success">{{ __('admin_guides.rte_alert_success') }}</button>
                            <button type="button" class="arc-rte-float-btn text-rose-700 dark:text-rose-400 bg-rose-50 dark:bg-rose-950/40" data-rte-alert-tone="danger">{{ __('admin_guides.rte_alert_danger') }}</button>
                            <button type="button" class="arc-rte-float-btn" data-rte-subbar-cancel>{{ __('admin_common.cancel') }}</button>
                        </div>
                    </div>
                    </div>

                    {{-- ContentEditable Canvas + Slash Block Menu --}}
                    <div class="relative">
                        <div class="arc-rte-surface"
                             contenteditable="true"
                             role="textbox"
                             aria-multiline="true"
                             aria-label="{{ __('admin_guides.rte_surface_aria') }}"
                             data-placeholder="{{ __('admin_guides.rte_placeholder') }}"
                             data-rte-surface></div>

                        {{-- Slash Command Menu --}}
                        <div class="arc-rte-slash hidden" role="listbox" aria-label="{{ __('admin_guides.rte_slash_aria') }}" data-rte-slash>
                            <button type="button" role="option" class="arc-rte-slash-item" data-slash-cmd="h2" data-slash-keywords="judul heading h2 bagian section">
                                <span class="arc-rte-slash-mark">H2</span>
                                <span><span class="block font-medium text-xs">{{ __('admin_guides.rte_slash_h2_title') }}</span><span class="block text-[11px] text-slate-500">{{ __('admin_guides.rte_slash_h2_desc') }}</span></span>
                            </button>
                            <button type="button" role="option" class="arc-rte-slash-item" data-slash-cmd="h3" data-slash-keywords="subjudul heading h3 langkah step">
                                <span class="arc-rte-slash-mark">H3</span>
                                <span><span class="block font-medium text-xs">{{ __('admin_guides.rte_slash_h3_title') }}</span><span class="block text-[11px] text-slate-500">{{ __('admin_guides.rte_slash_h3_desc') }}</span></span>
                            </button>
                            <button type="button" role="option" class="arc-rte-slash-item" data-slash-cmd="image" data-slash-keywords="gambar image foto ilustrasi upload berkas">
                                <span class="arc-rte-slash-mark">IMG</span>
                                <span><span class="block font-medium text-xs">{{ __('admin_guides.rte_slash_img_title') }}</span><span class="block text-[11px] text-slate-500">{{ __('admin_guides.rte_slash_img_desc') }}</span></span>
                            </button>
                            <button type="button" role="option" class="arc-rte-slash-item" data-slash-cmd="table" data-slash-keywords="tabel table data kolom baris grid">
                                <span class="arc-rte-slash-mark font-mono-clean">TBL</span>
                                <span><span class="block font-medium text-xs">{{ __('admin_guides.rte_tbl_title') }}</span><span class="block text-[11px] text-slate-500">{{ __('admin_guides.rte_slash_tbl_desc') }}</span></span>
                            </button>
                            <button type="button" role="option" class="arc-rte-slash-item" data-slash-cmd="video" data-slash-keywords="video youtube vimeo embed sematan">
                                <span class="arc-rte-slash-mark font-mono-clean">▶</span>
                                <span><span class="block font-medium text-xs">{{ __('admin_guides.rte_vid_title') }}</span><span class="block text-[11px] text-slate-500">{{ __('admin_guides.rte_slash_vid_desc') }}</span></span>
                            </button>
                            <button type="button" role="option" class="arc-rte-slash-item" data-slash-cmd="accordion" data-slash-keywords="akordeon accordion faq detail buka tutup collapsible">
                                <span class="arc-rte-slash-mark font-mono-clean">FAQ</span>
                                <span><span class="block font-medium text-xs">{{ __('admin_guides.rte_slash_acc_title') }}</span><span class="block text-[11px] text-slate-500">{{ __('admin_guides.rte_slash_acc_desc') }}</span></span>
                            </button>
                            <button type="button" role="option" class="arc-rte-slash-item" data-slash-cmd="button" data-slash-keywords="tombol button cta link aksi tautan">
                                <span class="arc-rte-slash-mark font-mono-clean">[CTA]</span>
                                <span><span class="block font-medium text-xs">{{ __('admin_guides.rte_slash_btn_title') }}</span><span class="block text-[11px] text-slate-500">{{ __('admin_guides.rte_slash_btn_desc') }}</span></span>
                            </button>
                            <button type="button" role="option" class="arc-rte-slash-item" data-slash-cmd="callout" data-slash-keywords="kiat penting callout tips info catatan">
                                <span class="arc-rte-slash-mark">i</span>
                                <span><span class="block font-medium text-xs">{{ __('admin_guides.rte_slash_cal_title') }}</span><span class="block text-[11px] text-slate-500">{{ __('admin_guides.rte_slash_cal_desc') }}</span></span>
                            </button>
                            <button type="button" role="option" class="arc-rte-slash-item" data-slash-cmd="alert-warning" data-slash-keywords="peringatan warning catatan penting perhatian">
                                <span class="arc-rte-slash-mark text-amber-600">!</span>
                                <span><span class="block font-medium text-xs">{{ __('admin_guides.rte_slash_warn_title') }}</span><span class="block text-[11px] text-slate-500">{{ __('admin_guides.rte_slash_warn_desc') }}</span></span>
                            </button>
                            <button type="button" role="option" class="arc-rte-slash-item" data-slash-cmd="alert-danger" data-slash-keywords="bahaya danger larangan peringatan keras stop">
                                <span class="arc-rte-slash-mark text-rose-600">⚠</span>
                                <span><span class="block font-medium text-xs">{{ __('admin_guides.rte_slash_danger_title') }}</span><span class="block text-[11px] text-slate-500">{{ __('admin_guides.rte_slash_danger_desc') }}</span></span>
                            </button>
                            <button type="button" role="option" class="arc-rte-slash-item" data-slash-cmd="columns-2" data-slash-keywords="kolom columns grid dua perbandingan layout">
                                <span class="arc-rte-slash-mark font-mono-clean">||</span>
                                <span><span class="block font-medium text-xs">{{ __('admin_guides.rte_slash_col_title') }}</span><span class="block text-[11px] text-slate-500">{{ __('admin_guides.rte_slash_col_desc') }}</span></span>
                            </button>
                            <button type="button" role="option" class="arc-rte-slash-item" data-slash-cmd="checklist" data-slash-keywords="checklist todo tugas periksa daftar centang">
                                <span class="arc-rte-slash-mark font-mono-clean">☑</span>
                                <span><span class="block font-medium text-xs">{{ __('admin_guides.rte_slash_chk_title') }}</span><span class="block text-[11px] text-slate-500">{{ __('admin_guides.rte_slash_chk_desc') }}</span></span>
                            </button>
                            <button type="button" role="option" class="arc-rte-slash-item" data-slash-cmd="ul" data-slash-keywords="daftar poin bullet list">
                                <span class="arc-rte-slash-mark">•</span>
                                <span><span class="block font-medium text-xs">{{ __('admin_guides.rte_ul') }}</span><span class="block text-[11px] text-slate-500">{{ __('admin_guides.rte_slash_ul_desc') }}</span></span>
                            </button>
                            <button type="button" role="option" class="arc-rte-slash-item" data-slash-cmd="ol" data-slash-keywords="daftar nomor angka ordered list">
                                <span class="arc-rte-slash-mark">1.</span>
                                <span><span class="block font-medium text-xs">{{ __('admin_guides.rte_ol') }}</span><span class="block text-[11px] text-slate-500">{{ __('admin_guides.rte_slash_ol_desc') }}</span></span>
                            </button>
                            <button type="button" role="option" class="arc-rte-slash-item" data-slash-cmd="pre" data-slash-keywords="kode code snippet nginx php">
                                <span class="arc-rte-slash-mark font-mono-clean">&lt;/&gt;</span>
                                <span><span class="block font-medium text-xs">{{ __('admin_guides.rte_code_block') }}</span><span class="block text-[11px] text-slate-500">{{ __('admin_guides.rte_slash_code_desc') }}</span></span>
                            </button>
                            <button type="button" role="option" class="arc-rte-slash-item" data-slash-cmd="blockquote" data-slash-keywords="kutipan quote catatan cite">
                                <span class="arc-rte-slash-mark">“</span>
                                <span><span class="block font-medium text-xs">{{ __('admin_guides.rte_quote') }}</span><span class="block text-[11px] text-slate-500">{{ __('admin_guides.rte_slash_quote_desc') }}</span></span>
                            </button>
                            <button type="button" role="option" class="arc-rte-slash-item" data-slash-cmd="hr" data-slash-keywords="garis pemisah divider hr batas">
                                <span class="arc-rte-slash-mark font-mono-clean">---</span>
                                <span><span class="block font-medium text-xs">{{ __('admin_guides.rte_hr') }}</span><span class="block text-[11px] text-slate-500">{{ __('admin_guides.rte_slash_hr_desc') }}</span></span>
                            </button>
                            <button type="button" role="option" class="arc-rte-slash-item" data-slash-cmd="spacer" data-slash-keywords="jarak spacer jeda spasi kosong">
                                <span class="arc-rte-slash-mark font-mono-clean">↕</span>
                                <span><span class="block font-medium text-xs">{{ __('admin_guides.rte_slash_sp_title') }}</span><span class="block text-[11px] text-slate-500">{{ __('admin_guides.rte_slash_sp_desc') }}</span></span>
                            </button>
                        </div>
                    </div>

                    {{-- Status Bar --}}
                    <div class="arc-rte-status">
                        <span class="tabular-nums" data-rte-stats>{{ __('admin_guides.rte_stats_default') }}</span>
                        <span class="sr-only" role="status" aria-live="polite" data-rte-live></span>
                        <span class="hidden sm:inline text-slate-400">{{ __('admin_guides.rte_shortcuts') }}</span>
                    </div>
                </div>

                {{-- Raw HTML Source Panel --}}
                <div class="hidden space-y-2" data-rte-panel="html">
                    <textarea id="guideContentHtmlInput"
                              name="content_html"
                              rows="16"
                              data-rte-source
                              class="arc-input font-mono-clean !text-xs leading-relaxed">{{ old('content_html', $guide->content_html ?: '<p></p>') }}</textarea>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        {{ __('admin_guides.form_html_note') }}
                    </p>
                </div>

                {{-- Live Reader Preview Panel --}}
                <div class="hidden rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/40 dark:bg-[#0e121a] p-6 sm:p-8 space-y-5" data-rte-panel="preview">
                    <div class="space-y-2 border-b border-slate-200/70 dark:border-slate-800 pb-4">
                        <h3 class="text-2xl font-medium tracking-tight text-slate-900 dark:text-white" data-preview-title>{{ $guide->title ?: __('admin_guides.form_preview_placeholder') }}</h3>
                        <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed" data-preview-excerpt>{{ $guide->excerpt }}</p>
                    </div>
                    <div class="arc-blog-reader-body space-y-4" data-rte-preview></div>
                </div>
            </div>

            {{-- English Translation Card (/en/docs) --}}
            @php
                $enTrans = $enTranslation ?? ($guide->translation('en') ?? new \App\Models\GuideTranslation(['locale' => 'en']));
                $hasEnComplete = $guide->exists ? $guide->hasCompleteTranslation('en') : false;
            @endphp
            <details class="arc-bento-card p-5 sm:p-6 bg-white dark:bg-[#121620] space-y-4" {{ $hasEnComplete || old('en_title') ? 'open' : '' }}>
                <summary class="cursor-pointer flex flex-wrap items-center justify-between gap-3 list-none">
                    <div>
                        <h2 class="text-base font-medium text-slate-900 dark:text-white flex items-center gap-2">
                            <span>{!! __('admin_guides.form_en_heading_html') !!}</span>
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5">
                            {!! __('admin_guides.form_en_sub_html') !!}
                        </p>
                    </div>
                    <span class="arc-badge {{ $hasEnComplete ? 'arc-badge-ok' : 'arc-badge-accent' }} shrink-0">
                        {{ $hasEnComplete ? __('admin_guides.form_en_badge_ready') : __('admin_guides.form_en_badge_todo') }}
                    </span>
                </summary>

                <div class="pt-4 border-t border-slate-100 dark:border-slate-800 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label for="enTitleInput" class="block text-xs font-medium text-slate-700 dark:text-slate-300">English Title</label>
                            <input type="text"
                                   id="enTitleInput"
                                   name="en_title"
                                   value="{{ old('en_title', $enTrans->title ?? '') }}"
                                   maxlength="200"
                                   placeholder="e.g. Install MultiBasa in 5 Minutes"
                                   class="arc-input !text-xs">
                        </div>

                        <div class="space-y-1.5">
                            <label for="enSlugInput" class="block text-xs font-medium text-slate-700 dark:text-slate-300">English URL Slug (optional)</label>
                            <input type="text"
                                   id="enSlugInput"
                                   name="en_slug"
                                   value="{{ old('en_slug', $enTrans->slug ?? '') }}"
                                   maxlength="200"
                                   placeholder="e.g. installation-quickstart"
                                   class="arc-input !text-xs font-mono-clean">
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label for="enExcerptInput" class="block text-xs font-medium text-slate-700 dark:text-slate-300">English Excerpt / Summary</label>
                        <textarea id="enExcerptInput"
                                  name="en_excerpt"
                                  rows="2"
                                  maxlength="600"
                                  placeholder="Short English summary shown on cards and feed."
                                  class="arc-input !text-xs">{{ old('en_excerpt', $enTrans->excerpt ?? '') }}</textarea>
                    </div>

                    <div class="space-y-1.5">
                        <label for="enContentHtmlInput" class="block text-xs font-medium text-slate-700 dark:text-slate-300">English Content (HTML)</label>
                        <textarea id="enContentHtmlInput"
                                  name="en_content_html"
                                  rows="12"
                                  placeholder="<h2 id='overview'>Overview</h2><p>Write the English guide HTML here...</p>"
                                  class="arc-input font-mono-clean !text-xs leading-relaxed">{{ old('en_content_html', $enTrans->content_html ?? '') }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label for="enAuthorRoleInput" class="block text-xs font-medium text-slate-700 dark:text-slate-300">English Author Role</label>
                            <input type="text" id="enAuthorRoleInput" name="en_author_role" value="{{ old('en_author_role', $enTrans->author_role ?? '') }}" maxlength="120" placeholder="e.g. Core Plugin Architect" class="arc-input !text-xs">
                        </div>

                        <div class="space-y-1.5">
                            <label for="enImageAltInput" class="block text-xs font-medium text-slate-700 dark:text-slate-300">English Cover Alt Text</label>
                            <input type="text" id="enImageAltInput" name="en_image_alt" value="{{ old('en_image_alt', $enTrans->image_alt ?? '') }}" maxlength="200" placeholder="Descriptive English image alt text" class="arc-input !text-xs">
                        </div>

                        <div class="space-y-1.5">
                            <label for="enMetaTitleInput" class="block text-xs font-medium text-slate-700 dark:text-slate-300">English Meta Title</label>
                            <input type="text" id="enMetaTitleInput" name="en_meta_title" value="{{ old('en_meta_title', $enTrans->meta_title ?? '') }}" maxlength="200" placeholder="Custom SEO title for /en/docs/..." class="arc-input !text-xs">
                        </div>

                        <div class="space-y-1.5">
                            <label for="enFocusKeywordsInput" class="block text-xs font-medium text-slate-700 dark:text-slate-300">English Focus Keywords</label>
                            <input type="text" id="enFocusKeywordsInput" name="en_focus_keywords" value="{{ old('en_focus_keywords', $enTrans->focus_keywords ?? '') }}" maxlength="255" placeholder="wordpress translation plugin, byok ai" class="arc-input !text-xs">
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label for="enMetaDescInput" class="block text-xs font-medium text-slate-700 dark:text-slate-300">English Meta Description</label>
                        <textarea id="enMetaDescInput" name="en_meta_description" rows="2" maxlength="320" placeholder="Recommended under 160 characters for Google EN SERP." class="arc-input !text-xs">{{ old('en_meta_description', $enTrans->meta_description ?? '') }}</textarea>
                    </div>
                </div>
            </details>

            {{-- SEO & Google SERP Snippet Preview Card --}}
            @php
                $seoScore = (int) ($seoAnalysis['score'] ?? $guide->seo_score ?? 0);
                $seoGradeClass = $seoScore >= 80 ? 'arc-badge-ok' : ($seoScore >= 50 ? 'arc-badge-accent' : 'arc-badge-err');
                $seoChecks = $seoAnalysis['checks'] ?? [];
                $linkSuggestions = $internalLinkSuggestions ?? [];
            @endphp
            <div class="arc-bento-card p-5 sm:p-6 bg-white dark:bg-[#121620] space-y-5" data-seo-box>
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('admin_guides.form_seo_heading') }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5">
                            {{ __('admin_guides.form_seo_sub') }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="arc-badge {{ $seoGradeClass }} tabular-nums" data-seo-live-score>
                            {{ __('admin_guides.form_seo_score_badge', ['score' => $seoScore]) }}
                        </span>
                    </div>
                </div>

                {{-- Google SERP Snippet Preview --}}
                <div class="p-4 rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-[#0f131c] space-y-1">
                    <div class="text-xs text-slate-500 dark:text-slate-400 font-mono-clean truncate" data-seo-preview-url>
                        {{ $docsBase }}/{{ old('slug', $guide->slug ?: 'slug-panduan') }}
                    </div>
                    <div class="text-base font-medium text-teal-800 dark:text-teal-400 leading-snug line-clamp-1" data-seo-preview-title>
                        {{ old('meta_title', $guide->meta_title ?: ($guide->title ?: __('admin_guides.form_seo_preview_title_ph'))) }}
                    </div>
                    <div class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed line-clamp-2" data-seo-preview-desc>
                        {{ old('meta_description', $guide->meta_description ?: ($guide->excerpt ?: __('admin_guides.form_seo_preview_desc_ph'))) }}
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4">
                    <div class="space-y-1.5">
                        <label for="focusKeywordsInput" class="block text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_guides.form_seo_kw_label') }}</label>
                        <input type="text"
                               id="focusKeywordsInput"
                               name="focus_keywords"
                               value="{{ old('focus_keywords', $guide->focus_keywords) }}"
                               maxlength="255"
                               placeholder="{{ __('admin_guides.form_seo_kw_ph') }}"
                               class="arc-input !text-xs">
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <label for="metaTitleInput" class="block text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_guides.form_seo_title_label') }}</label>
                            <span class="text-[11px] text-slate-400 tabular-nums" data-seo-title-count>{{ __('admin_guides.form_seo_title_count') }}</span>
                        </div>
                        <input type="text"
                               id="metaTitleInput"
                               name="meta_title"
                               value="{{ old('meta_title', $guide->meta_title) }}"
                               maxlength="255"
                               data-seo-title
                               placeholder="{{ __('admin_guides.form_seo_title_ph') }}"
                               class="arc-input !text-xs">
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <label for="metaDescInput" class="block text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_guides.form_seo_desc_label') }}</label>
                            <span class="text-[11px] text-slate-400 tabular-nums" data-seo-desc-count>{{ __('admin_guides.form_seo_desc_count') }}</span>
                        </div>
                        <textarea id="metaDescInput"
                                  name="meta_description"
                                  rows="2"
                                  maxlength="500"
                                  data-seo-desc
                                  placeholder="{{ __('admin_guides.form_seo_desc_ph') }}"
                                  class="arc-input !text-xs">{{ old('meta_description', $guide->meta_description) }}</textarea>
                    </div>

                    {{-- Advanced Robots, Canonical & Per-Guide Schema Type --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="space-y-1.5">
                            <label for="seoRobotsSelect" class="block text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_guides.form_seo_robots_label') }}</label>
                            @php $currGuideRobots = old('seo_robots', $guide->seo_robots ?? ''); @endphp
                            <select id="seoRobotsSelect" name="seo_robots" class="arc-input !text-xs">
                                <option value="">{{ __('admin_guides.form_seo_robots_global') }}</option>
                                <option value="index, follow" {{ $currGuideRobots === 'index, follow' ? 'selected' : '' }}>index, follow</option>
                                <option value="noindex, follow" {{ $currGuideRobots === 'noindex, follow' ? 'selected' : '' }}>noindex, follow</option>
                                <option value="noindex, nofollow" {{ $currGuideRobots === 'noindex, nofollow' ? 'selected' : '' }}>noindex, nofollow</option>
                                <option value="index, follow, noarchive" {{ $currGuideRobots === 'index, follow, noarchive' ? 'selected' : '' }}>index, follow, noarchive</option>
                            </select>
                        </div>

                        <div class="space-y-1.5">
                            <label for="schemaTypeSelect" class="block text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_guides.form_seo_schema_label') }}</label>
                            @php $currSchema = old('schema_type', $guide->schema_type ?: 'TechArticle'); @endphp
                            <select id="schemaTypeSelect" name="schema_type" class="arc-input !text-xs">
                                @foreach(['TechArticle', 'Article', 'HowTo', 'FAQPage', 'VideoObject'] as $stype)
                                    <option value="{{ $stype }}" {{ $currSchema === $stype ? 'selected' : '' }}>{{ $stype }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-1.5">
                            <label for="canonicalUrlInput" class="block text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_guides.form_seo_canonical') }}</label>
                            <input type="url" id="canonicalUrlInput" name="canonical_url"
                                   value="{{ old('canonical_url', $guide->canonical_url) }}"
                                   placeholder="{{ __('admin_guides.form_seo_canonical_ph') }}"
                                   class="arc-input !text-xs font-mono-clean">
                        </div>
                    </div>

                    {{-- Per-Guide Social OG Overrides --}}
                    <details class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/30 p-3.5">
                        <summary class="cursor-pointer text-xs font-medium text-slate-900 dark:text-white">
                            {{ __('admin_guides.form_seo_og_summary') }}
                        </summary>
                        <div class="mt-3 pt-3 border-t border-slate-200/70 dark:border-slate-800 grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="ogTitleInput" class="block text-[11px] font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('admin_guides.form_seo_og_title') }}</label>
                                <input type="text" id="ogTitleInput" name="og_title" value="{{ old('og_title', $guide->og_title) }}" class="arc-input !text-xs" placeholder="{{ __('admin_guides.form_seo_og_title_ph') }}">
                            </div>
                            <div>
                                <label for="ogImageInput" class="block text-[11px] font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('admin_guides.form_seo_og_img') }}</label>
                                <input type="text" id="ogImageInput" name="og_image" value="{{ old('og_image', $guide->og_image) }}" class="arc-input !text-xs font-mono-clean" placeholder="{{ __('admin_guides.form_seo_og_img_ph') }}">
                            </div>
                            <div class="sm:col-span-2">
                                <label for="ogDescInput" class="block text-[11px] font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('admin_guides.form_seo_og_desc') }}</label>
                                <textarea id="ogDescInput" name="og_description" rows="2" class="arc-input !text-xs" placeholder="{{ __('admin_guides.form_seo_og_desc_ph') }}">{{ old('og_description', $guide->og_description) }}</textarea>
                            </div>
                        </div>
                    </details>

                    @if(!empty($seoChecks))
                        <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/30 p-3.5 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-medium text-slate-900 dark:text-white">{{ __('admin_guides.form_seo_checks_head') }}</span>
                                <span class="text-[11px] font-mono-clean text-slate-500 dark:text-slate-400 tabular-nums" data-seo-checks-ratio>
                                    {{ __('admin_guides.form_seo_checks_ratio', ['passed' => count(array_filter($seoChecks, fn ($c) => $c['passed'])), 'total' => count($seoChecks)]) }}
                                </span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2" data-seo-checks-grid>
                                @foreach($seoChecks as $chk)
                                    <div class="flex items-start gap-2 text-[11px] p-2 rounded-lg border border-slate-200/70 dark:border-slate-800 bg-white/80 dark:bg-[#121620]" data-seo-check="{{ $chk['key'] }}">
                                        <span class="mt-0.5 font-bold {{ $chk['passed'] ? 'text-teal-700 dark:text-teal-400' : 'text-rose-600 dark:text-rose-400' }}" data-check-icon>
                                            {{ $chk['passed'] ? '✓' : '✕' }}
                                        </span>
                                        <span class="text-slate-700 dark:text-slate-300" data-check-label>{{ $chk['label'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if(!empty($linkSuggestions))
                        <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/30 p-3.5 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <div class="text-xs font-medium text-slate-900 dark:text-white">{{ __('admin_guides.form_seo_link_sug') }}</div>
                                <span class="text-[10px] text-slate-400">{{ __('admin_guides.form_seo_link_copy_hint') }}</span>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                @foreach($linkSuggestions as $sug)
                                    <button type="button"
                                            data-copy-url="{{ $sug['url'] }}"
                                            data-orig-label="+ {{ \Illuminate\Support\Str::limit($sug['title'], 36) }}"
                                            onclick="(function(b){var u=b.getAttribute('data-copy-url');if(navigator.clipboard){navigator.clipboard.writeText(u);}b.textContent=@js(__('admin_guides.form_seo_copied'))+u;setTimeout(function(){b.textContent=b.getAttribute('data-orig-label');},1800);})(this);"
                                            class="arc-btn-secondary !py-1 !px-2.5 !text-[11px]"
                                            title="{{ $sug['reason'] }}">
                                        + {{ \Illuminate\Support\Str::limit($sug['title'], 36) }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- RIGHT COLUMN: Sidebar Meta Boxes (4 Cols) --}}
        <div class="xl:col-span-4 space-y-5 min-w-0">
            {{-- 1. Publish Box --}}
            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-4">
                <div class="pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h2 class="text-sm font-medium text-slate-900 dark:text-white">{{ __('admin_guides.form_pub_heading') }}</h2>
                </div>

                <div class="space-y-3.5">
                    <div class="space-y-1.5">
                        <label for="guideStatusSelect" class="block text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_guides.form_status_label') }}</label>
                        <select id="guideStatusSelect" name="status" class="arc-input !text-xs">
                            <option value="draft" {{ $currentStatus === 'draft' ? 'selected' : '' }}>{{ __('admin_guides.form_status_draft') }}</option>
                            <option value="published" {{ $currentStatus === 'published' ? 'selected' : '' }}>{{ __('admin_guides.form_status_pub') }}</option>
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label for="guidePublishedAt" class="block text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_guides.form_published_at_label') }}</label>
                        <input type="datetime-local"
                               id="guidePublishedAt"
                               name="published_at"
                               value="{{ $publishedValue }}"
                               class="arc-input !text-xs font-mono-clean">
                        <p class="text-[11px] text-slate-400">{{ __('admin_guides.form_published_at_help') }}</p>
                    </div>

                    <label class="flex items-start gap-2.5 pt-1 cursor-pointer select-none">
                        <input type="checkbox"
                               name="is_featured"
                               value="1"
                               {{ old('is_featured', $guide->is_featured) ? 'checked' : '' }}
                               class="arc-checkbox mt-0.5">
                        <span class="text-xs leading-snug">
                            <span class="block font-medium text-slate-800 dark:text-slate-200">{{ __('admin_guides.form_featured_title') }}</span>
                            <span class="block text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ __('admin_guides.form_featured_sub') }}</span>
                        </span>
                    </label>
                </div>

                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-col gap-2">
                    @if($isEdit && $guide->status === \App\Models\Guide::STATUS_PUBLISHED)
                        <button type="submit" name="submit_action" value="update" data-publish-primary-btn class="arc-btn-primary w-full !py-2.5 !text-xs justify-center">
                            {{ __('admin_guides.form_update_btn') }}
                        </button>
                    @else
                        <button type="submit" name="submit_action" value="publish" data-publish-primary-btn class="arc-btn-primary w-full !py-2.5 !text-xs justify-center">
                            {{ __('admin_guides.form_pub_btn') }}
                        </button>
                    @endif
                    <button type="submit" name="submit_action" value="save_draft" class="arc-btn-secondary w-full !py-2 !text-xs justify-center">
                        {{ __('admin_guides.form_save_draft') }}
                    </button>
                </div>
            </div>

            {{-- 2. Category Box with Inline Quick-Add --}}
            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3.5" data-quick-category-box>
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h2 class="text-sm font-medium text-slate-900 dark:text-white">{{ __('admin_guides.form_cat_heading') }}</h2>
                    <a href="{{ lroute('admin.guides.categories') }}" class="text-xs text-teal-700 dark:text-teal-400 hover:underline">{{ __('admin_guides.form_cat_manage') }}</a>
                </div>

                <div class="space-y-1.5">
                    <label for="guideCategorySelect" class="sr-only">{{ __('admin_guides.form_cat_select_aria') }}</label>
                    <select id="guideCategorySelect" name="guide_category_id" class="arc-input !text-xs" data-category-select>
                        <option value="">{{ __('admin_guides.uncategorized') }}</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ (string) old('guide_category_id', $guide->guide_category_id) === (string) $cat->id ? 'selected' : '' }}>
                                {{ $cat->localizedName() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <button type="button" class="text-xs font-medium text-teal-700 dark:text-teal-400 hover:underline" data-quick-cat-toggle>
                        {{ __('admin_guides.form_qcat_toggle') }}
                    </button>
                    <div class="hidden mt-3 p-3 rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-[#0f131c] space-y-2.5"
                         data-quick-cat-panel
                         data-quick-cat-url="{{ lroute('admin.guides.categories.store') }}">
                        <input type="text" placeholder="{{ __('admin_guides.form_qcat_ph') }}" class="arc-input !py-1.5 !text-xs" data-quick-cat-name aria-label="{{ __('admin_guides.form_qcat_name_aria') }}">
                        <div class="flex items-center gap-2">
                            <select class="arc-input !py-1.5 !text-xs flex-1" data-quick-cat-color aria-label="{{ __('admin_guides.form_qcat_color_aria') }}">
                                @foreach($categoryColors as $ckey => $clabel)
                                    <option value="{{ $ckey }}">{{ $clabel }}</option>
                                @endforeach
                            </select>
                            <button type="button" class="arc-btn-secondary !py-1.5 !px-3 !text-xs shrink-0" data-quick-cat-submit>{{ __('admin_guides.form_qcat_add') }}</button>
                        </div>
                        <p class="hidden text-[11px] text-rose-600 dark:text-rose-400" data-quick-cat-error></p>
                    </div>
                </div>
            </div>

            {{-- 3. Cover Thumbnail Box --}}
            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3.5"
                 data-arc-cover-picker
                 data-upload-url="{{ lroute('admin.guides.upload-image') }}">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h2 class="text-sm font-medium text-slate-900 dark:text-white">{{ __('admin_guides.form_cover_heading') }}</h2>
                    <button type="button"
                            class="{{ $hasCoverImage ? '' : 'hidden' }} text-xs text-rose-600 dark:text-rose-400 hover:underline"
                            data-cover-remove-btn>
                        {{ __('admin_common.delete') }}
                    </button>
                </div>

                {{-- Live Preview --}}
                <div class="{{ $hasCoverImage ? '' : 'hidden' }} overflow-hidden rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50 dark:bg-[#0f131c] aspect-[16/9] flex items-center justify-center"
                     data-cover-preview-wrap>
                    <img @if($hasCoverImage) src="{{ $currentImageUrl }}" @endif
                         alt="{{ old('image_alt', $guide->image_alt ?: __('admin_guides.form_cover_preview_alt')) }}"
                         data-cover-preview
                         class="w-full h-full object-cover">
                </div>

                <input type="hidden" name="image_path" value="{{ $currentImagePath }}" data-cover-path-input>

                {{-- Arc File Dropzone --}}
                <div class="arc-dropzone relative" data-arc-dropzone tabindex="0" role="button" aria-label="{{ __('admin_guides.form_cover_aria') }}">
                    <input type="file" name="image_file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="sr-only" tabindex="-1" data-dropzone-input>
                    <svg class="w-5 h-5 text-slate-400 mx-auto mb-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                    </svg>
                    <div class="text-xs font-medium text-slate-800 dark:text-slate-200" data-dropzone-label>{{ $hasCoverImage ? __('admin_guides.form_cover_change') : __('admin_guides.form_cover_upload') }}</div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ __('admin_guides.form_cover_hint') }}</div>
                </div>
                <p class="hidden text-[11px] text-rose-600 dark:text-rose-400" role="alert" data-dropzone-error></p>

                <div class="space-y-1.5 pt-1">
                    <label for="guideImageAlt" class="block text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_guides.form_cover_alt_label') }}</label>
                    <input type="text"
                           id="guideImageAlt"
                           name="image_alt"
                           value="{{ old('image_alt', $guide->image_alt) }}"
                           maxlength="255"
                           placeholder="{{ __('admin_guides.form_cover_alt_ph') }}"
                           class="arc-input !text-xs">
                </div>
            </div>

            {{-- 4. Author & Read Time Box --}}
            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3.5">
                <div class="pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h2 class="text-sm font-medium text-slate-900 dark:text-white">{{ __('admin_guides.form_author_heading') }}</h2>
                </div>

                <div class="space-y-3">
                    <div class="space-y-1.5">
                        <label for="guideAuthorName" class="block text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_guides.form_author_name') }}</label>
                        <input type="text" id="guideAuthorName" name="author_name" value="{{ old('author_name', $guide->author_name) }}" maxlength="150" class="arc-input !text-xs">
                    </div>

                    <div class="space-y-1.5">
                        <label for="guideAuthorRole" class="block text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_guides.form_author_role') }}</label>
                        <input type="text" id="guideAuthorRole" name="author_role" value="{{ old('author_role', $guide->author_role) }}" maxlength="150" placeholder="{{ __('admin_guides.form_author_role_ph') }}" class="arc-input !text-xs">
                    </div>

                    <div class="space-y-1.5">
                        <span class="block text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_guides.form_author_avatar') }}</span>
                        <div class="flex items-center gap-2">
                            @foreach($presetAvatars as $avatarPath => $avatarLabel)
                                <label class="relative inline-block cursor-pointer">
                                    <input type="radio" name="author_avatar" value="{{ $avatarPath }}" {{ $currentAvatar === $avatarPath ? 'checked' : '' }} class="sr-only peer">
                                    <img src="{{ asset($avatarPath) }}"
                                         alt="{{ $avatarLabel }}"
                                         width="34"
                                         height="34"
                                         class="w-9 h-9 rounded-full border-2 border-transparent peer-checked:border-teal-600 dark:peer-checked:border-teal-400 p-0.5 transition-all">
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <label for="guideReadTime" class="block text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_guides.form_read_label') }}</label>
                            <button type="button" class="text-[11px] text-teal-700 dark:text-teal-400 hover:underline" data-readtime-auto>{{ __('admin_guides.form_read_auto') }}</button>
                        </div>
                        <input type="number"
                               id="guideReadTime"
                               name="read_time"
                               min="1"
                               max="120"
                               value="{{ old('read_time', $guide->read_time ?: 4) }}"
                               data-readtime-input
                               class="arc-input !text-xs tabular-nums">
                    </div>
                </div>
            </div>

            {{-- 5. Trash Action Card (Only on Edit) --}}
            @if($isEdit)
                <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3">
                    <h2 class="text-sm font-medium text-slate-900 dark:text-white">{{ __('admin_guides.form_archive_heading') }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal leading-relaxed">
                        {{ __('admin_guides.form_archive_desc') }}
                    </p>
                    <div class="pt-1 flex flex-wrap items-center gap-2">
                        <button type="submit" form="duplicateGuideForm" class="arc-btn-secondary !py-1.5 !px-3 !text-xs whitespace-nowrap">
                            {{ __('admin_guides.form_duplicate_btn') }}
                        </button>
                        <div data-confirm-morph
                             data-confirm-form="deleteGuideForm"
                             data-confirm-prompt="{{ __('admin_guides.form_trash_prompt') }}"
                             data-confirm-yes="{{ __('admin_guides.trash_yes') }}"
                             data-confirm-cancel="{{ __('admin_common.cancel') }}">
                            <button type="button" class="arc-btn-danger !py-1.5 !px-3 !text-xs whitespace-nowrap" data-confirm-trigger>
                                {{ __('admin_guides.trash_btn') }}
                            </button>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </form>

    @if($isEdit)
        <form id="duplicateGuideForm" method="POST" action="{{ lroute('admin.guides.duplicate', $guide) }}" class="hidden">@csrf</form>
        <form id="deleteGuideForm" method="POST" action="{{ lroute('admin.guides.destroy', $guide) }}" class="hidden">@csrf @method('DELETE')</form>
    @endif
</div>

<script>
(function() {
    var seoBox = document.querySelector('[data-seo-box]');
    if (!seoBox) return;

    var form = seoBox.closest('form');
    if (!form) return;

    var scoreBadge = seoBox.querySelector('[data-seo-live-score]');
    var ratioEl = seoBox.querySelector('[data-seo-checks-ratio]');
    var titleEl = form.querySelector('[name="title"]');
    var slugEl = form.querySelector('[name="slug"]');
    var excerptEl = form.querySelector('[name="excerpt"]');
    var contentEl = form.querySelector('[name="content_html"]');
    var kwEl = form.querySelector('[name="focus_keywords"]');
    var metaTitleEl = form.querySelector('[name="meta_title"]');
    var metaDescEl = form.querySelector('[name="meta_description"]');
    var imgAltEl = form.querySelector('[name="image_alt"]');
    var rteSurface = form.querySelector('.arc-rte-surface');

    var seoLabels = {
        has_focus_keyword: @json(__('admin_guides.seo_chk_kw')),
        kw_in_title: @json(__('admin_guides.seo_chk_title')),
        kw_in_desc: @json(__('admin_guides.seo_chk_desc')),
        kw_in_slug: @json(__('admin_guides.seo_chk_slug')),
        kw_in_intro: @json(__('admin_guides.seo_chk_intro')),
        kw_in_headings: @json(__('admin_guides.seo_chk_head')),
        kw_in_img_alt: @json(__('admin_guides.seo_chk_img')),
        title_length_tpl: @json(__('admin_guides.seo_chk_title_len')),
        desc_length_tpl: @json(__('admin_guides.seo_chk_desc_len')),
        content_depth_tpl: @json(__('admin_guides.seo_chk_content')),
        has_headings_tpl: @json(__('admin_guides.seo_chk_headings')),
        has_internal_link: @json(__('admin_guides.seo_chk_int')),
        has_external_link: @json(__('admin_guides.seo_chk_ext')),
        score_tpl: @json(__('admin_guides.form_seo_score_badge')),
        ratio_tpl: @json(__('admin_guides.form_seo_checks_ratio'))
    };

    function stripTags(html) {
        var d = document.createElement('div');
        d.innerHTML = html || '';
        return (d.textContent || d.innerText || '').replace(/\s+/g, ' ').trim();
    }

    function evaluate() {
        var title = ((metaTitleEl && metaTitleEl.value.trim()) || (titleEl && titleEl.value.trim()) || '');
        var desc = ((metaDescEl && metaDescEl.value.trim()) || (excerptEl && excerptEl.value.trim()) || '');
        var slug = ((slugEl && slugEl.value.trim()) || '').toLowerCase();
        var html = (rteSurface && rteSurface.innerHTML.trim()) ? rteSurface.innerHTML : ((contentEl && contentEl.value) || '');
        var plain = stripTags(html);
        var words = plain ? plain.split(/\s+/).filter(Boolean) : [];
        var intro = plain.slice(0, 320).toLowerCase();

        var kwRaw = ((kwEl && kwEl.value) || '').split(',').map(function(s){ return s.trim(); }).filter(Boolean);
        var primary = kwRaw[0] || '';
        var kwLower = primary.toLowerCase();
        var kwSlug = kwLower.replace(/[^a-z0-9\s-]/g, '').replace(/\s+/g, '-');
        var hasKw = kwLower.length > 0;

        var tmp = document.createElement('div');
        tmp.innerHTML = html;
        var headings = Array.from(tmp.querySelectorAll('h2, h3, h4'));
        var headingsText = headings.map(function(h){ return (h.textContent || '').toLowerCase(); }).join(' ');
        var imgAlts = Array.from(tmp.querySelectorAll('img[alt]')).map(function(i){ return (i.getAttribute('alt') || '').toLowerCase(); }).join(' ');
        var coverAlt = ((imgAltEl && imgAltEl.value) || '').toLowerCase();
        var hasInternal = /href=["'][^"']*\/(?:panduan|fitur|harga|tentang|kontak|en\/docs|en\/features|en\/pricing|en\/about|en\/contact)/i.test(html);
        var hasExternal = /href=["']https?:\/\/(?!(?:www\.)?multibasa\.com)/i.test(html);

        var results = {
            has_focus_keyword: { pass: hasKw, label: seoLabels.has_focus_keyword },
            kw_in_title: { pass: hasKw && title.toLowerCase().indexOf(kwLower) !== -1, label: seoLabels.kw_in_title },
            kw_in_desc: { pass: hasKw && desc.toLowerCase().indexOf(kwLower) !== -1, label: seoLabels.kw_in_desc },
            kw_in_slug: { pass: kwSlug.length > 0 && slug.indexOf(kwSlug) !== -1, label: seoLabels.kw_in_slug },
            kw_in_intro: { pass: hasKw && intro.indexOf(kwLower) !== -1, label: seoLabels.kw_in_intro },
            kw_in_headings: { pass: hasKw && headingsText.indexOf(kwLower) !== -1, label: seoLabels.kw_in_headings },
            kw_in_img_alt: { pass: hasKw && (imgAlts.indexOf(kwLower) !== -1 || coverAlt.indexOf(kwLower) !== -1), label: seoLabels.kw_in_img_alt },
            title_length: { pass: title.length >= 25 && title.length <= 65, label: seoLabels.title_length_tpl.replace(':len', title.length) },
            desc_length: { pass: desc.length >= 90 && desc.length <= 165, label: seoLabels.desc_length_tpl.replace(':len', desc.length) },
            content_depth: { pass: words.length >= 180, label: seoLabels.content_depth_tpl.replace(':words', words.length) },
            has_headings: { pass: headings.length >= 2, label: seoLabels.has_headings_tpl.replace(':count', headings.length) },
            has_internal_link: { pass: hasInternal, label: seoLabels.has_internal_link },
            has_external_link: { pass: hasExternal, label: seoLabels.has_external_link }
        };

        var keys = Object.keys(results);
        var passed = 0;
        keys.forEach(function(k) {
            var r = results[k];
            if (r.pass) passed++;
            var row = seoBox.querySelector('[data-seo-check="' + k + '"]');
            if (!row) return;
            var icon = row.querySelector('[data-check-icon]');
            var lbl = row.querySelector('[data-check-label]');
            if (icon) {
                icon.textContent = r.pass ? '✓' : '✕';
                icon.className = 'mt-0.5 font-bold ' + (r.pass ? 'text-teal-700 dark:text-teal-400' : 'text-rose-600 dark:text-rose-400');
            }
            if (lbl) lbl.textContent = r.label;
        });

        var score = Math.round((passed / keys.length) * 100);
        if (scoreBadge) {
            scoreBadge.textContent = seoLabels.score_tpl.replace(':score', score);
            scoreBadge.className = 'arc-badge tabular-nums ' + (score >= 80 ? 'arc-badge-ok' : (score >= 50 ? 'arc-badge-accent' : 'arc-badge-err'));
        }
        if (ratioEl) {
            ratioEl.textContent = seoLabels.ratio_tpl.replace(':passed', passed).replace(':total', keys.length);
        }
    }

    [titleEl, slugEl, excerptEl, contentEl, kwEl, metaTitleEl, metaDescEl, imgAltEl, rteSurface].forEach(function(el) {
        if (el) {
            el.addEventListener('input', evaluate);
            el.addEventListener('change', evaluate);
        }
    });
    evaluate();
})();
</script>
@endsection

<!DOCTYPE html>
<html lang="{{ current_locale() }}" dir="{{ locale_manager()->direction() }}" data-theme="dark" class="h-full overflow-clip dark" style="color-scheme: dark;">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('admin.layout_title'))</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset_v('images/favicon-32x32.png') }}">
    <link rel="icon" href="{{ asset_v('favicon.ico') }}" sizes="any">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset_v('images/apple-touch-icon.png') }}">
    @php
        $mlbsAdminI18n = [
            'locale' => current_locale(),
            'copiedToast' => __('js.copied_toast'),
            'notifTitle' => __('components.notifications'),
            'notifAriaZero' => __('components.notifications'),
            'notifAriaUnread' => __('js.notif_aria_unread'),
            'notifSubtitleUnread' => __('js.notif_subtitle_unread'),
            'notifSubtitleAllRead' => __('components.all_read'),
            'notifFooterCount' => __('js.notif_footer_count'),
            'notifFooterEmpty' => __('js.notif_footer_empty'),
            'notifEmptyUnread' => __('js.notif_empty_unread'),
            'notifEmptyAll' => __('js.notif_empty_all'),
            'notifEmptyUnreadDesc' => __('js.notif_empty_unread_desc'),
            'notifEmptyAllDesc' => __('js.notif_empty_all_desc'),
            'notifActionDefault' => __('js.notif_action_default'),
            'notifMarkUnread' => __('js.notif_mark_unread'),
            'notifMarkRead' => __('js.notif_mark_read'),
            'notifDismiss' => __('js.notif_dismiss'),
            'copyText' => __('js.copy_text'),
            'copyTextDone' => __('js.copy_text_done'),
            'themeToDark' => __('js.theme_to_dark'),
            'themeToLight' => __('js.theme_to_light'),
            'confirmDeletePrompt' => __('js.confirm_delete_prompt'),
            'confirmDeleteYes' => __('js.confirm_delete_yes'),
            'confirmCancel' => __('js.confirm_cancel'),
            'processing' => __('js.processing'),
            'guidesBulkSelectedTpl' => __('js.guides_bulk_selected_tpl'),
            'guideSlugPlaceholder' => __('js.guide_slug_placeholder'),
            'guideSeoSlugFallback' => __('js.guide_seo_slug_fallback'),
            'coverInvalidType' => __('js.cover_invalid_type'),
            'coverTooLarge' => __('js.cover_too_large'),
            'coverUploading' => __('js.cover_uploading'),
            'coverUploadFailed' => __('js.cover_upload_failed'),
            'coverReplace' => __('js.cover_replace'),
            'coverUploadRetry' => __('js.cover_upload_retry'),
            'coverUploadCta' => __('js.cover_upload_cta'),
            'catNameRequired' => __('js.cat_name_required'),
            'saving' => __('js.saving'),
            'catCreateFailed' => __('js.cat_create_failed'),
            'addBtn' => __('js.add_btn'),
            'charCountTpl' => __('js.char_count_tpl'),
            'seoPreviewTitleFallback' => __('js.seo_preview_title_fallback'),
            'seoPreviewDescFallback' => __('js.seo_preview_desc_fallback'),
            'saveDraftChanges' => __('js.save_draft_changes'),
            'updateGuide' => __('js.update_guide'),
            'rteStatsTpl' => __('js.rte_stats_tpl'),
            'rteUndoEmpty' => __('js.rte_undo_empty'),
            'rteUndoDone' => __('js.rte_undo_done'),
            'rteRedoEmpty' => __('js.rte_redo_empty'),
            'rteRedoDone' => __('js.rte_redo_done'),
            'rteBlockChangedTpl' => __('js.rte_block_changed_tpl'),
            'rteListRemoved' => __('js.rte_list_removed'),
            'rteListToUl' => __('js.rte_list_to_ul'),
            'rteListToOl' => __('js.rte_list_to_ol'),
            'rteListUlCreated' => __('js.rte_list_ul_created'),
            'rteListOlCreated' => __('js.rte_list_ol_created'),
            'rteInlineCodeRemoved' => __('js.rte_inline_code_removed'),
            'rteInlineCodeHint' => __('js.rte_inline_code_hint'),
            'rteInlineCodeApplied' => __('js.rte_inline_code_applied'),
            'rteCalloutHtml' => __('js.rte_callout_html'),
            'rteCodeInserted' => __('js.rte_code_inserted'),
            'rteCalloutInserted' => __('js.rte_callout_inserted'),
            'rteHrInserted' => __('js.rte_hr_inserted'),
            'rteImageAltDefault' => __('js.rte_image_alt_default'),
            'rteImageInserted' => __('js.rte_image_inserted'),
            'rteColTpl' => __('js.rte_col_tpl'),
            'rteCellTpl' => __('js.rte_cell_tpl'),
            'rteTableInserted' => __('js.rte_table_inserted'),
            'rteVideoInvalid' => __('js.rte_video_invalid'),
            'rteVideoTitleDefault' => __('js.rte_video_title_default'),
            'rteVideoInserted' => __('js.rte_video_inserted'),
            'rteAccordionDefaultTitle' => __('js.rte_accordion_default_title'),
            'rteAccordionDefaultBody' => __('js.rte_accordion_default_body'),
            'rteAccordionInserted' => __('js.rte_accordion_inserted'),
            'rteBtnDefaultText' => __('js.rte_btn_default_text'),
            'rteBtnFallbackText' => __('js.rte_btn_fallback_text'),
            'rteBtnInserted' => __('js.rte_btn_inserted'),
            'rteAlertInfoLabel' => __('js.rte_alert_info_label'),
            'rteAlertWarningLabel' => __('js.rte_alert_warning_label'),
            'rteAlertDangerLabel' => __('js.rte_alert_danger_label'),
            'rteAlertSuccessLabel' => __('js.rte_alert_success_label'),
            'rteAlertDefaultBody' => __('js.rte_alert_default_body'),
            'rteAlertInsertedTpl' => __('js.rte_alert_inserted_tpl'),
            'rteColumnPlaceholderTpl' => __('js.rte_column_placeholder_tpl'),
            'rteColumnsInsertedTpl' => __('js.rte_columns_inserted_tpl'),
            'rteChecklistItem1' => __('js.rte_checklist_item1'),
            'rteChecklistItem2' => __('js.rte_checklist_item2'),
            'rteChecklistInserted' => __('js.rte_checklist_inserted'),
            'rteSpacerInserted' => __('js.rte_spacer_inserted'),
            'rteQuoteDefaultText' => __('js.rte_quote_default_text'),
            'rteQuoteDefaultCite' => __('js.rte_quote_default_cite'),
            'rteQuoteInserted' => __('js.rte_quote_inserted'),
            'rteLinkSaved' => __('js.rte_link_saved'),
            'rteLinkRemoved' => __('js.rte_link_removed'),
            'rteImageRemoved' => __('js.rte_image_removed'),
            'rteImageMax2mb' => __('js.rte_image_max_2mb'),
            'rteUploadTooLargeAnnounce' => __('js.rte_upload_too_large_announce'),
            'rteUploadSuccess' => __('js.rte_upload_success'),
            'rteUploadFailPrefix' => __('js.rte_upload_fail_prefix'),
            'rteUploadFormatFallback' => __('js.rte_upload_format_fallback'),
            'rteUploadFailAnnounce' => __('js.rte_upload_fail_announce'),
            'rteUploadNetErr' => __('js.rte_upload_net_err'),
            'rteUploadConnErr' => __('js.rte_upload_conn_err'),
            'rteImgAlignLeftTitle' => __('js.rte_img_align_left_title'),
            'rteImgAlignLeft' => __('js.rte_img_align_left'),
            'rteImgAlignCenterTitle' => __('js.rte_img_align_center_title'),
            'rteImgAlignCenter' => __('js.rte_img_align_center'),
            'rteImgAlignRightTitle' => __('js.rte_img_align_right_title'),
            'rteImgAlignRight' => __('js.rte_img_align_right'),
            'rteImgAlignWideTitle' => __('js.rte_img_align_wide_title'),
            'rteImgAlignWide' => __('js.rte_img_align_wide'),
            'rteImgReplaceTitle' => __('js.rte_img_replace_title'),
            'rteImgReplace' => __('js.rte_img_replace'),
            'rteImgRemoveTitle' => __('js.rte_img_remove_title'),
            'rteTblAddRowTitle' => __('js.rte_tbl_add_row_title'),
            'rteTblAddRow' => __('js.rte_tbl_add_row'),
            'rteTblDelRowTitle' => __('js.rte_tbl_del_row_title'),
            'rteTblDelRow' => __('js.rte_tbl_del_row'),
            'rteTblAddColTitle' => __('js.rte_tbl_add_col_title'),
            'rteTblAddCol' => __('js.rte_tbl_add_col'),
            'rteTblDelColTitle' => __('js.rte_tbl_del_col_title'),
            'rteTblDelCol' => __('js.rte_tbl_del_col'),
            'rteTblDelTableTitle' => __('js.rte_tbl_del_table_title'),
            'rteTblDelTable' => __('js.rte_tbl_del_table'),
            'rteTblMinRow' => __('js.rte_tbl_min_row'),
            'rteTblMinCol' => __('js.rte_tbl_min_col'),
            'rteTblRemoved' => __('js.rte_tbl_removed'),
            'rteImageUrlRequired' => __('js.rte_image_url_required'),
            'rteVideoUrlRequired' => __('js.rte_video_url_required'),
            'rtePreviewTitleFallback' => __('js.rte_preview_title_fallback'),
            'rteReadtimeUpdatedTpl' => __('js.rte_readtime_updated_tpl'),
        ];
    @endphp
    <script data-cfasync="false">window.__mlbsI18n = @json($mlbsAdminI18n);</script>
    <script data-cfasync="false">
        (function() {
            try {
                const urlParams = new URLSearchParams(window.location.search);
                const qTheme = urlParams.get('theme');
                if (qTheme === 'dark' || qTheme === 'light' || qTheme === 'system') {
                    localStorage.setItem('theme', qTheme);
                }
                const theme = localStorage.getItem('theme');
                document.documentElement.dataset.homeDefaultDark = '1';
                const isDark = !theme
                    || theme === 'dark'
                    || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.setAttribute('data-theme', isDark ? 'dark' : 'light');
                document.documentElement.classList.toggle('dark', isDark);
                document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
                if (localStorage.getItem('arc_sidebar_collapsed') === '1') {
                    document.documentElement.setAttribute('data-sidebar-collapsed', 'true');
                }
                document.documentElement.setAttribute('data-sidebar-boot', 'true');
            } catch(e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/css/shell.css', 'resources/css/docs.css', 'resources/css/guide-cms.css', 'resources/js/app.js'])
</head>
<body class="arc-shell-body h-full overflow-clip flex antialiased font-sans">

    {{-- Mobile Sidebar Backdrop / Scrim --}}
    <div id="adminSidebarScrim"
         class="arc-shell-scrim"
         data-arc-sidebar-scrim
         aria-hidden="true"></div>

    {{-- Full-Height Fixed Left Sidebar (Arc App Rail) --}}
    <aside id="adminSidebar"
           class="arc-shell-sidebar"
           data-arc-sidebar
           aria-label="{{ __('admin.sidebar_aria') }}">

        {{-- Sidebar Brand Header --}}
        <div class="arc-shell-brand-bar">
            <a href="{{ lroute('admin.index') }}" class="flex items-center gap-2.5 group min-w-0">
                <img src="{{ asset_v('images/multibasa-logo.png') }}" alt="" aria-hidden="true" class="w-7 h-7 rounded-lg shrink-0 transition-transform group-hover:scale-105" width="28" height="28">
                <div class="arc-shell-brand-text min-w-0 flex flex-col">
                    <span class="font-medium text-[13px] leading-tight tracking-tight truncate" style="color: var(--foreground)">{{ __('admin.brand_title') }}</span>
                    <span class="text-[11px] leading-tight font-mono-clean truncate" style="color: var(--accent)">{{ __('admin.brand_sub') }}</span>
                </div>
            </a>
            {{-- Mobile Close Button --}}
            <button type="button" id="adminSidebarCloseBtn"
                    class="arc-shell-icon-btn lg:hidden"
                    data-arc-sidebar-close
                    aria-label="{{ __('admin.close_sidebar_aria') }}">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Scrollable Categorized Navigation --}}
        <nav class="arc-sidebar-nav" data-arc-sidebar-nav aria-label="{{ __('admin.nav_aria') }}">
            <span class="arc-sidebar-highlight" aria-hidden="true"></span>
            @php
                $navGroups = [
                    [
                        'label' => __('admin.nav_group_overview'),
                        'items' => [
                            [
                                'route' => 'admin.index',
                                'label' => __('admin.nav_dashboard'),
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>'
                            ]
                        ]
                    ],
                    [
                        'label' => __('admin.nav_group_finance'),
                        'items' => [
                            [
                                'route' => 'admin.orders',
                                'label' => __('admin.nav_orders'),
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>'
                            ],
                            [
                                'route' => 'admin.bank-accounts',
                                'label' => __('admin.nav_bank_accounts'),
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>'
                            ],
                            [
                                'route' => 'admin.coupons',
                                'label' => __('admin.nav_coupons'),
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" /></svg>'
                            ],
                        ]
                    ],
                    [
                        'label' => __('admin.nav_group_product'),
                        'items' => [
                            [
                                'route' => 'admin.licenses',
                                'label' => __('admin.nav_licenses'),
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" /></svg>'
                            ],
                            [
                                'route' => 'admin.releases',
                                'label' => __('admin.nav_releases'),
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10" /></svg>'
                            ],
                        ]
                    ],
                    [
                        'label' => __('admin.nav_group_content'),
                        'items' => [
                            [
                                'route' => 'admin.guides.index',
                                'match' => ['admin.guides.index', 'admin.guides.edit'],
                                'label' => __('admin.nav_guides'),
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" /></svg>'
                            ],
                            [
                                'route' => 'admin.guides.create',
                                'label' => __('admin.nav_guides_create'),
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" /></svg>'
                            ],
                            [
                                'route' => 'admin.guides.categories',
                                'label' => __('admin.nav_guides_categories'),
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z" /><path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z" /></svg>'
                            ],
                        ]
                    ],
                    [
                        'label' => __('admin.nav_group_users'),
                        'items' => [
                            [
                                'route' => 'admin.messages',
                                'match' => ['admin.messages', 'admin.messages.*'],
                                'label' => __('admin.nav_messages'),
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" /></svg>'
                            ],
                            [
                                'route' => 'admin.users',
                                'match' => ['admin.users', 'admin.users.*'],
                                'label' => __('admin.nav_users'),
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" /></svg>'
                            ],
                        ]
                    ],
                    [
                        'label' => __('admin.nav_group_settings'),
                        'items' => [
                            [
                                'route' => 'admin.smtp',
                                'label' => __('admin.nav_smtp'),
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0017.25 4.5h-10.5A2.25 2.25 0 004.5 6.75m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" /></svg>'
                            ],
                            [
                                'route' => 'admin.ai-translator',
                                'match' => ['admin.ai-translator', 'admin.ai-translator.*'],
                                'label' => __('admin.nav_ai_translator'),
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 21l5.25-11.25L21 21m-9-3h7.5M3 5.621a48.474 48.474 0 016-.371m0 0c1.12 0 2.233.038 3.334.114M9 5.25V3m3.334 2.364C11.176 10.658 7.69 15.08 3 17.502m9.334-12.138c.896.061 1.785.147 2.666.257m-4.589 8.495a18.023 18.023 0 01-3.827-5.802" /></svg>'
                            ],
                            [
                                'route' => 'admin.mcp',
                                'match' => ['admin.mcp', 'admin.mcp.*'],
                                'label' => __('admin.nav_mcp'),
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 3v1.5M4.5 8.25H3m18 0h-1.5M4.5 12H3m18 0h-1.5m-16.5 3.75H3m18 0h-1.5M8.25 19.5V21M12 3v1.5m0 15V21m3.75-18v1.5m0 15V21m-9-1.5h10.5a2.25 2.25 0 002.25-2.25V6.75a2.25 2.25 0 00-2.25-2.25H6.75A2.25 2.25 0 004.5 6.75v10.5a2.25 2.25 0 002.25 2.25zm.75-12h9v9h-9v-9z" /></svg>'
                            ],
                            [
                                'route' => 'admin.seo',
                                'match' => ['admin.seo', 'admin.seo.*'],
                                'label' => __('admin.nav_seo'),
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>',
                                'children' => [
                                    ['route' => 'admin.seo', 'label' => __('admin.nav_seo_dashboard')],
                                    ['route' => 'admin.seo.meta', 'label' => __('admin.nav_seo_meta')],
                                    ['route' => 'admin.seo.social', 'label' => __('admin.nav_seo_social')],
                                    ['route' => 'admin.seo.scripts', 'label' => __('admin.nav_seo_scripts')],
                                    ['route' => 'admin.seo.webmaster', 'label' => __('admin.nav_seo_webmaster')],
                                    ['route' => 'admin.seo.schema', 'label' => __('admin.nav_seo_schema')],
                                    ['route' => 'admin.seo.sitemap', 'label' => __('admin.nav_seo_sitemap')],
                                    ['route' => 'admin.seo.robots', 'label' => __('admin.nav_seo_robots')],
                                    ['route' => 'admin.seo.llms', 'label' => __('admin.nav_seo_llms')],
                                    ['route' => 'admin.seo.links-images', 'label' => __('admin.nav_seo_links_images')],
                                    ['route' => 'admin.seo.redirects', 'label' => __('admin.nav_seo_redirects')],
                                    ['route' => 'admin.seo.bulk-editor', 'label' => __('admin.nav_seo_bulk_editor')],
                                    ['route' => 'admin.seo.analyzer', 'label' => __('admin.nav_seo_analyzer')],
                                    ['route' => 'admin.seo.analytics', 'label' => __('admin.nav_seo_analytics')],
                                ],
                            ],
                            [
                                'route' => 'admin.cache',
                                'label' => __('admin.nav_cache'),
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" /></svg>'
                            ],
                            [
                                'route' => 'admin.webhooks',
                                'label' => __('admin.nav_webhooks'),
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>'
                            ],
                        ]
                    ]
                ];
            @endphp

            @foreach($navGroups as $group)
                <div class="arc-sidebar-group relative z-[1]">
                    <div class="arc-sidebar-group-label">
                        {{ $group['label'] }}
                    </div>
                    @foreach($group['items'] as $item)
                        @php
                            $baseAdminRoute = locale_manager()->baseRouteName(request()->route()?->getName());
                            $patterns = $item['match'] ?? [$item['route']];
                            $active = \Illuminate\Support\Str::is($patterns, $baseAdminRoute);
                            $adminPrefix = current_locale() === 'id' ? '/admin/' : '/' . current_locale() . '/admin/';
                            $href = \Illuminate\Support\Facades\Route::has($item['route'])
                                ? lroute($item['route'])
                                : url($adminPrefix . ltrim(str_replace('admin.', '', $item['route']), '/'));
                            $badgeInfo = $navBadges[$item['route']] ?? ['count' => 0, 'tone' => 'neutral'];
                            $badgeCount = (int) ($badgeInfo['count'] ?? 0);
                            $badgeTone = (string) ($badgeInfo['tone'] ?? 'neutral');
                            $badgeText = $badgeCount > 99 ? '99+' : (string) $badgeCount;
                            $hasChildren = !empty($item['children']) && is_array($item['children']);
                        @endphp
                        @if($hasChildren)
                            <div class="arc-sidebar-accordion" data-arc-submenu>
                                <button type="button"
                                        data-active="{{ $active ? 'true' : 'false' }}"
                                        data-arc-sidebar-item
                                        data-arc-submenu-toggle
                                        data-submenu-home="{{ $href }}"
                                        data-arc-tooltip-base="{{ $item['label'] }}"
                                        data-arc-tooltip="{{ $item['label'] }}"
                                        aria-expanded="{{ $active ? 'true' : 'false' }}"
                                        class="arc-sidebar-item arc-sidebar-accordion-trigger w-full text-left">
                                    <span class="arc-sidebar-icon" aria-hidden="true">
                                        {!! $item['icon'] !!}
                                    </span>
                                    <span class="arc-sidebar-label truncate">{{ $item['label'] }}</span>
                                    <svg class="arc-sidebar-chevron w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </button>
                                <div class="arc-sidebar-submenu" data-arc-submenu-panel @if(!$active) hidden @endif>
                                    @foreach($item['children'] as $child)
                                        @php
                                            $childActive = \Illuminate\Support\Str::is($child['route'], $baseAdminRoute);
                                            $childHref = \Illuminate\Support\Facades\Route::has($child['route'])
                                                ? lroute($child['route'])
                                                : lroute('admin.seo');
                                        @endphp
                                        <a href="{{ $childHref }}"
                                           data-active="{{ $childActive ? 'true' : 'false' }}"
                                           @if($childActive) aria-current="page" @endif
                                           class="arc-sidebar-subitem">
                                            <span class="truncate">{{ $child['label'] }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <a href="{{ $href }}"
                               data-active="{{ $active ? 'true' : 'false' }}"
                               data-arc-sidebar-item
                               data-arc-tooltip-base="{{ $item['label'] }}"
                               data-arc-tooltip="{{ $item['label'] }}{{ $badgeCount > 0 ? ' (' . $badgeText . ')' : '' }}"
                               @if($active) aria-current="page" @endif
                               class="arc-sidebar-item">
                                <span class="arc-sidebar-icon" aria-hidden="true">
                                    {!! $item['icon'] !!}
                                </span>
                                <span class="arc-sidebar-label truncate">{{ $item['label'] }}</span>
                                <span class="arc-sidebar-badge"
                                      data-sidebar-badge="{{ $item['route'] }}"
                                      data-tone="{{ $badgeTone }}"
                                      @if($badgeCount <= 0) hidden @endif>{{ $badgeText }}</span>
                            </a>
                        @endif
                    @endforeach
                </div>
            @endforeach
        </nav>

        {{-- Sidebar Footer: Admin Profile & Logout --}}
        @php
            $sidebarUser = auth()->user();
            $sidebarName = (string) ($sidebarUser->name ?? 'Admin');
            $sidebarEmail = (string) ($sidebarUser->email ?? '');
            $sidebarParts = preg_split('/\s+/', trim($sidebarName));
            $sidebarInitials = strtoupper(
                mb_substr((string) ($sidebarParts[0] ?? 'A'), 0, 1)
                . (count($sidebarParts) > 1 ? mb_substr((string) end($sidebarParts), 0, 1) : '')
            ) ?: 'A';
        @endphp
        <div class="arc-shell-footer">
            <div class="arc-shell-footer-row">
                <span class="arc-um-face shrink-0" data-size="sm" data-arc-tooltip="{{ $sidebarName }} · {{ $sidebarEmail }}" tabindex="0">
                    <span class="arc-um-portrait arc-um-initials">{{ $sidebarInitials }}</span>
                    <span class="arc-um-dot" data-status="available" aria-hidden="true"></span>
                </span>
                <div class="arc-shell-footer-meta min-w-0 flex-1">
                    <div class="font-medium text-xs truncate" style="color: var(--foreground)">{{ $sidebarName }}</div>
                    <div class="text-[11px] font-mono-clean truncate" style="color: var(--text-muted)">{{ $sidebarEmail }}</div>
                </div>
                <form method="POST" action="{{ lroute('logout') }}" class="arc-shell-footer-logout inline shrink-0">
                    @csrf
                    <button type="submit"
                            title="{{ __('admin.logout_title') }}"
                            aria-label="{{ __('admin.logout_title') }}"
                            class="arc-shell-icon-btn arc-shell-logout-btn">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Main Content Shell (Header + Scrollable Viewport) --}}
    <div class="flex-1 flex flex-col min-w-0 h-full overflow-clip">

        {{-- Top App Bar --}}
        <header class="arc-shell-topbar">
            {{-- Left: Mobile Toggle, Desktop Rail Toggle & Breadcrumbs --}}
            <div class="flex items-center gap-2.5 min-w-0">
                <button type="button" id="adminSidebarOpenBtn"
                        class="arc-shell-icon-btn lg:hidden"
                        data-arc-sidebar-open
                        aria-expanded="false"
                        aria-controls="adminSidebar"
                        aria-label="{{ __('admin.open_nav_aria') }}">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>

                <button type="button" id="adminRailToggle"
                        class="arc-shell-icon-btn hidden lg:inline-flex"
                        data-arc-rail-toggle
                        aria-expanded="true"
                        aria-controls="adminSidebar"
                        aria-label="{{ __('admin.rail_toggle_aria') }}"
                        data-arc-tooltip-always="{{ __('admin.rail_toggle_tooltip') }}">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <rect x="3" y="3" width="18" height="18" rx="2" />
                        <line x1="9" y1="3" x2="9" y2="21" />
                    </svg>
                </button>

                <span class="arc-shell-topbar-sep hidden lg:inline-block" aria-hidden="true"></span>

                <nav aria-label="Breadcrumb" class="arc-shell-breadcrumb truncate">
                    <span class="hidden sm:inline">{{ __('admin.breadcrumb_root') }}</span>
                    <span class="hidden sm:inline opacity-45">/</span>
                    <span class="arc-shell-breadcrumb-current truncate">@yield('page_title', __('admin.breadcrumb_default'))</span>
                </nav>
            </div>

            {{-- Right: Calm 3-Item Utility Cluster (Locale Switcher, Notification Center & Arc User Menu) --}}
            <div class="flex items-center gap-1.5 shrink-0">
                <x-arc-locale-menu variant="admin" trigger-id="adminLocaleMenuBtn" menu-id="adminLocaleMenuPanel" :compact-mobile="true" />

                {{-- Arc UI Notification Center (@uiarc/notification-center) --}}
                <x-arc-notification-center audience="admin" trigger-id="adminNotificationBtn" panel-id="adminNotificationPanel" :feed="$notificationFeed ?? []" />

                {{-- Arc UI User Menu (@uiarc/user-menu) --}}
                <x-arc-user-menu context="admin" trigger-id="adminUserMenuBtn" menu-id="adminUserMenu" :show-name="true" />
            </div>
        </header>

        {{-- Main Scrollable Viewport --}}
        <main class="flex-1 overflow-y-auto overflow-x-hidden px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
            {{-- Flash Status Alerts --}}
            @if(session('status'))
                <div class="rounded-xl border border-teal-200 dark:border-teal-800/80 bg-teal-50/90 dark:bg-teal-950/40 text-teal-950 dark:text-teal-200 px-4 py-3 text-sm font-normal flex items-start gap-3 shadow-2xs">
                    <svg class="w-5 h-5 text-teal-600 dark:text-teal-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div>{{ session('status') }}</div>
                </div>
            @endif

            @if(session('error'))
                <div class="rounded-xl border border-rose-200 dark:border-rose-800/80 bg-rose-50/90 dark:bg-rose-950/40 text-rose-900 dark:text-rose-200 px-4 py-3 text-sm font-normal flex items-start gap-3 shadow-2xs">
                    <svg class="w-5 h-5 text-rose-600 dark:text-rose-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                    </svg>
                    <div>{{ session('error') }}</div>
                </div>
            @endif

            @if($errors->any())
                <div class="rounded-xl border border-red-200 dark:border-red-800/80 bg-red-50/90 dark:bg-red-950/40 text-red-900 dark:text-red-200 px-4 py-3 text-sm font-normal space-y-1 shadow-2xs">
                    <div class="font-medium">{{ __('admin.validation_heading') }}</div>
                    <ul class="list-disc pl-5 space-y-0.5 text-xs">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Admin Content Body --}}
            @yield('admin_content')
        </main>
    </div>
    @stack('scripts')
</body>
</html>

<!DOCTYPE html>
<html lang="{{ current_locale() }}" class="h-full overflow-clip">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('portal.layout_title'))</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/multibasa-logo.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/multibasa-logo.png') }}">
    @php
        $mlbsPortalI18n = [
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
        ];
    @endphp
    <script>window.__mlbsI18n = @json($mlbsPortalI18n);</script>
    <script>
        (function() {
            try {
                const theme = localStorage.getItem('theme');
                const isDark = theme === 'dark' || ((!theme || theme === 'system') && window.matchMedia('(prefers-color-scheme: dark)').matches);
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
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="arc-shell-body h-full overflow-clip flex antialiased font-sans">

    {{-- Mobile Sidebar Backdrop / Scrim --}}
    <div id="portalSidebarScrim"
         class="arc-shell-scrim"
         data-arc-sidebar-scrim
         aria-hidden="true"></div>

    {{-- Full-Height Fixed Left Sidebar (Arc App Rail) --}}
    <aside id="portalSidebar"
           class="arc-shell-sidebar"
           data-arc-sidebar
           aria-label="{{ __('portal.nav_aria') }}">

        {{-- Sidebar Brand Header --}}
        <div class="arc-shell-brand-bar">
            <a href="{{ lroute('dashboard') }}" class="flex items-center gap-2.5 group min-w-0">
                <img src="{{ asset('images/multibasa-logo.svg') }}" alt="MultiBasa" class="w-7 h-7 rounded-lg shrink-0 transition-transform group-hover:scale-105" width="28" height="28">
                <div class="arc-shell-brand-text min-w-0 flex flex-col">
                    <span class="font-medium text-[13px] leading-tight tracking-tight truncate" style="color: var(--foreground)">MultiBasa Portal</span>
                    <span class="text-[11px] leading-tight font-mono-clean truncate" style="color: var(--accent)">{{ __('portal.customer_portal_sub') }}</span>
                </div>
            </a>
            {{-- Mobile Close Button --}}
            <button type="button" id="portalSidebarCloseBtn"
                    class="arc-shell-icon-btn lg:hidden"
                    data-arc-sidebar-close
                    aria-label="{{ __('portal.close_sidebar') }}">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Scrollable Categorized Navigation --}}
        <nav class="arc-sidebar-nav" data-arc-sidebar-nav aria-label="{{ __('portal.nav_aria') }}">
            <span class="arc-sidebar-highlight" aria-hidden="true"></span>
            @php
                $navGroups = [
                    [
                        'label' => __('portal.nav_overview'),
                        'items' => [
                            [
                                'route' => 'dashboard',
                                'label' => __('portal.nav_summary'),
                                'active' => request()->routeIs('dashboard', 'en.dashboard'),
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>'
                            ]
                        ]
                    ],
                    [
                        'label' => __('portal.nav_products'),
                        'items' => [
                            [
                                'route' => 'portal.licenses',
                                'label' => __('portal.nav_licenses'),
                                'active' => request()->routeIs('portal.licenses*', 'en.portal.licenses*'),
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" /></svg>'
                            ],
                            [
                                'route' => 'portal.domains',
                                'label' => __('portal.nav_domains'),
                                'active' => request()->routeIs('portal.domains*', 'en.portal.domains*'),
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" /></svg>'
                            ]
                        ]
                    ],
                    [
                        'label' => __('portal.nav_transactions'),
                        'items' => [
                            [
                                'route' => 'portal.orders',
                                'label' => __('portal.nav_orders'),
                                'active' => request()->routeIs('portal.orders*', 'en.portal.orders*'),
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>'
                            ]
                        ]
                    ],
                    [
                        'label' => __('portal.nav_settings'),
                        'items' => [
                            [
                                'route' => 'portal.security',
                                'label' => __('portal.nav_security'),
                                'active' => request()->routeIs('portal.security*', 'portal.profile*', 'en.portal.security*', 'en.portal.profile*'),
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" /></svg>'
                            ]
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
                            $href = lroute($item['route']);
                            $badgeInfo = $navBadges[$item['route']] ?? ['count' => 0, 'tone' => 'neutral'];
                            $badgeCount = (int) ($badgeInfo['count'] ?? 0);
                            $badgeTone = (string) ($badgeInfo['tone'] ?? 'neutral');
                            $badgeText = $badgeCount > 99 ? '99+' : (string) $badgeCount;
                        @endphp
                        <a href="{{ $href }}"
                           data-active="{{ $item['active'] ? 'true' : 'false' }}"
                           data-arc-sidebar-item
                           data-arc-tooltip-base="{{ $item['label'] }}"
                           data-arc-tooltip="{{ $item['label'] }}{{ $badgeCount > 0 ? ' (' . $badgeText . ')' : '' }}"
                           @if($item['active']) aria-current="page" @endif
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
                    @endforeach
                </div>
            @endforeach

            {{-- Quick Action Card --}}
            <div data-arc-sidebar-nonnav class="arc-shell-quick-card relative z-[1]">
                <div class="font-medium text-xs" style="color: var(--foreground)">{{ __('portal.quick_title') }}</div>
                <p class="text-[11px] leading-relaxed font-normal" style="color: var(--text-muted)">
                    {{ __('portal.quick_desc') }}
                </p>
                <div class="pt-1 space-y-1.5">
                    <a href="{{ lroute('pricing') }}"
                       class="arc-btn-primary !w-full !py-2 !text-xs !rounded-xl text-center block">
                        {{ __('portal.buy_license') }}
                    </a>
                    <a href="{{ lroute('docs') }}"
                       class="arc-btn-secondary !w-full !py-2 !text-xs !rounded-xl text-center block">
                        {{ __('portal.install_guide') }}
                    </a>
                </div>
            </div>
        </nav>

        {{-- Sidebar Footer: Customer Profile & Logout --}}
        @php
            $sidebarUser = auth()->user();
            $sidebarName = (string) ($sidebarUser->name ?? 'User');
            $sidebarEmail = (string) ($sidebarUser->email ?? '');
            $sidebarParts = preg_split('/\s+/', trim($sidebarName));
            $sidebarInitials = strtoupper(
                mb_substr((string) ($sidebarParts[0] ?? 'U'), 0, 1)
                . (count($sidebarParts) > 1 ? mb_substr((string) end($sidebarParts), 0, 1) : '')
            ) ?: 'U';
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
                            title="{{ __('portal.logout_label') }}"
                            aria-label="{{ __('portal.logout_label') }}"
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
                <button type="button" id="portalSidebarOpenBtn"
                        class="arc-shell-icon-btn lg:hidden"
                        data-arc-sidebar-open
                        aria-expanded="false"
                        aria-controls="portalSidebar"
                        aria-label="{{ __('nav.menu_aria') }}">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>

                <button type="button" id="portalRailToggle"
                        class="arc-shell-icon-btn hidden lg:inline-flex"
                        data-arc-rail-toggle
                        aria-expanded="true"
                        aria-controls="portalSidebar"
                        aria-label="{{ __('portal.toggle_sidebar') }}"
                        data-arc-tooltip-always="{{ __('portal.collapse_sidebar') }}">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <rect x="3" y="3" width="18" height="18" rx="2" />
                        <line x1="9" y1="3" x2="9" y2="21" />
                    </svg>
                </button>

                <span class="arc-shell-topbar-sep hidden lg:inline-block" aria-hidden="true"></span>

                <nav aria-label="Breadcrumb" class="arc-shell-breadcrumb truncate">
                    <span class="hidden sm:inline">{{ __('portal.breadcrumb_root') }}</span>
                    <span class="hidden sm:inline opacity-45">/</span>
                    <span class="arc-shell-breadcrumb-current truncate">@yield('page_title', __('portal.nav_summary'))</span>
                </nav>
            </div>

            {{-- Right: Support, Switcher, Storefront, Notification Center & Arc User Menu --}}
            <div class="flex items-center gap-2 shrink-0">
                <div class="inline-flex items-center p-0.5 rounded-full border border-slate-200 dark:border-slate-700 bg-slate-50/90 dark:bg-slate-800/70 text-[11px] font-medium" role="group" aria-label="{{ __('nav.language_switcher') }}">
                    <a href="{{ switch_locale_url('id') }}" hreflang="id" lang="id" class="px-2 py-0.5 rounded-full transition-colors {{ current_locale() === 'id' ? 'bg-teal-700 text-white' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900' }}">ID</a>
                    <a href="{{ switch_locale_url('en') }}" hreflang="en" lang="en" class="px-2 py-0.5 rounded-full transition-colors {{ current_locale() === 'en' ? 'bg-teal-700 text-white' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900' }}">EN</a>
                </div>

                @if(!empty($whatsappSupport))
                    <a href="https://wa.me/{{ $whatsappSupport }}?text={{ urlencode(__('portal.wa_help_prefill', ['email' => auth()->user()?->email ?? ''])) }}"
                       target="_blank" rel="noopener noreferrer"
                       class="arc-shell-wa-btn hidden sm:inline-flex">
                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.312.045-.697.073-2.146-.525-1.745-.722-2.882-2.484-2.969-2.599-.087-.116-.708-.94-0.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.007c.106.005.249-.04.39.299.144.347.491 1.2.534 1.287.043.087.072.188.014.303-.058.116-.087.188-.173.289l-.26.303c-.087.087-.179.182-.077.357.101.174.453.747.971 1.209.668.594 1.232.781 1.406.868.174.087.275.072.376-.044.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.203c.043.072.043.419-.101.824z"/>
                        </svg>
                        <span>WhatsApp Support</span>
                    </a>
                @endif

                {{-- Link to Storefront --}}
                <a href="{{ lroute('home') }}"
                   class="arc-shell-pill-btn hidden sm:inline-flex">
                    <span>Storefront</span>
                    <svg class="w-3.5 h-3.5 opacity-60" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                    </svg>
                </a>

                {{-- Arc UI Notification Center (@uiarc/notification-center) --}}
                <x-arc-notification-center audience="customer" trigger-id="portalNotificationBtn" panel-id="portalNotificationPanel" :feed="$notificationFeed ?? []" />

                {{-- Arc UI User Menu (@uiarc/user-menu) --}}
                <x-arc-user-menu context="portal" trigger-id="portalUserMenuBtn" menu-id="portalUserMenu" :show-name="true" />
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

            @if($errors->any())
                <div class="rounded-xl border border-red-200 dark:border-red-800/80 bg-red-50/90 dark:bg-red-950/40 text-red-900 dark:text-red-200 px-4 py-3 text-sm font-normal space-y-1 shadow-2xs">
                    <div class="font-medium">{{ __('portal.error_heading') }}</div>
                    <ul class="list-disc pl-5 space-y-0.5 text-xs">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Email Verification Prompt Banner (Compact & Sleek) --}}
            @if(auth()->check() && !auth()->user()->hasVerifiedEmail())
                <div class="rounded-xl border border-amber-200/90 dark:border-amber-900/60 bg-amber-50/80 dark:bg-amber-950/30 text-amber-900 dark:text-amber-200 px-3.5 py-2.5 text-xs font-normal flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 shadow-2xs">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="p-1 rounded-md bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-300 shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                            </svg>
                        </span>
                        <div class="truncate text-[11px] sm:text-xs">
                            <span class="font-medium text-amber-950 dark:text-amber-100">{{ __('portal.unverified_email', ['email' => auth()->user()->email]) }}</span>
                            <span class="text-amber-800/90 dark:text-amber-300/90 hidden sm:inline ml-1">{{ __('portal.check_inbox_spam') }}</span>
                        </div>
                    </div>
                    <form method="POST" action="{{ lroute('verification.send') }}" class="shrink-0">
                        @csrf
                        <button type="submit" class="px-2.5 py-1 rounded-lg font-medium text-[11px] bg-amber-200/80 dark:bg-amber-900/70 hover:bg-amber-300 dark:hover:bg-amber-800 text-amber-950 dark:text-amber-100 transition-colors inline-flex items-center gap-1.5 shadow-2xs cursor-pointer">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                            </svg>
                            <span>{{ __('portal.resend_email_btn') }}</span>
                        </button>
                    </form>
                </div>
            @endif

            {{-- Portal Content Body --}}
            @yield('portal_content')
        </main>
    </div>
</body>
</html>

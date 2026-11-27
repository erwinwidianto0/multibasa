<!DOCTYPE html>
<html lang="id" class="h-full overflow-clip">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Panel: MultiBasa')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/multibasa-logo.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/multibasa-logo.png') }}">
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
    <div id="adminSidebarScrim"
         class="arc-shell-scrim"
         data-arc-sidebar-scrim
         aria-hidden="true"></div>

    {{-- Full-Height Fixed Left Sidebar (Arc App Rail) --}}
    <aside id="adminSidebar"
           class="arc-shell-sidebar"
           data-arc-sidebar
           aria-label="Sidebar Navigasi Admin">

        {{-- Sidebar Brand Header --}}
        <div class="arc-shell-brand-bar">
            <a href="{{ route('admin.index') }}" class="flex items-center gap-2.5 group min-w-0">
                <img src="{{ asset('images/multibasa-logo.svg') }}" alt="MultiBasa" class="w-7 h-7 rounded-lg shrink-0 transition-transform group-hover:scale-105" width="28" height="28">
                <div class="arc-shell-brand-text min-w-0 flex flex-col">
                    <span class="font-medium text-[13px] leading-tight tracking-tight truncate" style="color: var(--foreground)">MultiBasa Admin</span>
                    <span class="text-[11px] leading-tight font-mono-clean truncate" style="color: var(--accent)">License Server</span>
                </div>
            </a>
            {{-- Mobile Close Button --}}
            <button type="button" id="adminSidebarCloseBtn"
                    class="arc-shell-icon-btn lg:hidden"
                    data-arc-sidebar-close
                    aria-label="Tutup menu sidebar">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Scrollable Categorized Navigation --}}
        <nav class="arc-sidebar-nav" data-arc-sidebar-nav aria-label="Menu Admin">
            <span class="arc-sidebar-highlight" aria-hidden="true"></span>
            @php
                $navGroups = [
                    [
                        'label' => 'Ringkasan',
                        'items' => [
                            [
                                'route' => 'admin.index',
                                'label' => 'Dashboard Overview',
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>'
                            ]
                        ]
                    ],
                    [
                        'label' => 'Transaksi & Finansial',
                        'items' => [
                            [
                                'route' => 'admin.orders',
                                'label' => 'Order & Verifikasi',
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>'
                            ],
                            [
                                'route' => 'admin.bank-accounts',
                                'label' => 'Rekening Bank',
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>'
                            ],
                            [
                                'route' => 'admin.coupons',
                                'label' => 'Kupon Promo',
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" /></svg>'
                            ],
                        ]
                    ],
                    [
                        'label' => 'Lisensi & Produk',
                        'items' => [
                            [
                                'route' => 'admin.licenses',
                                'label' => 'Lisensi & Aktivasi',
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" /></svg>'
                            ],
                            [
                                'route' => 'admin.releases',
                                'label' => 'Rilis Pro (.zip)',
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10" /></svg>'
                            ],
                        ]
                    ],
                    [
                        'label' => 'Konten & Dokumentasi',
                        'items' => [
                            [
                                'route' => 'admin.guides.index',
                                'match' => ['admin.guides.index', 'admin.guides.edit'],
                                'label' => 'Semua Panduan',
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" /></svg>'
                            ],
                            [
                                'route' => 'admin.guides.create',
                                'label' => 'Tambah Panduan',
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" /></svg>'
                            ],
                            [
                                'route' => 'admin.guides.categories',
                                'label' => 'Kategori Panduan',
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z" /><path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z" /></svg>'
                            ],
                        ]
                    ],
                    [
                        'label' => 'Pengguna & Akses',
                        'items' => [
                            [
                                'route' => 'admin.users',
                                'match' => ['admin.users', 'admin.users.*'],
                                'label' => 'Manajemen User',
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" /></svg>'
                            ],
                        ]
                    ],
                    [
                        'label' => 'Pengaturan',
                        'items' => [
                            [
                                'route' => 'admin.smtp',
                                'label' => 'SMTP',
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0017.25 4.5h-10.5A2.25 2.25 0 004.5 6.75m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" /></svg>'
                            ],
                            [
                                'route' => 'admin.seo',
                                'match' => ['admin.seo', 'admin.seo.*'],
                                'label' => 'SEO',
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>',
                                'children' => [
                                    ['route' => 'admin.seo', 'label' => 'Dashboard Modul'],
                                    ['route' => 'admin.seo.meta', 'label' => 'Meta Tag & Judul'],
                                    ['route' => 'admin.seo.social', 'label' => 'Social & Open Graph'],
                                    ['route' => 'admin.seo.scripts', 'label' => 'Header & Footer'],
                                    ['route' => 'admin.seo.webmaster', 'label' => 'Webmaster & IndexNow'],
                                    ['route' => 'admin.seo.schema', 'label' => 'Schema JSON-LD'],
                                    ['route' => 'admin.seo.sitemap', 'label' => 'Sitemap XML & RSS'],
                                    ['route' => 'admin.seo.robots', 'label' => 'Robots.txt'],
                                    ['route' => 'admin.seo.llms', 'label' => 'llms.txt (AI SEO)'],
                                    ['route' => 'admin.seo.links-images', 'label' => 'Image SEO & Links'],
                                    ['route' => 'admin.seo.redirects', 'label' => 'Redirects & 404'],
                                    ['route' => 'admin.seo.bulk-editor', 'label' => 'Bulk SEO Editor'],
                                    ['route' => 'admin.seo.analyzer', 'label' => 'Analyzer & Tools'],
                                ],
                            ],
                            [
                                'route' => 'admin.cache',
                                'label' => 'Bersihkan Cache',
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" /></svg>'
                            ],
                            [
                                'route' => 'admin.webhooks',
                                'label' => 'Log Webhook',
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
                            $patterns = $item['match'] ?? [$item['route']];
                            $active = request()->routeIs(...$patterns);
                            $href = \Illuminate\Support\Facades\Route::has($item['route'])
                                ? route($item['route'])
                                : url('/admin/' . ltrim(str_replace('admin.', '', $item['route']), '/'));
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
                                            $childActive = request()->routeIs($child['route']);
                                            $childHref = \Illuminate\Support\Facades\Route::has($child['route'])
                                                ? route($child['route'])
                                                : url('/admin/seo');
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
                <form method="POST" action="{{ route('logout') }}" class="arc-shell-footer-logout inline shrink-0">
                    @csrf
                    <button type="submit"
                            title="Keluar dari akun admin"
                            aria-label="Keluar dari akun admin"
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
                        aria-label="Buka menu navigasi">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>

                <button type="button" id="adminRailToggle"
                        class="arc-shell-icon-btn hidden lg:inline-flex"
                        data-arc-rail-toggle
                        aria-expanded="true"
                        aria-controls="adminSidebar"
                        aria-label="Ciutkan atau bentangkan sidebar"
                        data-arc-tooltip-always="Ciutkan sidebar [">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <rect x="3" y="3" width="18" height="18" rx="2" />
                        <line x1="9" y1="3" x2="9" y2="21" />
                    </svg>
                </button>

                <span class="arc-shell-topbar-sep hidden lg:inline-block" aria-hidden="true"></span>

                <nav aria-label="Breadcrumb" class="arc-shell-breadcrumb truncate">
                    <span class="hidden sm:inline">Admin</span>
                    <span class="hidden sm:inline opacity-45">/</span>
                    <span class="arc-shell-breadcrumb-current truncate">@yield('page_title', 'Ringkasan')</span>
                </nav>
            </div>

            {{-- Right: Theme Toggle, Storefront, Notification Center & Arc User Menu --}}
            <div class="flex items-center gap-1.5 shrink-0">
                <x-arc-theme-toggle variant="portal" id="adminThemeToggleBtn" />

                {{-- Link to Storefront --}}
                <a href="{{ route('home') }}"
                   class="arc-shell-pill-btn hidden sm:inline-flex">
                    <span>Storefront</span>
                    <svg class="w-3.5 h-3.5 opacity-60" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                    </svg>
                </a>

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

            @if($errors->any())
                <div class="rounded-xl border border-red-200 dark:border-red-800/80 bg-red-50/90 dark:bg-red-950/40 text-red-900 dark:text-red-200 px-4 py-3 text-sm font-normal space-y-1 shadow-2xs">
                    <div class="font-medium">Terjadi kendala pada isian Anda:</div>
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
</body>
</html>

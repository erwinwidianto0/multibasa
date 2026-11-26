<!DOCTYPE html>
<html lang="id">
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
                const isDark = theme === 'dark' || (!theme && window.matchMedia('(prefers-color-scheme: dark)').matches);
                if (isDark) {
                    document.documentElement.setAttribute('data-theme', 'dark');
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.setAttribute('data-theme', 'light');
                    document.documentElement.classList.remove('dark');
                }
            } catch(e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-screen overflow-hidden flex bg-slate-50 dark:bg-[#0c1017] text-slate-900 dark:text-slate-100 antialiased font-sans">

    {{-- Mobile Sidebar Backdrop / Scrim --}}
    <div id="adminSidebarScrim"
         class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-40 lg:hidden hidden transition-opacity duration-200"
         aria-hidden="true"></div>

    {{-- Full-Height Fixed Left Sidebar --}}
    <aside id="adminSidebar"
           class="w-64 lg:w-72 bg-white dark:bg-[#121620] border-r border-slate-200/90 dark:border-slate-800/80 flex flex-col z-50 fixed lg:static inset-y-0 left-0 -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-in-out shrink-0 h-full select-none"
           aria-label="Sidebar Navigasi Admin">

        {{-- Sidebar Brand Header --}}
        <div class="h-16 px-5 border-b border-slate-100 dark:border-slate-800/80 flex items-center justify-between shrink-0">
            <a href="{{ route('admin.index') }}" class="flex items-center gap-3 group min-w-0">
                <img src="{{ asset('images/multibasa-logo.svg') }}" alt="MultiBasa" class="w-8 h-8 rounded-lg shrink-0 transition-transform group-hover:scale-105" width="32" height="32">
                <div class="min-w-0 flex flex-col">
                    <span class="font-medium text-sm tracking-tight text-slate-900 dark:text-white truncate">MultiBasa Admin</span>
                    <span class="text-[10px] font-mono-clean text-teal-800 dark:text-teal-400 font-medium">License Server</span>
                </div>
            </a>
            {{-- Mobile Close Button --}}
            <button type="button" id="adminSidebarCloseBtn"
                    class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                    aria-label="Tutup menu sidebar">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Scrollable Categorized Navigation --}}
        <nav class="flex-1 overflow-y-auto px-3.5 py-4 space-y-6" aria-label="Menu Admin">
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
                                'label' => 'SEO',
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4" /></svg>'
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
                <div class="space-y-1">
                    <div class="px-3 text-[10px] font-mono tracking-wider uppercase text-slate-400 dark:text-slate-400 font-semibold mb-1.5">
                        {{ $group['label'] }}
                    </div>
                    @foreach($group['items'] as $item)
                        @php
                            $patterns = $item['match'] ?? [$item['route']];
                            $active = request()->routeIs(...$patterns);
                            $href = \Illuminate\Support\Facades\Route::has($item['route'])
                                ? route($item['route'])
                                : url('/admin/' . ltrim(str_replace('admin.', '', $item['route']), '/'));
                        @endphp
                        <a href="{{ $href }}"
                           data-active="{{ $active ? 'true' : 'false' }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-normal transition-all duration-150 {{ $active ? 'bg-teal-50/90 dark:bg-teal-950/40 text-teal-900 dark:text-teal-200 font-medium border border-teal-200/80 dark:border-teal-800/60 shadow-2xs' : 'bg-transparent text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-100 hover:bg-slate-100/70 dark:hover:bg-slate-800/40' }}">
                            <span class="{{ $active ? 'text-teal-700 dark:text-teal-300' : 'text-slate-400 dark:text-slate-500' }}">
                                {!! $item['icon'] !!}
                            </span>
                            <span class="truncate">{{ $item['label'] }}</span>
                            @if($active)
                                <span class="ml-auto w-1.5 h-1.5 rounded-full bg-teal-600 dark:bg-teal-400"></span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>

        {{-- Sidebar Footer: Admin Profile & Logout --}}
        <div class="p-3.5 border-t border-slate-100 dark:border-slate-800/80 shrink-0 bg-slate-50/50 dark:bg-[#10131c]">
            <div class="flex items-center gap-3 p-2 rounded-xl">
                <div class="w-8 h-8 rounded-full bg-teal-100 dark:bg-teal-950 text-teal-900 dark:text-teal-200 border border-teal-200/80 dark:border-teal-800 flex items-center justify-center font-medium text-xs shrink-0">
                    {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <div class="font-medium text-xs text-slate-900 dark:text-white truncate">{{ auth()->user()->name }}</div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 font-mono-clean truncate">{{ auth()->user()->email }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="inline shrink-0">
                    @csrf
                    <button type="submit"
                            title="Keluar dari akun admin"
                            class="p-1.5 rounded-lg text-slate-400 hover:text-red-600 dark:hover:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40 transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Main Content Shell (Header + Scrollable Viewport) --}}
    <div class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">

        {{-- Top App Bar --}}
        <header class="h-16 border-b border-slate-200/80 dark:border-slate-800/80 bg-white/85 dark:bg-[#121620]/85 backdrop-blur-md px-4 sm:px-6 lg:px-8 flex items-center justify-between shrink-0 z-30">
            {{-- Left: Mobile Toggle & Breadcrumbs --}}
            <div class="flex items-center gap-3.5 min-w-0">
                <button type="button" id="adminSidebarOpenBtn"
                        class="lg:hidden p-2 rounded-xl text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                        aria-label="Buka menu navigasi">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>

                <div class="flex items-center gap-2 text-xs font-normal text-slate-500 dark:text-slate-400 truncate">
                    <span class="text-slate-400 dark:text-slate-400 hidden sm:inline">Admin</span>
                    <span class="text-slate-300 dark:text-slate-400 hidden sm:inline">/</span>
                    <span class="font-medium text-slate-900 dark:text-slate-100 truncate">@yield('page_title', 'Ringkasan')</span>
                </div>
            </div>

            {{-- Right: Actions & Theme Switcher --}}
            <div class="flex items-center gap-2.5 shrink-0">
                {{-- Theme Switcher --}}
                <button type="button" class="arc-theme-toggle p-2 rounded-xl text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                        aria-label="Ganti mode tampilan (terang/gelap)" title="Ganti mode tampilan">
                    <svg class="w-4 h-4 arc-theme-icon-sun" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                    </svg>
                    <svg class="w-4 h-4 arc-theme-icon-moon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                    </svg>
                </button>

                {{-- Link to Storefront --}}
                <a href="{{ route('home') }}"
                   class="px-3 py-1.5 rounded-xl text-xs font-normal text-slate-700 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-[#121620] hover:bg-slate-50 dark:hover:bg-slate-800/60 transition-all flex items-center gap-1.5 shadow-2xs">
                    <span>Storefront</span>
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                    </svg>
                </a>

                {{-- Link to Customer Portal --}}
                <a href="{{ route('dashboard') }}"
                   class="px-3 py-1.5 rounded-xl text-xs font-normal text-slate-700 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-[#121620] hover:bg-slate-50 dark:hover:bg-slate-800/60 transition-all hidden sm:inline-flex items-center gap-1.5 shadow-2xs">
                    <span>Portal User</span>
                </a>
            </div>
        </header>

        {{-- Main Scrollable Viewport --}}
        <main class="flex-1 overflow-y-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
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

    {{-- Lightweight Sidebar Drawer Handler --}}
    <script>
        (function() {
            const sidebar = document.getElementById('adminSidebar');
            const scrim = document.getElementById('adminSidebarScrim');
            const openBtn = document.getElementById('adminSidebarOpenBtn');
            const closeBtn = document.getElementById('adminSidebarCloseBtn');

            function openSidebar() {
                if (!sidebar || !scrim) return;
                sidebar.classList.remove('-translate-x-full');
                scrim.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
            }

            function closeSidebar() {
                if (!sidebar || !scrim) return;
                sidebar.classList.add('-translate-x-full');
                scrim.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }

            if (openBtn) openBtn.addEventListener('click', openSidebar);
            if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
            if (scrim) scrim.addEventListener('click', closeSidebar);
        })();
    </script>
</body>
</html>

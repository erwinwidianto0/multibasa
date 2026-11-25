<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Customer Portal: MultiBasa')</title>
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
    <div id="portalSidebarScrim"
         class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-40 lg:hidden hidden transition-opacity duration-200"
         aria-hidden="true"></div>

    {{-- Full-Height Fixed Left Sidebar --}}
    <aside id="portalSidebar"
           class="w-64 lg:w-72 bg-white dark:bg-[#121620] border-r border-slate-200/90 dark:border-slate-800/80 flex flex-col z-50 fixed lg:static inset-y-0 left-0 -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-in-out shrink-0 h-full select-none"
           aria-label="Sidebar Navigasi Portal">

        {{-- Sidebar Brand Header --}}
        <div class="h-16 px-5 border-b border-slate-100 dark:border-slate-800/80 flex items-center justify-between shrink-0">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 group min-w-0">
                <img src="{{ asset('images/multibasa-logo.svg') }}" alt="MultiBasa" class="w-8 h-8 rounded-lg shrink-0 transition-transform group-hover:scale-105" width="32" height="32">
                <div class="min-w-0 flex flex-col">
                    <span class="font-medium text-sm tracking-tight text-slate-900 dark:text-white truncate">MultiBasa Portal</span>
                    <span class="text-[10px] font-mono-clean text-teal-800 dark:text-teal-400 font-medium">Customer portal</span>
                </div>
            </a>
            {{-- Mobile Close Button --}}
            <button type="button" id="portalSidebarCloseBtn"
                    class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                    aria-label="Tutup menu sidebar">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Scrollable Categorized Navigation --}}
        <nav class="flex-1 overflow-y-auto px-3.5 py-4 space-y-6" aria-label="Menu Portal">
            @php
                $navGroups = [
                    [
                        'label' => 'Ikhtisar',
                        'items' => [
                            [
                                'route' => 'dashboard',
                                'label' => 'Ringkasan akun',
                                'active' => request()->routeIs('dashboard'),
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>'
                            ]
                        ]
                    ],
                    [
                        'label' => 'Produk & Lisensi',
                        'items' => [
                            [
                                'route' => 'portal.licenses',
                                'label' => 'Lisensi pro saya',
                                'active' => request()->routeIs('portal.licenses*'),
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" /></svg>'
                            ],
                            [
                                'route' => 'portal.domains',
                                'label' => 'Domain terhubung',
                                'active' => request()->routeIs('portal.domains*'),
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" /></svg>'
                            ]
                        ]
                    ],
                    [
                        'label' => 'Transaksi',
                        'items' => [
                            [
                                'route' => 'portal.orders',
                                'label' => 'Riwayat order dan invoice',
                                'active' => request()->routeIs('portal.orders*'),
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>'
                            ]
                        ]
                    ],
                    [
                        'label' => 'Pengaturan',
                        'items' => [
                            [
                                'route' => 'portal.security',
                                'label' => 'Profil & Keamanan',
                                'active' => request()->routeIs('portal.security*') || request()->routeIs('portal.profile*'),
                                'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" /></svg>'
                            ]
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
                            $href = \Illuminate\Support\Facades\Route::has($item['route'])
                                ? route($item['route'])
                                : url('/' . ltrim(str_replace('portal.', 'dashboard/', $item['route']), '/'));
                        @endphp
                        <a href="{{ $href }}"
                           data-active="{{ $item['active'] ? 'true' : 'false' }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-medium transition-all duration-150 {{ $item['active'] ? 'bg-teal-50/90 dark:bg-teal-950/40 text-teal-900 dark:text-teal-200 border border-teal-200/80 dark:border-teal-800/60 shadow-2xs' : 'bg-transparent text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-100 hover:bg-slate-100/70 dark:hover:bg-slate-800/40' }}">
                            <span class="{{ $item['active'] ? 'text-teal-700 dark:text-teal-300' : 'text-slate-400 dark:text-slate-500' }}">
                                {!! $item['icon'] !!}
                            </span>
                            <span class="truncate">{{ $item['label'] }}</span>
                            @if($item['active'])
                                <span class="ml-auto w-1.5 h-1.5 rounded-full bg-teal-600 dark:bg-teal-400"></span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endforeach

            {{-- Quick Action Card --}}
            <div class="p-3.5 rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-[#151924] space-y-2 text-xs">
                <div class="font-medium text-slate-900 dark:text-white">Ekstensi & Lisensi</div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 leading-relaxed font-normal">
                    Tambah domain atau buka kuota multi-bahasa tanpa batas.
                </p>
                <div class="pt-1 space-y-1.5">
                    <a href="{{ route('pricing') }}"
                       class="arc-btn-primary !w-full !py-2 !text-xs !rounded-xl text-center block">
                        Beli lisensi baru
                    </a>
                    <a href="{{ route('docs') }}"
                       class="arc-btn-secondary !w-full !py-2 !text-xs !rounded-xl text-center block">
                        Panduan instalasi
                    </a>
                </div>
            </div>
        </nav>

        {{-- Sidebar Footer: Customer Profile & Logout --}}
        <div class="p-3.5 border-t border-slate-100 dark:border-slate-800/80 shrink-0 bg-slate-50/50 dark:bg-[#10131c]">
            <div class="flex items-center gap-3 p-2 rounded-xl">
                <div class="w-8 h-8 rounded-full bg-teal-100 dark:bg-teal-950 text-teal-900 dark:text-teal-200 border border-teal-200/80 dark:border-teal-800 flex items-center justify-center font-medium text-xs shrink-0">
                    {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <div class="font-medium text-xs text-slate-900 dark:text-white truncate">{{ auth()->user()->name }}</div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 font-mono-clean truncate">{{ auth()->user()->email }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="inline shrink-0">
                    @csrf
                    <button type="submit"
                            title="Keluar dari portal pelanggan"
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
                <button type="button" id="portalSidebarOpenBtn"
                        class="lg:hidden p-2 rounded-xl text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                        aria-label="Buka menu navigasi">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>

                <div class="flex items-center gap-2 text-xs font-normal text-slate-500 dark:text-slate-400 truncate">
                    <span class="text-slate-400 dark:text-slate-400 hidden sm:inline">Portal Pelanggan</span>
                    <span class="text-slate-300 dark:text-slate-400 hidden sm:inline">/</span>
                    <span class="font-medium text-slate-900 dark:text-slate-100 truncate">@yield('page_title', 'Ringkasan Akun')</span>
                </div>

                {{-- Status Pill (Synchronized with email verification status) --}}
                @if(auth()->check() && auth()->user()->hasVerifiedEmail())
                    <span class="hidden md:inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-mono-clean font-medium text-emerald-800 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200/80 dark:border-emerald-800/60 ml-1.5" title="Alamat email Anda telah diverifikasi">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        <span>Terverifikasi</span>
                    </span>
                @else
                    <span class="hidden md:inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-mono-clean font-medium text-amber-800 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/60 border border-amber-200/80 dark:border-amber-800/60 ml-1.5" title="Alamat email Anda belum diverifikasi">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                        <span>Belum Verifikasi</span>
                    </span>
                @endif
            </div>

            {{-- Right: Actions, WhatsApp Support & Theme Switcher --}}
            <div class="flex items-center gap-2.5 shrink-0">
                @if(!empty($whatsappSupport))
                    <a href="https://wa.me/{{ $whatsappSupport }}?text={{ urlencode('Halo Support MultiBasa, saya butuh bantuan akun ' . (auth()->user()?->email ?? '')) }}"
                       target="_blank" rel="noopener noreferrer"
                       class="px-3 py-1.5 rounded-xl text-xs font-normal text-emerald-800 dark:text-emerald-300 bg-emerald-50/80 dark:bg-emerald-950/40 border border-emerald-200/80 dark:border-emerald-800/60 hover:bg-emerald-100 dark:hover:bg-emerald-900/40 transition-colors hidden sm:inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.312.045-.697.073-2.146-.525-1.745-.722-2.882-2.484-2.969-2.599-.087-.116-.708-.94-0.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.007c.106.005.249-.04.39.299.144.347.491 1.2.534 1.287.043.087.072.188.014.303-.058.116-.087.188-.173.289l-.26.303c-.087.087-.179.182-.077.357.101.174.453.747.971 1.209.668.594 1.232.781 1.406.868.174.087.275.072.376-.044.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.203c.043.072.043.419-.101.824z"/>
                        </svg>
                        <span>WhatsApp Support</span>
                    </a>
                @endif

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

                {{-- Admin Switch if Admin --}}
                @if(auth()->check() && auth()->user()->is_admin)
                    <a href="{{ route('admin.index') }}"
                       class="px-3 py-1.5 rounded-xl text-xs font-normal text-teal-800 dark:text-teal-300 bg-teal-50 dark:bg-teal-950/40 border border-teal-200/80 dark:border-teal-800/60 hover:bg-teal-100 dark:hover:bg-teal-900/40 transition-colors hidden sm:inline-flex items-center gap-1.5 shadow-2xs">
                        <span>Panel Admin</span>
                    </a>
                @endif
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
                    <div class="font-medium">Terjadi kendala pada akun Anda:</div>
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
                            <span class="font-medium text-amber-950 dark:text-amber-100">Email belum diverifikasi ({{ auth()->user()->email }}).</span>
                            <span class="text-amber-800/90 dark:text-amber-300/90 hidden sm:inline ml-1">Silakan periksa kotak masuk atau spam email Anda.</span>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('verification.send') }}" class="shrink-0">
                        @csrf
                        <button type="submit" class="px-2.5 py-1 rounded-lg font-medium text-[11px] bg-amber-200/80 dark:bg-amber-900/70 hover:bg-amber-300 dark:hover:bg-amber-800 text-amber-950 dark:text-amber-100 transition-colors inline-flex items-center gap-1.5 shadow-2xs cursor-pointer">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                            </svg>
                            <span>Kirim Ulang Email</span>
                        </button>
                    </form>
                </div>
            @endif

            {{-- Portal Content Body --}}
            @yield('portal_content')
        </main>
    </div>

    {{-- Lightweight Portal Sidebar Drawer & Nav Smooth Scroll --}}
    <script>
        (function() {
            const sidebar = document.getElementById('portalSidebar');
            const scrim = document.getElementById('portalSidebarScrim');
            const openBtn = document.getElementById('portalSidebarOpenBtn');
            const closeBtn = document.getElementById('portalSidebarCloseBtn');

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

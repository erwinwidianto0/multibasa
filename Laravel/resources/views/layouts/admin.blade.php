<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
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
<body class="min-h-screen arc-grid-canvas text-slate-900">
    {{-- Arc Site Header (@uiarc/site-header studio layout) --}}
    <header class="arc-site-header sticky" id="siteHeader">
        <div class="arc-site-header-inner">
            <div class="arc-site-header-bar justify-between">
                <div class="arc-site-header-brand-slot">
                    <a href="{{ route('admin.index') }}" class="arc-site-header-brand group">
                        <img src="{{ asset('images/multibasa-logo.svg') }}" alt="MultiBasa" class="w-7 h-7 rounded-lg shrink-0 transition-transform group-hover:scale-105" width="28" height="28">
                        <span class="font-medium text-[15px] tracking-tight text-slate-900">MultiBasa Admin</span>
                    </a>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-mono-clean text-slate-600 bg-slate-100 border border-slate-200/80 ml-2">
                        License Server
                    </span>
                </div>
                <div class="arc-site-header-actions">
                    {{-- Arc Theme Toggle (Light / Dark) --}}
                    <button type="button" class="arc-theme-toggle" aria-label="Ganti mode tampilan (terang/gelap)" title="Ganti mode tampilan">
                        <svg class="w-4 h-4 arc-theme-icon-sun" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                        </svg>
                        <svg class="w-4 h-4 arc-theme-icon-moon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                        </svg>
                    </button>

                    <a href="{{ route('home') }}" class="arc-site-header-action secondary">Lihat storefront</a>
                    <a href="{{ route('dashboard') }}" class="arc-site-header-action secondary">Portal user</a>
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="arc-site-header-action secondary">Keluar</button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 grid grid-cols-1 lg:grid-cols-[240px_minmax(0,1fr)] gap-8 items-start">
        {{-- Sidebar Navigation (uiarc workspace-sidebar) --}}
        <aside class="space-y-4">
            <div class="border border-slate-200/90 rounded-[20px] p-4 bg-white space-y-2">
                <div class="text-[11px] font-medium text-slate-400">Panel Kontrol Lisensi</div>
                <div class="font-medium text-xs text-slate-800 truncate">{{ auth()->user()->name }}</div>
                <div class="text-[11px] text-slate-500 font-mono-clean truncate">{{ auth()->user()->email }}</div>
            </div>

            <nav class="border border-slate-200/80 rounded-[20px] p-2 flex flex-row lg:flex-col gap-1 overflow-x-auto bg-white text-xs" aria-label="Navigasi admin">
                @php
                    $nav = [
                        [
                            'route' => 'admin.index',
                            'label' => 'Ringkasan',
                            'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>'
                        ],
                        [
                            'route' => 'admin.orders',
                            'label' => 'Order & Verifikasi',
                            'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>'
                        ],
                        [
                            'route' => 'admin.bank-accounts',
                            'label' => 'Rekening Bank',
                            'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>'
                        ],
                        [
                            'route' => 'admin.licenses',
                            'label' => 'Lisensi',
                            'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" /></svg>'
                        ],
                        [
                            'route' => 'admin.releases',
                            'label' => 'Rilis Pro (.zip)',
                            'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10" /></svg>'
                        ],
                        [
                            'route' => 'admin.coupons',
                            'label' => 'Kupon Promo',
                            'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" /></svg>'
                        ],
                        [
                            'route' => 'admin.webhooks',
                            'label' => 'Log Webhook',
                            'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>'
                        ],
                        [
                            'route' => 'admin.seo',
                            'label' => 'SEO & Skrip Web',
                            'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4" /></svg>'
                        ],
                    ];
                @endphp
                @foreach($nav as $item)
                    @php $active = request()->routeIs($item['route']); @endphp
                    <a href="{{ route($item['route']) }}"
                       class="px-3 py-2 rounded-xl text-xs whitespace-nowrap transition-all flex items-center gap-2.5 {{ $active ? 'bg-slate-100 text-teal-900 font-medium border border-slate-200/90' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70 font-normal active:scale-[0.98]' }}">
                        <span class="{{ $active ? 'text-teal-700' : 'text-slate-400' }}">{!! $item['icon'] !!}</span>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>
        </aside>

        {{-- Main Admin View Area --}}
        <main class="space-y-6 min-w-0">
            @if(session('status'))
                <div class="rounded-xl border border-teal-200 bg-teal-50/90 text-teal-950 px-4 py-3 text-sm font-normal">
                    {{ session('status') }}
                </div>
            @endif

            @if($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50/90 text-red-900 px-4 py-3 text-sm font-normal">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('admin_content')
        </main>
    </div>
</body>
</html>

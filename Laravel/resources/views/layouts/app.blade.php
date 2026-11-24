<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'MultiBasa: Plugin Terjemahan AI WordPress BYOK')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/multibasa-logo.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/multibasa-logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col arc-grid-canvas text-slate-900 selection:bg-teal-100 selection:text-teal-900">
    {{-- Arc Site Header (@uiarc/site-header centered capsule) --}}
    <header class="arc-site-header sticky" data-variant="centered" id="siteHeader">
        <div class="arc-site-header-inner">
            <div class="arc-site-header-bar">
                {{-- Brand slot --}}
                <div class="arc-site-header-brand-slot">
                    <a href="{{ route('home') }}" class="arc-site-header-brand group">
                        <img src="{{ asset('images/multibasa-logo.svg') }}" alt="MultiBasa" class="w-7 h-7 rounded-lg shrink-0 transition-transform group-hover:scale-105" width="28" height="28">
                        <span class="tracking-tight text-slate-900 font-medium">MultiBasa</span>
                    </a>
                    <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-mono-clean text-slate-600 bg-slate-100 border border-slate-200/80 ml-2">
                        BYOK AI
                    </span>
                </div>

                {{-- Centered Capsule Nav (Arc Segmented Control) --}}
                <nav class="arc-site-header-nav" aria-label="Navigasi utama">
                    <ul class="arc-site-header-nav-list">
                        <li><a href="{{ route('home') }}" class="arc-site-header-nav-item" {!! request()->routeIs('home') ? 'data-current="true" aria-current="page"' : '' !!}>Beranda</a></li>
                        <li><a href="{{ route('features') }}" class="arc-site-header-nav-item" {!! request()->routeIs('features') ? 'data-current="true" aria-current="page"' : '' !!}>Fitur</a></li>
                        <li><a href="{{ route('pricing') }}" class="arc-site-header-nav-item" {!! request()->routeIs('pricing') ? 'data-current="true" aria-current="page"' : '' !!}>Harga</a></li>
                        <li><a href="{{ route('about') }}" class="arc-site-header-nav-item" {!! request()->routeIs('about') ? 'data-current="true" aria-current="page"' : '' !!}>Tentang</a></li>
                        <li><a href="{{ route('docs') }}" class="arc-site-header-nav-item" {!! request()->routeIs('docs') ? 'data-current="true" aria-current="page"' : '' !!}>Panduan</a></li>
                        <li><a href="{{ route('contact') }}" class="arc-site-header-nav-item" {!! request()->routeIs('contact') ? 'data-current="true" aria-current="page"' : '' !!}>Kontak</a></li>
                    </ul>
                </nav>

                {{-- Actions slot --}}
                <div class="arc-site-header-actions">
                    @auth
                        @if(auth()->user()->is_admin)
                            <a href="{{ route('admin.index') }}" class="arc-site-header-action secondary arc-site-header-wide-only">Admin</a>
                        @endif
                        <a href="{{ route('dashboard') }}" class="arc-site-header-action primary">Portal</a>
                        <form method="POST" action="{{ route('logout') }}" class="inline arc-site-header-wide-only">
                            @csrf
                            <button type="submit" class="arc-site-header-action secondary">Keluar</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="arc-site-header-action secondary arc-site-header-wide-only">Masuk</a>
                        <a href="{{ route('pricing') }}" class="arc-site-header-action primary">Beli lisensi</a>
                    @endauth

                    {{-- Mobile Hamburger Menu Button --}}
                    <button type="button" class="arc-site-header-menu-button" id="siteHeaderMenuBtn" aria-label="Menu navigasi" aria-expanded="false" aria-controls="siteHeaderSheet">
                        <svg class="w-5 h-5 menu-open-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                        <svg class="w-5 h-5 menu-close-icon hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        {{-- Mobile Scrim --}}
        <div class="arc-site-header-scrim" id="siteHeaderScrim"></div>

        {{-- Mobile Sheet --}}
        <div class="arc-site-header-sheet" id="siteHeaderSheet">
            <div class="arc-site-header-sheet-inner">
                <ul class="sheetList space-y-1">
                    <li class="sheetItem"><a href="{{ route('home') }}" class="sheetRow {{ request()->routeIs('home') ? 'text-teal-900 font-medium' : 'text-slate-700' }}"><span>Beranda</span>@if(request()->routeIs('home'))<span class="sheetDot"></span>@endif</a></li>
                    <li class="sheetItem"><a href="{{ route('features') }}" class="sheetRow {{ request()->routeIs('features') ? 'text-teal-900 font-medium' : 'text-slate-700' }}"><span>Fitur</span>@if(request()->routeIs('features'))<span class="sheetDot"></span>@endif</a></li>
                    <li class="sheetItem"><a href="{{ route('pricing') }}" class="sheetRow {{ request()->routeIs('pricing') ? 'text-teal-900 font-medium' : 'text-slate-700' }}"><span>Harga</span>@if(request()->routeIs('pricing'))<span class="sheetDot"></span>@endif</a></li>
                    <li class="sheetItem"><a href="{{ route('about') }}" class="sheetRow {{ request()->routeIs('about') ? 'text-teal-900 font-medium' : 'text-slate-700' }}"><span>Tentang</span>@if(request()->routeIs('about'))<span class="sheetDot"></span>@endif</a></li>
                    <li class="sheetItem"><a href="{{ route('docs') }}" class="sheetRow {{ request()->routeIs('docs') ? 'text-teal-900 font-medium' : 'text-slate-700' }}"><span>Panduan</span>@if(request()->routeIs('docs'))<span class="sheetDot"></span>@endif</a></li>
                    <li class="sheetItem"><a href="{{ route('contact') }}" class="sheetRow {{ request()->routeIs('contact') ? 'text-teal-900 font-medium' : 'text-slate-700' }}"><span>Kontak</span>@if(request()->routeIs('contact'))<span class="sheetDot"></span>@endif</a></li>
                </ul>
                <div class="sheetActions">
                    @auth
                        @if(auth()->user()->is_admin)
                            <a href="{{ route('admin.index') }}" class="arc-site-header-action secondary w-full">Admin</a>
                        @endif
                        <a href="{{ route('dashboard') }}" class="arc-site-header-action primary w-full">Portal</a>
                        <form method="POST" action="{{ route('logout') }}" class="col-span-2">
                            @csrf
                            <button type="submit" class="arc-site-header-action secondary w-full">Keluar</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="arc-site-header-action secondary w-full">Masuk</a>
                        <a href="{{ route('pricing') }}" class="arc-site-header-action primary w-full">Beli lisensi</a>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    <main class="flex-1">
        @if(session('status'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-5">
                <div class="rounded-lg border border-teal-200 bg-teal-50/90 text-teal-950 px-4 py-3 text-sm font-normal">
                    {{ session('status') }}
                </div>
            </div>
        @endif

        @if($errors->any())
            <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-5">
                <div class="rounded-lg border border-red-200 bg-red-50/90 text-red-900 px-4 py-3 text-sm font-normal">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    {{-- Structured 4-Column Engineering Footer (uiarc site-footer columns) --}}
    <footer class="bg-white border-t border-[var(--border)] mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-14">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-8 lg:gap-12">
                <div class="md:col-span-5 space-y-3.5">
                    <div class="flex items-center gap-2.5">
                        <img src="{{ asset('images/multibasa-logo.svg') }}" alt="MultiBasa" class="w-7 h-7 rounded-lg shrink-0" width="28" height="28">
                        <span class="font-medium text-[15px] text-slate-900 tracking-tight">MultiBasa</span>
                    </div>
                    <p class="text-xs text-slate-600 leading-relaxed font-normal max-w-sm">
                        Plugin terjemahan AI mandiri untuk WordPress dan WooCommerce. Menggunakan sistem BYOK (Bring Your Own Key) tanpa markup biaya per kata, 100% tersimpan aman di database lokal Anda.
                    </p>
                    <div class="pt-2 text-xs text-slate-500 font-normal">
                        Semua sistem operasional dan rilis stabil aktif
                    </div>
                </div>

                <div class="md:col-span-2 space-y-3">
                    <div class="text-xs font-medium text-slate-900 tracking-tight">Navigasi</div>
                    <ul class="space-y-2 text-xs text-slate-600 font-normal">
                        <li><a href="{{ route('home') }}" class="hover:text-slate-900 transition-colors">Beranda</a></li>
                        <li><a href="{{ route('features') }}" class="hover:text-slate-900 transition-colors">Fitur teknis</a></li>
                        <li><a href="{{ route('pricing') }}" class="hover:text-slate-900 transition-colors">Paket harga</a></li>
                        <li><a href="{{ route('about') }}" class="hover:text-slate-900 transition-colors">Tentang kami</a></li>
                        <li><a href="{{ route('docs') }}" class="hover:text-slate-900 transition-colors">Panduan cepat</a></li>
                        <li><a href="{{ route('contact') }}" class="hover:text-slate-900 transition-colors">Kontak dukungan</a></li>
                    </ul>
                </div>

                <div class="md:col-span-3 space-y-3">
                    <div class="text-xs font-medium text-slate-900 tracking-tight">Teknologi dan standar</div>
                    <ul class="space-y-2 text-xs text-slate-600 font-normal">
                        <li><span class="text-slate-600">Elementor v3 dan v4 atomic</span></li>
                        <li><span class="text-slate-600">WooCommerce HPOS ready</span></li>
                        <li><span class="text-slate-600">International SEO BCP 47</span></li>
                        <li><span class="text-slate-600">Kompilasi ganda PO/MO/L10n</span></li>
                        <li><span class="text-slate-600">Enkripsi AES-256-GCM BYOK</span></li>
                    </ul>
                </div>

                <div class="md:col-span-2 space-y-3">
                    <div class="text-xs font-medium text-slate-900 tracking-tight">Akun dan bantuan</div>
                    <ul class="space-y-2 text-xs text-slate-600 font-normal">
                        <li><a href="{{ route('login') }}" class="hover:text-slate-900 transition-colors">Masuk portal</a></li>
                        <li><a href="{{ route('download.free') }}" class="hover:text-slate-900 transition-colors">Download gratis (.zip)</a></li>
                        <li><a href="{{ route('pricing') }}" class="hover:text-slate-900 transition-colors">Agency Lifetime</a></li>
                        <li><a href="{{ route('docs') }}#server" class="hover:text-slate-900 transition-colors">Konfigurasi server</a></li>
                        <li><a href="{{ route('contact') }}" class="hover:text-slate-900 transition-colors">Bantuan teknis</a></li>
                    </ul>
                </div>
            </div>

            <div class="border-t border-slate-200/80 mt-12 pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500 font-normal">
                <div>&copy; {{ date('Y') }} MultiBasa. Hak cipta dilindungi undang-undang.</div>
                <div class="flex items-center gap-4">
                    <span>WordPress 6.4–6.8+</span>
                    <span>PHP 8.0–8.4+</span>
                    <span>Tanpa biaya per kata</span>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>

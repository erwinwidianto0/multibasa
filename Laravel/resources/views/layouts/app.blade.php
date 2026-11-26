<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $siteSettings['meta_title'] ?? 'MultiBasa: Plugin Terjemahan AI WordPress BYOK')</title>
    @php
        $siteTitle = $siteSettings['meta_title'] ?? 'MultiBasa: Plugin Terjemahan AI WordPress BYOK';
        $siteDesc = $siteSettings['meta_description'] ?? 'MultiBasa adalah plugin WordPress revolusioner untuk menerjemahkan konten, WooCommerce HPOS, Elementor, dan Gettext menggunakan model AI mandiri (BYOK) tanpa biaya sewa per kata.';
        $siteKeywords = $siteSettings['meta_keywords'] ?? 'wordpress plugin, translate wordpress, ai translation, byok, woocommerce multilingual, elementor translator, gettext ai';
        $siteRobots = $siteSettings['robots_indexing'] ?? 'index, follow';
        $canonicalBase = rtrim((string) ($siteSettings['canonical_base_url'] ?? config('app.url')), '/');
        $currentPath = ltrim(request()->getPathInfo(), '/');
        $canonicalUrl = $currentPath !== '' ? $canonicalBase . '/' . $currentPath : $canonicalBase;
        $ogImage = !empty($siteSettings['og_image_url']) ? $siteSettings['og_image_url'] : asset('images/multibasa-logo.png');
    @endphp
    <meta name="description" content="@yield('meta_description', $siteDesc)">
    <meta name="keywords" content="{{ $siteKeywords }}">
    <meta name="robots" content="@yield('robots', $siteRobots)">
    <link rel="canonical" href="@yield('canonical_url', $canonicalUrl)">

    {{-- Open Graph / Facebook --}}
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:url" content="@yield('canonical_url', $canonicalUrl)">
    <meta property="og:title" content="@yield('title', $siteTitle)">
    <meta property="og:description" content="@yield('meta_description', $siteDesc)">
    <meta property="og:image" content="@yield('og_image', $ogImage)">
    @hasSection('og_image_alt')
        <meta property="og:image:alt" content="@yield('og_image_alt')">
    @endif
    <meta property="og:site_name" content="MultiBasa">
    <meta property="og:locale" content="id_ID">
    @hasSection('article_published_time')
        <meta property="article:published_time" content="@yield('article_published_time')">
    @endif
    @hasSection('article_modified_time')
        <meta property="article:modified_time" content="@yield('article_modified_time')">
    @endif
    @hasSection('article_author')
        <meta property="article:author" content="@yield('article_author')">
    @endif
    @hasSection('article_section')
        <meta property="article:section" content="@yield('article_section')">
    @endif

    {{-- Twitter --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="@yield('canonical_url', $canonicalUrl)">
    <meta name="twitter:title" content="@yield('title', $siteTitle)">
    <meta name="twitter:description" content="@yield('meta_description', $siteDesc)">
    <meta name="twitter:image" content="@yield('og_image', $ogImage)">
    @hasSection('og_image_alt')
        <meta name="twitter:image:alt" content="@yield('og_image_alt')">
    @endif

    @stack('head')

    <link rel="icon" type="image/svg+xml" href="{{ asset('images/multibasa-logo.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/multibasa-logo.png') }}">

    {{-- Custom Head Code Injection (Google Analytics, GTM, Meta Verification, Custom CSS) --}}
    @if(!empty($siteSettings['custom_head_code']))
        {!! $siteSettings['custom_head_code'] !!}
    @endif
    <script>
        (function() {
            try {
                const urlParams = new URLSearchParams(window.location.search);
                const qTheme = urlParams.get('theme');
                if (qTheme === 'dark' || qTheme === 'light') {
                    localStorage.setItem('theme', qTheme);
                }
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
<body class="min-h-screen flex flex-col arc-grid-canvas text-slate-900">
    {{-- Custom Body Open Code Injection (e.g. GTM noscript iframe) --}}
    @if(!empty($siteSettings['custom_body_open_code']))
        {!! $siteSettings['custom_body_open_code'] !!}
    @endif

    {{-- Arc Site Header (@uiarc/site-header centered capsule) --}}
    <header class="arc-site-header sticky" data-variant="centered" id="siteHeader">
        <div class="arc-site-header-inner">
            <div class="arc-site-header-bar">
                {{-- Brand slot --}}
                <div class="arc-site-header-brand-slot">
                    <a href="{{ route('home') }}" class="arc-site-header-brand group">
                        <img src="{{ asset('images/multibasa-logo.svg') }}" alt="MultiBasa" class="w-7 h-7 rounded-lg shrink-0 transition-transform group-hover:scale-105" width="28" height="28">
                        <span class="tracking-tight text-slate-900 dark:text-white font-medium">MultiBasa</span>
                    </a>
                </div>

                {{-- Centered Capsule Nav (Arc Segmented Control) --}}
                <nav class="arc-site-header-nav" aria-label="Navigasi utama">
                    <ul class="arc-site-header-nav-list">
                        <li><a href="{{ route('home') }}" class="arc-site-header-nav-item" {!! request()->routeIs('home') ? 'data-current="true" aria-current="page"' : '' !!}>Beranda</a></li>
                        <li><a href="{{ route('about') }}" class="arc-site-header-nav-item" {!! request()->routeIs('about') ? 'data-current="true" aria-current="page"' : '' !!}>Tentang</a></li>
                        <li><a href="{{ route('features') }}" class="arc-site-header-nav-item" {!! request()->routeIs('features') ? 'data-current="true" aria-current="page"' : '' !!}>Fitur</a></li>
                        <li><a href="{{ route('pricing') }}" class="arc-site-header-nav-item" {!! request()->routeIs('pricing') ? 'data-current="true" aria-current="page"' : '' !!}>Harga</a></li>
                        <li><a href="{{ route('docs') }}" class="arc-site-header-nav-item" {!! request()->routeIs('docs', 'docs.*') ? 'data-current="true" aria-current="page"' : '' !!}>Panduan</a></li>
                        <li><a href="{{ route('contact') }}" class="arc-site-header-nav-item" {!! request()->routeIs('contact') ? 'data-current="true" aria-current="page"' : '' !!}>Kontak</a></li>
                    </ul>
                </nav>

                {{-- Actions slot --}}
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

                    @auth
                        @php
                            $authUser = auth()->user();
                            $nameParts = preg_split('/\s+/', trim((string) ($authUser->name ?? '')));
                            $userInitials = strtoupper(
                                mb_substr((string) ($nameParts[0] ?? 'U'), 0, 1)
                                . (count($nameParts) > 1 ? mb_substr((string) end($nameParts), 0, 1) : '')
                            ) ?: 'U';
                        @endphp
                        <a href="{{ route('dashboard') }}" class="arc-site-header-action primary">Portal</a>
                        <div class="arc-user-menu arc-site-header-wide-only">
                            <button type="button"
                                    class="arc-user-menu-trigger"
                                    id="siteHeaderUserBtn"
                                    aria-haspopup="menu"
                                    aria-expanded="false"
                                    aria-controls="siteHeaderUserMenu"
                                    aria-label="Menu akun {{ $authUser->name }}">
                                <span class="arc-user-avatar" aria-hidden="true">{{ $userInitials }}</span>
                                <svg class="arc-user-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="6 9 12 15 18 9"></polyline>
                                </svg>
                            </button>

                            <div class="arc-user-menu-popover"
                                 id="siteHeaderUserMenu"
                                 role="menu"
                                 aria-labelledby="siteHeaderUserBtn"
                                 hidden>
                                <div class="arc-user-menu-head">
                                    <span class="arc-user-avatar is-lg" aria-hidden="true">{{ $userInitials }}</span>
                                    <div class="arc-user-menu-info">
                                        <div class="arc-user-menu-name-row">
                                            <span class="arc-user-menu-name">{{ $authUser->name }}</span>
                                            @if($authUser->is_admin)
                                                <span class="arc-user-menu-badge">Admin</span>
                                            @endif
                                        </div>
                                        <div class="arc-user-menu-email">{{ $authUser->email }}</div>
                                    </div>
                                </div>

                                <div class="arc-user-menu-group">
                                    @if($authUser->is_admin)
                                        <a href="{{ route('admin.index') }}" class="arc-user-menu-item" role="menuitem">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="14" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect></svg>
                                            <span>Panel Admin</span>
                                        </a>
                                    @endif
                                    <a href="{{ route('dashboard') }}" class="arc-user-menu-item" role="menuitem">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                                        <span>Portal Pelanggan</span>
                                    </a>
                                    <a href="{{ route('portal.licenses') }}" class="arc-user-menu-item" role="menuitem">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"></path></svg>
                                        <span>Lisensi Saya</span>
                                    </a>
                                    <a href="{{ route('portal.orders') }}" class="arc-user-menu-item" role="menuitem">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                                        <span>Riwayat Order</span>
                                    </a>
                                    <a href="{{ route('portal.security') }}" class="arc-user-menu-item" role="menuitem">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                                        <span>Keamanan Akun</span>
                                    </a>
                                </div>

                                <div class="arc-user-menu-footer">
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="arc-user-menu-item is-danger" role="menuitem">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                                            <span>Keluar</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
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
                    <li class="sheetItem"><a href="{{ route('about') }}" class="sheetRow {{ request()->routeIs('about') ? 'text-teal-900 font-medium' : 'text-slate-700' }}"><span>Tentang</span>@if(request()->routeIs('about'))<span class="sheetDot"></span>@endif</a></li>
                    <li class="sheetItem"><a href="{{ route('features') }}" class="sheetRow {{ request()->routeIs('features') ? 'text-teal-900 font-medium' : 'text-slate-700' }}"><span>Fitur</span>@if(request()->routeIs('features'))<span class="sheetDot"></span>@endif</a></li>
                    <li class="sheetItem"><a href="{{ route('pricing') }}" class="sheetRow {{ request()->routeIs('pricing') ? 'text-teal-900 font-medium' : 'text-slate-700' }}"><span>Harga</span>@if(request()->routeIs('pricing'))<span class="sheetDot"></span>@endif</a></li>
                    <li class="sheetItem"><a href="{{ route('docs') }}" class="sheetRow {{ request()->routeIs('docs', 'docs.*') ? 'text-teal-900 font-medium' : 'text-slate-700' }}"><span>Panduan</span>@if(request()->routeIs('docs', 'docs.*'))<span class="sheetDot"></span>@endif</a></li>
                    <li class="sheetItem"><a href="{{ route('contact') }}" class="sheetRow {{ request()->routeIs('contact') ? 'text-teal-900 font-medium' : 'text-slate-700' }}"><span>Kontak</span>@if(request()->routeIs('contact'))<span class="sheetDot"></span>@endif</a></li>
                </ul>
                <div class="pt-3 pb-2 px-1 flex items-center justify-between border-t border-slate-200/80">
                    <span class="text-xs text-slate-600 font-medium">Mode Tampilan</span>
                    <button type="button" class="arc-theme-toggle" aria-label="Ganti mode tampilan (terang/gelap)" title="Ganti mode tampilan">
                        <svg class="w-4 h-4 arc-theme-icon-sun" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                        </svg>
                        <svg class="w-4 h-4 arc-theme-icon-moon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                        </svg>
                    </button>
                </div>
                @auth
                    <div class="arc-sheet-user-card">
                        <span class="arc-user-avatar is-lg" aria-hidden="true">{{ $userInitials }}</span>
                        <div class="arc-user-menu-info">
                            <div class="arc-user-menu-name-row">
                                <span class="arc-user-menu-name">{{ $authUser->name }}</span>
                                @if($authUser->is_admin)
                                    <span class="arc-user-menu-badge">Admin</span>
                                @endif
                            </div>
                            <div class="arc-user-menu-email">{{ $authUser->email }}</div>
                        </div>
                    </div>
                @endauth
                <div class="sheetActions">
                    @auth
                        @if($authUser->is_admin)
                            <a href="{{ route('admin.index') }}" class="arc-site-header-action secondary w-full">Panel Admin</a>
                            <a href="{{ route('dashboard') }}" class="arc-site-header-action primary w-full">Portal</a>
                        @else
                            <a href="{{ route('dashboard') }}" class="arc-site-header-action primary col-span-2 w-full">Portal Pelanggan</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}" class="col-span-2">
                            @csrf
                            <button type="submit" class="arc-site-header-action danger w-full">Keluar</button>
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

    {{-- Arc UI Site Footer (@uiarc/site-footer) --}}
    <footer class="arc-footer mt-auto" data-variant="columns" aria-label="Site Footer">
        <div class="arc-footer-inner">
            <div class="arc-footer-top">
                {{-- Intro & Newsletter --}}
                <div class="arc-footer-intro">
                    <div class="arc-footer-brand-row">
                        <img src="{{ asset('images/multibasa-logo.svg') }}" alt="MultiBasa" class="arc-footer-brand-mark" width="26" height="26">
                        <a href="{{ route('home') }}" class="arc-footer-brand">MultiBasa</a>
                    </div>
                    <p class="arc-footer-tagline">
                        Plugin terjemahan AI mandiri untuk WordPress dan WooCommerce. Bebas sewa bulanan, 100% tersimpan aman di database server Anda.
                    </p>

                    {{-- In-Place Newsletter Signup (@uiarc/site-footer) --}}
                    <form class="arc-footer-newsletter" id="footerNewsletterForm" novalidate aria-labelledby="footer-newsletter-title">
                        <h2 id="footer-newsletter-title" class="arc-footer-newsletter-title">
                            Dapatkan catatan rilis versi baru
                        </h2>
                        <div class="arc-footer-newsletter-row">
                            <label for="footer-email-input" class="sr-only">Alamat email</label>
                            <input
                                id="footer-email-input"
                                class="arc-footer-newsletter-input"
                                type="email"
                                inputmode="email"
                                autocomplete="email"
                                placeholder="emailanda@domain.com"
                                aria-describedby="footer-newsletter-msg"
                            >
                            <button type="submit" class="arc-footer-newsletter-btn">
                                <span>Berlangganan</span>
                            </button>
                        </div>
                        <div class="arc-footer-message-slot" id="footer-newsletter-msg" aria-live="polite">
                            <p class="arc-footer-message">
                                Satu email saat rilis versi baru. Berhenti berlangganan kapan saja.
                            </p>
                        </div>
                    </form>
                </div>

                {{-- 3-Column Navigation --}}
                <nav class="arc-footer-columns" aria-label="Navigasi Footer">
                    <div class="arc-footer-column">
                        <h2>Produk &amp; Lisensi</h2>
                        <ul>
                            <li><a href="{{ route('home') }}" class="arc-footer-link">Beranda</a></li>
                            <li><a href="{{ route('features') }}" class="arc-footer-link">Fitur teknis</a></li>
                            <li><a href="{{ route('pricing') }}" class="arc-footer-link">Paket lisensi</a></li>
                            <li><a href="{{ route('download.free') }}" class="arc-footer-link">Download gratis (.zip)</a></li>
                            <li><a href="{{ route('pricing') }}#agency" class="arc-footer-link">Agency Lifetime</a></li>
                        </ul>
                    </div>

                    <div class="arc-footer-column">
                        <h2>Dokumentasi</h2>
                        <ul>
                            <li><a href="{{ route('docs') }}" class="arc-footer-link">Panduan cepat</a></li>
                            <li><a href="{{ route('docs') }}#byok" class="arc-footer-link">Konfigurasi BYOK</a></li>
                            <li><a href="{{ route('docs') }}#seo" class="arc-footer-link">Standar SEO &amp; RTL</a></li>
                            <li><a href="{{ route('docs') }}#gettext" class="arc-footer-link">Kompilasi PO/MO/L10n</a></li>
                            <li><a href="{{ route('about') }}" class="arc-footer-link">Tentang kami</a></li>
                        </ul>
                    </div>

                    <div class="arc-footer-column">
                        <h2>Komunitas &amp; Akun</h2>
                        <ul>
                            <li><a href="{{ route('login') }}" class="arc-footer-link">Masuk portal</a></li>
                            <li>
                                <a href="https://wa.me/6281234567890" target="_blank" rel="noopener noreferrer" class="arc-footer-link">
                                    <span>WhatsApp Support</span>
                                    <svg class="arc-footer-external" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="7" y1="17" x2="17" y2="7"></line><polyline points="7 7 17 7 17 17"></polyline></svg>
                                </a>
                            </li>
                            <li>
                                <a href="https://wordpress.org/plugins/" target="_blank" rel="noopener noreferrer" class="arc-footer-link">
                                    <span>Forum WordPress.org</span>
                                    <svg class="arc-footer-external" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="7" y1="17" x2="17" y2="7"></line><polyline points="7 7 17 7 17 17"></polyline></svg>
                                </a>
                            </li>
                            <li>
                                <a href="https://github.com/" target="_blank" rel="noopener noreferrer" class="arc-footer-link">
                                    <span>GitHub Repository</span>
                                    <svg class="arc-footer-external" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="7" y1="17" x2="17" y2="7"></line><polyline points="7 7 17 7 17 17"></polyline></svg>
                                </a>
                            </li>
                            <li><a href="{{ route('contact') }}" class="arc-footer-link">Kontak teknis</a></li>
                        </ul>
                    </div>
                </nav>
            </div>

            {{-- Bottom Legal Row --}}
            <div class="arc-footer-bottom">
                <div class="arc-footer-bottom-start">
                    <span class="arc-footer-copyright">
                        &copy; {{ date('Y') }} MultiBasa. Hak cipta dilindungi undang-undang.
                    </span>
                    <ul class="arc-footer-inline" aria-label="Legal">
                        <li><a href="{{ route('docs') }}#security" class="arc-footer-link">Privasi &amp; Keamanan</a></li>
                        <li><a href="{{ route('pricing') }}" class="arc-footer-link">Ketentuan Lisensi</a></li>
                        <li><a href="{{ route('about') }}" class="arc-footer-link">Kepatuhan WP.org</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </footer>

    {{-- Custom Footer Code Injection (e.g. Live Chat widget, Tracking Pixels, Custom JS) --}}
    @if(!empty($siteSettings['custom_footer_code']))
        {!! $siteSettings['custom_footer_code'] !!}
    @endif
</body>
</html>

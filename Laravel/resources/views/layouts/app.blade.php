<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $seoSvc = app(\App\Services\Seo\SeoSettingsService::class);
        $seoSettings = $siteSettings ?? [];
        $currentRouteName = (string) (\Illuminate\Support\Facades\Route::currentRouteName() ?? '');
        $pageMeta = $seoSvc->resolvePageMeta($currentRouteName, $seoSettings);

        $siteTitle = $seoSettings['meta_title'] ?? \App\Services\Seo\SeoSettingsService::DEFAULT_SITE_TITLE;
        $siteDesc = $seoSettings['meta_description'] ?? \App\Services\Seo\SeoSettingsService::DEFAULT_SITE_DESCRIPTION;
        $siteKeywords = $seoSettings['meta_keywords'] ?? 'wordpress plugin, translate wordpress, ai translation, byok, woocommerce multilingual, elementor translator, gettext ai';
        $canonicalBase = $seoSvc->canonicalBase($seoSettings);
        $currentPath = ltrim(request()->getPathInfo(), '/');
        $canonicalUrl = $currentPath !== '' ? $canonicalBase . '/' . $currentPath : $canonicalBase . '/';
        $defaultOgPath = is_file(public_path('images/og-multibasa.png')) ? asset('images/og-multibasa.png') : asset('images/multibasa-logo.png');
        $ogImage = $seoSvc->normalizeCanonicalUrlScheme(!empty($seoSettings['og_image_url']) ? (string) $seoSettings['og_image_url'] : $defaultOgPath);

        $yieldedTitle = trim((string) \Illuminate\Support\Facades\View::yieldContent('title'));
        $effectiveTitle = $pageMeta['title'] ?: ($yieldedTitle !== '' ? $yieldedTitle : $siteTitle);

        $yieldedDesc = trim((string) \Illuminate\Support\Facades\View::yieldContent('meta_description'));
        $effectiveDesc = $pageMeta['description'] ?: ($yieldedDesc !== '' ? $yieldedDesc : $siteDesc);

        $yieldedRobots = trim((string) \Illuminate\Support\Facades\View::yieldContent('robots'));
        $effectiveRobots = $yieldedRobots !== '' ? $yieldedRobots : $pageMeta['robots'];

        $yieldedOgTitle = trim((string) \Illuminate\Support\Facades\View::yieldContent('og_title'));
        $effectiveOgTitle = $yieldedOgTitle !== '' ? $yieldedOgTitle : $effectiveTitle;

        $yieldedOgDesc = trim((string) \Illuminate\Support\Facades\View::yieldContent('og_description'));
        $effectiveOgDesc = $yieldedOgDesc !== '' ? $yieldedOgDesc : $effectiveDesc;

        $ogSiteName = trim((string) ($seoSettings['seo_og_site_name'] ?? 'MultiBasa')) ?: 'MultiBasa';
        $ogLocale = trim((string) ($seoSettings['seo_og_locale'] ?? 'id_ID')) ?: 'id_ID';
        $twitterCard = in_array((string) ($seoSettings['seo_twitter_card'] ?? ''), ['summary_large_image', 'summary'], true)
            ? (string) $seoSettings['seo_twitter_card']
            : 'summary_large_image';
        $twitterSite = trim((string) ($seoSettings['seo_twitter_site'] ?? ''));
        $twitterCreator = trim((string) ($seoSettings['seo_twitter_creator'] ?? ''));
        $fbAppId = trim((string) ($seoSettings['seo_fb_app_id'] ?? ''));
        $fbPageUrl = trim((string) ($seoSettings['seo_fb_page_url'] ?? ''));

        $socialEnabled = $seoSvc->isModuleEnabled('seo_mod_social', $seoSettings);
        $webmasterEnabled = $seoSvc->isModuleEnabled('seo_mod_webmaster', $seoSettings);
        $scriptsEnabled = $seoSvc->isModuleEnabled('seo_mod_scripts', $seoSettings);
        $rssEnabled = $seoSvc->isModuleEnabled('seo_mod_rss', $seoSettings);
        $globalSchemas = $seoSvc->buildGlobalSchemas($currentRouteName, $seoSettings);
        $ga4Id = $webmasterEnabled ? trim((string) ($seoSettings['seo_ga4_measurement_id'] ?? '')) : '';
    @endphp
    <title>{{ $effectiveTitle }}</title>
    <meta name="description" content="{{ $effectiveDesc }}">
    <meta name="keywords" content="{{ $siteKeywords }}">
    <meta name="robots" content="{{ $effectiveRobots }}">
    <link rel="canonical" href="@yield('canonical_url', $canonicalUrl)">
    @if($rssEnabled)
        <link rel="alternate" type="application/rss+xml" title="{{ $ogSiteName }} Feed" href="{{ route('seo.feed') }}">
    @endif

    {{-- Webmaster Verification Tags --}}
    @if($webmasterEnabled)
        @if(!empty($seoSettings['seo_verify_google']))
            <meta name="google-site-verification" content="{{ $seoSettings['seo_verify_google'] }}">
        @endif
        @if(!empty($seoSettings['seo_verify_bing']))
            <meta name="msvalidate.01" content="{{ $seoSettings['seo_verify_bing'] }}">
        @endif
        @if(!empty($seoSettings['seo_verify_yandex']))
            <meta name="yandex-verification" content="{{ $seoSettings['seo_verify_yandex'] }}">
        @endif
        @if(!empty($seoSettings['seo_verify_pinterest']))
            <meta name="p:domain_verify" content="{{ $seoSettings['seo_verify_pinterest'] }}">
        @endif
    @endif

    {{-- Open Graph / Facebook --}}
    @if($socialEnabled)
        <meta property="og:type" content="@yield('og_type', 'website')">
        <meta property="og:url" content="@yield('canonical_url', $canonicalUrl)">
        <meta property="og:title" content="{{ $effectiveOgTitle }}">
        <meta property="og:description" content="{{ $effectiveOgDesc }}">
        <meta property="og:image" content="@yield('og_image', $ogImage)">
        @hasSection('og_image_alt')
            <meta property="og:image:alt" content="@yield('og_image_alt')">
        @endif
        <meta property="og:site_name" content="{{ $ogSiteName }}">
        <meta property="og:locale" content="{{ $ogLocale }}">
        @if($fbAppId !== '')
            <meta property="fb:app_id" content="{{ $fbAppId }}">
        @endif
        @if($fbPageUrl !== '' && trim((string) \Illuminate\Support\Facades\View::yieldContent('og_type')) === 'article')
            <meta property="article:publisher" content="{{ $fbPageUrl }}">
        @endif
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
        <meta name="twitter:card" content="{{ $twitterCard }}">
        <meta name="twitter:url" content="@yield('canonical_url', $canonicalUrl)">
        <meta name="twitter:title" content="{{ $effectiveOgTitle }}">
        <meta name="twitter:description" content="{{ $effectiveOgDesc }}">
        <meta name="twitter:image" content="@yield('og_image', $ogImage)">
        @if($twitterSite !== '')
            <meta name="twitter:site" content="{{ $twitterSite }}">
        @endif
        @if($twitterCreator !== '')
            <meta name="twitter:creator" content="{{ $twitterCreator }}">
        @endif
        @hasSection('og_image_alt')
            <meta name="twitter:image:alt" content="@yield('og_image_alt')">
        @endif
    @endif

    @foreach($globalSchemas as $schemaNode)
        <script type="application/ld+json">{!! json_encode($schemaNode, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endforeach

    @if($ga4Id !== '' && preg_match('/^G-[A-Z0-9]+$/i', $ga4Id) === 1)
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga4Id }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', @json($ga4Id));
        </script>
    @endif

    @stack('head')

    <link rel="icon" type="image/svg+xml" href="{{ asset('images/multibasa-logo.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/multibasa-logo.png') }}">

    {{-- Custom Head Code Injection (Google Analytics, GTM, Meta Verification, Custom CSS) --}}
    @if($scriptsEnabled && !empty($seoSettings['custom_head_code']))
        {!! $seoSettings['custom_head_code'] !!}
    @endif
    <script>
        (function() {
            try {
                const urlParams = new URLSearchParams(window.location.search);
                const qTheme = urlParams.get('theme');
                if (qTheme === 'dark' || qTheme === 'light' || qTheme === 'system') {
                    localStorage.setItem('theme', qTheme);
                }
                const theme = localStorage.getItem('theme');
                const isDark = theme === 'dark' || ((!theme || theme === 'system') && window.matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.setAttribute('data-theme', isDark ? 'dark' : 'light');
                document.documentElement.classList.toggle('dark', isDark);
                document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
            } catch(e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col arc-grid-canvas text-slate-900">
    {{-- Custom Body Open Code Injection (e.g. GTM noscript iframe) --}}
    @if(($scriptsEnabled ?? true) && !empty($seoSettings['custom_body_open_code'] ?? $siteSettings['custom_body_open_code'] ?? ''))
        {!! $seoSettings['custom_body_open_code'] ?? $siteSettings['custom_body_open_code'] !!}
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
                    @auth
                        @php
                            $authUser = auth()->user();
                            $nameParts = preg_split('/\s+/', trim((string) ($authUser->name ?? '')));
                            $userInitials = strtoupper(
                                mb_substr((string) ($nameParts[0] ?? 'U'), 0, 1)
                                . (count($nameParts) > 1 ? mb_substr((string) end($nameParts), 0, 1) : '')
                            ) ?: 'U';
                            $userPlanBadge = $authUser->is_admin ? 'Admin' : 'Pelanggan';
                        @endphp
                        <a href="{{ route('dashboard') }}" class="arc-site-header-action primary">Portal</a>
                        <x-arc-user-menu context="storefront" trigger-id="siteHeaderUserBtn" menu-id="siteHeaderUserMenu" :show-name="false" />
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
                @auth
                    <div class="arc-sheet-user-card">
                        <span class="arc-um-face" data-size="md">
                            <span class="arc-um-portrait arc-um-initials">{{ $userInitials }}</span>
                            <span class="arc-um-dot" data-status="available" aria-hidden="true"></span>
                        </span>
                        <div class="arc-um-identity">
                            <div class="arc-um-name-row">
                                <span class="arc-um-name">{{ $authUser->name }}</span>
                                <span class="arc-um-plan">{{ $userPlanBadge }}</span>
                            </div>
                            <span class="arc-um-email">{{ $authUser->email }}</span>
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
                        @if($seoSvc->isHtmlSitemapEnabled($seoSettings))
                            <li><a href="{{ route('seo.html-sitemap') }}" class="arc-footer-link">Peta Situs</a></li>
                        @endif
                    </ul>
                </div>
            </div>
        </div>
    </footer>

    {{-- Custom Footer Code Injection (e.g. Live Chat widget, Tracking Pixels, Custom JS) --}}
    @if(($scriptsEnabled ?? true) && !empty($seoSettings['custom_footer_code'] ?? $siteSettings['custom_footer_code'] ?? ''))
        {!! $seoSettings['custom_footer_code'] ?? $siteSettings['custom_footer_code'] !!}
    @endif
</body>
</html>

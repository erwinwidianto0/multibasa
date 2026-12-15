<!DOCTYPE html>
@php
    $rootRouteName = (string) (\Illuminate\Support\Facades\Route::currentRouteName() ?? '');
    $rootBaseRoute = locale_manager()->baseRouteName($rootRouteName);
    $isHomeRoute = $rootBaseRoute === 'home';
    $isStorefrontStageRoute = in_array($rootBaseRoute, [
        'home',
        'about',
        'features',
        'pricing',
        'docs',
        'docs.show',
        'contact',
        'seo.html-sitemap',
        'checkout.show',
        'orders.show',
        'portal.licenses.renew',
        'portal.licenses.upgrade',
        'login',
        'register',
        'password.request',
        'password.reset',
    ], true);
@endphp
<html lang="{{ current_locale() }}" dir="{{ locale_manager()->meta()['dir'] ?? 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $seoSvc = app(\App\Services\Seo\SeoSettingsService::class);
        $localeMgr = locale_manager();
        $currentLocale = current_locale();
        $isEn = $currentLocale === 'en';
        $isNonId = $currentLocale !== 'id';
        $seoSettings = $siteSettings ?? [];
        $currentRouteName = (string) (\Illuminate\Support\Facades\Route::currentRouteName() ?? '');
        $baseRouteName = $localeMgr->baseRouteName($currentRouteName);
        $activeGuide = request()->attributes->get('mlbs_current_guide');
        if (! $activeGuide instanceof \App\Models\Guide) {
            $activeGuide = null;
        }

        $pageMeta = $seoSvc->resolvePageMeta($currentRouteName, $seoSettings, $currentLocale);
        $routeDefaults = $seoSvc->storefrontPages()[$baseRouteName] ?? null;

        $siteTitle = $isEn
            ? (trim((string) ($seoSettings['seo_meta_title_en'] ?? '')) ?: 'MultiBasa | Free WordPress Multilingual Plugin & Indexable SEO')
            : ($isNonId ? __('home.page_title') : ($seoSettings['meta_title'] ?? \App\Services\Seo\SeoSettingsService::DEFAULT_SITE_TITLE));
        $siteDesc = $isEn
            ? (trim((string) ($seoSettings['seo_meta_description_en'] ?? '')) ?: 'Free WordPress Multilingual Plugin with unlimited target languages, BYOK AI, Live Visual Editor, Custom Translate, and Google-indexable hreflang/RTL SEO.')
            : ($isNonId ? __('home.hero_subtitle') : ($seoSettings['meta_description'] ?? \App\Services\Seo\SeoSettingsService::DEFAULT_SITE_DESCRIPTION));
        $siteKeywords = $seoSettings['meta_keywords'] ?? 'plugin wordpress multibahasa gratis, free wordpress multilingual plugin, seo multibahasa google, indexable wordpress translation, hreflang wordpress, multibasa';

        $canonicalUrl = $localeMgr->canonicalUrlForRequest(request(), $activeGuide);
        $alternateUrls = $localeMgr->alternateUrlsForRequest(request(), $activeGuide);
        $defaultOgPath = is_file(public_path('images/og-multibasa.png')) ? asset('images/og-multibasa.png') : asset('images/multibasa-logo.png');
        $ogImage = $seoSvc->normalizeCanonicalUrlScheme(!empty($seoSettings['og_image_url']) ? (string) $seoSettings['og_image_url'] : $defaultOgPath);

        $yieldedTitle = html_entity_decode(trim((string) \Illuminate\Support\Facades\View::yieldContent('title')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $effectiveTitle = $pageMeta['title'] ?: ($yieldedTitle !== '' ? $yieldedTitle : (($isEn && is_array($routeDefaults)) ? ($routeDefaults['default_en_title'] ?? $siteTitle) : $siteTitle));

        $yieldedDesc = html_entity_decode(trim((string) \Illuminate\Support\Facades\View::yieldContent('meta_description')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $effectiveDesc = $pageMeta['description'] ?: ($yieldedDesc !== '' ? $yieldedDesc : (($isEn && is_array($routeDefaults)) ? ($routeDefaults['default_en_desc'] ?? $siteDesc) : $siteDesc));

        $yieldedRobots = trim((string) \Illuminate\Support\Facades\View::yieldContent('robots'));
        $effectiveRobots = $yieldedRobots !== '' ? $yieldedRobots : $pageMeta['robots'];

        $yieldedOgTitle = trim((string) \Illuminate\Support\Facades\View::yieldContent('og_title'));
        $effectiveOgTitle = $yieldedOgTitle !== '' ? $yieldedOgTitle : $effectiveTitle;

        $yieldedOgDesc = trim((string) \Illuminate\Support\Facades\View::yieldContent('og_description'));
        $effectiveOgDesc = $yieldedOgDesc !== '' ? $yieldedOgDesc : $effectiveDesc;

        $ogSiteName = trim((string) ($seoSettings['seo_og_site_name'] ?? 'MultiBasa')) ?: 'MultiBasa';
        $ogLocale = $currentLocale === 'id'
            ? (trim((string) ($seoSettings['seo_og_locale'] ?? 'id_ID')) ?: 'id_ID')
            : $localeMgr->ogLocale($currentLocale);
        $alternateOgLocales = $localeMgr->alternateOgLocales($currentLocale);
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
        $schemaRouteName = $activeGuide ? 'docs.show' : $currentRouteName;
        $globalSchemas = $seoSvc->buildGlobalSchemas($schemaRouteName, $seoSettings, $currentLocale, $canonicalUrl);
        $ga4Id = $webmasterEnabled ? trim((string) ($seoSettings['seo_ga4_measurement_id'] ?? '')) : '';

        $suggestedBannerLocale = $localeMgr->shouldSuggestOrRedirectBanner(request());
        $switchToIdUrl = $localeMgr->switchUrl(request(), 'id');
        $switchToEnUrl = $localeMgr->switchUrl(request(), 'en');
        $switchToSuggestedUrl = $suggestedBannerLocale ? $localeMgr->switchUrl(request(), $suggestedBannerLocale) : $switchToEnUrl;
        $stayCurrentUrl = $localeMgr->switchUrl(request(), $currentLocale);

        $mlbsJsI18n = [
            'locale' => $currentLocale,
            'currency' => $localeMgr->currency($currentLocale),
            'copiedToast' => __('js.copied_toast'),
            'copyText' => __('js.copy_text'),
            'copyTextDone' => __('js.copy_text_done'),
            'copyCodeAria' => __('js.copy_code_aria'),
            'copySectionAria' => __('js.copy_section_aria'),
            'copyBtn' => __('js.copy_btn'),
            'copiedBtn' => __('js.copied_btn'),
            'copyLinkBtn' => __('js.copy_link_btn'),
            'copiedLinkBtn' => __('js.copied_link_btn'),
            'tourStepTpl' => __('js.tour_step_tpl'),
            'tourLockLocked' => __('js.tour_lock_locked'),
            'tourLockOpen' => __('js.tour_lock_open'),
            'planDiffShowDiff' => __('js.plan_diff_show_diff'),
            'planDiffShowAll' => __('js.plan_diff_show_all'),
            'newsletterEmpty' => __('js.newsletter_empty'),
            'newsletterInvalid' => __('js.newsletter_invalid'),
            'newsletterLoading' => __('js.newsletter_loading'),
            'newsletterDone' => __('js.newsletter_done'),
            'newsletterSuccess' => __('js.newsletter_success'),
            'newsletterHint' => __('footer.newsletter_hint'),
            'allCategory' => __('docs.filter_all'),
            'defaultCatGeneral' => __('js.default_cat_general'),
            'minRead' => __('docs.min_read'),
            'updatedPrefix' => __('js.updated_prefix'),
            'teamAuthorFallback' => __('js.team_author_fallback'),
            'docsDefaultTitle' => __('docs.default_title'),
            'docsEmptyCategory' => __('docs.empty_category'),
            'feedbackThanks' => __('docs.feedback_thanks'),
            'feedbackNoPrefix' => __('js.feedback_no_prefix'),
            'feedbackSupportLink' => __('docs.feedback_support_link'),
            'feedbackNoSuffix' => __('js.feedback_no_suffix'),
            'minLeftSuffix' => __('docs.min_left_suffix'),
            'doneLabel' => __('docs.done_label'),
            'prevLabel' => __('docs.prev_label'),
            'nextLabel' => __('docs.next_label'),
            'noPrevGuide' => __('js.no_prev_guide'),
            'noNextGuide' => __('js.no_next_guide'),
            'relatedHeading' => __('docs.related_heading'),
            'relatedBadge' => __('js.related_badge'),
            'relatedDescTpl' => __('js.related_desc_tpl'),
            'recHeading' => __('js.rec_heading'),
            'recBadge' => __('js.rec_badge'),
            'recDesc' => __('js.rec_desc'),
            'noRelatedGuides' => __('js.no_related_guides'),
            'relatedSubheading' => __('docs.related_subheading'),
            'relatedAllLink' => __('docs.related_all_link'),
            'faqEmptyTitle' => __('faq.empty_title'),
            'faqEmptyDesc' => __('faq.empty_desc'),
            'faqOneFound' => __('js.faq_one_found'),
            'faqManyFoundTpl' => __('js.faq_many_found_tpl'),
            'faqCountTpl' => __('js.faq_count_tpl'),
            'faqEmptyTpl' => __('js.faq_empty_tpl'),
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
            'themeToDark' => __('js.theme_to_dark'),
            'themeToLight' => __('js.theme_to_light'),
        ];
    @endphp
    <title>{{ $effectiveTitle }}</title>
    <meta name="description" content="{{ $effectiveDesc }}">
    @if($currentLocale === 'id' && $siteKeywords !== '')
        <meta name="keywords" content="{{ $siteKeywords }}">
    @endif
    <meta name="robots" content="{{ $effectiveRobots }}">
    <link rel="canonical" href="@yield('canonical_url', $canonicalUrl)">
    @foreach($alternateUrls as $hrefLang => $hrefUrl)
        <link rel="alternate" hreflang="{{ $hrefLang }}" href="{{ $hrefUrl }}">
    @endforeach
    @if($rssEnabled)
        <link rel="alternate" type="application/rss+xml" title="{{ $ogSiteName }} Feed" href="{{ $localeMgr->resolveCanonicalBase() . lroute('seo.feed', [], null, false) }}">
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
        @foreach($alternateOgLocales as $altOgLocale)
            <meta property="og:locale:alternate" content="{{ $altOgLocale }}">
        @endforeach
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
        <script type="application/ld+json">{!! json_encode($schemaNode, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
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

    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset_v('images/favicon-32x32.png') }}">
    <link rel="icon" href="{{ asset_v('favicon.ico') }}" sizes="any">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset_v('images/apple-touch-icon.png') }}">

    {{-- Custom Head Code Injection (Google Analytics, GTM, Meta Verification, Custom CSS) --}}
    @if($scriptsEnabled && !empty($seoSettings['custom_head_code']))
        {!! $seoSettings['custom_head_code'] !!}
    @endif
    <script data-cfasync="false">window.__mlbsI18n = @json($mlbsJsI18n);</script>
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
            } catch(e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if($isStorefrontStageRoute)
        @vite(['resources/css/home-stage.css'])
    @endif
    @stack('styles')
</head>
<body class="min-h-screen flex flex-col arc-grid-canvas text-slate-900 {{ $isHomeRoute ? 'arc-home-stage-page' : '' }} {{ $isStorefrontStageRoute ? 'arc-storefront-stage-page' : '' }}">
    {{-- Custom Body Open Code Injection (e.g. GTM noscript iframe) --}}
    @if(($scriptsEnabled ?? true) && !empty($seoSettings['custom_body_open_code'] ?? $siteSettings['custom_body_open_code'] ?? ''))
        {!! $seoSettings['custom_body_open_code'] ?? $siteSettings['custom_body_open_code'] !!}
    @endif

    @php
        $hasHeroOverlay = in_array($baseRouteName, [
            'home', 'features', 'pricing', 'about', 'docs', 'docs.show', 'contact', 'sitemap', 'seo.html-sitemap',
            'checkout.show', 'orders.show', 'portal.licenses.renew', 'portal.licenses.upgrade',
            'login', 'register', 'password.request', 'password.reset',
        ], true) && empty($suggestedBannerLocale);
    @endphp
    {{-- Arc Site Header (@uiarc/site-header transparent-to-sticky capsule) --}}
    <header class="arc-site-header sticky" data-variant="centered" data-hero-overlay="{{ $hasHeroOverlay ? 'true' : 'false' }}" id="siteHeader">
        <div class="arc-site-header-inner">
            <div class="arc-site-header-bar">
                {{-- Brand slot --}}
                <div class="arc-site-header-brand-slot">
                    <a href="{{ lroute('home') }}" class="arc-site-header-brand group">
                        <img src="{{ asset_v('images/multibasa-logo.png') }}" alt="" aria-hidden="true" class="arc-site-header-brand-mark shrink-0 transition-transform group-hover:scale-105" width="36" height="36">
                        <span class="arc-site-header-brand-text text-slate-900 dark:text-white">MultiBasa</span>
                        @if($isStorefrontStageRoute)
                            <span class="hm-brand-tagline">{{ __('nav.brand_tagline') }}</span>
                        @endif
                    </a>
                </div>

                {{-- Centered Clean Text Nav (Home via brand logo) --}}
                <nav class="arc-site-header-nav" aria-label="{{ __('nav.main_aria') }}">
                    <ul class="arc-site-header-nav-list">
                        <li><a href="{{ lroute('about') }}" class="arc-site-header-nav-item" {!! $baseRouteName === 'about' ? 'data-current="true" aria-current="page"' : '' !!}>{{ __('nav.about') }}</a></li>
                        <li><a href="{{ lroute('features') }}" class="arc-site-header-nav-item" {!! $baseRouteName === 'features' ? 'data-current="true" aria-current="page"' : '' !!}>{{ __('nav.features') }}</a></li>
                        <li><a href="{{ lroute('pricing') }}" class="arc-site-header-nav-item" {!! $baseRouteName === 'pricing' ? 'data-current="true" aria-current="page"' : '' !!}>{{ __('nav.pricing') }}</a></li>
                        <li><a href="{{ lroute('docs') }}" class="arc-site-header-nav-item" {!! in_array($baseRouteName, ['docs', 'docs.show'], true) ? 'data-current="true" aria-current="page"' : '' !!}>{{ __('nav.docs') }}</a></li>
                        <li><a href="{{ lroute('contact') }}" class="arc-site-header-nav-item" {!! $baseRouteName === 'contact' ? 'data-current="true" aria-current="page"' : '' !!}>{{ __('nav.contact') }}</a></li>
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
                            $userPlanBadge = $authUser->is_admin ? 'Admin' : __('components.customer_badge');
                        @endphp
                        {{-- Header Locale Selector (Visible on Desktop & Mobile Header; Theme lives inside Arc User Menu & Mobile Sheet) --}}
                        <div class="arc-header-utilities">
                            <x-arc-locale-menu variant="storefront"
                                               :id-url="$switchToIdUrl"
                                               :en-url="$switchToEnUrl"
                                               :current-locale="$currentLocale"
                                               trigger-id="siteHeaderLocaleBtn"
                                               menu-id="siteHeaderLocaleMenu" />
                        </div>
                        <span class="arc-site-header-divider arc-site-header-wide-only" aria-hidden="true"></span>
                        <a href="{{ lroute('dashboard') }}" class="arc-site-header-action primary arc-site-header-wide-only">{{ __('nav.portal') }}</a>
                        <x-arc-user-menu context="storefront" trigger-id="siteHeaderUserBtn" menu-id="siteHeaderUserMenu" :show-name="false" />
                    @else
                        {{-- Utility Cluster for Guests: Language Dropdown & Theme Toggle (Visible on Desktop & Mobile Header) --}}
                        <div class="arc-header-utilities">
                            <x-arc-locale-menu variant="storefront"
                                               :id-url="$switchToIdUrl"
                                               :en-url="$switchToEnUrl"
                                               :current-locale="$currentLocale"
                                               trigger-id="siteHeaderLocaleBtn"
                                               menu-id="siteHeaderLocaleMenu" />

                            <x-arc-theme-toggle variant="storefront" id="siteHeaderThemeBtn" />
                        </div>
                        <span class="arc-site-header-divider arc-site-header-wide-only" aria-hidden="true"></span>
                        <a href="{{ lroute('login') }}" class="arc-site-header-action secondary arc-site-header-wide-only" {!! $baseRouteName === 'login' ? 'data-current="true" aria-current="page"' : '' !!}>{{ __('nav.login') }}</a>
                        <a href="{{ lroute('pricing') }}" class="arc-site-header-action primary arc-site-header-wide-only">{{ __('nav.buy_license') }}</a>
                    @endauth

                    {{-- Menu Drawer Button --}}
                    <button type="button" class="arc-site-header-menu-button" id="siteHeaderMenuBtn" aria-label="{{ __('nav.menu_aria') }}" aria-expanded="false" aria-controls="siteHeaderSheet">
                        @if($isStorefrontStageRoute)
                            <span class="hm-menu-two-bar" aria-hidden="true"><span></span><span></span></span>
                        @else
                            <svg class="w-5 h-5 menu-open-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                            <svg class="w-5 h-5 menu-close-icon hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        @endif
                    </button>
                </div>
            </div>
        </div>

        {{-- Mobile Scrim --}}
        <div class="arc-site-header-scrim" id="siteHeaderScrim"></div>

        {{-- Floating Arc Sheet / Reference Dropdown Menu --}}
        <div class="arc-site-header-sheet" id="siteHeaderSheet" aria-hidden="true" inert>
            <div class="arc-site-header-sheet-inner">
                @php
                    $isDocsRoute = in_array($baseRouteName, ['docs', 'docs.show'], true);
                    $sheetLinks = [
                        [
                            'href' => lroute('about'),
                            'label' => __('nav.about'),
                            'current' => $baseRouteName === 'about',
                            'icon' => '<svg class="sheetRowIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>',
                        ],
                        [
                            'href' => lroute('features'),
                            'label' => __('nav.features'),
                            'current' => $baseRouteName === 'features',
                            'icon' => '<svg class="sheetRowIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>',
                        ],
                        [
                            'href' => lroute('pricing'),
                            'label' => __('nav.pricing'),
                            'current' => $baseRouteName === 'pricing',
                            'icon' => '<svg class="sheetRowIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2H2v10l9.29 9.29c.94.94 2.48.94 3.42 0l6.58-6.58c.94-.94.94-2.48 0-3.42L12 2Z"/><path d="M7 7h.01"/></svg>',
                        ],
                        [
                            'href' => lroute('docs'),
                            'label' => __('nav.docs'),
                            'current' => $isDocsRoute,
                            'icon' => '<svg class="sheetRowIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>',
                        ],
                        [
                            'href' => lroute('contact'),
                            'label' => __('nav.contact'),
                            'current' => $baseRouteName === 'contact',
                            'icon' => '<svg class="sheetRowIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
                        ],
                    ];
                @endphp
                @if($isStorefrontStageRoute)
                    <ul class="hm-ref-menu-list">
                        @foreach($sheetLinks as $item)
                            <li>
                                <a href="{{ $item['href'] }}"
                                   class="sheetRow hm-ref-menu-row"
                                   {!! $item['current'] ? 'data-current="true" aria-current="page"' : '' !!}>
                                    <span>{{ $item['label'] }}</span>
                                    <svg class="hm-ref-menu-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg>
                                </a>
                            </li>
                        @endforeach
                        @auth
                            @if($authUser->is_admin)
                                <li>
                                    <a href="{{ lroute('admin.index') }}" class="sheetRow hm-ref-menu-row">
                                        <span>{{ __('components.admin_panel') }}</span>
                                        <svg class="hm-ref-menu-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg>
                                    </a>
                                </li>
                            @endif
                            <li>
                                <a href="{{ lroute('dashboard') }}" class="sheetRow hm-ref-menu-row">
                                    <span>{{ __('components.customer_portal') }}</span>
                                    <svg class="hm-ref-menu-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg>
                                </a>
                            </li>
                            <li>
                                <form method="POST" action="{{ lroute('logout') }}">
                                    @csrf
                                    <button type="submit" class="sheetRow hm-ref-menu-row w-full text-left">
                                        <span>{{ __('components.sign_out') }}</span>
                                        <svg class="hm-ref-menu-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg>
                                    </button>
                                </form>
                            </li>
                        @else
                            <li>
                                <a href="{{ lroute('login') }}"
                                   class="sheetRow hm-ref-menu-row"
                                   {!! in_array($baseRouteName, ['login', 'register', 'password.request', 'password.reset'], true) ? 'data-current="true" aria-current="page"' : '' !!}>
                                    <span>{{ __('nav.login') }}</span>
                                    <svg class="hm-ref-menu-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg>
                                </a>
                            </li>
                        @endauth
                    </ul>
                @else
                <ul class="sheetList">
                    @foreach($sheetLinks as $item)
                        <li class="sheetItem">
                            <a href="{{ $item['href'] }}"
                               class="sheetRow"
                               {!! $item['current'] ? 'data-current="true" aria-current="page"' : '' !!}>
                                <span class="sheetRowMain">
                                    {!! $item['icon'] !!}
                                    <span>{{ $item['label'] }}</span>
                                </span>
                                @if($item['current'])
                                    <span class="sheetDot" aria-hidden="true"></span>
                                @else
                                    <svg class="sheetChevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>

                {{-- Mobile Appearance Preference (Language switcher lives on the top header bar) --}}
                <div class="arc-sheet-preferences">
                    <div class="arc-sheet-pref-row">
                        <span class="arc-sheet-pref-label">{{ __('components.theme') }}</span>
                        <div class="arc-um-segments" data-arc-theme-segments role="radiogroup" aria-label="{{ __('components.theme') }}">
                            <span class="arc-um-thumb" aria-hidden="true" style="--index: 1"></span>
                            <button type="button" class="arc-um-segment" role="radio" data-theme-value="light" aria-checked="false" aria-label="{{ __('components.theme_light') }}" title="{{ __('components.theme_light') }}">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2"></path><path d="M12 20v2"></path><path d="m4.93 4.93 1.41 1.41"></path><path d="m17.66 17.66 1.41 1.41"></path><path d="M2 12h2"></path><path d="M20 12h2"></path><path d="m6.34 17.66-1.41 1.41"></path><path d="m19.07 4.93-1.41 1.41"></path></svg>
                            </button>
                            <button type="button" class="arc-um-segment" role="radio" data-theme-value="dark" aria-checked="false" aria-label="{{ __('components.theme_dark') }}" title="{{ __('components.theme_dark') }}">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"></path></svg>
                            </button>
                            <button type="button" class="arc-um-segment" role="radio" data-theme-value="system" aria-checked="false" aria-label="{{ __('components.theme_system') }}" title="{{ __('components.theme_system') }}">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="14" x="2" y="3" rx="2"></rect><line x1="8" x2="16" y1="21" y2="21"></line><line x1="12" x2="12" y1="17" y2="21"></line></svg>
                            </button>
                        </div>
                    </div>
                </div>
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
                            <a href="{{ lroute('admin.index') }}" class="arc-site-header-action secondary w-full">{{ __('components.admin_panel') }}</a>
                            <a href="{{ lroute('dashboard') }}" class="arc-site-header-action primary w-full">{{ __('nav.portal') }}</a>
                        @else
                            <a href="{{ lroute('dashboard') }}" class="arc-site-header-action primary col-span-2 w-full">{{ __('components.customer_portal') }}</a>
                        @endif
                        <form method="POST" action="{{ lroute('logout') }}" class="col-span-2">
                            @csrf
                            <button type="submit" class="arc-site-header-action danger w-full">{{ __('components.sign_out') }}</button>
                        </form>
                    @else
                        <a href="{{ lroute('login') }}" class="arc-site-header-action secondary w-full">{{ __('nav.login') }}</a>
                        <a href="{{ lroute('pricing') }}" class="arc-site-header-action primary w-full">{{ __('nav.buy_license') }}</a>
                    @endauth
                </div>
                @endif
            </div>
        </div>
    </header>
    <script data-cfasync="false">(function(){var h=document.getElementById('siteHeader');if(!h)return;var t=parseInt(h.dataset.scrollThreshold||'1',10);var u=function(){if((window.scrollY||document.documentElement.scrollTop||0)>t)h.dataset.scrolled='true';else delete h.dataset.scrolled;};u();window.addEventListener('scroll',u,{passive:true});window.addEventListener('scrollend',u,{passive:true});})();</script>

    @if($suggestedBannerLocale)
        @php
            $suggestedMeta = $localeMgr->meta($suggestedBannerLocale);
            $suggestedNative = (string) ($suggestedMeta['native_name'] ?? strtoupper($suggestedBannerLocale));
        @endphp
        <div class="bg-teal-950 text-white border-b border-teal-800/70" role="region" aria-label="{{ __('nav.language_banner_aria') }}">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 py-2.5 flex flex-wrap items-center justify-between gap-3 text-xs sm:text-sm">
                <p class="text-teal-50">
                    {{ $suggestedBannerLocale === 'id'
                        ? __('nav.banner_suggest_id')
                        : ($suggestedBannerLocale === 'en' ? __('nav.banner_suggest_en') : __('nav.banner_suggest_en') . ' (' . $suggestedNative . ')') }}
                </p>
                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ $switchToSuggestedUrl }}"
                       data-mlbs-locale-link="{{ $suggestedBannerLocale }}"
                       class="inline-flex items-center px-3 py-1 rounded-md bg-teal-500 hover:bg-teal-400 text-slate-950 font-semibold transition-colors">
                        {{ $suggestedBannerLocale === 'id' ? __('nav.banner_switch_id') : ($suggestedBannerLocale === 'en' ? __('nav.banner_switch_en') : $suggestedNative) }}
                    </a>
                    <a href="{{ $stayCurrentUrl }}"
                       data-mlbs-locale-link="{{ $currentLocale }}"
                       class="inline-flex items-center px-2.5 py-1 rounded-md text-teal-200 hover:text-white border border-teal-700/80 transition-colors">
                        {{ $currentLocale === 'id' ? __('nav.banner_stay_id') : __('nav.banner_stay_en') }}
                    </a>
                </div>
            </div>
        </div>
    @endif

    @php
        $suppressLayoutAlerts = in_array($rootBaseRoute, [
            'checkout.show', 'orders.show', 'portal.licenses.renew', 'portal.licenses.upgrade',
            'login', 'register', 'password.request', 'password.reset',
        ], true);
    @endphp
    <main class="flex-1">
        @if(! $suppressLayoutAlerts && session('status'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-5">
                <div class="rounded-lg border border-teal-200 bg-teal-50/90 text-teal-950 px-4 py-3 text-sm font-normal">
                    {{ session('status') }}
                </div>
            </div>
        @endif

        @if(! $suppressLayoutAlerts && $errors->any())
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

    {{-- Reference-Matched Site Footer (4fr:8fr Grid, 4 Columns, Borderless Bottom Row & Cropped Watermark) --}}
    <footer class="arc-footer @yield('footer_variant', $isStorefrontStageRoute ? 'logo' : '') mt-auto" data-variant="columns" data-footer-from="@yield('footer_from', 'background')" aria-label="{{ __('footer.aria_label') }}">
        <div class="arc-footer-inner">
            <div class="arc-footer-top">
                {{-- Left: Brand Mark & Concise Product Positioning --}}
                <div class="arc-footer-intro">
                    <a href="{{ lroute('home') }}" class="arc-footer-brand-row">
                        <img src="{{ asset_v('images/multibasa-logo.png') }}" alt="" aria-hidden="true" class="arc-footer-brand-mark" width="22" height="22">
                        <span class="arc-footer-brand">MultiBasa</span>
                    </a>
                    <p class="arc-footer-tagline">
                        {{ __('footer.tagline') }}
                    </p>
                </div>

                {{-- Right: 4-Column Editorial Navigation (2x2 on Mobile, 4 Columns >=640px) --}}
                @php
                    $footerProductLinks = (array) config('footer.product_links', []);
                    $footerGuideConfig = (array) config('footer.guide_links', []);
                    $footerLegalLinks = (array) config('footer.legal_links', []);
                @endphp
                <nav class="arc-footer-columns" aria-label="{{ __('footer.nav_aria') }}">
                    <div class="arc-footer-column">
                        <h2>{{ __('footer.col_product') }}</h2>
                        <ul>
                            @foreach($footerProductLinks as $item)
                                @php
                                    $isExternalProduct = !empty($item['external']);
                                    if (!empty($item['config_url'])) {
                                        $configuredUrl = trim((string) config($item['config_url'], ''));
                                        $itemHref = ($configuredUrl !== '' && str_starts_with($configuredUrl, 'https://'))
                                            ? $configuredUrl
                                            : (string) ($item['fallback_url'] ?? 'https://wordpress.org/plugins/multibasa/');
                                    } elseif (!empty($item['url'])) {
                                        $itemHref = (string) $item['url'];
                                    } elseif (isset($item['raw_route'])) {
                                        $itemHref = route($item['raw_route']);
                                    } else {
                                        $itemHref = lroute($item['route']) . (!empty($item['fragment']) ? '#' . $item['fragment'] : '');
                                    }
                                @endphp
                                <li>
                                    @if($isExternalProduct)
                                        <a href="{{ $itemHref }}" target="_blank" rel="noopener noreferrer" class="arc-footer-link">
                                            <span>{{ __($item['label']) }}</span>
                                            <svg class="arc-footer-external" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="7" y1="17" x2="17" y2="7"></line><polyline points="7 7 17 7 17 17"></polyline></svg>
                                        </a>
                                    @else
                                        <a href="{{ $itemHref }}" class="arc-footer-link">{{ __($item['label']) }}</a>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    @php
                        $footerGuideSlugs = [];
                        foreach ($footerGuideConfig as $gCfg) {
                            $fb = lroute($gCfg['fallback_route']) . (!empty($gCfg['fallback_fragment']) ? '#' . $gCfg['fallback_fragment'] : '');
                            $footerGuideSlugs[$gCfg['slug']] = $fb;
                        }
                        $fetchFooterSlugMap = static function () use ($footerGuideSlugs, $currentLocale): array {
                            $slugMap = [];
                            try {
                                $found = \App\Models\Guide::query()
                                    ->with(\App\Models\Guide::translationRelations())
                                    ->whereIn('slug', array_keys($footerGuideSlugs))
                                    ->where('status', \App\Models\Guide::STATUS_PUBLISHED)
                                    ->get();
                                foreach ($found as $g) {
                                    if ($currentLocale === 'id') {
                                        $slugMap[$g->slug] = $g->slug;
                                    } elseif ($g->hasCompleteTranslation($currentLocale)) {
                                        $slugMap[$g->slug] = $g->localizedSlug($currentLocale);
                                    }
                                }
                            } catch (\Throwable) {
                                // Keep empty map so safe fallback URLs are used.
                            }

                            return $slugMap;
                        };
                        // Cache only host-independent slugs (never absolute URLs) so multi-host/subdirectory environments never collide.
                        $footerSlugMap = app()->runningUnitTests()
                            ? $fetchFooterSlugMap()
                            : \Illuminate\Support\Facades\Cache::remember('mlbs_footer_guide_slugs:' . $currentLocale, 600, $fetchFooterSlugMap);
                        $footerGuideUrls = [];
                        foreach ($footerGuideSlugs as $idSlug => $fallbackUrl) {
                            $resolvedSlug = $footerSlugMap[$idSlug] ?? null;
                            $footerGuideUrls[$idSlug] = is_string($resolvedSlug) && $resolvedSlug !== ''
                                ? ($currentLocale === 'id' ? route('docs.show', ['slug' => $resolvedSlug]) : lroute('docs.show', ['slug' => $resolvedSlug], $currentLocale))
                                : $fallbackUrl;
                        }
                    @endphp
                    <div class="arc-footer-column">
                        <h2>{{ __('footer.col_docs') }}</h2>
                        <ul>
                            @foreach($footerGuideConfig as $gCfg)
                                <li><a href="{{ $footerGuideUrls[$gCfg['slug']] }}" class="arc-footer-link">{{ __($gCfg['label']) }}</a></li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="arc-footer-column">
                        <h2>{{ __('footer.col_community') }}</h2>
                        <ul>
                            <li><a href="{{ lroute('login') }}" class="arc-footer-link">{{ __('footer.portal_login') }}</a></li>
                            <li><a href="{{ lroute('about') }}" class="arc-footer-link">{{ __('footer.about_us') }}</a></li>
                            <li>
                                <a href="https://wa.me/{{ config('services.multibasa.whatsapp_support', '6285314934782') }}" target="_blank" rel="noopener noreferrer" class="arc-footer-link">
                                    <span>{{ __('footer.wa_support') }}</span>
                                    <svg class="arc-footer-external" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="7" y1="17" x2="17" y2="7"></line><polyline points="7 7 17 7 17 17"></polyline></svg>
                                </a>
                            </li>
                            <li>
                                <a href="{{ config('services.multibasa.wp_org_support_url', 'https://wordpress.org/support/plugin/multibasa/') }}" target="_blank" rel="noopener noreferrer" class="arc-footer-link">
                                    <span>{{ __('footer.wp_forum') }}</span>
                                    <svg class="arc-footer-external" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="7" y1="17" x2="17" y2="7"></line><polyline points="7 7 17 7 17 17"></polyline></svg>
                                </a>
                            </li>
                            <li><a href="{{ lroute('contact') }}" class="arc-footer-link">{{ __('footer.tech_contact') }}</a></li>
                        </ul>
                    </div>

                    <div class="arc-footer-column">
                        <h2>{{ __('footer.col_legal') }}</h2>
                        <ul>
                            @foreach($footerLegalLinks as $legalItem)
                                @if(!empty($legalItem['external']) && !empty($legalItem['url']))
                                    <li>
                                        <a href="{{ $legalItem['url'] }}" target="_blank" rel="noopener noreferrer" class="arc-footer-link">
                                            <span>{{ __($legalItem['label']) }}</span>
                                            <svg class="arc-footer-external" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="7" y1="17" x2="17" y2="7"></line><polyline points="7 7 17 7 17 17"></polyline></svg>
                                        </a>
                                    </li>
                                @else
                                    <li><a href="{{ lroute($legalItem['route']) }}" class="arc-footer-link">{{ __($legalItem['label']) }}</a></li>
                                @endif
                            @endforeach
                            @if($seoSvc->isHtmlSitemapEnabled($seoSettings))
                                <li><a href="{{ lroute('seo.html-sitemap') }}" class="arc-footer-link">{{ __('footer.html_sitemap') }}</a></li>
                            @endif
                        </ul>
                    </div>
                </nav>
            </div>

            {{-- Bottom Row: Copyright Left + Circular Ghost Action Icons & Quiet Locale Toggle Right --}}
            <div class="arc-footer-bottom">
                <p class="arc-footer-copyright">
                    &copy; {{ date('Y') }} MultiBasa. {{ __('footer.copyright') }}
                </p>

                <div class="arc-footer-bottom-end">
                    <ul class="arc-footer-socials" aria-label="{{ __('footer.col_community') }}">
                        <li>
                            <a href="{{ config('services.multibasa.wp_org_support_url', 'https://wordpress.org/support/plugin/multibasa/') }}" target="_blank" rel="noopener noreferrer" class="arc-footer-social-link" aria-label="{{ __('footer.wp_forum') }}" title="{{ __('footer.wp_forum') }}">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 1 0 10 10A10.011 10.011 0 0 0 12 2Zm-8.5 10c0-1.23.26-2.4.73-3.46l4.02 11.02A8.504 8.504 0 0 1 3.5 12Zm8.5 8.5a8.47 8.47 0 0 1-2.4-.35l2.55-7.4 2.61 7.15c.02.04.04.08.06.11a8.457 8.457 0 0 1-2.82.49Zm1.17-12.48c.51-.03.97-.08.97-.08.46-.05.4-.73-.06-.7-.01 0-1.39.11-2.29.11-.84 0-2.25-.11-2.25-.11-.46-.03-.52.67-.06.7 0 0 .44.05.9.08l1.33 3.65-1.87 5.61L6.76 8.02c.51-.03.97-.08.97-.08.46-.05.4-.73-.06-.7-.01 0-1.39.11-2.29.11-.16 0-.35 0-.55-.01a8.49 8.49 0 0 1 12.9-1.91c-.05 0-.1-.01-.15-.01-.84 0-1.44.73-1.44 1.52 0 .7.4 1.3.83 2 .32.57.7 1.3.7 2.35 0 .73-.28 1.57-.65 2.75l-.85 2.85-3.11-9.25Zm5.51.72a8.467 8.467 0 0 1-3.17 10.97l2.57-7.43c.48-1.2.64-2.16.64-3.01 0-.18-.01-.36-.04-.53Z"/></svg>
                            </a>
                        </li>
                        <li>
                            <a href="https://wa.me/{{ config('services.multibasa.whatsapp_support', '6285314934782') }}" target="_blank" rel="noopener noreferrer" class="arc-footer-social-link" aria-label="{{ __('footer.wa_support') }}" title="{{ __('footer.wa_support') }}">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38a9.87 9.87 0 0 0 4.74 1.21h.01c5.46 0 9.9-4.45 9.9-9.91A9.85 9.85 0 0 0 12.04 2Zm5.82 14.08c-.24.68-1.41 1.3-1.95 1.38-.52.08-1.18.11-1.91-.12-.44-.14-1-.33-1.72-.64-3.02-1.3-4.99-4.35-5.14-4.55-.15-.2-1.23-1.64-1.23-3.12 0-1.49.78-2.22 1.06-2.52.27-.3.6-.38.8-.38h.58c.19 0 .44-.07.68.52.25.6.85 2.08.92 2.23.08.15.13.33.03.53-.1.2-.15.33-.3.5-.15.18-.32.4-.45.54-.15.15-.31.32-.13.62.18.3.78 1.29 1.68 2.09 1.15 1.03 2.12 1.35 2.43 1.5.3.15.48.13.66-.08.18-.2.76-.88.96-1.18.2-.3.4-.25.68-.15.28.1 1.77.84 2.07.99.3.15.5.22.58.35.07.12.07.72-.17 1.4Z"/></svg>
                            </a>
                        </li>
                        <li>
                            <a href="{{ lroute('contact') }}" class="arc-footer-social-link" aria-label="{{ __('footer.tech_contact') }}" title="{{ __('footer.tech_contact') }}">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                            </a>
                        </li>
                    </ul>

                    <x-arc-locale-menu
                        variant="footer"
                        :id-url="$switchToIdUrl"
                        :en-url="$switchToEnUrl"
                        :current-locale="$currentLocale"
                        trigger-id="footerLocaleMenuBtn"
                        menu-id="footerLocaleMenuPanel"
                        clone-from="siteHeaderLocaleMenu"
                    />
                </div>
            </div>
        </div>
        @hasSection('footer_watermark')
            @yield('footer_watermark')
        @elseif($isStorefrontStageRoute)
            <div class="hm-footer-watermark" aria-hidden="true"><span>MultiBasa</span></div>
        @endif
    </footer>

    {{-- Custom Footer Code Injection (e.g. Live Chat widget, Tracking Pixels, Custom JS) --}}
    @if(($scriptsEnabled ?? true) && !empty($seoSettings['custom_footer_code'] ?? $siteSettings['custom_footer_code'] ?? ''))
        {!! $seoSettings['custom_footer_code'] ?? $siteSettings['custom_footer_code'] !!}
    @endif
</body>
</html>

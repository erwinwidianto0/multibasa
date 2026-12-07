<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AiTranslatorController;
use App\Http\Controllers\Admin\GuideController;
use App\Http\Controllers\Admin\McpController as AdminMcpController;
use App\Http\Controllers\Admin\SeoController as AdminSeoController;
use App\Http\Controllers\AdminPanelController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerPortalController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SeoPublicController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;

require_once __DIR__ . '/../app/Support/LocaleHelper.php';

// Public Storefront & 1-Page Checkout (Default Root Locale: English)
Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/features', [StorefrontController::class, 'features'])->name('features');
Route::get('/pricing', [StorefrontController::class, 'pricing'])->name('pricing');
Route::get('/about', [StorefrontController::class, 'about'])->name('about');
Route::get('/docs', [StorefrontController::class, 'docs'])->name('docs');
Route::get('/docs/{slug}', [StorefrontController::class, 'showDoc'])
    ->where('slug', '[^/\s?#]+')
    ->name('docs.show');
Route::get('/media/guides/{filename}', [StorefrontController::class, 'guideMedia'])
    ->where('filename', '(?:guide_media:)?[a-zA-Z0-9._-]+')
    ->name('media.guides');
Route::get('/contact', [StorefrontController::class, 'contact'])->name('contact');
Route::post('/contact', [StorefrontController::class, 'submitContact'])
    ->middleware('throttle:contact-form')
    ->name('contact.submit');
Route::get('/terms', [StorefrontController::class, 'terms'])->name('terms');
Route::get('/privacy', [StorefrontController::class, 'privacy'])->name('privacy');
Route::redirect('/ketentuan', '/id/terms', 301);
Route::redirect('/privasi', '/id/privacy', 301);
Route::get('/sitemap', [SeoPublicController::class, 'htmlSitemap'])->name('seo.html-sitemap');

// Dynamic Rank Math-parity Public SEO Endpoints (stateless: zero Set-Cookie overhead for crawlers/CDNs)
Route::withoutMiddleware([
    \Illuminate\Cookie\Middleware\EncryptCookies::class,
    \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
    \Illuminate\Session\Middleware\StartSession::class,
    \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
])->group(function (): void {
    Route::get('/sitemap.xml', [SeoPublicController::class, 'sitemap'])->name('sitemap');
    Route::get('/sitemap_index.xml', [SeoPublicController::class, 'sitemapIndex'])->name('seo.sitemap-index');
    Route::get('/sitemap.css', [SeoPublicController::class, 'sitemapCss'])->name('seo.sitemap-css');
    Route::get('/sitemap.xsl', [SeoPublicController::class, 'sitemapXsl'])->name('seo.sitemap-xsl');
    Route::get('/page-sitemap.xml', [SeoPublicController::class, 'pageSitemap'])->name('seo.page-sitemap');
    Route::get('/guide-sitemap.xml', [SeoPublicController::class, 'guideSitemap'])->name('seo.guide-sitemap');
    Route::get('/category-sitemap.xml', [SeoPublicController::class, 'categorySitemap'])->name('seo.category-sitemap');
    Route::get('/video-sitemap.xml', [SeoPublicController::class, 'videoSitemap'])->name('seo.video-sitemap');
    Route::get('/news-sitemap.xml', [SeoPublicController::class, 'newsSitemap'])->name('seo.news-sitemap');
    Route::get('/feed.xml', [SeoPublicController::class, 'rssFeed'])->name('seo.feed');
    Route::get('/robots.txt', [SeoPublicController::class, 'robotsTxt'])->name('seo.robots-txt');
    Route::get('/llms.txt', [SeoPublicController::class, 'llmsTxt'])->name('seo.llms-txt');
    Route::get('/llms-full.txt', [SeoPublicController::class, 'llmsFullTxt'])->name('seo.llms-full-txt');
    Route::get('/locations.kml', [SeoPublicController::class, 'locationsKml'])->name('seo.locations-kml');
    Route::get('/og-image/{slug}.png', [SeoPublicController::class, 'ogImage'])
        ->where('slug', '[^/\s?#]+')
        ->name('seo.og-image');
});

// Legacy Permanent 301 Redirects (Zero 404s for previous /en/* and unprefixed Indonesian routes)
Route::redirect('/fitur', '/id/fitur', 301);
Route::redirect('/harga', '/id/harga', 301);
Route::redirect('/tentang', '/id/tentang', 301);
Route::redirect('/panduan', '/id/panduan', 301);
Route::get('/panduan/{slug}', static fn (string $slug) => redirect()->to(
    '/id/panduan/' . rawurlencode($slug),
    301
))->where('slug', '[^/\s?#]+');
Route::redirect('/kontak', '/id/kontak', 301);
Route::redirect('/daftar', '/register', 301);
Route::redirect('/masuk', '/login', 301);
Route::redirect('/id/daftar', '/id/register', 301);
Route::redirect('/id/masuk', '/id/login', 301);
Route::redirect('/id/ketentuan', '/id/terms', 301);
Route::redirect('/id/privasi', '/id/privacy', 301);
Route::redirect('/en/daftar', '/register', 301);
Route::redirect('/en/masuk', '/login', 301);
Route::get('/en', static function (\Illuminate\Http\Request $request) {
    $qs = $request->getQueryString();

    return redirect()->to('/' . ($qs !== null && $qs !== '' ? '?' . $qs : ''), 301);
});
Route::get('/en/{path}', static function (\Illuminate\Http\Request $request, string $path) {
    $clean = ltrim($path, '/');
    $target = $clean === '' ? '/' : '/' . $clean;
    $qs = $request->getQueryString();

    return redirect()->to($target . ($qs !== null && $qs !== '' ? '?' . $qs : ''), 301);
})->where('path', '.+');

// Language Switcher (sets explicit visitor preference cookie)
Route::get('/lang/{locale}', \App\Http\Controllers\LocaleSwitchController::class)
    ->whereIn('locale', config('locales.supported', ['en', 'id']))
    ->name('lang.switch');

// Admin route definition shared cleanly across root (/admin/*) and prefixed locales (/id/admin/*, etc.)
$registerAdminRoutes = static function (): void {
    Route::get('/', [AdminPanelController::class, 'index'])->name('index');

    Route::get('/orders', [AdminPanelController::class, 'orders'])->name('orders');
    Route::get('/orders/{order}/proof', [AdminPanelController::class, 'viewProof'])->name('orders.proof');
    Route::post('/orders/{order}/approve', [AdminPanelController::class, 'approveOrder'])->name('orders.approve');
    Route::post('/orders/{order}/reject', [AdminPanelController::class, 'rejectOrder'])->name('orders.reject');

    Route::get('/bank-accounts', [AdminPanelController::class, 'bankAccounts'])->name('bank-accounts');
    Route::post('/bank-accounts', [AdminPanelController::class, 'storeBankAccount'])->name('bank-accounts.store');
    Route::post('/bank-accounts/{bankAccount}/toggle', [AdminPanelController::class, 'toggleBankAccount'])->name('bank-accounts.toggle');
    Route::delete('/bank-accounts/{bankAccount}', [AdminPanelController::class, 'deleteBankAccount'])->name('bank-accounts.delete');

    Route::get('/licenses', [AdminPanelController::class, 'licenses'])->name('licenses');
    Route::post('/licenses/issue', [AdminPanelController::class, 'issueLicense'])->name('licenses.issue');
    Route::post('/licenses/{license}/status', [AdminPanelController::class, 'updateLicenseStatus'])->name('licenses.status');
    Route::post('/licenses/{license}/update', [AdminPanelController::class, 'updateLicense'])->name('licenses.update');
    Route::delete('/licenses/free/{freeInstallation}', [AdminPanelController::class, 'deleteFreeInstallation'])->name('licenses.free.delete');
    Route::post('/activations/{activation}/revoke', [AdminPanelController::class, 'revokeActivation'])->name('activations.revoke');

    Route::get('/releases', [AdminPanelController::class, 'releases'])->name('releases');
    Route::post('/releases', [AdminPanelController::class, 'uploadRelease'])->name('releases.store');
    Route::post('/releases/{release}/toggle', [AdminPanelController::class, 'toggleRelease'])->name('releases.toggle');
    Route::post('/releases/{release}/notify', [AdminPanelController::class, 'notifyRelease'])->name('releases.notify');
    Route::delete('/releases/{release}', [AdminPanelController::class, 'deleteRelease'])->name('releases.delete');

    Route::get('/coupons', [AdminPanelController::class, 'coupons'])->name('coupons');
    Route::post('/coupons', [AdminPanelController::class, 'storeCoupon'])->name('coupons.store');
    Route::post('/coupons/{coupon}/toggle', [AdminPanelController::class, 'toggleCoupon'])->name('coupons.toggle');
    Route::delete('/coupons/{coupon}', [AdminPanelController::class, 'deleteCoupon'])->name('coupons.delete');

    Route::get('/webhooks', [AdminPanelController::class, 'webhooks'])->name('webhooks');

    Route::get('/messages', [AdminPanelController::class, 'messages'])->name('messages');
    Route::get('/messages/{contactMessage}', [AdminPanelController::class, 'showMessage'])
        ->whereNumber('contactMessage')
        ->name('messages.show');
    Route::post('/messages/{contactMessage}/status', [AdminPanelController::class, 'updateMessageStatus'])
        ->whereNumber('contactMessage')
        ->name('messages.status');
    Route::post('/messages/{contactMessage}/reply', [AdminPanelController::class, 'replyMessage'])
        ->whereNumber('contactMessage')
        ->name('messages.reply');
    Route::delete('/messages/{contactMessage}', [AdminPanelController::class, 'deleteMessage'])
        ->whereNumber('contactMessage')
        ->name('messages.delete');

    Route::get('/settings/smtp', [AdminPanelController::class, 'smtpSettings'])->name('smtp');
    Route::post('/settings/smtp', [AdminPanelController::class, 'updateSmtpSettings'])->name('smtp.update');
    Route::post('/settings/smtp/test', [AdminPanelController::class, 'testSmtpSettings'])->name('smtp.test');
    Route::get('/smtp', fn () => redirect()->to(lroute('admin.smtp')));

    Route::get('/settings/ai-translator', [AiTranslatorController::class, 'index'])->name('ai-translator');
    Route::post('/settings/ai-translator', [AiTranslatorController::class, 'update'])->name('ai-translator.update');
    Route::post('/settings/ai-translator/test', [AiTranslatorController::class, 'testConnection'])
        ->middleware('throttle:20,1')
        ->name('ai-translator.test');
    Route::post('/settings/ai-translator/run-missing', [AiTranslatorController::class, 'runMissing'])
        ->middleware('throttle:10,1')
        ->name('ai-translator.run-missing');

    Route::get('/settings/mcp', [AdminMcpController::class, 'index'])->name('mcp');
    Route::post('/settings/mcp', [AdminMcpController::class, 'update'])->name('mcp.update');
    Route::post('/settings/mcp/token/generate', [AdminMcpController::class, 'generateToken'])
        ->middleware('throttle:10,1')
        ->name('mcp.token.generate');
    Route::post('/settings/mcp/token/revoke', [AdminMcpController::class, 'revokeToken'])->name('mcp.token.revoke');
    Route::post('/settings/mcp/test', [AdminMcpController::class, 'testEndpoint'])->name('mcp.test');
    Route::post('/settings/mcp/logs/clear', [AdminMcpController::class, 'clearLogs'])->name('mcp.logs.clear');

    Route::get('/settings/cache', [AdminPanelController::class, 'cacheSettings'])->name('cache');
    Route::post('/settings/cache/clear', [AdminPanelController::class, 'clearCache'])->name('cache.clear');
    Route::get('/cache', fn () => redirect()->to(lroute('admin.cache')));

    Route::prefix('seo')->group(function (): void {
        Route::get('/', [AdminSeoController::class, 'dashboard'])->name('seo');
        Route::post('/', [AdminSeoController::class, 'updateLegacy'])->name('seo.update');
        Route::post('/modules', [AdminSeoController::class, 'toggleModules'])->name('seo.modules');
        Route::post('/apply-recommended', [AdminSeoController::class, 'applyRecommended'])->name('seo.apply-recommended');
        Route::get('/export', [AdminSeoController::class, 'exportSettings'])->name('seo.export');
        Route::post('/import', [AdminSeoController::class, 'importSettings'])->name('seo.import');

        Route::get('/meta', [AdminSeoController::class, 'meta'])->name('seo.meta');
        Route::post('/meta', [AdminSeoController::class, 'updateMeta'])->name('seo.meta.update');
        Route::post('/meta/auto-translate', [AdminSeoController::class, 'autoTranslateMeta'])->name('seo.meta.auto-translate');

        Route::get('/social', [AdminSeoController::class, 'social'])->name('seo.social');
        Route::post('/social', [AdminSeoController::class, 'updateSocial'])->name('seo.social.update');

        Route::get('/scripts', [AdminSeoController::class, 'scripts'])->name('seo.scripts');
        Route::post('/scripts', [AdminSeoController::class, 'updateScripts'])->name('seo.scripts.update');

        Route::get('/webmaster', [AdminSeoController::class, 'webmaster'])->name('seo.webmaster');
        Route::post('/webmaster', [AdminSeoController::class, 'updateWebmaster'])->name('seo.webmaster.update');
        Route::post('/webmaster/indexnow-key', [AdminSeoController::class, 'generateIndexNowKey'])->name('seo.webmaster.key');
        Route::post('/webmaster/indexnow-ping', [AdminSeoController::class, 'pingIndexNow'])->name('seo.webmaster.ping');

        Route::get('/schema', [AdminSeoController::class, 'schema'])->name('seo.schema');
        Route::post('/schema', [AdminSeoController::class, 'updateSchema'])->name('seo.schema.update');
        Route::post('/schema/import-url', [AdminSeoController::class, 'importSchemaUrl'])->name('seo.schema.import');
        Route::post('/schema/templates', [AdminSeoController::class, 'storeSchemaTemplate'])->name('seo.schema.template.store');
        Route::post('/schema/templates/{index}/toggle', [AdminSeoController::class, 'toggleSchemaTemplate'])->whereNumber('index')->name('seo.schema.template.toggle');
        Route::delete('/schema/templates/{index}', [AdminSeoController::class, 'deleteSchemaTemplate'])->whereNumber('index')->name('seo.schema.template.delete');

        Route::get('/sitemap', [AdminSeoController::class, 'sitemap'])->name('seo.sitemap');
        Route::post('/sitemap', [AdminSeoController::class, 'updateSitemap'])->name('seo.sitemap.update');

        Route::get('/robots', [AdminSeoController::class, 'robots'])->name('seo.robots');
        Route::post('/robots', [AdminSeoController::class, 'updateRobots'])->name('seo.robots.update');

        Route::get('/llms', [AdminSeoController::class, 'llms'])->name('seo.llms');
        Route::post('/llms', [AdminSeoController::class, 'updateLlms'])->name('seo.llms.update');

        Route::get('/links-images', [AdminSeoController::class, 'linksImages'])->name('seo.links-images');
        Route::post('/links-images', [AdminSeoController::class, 'updateLinksImages'])->name('seo.links-images.update');

        Route::get('/redirects', [AdminSeoController::class, 'redirects'])->name('seo.redirects');
        Route::post('/redirects', [AdminSeoController::class, 'storeRedirect'])->name('seo.redirects.store');
        Route::post('/redirects/{seoRedirect}/toggle', [AdminSeoController::class, 'toggleRedirect'])->name('seo.redirects.toggle');
        Route::delete('/redirects/{seoRedirect}', [AdminSeoController::class, 'deleteRedirect'])->name('seo.redirects.delete');
        Route::get('/redirects/export', [AdminSeoController::class, 'exportRedirects'])->name('seo.redirects.export');
        Route::post('/redirects/import', [AdminSeoController::class, 'importRedirects'])->name('seo.redirects.import');
        Route::post('/redirects/settings', [AdminSeoController::class, 'updateRedirectSettings'])->name('seo.redirects.settings');
        Route::post('/redirects/404/{seo404Log}/convert', [AdminSeoController::class, 'convert404ToRedirect'])->name('seo.redirects.404.convert');
        Route::delete('/redirects/404/{seo404Log}', [AdminSeoController::class, 'delete404Log'])->name('seo.redirects.404.delete');
        Route::post('/redirects/404/clear', [AdminSeoController::class, 'clear404Logs'])->name('seo.redirects.404.clear');

        Route::get('/bulk-editor', [AdminSeoController::class, 'bulkEditor'])->name('seo.bulk-editor');
        Route::post('/bulk-editor', [AdminSeoController::class, 'updateBulkEditor'])->name('seo.bulk-editor.update');
        Route::get('/bulk-editor/export', [AdminSeoController::class, 'exportBulkCsv'])->name('seo.bulk-editor.export');
        Route::post('/bulk-editor/import', [AdminSeoController::class, 'importBulkCsv'])->name('seo.bulk-editor.import');

        Route::get('/analyzer', [AdminSeoController::class, 'analyzer'])->name('seo.analyzer');
        Route::post('/analyzer/competitor', [AdminSeoController::class, 'analyzeCompetitor'])->name('seo.analyzer.competitor');
        Route::post('/analyzer/rebuild', [AdminSeoController::class, 'rebuildGuideScores'])->name('seo.analyzer.rebuild');
        Route::post('/analyzer/prune-404', [AdminSeoController::class, 'pruneOld404Logs'])->name('seo.analyzer.prune404');
        Route::post('/analyzer/report', [AdminSeoController::class, 'updateSeoReportSettings'])->name('seo.analyzer.report.update');
        Route::post('/analyzer/report/send', [AdminSeoController::class, 'sendSeoReportNow'])->name('seo.analyzer.report.send');

        Route::get('/analytics', [AdminSeoController::class, 'analytics'])->name('seo.analytics');
        Route::post('/analytics/config', [AdminSeoController::class, 'saveGscConfig'])->name('seo.analytics.config');
        Route::get('/analytics/oauth/redirect', [AdminSeoController::class, 'redirectGscOAuth'])->name('seo.analytics.oauth.redirect');
        Route::get('/analytics/oauth/callback', [AdminSeoController::class, 'handleGscOAuthCallback'])->name('seo.analytics.oauth.callback');
        Route::post('/analytics/oauth/disconnect', [AdminSeoController::class, 'disconnectGsc'])->name('seo.analytics.oauth.disconnect');
        Route::post('/analytics/sync', [AdminSeoController::class, 'syncGscAnalytics'])->name('seo.analytics.sync');
        Route::post('/analytics/inspect', [AdminSeoController::class, 'inspectGscUrl'])->name('seo.analytics.inspect');
        Route::post('/analytics/keywords', [AdminSeoController::class, 'storeTrackedKeyword'])->name('seo.analytics.keywords.store');
        Route::delete('/analytics/keywords/{seoTrackedKeyword}', [AdminSeoController::class, 'deleteTrackedKeyword'])->name('seo.analytics.keywords.delete');
    });

    Route::get('/users', [AdminPanelController::class, 'users'])->name('users');
    Route::post('/users/google-login-config', [AdminPanelController::class, 'saveGoogleLoginConfig'])->name('users.google-config');
    Route::post('/users/google-login-import-seo', [AdminPanelController::class, 'importSeoGoogleCredentials'])->name('users.google-import-seo');
    Route::get('/users/my-google/connect', [AdminPanelController::class, 'connectMyGoogle'])
        ->middleware('throttle:login')
        ->name('users.my-google.connect');
    Route::post('/users/my-google/disconnect', [AdminPanelController::class, 'disconnectMyGoogle'])
        ->middleware('throttle:login')
        ->name('users.my-google.disconnect');
    Route::get('/users/create', [AdminPanelController::class, 'createUser'])->name('users.create');
    Route::post('/users', [AdminPanelController::class, 'storeUser'])->name('users.store');
    Route::get('/users/{user}/edit', [AdminPanelController::class, 'editUser'])->name('users.edit');
    Route::post('/users/{user}', [AdminPanelController::class, 'updateUser'])->name('users.update');
    Route::post('/users/{user}/google/disconnect', [AdminPanelController::class, 'disconnectUserGoogle'])
        ->middleware('throttle:login')
        ->name('users.google.disconnect');
    Route::post('/users/{user}/verify', [AdminPanelController::class, 'verifyUserEmail'])->name('users.verify');
    Route::post('/users/{user}/send-verification', [AdminPanelController::class, 'sendUserVerification'])->name('users.send-verification');
    Route::delete('/users/{user}', [AdminPanelController::class, 'deleteUser'])->name('users.delete');

    // Panduan & Dokumentasi CMS (/admin/guides)
    Route::prefix('guides')->name('guides.')->group(function (): void {
        Route::get('/', [GuideController::class, 'index'])->name('index');
        Route::get('/create', [GuideController::class, 'create'])->name('create');
        Route::post('/', [GuideController::class, 'store'])->name('store');
        Route::post('/bulk', [GuideController::class, 'bulkAction'])->name('bulk');
        Route::post('/upload-image', [GuideController::class, 'uploadImage'])->name('upload-image');
        Route::post('/auto-translate', [GuideController::class, 'autoTranslate'])
            ->middleware('throttle:30,1')
            ->name('auto-translate');
        Route::get('/auto-translate-manifest', [GuideController::class, 'bulkTranslateManifest'])
            ->name('auto-translate-manifest');

        // Category management (static routes registered before wildcard /{guide})
        Route::get('/categories', [GuideController::class, 'categories'])->name('categories');
        Route::post('/categories', [GuideController::class, 'storeCategory'])->name('categories.store');
        Route::put('/categories/{category}', [GuideController::class, 'updateCategory'])->name('categories.update');
        Route::post('/categories/{category}/auto-translate', [GuideController::class, 'autoTranslateCategory'])
            ->middleware('throttle:30,1')
            ->name('categories.auto-translate');
        Route::delete('/categories/{category}', [GuideController::class, 'destroyCategory'])->name('categories.destroy');

        // Individual guide actions
        Route::get('/{guide}/edit', [GuideController::class, 'edit'])->name('edit');
        Route::put('/{guide}', [GuideController::class, 'update'])->name('update');
        Route::post('/{guide}/auto-translate-all', [GuideController::class, 'autoTranslateGuide'])
            ->middleware('throttle:60,1')
            ->name('auto-translate-guide');
        Route::post('/{guide}/duplicate', [GuideController::class, 'duplicate'])->name('duplicate');
        Route::post('/{guide}/toggle-status', [GuideController::class, 'toggleStatus'])->name('toggle-status');
        Route::post('/{guide}/toggle-featured', [GuideController::class, 'toggleFeatured'])->name('toggle-featured');
        Route::delete('/{guide}', [GuideController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/restore', [GuideController::class, 'restore'])->whereNumber('id')->name('restore');
        Route::delete('/{id}/force', [GuideController::class, 'forceDelete'])->whereNumber('id')->name('force-delete');
    });
};

// Multilingual Prefixed Subdirectory Routes (/id/*, /ja/*, /ar/*, /es/*, /zh/*, /de/*, /fr/*, /pt/*, /ko/*, /hi/*, /ru/*, /it/*, /tr/*, /th/*)
$prefixedLocales = array_values(array_diff(
    (array) config('locales.supported', ['en', 'id']),
    [(string) config('locales.default', 'en')]
));
$adminLocales = (array) config('locales.admin_locales', ['en', 'id']);

foreach ($prefixedLocales as $localePrefix) {
    /** @var array<string, string> $locSlugs */
    $locSlugs = (array) config("locales.locales.{$localePrefix}.slugs", []);
    $slugFeatures = trim((string) ($locSlugs['features'] ?? 'features'), '/');
    $slugPricing = trim((string) ($locSlugs['pricing'] ?? 'pricing'), '/');
    $slugAbout = trim((string) ($locSlugs['about'] ?? 'about'), '/');
    $slugDocs = trim((string) ($locSlugs['docs'] ?? 'docs'), '/');
    $slugContact = trim((string) ($locSlugs['contact'] ?? 'contact'), '/');
    $slugSitemap = trim((string) ($locSlugs['sitemap'] ?? 'sitemap'), '/');

    Route::prefix($localePrefix)->name($localePrefix . '.')->group(function () use (
        $registerAdminRoutes,
        $localePrefix,
        $adminLocales,
        $slugFeatures,
        $slugPricing,
        $slugAbout,
        $slugDocs,
        $slugContact,
        $slugSitemap
    ): void {
        // Public Storefront with Native Localized Permalinks
        Route::get('/', [StorefrontController::class, 'home'])->name('home');
        Route::get('/' . $slugFeatures, [StorefrontController::class, 'features'])->name('features');
        Route::get('/' . $slugPricing, [StorefrontController::class, 'pricing'])->name('pricing');
        Route::get('/' . $slugAbout, [StorefrontController::class, 'about'])->name('about');
        Route::get('/' . $slugDocs, [StorefrontController::class, 'docs'])->name('docs');
        Route::get('/' . $slugDocs . '/{slug}', [StorefrontController::class, 'showDoc'])
            ->where('slug', '[^/\s?#]+')
            ->name('docs.show');
        Route::get('/' . $slugContact, [StorefrontController::class, 'contact'])->name('contact');
        Route::post('/' . $slugContact, [StorefrontController::class, 'submitContact'])
            ->middleware('throttle:contact-form')
            ->name('contact.submit');
        Route::get('/' . $slugSitemap, [SeoPublicController::class, 'htmlSitemap'])->name('seo.html-sitemap');
        Route::get('/terms', [StorefrontController::class, 'terms'])->name('terms');
        Route::get('/privacy', [StorefrontController::class, 'privacy'])->name('privacy');
        Route::get('/feed.xml', [SeoPublicController::class, 'rssFeed'])->name('seo.feed');
        Route::get('/llms.txt', [SeoPublicController::class, 'llmsTxt'])->name('seo.llms-txt');

        // 301 Fallback Redirects from English Slugs -> Localized Permalinks (zero 404s)
        foreach ([
            'features' => $slugFeatures,
            'pricing' => $slugPricing,
            'about' => $slugAbout,
            'docs' => $slugDocs,
            'contact' => $slugContact,
            'sitemap' => $slugSitemap,
        ] as $enFallback => $localizedSlug) {
            if ($localizedSlug !== $enFallback) {
                $encodedTarget = '/' . $localePrefix . '/' . rawurlencode($localizedSlug);
                Route::redirect('/' . $enFallback, $encodedTarget, 301);
            }
        }
        if ($slugDocs !== 'docs') {
            Route::get('/docs/{slug}', static fn (string $slug) => redirect()->to(
                '/' . $localePrefix . '/' . rawurlencode($slugDocs) . '/' . rawurlencode($slug),
                301
            ))->where('slug', '[^/\s?#]+');
        }

        // Checkout & Orders
        Route::get('/checkout/{plan:slug}', [StorefrontController::class, 'checkout'])->name('checkout.show');
        Route::post('/checkout/{plan:slug}', [StorefrontController::class, 'placeOrder'])
            ->middleware('throttle:checkout')
            ->name('checkout.store');
        Route::get('/orders/{orderNumber}', [StorefrontController::class, 'showOrder'])
            ->middleware('throttle:orders')
            ->name('orders.show');
        Route::post('/orders/{orderNumber}/proof', [StorefrontController::class, 'uploadProof'])
            ->middleware('throttle:proof-upload')
            ->name('orders.upload-proof');

        // Auth (Guest)
        Route::middleware('guest')->group(function (): void {
            Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
            Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.submit');
            Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
            Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register')->name('register.submit');
            Route::get('/auth/google', [AuthController::class, 'redirectGoogle'])
                ->middleware('throttle:login')
                ->name('auth.google.redirect');
            Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
            Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:login')->name('password.email');
            Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
            Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:login')->name('password.update');
        });

        // Customer Portal & Authenticated Actions
        Route::middleware('auth')->group(function (): void {
            Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
            Route::post('/email/verification-notification', [AuthController::class, 'resendVerificationNotification'])
                ->middleware('throttle:6,1')
                ->name('verification.send');

            Route::get('/dashboard', [CustomerPortalController::class, 'dashboard'])->name('dashboard');
            Route::get('/dashboard/licenses', [CustomerPortalController::class, 'licenses'])->name('portal.licenses');
            Route::get('/dashboard/licenses/{license}/download', [CustomerPortalController::class, 'downloadRelease'])->name('portal.licenses.download');
            Route::get('/dashboard/licenses/{license}/renew', [CustomerPortalController::class, 'showRenewLicense'])->name('portal.licenses.renew');
            Route::get('/dashboard/licenses/{license}/upgrade/{plan:slug}', [CustomerPortalController::class, 'showUpgradeLicense'])->name('portal.licenses.upgrade');
            Route::post('/dashboard/licenses/{license}/checkout', [CustomerPortalController::class, 'placeLicenseActionOrder'])
                ->middleware('throttle:checkout')
                ->name('portal.licenses.checkout');
            Route::get('/dashboard/domains', [CustomerPortalController::class, 'domains'])->name('portal.domains');
            Route::post('/dashboard/activations/{activation}/revoke', [CustomerPortalController::class, 'revokeActivation'])->name('portal.activations.revoke');
            Route::get('/dashboard/orders', [CustomerPortalController::class, 'orders'])->name('portal.orders');
            Route::get('/dashboard/orders/{order}/invoice', [CustomerPortalController::class, 'invoice'])->name('portal.orders.invoice');
            Route::get('/dashboard/profile', [CustomerPortalController::class, 'security'])->name('portal.profile');
            Route::get('/dashboard/security', [CustomerPortalController::class, 'security'])->name('portal.security');
            Route::post('/dashboard/profile', [CustomerPortalController::class, 'updateProfile'])->name('portal.profile.update');
            Route::get('/dashboard/profile/google/connect', [CustomerPortalController::class, 'connectGoogle'])
                ->middleware('throttle:login')
                ->name('portal.profile.google.connect');
            Route::post('/dashboard/profile/google/disconnect', [CustomerPortalController::class, 'disconnectGoogle'])
                ->middleware('throttle:login')
                ->name('portal.profile.google.disconnect');
            Route::post('/dashboard/password', [CustomerPortalController::class, 'updatePassword'])
                ->middleware('throttle:login')
                ->name('portal.password.update');
        });

        // Bilingual Admin Panel (/en/admin/*)
        if (in_array($localePrefix, $adminLocales, true)) {
            Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group($registerAdminRoutes);
        }
    });
}

Route::get('/download', [StorefrontController::class, 'downloadFree'])
    ->middleware('throttle:orders')
    ->name('download.free');
Route::get('/checkout/{plan:slug}', [StorefrontController::class, 'checkout'])->name('checkout.show');
Route::post('/checkout/{plan:slug}', [StorefrontController::class, 'placeOrder'])
    ->middleware('throttle:checkout')
    ->name('checkout.store');
Route::get('/orders/{orderNumber}', [StorefrontController::class, 'showOrder'])
    ->middleware('throttle:orders')
    ->name('orders.show');
Route::post('/orders/{orderNumber}/proof', [StorefrontController::class, 'uploadProof'])
    ->middleware('throttle:proof-upload')
    ->name('orders.upload-proof');

// Authentication & Password Recovery
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:register')
        ->name('register.submit');

    Route::get('/auth/google', [AuthController::class, 'redirectGoogle'])
        ->middleware('throttle:login')
        ->name('auth.google.redirect');

    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])
        ->middleware('throttle:login')
        ->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:login')
        ->name('password.update');
});

// Shared OAuth 2.0 callback for both guest Login/Register and authenticated Google account linking
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])
    ->middleware('throttle:login')
    ->name('auth.google.callback');

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Email Verification
Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');
Route::post('/email/verification-notification', [AuthController::class, 'resendVerificationNotification'])
    ->middleware(['auth', 'throttle:6,1'])
    ->name('verification.send');

// Customer Portal (/dashboard)
Route::middleware('auth')->prefix('dashboard')->group(function (): void {
    Route::get('/', [CustomerPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/licenses', [CustomerPortalController::class, 'licenses'])->name('portal.licenses');
    Route::get('/domains', [CustomerPortalController::class, 'domains'])->name('portal.domains');
    Route::get('/orders', [CustomerPortalController::class, 'orders'])->name('portal.orders');
    Route::get('/security', [CustomerPortalController::class, 'security'])->name('portal.security');
    Route::get('/profile', [CustomerPortalController::class, 'security'])->name('portal.profile');
    Route::post('/profile', [CustomerPortalController::class, 'updateProfile'])->name('portal.profile.update');
    Route::get('/profile/google/connect', [CustomerPortalController::class, 'connectGoogle'])
        ->middleware('throttle:login')
        ->name('portal.profile.google.connect');
    Route::post('/profile/google/disconnect', [CustomerPortalController::class, 'disconnectGoogle'])
        ->middleware('throttle:login')
        ->name('portal.profile.google.disconnect');

    Route::post('/password', [CustomerPortalController::class, 'updatePassword'])
        ->middleware('throttle:login')
        ->name('portal.password.update');
    Route::post('/activations/{activation}/revoke', [CustomerPortalController::class, 'revokeActivation'])
        ->name('portal.activations.revoke');
    Route::get('/licenses/{license}/download', [CustomerPortalController::class, 'downloadRelease'])
        ->name('portal.licenses.download');
    Route::get('/licenses/{license}/renew', [CustomerPortalController::class, 'showRenewLicense'])
        ->name('portal.licenses.renew');
    Route::get('/licenses/{license}/upgrade/{plan:slug}', [CustomerPortalController::class, 'showUpgradeLicense'])
        ->withoutScopedBindings()
        ->name('portal.licenses.upgrade');
    Route::post('/licenses/{license}/checkout', [CustomerPortalController::class, 'placeLicenseActionOrder'])
        ->middleware('throttle:checkout')
        ->name('portal.licenses.checkout');
    Route::get('/orders/{order}/invoice', [CustomerPortalController::class, 'invoice'])
        ->name('portal.orders.invoice');
});

// Notification Center JSON API (Admin & Customer Portal)
Route::middleware(['auth', 'throttle:60,1'])->prefix('notifications')->name('notifications.')->group(function (): void {
    Route::get('/feed', [NotificationController::class, 'feed'])->name('feed');
    Route::post('/read-all', [NotificationController::class, 'markAllRead'])->name('read-all');
    Route::delete('/clear-read', [NotificationController::class, 'clearRead'])->name('clear-read');
    Route::post('/{notification}/read', [NotificationController::class, 'markRead'])->name('read');
    Route::delete('/{notification}', [NotificationController::class, 'dismiss'])->name('dismiss');
});

// Admin Panel (/admin) — Strictly protected by auth + admin middleware
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group($registerAdminRoutes);

// IndexNow Ownership Verification File (constrained strictly to 16-128 char alphanumeric key after explicit routes)
Route::get('/{key}.txt', [SeoPublicController::class, 'indexNowKeyFile'])
    ->where('key', '[a-zA-Z0-9-]{16,128}')
    ->name('seo.indexnow-key');

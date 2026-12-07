<?php

declare(strict_types=1);

namespace App\Services\Localization;

use App\Models\Guide;
use App\Models\SiteSetting;
use App\Services\Seo\SeoSettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class LocaleManager
{
    public const DEFAULT_LOCALE = 'en';

    public const CONTENT_SOURCE_LOCALE = 'id';

    /**
     * Return list of supported locale codes.
     *
     * @return list<string>
     */
    public function supportedLocales(): array
    {
        /** @var array<int, string> $supported */
        $supported = config('locales.supported', ['en', 'id']);

        return array_values(array_filter(array_map('strval', $supported)));
    }

    /**
     * Return list of non-default URL-prefixed locale codes (e.g. id, ja, ar, ... when default is en).
     *
     * @return list<string>
     */
    public function prefixedLocales(): array
    {
        $default = $this->defaultLocale();

        return array_values(array_filter(
            $this->supportedLocales(),
            static fn (string $code): bool => $code !== $default
        ));
    }

    /**
     * Return the canonical CMS database authoring source locale (base columns on guides, plans, categories).
     */
    public function contentSourceLocale(): string
    {
        return (string) config('locales.content_source', self::CONTENT_SOURCE_LOCALE);
    }

    /**
     * Return all locale codes stored in *_translations tables (all supported locales except contentSourceLocale).
     *
     * @return list<string>
     */
    public function translationTargetLocales(): array
    {
        $source = $this->contentSourceLocale();

        return array_values(array_filter(
            $this->supportedLocales(),
            static fn (string $code): bool => $code !== $source
        ));
    }

    /**
     * Return list of locale codes supported by the internal Admin panel.
     *
     * @return list<string>
     */
    public function adminLocales(): array
    {
        /** @var array<int, string> $locales */
        $locales = config('locales.admin_locales', ['id', 'en']);

        return array_values(array_filter(array_map('strval', $locales)));
    }

    /**
     * Return all locale metadata keyed by locale code.
     *
     * @return array<string, array<string, string>>
     */
    public function allMeta(?array $onlyCodes = null): array
    {
        $codes = $onlyCodes ?? $this->supportedLocales();
        $result = [];
        foreach ($codes as $code) {
            if ($this->isSupported($code)) {
                $result[$code] = $this->meta($code);
            }
        }

        return $result;
    }

    public function currency(?string $locale = null): string
    {
        return (string) ($this->meta($locale)['currency'] ?? 'USD');
    }

    public function direction(?string $locale = null): string
    {
        return (string) ($this->meta($locale)['dir'] ?? 'ltr');
    }

    public function defaultLocale(): string
    {
        return (string) config('locales.default', self::DEFAULT_LOCALE);
    }

    public function isSupported(?string $locale): bool
    {
        if ($locale === null || $locale === '') {
            return false;
        }

        return in_array(strtolower(trim($locale)), $this->supportedLocales(), true);
    }

    public function normalize(?string $locale): string
    {
        if ($locale === null || $locale === '') {
            return $this->defaultLocale();
        }

        $clean = strtolower(trim($locale));
        if (str_contains($clean, '-')) {
            $clean = explode('-', $clean, 2)[0];
        } elseif (str_contains($clean, '_')) {
            $clean = explode('_', $clean, 2)[0];
        }

        return $this->isSupported($clean) ? $clean : $this->defaultLocale();
    }

    public function current(): string
    {
        $locale = app()->getLocale();

        return $this->isSupported($locale) ? $locale : $this->defaultLocale();
    }

    /**
     * Metadata for the requested or current locale.
     *
     * @return array<string, string>
     */
    public function meta(?string $locale = null): array
    {
        $target = $this->isSupported($locale) ? (string) $locale : $this->current();
        $locales = config('locales.locales', []);

        return is_array($locales[$target] ?? null)
            ? $locales[$target]
            : [
                'code' => 'en',
                'name' => 'English',
                'native_name' => 'English',
                'short_label' => 'EN',
                'hreflang' => 'en',
                'og_locale' => 'en_US',
                'bcp47' => 'en-US',
                'dir' => 'ltr',
                'currency' => 'USD',
                'prefix' => '',
            ];
    }

    public function ogLocale(?string $locale = null): string
    {
        return (string) ($this->meta($locale)['og_locale'] ?? 'en_US');
    }

    public function alternateOgLocales(?string $locale = null): array
    {
        $current = $this->isSupported($locale) ? (string) $locale : $this->current();
        $alternates = [];

        foreach ($this->supportedLocales() as $code) {
            if ($code === $current) {
                continue;
            }
            $alternates[] = (string) ($this->meta($code)['og_locale'] ?? 'en_US');
        }

        return $alternates;
    }

    public function bcp47(?string $locale = null): string
    {
        return (string) ($this->meta($locale)['bcp47'] ?? 'en-US');
    }

    public function isEnglish(?string $locale = null): bool
    {
        $target = $locale !== null ? $this->normalize($locale) : $this->current();

        return $target === 'en';
    }

    public function cookieName(): string
    {
        return (string) config('locales.cookie_name', 'mlbs_web_lang');
    }

    public function cookieMinutes(): int
    {
        return (int) config('locales.cookie_minutes', 60 * 24 * 365);
    }

    /**
     * Detect whether the incoming request User-Agent belongs to a search crawler, preview fetcher, or CLI bot.
     */
    public function isSearchBot(?string $userAgent): bool
    {
        $ua = strtolower(trim((string) ($userAgent ?? '')));
        if ($ua === '') {
            return true;
        }

        /** @var array<int, string> $patterns */
        $patterns = config('locales.crawler_patterns', []);
        foreach ($patterns as $pattern) {
            if ($pattern !== '' && str_contains($ua, strtolower($pattern))) {
                return true;
            }
        }

        return (bool) preg_match('/\b(bot|crawler|spider|archiver|fetcher)\b/i', $ua);
    }

    /**
     * Resolve best visitor locale from Accept-Language (primary) and Geo country header (fallback).
     */
    public function detectPreferredLocaleFromRequest(Request $request): string
    {
        $acceptLanguage = trim((string) ($request->header('Accept-Language') ?? ''));
        if ($acceptLanguage !== '') {
            $parsed = [];
            $segments = explode(',', $acceptLanguage);
            foreach ($segments as $index => $segment) {
                $parts = explode(';', trim($segment));
                $rawTag = strtolower(trim((string) ($parts[0] ?? '')));
                if ($rawTag === '' || $rawTag === '*') {
                    continue;
                }

                $q = 1.0;
                foreach (array_slice($parts, 1) as $param) {
                    $param = trim($param);
                    if (str_starts_with(strtolower($param), 'q=')) {
                        $val = (float) substr($param, 2);
                        $q = max(0.0, min(1.0, $val));
                    }
                }

                if ($q <= 0.0) {
                    continue;
                }

                $base = explode('-', explode('_', $rawTag, 2)[0], 2)[0];
                $parsed[] = [
                    'base' => $base,
                    'q' => $q,
                    'order' => $index,
                ];
            }

            usort($parsed, static function (array $a, array $b): int {
                if ($a['q'] !== $b['q']) {
                    return $b['q'] <=> $a['q'];
                }

                return $a['order'] <=> $b['order'];
            });

            foreach ($parsed as $item) {
                if ($this->isSupported($item['base'])) {
                    return $item['base'];
                }
            }
        }

        $country = strtoupper(trim((string) (
            $request->header('CF-IPCountry')
            ?: $request->header('X-Country-Code')
            ?: $request->header('CloudFront-Viewer-Country')
            ?: ''
        )));

        if ($country !== '' && strlen($country) === 2 && ! in_array($country, ['XX', 'T1'], true)) {
            /** @var array<string, string> $countryMap */
            $countryMap = config('locales.country_map', ['ID' => 'id']);
            if (isset($countryMap[$country]) && $this->isSupported($countryMap[$country])) {
                return $countryMap[$country];
            }

            return 'en';
        }

        return $this->defaultLocale();
    }

    public function resolveRequestLocale(Request $request): string
    {
        $default = $this->defaultLocale();
        $firstSegment = strtolower((string) ($request->segment(1) ?? ''));
        if ($firstSegment !== '' && $firstSegment !== $default && $this->isSupported($firstSegment)) {
            return $firstSegment;
        }

        $cookieLocale = $request->cookie($this->cookieName());
        if (is_string($cookieLocale) && $this->isSupported($cookieLocale)) {
            return $this->normalize($cookieLocale);
        }

        return $default;
    }

    public function isBypassedPath(Request $request): bool
    {
        $path = ltrim($request->path(), '/');

        if (preg_match('/\.(xml|xsl|txt|ico|png|jpg|jpeg|webp|svg|css|js|map|json|zip)$/i', $path) === 1) {
            return true;
        }

        if ($path === 'admin' || str_starts_with($path, 'admin/')) {
            return true;
        }

        foreach ($this->prefixedLocales() as $code) {
            if ($path === $code . '/admin' || str_starts_with($path, $code . '/admin/')) {
                return true;
            }
        }

        /** @var array<int, string> $prefixes */
        $prefixes = config('locales.private_route_prefixes', []);
        foreach ($prefixes as $prefix) {
            $prefix = trim($prefix, '/');
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return true;
            }
        }

        return $path === 'up' || $path === 'download';
    }

    public function baseRouteName(?string $routeName): string
    {
        $name = trim((string) ($routeName ?? ''));
        if ($name === '') {
            return '';
        }

        foreach ($this->prefixedLocales() as $prefix) {
            $dotPrefix = $prefix . '.';
            if (str_starts_with($name, $dotPrefix)) {
                return substr($name, strlen($dotPrefix));
            }
        }

        return $name;
    }

    public function localizedRouteName(string $name, ?string $locale = null): string
    {
        $target = $locale !== null ? $this->normalize($locale) : $this->current();
        $base = $this->baseRouteName($name);

        if ($base === '') {
            return '';
        }

        if ($target === $this->defaultLocale()) {
            return $base;
        }

        if (str_starts_with($base, 'admin.') && ! in_array($target, $this->adminLocales(), true)) {
            $target = 'en';
        }

        if (Route::has($target . '.' . $base)) {
            return $target . '.' . $base;
        }

        return $base;
    }

    /**
     * Build URL for the given named route in the specified (or active) locale.
     */
    public function route(string $name, mixed $parameters = [], ?string $locale = null, bool $absolute = true): string
    {
        if (! is_array($parameters)) {
            $parameters = ($parameters === null || $parameters === '') ? [] : [$parameters];
        }

        $target = $locale !== null ? $this->normalize($locale) : $this->current();
        $base = $this->baseRouteName($name);

        if ($base === 'docs.show' && isset($parameters['guide']) && $parameters['guide'] instanceof Guide) {
            $guide = $parameters['guide'];
            unset($parameters['guide']);

            $hasLocalized = $target === 'id'
                || $guide->hasCompleteTranslation($target)
                || ($target !== 'en' && $guide->hasCompleteTranslation('en'));

            if (! $hasLocalized) {
                $targetRoute = $this->localizedRouteName('docs', $target);

                return route(Route::has($targetRoute) ? $targetRoute : 'docs', [], $absolute);
            }

            $parameters['slug'] = $guide->localizedSlug($target);
        }

        $targetRoute = $this->localizedRouteName($base, $target);
        if (! Route::has($targetRoute)) {
            $targetRoute = $base;
        }

        return route($targetRoute, $parameters, $absolute);
    }

    /**
     * Build the `/lang/{locale}?redirect=...` switcher URL preserving equivalent current page.
     */
    public function switchUrl(Request $request, string $targetLocale): string
    {
        $target = $this->normalize($targetLocale);
        $targetPath = $this->equivalentRelativeUrl($request, $target);

        return $this->switchUrlForRelativePath($request, $target, $targetPath);
    }

    public function switchUrlForRelativePath(Request $request, string $targetLocale, string $targetRelativePath): string
    {
        $target = $this->normalize($targetLocale);
        $baseUrl = rtrim((string) $request->getBaseUrl(), '/');

        return $baseUrl . route('lang.switch', ['locale' => $target], false) . '?redirect=' . rawurlencode($targetRelativePath);
    }

    /**
     * Resolve relative target path for the current request in another locale.
     */
    public function equivalentRelativeUrl(Request $request, string $targetLocale): string
    {
        $target = $this->normalize($targetLocale);
        $route = $request->route();
        $routeName = $route?->getName();
        $base = $this->baseRouteName($routeName);

        if ($base === 'docs.show') {
            $guide = $request->attributes->get('mlbs_current_guide');
            if (! $guide instanceof Guide) {
                $slug = (string) ($route?->parameter('slug') ?? '');
                $guide = Guide::findByAnySlug($slug);
            }

            if ($guide instanceof Guide) {
                $hasLocalized = $target === 'id'
                    || $guide->hasCompleteTranslation($target)
                    || ($target !== 'en' && $guide->hasCompleteTranslation('en'));

                if (! $hasLocalized) {
                    return $this->route('docs', [], $target, false);
                }

                return $this->route('docs.show', ['slug' => $guide->localizedSlug($target)], $target, false);
            }

            return $this->route('docs', [], $target, false);
        }

        if ($base === 'checkout.show') {
            $rawPlan = $route?->parameter('plan');
            $planSlug = $rawPlan instanceof \App\Models\Plan
                ? (string) $rawPlan->slug
                : (string) ($rawPlan ?? '');
            if ($planSlug !== '') {
                return $this->route('checkout.show', ['plan' => $planSlug], $target, false);
            }

            return $this->route('pricing', [], $target, false);
        }

        if ($base === 'orders.show') {
            $orderNumber = (string) ($route?->parameter('orderNumber') ?? '');
            if ($orderNumber !== '') {
                return $this->route('orders.show', ['orderNumber' => $orderNumber], $target, false);
            }
        }

        if ($base !== '' && $request->isMethod('GET') && Route::has($this->localizedRouteName($base, $target))) {
            $candidate = $this->localizedRouteName($base, $target);
            $compiled = Route::getRoutes()->getByName($candidate);
            if ($compiled) {
                $paramNames = $compiled->parameterNames();
                $routeParams = [];
                $allResolved = true;

                foreach ($paramNames as $pName) {
                    $val = $route?->parameter($pName);
                    if ($val === null || $val === '') {
                        $allResolved = false;
                        break;
                    }
                    $routeParams[$pName] = $val;
                }

                if ($allResolved) {
                    $path = route($candidate, $routeParams, false);
                    $query = $request->getQueryString();

                    return $query !== null && $query !== '' ? $path . '?' . $query : $path;
                }
            }
        }

        if (str_starts_with($base, 'admin.')) {
            return $this->route('admin.index', [], $target, false);
        }

        if (str_starts_with($base, 'portal.') || $base === 'dashboard') {
            return $this->route('dashboard', [], $target, false);
        }

        return $this->route('home', [], $target, false);
    }

    /**
     * Build canonical + hreflang alternate URLs for indexable public pages.
     * Returns empty array on non-indexable pages (auth, portal, admin, checkout, 404).
     *
     * @return array{id?: string, en?: string, x-default?: string}
     */
    public function alternateUrlsForRequest(Request $request, ?Guide $guide = null): array
    {
        $route = $request->route();
        if (! $route) {
            return [];
        }

        $base = $this->baseRouteName($route->getName());
        /** @var array<int, string> $indexable */
        $indexable = config('locales.indexable_routes', []);
        if ($base === '' || ! in_array($base, $indexable, true)) {
            return [];
        }

        $seoBase = $this->resolveCanonicalBase();

        if ($base === 'docs.show') {
            $resolvedGuide = $guide ?? $request->attributes->get('mlbs_current_guide');
            if (! $resolvedGuide instanceof Guide) {
                $slug = (string) ($route->parameter('slug') ?? '');
                $resolvedGuide = Guide::findByAnySlug($slug);
            }

            if (! $resolvedGuide instanceof Guide || ! $resolvedGuide->isPublishedAndVisible()) {
                return [];
            }

            $sourceLocale = $this->contentSourceLocale();
            $urls = [];

            // Google Search Central rule: emit hreflang ONLY for locales with genuine native translations
            // (never advertise English fallback duplicates under foreign hreflang tags).
            foreach ($this->supportedLocales() as $code) {
                if ($code !== $sourceLocale && ! $resolvedGuide->hasCompleteTranslation($code)) {
                    continue;
                }
                $slugForCode = $code === $sourceLocale
                    ? (string) $resolvedGuide->slug
                    : $resolvedGuide->localizedSlug($code);
                $locPath = $this->route('docs.show', ['slug' => $slugForCode], $code, false);
                $hreflang = (string) ($this->meta($code)['hreflang'] ?? $code);
                $urls[$hreflang] = $seoBase . $locPath;
            }

            $defaultHreflang = (string) ($this->meta($this->defaultLocale())['hreflang'] ?? $this->defaultLocale());
            $sourceHreflang = (string) ($this->meta($sourceLocale)['hreflang'] ?? $sourceLocale);
            $urls['x-default'] = $urls[$defaultHreflang] ?? $urls[$sourceHreflang] ?? reset($urls);

            return $urls;
        }

        $defaultLocale = $this->defaultLocale();
        $defaultPath = route($base, [], false);
        $defaultUrl = $seoBase . ($defaultPath === '/' ? '/' : $defaultPath);
        $defaultHreflang = (string) ($this->meta($defaultLocale)['hreflang'] ?? $defaultLocale);
        $urls = [
            $defaultHreflang => $defaultUrl,
        ];

        foreach ($this->prefixedLocales() as $code) {
            $locRoute = $this->localizedRouteName($base, $code);
            if ($locRoute === $base || ! Route::has($locRoute)) {
                continue;
            }
            $locPath = route($locRoute, [], false);
            if ($locPath !== '') {
                $hreflang = (string) ($this->meta($code)['hreflang'] ?? $code);
                $urls[$hreflang] = $seoBase . $locPath;
            }
        }

        $urls['x-default'] = $defaultUrl;

        return $urls;
    }

    public function canonicalUrlForRequest(Request $request, ?Guide $guide = null): string
    {
        $alternates = $this->alternateUrlsForRequest($request, $guide);
        $current = $this->current();
        $hreflang = (string) ($this->meta($current)['hreflang'] ?? $current);

        if (isset($alternates[$hreflang])) {
            return $alternates[$hreflang];
        }

        if (isset($alternates[$current])) {
            return $alternates[$current];
        }

        // For guides served as an English fallback on a non-translated locale (e.g. /ja/ガイド/{en-slug}),
        // point rel="canonical" to the genuine English canonical to prevent duplicate-content penalties.
        $base = $this->baseRouteName($request->route()?->getName());
        if ($base === 'docs.show' && $current !== 'id' && isset($alternates['en'])) {
            return $alternates['en'];
        }

        $seoBase = $this->resolveCanonicalBase();
        $path = '/' . ltrim($request->path(), '/');

        return $seoBase . ($path === '/' ? '/' : $path);
    }

    public function shouldSuggestOrRedirectBanner(Request $request): ?string
    {
        $mode = $this->autoDetectMode();
        if ($mode !== 'banner') {
            return null;
        }

        if ($request->cookie($this->cookieName())) {
            return null;
        }

        if ($this->isSearchBot($request->userAgent())) {
            return null;
        }

        $preferred = $this->detectPreferredLocaleFromRequest($request);
        $current = $this->current();

        if ($preferred !== $current) {
            return $preferred;
        }

        return null;
    }

    public function autoDetectMode(): string
    {
        try {
            $mode = (string) SiteSetting::get('seo_auto_detect_locale_mode', 'auto_redirect');
        } catch (\Throwable) {
            $mode = 'auto_redirect';
        }

        return in_array($mode, ['auto_redirect', 'banner', 'off'], true) ? $mode : 'auto_redirect';
    }

    public function resolveCanonicalBase(): string
    {
        try {
            $seoSvc = app(SeoSettingsService::class);
            $settings = SiteSetting::allCached();

            return rtrim($seoSvc->canonicalBase($settings), '/');
        } catch (\Throwable) {
            return rtrim((string) config('app.url', 'https://multibasa.com'), '/');
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Localization\LocaleManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetSiteLocale
{
    public function __construct(
        private readonly LocaleManager $localeManager,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $defaultLocale = $this->localeManager->defaultLocale();
        $firstSegment = strtolower((string) ($request->segment(1) ?? ''));
        $pathLocale = ($firstSegment !== '' && $firstSegment !== $defaultLocale && $this->localeManager->isSupported($firstSegment))
            ? $firstSegment
            : $defaultLocale;

        // Auto-sync unprefixed App Shell & Auth GET requests (/admin*, /dashboard*, /login, /register, /forgot-password)
        // when the visitor has an explicit saved language cookie (mlbs_web_lang != default)
        if (
            $pathLocale === $defaultLocale
            && in_array($request->method(), ['GET', 'HEAD'], true)
            && ! $this->localeManager->isSearchBot($request->userAgent())
        ) {
            $trimmedPath = ltrim($request->path(), '/');
            $isSyncableShellPath = $trimmedPath === 'admin'
                || str_starts_with($trimmedPath, 'admin/')
                || $trimmedPath === 'dashboard'
                || str_starts_with($trimmedPath, 'dashboard/')
                || in_array($trimmedPath, ['login', 'register', 'forgot-password'], true);

            if ($isSyncableShellPath) {
                $cookieLocale = $request->cookie($this->localeManager->cookieName());
                if (is_string($cookieLocale) && $this->localeManager->isSupported($cookieLocale)) {
                    $preferred = $this->localeManager->normalize($cookieLocale);
                    if ($preferred !== $defaultLocale) {
                        $target = '/' . $preferred . '/' . $trimmedPath;
                        $query = $request->getQueryString();
                        if ($query !== null && $query !== '') {
                            $target .= '?' . $query;
                        }

                        $response = redirect()->to($target, 302);
                        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');

                        return $response;
                    }
                }
            }
        }

        if ($this->localeManager->isBypassedPath($request)) {
            app()->setLocale($pathLocale);

            return $next($request);
        }

        // Handle first-visit / saved-preference auto-redirect ONLY on exact root '/'
        if ($request->path() === '/' && in_array($request->method(), ['GET', 'HEAD'], true)) {
            if (! $this->localeManager->isSearchBot($request->userAgent())) {
                $cookieName = $this->localeManager->cookieName();
                $cookieLocale = $request->cookie($cookieName);

                if (is_string($cookieLocale) && $this->localeManager->isSupported($cookieLocale)) {
                    $preferred = $this->localeManager->normalize($cookieLocale);
                } elseif ($this->localeManager->autoDetectMode() === 'auto_redirect') {
                    $preferred = $this->localeManager->detectPreferredLocaleFromRequest($request);
                } else {
                    $preferred = $defaultLocale;
                }

                if ($preferred !== $defaultLocale && \Illuminate\Support\Facades\Route::has($preferred . '.home')) {
                    $response = redirect()->route($preferred . '.home', [], 302);
                    $response->headers->set('Vary', 'Accept-Language, CF-IPCountry');
                    $response->headers->set('Cache-Control', 'private, no-store, max-age=0');

                    return $response;
                }
            }
        }

        app()->setLocale($pathLocale);

        $response = $next($request);

        // Make language negotiation transparent to CDNs/proxies on root '/'
        if ($request->path() === '/') {
            $response->headers->set('Vary', 'Accept-Language, CF-IPCountry');
        }

        return $response;
    }
}

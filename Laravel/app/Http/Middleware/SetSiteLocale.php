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
        $pathIsEnglish = $request->is('en') || $request->is('en/*');
        $pathLocale = $pathIsEnglish ? 'en' : 'id';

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
                    $preferred = 'id';
                }

                if ($preferred === 'en') {
                    $response = redirect()->route('en.home', [], 302);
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

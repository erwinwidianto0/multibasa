<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds safe CDN / LiteSpeed / browser cache headers and ETag validation to
 * read-only public storefront pages for anonymous, session-less GET/HEAD traffic
 * (bots, crawlers, and first-time visitors).
 *
 * Strictly skipped when:
 *  - method is not GET/HEAD or response is not HTTP 200 HTML
 *  - route is not in CACHEABLE_ROUTES (excludes /kontak CSRF form, auth, checkout, portal, admin)
 *  - user is authenticated or request already carries a session cookie
 *  - response carries flash data or already sets `no-store` (e.g. root auto-locale redirect)
 */
class PublicPageCache
{
    /** @var list<string> */
    private const CACHEABLE_ROUTES = [
        'home',
        'features',
        'pricing',
        'about',
        'docs',
        'docs.show',
        'terms',
        'privacy',
        'seo.html-sitemap',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $response;
        }

        if ($response->getStatusCode() !== 200) {
            return $response;
        }

        if ($request->user() !== null || $request->query('preview') === '1') {
            return $response;
        }

        $sessionCookie = (string) config('session.cookie', 'laravel_session');
        if ($sessionCookie !== '' && $request->cookies->has($sessionCookie)) {
            return $response;
        }

        $baseRoute = function_exists('locale_manager')
            ? locale_manager()->baseRouteName($request->route()?->getName())
            : (string) ($request->route()?->getName() ?? '');

        if ($baseRoute === '' || ! in_array($baseRoute, self::CACHEABLE_ROUTES, true)) {
            return $response;
        }

        $existingCacheControl = strtolower((string) $response->headers->get('Cache-Control', ''));
        if (str_contains($existingCacheControl, 'no-store')) {
            return $response;
        }

        if ($request->hasSession()) {
            $session = $request->session();
            if ($session->has('status') || $session->has('error') || $session->has('errors') || $session->has('_old_input')) {
                return $response;
            }
        }

        $contentType = strtolower((string) $response->headers->get('Content-Type', ''));
        if ($contentType !== '' && ! str_contains($contentType, 'text/html')) {
            return $response;
        }

        // Preserve any explicit non-session cookie (e.g., mlbs_web_lang); if one is being set, do not mark public.
        foreach ($response->headers->getCookies() as $cookie) {
            $name = $cookie->getName();
            if ($name !== $sessionCookie && $name !== 'XSRF-TOKEN') {
                return $response;
            }
        }

        // Strip anonymous session & XSRF cookies so shared caches (LiteSpeed / Cloudflare) never cache Set-Cookie.
        $response->headers->remove('Set-Cookie');
        $response->headers->remove('Pragma');
        $response->headers->remove('Expires');

        $content = (string) $response->getContent();
        $etag = 'W/"'.sha1($content).'"';

        $response->headers->set('ETag', $etag);
        $response->headers->set('Cache-Control', 'public, max-age=300, s-maxage=600');
        $response->headers->set('X-LiteSpeed-Cache-Control', 'public, max-age=300');

        $ifNoneMatch = trim((string) ($request->headers->get('If-None-Match') ?? ''));
        if ($ifNoneMatch !== '' && ($ifNoneMatch === $etag || str_contains($ifNoneMatch, $etag))) {
            $response->setStatusCode(304);
            $response->setContent('');
        }

        return $response;
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Seo\SeoSettingsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplySeoHeaders
{
    public function __construct(
        private readonly SeoSettingsService $seo,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $this->applySecurityHeaders($request, $response);

        if ($response->headers->has('X-Robots-Tag')) {
            return $response;
        }

        if (! $this->seo->isModuleEnabled('seo_mod_x_robots_private')) {
            return $response;
        }

        $isPrivateRoute = $request->routeIs(
            'login',
            'login.*',
            'register',
            'register.*',
            'password.*',
            'verification.*',
            'checkout.*',
            'orders.*',
            'dashboard',
            'portal.*',
            'admin.*',
            'notifications.*',
            'en.login',
            'en.login.*',
            'en.register',
            'en.register.*',
            'en.password.*',
            'en.verification.*',
            'en.checkout.*',
            'en.orders.*',
            'en.dashboard',
            'en.portal.*',
            'en.admin.*'
        );

        $isDraftPreview = $request->query('preview') === '1';

        if ($isPrivateRoute || $isDraftPreview) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }

    private function applySecurityHeaders(Request $request, Response $response): void
    {
        if (! $response->headers->has('X-Content-Type-Options')) {
            $response->headers->set('X-Content-Type-Options', 'nosniff');
        }

        if (! $response->headers->has('X-Frame-Options')) {
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        }

        if (! $response->headers->has('Referrer-Policy')) {
            $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }

        if (! $response->headers->has('Permissions-Policy')) {
            $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        }

        if (! $response->headers->has('Cross-Origin-Opener-Policy')) {
            $needsPopups = $request->routeIs('checkout.*', 'orders.*', 'en.checkout.*', 'en.orders.*');
            $response->headers->set(
                'Cross-Origin-Opener-Policy',
                $needsPopups ? 'same-origin-allow-popups' : 'same-origin'
            );
        }

        if (! $response->headers->has('Content-Security-Policy')) {
            $response->headers->set(
                'Content-Security-Policy',
                "frame-ancestors 'self'; base-uri 'self'; object-src 'none'"
            );
        }

        if ($request->isSecure() && ! $response->headers->has('Strict-Transport-Security')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
    }
}

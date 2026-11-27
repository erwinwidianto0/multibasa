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
}

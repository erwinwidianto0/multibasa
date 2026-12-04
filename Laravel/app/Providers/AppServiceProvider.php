<?php

declare(strict_types=1);

namespace App\Providers;

use App\Console\Commands\HousekeepingCommand;
use App\Console\Commands\SendSeoReportCommand;
use App\Models\AppNotification;
use App\Models\SiteSetting;
use App\Services\MailConfigService;
use App\Services\NotificationService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        require_once app_path('Support/LocaleHelper.php');
    }

    public function boot(): void
    {
        if (config('app.env') === 'production' || str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Prevent Cloudflare Rocket Loader from deferring ES module Vite scripts
        // (avoids "<link rel=modulepreload> not used within a few seconds" warnings).
        Vite::useScriptTagAttributes([
            'data-cfasync' => 'false',
        ]);

        // Auto-heal stale route cache in production ONLY AFTER RouteServiceProvider has loaded cached routes.
        // Running Route::has() directly inside boot() executes before RouteServiceProvider's booted() callback
        // requires bootstrap/cache/routes-v7.php, which caused route:clear to delete the file mid-boot.
        $this->app->booted(function (): void {
            if (! $this->app->routesAreCached()) {
                return;
            }

            $routes = \Illuminate\Support\Facades\Route::getRoutes();
            if ($routes->count() === 0) {
                return;
            }

            $criticalRoutes = [
                'admin.seo',
                'admin.seo.meta',
                'admin.seo.llms',
                'admin.seo.robots',
                'admin.seo.redirects',
                'admin.seo.analyzer',
                'seo.sitemap-css',
                'admin.users',
                'admin.smtp',
                'admin.cache',
                'admin.mcp',
                'portal.profile',
                'notifications.feed',
                'admin.licenses.free.delete',
                'admin.messages',
                'auth.google.callback',
                'portal.profile.google.connect',
                'admin.users.my-google.connect',
            ];

            foreach ($criticalRoutes as $routeName) {
                if (! \Illuminate\Support\Facades\Route::has($routeName)) {
                    $cachedPath = $this->app->getCachedRoutesPath();
                    if (is_file($cachedPath)) {
                        @unlink($cachedPath);
                    }
                    break;
                }
            }
        });

        $this->commands([
            HousekeepingCommand::class,
            SendSeoReportCommand::class,
        ]);

        // Apply dynamic SMTP mail configuration from database settings
        MailConfigService::apply();

        View::composer('layouts.app', function ($view): void {
            try {
                $view->with('siteSettings', SiteSetting::allCached());
            } catch (\Throwable) {
                $view->with('siteSettings', []);
            }
        });

        View::composer('layouts.admin', function ($view): void {
            $user = Auth::user();
            if ($user === null || ! $user->is_admin) {
                $view->with('notificationFeed', ['audience' => AppNotification::AUDIENCE_ADMIN, 'unread_count' => 0, 'items' => [], 'sidebar_badges' => []]);
                $view->with('navBadges', []);

                return;
            }

            try {
                $feed = app(NotificationService::class)->getFeedFor($user, AppNotification::AUDIENCE_ADMIN);
                $view->with('notificationFeed', $feed);
                $view->with('navBadges', $feed['sidebar_badges'] ?? []);
            } catch (\Throwable) {
                $view->with('notificationFeed', ['audience' => AppNotification::AUDIENCE_ADMIN, 'unread_count' => 0, 'items' => [], 'sidebar_badges' => []]);
                $view->with('navBadges', []);
            }
        });

        View::composer('layouts.portal', function ($view): void {
            $user = Auth::user();
            if ($user === null) {
                $view->with('notificationFeed', ['audience' => AppNotification::AUDIENCE_CUSTOMER, 'unread_count' => 0, 'items' => [], 'sidebar_badges' => []]);
                $view->with('navBadges', []);

                return;
            }

            try {
                $feed = app(NotificationService::class)->getFeedFor($user, AppNotification::AUDIENCE_CUSTOMER);
                $view->with('notificationFeed', $feed);
                $view->with('navBadges', $feed['sidebar_badges'] ?? []);
            } catch (\Throwable) {
                $view->with('notificationFeed', ['audience' => AppNotification::AUDIENCE_CUSTOMER, 'unread_count' => 0, 'items' => [], 'sidebar_badges' => []]);
                $view->with('navBadges', []);
            }
        });

        // Prevent brute-force guessing against license & release endpoints (30 req/min per IP + key prefix).
        RateLimiter::for('license-api', function (Request $request): Limit {
            $keyPrefix = substr(strtoupper(trim((string) $request->input('license_key', ''))), 0, 10);
            $bucket = (string) $request->ip().'|'.$keyPrefix;

            return Limit::perMinute(30)->by($bucket);
        });

        RateLimiter::for('webhook-api', function (Request $request): Limit {
            return Limit::perMinute(120)->by((string) $request->ip());
        });

        RateLimiter::for('login', function (Request $request): Limit {
            $email = strtolower(trim((string) $request->input('email', '')));

            return Limit::perMinute(10)->by((string) $request->ip().'|'.$email);
        });

        RateLimiter::for('register', function (Request $request): Limit {
            return Limit::perMinute(6)->by((string) $request->ip());
        });

        RateLimiter::for('checkout', function (Request $request): Limit {
            return Limit::perMinute(15)->by((string) $request->ip());
        });

        RateLimiter::for('orders', function (Request $request): Limit {
            return Limit::perMinute(60)->by((string) $request->ip());
        });

        RateLimiter::for('proof-upload', function (Request $request): Limit {
            return Limit::perMinute(10)->by((string) $request->ip());
        });

        RateLimiter::for('telemetry-api', function (Request $request): Limit {
            return Limit::perMinute(20)->by((string) $request->ip());
        });

        RateLimiter::for('contact-form', function (Request $request): Limit {
            return Limit::perMinute(5)->by((string) $request->ip());
        });

        RateLimiter::for('mcp-api', function (Request $request): Limit {
            $token = (string) ($request->bearerToken() ?? $request->header('X-MCP-Api-Key', ''));
            $bucket = (string) $request->ip() . '|' . app(\App\Services\Mcp\McpSettingsService::class)->tokenRateLimitBucket($token);

            return Limit::perMinute(60)->by($bucket);
        });
    }
}

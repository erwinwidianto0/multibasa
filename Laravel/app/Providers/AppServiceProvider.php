<?php

declare(strict_types=1);

namespace App\Providers;

use App\Console\Commands\HousekeepingCommand;
use App\Models\SiteSetting;
use App\Services\MailConfigService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (config('app.env') === 'production' || str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Auto-heal stale route cache in production if new critical routes are missing
        if ($this->app->routesAreCached() && (!\Illuminate\Support\Facades\Route::has('admin.seo') || !\Illuminate\Support\Facades\Route::has('admin.users') || !\Illuminate\Support\Facades\Route::has('admin.smtp') || !\Illuminate\Support\Facades\Route::has('admin.cache') || !\Illuminate\Support\Facades\Route::has('portal.profile'))) {
            try {
                \Illuminate\Support\Facades\Artisan::call('route:clear');
            } catch (\Throwable) {
                // Silently ignore if permissions do not allow deleting cache
            }
        }

        // Apply dynamic SMTP mail configuration from database settings
        MailConfigService::apply();

        $this->commands([
            HousekeepingCommand::class,
        ]);

        View::composer('layouts.app', function ($view): void {
            try {
                $view->with('siteSettings', SiteSetting::allCached());
            } catch (\Throwable) {
                $view->with('siteSettings', []);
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
    }
}

<?php

declare(strict_types=1);

use App\Http\Middleware\ApplySeoHeaders;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\HandleSeoRedirects;
use App\Http\Middleware\PublicPageCache;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

// Always load global localization helpers even when routes are cached (routes-v7.php)
// and Composer autoload_files.php on shared hosting has not yet been dumped.
require_once dirname(__DIR__).'/app/Support/LocaleHelper.php';

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([
        __DIR__.'/../app/Console/Commands',
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->append(HandleSeoRedirects::class);
        $middleware->web(prepend: [
            PublicPageCache::class,
        ]);
        $middleware->web(append: [
            \App\Http\Middleware\SetSiteLocale::class,
            ApplySeoHeaders::class,
        ]);
        $middleware->prependToPriorityList(
            \Illuminate\Auth\Middleware\Authenticate::class,
            \App\Http\Middleware\SetSiteLocale::class,
        );
        $middleware->redirectGuestsTo(fn (\Illuminate\Http\Request $request) => function_exists('lroute') ? lroute('login', [], locale_manager()->resolveRequestLocale($request)) : route('login'));
        $middleware->redirectUsersTo(fn (\Illuminate\Http\Request $request) => function_exists('lroute') ? lroute('dashboard', [], locale_manager()->resolveRequestLocale($request)) : route('dashboard'));
        $middleware->alias([
            'admin' => EnsureAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'CSRF token mismatch or session expired.'], 419);
            }

            $loc = function_exists('locale_manager') ? locale_manager()->resolveRequestLocale($request) : 'en';

            return redirect()->to(lroute('login', [], $loc))
                ->withInput($request->except('password', 'password_confirmation', '_token'))
                ->with('status', __('auth.csrf_expired', [], $loc));
        });

        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() === 419) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'CSRF token mismatch or session expired.'], 419);
                }

                $loc = function_exists('locale_manager') ? locale_manager()->resolveRequestLocale($request) : 'en';

                return redirect()->to(lroute('login', [], $loc))
                    ->withInput($request->except('password', 'password_confirmation', '_token'))
                    ->with('status', __('auth.csrf_expired', [], $loc));
            }
        });
    })->create();

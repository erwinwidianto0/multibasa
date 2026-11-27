<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Localization\LocaleManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleSwitchController extends Controller
{
    public function __invoke(Request $request, string $locale, LocaleManager $localeManager): RedirectResponse
    {
        $normalized = strtolower(trim($locale));
        if (! $localeManager->isSupported($normalized)) {
            abort(404);
        }

        $fallbackTarget = $localeManager->route('home', [], $normalized, false);
        $rawRedirect = (string) $request->query('redirect', $fallbackTarget);

        // Strictly prevent open-redirect vulnerabilities: allow relative app paths only
        $safeTarget = $fallbackTarget;
        if (
            $rawRedirect !== ''
            && str_starts_with($rawRedirect, '/')
            && ! str_starts_with($rawRedirect, '//')
            && ! str_starts_with($rawRedirect, '/\\')
            && ! str_starts_with($rawRedirect, '/lang/')
        ) {
            $safeTarget = $rawRedirect;
        }

        $cookie = cookie(
            name: $localeManager->cookieName(),
            value: $normalized,
            minutes: $localeManager->cookieMinutes(),
            path: '/',
            domain: null,
            secure: $request->isSecure(),
            httpOnly: true,
            raw: false,
            sameSite: 'lax',
        );

        return redirect($safeTarget)->withCookie($cookie);
    }
}

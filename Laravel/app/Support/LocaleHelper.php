<?php

declare(strict_types=1);

use App\Services\Localization\LocaleManager;

if (! function_exists('locale_manager')) {
    function locale_manager(): LocaleManager
    {
        return app(LocaleManager::class);
    }
}

if (! function_exists('current_locale')) {
    function current_locale(): string
    {
        return locale_manager()->current();
    }
}

if (! function_exists('is_english')) {
    function is_english(): bool
    {
        return locale_manager()->isEnglish();
    }
}

if (! function_exists('lroute')) {
    /**
     * Generate URL for a named route automatically localized to the current or requested locale.
     */
    function lroute(string $name, mixed $parameters = [], ?string $locale = null, bool $absolute = true): string
    {
        return locale_manager()->route($name, $parameters, $locale, $absolute);
    }
}

if (! function_exists('switch_locale_url')) {
    function switch_locale_url(string $targetLocale): string
    {
        return locale_manager()->switchUrl(request(), $targetLocale);
    }
}

if (! function_exists('asset_v')) {
    /**
     * Generate a public asset URL with an automatic filemtime cache-buster (?v=...)
     * so CDN edge caches (e.g., Cloudflare 1-year static cache) pick up updated logos/favicons immediately.
     */
    function asset_v(string $path): string
    {
        $url = asset($path);
        $fullPath = public_path(ltrim($path, '/'));
        if (is_file($fullPath)) {
            $mtime = @filemtime($fullPath);
            if (is_int($mtime) && $mtime > 0) {
                return $url.(str_contains($url, '?') ? '&' : '?').'v='.$mtime;
            }
        }

        return $url;
    }
}

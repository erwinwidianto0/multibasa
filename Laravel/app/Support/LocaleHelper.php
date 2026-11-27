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
     *
     * @param  array<string, mixed>  $parameters
     */
    function lroute(string $name, array $parameters = [], ?string $locale = null, bool $absolute = true): string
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

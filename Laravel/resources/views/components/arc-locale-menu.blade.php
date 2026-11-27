@props([
    'variant' => 'storefront',
    'idUrl' => null,
    'enUrl' => null,
    'currentLocale' => null,
    'triggerId' => 'arcLocaleMenuBtn',
    'menuId' => 'arcLocaleMenuPanel',
    'compactMobile' => false,
    'class' => '',
])

@php
    $localeMgr = locale_manager();
    $resolvedLocale = $currentLocale ?: current_locale();
    $isEn = $resolvedLocale === 'en';
    $resolvedIdUrl = $idUrl ?: $localeMgr->switchUrl(request(), 'id');
    $resolvedEnUrl = $enUrl ?: $localeMgr->switchUrl(request(), 'en');
    $shortCode = $isEn ? __('nav.language_short_en') : __('nav.language_short_id');
@endphp

<span class="arc-locale-root {{ $class }}" data-arc-locale-menu data-variant="{{ $variant }}">
    <button type="button"
            class="arc-locale-trigger {{ $variant === 'portal' ? 'is-portal' : '' }} {{ $compactMobile ? 'is-compact-mobile' : '' }}"
            id="{{ $triggerId }}"
            data-state="closed"
            aria-haspopup="menu"
            aria-expanded="false"
            aria-controls="{{ $menuId }}"
            aria-label="{{ __('nav.language_switcher') }}"
            title="{{ __('nav.language_switcher') }}">
        <svg class="arc-locale-globe" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"></path>
            <path d="M2 12h20"></path>
        </svg>
        <span class="arc-locale-code">{{ $shortCode }}</span>
        <svg class="arc-locale-chevron" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="6 9 12 15 18 9"></polyline>
        </svg>
    </button>

    <div class="arc-locale-panel"
         id="{{ $menuId }}"
         role="menu"
         aria-labelledby="{{ $triggerId }}"
         tabindex="-1"
         hidden>
        <div class="arc-locale-list" role="none">
            <a href="{{ $resolvedIdUrl }}"
               hreflang="id"
               lang="id"
               class="arc-locale-item {{ ! $isEn ? 'is-active' : '' }}"
               role="menuitemradio"
               aria-checked="{{ ! $isEn ? 'true' : 'false' }}"
               tabindex="-1">
                <span class="arc-locale-badge" aria-hidden="true">{{ __('nav.language_short_id') }}</span>
                <span class="arc-locale-name">{{ __('nav.language_name_id') }}</span>
                @if(! $isEn)
                    <svg class="arc-locale-check" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                @endif
            </a>

            <a href="{{ $resolvedEnUrl }}"
               hreflang="en"
               lang="en"
               class="arc-locale-item {{ $isEn ? 'is-active' : '' }}"
               role="menuitemradio"
               aria-checked="{{ $isEn ? 'true' : 'false' }}"
               tabindex="-1">
                <span class="arc-locale-badge" aria-hidden="true">{{ __('nav.language_short_en') }}</span>
                <span class="arc-locale-name">{{ __('nav.language_name_en') }}</span>
                @if($isEn)
                    <svg class="arc-locale-check" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                @endif
            </a>
        </div>
    </div>
</span>

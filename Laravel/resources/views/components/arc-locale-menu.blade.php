@props([
    'variant' => 'storefront',
    'idUrl' => null,
    'enUrl' => null,
    'currentLocale' => null,
    'triggerId' => 'arcLocaleMenuBtn',
    'menuId' => 'arcLocaleMenuPanel',
    'compactMobile' => false,
    'cloneFrom' => null,
    'class' => '',
])

@php
    $localeMgr = locale_manager();
    $resolvedLocale = $currentLocale ?: current_locale();
    $currentMeta = $localeMgr->meta($resolvedLocale);
    $shortCode = (string) ($currentMeta['short_label'] ?? strtoupper($resolvedLocale));
    $currentFlag = (string) ($currentMeta['flag'] ?? $resolvedLocale);
    $onlyCodes = $variant === 'admin' ? $localeMgr->adminLocales() : $localeMgr->supportedLocales();
    $localeEntries = $localeMgr->allMeta($onlyCodes);
    $isMultiCol = count($localeEntries) > 4;
@endphp

<span class="arc-locale-root {{ $class }}" data-arc-locale-menu data-variant="{{ $variant }}">
    <button type="button"
            class="arc-locale-trigger {{ $variant === 'portal' || $variant === 'admin' ? 'is-portal' : '' }} {{ $variant === 'footer' ? 'is-footer' : '' }} {{ $compactMobile ? 'is-compact-mobile' : '' }}"
            id="{{ $triggerId }}"
            data-state="closed"
            aria-haspopup="menu"
            aria-expanded="false"
            aria-controls="{{ $menuId }}"
            aria-label="{{ __('nav.language_switcher') }}"
            title="{{ __('nav.language_switcher') }}">
        <img class="arc-locale-trigger-flag"
             src="{{ asset('images/flags/' . $currentFlag . '.svg') }}"
             alt=""
             width="18"
             height="12"
             decoding="async"
             aria-hidden="true">
        <span class="arc-locale-code">{{ $shortCode }}</span>
        <svg class="arc-locale-chevron" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="6 9 12 15 18 9"></polyline>
        </svg>
    </button>

    <div class="arc-locale-panel {{ $isMultiCol ? 'is-multi-col' : '' }}"
         id="{{ $menuId }}"
         dir="ltr"
         @if($cloneFrom) data-clone-from="{{ $cloneFrom }}" @endif
         data-lenis-prevent
         data-lenis-prevent-wheel
         data-lenis-prevent-touch
         role="menu"
         aria-labelledby="{{ $triggerId }}"
         aria-hidden="true"
         tabindex="-1"
         hidden>
        @if(!$cloneFrom)
            <div class="arc-locale-list {{ $isMultiCol ? 'is-multi-col' : '' }}" role="none">
                @foreach($localeEntries as $code => $meta)
                    @php
                        $isActive = $resolvedLocale === $code;
                        if ($code === 'id' && $idUrl) {
                            $switchHref = $idUrl;
                        } elseif ($code === 'en' && $enUrl) {
                            $switchHref = $enUrl;
                        } else {
                            $switchHref = $localeMgr->switchUrl(request(), $code);
                        }
                        $itemHreflang = (string) ($meta['hreflang'] ?? $code);
                        $itemFlag = (string) ($meta['flag'] ?? $code);
                        $itemName = (string) ($meta['native_name'] ?? $meta['name'] ?? strtoupper($code));
                    @endphp
                    <a href="{{ $switchHref }}"
                       hreflang="{{ $itemHreflang }}"
                       lang="{{ $code }}"
                       data-mlbs-locale-link="{{ $code }}"
                       class="arc-locale-item {{ $isActive ? 'is-active' : '' }}"
                       role="menuitemradio"
                       aria-checked="{{ $isActive ? 'true' : 'false' }}"
                       tabindex="-1">
                        <span class="arc-locale-badge" aria-hidden="true">
                            <img class="arc-locale-flag"
                                 src="{{ asset('images/flags/' . $itemFlag . '.svg') }}"
                                 alt=""
                                 width="24"
                                 height="16"
                                 loading="lazy"
                                 decoding="async">
                        </span>
                        <span class="arc-locale-name">{{ $itemName }}</span>
                        @if($isActive)
                            <svg class="arc-locale-check" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                        @endif
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</span>

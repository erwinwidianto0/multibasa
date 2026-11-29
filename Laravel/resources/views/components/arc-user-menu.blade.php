@props([
    'context' => 'storefront',
    'triggerId' => 'siteHeaderUserBtn',
    'menuId' => 'siteHeaderUserMenu',
    'showName' => false,
    'showTheme' => true,
])

@php
    $authUser = auth()->user();
@endphp

@if($authUser)
    @php
        $nameParts = preg_split('/\s+/', trim((string) ($authUser->name ?? '')));
        $userInitials = strtoupper(
            mb_substr((string) ($nameParts[0] ?? 'U'), 0, 1)
            . (count($nameParts) > 1 ? mb_substr((string) end($nameParts), 0, 1) : '')
        ) ?: 'U';
        $planBadge = $authUser->is_admin ? 'Admin' : __('components.customer_badge');

        $menuItems = match ($context) {
            'portal' => array_values(array_filter([
                $authUser->is_admin ? [
                    'label' => __('components.admin_panel'),
                    'href' => lroute('admin.index'),
                    'icon' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="14" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect></svg>',
                ] : null,
                [
                    'label' => __('components.my_pro_licenses'),
                    'href' => lroute('portal.licenses'),
                    'icon' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"></path></svg>',
                ],
                [
                    'label' => __('components.profile_security'),
                    'href' => lroute('portal.security'),
                    'icon' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>',
                ],
                [
                    'label' => 'Storefront',
                    'href' => lroute('home'),
                    'icon' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>',
                ],
            ])),
            'admin' => [
                [
                    'label' => __('components.customer_portal'),
                    'href' => lroute('dashboard'),
                    'icon' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>',
                ],
                [
                    'label' => __('components.admin_users'),
                    'href' => lroute('admin.users'),
                    'icon' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M22 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>',
                ],
                [
                    'label' => __('components.admin_seo'),
                    'href' => lroute('admin.seo'),
                    'icon' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>',
                ],
                [
                    'label' => 'Storefront',
                    'href' => lroute('home'),
                    'icon' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>',
                ],
            ],
            default => array_values(array_filter([
                $authUser->is_admin ? [
                    'label' => __('components.admin_panel'),
                    'href' => lroute('admin.index'),
                    'icon' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="14" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect></svg>',
                ] : null,
                [
                    'label' => __('components.customer_portal'),
                    'href' => lroute('dashboard'),
                    'icon' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>',
                ],
                [
                    'label' => __('components.my_licenses'),
                    'href' => lroute('portal.licenses'),
                    'icon' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"></path></svg>',
                ],
                [
                    'label' => __('components.account_security'),
                    'href' => lroute('portal.security'),
                    'icon' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>',
                ],
            ])),
        };
    @endphp

    <span class="arc-um-root" data-arc-user-menu data-context="{{ $context }}">
        <button type="button"
                class="arc-um-trigger"
                id="{{ $triggerId }}"
                data-state="closed"
                @if($showName) data-name="true" @endif
                aria-haspopup="menu"
                aria-expanded="false"
                aria-controls="{{ $menuId }}"
                aria-label="{{ __('components.account_menu_aria', ['name' => $authUser->name]) }}">
            <span class="arc-um-face" data-size="sm">
                <span class="arc-um-portrait arc-um-initials">{{ $userInitials }}</span>
                <span class="arc-um-dot" data-status="available" aria-hidden="true"></span>
            </span>
            @if($showName)
                <span class="arc-um-trigger-name">{{ $authUser->name }}</span>
                <svg class="arc-um-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
            @endif
        </button>

        <div class="arc-um-scrim" hidden aria-hidden="true"></div>

        <div class="arc-um-panel"
             id="{{ $menuId }}"
             role="menu"
             aria-labelledby="{{ $triggerId }}"
             tabindex="-1"
             hidden>
            <span class="arc-um-handle" aria-hidden="true"></span>

            <div class="arc-um-header">
                <span class="arc-um-face" data-size="md">
                    <span class="arc-um-portrait arc-um-initials">{{ $userInitials }}</span>
                    <span class="arc-um-dot" data-status="available" aria-hidden="true"></span>
                </span>
                <div class="arc-um-identity">
                    <div class="arc-um-name-row">
                        <span class="arc-um-name">{{ $authUser->name }}</span>
                        <span class="arc-um-plan">{{ $planBadge }}</span>
                    </div>
                    <span class="arc-um-email" title="{{ $authUser->email }}">{{ $authUser->email }}</span>
                </div>
            </div>

            <div class="arc-um-list">
                <span class="arc-um-highlight" aria-hidden="true"></span>

                <div class="arc-um-separator" role="separator"></div>

                @foreach($menuItems as $item)
                    <a href="{{ $item['href'] }}"
                       class="arc-um-item"
                       role="menuitem"
                       tabindex="-1"
                       data-stop="item">
                        <span class="arc-um-icon" aria-hidden="true">{!! $item['icon'] !!}</span>
                        <span class="arc-um-item-label">{{ $item['label'] }}</span>
                    </a>
                @endforeach

                @if($showTheme)
                    <div class="arc-um-separator" role="separator"></div>

                    <div class="arc-um-row">
                        <span class="arc-um-icon" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8a2.83 2.83 0 0 0 4 4 4 4 0 1 1-4-4"></path><path d="M12 2v2"></path><path d="M12 20v2"></path><path d="m4.9 4.9 1.4 1.4"></path><path d="m17.7 17.7 1.4 1.4"></path><path d="M2 12h2"></path><path d="M20 12h2"></path><path d="m6.3 17.7-1.4 1.4"></path><path d="m19.1 4.9-1.4 1.4"></path></svg>
                        </span>
                        <span class="arc-um-row-label">{{ __('components.theme') }}</span>
                        <div class="arc-um-segments" role="radiogroup" aria-label="{{ __('components.theme') }}">
                            <span class="arc-um-thumb" aria-hidden="true" style="--index: 1"></span>
                            <button type="button" class="arc-um-segment" role="menuitemradio" tabindex="-1" data-theme-value="light" aria-checked="false" aria-label="{{ __('components.theme_light') }}" title="{{ __('components.theme_light') }}">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2"></path><path d="M12 20v2"></path><path d="m4.93 4.93 1.41 1.41"></path><path d="m17.66 17.66 1.41 1.41"></path><path d="M2 12h2"></path><path d="M20 12h2"></path><path d="m6.34 17.66-1.41 1.41"></path><path d="m19.07 4.93-1.41 1.41"></path></svg>
                            </button>
                            <button type="button" class="arc-um-segment" role="menuitemradio" tabindex="-1" data-theme-value="dark" aria-checked="false" aria-label="{{ __('components.theme_dark') }}" title="{{ __('components.theme_dark') }}">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"></path></svg>
                            </button>
                            <button type="button" class="arc-um-segment" role="menuitemradio" tabindex="-1" data-theme-value="system" aria-checked="false" aria-label="{{ __('components.theme_system') }}" title="{{ __('components.theme_system') }}">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="14" x="2" y="3" rx="2"></rect><line x1="8" x2="16" y1="21" y2="21"></line><line x1="12" x2="12" y1="17" y2="21"></line></svg>
                            </button>
                        </div>
                    </div>
                @endif

                <div class="arc-um-separator" role="separator"></div>

                <form method="POST" action="{{ lroute('logout') }}">
                    @csrf
                    <button type="submit"
                            class="arc-um-item"
                            role="menuitem"
                            tabindex="-1"
                            data-stop="item"
                            data-signout="true">
                        <span class="arc-um-icon" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                        </span>
                        <span class="arc-um-item-label">{{ __('components.sign_out') }}</span>
                    </button>
                </form>
            </div>
        </div>
    </span>
@endif

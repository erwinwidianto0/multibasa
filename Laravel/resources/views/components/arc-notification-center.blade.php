@props([
    'audience' => 'admin',
    'triggerId' => 'adminNotificationBtn',
    'panelId' => 'adminNotificationPanel',
    'feed' => [],
])

@php
    $authUser = auth()->user();
    $initialUnread = (int) ($feed['unread_count'] ?? 0);
    $initialItems = is_array($feed['items'] ?? null) ? $feed['items'] : [];
    $initialPayload = [
        'audience' => (string) ($feed['audience'] ?? $audience),
        'unread_count' => $initialUnread,
        'items' => $initialItems,
        'sidebar_badges' => is_array($feed['sidebar_badges'] ?? null) ? $feed['sidebar_badges'] : [],
    ];
    $badgeDisplay = $initialUnread > 99 ? '99+' : (string) $initialUnread;
@endphp

@if($authUser)
    <span class="arc-nc-root"
          data-arc-notification-center
          data-audience="{{ $audience }}"
          data-feed-url="{{ route('notifications.feed', ['audience' => $audience, 'locale' => current_locale()]) }}"
          data-read-all-url="{{ route('notifications.read-all', ['locale' => current_locale()]) }}"
          data-clear-read-url="{{ route('notifications.clear-read', ['locale' => current_locale()]) }}"
          data-base-url="{{ url('/notifications') }}">
        <script type="application/json" data-arc-nc-initial>@json($initialPayload)</script>

        <button type="button"
                class="arc-nc-trigger"
                id="{{ $triggerId }}"
                data-state="closed"
                aria-haspopup="dialog"
                aria-expanded="false"
                aria-controls="{{ $panelId }}"
                aria-label="{{ __('components.notifications') }}{{ $initialUnread > 0 ? ', ' . $initialUnread . ' ' . __('components.unread_suffix') : '' }}"
                title="{{ __('components.notifications') }}">
            <span class="arc-nc-bell" aria-hidden="true">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                </svg>
            </span>
            <span class="arc-nc-badge"
                  data-arc-nc-badge
                  aria-hidden="true"
                  @if($initialUnread <= 0) hidden @endif>{{ $badgeDisplay }}</span>
        </button>

        <div class="arc-nc-scrim" hidden aria-hidden="true"></div>

        <div class="arc-nc-panel"
             id="{{ $panelId }}"
             role="dialog"
             aria-modal="false"
             aria-labelledby="{{ $panelId }}-title"
             tabindex="-1"
             hidden>
            <span class="arc-nc-handle" aria-hidden="true"></span>

            <div class="arc-nc-header">
                <div class="min-w-0">
                    <div class="arc-nc-heading">
                        <h2 id="{{ $panelId }}-title">{{ __('components.notifications') }}</h2>
                        <span class="arc-nc-count" data-arc-nc-count>{{ $badgeDisplay }}</span>
                    </div>
                    <p class="arc-nc-subtitle" data-arc-nc-subtitle aria-live="polite">
                        @if($initialUnread > 0)
                            {{ $initialUnread }} {{ __('components.unread_notifications') }}
                        @else
                            {{ __('components.all_read') }}
                        @endif
                    </p>
                </div>
                <button type="button" class="arc-nc-close" data-arc-nc-close aria-label="{{ __('components.close_notifications') }}">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <div class="arc-nc-toolbar">
                <div class="arc-nc-view-switch" role="group" aria-label="{{ __('components.filter_notifications') }}">
                    <button type="button" data-arc-nc-view="all" aria-pressed="true" class="is-active">
                        <span class="arc-nc-view-highlight" aria-hidden="true"></span>
                        <span>{{ __('components.all') }}</span>
                    </button>
                    <button type="button" data-arc-nc-view="unread" aria-pressed="false">
                        <span>{{ __('components.unread') }}</span>
                    </button>
                </div>
                <button type="button"
                        class="arc-nc-mark-all"
                        data-arc-nc-mark-all
                        aria-label="{{ __('components.mark_all_read') }}"
                        @if($initialUnread <= 0) disabled @endif>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6 7 17l-5-5"></path>
                        <path d="m22 10-7.5 7.5L13 16"></path>
                    </svg>
                    <span>{{ __('components.mark_all_read') }}</span>
                </button>
            </div>

            <div class="arc-nc-list" data-arc-nc-list></div>

            <div class="arc-nc-footer">
                <span data-arc-nc-footer-summary>
                    {{ count($initialItems) }} {{ __('components.recent_activities') }}
                </span>
                <button type="button" class="arc-nc-clear-read" data-arc-nc-clear-read hidden>
                    {{ __('components.clear_read') }}
                </button>
            </div>
        </div>
    </span>
@endif

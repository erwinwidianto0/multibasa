@extends('layouts.app')

@section('title', __('about.page_title'))
@section('meta_description', __('about.hero_subtitle'))

@section('content')
@php
    $stats = [
        [
            'value' => 100,
            'prefix' => '',
            'prefix_spaced' => false,
            'suffix' => '%',
            'suffix_spaced' => false,
            'label' => __('about.stat1_label'),
            'detail' => __('about.stat1_detail'),
            'context' => __('about.stat1_context'),
        ],
        [
            'value' => 6,
            'prefix' => '',
            'prefix_spaced' => false,
            'suffix' => '',
            'suffix_spaced' => false,
            'label' => __('about.stat2_label'),
            'detail' => __('about.stat2_detail'),
            'context' => __('about.stat2_context'),
        ],
        [
            'value' => 256,
            'prefix' => '',
            'prefix_spaced' => false,
            'suffix' => '-bit',
            'suffix_spaced' => false,
            'label' => __('about.stat3_label'),
            'detail' => __('about.stat3_detail'),
            'context' => __('about.stat3_context'),
        ],
        [
            'value' => 0,
            'prefix' => trim((string) __('about.stat4_prefix')),
            'prefix_spaced' => trim((string) __('about.stat4_prefix')) === 'Rp',
            'suffix' => trim((string) __('about.stat4_suffix')),
            'suffix_spaced' => true,
            'label' => __('about.stat4_label'),
            'detail' => __('about.stat4_detail'),
            'context' => __('about.stat4_context'),
        ],
    ];

    $capabilities = [
        [
            'title' => __('about.use1_title'),
            'desc' => __('about.use1_desc'),
            'icon' => '<path d="M4 5h16M4 12h10M4 19h16M17 10l4 2-4 2" />',
        ],
        [
            'title' => __('about.use2_title'),
            'desc' => __('about.use2_desc'),
            'icon' => '<rect x="3" y="4" width="18" height="16" rx="2" /><path d="M3 10h18M9 10v10" />',
        ],
        [
            'title' => __('about.use3_title'),
            'desc' => __('about.use3_desc'),
            'icon' => '<circle cx="12" cy="12" r="9" /><path d="M3.6 9h16.8M3.6 15h16.8M12 3a14.5 14.5 0 0 1 0 18M12 3a14.5 14.5 0 0 0 0 18" />',
        ],
        [
            'title' => __('about.use4_title'),
            'desc' => __('about.use4_desc'),
            'icon' => '<path d="M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01" />',
        ],
    ];

    $advantages = [
        [
            'meta' => __('about.edge1_meta'),
            'title' => __('about.edge1_title'),
            'desc' => __('about.edge1_desc'),
            'icon' => '<path d="M12 3l7 4v5c0 4.5-3 8.4-7 9-4-.6-7-4.5-7-9V7l7-4z" /><path d="M9.5 12.2l1.8 1.8 3.5-3.6" />',
        ],
        [
            'meta' => __('about.edge2_meta'),
            'title' => __('about.edge2_title'),
            'desc' => __('about.edge2_desc'),
            'icon' => '<path d="M2.586 17.414A2 2 0 0 0 2 18.828V21a1 1 0 0 0 1 1h3a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h1a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h.172a2 2 0 0 0 1.414-.586l.814-.814a6.5 6.5 0 1 0-4-4z" /><circle cx="16.5" cy="7.5" r=".5" fill="currentColor" />',
        ],
        [
            'meta' => __('about.edge3_meta'),
            'title' => __('about.edge3_title'),
            'desc' => __('about.edge3_desc'),
            'icon' => '<ellipse cx="12" cy="5.5" rx="7.5" ry="2.5" /><path d="M4.5 5.5v6.5c0 1.4 3.4 2.5 7.5 2.5s7.5-1.1 7.5-2.5V5.5M4.5 12v6.5c0 1.4 3.4 2.5 7.5 2.5s7.5-1.1 7.5-2.5V12" />',
        ],
        [
            'meta' => __('about.edge4_meta'),
            'title' => __('about.edge4_title'),
            'desc' => __('about.edge4_desc'),
            'icon' => '<path d="M13 2L4 14h7l-1 8 9-12h-7l1-8z" />',
        ],
    ];

    $profiles = [
        [
            'id' => 'store',
            'label' => __('about.fit_tab1'),
            'heading' => __('about.fit_tab1_heading'),
            'desc' => __('about.fit_tab1_desc'),
            'edition' => __('about.fit_tab1_edition'),
            'points' => [
                __('about.fit_tab1_point1'),
                __('about.fit_tab1_point2'),
                __('about.fit_tab1_point3'),
            ],
        ],
        [
            'id' => 'publisher',
            'label' => __('about.fit_tab2'),
            'heading' => __('about.fit_tab2_heading'),
            'desc' => __('about.fit_tab2_desc'),
            'edition' => __('about.fit_tab2_edition'),
            'points' => [
                __('about.fit_tab2_point1'),
                __('about.fit_tab2_point2'),
                __('about.fit_tab2_point3'),
            ],
        ],
        [
            'id' => 'agency',
            'label' => __('about.fit_tab3'),
            'heading' => __('about.fit_tab3_heading'),
            'desc' => __('about.fit_tab3_desc'),
            'edition' => __('about.fit_tab3_edition'),
            'points' => [
                __('about.fit_tab3_point1'),
                __('about.fit_tab3_point2'),
                __('about.fit_tab3_point3'),
            ],
        ],
    ];
@endphp

{{-- Band 1: Subpage Hero + @uiarc/stats-band (divided hairline grid) --}}
<section class="arc-page-hero bg-[var(--background)]" aria-labelledby="about-hero-title">
    <div class="arc-hero-mesh" aria-hidden="true"></div>

    <div class="arc-hero-copy">
        <h1 id="about-hero-title" class="arc-hero-title">
            {{ __('about.hero_title') }}
        </h1>
        <p class="arc-hero-description">
            {{ __('about.hero_subtitle') }}
        </p>
    </div>

    <div class="arc-stats-band" role="region" aria-label="{{ __('about.stats_aria') }}" data-arc-stats-band>
        <dl class="arc-stats-grid">
            @foreach($stats as $stat)
                <div class="arc-stat-item" tabindex="0">
                    <dd class="arc-stat-value-dd">
                        <span class="sr-only">{{ $stat['prefix'] }}{{ $stat['prefix_spaced'] ? ' ' : '' }}{{ $stat['value'] }}{{ $stat['suffix_spaced'] ? ' ' : '' }}{{ $stat['suffix'] }}</span>
                        <span class="arc-stat-reserve" aria-hidden="true">
                            @if($stat['prefix'] !== '')<span class="arc-stat-prefix" @if($stat['prefix_spaced']) data-spaced="true" @endif>{{ $stat['prefix'] }}</span>@endif<span>{{ $stat['value'] }}</span>@if($stat['suffix'] !== '')<span class="arc-stat-unit" @if($stat['suffix_spaced']) data-spaced="true" @endif>{{ $stat['suffix'] }}</span>@endif
                        </span>
                        <span class="arc-stat-live" aria-hidden="true">
                            @if($stat['prefix'] !== '')<span class="arc-stat-prefix" @if($stat['prefix_spaced']) data-spaced="true" @endif>{{ $stat['prefix'] }}</span>@endif<span data-stat-count="{{ $stat['value'] }}">{{ $stat['value'] }}</span>@if($stat['suffix'] !== '')<span class="arc-stat-unit" @if($stat['suffix_spaced']) data-spaced="true" @endif>{{ $stat['suffix'] }}</span>@endif
                        </span>
                    </dd>
                    <dt class="arc-stat-label">{{ $stat['label'] }}</dt>
                    <dd class="arc-stat-notes">
                        <span class="arc-stat-detail">{{ $stat['detail'] }}</span>
                        <span class="arc-stat-context">{{ $stat['context'] }}</span>
                    </dd>
                </div>
            @endforeach
        </dl>
    </div>
</section>

{{-- Band 2: Editorial Split ("What MultiBasa does" inside one bordered hairline surface) --}}
<section class="bg-[var(--surface)] border-t border-[var(--border)] py-16 lg:py-24" aria-labelledby="about-use-title">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-start">
            <div class="lg:col-span-5 lg:sticky lg:top-28">
                <h2 id="about-use-title" class="arc-section-title">
                    {{ __('about.use_title') }}
                </h2>
                <p class="arc-section-lead mt-4">
                    {{ __('about.use_subtitle') }}
                </p>
                <div class="mt-6">
                    <a href="{{ lroute('features') }}" class="arc-section-link">
                        <span>{{ __('about.use_link_features') }}</span>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                            <polyline points="12 5 19 12 12 19"></polyline>
                        </svg>
                    </a>
                </div>
            </div>

            <div class="lg:col-span-7 min-w-0">
                <ul class="arc-about-list" role="list" aria-label="{{ __('about.use_list_aria') }}">
                    @foreach($capabilities as $item)
                        <li class="arc-about-row">
                            <svg class="arc-about-row-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                {!! $item['icon'] !!}
                            </svg>
                            <div class="min-w-0">
                                <h3 class="text-base font-medium text-[var(--foreground)] leading-snug">
                                    {{ $item['title'] }}
                                </h3>
                                <p class="mt-1.5 text-sm text-[var(--text-secondary)] leading-relaxed font-normal">
                                    {{ $item['desc'] }}
                                </p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</section>

{{-- Band 3: Architectural Advantages (2x2 Joined Hairline Grid) --}}
<section class="bg-[var(--background)] border-t border-[var(--border)] py-16 lg:py-24" aria-labelledby="about-edge-title">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="max-w-2xl mb-10 lg:mb-12">
            <h2 id="about-edge-title" class="arc-section-title">
                {{ __('about.edge_title') }}
            </h2>
            <p class="arc-section-lead mt-4">
                {{ __('about.edge_subtitle') }}
            </p>
        </div>

        <div class="arc-advantage-grid">
            @foreach($advantages as $edge)
                <article class="arc-advantage-cell">
                    <div class="arc-advantage-head">
                        <svg class="arc-advantage-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            {!! $edge['icon'] !!}
                        </svg>
                        <h3 class="text-base sm:text-[17px] font-medium text-[var(--foreground)] leading-snug min-w-0">
                            {{ $edge['title'] }}
                        </h3>
                    </div>
                    <p class="text-sm text-[var(--text-secondary)] leading-relaxed font-normal">
                        {{ $edge['desc'] }}
                    </p>
                    <p class="arc-advantage-meta">
                        {{ $edge['meta'] }}
                    </p>
                </article>
            @endforeach
        </div>
    </div>
</section>

{{-- Band 4: Use-Case Profiles (@uiarc/tabs) --}}
<section class="bg-[var(--surface)] border-t border-[var(--border)] py-16 lg:py-24" aria-labelledby="about-fit-title">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="arc-section-head mb-10">
            <h2 id="about-fit-title" class="arc-section-title">
                {{ __('about.fit_title') }}
            </h2>
            <p class="arc-section-lead mt-3">
                {{ __('about.fit_subtitle') }}
            </p>
        </div>

        <div class="max-w-5xl mx-auto arc-tabs-shell" data-arc-tabs data-js-ready="false">
            <div class="arc-tabs-bar-wrap">
                <div class="arc-tabs-list" role="tablist" aria-label="{{ __('about.fit_tablist_aria') }}">
                    <span class="arc-tabs-indicator" data-tabs-indicator aria-hidden="true"></span>
                    @foreach($profiles as $idx => $profile)
                        <button
                            type="button"
                            class="arc-tabs-trigger"
                            role="tab"
                            id="about-tab-{{ $profile['id'] }}"
                            aria-controls="about-panel-{{ $profile['id'] }}"
                            aria-selected="{{ $idx === 0 ? 'true' : 'false' }}"
                            tabindex="{{ $idx === 0 ? '0' : '-1' }}"
                            data-tab-target="{{ $profile['id'] }}"
                        >
                            {{ $profile['label'] }}
                        </button>
                    @endforeach
                </div>
            </div>

            @foreach($profiles as $idx => $profile)
                <div
                    class="arc-tabs-panel"
                    role="tabpanel"
                    id="about-panel-{{ $profile['id'] }}"
                    aria-labelledby="about-tab-{{ $profile['id'] }}"
                    tabindex="0"
                    data-tab-panel="{{ $profile['id'] }}"
                    @if($idx !== 0) hidden @endif
                >
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-10 items-start">
                        <div class="lg:col-span-6 space-y-3 min-w-0">
                            <h3 class="text-lg sm:text-xl font-medium text-[var(--foreground)] leading-snug">
                                {{ $profile['heading'] }}
                            </h3>
                            <p class="text-sm sm:text-[15px] text-[var(--text-secondary)] leading-relaxed font-normal">
                                {{ $profile['desc'] }}
                            </p>
                            <p class="pt-1 text-xs font-medium text-[var(--accent-strong)] leading-relaxed">
                                {{ $profile['edition'] }}
                            </p>
                        </div>

                        <div class="lg:col-span-6 min-w-0">
                            <ul class="arc-tabs-points" role="list">
                                @foreach($profile['points'] as $pt)
                                    <li class="arc-tabs-point">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <polyline points="20 6 9 17 4 12"></polyline>
                                        </svg>
                                        <span class="min-w-0">{{ $pt }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Band 5: Official Arc Centered Closing Call to Action (@uiarc/cta-section) --}}
<section class="arc-cta bg-[var(--background)] border-t border-[var(--border)] py-16 lg:py-20" data-variant="centered" aria-labelledby="about-cta-title">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="arc-cta-centered">
            <h2 id="about-cta-title" class="arc-cta-title">
                {{ __('about.cta_title') }}
            </h2>
            <p class="arc-cta-description">
                {{ __('about.cta_subtitle') }}
            </p>
            <div class="arc-cta-actions">
                <a href="{{ route('download.free') }}" class="arc-cta-link" data-variant="primary">
                    <span>{{ __('about.cta_download_btn') }}{{ isset($latestRelease) && $latestRelease ? ' · v' . $latestRelease->version : '' }}</span>
                    <svg class="arc-cta-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </a>
                <a href="{{ lroute('pricing') }}" class="arc-cta-link" data-variant="secondary">
                    <span>{{ __('about.cta_pricing_btn') }}</span>
                </a>
            </div>
            <p class="arc-cta-note">
                <span>{{ __('about.cta_note') }}</span>
            </p>
        </div>
    </div>
</section>

<script>
(function () {
    const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // 1. Stats Band subtle count-up (runs once when entering view; disabled for reduced motion)
    const statsBand = document.querySelector('[data-arc-stats-band]');
    if (statsBand && !reducedMotion && 'IntersectionObserver' in window) {
        const counters = Array.from(statsBand.querySelectorAll('[data-stat-count]')).filter((el) => {
            const target = Number(el.getAttribute('data-stat-count'));
            return Number.isFinite(target) && target > 0;
        });

        if (counters.length > 0) {
            const runCounters = () => {
                const start = performance.now();
                const duration = 900;
                const tick = (now) => {
                    const t = Math.min(1, (now - start) / duration);
                    const eased = 1 - Math.pow(1 - t, 3);
                    for (const el of counters) {
                        const target = Number(el.getAttribute('data-stat-count'));
                        el.textContent = String(Math.round(target * eased));
                    }
                    if (t < 1) requestAnimationFrame(tick);
                };
                requestAnimationFrame(tick);
            };

            const observer = new IntersectionObserver((entries) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    observer.disconnect();
                    runCounters();
                }
            }, { threshold: 0.35 });

            observer.observe(statsBand);
        }
    }

    // 2. @uiarc/tabs keyboard & pointer interaction + sliding selection pill
    const tabsRoot = document.querySelector('[data-arc-tabs]');
    if (!tabsRoot) return;

    const list = tabsRoot.querySelector('[role="tablist"]');
    const indicator = tabsRoot.querySelector('[data-tabs-indicator]');
    const triggers = Array.from(tabsRoot.querySelectorAll('[role="tab"]'));
    const panels = Array.from(tabsRoot.querySelectorAll('[role="tabpanel"]'));

    if (!list || triggers.length === 0 || panels.length === 0) return;

    const syncIndicator = (activeBtn) => {
        if (!indicator || !activeBtn) return;
        indicator.style.width = `${activeBtn.offsetWidth}px`;
        indicator.style.transform = `translateX(${activeBtn.offsetLeft}px)`;
    };

    const activateTab = (nextBtn, moveFocus) => {
        const targetId = nextBtn.getAttribute('data-tab-target');
        for (const btn of triggers) {
            const selected = btn === nextBtn;
            btn.setAttribute('aria-selected', selected ? 'true' : 'false');
            btn.setAttribute('tabindex', selected ? '0' : '-1');
        }
        for (const panel of panels) {
            const matches = panel.getAttribute('data-tab-panel') === targetId;
            if (matches) {
                panel.removeAttribute('hidden');
            } else {
                panel.setAttribute('hidden', '');
            }
        }
        syncIndicator(nextBtn);
        if (typeof nextBtn.scrollIntoView === 'function') {
            nextBtn.scrollIntoView({
                behavior: reducedMotion ? 'auto' : 'smooth',
                inline: 'nearest',
                block: 'nearest',
            });
        }
        if (moveFocus) {
            nextBtn.focus();
        }
    };

    tabsRoot.setAttribute('data-js-ready', 'true');
    const initialActive = triggers.find((t) => t.getAttribute('aria-selected') === 'true') || triggers[0];
    syncIndicator(initialActive);

    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(() => {
            const current = triggers.find((t) => t.getAttribute('aria-selected') === 'true') || triggers[0];
            syncIndicator(current);
        });
    }

    window.addEventListener('resize', () => {
        const current = triggers.find((t) => t.getAttribute('aria-selected') === 'true') || triggers[0];
        syncIndicator(current);
    }, { passive: true });

    list.addEventListener('click', (event) => {
        const btn = event.target.closest('[role="tab"]');
        if (btn && list.contains(btn)) {
            activateTab(btn, false);
        }
    });

    list.addEventListener('keydown', (event) => {
        const currentIdx = triggers.indexOf(document.activeElement);
        if (currentIdx === -1) return;

        let nextIdx = -1;
        if (event.key === 'ArrowRight') {
            nextIdx = (currentIdx + 1) % triggers.length;
        } else if (event.key === 'ArrowLeft') {
            nextIdx = (currentIdx - 1 + triggers.length) % triggers.length;
        } else if (event.key === 'Home') {
            nextIdx = 0;
        } else if (event.key === 'End') {
            nextIdx = triggers.length - 1;
        }

        if (nextIdx !== -1) {
            event.preventDefault();
            activateTab(triggers[nextIdx], true);
        }
    });
})();
</script>
@endsection

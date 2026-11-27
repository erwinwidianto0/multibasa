const getMlbsI18n = () => (typeof window !== 'undefined' && window.__mlbsI18n) ? window.__mlbsI18n : {};
const applyArcTheme = (theme, persist = true) => {
    if (typeof window !== 'undefined' && typeof window.applyArcTheme === 'function') {
        window.applyArcTheme(theme, persist);
    }
};

function initArcUserMenus() {
    const roots = document.querySelectorAll('[data-arc-user-menu]');
    if (!roots.length) return;

    const themeOrder = ['light', 'dark', 'system'];
    const compactMedia = window.matchMedia('(max-width: 639px)');
    let closeCurrentMenu = null;

    const getStoredTheme = () => {
        try {
            const stored = localStorage.getItem('theme');
            if (stored === 'light' || stored === 'dark' || stored === 'system') {
                return stored;
            }
        } catch (e) {}
        return 'system';
    };

    const syncAllThemeSegments = () => {
        const current = getStoredTheme();
        const idx = Math.max(0, themeOrder.indexOf(current));
        document.querySelectorAll('.arc-um-segments').forEach((segGroup) => {
            const thumb = segGroup.querySelector('.arc-um-thumb');
            if (thumb) {
                thumb.style.setProperty('--index', String(idx));
            }
            segGroup.querySelectorAll('.arc-um-segment').forEach((btn) => {
                btn.setAttribute('aria-checked', btn.dataset.themeValue === current ? 'true' : 'false');
            });
        });
    };

    syncAllThemeSegments();
    window.addEventListener('arc-theme-changed', syncAllThemeSegments);
    window.addEventListener('arc-close-user-menus', () => {
        if (closeCurrentMenu) closeCurrentMenu(false);
    });

    roots.forEach((root) => {
        if (root.dataset.umInitialized === '1') return;
        root.dataset.umInitialized = '1';

        const trigger = root.querySelector('.arc-um-trigger');
        const panel = root.querySelector('.arc-um-panel');
        const scrim = root.querySelector('.arc-um-scrim');
        if (!trigger || !panel) return;

        // Portal scrim and panel to body to escape header backdrop-filter containing block
        if (scrim && scrim.parentElement !== document.body) {
            document.body.appendChild(scrim);
        }
        if (panel.parentElement !== document.body) {
            document.body.appendChild(panel);
        }

        const listEl = panel.querySelector('.arc-um-list');
        const highlight = panel.querySelector('.arc-um-highlight');
        const stopItems = Array.from(panel.querySelectorAll('[data-stop="item"]'));
        const segmentButtons = Array.from(panel.querySelectorAll('.arc-um-segment'));
        let isOpen = false;

        const hideHighlight = () => {
            if (!highlight) return;
            highlight.style.opacity = '0';
        };

        const moveHighlight = (el) => {
            if (!highlight || !listEl || !el) return;
            const listRect = listEl.getBoundingClientRect();
            const itemRect = el.getBoundingClientRect();
            highlight.style.transform = `translateY(${Math.round(itemRect.top - listRect.top)}px)`;
            highlight.style.height = `${Math.round(itemRect.height)}px`;
            highlight.style.opacity = '1';
        };

        const positionDesktopPanel = () => {
            panel.classList.remove('is-sheet');
            if (scrim) {
                delete scrim.dataset.open;
                scrim.hidden = true;
            }
            panel.style.left = '0px';
            panel.style.top = '0px';
            panel.hidden = false;
            const panelRect = panel.getBoundingClientRect();
            const trRect = trigger.getBoundingClientRect();
            const margin = 12;
            const left = Math.max(margin, Math.min(window.innerWidth - panelRect.width - margin, trRect.right - panelRect.width));
            const below = trRect.bottom + 8;
            const above = trRect.top - panelRect.height - 8;
            const top = below + panelRect.height <= window.innerHeight - margin
                ? below
                : (above >= margin ? above : Math.max(margin, window.innerHeight - panelRect.height - margin));

            panel.style.left = `${Math.round(left)}px`;
            panel.style.top = `${Math.round(top)}px`;
            panel.style.setProperty('--origin-x', `${Math.round(trRect.left + trRect.width / 2 - left)}px`);
            panel.style.setProperty('--origin-y', trRect.bottom < top ? '0px' : `${Math.round(panelRect.height)}px`);
        };

        const close = (restoreFocus = false) => {
            if (!isOpen) return;
            isOpen = false;
            delete panel.dataset.open;
            if (scrim) {
                delete scrim.dataset.open;
                scrim.hidden = true;
            }
            panel.hidden = true;
            trigger.setAttribute('data-state', 'closed');
            trigger.setAttribute('aria-expanded', 'false');
            hideHighlight();
            if (closeCurrentMenu === close) closeCurrentMenu = null;
            if (restoreFocus) trigger.focus();
        };

        const open = (focusTarget = 'none') => {
            if (closeCurrentMenu && closeCurrentMenu !== close) {
                closeCurrentMenu(false);
            }
            window.dispatchEvent(new CustomEvent('arc-close-notification-centers'));
            window.dispatchEvent(new CustomEvent('arc-close-locale-menus'));
            closeCurrentMenu = close;
            isOpen = true;
            const isSheet = compactMedia.matches;

            if (isSheet) {
                panel.classList.add('is-sheet');
                panel.style.removeProperty('left');
                panel.style.removeProperty('top');
                if (scrim) scrim.hidden = false;
                panel.hidden = false;
                requestAnimationFrame(() => {
                    if (scrim) scrim.dataset.open = 'true';
                    panel.dataset.open = 'true';
                });
            } else {
                positionDesktopPanel();
                requestAnimationFrame(() => {
                    panel.dataset.open = 'true';
                });
            }

            trigger.setAttribute('data-state', 'open');
            trigger.setAttribute('aria-expanded', 'true');
            syncAllThemeSegments();

            if (focusTarget === 'first' && stopItems.length) {
                requestAnimationFrame(() => {
                    stopItems[0].focus();
                    moveHighlight(stopItems[0]);
                });
            } else if (focusTarget === 'last' && stopItems.length) {
                requestAnimationFrame(() => {
                    const last = stopItems[stopItems.length - 1];
                    last.focus();
                    moveHighlight(last);
                });
            } else {
                requestAnimationFrame(() => panel.focus({ preventScroll: true }));
            }
        };

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            if (isOpen) close(false);
            else open('none');
        });

        trigger.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                open('first');
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                open('last');
            }
        });

        stopItems.forEach((item) => {
            item.addEventListener('pointermove', () => moveHighlight(item));
            item.addEventListener('focus', () => moveHighlight(item));
        });

        if (listEl) {
            listEl.addEventListener('pointerleave', () => {
                if (!stopItems.includes(document.activeElement)) {
                    hideHighlight();
                }
            });
        }

        segmentButtons.forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                applyArcTheme(btn.dataset.themeValue || 'system');
            });
            btn.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
                    e.preventDefault();
                    e.stopPropagation();
                    const curIdx = segmentButtons.indexOf(btn);
                    const delta = e.key === 'ArrowRight' ? 1 : -1;
                    const nextIdx = (curIdx + delta + segmentButtons.length) % segmentButtons.length;
                    const nextBtn = segmentButtons[nextIdx];
                    nextBtn.focus();
                    applyArcTheme(nextBtn.dataset.themeValue || 'system');
                }
            });
        });

        panel.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' || e.key === 'Tab') {
                e.preventDefault();
                close(true);
                return;
            }
            if (!stopItems.length) return;
            const currentIdx = stopItems.indexOf(document.activeElement);
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                const next = currentIdx < 0 ? 0 : (currentIdx + 1) % stopItems.length;
                stopItems[next].focus();
                moveHighlight(stopItems[next]);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                const prev = currentIdx <= 0 ? stopItems.length - 1 : currentIdx - 1;
                stopItems[prev].focus();
                moveHighlight(stopItems[prev]);
            } else if (e.key === 'Home') {
                e.preventDefault();
                stopItems[0].focus();
                moveHighlight(stopItems[0]);
            } else if (e.key === 'End') {
                e.preventDefault();
                const last = stopItems[stopItems.length - 1];
                last.focus();
                moveHighlight(last);
            }
        });

        if (scrim) {
            scrim.addEventListener('click', () => close(true));
        }

        panel.addEventListener('click', (e) => {
            e.stopPropagation();
        });

        document.addEventListener('click', (e) => {
            const path = typeof e.composedPath === 'function' ? e.composedPath() : [];
            if (isOpen && !panel.contains(e.target) && !path.includes(panel) && !trigger.contains(e.target)) {
                close(false);
            }
        });

        window.addEventListener('resize', () => {
            if (isOpen && !compactMedia.matches) positionDesktopPanel();
        }, { passive: true });
    });
}

function initArcSidebarNav() {
    document.querySelectorAll('[data-arc-sidebar-nav]').forEach((nav) => {
        if (nav.dataset.arcSidebarBound === '1') return;
        nav.dataset.arcSidebarBound = '1';

        const highlight = nav.querySelector('.arc-sidebar-highlight');
        const items = Array.from(nav.querySelectorAll('[data-arc-sidebar-item]'));
        if (!highlight || items.length === 0) return;

        let positioned = false;
        let currentItem = null;

        const placeHighlight = (item, { instant = false, visible = true } = {}) => {
            const navRect = nav.getBoundingClientRect();
            const itemRect = item.getBoundingClientRect();
            if (itemRect.height <= 0) return;

            const y = Math.round(itemRect.top - navRect.top + nav.scrollTop);
            const h = Math.round(itemRect.height);

            if (instant) {
                highlight.style.transition = 'none';
                highlight.style.transform = `translateY(${y}px)`;
                highlight.style.height = `${h}px`;
                void highlight.offsetHeight;
                highlight.style.transition = '';
            } else {
                highlight.style.transform = `translateY(${y}px)`;
                highlight.style.height = `${h}px`;
            }

            const isActive = item.getAttribute('data-active') === 'true';
            highlight.style.opacity = visible && !isActive ? '1' : '0';
            positioned = true;
        };

        const hideHighlight = () => {
            currentItem = null;
            highlight.style.opacity = '0';
        };

        const activeItem = items.find((el) => el.getAttribute('data-active') === 'true');
        if (activeItem) {
            placeHighlight(activeItem, { instant: true, visible: false });
        }

        items.forEach((item) => {
            item.addEventListener('pointerenter', (e) => {
                if (e.pointerType === 'touch') return;
                currentItem = item;
                placeHighlight(item, { instant: !positioned, visible: true });
            });

            item.addEventListener('focus', () => {
                currentItem = item;
                placeHighlight(item, { instant: !positioned, visible: true });
            });
        });

        nav.addEventListener('pointerleave', hideHighlight);
        nav.addEventListener('focusout', (e) => {
            if (!nav.contains(e.relatedTarget)) hideHighlight();
        });
        nav.addEventListener('pointerover', (e) => {
            if (e.target instanceof Element && e.target.closest('[data-arc-sidebar-nonnav]')) {
                hideHighlight();
            }
        });

        nav.addEventListener('scroll', hideHighlight, { passive: true });
        window.addEventListener('arc-sidebar-toggled', hideHighlight);

        window.addEventListener('resize', () => {
            if (currentItem) {
                placeHighlight(currentItem, {
                    instant: true,
                    visible: currentItem.getAttribute('data-active') !== 'true',
                });
            }
        }, { passive: true });
    });
}

// Arc UI App Rail Shell (@uiarc/sidebar-rail)
function initArcSidebarShell() {
    requestAnimationFrame(() => {
        document.documentElement.removeAttribute('data-sidebar-boot');
    });

    const sidebar = document.querySelector('[data-arc-sidebar]');
    if (!sidebar || sidebar.dataset.arcShellBound === '1') return;
    sidebar.dataset.arcShellBound = '1';

    const scrim = document.querySelector('[data-arc-sidebar-scrim]');
    const openBtn = document.querySelector('[data-arc-sidebar-open]');
    const closeBtn = document.querySelector('[data-arc-sidebar-close]');
    const railToggle = document.querySelector('[data-arc-rail-toggle]');
    const desktopMedia = window.matchMedia('(min-width: 1024px)');

    // Singleton body-portaled tooltip for collapsed rail & toggle control
    let tooltipEl = document.querySelector('.arc-rail-tooltip');
    if (!tooltipEl) {
        tooltipEl = document.createElement('div');
        tooltipEl.className = 'arc-rail-tooltip';
        tooltipEl.setAttribute('role', 'tooltip');
        tooltipEl.hidden = true;
        document.body.appendChild(tooltipEl);
    }

    const isCollapsed = () => document.documentElement.getAttribute('data-sidebar-collapsed') === 'true';

    const hideTooltip = () => {
        if (!tooltipEl) return;
        delete tooltipEl.dataset.visible;
        delete tooltipEl.dataset.placement;
        tooltipEl.hidden = true;
    };

    const showTooltipFor = (target) => {
        if (!tooltipEl || !desktopMedia.matches) return;
        const isAlways = target.hasAttribute('data-arc-tooltip-always');
        const label = isAlways
            ? target.getAttribute('data-arc-tooltip-always')
            : (isCollapsed() ? target.getAttribute('data-arc-tooltip') : '');
        if (!label) return;

        tooltipEl.textContent = label;
        tooltipEl.hidden = false;
        const rect = target.getBoundingClientRect();

        if (isAlways) {
            tooltipEl.dataset.placement = 'bottom';
            const left = Math.max(8, Math.min(window.innerWidth - 180, Math.round(rect.left)));
            const top = Math.round(rect.bottom + 8);
            tooltipEl.style.left = `${left}px`;
            tooltipEl.style.top = `${top}px`;
        } else {
            delete tooltipEl.dataset.placement;
            const anchorRect = sidebar.getBoundingClientRect();
            const left = Math.round(anchorRect.right + 8);
            const rawTop = Math.round(rect.top + rect.height / 2);
            const top = Math.max(18, Math.min(window.innerHeight - 18, rawTop));
            tooltipEl.style.left = `${left}px`;
            tooltipEl.style.top = `${top}px`;
        }

        requestAnimationFrame(() => {
            if (!tooltipEl.hidden) {
                tooltipEl.dataset.visible = 'true';
            }
        });
    };

    const syncRailToggleA11y = (collapsed) => {
        if (!railToggle) return;
        railToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        railToggle.setAttribute('data-arc-tooltip-always', collapsed ? 'Bentangkan sidebar [' : 'Ciutkan sidebar [');
    };

    const setCollapsed = (collapsed) => {
        if (collapsed) {
            document.documentElement.setAttribute('data-sidebar-collapsed', 'true');
        } else {
            document.documentElement.removeAttribute('data-sidebar-collapsed');
        }
        try {
            localStorage.setItem('arc_sidebar_collapsed', collapsed ? '1' : '0');
        } catch (e) {}
        syncRailToggleA11y(collapsed);
        hideTooltip();
        window.dispatchEvent(new CustomEvent('arc-sidebar-toggled', { detail: { collapsed } }));
    };

    syncRailToggleA11y(isCollapsed());

    if (railToggle) {
        railToggle.addEventListener('click', () => {
            setCollapsed(!isCollapsed());
        });
    }

    const openMobileSheet = () => {
        sidebar.dataset.mobileOpen = 'true';
        if (scrim) scrim.dataset.open = 'true';
        if (openBtn) openBtn.setAttribute('aria-expanded', 'true');
        hideTooltip();
        const focusTarget = sidebar.querySelector('[data-arc-sidebar-item][data-active="true"]')
            || sidebar.querySelector('[data-arc-sidebar-item]')
            || closeBtn;
        if (focusTarget) focusTarget.focus();
    };

    const closeMobileSheet = (restoreFocus = false) => {
        if (sidebar.dataset.mobileOpen !== 'true') return;
        delete sidebar.dataset.mobileOpen;
        if (scrim) delete scrim.dataset.open;
        if (openBtn) {
            openBtn.setAttribute('aria-expanded', 'false');
            if (restoreFocus) openBtn.focus();
        }
    };

    if (openBtn) openBtn.addEventListener('click', openMobileSheet);
    if (closeBtn) closeBtn.addEventListener('click', () => closeMobileSheet(true));
    if (scrim) scrim.addEventListener('click', () => closeMobileSheet(true));

    desktopMedia.addEventListener('change', (e) => {
        hideTooltip();
        if (e.matches) closeMobileSheet(false);
    });

    // Submenu accordion toggles (auto-navigates to submenu home when desktop rail is collapsed)
    document.querySelectorAll('[data-arc-submenu]').forEach((wrap) => {
        const trigger = wrap.querySelector('[data-arc-submenu-toggle]');
        const panel = wrap.querySelector('[data-arc-submenu-panel]');
        if (!trigger || !panel || trigger.dataset.arcSubmenuBound === '1') return;
        trigger.dataset.arcSubmenuBound = '1';

        trigger.addEventListener('click', () => {
            if (isCollapsed() && desktopMedia.matches) {
                const homeUrl = trigger.getAttribute('data-submenu-home');
                if (homeUrl) {
                    window.location.href = homeUrl;
                    return;
                }
            }

            const expanded = trigger.getAttribute('aria-expanded') === 'true';
            trigger.setAttribute('aria-expanded', expanded ? 'false' : 'true');
            panel.hidden = expanded;
            window.dispatchEvent(new CustomEvent('arc-sidebar-toggled', { detail: { collapsed: isCollapsed() } }));
        });
    });

    // Attach tooltip handlers cleanly to rail items & toggle control
    document.querySelectorAll('[data-arc-tooltip], [data-arc-tooltip-always]').forEach((el) => {
        el.addEventListener('pointerenter', (e) => {
            if (e.pointerType === 'touch') return;
            showTooltipFor(el);
        });
        el.addEventListener('focus', () => showTooltipFor(el));
        el.addEventListener('pointerleave', hideTooltip);
        el.addEventListener('blur', hideTooltip);
    });

    const navEl = sidebar.querySelector('[data-arc-sidebar-nav]');
    if (navEl) {
        navEl.addEventListener('scroll', hideTooltip, { passive: true });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && sidebar.dataset.mobileOpen === 'true') {
            closeMobileSheet(true);
            return;
        }
        if (e.key === '[' && !e.metaKey && !e.ctrlKey && !e.altKey) {
            const target = e.target;
            if (target instanceof HTMLElement) {
                const tag = target.tagName;
                if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || target.isContentEditable) {
                    return;
                }
            }
            if (document.querySelector('[role="menu"]:not([hidden]), [role="dialog"]:not([hidden])')) {
                return;
            }
            if (desktopMedia.matches) {
                e.preventDefault();
                setCollapsed(!isCollapsed());
            }
        }
    });
}

// Arc UI Notification Center (@uiarc/notification-center)
function initArcNotificationCenters() {
    const roots = document.querySelectorAll('[data-arc-notification-center]');
    if (!roots.length) return;

    const compactMedia = window.matchMedia('(max-width: 639px)');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    let closeCurrentCenter = null;

    const createSvgIcon = (tone) => {
        const ns = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(ns, 'svg');
        svg.setAttribute('width', '16');
        svg.setAttribute('height', '16');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '1.8');
        svg.setAttribute('stroke-linecap', 'round');
        svg.setAttribute('stroke-linejoin', 'round');
        svg.setAttribute('aria-hidden', 'true');

        if (tone === 'success') {
            const c = document.createElementNS(ns, 'circle');
            c.setAttribute('cx', '12');
            c.setAttribute('cy', '12');
            c.setAttribute('r', '9');
            const p = document.createElementNS(ns, 'path');
            p.setAttribute('d', 'm9 12 2 2 4-4');
            svg.append(c, p);
        } else if (tone === 'warning') {
            const p1 = document.createElementNS(ns, 'path');
            p1.setAttribute('d', 'M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z');
            const p2 = document.createElementNS(ns, 'line');
            p2.setAttribute('x1', '12');
            p2.setAttribute('y1', '9');
            p2.setAttribute('x2', '12');
            p2.setAttribute('y2', '13');
            const p3 = document.createElementNS(ns, 'line');
            p3.setAttribute('x1', '12');
            p3.setAttribute('y1', '17');
            p3.setAttribute('x2', '12.01');
            p3.setAttribute('y2', '17');
            svg.append(p1, p2, p3);
        } else {
            const c = document.createElementNS(ns, 'circle');
            c.setAttribute('cx', '12');
            c.setAttribute('cy', '12');
            c.setAttribute('r', '9');
            const p1 = document.createElementNS(ns, 'line');
            p1.setAttribute('x1', '12');
            p1.setAttribute('y1', '16');
            p1.setAttribute('x2', '12');
            p1.setAttribute('y2', '12');
            const p2 = document.createElementNS(ns, 'line');
            p2.setAttribute('x1', '12');
            p2.setAttribute('y1', '8');
            p2.setAttribute('x2', '12.01');
            p2.setAttribute('y2', '8');
            svg.append(c, p1, p2);
        }
        return svg;
    };

    const syncSidebarBadges = (badges) => {
        if (!badges || typeof badges !== 'object') return;
        Object.entries(badges).forEach(([routeKey, info]) => {
            const badgeEl = document.querySelector(`[data-sidebar-badge="${routeKey}"]`);
            if (!badgeEl) return;
            const count = Number(info?.count ?? 0);
            const tone = String(info?.tone ?? 'neutral');
            const label = count > 99 ? '99+' : String(count);
            badgeEl.textContent = label;
            badgeEl.setAttribute('data-tone', tone);
            badgeEl.hidden = count <= 0;

            const navItem = badgeEl.closest('[data-arc-sidebar-item]');
            if (navItem) {
                const base = navItem.getAttribute('data-arc-tooltip-base') || '';
                if (base) {
                    navItem.setAttribute('data-arc-tooltip', count > 0 ? `${base} (${label})` : base);
                }
            }
        });
    };

    window.addEventListener('arc-close-notification-centers', () => {
        if (closeCurrentCenter) closeCurrentCenter(false);
    });

    roots.forEach((root) => {
        if (root.dataset.ncInitialized === '1') return;
        root.dataset.ncInitialized = '1';

        const trigger = root.querySelector('.arc-nc-trigger');
        const scrim = root.querySelector('.arc-nc-scrim');
        const panel = root.querySelector('.arc-nc-panel');
        const initialScript = root.querySelector('[data-arc-nc-initial]');
        if (!trigger || !panel) return;

        if (scrim && scrim.parentElement !== document.body) {
            document.body.appendChild(scrim);
        }
        if (panel.parentElement !== document.body) {
            document.body.appendChild(panel);
        }

        const badgeEl = trigger.querySelector('[data-arc-nc-badge]');
        const closeBtn = panel.querySelector('[data-arc-nc-close]');
        const countEl = panel.querySelector('[data-arc-nc-count]');
        const subtitleEl = panel.querySelector('[data-arc-nc-subtitle]');
        const markAllBtn = panel.querySelector('[data-arc-nc-mark-all]');
        const clearReadBtn = panel.querySelector('[data-arc-nc-clear-read]');
        const footerSummaryEl = panel.querySelector('[data-arc-nc-footer-summary]');
        const listEl = panel.querySelector('[data-arc-nc-list]');
        const viewButtons = Array.from(panel.querySelectorAll('[data-arc-nc-view]'));

        const audience = root.getAttribute('data-audience') || 'customer';
        const feedUrl = root.getAttribute('data-feed-url') || '';
        const readAllUrl = root.getAttribute('data-read-all-url') || '';
        const clearReadUrl = root.getAttribute('data-clear-read-url') || '';
        const baseUrl = root.getAttribute('data-base-url') || '/notifications';

        let state = { audience, unread_count: 0, items: [], sidebar_badges: {} };
        try {
            if (initialScript?.textContent) {
                state = JSON.parse(initialScript.textContent);
            }
        } catch (e) {}

        let currentView = 'all';
        let expandedId = null;
        let isOpen = false;
        let lastFetchedAt = Date.now();

        const apiFetch = async (url, method = 'GET', body = null) => {
            const headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
            if (csrfToken) headers['X-CSRF-TOKEN'] = csrfToken;
            if (body !== null) headers['Content-Type'] = 'application/json';
            const res = await fetch(url, {
                method,
                headers,
                credentials: 'same-origin',
                body: body !== null ? JSON.stringify(body) : undefined,
            });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            return res.json();
        };

        const render = () => {
            const items = Array.isArray(state.items) ? state.items : [];
            const unreadCount = Number(state.unread_count ?? 0);
            const unreadText = unreadCount > 99 ? '99+' : String(unreadCount);

            if (badgeEl) {
                badgeEl.textContent = unreadText;
                badgeEl.hidden = unreadCount <= 0;
            }
            const ncI18n = getMlbsI18n();
            trigger.setAttribute(
                'aria-label',
                unreadCount > 0
                    ? (ncI18n.notifAriaUnread || 'Notifikasi, :count belum dibaca').replace(':count', String(unreadCount))
                    : (ncI18n.notifAriaZero || 'Notifikasi')
            );
            if (countEl) countEl.textContent = unreadText;
            if (subtitleEl) {
                subtitleEl.textContent = unreadCount > 0
                    ? (ncI18n.notifSubtitleUnread || ':count notifikasi belum dibaca').replace(':count', String(unreadCount))
                    : (ncI18n.notifSubtitleAllRead || 'Semua pembaruan sudah terbaca');
            }
            if (markAllBtn) markAllBtn.disabled = unreadCount <= 0;

            const hasReadItems = items.some((it) => Boolean(it.read));
            if (clearReadBtn) clearReadBtn.hidden = !hasReadItems;
            if (footerSummaryEl) {
                footerSummaryEl.textContent = items.length > 0
                    ? (ncI18n.notifFooterCount || ':count aktivitas terkini').replace(':count', String(items.length))
                    : (ncI18n.notifFooterEmpty || 'Belum ada aktivitas');
            }

            if (state.sidebar_badges) {
                syncSidebarBadges(state.sidebar_badges);
            }

            viewButtons.forEach((btn) => {
                const active = btn.getAttribute('data-arc-nc-view') === currentView;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            });

            if (!listEl) return;
            listEl.replaceChildren();

            const visibleItems = currentView === 'unread' ? items.filter((it) => !it.read) : items;
            if (visibleItems.length === 0) {
                const emptyWrap = document.createElement('div');
                emptyWrap.className = 'arc-nc-empty';
                const strong = document.createElement('strong');
                strong.textContent = currentView === 'unread'
                    ? (ncI18n.notifEmptyUnread || 'Tidak ada notifikasi belum dibaca')
                    : (ncI18n.notifEmptyAll || 'Belum ada notifikasi');
                const desc = document.createElement('p');
                desc.textContent = currentView === 'unread'
                    ? (ncI18n.notifEmptyUnreadDesc || 'Semua transaksi dan aktivitas telah Anda periksa.')
                    : (ncI18n.notifEmptyAllDesc || 'Transaksi baru, bukti transfer, dan pembaruan sistem akan tampil di sini.');
                emptyWrap.append(strong, desc);
                listEl.appendChild(emptyWrap);
                return;
            }

            visibleItems.forEach((item) => {
                const isExpanded = expandedId === item.id;
                const row = document.createElement('div');
                row.className = `arc-nc-item${item.read ? ' is-read' : ''}${isExpanded ? ' is-expanded' : ''}`;
                row.setAttribute('data-nc-id', String(item.id));

                const main = document.createElement('div');
                main.className = 'arc-nc-item-main';

                const iconWrap = document.createElement('span');
                const tone = ['info', 'success', 'warning'].includes(item.tone) ? item.tone : 'info';
                iconWrap.className = `arc-nc-icon tone-${tone}`;
                iconWrap.appendChild(createSvgIcon(tone));

                const toggleBtn = document.createElement('button');
                toggleBtn.type = 'button';
                toggleBtn.className = 'arc-nc-toggle';
                toggleBtn.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');

                const titleRow = document.createElement('span');
                titleRow.className = 'arc-nc-title-row';

                const titleSpan = document.createElement('span');
                titleSpan.className = 'arc-nc-title';
                titleSpan.textContent = String(item.title || '');
                titleRow.appendChild(titleSpan);

                if (!item.read) {
                    const dot = document.createElement('span');
                    dot.className = 'arc-nc-unread-dot';
                    dot.setAttribute('aria-hidden', 'true');
                    titleRow.appendChild(dot);
                }

                toggleBtn.appendChild(titleRow);

                if (item.description) {
                    const previewSpan = document.createElement('span');
                    previewSpan.className = 'arc-nc-preview';
                    previewSpan.textContent = String(item.description);
                    toggleBtn.appendChild(previewSpan);
                }

                toggleBtn.addEventListener('click', () => {
                    expandedId = isExpanded ? null : item.id;
                    render();
                });

                const timeEl = document.createElement('span');
                timeEl.className = 'arc-nc-time';
                timeEl.textContent = String(item.time || '');

                main.append(iconWrap, toggleBtn, timeEl);
                row.appendChild(main);

                const details = document.createElement('div');
                details.className = 'arc-nc-details';
                details.hidden = !isExpanded;

                if (item.description) {
                    const fullDesc = document.createElement('p');
                    fullDesc.className = 'arc-nc-desc';
                    fullDesc.textContent = String(item.description);
                    details.appendChild(fullDesc);
                }

                const actions = document.createElement('div');
                actions.className = 'arc-nc-actions';

                if (item.action_url) {
                    const openLink = document.createElement('a');
                    openLink.className = 'arc-nc-action-link';
                    openLink.href = String(item.action_url);
                    openLink.textContent = String(item.action_label || (getMlbsI18n().notifActionDefault || 'Buka'));
                    openLink.addEventListener('click', () => {
                        if (!item.read) {
                            fetch(`${baseUrl}/${item.id}/read`, {
                                method: 'POST',
                                headers: {
                                    Accept: 'application/json',
                                    'Content-Type': 'application/json',
                                    ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
                                },
                                credentials: 'same-origin',
                                keepalive: true,
                                body: JSON.stringify({ read: true }),
                            }).catch(() => {});
                        }
                    });
                    actions.appendChild(openLink);
                }

                const readBtn = document.createElement('button');
                readBtn.type = 'button';
                readBtn.className = 'arc-nc-action-btn';
                readBtn.setAttribute('data-arc-nc-toggle-read', String(item.id));
                const ncActionI18n = getMlbsI18n();
                readBtn.textContent = item.read ? (ncActionI18n.notifMarkUnread || 'Tandai belum dibaca') : (ncActionI18n.notifMarkRead || 'Tandai dibaca');
                readBtn.addEventListener('click', async () => {
                    const nextRead = !item.read;
                    item.read = nextRead;
                    state.unread_count = Math.max(0, Number(state.unread_count ?? 0) + (nextRead ? -1 : 1));
                    render();
                    try {
                        state = await apiFetch(`${baseUrl}/${item.id}/read`, 'POST', { read: nextRead });
                        render();
                    } catch (e) {}
                });
                actions.appendChild(readBtn);

                const dismissBtn = document.createElement('button');
                dismissBtn.type = 'button';
                dismissBtn.className = 'arc-nc-action-btn is-danger';
                dismissBtn.setAttribute('data-arc-nc-dismiss', String(item.id));
                dismissBtn.textContent = ncActionI18n.notifDismiss || 'Hapus';
                dismissBtn.addEventListener('click', async () => {
                    state.items = items.filter((it) => it.id !== item.id);
                    if (!item.read) state.unread_count = Math.max(0, Number(state.unread_count ?? 0) - 1);
                    if (expandedId === item.id) expandedId = null;
                    render();
                    try {
                        state = await apiFetch(`${baseUrl}/${item.id}`, 'DELETE');
                        render();
                    } catch (e) {}
                });
                actions.appendChild(dismissBtn);

                details.appendChild(actions);
                row.appendChild(details);
                listEl.appendChild(row);
            });
        };

        const positionDesktopPanel = () => {
            panel.classList.remove('is-sheet');
            if (scrim) {
                delete scrim.dataset.open;
                scrim.hidden = true;
            }
            panel.style.left = '0px';
            panel.style.top = '0px';
            panel.hidden = false;
            const panelRect = panel.getBoundingClientRect();
            const trRect = trigger.getBoundingClientRect();
            const margin = 12;
            const left = Math.max(margin, Math.min(window.innerWidth - panelRect.width - margin, trRect.right - panelRect.width));
            const top = Math.min(window.innerHeight - panelRect.height - margin, trRect.bottom + 8);
            panel.style.left = `${Math.round(left)}px`;
            panel.style.top = `${Math.max(margin, Math.round(top))}px`;
            panel.style.setProperty('--origin-x', `${Math.round(trRect.left + trRect.width / 2 - left)}px`);
            panel.style.setProperty('--origin-y', '0px');
        };

        const close = (restoreFocus = false) => {
            if (!isOpen) return;
            isOpen = false;
            delete panel.dataset.open;
            if (scrim) {
                delete scrim.dataset.open;
                scrim.hidden = true;
            }
            panel.hidden = true;
            trigger.setAttribute('data-state', 'closed');
            trigger.setAttribute('aria-expanded', 'false');
            if (closeCurrentCenter === close) closeCurrentCenter = null;
            if (restoreFocus) trigger.focus();
        };

        const open = () => {
            if (closeCurrentCenter && closeCurrentCenter !== close) {
                closeCurrentCenter(false);
            }
            window.dispatchEvent(new CustomEvent('arc-close-user-menus'));
            window.dispatchEvent(new CustomEvent('arc-close-locale-menus'));
            closeCurrentCenter = close;
            isOpen = true;

            if (compactMedia.matches) {
                panel.classList.add('is-sheet');
                panel.style.removeProperty('left');
                panel.style.removeProperty('top');
                if (scrim) scrim.hidden = false;
                panel.hidden = false;
                requestAnimationFrame(() => {
                    if (scrim) scrim.dataset.open = 'true';
                    panel.dataset.open = 'true';
                });
            } else {
                positionDesktopPanel();
                requestAnimationFrame(() => {
                    panel.dataset.open = 'true';
                });
            }

            trigger.setAttribute('data-state', 'open');
            trigger.setAttribute('aria-expanded', 'true');
            render();
        };

        render();

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            if (isOpen) close(true);
            else open();
        });

        if (closeBtn) closeBtn.addEventListener('click', () => close(true));
        if (scrim) scrim.addEventListener('click', () => close(true));

        viewButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const nextView = btn.getAttribute('data-arc-nc-view');
                if (nextView === 'all' || nextView === 'unread') {
                    currentView = nextView;
                    render();
                }
            });
        });

        if (markAllBtn && readAllUrl) {
            markAllBtn.addEventListener('click', async () => {
                state.items = (state.items || []).map((it) => ({ ...it, read: true }));
                state.unread_count = 0;
                render();
                try {
                    state = await apiFetch(readAllUrl, 'POST', { audience });
                    render();
                } catch (e) {}
            });
        }

        if (clearReadBtn && clearReadUrl) {
            clearReadBtn.addEventListener('click', async () => {
                state.items = (state.items || []).filter((it) => !it.read);
                render();
                try {
                    state = await apiFetch(`${clearReadUrl}?audience=${encodeURIComponent(audience)}`, 'DELETE');
                    render();
                } catch (e) {}
            });
        }

        panel.addEventListener('click', (e) => {
            e.stopPropagation();
        });

        document.addEventListener('click', (e) => {
            const path = typeof e.composedPath === 'function' ? e.composedPath() : [];
            if (isOpen && !panel.contains(e.target) && !path.includes(panel) && !trigger.contains(e.target)) {
                close(false);
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && isOpen) {
                e.preventDefault();
                close(true);
            }
        });

        window.addEventListener('resize', () => {
            if (isOpen && !compactMedia.matches) positionDesktopPanel();
        }, { passive: true });

        const refreshFeed = async () => {
            if (!feedUrl) return;
            try {
                state = await apiFetch(feedUrl);
                lastFetchedAt = Date.now();
                render();
            } catch (e) {}
        };

        if (feedUrl) {
            setInterval(() => {
                if (document.visibilityState === 'visible') refreshFeed();
            }, 30000);

            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible' && Date.now() - lastFetchedAt > 30000) {
                    refreshFeed();
                }
            });
        }
    });
}


export function initArcShellAuth() {
    initArcUserMenus();
    initArcNotificationCenters();
    initArcSidebarNav();
    initArcSidebarShell();
}

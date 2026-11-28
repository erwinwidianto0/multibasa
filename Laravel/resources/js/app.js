
const getMlbsI18n = () => (typeof window !== 'undefined' && window.__mlbsI18n) ? window.__mlbsI18n : {};
const mlbsEscHtml = (val) => String(val ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');

// Global Arc UI Interactive Helpers (uiarc.dev)
window.mlbsCopyText = function (btn, text) {
    if (!navigator.clipboard) {
        // Fallback for non-https / legacy
        const textArea = document.createElement("textarea");
        textArea.value = text;
        document.body.appendChild(textArea);
        textArea.select();
        try {
            document.execCommand('copy');
            morphButtonFeedback(btn);
        } catch (err) {
            console.error('Fallback copy error', err);
        }
        document.body.removeChild(textArea);
        return;
    }

    navigator.clipboard.writeText(text).then(() => {
        morphButtonFeedback(btn);
    }).catch(err => {
        console.error('Copy error', err);
    });
};

function morphButtonFeedback(btn) {
    if (!btn || btn.dataset.copying === '1') return;
    btn.dataset.copying = '1';
    const originalContent = btn.innerHTML;
    btn.innerHTML = `
        <svg class="w-3.5 h-3.5 text-teal-600 inline mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
        </svg>
        <span class="text-teal-900 font-medium">${mlbsEscHtml(getMlbsI18n().copiedToast || 'Tersalin!')}</span>
    `;
    btn.classList.add('!border-teal-400', '!bg-teal-50');

    setTimeout(() => {
        btn.innerHTML = originalContent;
        btn.classList.remove('!border-teal-400', '!bg-teal-50');
        delete btn.dataset.copying;
    }, 2200);
}

// Arc Site Header Interactive Behavior (@uiarc/site-header)
// Dynamic solid state on scroll, mobile sheet toggle, and scrim dismissal
function initArcSiteHeader() {
    const header = document.querySelector('.arc-site-header');
    if (!header) return;

    const threshold = parseInt(header.dataset.scrollThreshold || '8', 10);
    const onScroll = () => {
        const scrolled = window.scrollY > threshold;
        if (scrolled) {
            header.dataset.scrolled = 'true';
        } else {
            delete header.dataset.scrolled;
        }
    };

    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll, { passive: true });
    onScroll();
    requestAnimationFrame(onScroll);

    // Mobile Sheet Toggle
    const menuBtn = document.getElementById('siteHeaderMenuBtn');
    const sheet = document.getElementById('siteHeaderSheet');
    const scrim = document.getElementById('siteHeaderScrim');

    if (menuBtn && sheet) {
        const openIcon = menuBtn.querySelector('.menu-open-icon');
        const closeIcon = menuBtn.querySelector('.menu-close-icon');

        const toggleSheet = (open) => {
            const isOpen = open !== undefined ? open : sheet.dataset.open !== 'true';
            if (isOpen) {
                window.dispatchEvent(new CustomEvent('arc-close-user-menus'));
                window.dispatchEvent(new CustomEvent('arc-close-locale-menus'));
                sheet.dataset.open = 'true';
                if (scrim) scrim.dataset.open = 'true';
                menuBtn.setAttribute('aria-expanded', 'true');
                if (openIcon) openIcon.classList.add('hidden');
                if (closeIcon) closeIcon.classList.remove('hidden');
            } else {
                delete sheet.dataset.open;
                if (scrim) delete scrim.dataset.open;
                menuBtn.setAttribute('aria-expanded', 'false');
                if (openIcon) openIcon.classList.remove('hidden');
                if (closeIcon) closeIcon.classList.add('hidden');
            }
        };

        menuBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            toggleSheet();
        });

        if (scrim) {
            scrim.addEventListener('click', () => toggleSheet(false));
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && sheet.dataset.open === 'true') {
                toggleSheet(false);
            }
        });
    }
}

// Arc Hero Mesh Specification (@uiarc/hero-section)

function initArcLogoMarquee() {
    const pauseBtn = document.getElementById('marqueePauseBtn');
    const track = document.getElementById('marqueeTrack');
    const pauseText = document.getElementById('marqueePauseText');
    if (!pauseBtn || !track) return;

    const pauseIcon = pauseBtn.querySelector('.pause-icon');
    const playIcon = pauseBtn.querySelector('.play-icon');

    pauseBtn.addEventListener('click', () => {
        const isPaused = track.classList.toggle('paused');
        const i18n = getMlbsI18n();
        if (isPaused) {
            pauseBtn.setAttribute('aria-label', i18n.marqueeResumeAria || 'Putar animasi logo');
            if (pauseIcon) pauseIcon.classList.add('hidden');
            if (playIcon) playIcon.classList.remove('hidden');
            if (pauseText) pauseText.textContent = i18n.marqueeResume || 'Putar';
        } else {
            pauseBtn.setAttribute('aria-label', i18n.marqueePauseAria || 'Jeda animasi logo');
            if (pauseIcon) pauseIcon.classList.remove('hidden');
            if (playIcon) playIcon.classList.add('hidden');
            if (pauseText) pauseText.textContent = i18n.marqueePause || 'Jeda';
        }
    });
}

function initArcResizablePanels() {
    const group = document.querySelector('.arc-resizable-group');
    if (!group) return;

    const handle = group.querySelector('.arc-resizable-handle');
    const leftPanel = group.querySelector('.arc-panel-left');
    const rightPanel = group.querySelector('.arc-panel-right');
    if (!handle || !leftPanel || !rightPanel) return;

    let isResizing = false;
    let startX = 0;
    let startLeftWidth = 0;

    const onPointerDown = (e) => {
        isResizing = true;
        group.setAttribute('data-resizing', 'true');
        startX = e.clientX || (e.touches && e.touches[0].clientX);
        startLeftWidth = leftPanel.getBoundingClientRect().width;
        document.addEventListener('pointermove', onPointerMove);
        document.addEventListener('pointerup', onPointerUp);
        document.addEventListener('touchmove', onPointerMove, { passive: false });
        document.addEventListener('touchend', onPointerUp);
    };

    const onPointerMove = (e) => {
        if (!isResizing) return;
        const currentX = e.clientX || (e.touches && e.touches[0].clientX);
        const dx = currentX - startX;
        const groupWidth = group.getBoundingClientRect().width;
        const newLeftWidth = Math.max(140, Math.min(groupWidth - 140, startLeftWidth + dx));
        const leftPercent = (newLeftWidth / groupWidth) * 100;
        const rightPercent = 100 - leftPercent;

        leftPanel.style.flex = `0 0 ${leftPercent}%`;
        rightPanel.style.flex = `0 0 ${rightPercent}%`;

        const ratioLabel = document.querySelector('.arc-split-ratio');
        if (ratioLabel) {
            ratioLabel.textContent = `${Math.round(leftPercent)}% / ${Math.round(rightPercent)}%`;
        }
        if (e.preventDefault) e.preventDefault();
    };

    const onPointerUp = () => {
        if (!isResizing) return;
        isResizing = false;
        group.removeAttribute('data-resizing');
        document.removeEventListener('pointermove', onPointerMove);
        document.removeEventListener('pointerup', onPointerUp);
        document.removeEventListener('touchmove', onPointerMove);
        document.removeEventListener('touchend', onPointerUp);
    };

    handle.addEventListener('pointerdown', onPointerDown);

    // Double-click resets to 50:50
    handle.addEventListener('dblclick', () => {
        leftPanel.style.flex = '0 0 50%';
        rightPanel.style.flex = '0 0 50%';
        const ratioLabel = document.querySelector('.arc-split-ratio');
        if (ratioLabel) ratioLabel.textContent = '50% / 50%';
    });

    // Keyboard accessibility (ArrowLeft / ArrowRight / Home / End) per @uiarc/resizable-panels
    handle.addEventListener('keydown', (e) => {
        const groupWidth = group.getBoundingClientRect().width;
        if (!groupWidth) return;
        let leftPercent = (leftPanel.getBoundingClientRect().width / groupWidth) * 100;
        const step = e.shiftKey ? 10 : 4;
        if (e.key === 'ArrowLeft') leftPercent = Math.max(25, leftPercent - step);
        else if (e.key === 'ArrowRight') leftPercent = Math.min(75, leftPercent + step);
        else if (e.key === 'Home') leftPercent = 30;
        else if (e.key === 'End') leftPercent = 70;
        else return;

        e.preventDefault();
        const rightPercent = 100 - leftPercent;
        leftPanel.style.flex = `0 0 ${leftPercent}%`;
        rightPanel.style.flex = `0 0 ${rightPercent}%`;
        const ratioLabel = document.querySelector('.arc-split-ratio');
        if (ratioLabel) ratioLabel.textContent = `${Math.round(leftPercent)}% / ${Math.round(rightPercent)}%`;
    });

    // Interactive AST Shield vs Restored toggle inside workbench
    const astToggleBtns = document.querySelectorAll('[data-ast-view]');
    const astShieldPane = document.getElementById('ast-view-shield');
    const astRestoredPane = document.getElementById('ast-view-restored');
    astToggleBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const view = btn.getAttribute('data-ast-view');
            astToggleBtns.forEach((b) => {
                const active = b === btn;
                b.classList.toggle('active', active);
                b.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            if (astShieldPane && astRestoredPane) {
                const target = view === 'shield' ? astShieldPane : astRestoredPane;
                const other = view === 'shield' ? astRestoredPane : astShieldPane;
                other.classList.add('hidden');
                target.classList.remove('hidden', 'arc-demo-swap');
                void target.offsetWidth;
                target.classList.add('arc-demo-swap');
            }
        });
    });

    // Interactive Rich Text Editor formatting toolbar toggles
    const rteBtns = document.querySelectorAll('[data-rte-toggle]');
    rteBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const pressed = btn.getAttribute('aria-pressed') === 'true';
            btn.setAttribute('aria-pressed', pressed ? 'false' : 'true');
            btn.classList.toggle('active', !pressed);
        });
    });
}

function initArcScrollReveal() {
    const main = document.querySelector('main');
    if (!main) return;

    // Collect all section headers, showcase cards, marquee, and grid items outside .arc-hero
    const candidates = new Set();

    // 1. Explicit data-arc-reveal elements
    document.querySelectorAll('[data-arc-reveal], .arc-reveal, .arc-reveal-stage').forEach((el) => {
        candidates.add(el);
    });

    // 2. Auto-discover sections, headers, marquee, and cards across all pages (skipping hero & scroll-pinned tour)
    main.querySelectorAll('section').forEach((section) => {
        if (section.classList.contains('arc-hero') || section.closest('.arc-hero') || section.id === 'kapabilitas' || section.id === 'related-guides' || section.id === 'troubleshooting-section') return;

        // Reveal section headings / intro blocks (leaf header blocks only, never outer wrappers)
        section.querySelectorAll(':scope > div > div:first-child, :scope > div:first-child').forEach((header) => {
            if (
                header.querySelector('h1, h2') &&
                !header.classList.contains('arc-tour') &&
                !header.classList.contains('arc-logo-marquee-card') &&
                !header.classList.contains('arc-card') &&
                !header.classList.contains('arc-pillar-card') &&
                !header.querySelector('.grid, .arc-card, .arc-pillar-card, .arc-logo-marquee-card, .arc-card-premium, .arc-tour-stage')
            ) {
                header.classList.add('arc-reveal');
                header.style.setProperty('--arc-reveal-delay', '0ms');
                candidates.add(header);
            }
        });

        // Reveal logo marquee & major standalone cards with stage rise
        section.querySelectorAll('.arc-logo-marquee-card').forEach((el) => {
            el.classList.add('arc-reveal-stage');
            el.style.setProperty('--arc-reveal-delay', '60ms');
            candidates.add(el);
        });

        // Reveal cards & grid children with staggered delays
        section.querySelectorAll('.grid').forEach((grid) => {
            if (grid.closest('.arc-hero') || grid.closest('.arc-resizable-group')) return;
            const children = Array.from(grid.children).filter((child) =>
                child.matches('.arc-card, .arc-card-premium, .arc-pillar-card, .arc-bento-card, article, div')
            );
            children.forEach((child, idx) => {
                if (child.closest('.arc-resizable-group') || child.closest('.arc-studio-window')) return;
                if (!child.classList.contains('arc-reveal') && !child.classList.contains('arc-reveal-stage')) {
                    child.classList.add('arc-reveal');
                    child.style.setProperty('--arc-reveal-delay', `${Math.min(idx, 5) * 90}ms`);
                }
                candidates.add(child);
            });
        });

        // Reveal standalone full-width cards (e.g. AST workbench, Bottom CTA)
        section.querySelectorAll('.arc-pillar-card, .arc-card, .arc-card-premium').forEach((card) => {
            if (card.closest('.arc-hero') || card.closest('.grid')) return;
            card.classList.add('arc-reveal-stage');
            card.style.setProperty('--arc-reveal-delay', '80ms');
            candidates.add(card);
        });
    });

    const targets = Array.from(candidates);
    if (!targets.length) return;

    const revealElement = (el) => {
        if (el.classList.contains('is-visible') || el.classList.contains('arc-revealed')) return;
        el.classList.add('is-visible');
        el.addEventListener(
            'animationend',
            () => {
                el.classList.remove('is-visible');
                el.classList.add('arc-revealed');
            },
            { once: true }
        );
        setTimeout(() => {
            if (!el.classList.contains('arc-revealed')) {
                el.classList.remove('is-visible');
                el.classList.add('arc-revealed');
            }
        }, 600);
    };

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
        targets.forEach((el) => el.classList.add('arc-revealed'));
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    revealElement(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        },
        {
            threshold: 0.01,
            rootMargin: '120px 0px 120px 0px',
        }
    );

    targets.forEach((el) => {
        observer.observe(el);
    });
}

function initArcProductTour() {
    const track = document.querySelector('[data-tour-track]');
    const sticky = document.querySelector('[data-tour-sticky]');
    const root = document.querySelector('[data-arc-tour]');
    if (!root) return;

    const list = root.querySelector('.arc-tour-list');
    const tabs = Array.from(root.querySelectorAll('[data-tour-tab]'));
    const scenes = Array.from(root.querySelectorAll('[data-tour-scene]'));
    const crumbDisplay = root.querySelector('[data-tour-crumb-display]');
    const metaDisplay = root.querySelector('[data-tour-meta-display]');
    const statusDisplay = root.querySelector('[data-tour-status-display]');
    const stepDisplay = root.querySelector('[data-tour-step-display]');
    const quickLookBtn = root.querySelector('.arc-tour-screenshot-btn[data-quicklook-open]') || root.querySelector('[data-quicklook-open]');
    const liveEl = root.querySelector('[data-tour-live]');

    if (tabs.length === 0 || scenes.length === 0) return;

    const count = tabs.length;
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const clamp = (val, min, max) => Math.max(min, Math.min(max, val));
    const pad2 = (n) => String(n).padStart(2, '0');

    let index = -1;
    let rafScroll = 0;

    const isScrollPinned = () =>
        !reduced && Boolean(track && sticky) && window.matchMedia('(min-width: 1024px) and (min-height: 700px)').matches;

    const syncQuickLookAttributes = (activeTab) => {
        if (!quickLookBtn || !activeTab) return;
        ['data-ql-img', 'data-ql-title', 'data-ql-desc', 'data-ql-meta', 'data-ql-status', 'data-ql-points'].forEach((attr) => {
            const val = activeTab.getAttribute(attr);
            if (val !== null) {
                quickLookBtn.setAttribute(attr, val);
            }
        });
    };

    const select = (toIndex, { announce = false, focusTab = false, force = false } = {}) => {
        const next = clamp(toIndex, 0, count - 1);
        if (!force && next === index) return;

        index = next;
        const activeTab = tabs[next];

        tabs.forEach((tab, i) => {
            const active = i === next;
            tab.dataset.active = active ? 'true' : 'false';
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
            tab.setAttribute('tabindex', active ? '0' : '-1');
            const detail = tab.querySelector('.arc-tour-detail');
            if (detail) detail.setAttribute('aria-hidden', active ? 'false' : 'true');
        });

        scenes.forEach((scene, i) => {
            const active = i === next;
            scene.dataset.active = active ? 'true' : 'false';
            scene.setAttribute('aria-hidden', active ? 'false' : 'true');
        });

        if (activeTab) {
            if (crumbDisplay) {
                crumbDisplay.textContent = activeTab.getAttribute('data-tour-crumb') || '';
            }
            if (metaDisplay) {
                metaDisplay.textContent = activeTab.getAttribute('data-ql-meta') || '';
            }
            if (statusDisplay) {
                statusDisplay.textContent = activeTab.getAttribute('data-ql-status') || '';
            }
            if (stepDisplay) {
                stepDisplay.textContent = `${pad2(next + 1)} / ${pad2(count)}`;
            }
            syncQuickLookAttributes(activeTab);
            if (focusTab && typeof activeTab.focus === 'function') {
                activeTab.focus({ preventScroll: true });
            }
        }

        if (announce && liveEl && activeTab) {
            const title = activeTab.getAttribute('data-ql-title') || '';
            const tpl = getMlbsI18n().tourStepTpl || ':step dari :total: :title';
            liveEl.textContent = tpl.replace(':step', String(next + 1)).replace(':total', String(count)).replace(':title', title);
        }
    };

    let cachedTravel = 0;
    const measureTravel = () => {
        if (!track || !sticky) {
            cachedTravel = 0;
            return;
        }
        cachedTravel = Math.max(1, track.offsetHeight - sticky.offsetHeight);
    };

    const syncFromScroll = () => {
        if (!isScrollPinned()) {
            root.style.setProperty('--tour-progress', '1');
            return;
        }
        if (cachedTravel <= 0) {
            measureTravel();
        }
        const rect = track.getBoundingClientRect();
        const stickyTop = 76;
        const travel = cachedTravel || 1;
        const scrolled = clamp(stickyTop - rect.top, 0, travel);
        const overall = scrolled / travel;
        const scaled = overall * count;
        const nextIndex = Math.min(count - 1, Math.floor(scaled));
        const stepProgress = clamp(scaled - nextIndex, 0.08, 1);

        select(nextIndex, { announce: false });
        root.style.setProperty('--tour-progress', stepProgress.toFixed(3));
    };

    const scrollToStep = (targetIndex) => {
        if (!isScrollPinned()) return;
        measureTravel();
        const rect = track.getBoundingClientRect();
        const stickyTop = 76;
        const travel = cachedTravel || 1;
        const targetProgress = (clamp(targetIndex, 0, count - 1) + 0.12) / count;
        const targetY = window.scrollY + rect.top - stickyTop + targetProgress * travel;
        window.scrollTo({ top: Math.max(0, targetY), behavior: reduced ? 'auto' : 'smooth' });
    };

    tabs.forEach((tab, i) => {
        tab.addEventListener('click', () => {
            select(i, { announce: true, force: true });
            scrollToStep(i);
        });
    });

    if (list) {
        list.addEventListener('keydown', (e) => {
            let next = null;
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                next = (index + 1) % count;
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                next = (index - 1 + count) % count;
            } else if (e.key === 'Home') {
                e.preventDefault();
                next = 0;
            } else if (e.key === 'End') {
                e.preventDefault();
                next = count - 1;
            }
            if (next !== null) {
                select(next, { announce: true, focusTab: true, force: true });
                scrollToStep(next);
            }
        });
    }

    const requestSync = () => {
        if (rafScroll) return;
        rafScroll = requestAnimationFrame(() => {
            rafScroll = 0;
            syncFromScroll();
        });
    };

    if (track && sticky) {
        window.addEventListener('scroll', requestSync, { passive: true });
        window.addEventListener('resize', () => {
            cachedTravel = 0;
            requestSync();
        }, { passive: true });
    } else {
        root.style.setProperty('--tour-progress', '1');
    }

    // Scene 01 micro-interaction: Desktop / Tablet / Mobile preview width
    const liveCanvas = root.querySelector('[data-illus-live-canvas]');
    const viewportBtns = Array.from(root.querySelectorAll('[data-illus-viewport]'));
    viewportBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const vp = btn.getAttribute('data-illus-viewport') || 'desktop';
            if (liveCanvas) liveCanvas.setAttribute('data-viewport', vp);
            viewportBtns.forEach((b) => {
                const active = b === btn;
                b.classList.toggle('active', active);
                b.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
        });
    });

    // Scene 02 micro-interaction: Manual lock toggle
    const lockBtn = root.querySelector('[data-illus-lock-btn]');
    const lockLabel = root.querySelector('[data-illus-lock-label]');
    if (lockBtn) {
        lockBtn.addEventListener('click', () => {
            const isLocked = lockBtn.getAttribute('aria-pressed') === 'true';
            const nextLocked = !isLocked;
            lockBtn.setAttribute('aria-pressed', nextLocked ? 'true' : 'false');
            if (lockLabel) {
                const i18n = getMlbsI18n();
                lockLabel.textContent = nextLocked ? (i18n.tourLockLocked || 'Revisi manual terkunci') : (i18n.tourLockOpen || 'Terbuka untuk AI');
            }
        });
    }

    // Scene 05 micro-interaction: Interactive BYOK Provider & Brand Voice switcher
    const providerBtns = Array.from(root.querySelectorAll('[data-illus-provider]'));
    const modelDisplay = root.querySelector('[data-illus-model-display]');
    providerBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            providerBtns.forEach((b) => {
                const active = b === btn;
                b.classList.toggle('is-selected', active);
                b.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            if (modelDisplay) {
                modelDisplay.textContent = btn.getAttribute('data-illus-model') || '';
            }
        });
    });

    const voiceBtns = Array.from(root.querySelectorAll('[data-illus-voice]'));
    voiceBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            voiceBtns.forEach((b) => {
                const active = b === btn;
                b.classList.toggle('is-selected', active);
                b.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
        });
    });

    // Scene 06 micro-interaction: Light / Dark Switcher Theme Preview
    const switcherBox = root.querySelector('[data-illus-switcher-box]');
    const themeBtns = Array.from(root.querySelectorAll('[data-illus-theme]'));
    themeBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const theme = btn.getAttribute('data-illus-theme') || 'light';
            if (switcherBox) switcherBox.setAttribute('data-theme', theme);
            themeBtns.forEach((b) => {
                const active = b === btn;
                b.classList.toggle('active', active);
                b.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
        });
    });

    select(0, { announce: false, force: true });
    requestAnimationFrame(() => {
        measureTravel();
        syncFromScroll();
    });
}

function initArcQuickLookCards() {
    const modal = document.getElementById('arcCardQuickLook');
    if (!modal) return;

    const overlay = modal.querySelector('[data-quicklook-overlay]');
    const closeBtn = modal.querySelector('[data-quicklook-close]');
    const panel = modal.querySelector('[data-quicklook-panel]');
    const imgEl = document.getElementById('arcQuickLookImg');
    const titleEl = document.getElementById('arcQuickLookTitle');
    const descEl = document.getElementById('arcQuickLookDesc');
    const metaEl = document.getElementById('arcQuickLookMeta');
    const statusEl = document.getElementById('arcQuickLookStatus');
    const listEl = document.getElementById('arcQuickLookList');

    let lastTrigger = null;

    const closeModal = () => {
        if (modal.hidden) return;
        modal.hidden = true;
        document.body.style.overflow = '';
        if (lastTrigger && typeof lastTrigger.focus === 'function') {
            lastTrigger.focus();
        }
    };

    const openModal = (card, trigger) => {
        lastTrigger = trigger;
        const img = card.getAttribute('data-ql-img') || '';
        const title = card.getAttribute('data-ql-title') || '';
        const desc = card.getAttribute('data-ql-desc') || '';
        const meta = card.getAttribute('data-ql-meta') || '';
        const status = card.getAttribute('data-ql-status') || '';
        const points = JSON.parse(card.getAttribute('data-ql-points') || '[]');

        if (imgEl) {
            imgEl.src = img;
            imgEl.alt = title;
        }
        if (titleEl) titleEl.textContent = title;
        if (descEl) descEl.textContent = desc;
        if (metaEl) metaEl.textContent = meta;
        if (statusEl) statusEl.textContent = status;
        if (listEl) {
            listEl.innerHTML = '';
            points.forEach((pt) => {
                const li = document.createElement('li');
                li.className = 'flex items-start gap-2.5 text-xs sm:text-sm text-[var(--text-secondary)] leading-relaxed';
                li.innerHTML = '<span class="text-[var(--accent)] font-medium shrink-0 mt-0.5">&#10003;</span>';
                const span = document.createElement('span');
                span.textContent = pt;
                li.appendChild(span);
                listEl.appendChild(li);
            });
        }

        modal.hidden = false;
        document.body.style.overflow = 'hidden';
        if (panel) panel.focus();
    };

    document.querySelectorAll('[data-arc-quicklook-card]').forEach((card) => {
        const trigger = card.querySelector('.arc-ui-card-trigger, .arc-card-trigger');
        if (!trigger) return;
        trigger.addEventListener('click', () => {
            openModal(card, trigger);
        });
    });

    document.querySelectorAll('[data-quicklook-open]').forEach((btn) => {
        btn.addEventListener('click', () => {
            openModal(btn, btn);
        });
    });

    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (overlay) overlay.addEventListener('click', closeModal);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.hidden) closeModal();
    });
}

function initArcPlanComparison() {
    const scrollCompareTriggers = document.querySelectorAll('[data-scroll-compare]');
    if (scrollCompareTriggers.length) {
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        scrollCompareTriggers.forEach((trigger) => {
            if (trigger.dataset.scrollCompareBound === 'true') return;
            trigger.dataset.scrollCompareBound = 'true';
            trigger.addEventListener('click', (event) => {
                const target = document.getElementById('komparasi-lengkap');
                if (!target) return;
                event.preventDefault();
                target.scrollIntoView({
                    behavior: reducedMotion ? 'auto' : 'smooth',
                    block: 'start',
                });
                if (window.history && window.history.replaceState) {
                    window.history.replaceState(null, '', '#komparasi-lengkap');
                }

                // On mobile horizontal scroller, smoothly frame the clicked plan column beside the sticky feature column
                const planCol = trigger.getAttribute('data-plan-col');
                const scroller = target.querySelector('.arc-plan-table-scroller');
                const colCell = planCol ? target.querySelector(`.arc-plan-head-cell[data-col="${planCol}"]`) : null;
                const stickyFeature = target.querySelector('.arc-plan-head-feature');
                if (scroller && colCell && scroller.scrollWidth > scroller.clientWidth) {
                    const stickyWidth = stickyFeature ? stickyFeature.getBoundingClientRect().width : 0;
                    const targetLeft = Math.max(0, colCell.offsetLeft - stickyWidth);
                    scroller.scrollTo({
                        left: targetLeft,
                        behavior: reducedMotion ? 'auto' : 'smooth',
                    });
                }
            });
        });
    }

    const cards = document.querySelectorAll('.arc-plan-table-card');
    if (!cards.length) return;

    cards.forEach((card) => {
        const container = card.closest('section') || card.parentElement;
        const diffToggle = container.querySelector('#planDiffToggle') || card.querySelector('#planDiffToggle');
        const table = card.querySelector('.arc-plan-table');
        const rows = card.querySelectorAll('.arc-plan-row');
        const picker = card.querySelector('.arc-plan-picker');
        const pickButtons = card.querySelectorAll('.arc-plan-pick');
        const livePolite = container.querySelector('#planDiffLive') || card.querySelector('#planDiffLive');

        // Differences Only Filter
        if (diffToggle) {
            diffToggle.addEventListener('change', () => {
                const onlyDiff = diffToggle.checked;
                rows.forEach((row) => {
                    const differs = row.getAttribute('data-differs') === 'true';
                    if (onlyDiff && !differs) {
                        row.setAttribute('data-diff-hidden', 'true');
                    } else {
                        row.removeAttribute('data-diff-hidden');
                    }
                });

                // Also hide empty section titles when all rows in section are hidden
                card.querySelectorAll('.arc-plan-section-group').forEach((sec) => {
                    const secRows = sec.querySelectorAll('.arc-plan-row');
                    const secTitle = sec.querySelector('.arc-plan-section-row');
                    let hasVisible = false;
                    secRows.forEach((r) => {
                        if (r.getAttribute('data-diff-hidden') !== 'true') hasVisible = true;
                    });
                    if (secTitle) {
                        secTitle.style.display = hasVisible ? '' : 'none';
                    }
                });

                if (livePolite) {
                    const i18n = getMlbsI18n();
                    livePolite.textContent = onlyDiff
                        ? (i18n.planDiffShowDiff || 'Menampilkan hanya fitur dengan perbedaan antar paket')
                        : (i18n.planDiffShowAll || 'Menampilkan seluruh fitur paket lisensi');
                }
            });
        }

        // Narrow & Compare-With Logic (Only active when competitor picker element exists)
        if (!picker) {
            // Full scrollable mode (all columns preserved for smooth swipe): ensure all cells remain visible
            if (table) table.removeAttribute('data-narrow');
            card.querySelectorAll('[data-col]').forEach((cell) => {
                cell.style.display = '';
            });
            return;
        }

        const initialBtn = card.querySelector('.arc-plan-pick[aria-pressed="true"]');
        let currentCompare = initialBtn ? (initialBtn.getAttribute('data-compare') || 'free') : 'free';

        function updateColumnVisibility(isNarrow) {
            if (!table) return;
            table.setAttribute('data-narrow', isNarrow ? 'true' : 'false');
            if (picker) picker.style.display = isNarrow ? 'flex' : 'none';

            // Target all cells with data-col
            const allCells = card.querySelectorAll('[data-col]');
            allCells.forEach((cell) => {
                const col = cell.getAttribute('data-col');
                if (!isNarrow) {
                    cell.style.display = '';
                } else {
                    if (col === 'agency') {
                        cell.style.display = '';
                    } else if (col === currentCompare) {
                        cell.style.display = '';
                    } else {
                        cell.style.display = 'none';
                    }
                }
            });
        }

        // Picker buttons
        pickButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = btn.getAttribute('data-compare');
                if (!target || target === currentCompare) return;
                currentCompare = target;
                pickButtons.forEach((b) => b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'));
                updateColumnVisibility(true);
            });
        });

        const checkWidth = () => {
            const isNarrow = card.offsetWidth < 680;
            updateColumnVisibility(isNarrow);
        };

        if (window.ResizeObserver) {
            const ro = new ResizeObserver(checkWidth);
            ro.observe(card);
        } else {
            window.addEventListener('resize', checkWidth);
            checkWidth();
        }
    });
}

/**
 * Arc UI Mobile Plan Showcase
 * Syncs segmented plan switcher tabs, swipeable snap carousel track, and indicator dots
 */
function initMobilePricingShowcase() {
    const showcase = document.getElementById('mobilePricingShowcase');
    if (!showcase) return;

    const track = showcase.querySelector('.arc-mobile-plan-track');
    const tabs = showcase.querySelectorAll('.arc-mobile-plan-tab');
    const dots = showcase.querySelectorAll('.arc-mobile-dot');
    const cards = showcase.querySelectorAll('.arc-mobile-plan-card');
    if (!track || !cards.length) return;

    let isProgrammaticScroll = false;
    let scrollTimeout = null;

    function setActivePlan(planName, scrollTrack = true) {
        // Update segmented tabs
        tabs.forEach((tab) => {
            const matches = tab.getAttribute('data-plan') === planName;
            tab.setAttribute('aria-selected', matches ? 'true' : 'false');
        });

        // Update indicator dots
        dots.forEach((dot) => {
            const matches = dot.getAttribute('data-plan') === planName;
            dot.setAttribute('data-active', matches ? 'true' : 'false');
            if (matches) {
                dot.classList.remove('w-1.5', 'bg-slate-300', 'dark:bg-slate-700');
                dot.classList.add('w-6', 'bg-teal-600');
            } else {
                dot.classList.remove('w-6', 'bg-teal-600');
                dot.classList.add('w-1.5', 'bg-slate-300', 'dark:bg-slate-700');
            }
        });

        // Scroll track to matching card (pure horizontal scroll, zero vertical jump)
        if (scrollTrack) {
            const targetCard = showcase.querySelector(`.arc-mobile-plan-card[data-plan="${planName}"]`);
            if (targetCard) {
                isProgrammaticScroll = true;
                if (scrollTimeout) clearTimeout(scrollTimeout);
                const targetLeft = targetCard.offsetLeft - track.offsetLeft;
                track.scrollTo({ left: targetLeft, behavior: 'smooth' });
                scrollTimeout = setTimeout(() => {
                    isProgrammaticScroll = false;
                }, 600);
            }
        }
    }

    // Segmented tab clicks
    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const plan = tab.getAttribute('data-plan');
            if (plan) setActivePlan(plan, true);
        });
    });

    // Dot clicks
    dots.forEach((dot) => {
        dot.addEventListener('click', () => {
            const plan = dot.getAttribute('data-plan');
            if (plan) setActivePlan(plan, true);
        });
    });

    // IntersectionObserver to sync active tab/dot during manual swipe
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            if (isProgrammaticScroll) return;
            entries.forEach((entry) => {
                if (entry.isIntersecting && entry.intersectionRatio >= 0.5) {
                    const plan = entry.target.getAttribute('data-plan');
                    if (plan) {
                        setActivePlan(plan, false);
                    }
                }
            });
        }, {
            root: track,
            threshold: 0.5
        });

        cards.forEach((card) => observer.observe(card));
    }
}

/**
 * Arc UI Call to Action Section (@uiarc/cta-section)
 * Supports centered closing layout, split layout with self-completing setup card,
 * and optional segmented control preview switcher.
 */
function initArcCtaSection() {
    const ctaRoots = document.querySelectorAll('.arc-cta');
    if (!ctaRoots.length) return;

    ctaRoots.forEach((root) => {
        // 1. Setup Card Animation in Split variant
        const setupCard = root.querySelector('.arc-cta-setup');
        if (setupCard) {
            let triggered = false;
            const steps = setupCard.querySelectorAll('.arc-cta-step');
            const progress = setupCard.querySelector('.arc-cta-progress > span');
            const statusSpans = setupCard.querySelectorAll('.arc-cta-setup-status > span');
            const totalSteps = steps.length || 3;

            const runSetupAnimation = () => {
                if (triggered) return;
                triggered = true;

                const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                if (reducedMotion) {
                    steps.forEach((s) => s.setAttribute('data-done', ''));
                    if (progress) progress.style.transform = 'scaleX(1)';
                    setupCard.setAttribute('data-done', '');
                    statusSpans.forEach((sp, idx) => {
                        if (idx === statusSpans.length - 1) sp.setAttribute('data-shown', '');
                        else sp.removeAttribute('data-shown');
                    });
                    return;
                }

                // Initial state
                if (progress) progress.style.transform = 'scaleX(0)';
                if (steps[0]) steps[0].setAttribute('data-active', '');
                if (statusSpans[0]) statusSpans[0].setAttribute('data-shown', '');

                steps.forEach((stepEl, idx) => {
                    const delay = 520 + idx * 620;
                    setTimeout(() => {
                        if (idx > 0 && steps[idx - 1]) {
                            steps[idx - 1].removeAttribute('data-active');
                            steps[idx - 1].setAttribute('data-done', '');
                        }
                        stepEl.setAttribute('data-active', '');
                        if (progress) {
                            progress.style.transform = `scaleX(${(idx + 1) / totalSteps})`;
                        }

                        if (idx === totalSteps - 1) {
                            setTimeout(() => {
                                stepEl.removeAttribute('data-active');
                                stepEl.setAttribute('data-done', '');
                                setupCard.setAttribute('data-done', '');
                                if (statusSpans.length >= 2) {
                                    statusSpans[0].removeAttribute('data-shown');
                                    statusSpans[1].setAttribute('data-shown', '');
                                }
                            }, 500);
                        }
                    }, delay);
                });
            };

            setupCard.addEventListener('arc-trigger-setup', () => {
                triggered = false;
                runSetupAnimation();
            });

            if ('IntersectionObserver' in window) {
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            runSetupAnimation();
                            observer.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.35 });
                observer.observe(setupCard);
            } else {
                runSetupAnimation();
            }
        }

        // 2. Segmented Control Switcher (Centered vs Split)
        const switcher = root.querySelector('.arc-cta-switcher');
        if (switcher) {
            const buttons = switcher.querySelectorAll('[data-cta-variant]');
            const panels = root.querySelectorAll('.arc-cta-panel');

            buttons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    const targetVariant = btn.getAttribute('data-cta-variant');
                    if (!targetVariant) return;

                    buttons.forEach((b) => {
                        const active = b === btn;
                        b.setAttribute('aria-pressed', active ? 'true' : 'false');
                        b.classList.toggle('active', active);
                    });

                    panels.forEach((p) => {
                        const isMatch = p.getAttribute('data-panel') === targetVariant;
                        p.setAttribute('data-hidden', isMatch ? 'false' : 'true');
                        if (isMatch) {
                            p.style.opacity = '0';
                            p.style.transform = 'translateY(8px)';
                            requestAnimationFrame(() => {
                                p.style.transition = 'opacity 300ms ease, transform 300ms cubic-bezier(.16, 1, .3, 1)';
                                p.style.opacity = '1';
                                p.style.transform = 'none';
                            });

                            const cardInPanel = p.querySelector('.arc-cta-setup');
                            if (cardInPanel) {
                                cardInPanel.dispatchEvent(new CustomEvent('arc-trigger-setup'));
                            }
                        }
                    });
                });
            });
        }

        // 3. Dismissible Banner
        const dismissBtn = root.querySelector('.arc-cta-dismiss');
        if (dismissBtn) {
            dismissBtn.addEventListener('click', () => {
                const bannerWrap = root.querySelector('.arc-cta-banner-wrap');
                if (bannerWrap) {
                    bannerWrap.style.transition = 'opacity 180ms ease, height 360ms cubic-bezier(.16, 1, .3, 1)';
                    bannerWrap.style.opacity = '0';
                    bannerWrap.style.height = `${bannerWrap.offsetHeight}px`;
                    requestAnimationFrame(() => {
                        bannerWrap.style.height = '0px';
                    });
                }
            });
        }
    });
}

/**
 * Arc UI Site Footer Specification (@uiarc/site-footer)
 * In-place newsletter validation, morphing button, and status indicator.
 */
function initArcSiteFooter() {
    const footers = document.querySelectorAll('.arc-footer');
    if (!footers.length) return;

    const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

    footers.forEach((footer) => {
        const form = footer.querySelector('.arc-footer-newsletter');
        if (!form) return;

        const row = form.querySelector('.arc-footer-newsletter-row');
        const input = form.querySelector('.arc-footer-newsletter-input');
        const btn = form.querySelector('.arc-footer-newsletter-btn');
        const msg = form.querySelector('.arc-footer-message');

        if (!input || !btn || !msg) return;

        let state = 'idle';

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            if (state !== 'idle') return;

            const val = input.value.trim();
            const i18n = getMlbsI18n();
            if (!val) {
                row.setAttribute('data-invalid', 'true');
                msg.setAttribute('data-tone', 'error');
                msg.textContent = i18n.newsletterEmpty || 'Masukkan alamat email Anda';
                input.focus();
                return;
            }

            if (!EMAIL_REGEX.test(val)) {
                row.setAttribute('data-invalid', 'true');
                msg.setAttribute('data-tone', 'error');
                msg.textContent = i18n.newsletterInvalid || 'Format email belum sesuai (contoh: nama@domain.com)';
                input.focus();
                return;
            }

            row.removeAttribute('data-invalid');
            state = 'loading';
            btn.setAttribute('aria-disabled', 'true');
            btn.innerHTML = `
                <svg class="animate-spin" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle><path d="M12 2a10 10 0 0 1 10 10" stroke-linecap="round"></path></svg>
                <span>${mlbsEscHtml(i18n.newsletterLoading || 'Memproses...')}</span>
            `;

            setTimeout(() => {
                const doneI18n = getMlbsI18n();
                state = 'done';
                row.setAttribute('data-done', 'true');
                input.setAttribute('readonly', 'true');
                btn.innerHTML = `
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    <span>${mlbsEscHtml(doneI18n.newsletterDone || 'Terdaftar')}</span>
                `;
                btn.style.background = 'var(--success)';
                msg.setAttribute('data-tone', 'success');
                msg.textContent = (doneI18n.newsletterSuccess || 'Terima kasih! Catatan rilis MultiBasa akan dikirimkan ke :email.').replace(':email', val);
            }, 800);
        });

        input.addEventListener('input', () => {
            if (row.hasAttribute('data-invalid')) {
                row.removeAttribute('data-invalid');
                msg.removeAttribute('data-tone');
                msg.textContent = getMlbsI18n().newsletterHint || 'Satu email saat rilis versi baru. Berhenti berlangganan kapan saja.';
            }
        });
    });
}

// Arc UI Blog Grid Specification (@uiarc/blog-grid)
// Editorial journal index with category filter, pagination, and in-place reader

function initArcFaqSection() {
    const faqRoots = document.querySelectorAll('[data-arc-faq]');
    if (!faqRoots.length) return;

    faqRoots.forEach((root) => {
        const list = root.querySelector('.arc-faq-list');
        if (!list) return;

        const items = Array.from(root.querySelectorAll('.arc-faq-item'));
        const searchInput = root.querySelector('.arc-faq-search-input');
        const countEl = root.querySelector('.arc-faq-result-count');
        const emptyEl = root.querySelector('.arc-faq-empty');
        const clearBtn = root.querySelector('.arc-faq-clear');
        const categoryBtns = Array.from(root.querySelectorAll('.arc-faq-category'));
        const switcherBtns = Array.from(root.querySelectorAll('[data-faq-variant]'));

        const itemData = items.map((el) => {
            const trigger = el.querySelector('.arc-faq-trigger');
            const qSpan = el.querySelector('.arc-faq-question');
            const aP = el.querySelector('.arc-faq-answer');
            const panel = el.querySelector('.arc-faq-panel');
            const category = el.getAttribute('data-category') || (getMlbsI18n().defaultCatGeneral || 'Umum');
            return {
                el,
                trigger,
                qSpan,
                aP,
                panel,
                category,
                rawQ: qSpan ? qSpan.textContent.trim() : '',
                rawA: aP ? aP.textContent.trim() : '',
            };
        });

        function toggleItem(itemObj, forceState) {
            const isCurrentlyOpen = itemObj.el.hasAttribute('data-open');
            const shouldOpen = forceState !== undefined ? forceState : !isCurrentlyOpen;

            if (shouldOpen && !root.hasAttribute('data-multiple')) {
                itemData.forEach((other) => {
                    if (other !== itemObj && other.el.hasAttribute('data-open')) {
                        other.el.removeAttribute('data-open');
                        if (other.trigger) other.trigger.setAttribute('aria-expanded', 'false');
                        const h = other.el.querySelector('.arc-faq-hint');
                        if (h && searchInput && searchInput.value.trim()) h.style.display = 'block';
                    }
                });
            }

            if (shouldOpen) {
                itemObj.el.setAttribute('data-open', '');
                if (itemObj.trigger) itemObj.trigger.setAttribute('aria-expanded', 'true');
                const h = itemObj.el.querySelector('.arc-faq-hint');
                if (h) h.style.display = 'none';
            } else {
                itemObj.el.removeAttribute('data-open');
                if (itemObj.trigger) itemObj.trigger.setAttribute('aria-expanded', 'false');
                const h = itemObj.el.querySelector('.arc-faq-hint');
                if (h && searchInput && searchInput.value.trim()) h.style.display = 'block';
            }
        }

        itemData.forEach((obj) => {
            if (obj.trigger) {
                obj.trigger.addEventListener('click', () => {
                    toggleItem(obj);
                });
            }
        });

        list.addEventListener('keydown', (e) => {
            if (!['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(e.key)) return;
            const visibleTriggers = itemData
                .filter(obj => obj.el.style.display !== 'none' && obj.trigger)
                .map(obj => obj.trigger);
            const index = visibleTriggers.indexOf(document.activeElement);
            if (index < 0) return;
            e.preventDefault();
            let nextIndex = 0;
            if (e.key === 'Home') nextIndex = 0;
            else if (e.key === 'End') nextIndex = visibleTriggers.length - 1;
            else if (e.key === 'ArrowDown') nextIndex = (index + 1) % visibleTriggers.length;
            else if (e.key === 'ArrowUp') nextIndex = (index - 1 + visibleTriggers.length) % visibleTriggers.length;
            visibleTriggers[nextIndex].focus();
        });

        function normalize(str) {
            return (str || '')
                .toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '');
        }

        function highlightMatch(rawText, query) {
            if (!query.trim()) return rawText;
            const needle = query.trim();
            const regex = new RegExp(`(${needle.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi');
            return rawText.replace(regex, '<mark class="arc-faq-mark">$1</mark>');
        }

        function applyFilter() {
            const query = searchInput ? searchInput.value.trim() : '';
            const normalizedQ = normalize(query);
            const activeCategoryBtn = categoryBtns.find(b => b.getAttribute('aria-pressed') === 'true');
            const activeCategory = activeCategoryBtn ? activeCategoryBtn.getAttribute('data-cat') : null;

            let matchCount = 0;

            itemData.forEach((obj) => {
                const matchesCategory = !activeCategory || activeCategory === 'all' || obj.category === activeCategory;
                const matchesQuery = !normalizedQ ||
                    normalize(obj.rawQ).includes(normalizedQ) ||
                    normalize(obj.rawA).includes(normalizedQ);

                const isVisible = matchesCategory && matchesQuery;
                obj.el.style.display = isVisible ? '' : 'none';

                if (isVisible) {
                    matchCount++;
                    if (obj.qSpan) {
                        obj.qSpan.innerHTML = highlightMatch(obj.rawQ, query);
                    }
                    if (obj.aP) {
                        obj.aP.innerHTML = highlightMatch(obj.rawA, query);
                    }

                    let hintEl = obj.el.querySelector('.arc-faq-hint');
                    if (normalizedQ && !normalize(obj.rawQ).includes(normalizedQ) && normalize(obj.rawA).includes(normalizedQ)) {
                        if (!hintEl) {
                            hintEl = document.createElement('p');
                            hintEl.className = 'arc-faq-hint';
                            obj.trigger.insertAdjacentElement('afterend', hintEl);
                        }
                        const pos = normalize(obj.rawA).indexOf(normalizedQ);
                        const start = Math.max(0, obj.rawA.lastIndexOf(' ', Math.max(0, pos - 36)) + 1);
                        const end = Math.min(obj.rawA.length, pos + query.length + 60);
                        const snippetText = (start > 0 ? '…' : '') + obj.rawA.slice(start, end).trim() + (end < obj.rawA.length ? '…' : '');
                        hintEl.innerHTML = highlightMatch(snippetText, query);
                        hintEl.style.display = obj.el.hasAttribute('data-open') ? 'none' : 'block';
                    } else if (hintEl) {
                        hintEl.style.display = 'none';
                    }
                }
            });

            const faqI18n = getMlbsI18n();
            if (countEl) {
                if (normalizedQ) {
                    countEl.textContent = matchCount === 1
                        ? (faqI18n.faqOneFound || '1 jawaban ditemukan')
                        : (faqI18n.faqManyFoundTpl || ':count jawaban ditemukan').replace(':count', String(matchCount));
                } else {
                    countEl.textContent = (faqI18n.faqCountTpl || ':count pertanyaan').replace(':count', String(itemData.length));
                }
            }

            if (emptyEl) {
                emptyEl.style.display = matchCount === 0 ? 'grid' : 'none';
                const emptyText = emptyEl.querySelector('p');
                if (emptyText && normalizedQ) {
                    emptyText.textContent = (faqI18n.faqEmptyTpl || 'Tidak ada jawaban yang memuat ":query".').replace(':query', query);
                }
            }
        }

        if (searchInput) {
            searchInput.addEventListener('input', applyFilter);
        }

        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                if (searchInput) {
                    searchInput.value = '';
                    searchInput.focus();
                }
                applyFilter();
            });
        }

        categoryBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                categoryBtns.forEach(b => b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'));
                applyFilter();
            });
        });

        switcherBtns.forEach((sBtn) => {
            sBtn.addEventListener('click', () => {
                const targetVariant = sBtn.getAttribute('data-faq-variant');
                if (!targetVariant) return;
                switcherBtns.forEach(b => {
                    const active = b === sBtn;
                    b.classList.toggle('active', active);
                    b.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
                root.setAttribute('data-variant', targetVariant);
            });
        });
    });
}

function applyArcTheme(theme, persist = true) {
    const valid = theme === 'light' || theme === 'dark' || theme === 'system' ? theme : 'system';
    const isDark = valid === 'dark' || (valid === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.setAttribute('data-theme', isDark ? 'dark' : 'light');
    document.documentElement.classList.toggle('dark', isDark);
    document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
    if (persist) {
        try {
            localStorage.setItem('theme', valid);
        } catch (e) {
            // storage disabled fallback
        }
    }
    window.dispatchEvent(new CustomEvent('arc-theme-changed', { detail: { theme: valid, isDark } }));
}

function syncArcThemeControls() {
    const themeOrder = ['light', 'dark', 'system'];
    let stored = 'system';
    try {
        const val = localStorage.getItem('theme');
        if (val === 'light' || val === 'dark' || val === 'system') stored = val;
    } catch (e) {}

    const isDark = document.documentElement.getAttribute('data-theme') === 'dark'
        || document.documentElement.classList.contains('dark');
    const i18n = getMlbsI18n();

    document.querySelectorAll('.arc-theme-toggle').forEach((btn) => {
        const label = isDark
            ? (btn.dataset.themeLabelLight || i18n.themeToLight || 'Aktifkan mode terang')
            : (btn.dataset.themeLabelDark || i18n.themeToDark || 'Aktifkan mode gelap');
        btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
        btn.setAttribute('aria-label', label);
        btn.setAttribute('title', label);
    });

    const idx = Math.max(0, themeOrder.indexOf(stored));
    document.querySelectorAll('.arc-um-segments').forEach((segGroup) => {
        const thumb = segGroup.querySelector('.arc-um-thumb');
        if (thumb) {
            thumb.style.setProperty('--index', String(idx));
        }
        segGroup.querySelectorAll('.arc-um-segment').forEach((btn) => {
            btn.setAttribute('aria-checked', btn.dataset.themeValue === stored ? 'true' : 'false');
        });
    });
}

function initArcThemeToggle() {
    document.querySelectorAll('.arc-theme-toggle').forEach(btn => {
        if (btn.dataset.initialized === '1') return;
        btn.dataset.initialized = '1';

        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const currentTheme = document.documentElement.getAttribute('data-theme') || (document.documentElement.classList.contains('dark') ? 'dark' : 'light');
            const nextTheme = currentTheme === 'dark' ? 'light' : 'dark';
            applyArcTheme(nextTheme);
        });
    });

    document.querySelectorAll('[data-arc-theme-segments]').forEach((segGroup) => {
        if (segGroup.dataset.themeSegmentsBound === '1') return;
        segGroup.dataset.themeSegmentsBound = '1';

        const buttons = Array.from(segGroup.querySelectorAll('.arc-um-segment'));
        buttons.forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                applyArcTheme(btn.dataset.themeValue || 'system');
            });
            btn.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
                    e.preventDefault();
                    e.stopPropagation();
                    const curIdx = buttons.indexOf(btn);
                    const delta = e.key === 'ArrowRight' ? 1 : -1;
                    const nextIdx = (curIdx + delta + buttons.length) % buttons.length;
                    const nextBtn = buttons[nextIdx];
                    nextBtn.focus();
                    applyArcTheme(nextBtn.dataset.themeValue || 'system');
                }
            });
        });
    });

    syncArcThemeControls();

    if (window.__arcThemeWatcherBound) return;
    window.__arcThemeWatcherBound = true;

    window.addEventListener('arc-theme-changed', syncArcThemeControls);

    try {
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
            const stored = localStorage.getItem('theme');
            if (!stored || stored === 'system') {
                applyArcTheme('system', false);
            }
        });
    } catch (err) {
        // matchMedia fallback
    }

    window.addEventListener('storage', (e) => {
        if (e.key === 'theme') {
            applyArcTheme(e.newValue || 'system', false);
        }
    });
}

// Arc Locale Dropdown (@uiarc/dropdown-menu pattern with native <a hreflang> anchors)
function initArcLocaleMenus() {
    const roots = document.querySelectorAll('[data-arc-locale-menu]');
    if (!roots.length) return;

    let closeCurrentLocale = null;

    window.addEventListener('arc-close-locale-menus', () => {
        if (closeCurrentLocale) closeCurrentLocale(false);
    });

    roots.forEach((root) => {
        if (root.dataset.localeInitialized === '1') return;
        root.dataset.localeInitialized = '1';

        const trigger = root.querySelector('.arc-locale-trigger');
        const panel = root.querySelector('.arc-locale-panel');
        if (!trigger || !panel) return;

        // Portal dropdown panel to body to escape header backdrop-filter containing block
        if (panel.parentElement !== document.body) {
            document.body.appendChild(panel);
        }

        const items = Array.from(panel.querySelectorAll('.arc-locale-item'));
        let isOpen = false;

        const positionPanel = () => {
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
            panel.hidden = true;
            trigger.setAttribute('data-state', 'closed');
            trigger.setAttribute('aria-expanded', 'false');
            if (closeCurrentLocale === close) closeCurrentLocale = null;
            if (restoreFocus) trigger.focus();
        };

        const open = (focusTarget = 'none') => {
            if (closeCurrentLocale && closeCurrentLocale !== close) {
                closeCurrentLocale(false);
            }
            window.dispatchEvent(new CustomEvent('arc-close-user-menus'));
            window.dispatchEvent(new CustomEvent('arc-close-locale-menus'));
            window.dispatchEvent(new CustomEvent('arc-close-notification-centers'));
            window.dispatchEvent(new CustomEvent('arc-close-locale-menus'));
            closeCurrentLocale = close;
            isOpen = true;

            positionPanel();
            requestAnimationFrame(() => {
                panel.dataset.open = 'true';
            });

            trigger.setAttribute('data-state', 'open');
            trigger.setAttribute('aria-expanded', 'true');

            if (focusTarget === 'first' && items.length) {
                requestAnimationFrame(() => items[0].focus());
            } else if (focusTarget === 'last' && items.length) {
                requestAnimationFrame(() => items[items.length - 1].focus());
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

        panel.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' || e.key === 'Tab') {
                e.preventDefault();
                close(true);
                return;
            }
            if (!items.length) return;
            const cur = items.indexOf(document.activeElement);
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                items[cur < 0 ? 0 : (cur + 1) % items.length].focus();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                items[cur <= 0 ? items.length - 1 : cur - 1].focus();
            } else if (e.key === 'Home') {
                e.preventDefault();
                items[0].focus();
            } else if (e.key === 'End') {
                e.preventDefault();
                items[items.length - 1].focus();
            }
        });

        document.addEventListener('click', (e) => {
            const path = typeof e.composedPath === 'function' ? e.composedPath() : [];
            if (isOpen && !panel.contains(e.target) && !path.includes(panel) && !trigger.contains(e.target)) {
                close(false);
            }
        });

        window.addEventListener('resize', () => {
            if (isOpen) positionPanel();
        }, { passive: true });
    });
}

// Official Arc UI User Menu (@uiarc/user-menu)

window.applyArcTheme = applyArcTheme;

function initPasswordToggles() {
    document.querySelectorAll('[data-pw-toggle]').forEach((btn) => {
        if (btn.dataset.pwToggleBound === 'true') return;
        btn.dataset.pwToggleBound = 'true';
        const targetId = btn.getAttribute('data-pw-toggle');
        const input = targetId ? document.getElementById(targetId) : btn.parentElement?.querySelector('input');
        if (!input) return;

        const eyeOpen = btn.querySelector('.pw-eye-open');
        const eyeClosed = btn.querySelector('.pw-eye-closed');

        btn.addEventListener('click', () => {
            const reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            btn.setAttribute('aria-pressed', reveal ? 'true' : 'false');
            if (eyeOpen) eyeOpen.classList.toggle('hidden', reveal);
            if (eyeClosed) eyeClosed.classList.toggle('hidden', !reveal);
            input.focus({ preventScroll: true });
        });
    });
}

function initAllArcFeatures() {
    initArcThemeToggle();
    initArcSiteHeader();
    initArcLocaleMenus();
    initArcLogoMarquee();
    initArcResizablePanels();
    initArcProductTour();
    initArcQuickLookCards();
    initArcPlanComparison();
    initMobilePricingShowcase();
    initArcCtaSection();
    initArcSiteFooter();
    initArcFaqSection();
    initArcScrollReveal();
    initPasswordToggles();

    // Lazy-load page-specific heavy chunks only when present in the DOM
    if (document.querySelector('[data-arc-user-menu], [data-arc-notification-center], [data-arc-sidebar], [data-arc-sidebar-nav]')) {
        import('./modules/shell-auth').then((mod) => mod.initArcShellAuth());
    }

    if (document.querySelector('.arc-blog-root')) {
        import('./modules/blog-grid').then((mod) => mod.initArcBlogGrid());
    }

    if (document.querySelector('[data-confirm-morph], [data-arc-switch], [data-arc-guide-list], [data-arc-guide-editor], [data-arc-cover-picker], [data-quick-category-box]')) {
        import('./guide-cms').then((mod) => mod.initArcGuideCms());
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAllArcFeatures);
} else {
    initAllArcFeatures();
}

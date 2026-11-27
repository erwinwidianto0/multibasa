import './bootstrap';
import { initArcGuideCms } from './guide-cms';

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
    onScroll();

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
// Ambient drifting organic color points across background canvas
function initArcHeroMesh() {
    const mesh = document.querySelector('.arc-hero-mesh');
    if (!mesh) return;

    const canvas = document.createElement('canvas');
    canvas.className = 'arc-hero-canvas';
    mesh.appendChild(canvas);

    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    let width = 0, height = 0, frameId = 0;

    const resize = () => {
        width = canvas.width = mesh.clientWidth;
        height = canvas.height = mesh.clientHeight;
    };

    window.addEventListener('resize', resize, { passive: true });
    resize();

    // 5 luminescent ambient gradient points (exact @uiarc/hero-section Lumen palette)
    const points = [
        { x: 0.12, y: 0.15, r: 420, color: 'rgba(204, 251, 241, 0.45)', vx: 0.14, vy: 0.11 },
        { x: 0.86, y: 0.18, r: 460, color: 'rgba(224, 242, 254, 0.45)', vx: -0.12, vy: 0.13 },
        { x: 0.50, y: 0.08, r: 380, color: 'rgba(15, 118, 110, 0.16)', vx: 0.10, vy: 0.09 },
        { x: 0.28, y: 0.72, r: 500, color: 'rgba(240, 253, 250, 0.50)', vx: -0.10, vy: -0.12 },
        { x: 0.76, y: 0.68, r: 440, color: 'rgba(238, 242, 255, 0.40)', vx: 0.13, vy: -0.10 }
    ];

    let t = 0;
    const render = () => {
        ctx.clearRect(0, 0, width, height);

        points.forEach((p, i) => {
            const cx = (p.x + Math.sin(t * 0.0008 * p.vx + i) * 0.08) * width;
            const cy = (p.y + Math.cos(t * 0.0008 * p.vy + i) * 0.08) * height;

            const g = ctx.createRadialGradient(cx, cy, 0, cx, cy, p.r);
            g.addColorStop(0, p.color);
            g.addColorStop(1, 'transparent');

            ctx.fillStyle = g;
            ctx.fillRect(0, 0, width, height);
        });

        mesh.dataset.painted = 'true';
        t += 16;
        frameId = requestAnimationFrame(render);
    };

    render();
}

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

    // Reveal footer columns smoothly as well
    const footer = document.querySelector('footer');
    if (footer) {
        const footerInner = footer.querySelector(':scope > div');
        if (footerInner) {
            footerInner.classList.add('arc-reveal');
            footerInner.style.setProperty('--arc-reveal-delay', '60ms');
            candidates.add(footerInner);
        }
    }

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
        }, 1100);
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
            threshold: 0.06,
            rootMargin: '0px 0px -36px 0px',
        }
    );

    targets.forEach((el) => {
        const rect = el.getBoundingClientRect();
        if (rect.top < window.innerHeight * 0.94 && rect.bottom > 0) {
            revealElement(el);
        } else {
            observer.observe(el);
        }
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
    const quickLookBtn = root.querySelector('[data-quicklook-open]');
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

    const syncFromScroll = () => {
        if (!isScrollPinned()) {
            root.style.setProperty('--tour-progress', '1');
            return;
        }
        const rect = track.getBoundingClientRect();
        const stickyTop = 76;
        const travel = Math.max(1, track.offsetHeight - sticky.offsetHeight);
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
        const rect = track.getBoundingClientRect();
        const stickyTop = 76;
        const travel = Math.max(1, track.offsetHeight - sticky.offsetHeight);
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

    window.addEventListener('scroll', requestSync, { passive: true });
    window.addEventListener('resize', requestSync, { passive: true });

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
    syncFromScroll();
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
                li.className = 'flex items-start gap-2.5 text-xs sm:text-sm text-slate-700 leading-relaxed';
                li.innerHTML = '<span class="text-teal-700 font-medium shrink-0 mt-0.5">&#10003;</span>';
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
function initArcBlogGrid() {
    const root = document.querySelector('.arc-blog-root');
    if (!root) return;

    const dataEl = document.getElementById('arcBlogPostsData');
    if (!dataEl) return;

    let posts = [];
    try {
        posts = JSON.parse(dataEl.textContent);
    } catch (e) {
        console.error('Failed to parse blog posts data', e);
        return;
    }

    const indexEl = root.querySelector('.arc-blog-index');
    const readerEl = root.querySelector('.arc-blog-reader');
    const backBtn = root.querySelector('.arc-blog-back');
    const gridContainer = root.querySelector('.arc-blog-grid');
    const featuredContainer = root.querySelector('.arc-blog-featured-slot');
    const emptyEl = root.querySelector('.arc-blog-empty');
    const paginationEl = root.querySelector('.arc-blog-pagination');
    const pageNumbersEl = root.querySelector('.arc-blog-page-numbers');
    const prevBtn = root.querySelector('.arc-blog-page-step[data-step="prev"]');
    const nextBtn = root.querySelector('.arc-blog-page-step[data-step="next"]');
    const filterButtons = root.querySelectorAll('.arc-blog-filter');

    // Reader elements
    const readerCategory = readerEl.querySelector('.arc-blog-meta-category');
    const readerDate = readerEl.querySelector('.arc-blog-meta-date');
    const readerTitle = readerEl.querySelector('.arc-blog-reader-title');
    const readerAvatar = readerEl.querySelector('.arc-blog-avatar');
    const readerAuthor = readerEl.querySelector('.arc-blog-author-name');
    const readerReadTime = readerEl.querySelector('.arc-blog-read-time');
    const readerImgWrap = readerEl.querySelector('.arc-blog-reader-image');
    const readerImg = readerEl.querySelector('.arc-blog-image');
    const readerLead = readerEl.querySelector('.arc-blog-lead');
    const readerBody = readerEl.querySelector('.arc-blog-reader-content');
    const readerBreadcrumbCat = readerEl.querySelector('.arc-breadcrumb-category');
    const readerUpdatedSep = readerEl.querySelector('.arc-blog-meta-updated-sep');
    const readerUpdated = readerEl.querySelector('.arc-blog-meta-updated');
    const defaultDocsTitle = getMlbsI18n().docsDefaultTitle || 'Panduan Instalasi dan Dokumentasi Teknis: MultiBasa';

    // Reader UX Enhancements: Feedback Widget & Image Lightbox
    const feedbackRoot = readerEl.querySelector('[data-feedback-root]');
    const feedbackPrompt = feedbackRoot ? feedbackRoot.querySelector('[data-feedback-prompt]') : null;
    const feedbackThanks = feedbackRoot ? feedbackRoot.querySelector('[data-feedback-thanks]') : null;
    const lightboxEl = document.getElementById('arcImageLightbox');
    const lightboxImg = lightboxEl ? lightboxEl.querySelector('.arc-lightbox-img') : null;
    const lightboxCap = lightboxEl ? lightboxEl.querySelector('.arc-lightbox-caption') : null;
    const lightboxClose = lightboxEl ? lightboxEl.querySelector('.arc-lightbox-close') : null;
    let lightboxOpener = null;

    // Auto Table of Contents Progress elements (@uiarc/toc-progress aesthetic)
    const tocAside = readerEl.querySelector('.arc-blog-toc');
    const tocToggle = tocAside ? tocAside.querySelector('.arc-toc-toggle') : null;
    const tocTimeLeft = tocAside ? tocAside.querySelector('.arc-toc-time-left') : null;
    const tocList = tocAside ? tocAside.querySelector('.arc-toc-list') : null;
    const tocSvg = tocAside ? tocAside.querySelector('.arc-toc-svg') : null;
    const tocTrack = tocAside ? tocAside.querySelector('.arc-toc-track') : null;
    const tocFill = tocAside ? tocAside.querySelector('.arc-toc-fill') : null;
    const tocMarker = tocAside ? tocAside.querySelector('.arc-toc-marker') : null;

    let tocRafId = null;
    let tocScrollHandler = null;
    let tocResizeHandler = null;
    let tocResizeObserver = null;
    let tocState = {
        items: [],
        headings: [],
        headingTops: [],
        articleBottomY: 0,
        readMinutes: 1,
        anchorLengths: [],
        totalPathLen: 0,
        targetLen: 0,
        renderedLen: 0,
        activeIndex: -1,
        lastTimeText: '',
        measureRail: () => {},
        syncTarget: () => {},
        snapToCurrent: () => {},
    };

    // Share & Adjacent Navigation elements
    const shareBtns = readerEl.querySelectorAll('.arc-share-btn');
    const adjacentPrev = readerEl.querySelector('.arc-adjacent-prev');
    const adjacentNext = readerEl.querySelector('.arc-adjacent-next');

    // Related Section elements
    const relatedSection = document.getElementById('related-guides');
    const relatedGrid = relatedSection ? relatedSection.querySelector('.arc-blog-related-grid') : null;
    const relatedHeading = relatedSection ? relatedSection.querySelector('.arc-related-heading') : null;
    const relatedBadge = relatedSection ? relatedSection.querySelector('.arc-related-badge') : null;
    const relatedDesc = relatedSection ? relatedSection.querySelector('.arc-related-description') : null;
    const troubleshootingSection = document.getElementById('troubleshooting-section');

    const allCategoryLabel = getMlbsI18n().allCategory || 'Semua';
    let currentCategory = allCategoryLabel;
    let currentPage = 1;
    const pageSize = 6;
    let lastOpenedPostId = null;

    const initialActiveSlug = (root.getAttribute('data-active-slug') || '').trim();
    const docsBaseUrl = (root.getAttribute('data-docs-base-url') || window.location.pathname).replace(/\/+$/, '');

    const escapeHtml = (val) => String(val ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    function renderCardHtml(post, isFeatured = false) {
        const href = post.url || `${docsBaseUrl}/${encodeURIComponent(post.id)}`;
        return `
            <a class="${isFeatured ? 'arc-blog-featured' : 'arc-blog-card'}" href="${escapeHtml(href)}" data-post-id="${escapeHtml(post.id)}">
                <div class="arc-blog-image-frame">
                    <img class="arc-blog-image" src="${escapeHtml(post.image.src)}" alt="${escapeHtml(post.image.alt)}" loading="${isFeatured ? 'eager' : 'lazy'}">
                </div>
                <div class="arc-blog-card-body">
                    <div class="arc-blog-meta">
                        <span class="arc-blog-meta-category">${escapeHtml(post.category)}</span>
                        <span aria-hidden="true">·</span>
                        <time datetime="${escapeHtml(post.date)}">${escapeHtml(post.formattedDate)}</time>
                    </div>
                    <h3 class="${isFeatured ? 'arc-blog-featured-title' : 'arc-blog-card-title'}">${escapeHtml(post.title)}</h3>
                    <p class="arc-blog-excerpt">${escapeHtml(post.excerpt)}</p>
                    <div class="arc-blog-byline">
                        <img class="arc-blog-avatar" src="${escapeHtml(post.author.avatar)}" alt="" width="26" height="26" loading="lazy">
                        <span class="arc-blog-author-name">${escapeHtml(post.author.name)}</span>
                        <span class="arc-blog-read-time">${escapeHtml(post.readTime)} ${escapeHtml(getMlbsI18n().minRead || 'min baca')}</span>
                    </div>
                </div>
            </a>
        `;
    }

    function updateView() {
        const sorted = [...posts].sort((a, b) => b.date.localeCompare(a.date));
        const filtered = currentCategory === allCategoryLabel 
            ? sorted 
            : sorted.filter(p => p.category.toLowerCase() === currentCategory.toLowerCase());

        const featured = filtered.find(p => p.featured) || (filtered.length > 1 ? filtered[0] : null);
        const rest = featured ? filtered.filter(p => p.id !== featured.id) : filtered;

        const totalPages = Math.max(1, Math.ceil(rest.length / pageSize));
        if (currentPage > totalPages) currentPage = totalPages;

        // Render Featured Slot (only on page 1)
        if (currentPage === 1 && featured) {
            featuredContainer.innerHTML = renderCardHtml(featured, true);
            featuredContainer.style.display = 'block';
        } else {
            featuredContainer.innerHTML = '';
            featuredContainer.style.display = 'none';
        }

        // Render Grid
        const startIndex = (currentPage - 1) * pageSize;
        const pagePosts = rest.slice(startIndex, startIndex + pageSize);

        if (pagePosts.length > 0) {
            gridContainer.innerHTML = pagePosts.map(p => renderCardHtml(p, false)).join('');
            gridContainer.style.display = 'grid';
            emptyEl.style.display = 'none';
        } else if (!featured) {
            gridContainer.innerHTML = '';
            gridContainer.style.display = 'none';
            emptyEl.style.display = 'block';
            emptyEl.textContent = (getMlbsI18n().docsEmptyCategory || 'Belum ada panduan dalam kategori :category.').replace(':category', currentCategory);
        } else {
            gridContainer.innerHTML = '';
            gridContainer.style.display = 'none';
            emptyEl.style.display = 'none';
        }

        // Render Pagination
        if (totalPages > 1) {
            paginationEl.style.display = 'flex';
            prevBtn.disabled = currentPage === 1;
            nextBtn.disabled = currentPage === totalPages;

            let numbersHtml = '';
            for (let i = 1; i <= totalPages; i++) {
                numbersHtml += `
                    <button type="button" class="arc-blog-page-number" ${i === currentPage ? 'aria-current="page"' : ''} data-page="${i}">
                        ${i}
                    </button>
                `;
            }
            pageNumbersEl.innerHTML = numbersHtml;

            pageNumbersEl.querySelectorAll('.arc-blog-page-number').forEach(btn => {
                btn.addEventListener('click', () => {
                    const pg = parseInt(btn.dataset.page, 10);
                    if (pg !== currentPage) {
                        currentPage = pg;
                        updateView();
                        root.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                });
            });
        } else {
            paginationEl.style.display = 'none';
        }

        // Re-attach card click listeners in index view
        indexEl.querySelectorAll('[data-post-id]').forEach(card => {
            card.addEventListener('click', (e) => {
                e.preventDefault();
                const postId = card.getAttribute('data-post-id');
                openReader(postId);
            });
        });
    }

    function resolvePostUrl(post) {
        if (!post) return window.location.href;
        if (post.url && /^https?:\/\//i.test(post.url)) {
            return post.url;
        }
        const rel = post.url || `${docsBaseUrl}/${encodeURIComponent(post.id)}`;
        return window.location.origin + (rel.startsWith('/') ? rel : '/' + rel);
    }

    function openReader(postId, { pushUrl = true, scroll = true, focusBack = true } = {}) {
        const post = posts.find(p => p.id === postId);
        if (!post) return;

        lastOpenedPostId = postId;
        readerCategory.textContent = post.category;
        readerCategory.className = `arc-blog-meta-category arc-category-${post.categoryColor || 'teal'}`;
        const readerI18n = getMlbsI18n();
        if (readerBreadcrumbCat) {
            readerBreadcrumbCat.textContent = post.category || (readerI18n.defaultCatGeneral || 'Umum');
        }
        readerDate.textContent = post.formattedDate;
        readerDate.setAttribute('datetime', post.date);
        if (readerUpdatedSep && readerUpdated) {
            if (post.formattedUpdatedDate) {
                readerUpdated.textContent = (readerI18n.updatedPrefix || 'Diperbarui :date').replace(':date', post.formattedUpdatedDate);
                readerUpdatedSep.style.display = '';
                readerUpdated.style.display = '';
            } else {
                readerUpdated.textContent = '';
                readerUpdatedSep.style.display = 'none';
                readerUpdated.style.display = 'none';
            }
        }
        readerTitle.textContent = post.title;
        readerAvatar.src = post.author.avatar;
        readerAvatar.alt = (post.author && post.author.name) ? post.author.name : (readerI18n.teamAuthorFallback || 'Tim MultiBasa');
        readerAuthor.textContent = post.author.role ? `${post.author.name} · ${post.author.role}` : post.author.name;
        readerReadTime.textContent = `${post.readTime} ${readerI18n.minRead || 'min baca'}`;

        if (readerImgWrap) {
            if (post.image && post.image.src) {
                readerImg.src = post.image.src;
                readerImg.alt = post.image.alt || post.title;
                readerImgWrap.style.display = '';
            } else {
                readerImgWrap.style.display = 'none';
            }
        } else {
            readerImg.src = post.image.src;
            readerImg.alt = post.image.alt;
        }

        readerLead.textContent = post.excerpt;
        readerBody.innerHTML = post.contentHtml;

        enhanceReaderBlocks(post);
        syncFeedbackWidget(post);

        updateShareButtons(post);
        updateAdjacentNav(post);
        updateRelatedPosts(post);

        indexEl.style.display = 'none';
        readerEl.style.display = 'grid';
        renderToc(post);
        if (relatedSection) {
            relatedSection.style.display = 'block';
            relatedSection.querySelectorAll('.arc-reveal, .arc-reveal-stage').forEach((el) => {
                el.classList.add('arc-revealed');
                el.classList.remove('is-visible');
            });
        }
        if (troubleshootingSection) {
            troubleshootingSection.style.display = 'none';
        }

        document.title = `${post.title}: MultiBasa`;
        const canonicalEl = document.querySelector('link[rel="canonical"]');
        if (canonicalEl) {
            canonicalEl.setAttribute('href', resolvePostUrl(post));
        }

        if (pushUrl) {
            const targetUrl = post.url || `${docsBaseUrl}/${encodeURIComponent(postId)}`;
            if (window.location.href !== targetUrl) {
                try {
                    history.pushState({ guideSlug: postId }, '', targetUrl);
                } catch {
                    window.location.hash = `#${postId}`;
                }
            }
        }

        if (focusBack) {
            backBtn.focus({ preventScroll: !scroll });
        }
        if (scroll) {
            readerEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    function copyTextToClipboard(text, onDone) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(() => onDone && onDone()).catch(() => fallbackCopy(text, onDone));
            return;
        }
        fallbackCopy(text, onDone);
    }

    function fallbackCopy(text, onDone) {
        const temp = document.createElement('textarea');
        temp.value = text;
        temp.setAttribute('readonly', '');
        temp.style.position = 'fixed';
        temp.style.opacity = '0';
        document.body.appendChild(temp);
        temp.select();
        try {
            document.execCommand('copy');
        } catch {
            // Ignore restricted clipboard failures
        }
        document.body.removeChild(temp);
        if (onDone) onDone();
    }

    function openImageLightbox(imgEl) {
        if (!lightboxEl || !lightboxImg || !imgEl || !imgEl.src) return;
        lightboxOpener = imgEl;
        lightboxImg.src = imgEl.src;
        lightboxImg.alt = imgEl.alt || 'Pratinjau gambar panduan';
        const figure = imgEl.closest('figure');
        const capText = figure ? figure.querySelector('figcaption')?.textContent?.trim() : '';
        if (lightboxCap) {
            if (capText) {
                lightboxCap.textContent = capText;
                lightboxCap.hidden = false;
            } else {
                lightboxCap.textContent = '';
                lightboxCap.hidden = true;
            }
        }
        lightboxEl.hidden = false;
        if (lightboxClose) lightboxClose.focus();
    }

    function closeImageLightbox() {
        if (!lightboxEl || lightboxEl.hidden) return;
        lightboxEl.hidden = true;
        if (lightboxImg) lightboxImg.src = '';
        if (lightboxOpener && typeof lightboxOpener.focus === 'function') {
            lightboxOpener.focus({ preventScroll: true });
        }
        lightboxOpener = null;
    }

    if (lightboxEl && !lightboxEl.dataset.bound) {
        lightboxEl.dataset.bound = '1';
        lightboxClose?.addEventListener('click', closeImageLightbox);
        lightboxEl.addEventListener('click', (e) => {
            if (e.target === lightboxEl) closeImageLightbox();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !lightboxEl.hidden) {
                closeImageLightbox();
            }
        });
    }

    function renderFeedbackResult(vote) {
        if (!feedbackRoot || !feedbackPrompt || !feedbackThanks) return;
        const i18n = getMlbsI18n();
        const fallbackContact = i18n.locale === 'en' ? '/en/contact' : '/kontak';
        const contactUrl = feedbackRoot.getAttribute('data-contact-url') || fallbackContact;
        feedbackPrompt.hidden = true;
        feedbackThanks.hidden = false;
        if (vote === 'yes') {
            feedbackThanks.textContent = i18n.feedbackThanks || 'Terima kasih atas masukan Anda! Senang panduan ini dapat membantu.';
        } else {
            const prefix = i18n.feedbackNoPrefix || 'Terima kasih atas masukannya. Masih mengalami kendala?';
            const linkLabel = i18n.feedbackSupportLink || 'Hubungi tim teknis kami';
            const suffix = i18n.feedbackNoSuffix || 'untuk bantuan langsung.';
            feedbackThanks.innerHTML = `${escapeHtml(prefix)} <a href="${escapeHtml(contactUrl)}">${escapeHtml(linkLabel)}</a> ${escapeHtml(suffix)}`;
        }
    }

    function syncFeedbackWidget(post) {
        if (!feedbackRoot || !feedbackPrompt || !feedbackThanks || !post) return;
        let saved = null;
        try {
            saved = localStorage.getItem(`mlbs_guide_feedback_${post.id}`);
        } catch {
            saved = null;
        }
        if (saved === 'yes' || saved === 'no') {
            renderFeedbackResult(saved);
        } else {
            feedbackPrompt.hidden = false;
            feedbackThanks.hidden = true;
            feedbackThanks.textContent = '';
        }
    }

    if (feedbackRoot && !feedbackRoot.dataset.bound) {
        feedbackRoot.dataset.bound = '1';
        feedbackRoot.querySelectorAll('[data-feedback-vote]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const vote = btn.getAttribute('data-feedback-vote');
                if (!vote) return;
                const activeSlug = lastOpenedPostId || initialActiveSlug || '';
                if (activeSlug) {
                    try {
                        localStorage.setItem(`mlbs_guide_feedback_${activeSlug}`, vote);
                    } catch {
                        // Ignore storage quota errors
                    }
                }
                renderFeedbackResult(vote);
            });
        });
    }

    function enhanceReaderBlocks(post) {
        if (!readerBody) return;

        // 1. Interactive checklist clicking
        readerBody.querySelectorAll('.arc-checklist-item').forEach((item) => {
            item.style.cursor = 'pointer';
            item.addEventListener('click', () => {
                const isChecked = item.getAttribute('data-checked') === 'true';
                item.setAttribute('data-checked', isChecked ? 'false' : 'true');
            });
        });

        // 2. 1-Click Copy Button on <pre> code blocks
        readerBody.querySelectorAll('pre').forEach((pre) => {
            if (pre.parentElement && pre.parentElement.classList.contains('arc-code-block-wrap')) return;
            const wrap = document.createElement('div');
            wrap.className = 'arc-code-block-wrap';
            pre.parentNode.insertBefore(wrap, pre);
            wrap.appendChild(pre);

            const copyI18n = getMlbsI18n();
            const copyLabel = copyI18n.copyBtn || 'Salin';
            const copiedLabel = copyI18n.copiedBtn || '✓ Tersalin';
            const copyBtn = document.createElement('button');
            copyBtn.type = 'button';
            copyBtn.className = 'arc-code-copy-btn';
            copyBtn.setAttribute('aria-label', copyI18n.copyCodeAria || 'Salin kode');
            copyBtn.textContent = copyLabel;
            copyBtn.addEventListener('click', () => {
                const codeText = pre.querySelector('code')?.textContent ?? pre.textContent ?? '';
                copyTextToClipboard(codeText, () => {
                    copyBtn.classList.add('is-copied');
                    copyBtn.textContent = copiedLabel;
                    setTimeout(() => {
                        copyBtn.classList.remove('is-copied');
                        copyBtn.textContent = copyLabel;
                    }, 2000);
                });
            });
            wrap.appendChild(copyBtn);
        });

        // 3. Heading hover copy-link anchor (#)
        readerBody.querySelectorAll('h2[id], h3[id], h4[id]').forEach((h) => {
            if (h.querySelector('.arc-heading-anchor')) return;
            const anchorI18n = getMlbsI18n();
            const anchorBtn = document.createElement('button');
            anchorBtn.type = 'button';
            anchorBtn.className = 'arc-heading-anchor';
            anchorBtn.setAttribute('aria-label', anchorI18n.copySectionAria || 'Salin tautan bagian ini');
            anchorBtn.setAttribute('title', anchorI18n.copySectionAria || 'Salin tautan bagian ini');
            anchorBtn.textContent = '#';
            anchorBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                const fullUrl = `${resolvePostUrl(post)}#${h.id}`;
                try {
                    history.replaceState(history.state, '', `#${h.id}`);
                } catch {
                    // Ignore replaceState restrictions
                }
                setActiveTocLink(h.id);
                copyTextToClipboard(fullUrl, () => {
                    anchorBtn.classList.add('is-copied');
                    anchorBtn.textContent = '✓';
                    setTimeout(() => {
                        anchorBtn.classList.remove('is-copied');
                        anchorBtn.textContent = '#';
                    }, 1800);
                });
            });
            h.appendChild(anchorBtn);
        });

        // 4. Inline Image Lightbox Zoom
        readerBody.querySelectorAll('img').forEach((img) => {
            if (img.dataset.lightboxBound) return;
            img.dataset.lightboxBound = '1';
            img.setAttribute('tabindex', '0');
            img.addEventListener('click', () => openImageLightbox(img));
            img.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    openImageLightbox(img);
                }
            });
        });
    }

    function teardownTocObservers() {
        if (tocRafId !== null) {
            cancelAnimationFrame(tocRafId);
            tocRafId = null;
        }
        if (tocResizeObserver) {
            tocResizeObserver.disconnect();
            tocResizeObserver = null;
        }
        if (tocScrollHandler) {
            window.removeEventListener('scroll', tocScrollHandler);
            tocScrollHandler = null;
        }
        if (tocResizeHandler) {
            window.removeEventListener('resize', tocResizeHandler);
            tocResizeHandler = null;
        }
    }

    function applyActiveTocState(activeIdx) {
        if (!tocList) return;
        const links = Array.from(tocList.querySelectorAll('.arc-toc-link'));
        links.forEach((link, idx) => {
            const isActive = idx === activeIdx;
            const isRead = idx < activeIdx;
            const isUpcoming = idx > activeIdx;
            link.classList.toggle('is-active', isActive);
            link.classList.toggle('is-read', isRead);
            link.classList.toggle('is-upcoming', isUpcoming);
            if (isActive) {
                link.setAttribute('aria-current', 'location');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    }

    function setActiveTocLink(targetId) {
        if (!tocList) return;
        const idx = tocState.items.findIndex((item) => item.id === targetId);
        if (idx !== -1) {
            tocState.activeIndex = idx;
            applyActiveTocState(idx);
            if (tocState.anchorLengths[idx] !== undefined) {
                tocState.targetLen = tocState.anchorLengths[idx];
            }
        }
    }

    function buildBentRailPath(rowSpecs) {
        if (!rowSpecs.length) return '';
        const first = rowSpecs[0];
        const last = rowSpecs[rowSpecs.length - 1];
        const yStart = first.top + 8;
        const yEnd = Math.max(yStart + 12, last.bottom - 8);
        let d = `M ${first.x} ${yStart.toFixed(1)}`;

        for (let i = 0; i < rowSpecs.length - 1; i++) {
            const cur = rowSpecs[i];
            const nxt = rowSpecs[i + 1];
            if (cur.x !== nxt.x) {
                const seamY = (cur.bottom + nxt.top) * 0.5;
                const halfSpan = Math.min(7, Math.max(4, (nxt.bottom - cur.top) * 0.16));
                const bendStart = seamY - halfSpan;
                const bendEnd = seamY + halfSpan;
                d += ` L ${cur.x} ${bendStart.toFixed(1)}`;
                d += ` C ${cur.x} ${seamY.toFixed(1)} ${nxt.x} ${seamY.toFixed(1)} ${nxt.x} ${bendEnd.toFixed(1)}`;
            }
        }

        d += ` L ${last.x} ${yEnd.toFixed(1)}`;
        return d;
    }

    function initTocScrollSpy(items, readMinutes) {
        teardownTocObservers();
        if (!items.length || !readerBody) return;

        const headings = items
            .map((item) => document.getElementById(item.id))
            .filter((el) => el && readerBody.contains(el));

        if (!headings.length) return;

        const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const tocOffset = 92;

        tocState.items = items;
        tocState.headings = headings;
        tocState.readMinutes = Math.max(1, Number(readMinutes) || 1);
        tocState.activeIndex = -1;
        tocState.lastTimeText = '';

        const updateTimeLeftDisplay = (overallPct) => {
            if (!tocTimeLeft) return;
            const tocI18n = getMlbsI18n();
            const finished = overallPct >= 0.96;
            const minsLeft = Math.max(1, Math.ceil(tocState.readMinutes * (1 - overallPct)));
            const key = finished ? 'finished' : `${minsLeft} ${tocI18n.minLeftSuffix || 'mnt tersisa'}`;
            if (key === tocState.lastTimeText) return;
            tocState.lastTimeText = key;

            if (finished) {
                tocTimeLeft.setAttribute('data-state', 'finished');
                tocTimeLeft.innerHTML = `<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg><span>${escapeHtml(tocI18n.doneLabel || 'Selesai')}</span>`;
            } else {
                tocTimeLeft.setAttribute('data-state', 'reading');
                tocTimeLeft.textContent = key;
            }
        };

        const measureHeadingTops = () => {
            tocState.headingTops = headings.map((el) => el.getBoundingClientRect().top + window.scrollY);
            const bodyRect = readerBody.getBoundingClientRect();
            tocState.articleBottomY = bodyRect.bottom + window.scrollY;
        };

        const measureRailGeometry = () => {
            if (!tocList || !tocSvg || !tocTrack || !tocFill || !tocMarker) return;
            if (tocList.offsetHeight === 0) return;

            const listItems = Array.from(tocList.querySelectorAll('.arc-toc-item'));
            if (!listItems.length) return;

            const laneX = (depth) => 6 + Math.max(0, Math.min(2, depth)) * 12;
            const rowSpecs = listItems.map((li) => {
                const depth = parseInt(li.getAttribute('data-depth') || '0', 10);
                return {
                    top: li.offsetTop,
                    bottom: li.offsetTop + li.offsetHeight,
                    midY: li.offsetTop + li.offsetHeight * 0.5,
                    x: laneX(depth),
                };
            });

            const totalH = Math.ceil(tocList.offsetHeight);
            const d = buildBentRailPath(rowSpecs);
            if (!d) return;

            tocSvg.setAttribute('height', String(totalH));
            tocSvg.setAttribute('viewBox', `0 0 38 ${totalH}`);
            tocTrack.setAttribute('d', d);
            tocFill.setAttribute('d', d);

            let totalLen = 0;
            try {
                totalLen = tocFill.getTotalLength();
            } catch {
                totalLen = 0;
            }

            if (totalLen <= 0) return;

            tocState.totalPathLen = totalLen;
            tocFill.style.strokeDasharray = `${totalLen} ${totalLen}`;

            // Map each heading row's midY to exact path length via monotonic binary search
            tocState.anchorLengths = rowSpecs.map((row) => {
                let lo = 0;
                let hi = totalLen;
                for (let step = 0; step < 14; step++) {
                    const mid = (lo + hi) * 0.5;
                    const pt = tocFill.getPointAtLength(mid);
                    if (pt.y < row.midY) {
                        lo = mid;
                    } else {
                        hi = mid;
                    }
                }
                return (lo + hi) * 0.5;
            });
        };

        const renderSvgFrame = (len) => {
            if (!tocFill || !tocMarker || tocState.totalPathLen <= 0) return;
            const clamped = Math.max(0, Math.min(tocState.totalPathLen, len));
            tocFill.style.strokeDashoffset = String(Math.max(0, tocState.totalPathLen - clamped));
            try {
                const pt = tocFill.getPointAtLength(clamped);
                tocMarker.setAttribute('cx', pt.x.toFixed(1));
                tocMarker.setAttribute('cy', pt.y.toFixed(1));
                tocMarker.style.opacity = '1';
            } catch {
                // Ignore SVG point lookup issues in detached DOM states
            }
        };

        const runDampedRaf = () => {
            const diff = tocState.targetLen - tocState.renderedLen;
            if (prefersReduced || Math.abs(diff) < 0.35) {
                tocState.renderedLen = tocState.targetLen;
                renderSvgFrame(tocState.renderedLen);
                tocRafId = null;
                return;
            }
            tocState.renderedLen += diff * 0.24;
            renderSvgFrame(tocState.renderedLen);
            tocRafId = requestAnimationFrame(runDampedRaf);
        };

        const computeScrollReadingState = () => {
            const tops = tocState.headingTops;
            if (!tops.length) return;

            const scrollY = window.scrollY;
            const firstTop = tops[0];
            const articleEndY = Math.max(tops[tops.length - 1] + 120, tocState.articleBottomY);
            const effectiveBottomReach = scrollY + window.innerHeight - 36;
            const endBlend = Math.max(0, Math.min(1, (effectiveBottomReach - (articleEndY - 220)) / 220));
            const readingY = (scrollY + tocOffset) * (1 - endBlend) + effectiveBottomReach * endBlend;

            let secIdx = 0;
            let secFrac = 0;

            if (readingY <= firstTop) {
                secIdx = 0;
                secFrac = 0;
            } else if (readingY >= articleEndY) {
                secIdx = tops.length - 1;
                secFrac = 1;
            } else {
                for (let i = 0; i < tops.length; i++) {
                    const nextBoundary = (i < tops.length - 1) ? tops[i + 1] : articleEndY;
                    if (readingY >= tops[i] && readingY < nextBoundary) {
                        secIdx = i;
                        secFrac = Math.max(0, Math.min(1, (readingY - tops[i]) / Math.max(1, nextBoundary - tops[i])));
                        break;
                    }
                    secIdx = i;
                    secFrac = 1;
                }
            }

            if (secIdx !== tocState.activeIndex) {
                tocState.activeIndex = secIdx;
                applyActiveTocState(secIdx);
            }

            const overallPct = Math.max(0, Math.min(1, (secIdx + secFrac) / Math.max(1, tops.length)));
            updateTimeLeftDisplay(overallPct);

            if (tocState.totalPathLen > 0 && tocState.anchorLengths.length === tops.length) {
                const startLen = tocState.anchorLengths[secIdx];
                const endLen = (secIdx < tops.length - 1)
                    ? tocState.anchorLengths[secIdx + 1]
                    : tocState.totalPathLen;
                tocState.targetLen = startLen + (endLen - startLen) * secFrac;
                if (tocRafId === null) {
                    tocRafId = requestAnimationFrame(runDampedRaf);
                }
            }
        };

        tocState.measureRail = measureRailGeometry;
        tocState.syncTarget = computeScrollReadingState;
        tocState.snapToCurrent = () => {
            measureHeadingTops();
            measureRailGeometry();
            computeScrollReadingState();
            tocState.renderedLen = tocState.targetLen;
            renderSvgFrame(tocState.renderedLen);
        };

        tocState.snapToCurrent();
        requestAnimationFrame(() => tocState.snapToCurrent());

        tocScrollHandler = () => {
            computeScrollReadingState();
        };
        window.addEventListener('scroll', tocScrollHandler, { passive: true });

        tocResizeHandler = () => {
            tocState.snapToCurrent();
        };
        window.addEventListener('resize', tocResizeHandler, { passive: true });

        if ('ResizeObserver' in window) {
            tocResizeObserver = new ResizeObserver(() => {
                measureHeadingTops();
                measureRailGeometry();
                computeScrollReadingState();
            });
            tocResizeObserver.observe(readerBody);
            if (tocList) tocResizeObserver.observe(tocList);
        }
    }

    function extractDomFallbackToc() {
        if (!readerBody) return [];
        const nodes = Array.from(readerBody.querySelectorAll('h2[id], h3[id], h4[id]'))
            .filter((el) => el.textContent.trim() !== '');
        if (nodes.length < 2) return [];
        const levels = nodes.map((el) => parseInt(el.tagName.slice(1), 10));
        const minLevel = Math.min(...levels);
        return nodes.map((el, idx) => ({
            id: el.id,
            text: el.textContent.trim().replace(/\s+/g, ' '),
            level: levels[idx],
            depth: Math.max(0, Math.min(2, levels[idx] - minLevel)),
        }));
    }

    function renderToc(post) {
        if (!tocAside || !tocList) return;
        const rawItems = Array.isArray(post.toc) && post.toc.length > 0 ? post.toc : extractDomFallbackToc();
        const readMins = Math.max(1, Number(post.readTime) || 1);
        tocAside.setAttribute('data-read-time', String(readMins));

        if (rawItems.length < 2) {
            teardownTocObservers();
            readerEl.classList.remove('has-toc');
            tocAside.style.display = 'none';
            tocAside.classList.remove('is-open');
            if (tocToggle) tocToggle.setAttribute('aria-expanded', 'false');
            tocList.innerHTML = '';
            if (tocMarker) tocMarker.style.opacity = '0';
            if (tocTrack) tocTrack.setAttribute('d', '');
            if (tocFill) tocFill.setAttribute('d', '');
            return;
        }

        readerEl.classList.add('has-toc');
        tocAside.style.display = '';
        tocAside.classList.remove('is-open');
        if (tocToggle) tocToggle.setAttribute('aria-expanded', 'false');

        if (tocTimeLeft) {
            tocTimeLeft.setAttribute('data-state', 'reading');
            tocTimeLeft.textContent = `${readMins} ${getMlbsI18n().minLeftSuffix || 'mnt tersisa'}`;
        }

        tocList.innerHTML = rawItems.map((item, idx) => {
            const depth = Math.max(0, Math.min(2, Number(item.depth) || 0));
            return `
                <li class="arc-toc-item arc-toc-depth-${depth}" data-depth="${depth}">
                    <a class="arc-toc-link ${idx === 0 ? 'is-active' : 'is-upcoming'}"
                       href="#${escapeHtml(item.id)}"
                       data-toc-target="${escapeHtml(item.id)}"${idx === 0 ? ' aria-current="location"' : ''}>${escapeHtml(item.text)}</a>
                </li>
            `;
        }).join('');

        initTocScrollSpy(rawItems, readMins);
    }

    function closeReader({ pushUrl = true } = {}) {
        teardownTocObservers();
        readerEl.classList.remove('has-toc');
        if (tocAside) {
            tocAside.style.display = 'none';
            tocAside.classList.remove('is-open');
            if (tocToggle) tocToggle.setAttribute('aria-expanded', 'false');
        }
        if (tocMarker) tocMarker.style.opacity = '0';

        readerEl.style.display = 'none';
        indexEl.style.display = 'grid';
        if (relatedSection) {
            relatedSection.style.display = 'none';
        }
        if (troubleshootingSection) {
            troubleshootingSection.style.display = 'block';
        }

        document.title = defaultDocsTitle;
        const canonicalEl = document.querySelector('link[rel="canonical"]');
        if (canonicalEl) {
            const absDocs = /^https?:\/\//i.test(docsBaseUrl)
                ? docsBaseUrl
                : window.location.origin + (docsBaseUrl.startsWith('/') ? docsBaseUrl : '/' + docsBaseUrl);
            canonicalEl.setAttribute('href', absDocs);
        }

        updateRelatedPosts(null);

        if (pushUrl) {
            try {
                history.pushState({ guideSlug: null }, '', docsBaseUrl);
            } catch {
                if (window.location.hash) {
                    history.pushState(null, '', window.location.pathname + window.location.search);
                }
            }
        }

        if (lastOpenedPostId) {
            const card = root.querySelector(`[data-post-id="${CSS.escape(lastOpenedPostId)}"]`);
            if (card) {
                card.focus({ preventScroll: true });
                card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }
    }

    function updateShareButtons(post) {
        if (!shareBtns.length) return;
        const postUrl = resolvePostUrl(post);
        const postTitle = post.title;

        shareBtns.forEach((btn) => {
            btn.setAttribute('data-url', postUrl);
            btn.setAttribute('data-title', postTitle);
        });
    }

    function updateAdjacentNav(post) {
        const currentIndex = posts.findIndex(p => p.id === post.id);
        const prevPost = (currentIndex > 0) ? posts[currentIndex - 1] : null;
        const nextPost = (currentIndex !== -1 && currentIndex < posts.length - 1) ? posts[currentIndex + 1] : null;

        const navI18n = getMlbsI18n();
        const minReadSuffix = navI18n.minRead || 'min baca';
        if (adjacentPrev) {
            const titleEl = adjacentPrev.querySelector('.arc-adjacent-title');
            const metaEl = adjacentPrev.querySelector('.arc-adjacent-meta');
            if (prevPost) {
                adjacentPrev.classList.remove('arc-adjacent-disabled');
                adjacentPrev.setAttribute('data-post-id', prevPost.id);
                adjacentPrev.href = prevPost.url || `${docsBaseUrl}/${encodeURIComponent(prevPost.id)}`;
                if (titleEl) titleEl.textContent = prevPost.title;
                if (metaEl) metaEl.textContent = `${prevPost.category} · ${prevPost.readTime} ${minReadSuffix}`;
            } else {
                adjacentPrev.classList.add('arc-adjacent-disabled');
                adjacentPrev.removeAttribute('data-post-id');
                adjacentPrev.href = '#';
                if (titleEl) titleEl.textContent = navI18n.noPrevGuide || 'Tidak ada panduan sebelumnya';
                if (metaEl) metaEl.textContent = '';
            }
        }

        if (adjacentNext) {
            const titleEl = adjacentNext.querySelector('.arc-adjacent-title');
            const metaEl = adjacentNext.querySelector('.arc-adjacent-meta');
            if (nextPost) {
                adjacentNext.classList.remove('arc-adjacent-disabled');
                adjacentNext.setAttribute('data-post-id', nextPost.id);
                adjacentNext.href = nextPost.url || `${docsBaseUrl}/${encodeURIComponent(nextPost.id)}`;
                if (titleEl) titleEl.textContent = nextPost.title;
                if (metaEl) metaEl.textContent = `${nextPost.category} · ${nextPost.readTime} ${minReadSuffix}`;
            } else {
                adjacentNext.classList.add('arc-adjacent-disabled');
                adjacentNext.removeAttribute('data-post-id');
                adjacentNext.href = '#';
                if (titleEl) titleEl.textContent = navI18n.noNextGuide || 'Tidak ada panduan berikutnya';
                if (metaEl) metaEl.textContent = '';
            }
        }
    }

    function updateRelatedPosts(post) {
        if (!relatedSection || !relatedGrid) return;
        const relI18n = getMlbsI18n();

        let related = [];
        if (post) {
            const otherPosts = posts.filter(p => p.id !== post.id);
            const sameCat = otherPosts.filter(p => p.category.toLowerCase() === post.category.toLowerCase());
            const otherCat = otherPosts.filter(p => p.category.toLowerCase() !== post.category.toLowerCase());
            related = [...sameCat, ...otherCat].slice(0, 3);

            if (relatedHeading) relatedHeading.textContent = relI18n.relatedHeading || 'Panduan Terkait';
            if (relatedBadge) relatedBadge.textContent = relI18n.relatedBadge || 'Rekomendasi Terkait';
            if (relatedDesc) relatedDesc.textContent = (relI18n.relatedDescTpl || 'Pelajari topik dan panduan lainnya seputar :category serta optimasi MultiBasa.').replace(':category', post.category);
        } else {
            related = posts.slice(0, 3);
            if (relatedHeading) relatedHeading.textContent = relI18n.recHeading || 'Panduan Pilihan & Rekomendasi';
            if (relatedBadge) relatedBadge.textContent = relI18n.recBadge || 'Topik Pilihan';
            if (relatedDesc) relatedDesc.textContent = relI18n.recDesc || 'Pelajari dokumentasi teknis pilihan dari tim pengembang MultiBasa.';
        }

        if (related.length > 0) {
            relatedGrid.innerHTML = related.map(p => renderCardHtml(p, false)).join('');
        } else {
            relatedGrid.innerHTML = `<p class="text-sm text-slate-500 col-span-3">${escapeHtml(relI18n.noRelatedGuides || 'Belum ada panduan terkait lainnya.')}</p>`;
        }
    }

    // Filter Buttons click
    filterButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            filterButtons.forEach(b => {
                b.setAttribute('aria-pressed', 'false');
            });
            btn.setAttribute('aria-pressed', 'true');
            currentCategory = btn.getAttribute('data-category');
            currentPage = 1;
            updateView();
        });
    });

    // Pagination Steps
    if (prevBtn) {
        prevBtn.addEventListener('click', () => {
            if (currentPage > 1) {
                currentPage--;
                updateView();
                root.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    }
    if (nextBtn) {
        nextBtn.addEventListener('click', () => {
            currentPage++;
            updateView();
            root.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }

    // Back Buttons in Reader (Top and Bottom)
    root.querySelectorAll('.arc-blog-back').forEach((btn) => {
        btn.addEventListener('click', closeReader);
    });

    // Social Share buttons
    shareBtns.forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const platform = btn.getAttribute('data-platform');
            const url = btn.getAttribute('data-url') || window.location.href;
            const title = btn.getAttribute('data-title') || document.title;

            if (platform === 'whatsapp') {
                window.open(`https://api.whatsapp.com/send?text=${encodeURIComponent(title + ' - ' + url)}`, '_blank', 'noopener,noreferrer');
            } else if (platform === 'x') {
                window.open(`https://twitter.com/intent/tweet?text=${encodeURIComponent(title)}&url=${encodeURIComponent(url)}`, '_blank', 'noopener,noreferrer');
            } else if (platform === 'facebook') {
                window.open(`https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(url)}`, '_blank', 'noopener,noreferrer');
            } else if (platform === 'linkedin') {
                window.open(`https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(url)}`, '_blank', 'noopener,noreferrer');
            } else if (platform === 'telegram') {
                window.open(`https://t.me/share/url?url=${encodeURIComponent(url)}&text=${encodeURIComponent(title)}`, '_blank', 'noopener,noreferrer');
            } else if (platform === 'copy') {
                const shareI18n = getMlbsI18n();
                const copyTextEl = btn.querySelector('.arc-share-copy-text');
                const origText = copyTextEl ? copyTextEl.textContent : (shareI18n.copyLinkBtn || 'Salin Tautan');
                copyTextToClipboard(url, () => {
                    btn.classList.add('arc-share-copied');
                    if (copyTextEl) copyTextEl.textContent = shareI18n.copiedLinkBtn || '✓ Tersalin!';
                    setTimeout(() => {
                        btn.classList.remove('arc-share-copied');
                        if (copyTextEl) copyTextEl.textContent = origText;
                    }, 2000);
                });
            }
        });
    });

    // Adjacent Nav cards
    [adjacentPrev, adjacentNext].forEach((card) => {
        if (!card) return;
        card.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (card.classList.contains('arc-adjacent-disabled')) {
                return;
            }
            const targetId = card.getAttribute('data-post-id');
            if (!targetId) return;
            openReader(targetId, { scroll: true, pushUrl: true });
        });
    });

    // Delegated click handler on Related Posts cards
    if (relatedGrid) {
        relatedGrid.addEventListener('click', (e) => {
            const card = e.target.closest('[data-post-id]');
            if (!card || !relatedGrid.contains(card)) return;
            e.preventDefault();
            e.stopPropagation();
            const id = card.getAttribute('data-post-id');
            if (id) {
                openReader(id, { scroll: true, pushUrl: true });
            }
        });
    }

    // Auto TOC mobile collapsible toggle (re-measures SVG bent rail when expanded)
    if (tocToggle && tocAside) {
        tocToggle.addEventListener('click', () => {
            if (window.innerWidth >= 1080) return;
            const willOpen = !tocAside.classList.contains('is-open');
            tocAside.classList.toggle('is-open', willOpen);
            tocToggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            if (willOpen) {
                requestAnimationFrame(() => tocState.snapToCurrent());
            }
        });
    }

    // Auto TOC smooth anchor scroll + history.replaceState + accessible focus + mobile auto-close
    if (tocList) {
        tocList.addEventListener('click', (e) => {
            const link = e.target.closest('.arc-toc-link');
            if (!link || !tocList.contains(link)) return;
            const targetId = link.getAttribute('data-toc-target');
            if (!targetId) return;
            const targetEl = document.getElementById(targetId);
            if (!targetEl) return;

            e.preventDefault();
            const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            targetEl.scrollIntoView({ behavior: prefersReduced ? 'auto' : 'smooth', block: 'start' });
            setActiveTocLink(targetId);

            if (!targetEl.hasAttribute('tabindex')) {
                targetEl.setAttribute('tabindex', '-1');
            }
            targetEl.focus({ preventScroll: true });

            try {
                history.replaceState(history.state, '', `#${targetId}`);
            } catch {
                // Ignore replaceState failures in restricted contexts
            }

            if (window.innerWidth < 1080 && tocAside) {
                tocAside.classList.remove('is-open');
                if (tocToggle) tocToggle.setAttribute('aria-expanded', 'false');
            }
        });

        tocList.addEventListener('keydown', (e) => {
            const links = Array.from(tocList.querySelectorAll('.arc-toc-link'));
            if (!links.length) return;
            const idx = links.indexOf(document.activeElement);
            if (idx === -1) return;

            let nextIdx = -1;
            if (e.key === 'ArrowDown') {
                nextIdx = (idx + 1) % links.length;
            } else if (e.key === 'ArrowUp') {
                nextIdx = (idx - 1 + links.length) % links.length;
            } else if (e.key === 'Home') {
                nextIdx = 0;
            } else if (e.key === 'End') {
                nextIdx = links.length - 1;
            }

            if (nextIdx !== -1) {
                e.preventDefault();
                links[nextIdx].focus();
            }
        });
    }

    // Handle initial path/hash routing & popstate (supporting #section-anchor deep links)
    function resolveCurrentSlugFromUrl() {
        const match = window.location.pathname.match(/\/panduan\/([a-z0-9-]+)\/?$/i);
        if (match && match[1]) return match[1];

        const hash = window.location.hash.replace(/^#/, '').trim();
        if (hash && posts.some(p => p.id === hash)) return hash;

        return '';
    }

    function checkRoute({ initial = false } = {}) {
        const slug = (initial && initialActiveSlug) ? initialActiveSlug : resolveCurrentSlugFromUrl();
        if (slug) {
            const match = posts.find(p => p.id === slug);
            if (match) {
                const alreadyOpen = readerEl.style.display === 'grid' && lastOpenedPostId === match.id;
                if (!alreadyOpen) {
                    openReader(match.id, { pushUrl: false, scroll: !initial, focusBack: !initial });
                }
                const hash = window.location.hash.replace(/^#/, '').trim();
                if (hash && hash !== match.id) {
                    const targetEl = document.getElementById(hash);
                    if (targetEl) {
                        requestAnimationFrame(() => {
                            targetEl.scrollIntoView({ behavior: initial ? 'auto' : 'smooth', block: 'start' });
                            setActiveTocLink(hash);
                        });
                    }
                }
                return;
            }
        }
        if (readerEl.style.display === 'grid') {
            closeReader({ pushUrl: false });
        }
    }

    updateView();
    checkRoute({ initial: true });
    window.addEventListener('hashchange', () => checkRoute({ initial: false }));
    window.addEventListener('popstate', () => checkRoute({ initial: false }));
}

/**
 * Arc UI FAQ Section Block (@uiarc/faq-section)
 * Supports accordion, columns topic rail, and live search with text highlighting
 */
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

function initAllArcFeatures() {
    initArcThemeToggle();
    initArcSiteHeader();
    initArcLocaleMenus();
    initArcUserMenus();
    initArcNotificationCenters();
    initArcSidebarNav();
    initArcSidebarShell();
    initArcHeroMesh();
    initArcLogoMarquee();
    initArcResizablePanels();
    initArcProductTour();
    initArcQuickLookCards();
    initArcPlanComparison();
    initMobilePricingShowcase();
    initArcCtaSection();
    initArcSiteFooter();
    initArcBlogGrid();
    initArcFaqSection();
    initArcGuideCms();
    initArcScrollReveal();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAllArcFeatures);
} else {
    initAllArcFeatures();
}

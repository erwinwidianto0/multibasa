import './bootstrap';
import { initArcGuideCms } from './guide-cms';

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
        <span class="text-teal-900 font-medium">Tersalin!</span>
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
        if (isPaused) {
            pauseBtn.setAttribute('aria-label', 'Putar animasi logo');
            if (pauseIcon) pauseIcon.classList.add('hidden');
            if (playIcon) playIcon.classList.remove('hidden');
            if (pauseText) pauseText.textContent = 'Putar';
        } else {
            pauseBtn.setAttribute('aria-label', 'Jeda animasi logo');
            if (pauseIcon) pauseIcon.classList.remove('hidden');
            if (playIcon) playIcon.classList.add('hidden');
            if (pauseText) pauseText.textContent = 'Jeda';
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
            liveEl.textContent = `${next + 1} dari ${count}: ${title}`;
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
                lockLabel.textContent = nextLocked ? 'Revisi manual terkunci' : 'Terbuka untuk AI';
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
                    livePolite.textContent = onlyDiff
                        ? 'Menampilkan hanya fitur dengan perbedaan antar paket'
                        : 'Menampilkan seluruh fitur paket lisensi';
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
            if (!val) {
                row.setAttribute('data-invalid', 'true');
                msg.setAttribute('data-tone', 'error');
                msg.textContent = 'Masukkan alamat email Anda';
                input.focus();
                return;
            }

            if (!EMAIL_REGEX.test(val)) {
                row.setAttribute('data-invalid', 'true');
                msg.setAttribute('data-tone', 'error');
                msg.textContent = 'Format email belum sesuai (contoh: nama@domain.com)';
                input.focus();
                return;
            }

            row.removeAttribute('data-invalid');
            state = 'loading';
            btn.setAttribute('aria-disabled', 'true');
            btn.innerHTML = `
                <svg class="animate-spin" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle><path d="M12 2a10 10 0 0 1 10 10" stroke-linecap="round"></path></svg>
                <span>Memproses...</span>
            `;

            setTimeout(() => {
                state = 'done';
                row.setAttribute('data-done', 'true');
                input.setAttribute('readonly', 'true');
                btn.innerHTML = `
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    <span>Terdaftar</span>
                `;
                btn.style.background = 'var(--success)';
                msg.setAttribute('data-tone', 'success');
                msg.textContent = `Terima kasih! Catatan rilis MultiBasa akan dikirimkan ke ${val}.`;
            }, 800);
        });

        input.addEventListener('input', () => {
            if (row.hasAttribute('data-invalid')) {
                row.removeAttribute('data-invalid');
                msg.removeAttribute('data-tone');
                msg.textContent = 'Satu email saat rilis versi baru. Berhenti berlangganan kapan saja.';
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
    const defaultDocsTitle = 'Panduan Instalasi dan Dokumentasi Teknis: MultiBasa';

    // Auto Table of Contents elements
    const tocAside = readerEl.querySelector('.arc-blog-toc');
    const tocToggle = tocAside ? tocAside.querySelector('.arc-toc-toggle') : null;
    const tocCount = tocAside ? tocAside.querySelector('.arc-toc-count') : null;
    const tocList = tocAside ? tocAside.querySelector('.arc-toc-list') : null;
    const tocProgressFill = tocAside ? tocAside.querySelector('.arc-toc-progress-fill') : null;
    let tocObserver = null;
    let tocScrollHandler = null;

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

    let currentCategory = 'Semua';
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
                        <span class="arc-blog-read-time">${escapeHtml(post.readTime)} min baca</span>
                    </div>
                </div>
            </a>
        `;
    }

    function updateView() {
        const sorted = [...posts].sort((a, b) => b.date.localeCompare(a.date));
        const filtered = currentCategory === 'Semua' 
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
            emptyEl.textContent = `Belum ada panduan dalam kategori ${currentCategory}.`;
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
        if (readerBreadcrumbCat) {
            readerBreadcrumbCat.textContent = post.category || 'Umum';
        }
        readerDate.textContent = post.formattedDate;
        readerDate.setAttribute('datetime', post.date);
        readerTitle.textContent = post.title;
        readerAvatar.src = post.author.avatar;
        readerAvatar.alt = (post.author && post.author.name) ? post.author.name : 'Tim MultiBasa';
        readerAuthor.textContent = post.author.role ? `${post.author.name} · ${post.author.role}` : post.author.name;
        readerReadTime.textContent = `${post.readTime} min baca`;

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

        // Interactive checklist clicking on public reader
        readerBody.querySelectorAll('.arc-checklist-item').forEach((item) => {
            item.style.cursor = 'pointer';
            item.addEventListener('click', () => {
                const isChecked = item.getAttribute('data-checked') === 'true';
                item.setAttribute('data-checked', isChecked ? 'false' : 'true');
            });
        });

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

    function teardownTocObservers() {
        if (tocObserver) {
            tocObserver.disconnect();
            tocObserver = null;
        }
        if (tocScrollHandler) {
            window.removeEventListener('scroll', tocScrollHandler);
            tocScrollHandler = null;
        }
    }

    function setActiveTocLink(targetId) {
        if (!tocList) return;
        tocList.querySelectorAll('.arc-toc-link').forEach((link) => {
            const active = link.getAttribute('data-toc-target') === targetId;
            link.classList.toggle('is-active', active);
            if (active) {
                link.setAttribute('aria-current', 'location');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    }

    function updateReadingProgress() {
        if (!tocProgressFill || !readerBody) return;
        const rect = readerBody.getBoundingClientRect();
        const totalScrollable = Math.max(1, readerBody.offsetHeight - window.innerHeight * 0.45);
        const passed = Math.max(0, 120 - rect.top);
        const pct = Math.max(0, Math.min(100, Math.round((passed / totalScrollable) * 100)));
        tocProgressFill.style.width = `${pct}%`;
    }

    function initTocScrollSpy(items) {
        teardownTocObservers();
        if (!items.length || !readerBody) return;

        const headings = items
            .map((item) => document.getElementById(item.id))
            .filter((el) => el && readerBody.contains(el));

        if (!headings.length) return;

        setActiveTocLink(headings[0].id);
        updateReadingProgress();

        if ('IntersectionObserver' in window) {
            tocObserver = new IntersectionObserver(
                (entries) => {
                    const visible = entries
                        .filter((entry) => entry.isIntersecting)
                        .sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);
                    if (visible.length > 0) {
                        setActiveTocLink(visible[0].target.id);
                    }
                },
                { rootMargin: '-88px 0px -65% 0px', threshold: 0 }
            );
            headings.forEach((h) => tocObserver.observe(h));
        }

        tocScrollHandler = () => {
            updateReadingProgress();
            // Fallback for very bottom of article
            if ((window.innerHeight + window.scrollY) >= document.documentElement.scrollHeight - 80) {
                setActiveTocLink(headings[headings.length - 1].id);
            }
        };
        window.addEventListener('scroll', tocScrollHandler, { passive: true });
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

        if (rawItems.length < 2) {
            teardownTocObservers();
            readerEl.classList.remove('has-toc');
            tocAside.style.display = 'none';
            tocAside.classList.remove('is-open');
            if (tocToggle) tocToggle.setAttribute('aria-expanded', 'false');
            tocList.innerHTML = '';
            if (tocProgressFill) tocProgressFill.style.width = '0%';
            return;
        }

        readerEl.classList.add('has-toc');
        tocAside.style.display = '';
        tocAside.classList.remove('is-open');
        if (tocToggle) tocToggle.setAttribute('aria-expanded', 'false');
        if (tocCount) tocCount.textContent = `${rawItems.length} bagian`;

        tocList.innerHTML = rawItems.map((item, idx) => `
            <li class="arc-toc-item arc-toc-depth-${Number(item.depth) || 0}">
                <a class="arc-toc-link ${idx === 0 ? 'is-active' : ''}"
                   href="#${escapeHtml(item.id)}"
                   data-toc-target="${escapeHtml(item.id)}"${idx === 0 ? ' aria-current="location"' : ''}>${escapeHtml(item.text)}</a>
            </li>
        `).join('');

        initTocScrollSpy(rawItems);
    }

    function closeReader({ pushUrl = true } = {}) {
        teardownTocObservers();
        readerEl.classList.remove('has-toc');
        if (tocAside) {
            tocAside.style.display = 'none';
            tocAside.classList.remove('is-open');
            if (tocToggle) tocToggle.setAttribute('aria-expanded', 'false');
        }
        if (tocProgressFill) tocProgressFill.style.width = '0%';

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

        if (adjacentPrev) {
            const titleEl = adjacentPrev.querySelector('.arc-adjacent-title');
            const metaEl = adjacentPrev.querySelector('.arc-adjacent-meta');
            if (prevPost) {
                adjacentPrev.classList.remove('arc-adjacent-disabled');
                adjacentPrev.setAttribute('data-post-id', prevPost.id);
                adjacentPrev.href = prevPost.url || `${docsBaseUrl}/${encodeURIComponent(prevPost.id)}`;
                if (titleEl) titleEl.textContent = prevPost.title;
                if (metaEl) metaEl.textContent = `${prevPost.category} · ${prevPost.readTime} min baca`;
            } else {
                adjacentPrev.classList.add('arc-adjacent-disabled');
                adjacentPrev.removeAttribute('data-post-id');
                adjacentPrev.href = '#';
                if (titleEl) titleEl.textContent = 'Tidak ada panduan sebelumnya';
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
                if (metaEl) metaEl.textContent = `${nextPost.category} · ${nextPost.readTime} min baca`;
            } else {
                adjacentNext.classList.add('arc-adjacent-disabled');
                adjacentNext.removeAttribute('data-post-id');
                adjacentNext.href = '#';
                if (titleEl) titleEl.textContent = 'Tidak ada panduan berikutnya';
                if (metaEl) metaEl.textContent = '';
            }
        }
    }

    function updateRelatedPosts(post) {
        if (!relatedSection || !relatedGrid) return;

        let related = [];
        if (post) {
            const otherPosts = posts.filter(p => p.id !== post.id);
            const sameCat = otherPosts.filter(p => p.category.toLowerCase() === post.category.toLowerCase());
            const otherCat = otherPosts.filter(p => p.category.toLowerCase() !== post.category.toLowerCase());
            related = [...sameCat, ...otherCat].slice(0, 3);

            if (relatedHeading) relatedHeading.textContent = 'Panduan Terkait';
            if (relatedBadge) relatedBadge.textContent = 'Rekomendasi Terkait';
            if (relatedDesc) relatedDesc.textContent = `Pelajari topik dan panduan lainnya seputar ${post.category} serta optimasi MultiBasa.`;
        } else {
            related = posts.slice(0, 3);
            if (relatedHeading) relatedHeading.textContent = 'Panduan Pilihan & Rekomendasi';
            if (relatedBadge) relatedBadge.textContent = 'Topik Pilihan';
            if (relatedDesc) relatedDesc.textContent = 'Pelajari dokumentasi teknis pilihan dari tim pengembang MultiBasa.';
        }

        if (related.length > 0) {
            relatedGrid.innerHTML = related.map(p => renderCardHtml(p, false)).join('');
        } else {
            relatedGrid.innerHTML = '<p class="text-sm text-slate-500 col-span-3">Belum ada panduan terkait lainnya.</p>';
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
                const copyTextEl = btn.querySelector('.arc-share-copy-text');
                const origText = copyTextEl ? copyTextEl.textContent : 'Salin Tautan';
                const onCopied = () => {
                    btn.classList.add('arc-share-copied');
                    if (copyTextEl) copyTextEl.textContent = '✓ Tersalin!';
                    setTimeout(() => {
                        btn.classList.remove('arc-share-copied');
                        if (copyTextEl) copyTextEl.textContent = origText;
                    }, 2000);
                };
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(url).then(onCopied).catch(onCopied);
                } else {
                    const temp = document.createElement('input');
                    temp.value = url;
                    document.body.appendChild(temp);
                    temp.select();
                    document.execCommand('copy');
                    document.body.removeChild(temp);
                    onCopied();
                }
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

    // Auto TOC mobile collapsible toggle
    if (tocToggle && tocAside) {
        tocToggle.addEventListener('click', () => {
            if (window.innerWidth >= 1080) return;
            const willOpen = !tocAside.classList.contains('is-open');
            tocAside.classList.toggle('is-open', willOpen);
            tocToggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        });
    }

    // Auto TOC smooth anchor scroll + history.replaceState + mobile auto-close
    if (tocList) {
        tocList.addEventListener('click', (e) => {
            const link = e.target.closest('.arc-toc-link');
            if (!link || !tocList.contains(link)) return;
            const targetId = link.getAttribute('data-toc-target');
            if (!targetId) return;
            const targetEl = document.getElementById(targetId);
            if (!targetEl) return;

            e.preventDefault();
            targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
            setActiveTocLink(targetId);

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
            const category = el.getAttribute('data-category') || 'Umum';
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

            if (countEl) {
                if (normalizedQ) {
                    countEl.textContent = matchCount === 1 ? '1 jawaban ditemukan' : `${matchCount} jawaban ditemukan`;
                } else {
                    countEl.textContent = `${itemData.length} pertanyaan`;
                }
            }

            if (emptyEl) {
                emptyEl.style.display = matchCount === 0 ? 'grid' : 'none';
                const emptyText = emptyEl.querySelector('p');
                if (emptyText && normalizedQ) {
                    emptyText.textContent = `Tidak ada jawaban yang memuat "${query}".`;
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

function initArcThemeToggle() {
    function applyTheme(theme) {
        const isDark = theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        if (isDark) {
            document.documentElement.setAttribute('data-theme', 'dark');
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.setAttribute('data-theme', 'light');
            document.documentElement.classList.remove('dark');
        }
        localStorage.setItem('theme', theme);
        window.dispatchEvent(new CustomEvent('arc-theme-changed', { detail: { theme, isDark } }));
    }

    document.querySelectorAll('.arc-theme-toggle').forEach(btn => {
        if (btn.dataset.initialized === '1') return;
        btn.dataset.initialized = '1';

        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const currentTheme = document.documentElement.getAttribute('data-theme') || (document.documentElement.classList.contains('dark') ? 'dark' : 'light');
            const nextTheme = currentTheme === 'dark' ? 'light' : 'dark';
            applyTheme(nextTheme);
        });
    });

    try {
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
            const stored = localStorage.getItem('theme');
            if (!stored || stored === 'system') {
                applyTheme('system');
            }
        });
    } catch (err) {
        // matchMedia fallback
    }
}

function initAllArcFeatures() {
    initArcThemeToggle();
    initArcSiteHeader();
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

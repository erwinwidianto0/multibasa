import './bootstrap';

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

    // 2. Auto-discover sections, headers, marquee, and cards across all pages (skipping hero)
    main.querySelectorAll('section').forEach((section) => {
        if (section.classList.contains('arc-hero') || section.closest('.arc-hero')) return;

        // Reveal section headings / intro blocks (leaf header blocks only, never outer wrappers)
        section.querySelectorAll(':scope > div > div:first-child, :scope > div:first-child').forEach((header) => {
            if (
                header.querySelector('h1, h2') &&
                !header.classList.contains('arc-logo-marquee-card') &&
                !header.classList.contains('arc-card') &&
                !header.classList.contains('arc-pillar-card') &&
                !header.querySelector('.grid, .arc-card, .arc-pillar-card, .arc-logo-marquee-card, .arc-card-premium')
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
                child.classList.add('arc-reveal');
                child.style.setProperty('--arc-reveal-delay', `${Math.min(idx, 5) * 90}ms`);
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
    };

    if (!('IntersectionObserver' in window)) {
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

function initArcCarousel() {
    const root = document.querySelector('[data-arc-carousel]');
    if (!root) return;

    const viewport = root.querySelector('[data-carousel-viewport]');
    const track = root.querySelector('[data-carousel-track]');
    const slides = Array.from(root.querySelectorAll('.arc-carousel-slide'));
    const tabs = Array.from(root.querySelectorAll('[data-carousel-tab]'));
    const prevBtn = root.querySelector('[data-carousel-prev]');
    const nextBtn = root.querySelector('[data-carousel-next]');
    const playBtn = root.querySelector('[data-carousel-play]');
    const pauseIcon = playBtn ? playBtn.querySelector('.arc-icon-pause') : null;
    const playIcon = playBtn ? playBtn.querySelector('.arc-icon-play') : null;
    const liveEl = root.querySelector('[data-carousel-live]');

    if (!viewport || !track || slides.length === 0) return;

    const count = slides.length;
    const last = count - 1;
    const interval = Number(root.dataset.interval || 0);
    const SLOP = 6;
    const FLICK = 360;
    const SCALE = 0.9;
    const DIM = 0.5;
    const OMEGA = 13;
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const clamp = (val, min, max) => Math.max(min, Math.min(max, val));

    let index = clamp(Number(root.dataset.start || 0), 0, last);
    let targetIndex = index;
    let step = 0;
    let width = 0;
    let x = 0;
    let v = 0;
    let rafId = 0;
    let playing = interval > 0 && !reduced;
    let hovered = false;
    let focusWithin = false;
    let dragging = false;
    let inView = true;
    let rotateTimer = 0;
    let drag = null;
    let wheel = { active: false, raw: 0, timer: 0 };
    let swallowNextClick = false;

    window.__arcCarouselDragging = false;

    if (!interval || reduced) {
        if (playBtn) playBtn.classList.add('hidden');
    }

    const rubber = (overshoot, dim) => (overshoot * dim * 0.55) / (dim + 0.55 * overshoot);

    const bounds = () => ({ min: -last * step, max: 0 });

    const band = (raw) => {
        const { min, max } = bounds();
        const size = width || 1;
        return raw > max ? max + rubber(raw - max, size) : raw < min ? min - rubber(min - raw, size) : raw;
    };

    const render = () => {
        track.style.transform = `translate3d(${x}px, 0, 0)`;
        const progress = step ? -x / step : index;
        slides.forEach((slide, i) => {
            const d = Math.min(1, Math.abs(i - progress));
            slide.style.transform = `scale(${1 - (1 - SCALE) * d})`;
            slide.style.opacity = String(1 - (1 - DIM) * d);
        });
    };

    const stopGlide = () => {
        if (rafId) {
            cancelAnimationFrame(rafId);
            rafId = 0;
        }
    };

    const glide = (toIndex, velocity = 0) => {
        stopGlide();
        if (!step) return;
        const targetX = -toIndex * step;
        if (reduced) {
            x = targetX;
            v = 0;
            render();
            return;
        }
        v = velocity;
        let lastTime = performance.now();
        const tick = (now) => {
            const dt = Math.min(0.032, Math.max(0.001, (now - lastTime) / 1000));
            lastTime = now;
            const a = -OMEGA * OMEGA * (x - targetX) - 2 * OMEGA * v;
            v += a * dt;
            x += v * dt;
            if (Math.abs(x - targetX) < 0.3 && Math.abs(v) < 5) {
                x = targetX;
                v = 0;
                rafId = 0;
                render();
                return;
            }
            render();
            rafId = requestAnimationFrame(tick);
        };
        rafId = requestAnimationFrame(tick);
    };

    const isRunning = () =>
        interval > 0 && count > 1 && !reduced && playing && !hovered && !focusWithin && !dragging && inView && !document.hidden;

    const clearRotateTimer = () => {
        if (rotateTimer) {
            clearTimeout(rotateTimer);
            rotateTimer = 0;
        }
    };

    const syncAutoplay = (restartDrain = false) => {
        clearRotateTimer();
        const running = isRunning();
        if (running) {
            if (restartDrain) {
                delete root.dataset.running;
                void root.offsetWidth;
            }
            root.dataset.running = '';
            rotateTimer = setTimeout(() => {
                select((index + 1) % count, { announce: false });
            }, interval);
        } else {
            delete root.dataset.running;
        }
    };

    const updateDomState = (toIndex, announce) => {
        slides.forEach((slide, i) => {
            const active = i === toIndex;
            slide.dataset.active = active ? 'true' : 'false';
            if (active) {
                slide.removeAttribute('inert');
            } else {
                slide.setAttribute('inert', '');
            }
        });

        tabs.forEach((tab, i) => {
            const active = i === toIndex;
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
            tab.setAttribute('tabindex', active ? '0' : '-1');
        });

        if (prevBtn) {
            prevBtn.setAttribute('aria-disabled', toIndex === 0 ? 'true' : 'false');
        }
        if (nextBtn) {
            nextBtn.setAttribute('aria-disabled', toIndex === last ? 'true' : 'false');
        }
        if (announce && liveEl) {
            liveEl.textContent = `${toIndex + 1} dari ${count}`;
        }
    };

    const select = (to, { velocity = 0, announce = true } = {}) => {
        const next = clamp(to, 0, last);
        targetIndex = next;
        index = next;
        glide(next, velocity);
        updateDomState(next, announce);
        syncAutoplay(true);
    };

    const measure = () => {
        const first = slides[0];
        const second = slides[1];
        if (!first) return;
        const center = (node) => {
            const r = node.getBoundingClientRect();
            return r.left + r.width / 2;
        };
        const nextStep = second ? center(second) - center(first) : first.offsetWidth;
        const changed = nextStep !== step;
        step = nextStep;
        width = viewport.clientWidth;
        track.dataset.measured = '';
        if (changed && !drag) {
            stopGlide();
            x = -targetIndex * step;
            v = 0;
            render();
        }
    };

    const velocityOf = (samples, now) => {
        const cutoff = now - 100;
        const recent = samples.filter(([t]) => t >= cutoff);
        if (recent.length < 2) return 0;
        const [firstTime, firstX] = recent[0];
        const [lastTime, lastX] = recent[recent.length - 1];
        return lastTime > firstTime ? (lastX - firstX) / ((lastTime - firstTime) / 1000) : 0;
    };

    viewport.addEventListener('pointerdown', (e) => {
        if (e.button !== 0) return;
        stopGlide();
        const now = performance.now();
        drag = {
            id: e.pointerId,
            startX: e.clientX,
            startPos: x,
            moved: false,
            samples: [[now, x]],
        };
    });

    viewport.addEventListener('pointermove', (e) => {
        if (!drag || e.pointerId !== drag.id) return;
        const dx = e.clientX - drag.startX;
        if (!drag.moved) {
            if (Math.abs(dx) <= SLOP) return;
            drag.moved = true;
            dragging = true;
            viewport.dataset.dragging = '';
            viewport.setPointerCapture(e.pointerId);
            window.__arcCarouselDragging = true;
            swallowNextClick = true;
            syncAutoplay(false);
        }
        x = band(drag.startPos + dx);
        const now = performance.now();
        drag.samples.push([now, x]);
        if (drag.samples.length > 12) drag.samples.shift();
        render();
    });

    const finishDrag = (e) => {
        if (!drag || e.pointerId !== drag.id) return;
        const wasMoved = drag.moved;
        const samples = drag.samples;
        drag = null;

        if (!wasMoved) return;

        dragging = false;
        delete viewport.dataset.dragging;
        if (viewport.hasPointerCapture(e.pointerId)) {
            viewport.releasePointerCapture(e.pointerId);
        }

        const vel = velocityOf(samples, performance.now());
        const projected = step ? x + (vel / 1000) * 0.995 / (1 - 0.995) : x;
        let next = step ? Math.round(-projected / step) : index;
        if (Math.abs(vel) > FLICK && next === index) {
            next = index + (vel < 0 ? 1 : -1);
        }
        next = clamp(next, clamp(index - 1, 0, last), clamp(index + 1, 0, last));
        select(next, { velocity: vel });

        setTimeout(() => {
            window.__arcCarouselDragging = false;
            swallowNextClick = false;
        }, 50);
    };

    viewport.addEventListener('pointerup', finishDrag);
    viewport.addEventListener('pointercancel', finishDrag);

    viewport.addEventListener(
        'click',
        (e) => {
            if (swallowNextClick) {
                e.preventDefault();
                e.stopPropagation();
            }
        },
        true
    );

    viewport.addEventListener(
        'wheel',
        (e) => {
            if (Math.abs(e.deltaX) <= Math.abs(e.deltaY)) return;
            e.preventDefault();
            if (wheel.active) return;
            wheel.raw += e.deltaX;
            if (Math.abs(wheel.raw) > 40) {
                const dir = wheel.raw > 0 ? 1 : -1;
                wheel.raw = 0;
                wheel.active = true;
                select(index + dir);
                clearTimeout(wheel.timer);
                wheel.timer = setTimeout(() => {
                    wheel.active = false;
                    wheel.raw = 0;
                }, 400);
            }
        },
        { passive: false }
    );

    viewport.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft') {
            e.preventDefault();
            select(index - 1);
        } else if (e.key === 'ArrowRight') {
            e.preventDefault();
            select(index + 1);
        } else if (e.key === 'Home') {
            e.preventDefault();
            select(0);
        } else if (e.key === 'End') {
            e.preventDefault();
            select(last);
        }
    });

    if (prevBtn) {
        prevBtn.addEventListener('click', () => {
            if (prevBtn.getAttribute('aria-disabled') === 'true') return;
            select(index - 1);
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', () => {
            if (nextBtn.getAttribute('aria-disabled') === 'true') return;
            select(index + 1);
        });
    }

    tabs.forEach((tab, i) => {
        tab.addEventListener('click', () => select(i));
    });

    if (playBtn) {
        playBtn.addEventListener('click', () => {
            playing = !playing;
            if (playing) {
                if (pauseIcon) pauseIcon.classList.remove('hidden');
                if (playIcon) playIcon.classList.add('hidden');
                playBtn.setAttribute('aria-label', 'Jeda rotasi otomatis');
            } else {
                if (pauseIcon) pauseIcon.classList.add('hidden');
                if (playIcon) playIcon.classList.remove('hidden');
                playBtn.setAttribute('aria-label', 'Putar rotasi otomatis');
            }
            syncAutoplay(true);
        });
    }

    root.addEventListener('mouseenter', () => {
        hovered = true;
        syncAutoplay(false);
    });
    root.addEventListener('mouseleave', () => {
        hovered = false;
        syncAutoplay(true);
    });
    root.addEventListener('focusin', () => {
        focusWithin = true;
        syncAutoplay(false);
    });
    root.addEventListener('focusout', (e) => {
        if (!root.contains(e.relatedTarget)) {
            focusWithin = false;
            syncAutoplay(true);
        }
    });

    document.addEventListener('visibilitychange', () => {
        syncAutoplay(!document.hidden);
    });

    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver(
            (entries) => {
                inView = entries[0]?.isIntersecting ?? true;
                syncAutoplay(inView);
            },
            { threshold: 0.2 }
        );
        io.observe(root);
    }

    if ('ResizeObserver' in window) {
        const ro = new ResizeObserver(() => measure());
        ro.observe(viewport);
    } else {
        window.addEventListener('resize', measure);
    }

    measure();
    updateDomState(index, false);
    x = -index * step;
    render();
    syncAutoplay(true);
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
        trigger.addEventListener('click', (e) => {
            if (window.__arcCarouselDragging) {
                e.preventDefault();
                return;
            }
            openModal(card, trigger);
        });
    });

    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (overlay) overlay.addEventListener('click', closeModal);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.hidden) closeModal();
    });
}

function initAllArcFeatures() {
    initArcSiteHeader();
    initArcHeroMesh();
    initArcLogoMarquee();
    initArcResizablePanels();
    initArcCarousel();
    initArcQuickLookCards();
    initArcScrollReveal();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAllArcFeatures);
} else {
    initAllArcFeatures();
}

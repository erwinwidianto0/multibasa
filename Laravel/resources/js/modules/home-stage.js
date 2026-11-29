/**
 * MultiBasa Homepage Stage & Interactive Animations
 * Mirrors scroll-driven 3D stage reveal, radial light streaks, interactive 3D card stack,
 * isometric layer highlight, pointer-tilt cards, word-by-word quote glow, and FAQ typewriter.
 */

export function initHomeStage() {
    const root = document.querySelector('[data-home-stage-root], [data-storefront-stage-root]');
    if (!root || root.dataset.hmInitialized === '1') return;
    root.dataset.hmInitialized = '1';

    const reducedMotion = Boolean(
        window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches
    );

    let laptopStages = null;
    const screenVideoCtrl = initScreenVideoStage();

    const syncHeroLaptopVisual = (open, rise, stageRect) => {
        if (!laptopStages) return;
        const screenMetrics = laptopStages.updateHero(open, rise);
        if (screenVideoCtrl) {
            screenVideoCtrl.sync({ open, rise, screen: screenMetrics, stageRect });
        }
    };

    const syncClosingLaptopVisual = (open) => {
        if (!laptopStages) return null;
        return laptopStages.updateClosing(open);
    };

    const hasLaptopCanvas = Boolean(document.querySelector('[data-hm-laptop-canvas]'));
    if (hasLaptopCanvas) {
        import('./home-laptop-3d.js')
            .then(({ mountLaptopStages }) => {
                laptopStages = mountLaptopStages();
                window.dispatchEvent(new CustomEvent('mlbs:laptop-ready'));
            })
            .catch(() => {});
    }

    initAuroraSilkCanvas(reducedMotion);
    initHeaderNightTracker();
    initHeroScrollStage(reducedMotion, syncHeroLaptopVisual);
    initClosingScrollStage(reducedMotion, syncClosingLaptopVisual);
    initStackShowcase(reducedMotion);
    initIsometricLayers(reducedMotion);
    initTiltCards(reducedMotion);
    initVoiceShowcase(reducedMotion);
    initFaqTypewriter(reducedMotion);
    initSubpageStageReveals(reducedMotion);
}

function clamp01(val) {
    return Math.max(0, Math.min(1, val));
}

function easeOutCubic(t) {
    return 1 - Math.pow(1 - t, 3);
}

function smoothstep(t) {
    const x = clamp01(t);
    return x * x * (3 - 2 * x);
}

/* ---------- 0a. Floating Pill Header Contrast Tracker (Aurora Glass vs Sheet Obsidian) ---------- */
function initHeaderNightTracker() {
    const header = document.getElementById('siteHeader');
    if (!header || !document.body.classList.contains('arc-storefront-stage-page')) return;

    const auroraZones = Array.from(
        document.querySelectorAll('#stage, #get-started, .hm-subpage-hero, .hm-subpage-closing, .hm-docs-aurora-cap, .hm-auth-stage')
    );

    const sheets = Array.from(document.querySelectorAll('.hm-sheet, .hm-docs-sheet, .hm-docs-lower-sheet'));

    let ticking = false;
    const evaluate = () => {
        ticking = false;
        const sampleY = 38;
        let inAurora = false;
        for (let i = 0; i < auroraZones.length; i++) {
            const r = auroraZones[i].getBoundingClientRect();
            if (r.height > 0 && r.top <= sampleY && r.bottom >= sampleY + 14) {
                inAurora = true;
                break;
            }
        }
        for (let i = 0; i < sheets.length; i++) {
            const sr = sheets[i].getBoundingClientRect();
            if (sr.height > 0 && sr.top <= sampleY && sr.bottom >= sampleY) {
                inAurora = false;
                break;
            }
        }
        const footer = document.querySelector('footer.arc-footer');
        if (footer && footer.getBoundingClientRect().top <= sampleY) {
            inAurora = false;
        }
        header.setAttribute('data-header-night', inAurora ? 'false' : 'true');
    };

    const schedule = () => {
        if (ticking) return;
        ticking = true;
        requestAnimationFrame(evaluate);
    };

    evaluate();
    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', schedule, { passive: true });
    window.addEventListener('arc-theme-changed', schedule);
}

/* ---------- 0b. Living Fluid Silk Aurora Canvas ---------- */
function initAuroraSilkCanvas(reducedMotion) {
    const canvases = Array.from(document.querySelectorAll('.hm-aurora-canvas'));
    if (!canvases.length) return;

    const visibleSet = new Set();
    let animId = null;
    let startTime = performance.now();

    const drawCanvas = (canvas, tSec) => {
        const w = 360;
        const h = 220;
        if (canvas.width !== w || canvas.height !== h) {
            canvas.width = w;
            canvas.height = h;
        }
        const ctx = canvas.getContext('2d');
        if (!ctx) return;

        const isLight = document.documentElement.getAttribute('data-theme') === 'light';
        ctx.clearRect(0, 0, w, h);

        // Deep silky ambient sweep
        const bgGrad = ctx.createLinearGradient(0, 0, w * 0.45, h);
        if (isLight) {
            bgGrad.addColorStop(0, '#c6ecda');
            bgGrad.addColorStop(0.45, '#e6f7ef');
            bgGrad.addColorStop(1, '#F1F7F6');
        } else {
            bgGrad.addColorStop(0, '#073c2a');
            bgGrad.addColorStop(0.48, '#052218');
            bgGrad.addColorStop(1, '#030605');
        }
        ctx.fillStyle = bgGrad;
        ctx.fillRect(0, 0, w, h);

        // Animated billowing aurora curtains
        const ribbons = isLight
            ? [
                  { cx: 0.68, cy: 0.22, rx: 0.52, ry: 0.34, rot: -0.35, color: 'rgba(54, 206, 152, 0.42)', ph: 0.0 },
                  { cx: 0.30, cy: 0.44, rx: 0.48, ry: 0.30, rot: 0.25, color: 'rgba(132, 224, 189, 0.56)', ph: 1.9 },
                  { cx: 0.78, cy: 0.52, rx: 0.42, ry: 0.28, rot: -0.22, color: 'rgba(190, 240, 220, 0.52)', ph: 3.4 },
                  { cx: 0.48, cy: 0.14, rx: 0.55, ry: 0.24, rot: 0.12, color: 'rgba(255, 255, 255, 0.36)', ph: 4.8 },
              ]
            : [
                  { cx: 0.64, cy: 0.24, rx: 0.54, ry: 0.36, rot: -0.32, color: 'rgba(14, 126, 92, 0.64)', ph: 0.0 },
                  { cx: 0.28, cy: 0.40, rx: 0.46, ry: 0.32, rot: 0.28, color: 'rgba(9, 88, 64, 0.58)', ph: 1.7 },
                  { cx: 0.72, cy: 0.48, rx: 0.44, ry: 0.28, rot: -0.18, color: 'rgba(52, 209, 148, 0.24)', ph: 3.1 },
                  { cx: 0.44, cy: 0.16, rx: 0.50, ry: 0.24, rot: 0.14, color: 'rgba(2, 10, 8, 0.58)', ph: 4.5 },
              ];

        for (let i = 0; i < ribbons.length; i++) {
            const rb = ribbons[i];
            const dx = Math.sin(tSec * 0.38 + rb.ph) * 0.075;
            const dy = Math.cos(tSec * 0.29 + rb.ph * 1.3) * 0.055;
            const x = (rb.cx + dx) * w;
            const y = (rb.cy + dy) * h;
            const r = Math.max(w * rb.rx, h * rb.ry);

            ctx.save();
            ctx.translate(x, y);
            ctx.rotate(rb.rot + Math.sin(tSec * 0.22 + rb.ph) * 0.08);
            ctx.scale(1, (rb.ry / rb.rx) * 1.15);
            const g = ctx.createRadialGradient(0, 0, r * 0.04, 0, 0, r);
            g.addColorStop(0, rb.color);
            g.addColorStop(0.55, rb.color.replace(/[\d.]+\)$/, (m) => `${(parseFloat(m) * 0.45).toFixed(2)})`));
            g.addColorStop(1, 'rgba(0, 0, 0, 0)');
            ctx.fillStyle = g;
            ctx.beginPath();
            ctx.arc(0, 0, r, 0, Math.PI * 2);
            ctx.fill();
            ctx.restore();
        }
    };

    const renderVisible = () => {
        const tSec = reducedMotion ? 1.2 : (performance.now() - startTime) * 0.001;
        visibleSet.forEach((c) => drawCanvas(c, tSec));
    };

    const tick = () => {
        animId = null;
        if (visibleSet.size === 0 || document.hidden || reducedMotion) return;
        renderVisible();
        animId = requestAnimationFrame(tick);
    };

    const ensureLoop = () => {
        if (!reducedMotion && visibleSet.size > 0 && animId === null) {
            animId = requestAnimationFrame(tick);
        }
    };

    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) visibleSet.add(entry.target);
                else visibleSet.delete(entry.target);
            });
            renderVisible();
            ensureLoop();
        }, { rootMargin: '120px 0px' });
        canvases.forEach((c) => io.observe(c));
    } else {
        canvases.forEach((c) => visibleSet.add(c));
        renderVisible();
        ensureLoop();
    }

    window.addEventListener('arc-theme-changed', renderVisible);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) ensureLoop();
    });
}

/* ---------- 1. Scroll-Driven Aurora Hero + Tapered Comet Streaks + Scroll Cue ---------- */
function initHeroScrollStage(reducedMotion, onLaptopFrame) {
    const stage = document.getElementById('stage');
    if (!stage) return;

    const canvas = stage.querySelector('.hm-streak-canvas');
    const cueBtn = stage.querySelector('[data-hm-scroll-open]');
    let ctx = null;
    let streaks = [];
    let isStageVisible = true;

    if (cueBtn) {
        cueBtn.addEventListener('click', () => {
            const top = stage.getBoundingClientRect().top + window.scrollY;
            const targetY = top + Math.max(420, (stage.offsetHeight - window.innerHeight) * 0.72);
            window.scrollTo({
                top: targetY,
                behavior: reducedMotion ? 'auto' : 'smooth',
            });
        });
    }

    if (canvas && !reducedMotion) {
        ctx = canvas.getContext('2d');
        const count = 34;
        for (let i = 0; i < count; i++) {
            const angle = ((i / count) * Math.PI * 2) + ((i % 4) * 0.11);
            streaks.push({
                angle,
                dist: 0.22 + ((i * 41) % 100) / 138,
                len: 75 + ((i * 61) % 105),
                alpha: 0.26 + ((i * 23) % 52) / 100,
                width: (i % 5 === 0) ? 2.4 : 1.5,
            });
        }
    }

    const resizeCanvas = () => {
        if (!canvas) return;
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        const w = stage.clientWidth;
        const h = window.innerHeight;
        if (canvas.width !== Math.round(w * dpr) || canvas.height !== Math.round(h * dpr)) {
            canvas.width = Math.round(w * dpr);
            canvas.height = Math.round(h * dpr);
        }
    };

    const drawStreaks = (openAmount) => {
        if (!ctx || !canvas || !isStageVisible) return;
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        const w = canvas.width;
        const h = canvas.height;
        ctx.clearRect(0, 0, w, h);

        const visibility = smoothstep(clamp01((openAmount - 0.16) / 0.56));
        if (visibility <= 0.01) return;

        const isLight = document.documentElement.getAttribute('data-theme') === 'light';
        const cx = w * 0.5;
        const cy = h * 0.48;
        const maxR = Math.hypot(w, h) * 0.56;

        ctx.save();
        for (let i = 0; i < streaks.length; i++) {
            const s = streaks[i];
            const travel = (s.dist + visibility * 0.34) * maxR;
            const len = s.len * dpr * (0.45 + visibility * 0.75);
            const x1 = cx + Math.cos(s.angle) * travel;
            const y1 = cy + Math.sin(s.angle) * travel * 0.74;
            const x2 = x1 + Math.cos(s.angle) * len;
            const y2 = y1 + Math.sin(s.angle) * len * 0.74;
            const nx = -Math.sin(s.angle);
            const ny = Math.cos(s.angle);
            const headR = s.width * dpr * visibility;

            const grad = ctx.createLinearGradient(x1, y1, x2, y2);
            if (isLight) {
                grad.addColorStop(0, 'rgba(14, 159, 114, 0)');
                grad.addColorStop(0.7, `rgba(14, 159, 114, ${(s.alpha * 0.75 * visibility).toFixed(3)})`);
                grad.addColorStop(1, `rgba(8, 115, 80, ${(Math.min(0.95, s.alpha * 1.15) * visibility).toFixed(3)})`);
            } else {
                grad.addColorStop(0, 'rgba(111, 240, 194, 0)');
                grad.addColorStop(0.7, `rgba(189, 243, 223, ${(s.alpha * 0.85 * visibility).toFixed(3)})`);
                grad.addColorStop(1, `rgba(255, 255, 255, ${(Math.min(0.96, s.alpha * 1.2) * visibility).toFixed(3)})`);
            }

            ctx.fillStyle = grad;
            ctx.beginPath();
            ctx.moveTo(x1, y1);
            ctx.lineTo(x2 + nx * headR, y2 + ny * headR);
            ctx.lineTo(x2 - nx * headR, y2 - ny * headR);
            ctx.closePath();
            ctx.fill();
        }
        ctx.restore();
    };

    let rafId = null;

    const update = () => {
        rafId = null;
        if (reducedMotion) {
            const rect = stage.getBoundingClientRect();
            stage.style.setProperty('--p', '0.7');
            stage.style.setProperty('--copy', '0');
            stage.style.setProperty('--rise', '1');
            stage.style.setProperty('--open', '1');
            stage.style.setProperty('--word', '0.85');
            stage.style.setProperty('--fade', '1');
            stage.style.setProperty('--watch', '1');
            stage.style.setProperty('--hint', '0');
            stage.setAttribute('data-lid-open', 'true');
            stage.setAttribute('data-copy-hidden', 'true');
            stage.setAttribute('data-watch-visible', 'true');
            if (onLaptopFrame) onLaptopFrame(1, 1, rect);
            return;
        }

        const rect = stage.getBoundingClientRect();
        const maxScroll = Math.max(1, rect.height - window.innerHeight);
        const rawP = clamp01(-rect.top / maxScroll);

        // Calm smooth weighted S-curve pacing matching reference (copy clears completely before laptop reaches mid-open)
        const copyFade = 1 - smoothstep(clamp01((rawP - 0.015) / 0.18));
        const hintFade = 1 - clamp01(rawP / 0.06);
        const rise = smoothstep(clamp01(rawP / 0.65));
        const open = smoothstep(clamp01((rawP - 0.04) / 0.64));
        const lidOpen = open >= 0.94;
        const word = smoothstep(clamp01((rawP - 0.16) / 0.28));
        const wordSink = clamp01((rawP - 0.64) / 0.36);
        const fade = smoothstep(clamp01((rawP - 0.16) / 0.36));
        const watch = smoothstep(clamp01((rawP - 0.56) / 0.24));

        stage.style.setProperty('--p', rawP.toFixed(4));
        stage.style.setProperty('--copy', copyFade.toFixed(4));
        stage.style.setProperty('--hint', hintFade.toFixed(4));
        stage.style.setProperty('--rise', rise.toFixed(4));
        stage.style.setProperty('--open', open.toFixed(4));
        stage.style.setProperty('--word', word.toFixed(4));
        stage.style.setProperty('--word-sink', wordSink.toFixed(4));
        stage.style.setProperty('--fade', fade.toFixed(4));
        stage.style.setProperty('--watch', watch.toFixed(4));

        stage.setAttribute('data-lid-open', lidOpen ? 'true' : 'false');
        stage.setAttribute('data-copy-hidden', copyFade <= 0.02 ? 'true' : 'false');
        stage.setAttribute('data-watch-visible', watch > 0.35 ? 'true' : 'false');

        drawStreaks(open);
        if (onLaptopFrame) onLaptopFrame(open, rise, rect);
    };

    const scheduleUpdate = () => {
        if (rafId !== null) return;
        rafId = requestAnimationFrame(update);
    };

    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                isStageVisible = entry.isIntersecting;
                if (isStageVisible) scheduleUpdate();
            });
        });
        io.observe(stage);
    }

    resizeCanvas();
    update();
    window.addEventListener('scroll', scheduleUpdate, { passive: true });
    window.addEventListener('arc-theme-changed', scheduleUpdate);
    window.addEventListener('mlbs:laptop-ready', scheduleUpdate);
    window.addEventListener('resize', () => {
        resizeCanvas();
        scheduleUpdate();
    }, { passive: true });
}

/* ---------- 1b. In-Screen 3D-Projected Multilingual Preview GIF Portal ---------- */
function initScreenVideoStage() {
    const portal = document.getElementById('mlbs-studio-root');
    const stage = document.getElementById('stage');
    if (!portal || !portal.classList.contains('hm-screen-portal')) return null;

    let isPortalOpen = false;

    const setPortalActive = (active, screen) => {
        if (screen && screen.width > 0 && screen.height > 0) {
            portal.style.left = `${screen.left.toFixed(2)}px`;
            portal.style.top = `${screen.top.toFixed(2)}px`;
            portal.style.width = `${screen.width.toFixed(2)}px`;
            portal.style.height = `${screen.height.toFixed(2)}px`;
            portal.style.setProperty('--hm-screen-radius', `${screen.radius}px`);
            if (stage && typeof screen.lidTopY === 'number') {
                stage.style.setProperty('--lid-y', `${screen.lidTopY.toFixed(1)}px`);
                stage.style.setProperty('--lid-w', `${screen.lidWidth.toFixed(1)}px`);
                stage.style.setProperty('--deck-y', `${screen.deckY.toFixed(1)}px`);
                stage.style.setProperty('--fade-from', `${screen.fadeFrom}px`);
                stage.style.setProperty('--fade-span', `${screen.fadeSpan}px`);
            }
        }

        if (active === isPortalOpen) return;
        isPortalOpen = active;
        portal.setAttribute('data-open', active ? 'true' : 'false');
    };

    return {
        sync({ open, screen, stageRect }) {
            const rectValid = Boolean(screen && screen.width > 120 && screen.height > 70);
            let inViewBand = true;
            if (stageRect && screen) {
                const stickyShiftY = Math.min(0, stageRect.bottom - window.innerHeight);
                const screenViewportTop = screen.top + stickyShiftY;
                inViewBand =
                    stageRect.bottom >= window.innerHeight - 80 &&
                    screenViewportTop >= 68 &&
                    screenViewportTop + screen.height <= window.innerHeight + 48;
            }
            const shouldShow = Boolean(rectValid && open >= 0.88 && inViewBand);
            setPortalActive(shouldShow, screen);
        },
    };
}

/* ---------- 2. Closing Aurora Stage (3D Closing Laptop) ---------- */
function initClosingScrollStage(reducedMotion, onClosingFrame) {
    const closing = document.getElementById('get-started');
    if (!closing) return;

    if (reducedMotion) {
        closing.style.setProperty('--open', '0');
        closing.style.setProperty('--copy', '1');
        closing.style.setProperty('--word', '0.4');
        closing.setAttribute('data-copy-hidden', 'false');
        if (onClosingFrame) onClosingFrame(0.0);
        return;
    }

    let rafId = null;
    const update = () => {
        rafId = null;
        if (window.innerWidth < 768) {
            closing.style.setProperty('--open', '0.18');
            closing.style.setProperty('--copy', '1');
            closing.style.setProperty('--word', '0.4');
            closing.style.setProperty('--fade', '0');
            closing.setAttribute('data-copy-hidden', 'false');
            if (onClosingFrame) onClosingFrame(0.18);
            return;
        }

        const rect = closing.getBoundingClientRect();
        const range = Math.max(1, rect.height - window.innerHeight);
        const rawP = clamp01(-rect.top / range);

        // Laptop gently closes across p: 0.04..0.78 before CTA heading reveals cleanly above resting glow; bottom fade vanishes to 0 when closed
        const open = Math.max(0, 1 - smoothstep(clamp01((rawP - 0.04) / 0.74)));
        const copy = smoothstep(clamp01((rawP - 0.34) / 0.38));
        const word = clamp01(1 - rawP * 1.15);
        const fade = smoothstep(clamp01((open - 0.12) / 0.55));

        closing.style.setProperty('--open', open.toFixed(4));
        closing.style.setProperty('--copy', copy.toFixed(4));
        closing.style.setProperty('--word', word.toFixed(4));
        closing.style.setProperty('--fade', fade.toFixed(4));
        closing.setAttribute('data-copy-hidden', copy < 0.16 ? 'true' : 'false');
        if (onClosingFrame) {
            const m = onClosingFrame(open);
            if (m && typeof m.fadeFrom === 'number') {
                closing.style.setProperty('--fade-from', `${m.fadeFrom}px`);
                closing.style.setProperty('--fade-span', `${m.fadeSpan}px`);
            }
        }
    };

    const schedule = () => {
        if (rafId !== null) return;
        rafId = requestAnimationFrame(update);
    };

    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', schedule, { passive: true });
    window.addEventListener('mlbs:laptop-ready', schedule);
    window.addEventListener('arc-theme-changed', schedule);
    update();
}

/* ---------- 3. Scroll-Driven 3D Cube Card Deck Showcase ---------- */
function initStackShowcase(reducedMotion) {
    const section = document.querySelector('[data-hm-stack]');
    if (!section) return;

    const tabs = Array.from(section.querySelectorAll('[data-stack-tab]'));
    const cards = Array.from(section.querySelectorAll('[data-stack-card]'));
    if (!tabs.length || !cards.length) return;

    let currentIdx = 0;

    // Dwell on each cube face cleanly, smoothly turning between faces as user scrolls
    const cubeCurve = (rawP) => {
        const stops = [
            [0.00, 0.12, 0, 0],
            [0.12, 0.34, 0, 1],
            [0.34, 0.44, 1, 1],
            [0.44, 0.66, 1, 2],
            [0.66, 0.76, 2, 2],
            [0.76, 0.94, 2, 3],
            [0.94, 1.00, 3, 3],
        ];
        for (let i = 0; i < stops.length; i++) {
            const [s0, s1, v0, v1] = stops[i];
            if (rawP <= s1 || i === stops.length - 1) {
                if (v0 === v1) return v0;
                const local = clamp01((rawP - s0) / Math.max(0.0001, s1 - s0));
                const smooth = local * local * (3 - 2 * local);
                return v0 + (v1 - v0) * smooth;
            }
        }
        return 0;
    };

    const targetTForIdx = [0.06, 0.39, 0.71, 0.97];

    const activateState = (nextIdx) => {
        const idx = Math.max(0, Math.min(tabs.length - 1, nextIdx));
        currentIdx = idx;

        tabs.forEach((tab, i) => {
            const active = i === idx;
            tab.setAttribute('data-active', active ? 'true' : 'false');
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
            tab.setAttribute('aria-expanded', active ? 'true' : 'false');
            tab.setAttribute('tabindex', active ? '0' : '-1');
        });

        cards.forEach((card, i) => {
            card.setAttribute('data-active', i === idx ? 'true' : 'false');
            card.setAttribute('aria-hidden', i === idx ? 'false' : 'true');
            if (i === idx) {
                card.setAttribute('data-pos', 'active');
            } else if (i === idx - 1) {
                card.setAttribute('data-pos', 'before');
            } else if (i === idx + 1) {
                card.setAttribute('data-pos', 'after');
            } else {
                card.setAttribute('data-pos', 'far');
            }
        });
    };

    const activateAndScroll = (idx) => {
        const clamped = Math.max(0, Math.min(tabs.length - 1, idx));
        activateState(clamped);

        if (reducedMotion || window.innerWidth < 1024) {
            section.style.setProperty('--cube-pos', String(clamped));
            return;
        }

        const rect = section.getBoundingClientRect();
        const maxScroll = Math.max(1, rect.height - window.innerHeight);
        const sectionTop = rect.top + window.scrollY;
        const targetY = Math.round(sectionTop + targetTForIdx[clamped] * maxScroll);
        window.scrollTo({
            top: targetY,
            behavior: 'smooth',
        });
    };

    tabs.forEach((tab, idx) => {
        tab.addEventListener('click', () => activateAndScroll(idx));
        tab.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown' || e.key === 'ArrowRight') {
                e.preventDefault();
                const n = (idx + 1) % tabs.length;
                tabs[n].focus();
                activateAndScroll(n);
            } else if (e.key === 'ArrowUp' || e.key === 'ArrowLeft') {
                e.preventDefault();
                const n = (idx - 1 + tabs.length) % tabs.length;
                tabs[n].focus();
                activateAndScroll(n);
            }
        });
    });

    cards.forEach((card, idx) => {
        card.addEventListener('click', (e) => {
            if (e.target.closest('button, a')) return;
            if (idx !== currentIdx) activateAndScroll(idx);
        });
    });

    // Interactive live translation preview inside Card 1
    const langBtns = Array.from(section.querySelectorAll('[data-stack-lang]'));
    const subjectEl = section.querySelector('[data-stack-subject]');
    const bodyEl = section.querySelector('[data-stack-body]');
    const surfaceEl = section.querySelector('[data-stack-surface]');
    langBtns.forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const subj = btn.getAttribute('data-subject') || '';
            const body = btn.getAttribute('data-body') || '';
            const dir = btn.getAttribute('data-dir') || 'ltr';
            langBtns.forEach((b) => b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'));
            if (subjectEl) subjectEl.textContent = subj;
            if (bodyEl) bodyEl.textContent = body;
            if (surfaceEl) surfaceEl.setAttribute('dir', dir);
        });
    });

    let rafId = null;
    const syncCubeToScroll = () => {
        rafId = null;
        if (reducedMotion || window.innerWidth < 1024) {
            return;
        }
        const rect = section.getBoundingClientRect();
        const maxScroll = Math.max(1, rect.height - window.innerHeight);
        const rawP = clamp01(-rect.top / maxScroll);
        const pos = cubeCurve(rawP);
        section.style.setProperty('--cube-pos', pos.toFixed(4));
        const nearest = Math.max(0, Math.min(tabs.length - 1, Math.round(pos)));
        if (nearest !== currentIdx) {
            activateState(nearest);
        }
    };

    const scheduleCube = () => {
        if (rafId !== null) return;
        rafId = requestAnimationFrame(syncCubeToScroll);
    };

    window.addEventListener('scroll', scheduleCube, { passive: true });
    window.addEventListener('resize', scheduleCube, { passive: true });

    activateState(0);
    syncCubeToScroll();
}

/* ---------- 4. Scroll-Driven 3D Isometric Glass Layers ---------- */
function initIsometricLayers(reducedMotion) {
    const section = document.querySelector('[data-hm-layers]');
    if (!section) return;

    const steps = Array.from(section.querySelectorAll('[data-layer-step]'));
    let activeStep = 0;

    const setStep = (idx) => {
        activeStep = Math.max(0, Math.min(steps.length - 1, idx));
        steps.forEach((step, i) => {
            step.setAttribute('data-active', i === activeStep ? 'true' : 'false');
        });
    };

    steps.forEach((step, idx) => {
        step.addEventListener('click', () => setStep(idx));
    });

    if (reducedMotion || window.innerWidth < 1024) {
        setStep(1);
        return;
    }

    let rafId = null;
    const update = () => {
        rafId = null;
        const rect = section.getBoundingClientRect();
        const range = Math.max(1, rect.height - window.innerHeight);
        const progress = clamp01(-rect.top / range);

        const lift = easeOutCubic(clamp01(progress * 1.25));
        const turn = (progress - 0.5) * 1.1;

        section.style.setProperty('--lift', lift.toFixed(3));
        section.style.setProperty('--turn', turn.toFixed(3));

        if (progress < 0.34) {
            setStep(0);
        } else if (progress < 0.72) {
            setStep(1);
        } else {
            setStep(2);
        }
    };

    const schedule = () => {
        if (rafId !== null) return;
        rafId = requestAnimationFrame(update);
    };

    window.addEventListener('scroll', schedule, { passive: true });
    update();
}

/* ---------- 5. Pointer-Driven 3D Tilt Cards ---------- */
function initTiltCards(reducedMotion) {
    if (reducedMotion) return;
    if (window.matchMedia && !window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        return;
    }

    document.querySelectorAll('[data-hm-tilt]').forEach((card) => {
        card.addEventListener('pointermove', (e) => {
            const r = card.getBoundingClientRect();
            const px = (e.clientX - r.left) / r.width - 0.5;
            const py = (e.clientY - r.top) / r.height - 0.5;
            card.style.setProperty('--tilt-x', `${(-py * 6).toFixed(2)}deg`);
            card.style.setProperty('--tilt-y', `${(px * 6).toFixed(2)}deg`);
        });
        card.addEventListener('pointerleave', () => {
            card.style.setProperty('--tilt-x', '0deg');
            card.style.setProperty('--tilt-y', '0deg');
        });
    });
}

/* ---------- 6. Word-by-Word Lighting Showcase & Ring Timer ---------- */
function initVoiceShowcase(reducedMotion) {
    const root = document.querySelector('[data-hm-voices]');
    if (!root) return;

    const quoteEl = root.querySelector('[data-voice-quote]');
    const pills = Array.from(root.querySelectorAll('[data-voice-pill]'));
    if (!quoteEl || !pills.length) return;

    let currentIdx = 0;
    let timerId = null;

    const renderQuoteWords = (text) => {
        const clean = String(text || '').trim();
        const words = clean.split(/\s+/);
        quoteEl.innerHTML = '';

        const frag = document.createDocumentFragment();
        words.forEach((word, idx) => {
            const span = document.createElement('span');
            span.className = 'hm-quote-word';
            span.style.setProperty('--w-delay', `${Math.min(idx * 28, 720)}ms`);
            span.textContent = idx === 0 ? `“${word}` : (idx === words.length - 1 ? `${word}”` : word);
            frag.appendChild(span);
            if (idx < words.length - 1) {
                frag.appendChild(document.createTextNode(' '));
            }
        });
        quoteEl.appendChild(frag);
    };

    const selectVoice = (idx, restartTimer = true) => {
        currentIdx = ((idx % pills.length) + pills.length) % pills.length;
        pills.forEach((pill, i) => {
            const isActive = i === currentIdx;
            pill.setAttribute('data-active', isActive ? 'true' : 'false');
            pill.setAttribute('aria-pressed', isActive ? 'true' : 'false');

            // Reset SVG progress ring animation cleanly on re-activation
            const circle = pill.querySelector('circle');
            if (circle && isActive && !reducedMotion) {
                circle.style.animation = 'none';
                void circle.getBoundingClientRect();
                circle.style.animation = '';
            }
        });

        const quote = pills[currentIdx].getAttribute('data-quote') || '';
        renderQuoteWords(quote);

        if (restartTimer && !reducedMotion) {
            if (timerId) clearTimeout(timerId);
            timerId = setTimeout(() => selectVoice(currentIdx + 1, true), 6500);
        }
    };

    pills.forEach((pill, idx) => {
        pill.addEventListener('click', () => selectVoice(idx, true));
    });

    selectVoice(0, true);
}

/* ---------- 7. FAQ Interactive Typewriter Help Chat ---------- */
function initFaqTypewriter(reducedMotion) {
    const root = document.querySelector('[data-hm-faq]');
    if (!root) return;

    const buttons = Array.from(root.querySelectorAll('[data-hm-faq-q]'));
    const bubbleEl = root.querySelector('[data-hm-faq-bubble]');
    const answerEl = root.querySelector('[data-hm-faq-answer]');
    if (!buttons.length || !bubbleEl || !answerEl) return;

    let typeTimer = null;

    const showItem = (btn, animate = true) => {
        if (typeTimer) {
            clearInterval(typeTimer);
            typeTimer = null;
        }

        buttons.forEach((b) => {
            b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
        });

        const question = btn.getAttribute('data-question') || '';
        const answer = btn.getAttribute('data-answer') || '';

        bubbleEl.textContent = question;

        if (reducedMotion || !animate) {
            answerEl.textContent = answer;
            return;
        }

        answerEl.innerHTML = '<span class="hm-typed"></span><span class="hm-caret" aria-hidden="true"></span>';
        const typedEl = answerEl.querySelector('.hm-typed');
        let pos = 0;

        typeTimer = setInterval(() => {
            pos += 3;
            if (pos >= answer.length) {
                if (typedEl) typedEl.textContent = answer;
                clearInterval(typeTimer);
                typeTimer = null;
                return;
            }
            if (typedEl) typedEl.textContent = answer.slice(0, pos);
        }, 14);
    };

    buttons.forEach((btn) => {
        btn.addEventListener('click', () => showItem(btn, true));
    });

    // Show first answer fully on initial load so LCP / SEO text is immediately readable
    showItem(buttons[0], false);
}

/* ---------- 8. Non-Blocking GPU Scroll Reveals for Subpage Storefront Cards/Bands ---------- */
function initSubpageStageReveals(reducedMotion) {
    const items = Array.from(document.querySelectorAll('[data-hm-reveal]'));
    if (!items.length) return;

    if (reducedMotion || !('IntersectionObserver' in window)) {
        items.forEach((el) => el.setAttribute('data-hm-visible', 'true'));
        return;
    }

    const foldY = window.innerHeight * 0.96;
    const maxAnimatedHeight = window.innerHeight * 1.15;
    const pending = [];

    items.forEach((el) => {
        const rect = el.getBoundingClientRect();
        // Never hide tall tables/sections at opacity 0 during fast scroll or hash jumps.
        if (rect.top <= foldY || rect.height > maxAnimatedHeight) {
            el.setAttribute('data-hm-visible', 'true');
        } else {
            el.classList.add('hm-reveal-armed');
            pending.push(el);
        }
    });

    if (!pending.length) return;

    const io = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            const target = entry.target;
            target.setAttribute('data-hm-visible', 'true');
            target.classList.remove('hm-reveal-armed');
            io.unobserve(target);
        });
    }, {
        rootMargin: '120px 0px 140px 0px',
        threshold: 0,
    });

    pending.forEach((el) => io.observe(el));
}

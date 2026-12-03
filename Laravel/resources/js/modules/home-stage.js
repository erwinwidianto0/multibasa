/**
 * MultiBasa Homepage Stage & Interactive Animations
 * Mirrors scroll-driven 3D stage reveal, radial light streaks, interactive 3D card stack,
 * isometric layer highlight, pointer-tilt cards, word-by-word quote glow, and FAQ typewriter.
 */

import Lenis from 'lenis';

function detectStagePerfProfile() {
    const w = typeof window !== 'undefined' ? (window.innerWidth || 1280) : 1280;
    const coarse = Boolean(
        typeof window !== 'undefined' &&
        window.matchMedia &&
        window.matchMedia('(pointer: coarse)').matches
    );
    const touchOnly = Boolean(
        coarse &&
        window.matchMedia &&
        window.matchMedia('(hover: none)').matches
    );
    const mem = typeof navigator !== 'undefined' && typeof navigator.deviceMemory === 'number'
        ? navigator.deviceMemory
        : null;
    const cores = typeof navigator !== 'undefined' && typeof navigator.hardwareConcurrency === 'number'
        ? navigator.hardwareConcurrency
        : null;
    const conn = typeof navigator !== 'undefined' ? navigator.connection : null;
    const saveData = Boolean(conn && conn.saveData);
    const slowNet = Boolean(conn && /^(slow-2g|2g|3g)$/.test(String(conn.effectiveType || '')));
    const isMobileViewport = w < 768 || coarse;
    const isUltraLite = Boolean(
        saveData ||
        slowNet ||
        (mem !== null && mem <= 3) ||
        (cores !== null && cores <= 4 && isMobileViewport)
    );
    const isLite = Boolean(
        isUltraLite ||
        isMobileViewport ||
        (mem !== null && mem <= 4) ||
        (cores !== null && cores <= 4)
    );
    return { isLite, isUltraLite, isMobileViewport, coarse, touchOnly };
}

export function initHomeStage() {
    const root = document.querySelector('[data-home-stage-root], [data-storefront-stage-root]');
    if (!root || root.dataset.hmInitialized === '1') return;
    root.dataset.hmInitialized = '1';

    const reducedMotion = Boolean(
        window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches
    );
    const perf = detectStagePerfProfile();
    if (perf.isLite) {
        document.documentElement.setAttribute('data-hm-perf', 'lite');
    }

    // Smart Lenis:
    // - Touch-only phones already have GPU compositor-threaded native momentum scroll (Lenis doesn't
    //   smooth touch by default, so skipping its permanent 60fps RAF loop saves constant mobile CPU).
    // - Desktop keeps exact Lenis smooth scrolling with self-sleeping RAF (0% idle CPU when still).
    let lenis = null;
    if (!reducedMotion && !perf.touchOnly && document.getElementById('stage')) {
        lenis = new Lenis({
            duration: 1.6,
            easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
            anchors: true,
        });
        let prevTime = performance.now();
        let elapsedMs = 0;
        let lenisRafId = null;
        let idleFrames = 0;

        const rafLenis = (now) => {
            lenisRafId = null;
            if (document.hidden) return;
            const dt = Math.max(0, Math.min(now - prevTime, 50));
            prevTime = now;
            elapsedMs += dt;
            lenis.raf(elapsedMs);

            const moving = Boolean(lenis.isScrolling) || Math.abs(lenis.velocity || 0) > 0.001;
            if (moving) {
                idleFrames = 0;
                lenisRafId = requestAnimationFrame(rafLenis);
            } else {
                idleFrames++;
                if (idleFrames < 10) {
                    lenisRafId = requestAnimationFrame(rafLenis);
                }
            }
        };

        const wakeLenis = () => {
            if (document.hidden) return;
            idleFrames = 0;
            if (lenisRafId === null) {
                prevTime = performance.now();
                lenisRafId = requestAnimationFrame(rafLenis);
            }
        };

        const origScrollTo = lenis.scrollTo.bind(lenis);
        lenis.scrollTo = (...args) => {
            wakeLenis();
            return origScrollTo(...args);
        };

        window.addEventListener('wheel', wakeLenis, { passive: true });
        window.addEventListener('scroll', wakeLenis, { passive: true });
        window.addEventListener('keydown', wakeLenis, { passive: true });
        document.addEventListener('click', (e) => {
            if (e.target && e.target.closest && e.target.closest('a[href^="#"]')) {
                wakeLenis();
            }
        }, { passive: true });
        wakeLenis();
    }

    const heroStageEl = document.getElementById('stage');
    const closingStageEl = document.getElementById('get-started');

    // Cached document metrics for Hero stage (eliminates getBoundingClientRect() inside 60fps loops)
    let heroDocTop = 0;
    let heroDocHeight = 0;
    const measureHeroMetrics = () => {
        if (!heroStageEl) return;
        const r = heroStageEl.getBoundingClientRect();
        heroDocTop = r.top + (window.scrollY || 0);
        heroDocHeight = r.height;
    };
    measureHeroMetrics();
    if (heroStageEl && 'ResizeObserver' in window) {
        new ResizeObserver(measureHeroMetrics).observe(heroStageEl);
    }
    window.addEventListener('resize', measureHeroMetrics, { passive: true });
    window.addEventListener('orientationchange', measureHeroMetrics, { passive: true });

    let laptopStages = null;
    const screenVideoCtrl = initScreenVideoStage();
    const auroraCtrl = initAuroraSilkCanvas(reducedMotion, perf);
    let latestRawP = 0;
    let latestO = 0;
    let latestClosingP = 0;

    // Diff-guard caches to skip redundant DOM style/attribute mutations on unchanged frames
    const heroCache = {};
    const setCssVarDiff = (el, cache, prop, val) => {
        if (cache[prop] === val) return;
        cache[prop] = val;
        el.style.setProperty(prop, val);
    };
    const setAttrDiff = (el, cache, attr, val) => {
        if (cache[attr] === val) return;
        cache[attr] = val;
        el.setAttribute(attr, val);
    };

    const applyHeroVisualFrame = ({ targetP, targetO, dampedP, openS, screen, stageRect }) => {
        if (!heroStageEl) return;

        const scrollY = window.scrollY || 0;
        const rect = stageRect || {
            top: heroDocTop - scrollY,
            bottom: heroDocTop + heroDocHeight - scrollY,
            height: heroDocHeight,
        };
        const rawP = typeof targetP === 'number' ? clamp01(targetP) : latestRawP;
        const rawO = typeof targetO === 'number' ? targetO : latestO;
        const D = typeof dampedP === 'number' ? clamp01(dampedP) : rawP;
        const s = typeof openS === 'number' ? clamp01(openS) : smoothstep(clamp01(D / 0.68));

        const copyFade = reducedMotion ? 0 : 1 - smoothstep(clamp01((rawO - 0.08) / 0.36));
        const hintFade = reducedMotion ? 0 : 1 - smoothstep(clamp01(rawO / 0.07));
        const word = reducedMotion ? 1 : smoothstep(clamp01((s - 0.06) / 0.46));
        const wordSink = reducedMotion ? 0.235 : 0.46 - 0.225 * s;
        const fade = reducedMotion ? 1 : smoothstep(clamp01((s - 0.18) / 0.44));
        const watch = reducedMotion ? 1 : smoothstep(clamp01((D - 0.66) / 0.14));
        const lidOpen = reducedMotion || D >= 0.66;

        setCssVarDiff(heroStageEl, heroCache, '--p', D.toFixed(4));
        setCssVarDiff(heroStageEl, heroCache, '--open', s.toFixed(4));
        setCssVarDiff(heroStageEl, heroCache, '--rise', s.toFixed(4));
        setCssVarDiff(heroStageEl, heroCache, '--copy', copyFade.toFixed(4));
        setCssVarDiff(heroStageEl, heroCache, '--hint', hintFade.toFixed(4));
        setCssVarDiff(heroStageEl, heroCache, '--word', word.toFixed(4));
        setCssVarDiff(heroStageEl, heroCache, '--word-sink', wordSink.toFixed(4));
        setCssVarDiff(heroStageEl, heroCache, '--fade', fade.toFixed(4));
        setCssVarDiff(heroStageEl, heroCache, '--watch', watch.toFixed(4));

        setAttrDiff(heroStageEl, heroCache, 'data-lid-open', lidOpen ? 'true' : 'false');
        setAttrDiff(heroStageEl, heroCache, 'data-copy-hidden', copyFade <= 0.02 ? 'true' : 'false');
        setAttrDiff(heroStageEl, heroCache, 'data-watch-visible', watch > 0.35 ? 'true' : 'false');

        if (screen && typeof screen.lidTopY === 'number') {
            const vw = Math.max(1, window.innerWidth);
            const vh = Math.max(1, window.innerHeight);
            const oxPx = screen.lidCenterX ?? vw * 0.5;
            const oyPx = screen.auroraOriginY ?? vh * 0.93;
            if (auroraCtrl) {
                auroraCtrl.setHeroAurora(oxPx, oyPx, s);
            }
        }

        if (screenVideoCtrl) {
            screenVideoCtrl.sync({ s, screen, stageRect: rect });
        }
    };

    const syncHeroLaptopVisual = (rawP, rawO, stageRect) => {
        latestRawP = clamp01(rawP);
        latestO = Math.max(0, rawO);
        if (!laptopStages) {
            applyHeroVisualFrame({
                targetP: latestRawP,
                targetO: latestO,
                dampedP: latestRawP,
                openS: smoothstep(clamp01(latestRawP / 0.68)),
                screen: null,
                stageRect,
            });
            return;
        }
        const frame = laptopStages.updateHero(latestRawP);
        if (frame) {
            applyHeroVisualFrame({
                targetP: latestRawP,
                targetO: latestO,
                dampedP: frame.dampedP,
                openS: frame.openS,
                screen: frame.screen,
                stageRect,
            });
        }
    };

    const closingCache = {};
    const applyClosingVisualFrame = ({ targetP, dampedP, openS, screen }) => {
        if (!closingStageEl) return;

        const rawP = typeof targetP === 'number' ? clamp01(targetP) : latestClosingP;
        const D = reducedMotion ? 1 : (typeof dampedP === 'number' ? clamp01(dampedP) : rawP);
        const s = reducedMotion
            ? 0
            : (typeof openS === 'number' ? clamp01(openS) : Math.max(0, 1 - smoothstep(clamp01((D - 0.06) / 0.74))));

        const fade = reducedMotion ? 0 : smoothstep(clamp01((s - 0.18) / 0.44));
        const word = reducedMotion ? 0 : smoothstep(clamp01((s - 0.06) / 0.46));
        const wordSink = reducedMotion ? 0.46 : 0.46 - 0.225 * s;
        const copy = reducedMotion ? 1 : smoothstep(clamp01((D - 0.56) / 0.30));

        setCssVarDiff(closingStageEl, closingCache, '--p', D.toFixed(4));
        setCssVarDiff(closingStageEl, closingCache, '--open', s.toFixed(4));
        setCssVarDiff(closingStageEl, closingCache, '--fade', fade.toFixed(4));
        setCssVarDiff(closingStageEl, closingCache, '--word', word.toFixed(4));
        setCssVarDiff(closingStageEl, closingCache, '--word-sink', wordSink.toFixed(4));
        setCssVarDiff(closingStageEl, closingCache, '--copy', copy.toFixed(4));
        setAttrDiff(closingStageEl, closingCache, 'data-copy-hidden', !reducedMotion && D <= 0.50 ? 'true' : 'false');

        if (screen && typeof screen.lidTopY === 'number') {
            const vw = Math.max(1, window.innerWidth);
            const vh = Math.max(1, window.innerHeight);
            const oxPx = screen.lidCenterX ?? vw * 0.5;
            const oyPx = screen.auroraOriginY ?? vh * 0.55;
            setCssVarDiff(closingStageEl, closingCache, '--lid-x', `${(screen.lidCenterX ?? vw * 0.5).toFixed(1)}px`);
            setCssVarDiff(closingStageEl, closingCache, '--lid-y', `${screen.lidTopY.toFixed(1)}px`);
            setCssVarDiff(closingStageEl, closingCache, '--lid-w', `${screen.lidWidth.toFixed(1)}px`);
            setCssVarDiff(closingStageEl, closingCache, '--deck-y', `${screen.deckY.toFixed(1)}px`);
            setCssVarDiff(closingStageEl, closingCache, '--fade-from', `${screen.fadeFrom}px`);
            setCssVarDiff(closingStageEl, closingCache, '--fade-span', `${screen.fadeSpan}px`);
            if (auroraCtrl && typeof auroraCtrl.setClosingAurora === 'function') {
                auroraCtrl.setClosingAurora(oxPx, oyPx, s);
            }
        }
    };

    const syncClosingLaptopVisual = (rawP, nearViewport = false) => {
        latestClosingP = clamp01(rawP);
        if (!laptopStages) {
            applyClosingVisualFrame({
                targetP: latestClosingP,
                dampedP: latestClosingP,
                openS: 1 - smoothstep(clamp01((latestClosingP - 0.06) / 0.74)),
                screen: null,
            });
            return;
        }
        const frame = laptopStages.updateClosing(latestClosingP, nearViewport);
        if (frame) {
            applyClosingVisualFrame({
                targetP: latestClosingP,
                dampedP: frame.dampedP,
                openS: frame.openS,
                screen: frame.screen,
            });
        }
    };

    const hasLaptopCanvas = Boolean(document.querySelector('[data-hm-laptop-canvas]'));
    if (hasLaptopCanvas) {
        import('./home-laptop-3d.js')
            .then(({ mountLaptopStages }) => {
                laptopStages = mountLaptopStages({
                    onHeroFrame: (frame) => {
                        if (!heroStageEl || !frame) return;
                        applyHeroVisualFrame({
                            targetP: latestRawP,
                            targetO: latestO,
                            dampedP: frame.dampedP,
                            openS: frame.openS,
                            screen: frame.screen,
                        });
                    },
                    onClosingFrame: (frame) => {
                        if (!frame) return;
                        applyClosingVisualFrame({
                            targetP: latestClosingP,
                            dampedP: frame.dampedP,
                            openS: frame.openS,
                            screen: frame.screen,
                        });
                    },
                });
                window.dispatchEvent(new CustomEvent('mlbs:laptop-ready'));
            })
            .catch(() => {});
    }

    initHeaderNightTracker();
    initHeroScrollStage(reducedMotion, syncHeroLaptopVisual, lenis);
    initClosingScrollStage(reducedMotion, syncClosingLaptopVisual);
    initStackShowcase(reducedMotion, lenis);
    initIsometricLayers(reducedMotion, lenis);
    initTiltCards(reducedMotion);
    initVoiceShowcase(reducedMotion);
    initFaqTypewriter(reducedMotion);
    initSubpageStageReveals(reducedMotion);
    initOffscreenAnimationCulling();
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

/* ---------- 0a. Floating Pill Header Contrast Tracker (Aurora Glass vs Sheet Obsidian, Zero-Reflow Cached) ---------- */
function initHeaderNightTracker() {
    const header = document.getElementById('siteHeader');
    if (!header || !document.body.classList.contains('arc-storefront-stage-page')) return;

    const auroraZones = Array.from(
        document.querySelectorAll('#stage, #get-started, .hm-subpage-hero, .hm-docs-aurora-cap, .hm-auth-stage')
    );
    const sheets = Array.from(document.querySelectorAll('.hm-sheet, .hm-docs-sheet, .hm-docs-lower-sheet'));
    const footer = document.querySelector('footer.arc-footer');

    let auroraBounds = [];
    let sheetBounds = [];
    let footerDocTop = Infinity;
    let lastNightVal = '';

    const measureBounds = () => {
        const sy = window.scrollY || 0;
        auroraBounds = auroraZones.map((el) => {
            const r = el.getBoundingClientRect();
            return { top: r.top + sy, bottom: r.bottom + sy, height: r.height };
        });
        sheetBounds = sheets.map((el) => {
            const r = el.getBoundingClientRect();
            return { top: r.top + sy, bottom: r.bottom + sy, height: r.height };
        });
        footerDocTop = footer ? (footer.getBoundingClientRect().top + sy) : Infinity;
    };

    let ticking = false;
    const evaluate = () => {
        ticking = false;
        const sampleDocY = (window.scrollY || 0) + 38;
        let inAurora = false;
        for (let i = 0; i < auroraBounds.length; i++) {
            const b = auroraBounds[i];
            if (b.height > 0 && b.top <= sampleDocY && b.bottom >= sampleDocY + 14) {
                inAurora = true;
                break;
            }
        }
        if (inAurora) {
            for (let i = 0; i < sheetBounds.length; i++) {
                const sb = sheetBounds[i];
                if (sb.height > 0 && sb.top <= sampleDocY && sb.bottom >= sampleDocY) {
                    inAurora = false;
                    break;
                }
            }
        }
        if (inAurora && footerDocTop <= sampleDocY) {
            inAurora = false;
        }
        const nextVal = inAurora ? 'false' : 'true';
        if (nextVal !== lastNightVal) {
            lastNightVal = nextVal;
            header.setAttribute('data-header-night', nextVal);
        }
    };

    const schedule = () => {
        if (ticking) return;
        ticking = true;
        requestAnimationFrame(evaluate);
    };

    const remeasureAndEval = () => {
        measureBounds();
        evaluate();
    };

    if ('ResizeObserver' in window) {
        const ro = new ResizeObserver(remeasureAndEval);
        auroraZones.forEach((el) => ro.observe(el));
        sheets.forEach((el) => ro.observe(el));
        if (footer) ro.observe(footer);
    }

    remeasureAndEval();
    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', remeasureAndEval, { passive: true });
    window.addEventListener('orientationchange', remeasureAndEval, { passive: true });
    window.addEventListener('arc-theme-changed', schedule);
}

/* ---------- 0b. Exact Reference Living Silk Aurora Shader (GPU-Optimized Trig-Free + Adaptive Scale) ---------- */
function initAuroraSilkCanvas(reducedMotion, perf = {}) {
    const canvases = Array.from(document.querySelectorAll('.hm-aurora-canvas'));
    if (!canvases.length) {
        return { setHeroAurora() {}, setClosingAurora() {} };
    }

    let isLiteMode = Boolean(perf.isLite);
    let isUltraLite = Boolean(perf.isUltraLite);

    const AURORA_THEMES = {
        dark: {
            floor: [0x03 / 255, 0x06 / 255, 0x05 / 255],
            base: [0x03 / 255, 0x08 / 255, 0x06 / 255],
            mid: [0x07 / 255, 0x35 / 255, 0x26 / 255],
            glow: [0x0d / 255, 0x67 / 255, 0x4e / 255],
            haze: [0x9a / 255, 0xec / 255, 0xcd / 255],
        },
        light: {
            floor: [0xf1 / 255, 0xf7 / 255, 0xf6 / 255],
            base: [0xf2 / 255, 0xf5 / 255, 0xf2 / 255],
            mid: [0xc6 / 255, 0xea / 255, 0xd9 / 255],
            glow: [0x84 / 255, 0xd6 / 255, 0xb6 / 255],
            haze: [0x27 / 255, 0xbf / 255, 0x8a / 255],
        },
    };

    const initialTheme = document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
    const curColors = {
        floor: [...AURORA_THEMES[initialTheme].floor],
        base: [...AURORA_THEMES[initialTheme].base],
        mid: [...AURORA_THEMES[initialTheme].mid],
        glow: [...AURORA_THEMES[initialTheme].glow],
        haze: [...AURORA_THEMES[initialTheme].haze],
    };
    let lastColorUpdateMs = performance.now();
    let themeSettled = true;

    let heroOriginPx = null;
    let heroProgress = 0.0;
    let closingOriginPx = null;
    let closingProgress = 1.0;

    const VERT_SRC = `
        attribute vec2 a_pos;
        void main() {
            gl_Position = vec4(a_pos, 0.0, 1.0);
        }
    `;

    // Hybrid precision (mediump for noise/color FP16 2x mobile GPU speed, highp for coordinates/arcs)
    // + trig-free polynomial gradient hash (eliminates 28 sin/cos ops per pixel, identical fluid silk noise)
    const FRAG_SRC = `
        precision mediump float;
        uniform highp vec2 uRes;
        uniform highp vec2 uCss;
        uniform highp vec2 uOrigin;
        uniform highp float uTime;
        uniform float uProgress;
        uniform float uArcWidth;
        uniform vec3 uFloor;
        uniform vec3 uBase;
        uniform vec3 uMid;
        uniform vec3 uGlow;
        uniform vec3 uHaze;

        vec2 grad2(vec2 p) {
            vec3 p3 = fract(vec3(p.xyx) * vec3(0.1031, 0.1030, 0.0973));
            p3 += dot(p3, p3.yzx + 33.33);
            vec2 g = fract((p3.xx + p3.yz) * p3.zy) * 2.0 - 1.0;
            return normalize(g + vec2(0.0001));
        }

        float noise(vec2 p) {
            vec2 i = floor(p);
            vec2 f = fract(p);
            vec2 u = f * f * (3.0 - 2.0 * f);
            float a = dot(grad2(i), f);
            float b = dot(grad2(i + vec2(1.0, 0.0)), f - vec2(1.0, 0.0));
            float c = dot(grad2(i + vec2(0.0, 1.0)), f - vec2(0.0, 1.0));
            float d = dot(grad2(i + vec2(1.0, 1.0)), f - vec2(1.0, 1.0));
            return 0.5 + 0.5 * mix(mix(a, b, u.x), mix(c, d, u.x), u.y);
        }

        vec2 flow(vec2 p, float t) {
            float a = noise(p + vec2(t * 0.08, -t * 0.06)) - 0.5;
            float b = noise(p * 1.13 + vec2(-t * 0.07 + 3.1, t * 0.09 + 1.7)) - 0.5;
            return vec2(a, b) * 1.45;
        }

        float arc(highp vec2 px, highp vec2 pivot, highp float rad, float width) {
            highp float d = abs(length(px - pivot) - rad);
            return smoothstep(width, 0.0, float(d));
        }

        void main() {
            highp vec2 px = gl_FragCoord.xy * (uCss / max(uRes, vec2(1.0)));
            vec2 uv = vec2(px / max(uCss, vec2(1.0)));
            highp float unit = max(uCss.y, 1.0);
            highp vec2 origin = vec2(uOrigin.x, uCss.y - uOrigin.y);
            vec2 p = vec2((px - origin) / unit);
            float t = float(uTime);
            float open = uProgress;

            float anchor = smoothstep(0.0, 0.55, length(p));
            vec2 q = p + flow(p * 1.05 + vec2(2.3, 2.3), t) * 0.5 * anchor;
            q += flow(q * 2.1 - vec2(5.7, 5.7), t * 1.35) * 0.12 * anchor;

            float r = length(q);
            float lift = q.y / (r + 0.0001);
            float up = smoothstep(-0.7, 0.5, lift);
            float angle = atan(q.x, q.y);

            // Radial bloom
            float a0 = angle / 0.6;
            float crown = 1.0 - open * 0.62 * exp(-(a0 * a0));
            float a1 = angle / mix(0.74, 1.1, open);
            float cone = mix(1.0, exp(-(a1 * a1)), smoothstep(0.0, 0.34, r));
            float reach = mix(0.58, 0.42, open);
            float bloom = exp(-pow(r / reach, 1.6)) * mix(0.25, 1.0, cone) * mix(0.8, 0.3, open);

            // Traveling wave veil
            float phase = r * 2.3 - t * 0.3 - open * 1.3 + noise(q * 1.2 + vec2(0.0, -t * 0.1)) * 1.6;
            float band = 0.5 + 0.5 * sin(phase * 3.14159265);
            float b2 = band * band;
            float veil = b2 * b2 * exp(-r * 1.2) * up * crown * smoothstep(0.1, 0.46, r);

            // Top ceiling sheen
            float sway = noise(vec2(uv.x * 2.2 + t * 0.08, t * 0.06 + 1.7));
            float ceiling = smoothstep(0.7, 1.14, uv.y + sway * 0.16 + abs(uv.x - 0.5) * 0.14 + (uv.x - 0.5) * 0.1) * 0.9;

            // Rays
            float ray = noise(vec2(angle * 6.5, t * 0.2));
            ray = pow(clamp(ray * 1.5 + 0.3, 0.0, 1.0), 2.4) * exp(-r * 1.5) * smoothstep(0.05, 0.32, r) * up * 0.3;

            // Screen-blend luminance combine + corner vignette
            float light = 1.0 - (1.0 - min(bloom, 0.95)) * (1.0 - min(veil * 0.95, 0.95)) * (1.0 - ceiling) * (1.0 - ray);
            light *= mix(0.94, 1.06, open);
            float corner = smoothstep(0.55, 0.0, uv.y) * smoothstep(0.16, 0.56, abs(uv.x - 0.5));
            light *= 1.0 - corner * 0.85;

            // Palette ramp
            vec3 color = uBase;
            color = mix(color, uMid,  smoothstep(0.0, 0.36, light));
            color = mix(color, uGlow, smoothstep(0.26, 0.70, light));
            color = mix(color, uHaze, smoothstep(0.68, 1.00, light) * 0.62);
            color = mix(uFloor, color, smoothstep(0.0, 0.20, uv.y));

            // 3 subtle concentric 1.3px arcs (anti-aliased cleanly across adaptive render scales)
            highp vec2 pivot = vec2(uCss.x * 1.08, uCss.y * 1.32);
            float lines = arc(px, pivot, unit * 0.62, uArcWidth) * 0.5
                        + arc(px, pivot, unit * 0.86, uArcWidth) * 0.75
                        + arc(px, vec2(uCss.x * -0.1, uCss.y * 1.6), unit * 0.98, uArcWidth) * 0.4;
            color = mix(color, uHaze, lines * 0.1 * smoothstep(0.35, 1.0, uv.y));

            float dither = fract(52.9829189 * fract(dot(gl_FragCoord.xy, vec2(0.06711056, 0.00583715))));
            color += (dither - 0.5) / 160.0;
            gl_FragColor = vec4(clamp(color, 0.0, 1.0), 1.0);
        }
    `;

    const compileShader = (gl, type, src) => {
        const shader = gl.createShader(type);
        if (!shader) return null;
        gl.shaderSource(shader, src);
        gl.compileShader(shader);
        if (!gl.getShaderParameter(shader, gl.COMPILE_STATUS)) {
            gl.deleteShader(shader);
            return null;
        }
        return shader;
    };

    const createRenderer = (canvas) => {
        const isHeroCanvas = Boolean(canvas.closest('#stage'));
        const isClosingCanvas = Boolean(canvas.closest('#get-started'));
        let cachedCssW = Math.max(1, canvas.clientWidth || window.innerWidth || 720);
        let cachedCssH = Math.max(1, canvas.clientHeight || window.innerHeight || 480);

        if ('ResizeObserver' in window) {
            new ResizeObserver((entries) => {
                for (let i = 0; i < entries.length; i++) {
                    const cr = entries[i].contentRect;
                    if (cr && cr.width > 0 && cr.height > 0) {
                        cachedCssW = Math.max(1, Math.round(cr.width));
                        cachedCssH = Math.max(1, Math.round(cr.height));
                    }
                }
            }).observe(canvas);
        }

        let gl = null;
        try {
            gl = canvas.getContext('webgl', {
                alpha: false,
                antialias: false,
                depth: false,
                stencil: false,
                powerPreference: 'low-power',
            });
        } catch {
            gl = null;
        }

        if (gl) {
            const vs = compileShader(gl, gl.VERTEX_SHADER, VERT_SRC);
            const fs = compileShader(gl, gl.FRAGMENT_SHADER, FRAG_SRC);
            if (vs && fs) {
                const prog = gl.createProgram();
                gl.attachShader(prog, vs);
                gl.attachShader(prog, fs);
                gl.linkProgram(prog);
                if (gl.getProgramParameter(prog, gl.LINK_STATUS)) {
                    const buf = gl.createBuffer();
                    gl.bindBuffer(gl.ARRAY_BUFFER, buf);
                    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW);
                    const aPos = gl.getAttribLocation(prog, 'a_pos');
                    const uRes = gl.getUniformLocation(prog, 'uRes');
                    const uCss = gl.getUniformLocation(prog, 'uCss');
                    const uOrigin = gl.getUniformLocation(prog, 'uOrigin');
                    const uTime = gl.getUniformLocation(prog, 'uTime');
                    const uProgress = gl.getUniformLocation(prog, 'uProgress');
                    const uArcWidth = gl.getUniformLocation(prog, 'uArcWidth');
                    const uFloor = gl.getUniformLocation(prog, 'uFloor');
                    const uBase = gl.getUniformLocation(prog, 'uBase');
                    const uMid = gl.getUniformLocation(prog, 'uMid');
                    const uGlow = gl.getUniformLocation(prog, 'uGlow');
                    const uHaze = gl.getUniformLocation(prog, 'uHaze');

                    // Bind program & static fullscreen quad ONCE at init (zero redundant GL state calls per frame)
                    gl.useProgram(prog);
                    gl.bindBuffer(gl.ARRAY_BUFFER, buf);
                    gl.enableVertexAttribArray(aPos);
                    gl.vertexAttribPointer(aPos, 2, gl.FLOAT, false, 0, 0);

                    return {
                        draw(tSec, colors) {
                            const cssW = cachedCssW;
                            const cssH = cachedCssH;
                            const renderScale = isUltraLite
                                ? 0.45
                                : (isLiteMode ? 0.55 : Math.min(window.devicePixelRatio || 1, 1.0));
                            const cw = Math.max(220, Math.round(cssW * renderScale));
                            const ch = Math.max(140, Math.round(cssH * renderScale));
                            if (canvas.width !== cw || canvas.height !== ch) {
                                canvas.width = cw;
                                canvas.height = ch;
                                gl.viewport(0, 0, cw, ch);
                            }
                            const ox = isHeroCanvas
                                ? (heroOriginPx ? heroOriginPx.x : cssW * 0.5)
                                : (isClosingCanvas ? (closingOriginPx ? closingOriginPx.x : cssW * 0.5) : cssW * 0.5);
                            const oy = isHeroCanvas
                                ? (heroOriginPx ? heroOriginPx.y : cssH * 0.93)
                                : (isClosingCanvas ? (closingOriginPx ? closingOriginPx.y : cssH * 0.55) : cssH * 0.55);

                            const arcWidth = Math.max(1.3, (cssH / Math.max(1, ch)) * 1.12);
                            gl.uniform2f(uRes, cw, ch);
                            gl.uniform2f(uCss, cssW, cssH);
                            gl.uniform2f(uOrigin, ox, oy);
                            gl.uniform1f(uTime, (tSec * 0.7) % 628.3185);
                            gl.uniform1f(
                                uProgress,
                                isHeroCanvas ? heroProgress : (isClosingCanvas ? closingProgress : 0.45)
                            );
                            gl.uniform1f(uArcWidth, arcWidth);
                            gl.uniform3fv(uFloor, colors.floor);
                            gl.uniform3fv(uBase, colors.base);
                            gl.uniform3fv(uMid, colors.mid);
                            gl.uniform3fv(uGlow, colors.glow);
                            gl.uniform3fv(uHaze, colors.haze);
                            gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
                        },
                    };
                }
            }
        }

        return {
            draw(tSec, colors, isLight) {
                const w = 480;
                const h = 300;
                if (canvas.width !== w || canvas.height !== h) {
                    canvas.width = w;
                    canvas.height = h;
                }
                const ctx = canvas.getContext('2d');
                if (!ctx) return;

                const bgGrad = ctx.createLinearGradient(0, 0, 0, h);
                if (isLight) {
                    bgGrad.addColorStop(0, '#c6ead9');
                    bgGrad.addColorStop(0.55, '#eef5f1');
                    bgGrad.addColorStop(1, '#F1F7F6');
                } else {
                    bgGrad.addColorStop(0, '#073526');
                    bgGrad.addColorStop(0.55, '#03150f');
                    bgGrad.addColorStop(1, '#030605');
                }
                ctx.fillStyle = bgGrad;
                ctx.fillRect(0, 0, w, h);
            },
        };
    };

    const renderers = new WeakMap();
    const visibleSet = new Set();
    let animId = null;
    let lastDrawMs = 0;
    const startTime = performance.now();

    const stepThemeColors = (dtMs, isLight) => {
        if (themeSettled) return;
        const target = AURORA_THEMES[isLight ? 'light' : 'dark'];
        const factor = 1 - Math.pow(0.9, Math.min(60, Math.max(1, dtMs)) / 16.6667);
        let maxDiff = 0;
        for (const key of ['floor', 'base', 'mid', 'glow', 'haze']) {
            for (let c = 0; c < 3; c++) {
                const diff = target[key][c] - curColors[key][c];
                curColors[key][c] += diff * factor;
                const absDiff = Math.abs(diff);
                if (absDiff > maxDiff) maxDiff = absDiff;
            }
        }
        if (maxDiff < 0.0015) {
            for (const key of ['floor', 'base', 'mid', 'glow', 'haze']) {
                curColors[key][0] = target[key][0];
                curColors[key][1] = target[key][1];
                curColors[key][2] = target[key][2];
            }
            themeSettled = true;
        }
    };

    const drawCanvas = (canvas, tSec, isLight) => {
        let renderer = renderers.get(canvas);
        if (!renderer) {
            renderer = createRenderer(canvas);
            renderers.set(canvas, renderer);
        }
        renderer.draw(tSec, curColors, isLight);
    };

    const renderVisible = (now = performance.now()) => {
        const dtMs = now - lastColorUpdateMs;
        lastColorUpdateMs = now;
        lastDrawMs = now;
        const isLight = document.documentElement.getAttribute('data-theme') === 'light';
        stepThemeColors(dtMs, isLight);
        const tSec = reducedMotion ? 6.0 : (now - startTime) * 0.001 + 2.0;
        visibleSet.forEach((c) => drawCanvas(c, tSec, isLight));
    };

    const tick = (now) => {
        animId = null;
        if (visibleSet.size === 0 || document.hidden || reducedMotion) return;
        // On lite/budget phones, gently pace slow ambient aurora mist at 30fps (60fps burst during theme toggle)
        const minIntervalMs = (isLiteMode && themeSettled) ? 32 : 0;
        if (minIntervalMs === 0 || (now - lastDrawMs) >= minIntervalMs) {
            renderVisible(now);
        }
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
            if (visibleSet.size > 0) {
                renderVisible();
                ensureLoop();
            } else if (animId !== null) {
                cancelAnimationFrame(animId);
                animId = null;
            }
        }, { rootMargin: '120px 0px' });
        canvases.forEach((c) => io.observe(c));
    } else {
        canvases.forEach((c) => visibleSet.add(c));
        renderVisible();
        ensureLoop();
    }

    window.addEventListener('arc-theme-changed', () => {
        const isLight = document.documentElement.getAttribute('data-theme') === 'light';
        const target = AURORA_THEMES[isLight ? 'light' : 'dark'];
        if (reducedMotion) {
            for (const key of ['floor', 'base', 'mid', 'glow', 'haze']) {
                curColors[key] = [...target[key]];
            }
            themeSettled = true;
        } else {
            themeSettled = false;
        }
        renderVisible();
    });
    window.addEventListener('mlbs:perf-lite', () => {
        isLiteMode = true;
        isUltraLite = true;
    });
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) ensureLoop();
    });

    return {
        setHeroAurora(oxPx, oyPx, openProgress) {
            heroOriginPx = { x: oxPx, y: oyPx };
            heroProgress = clamp01(openProgress);
        },
        setClosingAurora(oxPx, oyPx, openProgress) {
            closingOriginPx = { x: oxPx, y: oyPx };
            closingProgress = clamp01(openProgress);
        },
    };
}

/* ---------- 1. Scroll-Driven Aurora Hero + Lenis Scroll Cue ---------- */
function initHeroScrollStage(reducedMotion, onHeroScroll, lenis) {
    const stage = document.getElementById('stage');
    if (!stage) return;

    const stickyEl = stage.querySelector('.hm-hero-sticky');
    const cueBtn = stage.querySelector('[data-hm-scroll-open]');

    if (cueBtn) {
        cueBtn.addEventListener('click', () => {
            const top = stage.getBoundingClientRect().top + window.scrollY;
            const L = stickyEl ? Math.max(1, stickyEl.offsetHeight) : Math.max(1, window.innerHeight);
            const targetY = top + Math.max(240, (stage.offsetHeight - L) * 0.88);
            if (lenis && !reducedMotion) {
                lenis.scrollTo(targetY, { duration: 1.6 });
            } else {
                window.scrollTo({
                    top: targetY,
                    behavior: reducedMotion ? 'auto' : 'smooth',
                });
            }
        });
    }

    let rafId = null;
    let cachedDocTop = 0;
    let cachedHeight = 1;
    let cachedStickyH = Math.max(1, window.innerHeight);

    const measure = () => {
        const r = stage.getBoundingClientRect();
        cachedDocTop = r.top + (window.scrollY || 0);
        cachedHeight = Math.max(1, r.height);
        cachedStickyH = stickyEl ? Math.max(1, stickyEl.offsetHeight) : Math.max(1, window.innerHeight);
    };

    const update = () => {
        rafId = null;
        const sy = window.scrollY || 0;
        const top = cachedDocTop - sy;
        const rect = { top, bottom: top + cachedHeight, height: cachedHeight };
        const L = cachedStickyH;
        const H = Math.max(1, cachedHeight - L);
        const scrolled = Math.max(0, Math.min(H, -top));
        const rawP = reducedMotion ? 0.88 : clamp01(scrolled / H);
        const rawO = reducedMotion ? 1.5 : scrolled / L;
        if (onHeroScroll) onHeroScroll(rawP, rawO, rect);
    };

    const scheduleUpdate = () => {
        if (rafId !== null) return;
        rafId = requestAnimationFrame(update);
    };

    const remeasureAndUpdate = () => {
        measure();
        scheduleUpdate();
    };

    const scheduleRotate = () => {
        remeasureAndUpdate();
        setTimeout(remeasureAndUpdate, 90);
    };

    if ('ResizeObserver' in window) {
        const ro = new ResizeObserver(remeasureAndUpdate);
        ro.observe(stage);
        if (stickyEl) ro.observe(stickyEl);
    }

    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) scheduleUpdate();
            });
        });
        io.observe(stage);
    }

    measure();
    update();
    window.addEventListener('scroll', scheduleUpdate, { passive: true });
    window.addEventListener('arc-theme-changed', scheduleUpdate);
    window.addEventListener('mlbs:laptop-ready', scheduleUpdate);
    window.addEventListener('resize', remeasureAndUpdate, { passive: true });
    window.addEventListener('orientationchange', scheduleRotate, { passive: true });
}

/* ---------- 1b. In-Screen 3D-Projected Multilingual Preview GIF Portal (matrix3d homography) ---------- */
function computeMatrix3d(srcW, srcH, c) {
    if (!c || c.length !== 4 || srcW <= 0 || srcH <= 0) return null;
    const pts = [
        [0, 0, c[0].x, c[0].y],
        [srcW, 0, c[1].x, c[1].y],
        [0, srcH, c[2].x, c[2].y],
        [srcW, srcH, c[3].x, c[3].y],
    ];
    const A = [];
    const b = [];
    for (let i = 0; i < 4; i++) {
        const [x, y, u, v] = pts[i];
        A.push([x, y, 1, 0, 0, 0, -u * x, -u * y]);
        b.push(u);
        A.push([0, 0, 0, x, y, 1, -v * x, -v * y]);
        b.push(v);
    }

    const n = 8;
    for (let col = 0; col < n; col++) {
        let piv = col;
        let maxAbs = Math.abs(A[col][col]);
        for (let r = col + 1; r < n; r++) {
            const val = Math.abs(A[r][col]);
            if (val > maxAbs) {
                maxAbs = val;
                piv = r;
            }
        }
        if (maxAbs < 1e-8) return null;
        if (piv !== col) {
            [A[col], A[piv]] = [A[piv], A[col]];
            [b[col], b[piv]] = [b[piv], b[col]];
        }
        const div = A[col][col];
        for (let j = col; j < n; j++) A[col][j] /= div;
        b[col] /= div;
        for (let r = 0; r < n; r++) {
            if (r === col) continue;
            const factor = A[r][col];
            if (factor === 0) continue;
            for (let j = col; j < n; j++) A[r][j] -= factor * A[col][j];
            b[r] -= factor * b[col];
        }
    }

    const h = b;
    return `matrix3d(${h[0].toFixed(6)},${h[3].toFixed(6)},0,${h[6].toFixed(7)},${h[1].toFixed(6)},${h[4].toFixed(6)},0,${h[7].toFixed(7)},0,0,1,0,${h[2].toFixed(3)},${h[5].toFixed(3)},0,1)`;
}

function initScreenVideoStage() {
    const portal = document.getElementById('mlbs-studio-root');
    const stage = document.getElementById('stage');
    if (!portal || !portal.classList.contains('hm-screen-portal')) return null;

    const PORTAL_W = 1240;
    const PORTAL_H = 800;
    const STATIC_RADIUS = `${Math.max(10, Math.round(PORTAL_H * 0.021))}px`;
    let isPortalOpen = false;
    let portalM3dInitialized = false;
    let lastM3d = '';
    const stageVarCache = {};

    const setStageVar = (prop, val) => {
        if (!stage || stageVarCache[prop] === val) return;
        stageVarCache[prop] = val;
        stage.style.setProperty(prop, val);
    };

    const setPortalActive = (active, screen) => {
        if (screen && screen.width > 0 && screen.height > 0) {
            if (active || isPortalOpen) {
                const m3d = screen.corners ? computeMatrix3d(PORTAL_W, PORTAL_H, screen.corners) : null;
                if (m3d) {
                    if (!portalM3dInitialized) {
                        portalM3dInitialized = true;
                        portal.style.left = '0px';
                        portal.style.top = '0px';
                        portal.style.width = `${PORTAL_W}px`;
                        portal.style.height = `${PORTAL_H}px`;
                        portal.style.setProperty('--hm-screen-radius', STATIC_RADIUS);
                    }
                    if (m3d !== lastM3d) {
                        lastM3d = m3d;
                        portal.style.transform = m3d;
                    }
                } else {
                    portalM3dInitialized = false;
                    lastM3d = '';
                    portal.style.transform = '';
                    portal.style.left = `${screen.left.toFixed(2)}px`;
                    portal.style.top = `${screen.top.toFixed(2)}px`;
                    portal.style.width = `${screen.width.toFixed(2)}px`;
                    portal.style.height = `${screen.height.toFixed(2)}px`;
                    portal.style.setProperty('--hm-screen-radius', `${screen.radius}px`);
                }
            }

            if (stage && typeof screen.lidTopY === 'number') {
                setStageVar('--lid-x', `${(screen.lidCenterX ?? (window.innerWidth * 0.5)).toFixed(1)}px`);
                setStageVar('--lid-y', `${screen.lidTopY.toFixed(1)}px`);
                setStageVar('--lid-w', `${screen.lidWidth.toFixed(1)}px`);
                setStageVar('--deck-y', `${screen.deckY.toFixed(1)}px`);
                setStageVar('--fade-from', `${screen.fadeFrom}px`);
                setStageVar('--fade-span', `${screen.fadeSpan}px`);
            }
        }

        if (active === isPortalOpen) return;
        isPortalOpen = active;
        portal.setAttribute('data-open', active ? 'true' : 'false');
    };

    return {
        sync({ s, screen, stageRect }) {
            const rectValid = Boolean(screen && screen.width > 90 && screen.height > 55);
            let inViewBand = true;
            if (stageRect && screen) {
                const stickyShiftY = Math.min(0, stageRect.bottom - window.innerHeight);
                const screenViewportTop = screen.top + stickyShiftY;
                inViewBand =
                    stageRect.bottom >= window.innerHeight - 80 &&
                    screenViewportTop >= 8 &&
                    screenViewportTop + screen.height <= window.innerHeight + 60;
            }
            const shouldShow = Boolean(rectValid && s >= 0.90 && inViewBand);
            setPortalActive(shouldShow, screen);
        },
    };
}

/* ---------- 2. Closing Aurora Stage (3D Closing Laptop, Zero-Reflow + Lazy Trigger) ---------- */
function initClosingScrollStage(reducedMotion, syncClosing) {
    const closing = document.getElementById('get-started');
    if (!closing) return;

    const stickyEl = closing.querySelector('.hm-closing-sticky');

    if (reducedMotion) {
        if (syncClosing) syncClosing(1, true);
        return;
    }

    let rafId = null;
    let cachedDocTop = 0;
    let cachedHeight = 1;
    let cachedStickyH = Math.max(1, window.innerHeight);

    const measure = () => {
        const r = closing.getBoundingClientRect();
        cachedDocTop = r.top + (window.scrollY || 0);
        cachedHeight = Math.max(1, r.height);
        cachedStickyH = stickyEl ? Math.max(1, stickyEl.offsetHeight) : Math.max(1, window.innerHeight);
    };

    const update = () => {
        rafId = null;
        const sy = window.scrollY || 0;
        const top = cachedDocTop - sy;
        const vh = Math.max(1, window.innerHeight);
        const nearViewport = top <= vh + 900 && (top + cachedHeight) >= -400;
        if (!nearViewport) return;
        const L = cachedStickyH;
        const H = Math.max(1, cachedHeight - L);
        const scrolled = Math.max(0, Math.min(H, -top));
        const rawP = clamp01(scrolled / H);
        if (syncClosing) syncClosing(rawP, true);
    };

    const schedule = () => {
        if (rafId !== null) return;
        rafId = requestAnimationFrame(update);
    };

    const remeasureAndSchedule = () => {
        measure();
        schedule();
    };

    const scheduleRotate = () => {
        remeasureAndSchedule();
        setTimeout(remeasureAndSchedule, 90);
    };

    if ('ResizeObserver' in window) {
        const ro = new ResizeObserver(remeasureAndSchedule);
        ro.observe(closing);
        if (stickyEl) ro.observe(stickyEl);
    }

    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', remeasureAndSchedule, { passive: true });
    window.addEventListener('orientationchange', scheduleRotate, { passive: true });
    window.addEventListener('mlbs:laptop-ready', remeasureAndSchedule);
    window.addEventListener('arc-theme-changed', schedule);
    measure();
    update();
}

/* ---------- 3. Scroll-Driven 3D Cylinder Showcase ---------- */
function initStackShowcase(reducedMotion, lenis) {
    const section = document.querySelector('[data-hm-stack]');
    if (!section) return;

    const tabs = Array.from(section.querySelectorAll('[data-stack-tab]'));
    const cards = Array.from(section.querySelectorAll('[data-stack-card]'));
    if (!tabs.length || !cards.length) return;

    const dims = cards.map((card) => card.querySelector('[data-stack-dim]'));
    const maxIdx = Math.max(1, cards.length - 1);

    const isDesktop3D = () =>
        !reducedMotion &&
        Boolean(window.matchMedia && window.matchMedia('(min-width: 1024px) and (min-height: 660px)').matches);

    let activeIdx = 0;
    let targetPos = 0;
    let currentPos = 0;
    let lastScrollTs = 0;
    let lastFrameTs = 0;
    let animRaf = null;
    let scrollRaf = null;

    // Exact reference dwell-then-turn smoothstep curve across cards 0..3
    const scrollToPos = (progress) => {
        const s = clamp01(progress) * maxIdx;
        const a = Math.min(Math.floor(s), Math.max(0, maxIdx - 1));
        const t = clamp01((s - a - 0.24) / 0.52);
        return a + t * t * (3 - 2 * t);
    };

    const activateState = (nextIdx, allowInert = true) => {
        const idx = Math.max(0, Math.min(tabs.length - 1, nextIdx));
        activeIdx = idx;

        tabs.forEach((tab, i) => {
            const active = i === idx;
            tab.setAttribute('data-active', active ? 'true' : 'false');
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
            tab.setAttribute('aria-expanded', active ? 'true' : 'false');
            tab.setAttribute('aria-current', active ? 'step' : 'false');
            tab.setAttribute('tabindex', active ? '0' : '-1');
        });

        cards.forEach((card, i) => {
            const active = i === idx;
            card.setAttribute('data-active', active ? 'true' : 'false');
            if (allowInert) {
                if (active) {
                    card.removeAttribute('inert');
                } else {
                    card.setAttribute('inert', '');
                }
            } else {
                card.removeAttribute('inert');
            }
        });
    };

    const renderCylinder = (pos) => {
        cards.forEach((card, idx) => {
            const delta = idx - pos;
            const visible = Math.abs(delta) <= 1.45;
            card.style.visibility = visible ? 'visible' : 'hidden';
            card.style.setProperty('--turn', `${(-(62 * delta)).toFixed(2)}deg`);
            const dimEl = dims[idx];
            if (dimEl) {
                dimEl.style.opacity = Math.min(0.52 * Math.abs(delta), 0.78).toFixed(3);
            }
        });
    };

    const clearCylinderStyles = () => {
        if (animRaf !== null) {
            cancelAnimationFrame(animRaf);
            animRaf = null;
        }
        cards.forEach((card, idx) => {
            card.style.visibility = '';
            card.style.removeProperty('--turn');
            card.removeAttribute('inert');
            const dimEl = dims[idx];
            if (dimEl) dimEl.style.opacity = '';
        });
    };

    const tickCylinder = (now) => {
        if (!isDesktop3D()) {
            animRaf = null;
            return;
        }
        const dt = Math.min(Math.max(1, now - lastFrameTs), 50);
        lastFrameTs = now;
        const settledIdle = now - lastScrollTs > 140;
        const dest = settledIdle ? Math.round(targetPos) : targetPos;
        currentPos += (dest - currentPos) * (1 - Math.exp(-dt / 120));
        renderCylinder(currentPos);

        const nearest = Math.max(0, Math.min(maxIdx, Math.round(currentPos)));
        if (nearest !== activeIdx) {
            activateState(nearest, true);
        }

        if (Math.abs(dest - currentPos) < 8e-4 && settledIdle) {
            currentPos = dest;
            renderCylinder(currentPos);
            animRaf = null;
            return;
        }
        animRaf = requestAnimationFrame(tickCylinder);
    };

    const ensureAnimating = () => {
        if (animRaf !== null) return;
        lastFrameTs = performance.now();
        animRaf = requestAnimationFrame(tickCylinder);
    };

    const activateAndScroll = (idx) => {
        const clamped = Math.max(0, Math.min(tabs.length - 1, idx));
        activateState(clamped, isDesktop3D());

        if (!isDesktop3D()) {
            cards[clamped]?.scrollIntoView({ behavior: reducedMotion ? 'auto' : 'smooth', block: 'center' });
            return;
        }

        const rect = section.getBoundingClientRect();
        const span = Math.max(1, section.offsetHeight - window.innerHeight);
        const sectionTop = rect.top + window.scrollY;
        const targetY = Math.round(sectionTop + (clamped / maxIdx) * span);

        if (lenis && typeof lenis.scrollTo === 'function') {
            lenis.scrollTo(targetY, { duration: 1.2 });
        } else {
            window.scrollTo({
                top: targetY,
                behavior: 'smooth',
            });
        }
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
            if (!isDesktop3D()) return;
            if (e.target.closest('button, a')) return;
            if (idx !== activeIdx) activateAndScroll(idx);
        });
    });

    // Interactive Card 1: EN / JA / AR RTL preview with typewriter reveal
    const langBtns = Array.from(section.querySelectorAll('[data-stack-lang]'));
    const subjectEl = section.querySelector('[data-stack-subject]');
    const bodyEl = section.querySelector('[data-stack-body]');
    const surfaceEl = section.querySelector('[data-stack-surface]');
    let langTypeTimer = null;

    langBtns.forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            if (langTypeTimer) {
                clearInterval(langTypeTimer);
                langTypeTimer = null;
            }
            const subj = btn.getAttribute('data-subject') || '';
            const body = btn.getAttribute('data-body') || '';
            const dir = btn.getAttribute('data-dir') || 'ltr';
            langBtns.forEach((b) => b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'));
            if (surfaceEl) surfaceEl.setAttribute('dir', dir);
            if (subjectEl) subjectEl.textContent = subj;
            if (!bodyEl) return;

            if (reducedMotion || !body.length) {
                bodyEl.textContent = body;
                return;
            }

            let pos = 0;
            const step = Math.max(2, Math.ceil(body.length / 28));
            bodyEl.textContent = '';
            langTypeTimer = setInterval(() => {
                pos += step;
                if (pos >= body.length) {
                    bodyEl.textContent = body;
                    clearInterval(langTypeTimer);
                    langTypeTimer = null;
                } else {
                    bodyEl.textContent = body.slice(0, pos);
                }
            }, 18);
        });
    });

    // Interactive Card 2: hover/focus summary point links matching row above
    const summaryRows = Array.from(section.querySelectorAll('[data-summary-row]'));
    const summaryPoints = Array.from(section.querySelectorAll('[data-summary-point]'));
    const summaryWell = section.querySelector('.hm-summary-well');
    const highlightSummaryRow = (rowIdx) => {
        summaryRows.forEach((r) => {
            r.classList.toggle('is-linked', r.getAttribute('data-summary-row') === String(rowIdx));
        });
    };
    summaryPoints.forEach((pt) => {
        const idx = pt.getAttribute('data-summary-point');
        pt.addEventListener('pointerenter', () => highlightSummaryRow(idx));
        pt.addEventListener('focus', () => highlightSummaryRow(idx));
        pt.addEventListener('click', (e) => {
            e.stopPropagation();
            highlightSummaryRow(idx);
        });
    });
    if (summaryWell) {
        summaryWell.addEventListener('pointerleave', () => highlightSummaryRow(-1));
        summaryWell.addEventListener('focusout', (e) => {
            if (!summaryWell.contains(e.relatedTarget)) highlightSummaryRow(-1);
        });
    }

    // Interactive Card 4: compatibility module switch toggles
    section.querySelectorAll('[data-routine-switch]').forEach((sw) => {
        sw.addEventListener('click', (e) => {
            e.stopPropagation();
            const checked = sw.getAttribute('aria-checked') === 'true';
            const next = checked ? 'false' : 'true';
            sw.setAttribute('aria-checked', next);
            const row = sw.closest('.hm-routine-row');
            if (row) row.setAttribute('data-routine-enabled', next);
        });
    });

    const syncCubeToScroll = () => {
        scrollRaf = null;
        if (!isDesktop3D()) {
            clearCylinderStyles();
            activateState(activeIdx, false);
            return;
        }
        const rect = section.getBoundingClientRect();
        const maxScroll = Math.max(1, rect.height - window.innerHeight);
        const rawP = clamp01(-rect.top / maxScroll);
        targetPos = scrollToPos(rawP);
        lastScrollTs = performance.now();
        ensureAnimating();
    };

    const scheduleCube = () => {
        if (scrollRaf !== null) return;
        scrollRaf = requestAnimationFrame(syncCubeToScroll);
    };

    window.addEventListener('scroll', scheduleCube, { passive: true });
    window.addEventListener('resize', scheduleCube, { passive: true });

    if (isDesktop3D()) {
        const rect = section.getBoundingClientRect();
        const maxScroll = Math.max(1, rect.height - window.innerHeight);
        const rawP = clamp01(-rect.top / maxScroll);
        targetPos = scrollToPos(rawP);
        currentPos = targetPos;
        renderCylinder(currentPos);
        activateState(Math.round(currentPos), true);
    } else {
        clearCylinderStyles();
        activateState(0, false);
    }
}

/* ---------- 4. Scroll-Driven 3D Isometric Glass Layers ---------- */
function initIsometricLayers(reducedMotion, lenis) {
    const section = document.querySelector('[data-hm-layers]');
    if (!section) return;

    const planes = Array.from(section.querySelectorAll('[data-layer]'));
    const steps = Array.from(section.querySelectorAll('[data-layer-step]'));
    if (!planes.length || !steps.length) return;

    const isDesktop3D = () =>
        !reducedMotion &&
        Boolean(window.matchMedia && window.matchMedia('(min-width: 1024px) and (min-height: 660px)').matches);

    let activeStep = -1;

    const setActive = (idx, highlightAll = false) => {
        if (highlightAll) {
            activeStep = -1;
            planes.forEach((p) => p.setAttribute('data-active', 'true'));
            steps.forEach((s) => s.setAttribute('data-active', 'true'));
            return;
        }
        const clamped = Math.max(0, Math.min(steps.length - 1, idx));
        if (clamped === activeStep) return;
        activeStep = clamped;
        planes.forEach((plane, i) => {
            plane.setAttribute('data-active', i === clamped ? 'true' : 'false');
        });
        steps.forEach((step, i) => {
            step.setAttribute('data-active', i === clamped ? 'true' : 'false');
        });
    };

    const stopTargets = [0.16, 0.48, 0.86];
    steps.forEach((step, idx) => {
        step.addEventListener('click', () => {
            if (!isDesktop3D()) return;
            const rect = section.getBoundingClientRect();
            const range = Math.max(1, section.offsetHeight - window.innerHeight);
            const sectionTop = rect.top + window.scrollY;
            const targetY = Math.round(sectionTop + (stopTargets[idx] ?? 0.5) * range);
            if (lenis && typeof lenis.scrollTo === 'function') {
                lenis.scrollTo(targetY, { duration: 1.1 });
            } else {
                window.scrollTo({ top: targetY, behavior: 'smooth' });
            }
        });
    });

    let rafId = null;
    const update = () => {
        rafId = null;
        if (!isDesktop3D()) {
            section.style.setProperty('--lift', '1');
            section.style.setProperty('--turn', '0.5');
            setActive(0, true);
            return;
        }

        const rect = section.getBoundingClientRect();
        const range = Math.max(1, rect.height - window.innerHeight);
        const progress = clamp01(-rect.top / range);

        const lift = smoothstep(clamp01(progress / 0.55));
        section.style.setProperty('--lift', lift.toFixed(4));
        section.style.setProperty('--turn', progress.toFixed(4));

        const nextIdx = Math.min(2, Math.floor(3.1 * progress));
        setActive(nextIdx, false);
    };

    const schedule = () => {
        if (rafId !== null) return;
        rafId = requestAnimationFrame(update);
    };

    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', schedule, { passive: true });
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
    let inView = false;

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

    const clearTimer = () => {
        if (timerId) {
            clearTimeout(timerId);
            timerId = null;
        }
    };

    const scheduleNext = () => {
        clearTimer();
        if (!reducedMotion && inView && !document.hidden) {
            timerId = setTimeout(() => selectVoice(currentIdx + 1, true), 6500);
        }
    };

    const selectVoice = (idx, restartTimer = true) => {
        currentIdx = ((idx % pills.length) + pills.length) % pills.length;
        pills.forEach((pill, i) => {
            const isActive = i === currentIdx;
            pill.setAttribute('data-active', isActive ? 'true' : 'false');
            pill.setAttribute('aria-pressed', isActive ? 'true' : 'false');

            // Reset SVG progress ring animation cleanly on re-activation (only when visible)
            const circle = pill.querySelector('circle');
            if (circle && isActive && !reducedMotion && inView) {
                circle.style.animation = 'none';
                void circle.getBoundingClientRect();
                circle.style.animation = '';
            }
        });

        const quote = pills[currentIdx].getAttribute('data-quote') || '';
        renderQuoteWords(quote);

        if (restartTimer) {
            scheduleNext();
        }
    };

    pills.forEach((pill, idx) => {
        pill.addEventListener('click', () => {
            inView = true;
            selectVoice(idx, true);
        });
    });

    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
            const nextInView = entries.some((e) => e.isIntersecting);
            if (nextInView === inView) return;
            inView = nextInView;
            if (inView) {
                selectVoice(currentIdx, true);
            } else {
                clearTimer();
            }
        }, { rootMargin: '120px 0px' });
        io.observe(root);
    } else {
        inView = true;
    }

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) clearTimer();
        else if (inView) scheduleNext();
    });

    selectVoice(0, false);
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

/* ---------- 9. Pause Offscreen Infinite CSS Animations (Zero Visual Change, Zero Offscreen GPU) ---------- */
function initOffscreenAnimationCulling() {
    if (!('IntersectionObserver' in window)) return;
    const targets = Array.from(
        document.querySelectorAll('.hm-marquee-section, .hm-hub-section, #fitur-utama')
    );
    if (!targets.length) return;

    const io = new IntersectionObserver((entries) => {
        for (let i = 0; i < entries.length; i++) {
            const entry = entries[i];
            entry.target.setAttribute('data-hm-inview', entry.isIntersecting ? 'true' : 'false');
        }
    }, { rootMargin: '180px 0px' });

    targets.forEach((el) => io.observe(el));
}

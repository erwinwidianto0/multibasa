/**
 * MultiBasa Homepage Stage & Interactive Animations
 * Mirrors scroll-driven 3D stage reveal, radial light streaks, interactive 3D card stack,
 * isometric layer highlight, pointer-tilt cards, word-by-word quote glow, and FAQ typewriter.
 */

import Lenis from 'lenis';

export function initHomeStage() {
    const root = document.querySelector('[data-home-stage-root], [data-storefront-stage-root]');
    if (!root || root.dataset.hmInitialized === '1') return;
    root.dataset.hmInitialized = '1';

    const reducedMotion = Boolean(
        window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches
    );

    let lenis = null;
    if (!reducedMotion && document.getElementById('stage')) {
        lenis = new Lenis({
            duration: 1.6,
            easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
            anchors: true,
        });
        let prevTime = performance.now();
        let elapsedMs = 0;
        const rafLenis = (now) => {
            const dt = Math.max(0, Math.min(now - prevTime, 50));
            prevTime = now;
            elapsedMs += dt;
            lenis.raf(elapsedMs);
            requestAnimationFrame(rafLenis);
        };
        requestAnimationFrame(rafLenis);
    }

    let laptopStages = null;
    const screenVideoCtrl = initScreenVideoStage();
    const auroraCtrl = initAuroraSilkCanvas(reducedMotion);
    let latestRawP = 0;
    let latestO = 0;

    const applyHeroVisualFrame = ({ targetP, targetO, dampedP, openS, screen, stageRect }) => {
        const heroStageEl = document.getElementById('stage');
        if (!heroStageEl) return;

        const rect = stageRect || heroStageEl.getBoundingClientRect();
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

        heroStageEl.style.setProperty('--p', D.toFixed(4));
        heroStageEl.style.setProperty('--open', s.toFixed(4));
        heroStageEl.style.setProperty('--rise', s.toFixed(4));
        heroStageEl.style.setProperty('--copy', copyFade.toFixed(4));
        heroStageEl.style.setProperty('--hint', hintFade.toFixed(4));
        heroStageEl.style.setProperty('--word', word.toFixed(4));
        heroStageEl.style.setProperty('--word-sink', wordSink.toFixed(4));
        heroStageEl.style.setProperty('--fade', fade.toFixed(4));
        heroStageEl.style.setProperty('--watch', watch.toFixed(4));

        heroStageEl.setAttribute('data-lid-open', lidOpen ? 'true' : 'false');
        heroStageEl.setAttribute('data-copy-hidden', copyFade <= 0.02 ? 'true' : 'false');
        heroStageEl.setAttribute('data-watch-visible', watch > 0.35 ? 'true' : 'false');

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

    const syncClosingLaptopVisual = (open) => {
        if (!laptopStages) return null;
        return laptopStages.updateClosing(open);
    };

    const hasLaptopCanvas = Boolean(document.querySelector('[data-hm-laptop-canvas]'));
    if (hasLaptopCanvas) {
        import('./home-laptop-3d.js')
            .then(({ mountLaptopStages }) => {
                const heroStageEl = document.getElementById('stage');
                laptopStages = mountLaptopStages({
                    onHeroFrame: (frame) => {
                        if (!heroStageEl || !frame) return;
                        applyHeroVisualFrame({
                            targetP: latestRawP,
                            targetO: latestO,
                            dampedP: frame.dampedP,
                            openS: frame.openS,
                            screen: frame.screen,
                            stageRect: heroStageEl.getBoundingClientRect(),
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

/* ---------- 0b. Exact Reference Living Silk Aurora Shader + Theme-Lerped Jade Palette ---------- */
function initAuroraSilkCanvas(reducedMotion) {
    const canvases = Array.from(document.querySelectorAll('.hm-aurora-canvas'));
    if (!canvases.length) {
        return { setHeroAurora() {} };
    }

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

    let heroOriginPx = null;
    let heroProgress = 0.0;

    const VERT_SRC = `
        attribute vec2 a_pos;
        void main() {
            gl_Position = vec4(a_pos, 0.0, 1.0);
        }
    `;

    const FRAG_SRC = `
        precision highp float;
        uniform vec2 uRes;
        uniform vec2 uCss;
        uniform vec2 uOrigin;
        uniform float uTime;
        uniform float uProgress;
        uniform vec3 uFloor;
        uniform vec3 uBase;
        uniform vec3 uMid;
        uniform vec3 uGlow;
        uniform vec3 uHaze;

        vec2 grad2(vec2 p) {
            float a = fract(sin(dot(p, vec2(127.1, 311.7))) * 43758.5453123) * 6.2831853;
            return vec2(cos(a), sin(a));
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

        float arc(vec2 px, vec2 pivot, float rad) {
            float d = abs(length(px - pivot) - rad);
            return smoothstep(1.3, 0.0, d);
        }

        void main() {
            vec2 px = gl_FragCoord.xy * (uCss / max(uRes, vec2(1.0)));
            vec2 uv = px / max(uCss, vec2(1.0));
            float unit = max(uCss.y, 1.0);
            vec2 origin = vec2(uOrigin.x, uCss.y - uOrigin.y);
            vec2 p = (px - origin) / unit;
            float t = uTime;
            float open = uProgress;

            float anchor = smoothstep(0.0, 0.55, length(p));
            vec2 q = p + flow(p * 1.05 + vec2(2.3, 2.3), t) * 0.5 * anchor;
            q += flow(q * 2.1 - vec2(5.7, 5.7), t * 1.35) * 0.12 * anchor;

            float r = length(q);
            float lift = q.y / (r + 0.0001);
            float up = smoothstep(-0.7, 0.5, lift);
            float angle = atan(q.x, q.y);

            // Radial bloom
            float crown = 1.0 - open * 0.62 * exp(-pow(angle / 0.6, 2.0));
            float cone = mix(1.0, exp(-pow(angle / mix(0.74, 1.1, open), 2.0)), smoothstep(0.0, 0.34, r));
            float reach = mix(0.58, 0.42, open);
            float bloom = exp(-pow(r / reach, 1.6)) * mix(0.25, 1.0, cone) * mix(0.8, 0.3, open);

            // Traveling wave veil
            float phase = r * 2.3 - t * 0.3 - open * 1.3 + noise(q * 1.2 + vec2(0.0, -t * 0.1)) * 1.6;
            float band = 0.5 + 0.5 * sin(phase * 3.14159265);
            float veil = pow(band, 3.6) * exp(-r * 1.2) * up * crown * smoothstep(0.1, 0.46, r);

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

            // 3 subtle concentric 1.3px arcs
            vec2 pivot = vec2(uCss.x * 1.08, uCss.y * 1.32);
            float lines = arc(px, pivot, unit * 0.62) * 0.5
                        + arc(px, pivot, unit * 0.86) * 0.75
                        + arc(px, vec2(uCss.x * -0.1, uCss.y * 1.6), unit * 0.98) * 0.4;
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
                    const uFloor = gl.getUniformLocation(prog, 'uFloor');
                    const uBase = gl.getUniformLocation(prog, 'uBase');
                    const uMid = gl.getUniformLocation(prog, 'uMid');
                    const uGlow = gl.getUniformLocation(prog, 'uGlow');
                    const uHaze = gl.getUniformLocation(prog, 'uHaze');

                    return {
                        draw(tSec, colors) {
                            const cssW = Math.max(1, canvas.clientWidth || window.innerWidth || 720);
                            const cssH = Math.max(1, canvas.clientHeight || window.innerHeight || 480);
                            const dprCap = Math.min(window.devicePixelRatio || 1, 1.25);
                            const cw = Math.max(360, Math.round(cssW * dprCap));
                            const ch = Math.max(220, Math.round(cssH * dprCap));
                            if (canvas.width !== cw || canvas.height !== ch) {
                                canvas.width = cw;
                                canvas.height = ch;
                            }
                            const ox = isHeroCanvas
                                ? (heroOriginPx ? heroOriginPx.x : cssW * 0.5)
                                : cssW * 0.5;
                            const oy = isHeroCanvas
                                ? (heroOriginPx ? heroOriginPx.y : cssH * 0.93)
                                : cssH * 0.55;

                            gl.viewport(0, 0, cw, ch);
                            gl.useProgram(prog);
                            gl.bindBuffer(gl.ARRAY_BUFFER, buf);
                            gl.enableVertexAttribArray(aPos);
                            gl.vertexAttribPointer(aPos, 2, gl.FLOAT, false, 0, 0);
                            gl.uniform2f(uRes, cw, ch);
                            gl.uniform2f(uCss, cssW, cssH);
                            gl.uniform2f(uOrigin, ox, oy);
                            gl.uniform1f(uTime, tSec * 0.7);
                            gl.uniform1f(uProgress, isHeroCanvas ? heroProgress : 0.45);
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
    const startTime = performance.now();

    const stepThemeColors = (dtMs, isLight) => {
        const target = AURORA_THEMES[isLight ? 'light' : 'dark'];
        const factor = 1 - Math.pow(0.9, Math.min(60, Math.max(1, dtMs)) / 16.6667);
        for (const key of ['floor', 'base', 'mid', 'glow', 'haze']) {
            for (let c = 0; c < 3; c++) {
                curColors[key][c] += (target[key][c] - curColors[key][c]) * factor;
            }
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

    const renderVisible = () => {
        const now = performance.now();
        const dtMs = now - lastColorUpdateMs;
        lastColorUpdateMs = now;
        const isLight = document.documentElement.getAttribute('data-theme') === 'light';
        stepThemeColors(dtMs, isLight);
        const tSec = reducedMotion ? 6.0 : (now - startTime) * 0.001 + 2.0;
        visibleSet.forEach((c) => drawCanvas(c, tSec, isLight));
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

    window.addEventListener('arc-theme-changed', () => {
        const isLight = document.documentElement.getAttribute('data-theme') === 'light';
        const target = AURORA_THEMES[isLight ? 'light' : 'dark'];
        if (reducedMotion) {
            for (const key of ['floor', 'base', 'mid', 'glow', 'haze']) {
                curColors[key] = [...target[key]];
            }
        }
        renderVisible();
    });
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) ensureLoop();
    });

    return {
        setHeroAurora(oxPx, oyPx, openProgress) {
            heroOriginPx = { x: oxPx, y: oyPx };
            heroProgress = clamp01(openProgress);
        },
    };
}

/* ---------- 1. Scroll-Driven Aurora Hero + Lenis Scroll Cue ---------- */
function initHeroScrollStage(reducedMotion, onHeroScroll, lenis) {
    const stage = document.getElementById('stage');
    if (!stage) return;

    const cueBtn = stage.querySelector('[data-hm-scroll-open]');

    if (cueBtn) {
        cueBtn.addEventListener('click', () => {
            const top = stage.getBoundingClientRect().top + window.scrollY;
            const targetY = top + Math.max(420, (stage.offsetHeight - window.innerHeight) * 0.88);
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

    const update = () => {
        rafId = null;
        const rect = stage.getBoundingClientRect();
        const L = Math.max(1, window.innerHeight);
        const H = Math.max(1, rect.height - L);
        const scrolled = Math.max(0, Math.min(H, -rect.top));
        const rawP = reducedMotion ? 0.88 : clamp01(scrolled / H);
        const rawO = reducedMotion ? 1.5 : scrolled / L;
        if (onHeroScroll) onHeroScroll(rawP, rawO, rect);
    };

    const scheduleUpdate = () => {
        if (rafId !== null) return;
        rafId = requestAnimationFrame(update);
    };

    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) scheduleUpdate();
            });
        });
        io.observe(stage);
    }

    update();
    window.addEventListener('scroll', scheduleUpdate, { passive: true });
    window.addEventListener('arc-theme-changed', scheduleUpdate);
    window.addEventListener('mlbs:laptop-ready', scheduleUpdate);
    window.addEventListener('resize', scheduleUpdate, { passive: true });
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
    let isPortalOpen = false;

    const setPortalActive = (active, screen) => {
        if (screen && screen.width > 0 && screen.height > 0) {
            const m3d = screen.corners ? computeMatrix3d(PORTAL_W, PORTAL_H, screen.corners) : null;
            if (m3d) {
                portal.style.left = '0px';
                portal.style.top = '0px';
                portal.style.width = `${PORTAL_W}px`;
                portal.style.height = `${PORTAL_H}px`;
                portal.style.transform = m3d;
                portal.style.setProperty('--hm-screen-radius', `${Math.max(10, Math.round(PORTAL_H * 0.021))}px`);
            } else {
                portal.style.transform = '';
                portal.style.left = `${screen.left.toFixed(2)}px`;
                portal.style.top = `${screen.top.toFixed(2)}px`;
                portal.style.width = `${screen.width.toFixed(2)}px`;
                portal.style.height = `${screen.height.toFixed(2)}px`;
                portal.style.setProperty('--hm-screen-radius', `${screen.radius}px`);
            }

            if (stage && typeof screen.lidTopY === 'number') {
                stage.style.setProperty('--lid-x', `${(screen.lidCenterX ?? (window.innerWidth * 0.5)).toFixed(1)}px`);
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
        sync({ s, screen, stageRect }) {
            const rectValid = Boolean(screen && screen.width > 120 && screen.height > 70);
            let inViewBand = true;
            if (stageRect && screen) {
                const stickyShiftY = Math.min(0, stageRect.bottom - window.innerHeight);
                const screenViewportTop = screen.top + stickyShiftY;
                inViewBand =
                    stageRect.bottom >= window.innerHeight - 80 &&
                    screenViewportTop >= 60 &&
                    screenViewportTop + screen.height <= window.innerHeight + 60;
            }
            const shouldShow = Boolean(rectValid && s >= 0.90 && inViewBand);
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

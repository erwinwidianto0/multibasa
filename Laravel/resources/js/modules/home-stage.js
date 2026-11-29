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
            const effectiveOpen = (screenMetrics && typeof screenMetrics.dampedOpen === 'number')
                ? screenMetrics.dampedOpen
                : open;
            screenVideoCtrl.sync({ open: effectiveOpen, rise, screen: screenMetrics, stageRect });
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
                    onHeroFrame: ({ open, rise, screen }) => {
                        if (screenVideoCtrl && heroStageEl) {
                            screenVideoCtrl.sync({
                                open,
                                rise,
                                screen,
                                stageRect: heroStageEl.getBoundingClientRect(),
                            });
                        }
                    },
                });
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

/* ---------- 0b. Living Fluid Silk Aurora Canvas (WebGL GLSL Satin Drapery + 2D Fallback) ---------- */
function initAuroraSilkCanvas(reducedMotion) {
    const canvases = Array.from(document.querySelectorAll('.hm-aurora-canvas'));
    if (!canvases.length) return;

    const VERT_SRC = `
        attribute vec2 a_pos;
        varying vec2 v_uv;
        void main() {
            v_uv = a_pos * 0.5 + 0.5;
            gl_Position = vec4(a_pos, 0.0, 1.0);
        }
    `;

    const FRAG_SRC = `
        precision highp float;
        varying vec2 v_uv;
        uniform vec2 u_res;
        uniform float u_time;
        uniform float u_light;

        float hash21(vec2 p) {
            p = fract(p * vec2(123.34, 456.21));
            p += dot(p, p + 45.32);
            return fract(p.x * p.y);
        }

        float noise2(vec2 p) {
            vec2 i = floor(p);
            vec2 f = fract(p);
            f = f * f * (3.0 - 2.0 * f);
            float a = hash21(i);
            float b = hash21(i + vec2(1.0, 0.0));
            float c = hash21(i + vec2(0.0, 1.0));
            float d = hash21(i + vec2(1.0, 1.0));
            return mix(mix(a, b, f.x), mix(c, d, f.x), f.y);
        }

        float fbm(vec2 p) {
            float v = 0.0;
            float a = 0.5;
            mat2 rot = mat2(0.84, 0.54, -0.54, 0.84);
            for (int i = 0; i < 4; i++) {
                v += a * noise2(p);
                p = rot * p * 1.92;
                a *= 0.5;
            }
            return v;
        }

        void main() {
            vec2 uv = v_uv;
            float aspect = u_res.x / max(u_res.y, 1.0);
            vec2 p = (uv - 0.5) * vec2(aspect, 1.0);
            float t = u_time * 0.09;

            // Domain-warped fluid silk folds
            vec2 q = vec2(
                fbm(p * 1.15 + vec2(t * 0.34, -t * 0.24)),
                fbm(p * 1.15 + vec2(-t * 0.26 + 3.2, t * 0.29 + 1.5))
            );
            float r = fbm(p * 1.48 + 1.75 * q + vec2(t * 0.18, -t * 0.14));

            float diag = (p.x * 1.85 - p.y * 1.25) + r * 4.1 + q.x * 2.2 + t * 0.55;
            float counter = (p.x * 1.35 + p.y * 1.45) + q.y * 3.1 - t * 0.42;

            float ridgeA = pow(clamp(0.5 + 0.5 * sin(diag), 0.0, 1.0), 1.85);
            float ridgeB = pow(clamp(0.5 + 0.5 * sin(counter + r * 2.1), 0.0, 1.0), 2.35);
            float silk = clamp(ridgeA * 0.64 + ridgeB * 0.36, 0.0, 1.0);

            // Soft center-stage atmospheric spotlight + vignette
            float centerDist = length((uv - vec2(0.52, 0.38)) * vec2(1.15, 1.0));
            float curtainGlow = smoothstep(0.95, 0.12, centerDist);
            float crest = smoothstep(0.58, 0.96, silk) * (0.55 + 0.45 * curtainGlow);
            float bottomFade = smoothstep(0.0, 0.32, uv.y);

            // Dark Obsidian + Jade Aurora palette
            vec3 dBase = vec3(0.012, 0.024, 0.020);
            vec3 dMid  = vec3(0.027, 0.208, 0.149);
            vec3 dGlow = vec3(0.055, 0.420, 0.314);
            vec3 dHaze = vec3(0.520, 0.900, 0.760);

            vec3 darkCol = mix(dBase, dMid, smoothstep(0.18, 0.72, silk * (0.45 + 0.65 * curtainGlow)));
            darkCol = mix(darkCol, dGlow, smoothstep(0.46, 0.88, silk * curtainGlow + r * 0.22));
            darkCol += dHaze * crest * 0.20 * curtainGlow;
            darkCol = mix(vec3(0.012, 0.024, 0.020), darkCol, 0.35 + 0.65 * bottomFade);

            // Light Mist + Mint Jade palette
            vec3 lBase = vec3(0.949, 0.961, 0.949);
            vec3 lMid  = vec3(0.776, 0.918, 0.851);
            vec3 lGlow = vec3(0.518, 0.839, 0.714);
            vec3 lHaze = vec3(0.153, 0.749, 0.541);

            float lightWave = smoothstep(0.24, 0.88, silk * (0.42 + 0.68 * curtainGlow));
            vec3 lightCol = mix(lBase, lMid, lightWave * 0.86);
            lightCol = mix(lightCol, lGlow, smoothstep(0.52, 0.92, silk * (0.55 + 0.45 * q.x)) * 0.72);
            lightCol = mix(lightCol, lHaze, crest * 0.32 * smoothstep(0.15, 0.95, uv.x));
            lightCol = mix(vec3(0.945, 0.969, 0.965), lightCol, 0.42 + 0.58 * bottomFade);

            vec3 finalCol = mix(darkCol, lightCol, u_light);
            gl_FragColor = vec4(clamp(finalCol, 0.0, 1.0), 1.0);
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
                    const uRes = gl.getUniformLocation(prog, 'u_res');
                    const uTime = gl.getUniformLocation(prog, 'u_time');
                    const uLight = gl.getUniformLocation(prog, 'u_light');

                    return {
                        draw(tSec, isLight) {
                            const cw = Math.max(320, Math.min(960, Math.round((canvas.clientWidth || 720) * 0.72)));
                            const ch = Math.max(200, Math.min(640, Math.round((canvas.clientHeight || 480) * 0.72)));
                            if (canvas.width !== cw || canvas.height !== ch) {
                                canvas.width = cw;
                                canvas.height = ch;
                            }
                            gl.viewport(0, 0, cw, ch);
                            gl.useProgram(prog);
                            gl.bindBuffer(gl.ARRAY_BUFFER, buf);
                            gl.enableVertexAttribArray(aPos);
                            gl.vertexAttribPointer(aPos, 2, gl.FLOAT, false, 0, 0);
                            gl.uniform2f(uRes, cw, ch);
                            gl.uniform1f(uTime, tSec);
                            gl.uniform1f(uLight, isLight ? 1.0 : 0.0);
                            gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
                        },
                    };
                }
            }
        }

        // Smooth curvilinear 2D wave fallback if WebGL is unavailable
        return {
            draw(tSec, isLight) {
                const w = 480;
                const h = 300;
                if (canvas.width !== w || canvas.height !== h) {
                    canvas.width = w;
                    canvas.height = h;
                }
                const ctx = canvas.getContext('2d');
                if (!ctx) return;

                const bgGrad = ctx.createLinearGradient(0, 0, w * 0.55, h);
                if (isLight) {
                    bgGrad.addColorStop(0, '#c6ead9');
                    bgGrad.addColorStop(0.5, '#e8f4ef');
                    bgGrad.addColorStop(1, '#F1F7F6');
                } else {
                    bgGrad.addColorStop(0, '#073526');
                    bgGrad.addColorStop(0.5, '#041912');
                    bgGrad.addColorStop(1, '#030605');
                }
                ctx.fillStyle = bgGrad;
                ctx.fillRect(0, 0, w, h);

                const bands = isLight
                    ? ['rgba(132,214,182,0.42)', 'rgba(39,191,138,0.22)', 'rgba(198,234,217,0.48)']
                    : ['rgba(13,103,78,0.48)', 'rgba(82,229,171,0.14)', 'rgba(7,53,38,0.52)'];
                for (let b = 0; b < bands.length; b++) {
                    ctx.fillStyle = bands[b];
                    ctx.beginPath();
                    ctx.moveTo(0, h);
                    for (let x = 0; x <= w; x += 24) {
                        const y = h * (0.28 + b * 0.14) + Math.sin(x * 0.011 + tSec * 0.32 + b * 1.7) * 38;
                        ctx.lineTo(x, y);
                    }
                    ctx.lineTo(w, h);
                    ctx.closePath();
                    ctx.fill();
                }
            },
        };
    };

    const renderers = new WeakMap();
    const visibleSet = new Set();
    let animId = null;
    const startTime = performance.now();

    const drawCanvas = (canvas, tSec) => {
        let renderer = renderers.get(canvas);
        if (!renderer) {
            renderer = createRenderer(canvas);
            renderers.set(canvas, renderer);
        }
        const isLight = document.documentElement.getAttribute('data-theme') === 'light';
        renderer.draw(tSec, isLight);
    };

    const renderVisible = () => {
        const tSec = reducedMotion ? 1.8 : (performance.now() - startTime) * 0.001;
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

/* ---------- 1. Scroll-Driven Aurora Hero + Scroll Cue (Streaks rendered inside Three.js) ---------- */
function initHeroScrollStage(reducedMotion, onLaptopFrame) {
    const stage = document.getElementById('stage');
    if (!stage) return;

    const cueBtn = stage.querySelector('[data-hm-scroll-open]');

    if (cueBtn) {
        cueBtn.addEventListener('click', () => {
            const top = stage.getBoundingClientRect().top + window.scrollY;
            const targetY = top + Math.max(420, (stage.offsetHeight - window.innerHeight) * 0.85);
            window.scrollTo({
                top: targetY,
                behavior: reducedMotion ? 'auto' : 'smooth',
            });
        });
    }

    let rafId = null;

    const update = () => {
        rafId = null;
        if (reducedMotion) {
            const rect = stage.getBoundingClientRect();
            stage.style.setProperty('--p', '0.85');
            stage.style.setProperty('--copy', '0');
            stage.style.setProperty('--rise', '1');
            stage.style.setProperty('--open', '1');
            stage.style.setProperty('--word', '1');
            stage.style.setProperty('--word-sink', '0.2350em');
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

        // Reference scroll choreography (220svh): exact smooth pacing for hero copy, cracked-to-open lid, wordmark, floor fade, and watch pill
        const copyFade = 1 - smoothstep(clamp01((rawP - 0.08) / 0.25));
        const hintFade = 1 - clamp01(rawP / 0.045);
        const rise = smoothstep(clamp01(rawP / 0.72));
        const open = smoothstep(clamp01((rawP - 0.02) / 0.62));
        const lidOpen = open >= 0.94;
        const word = smoothstep(clamp01((rawP - 0.11) / 0.21));
        const wordSinkEm = 0.46 - 0.225 * clamp01(rawP / 0.72);
        const fade = smoothstep(clamp01((rawP - 0.19) / 0.20));
        const watch = smoothstep(clamp01((rawP - 0.56) / 0.19));

        stage.style.setProperty('--p', rawP.toFixed(4));
        stage.style.setProperty('--copy', copyFade.toFixed(4));
        stage.style.setProperty('--hint', hintFade.toFixed(4));
        stage.style.setProperty('--rise', rise.toFixed(4));
        stage.style.setProperty('--open', open.toFixed(4));
        stage.style.setProperty('--word', word.toFixed(4));
        stage.style.setProperty('--word-sink', `${wordSinkEm.toFixed(4)}em`);
        stage.style.setProperty('--fade', fade.toFixed(4));
        stage.style.setProperty('--watch', watch.toFixed(4));

        stage.setAttribute('data-lid-open', lidOpen ? 'true' : 'false');
        stage.setAttribute('data-copy-hidden', copyFade <= 0.02 ? 'true' : 'false');
        stage.setAttribute('data-watch-visible', watch > 0.35 ? 'true' : 'false');

        if (onLaptopFrame) onLaptopFrame(open, rise, rect);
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

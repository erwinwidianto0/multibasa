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

    const syncHeroLaptopVisual = (open, rise) => {
        if (!laptopStages) return;
        laptopStages.updateHero(open, rise);
    };

    const syncClosingLaptopVisual = (open) => {
        if (!laptopStages) return;
        laptopStages.updateClosing(open);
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

    initDemoVideoModal();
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

/* ---------- 1. Scroll-Driven Aurora Hero + Radial Streaks + Scroll Cue ---------- */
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
            const targetY = top + Math.max(260, stage.offsetHeight * 0.44);
            window.scrollTo({
                top: targetY,
                behavior: reducedMotion ? 'auto' : 'smooth',
            });
        });
    }

    if (canvas && !reducedMotion) {
        ctx = canvas.getContext('2d');
        const count = 26;
        for (let i = 0; i < count; i++) {
            const angle = ((i / count) * Math.PI * 2) + ((i % 3) * 0.14);
            streaks.push({
                angle,
                dist: 0.24 + ((i * 37) % 100) / 145,
                len: 60 + ((i * 53) % 90),
                alpha: 0.18 + ((i * 19) % 45) / 100,
                width: (i % 4 === 0) ? 1.8 : 1.1,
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

        const visibility = clamp01((openAmount - 0.18) / 0.55);
        if (visibility <= 0.01) return;

        const isLight = document.documentElement.getAttribute('data-theme') === 'light';
        const cx = w * 0.5;
        const cy = h * 0.52;
        const maxR = Math.hypot(w, h) * 0.55;

        ctx.save();
        for (let i = 0; i < streaks.length; i++) {
            const s = streaks[i];
            const travel = (s.dist + visibility * 0.28) * maxR;
            const x1 = cx + Math.cos(s.angle) * travel;
            const y1 = cy + Math.sin(s.angle) * travel * 0.72;
            const x2 = x1 + Math.cos(s.angle) * s.len * dpr * visibility;
            const y2 = y1 + Math.sin(s.angle) * s.len * dpr * 0.72 * visibility;

            const grad = ctx.createLinearGradient(x1, y1, x2, y2);
            if (isLight) {
                grad.addColorStop(0, 'rgba(14, 159, 114, 0)');
                grad.addColorStop(0.75, `rgba(14, 159, 114, ${(s.alpha * 0.85 * visibility).toFixed(3)})`);
                grad.addColorStop(1, `rgba(10, 110, 79, ${(s.alpha * 1.15 * visibility).toFixed(3)})`);
            } else {
                grad.addColorStop(0, 'rgba(111, 240, 194, 0)');
                grad.addColorStop(0.75, `rgba(189, 243, 223, ${(s.alpha * visibility).toFixed(3)})`);
                grad.addColorStop(1, `rgba(255, 255, 255, ${(s.alpha * 1.15 * visibility).toFixed(3)})`);
            }

            ctx.strokeStyle = grad;
            ctx.lineWidth = s.width * dpr;
            ctx.lineCap = 'round';
            ctx.beginPath();
            ctx.moveTo(x1, y1);
            ctx.lineTo(x2, y2);
            ctx.stroke();
        }
        ctx.restore();
    };

    let rafId = null;

    const update = () => {
        rafId = null;
        if (reducedMotion) {
            stage.style.setProperty('--p', '0.5');
            stage.style.setProperty('--copy', '1');
            stage.style.setProperty('--rise', '1');
            stage.style.setProperty('--open', '1');
            stage.style.setProperty('--word', '0.6');
            stage.style.setProperty('--watch', '1');
            stage.style.setProperty('--hint', '0');
            stage.setAttribute('data-lid-open', 'true');
            if (onLaptopFrame) onLaptopFrame(1, 1, true);
            return;
        }

        const rect = stage.getBoundingClientRect();
        const maxScroll = Math.max(1, rect.height - window.innerHeight);
        const rawP = clamp01(-rect.top / maxScroll);

        const copyFade = 1 - clamp01(rawP / 0.20);
        const hintFade = 1 - clamp01(rawP / 0.12);
        const rise = easeOutCubic(clamp01(rawP / 0.50));
        const open = clamp01(easeOutCubic(clamp01((rawP - 0.03) / 0.48)));
        const lidOpen = open >= 0.96;
        const word = easeOutCubic(clamp01((rawP - 0.18) / 0.44));
        const wordSink = clamp01((rawP - 0.65) / 0.35);
        const watch = easeOutCubic(clamp01((rawP - 0.46) / 0.3));

        stage.style.setProperty('--p', rawP.toFixed(4));
        stage.style.setProperty('--copy', copyFade.toFixed(4));
        stage.style.setProperty('--hint', hintFade.toFixed(4));
        stage.style.setProperty('--rise', rise.toFixed(4));
        stage.style.setProperty('--open', open.toFixed(4));
        stage.style.setProperty('--word', word.toFixed(4));
        stage.style.setProperty('--word-sink', wordSink.toFixed(4));
        stage.style.setProperty('--watch', watch.toFixed(4));

        const prevLidOpen = stage.getAttribute('data-lid-open') === 'true';
        stage.setAttribute('data-lid-open', lidOpen ? 'true' : 'false');
        stage.setAttribute('data-copy-hidden', copyFade < 0.2 ? 'true' : 'false');
        stage.setAttribute('data-watch-visible', watch > 0.35 ? 'true' : 'false');

        drawStreaks(open);
        if (onLaptopFrame) onLaptopFrame(open, rise);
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

/* ---------- 1b. Chromeless YouTube Demo Lightbox Modal ---------- */
function initDemoVideoModal() {
    const modal = document.getElementById('mlbs-studio-root');
    if (!modal || !modal.classList.contains('hm-video-modal')) return;

    const openBtns = Array.from(document.querySelectorAll('[data-hm-demo-open]'));
    const closeBtns = Array.from(modal.querySelectorAll('[data-hm-demo-close]'));
    const playTrigger = modal.querySelector('[data-hm-video-trigger]');
    const iframe = document.getElementById('hero-demo-video');
    const videoStage = modal.querySelector('[data-hero-video-stage]');
    const embedSrc = iframe ? (iframe.getAttribute('src') || iframe.dataset.src || '') : '';

    // Prevent YouTube iframe from initializing in a hidden/OOPIF state before user starts playback
    if (iframe && embedSrc) {
        iframe.dataset.src = embedSrc;
        iframe.removeAttribute('src');
    }

    const startPlayback = () => {
        modal.setAttribute('data-video-active', 'true');
        if (videoStage) {
            videoStage.setAttribute('data-playing', 'true');
        }
        if (iframe && iframe.dataset.src && !iframe.getAttribute('src')) {
            iframe.setAttribute('src', iframe.dataset.src);
        }
        window.dispatchEvent(new CustomEvent('mlbs:hero-lid-open'));
    };

    const setOpen = (isOpen) => {
        modal.setAttribute('data-open', isOpen ? 'true' : 'false');
        modal.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
        document.documentElement.classList.toggle('hm-modal-open', isOpen);
        if (!isOpen) {
            modal.setAttribute('data-video-active', 'false');
            if (videoStage) {
                videoStage.setAttribute('data-playing', 'false');
            }
            if (iframe && iframe.dataset.src) {
                iframe.removeAttribute('src');
            }
            window.dispatchEvent(new CustomEvent('mlbs:hero-modal-close'));
        }
    };

    openBtns.forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            setOpen(true);
        });
    });

    if (playTrigger) {
        playTrigger.addEventListener('click', (e) => {
            e.preventDefault();
            startPlayback();
        });
    }

    closeBtns.forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            setOpen(false);
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal.getAttribute('data-open') === 'true') {
            setOpen(false);
        }
    });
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
        if (onClosingFrame) onClosingFrame(0.18);
        return;
    }

    let rafId = null;
    const update = () => {
        rafId = null;
        if (window.innerWidth < 768) {
            closing.style.setProperty('--open', '0.26');
            closing.style.setProperty('--copy', '1');
            closing.style.setProperty('--word', '0.42');
            closing.setAttribute('data-copy-hidden', 'false');
            if (onClosingFrame) onClosingFrame(0.26);
            return;
        }

        const rect = closing.getBoundingClientRect();
        const range = Math.max(1, rect.height - window.innerHeight);
        const rawP = clamp01(-rect.top / range);

        // Laptop starts open upon arriving, folds cleanly down over the first 68% while CTA copy emerges above it
        const open = Math.max(0.06, 1 - easeOutCubic(clamp01(rawP / 0.68)));
        const copy = easeOutCubic(clamp01((rawP - 0.10) / 0.44));
        const word = clamp01(0.86 - rawP * 0.72);

        closing.style.setProperty('--open', open.toFixed(4));
        closing.style.setProperty('--copy', copy.toFixed(4));
        closing.style.setProperty('--word', word.toFixed(4));
        closing.setAttribute('data-copy-hidden', copy < 0.2 ? 'true' : 'false');
        if (onClosingFrame) onClosingFrame(open);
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

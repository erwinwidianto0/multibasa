/**
 * Three.js 3D MacBook Pro Hardware Stage Engine (Hero & Closing Stage)
 * Fidelity-matched to the reference hardware proportions, Space Black & Apple Silver
 * anodized materials, visible cylindrical clutch hinge, sculpted beveled ANSI keycaps,
 * softbox studio lighting, 4-corner screen projection, and 140-bolt GLSL warp streaks.
 */

import {
    ACESFilmicToneMapping,
    AmbientLight,
    BoxGeometry,
    BufferAttribute,
    BufferGeometry,
    CanvasTexture,
    Color,
    CylinderGeometry,
    DirectionalLight,
    ExtrudeGeometry,
    Group,
    HemisphereLight,
    InstancedBufferAttribute,
    InstancedBufferGeometry,
    LinearFilter,
    MathUtils,
    Mesh,
    MeshBasicMaterial,
    MeshPhysicalMaterial,
    MeshStandardMaterial,
    NormalBlending,
    PMREMGenerator,
    PerspectiveCamera,
    PlaneGeometry,
    PointLight,
    Scene,
    ShaderMaterial,
    Shape,
    SRGBColorSpace,
    Vector3,
    WebGLRenderer,
} from 'three';

const DECK_W = 3.126;
const DECK_D = 2.062;
const BASE_H = 0.108;
const LID_THICK = 0.038;
const CORNER_R = 0.115;

const GLASS_INSET = 0.010;
const BEZEL = 0.046;
const GLASS_W = DECK_W - GLASS_INSET * 2;
const GLASS_H = DECK_D - GLASS_INSET * 2;
const SCREEN_W = GLASS_W - BEZEL * 2;
const SCREEN_H = GLASS_H - BEZEL * 2;

const KB_W = 2.76;
const KB_D = 1.15;
const KB_BACK = 0.12;
const KB_INSET = 0.022;
const KB_Z_CENTER = -DECK_D * 0.5 + KB_BACK + KB_D * 0.5;

const TP_W = 1.292;
const TP_D = 0.692;
const TP_Z_CENTER = DECK_D * 0.5 - 0.06 - TP_D * 0.5;

const HINGE_LEN = DECK_W - 0.50;
const HINGE_R = 0.031;
const HINGE_Y_OFFSET = 0.014;
const HINGE_Z = -DECK_D * 0.5 + 0.020;

const LID_PIVOT_Z = -DECK_D * 0.5 + 0.012;
const LID_CLEARANCE = 0.032;

const PALETTES = {
    dark: {
        metalBody: 0x1a1c1f,
        lidRim: 0x26292e,
        metalness: 0.78,
        roughness: 0.46,
        rimMetalness: 0.74,
        rimRoughness: 0.36,
        bezel: 0x030405,
        hinge: 0x15171a,
        hingePocket: 0x050607,
        keyWell: 0x050607,
        keyCap: 0x101215,
        keyLegend: 'rgba(255, 255, 255, 0.38)',
        deckTopBg: '#1a1c1f',
        deckWellFill: '#050607',
        deckLipShadow: 'rgba(0, 0, 0, 0.55)',
        trackpadFill: '#17191c',
        trackpadRim: 'rgba(255, 255, 255, 0.06)',
        hemiSky: 0xdbe3e8,
        hemiGround: 0x060708,
        hemiInt: 0.48,
        ambientInt: 0.22,
        keyInt: 1.08,
        rimInt: 0.56,
        envInt: 0.56,
        shadowAlpha: 0.0,
        streakGain: 1.0,
        streakCore: 0xffffff,
        streakTint: 0x6ff0c2,
        streakWarm: 0xffcca0,
    },
    light: {
        metalBody: 0xc2c6cc,
        lidRim: 0xd2d6dc,
        metalness: 0.64,
        roughness: 0.38,
        rimMetalness: 0.68,
        rimRoughness: 0.34,
        bezel: 0x030405,
        hinge: 0x5c636b,
        hingePocket: 0x3d4248,
        keyWell: 0x828890,
        keyCap: 0xd9dde2,
        keyLegend: 'rgba(35, 38, 42, 0.78)',
        deckTopBg: '#c8ccd2',
        deckWellFill: '#828890',
        deckLipShadow: 'rgba(54, 60, 68, 0.28)',
        trackpadFill: '#c4c8ce',
        trackpadRim: 'rgba(65, 72, 80, 0.24)',
        hemiSky: 0xffffff,
        hemiGround: 0xbfc5cc,
        hemiInt: 0.86,
        ambientInt: 0.38,
        keyInt: 1.38,
        rimInt: 0.46,
        envInt: 0.88,
        shadowAlpha: 0.42,
        streakGain: 0.90,
        streakCore: 0x0e9f72,
        streakTint: 0x1fb587,
        streakWarm: 0x1fb587,
    },
};

const KEYBOARD_ROWS = [
    [
        { t: 'esc', w: 1.50 }, { t: 'F1', w: 1 }, { t: 'F2', w: 1 }, { t: 'F3', w: 1 },
        { t: 'F4', w: 1 }, { t: 'F5', w: 1 }, { t: 'F6', w: 1 }, { t: 'F7', w: 1 },
        { t: 'F8', w: 1 }, { t: 'F9', w: 1 }, { t: 'F10', w: 1 }, { t: 'F11', w: 1 },
        { t: 'F12', w: 1 }, { t: '', w: 1.0 },
    ],
    [
        { t: '~', w: 1 }, { t: '1', w: 1 }, { t: '2', w: 1 }, { t: '3', w: 1 },
        { t: '4', w: 1 }, { t: '5', w: 1 }, { t: '6', w: 1 }, { t: '7', w: 1 },
        { t: '8', w: 1 }, { t: '9', w: 1 }, { t: '0', w: 1 }, { t: '-', w: 1 },
        { t: '=', w: 1 }, { t: 'delete', w: 1.50 },
    ],
    [
        { t: 'tab', w: 1.50 }, { t: 'Q', w: 1 }, { t: 'W', w: 1 }, { t: 'E', w: 1 },
        { t: 'R', w: 1 }, { t: 'T', w: 1 }, { t: 'Y', w: 1 }, { t: 'U', w: 1 },
        { t: 'I', w: 1 }, { t: 'O', w: 1 }, { t: 'P', w: 1 }, { t: '[', w: 1 },
        { t: ']', w: 1 }, { t: '\\', w: 1 },
    ],
    [
        { t: 'caps lock', w: 1.78 }, { t: 'A', w: 1 }, { t: 'S', w: 1 }, { t: 'D', w: 1 },
        { t: 'F', w: 1 }, { t: 'G', w: 1 }, { t: 'H', w: 1 }, { t: 'J', w: 1 },
        { t: 'K', w: 1 }, { t: 'L', w: 1 }, { t: ';', w: 1 }, { t: "'", w: 1 },
        { t: 'return', w: 1.72 },
    ],
    [
        { t: 'shift', w: 2.25 }, { t: 'Z', w: 1 }, { t: 'X', w: 1 }, { t: 'C', w: 1 },
        { t: 'V', w: 1 }, { t: 'B', w: 1 }, { t: 'N', w: 1 }, { t: 'M', w: 1 },
        { t: ',', w: 1 }, { t: '.', w: 1 }, { t: '/', w: 1 }, { t: 'shift', w: 2.25 },
    ],
    [
        { t: 'fn', w: 1.0 }, { t: 'control', w: 1.0 }, { t: 'option', w: 1.0 }, { t: 'command', w: 1.28 },
        { t: '', w: 5.20 }, { t: 'command', w: 1.28 }, { t: 'option', w: 1.0 },
        { t: '◀', w: 0.90, halfBottom: true },
        { t: '▲▼', w: 0.90, stackedArrows: true },
        { t: '▶', w: 0.90, halfBottom: true },
    ],
];

function createRoundedRectShape(width, height, radius, bottomAnchored = false) {
    const hw = width * 0.5;
    const minY = bottomAnchored ? 0 : -height * 0.5;
    const maxY = bottomAnchored ? height : height * 0.5;
    const r = Math.min(radius, hw * 0.48, height * 0.48);

    const shape = new Shape();
    shape.moveTo(-hw + r, minY);
    shape.lineTo(hw - r, minY);
    shape.quadraticCurveTo(hw, minY, hw, minY + r);
    shape.lineTo(hw, maxY - r);
    shape.quadraticCurveTo(hw, maxY, hw - r, maxY);
    shape.lineTo(-hw + r, maxY);
    shape.quadraticCurveTo(-hw, maxY, -hw, maxY - r);
    shape.lineTo(-hw, minY + r);
    shape.quadraticCurveTo(-hw, minY, -hw + r, minY);
    return shape;
}

function createRoundedScreenPlane(width, height, radius) {
    const shape = createRoundedRectShape(width, height, radius, false);
    const geo = new ExtrudeGeometry(shape, { depth: 0.001, bevelEnabled: false, curveSegments: 6 });
    const pos = geo.attributes.position;
    const uv = geo.attributes.uv;
    for (let i = 0; i < pos.count; i++) {
        const x = pos.getX(i);
        const y = pos.getY(i);
        uv.setXY(i, (x + width * 0.5) / width, (y + height * 0.5) / height);
    }
    uv.needsUpdate = true;
    return geo;
}

function drawRoundedRectPath(ctx, x, y, w, h, r) {
    const cr = Math.min(r, w * 0.5, h * 0.5);
    ctx.beginPath();
    ctx.moveTo(x + cr, y);
    ctx.lineTo(x + w - cr, y);
    ctx.quadraticCurveTo(x + w, y, x + w, y + cr);
    ctx.lineTo(x + w, y + h - cr);
    ctx.quadraticCurveTo(x + w, y + h, x + w - cr, y + h);
    ctx.lineTo(x + cr, y + h);
    ctx.quadraticCurveTo(x, y + h, x, y + h - cr);
    ctx.lineTo(x, y + cr);
    ctx.quadraticCurveTo(x, y, x + cr, y);
    ctx.closePath();
}

function computeKeyLayoutBoxes(totalW, totalD, rowGap, colGap) {
    const rowCount = KEYBOARD_ROWS.length;
    const rowWeights = KEYBOARD_ROWS.map((_, idx) => (idx === 0 ? 0.62 : 1.0));
    const totalRowWeight = rowWeights.reduce((a, b) => a + b, 0);
    const usableD = totalD - rowGap * (rowCount - 1);
    const boxes = [];

    let dCursor = -totalD * 0.5;
    KEYBOARD_ROWS.forEach((row, rIdx) => {
        const rowH = (rowWeights[rIdx] / totalRowWeight) * usableD;
        const totalUnits = row.reduce((acc, k) => acc + k.w, 0);
        const usableW = totalW - colGap * (row.length - 1);
        let xCursor = -totalW * 0.5;

        row.forEach((key) => {
            const kw = (key.w / totalUnits) * usableW;
            const cx = xCursor + kw * 0.5;
            if (key.stackedArrows) {
                const subGap = rowGap * 0.42;
                const subH = (rowH - subGap) * 0.5;
                boxes.push({ cx, cz: dCursor + subH * 0.5, kw, kd: subH, label: '▲' });
                boxes.push({ cx, cz: dCursor + rowH - subH * 0.5, kw, kd: subH, label: '▼' });
            } else if (key.halfBottom) {
                const subGap = rowGap * 0.42;
                const subH = (rowH - subGap) * 0.5;
                boxes.push({ cx, cz: dCursor + rowH - subH * 0.5, kw, kd: subH, label: key.t });
            } else {
                boxes.push({ cx, cz: dCursor + rowH * 0.5, kw, kd: rowH, label: key.t });
            }
            xCursor += kw + colGap;
        });

        dCursor += rowH + rowGap;
    });

    return boxes;
}

function buildMergedKeycapsGeometry() {
    const boxes = computeKeyLayoutBoxes(KB_W - KB_INSET * 2, KB_D - KB_INSET * 2, 0.017, 0.017);
    const parts = [];
    let totalVerts = 0;

    for (let i = 0; i < boxes.length; i++) {
        const { cx, cz, kw, kd } = boxes[i];
        const shape = createRoundedRectShape(
            Math.max(0.02, kw - 0.004),
            Math.max(0.02, kd - 0.004),
            Math.min(0.018, kw * 0.16, kd * 0.22),
            false
        );
        const geo = new ExtrudeGeometry(shape, {
            depth: 0.010,
            bevelEnabled: true,
            bevelThickness: 0.0022,
            bevelSize: 0.0020,
            bevelSegments: 2,
            curveSegments: 3,
        });
        geo.rotateX(-Math.PI * 0.5);
        geo.translate(cx, 0, cz);
        const nonIdx = geo.index ? geo.toNonIndexed() : geo;
        const pos = nonIdx.attributes.position;
        const norm = nonIdx.attributes.normal;
        totalVerts += pos.count;
        parts.push({ pos, norm });
        if (nonIdx !== geo) nonIdx.dispose();
        geo.dispose();
    }

    const posArr = new Float32Array(totalVerts * 3);
    const normArr = new Float32Array(totalVerts * 3);
    let offset = 0;
    for (let i = 0; i < parts.length; i++) {
        const { pos, norm } = parts[i];
        posArr.set(pos.array, offset);
        normArr.set(norm.array, offset);
        offset += pos.count * 3;
    }

    const merged = new BufferGeometry();
    merged.setAttribute('position', new BufferAttribute(posArr, 3));
    merged.setAttribute('normal', new BufferAttribute(normArr, 3));
    merged.computeBoundingBox();
    return merged;
}

function createContactShadowTexture() {
    const c = document.createElement('canvas');
    c.width = 512;
    c.height = 512;
    const ctx = c.getContext('2d');
    const grad = ctx.createRadialGradient(256, 256, 48, 256, 256, 248);
    grad.addColorStop(0, 'rgba(0, 0, 0, 0.88)');
    grad.addColorStop(0.54, 'rgba(0, 0, 0, 0.34)');
    grad.addColorStop(0.84, 'rgba(0, 0, 0, 0.08)');
    grad.addColorStop(1, 'rgba(0, 0, 0, 0)');
    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, 512, 512);
    const tex = new CanvasTexture(c);
    tex.needsUpdate = true;
    return tex;
}

function createDeckSurfaceTexture(palette, maxAniso) {
    const W = 2048;
    const H = 1350;
    const c = document.createElement('canvas');
    c.width = W;
    c.height = H;
    const ctx = c.getContext('2d');

    ctx.fillStyle = palette.deckTopBg;
    ctx.fillRect(0, 0, W, H);

    const sheen = ctx.createLinearGradient(0, 0, 0, H);
    sheen.addColorStop(0, 'rgba(255, 255, 255, 0.04)');
    sheen.addColorStop(0.55, 'rgba(255, 255, 255, 0.00)');
    sheen.addColorStop(1, 'rgba(255, 255, 255, 0.14)');
    ctx.fillStyle = sheen;
    ctx.fillRect(0, 0, W, H);

    // Recessed keyboard well with smooth unibody chamfer (zero harsh black lines)
    const wellW = (KB_W / DECK_W) * W;
    const wellH = (KB_D / DECK_D) * H;
    const wellX = (W - wellW) * 0.5;
    const wellY = ((DECK_D * 0.5 + KB_Z_CENTER) / DECK_D) * H - wellH * 0.5;

    ctx.fillStyle = palette.deckLipShadow;
    drawRoundedRectPath(ctx, wellX - 4, wellY - 4, wellW + 8, wellH + 8, 28);
    ctx.fill();

    ctx.fillStyle = palette.deckWellFill;
    drawRoundedRectPath(ctx, wellX, wellY, wellW, wellH, 24);
    ctx.fill();

    // Dark rear clutch channel behind rear deck lip
    const hingeCutW = (HINGE_LEN / DECK_W) * W + 18;
    const hingeCutX = (W - hingeCutW) * 0.5;
    ctx.fillStyle = palette.deckLipShadow;
    drawRoundedRectPath(ctx, hingeCutX, 0, hingeCutW, 38, 12);
    ctx.fill();

    // Recessed Force Touch Glass Trackpad
    const tpW = (TP_W / DECK_W) * W;
    const tpH = (TP_D / DECK_D) * H;
    const tpX = (W - tpW) * 0.5;
    const tpY = ((DECK_D * 0.5 + TP_Z_CENTER) / DECK_D) * H - tpH * 0.5;

    ctx.fillStyle = palette.trackpadFill;
    drawRoundedRectPath(ctx, tpX, tpY, tpW, tpH, 28);
    ctx.fill();
    ctx.strokeStyle = palette.trackpadRim;
    ctx.lineWidth = 3;
    ctx.stroke();

    // Subtle front lid-lift thumb scoop
    const scoopW = 240;
    const scoopX = (W - scoopW) * 0.5;
    const scoopY = H - 24;
    ctx.fillStyle = palette.deckLipShadow;
    drawRoundedRectPath(ctx, scoopX, scoopY, scoopW, 24, 12);
    ctx.fill();

    const tex = new CanvasTexture(c);
    tex.colorSpace = SRGBColorSpace;
    tex.anisotropy = maxAniso;
    tex.minFilter = LinearFilter;
    tex.magFilter = LinearFilter;
    tex.needsUpdate = true;
    return tex;
}

function createKeyLegendsTexture(palette, maxAniso) {
    const W = 2048;
    const H = 854;
    const c = document.createElement('canvas');
    c.width = W;
    c.height = H;
    const ctx = c.getContext('2d');
    ctx.clearRect(0, 0, W, H);

    const spanW = KB_W - KB_INSET * 2;
    const spanD = KB_D - KB_INSET * 2;
    const boxes = computeKeyLayoutBoxes(spanW, spanD, 0.017, 0.017);

    const scaleX = W / KB_W;
    const scaleY = H / KB_D;

    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillStyle = palette.keyLegend;

    for (let i = 0; i < boxes.length; i++) {
        const b = boxes[i];
        if (!b.label) continue;
        const px = (b.cx + KB_W * 0.5) * scaleX;
        const py = (b.cz + KB_D * 0.5) * scaleY;
        const ph = b.kd * scaleY;
        const isSingleChar = b.label.length === 1;
        const fontPx = isSingleChar
            ? Math.round(Math.min(ph * 0.34, 34))
            : Math.round(Math.min(ph * 0.21, 18));
        ctx.font = `500 ${fontPx}px -apple-system, BlinkMacSystemFont, "Inter", sans-serif`;
        ctx.fillText(b.label, px, py + 1);
    }

    const tex = new CanvasTexture(c);
    tex.colorSpace = SRGBColorSpace;
    tex.anisotropy = maxAniso;
    tex.minFilter = LinearFilter;
    tex.magFilter = LinearFilter;
    tex.needsUpdate = true;
    return tex;
}

const PREVIEW_GIF_URL = '/images/multibasa-preview.gif?v=1610';
const PREVIEW_POSTER_URL = '/images/multibasa-preview-poster.png?v=1610';

function createGifScreenController(maxAniso) {
    const W = 1240;
    const H = 800;
    const c = document.createElement('canvas');
    c.width = W;
    c.height = H;
    const ctx = c.getContext('2d');

    ctx.fillStyle = '#faf8f4';
    ctx.fillRect(0, 0, W, H);

    const tex = new CanvasTexture(c);
    tex.colorSpace = SRGBColorSpace;
    tex.anisotropy = maxAniso;
    tex.minFilter = LinearFilter;
    tex.magFilter = LinearFilter;
    tex.needsUpdate = true;

    const listeners = new Set();
    let timerId = null;
    let decoder = null;
    let frameCount = 0;
    let frameIdx = 0;
    let destroyed = false;

    const notify = () => {
        tex.needsUpdate = true;
        listeners.forEach((fn) => fn());
    };

    const posterImg = new Image();
    posterImg.decoding = 'async';
    posterImg.onload = () => {
        if (destroyed || decoder) return;
        ctx.drawImage(posterImg, 0, 0, W, H);
        notify();
    };
    posterImg.src = PREVIEW_POSTER_URL;

    if (typeof window !== 'undefined' && 'ImageDecoder' in window && typeof window.fetch === 'function') {
        const tickFrame = async () => {
            if (destroyed || !decoder || frameCount <= 1) return;
            if (document.hidden || listeners.size === 0) {
                timerId = window.setTimeout(tickFrame, 180);
                return;
            }
            try {
                const res = await decoder.decode({ frameIndex: frameIdx });
                const vf = res.image;
                const durUs = typeof vf.duration === 'number' && vf.duration > 0 ? vf.duration : 67000;
                ctx.drawImage(vf, 0, 0, W, H);
                vf.close();
                notify();
                frameIdx = (frameIdx + 1) % frameCount;
                const waitMs = Math.max(48, Math.min(250, Math.round(durUs / 1000)));
                timerId = window.setTimeout(tickFrame, waitMs);
            } catch {
                frameIdx = 0;
                timerId = window.setTimeout(tickFrame, 120);
            }
        };

        window
            .fetch(PREVIEW_GIF_URL)
            .then((r) => (r.ok ? r.arrayBuffer() : null))
            .then(async (buf) => {
                if (!buf || destroyed) return;
                decoder = new window.ImageDecoder({ data: buf, type: 'image/gif' });
                await decoder.tracks.ready;
                frameCount = decoder.tracks.selectedTrack?.frameCount || 0;
                if (frameCount > 0) {
                    tickFrame();
                }
            })
            .catch(() => {});
    }

    return {
        texture: tex,
        subscribe(fn) {
            listeners.add(fn);
            return () => listeners.delete(fn);
        },
        dispose() {
            destroyed = true;
            if (timerId) window.clearTimeout(timerId);
            if (decoder && typeof decoder.close === 'function') {
                try {
                    decoder.close();
                } catch {}
            }
            tex.dispose();
        },
    };
}

function buildStudioEnvironment(renderer) {
    const envScene = new Scene();
    envScene.background = new Color(0x0c0d0e);

    const panels = [
        { pos: [0, 14, 1], rot: [Math.PI * 0.5, 0, 0], size: [34, 18], color: 0xffffff },
        { pos: [-22, 8, 6], rot: [0, Math.PI * 0.38, 0], size: [22, 14], color: 0xf4f6f8 },
        { pos: [22, 8, 6], rot: [0, -Math.PI * 0.38, 0], size: [22, 14], color: 0xf6f8fa },
        { pos: [0, 10, -24], rot: [0, 0, 0], size: [36, 12], color: 0xdfe6ea },
        { pos: [0, -14, 2], rot: [-Math.PI * 0.5, 0, 0], size: [32, 20], color: 0x26292d },
    ];

    for (let i = 0; i < panels.length; i++) {
        const p = panels[i];
        const m = new Mesh(
            new PlaneGeometry(p.size[0], p.size[1]),
            new MeshBasicMaterial({ color: p.color })
        );
        m.position.set(p.pos[0], p.pos[1], p.pos[2]);
        m.rotation.set(p.rot[0], p.rot[1], p.rot[2]);
        envScene.add(m);
    }

    const pmrem = new PMREMGenerator(renderer);
    const rt = pmrem.fromScene(envScene, 0.045);
    pmrem.dispose();
    return rt;
}

function buildWarpStreaks(initialPalette) {
    const COUNT = 140;
    const baseGeo = new PlaneGeometry(1, 1);
    baseGeo.translate(0.5, 0, 0);
    baseGeo.scale(1, 2, 1);
    const geo = new InstancedBufferGeometry();
    geo.index = baseGeo.index;
    geo.attributes.position = baseGeo.attributes.position;

    const seeds = new Float32Array(COUNT * 4);
    let seed = 71;
    const rand = () => {
        seed = (seed * 1664525 + 1013904223) >>> 0;
        return seed / 4294967296;
    };

    for (let idx = 0; idx < COUNT; idx++) {
        let x = 0;
        let y = 0;
        for (let attempt = 0; attempt < 24; attempt++) {
            x = (rand() * 2 - 1) * 9.0;
            y = (rand() * 2 - 1) * 5.4;
            if (!(Math.abs(x) <= 1.8 && y <= 1.25)) break;
        }
        seeds[idx * 4 + 0] = x;
        seeds[idx * 4 + 1] = y;
        seeds[idx * 4 + 2] = rand();
        seeds[idx * 4 + 3] = rand();
    }

    geo.setAttribute('aSeed', new InstancedBufferAttribute(seeds, 4));
    geo.instanceCount = COUNT;

    const uniforms = {
        uResolution: { value: [1440, 900] },
        uAxis: { value: [0, 0] },
        uTravel: { value: 0 },
        uLength: { value: 2.3 },
        uSize: { value: 4.4 },
        uTime: { value: 0 },
        uOpacity: { value: 0 },
        uCore: { value: new Color(initialPalette.streakCore) },
        uTint: { value: new Color(initialPalette.streakTint) },
        uWarm: { value: new Color(initialPalette.streakWarm) },
    };

    const mat = new ShaderMaterial({
        uniforms,
        transparent: true,
        depthWrite: false,
        depthTest: true,
        premultipliedAlpha: true,
        blending: NormalBlending,
        toneMapped: false,
        vertexShader: `
            const float NEAR = 1.6;
            const float RANGE = 58.0;
            attribute vec4 aSeed;
            uniform vec2 uResolution;
            uniform vec2 uAxis;
            uniform float uTravel;
            uniform float uLength;
            uniform float uSize;
            uniform float uTime;
            varying vec2 vLocal;
            varying float vSpan;
            varying float vRadius;
            varying float vFade;
            varying float vTone;

            void main() {
                float pace = 0.6 + aSeed.w * 0.8;
                float depth = NEAR + mod(aSeed.z * RANGE + uTravel * pace, RANGE);
                float trail = max(depth - uLength * pace, NEAR * 0.6);

                vec4 clipHead = projectionMatrix * vec4(aSeed.xy + uAxis * depth, -depth, 1.0);
                vec4 clipTail = projectionMatrix * vec4(aSeed.xy + uAxis * trail, -trail, 1.0);
                vec3 ndcHead = clipHead.xyz / max(0.001, clipHead.w);
                vec3 ndcTail = clipTail.xyz / max(0.001, clipTail.w);

                vec2 pixelHead = ndcHead.xy * uResolution * 0.5;
                vec2 pixelTail = ndcTail.xy * uResolution * 0.5;
                vec2 span = pixelHead - pixelTail;
                float extent = length(span);
                float reach = min(extent, uResolution.y * 0.3);
                vec2 along = extent > 0.001 ? span / extent : vec2(0.0, 1.0);
                vec2 across = vec2(-along.y, along.x);

                float radius = uSize * (0.5 + aSeed.w * 0.8) * clamp(9.0 / depth, 0.3, 1.3);
                float pad = radius * 2.6;
                float offset = mix(-pad, reach + pad, position.x);
                vec2 pixel = pixelHead - along * (reach - offset) + across * position.y * pad;
                float share = clamp(offset / max(reach, 0.001), 0.0, 1.0);

                gl_Position = vec4(pixel / max(uResolution * 0.5, vec2(1.0)), mix(ndcTail.z, ndcHead.z, share), 1.0);
                vLocal = vec2(offset, position.y * pad);
                vSpan = reach;
                vRadius = radius;
                float twinkle = 0.86 + 0.14 * sin(uTime * (1.1 + aSeed.w * 2.0) + aSeed.z * 40.0);
                vFade = smoothstep(NEAR, NEAR + 3.0, depth) * (1.0 - smoothstep(RANGE * 0.42, RANGE * 0.9, depth)) * twinkle;
                vTone = fract(aSeed.w * 7.31);
            }
        `,
        fragmentShader: `
            uniform float uOpacity;
            uniform vec3 uCore;
            uniform vec3 uTint;
            uniform vec3 uWarm;
            varying vec2 vLocal;
            varying float vSpan;
            varying float vRadius;
            varying float vFade;
            varying float vTone;

            void main() {
                float t = clamp(vLocal.x / max(vSpan, 0.001), 0.0, 1.0);
                float stretched = smoothstep(0.0, vRadius * 3.0, vSpan);
                float width = vRadius * mix(1.0, mix(0.2, 1.0, pow(t, 0.7)), stretched);
                float beyond = vLocal.x - clamp(vLocal.x, 0.0, vSpan);
                float d = length(vec2(beyond, vLocal.y)) / max(width, 0.001);

                float core = exp(-d * d * 2.4);
                float halo = exp(-d * d * 0.42);
                float lead = mix(1.0, pow(t, 1.7), stretched);
                float side = clamp(vLocal.y / max(width, 0.001), -1.6, 1.6);

                vec3 fringe = mix(uTint, uWarm, smoothstep(-0.5, 1.4, side) * 0.55);
                float glow = halo * 0.5 + core * 1.15;
                vec3 tone = (fringe * halo * 0.5 + mix(fringe, uCore, 0.8) * core * 1.15) / max(glow, 0.0001);
                float strength = lead * vFade * uOpacity * (0.5 + vTone * 0.6);
                float alpha = clamp(glow * strength, 0.0, 1.0);
                if (alpha <= 0.002) discard;

                gl_FragColor = vec4(tone * alpha, alpha);
            }
        `,
    });

    const mesh = new Mesh(geo, mat);
    mesh.renderOrder = 10;
    mesh.frustumCulled = false;

    return {
        mesh,
        uniforms,
        dispose() {
            baseGeo.dispose();
            geo.dispose();
            mat.dispose();
        },
    };
}

function createLaptopEngine(canvas, role, sharedScreenCtrl) {
    let renderer = null;
    try {
        renderer = new WebGLRenderer({
            canvas,
            alpha: true,
            antialias: true,
            powerPreference: 'high-performance',
        });
    } catch {
        return null;
    }

    renderer.outputColorSpace = SRGBColorSpace;
    renderer.toneMapping = ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.0;
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    const maxAniso = renderer.capabilities ? Math.min(8, renderer.capabilities.getMaxAnisotropy()) : 4;

    const scene = new Scene();
    const camera = new PerspectiveCamera(31, 16 / 9, 0.1, 240);

    let currentTheme = document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
    let palette = PALETTES[currentTheme];

    const envRT = buildStudioEnvironment(renderer);
    scene.environment = envRT.texture;
    scene.environmentIntensity = palette.envInt;

    const streaks = buildWarpStreaks(palette);
    scene.add(streaks.mesh);

    const hemiLight = new HemisphereLight(palette.hemiSky, palette.hemiGround, palette.hemiInt);
    const ambientLight = new AmbientLight(0xffffff, palette.ambientInt);
    const keyLight = new DirectionalLight(0xffffff, palette.keyInt);
    keyLight.position.set(2.4, 5.8, 3.6);
    const rimLight = new DirectionalLight(0xeef5f2, palette.rimInt);
    rimLight.position.set(-3.2, 3.6, -4.2);
    const spillLight = new PointLight(0xf6f2e8, 0.0, 4.6, 1.4);
    spillLight.position.set(0, 0.72, -0.78);
    scene.add(hemiLight, ambientLight, keyLight, rimLight);

    const rootGroup = new Group();
    rootGroup.add(spillLight);
    scene.add(rootGroup);

    const metalMat = new MeshPhysicalMaterial({
        color: palette.metalBody,
        metalness: palette.metalness,
        roughness: palette.roughness,
        clearcoat: 0.14,
        clearcoatRoughness: 0.36,
    });
    const lidRimMat = new MeshStandardMaterial({
        color: palette.lidRim,
        metalness: palette.rimMetalness,
        roughness: palette.rimRoughness,
    });
    const hingeMat = new MeshStandardMaterial({
        color: palette.hinge,
        metalness: 0.56,
        roughness: 0.38,
    });
    const hingePocketMat = new MeshStandardMaterial({
        color: palette.hingePocket,
        metalness: 0.22,
        roughness: 0.68,
    });
    const keyTrayMat = new MeshStandardMaterial({
        color: palette.keyWell,
        metalness: 0.18,
        roughness: 0.68,
    });
    const bezelMat = new MeshPhysicalMaterial({
        color: palette.bezel,
        metalness: 0.02,
        roughness: 0.20,
        clearcoat: 0.24,
        clearcoatRoughness: 0.20,
        envMapIntensity: 0.08,
    });
    const keyMat = new MeshStandardMaterial({
        color: palette.keyCap,
        metalness: 0.10,
        roughness: 0.52,
    });

    let deckTex = createDeckSurfaceTexture(palette, maxAniso);
    const deckTopMat = new MeshStandardMaterial({
        map: deckTex,
        metalness: palette.metalness * 0.42,
        roughness: Math.min(0.75, palette.roughness + 0.18),
    });

    let legendsTex = createKeyLegendsTexture(palette, maxAniso);
    const legendsMat = new MeshStandardMaterial({
        map: legendsTex,
        transparent: true,
        opacity: 0.94,
        roughness: 0.65,
        metalness: 0.05,
        depthWrite: false,
    });

    const screenCtrl = sharedScreenCtrl;
    const screenTex = screenCtrl.texture;
    const screenMat = new MeshStandardMaterial({
        map: screenTex,
        emissive: 0xffffff,
        emissiveMap: screenTex,
        emissiveIntensity: 1.0,
        roughness: 0.14,
        metalness: 0.02,
    });

    // Soft wide studio shadow beneath MacBook base
    const shadowTex = createContactShadowTexture();
    const shadowMat = new MeshBasicMaterial({
        map: shadowTex,
        transparent: true,
        opacity: palette.shadowAlpha,
        depthWrite: false,
    });
    const shadowMesh = new Mesh(new PlaneGeometry(DECK_W * 1.48, DECK_D * 1.48), shadowMat);
    shadowMesh.rotation.x = -Math.PI * 0.5;
    shadowMesh.position.set(0, -0.008, 0.06);
    rootGroup.add(shadowMesh);

    // 1. Extruded unibody deck grounded cleanly at y = 0..deckTopY (~0.108)
    const deckShape = createRoundedRectShape(DECK_W, DECK_D, CORNER_R, false);
    const deckGeo = new ExtrudeGeometry(deckShape, {
        depth: BASE_H - 0.024,
        bevelEnabled: true,
        bevelThickness: 0.012,
        bevelSize: 0.012,
        bevelSegments: 4,
        curveSegments: 6,
    });
    deckGeo.rotateX(Math.PI * 0.5);
    deckGeo.computeBoundingBox();
    deckGeo.translate(0, -deckGeo.boundingBox.min.y, 0);
    deckGeo.computeBoundingBox();
    const DECK_TOP_Y = deckGeo.boundingBox.max.y;

    const deckMesh = new Mesh(deckGeo, metalMat);
    rootGroup.add(deckMesh);

    // Top deck detail plane (subtle well AO, glass trackpad chamfer, thumb scoop)
    const deckTopMesh = new Mesh(createRoundedScreenPlane(DECK_W - 0.016, DECK_D - 0.016, CORNER_R - 0.008), deckTopMat);
    deckTopMesh.rotation.x = -Math.PI * 0.5;
    deckTopMesh.position.set(0, DECK_TOP_Y + 0.0008, 0);
    rootGroup.add(deckTopMesh);

    // Sculpted beveled 3D ANSI keycaps nested inside recessed well
    const kbGroup = new Group();
    kbGroup.position.set(0, DECK_TOP_Y + 0.0012, KB_Z_CENTER);

    const keyTrayMesh = new Mesh(new PlaneGeometry(KB_W - 0.015, KB_D - 0.015), keyTrayMat);
    keyTrayMesh.rotation.x = -Math.PI * 0.5;
    keyTrayMesh.position.set(0, 0.0006, 0);
    kbGroup.add(keyTrayMesh);

    const mergedKeysGeo = buildMergedKeycapsGeometry();
    const keycapTopY = mergedKeysGeo.boundingBox ? mergedKeysGeo.boundingBox.max.y : 0.0122;
    const keysMesh = new Mesh(mergedKeysGeo, keyMat);
    kbGroup.add(keysMesh);

    const legendsPlane = new Mesh(new PlaneGeometry(KB_W, KB_D), legendsMat);
    legendsPlane.rotation.x = -Math.PI * 0.5;
    legendsPlane.position.set(0, keycapTopY + 0.0012, 0);
    kbGroup.add(legendsPlane);
    rootGroup.add(kbGroup);

    // Recessed clutch hinge trough + exposed horizontal cylindrical clutch barrel
    const hingePocketMesh = new Mesh(new BoxGeometry(HINGE_LEN + 0.05, 0.020, 0.088), hingePocketMat);
    hingePocketMesh.position.set(0, DECK_TOP_Y - 0.004, HINGE_Z + 0.010);
    rootGroup.add(hingePocketMesh);

    const hingeGeo = new CylinderGeometry(HINGE_R, HINGE_R, HINGE_LEN, 28);
    hingeGeo.rotateZ(Math.PI * 0.5);
    const hingeMesh = new Mesh(hingeGeo, hingeMat);
    hingeMesh.position.set(0, DECK_TOP_Y + HINGE_Y_OFFSET, HINGE_Z);
    rootGroup.add(hingeMesh);

    // 2. Pivoted aluminum lid + pitch-black full-edge glass bezel + display
    const lidPivot = new Group();
    lidPivot.position.set(0, DECK_TOP_Y + HINGE_Y_OFFSET + 0.002, LID_PIVOT_Z);
    rootGroup.add(lidPivot);

    const lidShape = createRoundedRectShape(DECK_W, DECK_D, CORNER_R, true);
    const lidGeo = new ExtrudeGeometry(lidShape, {
        depth: LID_THICK - 0.010,
        bevelEnabled: true,
        bevelThickness: 0.005,
        bevelSize: 0.005,
        bevelSegments: 3,
        curveSegments: 6,
    });
    const lidShell = new Mesh(lidGeo, lidRimMat);
    lidShell.position.set(0, LID_CLEARANCE, -(LID_THICK - 0.010) * 0.5);
    lidPivot.add(lidShell);

    const GLASS_CENTER_Y = LID_CLEARANCE + GLASS_INSET + GLASS_H * 0.5;
    const BEZEL_FRONT_Z = (LID_THICK - 0.010) * 0.5 + 0.0052;
    const bezelShape = createRoundedRectShape(GLASS_W, GLASS_H, CORNER_R - GLASS_INSET, false);
    const bezelGeo = new ExtrudeGeometry(bezelShape, {
        depth: 0.0025,
        bevelEnabled: false,
        curveSegments: 6,
    });
    const bezelMesh = new Mesh(bezelGeo, bezelMat);
    bezelMesh.position.set(0, GLASS_CENTER_Y, BEZEL_FRONT_Z);
    lidPivot.add(bezelMesh);

    const SCREEN_Z = BEZEL_FRONT_Z + 0.0030;
    const screenPlane = new Mesh(createRoundedScreenPlane(SCREEN_W, SCREEN_H, 0.044), screenMat);
    screenPlane.position.set(0, GLASS_CENTER_Y, SCREEN_Z);
    lidPivot.add(screenPlane);

    const camDotMesh = new Mesh(new CylinderGeometry(0.009, 0.009, 0.002, 14), bezelMat);
    camDotMesh.rotation.x = Math.PI * 0.5;
    camDotMesh.position.set(0, GLASS_CENTER_Y + GLASS_H * 0.5 - BEZEL * 0.5, SCREEN_Z + 0.0012);
    lidPivot.add(camDotMesh);

    let lastW = 0;
    let lastH = 0;
    let lastDpr = 0;
    let targetP = 0.0;
    let dampedP = 0.0;
    let prevActiveS = role === 'closing' ? 1.0 : 0.0;
    let velocityZ = 0;
    let streakTravel = 0;
    let latestScreenMetrics = null;
    let destroyed = false;
    let motionRafId = null;
    let lastFrameTime = performance.now();
    const engineStartMs = lastFrameTime;

    const projVecs = [new Vector3(), new Vector3(), new Vector3(), new Vector3()];
    const lidTopVec = new Vector3();
    const deckFrontVec = new Vector3();
    const fadeFromVec = new Vector3();
    const fadeToVec = new Vector3();
    const lidEdgeL = new Vector3();
    const lidEdgeR = new Vector3();
    const hingeWorldVec = new Vector3();

    const applyThemePalette = (theme) => {
        const nextKey = theme === 'light' ? 'light' : 'dark';
        if (nextKey === currentTheme) return;
        currentTheme = nextKey;
        palette = PALETTES[currentTheme];

        scene.environmentIntensity = palette.envInt;
        metalMat.color.setHex(palette.metalBody);
        metalMat.metalness = palette.metalness;
        metalMat.roughness = palette.roughness;
        lidRimMat.color.setHex(palette.lidRim);
        lidRimMat.metalness = palette.rimMetalness;
        lidRimMat.roughness = palette.rimRoughness;
        hingeMat.color.setHex(palette.hinge);
        hingePocketMat.color.setHex(palette.hingePocket);
        keyTrayMat.color.setHex(palette.keyWell);
        keyMat.color.setHex(palette.keyCap);
        shadowMat.opacity = palette.shadowAlpha;

        hemiLight.color.setHex(palette.hemiSky);
        hemiLight.groundColor.setHex(palette.hemiGround);
        hemiLight.intensity = palette.hemiInt;
        ambientLight.intensity = palette.ambientInt;
        keyLight.intensity = palette.keyInt;
        rimLight.intensity = palette.rimInt;

        if (streaks) {
            streaks.uniforms.uCore.value.setHex(palette.streakCore);
            streaks.uniforms.uTint.value.setHex(palette.streakTint);
            streaks.uniforms.uWarm.value.setHex(palette.streakWarm);
        }

        if (deckTex) deckTex.dispose();
        deckTex = createDeckSurfaceTexture(palette, maxAniso);
        deckTopMat.map = deckTex;
        deckTopMat.metalness = palette.metalness * 0.42;
        deckTopMat.roughness = Math.min(0.75, palette.roughness + 0.18);
        deckTopMat.needsUpdate = true;

        if (legendsTex) legendsTex.dispose();
        legendsTex = createKeyLegendsTexture(palette, maxAniso);
        legendsMat.map = legendsTex;
        legendsMat.needsUpdate = true;

        renderFrame(performance.now(), 0.016);
    };

    const resize = () => {
        if (destroyed) return;
        const rect = canvas.getBoundingClientRect();
        const w = Math.max(1, Math.round(rect.width));
        const h = Math.max(1, Math.round(rect.height));
        const dpr = MathUtils.clamp(Math.sqrt(6e6 / Math.max(1, w * h)), 1, Math.min(window.devicePixelRatio || 1, 2));

        if (w !== lastW || h !== lastH || dpr !== lastDpr) {
            lastW = w;
            lastH = h;
            lastDpr = dpr;
            renderer.setPixelRatio(dpr);
            renderer.setSize(w, h, false);
            camera.aspect = w / h;
            camera.updateProjectionMatrix();
        }
    };

    let hasReceivedState = false;

    const renderFrame = (nowMs = performance.now(), dtSec = 0.016) => {
        if (destroyed) return;
        resize();
        const w = Math.max(1, lastW);
        const h = Math.max(1, lastH);
        const aspect = w / Math.max(1, h);
        const dpr = lastDpr || 1;
        const isMobile = w < 640;
        const FOV_DEG = 31;
        const HALF_TAN = Math.tan(MathUtils.degToRad(FOV_DEG * 0.5));
        const HINGE_INSET = 0.012;
        const LID_SPAN = DECK_D - HINGE_INSET;
        const N_RATIO = LID_SPAN / DECK_W;

        let activeS = 0;
        if (role === 'hero') {
            activeS = MathUtils.smoothstep(dampedP, 0.0, 0.68);
        } else {
            activeS = 1 - MathUtils.smoothstep(dampedP, 0.06, 0.80);
        }

        // Exact reference viewport solver (at 1440x900: r=0.437 -> N=8.060, I=0.7393; mobile up to 0.88)
        const baseI = MathUtils.lerp(0.88, 0.437, MathUtils.clamp((w - 480) / 800, 0, 1));
        const r = Math.min(baseI, (0.53 * h) / (N_RATIO * w));
        const N = DECK_W / (2 * r * HALF_TAN * aspect);
        const I = 0.51 + (0.5 * r * w * N_RATIO) / h;

        const openDeg = MathUtils.lerp(5.4, 93.0, activeS);
        lidPivot.rotation.x = MathUtils.degToRad(90.0 - openDeg);

        const elevRad = MathUtils.degToRad(MathUtils.lerp(4.3, 17.5, activeS));
        const camDist = N * MathUtils.lerp(isMobile ? 1.15 : 1.25, 1.0, activeS);

        const T = new Vector3(0, DECK_TOP_Y, -DECK_D * 0.5);
        camera.position.set(0, T.y + Math.sin(elevRad) * camDist, T.z + Math.cos(elevRad) * camDist);

        const framingTarget = MathUtils.lerp(0.935, I, activeS);
        const pitch = Math.atan((framingTarget - 0.5) * 2 * HALF_TAN);
        camera.rotation.set(pitch - elevRad, 0, 0);

        screenMat.emissiveIntensity = MathUtils.lerp(0.32, 1.0, MathUtils.smoothstep(activeS, 0.06, 0.55));
        spillLight.intensity = currentTheme === 'light'
            ? MathUtils.lerp(0.06, 0.22, activeS)
            : MathUtils.lerp(0.14, 0.52, activeS);

        scene.updateMatrixWorld(true);
        camera.updateMatrixWorld(true);

        // Project display corners (TL, TR, BL, BR) & architectural anchor points
        const halfW = SCREEN_W * 0.5;
        const halfH = SCREEN_H * 0.5;
        const cy = GLASS_CENTER_Y;
        const cz = SCREEN_Z + 0.001;

        projVecs[0].set(-halfW, cy + halfH, cz).applyMatrix4(lidPivot.matrixWorld).project(camera);
        projVecs[1].set(halfW, cy + halfH, cz).applyMatrix4(lidPivot.matrixWorld).project(camera);
        projVecs[2].set(-halfW, cy - halfH, cz).applyMatrix4(lidPivot.matrixWorld).project(camera);
        projVecs[3].set(halfW, cy - halfH, cz).applyMatrix4(lidPivot.matrixWorld).project(camera);

        const corners = projVecs.map((v) => ({
            x: (v.x * 0.5 + 0.5) * w,
            y: (-v.y * 0.5 + 0.5) * h,
        }));

        const left = Math.min(corners[0].x, corners[2].x);
        const right = Math.max(corners[1].x, corners[3].x);
        const top = Math.min(corners[0].y, corners[1].y);
        const bottom = Math.max(corners[2].y, corners[3].y);
        const projW = Math.max(0, right - left);
        const projH = Math.max(0, bottom - top);

        lidTopVec.set(0, LID_CLEARANCE + DECK_D, 0).applyMatrix4(lidPivot.matrixWorld).project(camera);
        lidEdgeL.set(-DECK_W * 0.5, GLASS_CENTER_Y, 0).applyMatrix4(lidPivot.matrixWorld).project(camera);
        lidEdgeR.set(DECK_W * 0.5, GLASS_CENTER_Y, 0).applyMatrix4(lidPivot.matrixWorld).project(camera);
        hingeWorldVec.set(0, DECK_TOP_Y + HINGE_Y_OFFSET, HINGE_Z).applyMatrix4(rootGroup.matrixWorld).project(camera);
        deckFrontVec.set(0, DECK_TOP_Y * 0.5, DECK_D * 0.5).applyMatrix4(rootGroup.matrixWorld).project(camera);

        // Reference fade starts cleanly at z = 30%..72% of deck depth from rear (palmrest zone -> front deck edge)
        fadeFromVec.set(0, DECK_TOP_Y, -DECK_D * 0.20).applyMatrix4(rootGroup.matrixWorld).project(camera);
        fadeToVec.set(0, DECK_TOP_Y, DECK_D * 0.22).applyMatrix4(rootGroup.matrixWorld).project(camera);

        const lidCenterX = ((lidEdgeL.x + lidEdgeR.x) * 0.25 + 0.5) * w;
        const lidTopY = (-lidTopVec.y * 0.5 + 0.5) * h;
        const hingeY = (-hingeWorldVec.y * 0.5 + 0.5) * h;
        const deckY = (-deckFrontVec.y * 0.5 + 0.5) * h;
        const fadeFromRaw = (-fadeFromVec.y * 0.5 + 0.5) * h;
        const fadeToRaw = (-fadeToVec.y * 0.5 + 0.5) * h;

        const fadeFrom = Math.round(fadeFromRaw);
        const fadeSpan = Math.max(14, Math.min(96, Math.round(Math.max(14, fadeToRaw - fadeFromRaw))));

        const auroraOriginY = MathUtils.lerp(hingeY, lidTopY, 0.5);

        if (streaks) {
            const dtMs = Math.max(1, dtSec * 1000);
            const rawVel = MathUtils.clamp(Math.abs(activeS - prevActiveS) / dtMs * 900, 0, 1);
            prevActiveS = activeS;
            velocityZ += (rawVel - velocityZ) * (1 - Math.exp(-dtMs / 260));

            const ee = MathUtils.smoothstep(activeS, 0.24, 0.96);
            const opacity = MathUtils.smoothstep(activeS, 0.16, 0.78) * palette.streakGain;
            streakTravel += (MathUtils.lerp(0.7, 6.0, ee * ee) + 9.0 * velocityZ) * dtMs * 0.001;

            streaks.mesh.visible = opacity > 0.005;
            if (streaks.mesh.visible) {
                streaks.uniforms.uResolution.value[0] = w * dpr;
                streaks.uniforms.uResolution.value[1] = h * dpr;
                streaks.uniforms.uAxis.value[0] = ((lidCenterX / w) * 2 - 1) * HALF_TAN * aspect;
                streaks.uniforms.uAxis.value[1] = (1 - (auroraOriginY / h) * 2) * HALF_TAN;
                streaks.uniforms.uTravel.value = streakTravel;
                streaks.uniforms.uLength.value = 2.3 * MathUtils.lerp(0.1, 1.0, ee) + 1.4 * velocityZ;
                streaks.uniforms.uSize.value = 4.4 * dpr * MathUtils.clamp(w / 1500, 0.62, 1.25);
                streaks.uniforms.uTime.value = (nowMs - engineStartMs) * 0.001;
                streaks.uniforms.uOpacity.value = opacity;
            }
        }

        latestScreenMetrics = {
            corners,
            left,
            top,
            width: projW,
            height: projH,
            radius: Math.max(4, Math.round(projH * 0.023)),
            lidCenterX,
            lidTopY,
            lidWidth: Math.max(0, (lidEdgeR.x - lidEdgeL.x) * 0.5 * w),
            deckY,
            auroraOriginY,
            fadeFrom,
            fadeSpan,
        };

        renderer.render(scene, camera);
    };

    let inViewport = true;
    let io = null;
    if ('IntersectionObserver' in window) {
        io = new IntersectionObserver((entries) => {
            inViewport = entries.some((entry) => entry.isIntersecting);
            if (inViewport) ensureMotionLoop();
        });
        io.observe(canvas);
    }

    let onMotionFrame = null;

    const tickMotionLoop = (nowMs) => {
        motionRafId = null;
        if (destroyed || !inViewport) return;

        const dtMs = Math.min(50, Math.max(1, nowMs - lastFrameTime));
        const dtSec = dtMs * 0.001;
        lastFrameTime = nowMs;

        const diff = Math.abs(targetP - dampedP);
        const isDamping = diff > 0.0004;

        if (isDamping) {
            const alpha = 1 - Math.exp(-dtMs / 80);
            dampedP += (targetP - dampedP) * alpha;
        } else {
            dampedP = targetP;
        }

        const activeS = role === 'hero'
            ? MathUtils.smoothstep(dampedP, 0.0, 0.68)
            : (1 - MathUtils.smoothstep(dampedP, 0.06, 0.80));
        const streaksActive = Boolean(streaks && activeS > 0.16 && !document.hidden);
        if (!isDamping && !streaksActive) return;

        renderFrame(nowMs, dtSec);
        if (isDamping && typeof onMotionFrame === 'function') {
            onMotionFrame({
                dampedP,
                openS: activeS,
                screen: latestScreenMetrics,
            });
        }

        motionRafId = requestAnimationFrame(tickMotionLoop);
    };

    const ensureMotionLoop = () => {
        if (destroyed || !inViewport || motionRafId !== null) return;
        const needsDamp = Math.abs(targetP - dampedP) > 0.0004;
        const activeS = role === 'hero'
            ? MathUtils.smoothstep(dampedP, 0.0, 0.68)
            : (1 - MathUtils.smoothstep(dampedP, 0.06, 0.80));
        const needsStreaks = Boolean(streaks && activeS > 0.16 && !document.hidden);
        if (needsDamp || needsStreaks) {
            lastFrameTime = performance.now();
            motionRafId = requestAnimationFrame(tickMotionLoop);
        }
    };

    const unsubScreen = screenCtrl.subscribe(() => {
        if (!destroyed && inViewport) renderFrame(performance.now(), 0.016);
    });

    const setHeroProgress = (rawP, immediate = false) => {
        targetP = MathUtils.clamp(rawP, 0, 1);
        if (!hasReceivedState || immediate) {
            hasReceivedState = true;
            dampedP = targetP;
            prevActiveS = MathUtils.smoothstep(dampedP, 0.0, 0.68);
            velocityZ = 0;
            renderFrame(performance.now(), 0.016);
            ensureMotionLoop();
        } else {
            ensureMotionLoop();
        }
        return {
            dampedP,
            openS: MathUtils.smoothstep(dampedP, 0.0, 0.68),
            screen: latestScreenMetrics,
        };
    };

    const setClosingProgress = (rawP, immediate = false) => {
        targetP = MathUtils.clamp(rawP, 0, 1);
        if (!hasReceivedState || immediate) {
            hasReceivedState = true;
            dampedP = targetP;
            prevActiveS = 1 - MathUtils.smoothstep(dampedP, 0.06, 0.80);
            velocityZ = 0;
            renderFrame(performance.now(), 0.016);
            ensureMotionLoop();
        } else {
            ensureMotionLoop();
        }
        return {
            dampedP,
            openS: 1 - MathUtils.smoothstep(dampedP, 0.06, 0.80),
            screen: latestScreenMetrics,
        };
    };

    const setMotionCallback = (cb) => {
        onMotionFrame = cb;
    };

    const handleViewportResize = () => {
        if (destroyed) return;
        resize();
        renderFrame(performance.now(), 0.016);
        const activeS = role === 'hero'
            ? MathUtils.smoothstep(dampedP, 0.0, 0.68)
            : (1 - MathUtils.smoothstep(dampedP, 0.06, 0.80));
        if (typeof onMotionFrame === 'function') {
            onMotionFrame({
                dampedP,
                openS: activeS,
                screen: latestScreenMetrics,
            });
        }
    };

    window.addEventListener('resize', handleViewportResize, { passive: true });
    window.addEventListener('orientationchange', handleViewportResize, { passive: true });

    const destroy = () => {
        destroyed = true;
        window.removeEventListener('resize', handleViewportResize);
        window.removeEventListener('orientationchange', handleViewportResize);
        if (motionRafId !== null) {
            cancelAnimationFrame(motionRafId);
            motionRafId = null;
        }
        unsubScreen();
        if (io) io.disconnect();
        if (deckTex) deckTex.dispose();
        if (legendsTex) legendsTex.dispose();
        if (streaks) streaks.dispose();
        mergedKeysGeo.dispose();
        deckGeo.dispose();
        hingeGeo.dispose();
        lidGeo.dispose();
        bezelGeo.dispose();
        envRT.dispose();
        shadowTex.dispose();
        renderer.dispose();
    };

    resize();
    renderFrame(performance.now(), 0.016);

    return {
        setHeroProgress,
        setClosingProgress,
        setMotionCallback,
        applyThemePalette,
        resize,
        getScreenMetrics: () => latestScreenMetrics,
        destroy,
    };
}

export function mountLaptopStages(options = {}) {
    const instances = new Map();
    const sharedScreenCtrl = createGifScreenController(4);

    document.querySelectorAll('[data-hm-laptop-canvas]').forEach((canvas) => {
        const role = canvas.getAttribute('data-hm-laptop-canvas') || 'hero';
        const eng = createLaptopEngine(canvas, role, sharedScreenCtrl);
        if (eng) {
            if (role === 'hero' && typeof options.onHeroFrame === 'function') {
                eng.setMotionCallback(options.onHeroFrame);
            } else if (role === 'closing' && typeof options.onClosingFrame === 'function') {
                eng.setMotionCallback(options.onClosingFrame);
            }
            instances.set(role, eng);
            const stageEl = canvas.closest('.hm-hero-stage, .hm-closing-stage');
            if (stageEl) stageEl.setAttribute('data-webgl-ready', 'true');
        }
    });

    const onTheme = (e) => {
        const isDark = e?.detail ? Boolean(e.detail.isDark) : document.documentElement.getAttribute('data-theme') !== 'light';
        const nextTheme = isDark ? 'dark' : 'light';
        instances.forEach((eng) => eng.applyThemePalette(nextTheme));
    };

    window.addEventListener('arc-theme-changed', onTheme);

    return {
        updateHero(rawP) {
            const hero = instances.get('hero');
            if (!hero) return null;
            return hero.setHeroProgress(rawP);
        },
        getHeroScreenMetrics() {
            const hero = instances.get('hero');
            return hero ? hero.getScreenMetrics() : null;
        },
        updateClosing(rawP) {
            const closing = instances.get('closing');
            if (!closing) return null;
            return closing.setClosingProgress(rawP);
        },
        resizeAll() {
            instances.forEach((eng) => eng.resize());
        },
        dispose() {
            window.removeEventListener('arc-theme-changed', onTheme);
            instances.forEach((eng) => eng.destroy());
            instances.clear();
            sharedScreenCtrl.dispose();
        },
    };
}

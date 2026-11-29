/**
 * Three.js 3D MacBook Pro Hardware Stage Engine (Hero & Closing Stage)
 * Renders theme-adaptive Space Black (Dark) & Apple Silver (Light) aluminum hardware,
 * tactile QWERTY keycaps with legends, speaker grilles, Force Touch trackpad,
 * high-DPI CanvasTexture macOS MultiBasa screen, and pixel-accurate video portal projection.
 */

import {
    ACESFilmicToneMapping,
    AdditiveBlending,
    AmbientLight,
    BoxGeometry,
    CanvasTexture,
    CylinderGeometry,
    DirectionalLight,
    DoubleSide,
    ExtrudeGeometry,
    Group,
    HemisphereLight,
    InstancedMesh,
    LinearFilter,
    MathUtils,
    Mesh,
    MeshBasicMaterial,
    MeshPhysicalMaterial,
    MeshStandardMaterial,
    NormalBlending,
    Object3D,
    PlaneGeometry,
    PMREMGenerator,
    PointLight,
    Scene,
    Shape,
    SRGBColorSpace,
    Vector3,
    WebGLRenderer,
    PerspectiveCamera,
} from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';

const DECK_W = 3.56;
const DECK_D = 2.22;
const DECK_H = 0.072;
const DECK_R = 0.115;

const LID_W = 3.56;
const LID_H = 2.24;
const LID_THICK = 0.032;
const LID_R = 0.088;

const BEZEL_W = 3.548;
const BEZEL_H = 2.228;
const SCREEN_W = 3.43;
const SCREEN_H = 2.09;

const KEYBOARD_WELL_W = 2.74;
const KEYBOARD_WELL_D = 0.96;
const KEYBOARD_WELL_Z = -0.52;

const HINGE_Y = DECK_H * 0.5 + 0.020;
const HINGE_Z = -DECK_D * 0.5 + 0.044;
const LID_CENTER_Y = LID_H * 0.5 + 0.015;
const LID_FRONT_SURFACE_Z = LID_THICK * 0.5 + 0.009;
const SCREEN_Z_FRONT = LID_FRONT_SURFACE_Z + 0.0046;

const PALETTES = {
    dark: {
        metalBody: 0x0f1413,
        metalRim: 0x1b2421,
        rimMetalness: 0.72,
        rimRoughness: 0.34,
        metalness: 0.66,
        roughness: 0.40,
        bezel: 0x050606,
        hinge: 0x181e20,
        hingePocket: 0x080b0b,
        keyWell: 0x040606,
        keyCap: 0x151b19,
        keyCapBorder: '#050707',
        keyLegend: 'rgba(216, 242, 230, 0.84)',
        deckTopBg: '#121816',
        deckHighlight: 'rgba(154, 236, 205, 0.13)',
        speakerWell: '#070a09',
        trackpadFill: '#0f1413',
        trackpadRim: 'rgba(154, 236, 205, 0.14)',
        lipShadow: 'rgba(0, 0, 0, 0.68)',
        hemiSky: 0xd0f3e5,
        hemiGround: 0x030d09,
        hemiInt: 0.66,
        ambient: 0x92ceb8,
        ambientInt: 0.54,
        keyLight: 0xe4fbf1,
        keyInt: 1.45,
        rimLight: 0x52e5ab,
        rimInt: 1.85,
        fillLight: 0x1e604a,
        fillInt: 0.45,
        envInt: 0.36,
        shadowAlpha: 0.84,
        streakColor: 0xc2fce6,
    },
    light: {
        metalBody: 0xdcdfde,
        metalRim: 0xebeeed,
        rimMetalness: 0.58,
        rimRoughness: 0.42,
        metalness: 0.58,
        roughness: 0.38,
        bezel: 0x070808,
        hinge: 0x6c7378,
        hingePocket: 0x2a2f33,
        keyWell: 0x1d2226,
        keyCap: 0xf4f6f7,
        keyCapBorder: '#343a3f',
        keyLegend: 'rgba(32, 38, 42, 0.92)',
        deckTopBg: '#d8dddf',
        deckHighlight: 'rgba(255, 255, 255, 0.82)',
        speakerWell: '#23282c',
        trackpadFill: '#cfd5d7',
        trackpadRim: 'rgba(65, 76, 78, 0.22)',
        lipShadow: 'rgba(46, 58, 53, 0.30)',
        hemiSky: 0xffffff,
        hemiGround: 0xc4e2d5,
        hemiInt: 1.02,
        ambient: 0xffffff,
        ambientInt: 0.96,
        keyLight: 0xffffff,
        keyInt: 1.55,
        rimLight: 0x84d6b6,
        rimInt: 1.05,
        fillLight: 0xe2f4ec,
        fillInt: 0.50,
        envInt: 0.46,
        shadowAlpha: 0.28,
        streakColor: 0x10a875,
    },
};

const KEYBOARD_ROWS = [
    [
        { t: 'esc', w: 1.35 }, { t: 'F1', w: 1 }, { t: 'F2', w: 1 }, { t: 'F3', w: 1 },
        { t: 'F4', w: 1 }, { t: 'F5', w: 1 }, { t: 'F6', w: 1 }, { t: 'F7', w: 1 },
        { t: 'F8', w: 1 }, { t: 'F9', w: 1 }, { t: 'F10', w: 1 }, { t: 'F11', w: 1 },
        { t: 'F12', w: 1 }, { t: '', w: 1.0 },
    ],
    [
        { t: '`', w: 1 }, { t: '1', w: 1 }, { t: '2', w: 1 }, { t: '3', w: 1 },
        { t: '4', w: 1 }, { t: '5', w: 1 }, { t: '6', w: 1 }, { t: '7', w: 1 },
        { t: '8', w: 1 }, { t: '9', w: 1 }, { t: '0', w: 1 }, { t: '-', w: 1 },
        { t: '=', w: 1 }, { t: 'delete', w: 1.45 },
    ],
    [
        { t: 'tab', w: 1.45 }, { t: 'Q', w: 1 }, { t: 'W', w: 1 }, { t: 'E', w: 1 },
        { t: 'R', w: 1 }, { t: 'T', w: 1 }, { t: 'Y', w: 1 }, { t: 'U', w: 1 },
        { t: 'I', w: 1 }, { t: 'O', w: 1 }, { t: 'P', w: 1 }, { t: '[', w: 1 },
        { t: ']', w: 1 }, { t: '\\', w: 1 },
    ],
    [
        { t: 'caps', w: 1.75 }, { t: 'A', w: 1 }, { t: 'S', w: 1 }, { t: 'D', w: 1 },
        { t: 'F', w: 1 }, { t: 'G', w: 1 }, { t: 'H', w: 1 }, { t: 'J', w: 1 },
        { t: 'K', w: 1 }, { t: 'L', w: 1 }, { t: ';', w: 1 }, { t: "'", w: 1 },
        { t: 'return', w: 1.7 },
    ],
    [
        { t: 'shift', w: 2.2 }, { t: 'Z', w: 1 }, { t: 'X', w: 1 }, { t: 'C', w: 1 },
        { t: 'V', w: 1 }, { t: 'B', w: 1 }, { t: 'N', w: 1 }, { t: 'M', w: 1 },
        { t: ',', w: 1 }, { t: '.', w: 1 }, { t: '/', w: 1 }, { t: 'shift', w: 2.25 },
    ],
    [
        { t: 'fn', w: 1 }, { t: 'ctrl', w: 1 }, { t: 'opt', w: 1 }, { t: 'cmd', w: 1.3 },
        { t: '', w: 5.0 }, { t: 'cmd', w: 1.3 }, { t: 'opt', w: 1 },
        { t: '◀', w: 0.9 }, { t: '▲', w: 0.9 }, { t: '▼', w: 0.9 }, { t: '▶', w: 0.9 },
    ],
];

function createRoundedRectShape(width, height, radius, bottomAnchored = false) {
    const hw = width * 0.5;
    const minY = bottomAnchored ? 0 : -height * 0.5;
    const maxY = bottomAnchored ? height : height * 0.5;
    const r = Math.min(radius, hw * 0.45, height * 0.45);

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
    const geo = new ExtrudeGeometry(shape, { depth: 0.001, bevelEnabled: false });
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

function createContactShadowTexture() {
    const c = document.createElement('canvas');
    c.width = 512;
    c.height = 512;
    const ctx = c.getContext('2d');
    const grad = ctx.createRadialGradient(256, 256, 36, 256, 256, 248);
    grad.addColorStop(0, 'rgba(0, 0, 0, 0.85)');
    grad.addColorStop(0.58, 'rgba(0, 0, 0, 0.36)');
    grad.addColorStop(1, 'rgba(0, 0, 0, 0)');
    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, 512, 512);
    const tex = new CanvasTexture(c);
    tex.needsUpdate = true;
    return tex;
}

function createDeckSurfaceTexture(palette, maxAniso) {
    const W = 1600;
    const H = 1080;
    const c = document.createElement('canvas');
    c.width = W;
    c.height = H;
    const ctx = c.getContext('2d');

    ctx.fillStyle = palette.deckTopBg;
    ctx.fillRect(0, 0, W, H);

    // Subtle vertical aluminum micro-sheen
    const sheen = ctx.createLinearGradient(0, 0, 0, H);
    sheen.addColorStop(0, 'rgba(255, 255, 255, 0.04)');
    sheen.addColorStop(0.5, 'rgba(255, 255, 255, 0.01)');
    sheen.addColorStop(1, palette.deckHighlight);
    ctx.fillStyle = sheen;
    ctx.fillRect(0, 0, W, H);

    // Keyboard well background recess
    const wellW = (KEYBOARD_WELL_W / DECK_W) * W;
    const wellH = (KEYBOARD_WELL_D / DECK_D) * H;
    const wellX = (W - wellW) * 0.5;
    const wellY = ((DECK_D * 0.5 + KEYBOARD_WELL_Z) / DECK_D) * H - wellH * 0.5;

    ctx.fillStyle = palette.lipShadow;
    drawRoundedRectPath(ctx, wellX - 3, wellY - 3, wellW + 6, wellH + 6, 18);
    ctx.fill();

    ctx.fillStyle = palette.speakerWell;
    drawRoundedRectPath(ctx, wellX, wellY, wellW, wellH, 16);
    ctx.fill();

    // Dark rear clutch hinge pocket recessed right behind the Esc-F12 row
    const hingeCutW = W * 0.67;
    const hingeCutX = (W - hingeCutW) * 0.5;
    ctx.fillStyle = palette.speakerWell;
    drawRoundedRectPath(ctx, hingeCutX, 0, hingeCutW, Math.max(24, wellY - 12), 10);
    ctx.fill();

    // Recessed Force Touch Glass Trackpad (clean unibody wings with zero speaker dots)
    const tpW = W * 0.355;
    const tpH = H * 0.285;
    const tpX = (W - tpW) * 0.5;
    const tpY = wellY + wellH + 26;

    ctx.fillStyle = palette.trackpadFill;
    drawRoundedRectPath(ctx, tpX, tpY, tpW, tpH, 22);
    ctx.fill();
    ctx.strokeStyle = palette.trackpadRim;
    ctx.lineWidth = 3;
    ctx.stroke();

    // Sculpted thumb-open scoop near front palm-rest edge
    const scoopW = 190;
    const scoopX = (W - scoopW) * 0.5;
    const scoopY = H - 22;
    ctx.fillStyle = palette.lipShadow;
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
    const H = 880;
    const c = document.createElement('canvas');
    c.width = W;
    c.height = H;
    const ctx = c.getContext('2d');
    ctx.clearRect(0, 0, W, H);

    const padX = 28;
    const padY = 22;
    const innerW = W - padX * 2;
    const innerH = H - padY * 2;
    const rowGap = 14;
    const colGap = 13;
    const rowHeights = KEYBOARD_ROWS.map((_, idx) => (idx === 0 ? 0.68 : 1));
    const totalRowWeight = rowHeights.reduce((a, b) => a + b, 0);
    const usableH = innerH - rowGap * (KEYBOARD_ROWS.length - 1);

    let yCursor = padY;
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';

    KEYBOARD_ROWS.forEach((row, rIdx) => {
        const rh = (rowHeights[rIdx] / totalRowWeight) * usableH;
        const totalUnits = row.reduce((acc, k) => acc + k.w, 0);
        const usableW = innerW - colGap * (row.length - 1);
        let xCursor = padX;

        row.forEach((key) => {
            const kw = (key.w / totalUnits) * usableW;
            if (key.t) {
                const fontSize = key.t.length > 2 ? Math.round(rh * 0.21) : Math.round(rh * 0.3);
                ctx.font = `500 ${fontSize}px -apple-system, BlinkMacSystemFont, "Inter", sans-serif`;
                ctx.fillStyle = palette.keyLegend;
                ctx.fillText(key.t, xCursor + kw * 0.5, yCursor + rh * 0.52);
            }
            xCursor += kw + colGap;
        });

        yCursor += rh + rowGap;
    });

    const tex = new CanvasTexture(c);
    tex.colorSpace = SRGBColorSpace;
    tex.anisotropy = maxAniso;
    tex.minFilter = LinearFilter;
    tex.magFilter = LinearFilter;
    tex.needsUpdate = true;
    return tex;
}

const PREVIEW_GIF_URL = '/images/multibasa-preview.gif';
const PREVIEW_POSTER_URL = '/images/multibasa-preview-poster.png';

function createGifScreenController(maxAniso) {
    const W = 1280;
    const H = 760;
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

    // Draw crisp Frame 0 PNG immediately before animated GIF frames finish decoding
    const posterImg = new Image();
    posterImg.decoding = 'async';
    posterImg.onload = () => {
        if (destroyed || decoder) return;
        ctx.drawImage(posterImg, 0, 0, W, H);
        notify();
    };
    posterImg.src = PREVIEW_POSTER_URL;

    // Decode and stream real GIF frames cleanly onto WebGL CanvasTexture when supported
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
            } catch (err) {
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
                } catch (e) {}
            }
            tex.dispose();
        },
    };
}

function buildKeycapInstances(keyMat) {
    const rowCount = KEYBOARD_ROWS.length;
    const totalKeys = KEYBOARD_ROWS.reduce((acc, row) => acc + row.length, 0);

    const padW = KEYBOARD_WELL_W - 0.06;
    const padD = KEYBOARD_WELL_D - 0.04;
    const rowGap = 0.018;
    const colGap = 0.018;
    const rowWeights = KEYBOARD_ROWS.map((_, idx) => (idx === 0 ? 0.68 : 1));
    const totalRowWeight = rowWeights.reduce((a, b) => a + b, 0);
    const usableD = padD - rowGap * (rowCount - 1);

    // Sculpted 3D keycap elevation for crisp dark scissor-switch contrast between keys
    const unitKeyGeo = new BoxGeometry(1, 0.024, 1);
    const inst = new InstancedMesh(unitKeyGeo, keyMat, totalKeys);
    const dummy = new Object3D();
    let idx = 0;
    let zCursor = -padD * 0.5;

    KEYBOARD_ROWS.forEach((row, rIdx) => {
        const kd = (rowWeights[rIdx] / totalRowWeight) * usableD;
        const totalUnits = row.reduce((acc, k) => acc + k.w, 0);
        const usableW = padW - colGap * (row.length - 1);
        let xCursor = -padW * 0.5;

        row.forEach((key) => {
            const kw = (key.w / totalUnits) * usableW;
            dummy.position.set(xCursor + kw * 0.5, 0, zCursor + kd * 0.5);
            dummy.scale.set(kw, 1, kd);
            dummy.updateMatrix();
            inst.setMatrixAt(idx++, dummy.matrix);
            xCursor += kw + colGap;
        });

        zCursor += kd + rowGap;
    });

    inst.instanceMatrix.needsUpdate = true;
    return inst;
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
    } catch (e) {
        return null;
    }

    renderer.outputColorSpace = SRGBColorSpace;
    renderer.toneMapping = ACESFilmicToneMapping;
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    const maxAniso = renderer.capabilities ? Math.min(8, renderer.capabilities.getMaxAnisotropy()) : 4;

    const scene = new Scene();
    const camera = new PerspectiveCamera(32.5, 16 / 9, 0.1, 40);

    let currentTheme = document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
    let palette = PALETTES[currentTheme];
    renderer.toneMappingExposure = currentTheme === 'light' ? 1.06 : 1.02;

    const pmremGen = new PMREMGenerator(renderer);
    const envRT = pmremGen.fromScene(new RoomEnvironment(), 0.04);
    scene.environment = envRT.texture;
    scene.environmentIntensity = palette.envInt;
    pmremGen.dispose();

    // Tapered supersonic warp comet bolt texture (needle tail -> bright teardrop head)
    const createStreakTexture = () => {
        const sc = document.createElement('canvas');
        sc.width = 256;
        sc.height = 32;
        const sctx = sc.getContext('2d');
        const g = sctx.createLinearGradient(0, 0, sc.width, 0);
        g.addColorStop(0.0, 'rgba(255, 255, 255, 0)');
        g.addColorStop(0.45, 'rgba(255, 255, 255, 0.42)');
        g.addColorStop(0.84, 'rgba(255, 255, 255, 0.96)');
        g.addColorStop(1.0, 'rgba(255, 255, 255, 0)');
        sctx.fillStyle = g;
        sctx.beginPath();
        sctx.moveTo(4, 16);
        sctx.lineTo(222, 6.5);
        sctx.quadraticCurveTo(250, 16, 222, 25.5);
        sctx.closePath();
        sctx.fill();
        const stex = new CanvasTexture(sc);
        stex.colorSpace = SRGBColorSpace;
        stex.needsUpdate = true;
        return stex;
    };

    let streakTex = null;
    const streakGroup = new Group();
    const streakEntries = [];
    if (role === 'hero') {
        streakTex = createStreakTexture();
        const rawAngles = [];
        const candidates = 48;
        for (let c = 0; c < candidates; c++) {
            const ang = ((c / candidates) * Math.PI * 2) + ((c % 3) * 0.085);
            // Keep lower trackpad fade clean while framing top + left/right perimeter
            if (Math.sin(ang) < -0.32 && Math.abs(Math.cos(ang)) < 0.72) continue;
            rawAngles.push({ ang, idx: c });
        }
        const streakGeo = new PlaneGeometry(1, 1);
        for (let k = 0; k < rawAngles.length; k++) {
            const { ang: angle, idx: i } = rawAngles[k];
            const mat = new MeshBasicMaterial({
                map: streakTex,
                color: palette.streakColor,
                transparent: true,
                opacity: 0,
                depthWrite: false,
                side: DoubleSide,
                blending: currentTheme === 'light' ? NormalBlending : AdditiveBlending,
            });
            const mesh = new Mesh(streakGeo, mat);
            const phase = ((i * 37) % 100) / 100;
            const speed = 0.14 + ((i * 19) % 35) / 210;
            const radiusMin = 1.92 + ((i * 29) % 45) / 36;
            const radiusSpan = 1.90 + ((i * 43) % 45) / 22;
            const len = 0.44 + ((i * 61) % 100) / 155;
            const thick = (i % 4 === 0) ? 0.056 : 0.036;
            const zDepth = -1.95 - ((i % 6) * 0.22);
            const baseAlpha = 0.48 + ((i * 23) % 48) / 100;
            mesh.rotation.z = angle;
            mesh.scale.set(len, thick, 1);
            streakGroup.add(mesh);
            streakEntries.push({
                mesh,
                mat,
                angle,
                phase,
                speed,
                radiusMin,
                radiusSpan,
                len,
                thick,
                zDepth,
                baseAlpha,
            });
        }
        scene.add(streakGroup);
    }

    // Lighting rig + under-lid screen spill (off-axis lights eliminate center bezel hotspot)
    const hemiLight = new HemisphereLight(palette.hemiSky, palette.hemiGround, palette.hemiInt);
    const ambientLight = new AmbientLight(palette.ambient, palette.ambientInt);
    const keyLight = new DirectionalLight(palette.keyLight, palette.keyInt);
    keyLight.position.set(3.4, 6.2, 3.4);
    const rimLight = new DirectionalLight(palette.rimLight, palette.rimInt);
    rimLight.position.set(-2.8, 3.4, -3.6);
    const fillLight = new PointLight(palette.fillLight, palette.fillInt, 14);
    fillLight.position.set(-3.8, 3.2, 2.4);
    const spillLight = new PointLight(0xd9f5e6, 0.0, 4.4);
    spillLight.position.set(0, 0.72, -0.88);
    scene.add(hemiLight, ambientLight, keyLight, rimLight, fillLight);

    const rootGroup = new Group();
    rootGroup.add(spillLight);
    scene.add(rootGroup);

    // Materials (mutated smoothly when theme changes)
    const metalMat = new MeshPhysicalMaterial({
        color: palette.metalBody,
        metalness: palette.metalness,
        roughness: palette.roughness,
        clearcoat: 0.18,
        clearcoatRoughness: 0.38,
    });
    const rimMat = new MeshStandardMaterial({
        color: palette.metalRim,
        metalness: palette.rimMetalness,
        roughness: palette.rimRoughness,
    });
    const hingeMat = new MeshStandardMaterial({
        color: palette.hinge,
        metalness: 0.42,
        roughness: 0.44,
    });
    const hingePocketMat = new MeshStandardMaterial({
        color: palette.hingePocket,
        metalness: 0.25,
        roughness: 0.68,
    });
    const keyTrayMat = new MeshStandardMaterial({
        color: palette.keyWell,
        metalness: 0.08,
        roughness: 0.78,
    });
    const bezelMat = new MeshPhysicalMaterial({
        color: palette.bezel,
        metalness: 0.04,
        roughness: 0.36,
        clearcoat: 0.10,
        clearcoatRoughness: 0.36,
    });
    const keyMat = new MeshStandardMaterial({
        color: palette.keyCap,
        metalness: 0.14,
        roughness: 0.60,
    });

    let deckTex = createDeckSurfaceTexture(palette, maxAniso);
    const deckTopMat = new MeshStandardMaterial({
        map: deckTex,
        metalness: palette.metalness * 0.38,
        roughness: Math.min(0.88, palette.roughness + 0.34),
    });

    let legendsTex = createKeyLegendsTexture(palette, maxAniso);
    const legendsMat = new MeshStandardMaterial({
        map: legendsTex,
        transparent: true,
        opacity: 0.92,
        roughness: 0.7,
        metalness: 0.05,
        depthWrite: false,
    });

    const screenCtrl = sharedScreenCtrl;
    const screenTex = screenCtrl.texture;
    const screenMat = new MeshStandardMaterial({
        map: screenTex,
        emissive: 0xffffff,
        emissiveMap: screenTex,
        emissiveIntensity: 0.92,
        roughness: 0.14,
        metalness: 0.04,
    });

    // Contact shadow plane beneath MacBook
    const shadowTex = createContactShadowTexture();
    const shadowMat = new MeshStandardMaterial({
        map: shadowTex,
        transparent: true,
        opacity: palette.shadowAlpha,
        roughness: 1,
        depthWrite: false,
    });
    const shadowMesh = new Mesh(new PlaneGeometry(DECK_W * 1.48, DECK_D * 1.45), shadowMat);
    shadowMesh.rotation.x = -Math.PI * 0.5;
    shadowMesh.position.set(0, -DECK_H * 0.5 - 0.032, 0.1);
    rootGroup.add(shadowMesh);

    // 1. Extruded beveled unibody aluminum lower deck
    const deckShape = createRoundedRectShape(DECK_W, DECK_D, DECK_R, false);
    const deckGeo = new ExtrudeGeometry(deckShape, {
        depth: DECK_H,
        bevelEnabled: true,
        bevelThickness: 0.014,
        bevelSize: 0.014,
        bevelSegments: 4,
    });
    deckGeo.center();
    const deckMesh = new Mesh(deckGeo, metalMat);
    deckMesh.rotation.x = Math.PI * 0.5;
    rootGroup.add(deckMesh);

    // Top deck detail plane (keyboard recess, trackpad chamfer, thumb scoop)
    const deckTopMesh = new Mesh(new PlaneGeometry(DECK_W - 0.03, DECK_D - 0.03), deckTopMat);
    deckTopMesh.rotation.x = -Math.PI * 0.5;
    deckTopMesh.position.set(0, DECK_H * 0.5 + 0.0145, 0);
    rootGroup.add(deckTopMesh);

    // Sculpted 3D instanced QWERTY keycaps over dark scissor-switch tray
    const kbGroup = new Group();
    kbGroup.position.set(0, DECK_H * 0.5 + 0.020, KEYBOARD_WELL_Z);

    const keyTrayMesh = new Mesh(new PlaneGeometry(KEYBOARD_WELL_W - 0.02, KEYBOARD_WELL_D - 0.01), keyTrayMat);
    keyTrayMesh.rotation.x = -Math.PI * 0.5;
    keyTrayMesh.position.set(0, -0.004, 0);
    kbGroup.add(keyTrayMesh);

    const keyInstances = buildKeycapInstances(keyMat);
    kbGroup.add(keyInstances);

    const legendsPlane = new Mesh(new PlaneGeometry(KEYBOARD_WELL_W, KEYBOARD_WELL_D), legendsMat);
    legendsPlane.rotation.x = -Math.PI * 0.5;
    legendsPlane.position.set(0, 0.0132, 0);
    kbGroup.add(legendsPlane);
    rootGroup.add(kbGroup);

    // Realistic dark recessed clutch pocket + nested anodized rear hinge barrel
    const hingePocketMesh = new Mesh(new BoxGeometry(LID_W * 0.67, 0.022, 0.135), hingePocketMat);
    hingePocketMesh.position.set(0, DECK_H * 0.5 + 0.006, -DECK_D * 0.5 + 0.048);
    rootGroup.add(hingePocketMesh);

    const hingeGeo = new CylinderGeometry(0.031, 0.031, LID_W * 0.65, 24);
    hingeGeo.rotateZ(Math.PI * 0.5);
    const hingeMesh = new Mesh(hingeGeo, hingeMat);
    hingeMesh.position.set(0, HINGE_Y - 0.002, HINGE_Z);
    rootGroup.add(hingeMesh);

    // 2. Pivoted aluminum lid assembly (flush bottom edge nesting directly into hinge pocket)
    const lidPivot = new Group();
    lidPivot.position.set(0, HINGE_Y, HINGE_Z);
    rootGroup.add(lidPivot);

    // Sleek outer anodized lid shell with ultra-thin hairline metallic rim
    const lidShape = createRoundedRectShape(LID_W, LID_H, LID_R, true);
    const lidGeo = new ExtrudeGeometry(lidShape, {
        depth: LID_THICK,
        bevelEnabled: true,
        bevelThickness: 0.008,
        bevelSize: 0.008,
        bevelSegments: 3,
    });
    const lidShell = new Mesh(lidGeo, rimMat);
    lidShell.position.set(0, 0.006, -LID_THICK * 0.5);
    lidPivot.add(lidShell);

    // Full-edge single black glass display bezel (eliminates thick double silver frame)
    const bezelShape = createRoundedRectShape(BEZEL_W, BEZEL_H, 0.080, false);
    const bezelGeo = new ExtrudeGeometry(bezelShape, {
        depth: 0.004,
        bevelEnabled: false,
    });
    const bezelMesh = new Mesh(bezelGeo, bezelMat);
    bezelMesh.position.set(0, LID_CENTER_Y, LID_FRONT_SURFACE_Z);
    lidPivot.add(bezelMesh);

    // Active screen surface (live GIF frames while swinging/closing)
    const screenPlane = new Mesh(createRoundedScreenPlane(SCREEN_W, SCREEN_H, 0.048), screenMat);
    screenPlane.position.set(0, LID_CENTER_Y + 0.006, SCREEN_Z_FRONT);
    lidPivot.add(screenPlane);

    // Subtle integrated camera pinhole dot inside thin top bezel
    const camDotMesh = new Mesh(new CylinderGeometry(0.011, 0.011, 0.004, 14), bezelMat);
    camDotMesh.rotation.x = Math.PI * 0.5;
    camDotMesh.position.set(0, LID_CENTER_Y + BEZEL_H * 0.5 - 0.024, SCREEN_Z_FRONT + 0.001);
    lidPivot.add(camDotMesh);

    let lastW = 0;
    let lastH = 0;
    let lastDpr = 0;
    let lastFov = 32.5;
    let currentOpen = role === 'closing' ? 0.92 : 0;
    let currentRise = 0;
    let dampedOpen = currentOpen;
    let dampedRise = currentRise;
    let latestScreenMetrics = null;
    let destroyed = false;
    let motionRafId = null;
    let lastFrameTime = performance.now();
    const startClockTime = lastFrameTime;

    const projVecs = [new Vector3(), new Vector3(), new Vector3(), new Vector3()];
    const lidTopVec = new Vector3();
    const deckFrontVec = new Vector3();
    const kbBottomVec = new Vector3();
    const lidEdgeL = new Vector3();
    const lidEdgeR = new Vector3();

    const applyThemePalette = (theme) => {
        const nextKey = theme === 'light' ? 'light' : 'dark';
        if (nextKey === currentTheme) return;
        currentTheme = nextKey;
        palette = PALETTES[currentTheme];

        renderer.toneMappingExposure = currentTheme === 'light' ? 1.06 : 1.02;
        scene.environmentIntensity = palette.envInt;

        metalMat.color.setHex(palette.metalBody);
        metalMat.metalness = palette.metalness;
        metalMat.roughness = palette.roughness;
        rimMat.color.setHex(palette.metalRim);
        rimMat.metalness = palette.rimMetalness;
        rimMat.roughness = palette.rimRoughness;
        hingeMat.color.setHex(palette.hinge);
        hingePocketMat.color.setHex(palette.hingePocket);
        keyTrayMat.color.setHex(palette.keyWell);
        keyMat.color.setHex(palette.keyCap);
        shadowMat.opacity = palette.shadowAlpha;

        hemiLight.color.setHex(palette.hemiSky);
        hemiLight.groundColor.setHex(palette.hemiGround);
        hemiLight.intensity = palette.hemiInt;
        ambientLight.color.setHex(palette.ambient);
        ambientLight.intensity = palette.ambientInt;
        keyLight.color.setHex(palette.keyLight);
        keyLight.intensity = palette.keyInt;
        rimLight.color.setHex(palette.rimLight);
        rimLight.intensity = palette.rimInt;
        fillLight.color.setHex(palette.fillLight);
        fillLight.intensity = palette.fillInt;

        if (streakEntries.length) {
            const blend = currentTheme === 'light' ? NormalBlending : AdditiveBlending;
            streakEntries.forEach((s) => {
                s.mat.color.setHex(palette.streakColor);
                s.mat.blending = blend;
                s.mat.needsUpdate = true;
            });
        }

        if (deckTex) deckTex.dispose();
        deckTex = createDeckSurfaceTexture(palette, maxAniso);
        deckTopMat.map = deckTex;
        deckTopMat.metalness = palette.metalness * 0.38;
        deckTopMat.roughness = Math.min(0.88, palette.roughness + 0.34);
        deckTopMat.needsUpdate = true;

        if (legendsTex) legendsTex.dispose();
        legendsTex = createKeyLegendsTexture(palette, maxAniso);
        legendsMat.map = legendsTex;
        legendsMat.needsUpdate = true;

        renderFrame();
    };

    const resize = () => {
        if (destroyed) return;
        const rect = canvas.getBoundingClientRect();
        const w = Math.max(1, Math.round(rect.width));
        const h = Math.max(1, Math.round(rect.height));
        const dpr = Math.min(window.devicePixelRatio || 1, 2);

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

    const updateStreaks = (openVal, nowMs) => {
        if (role !== 'hero' || !streakEntries.length) return;
        const streakVis = MathUtils.smoothstep(openVal, 0.14, 0.65);
        streakGroup.visible = streakVis > 0.005;
        if (!streakGroup.visible) return;

        const tSec = (nowMs - startClockTime) * 0.001;
        const scaleS = rootGroup.scale.x || 1;
        const hubY = rootGroup.position.y + 0.56 * scaleS;
        const pulse = 0.85 + 0.15 * Math.sin(tSec * 1.4);

        for (let i = 0; i < streakEntries.length; i++) {
            const s = streakEntries[i];
            const cycle = (s.phase + tSec * s.speed) % 1.0;
            const travel = s.radiusMin + cycle * s.radiusSpan;
            const edgeFade = Math.sin(cycle * Math.PI);
            const dx = Math.cos(s.angle);
            const dy = Math.sin(s.angle) * 0.68;
            const x = dx * travel;
            const y = hubY + dy * travel;
            s.mesh.rotation.z = Math.atan2(dy, dx);
            s.mesh.position.set(x, y, s.zDepth);
            s.mesh.scale.set(s.len * (0.70 + 0.45 * streakVis), s.thick, 1);
            s.mat.opacity = s.baseAlpha * streakVis * Math.min(1, edgeFade * 1.65) * pulse;
        }
    };

    const renderFrame = (nowMs = performance.now()) => {
        if (destroyed) return;
        resize();
        const w = Math.max(1, lastW);
        const h = Math.max(1, lastH);
        const isMobile = w < 640;

        // Keep widest front deck corners inside the perspective frustum on narrow viewports
        const maxScaleForWidth = (vpW, vpH, zDist, fovDeg, fill = 0.89) => {
            const halfTan = Math.tan(MathUtils.degToRad(fovDeg * 0.5));
            const aspect = vpW / Math.max(1, vpH);
            const horizWorldAtOrigin = 2 * zDist * halfTan * aspect;
            return (fill * horizWorldAtOrigin) / (DECK_W + fill * DECK_D * halfTan * aspect);
        };

        if (role === 'hero') {
            const clampedOpen = MathUtils.clamp(dampedOpen, 0, 1);
            const clampedRise = MathUtils.clamp(dampedRise, 0, 1);

            const closedCamZ = isMobile ? 7.35 : 6.95;
            const openCamZ = isMobile ? 6.75 : 6.45;
            const closedFov = isMobile ? 33 : 34.0;
            const openFov = isMobile ? 33 : 33.5;
            const widthFill = isMobile ? 0.89 : 0.90;

            const fitRatio = Math.min(w / 1440, h / 880);
            const closedScale = Math.min(
                isMobile
                    ? Math.min(0.66, (w / Math.max(540, h)) * 1.15)
                    : MathUtils.clamp(fitRatio * 0.85, 0.56, 0.85),
                maxScaleForWidth(w, h, closedCamZ, closedFov, widthFill),
            );
            const openScale = Math.min(
                isMobile
                    ? Math.min(0.68, (w / Math.max(540, h)) * 1.18)
                    : MathUtils.clamp(fitRatio * 0.85, 0.56, 0.85),
                maxScaleForWidth(w, h, openCamZ, openFov, widthFill),
            );
            const activeScale = MathUtils.lerp(closedScale, openScale, clampedRise);
            rootGroup.scale.setScalar(activeScale);

            const closedPosY = isMobile ? -1.94 : -1.86;
            const openPosY = isMobile ? -0.22 : -0.66;
            rootGroup.position.set(0, MathUtils.lerp(closedPosY, openPosY, clampedRise), 0);

            // Low-angle ~38px cracked opening at y=0, rising smoothly to sculpted studio pitch showcasing full 3D keyboard + flush hinge
            const camY = MathUtils.lerp(isMobile ? -0.74 : -0.86, isMobile ? 1.38 : 1.72, clampedRise);
            const camZ = MathUtils.lerp(closedCamZ, openCamZ, clampedRise);
            const lookY = MathUtils.lerp(isMobile ? 0.02 : -0.04, isMobile ? 0.22 : 0.22, clampedRise);
            const targetFov = isMobile ? 33 : MathUtils.lerp(closedFov, openFov, clampedRise);

            if (Math.abs(targetFov - lastFov) > 0.01) {
                lastFov = targetFov;
                camera.fov = targetFov;
                camera.updateProjectionMatrix();
            }

            // Cracked ~8-9 deg at y=0, swinging open perpendicular to studio camera lens at full scroll
            const openLidAngle = -Math.atan2(camY - lookY, camZ - (-0.25));
            lidPivot.rotation.x = MathUtils.lerp(isMobile ? 1.410 : 1.430, openLidAngle, clampedOpen);

            camera.position.set(0, camY, camZ);
            camera.lookAt(0, lookY, -0.25);

            screenMat.emissiveIntensity = MathUtils.lerp(0.24, 0.96, MathUtils.smoothstep(clampedOpen, 0.08, 0.55));
            spillLight.intensity = currentTheme === 'light'
                ? MathUtils.lerp(0.20, 0.12, clampedOpen)
                : MathUtils.lerp(0.42, 0.22, clampedOpen);

            updateStreaks(clampedOpen, nowMs);

            scene.updateMatrixWorld(true);
            camera.updateMatrixWorld(true);

            const halfW = SCREEN_W * 0.5;
            const halfH = SCREEN_H * 0.5;
            const cy = LID_CENTER_Y + 0.006;
            const cz = SCREEN_Z_FRONT + 0.001;

            projVecs[0].set(-halfW, cy + halfH, cz).applyMatrix4(lidPivot.matrixWorld).project(camera);
            projVecs[1].set(halfW, cy + halfH, cz).applyMatrix4(lidPivot.matrixWorld).project(camera);
            projVecs[2].set(-halfW, cy - halfH, cz).applyMatrix4(lidPivot.matrixWorld).project(camera);
            projVecs[3].set(halfW, cy - halfH, cz).applyMatrix4(lidPivot.matrixWorld).project(camera);

            const left = Math.max((projVecs[0].x * 0.5 + 0.5) * w, (projVecs[2].x * 0.5 + 0.5) * w);
            const right = Math.min((projVecs[1].x * 0.5 + 0.5) * w, (projVecs[3].x * 0.5 + 0.5) * w);
            const top = Math.max((-projVecs[0].y * 0.5 + 0.5) * h, (-projVecs[1].y * 0.5 + 0.5) * h);
            const bottom = Math.min((-projVecs[2].y * 0.5 + 0.5) * h, (-projVecs[3].y * 0.5 + 0.5) * h);
            const projW = Math.max(0, right - left);
            const projH = Math.max(0, bottom - top);

            lidTopVec.set(0, 0.014 + LID_H, 0).applyMatrix4(lidPivot.matrixWorld).project(camera);
            lidEdgeL.set(-LID_W * 0.5, LID_CENTER_Y, 0).applyMatrix4(lidPivot.matrixWorld).project(camera);
            lidEdgeR.set(LID_W * 0.5, LID_CENTER_Y, 0).applyMatrix4(lidPivot.matrixWorld).project(camera);
            deckFrontVec.set(0, DECK_H * 0.5, DECK_D * 0.5).applyMatrix4(rootGroup.matrixWorld).project(camera);
            kbBottomVec.set(0, DECK_H * 0.5 + 0.020, KEYBOARD_WELL_Z + KEYBOARD_WELL_D * 0.5).applyMatrix4(rootGroup.matrixWorld).project(camera);

            const deckY = (-deckFrontVec.y * 0.5 + 0.5) * h;
            const kbBottomY = (-kbBottomVec.y * 0.5 + 0.5) * h;
            const fadeFrom = isMobile
                ? Math.round(deckY + 6)
                : Math.round(kbBottomY + 10);
            const fadeSpan = isMobile
                ? Math.max(56, Math.min(115, Math.round(h - fadeFrom - 12)))
                : Math.max(14, Math.min(84, Math.round(deckY - fadeFrom + 8)));

            latestScreenMetrics = {
                left,
                top,
                width: projW,
                height: projH,
                radius: Math.max(4, Math.round(projH * 0.026)),
                lidCenterX: ((lidEdgeL.x + lidEdgeR.x) * 0.25 + 0.5) * w,
                lidTopY: (-lidTopVec.y * 0.5 + 0.5) * h,
                lidWidth: Math.max(0, (lidEdgeR.x - lidEdgeL.x) * 0.5 * w),
                deckY,
                fadeFrom,
                fadeSpan,
                dampedOpen: clampedOpen,
            };
        } else {
            // Closing stage: open cleanly on arrival, sweeping smoothly down to a low-angle cracked closing pose above footer
            const clampedOpen = MathUtils.clamp(dampedOpen, 0, 1);
            const closingCamY = isMobile ? 1.18 : MathUtils.lerp(-0.82, 1.66, clampedOpen);
            const closingLookY = isMobile ? 0.20 : MathUtils.lerp(-0.04, 0.22, clampedOpen);
            const closingCamZ = isMobile ? 6.35 : MathUtils.lerp(6.95, 6.26, clampedOpen);
            const openLidAngle = -Math.atan2(closingCamY - closingLookY, closingCamZ - (-0.20));
            lidPivot.rotation.x = MathUtils.lerp(isMobile ? 1.430 : 1.425, openLidAngle, clampedOpen);

            const fitRatio = Math.min(w / 1440, h / 880);
            const baseScale = Math.min(
                isMobile ? 0.78 : MathUtils.clamp(fitRatio * 0.84, 0.56, 0.84),
                maxScaleForWidth(w, h, closingCamZ, lastFov, isMobile ? 0.89 : 0.90),
            );
            rootGroup.scale.setScalar(baseScale);
            rootGroup.position.set(0, isMobile ? -0.22 : MathUtils.lerp(-1.84, -0.68, clampedOpen), 0);

            camera.position.set(0, closingCamY, closingCamZ);
            camera.lookAt(0, closingLookY, isMobile ? -0.15 : -0.20);

            screenMat.emissiveIntensity = MathUtils.lerp(0.24, 0.95, MathUtils.smoothstep(clampedOpen, 0.1, 0.65));
            spillLight.intensity = currentTheme === 'light'
                ? MathUtils.lerp(0.18, 0.34, clampedOpen)
                : MathUtils.lerp(0.45, 0.85, clampedOpen);

            scene.updateMatrixWorld(true);
            camera.updateMatrixWorld(true);
            deckFrontVec.set(0, DECK_H * 0.5, DECK_D * 0.5).applyMatrix4(rootGroup.matrixWorld).project(camera);
            kbBottomVec.set(0, DECK_H * 0.5 + 0.020, KEYBOARD_WELL_Z + KEYBOARD_WELL_D * 0.5).applyMatrix4(rootGroup.matrixWorld).project(camera);

            const deckY = (-deckFrontVec.y * 0.5 + 0.5) * h;
            const fadeFrom = Math.round(deckY + 6);
            const fadeSpan = Math.max(56, Math.min(115, Math.round(h - fadeFrom - 12)));

            latestScreenMetrics = {
                deckY,
                fadeFrom,
                fadeSpan,
            };
        }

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

        const dt = Math.min(0.05, Math.max(0.001, (nowMs - lastFrameTime) * 0.001));
        lastFrameTime = nowMs;

        const diffOpen = Math.abs(currentOpen - dampedOpen);
        const diffRise = Math.abs(currentRise - dampedRise);
        const isDamping = diffOpen > 0.0005 || diffRise > 0.0005;

        if (isDamping) {
            const alpha = 1 - Math.exp(-dt * 18);
            dampedOpen += (currentOpen - dampedOpen) * alpha;
            dampedRise += (currentRise - dampedRise) * alpha;
        } else {
            dampedOpen = currentOpen;
            dampedRise = currentRise;
        }

        const streaksActive = role === 'hero' && dampedOpen > 0.14 && !document.hidden;
        if (!isDamping && !streaksActive) return;

        renderFrame(nowMs);
        if (isDamping && typeof onMotionFrame === 'function') {
            onMotionFrame({ open: dampedOpen, rise: dampedRise, screen: latestScreenMetrics });
        }

        motionRafId = requestAnimationFrame(tickMotionLoop);
    };

    const ensureMotionLoop = () => {
        if (destroyed || !inViewport || motionRafId !== null) return;
        const needsDamp = Math.abs(currentOpen - dampedOpen) > 0.0005 || Math.abs(currentRise - dampedRise) > 0.0005;
        const needsStreaks = role === 'hero' && dampedOpen > 0.14 && !document.hidden;
        if (needsDamp || needsStreaks) {
            lastFrameTime = performance.now();
            motionRafId = requestAnimationFrame(tickMotionLoop);
        }
    };

    const unsubScreen = screenCtrl.subscribe(() => {
        if (!destroyed && inViewport) renderFrame();
    });

    const setState = ({ open, rise, immediate = false }) => {
        if (typeof open === 'number') currentOpen = open;
        if (typeof rise === 'number') currentRise = rise;
        if (!hasReceivedState || immediate) {
            hasReceivedState = true;
            dampedOpen = currentOpen;
            dampedRise = currentRise;
            renderFrame();
            ensureMotionLoop();
            return;
        }
        renderFrame();
        ensureMotionLoop();
    };

    const setMotionCallback = (cb) => {
        onMotionFrame = cb;
    };

    const destroy = () => {
        destroyed = true;
        if (motionRafId !== null) {
            cancelAnimationFrame(motionRafId);
            motionRafId = null;
        }
        unsubScreen();
        if (io) io.disconnect();
        if (deckTex) deckTex.dispose();
        if (legendsTex) legendsTex.dispose();
        if (streakTex) streakTex.dispose();
        envRT.dispose();
        shadowTex.dispose();
        renderer.dispose();
    };

    resize();
    renderFrame();

    return {
        setState,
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
        updateHero(open, rise) {
            const hero = instances.get('hero');
            if (!hero) return null;
            hero.setState({ open, rise });
            return hero.getScreenMetrics();
        },
        getHeroScreenMetrics() {
            const hero = instances.get('hero');
            return hero ? hero.getScreenMetrics() : null;
        },
        updateClosing(open) {
            const closing = instances.get('closing');
            if (!closing) return null;
            closing.setState({ open, rise: open });
            return closing.getScreenMetrics();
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

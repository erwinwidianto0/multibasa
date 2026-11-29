/**
 * Three.js 3D MacBook Pro Hardware Stage Engine (Hero & Closing Stage)
 * Renders theme-adaptive Space Black (Dark) & Apple Silver (Light) aluminum hardware,
 * tactile QWERTY keycaps with legends, speaker grilles, Force Touch trackpad,
 * high-DPI CanvasTexture macOS MultiBasa screen, and pixel-accurate video portal projection.
 */

import {
    ACESFilmicToneMapping,
    AmbientLight,
    BoxGeometry,
    CanvasTexture,
    CylinderGeometry,
    DirectionalLight,
    ExtrudeGeometry,
    Group,
    HemisphereLight,
    InstancedMesh,
    LinearFilter,
    MathUtils,
    Mesh,
    MeshPhysicalMaterial,
    MeshStandardMaterial,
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
const DECK_D = 2.38;
const DECK_H = 0.080;
const DECK_R = 0.135;

const LID_W = 3.56;
const LID_H = 2.22;
const LID_THICK = 0.038;
const LID_R = 0.125;

const BEZEL_W = 3.49;
const BEZEL_H = 2.15;
const SCREEN_W = 3.41;
const SCREEN_H = 2.02;

const KEYBOARD_WELL_W = 2.52;
const KEYBOARD_WELL_D = 1.06;
const KEYBOARD_WELL_Z = -0.32;

const HINGE_Y = DECK_H * 0.5 + 0.006;
const HINGE_Z = -DECK_D * 0.5 + 0.042;
const LID_CENTER_Y = LID_H * 0.5 + 0.032;
const LID_FRONT_SURFACE_Z = LID_THICK * 0.5 + 0.011;
const SCREEN_Z_FRONT = LID_FRONT_SURFACE_Z + 0.0046;

const PALETTES = {
    dark: {
        metalBody: 0x161c1a,
        metalRim: 0x35433e,
        rimMetalness: 0.84,
        rimRoughness: 0.24,
        metalness: 0.82,
        roughness: 0.28,
        bezel: 0x050606,
        hinge: 0x090c0b,
        keyWell: 0x080b0a,
        keyCap: 0x121715,
        keyCapBorder: '#060807',
        keyLegend: 'rgba(182, 212, 198, 0.72)',
        deckTopBg: '#141a18',
        deckHighlight: 'rgba(189, 243, 223, 0.22)',
        speakerWell: '#0a0e0c',
        speakerDot: 'rgba(142, 174, 160, 0.24)',
        trackpadFill: '#101513',
        trackpadRim: 'rgba(189, 243, 223, 0.16)',
        lipShadow: 'rgba(0, 0, 0, 0.62)',
        hemiSky: 0xdcf7ec,
        hemiGround: 0x04120c,
        hemiInt: 0.72,
        ambient: 0xa6e0cb,
        ambientInt: 0.68,
        keyLight: 0xe6fbf2,
        keyInt: 2.25,
        rimLight: 0x52e5ab,
        rimInt: 2.75,
        fillLight: 0x206850,
        fillInt: 1.0,
        envInt: 0.72,
        shadowAlpha: 0.82,
    },
    light: {
        metalBody: 0xd9dfdc,
        metalRim: 0xecf1ef,
        rimMetalness: 0.86,
        rimRoughness: 0.22,
        metalness: 0.74,
        roughness: 0.24,
        bezel: 0x090b0a,
        hinge: 0x535e5a,
        keyWell: 0xc2cac7,
        keyCap: 0xf7f9f8,
        keyCapBorder: '#b2bab6',
        keyLegend: 'rgba(42, 50, 47, 0.86)',
        deckTopBg: '#d8dfdc',
        deckHighlight: 'rgba(255, 255, 255, 0.92)',
        speakerWell: '#c2cac7',
        speakerDot: 'rgba(40, 48, 44, 0.34)',
        trackpadFill: '#cdd4d1',
        trackpadRim: 'rgba(65, 76, 71, 0.28)',
        lipShadow: 'rgba(46, 58, 53, 0.34)',
        hemiSky: 0xffffff,
        hemiGround: 0xc2e6d6,
        hemiInt: 1.12,
        ambient: 0xffffff,
        ambientInt: 1.08,
        keyLight: 0xffffff,
        keyInt: 1.95,
        rimLight: 0x98e6c8,
        rimInt: 1.35,
        fillLight: 0xe8f7f0,
        fillInt: 1.05,
        envInt: 0.86,
        shadowAlpha: 0.30,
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

    // Left & Right slim perforated speaker grilles flanking keyboard well
    const spkW = wellX * 0.44;
    const spkPadX = (wellX - spkW) * 0.56;
    [spkPadX, W - spkPadX - spkW].forEach((sx) => {
        ctx.fillStyle = palette.speakerWell;
        drawRoundedRectPath(ctx, sx, wellY + 12, spkW, wellH - 24, 10);
        ctx.fill();

        ctx.fillStyle = palette.speakerDot;
        const cols = 10;
        const rows = 32;
        const stepX = (spkW - 16) / cols;
        const stepY = (wellH - 38) / rows;
        for (let r = 0; r < rows; r++) {
            for (let col = 0; col < cols; col++) {
                ctx.beginPath();
                ctx.arc(
                    sx + 9 + col * stepX,
                    wellY + 20 + r * stepY,
                    1.25,
                    0,
                    Math.PI * 2
                );
                ctx.fill();
            }
        }
    });

    // Recessed Force Touch Glass Trackpad
    const tpW = W * 0.345;
    const tpH = H * 0.315;
    const tpX = (W - tpW) * 0.5;
    const tpY = wellY + wellH + 34;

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
    const padD = KEYBOARD_WELL_D - 0.05;
    const rowGap = 0.017;
    const colGap = 0.016;
    const rowWeights = KEYBOARD_ROWS.map((_, idx) => (idx === 0 ? 0.68 : 1));
    const totalRowWeight = rowWeights.reduce((a, b) => a + b, 0);
    const usableD = padD - rowGap * (rowCount - 1);

    // Normalize geometry at 1x1x1 and scale each instance
    const unitKeyGeo = new BoxGeometry(1, 0.018, 1);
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

    // Lighting rig + under-lid screen spill matching reference hardware realism
    const hemiLight = new HemisphereLight(palette.hemiSky, palette.hemiGround, palette.hemiInt);
    const ambientLight = new AmbientLight(palette.ambient, palette.ambientInt);
    const keyLight = new DirectionalLight(palette.keyLight, palette.keyInt);
    keyLight.position.set(2.4, 5.2, 4.8);
    const rimLight = new DirectionalLight(palette.rimLight, palette.rimInt);
    rimLight.position.set(-2.6, 3.2, -3.5);
    const fillLight = new PointLight(palette.fillLight, palette.fillInt, 14);
    fillLight.position.set(0, 1.4, 3.2);
    const spillLight = new PointLight(0xd9f5e6, 0.0, 4.4);
    spillLight.position.set(0, 0.24, 0.16);
    scene.add(hemiLight, ambientLight, keyLight, rimLight, fillLight);

    const rootGroup = new Group();
    rootGroup.add(spillLight);
    scene.add(rootGroup);

    // Materials (mutated smoothly when theme changes)
    const metalMat = new MeshPhysicalMaterial({
        color: palette.metalBody,
        metalness: palette.metalness,
        roughness: palette.roughness,
        clearcoat: 0.25,
        clearcoatRoughness: 0.35,
    });
    const rimMat = new MeshStandardMaterial({
        color: palette.metalRim,
        metalness: palette.rimMetalness,
        roughness: palette.rimRoughness,
    });
    const hingeMat = new MeshStandardMaterial({
        color: palette.hinge,
        metalness: 0.55,
        roughness: 0.4,
    });
    const bezelMat = new MeshPhysicalMaterial({
        color: palette.bezel,
        metalness: 0.15,
        roughness: 0.12,
        clearcoat: 0.75,
        clearcoatRoughness: 0.08,
    });
    const keyMat = new MeshStandardMaterial({
        color: palette.keyCap,
        metalness: 0.18,
        roughness: 0.62,
    });

    let deckTex = createDeckSurfaceTexture(palette, maxAniso);
    const deckTopMat = new MeshStandardMaterial({
        map: deckTex,
        metalness: palette.metalness * 0.72,
        roughness: palette.roughness + 0.08,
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
        bevelThickness: 0.018,
        bevelSize: 0.018,
        bevelSegments: 4,
    });
    deckGeo.center();
    const deckMesh = new Mesh(deckGeo, metalMat);
    deckMesh.rotation.x = Math.PI * 0.5;
    rootGroup.add(deckMesh);

    // Top deck detail plane (speakers, keyboard recess, trackpad chamfer, thumb scoop)
    const deckTopMesh = new Mesh(new PlaneGeometry(DECK_W - 0.04, DECK_D - 0.04), deckTopMat);
    deckTopMesh.rotation.x = -Math.PI * 0.5;
    deckTopMesh.position.set(0, DECK_H * 0.5 + 0.0185, 0);
    rootGroup.add(deckTopMesh);

    // Sculpted 3D instanced QWERTY keycaps + aligned key legends
    const kbGroup = new Group();
    kbGroup.position.set(0, DECK_H * 0.5 + 0.024, KEYBOARD_WELL_Z);
    const keyInstances = buildKeycapInstances(keyMat);
    kbGroup.add(keyInstances);

    const legendsPlane = new Mesh(new PlaneGeometry(KEYBOARD_WELL_W, KEYBOARD_WELL_D), legendsMat);
    legendsPlane.rotation.x = -Math.PI * 0.5;
    legendsPlane.position.set(0, 0.0102, 0);
    kbGroup.add(legendsPlane);
    rootGroup.add(kbGroup);

    // Rear clutch hinge barrel
    const hingeGeo = new CylinderGeometry(0.034, 0.034, LID_W * 0.72, 18);
    hingeGeo.rotateZ(Math.PI * 0.5);
    const hingeMesh = new Mesh(hingeGeo, hingeMat);
    hingeMesh.position.set(0, HINGE_Y - 0.008, HINGE_Z);
    rootGroup.add(hingeMesh);

    // 2. Pivoted aluminum lid assembly
    const lidPivot = new Group();
    lidPivot.position.set(0, HINGE_Y, HINGE_Z);
    rootGroup.add(lidPivot);

    // Outer brushed aluminum lid shell
    const lidShape = createRoundedRectShape(LID_W, LID_H, LID_R, true);
    const lidGeo = new ExtrudeGeometry(lidShape, {
        depth: LID_THICK,
        bevelEnabled: true,
        bevelThickness: 0.012,
        bevelSize: 0.012,
        bevelSegments: 3,
    });
    const lidShell = new Mesh(lidGeo, rimMat);
    lidShell.position.set(0, 0.018, -LID_THICK * 0.5);
    lidPivot.add(lidShell);

    // Glossy inner black screen bezel
    const bezelShape = createRoundedRectShape(BEZEL_W, BEZEL_H, 0.09, false);
    const bezelGeo = new ExtrudeGeometry(bezelShape, {
        depth: 0.004,
        bevelEnabled: false,
    });
    const bezelMesh = new Mesh(bezelGeo, bezelMat);
    bezelMesh.position.set(0, LID_CENTER_Y, LID_FRONT_SURFACE_Z);
    lidPivot.add(bezelMesh);

    // Active screen surface (live GIF frames while swinging/closing)
    const screenPlane = new Mesh(createRoundedScreenPlane(SCREEN_W, SCREEN_H, 0.052), screenMat);
    screenPlane.position.set(0, LID_CENTER_Y - 0.002, SCREEN_Z_FRONT);
    lidPivot.add(screenPlane);

    // Subtle integrated camera pinhole dot inside thin top bezel
    const camDotMesh = new Mesh(new CylinderGeometry(0.011, 0.011, 0.004, 14), bezelMat);
    camDotMesh.rotation.x = Math.PI * 0.5;
    camDotMesh.position.set(0, LID_CENTER_Y + BEZEL_H * 0.5 - 0.026, SCREEN_Z_FRONT + 0.001);
    lidPivot.add(camDotMesh);

    let lastW = 0;
    let lastH = 0;
    let lastDpr = 0;
    let lastFov = 32.5;
    let currentOpen = role === 'closing' ? 0.92 : 0;
    let currentRise = 0;
    let latestScreenMetrics = null;
    let destroyed = false;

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

        if (deckTex) deckTex.dispose();
        deckTex = createDeckSurfaceTexture(palette, maxAniso);
        deckTopMat.map = deckTex;
        deckTopMat.metalness = palette.metalness * 0.72;
        deckTopMat.roughness = palette.roughness + 0.08;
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

    const renderFrame = () => {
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
            const clampedOpen = MathUtils.clamp(currentOpen, 0, 1);

            const closedCamZ = isMobile ? 7.35 : 6.38;
            const openCamZ = isMobile ? 6.75 : 6.72;
            const closedFov = isMobile ? 33 : 32.5;
            const openFov = isMobile ? 33 : 30.5;
            const widthFill = isMobile ? 0.89 : 0.90;

            const fitRatio = Math.min(w / 1440, h / 880);
            const closedScale = Math.min(
                isMobile
                    ? Math.min(0.66, (w / Math.max(540, h)) * 1.15)
                    : MathUtils.clamp(fitRatio * 0.82, 0.54, 0.84),
                maxScaleForWidth(w, h, closedCamZ, closedFov, widthFill),
            );
            const openScale = Math.min(
                isMobile
                    ? Math.min(0.68, (w / Math.max(540, h)) * 1.18)
                    : MathUtils.clamp(fitRatio * 0.88, 0.56, 0.88),
                maxScaleForWidth(w, h, openCamZ, openFov, widthFill),
            );
            const activeScale = MathUtils.lerp(closedScale, openScale, currentRise);
            rootGroup.scale.setScalar(activeScale);

            const closedPosY = isMobile ? -1.84 : -1.70;
            const openPosY = isMobile ? -0.22 : -0.54;
            rootGroup.position.set(0, MathUtils.lerp(closedPosY, openPosY, currentRise), 0);

            const camY = MathUtils.lerp(isMobile ? 1.00 : 1.00, isMobile ? 1.08 : 1.24, currentRise);
            const camZ = MathUtils.lerp(closedCamZ, openCamZ, currentRise);
            const lookY = MathUtils.lerp(isMobile ? 0.22 : 0.20, isMobile ? 0.24 : 0.28, currentRise);
            const targetFov = isMobile ? 33 : MathUtils.lerp(32.5, 30.5, currentRise);

            if (Math.abs(targetFov - lastFov) > 0.01) {
                lastFov = targetFov;
                camera.fov = targetFov;
                camera.updateProjectionMatrix();
            }

            // Resting cracked ~6 deg at y=0, opening perpendicular to camera pitch so projected portal has 0px keystone distortion
            const openLidAngle = -Math.atan2(camY - lookY, camZ - (-0.25));
            lidPivot.rotation.x = MathUtils.lerp(1.455, openLidAngle, clampedOpen);

            camera.position.set(0, camY, camZ);
            camera.lookAt(0, lookY, -0.25);

            screenMat.emissiveIntensity = MathUtils.lerp(0.26, 0.98, MathUtils.smoothstep(clampedOpen, 0.08, 0.55));
            spillLight.intensity = currentTheme === 'light'
                ? MathUtils.lerp(0.55, 0.35, clampedOpen)
                : MathUtils.lerp(1.25, 0.65, clampedOpen);

            scene.updateMatrixWorld(true);
            camera.updateMatrixWorld(true);

            const halfW = SCREEN_W * 0.5;
            const halfH = SCREEN_H * 0.5;
            const cy = LID_CENTER_Y - 0.002;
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

            lidTopVec.set(0, 0.018 + LID_H, 0).applyMatrix4(lidPivot.matrixWorld).project(camera);
            lidEdgeL.set(-LID_W * 0.5, LID_CENTER_Y, 0).applyMatrix4(lidPivot.matrixWorld).project(camera);
            lidEdgeR.set(LID_W * 0.5, LID_CENTER_Y, 0).applyMatrix4(lidPivot.matrixWorld).project(camera);
            deckFrontVec.set(0, DECK_H * 0.5, DECK_D * 0.5).applyMatrix4(rootGroup.matrixWorld).project(camera);
            kbBottomVec.set(0, DECK_H * 0.5 + 0.024, KEYBOARD_WELL_Z + KEYBOARD_WELL_D * 0.5).applyMatrix4(rootGroup.matrixWorld).project(camera);

            const deckY = (-deckFrontVec.y * 0.5 + 0.5) * h;
            const fadeFrom = Math.round(deckY + 6);
            const fadeSpan = Math.max(56, Math.min(115, Math.round(h - fadeFrom - 12)));

            latestScreenMetrics = {
                left,
                top,
                width: projW,
                height: projH,
                radius: Math.max(4, Math.round(projH * 0.028)),
                lidTopY: (-lidTopVec.y * 0.5 + 0.5) * h,
                lidWidth: Math.max(0, (lidEdgeR.x - lidEdgeL.x) * 0.5 * w),
                deckY,
                fadeFrom,
                fadeSpan,
            };
        } else {
            // Closing stage: open cleanly on arrival, folding neatly down beneath CTA copy toward footer
            const clampedOpen = MathUtils.clamp(currentOpen, 0, 1);
            lidPivot.rotation.x = MathUtils.lerp(1.445, -0.05, clampedOpen);

            const fitRatio = Math.min(w / 1440, h / 880);
            const closingCamZ = isMobile ? 6.35 : MathUtils.lerp(6.28, 6.24, clampedOpen);
            const baseScale = Math.min(
                isMobile ? 0.78 : MathUtils.clamp(fitRatio * 0.84, 0.56, 0.84),
                maxScaleForWidth(w, h, closingCamZ, lastFov, isMobile ? 0.89 : 0.90),
            );
            rootGroup.scale.setScalar(baseScale);
            rootGroup.position.set(0, isMobile ? -0.22 : MathUtils.lerp(-1.14, -0.70, clampedOpen), 0);

            camera.position.set(0, isMobile ? 1.18 : MathUtils.lerp(1.08, 1.26, clampedOpen), closingCamZ);
            camera.lookAt(0, isMobile ? 0.22 : MathUtils.lerp(0.24, 0.24, clampedOpen), isMobile ? -0.15 : -0.20);

            screenMat.emissiveIntensity = MathUtils.lerp(0.24, 0.95, MathUtils.smoothstep(clampedOpen, 0.1, 0.65));
            spillLight.intensity = currentTheme === 'light'
                ? MathUtils.lerp(0.32, 0.55, clampedOpen)
                : MathUtils.lerp(0.58, 1.15, clampedOpen);

            scene.updateMatrixWorld(true);
            camera.updateMatrixWorld(true);
            deckFrontVec.set(0, DECK_H * 0.5, DECK_D * 0.5).applyMatrix4(rootGroup.matrixWorld).project(camera);
            kbBottomVec.set(0, DECK_H * 0.5 + 0.024, KEYBOARD_WELL_Z + KEYBOARD_WELL_D * 0.5).applyMatrix4(rootGroup.matrixWorld).project(camera);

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
        });
        io.observe(canvas);
    }

    const unsubScreen = screenCtrl.subscribe(() => {
        if (!destroyed && inViewport) renderFrame();
    });

    const setState = ({ open, rise }) => {
        if (typeof open === 'number') currentOpen = open;
        if (typeof rise === 'number') currentRise = rise;
        renderFrame();
    };

    const destroy = () => {
        destroyed = true;
        unsubScreen();
        if (io) io.disconnect();
        if (deckTex) deckTex.dispose();
        if (legendsTex) legendsTex.dispose();
        envRT.dispose();
        shadowTex.dispose();
        renderer.dispose();
    };

    resize();
    renderFrame();

    return {
        setState,
        applyThemePalette,
        resize,
        getScreenMetrics: () => latestScreenMetrics,
        destroy,
    };
}

export function mountLaptopStages() {
    const instances = new Map();
    const sharedScreenCtrl = createGifScreenController(4);

    document.querySelectorAll('[data-hm-laptop-canvas]').forEach((canvas) => {
        const role = canvas.getAttribute('data-hm-laptop-canvas') || 'hero';
        const eng = createLaptopEngine(canvas, role, sharedScreenCtrl);
        if (eng) {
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

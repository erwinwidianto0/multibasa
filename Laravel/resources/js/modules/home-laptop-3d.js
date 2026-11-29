/**
 * Three.js 3D MacBook Pro Hardware Stage Engine (Hero & Closing Stage)
 * Renders theme-adaptive Space Black (Dark) & Apple Silver (Light) aluminum hardware,
 * tactile QWERTY keycaps with legends, speaker grilles, Force Touch trackpad,
 * high-DPI CanvasTexture macOS MultiBasa screen, and pixel-accurate video portal projection.
 */

import {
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
    PointLight,
    Scene,
    Shape,
    SRGBColorSpace,
    WebGLRenderer,
    PerspectiveCamera,
} from 'three';

const DECK_W = 3.56;
const DECK_D = 2.38;
const DECK_H = 0.088;
const DECK_R = 0.14;

const LID_W = 3.56;
const LID_H = 2.22;
const LID_THICK = 0.044;
const LID_R = 0.135;

const BEZEL_W = 3.44;
const BEZEL_H = 2.11;
const SCREEN_W = 3.30;
const SCREEN_H = 1.96;

const KEYBOARD_WELL_W = 2.50;
const KEYBOARD_WELL_D = 1.06;
const KEYBOARD_WELL_Z = -0.32;

const HINGE_Y = DECK_H * 0.5 + 0.008;
const HINGE_Z = -DECK_D * 0.5 + 0.042;
const LID_CENTER_Y = LID_H * 0.5 + 0.036;
const LID_FRONT_SURFACE_Z = LID_THICK * 0.5 + 0.012;
const SCREEN_Z_FRONT = LID_FRONT_SURFACE_Z + 0.0052;

const PALETTES = {
    dark: {
        metalBody: 0x181f1c,
        metalRim: 0x2c3833,
        rimMetalness: 0.72,
        rimRoughness: 0.30,
        metalness: 0.76,
        roughness: 0.34,
        bezel: 0x050706,
        hinge: 0x090c0b,
        keyWell: 0x090c0b,
        keyCap: 0x141917,
        keyCapBorder: '#080b09',
        keyLegend: 'rgba(182, 212, 198, 0.72)',
        deckTopBg: '#161c1a',
        deckHighlight: 'rgba(189, 243, 223, 0.16)',
        speakerWell: '#0a0e0c',
        speakerDot: 'rgba(142, 174, 160, 0.28)',
        trackpadFill: '#121715',
        trackpadRim: 'rgba(189, 243, 223, 0.14)',
        lipShadow: 'rgba(0, 0, 0, 0.55)',
        hemiSky: 0xd8f5ea,
        hemiGround: 0x05140e,
        hemiInt: 0.65,
        ambient: 0xa6e0cb,
        ambientInt: 0.72,
        keyLight: 0xe6fbf2,
        keyInt: 2.35,
        rimLight: 0x52e5ab,
        rimInt: 2.65,
        fillLight: 0x1e5c48,
        fillInt: 1.05,
        shadowAlpha: 0.78,
    },
    light: {
        metalBody: 0xd4dad7,
        metalRim: 0xe5ebe8,
        rimMetalness: 0.34,
        rimRoughness: 0.32,
        metalness: 0.42,
        roughness: 0.30,
        bezel: 0x0b0e0d,
        hinge: 0x4b5551,
        keyWell: 0xb7bfbc,
        keyCap: 0xf6f8f7,
        keyCapBorder: '#aeb6b2',
        keyLegend: 'rgba(42, 50, 47, 0.86)',
        deckTopBg: '#d4dad7',
        deckHighlight: 'rgba(255, 255, 255, 0.88)',
        speakerWell: '#b7bfbc',
        speakerDot: 'rgba(40, 48, 44, 0.42)',
        trackpadFill: '#c9d0cd',
        trackpadRim: 'rgba(65, 76, 71, 0.28)',
        lipShadow: 'rgba(58, 72, 66, 0.34)',
        hemiSky: 0xffffff,
        hemiGround: 0xc2e6d6,
        hemiInt: 1.15,
        ambient: 0xffffff,
        ambientInt: 1.25,
        keyLight: 0xffffff,
        keyInt: 2.15,
        rimLight: 0x98e6c8,
        rimInt: 1.25,
        fillLight: 0xe4f6ee,
        fillInt: 1.25,
        shadowAlpha: 0.26,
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

    // Left & Right perforated speaker grilles flanking keyboard well
    const spkW = wellX * 0.56;
    const spkPadX = (wellX - spkW) * 0.52;
    [spkPadX, W - spkPadX - spkW].forEach((sx) => {
        ctx.fillStyle = palette.speakerWell;
        drawRoundedRectPath(ctx, sx, wellY + 8, spkW, wellH - 16, 12);
        ctx.fill();

        ctx.fillStyle = palette.speakerDot;
        const cols = 12;
        const rows = 34;
        const stepX = (spkW - 18) / cols;
        const stepY = (wellH - 34) / rows;
        for (let r = 0; r < rows; r++) {
            for (let col = 0; col < cols; col++) {
                ctx.beginPath();
                ctx.arc(
                    sx + 10 + col * stepX,
                    wellY + 18 + r * stepY,
                    1.45,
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

function createScreenCanvasTexture(role, maxAniso) {
    const W = 1600;
    const H = 950;
    const c = document.createElement('canvas');
    c.width = W;
    c.height = H;
    const ctx = c.getContext('2d');

    // Deep atmospheric jade-dusk wallpaper with warm terracotta horizon curves
    const sky = ctx.createLinearGradient(0, 0, W * 0.3, H);
    sky.addColorStop(0, '#071b14');
    sky.addColorStop(0.45, '#134232');
    sky.addColorStop(0.85, '#1e352d');
    sky.addColorStop(1, '#09110e');
    ctx.fillStyle = sky;
    ctx.fillRect(0, 0, W, H);

    // Subtle atmospheric radial emerald bloom
    const bloom = ctx.createRadialGradient(W * 0.56, H * 0.24, 30, W * 0.56, H * 0.24, W * 0.55);
    bloom.addColorStop(0, 'rgba(82, 229, 171, 0.26)');
    bloom.addColorStop(1, 'rgba(13, 103, 78, 0)');
    ctx.fillStyle = bloom;
    ctx.fillRect(0, 0, W, H);

    // Sculpted sunset/dunes waves along lower wallpaper
    const wave1 = ctx.createLinearGradient(0, H * 0.58, 0, H);
    wave1.addColorStop(0, '#8d6456');
    wave1.addColorStop(1, '#3b2c27');
    ctx.fillStyle = wave1;
    ctx.beginPath();
    ctx.moveTo(0, H * 0.72);
    ctx.bezierCurveTo(W * 0.24, H * 0.54, W * 0.44, H * 0.78, W * 0.68, H * 0.62);
    ctx.bezierCurveTo(W * 0.84, H * 0.51, W * 0.94, H * 0.63, W, H * 0.58);
    ctx.lineTo(W, H);
    ctx.lineTo(0, H);
    ctx.closePath();
    ctx.fill();

    const wave2 = ctx.createLinearGradient(0, H * 0.74, 0, H);
    wave2.addColorStop(0, '#b5806f');
    wave2.addColorStop(1, '#583f37');
    ctx.fillStyle = wave2;
    ctx.beginPath();
    ctx.moveTo(0, H * 0.85);
    ctx.bezierCurveTo(W * 0.30, H * 0.76, W * 0.56, H * 0.90, W * 0.82, H * 0.72);
    ctx.bezierCurveTo(W * 0.92, H * 0.66, W * 0.97, H * 0.71, W, H * 0.74);
    ctx.lineTo(W, H);
    ctx.lineTo(0, H);
    ctx.closePath();
    ctx.fill();

    // Minimal top menu bar
    ctx.fillStyle = 'rgba(240, 250, 245, 0.76)';
    ctx.font = '500 18px -apple-system, BlinkMacSystemFont, "Inter", sans-serif';
    ctx.textBaseline = 'middle';
    ctx.fillText('MultiBasa', 34, 28);
    ctx.fillStyle = 'rgba(240, 250, 245, 0.55)';
    ctx.font = '400 16px -apple-system, BlinkMacSystemFont, "Inter", sans-serif';
    ctx.fillText('Studio', 140, 28);
    ctx.fillText('Languages', 215, 28);
    ctx.fillText('SEO Index', 320, 28);
    ctx.textAlign = 'right';
    ctx.fillText('All Plugins Compatible · 0ms Bloat', W - 34, 28);
    ctx.textAlign = 'left';

    // Centered glossy dark MultiBasa desktop window (reference aesthetic)
    const winW = 1040;
    const winH = 590;
    const winX = (W - winW) * 0.5;
    const winY = 140;

    ctx.save();
    ctx.shadowColor = 'rgba(0, 0, 0, 0.65)';
    ctx.shadowBlur = 46;
    ctx.shadowOffsetY = 24;
    ctx.fillStyle = 'rgba(13, 18, 16, 0.90)';
    drawRoundedRectPath(ctx, winX, winY, winW, winH, 24);
    ctx.fill();
    ctx.restore();

    ctx.strokeStyle = 'rgba(189, 243, 223, 0.2)';
    ctx.lineWidth = 2;
    drawRoundedRectPath(ctx, winX, winY, winW, winH, 24);
    ctx.stroke();

    // Window dots + title
    [0, 22, 44].forEach((dx) => {
        ctx.fillStyle = 'rgba(245, 251, 248, 0.25)';
        ctx.beginPath();
        ctx.arc(winX + 34 + dx, winY + 34, 6.5, 0, Math.PI * 2);
        ctx.fill();
    });

    const isClosing = role === 'closing';
    ctx.fillStyle = '#f5fbf8';
    ctx.font = '500 34px -apple-system, BlinkMacSystemFont, "Inter", sans-serif';
    ctx.fillText(
        isClosing ? 'MultiBasa Setup Wizard' : 'MultiBasa Live Studio',
        winX + 46,
        winY + 104
    );

    ctx.fillStyle = '#52e5ab';
    ctx.font = '500 20px -apple-system, BlinkMacSystemFont, "Inter", sans-serif';
    ctx.fillText(
        isClosing
            ? 'WordPress Multilingual · Ready on Your Own Server'
            : 'BYOK Gemini 4 · WordPress Core · WooCommerce · Elementor v4',
        winX + 46,
        winY + 144
    );

    // 4 interactive translation studio rows
    const rows = isClosing
        ? [
              ['Free Edition Active', 'All Features Unlocked · Rp 0 / kata', '100% Free'],
              ['Dedicated Language URLs', '/en/ · /ja/ · /ar/ RTL UTF-8 Slugs', 'Indexable'],
              ['Theme & Builder Safe', 'Elementor v3/v4 · WooCommerce HPOS', '0% Shift'],
              ['Search & Sitemaps Ready', 'Auto hreflang + XML Sitemaps per lang', 'Verified'],
          ]
        : [
              ['Posts, Pages & Custom Post Types', 'Zero Theme Duplication · Clean Native Folders', 'Active'],
              ['WooCommerce HPOS & Checkout', 'Synced Inventory · Clean Product Permalinks', 'Active'],
              ['Elementor v3 / v4 Atomic Builder', 'Overlay Strings Map · Zero CSS Breakage', 'Protected'],
              ['Google SEO & Local Dicts (.mo)', 'hreflang · Canonical · Yoast/RankMath Sync', '100% SEO'],
          ];

    rows.forEach((item, idx) => {
        const ry = winY + 190 + idx * 78;
        ctx.fillStyle = idx === 1 ? 'rgba(82, 229, 171, 0.11)' : 'rgba(255, 255, 255, 0.04)';
        drawRoundedRectPath(ctx, winX + 44, ry, winW - 350, 64, 14);
        ctx.fill();
        ctx.strokeStyle = idx === 1 ? 'rgba(82, 229, 171, 0.35)' : 'rgba(255, 255, 255, 0.08)';
        ctx.lineWidth = 1.5;
        ctx.stroke();

        ctx.fillStyle = '#f5fbf8';
        ctx.font = '500 20px -apple-system, BlinkMacSystemFont, "Inter", sans-serif';
        ctx.fillText(item[0], winX + 66, ry + 24);
        ctx.fillStyle = 'rgba(223, 245, 236, 0.65)';
        ctx.font = '400 15px -apple-system, BlinkMacSystemFont, "Inter", sans-serif';
        ctx.fillText(item[1], winX + 66, ry + 48);

        // Status pill
        ctx.fillStyle = 'rgba(82, 229, 171, 0.16)';
        drawRoundedRectPath(ctx, winX + winW - 435, ry + 17, 108, 28, 14);
        ctx.fill();
        ctx.fillStyle = '#7eedc2';
        ctx.font = '500 14px -apple-system, BlinkMacSystemFont, "Inter", sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText(item[2], winX + winW - 381, ry + 32);
        ctx.textAlign = 'left';
    });

    // Right KPI tiles inside laptop window
    const metrics = [
        ['5+ langs', 'EN · KO · AR · JA · ES'],
        ['Rp 0', 'Zero Per-Word Markup'],
        ['< 5 KB', 'Vanilla Frontend Switcher'],
    ];
    metrics.forEach((m, i) => {
        const mx = winX + winW - 280;
        const my = winY + 190 + i * 106;
        ctx.fillStyle = 'rgba(255, 255, 255, 0.045)';
        drawRoundedRectPath(ctx, mx, my, 236, 90, 14);
        ctx.fill();
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.08)';
        ctx.stroke();

        ctx.fillStyle = '#52e5ab';
        ctx.font = '500 30px -apple-system, BlinkMacSystemFont, "Inter", sans-serif';
        ctx.fillText(m[0], mx + 20, my + 34);
        ctx.fillStyle = 'rgba(245, 251, 248, 0.68)';
        ctx.font = '400 14px -apple-system, BlinkMacSystemFont, "Inter", sans-serif';
        ctx.fillText(m[1], mx + 20, my + 66);
    });

    // Prompt bar at bottom of window
    ctx.fillStyle = 'rgba(255, 255, 255, 0.055)';
    drawRoundedRectPath(ctx, winX + 44, winY + winH - 70, winW - 88, 44, 22);
    ctx.fill();
    ctx.fillStyle = 'rgba(223, 245, 236, 0.68)';
    ctx.font = '400 16px -apple-system, BlinkMacSystemFont, "Inter", sans-serif';
    ctx.fillText('Gemini 4 Hydrogen Ready · Encrypted API Key (AES-256-GCM)', winX + 68, winY + winH - 47);

    // Floating dock bottom center
    const dockW = 290;
    const dockH = 54;
    const dockX = (W - dockW) * 0.5;
    const dockY = H - 78;
    ctx.fillStyle = 'rgba(13, 18, 16, 0.72)';
    drawRoundedRectPath(ctx, dockX, dockY, dockW, dockH, 18);
    ctx.fill();
    ctx.strokeStyle = 'rgba(255, 255, 255, 0.14)';
    ctx.stroke();

    for (let i = 0; i < 5; i++) {
        const ix = dockX + 26 + i * 52;
        ctx.fillStyle = i === 2 ? '#52e5ab' : 'rgba(255, 255, 255, 0.16)';
        drawRoundedRectPath(ctx, ix, dockY + 11, 32, 32, 9);
        ctx.fill();
    }

    const tex = new CanvasTexture(c);
    tex.colorSpace = SRGBColorSpace;
    tex.anisotropy = maxAniso;
    tex.minFilter = LinearFilter;
    tex.magFilter = LinearFilter;
    tex.needsUpdate = true;
    return tex;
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

function createLaptopEngine(canvas, role) {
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
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    const maxAniso = renderer.capabilities ? Math.min(8, renderer.capabilities.getMaxAnisotropy()) : 4;

    const scene = new Scene();
    const camera = new PerspectiveCamera(33, 16 / 9, 0.1, 40);

    let currentTheme = document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
    let palette = PALETTES[currentTheme];

    // Lighting rig matching studio aluminum rim reflections
    const hemiLight = new HemisphereLight(palette.hemiSky, palette.hemiGround, palette.hemiInt);
    const ambientLight = new AmbientLight(palette.ambient, palette.ambientInt);
    const keyLight = new DirectionalLight(palette.keyLight, palette.keyInt);
    keyLight.position.set(2.4, 5.2, 4.8);
    const rimLight = new DirectionalLight(palette.rimLight, palette.rimInt);
    rimLight.position.set(-2.6, 3.2, -3.5);
    const fillLight = new PointLight(palette.fillLight, palette.fillInt, 14);
    fillLight.position.set(0, 1.4, 3.2);
    scene.add(hemiLight, ambientLight, keyLight, rimLight, fillLight);

    const rootGroup = new Group();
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

    const screenTex = createScreenCanvasTexture(role, maxAniso);
    const screenMat = new MeshStandardMaterial({
        map: screenTex,
        emissive: 0xffffff,
        emissiveMap: screenTex,
        emissiveIntensity: 0.92,
        roughness: 0.12,
        metalness: 0.06,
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

    // Active screen surface (CanvasTexture while swinging/closing)
    const screenPlane = new Mesh(createRoundedScreenPlane(SCREEN_W, SCREEN_H, 0.055), screenMat);
    screenPlane.position.set(0, LID_CENTER_Y - 0.005, SCREEN_Z_FRONT);
    lidPivot.add(screenPlane);

    // Top camera notch housing + tiny emerald webcam indicator
    const notchMesh = new Mesh(new BoxGeometry(0.42, 0.064, 0.006), bezelMat);
    notchMesh.position.set(0, LID_CENTER_Y + SCREEN_H * 0.5 - 0.032, SCREEN_Z_FRONT + 0.003);
    lidPivot.add(notchMesh);

    let lastW = 0;
    let lastH = 0;
    let lastDpr = 0;
    let currentOpen = role === 'closing' ? 0.92 : 0.055;
    let currentRise = 0;
    let destroyed = false;

    const applyThemePalette = (theme) => {
        const nextKey = theme === 'light' ? 'light' : 'dark';
        if (nextKey === currentTheme) return;
        currentTheme = nextKey;
        palette = PALETTES[currentTheme];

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

        if (role === 'hero') {
            // Map open [0..1] to lid rotation: folded forward (+1.485 rad) -> upright ergonomic (-0.075 rad)
            const clampedOpen = MathUtils.clamp(currentOpen, 0, 1);
            const effOpen = 0.045 + clampedOpen * 0.955;
            lidPivot.rotation.x = MathUtils.lerp(1.485, -0.075, effOpen);

            // Reference-calibrated framing: low subtle sliver at y=0, full showcase below wordmark when open
            const baseScale = isMobile
                ? Math.min(0.66, (w / Math.max(540, h)) * 1.15)
                : Math.min(0.84, Math.max(0.70, (w / 1440) * 0.84));
            rootGroup.scale.setScalar(baseScale);

            const closedPosY = isMobile ? -1.86 : -1.78;
            const openPosY = isMobile ? -0.44 : -0.84;
            rootGroup.position.set(0, MathUtils.lerp(closedPosY, openPosY, currentRise), 0);

            const camY = MathUtils.lerp(isMobile ? 1.02 : 1.06, isMobile ? 1.12 : 1.18, currentRise);
            const camZ = MathUtils.lerp(isMobile ? 7.35 : 6.25, isMobile ? 6.85 : 5.95, currentRise);
            camera.position.set(0, camY, camZ);
            camera.lookAt(0, MathUtils.lerp(isMobile ? 0.24 : 0.26, isMobile ? 0.30 : 0.34, currentRise), -0.25);

            screenMat.emissiveIntensity = MathUtils.lerp(0.18, 0.98, MathUtils.smoothstep(clampedOpen, 0.08, 0.55));
        } else {
            // Closing stage: open cleanly on arrival, folding neatly down beneath CTA copy toward footer
            const clampedOpen = MathUtils.clamp(currentOpen, 0.06, 1);
            lidPivot.rotation.x = MathUtils.lerp(1.47, -0.05, clampedOpen);

            const baseScale = isMobile ? 0.82 : Math.min(0.84, Math.max(0.70, (w / 1440) * 0.84));
            rootGroup.scale.setScalar(baseScale);
            rootGroup.position.set(0, isMobile ? -0.36 : MathUtils.lerp(-1.66, -1.10, clampedOpen), 0);

            camera.position.set(0, isMobile ? 1.28 : 1.24, isMobile ? 5.45 : 6.08);
            camera.lookAt(0, isMobile ? 0.22 : MathUtils.lerp(0.32, 0.24, clampedOpen), isMobile ? -0.15 : -0.20);

            screenMat.emissiveIntensity = MathUtils.lerp(0.28, 0.95, MathUtils.smoothstep(clampedOpen, 0.1, 0.65));
        }

        renderer.render(scene, camera);
    };

    const setState = ({ open, rise }) => {
        if (typeof open === 'number') currentOpen = open;
        if (typeof rise === 'number') currentRise = rise;
        renderFrame();
    };

    const destroy = () => {
        destroyed = true;
        if (deckTex) deckTex.dispose();
        if (legendsTex) legendsTex.dispose();
        screenTex.dispose();
        shadowTex.dispose();
        renderer.dispose();
    };

    resize();
    renderFrame();

    return {
        setState,
        applyThemePalette,
        resize,
        destroy,
    };
}

export function mountLaptopStages() {
    const instances = new Map();

    document.querySelectorAll('[data-hm-laptop-canvas]').forEach((canvas) => {
        const role = canvas.getAttribute('data-hm-laptop-canvas') || 'hero';
        const eng = createLaptopEngine(canvas, role);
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
            if (!hero) return;
            hero.setState({ open, rise });
        },
        updateClosing(open) {
            const closing = instances.get('closing');
            if (!closing) return;
            closing.setState({ open, rise: open });
        },
        resizeAll() {
            instances.forEach((eng) => eng.resize());
        },
        dispose() {
            window.removeEventListener('arc-theme-changed', onTheme);
            instances.forEach((eng) => eng.destroy());
            instances.clear();
        },
    };
}

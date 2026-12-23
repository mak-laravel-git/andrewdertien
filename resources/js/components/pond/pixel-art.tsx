import type { CSSProperties } from 'react';

/**
 * Pixel art for the 1980s arcade look. Every sprite is drawn on a tiny grid and rendered as crisp SVG
 * rectangles, so it stays sharp at any size and needs no image files.
 */

type Rect = { x: number; y: number; w: number; h: number; c: string };

/** The limited retro palette from the client's concept board. */
export const arcadeColors = {
    ink: '#14123a',
    navy: '#3f3f93',
    purple: '#8c63b8',
    blue: '#86a8d8',
    cream: '#f1e6c8',
    pink: '#e987ac',
    teal: '#62bfa6',
    gold: '#e8b84a',
    orange: '#d9573a',
};

const palette: Record<string, string> = {
    K: '#14123a',
    g: '#6bb36a',
    G: '#3f8a4a',
    l: '#a8dc9a',
    w: '#f1e6c8',
    W: '#ffffff',
    d: '#a4a4be',
    y: '#e8b84a',
    Y: '#c28a1e',
    o: '#d9573a',
    p: '#e987ac',
    P: '#c0507c',
    n: '#b07a3c',
    N: '#7a4a1e',
    b: '#3b4fc4',
    B: '#86a8d8',
    t: '#62bfa6',
    v: '#8c63b8',
};

class Canvas {
    private cells = new Map<string, string>();

    set(x: number, y: number, color: string): void {
        this.cells.set(`${Math.round(x)},${Math.round(y)}`, color);
    }

    rect(x: number, y: number, w: number, h: number, color: string): void {
        for (let row = 0; row < h; row++) {
            for (let column = 0; column < w; column++) {
                this.set(x + column, y + row, color);
            }
        }
    }

    ellipse(
        cx: number,
        cy: number,
        rx: number,
        ry: number,
        color: string,
        wobble = 0,
    ): void {
        for (let y = Math.floor(cy - ry); y <= Math.ceil(cy + ry); y++) {
            const k = (y - cy) / ry;

            if (Math.abs(k) > 1) {
                continue;
            }

            const half =
                rx * Math.sqrt(1 - k * k) +
                (wobble ? ((y * 7 + 3) % 5) * (wobble / 4) - wobble / 2 : 0);

            for (
                let x = Math.round(cx - half);
                x <= Math.round(cx + half);
                x++
            ) {
                this.set(x, y, color);
            }
        }
    }

    /** A thin ellipse outline, used for ripples on the water. */
    ring(cx: number, cy: number, rx: number, ry: number, color: string): void {
        for (let step = 0; step < 720; step++) {
            const angle = (step / 720) * Math.PI * 2;

            this.set(
                cx + Math.cos(angle) * rx,
                cy + Math.sin(angle) * ry,
                color,
            );
        }
    }

    sprite(
        x: number,
        y: number,
        rows: string[],
        colors: Record<string, string> = palette,
    ): void {
        rows.forEach((row, ry) => {
            [...row].forEach((char, rx) => {
                if (char !== '.' && char !== ' ' && colors[char]) {
                    this.set(x + rx, y + ry, colors[char]);
                }
            });
        });
    }

    rects(): Rect[] {
        const byRow = new Map<number, { x: number; c: string }[]>();

        for (const [key, c] of this.cells) {
            const [x, y] = key.split(',').map(Number);
            const row = byRow.get(y) ?? [];

            row.push({ x, c });
            byRow.set(y, row);
        }

        const out: Rect[] = [];

        for (const [y, cells] of [...byRow.entries()].sort(
            (a, b) => a[0] - b[0],
        )) {
            let run: Rect | null = null;

            for (const cell of cells.sort((a, b) => a.x - b.x)) {
                if (run && run.c === cell.c && run.x + run.w === cell.x) {
                    run.w += 1;
                } else {
                    if (run) {
                        out.push(run);
                    }

                    run = { x: cell.x, y, w: 1, h: 1, c: cell.c };
                }
            }

            if (run) {
                out.push(run);
            }
        }

        return out;
    }
}

function hash(a: number, b: number): number {
    const n = Math.sin(a * 127.1 + b * 311.7) * 43758.5453;

    return n - Math.floor(n);
}

function Layer({
    canvas,
    className,
    style,
}: {
    canvas: Canvas;
    className?: string;
    style?: CSSProperties;
}) {
    return (
        <g className={className} style={style}>
            {canvas.rects().map((r) => (
                <rect
                    key={`${r.x}-${r.y}-${r.w}`}
                    x={r.x}
                    y={r.y}
                    width={r.w}
                    height={r.h}
                    fill={r.c}
                />
            ))}
        </g>
    );
}

/* ── Sprites ──────────────────────────────────────────────────────────────── */

const frogRows = [
    '...KKKK......KKKK...',
    '..KwwwwK....KwwwwK..',
    '..KwKKwK....KwKKwK..',
    '.KKggggggggggggggKK.',
    'KggggggggggggggggggK',
    'KggggKKKKKKKKKKggggK',
    'KggggggggggggggggggK',
    'KGggggggggggggggggGK',
    '.KGGggggggggggggGGK.',
    '..KGGGGGggggGGGGGK..',
    'KllllK........KllllK',
    '.KKKK..........KKKK.',
];

const duckRows = [
    '.....KKKK.....',
    '....KwwwwK....',
    '....KwwKwwKKK.',
    '....KwwwwKooK.',
    '....KwwwwwKKK.',
    '.K..KwwwwK....',
    'KwKKKwwwwwK...',
    'KwwwwwwwwwwK..',
    '.KwwwwwwwwwwK.',
    '..KKwwwwwwwK..',
    '....KKKKKKK...',
];

const ballRows = [
    '..KKK..',
    '.KwwwK.',
    'KwWwwwK',
    'KwwwwwK',
    'KwwwwdK',
    '.KdddK.',
    '..KKK..',
];

const heartRows = [
    '.KK..KK.',
    'KppKKppK',
    'KpWppppK',
    'KppppppK',
    '.KppppK.',
    '..KppK..',
    '...KK...',
];

const invaderRows = [
    '..K....K..',
    '...K..K...',
    '..KKKKKK..',
    '.KKgKKgKK.',
    'KKKKKKKKKK',
    'KKKKKKKKKK',
    'K.KKKKKK.K',
    'K.K....K.K',
    '...KK.KK..',
];

const bookRows = [
    'KKKKK.KKKKK',
    'KvvvvKvvvvK',
    'KvWWvKvWWvK',
    'KvvvvKvvvvK',
    'KvWWvKvWWvK',
    'KvvvvKvvvvK',
    '.KKKKKKKKK.',
];

const coinRows = [
    '..KKKK..',
    '.KyyyyK.',
    'KyyYYyyK',
    'KyYyyYyK',
    'KyYyyYyK',
    'KyyYYyyK',
    '.KyyyyK.',
    '..KKKK..',
];

const gamepadRows = [
    'BBBBBBBBBBBB',
    'BBBKBBBBBBBB',
    'BBKKKBBBBooB',
    'BBBKBBBBBooB',
    'BBBBBBBBBBBB',
    'BBBKKKKKKBBB',
    'BBB......BBB',
];

const giftRows = [
    '.KKK..KKK.',
    'KppKKKKppK',
    '.KKKyyKKK.',
    'KKKKyyKKKK',
    'KttKyyKttK',
    'KyyyyyyyyK',
    'KttKyyKttK',
    'KttKyyKttK',
    'KKKKKKKKKK',
];

const bubbleRows = [
    '.KKKKKKKKK.',
    'KwwwwwwwwwK',
    'KwKwwKwwKwK',
    'KwwwwwwwwwK',
    '.KKKKKKwKK.',
    '......KKK..',
];

const sparkRows = ['.y.', 'yWy', '.y.'];

function lilyPad(
    cv: Canvas,
    cx: number,
    cy: number,
    rx: number,
    ry: number,
): void {
    cv.ellipse(cx, cy, rx, ry, '#2d6a3a');
    cv.ellipse(cx, cy - 0.5, rx - 1, ry - 0.6, palette.g);
    cv.ellipse(
        cx - 1.5,
        cy - 0.8,
        Math.max(2, rx - 5),
        Math.max(0.6, ry - 1.6),
        palette.l,
    );

    // the notch every lily pad has
    cv.rect(
        Math.round(cx + rx * 0.3),
        Math.round(cy - 1),
        Math.ceil(rx * 0.7),
        1,
        '#3b4fc4',
    );
}

function tree(cv: Canvas, x: number, baseY: number, flip = 1): void {
    // trunk and two branches
    cv.rect(x - 1, baseY - 14, 4, 14, palette.n);
    cv.rect(x - 1, baseY - 14, 1, 14, palette.N);
    cv.rect(x - 5 * flip, baseY - 12, 4, 2, palette.n);
    cv.rect(x + 3, baseY - 10, 4, 2, palette.n);
    cv.rect(x - 3, baseY - 1, 8, 1, palette.n);

    const blobs: [number, number, number, number][] = [
        [x + 1, baseY - 24, 10, 7],
        [x - 6, baseY - 19, 7, 5],
        [x + 8, baseY - 19, 7, 5],
    ];

    for (const [cx, cy, rx, ry] of blobs) {
        for (let y = Math.floor(cy - ry); y <= Math.ceil(cy + ry); y++) {
            const k = (y - cy) / ry;

            if (Math.abs(k) > 1) {
                continue;
            }

            const half = rx * Math.sqrt(1 - k * k);

            for (
                let px = Math.round(cx - half);
                px <= Math.round(cx + half);
                px++
            ) {
                const speckle = hash(px, y) > 0.72;
                const tone =
                    k < -0.35 ? palette.l : k > 0.3 ? palette.G : palette.g;

                cv.set(px, y, speckle ? (k < 0 ? palette.g : palette.G) : tone);
            }
        }
    }
}

function cattail(cv: Canvas, x: number, baseY: number, height: number): void {
    cv.rect(x, baseY - height + 5, 1, height - 5, palette.G);
    cv.rect(x - 1, baseY - height, 3, 5, palette.n);
    cv.rect(x, baseY - height - 1, 1, 1, palette.n);
    cv.set(x - 1, baseY - height + 1, palette.N);
    cv.set(x + 1, baseY - height + 3, palette.N);
    cv.rect(x - 3, baseY - 6, 3, 1, palette.g);
    cv.rect(x + 1, baseY - 9, 3, 1, palette.g);
    cv.set(x - 4, baseY - 7, palette.g);
    cv.set(x + 4, baseY - 10, palette.g);
}

function grassTuft(cv: Canvas, x: number, y: number): void {
    cv.rect(x, y, 1, 2, palette.g);
    cv.rect(x + 2, y - 1, 1, 3, palette.G);
    cv.rect(x + 4, y, 1, 2, palette.g);
    cv.set(x + 1, y + 2, palette.G);
    cv.set(x + 3, y + 2, palette.G);
}

function lotus(cv: Canvas, x: number, y: number): void {
    cv.sprite(
        x,
        y,
        ['...p...', '.p.pp.p.', 'ppppppp'].map((row) => row.padEnd(8, '.')),
    );
}

/* ── Scene (built once, reused on every render) ───────────────────────────── */

const W = 192;
const H = 78;

function buildScene() {
    const sky = new Canvas();

    // stars
    for (let i = 0; i < 26; i++) {
        const sx = Math.floor(hash(i, 1) * W);
        const sy = Math.floor(hash(i, 2) * 22);

        if (Math.abs(sx - 96) > 20 || sy < 8) {
            sky.set(sx, sy, i % 3 === 0 ? palette.y : palette.w);
        }
    }

    // sun, with the banded sunset stripes under it
    for (let y = 14; y <= 28; y++) {
        const half = Math.sqrt(Math.max(0, 14 * 14 - (28 - y) * (28 - y)));

        sky.rect(
            Math.round(96 - half),
            y,
            Math.round(half * 2) + 1,
            1,
            y > 25 ? palette.Y : palette.y,
        );
    }

    sky.rect(86, 29, 21, 2, palette.o);
    sky.rect(82, 32, 29, 1, palette.v);

    // distant hills
    for (let x = 0; x < W; x++) {
        const h = Math.round(
            2 + Math.sin(x / 9) * 1.4 + Math.sin(x / 4.3) * 0.7,
        );

        if (x < 66 || x > 126) {
            sky.rect(x, 33 - h, 1, h, '#4b4aa5');
        }
    }

    const land = new Canvas();

    land.rect(0, 33, W, 2, palette.G);
    land.rect(0, 33, W, 1, palette.g);

    for (let x = 2; x < W; x += 5) {
        if (hash(x, 9) > 0.35) {
            land.rect(x, 31 + Math.floor(hash(x, 4) * 2), 1, 2, palette.g);
        }
    }

    tree(land, 14, 37);
    tree(land, 172, 37);

    const pond = new Canvas();

    pond.ellipse(96, 57, 66, 15, '#2b3aa0', 3);
    pond.ellipse(96, 56, 64, 13.4, palette.b, 3);

    // darker lower water for depth
    for (let y = 62; y <= 70; y++) {
        for (let x = 40; x <= 152; x++) {
            const k = (y - 57) / 15;
            const half = 66 * Math.sqrt(1 - k * k) - 4;

            if (Math.abs(x - 96) < half && hash(x, y) > 0.55 && y > 64) {
                pond.set(x, y, '#2f43b0');
            }
        }
    }

    const shoreGrass = new Canvas();

    for (const [gx, gy] of [
        [22, 66],
        [36, 72],
        [60, 74],
        [128, 74],
        [158, 70],
        [176, 64],
        [8, 60],
        [96, 75],
    ]) {
        grassTuft(shoreGrass, gx, gy);
    }

    const waterBlink1 = new Canvas();
    const waterBlink2 = new Canvas();
    const dashes: [number, number][] = [
        [52, 52],
        [70, 50],
        [112, 50],
        [150, 56],
        [60, 66],
        [92, 68],
        [120, 64],
        [144, 66],
        [76, 56],
        [128, 55],
        [104, 71],
        [48, 60],
    ];

    dashes.forEach(([dx, dy], index) => {
        const target = index % 2 === 0 ? waterBlink1 : waterBlink2;

        target.rect(dx, dy, 4, 1, palette.B);
        target.rect(dx + 1, dy + 1, 2, 1, palette.B);
    });

    const pads = new Canvas();

    lilyPad(pads, 58, 60, 9, 2.6);
    lilyPad(pads, 140, 65, 9, 2.6);
    lilyPad(pads, 96, 58, 14, 3.4);
    lotus(pads, 55, 56);

    const frog = new Canvas();

    frog.sprite(86, 47, frogRows);

    const duck = new Canvas();

    duck.sprite(126, 46, duckRows);
    duck.rect(122, 56, 14, 1, '#2b3aa0');

    const reedsLeft = new Canvas();
    const reedsRight = new Canvas();

    cattail(reedsLeft, 40, 54, 16);
    cattail(reedsLeft, 45, 56, 12);
    cattail(reedsRight, 154, 54, 15);
    cattail(reedsRight, 149, 56, 11);

    const ball = new Canvas();

    ball.sprite(0, 0, ballRows);

    const ripples = [
        { cx: 76, cy: 66, rx: 6, ry: 2 },
        { cx: 76, cy: 66, rx: 12, ry: 4 },
        { cx: 76, cy: 66, rx: 18, ry: 6 },
    ].map((r) => {
        const cv = new Canvas();

        cv.ring(r.cx, r.cy, r.rx, r.ry, palette.W);

        return cv;
    });

    const spark = new Canvas();

    spark.sprite(0, 0, sparkRows);

    return {
        sky,
        land,
        pond,
        shoreGrass,
        waterBlink1,
        waterBlink2,
        pads,
        frog,
        duck,
        reedsLeft,
        reedsRight,
        ball,
        ripples,
        spark,
    };
}

const scene = buildScene();

/** The arcade title-screen pond: sunset, trees, a frog on a lily pad, a duck, and a ball tossed in now and then. */
export function ArcadePondScene({
    tossing = true,
    className = '',
}: {
    tossing?: boolean;
    className?: string;
}) {
    return (
        <svg
            className={`rt-scene ${tossing ? 'is-tossing' : ''} ${className}`}
            viewBox={`0 0 ${W} ${H}`}
            shapeRendering="crispEdges"
            preserveAspectRatio="xMidYMid meet"
            role="img"
            aria-label="A pixel pond at sunset with a frog on a lily pad, a duck, and a golf ball splashing in"
        >
            <Layer canvas={scene.sky} />
            <Layer canvas={scene.land} />
            <Layer canvas={scene.pond} />
            <Layer canvas={scene.waterBlink1} className="rt-blink-a" />
            <Layer canvas={scene.waterBlink2} className="rt-blink-b" />
            <Layer canvas={scene.reedsLeft} className="rt-sway" />
            <Layer canvas={scene.reedsRight} className="rt-sway rt-sway-late" />
            <Layer canvas={scene.pads} />
            <Layer canvas={scene.frog} className="rt-frog" />
            <Layer canvas={scene.duck} className="rt-duck" />
            <Layer canvas={scene.shoreGrass} />
            {scene.ripples.map((canvas, index) => (
                <Layer
                    key={index}
                    canvas={canvas}
                    className={`rt-ring rt-ring-${index + 1}`}
                />
            ))}
            <g className="rt-ball-wrap">
                <Layer canvas={scene.ball} className="rt-ball" />
            </g>
            {[
                [28, 8],
                [150, 12],
                [112, 4],
            ].map(([sx, sy], index) => (
                <g key={index} transform={`translate(${sx} ${sy})`}>
                    <Layer
                        canvas={scene.spark}
                        className={`rt-spark rt-spark-${index + 1}`}
                    />
                </g>
            ))}
        </svg>
    );
}

/* ── Single sprites for icons and logos ───────────────────────────────────── */

const spriteCache = new Map<string, { rects: Rect[]; w: number; h: number }>();

function spriteFor(
    name: string,
    rows: string[],
): { rects: Rect[]; w: number; h: number } {
    const cached = spriteCache.get(name);

    if (cached) {
        return cached;
    }

    const cv = new Canvas();

    cv.sprite(0, 0, rows);

    const built = {
        rects: cv.rects(),
        w: Math.max(...rows.map((r) => r.length)),
        h: rows.length,
    };

    spriteCache.set(name, built);

    return built;
}

const spriteMap = {
    frog: frogRows,
    duck: duckRows,
    ball: ballRows,
    heart: heartRows,
    invader: invaderRows,
    book: bookRows,
    coin: coinRows,
    gamepad: gamepadRows,
    gift: giftRows,
    bubble: bubbleRows,
    spark: sparkRows,
} as const;

export type PixelSpriteName = keyof typeof spriteMap;

export function PixelSprite({
    name,
    size = 4,
    className = '',
}: {
    name: PixelSpriteName;
    size?: number;
    className?: string;
}) {
    const { rects, w, h } = spriteFor(name, [...spriteMap[name]]);

    return (
        <svg
            className={`rt-sprite ${className}`}
            width={w * size}
            height={h * size}
            viewBox={`0 0 ${w} ${h}`}
            shapeRendering="crispEdges"
            aria-hidden="true"
            focusable="false"
        >
            {rects.map((r) => (
                <rect
                    key={`${r.x}-${r.y}`}
                    x={r.x}
                    y={r.y}
                    width={r.w}
                    height={r.h}
                    fill={r.c}
                />
            ))}
        </svg>
    );
}

const logoCanvas = (() => {
    const cv = new Canvas();

    cv.ring(12, 11, 11, 2.8, palette.t);
    cv.ring(12, 11, 7, 1.8, palette.B);
    cv.sprite(8, 3, [
        '...pp...',
        '.p.pp.p.',
        '.pppppp.',
        'ppPppPpp',
        '.pppppp.',
    ]);
    cv.rect(9, 8, 6, 1, palette.G);

    return cv.rects();
})();

/** The pixel lotus on its ripples that stands in for the logo mark. */
export function PixelLotus({ className = '' }: { className?: string }) {
    return (
        <svg
            className={`rt-lotus ${className}`}
            viewBox="0 0 24 14"
            shapeRendering="crispEdges"
            aria-hidden="true"
            focusable="false"
        >
            {logoCanvas.map((r) => (
                <rect
                    key={`${r.x}-${r.y}-${r.w}`}
                    x={r.x}
                    y={r.y}
                    width={r.w}
                    height={r.h}
                    fill={r.c}
                />
            ))}
        </svg>
    );
}

/** A chunky pixel arrow for buttons. Takes its colour from the text around it. */
export function PixelArrow({ className = '' }: { className?: string }) {
    return (
        <svg
            className={`rt-arrow ${className}`}
            viewBox="0 0 6 9"
            shapeRendering="crispEdges"
            aria-hidden="true"
            focusable="false"
        >
            <path fill="currentColor" d="M0 0h2v1h1v1h1v1h1v3H4v1H3v1H2v1H0z" />
        </svg>
    );
}

/** The score bar across the top of an arcade title screen. */
export function ArcadeHud() {
    return (
        <div className="rt-hud" aria-hidden="true">
            <div>
                <span className="rt-hud-label rt-blink-text">1UP</span>
                <b>000000</b>
            </div>
            <div className="rt-hud-high">
                <span className="rt-hud-label">High Score</span>
                <b>010000</b>
            </div>
            <div>
                <span className="rt-hud-label">Credits</span>
                <b>03</b>
            </div>
        </div>
    );
}

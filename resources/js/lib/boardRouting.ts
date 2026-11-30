/**
 * Strings between notes on a pinboard: smooth curves that go around other
 * notes. Order of attempts:
 *  1. a direct S-curve between the facing sides,
 *  2. a path found with A* on a grid around the notes, straightened and
 *     drawn as a smooth Catmull-Rom curve,
 *  3. only if there is really no room: the direct curve anyway.
 */
export type Rect = { x: number; y: number; width: number; height: number };
export type Point = { x: number; y: number };
export type Route = { d: string; start: Point; end: Point; mid: Point };

/** Space kept between a string and any note. */
const MARGIN = 18;
/** Height of a card's tab; strings attach to the paper below it. */
export const TAB = 32;
const CELL = 20;
const MAX_CELLS = 60_000;

type Side = 'left' | 'right' | 'top' | 'bottom';
const NORMAL: Record<Side, Point> = {
    left: { x: -1, y: 0 },
    right: { x: 1, y: 0 },
    top: { x: 0, y: -1 },
    bottom: { x: 0, y: 1 },
};

const center = (r: Rect): Point => ({
    x: r.x + r.width / 2,
    y: r.y + r.height / 2,
});

/**
 * Where a string meets a note: the middle of the paper's left/right edge,
 * the paper's top edge right of the tab, or the middle of the bottom edge.
 */
function anchor(r: Rect, side: Side): Point {
    const paperMiddle = r.y + TAB + (r.height - TAB) / 2;
    switch (side) {
        case 'left':
            return { x: r.x, y: paperMiddle };
        case 'right':
            return { x: r.x + r.width, y: paperMiddle };
        case 'top':
            return { x: r.x + r.width * 0.82, y: r.y + TAB };
        default:
            return { x: r.x + r.width / 2, y: r.y + r.height };
    }
}

/** Facing sides: left/right when the notes sit next to each other, else top/bottom. */
function sides(a: Rect, b: Rect): [Side, Side] {
    const ca = center(a);
    const cb = center(b);
    const gapX = Math.max(b.x - (a.x + a.width), a.x - (b.x + b.width));
    const gapY = Math.max(b.y - (a.y + a.height), a.y - (b.y + b.height));
    if (gapX >= gapY) {
        return cb.x >= ca.x ? ['right', 'left'] : ['left', 'right'];
    }

    return cb.y >= ca.y ? ['bottom', 'top'] : ['top', 'bottom'];
}

/** The paper of a card (without the tab strip above it). */
const paper = (r: Rect): Rect => ({
    x: r.x,
    y: r.y + TAB,
    width: r.width,
    height: r.height - TAB,
});
/** The tab sits top left and takes at most 75 % of the width. */
const tab = (r: Rect): Rect => ({
    x: r.x,
    y: r.y,
    width: r.width * 0.75,
    height: TAB,
});

const inflate = (r: Rect, m: number): Rect => ({
    x: r.x - m,
    y: r.y - m,
    width: r.width + 2 * m,
    height: r.height + 2 * m,
});

const inside = (p: Point, r: Rect) =>
    p.x > r.x && p.x < r.x + r.width && p.y > r.y && p.y < r.y + r.height;

// --- Curves -----------------------------------------------------------------
type Bezier = [Point, Point, Point, Point];

function bezierAt([p0, p1, p2, p3]: Bezier, t: number): Point {
    const u = 1 - t;
    const a = u * u * u;
    const b = 3 * u * u * t;
    const c = 3 * u * t * t;
    const d = t * t * t;

    return {
        x: a * p0.x + b * p1.x + c * p2.x + d * p3.x,
        y: a * p0.y + b * p1.y + c * p2.y + d * p3.y,
    };
}

function sample(curves: Bezier[], steps = 24): Point[] {
    return curves.flatMap((curve) =>
        Array.from({ length: steps }, (_, i) => bezierAt(curve, i / steps)),
    );
}

function hits(points: Point[], obstacles: Rect[]): boolean {
    return points.some((p) => obstacles.some((o) => inside(p, o)));
}

function toPath(curves: Bezier[]): string {
    const f = (n: number) => Math.round(n * 10) / 10;
    const [first] = curves;

    return (
        `M${f(first[0].x)},${f(first[0].y)}` +
        curves
            .map(
                ([, c1, c2, p]) =>
                    ` C${f(c1.x)},${f(c1.y)} ${f(c2.x)},${f(c2.y)} ${f(p.x)},${f(p.y)}`,
            )
            .join('')
    );
}

/**
 * Catmull-Rom through the points, as cubic Bézier pieces. `startOut` and
 * `endOut` are the outward normals of the two notes: the curve leaves and
 * enters straight through the side instead of cutting into the note.
 */
function catmullRom(points: Point[], startOut: Point, endOut: Point): Bezier[] {
    const pts = [
        { x: points[0].x - startOut.x * 40, y: points[0].y - startOut.y * 40 },
        ...points,
        {
            x: points[points.length - 1].x - endOut.x * 40,
            y: points[points.length - 1].y - endOut.y * 40,
        },
    ];
    const curves: Bezier[] = [];
    // Tangent like Catmull-Rom, but never longer than a third of the piece:
    // short pieces next to long ones must not overshoot (into a note).
    const handle = (from: Point, to: Point, length: number): Point => {
        const dx = to.x - from.x;
        const dy = to.y - from.y;
        const size = Math.hypot(dx, dy) || 1;
        const k = Math.min(size / 6, length / 3) / size;

        return { x: dx * k, y: dy * k };
    };
    for (let i = 1; i < pts.length - 2; i++) {
        const [p0, p1, p2, p3] = [pts[i - 1], pts[i], pts[i + 1], pts[i + 2]];
        const length = Math.hypot(p2.x - p1.x, p2.y - p1.y);
        const h1 = handle(p0, p2, length);
        const h2 = handle(p1, p3, length);
        curves.push([
            p1,
            { x: p1.x + h1.x, y: p1.y + h1.y },
            { x: p2.x - h2.x, y: p2.y - h2.y },
            p2,
        ]);
    }

    return curves;
}

// --- A* on a grid -------------------------------------------------------------
class Heap {
    private items: Array<[number, number]> = [];
    get size() {
        return this.items.length;
    }
    push(item: [number, number]) {
        const a = this.items;
        a.push(item);
        let i = a.length - 1;
        while (i > 0) {
            const p = (i - 1) >> 1;
            if (a[p][0] <= a[i][0]) {
                break;
            }
            [a[p], a[i]] = [a[i], a[p]];
            i = p;
        }
    }
    pop(): [number, number] {
        const a = this.items;
        const top = a[0];
        const last = a.pop()!;
        if (a.length) {
            a[0] = last;
            let i = 0;
            for (;;) {
                const l = 2 * i + 1;
                const r = l + 1;
                let m = i;
                if (l < a.length && a[l][0] < a[m][0]) {
                    m = l;
                }
                if (r < a.length && a[r][0] < a[m][0]) {
                    m = r;
                }
                if (m === i) {
                    break;
                }
                [a[m], a[i]] = [a[i], a[m]];
                i = m;
            }
        }

        return top;
    }
}

function segmentClear(a: Point, b: Point, obstacles: Rect[]): boolean {
    const steps = Math.max(2, Math.ceil(Math.hypot(b.x - a.x, b.y - a.y) / 8));
    for (let i = 1; i < steps; i++) {
        const t = i / steps;
        const p = { x: a.x + (b.x - a.x) * t, y: a.y + (b.y - a.y) * t };
        if (obstacles.some((o) => inside(p, o))) {
            return false;
        }
    }

    return true;
}

function gridPath(
    from: Point,
    to: Point,
    obstacles: Rect[],
    all: Rect[],
): Point[] | null {
    // Search area: around both ends plus the notes near them.
    const spread = Math.max(
        360,
        Math.hypot(to.x - from.x, to.y - from.y) * 0.6,
    );
    let minX = Math.min(from.x, to.x) - spread;
    let minY = Math.min(from.y, to.y) - spread;
    let maxX = Math.max(from.x, to.x) + spread;
    let maxY = Math.max(from.y, to.y) + spread;
    let cols = Math.ceil((maxX - minX) / CELL);
    let rows = Math.ceil((maxY - minY) / CELL);
    if (cols * rows > MAX_CELLS) {
        const f = Math.sqrt(MAX_CELLS / (cols * rows));
        const cx = (minX + maxX) / 2;
        const cy = (minY + maxY) / 2;
        cols = Math.floor(cols * f);
        rows = Math.floor(rows * f);
        minX = cx - (cols * CELL) / 2;
        minY = cy - (rows * CELL) / 2;
        maxX = minX + cols * CELL;
        maxY = minY + rows * CELL;
    }

    const blocked = new Uint8Array(cols * rows);
    for (const o of all) {
        const x0 = Math.max(0, Math.floor((o.x - minX) / CELL));
        const x1 = Math.min(
            cols - 1,
            Math.floor((o.x + o.width - minX) / CELL),
        );
        const y0 = Math.max(0, Math.floor((o.y - minY) / CELL));
        const y1 = Math.min(
            rows - 1,
            Math.floor((o.y + o.height - minY) / CELL),
        );
        for (let y = y0; y <= y1; y++) {
            for (let x = x0; x <= x1; x++) {
                blocked[y * cols + x] = 1;
            }
        }
    }

    const cellOf = (p: Point) => {
        const x = Math.floor((p.x - minX) / CELL);
        const y = Math.floor((p.y - minY) / CELL);

        return x < 0 || y < 0 || x >= cols || y >= rows ? -1 : y * cols + x;
    };
    const start = cellOf(from);
    const goal = cellOf(to);
    if (start < 0 || goal < 0) {
        return null;
    }
    blocked[start] = 0;
    blocked[goal] = 0;

    const gx = goal % cols;
    const gy = Math.floor(goal / cols);
    const cost = new Float64Array(cols * rows).fill(Infinity);
    const came = new Int32Array(cols * rows).fill(-1);
    const dir = new Int8Array(cols * rows).fill(-1);
    const heap = new Heap();
    const D = [
        [1, 0, 1],
        [-1, 0, 1],
        [0, 1, 1],
        [0, -1, 1],
        [1, 1, Math.SQRT2],
        [1, -1, Math.SQRT2],
        [-1, 1, Math.SQRT2],
        [-1, -1, Math.SQRT2],
    ];
    const h = (i: number) => {
        const dx = Math.abs((i % cols) - gx);
        const dy = Math.abs(Math.floor(i / cols) - gy);

        return Math.max(dx, dy) + (Math.SQRT2 - 1) * Math.min(dx, dy);
    };

    cost[start] = 0;
    heap.push([h(start), start]);
    while (heap.size) {
        const [, current] = heap.pop();
        if (current === goal) {
            break;
        }
        const cx = current % cols;
        const cy = Math.floor(current / cols);
        for (let d = 0; d < 8; d++) {
            const [dx, dy, step] = D[d];
            const nx = cx + dx;
            const ny = cy + dy;
            if (nx < 0 || ny < 0 || nx >= cols || ny >= rows) {
                continue;
            }
            const next = ny * cols + nx;
            // No squeezing diagonally between two blocked cells.
            if (
                blocked[next] ||
                (dx &&
                    dy &&
                    (blocked[cy * cols + nx] || blocked[ny * cols + cx]))
            ) {
                continue;
            }
            // Turning costs a little: calmer paths.
            const turn = dir[current] !== -1 && dir[current] !== d ? 0.35 : 0;
            const total = cost[current] + step + turn;
            if (total < cost[next]) {
                cost[next] = total;
                came[next] = current;
                dir[next] = d;
                heap.push([total + h(next), next]);
            }
        }
    }

    if (came[goal] === -1) {
        return null;
    }

    const cells: Point[] = [];
    for (let i = goal; i !== -1; i = came[i]) {
        cells.unshift({
            x: minX + (i % cols) * CELL + CELL / 2,
            y: minY + Math.floor(i / cols) * CELL + CELL / 2,
        });
    }
    cells[0] = from;
    cells[cells.length - 1] = to;

    // Straighten: jump to the farthest point that is still in clear sight.
    const straight: Point[] = [cells[0]];
    let i = 0;
    while (i < cells.length - 1) {
        let j = cells.length - 1;
        while (j > i + 1 && !segmentClear(cells[i], cells[j], obstacles)) {
            j--;
        }
        straight.push(cells[j]);
        i = j;
    }

    return straight;
}

const SIDES: Side[] = ['left', 'right', 'top', 'bottom'];

/**
 * Side pairs to try, best first: the facing sides, then the others by
 * length – with a penalty for sides that point away from the other note.
 */
function sidePairs(a: Rect, b: Rect): Array<[Side, Side]> {
    const preferred = sides(a, b);
    const ca = center(a);
    const cb = center(b);
    const score = ([sa, sb]: [Side, Side]) => {
        const pa = anchor(a, sa);
        const pb = anchor(b, sb);
        const away =
            (NORMAL[sa].x * (cb.x - ca.x) + NORMAL[sa].y * (cb.y - ca.y) < 0
                ? 500
                : 0) +
            (NORMAL[sb].x * (ca.x - cb.x) + NORMAL[sb].y * (ca.y - cb.y) < 0
                ? 500
                : 0);

        return Math.hypot(pb.x - pa.x, pb.y - pa.y) + away;
    };
    const pairs = SIDES.flatMap((sa) =>
        SIDES.map((sb) => [sa, sb] as [Side, Side]),
    )
        .filter(([sa, sb]) => !(sa === preferred[0] && sb === preferred[1]))
        .sort((p, q) => score(p) - score(q));

    return [preferred, ...pairs];
}

/**
 * Route one string from note a to note b. `others` are all other notes on
 * the board; the two linked notes are avoided as well (except their ends).
 */
export function routeLink(a: Rect, b: Rect, others: Rect[]): Route {
    const blockers = others.map((o) => inflate(o, MARGIN));
    // The linked notes themselves: the string may touch them only at its
    // ends, never run across them (it leaves straight out of the side).
    const ownEnds = [a, b].flatMap((r) => [
        inflate(paper(r), -2),
        inflate(tab(r), 4),
    ]);
    const avoid = [...blockers, ...ownEnds];
    const pairs = sidePairs(a, b);

    const finish = (curves: Bezier[], start: Point, end: Point): Route => {
        const points = sample(curves, 12);

        return {
            d: toPath(curves),
            start,
            end,
            mid: points[Math.floor(points.length / 2)],
        };
    };

    const directCurve = ([sideA, sideB]: [Side, Side]): Bezier => {
        const start = anchor(a, sideA);
        const end = anchor(b, sideB);
        const k = Math.min(
            220,
            Math.max(50, Math.hypot(end.x - start.x, end.y - start.y) * 0.4),
        );

        return [
            start,
            {
                x: start.x + NORMAL[sideA].x * k,
                y: start.y + NORMAL[sideA].y * k,
            },
            { x: end.x + NORMAL[sideB].x * k, y: end.y + NORMAL[sideB].y * k },
            end,
        ];
    };

    // 1. A plain S-curve, preferably between the facing sides.
    for (const pair of pairs.slice(0, 6)) {
        const curve = directCurve(pair);
        if (!hits(sample([curve], 48).slice(4, -4), avoid)) {
            return finish([curve], curve[0], curve[3]);
        }
    }

    // 2. Around the notes in the way. A top anchor sits below the tab
    //    strip, so the way out starts further up.
    const out = (side: Side) => MARGIN + CELL + (side === 'top' ? TAB : 0);
    const solid = [...blockers, inflate(a, MARGIN), inflate(b, MARGIN)];
    let tries = 0;
    for (const [sideA, sideB] of pairs) {
        const start = anchor(a, sideA);
        const end = anchor(b, sideB);
        const na = NORMAL[sideA];
        const nb = NORMAL[sideB];
        const from = {
            x: start.x + na.x * out(sideA),
            y: start.y + na.y * out(sideA),
        };
        const to = {
            x: end.x + nb.x * out(sideB),
            y: end.y + nb.y * out(sideB),
        };
        // No room right outside this side: try the next one.
        if (blockers.some((o) => inside(from, o) || inside(to, o))) {
            continue;
        }
        if (++tries > 4) {
            break;
        }
        const path = gridPath(from, to, solid, solid);
        if (!path) {
            continue;
        }
        const points = [start, ...path, end];
        for (const candidate of [
            points,
            densify(points),
            densify(densify(points)),
        ]) {
            const curves = catmullRom(candidate, na, nb);
            if (!hits(sample(curves, 16).slice(3, -3), avoid)) {
                return finish(curves, start, end);
            }
        }
    }

    // 3. Really no room: the direct curve, even if it crosses a note.
    const curve = directCurve(pairs[0]);

    return finish([curve], curve[0], curve[3]);
}

/** Extra points on long straight parts keep a Catmull-Rom curve close to the path. */
function densify(points: Point[]): Point[] {
    const out: Point[] = [points[0]];
    for (let i = 1; i < points.length; i++) {
        const a = points[i - 1];
        const b = points[i];
        const n = Math.floor(Math.hypot(b.x - a.x, b.y - a.y) / 60);
        for (let j = 1; j <= n; j++) {
            out.push({
                x: a.x + ((b.x - a.x) * j) / (n + 1),
                y: a.y + ((b.y - a.y) * j) / (n + 1),
            });
        }
        out.push(b);
    }

    return out;
}

/** Temporary string while connecting: from a note to the finger/mouse. */
export function looseString(from: Point, to: Point): string {
    const mx = (from.x + to.x) / 2;
    const sag = Math.min(120, Math.hypot(to.x - from.x, to.y - from.y) * 0.25);

    return `M${from.x},${from.y} Q${mx},${Math.max(from.y, to.y) + sag} ${to.x},${to.y}`;
}

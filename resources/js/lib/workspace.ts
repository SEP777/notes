import { router } from '@inertiajs/vue3';
import { reactive, watch } from 'vue';
import { workspace as workspaceRoute } from '@/routes';

/**
 * The overview ("Übersicht"): a 3×3 grid, every tile shows one app page
 * (note, folder, calendar, galaxy, pinboard …) and covers a rectangle of
 * cells. Tiles are the normal pages in an iframe without sidebar (see
 * AppSidebarLayout). Kept per device in localStorage.
 */
export const GRID = 3;

export type Rect = { x: number; y: number; w: number; h: number };

export type Tile = Rect & {
    key: string;
    /** Current address (follows navigation inside the tile). */
    url: string;
    title: string;
};

const STORAGE = 'notes.overview';

/** Pages that may be shown in a tile (same app, real pages). */
const PAGE =
    /^\/(?:notes(?:\/\d+)?|folders\/\d+|boards\/\d+|kalender|galaxie|galaxie-pinwand)(?:[?#].*)?$/;

export const isEmbedded =
    typeof window !== 'undefined' && window.self !== window.top;

const inGrid = (r: Rect) =>
    r.x >= 0 &&
    r.y >= 0 &&
    r.w >= 1 &&
    r.h >= 1 &&
    r.x + r.w <= GRID &&
    r.y + r.h <= GRID;

const overlaps = (a: Rect, b: Rect) =>
    a.x < b.x + b.w && b.x < a.x + a.w && a.y < b.y + b.h && b.y < a.y + a.h;

/** Whether a rectangle is inside the grid and touches no other tile. */
export function fits(tiles: Tile[], rect: Rect, ignore?: string): boolean {
    return (
        inGrid(rect) &&
        !tiles.some((t) => t.key !== ignore && overlaps(t, rect))
    );
}

function load(): Tile[] {
    try {
        const saved = JSON.parse(localStorage.getItem(STORAGE) ?? 'null') as
            | Tile[]
            | null;
        if (Array.isArray(saved)) {
            const tiles: Tile[] = [];
            for (const t of saved) {
                if (isWorkspacePage(t.url) && fits(tiles, t)) {
                    tiles.push(t);
                }
            }

            return tiles;
        }
    } catch {
        // private mode or broken data: start empty
    }

    return [];
}

export const overview = reactive<{ tiles: Tile[] }>({ tiles: load() });

watch(
    overview,
    (state) => {
        try {
            localStorage.setItem(STORAGE, JSON.stringify(state.tiles));
        } catch {
            // nothing to do: the overview just is not remembered
        }
    },
    { deep: true },
);

/** Relative app address, or null for anything else (other sites, files …). */
export function appPath(href: string): string | null {
    try {
        const url = new URL(href, window.location.origin);
        if (url.origin !== window.location.origin) {
            return null;
        }
        const path = url.pathname + url.search;

        return isWorkspacePage(path) ? path : null;
    } catch {
        return null;
    }
}

export function isWorkspacePage(path: string): boolean {
    return PAGE.test(path);
}

const APP = import.meta.env.VITE_APP_NAME || 'Laravel';

/** "Max - Notes" → "Max"; just the app name = no page title yet. */
function pageTitle(): string {
    const title = document.title;

    return title === APP
        ? ''
        : title.endsWith(` - ${APP}`)
          ? title.slice(0, -APP.length - 3)
          : title;
}

/** First free cell, row by row (null = grid full). */
export function freeCell(tiles: Tile[]): Rect | null {
    for (let y = 0; y < GRID; y++) {
        for (let x = 0; x < GRID; x++) {
            if (fits(tiles, { x, y, w: 1, h: 1 })) {
                return { x, y, w: 1, h: 1 };
            }
        }
    }

    return null;
}

let counter = 0;
const newKey = () => `t${Date.now().toString(36)}${(counter++).toString(36)}`;

/** Puts a page into a free cell (or the given one); false if no room. */
export function addTile(
    url: string,
    title = '',
    at: Rect | null = freeCell(overview.tiles),
): boolean {
    if (!at || !fits(overview.tiles, at)) {
        return false;
    }
    overview.tiles.push({ key: newKey(), url, title, ...at });

    return true;
}

export function removeTile(key: string): void {
    overview.tiles = overview.tiles.filter((t) => t.key !== key);
}

/**
 * Where everything would be after dropping a tile at a new place / size –
 * null if that is not possible. Landing exactly on one other tile that
 * fits into the old place swaps the two. Changes nothing.
 */
export function plan(
    tiles: Tile[],
    key: string,
    rect: Rect,
): Map<string, Rect> | null {
    const tile = tiles.find((t) => t.key === key);
    if (!tile || !inGrid(rect)) {
        return null;
    }
    if (fits(tiles, rect, key)) {
        return new Map([[key, rect]]);
    }
    const hit = tiles.filter((t) => t.key !== key && overlaps(t, rect));
    if (hit.length !== 1) {
        return null;
    }
    const other = hit[0];
    const old: Rect = { x: tile.x, y: tile.y, w: other.w, h: other.h };
    const rest = tiles.filter((t) => t.key !== key && t.key !== other.key);

    return inGrid(old) &&
        fits(rest, rect) &&
        fits(rest, old) &&
        !overlaps(rect, old)
        ? new Map([
              [key, rect],
              [other.key, old],
          ])
        : null;
}

/** Drop a tile (see plan); false = not possible, nothing changed. */
export function placeTile(key: string, rect: Rect): boolean {
    const moves = plan(overview.tiles, key, rect);
    for (const [k, r] of moves ?? []) {
        Object.assign(
            overview.tiles.find((t) => t.key === k)!,
            r,
        );
    }

    return moves !== null;
}

export function updateTile(
    key: string,
    data: Partial<Pick<Tile, 'url' | 'title'>>,
): void {
    const tile = overview.tiles.find((t) => t.key === key);
    if (tile) {
        Object.assign(tile, data);
    }
}

/**
 * Opens a page in the overview: inside a tile the overview takes it (message
 * to the parent window), otherwise the current page and the new one get a
 * tile each and the overview opens.
 */
export function openBeside(path: string, title = ''): void {
    if (isEmbedded) {
        window.parent.postMessage(
            { type: 'notes:open-beside', url: path, title },
            window.location.origin,
        );

        return;
    }
    const current = window.location.pathname + window.location.search;
    if (
        isWorkspacePage(current) &&
        current !== path &&
        !overview.tiles.some((t) => t.url === current)
    ) {
        addTile(current, pageTitle());
    }
    addTile(path, title);
    router.visit(workspaceRoute());
}

/**
 * Ctrl/Cmd + click or middle click on a link to an app page opens it
 * beside (like a new browser tab, but inside Notes). Returns a remover.
 */
export function interceptBesideClicks(): () => void {
    const handler = (event: MouseEvent) => {
        const beside = event.ctrlKey || event.metaKey || event.button === 1;
        if (!beside) {
            return;
        }
        const link = (event.target as HTMLElement | null)?.closest('a[href]');
        const path = link ? appPath(link.getAttribute('href') ?? '') : null;
        if (!link || !path) {
            return;
        }
        event.preventDefault();
        event.stopPropagation();
        openBeside(path, (link.textContent ?? '').trim().slice(0, 60));
    };
    document.addEventListener('click', handler, true);
    document.addEventListener('auxclick', handler, true);

    return () => {
        document.removeEventListener('click', handler, true);
        document.removeEventListener('auxclick', handler, true);
    };
}

/** Inside a column: tell the workspace where this column is now. */
export function reportNavigation(): () => void {
    if (!isEmbedded) {
        return () => {};
    }
    const send = () =>
        window.parent.postMessage(
            {
                type: 'notes:navigated',
                url: window.location.pathname + window.location.search,
                title: pageTitle(),
            },
            window.location.origin,
        );
    // The title is set a moment after each visit (Head component), and the
    // <title> element may be replaced: watch the whole head.
    const later = () => [0, 150, 600].forEach((ms) => setTimeout(send, ms));
    later();
    const stop = router.on('navigate', later);
    const observer = new MutationObserver(send);
    observer.observe(document.head, {
        childList: true,
        subtree: true,
        characterData: true,
    });

    return () => {
        stop();
        observer.disconnect();
    };
}

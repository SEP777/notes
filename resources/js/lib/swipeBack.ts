import { router } from '@inertiajs/vue3';

/**
 * Swipe from left to right (phone): go back, like the back link of the page.
 * Swipe from right to left: forward again along the way just swiped back
 * (kept per tab in sessionStorage, dropped once you go anywhere else).
 * Only clearly horizontal swipes count – quick ones or long drags; drags
 * (long press), pinches and swipes on horizontally scrolling areas are left
 * alone. The left screen edge belongs to the browser's own back gesture (iOS).
 * While swiping, the page follows the finger a little.
 */
export function isSwipeBack(
    start: { x: number; y: number; t: number },
    end: { x: number; y: number; t: number },
): boolean {
    const dx = end.x - start.x;
    const dy = Math.abs(end.y - start.y);

    return (
        start.x > 24 &&
        dy < dx * 0.5 &&
        ((dx > 80 && end.t - start.t < 600) || dx > 160)
    );
}

/** Mirror of isSwipeBack; the right edge is left to the browser too. */
export function isSwipeForward(
    start: { x: number; y: number; t: number },
    end: { x: number; y: number; t: number },
): boolean {
    const width = window.innerWidth;

    return (
        start.x < width - 24 &&
        isSwipeBack(
            { ...start, x: width - start.x },
            { ...end, x: width - end.x },
        )
    );
}

const TRAIL = 'notes.swipe.forward';

const here = () => location.pathname + location.search;

/** Pages to swipe forward to – only valid on the page the last swipe landed on. */
function readTrail(): string[] {
    try {
        const trail = JSON.parse(sessionStorage.getItem(TRAIL) ?? '') as {
            at?: unknown;
            urls?: unknown;
        };

        return trail.at === here() && Array.isArray(trail.urls)
            ? trail.urls.filter(
                  (url): url is string =>
                      typeof url === 'string' &&
                      url.startsWith('/') &&
                      !url.startsWith('//'),
              )
            : [];
    } catch {
        return [];
    }
}

function saveTrail(urls: string[]): void {
    try {
        sessionStorage.setItem(
            TRAIL,
            JSON.stringify({ at: here(), urls: urls.slice(-30) }),
        );
    } catch {
        // Private mode without storage: no forward swipe, nothing else breaks.
    }
}

/**
 * Listen on the window; returns the function that stops listening.
 * `back` returns false when it stays on the page (e.g. opens the menu).
 */
export function onSwipeBack(back: () => void | false): () => void {
    const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let start: { x: number; y: number; t: number } | null = null;
    /** Decided after the first few pixels: sideways (follow) or not. */
    let sideways: boolean | null = null;
    /** Direction once sideways: 1 = back, -1 = forward. */
    let way = 1;
    let page: HTMLElement | null = null;

    const place = (dx: number, ms: number) => {
        if (!page || still) {
            return;
        }
        page.style.transition = ms
            ? `transform ${ms}ms ease-out, opacity ${ms}ms ease-out`
            : 'none';
        page.style.transform = dx ? `translateX(${dx}px)` : '';
        page.style.opacity = dx
            ? String(1 - Math.min(0.5, Math.abs(dx) / window.innerWidth))
            : '';
    };
    const reset = (target: HTMLElement | null) => {
        if (target) {
            target.style.transition = '';
            target.style.transform = '';
            target.style.opacity = '';
        }
    };

    const down = (event: TouchEvent) => {
        const target = event.target as Element | null;
        sideways = null;
        page = document.querySelector('main');
        start =
            event.touches.length === 1 &&
            !target?.closest(
                '[data-no-swipe], input, textarea, [draggable="true"]',
            ) &&
            !scrollsSideways(target)
                ? {
                      x: event.touches[0].clientX,
                      y: event.touches[0].clientY,
                      t: performance.now(),
                  }
                : null;
    };
    const move = (event: TouchEvent) => {
        const touch = event.touches[0];
        if (!start || !touch) {
            return;
        }
        const dx = touch.clientX - start.x;
        const dy = Math.abs(touch.clientY - start.y);
        if (sideways === null && (Math.abs(dx) > 10 || dy > 10)) {
            way = dx > 0 ? 1 : -1;
            sideways =
                Math.abs(dx) > dy * 1.5 &&
                (way > 0
                    ? start.x > 24
                    : start.x < window.innerWidth - 24 &&
                      readTrail().length > 0);
        }
        if (sideways) {
            // Behind the finger, a little slower: it feels held.
            place(way * Math.max(0, way * dx) * 0.6, 0);
        } else if (sideways === false) {
            start = null;
        }
    };
    const up = (event: TouchEvent) => {
        const touch = event.changedTouches[0];
        const end = touch && {
            x: touch.clientX,
            y: touch.clientY,
            t: performance.now(),
        };
        const going =
            start &&
            sideways &&
            end &&
            (way > 0 ? isSwipeBack(start, end) : isSwipeForward(start, end));
        // Forward: the rest of the way after this step; back: this page on top.
        const trail = way > 0 ? [...readTrail(), here()] : readTrail();
        const next = way > 0 ? undefined : trail.pop();
        if (going && way > 0 && back() === false) {
            place(0, 200);
        } else if (going && (way > 0 || next)) {
            if (next) {
                router.visit(next);
            }
            const leaving = page;
            place(way * window.innerWidth * 0.4, 150);
            // The layout stays: put the page back once the next one is there.
            const stop = router.on('navigate', () => {
                stop();
                reset(leaving);
                saveTrail(trail);
            });
            window.setTimeout(() => {
                stop();
                reset(leaving);
            }, 3000);
        } else if (sideways) {
            place(0, 200);
        }
        start = null;
        sideways = null;
    };
    const cancel = () => {
        if (sideways) {
            place(0, 200);
        }
        start = null;
        sideways = null;
    };
    window.addEventListener('touchstart', down, { passive: true });
    window.addEventListener('touchmove', move, { passive: true });
    window.addEventListener('touchend', up, { passive: true });
    window.addEventListener('touchcancel', cancel, { passive: true });

    return () => {
        window.removeEventListener('touchstart', down);
        window.removeEventListener('touchmove', move);
        window.removeEventListener('touchend', up);
        window.removeEventListener('touchcancel', cancel);
    };
}

function scrollsSideways(element: Element | null): boolean {
    for (let el = element; el && el !== document.body; el = el.parentElement) {
        if (el.scrollWidth > el.clientWidth + 1) {
            const overflow = getComputedStyle(el).overflowX;
            if (overflow === 'auto' || overflow === 'scroll') {
                return true;
            }
        }
    }

    return false;
}

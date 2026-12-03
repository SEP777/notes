/**
 * Swipe from left to right (phone): go back, like the back link of the page.
 * Only quick, clearly horizontal swipes count; drags (long press), pinches
 * and swipes on horizontally scrolling areas are left alone. The left screen
 * edge belongs to the browser's own back gesture (iOS).
 */
export function isSwipeBack(
    start: { x: number; y: number; t: number },
    end: { x: number; y: number; t: number },
): boolean {
    const dx = end.x - start.x;
    const dy = Math.abs(end.y - start.y);

    return start.x > 24 && dx > 80 && dy < dx * 0.5 && end.t - start.t < 600;
}

/** Listen on the window; returns the function that stops listening. */
export function onSwipeBack(back: () => void): () => void {
    let start: { x: number; y: number; t: number } | null = null;

    const down = (event: TouchEvent) => {
        const target = event.target as Element | null;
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
    const up = (event: TouchEvent) => {
        const touch = event.changedTouches[0];
        if (
            start &&
            touch &&
            isSwipeBack(start, {
                x: touch.clientX,
                y: touch.clientY,
                t: performance.now(),
            })
        ) {
            back();
        }
        start = null;
    };
    const cancel = () => (start = null);
    window.addEventListener('touchstart', down, { passive: true });
    window.addEventListener('touchend', up, { passive: true });
    window.addEventListener('touchcancel', cancel, { passive: true });

    return () => {
        window.removeEventListener('touchstart', down);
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

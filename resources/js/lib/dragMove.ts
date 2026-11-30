import { router } from '@inertiajs/vue3';
import type { Directive } from 'vue';
import { toast } from 'vue-sonner';
import { move as moveFolder } from '@/routes/folders';
import { update as updateNote } from '@/routes/notes';

/**
 * Drag & drop for moving notes and folders into folders.
 *
 * Mouse: press and move a few pixels. Touch: press and hold, then drag –
 * a normal swipe still scrolls and a tap still opens the item.
 *
 * Sources use `v-drag-move="{ type, id, label, invalid }"`, targets are
 * plain elements with `data-drop-folder="<id>"` or `"root"` (top level)
 * and `data-drop-label`.
 */
export type DragSource = {
    type: 'note' | 'folder';
    id: number;
    label: string;
    /** Targets this item must not be dropped on ('root' = top level). */
    invalid: Array<number | 'root'>;
};

type Target = { el: HTMLElement; folderId: number | null; label: string };

const LONG_PRESS_MS = 380;
const MOUSE_THRESHOLD = 6;
const TOUCH_SLOP = 10;
const EDGE = 48;

let active: {
    source: DragSource;
    ghost: HTMLElement;
    target: Target | null;
    x: number;
    y: number;
} | null = null;
let suppressClickUntil = 0;
let scrollFrame = 0;

function preventTouchScroll(event: TouchEvent) {
    if (active) {
        event.preventDefault();
    }
}

function findTarget(x: number, y: number, source: DragSource): Target | null {
    const hit = document
        .elementFromPoint(x, y)
        ?.closest<HTMLElement>('[data-drop-folder]');
    if (!hit) {
        return null;
    }

    const raw = hit.dataset.dropFolder ?? '';
    const key: number | 'root' = raw === 'root' ? 'root' : Number(raw);
    if (source.invalid.includes(key)) {
        return null;
    }

    return {
        el: hit,
        folderId: key === 'root' ? null : key,
        label: hit.dataset.dropLabel ?? 'Notizen',
    };
}

function setTarget(target: Target | null) {
    if (!active || active.target?.el === target?.el) {
        return;
    }
    active.target?.el.classList.remove('drop-target-active');
    target?.el.classList.add('drop-target-active');
    active.target = target;
    active.ghost.dataset.over = target ? 'true' : 'false';
}

function autoScroll() {
    if (!active) {
        return;
    }
    const { y } = active;
    const speed =
        y < EDGE
            ? -Math.ceil((EDGE - y) / 4)
            : y > window.innerHeight - EDGE
              ? Math.ceil((y - (window.innerHeight - EDGE)) / 4)
              : 0;
    if (speed !== 0) {
        window.scrollBy(0, speed);
        setTarget(findTarget(active.x, active.y, active.source));
    }
    scrollFrame = requestAnimationFrame(autoScroll);
}

function begin(source: DragSource, x: number, y: number) {
    const ghost = document.createElement('div');
    ghost.className = 'drag-ghost';
    ghost.textContent = source.label || 'Neue Notiz';
    document.body.appendChild(ghost);
    document.body.classList.add('is-dragging');
    active = { source, ghost, target: null, x, y };
    position(x, y);
    document.addEventListener('touchmove', preventTouchScroll, {
        passive: false,
    });
    navigator.vibrate?.(12);
    scrollFrame = requestAnimationFrame(autoScroll);
}

function position(x: number, y: number) {
    if (!active) {
        return;
    }
    active.x = x;
    active.y = y;
    active.ghost.style.transform = `translate(${x + 14}px, ${y + 14}px)`;
    setTarget(findTarget(x, y, active.source));
}

function finish(drop: boolean) {
    if (!active) {
        return;
    }
    const { source, ghost, target } = active;
    setTarget(null);
    ghost.remove();
    document.body.classList.remove('is-dragging');
    document.removeEventListener('touchmove', preventTouchScroll);
    cancelAnimationFrame(scrollFrame);
    active = null;
    suppressClickUntil = Date.now() + 400;

    if (drop && target) {
        perform(source, target);
    }
}

function perform(source: DragSource, target: Target) {
    const options = {
        preserveScroll: true,
        onSuccess: () =>
            toast.success(
                `„${source.label || 'Neue Notiz'}“ nach „${target.label}“ verschoben.`,
            ),
        onError: (errors: Record<string, string>) =>
            toast.error(
                Object.values(errors)[0] ?? 'Verschieben hat nicht geklappt.',
            ),
    };

    if (source.type === 'note') {
        router.patch(
            updateNote(source.id),
            { folder_id: target.folderId },
            options,
        );
    } else {
        router.post(
            moveFolder(source.id),
            { parent_id: target.folderId },
            options,
        );
    }
}

type DragElement = HTMLElement & {
    _dragSource?: DragSource;
    _dragCleanup?: () => void;
};

function attach(el: DragElement) {
    let pressTimer: ReturnType<typeof setTimeout> | undefined;
    let startX = 0;
    let startY = 0;
    let pointerType = '';
    let pending = false;

    const onMove = (event: PointerEvent) => {
        if (active) {
            event.preventDefault();
            position(event.clientX, event.clientY);

            return;
        }
        if (!pending) {
            return;
        }
        const distance = Math.hypot(
            event.clientX - startX,
            event.clientY - startY,
        );
        if (pointerType === 'mouse') {
            if (distance > MOUSE_THRESHOLD && el._dragSource) {
                pending = false;
                begin(el._dragSource, event.clientX, event.clientY);
            }
        } else if (distance > TOUCH_SLOP) {
            // Finger moved before the long press: that's a scroll.
            cancelPress();
        }
    };

    const onUp = (event: PointerEvent) => {
        cancelPress();
        if (active) {
            position(event.clientX, event.clientY);
            finish(true);
        }
    };

    const onCancel = () => {
        cancelPress();
        finish(false);
    };

    const onKey = (event: KeyboardEvent) => {
        if (event.key === 'Escape') {
            onCancel();
        }
    };

    function cancelPress() {
        pending = false;
        clearTimeout(pressTimer);
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', onUp);
        window.removeEventListener('pointercancel', onCancel);
        window.removeEventListener('keydown', onKey);
    }

    const onDown = (event: PointerEvent) => {
        if (event.button !== 0 || active || !el._dragSource) {
            return;
        }
        pointerType = event.pointerType;
        startX = event.clientX;
        startY = event.clientY;
        pending = true;
        window.addEventListener('pointermove', onMove, { passive: false });
        window.addEventListener('pointerup', onUp);
        window.addEventListener('pointercancel', onCancel);
        window.addEventListener('keydown', onKey);

        if (pointerType !== 'mouse') {
            pressTimer = setTimeout(() => {
                if (pending && el._dragSource) {
                    pending = false;
                    begin(el._dragSource, startX, startY);
                }
            }, LONG_PRESS_MS);
        }
    };

    // A finished drag must not also open the link underneath.
    const onClick = (event: MouseEvent) => {
        if (Date.now() < suppressClickUntil) {
            event.preventDefault();
            event.stopPropagation();
        }
    };
    const noNative = (event: Event) => event.preventDefault();

    el.addEventListener('pointerdown', onDown);
    el.addEventListener('click', onClick, true);
    el.addEventListener('dragstart', noNative);
    el.addEventListener('contextmenu', noNative);
    el.classList.add('drag-source');

    el._dragCleanup = () => {
        cancelPress();
        el.removeEventListener('pointerdown', onDown);
        el.removeEventListener('click', onClick, true);
        el.removeEventListener('dragstart', noNative);
        el.removeEventListener('contextmenu', noNative);
    };
}

export const vDragMove: Directive<DragElement, DragSource | null> = {
    mounted(el, binding) {
        el._dragSource = binding.value ?? undefined;
        attach(el);
    },
    updated(el, binding) {
        el._dragSource = binding.value ?? undefined;
    },
    beforeUnmount(el) {
        el._dragCleanup?.();
    },
};

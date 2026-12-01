<script setup lang="ts">
import { Head, Link, router, setLayoutProps } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Ellipsis,
    MoveDiagonal2,
    Pencil,
    Scan,
    Trash2,
    Unlink,
    ZoomIn,
    ZoomOut,
} from '@lucide/vue';
import {
    computed,
    onBeforeUnmount,
    onMounted,
    reactive,
    ref,
    shallowRef,
    toRaw,
    watch,
} from 'vue';
import { toast } from 'vue-sonner';
import BoardController from '@/actions/App/Http/Controllers/Boards/BoardController';
import BoardDialog from '@/components/boards/BoardDialog.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { looseString, routeLink, TAB } from '@/lib/boardRouting';
import type { Point, Rect, Route } from '@/lib/boardRouting';
import { DEFAULT_FOLDER_COLOR } from '@/lib/folderColors';
import { sendJson } from '@/lib/http';
import { show as showFolder } from '@/routes/folders';
import { index as notesIndex, show as showNote } from '@/routes/notes';
import type { FolderRef } from '@/types';

type Card = {
    id: number;
    title: string;
    folder: string | null;
    folder_color: string | null;
    /** Sanitised note HTML (App\Support\NoteHtml). */
    html: string;
    x: number;
    y: number;
    width: number;
    height: number;
};
type BoardLink = { id: number; from: number; to: number };

const props = defineProps<{
    board: {
        id: number;
        name: string;
        folder_id: number | null;
        is_galaxy: boolean;
    };
    trail: FolderRef[];
    notes: Card[];
    links: BoardLink[];
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Notizen', href: notesIndex() },
        ...props.trail.map((f) => ({ title: f.name, href: showFolder(f.id) })),
        {
            title: props.board.name,
            href: BoardController.show.url(props.board.id),
        },
    ],
});

const folder = computed(() => props.trail[props.trail.length - 1] ?? null);
const backHref = computed(() =>
    folder.value ? showFolder(folder.value.id) : notesIndex(),
);

const cards = ref<Card[]>(props.notes.map((n) => ({ ...n })));
const links = ref<BoardLink[]>([...props.links]);
watch(
    () => props.notes,
    (notes) => (cards.value = notes.map((n) => ({ ...n }))),
);
watch(
    () => props.links,
    (l) => (links.value = [...l]),
);
const byId = computed(() => new Map(cards.value.map((c) => [c.id, c])));

const MIN_W = 160;
const MIN_H = 100;
/** Touch: holding a note this long picks it up. */
const HOLD_MS = 380;

// --- View: pan and zoom ------------------------------------------------------
const viewport = ref<HTMLElement | null>(null);
const view = reactive({ x: 40, y: 40, scale: 1 });
const VIEW_KEY = `notes.board.${props.board.id}.view`;

function clampScale(s: number) {
    return Math.min(2.5, Math.max(0.15, s));
}

function zoomAt(factor: number, sx: number, sy: number) {
    const next = clampScale(view.scale * factor);
    view.x = sx - (sx - view.x) * (next / view.scale);
    view.y = sy - (sy - view.y) * (next / view.scale);
    view.scale = next;
}

function zoomButton(factor: number) {
    const rect = viewport.value?.getBoundingClientRect();
    if (rect) {
        zoomAt(factor, rect.width / 2, rect.height / 2);
    }
}

function fit() {
    const rect = viewport.value?.getBoundingClientRect();
    if (!rect || cards.value.length === 0) {
        return;
    }
    const minX = Math.min(...cards.value.map((c) => c.x));
    const minY = Math.min(...cards.value.map((c) => c.y));
    const maxX = Math.max(...cards.value.map((c) => c.x + c.width));
    const maxY = Math.max(...cards.value.map((c) => c.y + c.height));
    const pad = 48;
    const scale = clampScale(
        Math.min(
            (rect.width - 2 * pad) / (maxX - minX),
            (rect.height - 2 * pad) / (maxY - minY),
            1,
        ),
    );
    view.scale = scale;
    view.x = (rect.width - (maxX - minX) * scale) / 2 - minX * scale;
    view.y = (rect.height - (maxY - minY) * scale) / 2 - minY * scale;
}

watch(view, () => {
    try {
        localStorage.setItem(VIEW_KEY, JSON.stringify(view));
    } catch {
        // not remembered – fine
    }
});

function toWorld(clientX: number, clientY: number): Point {
    const rect = viewport.value!.getBoundingClientRect();

    return {
        x: (clientX - rect.left - view.x) / view.scale,
        y: (clientY - rect.top - view.y) / view.scale,
    };
}

function onWheel(event: WheelEvent) {
    const rect = viewport.value!.getBoundingClientRect();
    if (event.ctrlKey || event.metaKey) {
        // Pinch on a trackpad or Ctrl + mouse wheel.
        zoomAt(
            Math.exp(-event.deltaY * 0.0025),
            event.clientX - rect.left,
            event.clientY - rect.top,
        );
    } else {
        view.x -= event.deltaX;
        view.y -= event.deltaY;
    }
}

// --- Strings -----------------------------------------------------------------
const routes = shallowRef<Map<number, Route>>(new Map());
let routeFrame = 0;

const rectOf = (c: Card): Rect => ({
    x: c.x,
    y: c.y,
    width: c.width,
    height: c.height,
});

function computeRoutes() {
    routeFrame = 0;
    const next = new Map<number, Route>();
    for (const link of links.value) {
        const a = byId.value.get(link.from);
        const b = byId.value.get(link.to);
        if (!a || !b) {
            continue;
        }
        const others = cards.value
            .filter((c) => c !== a && c !== b)
            .map(rectOf);
        next.set(link.id, routeLink(rectOf(a), rectOf(b), others));
    }
    routes.value = next;
}

function scheduleRoutes() {
    if (!routeFrame) {
        routeFrame = requestAnimationFrame(computeRoutes);
    }
}
watch([cards, links], scheduleRoutes, { deep: true, immediate: true });

const selectedLink = ref<number | null>(null);

async function unlink(id: number) {
    selectedLink.value = null;
    const before = links.value;
    links.value = links.value.filter((l) => l.id !== id);
    try {
        await sendJson(
            BoardController.destroyLink.url([props.board.id, id]),
            'DELETE',
        );
    } catch {
        links.value = before;
        toast.error('Verbindung konnte nicht gelöst werden.');
    }
}

// --- Pointer handling ---------------------------------------------------------
type Gesture =
    | { kind: 'pan'; start: Point; view: Point; moved: boolean }
    | { kind: 'move'; card: Card; start: Point; origin: Point }
    | {
          kind: 'resize';
          card: Card;
          start: Point;
          origin: { width: number; height: number };
      }
    | { kind: 'connect'; card: Card; from: Point; to: Point }
    | {
          kind: 'tap';
          card: Card | null;
          link: number | null;
          start: Point;
          view: Point;
          downAt: number;
          timer?: ReturnType<typeof setTimeout>;
      }
    | {
          kind: 'pinch';
          distance: number;
          scale: number;
          mid: Point;
          view: Point;
      };

const pointers = new Map<number, Point>();
const gesture = ref<Gesture | null>(null);

function pinchStart() {
    const [a, b] = [...pointers.values()];
    const rect = viewport.value!.getBoundingClientRect();
    finishGesture(false);
    gesture.value = {
        kind: 'pinch',
        distance: Math.hypot(b.x - a.x, b.y - a.y),
        scale: view.scale,
        mid: { x: (a.x + b.x) / 2 - rect.left, y: (a.y + b.y) / 2 - rect.top },
        view: { x: view.x, y: view.y },
    };
}

function onPointerDown(event: PointerEvent) {
    if (event.pointerType === 'mouse' && event.button !== 0) {
        return;
    }
    // The "cut string" button acts right away (pointer capture below would
    // swallow its click).
    if ((event.target as HTMLElement).closest('[data-action="unlink"]')) {
        if (selectedLink.value) {
            void unlink(selectedLink.value);
        }

        return;
    }
    viewport.value?.setPointerCapture(event.pointerId);
    pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
    if (pointers.size === 2) {
        pinchStart();

        return;
    }
    if (pointers.size > 2) {
        return;
    }

    const target = event.target as HTMLElement;
    const action = target.closest<HTMLElement>('[data-action]')?.dataset.action;
    const cardId = Number(
        target.closest<HTMLElement>('[data-card-id]')?.dataset.cardId,
    );
    const card = byId.value.get(cardId) ?? null;
    const linkId =
        Number(target.closest<HTMLElement>('[data-link-id]')?.dataset.linkId) ||
        null;
    const start = { x: event.clientX, y: event.clientY };

    if (action === 'move' && card) {
        bringToFront(card);
        gesture.value = {
            kind: 'move',
            card,
            start,
            origin: { x: card.x, y: card.y },
        };
    } else if (action === 'resize' && card) {
        bringToFront(card);
        gesture.value = {
            kind: 'resize',
            card,
            start,
            origin: { width: card.width, height: card.height },
        };
    } else if (action === 'connect' && card) {
        const from = {
            x: card.x + card.width,
            y: card.y + TAB + (card.height - TAB) / 2,
        };
        gesture.value = { kind: 'connect', card, from, to: from };
    } else {
        const tap: Gesture = {
            kind: 'tap',
            card: action === 'open' ? card : null,
            link: linkId,
            start,
            view: { x: view.x, y: view.y },
            downAt: performance.now(),
        };
        // Phones: hold a note to pick it up – its tab can get tiny when
        // zoomed out. A quick swipe still moves the board, a tap opens.
        if (tap.card && event.pointerType !== 'mouse') {
            const picked = tap.card;
            tap.timer = setTimeout(() => {
                // Same touch, not moved yet (gesture.value is Vue's proxy).
                if (gesture.value && toRaw(gesture.value) === tap) {
                    navigator.vibrate?.(12);
                    bringToFront(picked);
                    gesture.value = {
                        kind: 'move',
                        card: picked,
                        start: pointers.get(event.pointerId) ?? start,
                        origin: { x: picked.x, y: picked.y },
                    };
                }
            }, HOLD_MS);
        }
        gesture.value = tap;
    }
}

function onPointerMove(event: PointerEvent) {
    if (!pointers.has(event.pointerId)) {
        return;
    }
    pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
    const g = gesture.value;
    if (!g) {
        return;
    }

    if (g.kind === 'pinch') {
        const [a, b] = [...pointers.values()];
        const rect = viewport.value!.getBoundingClientRect();
        const mid = {
            x: (a.x + b.x) / 2 - rect.left,
            y: (a.y + b.y) / 2 - rect.top,
        };
        const scale = clampScale(
            (g.scale * Math.hypot(b.x - a.x, b.y - a.y)) / g.distance,
        );
        // Keep the world point under the fingers' middle in place.
        const wx = (g.mid.x - g.view.x) / g.scale;
        const wy = (g.mid.y - g.view.y) / g.scale;
        view.scale = scale;
        view.x = mid.x - wx * scale;
        view.y = mid.y - wy * scale;

        return;
    }

    const dx = event.clientX - ('start' in g ? g.start.x : 0);
    const dy = event.clientY - ('start' in g ? g.start.y : 0);

    switch (g.kind) {
        case 'tap':
            // Held long enough before moving (even if the timer is late on a
            // busy phone): pick the note up instead of moving the board.
            if (
                g.card &&
                event.pointerType !== 'mouse' &&
                performance.now() - g.downAt >= HOLD_MS
            ) {
                clearTimeout(g.timer);
                bringToFront(g.card);
                gesture.value = {
                    kind: 'move',
                    card: g.card,
                    start: g.start,
                    origin: { x: g.card.x, y: g.card.y },
                };
                g.card.x = Math.round(g.card.x + dx / view.scale);
                g.card.y = Math.round(g.card.y + dy / view.scale);
                break;
            }
            // Moved far enough: it's a pan, not a tap.
            if (Math.hypot(dx, dy) > 8) {
                clearTimeout(g.timer);
                gesture.value = {
                    kind: 'pan',
                    start: g.start,
                    view: g.view,
                    moved: true,
                };
                view.x = g.view.x + dx;
                view.y = g.view.y + dy;
            }
            break;
        case 'pan':
            view.x = g.view.x + dx;
            view.y = g.view.y + dy;
            break;
        case 'move':
            g.card.x = Math.round(g.origin.x + dx / view.scale);
            g.card.y = Math.round(g.origin.y + dy / view.scale);
            break;
        case 'resize':
            g.card.width = Math.round(
                Math.min(
                    1200,
                    Math.max(MIN_W, g.origin.width + dx / view.scale),
                ),
            );
            g.card.height = Math.round(
                Math.min(
                    1200,
                    Math.max(MIN_H, g.origin.height + dy / view.scale),
                ),
            );
            break;
        case 'connect':
            g.to = toWorld(event.clientX, event.clientY);
            break;
    }
}

function onPointerUp(event: PointerEvent) {
    if (!pointers.has(event.pointerId)) {
        return;
    }
    pointers.delete(event.pointerId);
    if (gesture.value?.kind === 'pinch') {
        if (pointers.size === 0) {
            gesture.value = null;
        }

        return;
    }
    finishGesture(true, event);
}

function finishGesture(commit: boolean, event?: PointerEvent) {
    const g = gesture.value;
    gesture.value = null;
    if (!g) {
        return;
    }
    if (g.kind === 'tap') {
        clearTimeout(g.timer);
    }

    if (g.kind === 'move' || g.kind === 'resize') {
        void save(g.card);
    } else if (commit && g.kind === 'connect' && event) {
        const hit = document
            .elementFromPoint(event.clientX, event.clientY)
            ?.closest<HTMLElement>('[data-card-id]');
        const target = Number(hit?.dataset.cardId);
        if (target && target !== g.card.id) {
            void connect(g.card.id, target);
        }
    } else if (commit && g.kind === 'tap') {
        if (g.link) {
            selectedLink.value = selectedLink.value === g.link ? null : g.link;
        } else if (g.card) {
            openNote(g.card.id);
        } else {
            selectedLink.value = null;
        }
    }
}

function bringToFront(card: Card) {
    const rest = cards.value.filter((c) => c !== card);
    cards.value = [...rest, card];
}

async function save(card: Card) {
    try {
        await sendJson(
            BoardController.placeNote.url([props.board.id, card.id]),
            'PUT',
            { x: card.x, y: card.y, width: card.width, height: card.height },
        );
    } catch {
        toast.error('Position konnte nicht gespeichert werden.');
    }
}

async function connect(from: number, to: number) {
    const exists = links.value.some(
        (l) => l.from === Math.min(from, to) && l.to === Math.max(from, to),
    );
    if (exists) {
        toast.info('Die beiden Notizen sind schon verbunden.');

        return;
    }
    try {
        const link = await sendJson<BoardLink>(
            BoardController.storeLink.url(props.board.id),
            'POST',
            { from, to },
        );
        links.value = [...links.value, link];
    } catch {
        toast.error('Verbinden hat nicht geklappt.');
    }
}

function openNote(id: number) {
    router.visit(showNote(id, { query: { board: props.board.id } }));
}

// --- Setup --------------------------------------------------------------------
onMounted(() => {
    let restored = false;
    try {
        const saved = JSON.parse(localStorage.getItem(VIEW_KEY) ?? 'null');
        if (saved && typeof saved.scale === 'number') {
            Object.assign(view, {
                x: saved.x,
                y: saved.y,
                scale: clampScale(saved.scale),
            });
            restored = true;
        }
    } catch {
        // ignore
    }
    if (!restored) {
        fit();
    }
});
onBeforeUnmount(() => cancelAnimationFrame(routeFrame));

const renaming = ref(false);
const confirmDelete = ref(false);
const deleting = ref(false);

function deleteBoard() {
    router.delete(BoardController.destroy.url(props.board.id), {
        onStart: () => (deleting.value = true),
        onFinish: () => {
            deleting.value = false;
            confirmDelete.value = false;
        },
    });
}

const tabLabel = (c: Card) =>
    `${c.title || 'Neue Notiz'} – ${c.folder ?? 'Notizen'}`;
const pins = computed(() =>
    [...routes.value.entries()].flatMap(([id, r]) => [
        { key: `${id}-a`, ...r.start },
        { key: `${id}-b`, ...r.end },
    ]),
);
const selectedRoute = computed(() =>
    selectedLink.value ? routes.value.get(selectedLink.value) : undefined,
);
/** Knots and resize corners keep about their screen size when zoomed out. */
const handleScale = computed(() => Math.min(3, Math.max(1, 1 / view.scale)));

const draggingCard = computed(() => {
    const g = gesture.value;

    return g && (g.kind === 'move' || g.kind === 'resize') ? g.card.id : null;
});
</script>

<template>
    <Head :title="board.name" />

    <div class="flex h-[calc(100dvh-3.5rem)] flex-col md:h-[calc(100dvh-5rem)]">
        <!-- Head row -->
        <div
            class="flex items-center gap-1 border-b bg-background px-2 py-1.5 md:px-4"
        >
            <Link
                :href="backHref"
                class="flex h-11 min-w-0 items-center gap-1 rounded-md pr-2 pl-1 text-amber-700 hover:bg-accent md:h-9 dark:text-amber-400"
            >
                <ArrowLeft class="size-5 shrink-0" />
                <span class="truncate">{{ folder?.name ?? 'Notizen' }}</span>
            </Link>
            <h1
                class="ml-1 min-w-0 flex-1 truncate font-display text-lg font-semibold tracking-tight"
            >
                {{ board.name }}
                <span
                    v-if="board.is_galaxy"
                    class="ml-1 align-middle text-xs font-normal text-violet-600 dark:text-violet-400"
                    >· Fäden erscheinen in der Galaxie</span
                >
            </h1>
            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <Button
                        variant="ghost"
                        size="icon"
                        class="size-11 shrink-0 md:size-9"
                        aria-label="Pinwand-Aktionen"
                    >
                        <Ellipsis class="size-5" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="min-w-52">
                    <DropdownMenuItem class="py-2.5" @select="renaming = true">
                        <Pencil /> Umbenennen
                    </DropdownMenuItem>
                    <DropdownMenuItem class="py-2.5" @select="fit">
                        <Scan /> Alles anzeigen
                    </DropdownMenuItem>
                    <template v-if="!board.is_galaxy">
                        <DropdownMenuSeparator />
                        <DropdownMenuItem
                            class="py-2.5 text-destructive focus:text-destructive"
                            @select="confirmDelete = true"
                        >
                            <Trash2 class="text-destructive" /> Pinwand löschen
                        </DropdownMenuItem>
                    </template>
                </DropdownMenuContent>
            </DropdownMenu>
        </div>

        <!-- The cork board -->
        <div
            ref="viewport"
            class="board-cork relative flex-1 touch-none overflow-hidden select-none"
            :class="board.is_galaxy ? 'board-galaxy' : ''"
            :style="{
                backgroundPosition: `${view.x}px ${view.y}px`,
                backgroundSize: `${28 * view.scale}px ${28 * view.scale}px`,
            }"
            @pointerdown="onPointerDown"
            @pointermove="onPointerMove"
            @pointerup="onPointerUp"
            @pointercancel="onPointerUp"
            @wheel.prevent="onWheel"
        >
            <div
                class="absolute top-0 left-0 origin-top-left"
                :style="{
                    transform: `translate(${view.x}px, ${view.y}px) scale(${view.scale})`,
                }"
            >
                <!-- Strings below the notes -->
                <svg
                    class="absolute top-0 left-0 overflow-visible"
                    width="1"
                    height="1"
                    aria-hidden="true"
                >
                    <g v-for="link in links" :key="link.id">
                        <template v-if="routes.get(link.id)">
                            <path
                                :d="routes.get(link.id)!.d"
                                class="board-string"
                                :class="[
                                    selectedLink === link.id
                                        ? 'is-selected'
                                        : '',
                                    board.is_galaxy ? 'is-galaxy' : '',
                                ]"
                            />
                            <!-- wide invisible line: easy to tap -->
                            <path
                                :d="routes.get(link.id)!.d"
                                :data-link-id="link.id"
                                class="cursor-pointer"
                                fill="none"
                                stroke="transparent"
                                stroke-width="22"
                                style="pointer-events: stroke"
                            />
                        </template>
                    </g>
                    <path
                        v-if="gesture?.kind === 'connect'"
                        :d="looseString(gesture.from, gesture.to)"
                        class="board-string is-loose"
                        :class="board.is_galaxy ? 'is-galaxy' : ''"
                    />
                </svg>

                <article
                    v-for="card in cards"
                    :key="card.id"
                    :data-card-id="card.id"
                    class="absolute flex flex-col"
                    :class="draggingCard === card.id ? 'z-10' : ''"
                    :style="{
                        left: `${card.x}px`,
                        top: `${card.y}px`,
                        width: `${card.width}px`,
                        height: `${card.height}px`,
                    }"
                >
                    <!-- Tab like in a browser: "Title – Folder", drag handle -->
                    <div
                        data-action="move"
                        class="board-tab flex h-8 max-w-[75%] cursor-grab items-center gap-2 self-start rounded-t-lg px-3 text-xs font-medium active:cursor-grabbing"
                        :title="tabLabel(card)"
                    >
                        <span
                            class="size-2.5 shrink-0 rounded-full"
                            :style="{
                                backgroundColor:
                                    card.folder_color ?? DEFAULT_FOLDER_COLOR,
                            }"
                        />
                        <span class="truncate">{{ tabLabel(card) }}</span>
                    </div>
                    <div
                        data-action="open"
                        role="button"
                        tabindex="0"
                        :aria-label="`Notiz „${card.title || 'Neue Notiz'}“ öffnen`"
                        class="board-paper relative min-h-0 flex-1 cursor-pointer overflow-hidden rounded-tr-lg rounded-b-lg focus-visible:ring-4 focus-visible:ring-amber-500/50 focus-visible:outline-none"
                        :class="draggingCard === card.id ? 'shadow-2xl' : ''"
                        @keydown.enter="openNote(card.id)"
                    >
                        <!-- Sanitised by the server (App\Support\NoteHtml) -->
                        <div
                            v-if="card.html"
                            class="note-content px-3 py-2 text-sm leading-snug"
                            v-html="card.html"
                        />
                        <p
                            v-else
                            class="px-3 py-2 text-sm text-muted-foreground italic"
                        >
                            Leer
                        </p>
                        <div
                            class="board-fade pointer-events-none absolute inset-x-0 bottom-0 h-8"
                        />
                    </div>

                    <!-- Knot to connect: drag to another note -->
                    <button
                        type="button"
                        data-action="connect"
                        class="board-knot absolute top-[calc(50%+1rem)] -right-3.5 flex size-7 items-center justify-center rounded-full"
                        :style="{
                            transform: `translateY(-50%) scale(${handleScale})`,
                        }"
                        :aria-label="`„${card.title || 'Neue Notiz'}“ mit einer anderen Notiz verbinden`"
                        title="Ziehen, um zu verbinden"
                    >
                        <span class="size-3 rounded-full bg-white/90" />
                    </button>

                    <!-- Corner to resize -->
                    <div
                        data-action="resize"
                        class="absolute -right-2 -bottom-2 flex size-9 origin-bottom-right cursor-nwse-resize items-center justify-center rounded-full text-zinc-500 hover:text-zinc-800 md:size-7"
                        :style="{ transform: `scale(${handleScale})` }"
                        title="Ziehen, um die Größe zu ändern"
                    >
                        <MoveDiagonal2 class="size-4 rotate-90" />
                    </div>
                </article>

                <!-- Pins where a string meets a note (above the notes) -->
                <svg
                    class="pointer-events-none absolute top-0 left-0 overflow-visible"
                    width="1"
                    height="1"
                    aria-hidden="true"
                >
                    <g v-for="pin in pins" :key="pin.key">
                        <circle
                            :cx="pin.x"
                            :cy="pin.y"
                            r="6"
                            class="board-pin"
                        />
                        <circle
                            :cx="pin.x - 1.8"
                            :cy="pin.y - 1.8"
                            r="1.8"
                            fill="white"
                            opacity="0.7"
                        />
                    </g>
                </svg>

                <!-- Selected string: button to cut it -->
                <button
                    v-if="selectedRoute && selectedLink"
                    type="button"
                    data-action="unlink"
                    class="absolute flex h-9 items-center gap-1.5 rounded-full bg-zinc-900 px-3 text-xs font-medium whitespace-nowrap text-white shadow-lg"
                    :style="{
                        left: `${selectedRoute.mid.x}px`,
                        top: `${selectedRoute.mid.y}px`,
                        transform: `translate(-50%, -50%) scale(${1 / view.scale})`,
                    }"
                    @keydown.enter="unlink(selectedLink)"
                >
                    <Unlink class="size-4" /> Verbindung lösen
                </button>
            </div>

            <div
                v-if="cards.length === 0"
                class="pointer-events-none absolute inset-0 flex items-center justify-center p-6"
            >
                <p
                    class="max-w-sm rounded-xl bg-background/90 p-5 text-center text-sm shadow"
                >
                    Hier erscheinen alle Notizen
                    {{
                        folder
                            ? `aus „${folder.name}“ und seinen Unterordnern`
                            : 'aus allen Ordnern'
                    }}. Noch ist keine da.
                </p>
            </div>

            <!-- Zoom -->
            <div
                class="absolute right-3 bottom-[calc(0.75rem+env(safe-area-inset-bottom))] flex items-center gap-0.5 rounded-full border bg-background/95 p-1 shadow-lg"
                @pointerdown.stop
            >
                <Button
                    variant="ghost"
                    size="icon"
                    class="size-10 rounded-full"
                    aria-label="Verkleinern"
                    @click="zoomButton(1 / 1.25)"
                >
                    <ZoomOut class="size-5" />
                </Button>
                <span class="w-11 text-center text-xs tabular-nums"
                    >{{ Math.round(view.scale * 100) }} %</span
                >
                <Button
                    variant="ghost"
                    size="icon"
                    class="size-10 rounded-full"
                    aria-label="Vergrößern"
                    @click="zoomButton(1.25)"
                >
                    <ZoomIn class="size-5" />
                </Button>
                <Button
                    variant="ghost"
                    size="icon"
                    class="size-10 rounded-full"
                    aria-label="Alles anzeigen"
                    title="Alles anzeigen"
                    @click="fit"
                >
                    <Scan class="size-5" />
                </Button>
            </div>
        </div>
    </div>

    <BoardDialog v-model:open="renaming" :board="board" :folder="null" />
    <ConfirmDialog
        v-model:open="confirmDelete"
        :title="`Pinwand „${board.name}“ löschen?`"
        description="Die Notizen bleiben erhalten. Nur Anordnung und Verbindungen dieser Pinwand werden gelöscht."
        confirm-label="Pinwand löschen"
        :processing="deleting"
        @confirm="deleteBoard"
    />
</template>

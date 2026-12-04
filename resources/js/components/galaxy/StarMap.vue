<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import {
    CalendarClock,
    ChevronLeft,
    ChevronRight,
    FileText,
    Folder,
    Mail,
    Minus,
    Orbit,
    Plus,
    Presentation,
    Scan,
    UserRound,
    X,
} from '@lucide/vue';
import type { Component } from 'vue';
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    reactive,
    ref,
    watch,
} from 'vue';
import { onAppCommand, provideViewContext } from '@/lib/remoteCommands';
import { buildStarMap } from '@/lib/starMap';
import type { MapBoard, MapFolder, MapNode, MapNote } from '@/lib/starMap';
import { show as showBoard } from '@/routes/boards';
import { show as showFolder } from '@/routes/folders';
import { index as notesIndex, show as showNote } from '@/routes/notes';

const props = defineProps<{
    folders: MapFolder[];
    notes: MapNote[];
    boards: MapBoard[];
    /** Where the toggle sits: the same round buttons as in the galaxy. */
    iconButton: string;
}>();
const emit = defineEmits<{
    /** To the 3D galaxy, optionally flying to a star ("note-12"). */
    switchView: [show?: string];
}>();

// --- Depth ("pager"): how many folder layers are drawn ------------------------
const DEPTH_KEY = 'notes.starmap.depth';
const total = computed(
    () => buildStarMap(props.folders, [], [], null).totalDepth,
);
const depth = ref<number | null>(null);
try {
    const saved = Number(localStorage.getItem(DEPTH_KEY));
    depth.value = saved >= 1 ? saved : null;
} catch {
    // storage blocked: the default applies
}
/** Layers shown: the saved choice (never more than there are), else up to 6. */
const shownDepth = computed(() =>
    Math.max(1, Math.min(depth.value ?? 6, total.value || 1)),
);
function setDepth(value: number) {
    depth.value = Math.max(1, Math.min(value, total.value || 1));
    try {
        localStorage.setItem(DEPTH_KEY, String(depth.value));
    } catch {
        // only a convenience
    }
}

const map = computed(() =>
    buildStarMap(
        props.folders,
        props.notes,
        props.boards,
        total.value > shownDepth.value ? shownDepth.value : null,
    ),
);
const byKey = computed(() => new Map(map.value.nodes.map((n) => [n.key, n])));

// --- View: pan and zoom --------------------------------------------------------
const root = ref<HTMLElement | null>(null);
const size = reactive({ w: 800, h: 600 });
const view = reactive({ x: 0, y: 0, k: 1 });
const MIN_K = 0.04;
const MAX_K = 3;

function fit() {
    const r = map.value.radius + 120;
    view.k = Math.max(MIN_K, Math.min(1, Math.min(size.w, size.h) / (2 * r)));
    view.x = size.w / 2;
    view.y = size.h / 2;
}

function zoomAt(factor: number, cx = size.w / 2, cy = size.h / 2) {
    const k = Math.max(MIN_K, Math.min(MAX_K, view.k * factor));
    view.x = cx - ((cx - view.x) / view.k) * k;
    view.y = cy - ((cy - view.y) / view.k) * k;
    view.k = k;
}

let observer: ResizeObserver | null = null;
onMounted(() => {
    const el = root.value!;
    size.w = el.clientWidth;
    size.h = el.clientHeight;
    fit();
    observer = new ResizeObserver(() => {
        size.w = el.clientWidth;
        size.h = el.clientHeight;
    });
    observer.observe(el);
    arrive();
});
onBeforeUnmount(() => observer?.disconnect());

// Fewer layers or a new tree: show everything again (only if nothing is selected).
watch(
    () => map.value.radius,
    () => selectedKey.value === null && fit(),
);

// Pointers: one pans, two pinch; a drag never counts as a click.
const pointers = new Map<number, { x: number; y: number }>();
let pinch = 0;
let dragged = 0;

function local(event: PointerEvent | WheelEvent) {
    const rect = root.value!.getBoundingClientRect();

    return { x: event.clientX - rect.left, y: event.clientY - rect.top };
}

function onDown(event: PointerEvent) {
    // Left button or wheel pressed (middle) move the map; touch too.
    if (event.button !== 0 && event.button !== 1) {
        return;
    }
    if (event.button === 1) {
        event.preventDefault();
    }
    pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
    pinch = 0;
    dragged = 0;
    window.addEventListener('pointermove', onMove);
    window.addEventListener('pointerup', onUp);
    window.addEventListener('pointercancel', onUp);
}

function onMove(event: PointerEvent) {
    const last = pointers.get(event.pointerId);
    if (!last) {
        return;
    }
    const dx = event.clientX - last.x;
    const dy = event.clientY - last.y;
    pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
    dragged += Math.abs(dx) + Math.abs(dy);
    if (pointers.size === 2) {
        const [a, b] = [...pointers.values()];
        const gap = Math.hypot(a.x - b.x, a.y - b.y);
        if (pinch > 0 && gap > 0) {
            const rect = root.value!.getBoundingClientRect();
            zoomAt(
                gap / pinch,
                (a.x + b.x) / 2 - rect.left,
                (a.y + b.y) / 2 - rect.top,
            );
        }
        pinch = gap;

        return;
    }
    view.x += dx;
    view.y += dy;
}

function onUp(event: PointerEvent) {
    pointers.delete(event.pointerId);
    pinch = 0;
    if (pointers.size === 0) {
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', onUp);
        window.removeEventListener('pointercancel', onUp);
    }
}
onBeforeUnmount(() => {
    window.removeEventListener('pointermove', onMove);
    window.removeEventListener('pointerup', onUp);
    window.removeEventListener('pointercancel', onUp);
});

function onWheel(event: WheelEvent) {
    const { x, y } = local(event);
    zoomAt(Math.exp(-event.deltaY * (event.ctrlKey ? 0.01 : 0.0015)), x, y);
}

// --- What is drawn: only what is on the screen --------------------------------
const MARGIN = 80;
const visible = computed(() => {
    const k = view.k;
    const x0 = (-view.x - MARGIN) / k;
    const y0 = (-view.y - MARGIN) / k;
    const x1 = (size.w - view.x + MARGIN) / k;
    const y1 = (size.h - view.y + MARGIN) / k;

    return map.value.nodes.filter(
        (n) => n.x >= x0 && n.x <= x1 && n.y >= y0 && n.y <= y1,
    );
});
const lines = computed(() =>
    visible.value
        .filter((n) => n.parent !== null)
        .map((n) => ({ node: n, from: byKey.value.get(n.parent!)! })),
);
/** Names are drawn when there is room: folders early, notes only when few are visible. */
const showFolderNames = computed(() => view.k > 0.3);
const showNoteNames = computed(
    () => view.k > 1.1 || (view.k > 0.5 && visible.value.length < 160),
);

const ICON: Record<string, Component> = {
    person: UserRound,
    event: CalendarClock,
    email: Mail,
};
const iconOf = (node: MapNode): Component =>
    node.kind === 'root'
        ? Orbit
        : node.kind === 'folder'
          ? Folder
          : node.kind === 'board'
            ? node.isGalaxy
                ? Orbit
                : Presentation
            : (node.type && ICON[node.type]) || FileText;
const FOLDER_COLOR = '#f59e0b';
const colorOf = (node: MapNode) =>
    node.kind === 'folder'
        ? (node.color ?? FOLDER_COLOR)
        : node.kind === 'root'
          ? '#fbbf24'
          : node.kind === 'board'
            ? node.isGalaxy
                ? '#a78bfa'
                : '#f87171'
            : '#e5e7eb';
const ICON_SIZE = (node: MapNode) =>
    node.kind === 'root' ? 40 : node.kind === 'folder' ? 28 : 22;
const short = (text: string) =>
    text.length > 18 ? `${text.slice(0, 17)}…` : text || 'Neue Notiz';
const kindLabel = (node: MapNode) =>
    node.kind === 'root'
        ? 'Oberste Ebene'
        : node.kind === 'folder'
          ? 'Ordner'
          : node.kind === 'board'
            ? node.isGalaxy
                ? 'Galaxie-Pinwand'
                : 'Pinwand'
            : node.type === 'person'
              ? 'Person'
              : node.type === 'event'
                ? 'Termin'
                : node.type === 'email'
                  ? 'E-Mail'
                  : 'Notiz';

// --- Selecting and opening ------------------------------------------------------
const selectedKey = ref<string | null>(null);
const selected = computed(() =>
    selectedKey.value ? (byKey.value.get(selectedKey.value) ?? null) : null,
);
/** The branch from the selection back to the centre (drawn brighter). */
const branch = computed(() => {
    const keys = new Set<string>();
    let node = selected.value;
    while (node) {
        keys.add(node.key);
        node = node.parent ? (byKey.value.get(node.parent) ?? null) : null;
    }

    return keys;
});

function select(node: MapNode) {
    if (dragged > 4) {
        return;
    }
    selectedKey.value = node.key;
}

function open(node: MapNode) {
    if (dragged > 4 || node.id === null) {
        if (node.kind === 'root') {
            router.visit(notesIndex());
        }

        return;
    }
    router.visit(
        node.kind === 'folder'
            ? showFolder(node.id)
            : node.kind === 'board'
              ? showBoard(node.id)
              : showNote(node.id),
    );
}

/** Centre a node on the screen and select it. */
function reveal(node: MapNode) {
    selectedKey.value = node.key;
    const k = Math.max(view.k, 0.8);
    view.k = k;
    view.x = size.w / 2 - node.x * k;
    view.y = size.h / 2 - node.y * k;
}

/** „zeige=note-12“ and voice/Claude „show“: find the node (unfold layers if needed). */
function showTarget(kind: string, id: number): boolean {
    const key = `${kind}-${id}`;
    let node = byKey.value.get(key);
    if (!node) {
        // Behind the layer limit: show all layers.
        setDepth(total.value);
        void nextTick(() => {
            node = byKey.value.get(key);
            if (node) {
                reveal(node);
            }
        });

        return true;
    }
    reveal(node);

    return true;
}

function arrive() {
    const match = new URLSearchParams(window.location.search)
        .get('zeige')
        ?.match(/^(note|folder|board)-(\d+)$/);
    if (match) {
        showTarget(match[1], Number(match[2]));
        const url = new URL(window.location.href);
        url.searchParams.delete('zeige');
        window.history.replaceState(window.history.state, '', url);
    }
}

onBeforeUnmount(
    onAppCommand((command) => {
        if (
            command.action === 'show' &&
            (command.type === 'note' ||
                command.type === 'folder' ||
                command.type === 'board') &&
            command.target_id !== null
        ) {
            return showTarget(command.type, command.target_id);
        }
        if (command.action === 'show' && command.type === 'galaxy') {
            selectedKey.value = null;
            fit();

            return true;
        }

        return false;
    }),
);
onBeforeUnmount(
    provideViewContext(() => {
        const node = selected.value;
        if (node?.kind === 'folder') {
            return { folder_id: node.id, note_id: null };
        }
        if (node?.kind === 'note') {
            const note = props.notes.find((n) => n.id === node.id);

            return { folder_id: note?.folder_id ?? null, note_id: node.id };
        }

        return { folder_id: null, note_id: null };
    }),
);

function onKey(event: KeyboardEvent) {
    if (event.key === 'Escape') {
        selectedKey.value = null;
    }
}
</script>

<template>
    <div
        ref="root"
        class="relative h-[calc(100dvh-3.5rem)] touch-none overflow-hidden bg-[#05060b] bg-[radial-gradient(ellipse_at_50%_40%,#17143a_0%,#0b0b24_45%,#05060b_80%)] text-white select-none md:h-[calc(100dvh-5rem)]"
        data-star-map
        tabindex="0"
        :aria-label="`Sternenkarte mit ${folders.length} Ordnern, ${boards.length} Pinwänden und ${notes.length} Notizen`"
        @pointerdown="onDown"
        @mousedown.middle.prevent
        @wheel.prevent="onWheel"
        @keydown="onKey"
    >
        <svg
            class="absolute inset-0 size-full"
            :width="size.w"
            :height="size.h"
            role="img"
            aria-hidden="true"
            @click.self="dragged <= 4 && (selectedKey = null)"
        >
            <g :transform="`translate(${view.x} ${view.y}) scale(${view.k})`">
                <!-- Rings: one folder layer each -->
                <circle
                    v-for="(r, level) in map.rings.slice(1)"
                    :key="`ring-${level}`"
                    :r="r"
                    fill="none"
                    stroke="white"
                    stroke-opacity="0.07"
                    stroke-dasharray="4 8"
                    :stroke-width="1 / view.k"
                />
                <line
                    v-for="{ node, from } in lines"
                    :key="`line-${node.key}`"
                    :x1="from.x"
                    :y1="from.y"
                    :x2="node.x"
                    :y2="node.y"
                    :stroke="branch.has(node.key) ? '#fbbf24' : 'white'"
                    :stroke-opacity="branch.has(node.key) ? 0.85 : 0.16"
                    :stroke-width="(branch.has(node.key) ? 2 : 1) / view.k"
                />
                <g
                    v-for="node in visible"
                    :key="node.key"
                    class="cursor-pointer"
                    :data-map-node="node.key"
                    :transform="`translate(${node.x} ${node.y})`"
                    @click="select(node)"
                    @dblclick="open(node)"
                >
                    <!-- Hit area and selection ring -->
                    <circle
                        :r="ICON_SIZE(node) * 0.9"
                        :fill="
                            selectedKey === node.key
                                ? 'rgba(251,191,36,0.18)'
                                : 'transparent'
                        "
                        :stroke="selectedKey === node.key ? '#fbbf24' : 'none'"
                        stroke-width="2"
                    />
                    <g
                        :transform="`translate(${-ICON_SIZE(node) / 2} ${-ICON_SIZE(node) / 2}) scale(${ICON_SIZE(node) / 24})`"
                        :style="{ color: colorOf(node) }"
                    >
                        <component
                            :is="iconOf(node)"
                            :size="24"
                            color="currentColor"
                            :fill="
                                node.kind === 'folder' ? 'currentColor' : 'none'
                            "
                            :fill-opacity="0.25"
                            :stroke-width="1.8"
                        />
                    </g>
                    <!-- Badge: folder layers that would follow -->
                    <g v-if="node.more > 0">
                        <circle
                            :cx="ICON_SIZE(node) * 0.55"
                            :cy="-ICON_SIZE(node) * 0.55"
                            r="10"
                            fill="#f59e0b"
                        />
                        <text
                            :x="ICON_SIZE(node) * 0.55"
                            :y="-ICON_SIZE(node) * 0.55"
                            text-anchor="middle"
                            dominant-baseline="central"
                            font-size="11"
                            font-weight="700"
                            fill="#1c1917"
                        >
                            +{{ node.more }}
                        </text>
                    </g>
                    <text
                        v-if="
                            node.kind === 'root' ||
                            selectedKey === node.key ||
                            (node.kind === 'folder'
                                ? showFolderNames
                                : showNoteNames)
                        "
                        :y="ICON_SIZE(node) / 2 + 13"
                        text-anchor="middle"
                        :font-size="node.kind === 'folder' ? 12 : 11"
                        :font-weight="node.kind === 'note' ? 400 : 600"
                        fill="white"
                        fill-opacity="0.9"
                        paint-order="stroke"
                        stroke="#05060b"
                        stroke-width="3"
                    >
                        {{ short(node.label) }}
                    </text>
                </g>
            </g>
        </svg>

        <!-- Depth: like a pager, how many folder layers are drawn -->
        <div
            class="absolute top-3 left-3 flex items-center gap-1 rounded-full border border-white/15 bg-black/45 p-1 backdrop-blur md:top-4 md:left-4"
            data-map-depth
        >
            <button
                type="button"
                class="flex size-11 items-center justify-center rounded-full hover:bg-white/15 disabled:opacity-40 md:size-9"
                aria-label="Eine Ebene weniger"
                :disabled="shownDepth <= 1"
                @click="setDepth(shownDepth - 1)"
            >
                <ChevronLeft class="size-4" />
            </button>
            <label class="flex items-center gap-1.5 px-1 text-sm">
                <span class="text-white/70">Ebenen</span>
                <select
                    :value="shownDepth"
                    class="h-9 rounded-md border border-white/15 bg-black/60 px-1 text-base text-white md:text-sm"
                    aria-label="Angezeigte Ordner-Ebenen"
                    @change="
                        setDepth(
                            Number(($event.target as HTMLSelectElement).value),
                        )
                    "
                >
                    <option
                        v-for="n in Math.max(1, total)"
                        :key="n"
                        :value="n"
                        class="text-black"
                    >
                        {{ n }}
                    </option>
                </select>
                <span class="text-white/60">von {{ Math.max(1, total) }}</span>
            </label>
            <button
                type="button"
                class="flex size-11 items-center justify-center rounded-full hover:bg-white/15 disabled:opacity-40 md:size-9"
                aria-label="Eine Ebene mehr"
                :disabled="shownDepth >= total"
                @click="setDepth(shownDepth + 1)"
            >
                <ChevronRight class="size-4" />
            </button>
        </div>

        <!-- Controls -->
        <div
            class="absolute top-[4.5rem] right-3 flex gap-2 md:top-4 md:right-4"
        >
            <button
                type="button"
                :class="iconButton"
                aria-label="Heranzoomen"
                title="Heranzoomen"
                @click="zoomAt(1.4)"
            >
                <Plus class="size-5" />
            </button>
            <button
                type="button"
                :class="iconButton"
                aria-label="Herauszoomen"
                title="Herauszoomen"
                @click="zoomAt(1 / 1.4)"
            >
                <Minus class="size-5" />
            </button>
            <button
                type="button"
                :class="iconButton"
                aria-label="Ganze Karte zeigen"
                title="Ganze Karte zeigen"
                data-map-fit
                @click="fit"
            >
                <Scan class="size-5" />
            </button>
            <button
                type="button"
                :class="iconButton"
                aria-label="Zur 3D-Galaxie wechseln"
                title="Zur 3D-Galaxie wechseln"
                data-galaxy-switch
                @click="emit('switchView')"
            >
                <Orbit class="size-5" />
            </button>
        </div>

        <!-- The selected node: marked, double click opens; this card works on touch too -->
        <div
            v-if="selected"
            class="absolute inset-x-3 bottom-[calc(0.75rem+env(safe-area-inset-bottom))] mx-auto flex max-w-md items-center gap-3 rounded-2xl border border-white/15 bg-black/70 p-3 backdrop-blur md:right-4 md:left-auto md:mx-0 md:w-96"
            data-map-card
        >
            <component
                :is="iconOf(selected)"
                class="size-6 shrink-0"
                :style="{ color: colorOf(selected) }"
            />
            <div class="min-w-0 flex-1">
                <p class="truncate font-medium">
                    {{ selected.label || 'Neue Notiz' }}
                </p>
                <p class="text-xs text-white/60">{{ kindLabel(selected) }}</p>
            </div>
            <button
                type="button"
                class="min-h-11 rounded-full bg-amber-500 px-4 text-sm font-medium text-zinc-950 hover:bg-amber-400"
                data-map-open
                @click="open(selected)"
            >
                Öffnen
            </button>
            <button
                v-if="selected.kind === 'note' || selected.kind === 'folder'"
                type="button"
                class="flex size-11 shrink-0 items-center justify-center rounded-full hover:bg-white/10"
                aria-label="In der 3D-Galaxie zeigen"
                title="In der 3D-Galaxie zeigen"
                @click="emit('switchView', `${selected.key}`)"
            >
                <Orbit class="size-5" />
            </button>
            <button
                type="button"
                class="flex size-11 shrink-0 items-center justify-center rounded-full text-white/60 hover:bg-white/10"
                aria-label="Auswahl aufheben"
                @click="selectedKey = null"
            >
                <X class="size-4" />
            </button>
        </div>
    </div>
</template>

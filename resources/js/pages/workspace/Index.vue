<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    CalendarDays,
    FolderTree,
    GripHorizontal,
    Maximize2,
    MoveDiagonal2,
    Orbit,
    Plus,
    X,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { toast } from 'vue-sonner';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { togglePalette } from '@/lib/commandPalette';
import type { AppCommand } from '@/lib/remoteCommands';
import { onAppCommand } from '@/lib/remoteCommands';
import type { Rect, Tile } from '@/lib/workspace';
import {
    addTile,
    appPath,
    GRID,
    overview,
    placeTile,
    plan,
    removeTile,
    updateTile,
} from '@/lib/workspace';
import { calendar, galaxy, workspace as workspaceRoute } from '@/routes';
import { show as showBoard } from '@/routes/boards';
import { show as showFolder } from '@/routes/folders';
import { index as notesIndex, show as showNote } from '@/routes/notes';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Übersicht', href: workspaceRoute() }],
    },
});

/** On a phone the tiles are stacked (no grid, no dragging). */
const phone = ref(window.innerWidth < 768);
const onResize = () => (phone.value = window.innerWidth < 768);

const gridEl = ref<HTMLElement | null>(null);
const cells = computed(() =>
    Array.from({ length: GRID * GRID }, (_, i) => ({
        x: i % GRID,
        y: Math.floor(i / GRID),
    })),
);
const free = (x: number, y: number) =>
    !overview.tiles.some(
        (t) => x >= t.x && x < t.x + t.w && y >= t.y && y < t.y + t.h,
    );

const area = (r: Rect) => ({
    gridColumn: `${r.x + 1} / span ${r.w}`,
    gridRow: `${r.y + 1} / span ${r.h}`,
});

/**
 * The address an iframe loads – fixed per tile, so navigating inside a tile
 * (tile.url follows along) and moving the tile never reload it.
 */
const sources: Record<string, string> = {};
const source = (tile: Tile) => (sources[tile.key] ??= tile.url);

// --- Dragging: title = move (size stays), corner = resize -----------------
type Drag = {
    key: string;
    mode: 'move' | 'resize';
    start: { x: number; y: number };
    from: Rect;
    cell: { w: number; h: number };
    dx: number;
    dy: number;
    target: Rect;
};
const drag = ref<Drag | null>(null);
const verdict = computed(() =>
    drag.value ? plan(overview.tiles, drag.value.key, drag.value.target) : null,
);

function startDrag(event: PointerEvent, tile: Tile, mode: Drag['mode']) {
    if (event.button !== 0 || !gridEl.value) {
        return;
    }
    event.preventDefault();
    const box = gridEl.value.getBoundingClientRect();
    drag.value = {
        key: tile.key,
        mode,
        start: { x: event.clientX, y: event.clientY },
        from: { x: tile.x, y: tile.y, w: tile.w, h: tile.h },
        cell: { w: box.width / GRID, h: box.height / GRID },
        dx: 0,
        dy: 0,
        target: { x: tile.x, y: tile.y, w: tile.w, h: tile.h },
    };
    window.addEventListener('pointermove', onDragMove);
    window.addEventListener('pointerup', endDrag);
    window.addEventListener('pointercancel', cancelDrag);
}

const clamp = (v: number, min: number, max: number) =>
    Math.min(max, Math.max(min, v));

function onDragMove(event: PointerEvent) {
    const d = drag.value;
    if (!d) {
        return;
    }
    d.dx = event.clientX - d.start.x;
    d.dy = event.clientY - d.start.y;
    const cols = Math.round(d.dx / d.cell.w);
    const rows = Math.round(d.dy / d.cell.h);
    d.target =
        d.mode === 'move'
            ? {
                  ...d.from,
                  x: clamp(d.from.x + cols, 0, GRID - d.from.w),
                  y: clamp(d.from.y + rows, 0, GRID - d.from.h),
              }
            : {
                  ...d.from,
                  w: clamp(d.from.w + cols, 1, GRID - d.from.x),
                  h: clamp(d.from.h + rows, 1, GRID - d.from.y),
              };
}

function endDrag() {
    const d = drag.value;
    stopListening();
    if (
        d &&
        (d.target.x !== d.from.x ||
            d.target.y !== d.from.y ||
            d.target.w !== d.from.w ||
            d.target.h !== d.from.h)
    ) {
        if (!placeTile(d.key, d.target)) {
            toast.info('Da ist kein Platz – das Feld springt zurück.');
        }
    }
    drag.value = null;
}

function cancelDrag() {
    stopListening();
    drag.value = null;
}

function stopListening() {
    window.removeEventListener('pointermove', onDragMove);
    window.removeEventListener('pointerup', endDrag);
    window.removeEventListener('pointercancel', cancelDrag);
}

/** The dragged tile follows the finger; it snaps into the grid on release. */
function dragStyle(tile: Tile) {
    const d = drag.value;
    if (!d || d.key !== tile.key) {
        return {};
    }

    return d.mode === 'move'
        ? { transform: `translate(${d.dx}px, ${d.dy}px)`, zIndex: 20 }
        : {
              width: `calc(100% + ${d.dx}px)`,
              height: `calc(100% + ${d.dy}px)`,
              minWidth: '6rem',
              minHeight: '5rem',
              zIndex: 20,
          };
}

// Keyboard: arrows move, Shift+arrows resize (accessible without a mouse).
function onTileKey(event: KeyboardEvent, tile: Tile) {
    const step = {
        ArrowLeft: [-1, 0],
        ArrowRight: [1, 0],
        ArrowUp: [0, -1],
        ArrowDown: [0, 1],
    }[event.key];
    if (!step) {
        return;
    }
    event.preventDefault();
    const [cx, cy] = step;
    const rect = event.shiftKey
        ? { x: tile.x, y: tile.y, w: tile.w + cx, h: tile.h + cy }
        : { x: tile.x + cx, y: tile.y + cy, w: tile.w, h: tile.h };
    placeTile(tile.key, rect);
}

// --- Adding --------------------------------------------------------------------
const choices = [
    {
        label: 'Ordner und Notizen',
        icon: FolderTree,
        url: () => notesIndex().url,
    },
    { label: 'Kalender', icon: CalendarDays, url: () => calendar().url },
    { label: 'Galaxie', icon: Orbit, url: () => galaxy().url },
];

function add(url: string, title: string, at?: Rect) {
    if (!addTile(url, title, at)) {
        toast.info(
            'Die Übersicht ist voll – schließe zuerst ein Feld oder verkleinere eines.',
        );
    }
}

const labelOf = (tile: Tile) =>
    tile.title ||
    (tile.url.startsWith('/kalender')
        ? 'Kalender'
        : tile.url.startsWith('/galaxie')
          ? 'Galaxie'
          : 'Notizen');

// --- Messages from the tiles -----------------------------------------------------
function frameKey(source: MessageEventSource | null): string | undefined {
    return [
        ...document.querySelectorAll<HTMLIFrameElement>('iframe[data-tile]'),
    ].find((f) => f.contentWindow === source)?.dataset.tile;
}

function onMessage(event: MessageEvent) {
    if (
        event.origin !== window.location.origin ||
        typeof event.data !== 'object' ||
        event.data === null
    ) {
        return;
    }
    if (event.data.type === 'notes:navigated') {
        const key = frameKey(event.source);
        if (key) {
            updateTile(key, {
                url: String(event.data.url),
                title: String(event.data.title ?? ''),
            });
        }
    }
    if (event.data.type === 'notes:palette') {
        togglePalette();
    }
    if (event.data.type === 'notes:open-beside') {
        const path = appPath(String(event.data.url));
        if (path) {
            add(path, String(event.data.title ?? ''));
        }
    }
}

// Claude / voice: open in a free field instead of leaving the overview.
function onCommand(command: AppCommand): boolean {
    if (command.action !== 'open' && command.action !== 'show') {
        return false;
    }
    const id = command.target_id;
    const url =
        command.type === 'note' && id
            ? showNote(id).url
            : command.type === 'folder' && id
              ? showFolder(id).url
              : command.type === 'board' && id
                ? showBoard(id).url
                : command.type === 'calendar'
                  ? calendar({
                        query: command.text
                            ? command.text.length === 7
                                ? { monat: command.text }
                                : { tag: command.text }
                            : {},
                    }).url
                  : command.type === 'galaxy'
                    ? galaxy().url
                    : null;

    return url !== null && addTile(url, command.text ?? '');
}

let stopCommands: (() => void) | null = null;
onMounted(() => {
    window.addEventListener('resize', onResize);
    window.addEventListener('message', onMessage);
    stopCommands = onAppCommand(onCommand);
});
onBeforeUnmount(() => {
    window.removeEventListener('resize', onResize);
    window.removeEventListener('message', onMessage);
    stopListening();
    stopCommands?.();
});

/** Phone: tiles in reading order. */
const stacked = computed(() =>
    [...overview.tiles].sort((a, b) => a.y - b.y || a.x - b.x),
);
</script>

<template>
    <Head title="Übersicht" />

    <!-- Phone: one tile below the other -->
    <div v-if="phone" class="flex flex-col gap-3 p-3">
        <section
            v-for="tile in stacked"
            :key="tile.key"
            class="flex h-[75dvh] flex-col overflow-hidden rounded-2xl border bg-background"
        >
            <header
                class="flex h-11 items-center gap-1 border-b pr-1 pl-3 text-sm font-medium"
            >
                <span class="min-w-0 flex-1 truncate">{{ labelOf(tile) }}</span>
                <Link
                    :href="tile.url"
                    class="inline-flex size-11 items-center justify-center rounded-md text-muted-foreground hover:bg-accent"
                    :aria-label="`${labelOf(tile)} groß öffnen`"
                >
                    <Maximize2 class="size-4" />
                </Link>
                <button
                    type="button"
                    class="inline-flex size-11 items-center justify-center rounded-md text-muted-foreground hover:bg-accent"
                    :aria-label="`${labelOf(tile)} aus der Übersicht nehmen`"
                    @click="removeTile(tile.key)"
                >
                    <X class="size-4" />
                </button>
            </header>
            <iframe
                :data-tile="tile.key"
                :src="source(tile)"
                :title="labelOf(tile)"
                class="min-h-0 w-full flex-1 border-0 bg-background"
            />
        </section>
        <DropdownMenu>
            <DropdownMenuTrigger as-child>
                <button
                    type="button"
                    class="flex h-24 items-center justify-center gap-2 rounded-2xl border-2 border-dashed text-muted-foreground"
                >
                    <Plus class="size-5" /> Feld hinzufügen
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent class="min-w-56">
                <DropdownMenuItem
                    v-for="c in choices"
                    :key="c.label"
                    class="py-2.5"
                    @select="add(c.url(), c.label)"
                >
                    <component :is="c.icon" /> {{ c.label }}
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    </div>

    <!-- Computer: the 3×3 grid -->
    <div v-else class="h-[calc(100dvh-5rem)] p-3">
        <div
            ref="gridEl"
            class="relative grid h-full grid-cols-3 grid-rows-3 gap-3"
            :class="
                drag
                    ? 'cursor-grabbing select-none [&_iframe]:pointer-events-none'
                    : ''
            "
            data-overview-grid
        >
            <!-- Empty cells: add something here -->
            <template v-for="cell in cells" :key="`${cell.x}-${cell.y}`">
                <DropdownMenu v-if="free(cell.x, cell.y)">
                    <DropdownMenuTrigger as-child>
                        <button
                            type="button"
                            :style="area({ ...cell, w: 1, h: 1 })"
                            class="group flex items-center justify-center rounded-2xl border-2 border-dashed border-border/70 text-muted-foreground transition-colors hover:border-amber-500/60 hover:bg-amber-500/5 hover:text-foreground"
                            :aria-label="`Feld ${cell.y * GRID + cell.x + 1}: etwas hinzufügen`"
                            :data-cell="`${cell.x}-${cell.y}`"
                        >
                            <Plus
                                class="size-6 opacity-60 transition-opacity group-hover:opacity-100"
                            />
                        </button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent class="min-w-56">
                        <DropdownMenuItem
                            v-for="c in choices"
                            :key="c.label"
                            class="py-2.5"
                            @select="
                                add(c.url(), c.label, { ...cell, w: 1, h: 1 })
                            "
                        >
                            <component :is="c.icon" /> {{ c.label }}
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </template>

            <!-- Where the dragged tile would land -->
            <div
                v-if="drag"
                :style="area(drag.target)"
                class="pointer-events-none z-10 rounded-2xl border-2 border-dashed transition-all duration-150"
                :class="
                    verdict
                        ? 'border-amber-500 bg-amber-500/10'
                        : 'border-destructive bg-destructive/10'
                "
                aria-hidden="true"
            />

            <!-- Tiles -->
            <section
                v-for="tile in overview.tiles"
                :key="tile.key"
                :style="area(tile)"
                class="relative min-h-0 min-w-0"
            >
                <div
                    class="absolute inset-0 flex flex-col overflow-hidden rounded-2xl border bg-background shadow-sm"
                    :class="[
                        drag?.key === tile.key
                            ? 'shadow-2xl ring-2 ring-amber-500'
                            : 'transition-[transform,box-shadow] duration-200',
                    ]"
                    :style="dragStyle(tile)"
                >
                    <header
                        class="flex h-10 shrink-0 cursor-grab touch-none items-center gap-1 border-b bg-muted/40 pr-1 pl-2 text-sm font-medium select-none active:cursor-grabbing"
                        tabindex="0"
                        :aria-label="`${labelOf(tile)} – mit Pfeiltasten verschieben, mit Umschalt+Pfeiltasten Größe ändern`"
                        data-tile-handle
                        @pointerdown="startDrag($event, tile, 'move')"
                        @keydown="onTileKey($event, tile)"
                    >
                        <GripHorizontal
                            class="size-4 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <span class="min-w-0 flex-1 truncate">{{
                            labelOf(tile)
                        }}</span>
                        <Link
                            :href="tile.url"
                            class="inline-flex size-8 items-center justify-center rounded-md text-muted-foreground hover:bg-accent hover:text-foreground"
                            :title="`${labelOf(tile)} groß öffnen`"
                            :aria-label="`${labelOf(tile)} groß öffnen`"
                            @pointerdown.stop
                        >
                            <Maximize2 class="size-4" />
                        </Link>
                        <button
                            type="button"
                            class="inline-flex size-8 items-center justify-center rounded-md text-muted-foreground hover:bg-accent hover:text-foreground"
                            :title="`${labelOf(tile)} aus der Übersicht nehmen`"
                            :aria-label="`${labelOf(tile)} aus der Übersicht nehmen`"
                            @pointerdown.stop
                            @click="removeTile(tile.key)"
                        >
                            <X class="size-4" />
                        </button>
                    </header>
                    <iframe
                        :data-tile="tile.key"
                        :src="source(tile)"
                        :title="labelOf(tile)"
                        class="min-h-0 w-full flex-1 border-0 bg-background"
                    />
                    <!-- Corner: drag to resize -->
                    <div
                        class="absolute right-0 bottom-0 flex size-8 cursor-nwse-resize touch-none items-end justify-end p-1 text-muted-foreground hover:text-amber-600"
                        role="presentation"
                        title="Größe ändern"
                        data-tile-resize
                        @pointerdown="startDrag($event, tile, 'resize')"
                    >
                        <MoveDiagonal2
                            class="size-4 rounded bg-background/80"
                        />
                    </div>
                </div>
            </section>
        </div>
    </div>
</template>

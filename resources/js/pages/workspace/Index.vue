<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    CalendarDays,
    Columns2,
    FolderTree,
    Orbit,
    PanelRightClose,
    Plus,
    X,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type { AppCommand } from '@/lib/remoteCommands';
import { onAppCommand } from '@/lib/remoteCommands';
import {
    addTab,
    appPath,
    closeColumn,
    closeTab,
    maxColumns,
    moveTab,
    showTab,
    updateTab,
    workspace,
} from '@/lib/workspace';
import { calendar, galaxy, workspace as workspaceRoute } from '@/routes';
import { show as showBoard } from '@/routes/boards';
import { show as showFolder } from '@/routes/folders';
import { index as notesIndex, show as showNote } from '@/routes/notes';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Nebeneinander', href: workspaceRoute() }],
    },
});

// --- Columns: as many as fit (phone 1) ---------------------------------------
const width = ref(window.innerWidth);
const onResize = () => (width.value = window.innerWidth);
const limit = computed(() => maxColumns(width.value));
/** Columns on screen (on a phone only the focused one). */
const visible = computed(() => {
    const columns = workspace.columns
        .map((key, index) => ({
            key,
            index,
            tab: workspace.tabs.find((t) => t.key === key),
        }))
        .filter((c) => c.tab !== undefined);
    if (columns.length <= limit.value) {
        return columns;
    }
    // Too many for this screen: the focused one and its neighbours.
    const start = Math.min(
        Math.max(0, workspace.focus - limit.value + 1),
        columns.length - limit.value,
    );

    return columns.slice(start, start + limit.value);
});

/**
 * The address an iframe loads. Fixed while the tab stays in its column, so
 * navigating inside the column does not reload it (tab.url follows along).
 */
const sources = ref<Record<string, string>>({});
const source = (key: string, url: string) => (sources.value[key] ??= url);

function frameOf(key: string): HTMLIFrameElement | null {
    return document.querySelector(`iframe[data-tab="${key}"]`);
}

// --- Messages from the columns -------------------------------------------------
function onMessage(event: MessageEvent) {
    if (
        event.origin !== window.location.origin ||
        typeof event.data !== 'object' ||
        event.data === null
    ) {
        return;
    }
    const key = Object.keys(sources.value).find(
        (k) => frameOf(k)?.contentWindow === event.source,
    );
    if (event.data.type === 'notes:navigated' && key) {
        updateTab(key, {
            url: String(event.data.url),
            title: String(event.data.title ?? ''),
        });
    }
    if (event.data.type === 'notes:open-beside') {
        const path = appPath(String(event.data.url));
        if (path) {
            const tab = addTab(path, String(event.data.title ?? ''));
            const column = key
                ? workspace.columns.indexOf(key)
                : workspace.focus;
            showTab(
                tab.key,
                workspace.columns.length < limit.value
                    ? workspace.columns.length
                    : nextColumn(column),
            );
        }
    }
}

/** With all columns in use, a new tab replaces the column next to the source. */
const nextColumn = (from: number) =>
    (from + 1) % Math.max(1, workspace.columns.length);

// Clicking into a column (an iframe) makes it the focused one.
function onBlur() {
    setTimeout(() => {
        const active = document.activeElement;
        if (active instanceof HTMLIFrameElement && active.dataset.tab) {
            const index = workspace.columns.indexOf(active.dataset.tab);
            if (index !== -1) {
                workspace.focus = index;
            }
        }
    });
}

// Claude / voice: open things in the focused column instead of leaving.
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
                    : command.type === 'home'
                      ? notesIndex().url
                      : null;
    if (!url) {
        return false;
    }
    open(url);

    return true;
}

let stopCommands: (() => void) | null = null;
onMounted(() => {
    window.addEventListener('resize', onResize);
    window.addEventListener('message', onMessage);
    window.addEventListener('blur', onBlur);
    stopCommands = onAppCommand(onCommand);
    if (workspace.columns.length === 0 && workspace.tabs.length > 0) {
        showTab(workspace.tabs[0].key, 0);
    }
});
onBeforeUnmount(() => {
    window.removeEventListener('resize', onResize);
    window.removeEventListener('message', onMessage);
    window.removeEventListener('blur', onBlur);
    stopCommands?.();
});

// --- Tabs ----------------------------------------------------------------------
function open(url: string, title = '') {
    const tab = addTab(url, title);
    showTab(
        tab.key,
        workspace.columns.length < limit.value
            ? workspace.columns.length
            : workspace.focus,
    );
}

function select(key: string) {
    if (drag.value?.moved) {
        return;
    }
    showTab(key);
}

function remove(key: string) {
    delete sources.value[key];
    closeTab(key);
}

function hideColumn(index: number) {
    const key = workspace.columns[index];
    delete sources.value[key];
    closeColumn(index);
}

function newColumn() {
    const hidden = workspace.tabs.find(
        (t) => !workspace.columns.includes(t.key),
    );
    if (hidden) {
        showTab(hidden.key, workspace.columns.length);
    } else {
        open(notesIndex().url, 'Notizen');
    }
}

const columnOf = (key: string) => workspace.columns.indexOf(key);

// Drag a tab sideways to change the order (mouse and touch alike).
const drag = ref<{ key: string; startX: number; moved: boolean } | null>(null);

function onTabDown(event: PointerEvent, key: string) {
    if (event.button !== 0) {
        return;
    }
    drag.value = { key, startX: event.clientX, moved: false };
    (event.currentTarget as HTMLElement).setPointerCapture(event.pointerId);
}

function onTabMove(event: PointerEvent) {
    if (!drag.value) {
        return;
    }
    if (!drag.value.moved && Math.abs(event.clientX - drag.value.startX) < 8) {
        return;
    }
    drag.value.moved = true;
    const tabs = [
        ...document.querySelectorAll<HTMLElement>('[data-workspace-tab]'),
    ];
    const from = workspace.tabs.findIndex((t) => t.key === drag.value!.key);
    const to = tabs.findIndex((el) => {
        const r = el.getBoundingClientRect();

        return event.clientX >= r.left && event.clientX <= r.right;
    });
    if (to !== -1 && to !== from) {
        moveTab(from, to);
    }
}

function onTabUp() {
    // A click right after dragging must not switch tabs.
    setTimeout(() => (drag.value = null));
}

const labelOf = (title: string, url: string) =>
    title ||
    (url.startsWith('/kalender')
        ? 'Kalender'
        : url.startsWith('/galaxie')
          ? 'Galaxie'
          : url.startsWith('/notes') && !/\d/.test(url)
            ? 'Notizen'
            : 'Seite');
</script>

<template>
    <Head title="Nebeneinander" />

    <div
        class="flex h-[calc(100dvh-3.5rem)] min-h-0 flex-col md:h-[calc(100dvh-5rem)]"
    >
        <!-- Tab bar -->
        <div
            class="flex items-center gap-1 border-b bg-muted/30 px-2 py-1"
            role="tablist"
            aria-label="Offene Seiten"
        >
            <div
                class="flex min-w-0 flex-1 [scrollbar-width:none] gap-1 overflow-x-auto"
            >
                <div
                    v-for="tab in workspace.tabs"
                    :key="tab.key"
                    data-workspace-tab
                    role="tab"
                    tabindex="0"
                    :aria-selected="columnOf(tab.key) === workspace.focus"
                    class="group flex h-11 max-w-56 min-w-28 shrink-0 cursor-pointer touch-pan-y items-center gap-1.5 rounded-lg border pr-1 pl-3 text-sm select-none md:h-9"
                    :class="[
                        columnOf(tab.key) === workspace.focus
                            ? 'border-amber-500/60 bg-background font-medium shadow-sm'
                            : columnOf(tab.key) !== -1
                              ? 'border-border bg-background'
                              : 'border-transparent text-muted-foreground hover:bg-accent',
                        drag?.key === tab.key && drag.moved
                            ? 'opacity-70 ring-2 ring-amber-500'
                            : '',
                    ]"
                    :title="labelOf(tab.title, tab.url)"
                    @pointerdown="onTabDown($event, tab.key)"
                    @pointermove="onTabMove"
                    @pointerup="onTabUp"
                    @pointercancel="onTabUp"
                    @click="select(tab.key)"
                    @keydown.enter="select(tab.key)"
                >
                    <span
                        v-if="columnOf(tab.key) !== -1 && limit > 1"
                        class="text-[10px] text-muted-foreground tabular-nums"
                        :aria-label="`Spalte ${columnOf(tab.key) + 1}`"
                        >{{ columnOf(tab.key) + 1 }}</span
                    >
                    <span class="min-w-0 flex-1 truncate">{{
                        labelOf(tab.title, tab.url)
                    }}</span>
                    <button
                        type="button"
                        class="inline-flex size-8 shrink-0 items-center justify-center rounded-md text-muted-foreground hover:bg-accent hover:text-foreground md:size-6"
                        :aria-label="`${labelOf(tab.title, tab.url)} schließen`"
                        @pointerdown.stop
                        @click.stop="remove(tab.key)"
                    >
                        <X class="size-3.5" />
                    </button>
                </div>
            </div>

            <Button
                v-if="
                    limit > 1 &&
                    workspace.columns.length < limit &&
                    workspace.tabs.length > 0
                "
                variant="ghost"
                size="icon"
                class="size-11 shrink-0 md:size-9"
                title="Weitere Spalte"
                aria-label="Weitere Spalte"
                @click="newColumn"
            >
                <Columns2 class="size-5" />
            </Button>
            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <Button
                        variant="ghost"
                        size="icon"
                        class="size-11 shrink-0 md:size-9"
                        title="Neuer Tab"
                        aria-label="Neuer Tab"
                        data-action="new-tab"
                    >
                        <Plus class="size-5" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="min-w-52">
                    <DropdownMenuItem
                        class="py-2.5"
                        data-new-tab="folders"
                        @select="open(notesIndex().url, 'Notizen')"
                    >
                        <FolderTree /> Ordner und Notizen
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        class="py-2.5"
                        @select="open(calendar().url, 'Kalender')"
                    >
                        <CalendarDays /> Kalender
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        class="py-2.5"
                        @select="open(galaxy().url, 'Galaxie')"
                    >
                        <Orbit /> Galaxie
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </div>

        <!-- Columns -->
        <div
            v-if="visible.length"
            class="grid min-h-0 flex-1 divide-x"
            :style="{
                gridTemplateColumns: `repeat(${visible.length}, minmax(0, 1fr))`,
            }"
        >
            <section
                v-for="column in visible"
                :key="column.key"
                class="flex min-h-0 min-w-0 flex-col"
                :class="
                    column.index === workspace.focus && visible.length > 1
                        ? 'bg-amber-500/5'
                        : ''
                "
                :aria-label="`Spalte ${column.index + 1}: ${labelOf(column.tab!.title, column.tab!.url)}`"
            >
                <div
                    v-if="visible.length > 1"
                    class="flex h-8 items-center gap-2 border-b px-3 text-xs text-muted-foreground"
                    :class="
                        column.index === workspace.focus
                            ? 'border-b-amber-500/60 text-foreground'
                            : ''
                    "
                    @click="workspace.focus = column.index"
                >
                    <span class="min-w-0 flex-1 truncate">{{
                        labelOf(column.tab!.title, column.tab!.url)
                    }}</span>
                    <button
                        type="button"
                        class="inline-flex size-7 items-center justify-center rounded hover:bg-accent"
                        title="Spalte schließen (Tab bleibt offen)"
                        aria-label="Spalte schließen"
                        @click.stop="hideColumn(column.index)"
                    >
                        <PanelRightClose class="size-4" />
                    </button>
                </div>
                <iframe
                    :data-tab="column.key"
                    :src="source(column.key, column.tab!.url)"
                    :title="labelOf(column.tab!.title, column.tab!.url)"
                    class="min-h-0 w-full flex-1 border-0 bg-background"
                />
            </section>
        </div>

        <div v-else class="mx-auto w-full max-w-xl px-4 py-10">
            <Heading
                title="Nebeneinander"
                description="Mehrere Notizen, Ordner, den Kalender oder die Galaxie gleichzeitig offen haben."
                help="nebeneinander"
            />
            <p class="text-sm text-muted-foreground">
                Öffne oben mit <strong>+</strong> einen Tab – oder halte überall
                in Notes <kbd class="rounded border px-1">Strg</kbd> gedrückt
                und klicke auf eine Notiz oder einen Ordner.
            </p>
            <Button
                class="mt-6 h-11"
                @click="open(notesIndex().url, 'Notizen')"
            >
                <FolderTree class="size-4" /> Ordner und Notizen öffnen
            </Button>
        </div>
    </div>
</template>

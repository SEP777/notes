<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import {
    ArrowDownUp,
    BookOpen,
    CalendarDays,
    Compass,
    Download,
    FileText,
    Folder,
    Home,
    Inbox,
    LayoutDashboard,
    Orbit,
    PenLine,
    Presentation,
    Puzzle,
    Search,
    Settings,
    Shapes,
    Sparkles,
    Users,
    Wrench,
} from '@lucide/vue';
import type { Component } from 'vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { runCommand } from '@/lib/remoteCommands';
import { isPaletteKey, paletteOpen, togglePalette } from '@/lib/commandPalette';
import { requestTour } from '@/lib/tour';
import { calendar, galaxy, galaxyBoard, palette, workspace } from '@/routes';
import { addonStore, system, types as adminTypes, users } from '@/routes/admin';
import { index as ownTypes } from '@/routes/note-types';
import { show as showBoard } from '@/routes/boards';
import { show as connector } from '@/routes/connector';
import { show as showFolder } from '@/routes/folders';
import { index as helpIndex } from '@/routes/help';
import {
    index as notesIndex,
    show as showNote,
    store as storeNote,
} from '@/routes/notes';
import { edit as profile } from '@/routes/profile';
import { index as transferIndex } from '@/routes/transfer';

type Item = {
    key: string;
    label: string;
    hint?: string;
    icon: Component;
    run: () => void;
    /** Where the galaxy flies to (→ while the galaxy is open). */
    star?: { type: 'note' | 'folder'; id: number };
};

const page = usePage();
const query = ref('');
const active = ref(0);
const found = ref<{
    notes: Array<{ id: number; title: string }>;
    folders: Array<{ id: number; name: string }>;
    boards: Array<{ id: number; name: string }>;
}>({ notes: [], folders: [], boards: [] });

const go = (url: string) => () => router.visit(url);
const commands = computed<Item[]>(() => [
    {
        key: 'new',
        label: 'Neue Notiz',
        hint: 'oberste Ebene',
        icon: PenLine,
        run: () => router.post(storeNote().url, { folder_id: null }),
    },
    {
        key: 'inbox',
        label: 'Schnellnotiz in den Eingang',
        icon: Inbox,
        run: () => router.post(storeNote().url, { inbox: true }),
    },
    {
        key: 'home',
        label: 'Startseite (alle Notizen)',
        icon: Home,
        run: go(notesIndex().url),
    },
    { key: 'galaxy', label: 'Galaxie', icon: Sparkles, run: go(galaxy().url) },
    {
        key: 'calendar',
        label: 'Kalender',
        icon: CalendarDays,
        run: go(calendar().url),
    },
    {
        key: 'workspace',
        label: 'Übersicht (Raster mit Notizen, Kalender …)',
        icon: LayoutDashboard,
        run: go(workspace().url),
    },
    {
        key: 'galaxy-board',
        label: 'Galaxie-Pinwand',
        icon: Orbit,
        run: go(galaxyBoard().url),
    },
    {
        key: 'tour',
        label: 'Geführte Tour',
        icon: Compass,
        run: requestTour,
    },
    {
        key: 'help',
        label: 'Anleitung',
        icon: BookOpen,
        run: go(helpIndex().url),
    },
    {
        key: 'transfer',
        label: 'Import & Export',
        icon: ArrowDownUp,
        run: go(transferIndex().url),
    },
    {
        key: 'profile',
        label: 'Einstellungen',
        icon: Settings,
        run: go(profile().url),
    },
    {
        key: 'own-types',
        label: 'Eigene Typen',
        icon: Shapes,
        run: go(ownTypes().url),
    },
    {
        key: 'claude',
        label: 'Claude verbinden',
        icon: Sparkles,
        run: go(connector().url),
    },
    ...(page.props.auth?.user?.is_admin
        ? [
              {
                  key: 'system',
                  label: 'System & Updates',
                  icon: Wrench,
                  run: go(system().url),
              },
              {
                  key: 'users',
                  label: 'Benutzer verwalten',
                  icon: Users,
                  run: go(users().url),
              },
              {
                  key: 'admin-types',
                  label: 'Notiz-Typen verwalten',
                  icon: Shapes,
                  run: go(adminTypes().url),
              },
              {
                  key: 'addon-store',
                  label: 'Addon-Store',
                  icon: Download,
                  run: go(addonStore().url),
              },
          ]
        : []),
    // Commands of switched-on addons (slot "palette").
    ...(page.props.addonSlots?.palette ?? [])
        .filter((entry) => entry.href && entry.label)
        .map((entry, i) => ({
            key: `addon-${entry.addon}-${i}`,
            label: entry.label!,
            icon: Puzzle,
            run: go(entry.href!),
        })),
]);

const items = computed<Item[]>(() => {
    const t = query.value.trim().toLocaleLowerCase('de-DE');
    const cmds = commands.value.filter(
        (c) => !t || c.label.toLocaleLowerCase('de-DE').includes(t),
    );

    return [
        ...found.value.notes.map((n) => ({
            key: `n${n.id}`,
            label: n.title,
            hint: 'Notiz',
            icon: FileText,
            run: go(showNote(n.id).url),
            star: { type: 'note' as const, id: n.id },
        })),
        ...found.value.folders.map((f) => ({
            key: `f${f.id}`,
            label: f.name,
            hint: 'Ordner',
            icon: Folder,
            run: go(showFolder(f.id).url),
            star: { type: 'folder' as const, id: f.id },
        })),
        ...found.value.boards.map((b) => ({
            key: `b${b.id}`,
            label: b.name,
            hint: 'Pinwand',
            icon: Presentation,
            run: go(showBoard(b.id).url),
        })),
        ...cmds,
        ...(t
            ? [
                  {
                      key: 'search',
                      label: `In allen Notizen nach „${query.value.trim()}“ suchen`,
                      icon: Search,
                      run: go(
                          notesIndex({ query: { q: query.value.trim() } }).url,
                      ),
                  },
              ]
            : []),
    ];
});

let timer: ReturnType<typeof setTimeout> | undefined;
watch(query, (q) => {
    active.value = 0;
    clearTimeout(timer);
    timer = setTimeout(async () => {
        try {
            const res = await fetch(palette({ query: { q: q.trim() } }).url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (res.ok && q === query.value) {
                found.value = await res.json();
            }
        } catch {
            // Offline: commands still work.
        }
    }, 120);
});
watch(paletteOpen, (open) => {
    if (open) {
        query.value = '';
        active.value = 0;
        found.value = { notes: [], folders: [], boards: [] };
    }
});

function choose(item: Item | undefined, inGalaxy = false) {
    if (!item) {
        return;
    }
    paletteOpen.value = false;
    // Galaxy open: fly to the star instead of leaving the page.
    if (inGalaxy && item.star) {
        runCommand({
            action: 'show',
            type: item.star.type,
            target_id: item.star.id,
            text: null,
        });

        return;
    }
    item.run();
}

function onKey(event: KeyboardEvent) {
    const count = items.value.length;
    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        if (count) {
            active.value =
                (active.value + (event.key === 'ArrowDown' ? 1 : -1) + count) %
                count;
            document
                .getElementById(`palette-${items.value[active.value].key}`)
                ?.scrollIntoView({ block: 'nearest' });
        }
    } else if (event.key === 'Enter') {
        event.preventDefault();
        choose(items.value[active.value]);
    } else if (
        event.key === 'ArrowRight' &&
        items.value[active.value] &&
        // only at the end of the text, so the caret can still move inside it
        (event.target as HTMLInputElement).selectionStart === query.value.length
    ) {
        event.preventDefault();
        choose(items.value[active.value], page.url.startsWith('/galaxie'));
    }
}

// Ctrl+K / Cmd+K anywhere opens (and closes) the palette – captured first,
// so no page, editor or browser shortcut gets it instead.
function onGlobalKey(event: KeyboardEvent) {
    if (isPaletteKey(event)) {
        event.preventDefault();
        event.stopPropagation();
        togglePalette();
    }
}
onMounted(() => window.addEventListener('keydown', onGlobalKey, true));
onBeforeUnmount(() => window.removeEventListener('keydown', onGlobalKey, true));
</script>

<template>
    <Dialog v-model:open="paletteOpen">
        <DialogContent
            class="top-[12vh] translate-y-0 gap-0 overflow-hidden p-0 sm:max-w-lg"
            data-command-palette
        >
            <DialogTitle class="sr-only">Befehle und Suche</DialogTitle>
            <DialogDescription class="sr-only">
                Tippen zum Suchen, Pfeiltasten zum Auswählen, Enter zum Öffnen.
            </DialogDescription>
            <div class="flex items-center gap-2 border-b px-3">
                <Search class="size-4 shrink-0 text-muted-foreground" />
                <input
                    v-model="query"
                    type="text"
                    autofocus
                    role="combobox"
                    aria-expanded="true"
                    aria-controls="palette-list"
                    :aria-activedescendant="
                        items[active]
                            ? `palette-${items[active].key}`
                            : undefined
                    "
                    placeholder="Notiz, Ordner oder Befehl …"
                    class="h-12 w-full bg-transparent text-base outline-none placeholder:text-muted-foreground"
                    @keydown="onKey"
                />
            </div>
            <ul
                id="palette-list"
                role="listbox"
                aria-label="Treffer"
                class="max-h-[60vh] overflow-y-auto p-1"
            >
                <li
                    v-for="(item, i) in items"
                    :id="`palette-${item.key}`"
                    :key="item.key"
                    role="option"
                    :aria-selected="i === active"
                >
                    <button
                        type="button"
                        class="flex min-h-11 w-full items-center gap-3 rounded-lg px-3 text-left text-sm"
                        :class="
                            i === active ? 'bg-accent' : 'hover:bg-accent/60'
                        "
                        @mousemove="active = i"
                        @click="choose(item)"
                    >
                        <component
                            :is="item.icon"
                            class="size-4 shrink-0 text-muted-foreground"
                        />
                        <span class="min-w-0 flex-1 truncate">{{
                            item.label
                        }}</span>
                        <span
                            v-if="item.hint"
                            class="shrink-0 text-xs text-muted-foreground"
                            >{{ item.hint }}</span
                        >
                    </button>
                </li>
                <li
                    v-if="!items.length"
                    class="px-3 py-6 text-center text-sm text-muted-foreground"
                >
                    Nichts gefunden.
                </li>
            </ul>
            <p
                class="hidden border-t px-3 py-2 text-xs text-muted-foreground md:block"
            >
                ↑ ↓ auswählen · Enter oder → öffnen (in der Galaxie: hinfliegen)
                · Esc schließen · Strg + K öffnet die Palette überall
            </p>
        </DialogContent>
    </Dialog>
</template>

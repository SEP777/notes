<script setup lang="ts">
import { Head, Link, router, setLayoutProps, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ChevronRight,
    LayoutDashboard,
    Download,
    Ellipsis,
    FolderPlus,
    FolderUp,
    FolderX,
    LayoutTemplate,
    NotebookPen,
    Orbit,
    Pencil,
    Pin,
    PinOff,
    Presentation,
    Search,
    SquarePen,
    Trash2,
    Upload,
    X,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import BoardDialog from '@/components/boards/BoardDialog.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import FolderDialog from '@/components/notes/FolderDialog.vue';
import FolderIcon from '@/components/notes/FolderIcon.vue';
import NoteList from '@/components/notes/NoteList.vue';
import WrapFolderDialog from '@/components/notes/WrapFolderDialog.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import FolderController from '@/actions/App/Http/Controllers/Notes/FolderController';
import BoardController from '@/actions/App/Http/Controllers/Boards/BoardController';
import TransferController from '@/actions/App/Http/Controllers/Transfer/TransferController';
import { Spinner } from '@/components/ui/spinner';
import { useSidebar } from '@/components/ui/sidebar';
import { vDragMove } from '@/lib/dragMove';
import { galaxy } from '@/routes';
import { folderDropBlockers } from '@/lib/folders';
import { onAppCommand, provideViewContext } from '@/lib/remoteCommands';
import { onSwipeBack } from '@/lib/swipeBack';
import { isEmbedded, openBeside } from '@/lib/workspace';
import { destroy as destroyFolder, show as showFolder } from '@/routes/folders';
import { index as notesIndex, store as storeNote } from '@/routes/notes';
import type {
    CurrentFolder,
    FolderRef,
    FolderSummary,
    NoteListItem,
} from '@/types';

const props = defineProps<{
    folder: CurrentFolder | null;
    trail: FolderRef[];
    subfolders: FolderSummary[];
    notes: NoteListItem[];
    boards: Array<{
        id: number;
        name: string;
        notes_count: number;
        is_galaxy?: boolean;
    }>;
    search: string | null;
}>();

// Voice: „dieser Ordner“, „Neue Notiz …“ refer to the open folder.
onBeforeUnmount(
    provideViewContext(() => ({
        folder_id: props.folder?.id ?? null,
        note_id: null,
    })),
);

// Claude or a voice command changed notes or folders: show the new state.
onBeforeUnmount(
    onAppCommand((command) => {
        if (command.action !== 'changed') {
            return false;
        }
        if (
            command.text === 'deleted' &&
            command.type === 'folder' &&
            props.folder?.id === command.target_id
        ) {
            router.visit(
                props.folder.parent_id
                    ? showFolder(props.folder.parent_id)
                    : notesIndex(),
            );

            return true;
        }
        router.reload({ preserveScroll: true } as never);

        return true;
    }),
);

const boardDialog = ref(false);

const page = usePage();

setLayoutProps({
    breadcrumbs: [
        { title: 'Notizen', href: notesIndex() },
        ...props.trail.map((f) => ({ title: f.name, href: showFolder(f.id) })),
    ],
});

const pinned = computed(() => props.notes.filter((n) => n.pinned));
const others = computed(() => props.notes.filter((n) => !n.pinned));
const folderNames = computed(
    () => new Map((page.props.folders ?? []).map((f) => [f.id, f.name])),
);

const backHref = computed(() => {
    if (!props.folder) {
        return null;
    }

    return props.folder.parent_id
        ? showFolder(props.folder.parent_id)
        : notesIndex();
});
// Phone: swipe right = one folder up; at the top it opens the menu.
const { setOpenMobile } = useSidebar();
onBeforeUnmount(
    onSwipeBack(() => {
        if (!backHref.value) {
            setOpenMobile(true);

            return false;
        }
        router.visit(backHref.value);
    }),
);
/** Dropping on the back link moves an item one level up. */
const backDropKey = computed(() => props.folder?.parent_id ?? 'root');

function subfolderBlockers(id: number): Array<number | 'root'> {
    return folderDropBlockers(
        page.props.folders ?? [],
        id,
        props.folder?.id ?? null,
    );
}

const wrapDialog = ref(false);

const backLabel = computed(() =>
    props.trail.length > 1
        ? props.trail[props.trail.length - 2].name
        : 'Notizen',
);

// --- Search -------------------------------------------------------------
const query = ref(props.search ?? '');
let searchTimer: ReturnType<typeof setTimeout> | undefined;

watch(query, (value) => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        const q = value.trim();
        if (q === (props.search ?? '')) {
            return;
        }
        router.get(notesIndex(), q ? { q } : {}, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }, 300);
});

function clearSearch() {
    query.value = '';
}

// --- New note / folders -------------------------------------------------
const creating = ref(false);

function removeTemplate() {
    if (props.folder) {
        router.post(
            FolderController.template.url(props.folder.id),
            {},
            { preserveScroll: true },
        );
    }
}

function togglePin() {
    if (props.folder) {
        router.patch(
            FolderController.update.url(props.folder.id),
            {
                name: props.folder.name,
                parent_id: props.folder.parent_id,
                pinned: !props.folder.pinned,
            },
            { preserveScroll: true },
        );
    }
}

function newNote() {
    router.post(
        storeNote(),
        { folder_id: props.folder?.id ?? null },
        {
            onStart: () => (creating.value = true),
            onFinish: () => (creating.value = false),
        },
    );
}

const folderDialog = ref(false);
const renaming = ref(false);

function openNewFolder() {
    renaming.value = false;
    folderDialog.value = true;
}

function openRename() {
    renaming.value = true;
    folderDialog.value = true;
}

const confirmDelete = ref(false);
const confirmDeleteAll = ref(false);
const deleting = ref(false);

function deleteFolder(withSubfolders = false) {
    if (!props.folder) {
        return;
    }
    router.delete(destroyFolder(props.folder.id), {
        data: withSubfolders ? { with_subfolders: 1 } : {},
        onStart: () => (deleting.value = true),
        onFinish: () => {
            deleting.value = false;
            confirmDelete.value = false;
            confirmDeleteAll.value = false;
        },
    });
}

/** Pin or unpin a subfolder from the list (the folder itself stays where it is). */
function toggleSubfolderPin(sub: FolderSummary) {
    router.patch(
        FolderController.update.url(sub.id),
        {
            name: sub.name,
            parent_id: props.folder?.id ?? null,
            pinned: !sub.pinned,
        },
        { preserveScroll: true },
    );
}

const title = computed(() =>
    props.search ? 'Suche' : (props.folder?.name ?? 'Notizen'),
);
const isEmpty = computed(
    () =>
        props.subfolders.length === 0 &&
        props.notes.length === 0 &&
        props.boards.length === 0,
);
</script>

<template>
    <Head :title="title" />

    <div
        class="mx-auto flex w-full max-w-3xl flex-col gap-5 p-4 pb-28 md:p-6 md:pb-28"
    >
        <!-- Heading with back link and folder actions -->
        <div class="flex flex-col gap-1">
            <div v-if="!search" class="flex items-center gap-3">
                <Link
                    v-if="backHref"
                    :href="backHref"
                    :data-drop-folder="backDropKey"
                    :data-drop-label="backLabel"
                    class="-ml-1 flex w-fit items-center gap-1 rounded-md py-1 pr-2 text-sm text-amber-700 hover:underline dark:text-amber-400"
                >
                    <ArrowLeft class="size-4" />
                    {{ backLabel }}
                </Link>
                <!-- The galaxy flies there – through wormholes if the folder is deep. -->
                <Link
                    :href="
                        galaxy(
                            folder
                                ? { query: { zeige: `folder-${folder.id}` } }
                                : undefined,
                        )
                    "
                    data-action="show-in-galaxy"
                    class="flex w-fit items-center gap-1 rounded-md py-1 pr-2 text-sm text-amber-700 hover:underline dark:text-amber-400"
                >
                    <Orbit class="size-4" />
                    In Galaxie anzeigen
                </Link>
            </div>
            <div class="flex items-center gap-2">
                <FolderIcon
                    v-if="folder && !search"
                    :color="folder.color"
                    open
                    class="size-7 shrink-0"
                />
                <h1
                    class="min-w-0 flex-1 truncate font-display text-3xl font-semibold tracking-tight"
                    :title="
                        folder && !search
                            ? 'Doppelklick: umbenennen'
                            : undefined
                    "
                    @dblclick="folder && !search && openRename()"
                >
                    {{ title }}
                </h1>
                <Button
                    v-if="folder && !search"
                    variant="ghost"
                    size="icon"
                    class="size-11 shrink-0 md:size-9"
                    :class="folder.pinned ? 'text-amber-600' : ''"
                    :aria-label="
                        folder.pinned ? 'Nicht mehr anheften' : 'Anheften'
                    "
                    :title="folder.pinned ? 'Nicht mehr anheften' : 'Anheften'"
                    data-action="pin-folder"
                    @click="togglePin"
                >
                    <PinOff v-if="folder.pinned" class="size-5" />
                    <Pin v-else class="size-5" />
                </Button>
                <Button
                    v-if="!search"
                    variant="ghost"
                    size="icon"
                    class="size-11 shrink-0 md:size-9"
                    :aria-label="
                        folder ? 'Unterordner anlegen' : 'Neuer Ordner'
                    "
                    :title="folder ? 'Unterordner anlegen' : 'Neuer Ordner'"
                    @click="openNewFolder"
                >
                    <FolderPlus class="size-5" />
                </Button>
                <!-- In a folder on phones this sits in the "…" menu (room for the name) -->
                <Button
                    v-if="!search"
                    variant="ghost"
                    size="icon"
                    class="size-11 shrink-0 md:flex md:size-9"
                    :class="folder ? 'hidden' : ''"
                    aria-label="Neue Pinwand"
                    title="Neue Pinwand"
                    @click="boardDialog = true"
                >
                    <Presentation class="size-5" />
                </Button>
                <Button
                    v-if="folder && !search"
                    variant="ghost"
                    size="icon"
                    class="hidden size-11 shrink-0 md:flex md:size-9"
                    aria-label="Überordner erstellen"
                    title="Überordner erstellen"
                    @click="wrapDialog = true"
                >
                    <FolderUp class="size-5" />
                </Button>
                <DropdownMenu v-if="folder && !search">
                    <DropdownMenuTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="size-11 shrink-0 md:size-9"
                            aria-label="Ordner-Aktionen"
                        >
                            <Ellipsis class="size-5" />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" class="min-w-52">
                        <DropdownMenuItem
                            class="py-2.5"
                            data-action="open-beside"
                            @select="openBeside(notesIndex().url, 'Notizen')"
                        >
                            <LayoutDashboard /> In die Übersicht
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            class="py-2.5"
                            data-action="toggle-pin"
                            @select="togglePin"
                        >
                            <PinOff v-if="folder.pinned" />
                            <Pin v-else />
                            {{
                                folder.pinned
                                    ? 'Nicht mehr anheften'
                                    : 'Anheften'
                            }}
                        </DropdownMenuItem>
                        <DropdownMenuItem class="py-2.5" @select="openRename">
                            <Pencil /> Name und Farbe
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            class="py-2.5"
                            @select="openNewFolder"
                        >
                            <FolderPlus /> Unterordner anlegen
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            class="py-2.5"
                            @select="wrapDialog = true"
                        >
                            <FolderUp /> Überordner erstellen
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            class="py-2.5"
                            @select="boardDialog = true"
                        >
                            <Presentation /> Neue Pinwand
                        </DropdownMenuItem>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem as-child class="py-2.5">
                            <a
                                :href="
                                    TransferController.export.url({
                                        query: { folder: folder.id },
                                    })
                                "
                                download
                            >
                                <Download /> Ordner exportieren
                            </a>
                        </DropdownMenuItem>
                        <DropdownMenuItem as-child class="py-2.5">
                            <Link
                                :href="
                                    TransferController.index({
                                        query: { folder: folder.id },
                                    })
                                "
                            >
                                <Upload /> Hierher importieren
                            </Link>
                        </DropdownMenuItem>
                        <template v-if="folder.has_template">
                            <DropdownMenuSeparator />
                            <DropdownMenuItem
                                class="py-2.5"
                                data-action="remove-template"
                                @select="removeTemplate"
                            >
                                <LayoutTemplate /> Vorlage entfernen
                            </DropdownMenuItem>
                        </template>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem
                            class="py-2.5 text-destructive focus:text-destructive"
                            @select="confirmDelete = true"
                        >
                            <Trash2 class="text-destructive" /> Ordner löschen
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            class="py-2.5 text-destructive focus:text-destructive"
                            data-action="delete-with-subfolders"
                            @select="confirmDeleteAll = true"
                        >
                            <FolderX class="text-destructive" /> Ordner inkl.
                            Unterordner löschen
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </div>

        <!-- Search -->
        <div class="relative" data-tour="search">
            <Search
                class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
            />
            <input
                v-model="query"
                type="search"
                enterkeyhint="search"
                placeholder="In allen Notizen suchen"
                aria-label="In allen Notizen suchen"
                class="h-11 w-full rounded-xl border bg-muted/50 pr-10 pl-9 text-base outline-none placeholder:text-muted-foreground focus:border-ring focus:bg-background focus:ring-2 focus:ring-ring/30 md:text-sm [&::-webkit-search-cancel-button]:hidden"
            />
            <button
                v-if="query"
                type="button"
                class="absolute top-1/2 right-1.5 flex size-8 -translate-y-1/2 items-center justify-center rounded-md text-muted-foreground hover:bg-accent"
                aria-label="Suche leeren"
                @click="clearSearch"
            >
                <X class="size-4" />
            </button>
        </div>

        <!-- Search results -->
        <template v-if="search">
            <p class="text-sm text-muted-foreground">
                {{ notes.length }}
                Treffer für „{{ search }}“
            </p>
            <NoteList
                v-if="notes.length"
                :notes="notes"
                :folder-names="folderNames"
            />
        </template>

        <template v-else>
            <!-- Folders -->
            <section
                v-if="subfolders.length"
                class="grid gap-2"
                data-tour="folders"
            >
                <h2
                    class="px-1 text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                >
                    Ordner
                </h2>
                <ul class="divide-y overflow-hidden rounded-xl border bg-card">
                    <li
                        v-for="sub in subfolders"
                        :key="sub.id"
                        class="flex items-center"
                    >
                        <Link
                            v-drag-move="{
                                type: 'folder',
                                id: sub.id,
                                label: sub.name,
                                invalid: subfolderBlockers(sub.id),
                            }"
                            :data-drop-folder="sub.id"
                            :data-drop-label="sub.name"
                            :href="showFolder(sub.id)"
                            class="flex min-h-14 min-w-0 flex-1 items-center gap-3 py-2 pl-4 transition-colors hover:bg-accent/60 focus-visible:bg-accent focus-visible:outline-none active:bg-accent"
                        >
                            <FolderIcon
                                :color="sub.color"
                                class="size-5 shrink-0"
                            />
                            <span class="min-w-0 flex-1 truncate font-medium">{{
                                sub.name
                            }}</span>
                            <span
                                class="text-sm text-muted-foreground tabular-nums"
                                >{{ sub.notes_count }}</span
                            >
                            <ChevronRight
                                class="size-4 shrink-0 text-muted-foreground"
                            />
                        </Link>
                        <button
                            type="button"
                            class="mr-1 flex size-11 shrink-0 items-center justify-center rounded-md hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            :class="
                                sub.pinned
                                    ? 'text-amber-600'
                                    : 'text-muted-foreground'
                            "
                            :aria-label="
                                sub.pinned
                                    ? `${sub.name} nicht mehr anheften`
                                    : `${sub.name} anheften`
                            "
                            data-action="pin-subfolder"
                            @click="toggleSubfolderPin(sub)"
                        >
                            <PinOff v-if="sub.pinned" class="size-4" />
                            <Pin v-else class="size-4" />
                        </button>
                    </li>
                </ul>
            </section>

            <!-- Pinboards -->
            <section v-if="boards.length" class="grid gap-2">
                <h2
                    class="px-1 text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                >
                    Pinwände
                </h2>
                <ul class="divide-y overflow-hidden rounded-xl border bg-card">
                    <li v-for="b in boards" :key="b.id">
                        <Link
                            :href="BoardController.show(b.id)"
                            class="flex min-h-14 items-center gap-3 px-4 py-2 transition-colors hover:bg-accent/60 focus-visible:bg-accent focus-visible:outline-none active:bg-accent"
                        >
                            <Orbit
                                v-if="b.is_galaxy"
                                class="size-5 shrink-0 text-violet-600 dark:text-violet-400"
                            />
                            <Presentation
                                v-else
                                class="size-5 shrink-0 text-red-600 dark:text-red-400"
                            />
                            <span class="min-w-0 flex-1 truncate font-medium">{{
                                b.name
                            }}</span>
                            <span
                                class="text-sm text-muted-foreground tabular-nums"
                                >{{ b.notes_count }}</span
                            >
                            <ChevronRight
                                class="size-4 shrink-0 text-muted-foreground"
                            />
                        </Link>
                    </li>
                </ul>
            </section>

            <!-- Notes -->
            <section v-if="pinned.length" class="grid gap-2" data-tour="notes">
                <h2
                    class="px-1 text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                >
                    Angeheftet
                </h2>
                <NoteList :notes="pinned" />
            </section>

            <section v-if="others.length" class="grid gap-2" data-tour="notes">
                <h2
                    class="px-1 text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                >
                    {{ folder ? 'Notizen' : 'Ohne Ordner' }}
                </h2>
                <NoteList :notes="others" />
            </section>

            <p
                v-if="!isEmpty && (subfolders.length || folder)"
                class="px-1 text-xs text-muted-foreground"
            >
                Tipp: Notizen und Ordner lassen sich verschieben – am Handy
                gedrückt halten und ziehen, am Rechner einfach ziehen.
            </p>

            <!-- Empty state -->
            <div
                v-if="isEmpty"
                class="flex flex-col items-center gap-4 rounded-xl border border-dashed p-8 text-center"
            >
                <span
                    class="flex size-14 items-center justify-center rounded-full bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400"
                >
                    <NotebookPen class="size-7" />
                </span>
                <div class="grid gap-1">
                    <h2 class="font-medium">
                        {{
                            folder
                                ? 'Dieser Ordner ist leer'
                                : 'Noch keine Notizen'
                        }}
                    </h2>
                    <p class="max-w-sm text-sm text-muted-foreground">
                        Schreib einfach los. Die erste Zeile wird zum Titel,
                        gespeichert wird automatisch.
                    </p>
                </div>
                <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row">
                    <Button size="lg" :disabled="creating" @click="newNote">
                        <Spinner v-if="creating" />
                        <SquarePen v-else />
                        Neue Notiz
                    </Button>
                    <Button size="lg" variant="outline" @click="openNewFolder">
                        <FolderPlus />
                        {{ folder ? 'Unterordner' : 'Neuer Ordner' }}
                    </Button>
                </div>
            </div>
        </template>
    </div>

    <!-- Floating "new note" button, thumb-reachable on phones -->
    <button
        v-if="!isEmpty || search"
        type="button"
        class="new-note-fab fixed right-4 bottom-[calc(1rem+env(safe-area-inset-bottom))] z-20 flex h-14 items-center gap-2 rounded-full bg-amber-500 px-5 font-medium text-zinc-950 shadow-lg shadow-amber-900/20 transition hover:bg-amber-400 focus-visible:ring-4 focus-visible:ring-amber-500/40 focus-visible:outline-none active:scale-95 disabled:opacity-70 md:right-8 md:bottom-8"
        :class="
            isEmbedded ? '!right-3 !bottom-3 size-11 justify-center !px-0' : ''
        "
        :disabled="creating"
        :aria-label="isEmbedded ? 'Neue Notiz' : undefined"
        @click="newNote"
    >
        <Spinner v-if="creating" />
        <SquarePen v-else class="size-5" />
        <!-- In a field of the overview just the icon: room for the list. -->
        <template v-if="!isEmbedded">Neue Notiz</template>
    </button>

    <FolderDialog
        v-model:open="folderDialog"
        :folder="renaming ? folder : null"
        :parent="renaming ? null : folder"
    />

    <BoardDialog
        v-model:open="boardDialog"
        :board="null"
        :folder="folder ? { id: folder.id, name: folder.name } : null"
    />

    <WrapFolderDialog
        v-if="folder"
        v-model:open="wrapDialog"
        :item="{ type: 'folder', id: folder.id, name: folder.name }"
    />

    <ConfirmDialog
        v-if="folder"
        v-model:open="confirmDelete"
        :title="`Ordner „${folder.name}“ löschen?`"
        description="Notizen und Unterordner gehen nicht verloren: Sie wandern eine Ebene nach oben."
        confirm-label="Ordner löschen"
        :processing="deleting"
        @confirm="deleteFolder(false)"
    />
    <ConfirmDialog
        v-if="folder"
        v-model:open="confirmDeleteAll"
        :title="`Ordner „${folder.name}“ samt Unterordnern löschen?`"
        description="Der Ordner und alle seine Unterordner werden gelöscht. Die Notizen und Pinwände darin gehen nicht verloren: Sie wandern in den Ordner darüber."
        confirm-label="Alles löschen"
        :processing="deleting"
        @confirm="deleteFolder(true)"
    />
</template>

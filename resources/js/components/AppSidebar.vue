<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowDownUp,
    BookOpen,
    CalendarClock,
    CalendarDays,
    ChevronRight,
    LayoutDashboard,
    Command,
    Compass,
    FolderPlus,
    FolderTree,
    Mail,
    NotebookText,
    Orbit,
    Presentation,
    Puzzle,
    Settings2,
    UserRound,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavUser from '@/components/NavUser.vue';
import FolderDialog from '@/components/notes/FolderDialog.vue';
import FolderIcon from '@/components/notes/FolderIcon.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { paletteOpen } from '@/lib/commandPalette';
import { requestTour } from '@/lib/tour';
import { vDragMove } from '@/lib/dragMove';
import { CORE_ENTRIES, addonKey, sortEntries } from '@/lib/sidebarOrder';
import { folderDropBlockers } from '@/lib/folders';
import { calendar, galaxy, workspace } from '@/routes';
import { system } from '@/routes/admin';
import { show as showBoard } from '@/routes/boards';
import { show as showFolder } from '@/routes/folders';
import { index as helpIndex } from '@/routes/help';
import { index as transferIndex } from '@/routes/transfer';
import { index as notesIndex, show as showNote } from '@/routes/notes';

const page = usePage();
const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
const { setOpenMobile } = useSidebar();

const pinned = computed(() => page.props.pinned ?? { folders: [], notes: [] });
const recent = computed(() => page.props.recent ?? []);
const addonLinks = computed(() =>
    (page.props.addonSlots?.sidebar ?? []).filter((entry) => entry.href),
);

// Own order (Darstellung); "folders" is special, the others are plain links.
const entries = computed(() => {
    const links: Record<string, { href: string; icon: typeof Orbit }> = {
        galaxy: { href: galaxy().url, icon: Orbit },
        calendar: { href: calendar().url, icon: CalendarDays },
        workspace: { href: workspace().url, icon: LayoutDashboard },
    };
    const all = [
        ...CORE_ENTRIES.map((e) => ({
            ...e,
            addon: false,
            href: links[e.key]?.href as string | undefined,
            icon: links[e.key]?.icon ?? Puzzle,
        })),
        ...addonLinks.value.map((e) => ({
            key: addonKey(e.addon, e.href!),
            label: e.label,
            addon: true,
            href: e.href as string | undefined,
            icon: Puzzle,
        })),
    ];

    return sortEntries(all, page.props.sidebarOrder ?? []);
});

/** Small symbol for typed notes (as in NoteList). */
const typeIcons: Record<string, typeof NotebookText> = {
    person: UserRound,
    event: CalendarClock,
    email: Mail,
};

/** The folder that is open right now (folder page or a note inside it). */
const activeFolderId = computed<number | null>(() => {
    const props = page.props as Record<string, unknown>;
    const folder = props.folder as { id: number } | null | undefined;
    if (folder) {
        return folder.id;
    }
    const note = props.note as { folder_id: number | null } | undefined;

    return note?.folder_id ?? null;
});

const activeNoteId = computed<number | null>(() => {
    const note = (page.props as Record<string, unknown>).note as
        | { id: number }
        | undefined;

    return note?.id ?? null;
});

const blockers = (folderId: number) => {
    const folders = page.props.folders ?? [];

    return folderDropBlockers(
        folders,
        folderId,
        folders.find((f) => f.id === folderId)?.parent_id ?? null,
    );
};

// "Ordner" expands to the pinned items; remembered per device (comfort only).
const PINNED_OPEN = 'notes.sidebar.pinnedOpen';
const pinnedOpen = ref(true);
try {
    pinnedOpen.value = localStorage.getItem(PINNED_OPEN) !== '0';
} catch {
    // storage blocked: stays open
}
watch(pinnedOpen, (open) => {
    try {
        localStorage.setItem(PINNED_OPEN, open ? '1' : '0');
    } catch {
        // only a convenience
    }
});

const isAdmin = computed(() => Boolean(page.props.auth?.user?.is_admin));
const showFolderDialog = ref(false);

// On phones the sidebar is a sheet: close it once a link was tapped.
const stop = router.on('navigate', () => setOpenMobile(false));
onBeforeUnmount(stop);

// On phones the sidebar is a sheet: close it so the palette is in front.
function openPalette() {
    setOpenMobile(false);
    paletteOpen.value = true;
}

function openTour() {
    setOpenMobile(false);
    requestTour();
}

const iconButton =
    'flex size-11 shrink-0 items-center justify-center rounded-md text-muted-foreground hover:bg-sidebar-accent hover:text-sidebar-accent-foreground focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-none md:size-8 group-data-[collapsible=icon]:hidden';
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="notesIndex()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <SidebarGroup class="px-2 py-0">
                <SidebarMenu>
                    <template v-for="entry in entries" :key="entry.key">
                        <SidebarMenuItem v-if="entry.key === 'folders'">
                            <div class="flex items-center">
                                <SidebarMenuButton
                                    as-child
                                    :is-active="isCurrentUrl(notesIndex())"
                                    tooltip="Ordner"
                                    class="h-10 min-w-0 flex-1"
                                >
                                    <Link
                                        :href="notesIndex()"
                                        data-drop-folder="root"
                                        data-drop-label="Notizen"
                                    >
                                        <FolderTree />
                                        <span>Ordner</span>
                                    </Link>
                                </SidebarMenuButton>
                                <button
                                    type="button"
                                    :class="iconButton"
                                    title="Neuer Ordner"
                                    aria-label="Neuer Ordner"
                                    @click="showFolderDialog = true"
                                >
                                    <FolderPlus class="size-4" />
                                </button>
                                <button
                                    type="button"
                                    :class="iconButton"
                                    :title="
                                        pinnedOpen
                                            ? 'Angeheftete zuklappen'
                                            : 'Angeheftete aufklappen'
                                    "
                                    :aria-label="
                                        pinnedOpen
                                            ? 'Angeheftete zuklappen'
                                            : 'Angeheftete aufklappen'
                                    "
                                    :aria-expanded="pinnedOpen"
                                    aria-controls="sidebar-pinned"
                                    data-action="toggle-pinned"
                                    @click="pinnedOpen = !pinnedOpen"
                                >
                                    <ChevronRight
                                        class="size-4 transition-transform motion-reduce:transition-none"
                                        :class="pinnedOpen ? 'rotate-90' : ''"
                                    />
                                </button>
                            </div>
                            <div
                                v-if="pinnedOpen"
                                id="sidebar-pinned"
                                class="group-data-[collapsible=icon]:hidden"
                            >
                                <SidebarMenuSub
                                    v-if="
                                        pinned.folders.length ||
                                        pinned.notes.length
                                    "
                                    class="mr-0 pr-0"
                                    aria-label="Angeheftet"
                                >
                                    <SidebarMenuSubItem
                                        v-for="folder in pinned.folders"
                                        :key="`f${folder.id}`"
                                    >
                                        <SidebarMenuSubButton
                                            as-child
                                            :is-active="
                                                activeFolderId === folder.id
                                            "
                                            class="h-11 md:h-9"
                                        >
                                            <Link
                                                v-drag-move="{
                                                    type: 'folder',
                                                    id: folder.id,
                                                    label: folder.name,
                                                    invalid: blockers(
                                                        folder.id,
                                                    ),
                                                }"
                                                :href="showFolder(folder.id)"
                                                :data-drop-folder="folder.id"
                                                :data-drop-label="folder.name"
                                            >
                                                <FolderIcon
                                                    :color="folder.color"
                                                    :open="
                                                        activeFolderId ===
                                                        folder.id
                                                    "
                                                />
                                                <span class="truncate">{{
                                                    folder.name
                                                }}</span>
                                            </Link>
                                        </SidebarMenuSubButton>
                                    </SidebarMenuSubItem>
                                    <SidebarMenuSubItem
                                        v-for="note in pinned.notes"
                                        :key="`n${note.id}`"
                                    >
                                        <SidebarMenuSubButton
                                            as-child
                                            :is-active="
                                                activeNoteId === note.id
                                            "
                                            class="h-11 md:h-9"
                                        >
                                            <Link :href="showNote(note.id)">
                                                <component
                                                    :is="
                                                        (note.type &&
                                                            typeIcons[
                                                                note.type
                                                            ]) ||
                                                        NotebookText
                                                    "
                                                />
                                                <span
                                                    class="truncate"
                                                    :class="
                                                        note.title
                                                            ? ''
                                                            : 'text-muted-foreground'
                                                    "
                                                    >{{
                                                        note.title ||
                                                        'Neue Notiz'
                                                    }}</span
                                                >
                                            </Link>
                                        </SidebarMenuSubButton>
                                    </SidebarMenuSubItem>
                                </SidebarMenuSub>
                                <p
                                    v-else
                                    class="mx-3.5 border-l border-sidebar-border px-2.5 py-1 text-xs text-muted-foreground"
                                >
                                    Noch nichts angeheftet – heftet Ordner oder
                                    Notizen über ihr Menü an.
                                </p>
                                <template v-if="recent.length">
                                    <p
                                        class="mx-3.5 mt-2 border-l border-sidebar-border px-2.5 pt-1 text-xs font-medium text-muted-foreground"
                                        data-sidebar-recent
                                    >
                                        Zuletzt
                                    </p>
                                    <SidebarMenuSub
                                        class="mr-0 pr-0"
                                        aria-label="Zuletzt geöffnet"
                                    >
                                        <SidebarMenuSubItem
                                            v-for="item in recent"
                                            :key="`${item.kind}${item.id}`"
                                        >
                                            <SidebarMenuSubButton
                                                as-child
                                                :is-active="
                                                    item.kind === 'note'
                                                        ? activeNoteId ===
                                                          item.id
                                                        : isCurrentUrl(
                                                              showBoard(item.id)
                                                                  .url,
                                                          )
                                                "
                                                class="h-11 md:h-9"
                                            >
                                                <Link
                                                    :href="
                                                        item.kind === 'note'
                                                            ? showNote(item.id)
                                                            : showBoard(item.id)
                                                    "
                                                >
                                                    <component
                                                        :is="
                                                            item.kind ===
                                                            'board'
                                                                ? Presentation
                                                                : (item.type &&
                                                                      typeIcons[
                                                                          item
                                                                              .type
                                                                      ]) ||
                                                                  NotebookText
                                                        "
                                                    />
                                                    <span
                                                        class="truncate"
                                                        :class="
                                                            item.title
                                                                ? ''
                                                                : 'text-muted-foreground'
                                                        "
                                                        >{{
                                                            item.title ||
                                                            'Neue Notiz'
                                                        }}</span
                                                    >
                                                </Link>
                                            </SidebarMenuSubButton>
                                        </SidebarMenuSubItem>
                                    </SidebarMenuSub>
                                </template>
                            </div>
                        </SidebarMenuItem>
                        <SidebarMenuItem v-else-if="entry.href">
                            <SidebarMenuButton
                                as-child
                                :is-active="isCurrentUrl(entry.href)"
                                :tooltip="entry.label"
                                class="h-10"
                            >
                                <Link
                                    :href="entry.href"
                                    :data-addon-slot="
                                        entry.addon ? 'sidebar' : undefined
                                    "
                                >
                                    <component :is="entry.icon" />
                                    <span>{{ entry.label }}</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    </template>
                </SidebarMenu>
            </SidebarGroup>

            <SidebarGroup class="mt-auto px-2 py-0">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            tooltip="Suchen & Befehle (Strg + K)"
                            data-action="open-palette"
                            @click="openPalette"
                        >
                            <Command />
                            <span>Suchen &amp; Befehle</span>
                            <kbd
                                class="ml-auto hidden rounded border px-1.5 text-[10px] text-muted-foreground md:inline"
                                >Strg K</kbd
                            >
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            tooltip="Geführte Tour"
                            data-action="open-tour"
                            @click="openTour"
                        >
                            <Compass />
                            <span>Tour</span>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            as-child
                            :is-active="isCurrentOrParentUrl(helpIndex())"
                            tooltip="Anleitung"
                        >
                            <Link :href="helpIndex()">
                                <BookOpen />
                                <span>Anleitung</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            as-child
                            :is-active="isCurrentUrl(transferIndex())"
                            tooltip="Import & Export"
                        >
                            <Link :href="transferIndex()">
                                <ArrowDownUp />
                                <span>Import &amp; Export</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                    <SidebarMenuItem v-if="isAdmin">
                        <SidebarMenuButton
                            as-child
                            :is-active="isCurrentUrl(system())"
                            tooltip="System"
                        >
                            <Link :href="system()">
                                <Settings2 />
                                <span>System</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroup>
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <FolderDialog
        v-model:open="showFolderDialog"
        :folder="null"
        :parent="null"
    />
    <slot />
</template>

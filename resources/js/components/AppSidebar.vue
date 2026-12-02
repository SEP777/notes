<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowDownUp,
    BookOpen,
    CalendarDays,
    LayoutDashboard,
    Command,
    FolderPlus,
    NotebookText,
    Orbit,
    Settings2,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavUser from '@/components/NavUser.vue';
import FolderDialog from '@/components/notes/FolderDialog.vue';
import FolderTree from '@/components/notes/FolderTree.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupAction,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { paletteOpen } from '@/lib/commandPalette';
import { buildFolderTree } from '@/lib/folders';
import { calendar, galaxy, workspace } from '@/routes';
import { system } from '@/routes/admin';
import { index as helpIndex } from '@/routes/help';
import { index as transferIndex } from '@/routes/transfer';
import { index as notesIndex } from '@/routes/notes';

const page = usePage();
const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
const { setOpenMobile } = useSidebar();

const tree = computed(() => buildFolderTree(page.props.folders ?? []));

/** The folder that is open right now (folder page or a note inside it). */
const activeId = computed<number | null>(() => {
    const props = page.props as Record<string, unknown>;
    const folder = props.folder as { id: number } | null | undefined;
    if (folder) {
        return folder.id;
    }
    const note = props.note as { folder_id: number | null } | undefined;

    return note?.folder_id ?? null;
});

const activePath = computed<number[]>(() => {
    const byId = new Map((page.props.folders ?? []).map((f) => [f.id, f]));
    const path: number[] = [];
    let id = activeId.value;
    while (id !== null && path.length < 50) {
        path.unshift(id);
        id = byId.get(id)?.parent_id ?? null;
    }

    return path;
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
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            as-child
                            :is-active="isCurrentUrl(notesIndex())"
                            tooltip="Notizen"
                            class="h-10"
                        >
                            <Link
                                :href="notesIndex()"
                                data-drop-folder="root"
                                data-drop-label="Notizen"
                            >
                                <NotebookText />
                                <span>Notizen</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            as-child
                            :is-active="isCurrentUrl(galaxy())"
                            tooltip="Galaxie"
                            class="h-10"
                        >
                            <Link :href="galaxy()">
                                <Orbit />
                                <span>Galaxie</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            as-child
                            :is-active="isCurrentUrl(calendar())"
                            tooltip="Kalender"
                            class="h-10"
                        >
                            <Link :href="calendar()">
                                <CalendarDays />
                                <span>Kalender</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            as-child
                            :is-active="isCurrentUrl(workspace())"
                            tooltip="Übersicht"
                            class="h-10"
                        >
                            <Link :href="workspace()">
                                <LayoutDashboard />
                                <span>Übersicht</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroup>

            <SidebarGroup
                class="px-2 py-0 group-data-[collapsible=icon]:hidden"
            >
                <SidebarGroupLabel>Ordner</SidebarGroupLabel>
                <SidebarGroupAction
                    title="Neuer Ordner"
                    aria-label="Neuer Ordner"
                    @click="showFolderDialog = true"
                >
                    <FolderPlus />
                </SidebarGroupAction>
                <FolderTree
                    v-if="tree.length"
                    :nodes="tree"
                    :active-path="activePath"
                    :active-id="activeId"
                />
                <p v-else class="px-2 py-1 text-xs text-muted-foreground">
                    Noch keine Ordner.
                </p>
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

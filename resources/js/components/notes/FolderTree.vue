<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronRight } from '@lucide/vue';
import FolderIcon from '@/components/notes/FolderIcon.vue';
import { ref, watchEffect } from 'vue';
import {
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
} from '@/components/ui/sidebar';
import { vDragMove } from '@/lib/dragMove';
import { folderDropBlockers } from '@/lib/folders';
import type { FolderNode } from '@/lib/folders';
import { show } from '@/routes/folders';

const props = defineProps<{
    nodes: FolderNode[];
    /** Ids of the open folder and its ancestors. */
    activePath: number[];
    activeId: number | null;
}>();

const page = usePage();
const blockers = (node: FolderNode) =>
    folderDropBlockers(page.props.folders ?? [], node.id, node.parent_id);

const expanded = ref(new Set<number>());

// Keep the branch of the current folder open.
watchEffect(() => props.activePath.forEach((id) => expanded.value.add(id)));

function toggle(id: number) {
    const next = new Set(expanded.value);
    if (next.has(id)) {
        next.delete(id);
    } else {
        next.add(id);
    }
    expanded.value = next;
}
</script>

<template>
    <SidebarMenuSub class="mr-0 pr-0">
        <SidebarMenuSubItem v-for="node in nodes" :key="node.id">
            <div class="flex items-center">
                <SidebarMenuSubButton
                    as-child
                    :is-active="activeId === node.id"
                    class="h-9 min-w-0 flex-1"
                >
                    <Link
                        v-drag-move="{
                            type: 'folder',
                            id: node.id,
                            label: node.name,
                            invalid: blockers(node),
                        }"
                        :href="show(node.id)"
                        :data-drop-folder="node.id"
                        :data-drop-label="node.name"
                    >
                        <FolderIcon
                            :color="node.color"
                            :open="activeId === node.id"
                        />
                        <span class="truncate">{{ node.name }}</span>
                        <span
                            v-if="node.notes_count"
                            class="ml-auto pl-2 text-xs text-muted-foreground tabular-nums"
                            >{{ node.notes_count }}</span
                        >
                    </Link>
                </SidebarMenuSubButton>
                <button
                    v-if="node.children.length"
                    type="button"
                    class="flex size-8 shrink-0 items-center justify-center rounded-md text-muted-foreground hover:bg-sidebar-accent"
                    :aria-label="
                        expanded.has(node.id)
                            ? `${node.name} zuklappen`
                            : `${node.name} aufklappen`
                    "
                    :aria-expanded="expanded.has(node.id)"
                    @click="toggle(node.id)"
                >
                    <ChevronRight
                        class="size-4 transition-transform"
                        :class="expanded.has(node.id) ? 'rotate-90' : ''"
                    />
                </button>
            </div>
            <FolderTree
                v-if="node.children.length && expanded.has(node.id)"
                :nodes="node.children"
                :active-path="activePath"
                :active-id="activeId"
            />
        </SidebarMenuSubItem>
    </SidebarMenuSub>
</template>

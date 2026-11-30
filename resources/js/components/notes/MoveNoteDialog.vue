<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Check, Inbox } from '@lucide/vue';
import FolderIcon from '@/components/notes/FolderIcon.vue';
import { computed } from 'vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { buildFolderTree, flattenFolderTree } from '@/lib/folders';

const open = defineModel<boolean>('open', { required: true });

defineProps<{ current: number | null }>();

const emit = defineEmits<{ select: [folderId: number | null] }>();

const page = usePage();
const options = computed(() =>
    flattenFolderTree(buildFolderTree(page.props.folders ?? [])),
);

function choose(id: number | null) {
    emit('select', id);
    open.value = false;
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[85dvh] grid-rows-[auto_1fr] sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Verschieben nach …</DialogTitle>
                <DialogDescription class="sr-only">
                    Ordner für diese Notiz wählen
                </DialogDescription>
            </DialogHeader>
            <ul class="-mx-2 grid content-start gap-0.5 overflow-y-auto">
                <li>
                    <button
                        type="button"
                        class="flex min-h-11 w-full items-center gap-3 rounded-md px-3 text-left hover:bg-accent"
                        @click="choose(null)"
                    >
                        <Inbox class="size-5 shrink-0 text-muted-foreground" />
                        <span class="flex-1">Ohne Ordner</span>
                        <Check v-if="current === null" class="size-4" />
                    </button>
                </li>
                <li v-for="option in options" :key="option.id">
                    <button
                        type="button"
                        class="flex min-h-11 w-full items-center gap-3 rounded-md pr-3 text-left hover:bg-accent"
                        :style="{
                            paddingLeft: `${0.75 + option.depth * 1.25}rem`,
                        }"
                        @click="choose(option.id)"
                    >
                        <FolderIcon
                            :color="option.color"
                            class="size-5 shrink-0"
                        />
                        <span class="min-w-0 flex-1 truncate">{{
                            option.name
                        }}</span>
                        <Check v-if="current === option.id" class="size-4" />
                    </button>
                </li>
            </ul>
        </DialogContent>
    </Dialog>
</template>

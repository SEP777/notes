<script setup lang="ts">
import { X } from '@lucide/vue';
import { onBeforeUnmount, ref, watch } from 'vue';
import FolderIcon from '@/components/notes/FolderIcon.vue';
import { Button } from '@/components/ui/button';
import { folderSuggestions } from '@/routes/notes';

/**
 * "Passt in: …" below the editor's top bar: folders that fit the note better
 * than its current one (App\Support\FolderSuggestions). Reloaded a moment
 * after each save; hidden per note on this device once dismissed.
 */
const props = defineProps<{ noteId: number; savedAt: string | null }>();
const emit = defineEmits<{ move: [folderId: number] }>();

type Hint = {
    id: number;
    name: string;
    path: string;
    color: string | null;
    reason: string;
};

const HIDDEN_KEY = 'notes.folderHints.hidden';

function hiddenIds(): number[] {
    try {
        const ids: unknown = JSON.parse(
            localStorage.getItem(HIDDEN_KEY) ?? '[]',
        );

        return Array.isArray(ids) ? ids.filter(Number.isInteger) : [];
    } catch {
        return [];
    }
}

const hidden = ref(hiddenIds().includes(props.noteId));
const hints = ref<Hint[]>([]);
let timer: ReturnType<typeof setTimeout> | undefined;

async function load() {
    if (hidden.value) {
        return;
    }
    try {
        const res = await fetch(folderSuggestions(props.noteId).url, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        hints.value = res.ok ? ((await res.json()) as Hint[]) : [];
    } catch {
        // Offline: just no suggestions.
    }
}

// Once on opening, then after the text has been saved and left alone a bit.
watch(
    () => props.savedAt,
    (now, before) => {
        clearTimeout(timer);
        timer = setTimeout(
            () => void load(),
            before === undefined ? 300 : 2500,
        );
    },
    { immediate: true },
);
onBeforeUnmount(() => clearTimeout(timer));

function move(hint: Hint) {
    hints.value = [];
    emit('move', hint.id);
}

function hide() {
    hidden.value = true;
    hints.value = [];
    localStorage.setItem(
        HIDDEN_KEY,
        JSON.stringify([...hiddenIds(), props.noteId].slice(-200)),
    );
}
</script>

<template>
    <div
        v-if="hints.length"
        class="flex flex-wrap items-center gap-2 border-b bg-amber-50/70 px-4 py-2 text-sm md:px-6 dark:bg-amber-950/25"
        role="region"
        aria-label="Ordner-Vorschläge"
        data-folder-hints
    >
        <span class="text-muted-foreground">Passt in:</span>
        <button
            v-for="hint in hints"
            :key="hint.id"
            type="button"
            class="flex h-11 max-w-full min-w-0 items-center gap-1.5 rounded-full border bg-background px-3 hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none md:h-8"
            :title="`${hint.path}\n${hint.reason}`"
            :aria-label="`Nach „${hint.path}“ verschieben (${hint.reason})`"
            :data-folder-hint="hint.id"
            @click="move(hint)"
        >
            <FolderIcon :color="hint.color" class="size-4 shrink-0" />
            <span class="truncate">{{ hint.name }}</span>
        </button>
        <Button
            variant="ghost"
            size="icon"
            class="ml-auto size-11 shrink-0 md:size-8"
            aria-label="Vorschläge für diese Notiz ausblenden"
            title="Für diese Notiz ausblenden"
            @click="hide"
        >
            <X class="size-4" />
        </Button>
    </div>
</template>

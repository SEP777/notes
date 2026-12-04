<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { CalendarClock, Mail, Pin, Trash2, UserRound } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import { formatListDate } from '@/lib/date';
import { vDragMove } from '@/lib/dragMove';
import { sendJson } from '@/lib/http';
import { destroy, show } from '@/routes/notes';
import type { NoteListItem } from '@/types';

/** Small symbol for typed notes (App\Support\NoteTypes). */
const typeIcons: Record<string, typeof Pin> = {
    person: UserRound,
    event: CalendarClock,
    email: Mail,
};

defineProps<{
    notes: NoteListItem[];
    /** Folder names by id; shown in search results. */
    folderNames?: Map<number, string>;
}>();

/**
 * Delete right from the list: the first tap arms the button (red, "Löschen"),
 * the second deletes – quick for several notes, but never by a stray tap.
 */
const armed = ref<number | null>(null);
let disarm: number | undefined;
const busy = ref<number | null>(null);

async function remove(note: NoteListItem) {
    window.clearTimeout(disarm);
    if (armed.value !== note.id) {
        armed.value = note.id;
        disarm = window.setTimeout(() => (armed.value = null), 3000);

        return;
    }
    armed.value = null;
    busy.value = note.id;
    try {
        await sendJson(destroy(note.id).url, 'DELETE');
        toast.success('Notiz gelöscht.');
        router.reload();
    } catch {
        toast.error('Die Notiz konnte nicht gelöscht werden.');
    } finally {
        busy.value = null;
    }
}
</script>

<template>
    <ul class="divide-y overflow-hidden rounded-xl border bg-card">
        <li v-for="note in notes" :key="note.id" class="flex items-center">
            <Link
                v-drag-move="{
                    type: 'note',
                    id: note.id,
                    label: note.title,
                    invalid: [note.folder_id ?? 'root'],
                }"
                :href="show(note.id)"
                class="flex min-h-16 min-w-0 flex-1 flex-col justify-center gap-0.5 px-4 py-3 transition-colors hover:bg-accent/60 focus-visible:bg-accent focus-visible:outline-none active:bg-accent"
            >
                <span class="flex items-center gap-2">
                    <component
                        :is="typeIcons[note.type]"
                        v-if="note.type && typeIcons[note.type]"
                        class="size-4 shrink-0 text-amber-600 dark:text-amber-400"
                        :aria-label="note.type_label ?? undefined"
                    />
                    <span
                        class="min-w-0 flex-1 truncate font-medium"
                        :class="note.title ? '' : 'text-muted-foreground'"
                        >{{ note.title || 'Neue Notiz' }}</span
                    >
                    <Pin
                        v-if="note.pinned"
                        class="size-3.5 shrink-0 fill-current text-amber-500"
                        aria-label="Angeheftet"
                    />
                </span>
                <span class="flex min-w-0 gap-2 text-sm text-muted-foreground">
                    <span class="shrink-0 tabular-nums">{{
                        formatListDate(note.updated_at)
                    }}</span>
                    <span class="truncate">{{
                        note.excerpt || 'Kein weiterer Text'
                    }}</span>
                </span>
                <span
                    v-if="folderNames && note.folder_id"
                    class="truncate text-xs text-muted-foreground"
                    >in {{ folderNames.get(note.folder_id) }}</span
                >
            </Link>
            <button
                type="button"
                class="mr-2 flex h-11 min-w-11 shrink-0 items-center justify-center gap-1.5 rounded-lg px-2 text-sm text-muted-foreground transition-colors hover:bg-accent hover:text-red-600 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50 dark:hover:text-red-400"
                :class="
                    armed === note.id
                        ? 'bg-red-600 text-white hover:bg-red-700 hover:text-white dark:hover:text-white'
                        : ''
                "
                :disabled="busy === note.id"
                :aria-label="
                    armed === note.id
                        ? `„${note.title || 'Neue Notiz'}“ wirklich löschen`
                        : `„${note.title || 'Neue Notiz'}“ löschen`
                "
                data-action="note-delete"
                @click="remove(note)"
            >
                <Trash2 class="size-4" />
                <span v-if="armed === note.id">Löschen</span>
            </button>
        </li>
    </ul>
</template>

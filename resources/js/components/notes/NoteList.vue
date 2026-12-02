<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CalendarClock, Mail, Pin, UserRound } from '@lucide/vue';
import { formatListDate } from '@/lib/date';
import { vDragMove } from '@/lib/dragMove';
import { show } from '@/routes/notes';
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
</script>

<template>
    <ul class="divide-y overflow-hidden rounded-xl border bg-card">
        <li v-for="note in notes" :key="note.id">
            <Link
                v-drag-move="{
                    type: 'note',
                    id: note.id,
                    label: note.title,
                    invalid: [note.folder_id ?? 'root'],
                }"
                :href="show(note.id)"
                class="flex min-h-16 flex-col justify-center gap-0.5 px-4 py-3 transition-colors hover:bg-accent/60 focus-visible:bg-accent focus-visible:outline-none active:bg-accent"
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
        </li>
    </ul>
</template>

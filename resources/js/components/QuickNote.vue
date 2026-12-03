<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { PenLine } from '@lucide/vue';
import { computed, ref } from 'vue';
import { store as storeNote } from '@/routes/notes';

// Pages with their own "new note" button, editor or canvas don't need it.
const HIDDEN_ON = [
    'notes/Index',
    'notes/Edit',
    'share/Index',
    'galaxy/Index',
    'calendar/Index',
    'workspace/Index',
    'boards/Show',
];

const page = usePage();
const visible = computed(() => !HIDDEN_ON.includes(page.component));
const creating = ref(false);

/** One tap: a new note in the folder "Eingang", straight into the editor. */
function quickNote() {
    // „Zurück“ in the new note leads back here, not into the inbox folder.
    const suffix = ` - ${import.meta.env.VITE_APP_NAME || 'Laravel'}`;
    const title = document.title.endsWith(suffix)
        ? document.title.slice(0, -suffix.length)
        : document.title;
    // The new note claims it (notes/Edit), only right after this tap.
    try {
        sessionStorage.setItem(
            'notes.back.pending',
            JSON.stringify({ url: page.url, title, t: Date.now() }),
        );
    } catch {
        // Private mode: „Zurück“ leads into the folder.
    }
    router.post(
        storeNote(),
        { inbox: true },
        {
            onStart: () => (creating.value = true),
            onFinish: () => {
                creating.value = false;
                sessionStorage.removeItem('notes.back.pending');
            },
        },
    );
}
</script>

<template>
    <!-- Room at the end of the page, so the button never covers content. -->
    <div v-if="visible" class="h-24 shrink-0" aria-hidden="true" />
    <button
        v-if="visible"
        type="button"
        data-quick-note
        class="fixed right-4 bottom-[calc(1rem+env(safe-area-inset-bottom))] z-40 flex size-14 items-center justify-center rounded-full bg-amber-500 text-zinc-950 shadow-lg shadow-black/25 transition hover:bg-amber-400 focus-visible:ring-4 focus-visible:ring-amber-500/40 focus-visible:outline-none disabled:opacity-60 md:right-6 md:bottom-6"
        aria-label="Schnellnotiz in den Eingang"
        title="Schnellnotiz in den Eingang"
        :disabled="creating"
        @click="quickNote"
    >
        <PenLine class="size-6" />
    </button>
</template>

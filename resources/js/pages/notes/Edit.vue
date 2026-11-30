<script setup lang="ts">
import { Head, Link, router, setLayoutProps, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Check,
    ClipboardCheck,
    CloudAlert,
    Copy,
    Ellipsis,
    FolderInput,
    FolderUp,
    Pin,
    PinOff,
    SquareDashedText,
    Trash2,
} from '@lucide/vue';
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
} from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import MoveNoteDialog from '@/components/notes/MoveNoteDialog.vue';
import WrapFolderDialog from '@/components/notes/WrapFolderDialog.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { formatLongDate } from '@/lib/date';
import { copyText } from '@/lib/clipboard';
import { sendJson } from '@/lib/http';
import { cleanTitle, firstLine } from '@/lib/noteTitle';
import { toast } from 'vue-sonner';
import { show as showFolder } from '@/routes/folders';
import { destroy, index as notesIndex, update } from '@/routes/notes';
import type { FolderRef, NoteDetail } from '@/types';

const props = defineProps<{
    note: NoteDetail;
    trail: FolderRef[];
}>();

const page = usePage();

setLayoutProps({
    breadcrumbs: [
        { title: 'Notizen', href: notesIndex() },
        ...props.trail.map((f) => ({ title: f.name, href: showFolder(f.id) })),
    ],
});

const folder = computed(() => props.trail[props.trail.length - 1] ?? null);
const backHref = computed(() =>
    folder.value ? showFolder(folder.value.id) : notesIndex(),
);

// --- Title, text + autosave ------------------------------------------------
const body = ref(props.note.body);
const title = ref(props.note.title ?? '');
const updatedAt = ref(props.note.updated_at);
let lastSaved = { body: props.note.body, title: cleanTitle(props.note.title) };
type SaveState = 'saved' | 'pending' | 'saving' | 'error';
const saveState = ref<SaveState>('saved');
let timer: ReturnType<typeof setTimeout> | undefined;
let inFlight: Promise<void> | null = null;

const isBlank = computed(
    () => body.value.trim() === '' && cleanTitle(title.value) === null,
);
const dirty = () =>
    body.value !== lastSaved.body ||
    cleanTitle(title.value) !== lastSaved.title;

async function save(options: { keepalive?: boolean } = {}): Promise<void> {
    clearTimeout(timer);
    if (inFlight) {
        await inFlight;
    }
    if (!dirty()) {
        saveState.value = 'saved';

        return;
    }

    const sending = { body: body.value, title: cleanTitle(title.value) };
    saveState.value = 'saving';
    inFlight = sendJson<{ updated_at: string }>(
        update(props.note.id).url,
        'PATCH',
        sending,
        options,
    )
        .then((result) => {
            lastSaved = sending;
            updatedAt.value = result.updated_at;
            saveState.value = dirty() ? 'pending' : 'saved';
            if (dirty()) {
                schedule();
            }
        })
        .catch(() => {
            saveState.value = 'error';
            // Try again a bit later (e.g. phone was briefly offline).
            timer = setTimeout(() => void save(), 4000);
        })
        .finally(() => (inFlight = null));

    return inFlight;
}

function schedule() {
    clearTimeout(timer);
    timer = setTimeout(() => void save(), 700);
}

watch([body, title], () => {
    if (!dirty()) {
        // e.g. only spaces typed into the title
        if (saveState.value === 'pending') {
            saveState.value = 'saved';
        }

        return;
    }
    saveState.value = 'pending';
    schedule();
});

/** Spaces around the title disappear as soon as the field is left. */
function tidyTitle() {
    title.value = cleanTitle(title.value) ?? '';
}

const titlePlaceholder = computed(
    () => firstLine(body.value) || 'Titel (optional)',
);

// --- Leaving the editor -----------------------------------------------------
// Before any other page loads, save the text (or drop the note when it stayed
// empty), so the list shows the current state.
let leaving = false;

const stopBefore = router.on('before', (event) => {
    const visit = event.detail.visit;
    if (leaving || visit.method !== 'get') {
        return;
    }
    if (!isBlank.value && !dirty() && !inFlight) {
        return;
    }

    leaving = true;
    const target = visit.url.href;
    const finish = isBlank.value
        ? sendJson(destroy(props.note.id).url, 'DELETE').catch(() => undefined)
        : save();

    void finish.finally(() => router.visit(target));

    return false;
});

// Switching apps on the phone: save right away, even if the tab gets frozen.
function onHidden() {
    if (document.visibilityState === 'hidden' && dirty()) {
        void save({ keepalive: true });
    }
}

function onBeforeUnload(event: BeforeUnloadEvent) {
    if (dirty()) {
        void save({ keepalive: true });
        event.preventDefault();
    }
}

onMounted(() => {
    document.addEventListener('visibilitychange', onHidden);
    window.addEventListener('beforeunload', onBeforeUnload);
});

onBeforeUnmount(() => {
    stopBefore();
    clearTimeout(timer);
    document.removeEventListener('visibilitychange', onHidden);
    window.removeEventListener('beforeunload', onBeforeUnload);
});

// --- Textarea that grows with the text --------------------------------------
const textarea = ref<HTMLTextAreaElement | null>(null);

// --- Toolbar ------------------------------------------------------------------
const justCopied = ref(false);

function selectAll() {
    const el = textarea.value;
    if (!el) {
        return;
    }
    el.focus();
    el.setSelectionRange(0, el.value.length);
}

async function copySelection() {
    const el = textarea.value;
    if (!el) {
        return;
    }
    const selected = el.value.slice(el.selectionStart, el.selectionEnd);
    if (selected === '') {
        toast.info(
            'Nichts markiert. Erst Text auswählen oder „Alles markieren“.',
        );

        return;
    }
    if (await copyText(selected, el)) {
        justCopied.value = true;
        setTimeout(() => (justCopied.value = false), 1500);
        toast.success('Kopiert.');
    } else {
        toast.error('Kopieren hat nicht geklappt.');
    }
}

function resize() {
    const el = textarea.value;
    if (!el) {
        return;
    }
    el.style.height = 'auto';
    el.style.height = `${el.scrollHeight}px`;
}

watch(body, () => nextTick(resize));

onMounted(() => {
    resize();
    // A fresh note: open the keyboard right away.
    if (isBlank.value) {
        textarea.value?.focus();
    }
});

// --- Pin, move, delete ------------------------------------------------------
async function togglePin() {
    await save();
    router.patch(
        update(props.note.id),
        { pinned: !props.note.pinned },
        { preserveScroll: true, preserveState: true },
    );
}

const moveDialog = ref(false);
const wrapDialog = ref(false);

async function moveTo(folderId: number | null) {
    if (folderId === props.note.folder_id) {
        return;
    }
    await save();
    const name =
        folderId === null
            ? 'Ohne Ordner'
            : (page.props.folders ?? []).find((f) => f.id === folderId)?.name;
    router.patch(
        update(props.note.id),
        { folder_id: folderId },
        {
            preserveScroll: true,
            onSuccess: () =>
                import('vue-sonner').then(({ toast }) =>
                    toast.success(`Verschoben nach „${name}“.`),
                ),
        },
    );
}

const confirmDelete = ref(false);
const deleting = ref(false);

function deleteNote() {
    leaving = true;
    clearTimeout(timer);
    router.delete(destroy(props.note.id), {
        onStart: () => (deleting.value = true),
        onFinish: () => {
            deleting.value = false;
            confirmDelete.value = false;
        },
        onError: () => (leaving = false),
    });
}

const statusLabel = computed(() => {
    switch (saveState.value) {
        case 'saving':
        case 'pending':
            return 'Speichert …';
        case 'error':
            return 'Nicht gespeichert – neuer Versuch …';
        default:
            return 'Gespeichert';
    }
});

const headTitle = computed(
    () =>
        (cleanTitle(title.value) ?? firstLine(body.value)).slice(0, 60) ||
        'Neue Notiz',
);
</script>

<template>
    <Head :title="headTitle" />

    <div class="mx-auto flex w-full max-w-3xl flex-1 flex-col">
        <!-- Toolbar: sticks to the top while scrolling long notes -->
        <div
            class="sticky top-0 z-10 flex items-center gap-1 border-b bg-background/90 px-2 py-1.5 backdrop-blur md:px-4"
        >
            <Link
                :href="backHref"
                class="flex h-11 min-w-0 items-center gap-1 rounded-md pr-2 pl-1 text-amber-700 hover:bg-accent md:h-9 dark:text-amber-400"
            >
                <ArrowLeft class="size-5 shrink-0" />
                <span class="truncate">{{ folder?.name ?? 'Notizen' }}</span>
            </Link>

            <span
                class="ml-auto flex shrink-0 items-center gap-1 px-2 text-xs text-muted-foreground"
                :class="saveState === 'error' ? 'text-destructive' : ''"
                role="status"
                aria-live="polite"
            >
                <CloudAlert v-if="saveState === 'error'" class="size-3.5" />
                <Check v-else-if="saveState === 'saved'" class="size-3.5" />
                <span class="hidden sm:inline">{{ statusLabel }}</span>
            </span>

            <Button
                variant="ghost"
                size="icon"
                class="size-11 shrink-0 md:size-9"
                aria-label="Überordner erstellen"
                title="Überordner erstellen"
                @click="wrapDialog = true"
            >
                <FolderUp class="size-5" />
            </Button>

            <Button
                variant="ghost"
                size="icon"
                class="size-11 shrink-0 md:size-9"
                :aria-label="note.pinned ? 'Nicht mehr anheften' : 'Anheften'"
                :title="note.pinned ? 'Nicht mehr anheften' : 'Anheften'"
                :aria-pressed="note.pinned"
                @click="togglePin"
            >
                <Pin
                    class="size-5"
                    :class="note.pinned ? 'fill-current text-amber-500' : ''"
                />
            </Button>

            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <Button
                        variant="ghost"
                        size="icon"
                        class="size-11 shrink-0 md:size-9"
                        aria-label="Weitere Aktionen"
                    >
                        <Ellipsis class="size-5" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="min-w-56">
                    <DropdownMenuItem
                        class="py-2.5"
                        @select="moveDialog = true"
                    >
                        <FolderInput /> Verschieben …
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        class="py-2.5"
                        @select="wrapDialog = true"
                    >
                        <FolderUp /> Überordner erstellen
                    </DropdownMenuItem>
                    <DropdownMenuItem class="py-2.5" @select="togglePin">
                        <PinOff v-if="note.pinned" />
                        <Pin v-else />
                        {{ note.pinned ? 'Nicht mehr anheften' : 'Anheften' }}
                    </DropdownMenuItem>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem
                        class="py-2.5 text-destructive focus:text-destructive"
                        @select="confirmDelete = true"
                    >
                        <Trash2 class="text-destructive" /> Notiz löschen
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </div>

        <p class="px-4 pt-4 text-center text-xs text-muted-foreground md:px-6">
            {{ formatLongDate(updatedAt) }}
        </p>

        <label for="note-title" class="sr-only">Titel (optional)</label>
        <input
            id="note-title"
            v-model="title"
            type="text"
            maxlength="200"
            autocomplete="off"
            autocapitalize="sentences"
            enterkeyhint="next"
            :placeholder="titlePlaceholder"
            class="w-full bg-transparent px-4 pt-3 font-display text-2xl font-semibold tracking-tight outline-none placeholder:font-normal placeholder:text-muted-foreground/60 md:px-6"
            @blur="tidyTitle"
            @keydown.enter.prevent="textarea?.focus()"
        />

        <!-- Text tools; mousedown.prevent keeps the text selection on desktop -->
        <div
            role="toolbar"
            aria-label="Text-Werkzeuge"
            class="flex items-center gap-1 border-b px-2 py-1 md:px-4"
        >
            <Button
                type="button"
                variant="ghost"
                size="sm"
                class="h-10 gap-1.5 px-2.5 text-muted-foreground md:h-8"
                title="Alles markieren"
                @mousedown.prevent
                @click="selectAll"
            >
                <SquareDashedText class="size-4" />
                <span class="text-xs">Alles markieren</span>
            </Button>
            <Button
                type="button"
                variant="ghost"
                size="sm"
                class="h-10 gap-1.5 px-2.5 text-muted-foreground md:h-8"
                title="Auswahl kopieren"
                @mousedown.prevent
                @click="copySelection"
            >
                <ClipboardCheck
                    v-if="justCopied"
                    class="size-4 text-green-600 dark:text-green-400"
                />
                <Copy v-else class="size-4" />
                <span class="text-xs">Auswahl kopieren</span>
            </Button>
        </div>

        <label for="note-body" class="sr-only">Notiz</label>
        <textarea
            id="note-body"
            ref="textarea"
            v-model="body"
            rows="12"
            spellcheck="true"
            autocapitalize="sentences"
            :placeholder="
                cleanTitle(title)
                    ? 'Einfach losschreiben …'
                    : 'Ohne eigenen Titel wird die erste Zeile zum Titel …'
            "
            class="min-h-[55dvh] w-full flex-1 resize-none overflow-hidden bg-transparent px-4 pt-3 pb-[calc(2rem+env(safe-area-inset-bottom))] text-base leading-relaxed outline-none placeholder:text-muted-foreground/70 md:px-6 md:text-[1.05rem]"
        />
    </div>

    <MoveNoteDialog
        v-model:open="moveDialog"
        :current="note.folder_id"
        @select="moveTo"
    />

    <WrapFolderDialog
        v-model:open="wrapDialog"
        :item="{ type: 'note', id: note.id, name: headTitle }"
        :before-submit="save"
    />

    <ConfirmDialog
        v-model:open="confirmDelete"
        title="Notiz löschen?"
        description="Die Notiz wird endgültig gelöscht."
        confirm-label="Löschen"
        :processing="deleting"
        @confirm="deleteNote"
    />
</template>

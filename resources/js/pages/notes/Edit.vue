<script setup lang="ts">
import { Head, Link, router, setLayoutProps, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Check,
    CloudAlert,
    LayoutDashboard,
    Download,
    Ellipsis,
    Eye,
    FolderInput,
    FolderUp,
    Hash,
    Shapes,
    LayoutTemplate,
    Pencil,
    Pin,
    PinOff,
    Trash2,
} from '@lucide/vue';
import type { JSONContent } from '@tiptap/core';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import BoardController from '@/actions/App/Http/Controllers/Boards/BoardController';
import FolderController from '@/actions/App/Http/Controllers/Notes/FolderController';
import AddonSlot from '@/components/AddonSlot.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import EditorToolbar from '@/components/notes/EditorToolbar.vue';
import FolderIcon from '@/components/notes/FolderIcon.vue';
import MoveNoteDialog from '@/components/notes/MoveNoteDialog.vue';
import NoteProperties from '@/components/notes/NoteProperties.vue';
import ParagraphReorder from '@/components/notes/ParagraphReorder.vue';
import WrapFolderDialog from '@/components/notes/WrapFolderDialog.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuSeparator,
    DropdownMenuSub,
    DropdownMenuSubContent,
    DropdownMenuSubTrigger,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { formatLongDate } from '@/lib/date';
import { ACCEPT, uploadAttachment } from '@/lib/attachments';
import { fetchLinkPreview, loneUrl } from '@/lib/linkPreview';
import { sendJson } from '@/lib/http';
import { editorText, noteExtensions } from '@/lib/noteEditor';
import { cleanTitle, firstLine } from '@/lib/noteTitle';
import { onAppCommand, provideViewContext } from '@/lib/remoteCommands';
import { openBeside } from '@/lib/workspace';
import { show as showFolder } from '@/routes/folders';
import {
    destroy,
    index as notesIndex,
    show as showNote,
    suggest,
    update,
} from '@/routes/notes';
import { note as exportNote } from '@/routes/transfer';
import { onSwipeBack } from '@/lib/swipeBack';
import type { FolderRef, NoteDetail, NoteTypeDefinition } from '@/types';

const props = defineProps<{
    note: NoteDetail;
    trail: FolderRef[];
    /** Set when the note was opened from a pinboard. */
    board: { id: number; name: string } | null;
    /** Other notes that link here with [[…]]. */
    backlinks: Array<{ id: number; title: string }>;
    /** Note types and their fields (App\Support\NoteTypes). */
    noteTypes: Record<string, NoteTypeDefinition>;
    /** Titles of the notes the properties point to. */
    refs: Record<string, string>;
}>();

const page = usePage();

setLayoutProps({
    breadcrumbs: [
        { title: 'Notizen', href: notesIndex() },
        ...props.trail.map((f) => ({ title: f.name, href: showFolder(f.id) })),
    ],
});

const folder = computed(() => props.trail[props.trail.length - 1] ?? null);
const folderHref = computed(() =>
    folder.value ? showFolder(folder.value.id) : notesIndex(),
);
const folderColor = computed(
    () =>
        (page.props.folders ?? []).find((f) => f.id === props.note.folder_id)
            ?.color ?? null,
);
/**
 * Page a quick note was just started from (QuickNote): only for this visit,
 * opened later from its folder the note leads back there as usual.
 */
const quickBack = (() => {
    try {
        const pending = JSON.parse(
            sessionStorage.getItem('notes.back.pending') ?? 'null',
        );
        sessionStorage.removeItem('notes.back.pending');

        return pending &&
            Date.now() - Number(pending.t) < 15000 &&
            typeof pending.url === 'string' &&
            pending.url.startsWith('/')
            ? { url: pending.url as string, title: String(pending.title ?? '') }
            : null;
    } catch {
        return null;
    }
})();
const boardHref = computed(() =>
    props.board
        ? BoardController.show(props.board.id).url
        : (quickBack?.url ?? null),
);
const backLabel = computed(() =>
    props.board
        ? `Zurück zur Pinwand „${props.board.name}“`
        : `Zurück zu „${quickBack?.title || 'vorherige Seite'}“`,
);

// Phone: swipe right = back to the folder (the text is saved on leaving).
onBeforeUnmount(onSwipeBack(() => router.visit(folderHref.value)));

// --- Title, text + autosave ------------------------------------------------
/** HTML from the editor (paragraphs + bold/italic/underline/strike). */
const body = ref(props.note.body);
/** Same text without formatting, for title suggestion and "empty?" checks. */
const plainText = ref('');
const title = ref(props.note.title ?? '');
const updatedAt = ref(props.note.updated_at);
let lastSaved = { body: props.note.body, title: cleanTitle(props.note.title) };
type SaveState = 'saved' | 'pending' | 'saving' | 'error';
const saveState = ref<SaveState>('saved');
let timer: ReturnType<typeof setTimeout> | undefined;
let inFlight: Promise<void> | null = null;

const isBlank = computed(
    () => plainText.value.trim() === '' && cleanTitle(title.value) === null,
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
    () =>
        (props.note.markdown
            ? firstLine(plainText.value).replace(/^#{1,6}\s+/, '')
            : firstLine(plainText.value)) || 'Titel (optional)',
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

// --- Editor ---------------------------------------------------------------------
const extensions = noteExtensions(() =>
    cleanTitle(title.value)
        ? 'Einfach losschreiben …'
        : 'Ohne eigenen Titel wird die erste Zeile zum Titel …',
);

const editor = useEditor({
    content: props.note.body,
    extensions,
    editorProps: {
        handleKeyDown: (_view, event) => onLinkPickKey(event),
        // Tapping a [[link]] opens that note.
        handleClickOn: (_view, _pos, node) => {
            if (node.type.name !== 'noteLink' || !node.attrs.id) {
                return false;
            }
            router.visit(showNote(node.attrs.id as number));

            return true;
        },
        // A link pasted into an empty note brings its page title and summary.
        // Images and files pasted or dropped into the text are uploaded.
        handleDrop: (_view, event) => {
            const files = [...((event as DragEvent).dataTransfer?.files ?? [])];
            if (files.length === 0) {
                return false;
            }
            event.preventDefault();
            void attachFiles(files);

            return true;
        },
        handlePaste: (_view, event) => {
            const files = [...(event.clipboardData?.files ?? [])];
            if (files.length > 0) {
                void attachFiles(files);

                return true;
            }
            const url = loneUrl(
                event.clipboardData?.getData('text/plain') ?? '',
            );
            if (url && isBlank.value) {
                void addLinkPreview(url);
            }

            return false;
        },
        attributes: {
            id: 'note-body',
            class: 'tiptap note-content',
            'aria-label': 'Notiz',
            'aria-multiline': 'true',
            role: 'textbox',
            spellcheck: 'true',
            autocapitalize: 'sentences',
        },
    },
    onCreate: ({ editor }) => {
        plainText.value = editorText(editor);
        // A fresh note: open the keyboard right away.
        if (isBlank.value) {
            editor.commands.focus('end');
        }
    },
    onUpdate: ({ editor }) => {
        plainText.value = editorText(editor);
        body.value = editor.isEmpty ? '' : editor.getHTML();
        updateLinkPick();
    },
    onSelectionUpdate: () => updateLinkPick(),
});

// --- [[Notiz]]: pick a note to link while typing ---------------------------------
type LinkItem = { id: number; title: string };
const linkPick = ref<{
    from: number;
    query: string;
    top: number | null;
    bottom: number | null;
    left: number;
    items: LinkItem[];
    index: number;
} | null>(null);
let pickTimer: ReturnType<typeof setTimeout> | undefined;

function updateLinkPick() {
    const e = editor.value;
    if (!e) {
        return;
    }
    const { selection } = e.state;
    const $from = selection.$from;
    const before = selection.empty
        ? $from.parent.textBetween(
              Math.max(0, $from.parentOffset - 60),
              $from.parentOffset,
              undefined,
              '\ufffc',
          )
        : '';
    const match = /\[\[([^[\]\ufffc]{0,40})$/.exec(before);
    if (!match) {
        linkPick.value = null;

        return;
    }
    // Below the cursor, or above it when the keyboard would cover the list.
    const at = e.view.coordsAtPos(selection.from);
    const viewport = window.visualViewport?.height ?? window.innerHeight;
    const below = at.bottom + 6 + 280 < viewport;
    const query = match[1];
    const previous = linkPick.value;
    linkPick.value = {
        from: selection.from - match[0].length,
        query,
        top: below ? at.bottom + 6 : null,
        bottom: below ? null : window.innerHeight - at.top + 6,
        left: Math.max(8, Math.min(at.left, window.innerWidth - 296)),
        items:
            previous?.query === query
                ? previous.items
                : (previous?.items ?? []),
        index: 0,
    };
    if (previous?.query !== query) {
        clearTimeout(pickTimer);
        pickTimer = setTimeout(() => void loadLinkItems(query), 120);
    }
}

async function loadLinkItems(query: string) {
    try {
        const res = await fetch(
            suggest({ query: { q: query, except: props.note.id } }).url,
            {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            },
        );
        const items = res.ok ? ((await res.json()) as LinkItem[]) : [];
        if (linkPick.value?.query === query) {
            linkPick.value = { ...linkPick.value, items, index: 0 };
        }
    } catch {
        // Offline: no suggestions, typing goes on.
    }
}

function chooseLink(item: LinkItem) {
    const e = editor.value;
    const pick = linkPick.value;
    if (!e || !pick) {
        return;
    }
    e.chain()
        .focus()
        .deleteRange({ from: pick.from, to: e.state.selection.from })
        .insertContent([
            { type: 'noteLink', attrs: { id: item.id, title: item.title } },
            { type: 'text', text: ' ' },
        ])
        .run();
    linkPick.value = null;
}

function onLinkPickKey(event: KeyboardEvent): boolean {
    const pick = linkPick.value;
    if (!pick || pick.items.length === 0) {
        if (pick && event.key === 'Escape') {
            linkPick.value = null;

            return true;
        }

        return false;
    }
    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        const step = event.key === 'ArrowDown' ? 1 : -1;
        pick.index =
            (pick.index + step + pick.items.length) % pick.items.length;

        return true;
    }
    if (event.key === 'Enter' || event.key === 'Tab') {
        chooseLink(pick.items[pick.index]);

        return true;
    }
    if (event.key === 'Escape') {
        linkPick.value = null;

        return true;
    }

    return false;
}

onBeforeUnmount(() => editor.value?.destroy());

const previewing = ref(false);
async function addLinkPreview(url: string) {
    previewing.value = true;
    const preview = await fetchLinkPreview(url);
    previewing.value = false;
    const e = editor.value;
    if (!preview || !e) {
        return;
    }
    // Only fill in what is still empty: never overwrite what was typed meanwhile.
    if (preview.title && cleanTitle(title.value) === null) {
        title.value = preview.title;
    }
    if (preview.description && !plainText.value.includes(preview.description)) {
        e.commands.insertContentAt(e.state.doc.content.size, {
            type: 'paragraph',
            content: [{ type: 'text', text: preview.description }],
        });
    }
}

// Voice: „diese Notiz“ means this one; „Schreib dazu …“ appends here.
onBeforeUnmount(
    provideViewContext(() => ({
        folder_id: props.note.folder_id,
        note_id: props.note.id,
    })),
);

// Claude (or a voice command) changed or deleted this note, or dictates text.
const stopCommands = onAppCommand((command) => {
    if (
        command.action === 'append' &&
        command.target_id === props.note.id &&
        editor.value
    ) {
        const lines = (command.text ?? '').split(/\n/);
        const end = editor.value.state.doc.content.size;
        editor.value
            .chain()
            .insertContentAt(
                end,
                lines.map((line) => ({
                    type: 'paragraph',
                    content: line ? [{ type: 'text', text: line }] : [],
                })),
            )
            .focus('end')
            .run();

        return true;
    }
    if (
        command.action !== 'changed' ||
        command.type !== 'note' ||
        command.target_id !== props.note.id
    ) {
        return false;
    }
    if (command.text === 'deleted') {
        lastSaved = { body: body.value, title: cleanTitle(title.value) };
        clearTimeout(timer);
        toast.info('Claude hat diese Notiz gelöscht.');
        router.visit(
            props.note.folder_id
                ? showFolder(props.note.folder_id)
                : notesIndex(),
        );
    } else if (dirty() || inFlight) {
        toast.warning(
            'Claude hat diese Notiz gerade geändert. Deine Eingabe wird gespeichert und überschreibt die Änderung.',
        );
    } else {
        router.reload({
            only: ['note'],
            onSuccess: () => {
                const note = props.note;
                lastSaved = { body: note.body, title: cleanTitle(note.title) };
                body.value = note.body;
                title.value = note.title ?? '';
                updatedAt.value = note.updated_at;
                editor.value?.commands.setContent(note.body, {
                    emitUpdate: false,
                });
                if (editor.value) {
                    plainText.value = editorText(editor.value);
                }
                toast.info('Claude hat diese Notiz geändert.');
            },
        });
    }

    return true;
});
onBeforeUnmount(stopCommands);

function focusText() {
    editor.value?.commands.focus('start');
}

// --- Reorder paragraphs ---------------------------------------------------------
const reordering = ref(false);
const reorderBlocks = ref<JSONContent[]>([]);

function toggleReorder() {
    if (reordering.value) {
        reordering.value = false;

        return;
    }
    reorderBlocks.value = editor.value?.getJSON().content ?? [];
    reordering.value = true;
}

function applyReorder(blocks: JSONContent[]) {
    reordering.value = false;
    if (blocks !== reorderBlocks.value) {
        editor.value?.commands.setContent(
            { type: 'doc', content: blocks },
            { emitUpdate: true },
        );
    }
}

// --- Pin, move, delete ------------------------------------------------------
/** This note's text becomes the start of every new note in its folder. */
async function makeTemplate() {
    if (!folder.value) {
        return;
    }
    await save();
    router.post(
        FolderController.template.url(folder.value.id),
        { note_id: props.note.id },
        { preserveScroll: true, preserveState: true },
    );
}

// --- Markdown: show the text rendered (server-side, safe HTML) -------------
/** Rendered view of a Markdown note; off = edit the source. */
const preview = ref(props.note.markdown);
watch(
    () => props.note.markdown,
    (on) => (preview.value = on),
);

async function toggleMarkdown() {
    await save();
    router.patch(
        update(props.note.id),
        { markdown: !props.note.markdown },
        { preserveScroll: true, preserveState: true },
    );
}

async function showPreview() {
    await save();
    router.reload({
        only: ['note'],
        onSuccess: () => (preview.value = true),
    });
}

/** [[Verweise]] in the rendered text: open the note in the app. */
function onMarkdownClick(event: MouseEvent) {
    const link = (event.target as HTMLElement).closest('a[data-note]');
    if (link instanceof HTMLAnchorElement) {
        event.preventDefault();
        router.visit(link.href);
    }
}

// --- Type and properties ----------------------------------------------------
const properties = ref<Record<string, unknown>>({ ...props.note.properties });
watch(
    () => props.note.properties,
    (next) => (properties.value = { ...next }),
);
const typeDefinition = computed(() =>
    props.note.type ? (props.noteTypes[props.note.type] ?? null) : null,
);
const selectableTypes = computed(() =>
    Object.entries(props.noteTypes).filter(([, t]) => t.selectable),
);
let propertiesTimer: ReturnType<typeof setTimeout> | undefined;

function changeProperties(next: Record<string, unknown>) {
    properties.value = next;
    saveState.value = 'pending';
    clearTimeout(propertiesTimer);
    propertiesTimer = setTimeout(() => void saveProperties(), 400);
}

async function saveProperties() {
    try {
        const result = await sendJson<{
            properties: Record<string, unknown>;
            updated_at: string;
        }>(update(props.note.id).url, 'PATCH', {
            properties: properties.value,
        });
        properties.value = { ...result.properties };
        updatedAt.value = result.updated_at;
        saveState.value = dirty() ? 'pending' : 'saved';
    } catch {
        saveState.value = 'error';
        toast.error('Eigenschaften konnten nicht gespeichert werden.');
    }
}

/** Type to switch to once the person confirmed losing properties. */
const pendingType = ref<string | null | undefined>(undefined);

function chooseType(next: string | null) {
    if (next === props.note.type) {
        return;
    }
    if (Object.keys(properties.value).length > 0) {
        pendingType.value = next;

        return;
    }
    void applyType(next);
}

async function applyType(next: string | null) {
    pendingType.value = undefined;
    clearTimeout(propertiesTimer);
    await save();
    router.patch(
        update(props.note.id),
        { type: next },
        { preserveScroll: true, preserveState: true },
    );
}

// --- Files: upload, then insert as a block at the cursor ---------------------
const fileInput = ref<HTMLInputElement | null>(null);
const uploading = ref<{ name: string; share: number } | null>(null);

function onFilesChosen(event: Event) {
    const input = event.target as HTMLInputElement;
    const files = [...(input.files ?? [])];
    input.value = '';
    void attachFiles(files);
}

async function attachFiles(files: File[]) {
    for (const file of files) {
        uploading.value = { name: file.name, share: 0 };
        try {
            const info = await uploadAttachment(
                props.note.id,
                file,
                (share) => {
                    if (uploading.value) {
                        uploading.value.share = share;
                    }
                },
            );
            const current = editor.value;
            // Behind the selection: a just inserted (selected) file block
            // must not be replaced by the next one.
            current
                ?.chain()
                .focus()
                .insertContentAt(current.state.selection.to, {
                    type: 'fileBlock',
                    attrs: { id: info.id, name: info.name },
                })
                .run();
        } catch (error) {
            toast.error((error as Error).message);
        }
    }
    uploading.value = null;
}

/** This note in the workspace, the folder explorer beside it. */
async function openBesideNote() {
    await save();
    openBeside(folderHref.value.url, folder.value?.name ?? 'Notizen');
}

// Height of the sticky top bar: the text tools stick right below it.
const topBar = ref<HTMLElement | null>(null);
const topBarHeight = ref(0);
let topBarObserver: ResizeObserver | null = null;
onMounted(() => {
    if (topBar.value) {
        topBarObserver = new ResizeObserver(([entry]) => {
            topBarHeight.value = Math.round(
                entry.target.getBoundingClientRect().height,
            );
        });
        topBarObserver.observe(topBar.value);
    }
});
onBeforeUnmount(() => topBarObserver?.disconnect());

const exportFormats = [
    { format: 'md', label: 'Markdown (.md)' },
    { format: 'txt', label: 'Text (.txt)' },
    { format: 'json', label: 'JSON (.json, importierbar)' },
] as const;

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
        (cleanTitle(title.value) ?? firstLine(plainText.value)).slice(0, 60) ||
        'Neue Notiz',
);
</script>

<template>
    <Head :title="headTitle" />

    <div class="mx-auto flex w-full max-w-3xl flex-1 flex-col">
        <!-- Toolbar: sticks to the top while scrolling long notes -->
        <div
            ref="topBar"
            class="sticky top-0 z-20 flex items-center gap-1 border-b bg-background/90 px-2 py-1.5 backdrop-blur md:px-4"
        >
            <template v-if="boardHref">
                <!-- From a pinboard or a quick note: back there, or to the
                     note's folder -->
                <Link
                    :href="boardHref"
                    class="flex h-11 min-w-0 shrink-0 items-center gap-1 rounded-md pr-2 pl-1 text-amber-700 hover:bg-accent md:h-9 dark:text-amber-400"
                    :aria-label="backLabel"
                    :title="backLabel"
                >
                    <ArrowLeft class="size-5 shrink-0" />
                    <span class="hidden sm:inline">Zurück</span>
                </Link>
                <Link
                    :href="folderHref"
                    class="flex h-11 min-w-0 items-center gap-1.5 rounded-md px-2 text-amber-700 hover:bg-accent md:h-9 dark:text-amber-400"
                    :aria-label="`Zurück im Ordner „${folder?.name ?? 'Notizen'}“`"
                    :title="`Zurück im Ordner „${folder?.name ?? 'Notizen'}“`"
                >
                    <FolderIcon :color="folderColor" class="size-5 shrink-0" />
                    <span class="hidden truncate sm:inline"
                        >Zurück im Ordner</span
                    >
                </Link>
            </template>
            <Link
                v-else
                :href="folderHref"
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
                :aria-label="
                    note.markdown
                        ? 'Nicht mehr als Markdown interpretieren'
                        : 'Als Markdown interpretieren'
                "
                :title="
                    note.markdown
                        ? 'Nicht mehr als Markdown interpretieren'
                        : 'Als Markdown interpretieren'
                "
                :aria-pressed="note.markdown"
                data-action="toggle-markdown"
                @click="toggleMarkdown"
            >
                <Hash
                    class="size-5"
                    :class="note.markdown ? 'text-amber-500' : ''"
                />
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
                    <DropdownMenuItem
                        class="py-2.5"
                        data-action="open-beside"
                        @select="openBesideNote"
                    >
                        <LayoutDashboard /> In die Übersicht
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        v-if="folder"
                        class="py-2.5"
                        data-action="make-template"
                        @select="makeTemplate"
                    >
                        <LayoutTemplate />
                        <span class="truncate"
                            >Als Vorlage für „{{ folder.name }}“</span
                        >
                    </DropdownMenuItem>
                    <DropdownMenuSub v-if="note.type !== 'email'">
                        <DropdownMenuSubTrigger
                            class="py-2.5"
                            data-action="note-type"
                        >
                            <Shapes />
                            Typ: {{ typeDefinition?.label ?? 'Keiner' }}
                        </DropdownMenuSubTrigger>
                        <DropdownMenuSubContent class="min-w-44">
                            <DropdownMenuRadioGroup
                                :model-value="note.type ?? ''"
                                @update:model-value="
                                    (v) => chooseType(v ? String(v) : null)
                                "
                            >
                                <DropdownMenuRadioItem value="" class="py-2.5"
                                    >Keiner (normale
                                    Notiz)</DropdownMenuRadioItem
                                >
                                <DropdownMenuRadioItem
                                    v-for="[key, t] in selectableTypes"
                                    :key="key"
                                    :value="key"
                                    class="py-2.5"
                                    :data-type="key"
                                    >{{ t.label }}</DropdownMenuRadioItem
                                >
                            </DropdownMenuRadioGroup>
                        </DropdownMenuSubContent>
                    </DropdownMenuSub>
                    <DropdownMenuItem class="py-2.5" @select="toggleMarkdown">
                        <Hash />
                        {{
                            note.markdown
                                ? 'Nicht mehr als Markdown'
                                : 'Als Markdown interpretieren'
                        }}
                    </DropdownMenuItem>
                    <DropdownMenuSeparator />
                    <DropdownMenuLabel class="text-xs text-muted-foreground"
                        >Exportieren als</DropdownMenuLabel
                    >
                    <DropdownMenuItem
                        v-for="item in exportFormats"
                        :key="item.format"
                        as-child
                        class="py-2.5"
                    >
                        <a
                            :href="exportNote([note.id, item.format]).url"
                            download
                            :data-export="item.format"
                        >
                            <Download /> {{ item.label }}
                        </a>
                    </DropdownMenuItem>
                    <AddonSlot
                        name="note-menu"
                        :context="{ note: { id: note.id, title: headTitle } }"
                        link-class="relative flex min-h-11 cursor-default items-center gap-2 rounded-sm px-2 py-2.5 text-sm outline-hidden select-none hover:bg-accent focus:bg-accent md:min-h-0"
                    />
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
            @keydown.enter.prevent="focusText"
        />

        <NoteProperties
            v-if="note.type && typeDefinition"
            :key="note.type"
            :note-id="note.id"
            :type="note.type"
            :definition="typeDefinition"
            :properties="properties"
            :refs="refs"
            @change="changeProperties"
        />

        <div
            v-if="note.markdown"
            class="flex items-center gap-2 px-4 pt-2 md:px-6"
        >
            <span
                class="rounded-full bg-amber-500/15 px-2 py-0.5 text-xs font-medium text-amber-700 dark:text-amber-300"
                >Markdown</span
            >
            <Button
                v-if="preview"
                variant="outline"
                size="sm"
                class="ml-auto h-11 md:h-9"
                data-action="markdown-edit"
                @click="preview = false"
            >
                <Pencil class="size-4" /> Bearbeiten
            </Button>
            <Button
                v-else
                variant="outline"
                size="sm"
                class="ml-auto h-11 md:h-9"
                data-action="markdown-preview"
                @click="showPreview"
            >
                <Eye class="size-4" /> Ansehen
            </Button>
        </div>

        <article
            v-if="note.markdown && preview && note.markdown_html"
            class="note-markdown flex-1 px-4 pt-3 pb-[calc(2rem+env(safe-area-inset-bottom))] md:px-6"
            data-markdown-view
            @click="onMarkdownClick"
            v-html="note.markdown_html"
        />

        <p
            v-else-if="note.markdown && preview"
            class="px-4 pt-3 text-muted-foreground md:px-6"
        >
            Noch leer – tippe auf „Bearbeiten“.
        </p>

        <!-- Text tools stay reachable right below the top bar in long notes. -->
        <EditorToolbar
            v-show="!(note.markdown && preview)"
            class="sticky z-10 bg-background"
            :style="{ top: `${topBarHeight}px` }"
            :editor="editor"
            :reordering="reordering"
            @reorder="toggleReorder"
            @attach="fileInput?.click()"
        />
        <input
            ref="fileInput"
            type="file"
            class="hidden"
            :accept="ACCEPT"
            multiple
            data-file-input
            @change="onFilesChosen"
        />
        <div
            v-if="uploading"
            class="px-4 pt-2 md:px-6"
            role="status"
            aria-live="polite"
        >
            <p class="text-xs text-muted-foreground">
                Lädt „{{ uploading.name }}“ hoch …
            </p>
            <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-muted">
                <div
                    class="h-full rounded-full bg-amber-500 transition-[width]"
                    :style="{ width: `${Math.round(uploading.share * 100)}%` }"
                />
            </div>
        </div>

        <ParagraphReorder
            v-if="reordering"
            :blocks="reorderBlocks"
            :extensions="extensions"
            @done="applyReorder"
            @cancel="reordering = false"
        />
        <p
            v-if="previewing"
            class="px-4 pt-2 text-xs text-muted-foreground md:px-6"
            aria-live="polite"
        >
            Hole Titel und Beschreibung des Links …
        </p>
        <nav
            v-if="backlinks.length && !reordering"
            class="flex flex-wrap items-center gap-x-1 px-4 pt-2 text-sm md:px-6"
            aria-label="Verweise auf diese Notiz"
        >
            <span class="text-xs text-muted-foreground"
                >Hier verwiesen von</span
            >
            <Link
                v-for="b in backlinks"
                :key="b.id"
                :href="showNote(b.id)"
                class="inline-flex min-h-11 max-w-full items-center gap-1 rounded-lg px-2 text-violet-700 hover:bg-accent focus-visible:bg-accent focus-visible:outline-none dark:text-violet-300"
            >
                <span aria-hidden="true">↩</span>
                <span class="truncate">{{ b.title || 'Neue Notiz' }}</span>
            </Link>
        </nav>
        <EditorContent
            v-show="!reordering && !(note.markdown && preview)"
            :editor="editor"
            class="flex-1 px-4 pt-3 pb-[calc(2rem+env(safe-area-inset-bottom))] md:px-6"
        />

        <!-- [[…]]: pick the note to link -->
        <div
            v-if="linkPick"
            class="fixed z-50 w-72 max-w-[calc(100vw-1rem)] overflow-hidden rounded-xl border bg-popover text-popover-foreground shadow-lg"
            :style="{
                top: linkPick.top !== null ? `${linkPick.top}px` : undefined,
                bottom:
                    linkPick.bottom !== null
                        ? `${linkPick.bottom}px`
                        : undefined,
                left: `${linkPick.left}px`,
            }"
            data-link-pick
        >
            <p class="px-3 pt-2 text-xs text-muted-foreground">
                Mit Notiz verbinden
            </p>
            <ul
                v-if="linkPick.items.length"
                role="listbox"
                aria-label="Notiz zum Verbinden"
                class="max-h-64 overflow-y-auto p-1"
            >
                <li
                    v-for="(item, i) in linkPick.items"
                    :key="item.id"
                    role="option"
                    :aria-selected="i === linkPick.index"
                >
                    <button
                        type="button"
                        class="flex min-h-11 w-full items-center rounded-lg px-2 text-left text-sm"
                        :class="
                            i === linkPick.index
                                ? 'bg-accent'
                                : 'hover:bg-accent'
                        "
                        @mousedown.prevent
                        @click="chooseLink(item)"
                    >
                        <span class="truncate">{{ item.title }}</span>
                    </button>
                </li>
            </ul>
            <p v-else class="px-3 pt-1 pb-3 text-sm text-muted-foreground">
                Keine passende Notiz – weiterschreiben, z. B. [[Titel]].
            </p>
        </div>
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
        :open="pendingType !== undefined"
        :title="
            pendingType
                ? `Typ zu „${noteTypes[pendingType]?.label}“ ändern?`
                : 'Typ entfernen?'
        "
        description="Die bisherigen Eigenschaften gehen dabei verloren. Der Notiztext bleibt."
        confirm-label="Ändern"
        @update:open="(open) => !open && (pendingType = undefined)"
        @confirm="applyType(pendingType ?? null)"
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

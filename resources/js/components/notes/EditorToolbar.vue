<script setup lang="ts">
import {
    ArrowDownUp,
    Paperclip,
    ChevronDown,
    ClipboardCheck,
    Copy,
    Hash,
    Italic,
    ListChecks,
    Mic,
    Pilcrow,
    RemoveFormatting,
    SquareDashedText,
    Strikethrough,
    TextQuote,
    Underline,
    WholeWord,
} from '@lucide/vue';
import type { Editor } from '@tiptap/core';
import { onBeforeUnmount, ref, shallowRef, watch } from 'vue';
import { toast } from 'vue-sonner';
import BoldIcon from '@/components/notes/BoldIcon.vue';
import { copyText } from '@/lib/clipboard';
import { selectedText, smartRanges } from '@/lib/noteEditor';
import { createRecognition, noSpeechHint, Recognizer } from '@/lib/speech';
import type { Recognition } from '@/lib/speech';
import type { Range, SmartRanges } from '@/lib/noteEditor';
import AddonSlot from '@/components/AddonSlot.vue';

const props = defineProps<{
    editor: Editor | undefined;
    reordering: boolean;
}>();

const emit = defineEmits<{ reorder: []; attach: [] }>();

/** A new, empty Markdown block below the cursor (opens in its text field). */
function insertMarkdown() {
    props.editor
        ?.chain()
        .focus()
        .insertContent({ type: 'markdownBlock', attrs: { source: '' } })
        .run();
}

const FORMAT_KEY = 'notes.formatBarOpen';
function readFormatOpen(): boolean {
    try {
        return localStorage.getItem(FORMAT_KEY) === '1';
    } catch {
        return false;
    }
}

const formatOpen = ref(readFormatOpen());
watch(formatOpen, (open) => {
    try {
        localStorage.setItem(FORMAT_KEY, open ? '1' : '0');
    } catch {
        // private mode – just not remembered
    }
});

// --- Editor state that the buttons reflect ----------------------------------
const ranges = shallowRef<SmartRanges>({
    word: null,
    sentence: null,
    paragraph: null,
});
const marks = ref({
    bold: false,
    italic: false,
    underline: false,
    strike: false,
});
/** The line at the cursor is a checklist item. */
const checklist = ref(false);
/** Word/sentence/paragraph only show once the cursor was placed in the text. */
const cursorPlaced = ref(false);
const justCopied = ref(false);

function refresh() {
    const editor = props.editor;
    if (!editor) {
        return;
    }
    ranges.value = smartRanges(editor);
    marks.value = {
        bold: editor.isActive('bold'),
        italic: editor.isActive('italic'),
        underline: editor.isActive('underline'),
        strike: editor.isActive('strike'),
    };
    const line = editor.state.selection.$from.parent;
    checklist.value =
        line.type.name === 'paragraph' &&
        line.attrs.check !== null &&
        line.attrs.check !== undefined;
}

function toggleChecklist() {
    props.editor?.chain().focus().toggleChecklist().run();
    refresh();
}

function onFocus() {
    cursorPlaced.value = true;
    refresh();
}

let detach: (() => void) | undefined;
watch(
    () => props.editor,
    (editor) => {
        detach?.();
        if (!editor) {
            return;
        }
        editor.on('transaction', refresh);
        editor.on('focus', onFocus);
        detach = () => {
            editor.off('transaction', refresh);
            editor.off('focus', onFocus);
        };
        refresh();
    },
    { immediate: true },
);
onBeforeUnmount(() => detach?.());

// --- Actions ------------------------------------------------------------------
function select(range: Range | null) {
    if (range) {
        props.editor?.chain().focus().setTextSelection(range).run();
    }
}

function selectAll() {
    props.editor?.chain().focus().selectAll().run();
}

async function copySelection() {
    const editor = props.editor;
    if (!editor) {
        return;
    }
    const text = selectedText(editor);
    if (text === '') {
        toast.info(
            'Nichts markiert. Erst Text auswählen oder „Alles markieren“.',
        );

        return;
    }
    if (await copyText(text)) {
        justCopied.value = true;
        setTimeout(() => (justCopied.value = false), 1500);
        toast.success('Kopiert.');
    } else {
        toast.error('Kopieren hat nicht geklappt.');
    }
}

type Mark = 'bold' | 'italic' | 'underline' | 'strike';

/**
 * With a selection the mark applies to the selection; without one it is
 * switched on/off for what is typed next (stored marks).
 */
function toggle(mark: Mark) {
    const chain = props.editor?.chain().focus();
    if (!chain) {
        return;
    }
    const commands = {
        bold: () => chain.toggleBold(),
        italic: () => chain.toggleItalic(),
        underline: () => chain.toggleUnderline(),
        strike: () => chain.toggleStrike(),
    };
    commands[mark]().run();
}

function clearFormatting() {
    props.editor?.chain().focus().unsetAllMarks().run();
}

// --- Dictation: speak, the text appears at the cursor ------------------------
const dictating = ref(false);
let dictation: Recognition | null = null;
let keepDictating = false;

/** Spoken punctuation – Chrome rarely adds it on its own in German. */
const SPOKEN: Array<[RegExp, string]> = [
    [/\s*\b(?:punkt)\b/giu, '.'],
    [/\s*\b(?:komma)\b/giu, ','],
    [/\s*\b(?:fragezeichen)\b/giu, '?'],
    [/\s*\b(?:ausrufezeichen)\b/giu, '!'],
    [/\s*\b(?:doppelpunkt)\b/giu, ':'],
    [/\s*\b(?:bindestrich)\b\s*/giu, '-'],
];

function insertDictated(transcript: string) {
    const editor = props.editor;
    if (!editor) {
        return;
    }
    let spoken = transcript.trim();
    for (const [pattern, mark] of SPOKEN) {
        spoken = spoken.replace(pattern, mark);
    }
    // „neue Zeile“ = Enter, „neuer Absatz“ = blank line (2× Enter).
    const parts = spoken.split(
        /\s*\b(neue zeile|nächste zeile|neuer absatz)\b\s*/iu,
    );
    const chain = editor.chain().focus();
    parts.forEach((part, index) => {
        if (index % 2 === 1) {
            chain.splitBlock();
            if (/absatz/i.test(part)) {
                chain.splitBlock();
            }

            return;
        }
        if (part === '') {
            return;
        }
        const { from } = editor.state.selection;
        const before =
            from > 1 ? editor.state.doc.textBetween(from - 1, from, '\n') : '';
        const needsSpace =
            index === 0 &&
            before !== '' &&
            !/[\s\n]/.test(before) &&
            !/^[.,!?:]/.test(part);
        chain.insertContent((needsSpace ? ' ' : '') + part);
    });
    chain.run();
}

function startDictation() {
    const recognition = createRecognition();
    if (!recognition) {
        return;
    }
    dictation = recognition;
    recognition.onresult = (event) => {
        for (let i = event.resultIndex; i < event.results.length; i++) {
            const result = event.results[i];
            if (result.isFinal) {
                insertDictated(result[0].transcript);
            }
        }
    };
    recognition.onerror = (event) => {
        if (
            event.error === 'not-allowed' ||
            event.error === 'service-not-allowed'
        ) {
            keepDictating = false;
            toast.error(
                'Kein Zugriff aufs Mikrofon. Erlaube es in den Browser-Einstellungen.',
            );
        } else if (event.error === 'network') {
            keepDictating = false;
            toast.info(noSpeechHint);
        }
    };
    recognition.onend = () => {
        if (dictation === recognition) {
            dictation = null;
        }
        // Keep listening until the button is tapped again.
        if (keepDictating) {
            window.setTimeout(() => keepDictating && startDictation(), 200);
        } else {
            dictating.value = false;
        }
    };
    try {
        recognition.start();
        dictating.value = true;
    } catch {
        dictating.value = false;
    }
}

function toggleDictation() {
    if (!Recognizer) {
        toast.info(noSpeechHint);

        return;
    }
    if (dictating.value) {
        keepDictating = false;
        dictation?.stop();
        dictating.value = false;

        return;
    }
    keepDictating = true;
    props.editor?.commands.focus();
    startDictation();
}

onBeforeUnmount(() => {
    keepDictating = false;
    dictation?.abort();
});

const formatButtons: Array<{ mark: Mark; label: string; shortcut: string }> = [
    { mark: 'bold', label: 'Fett', shortcut: 'Strg+B' },
    { mark: 'italic', label: 'Kursiv', shortcut: 'Strg+I' },
    { mark: 'underline', label: 'Unterstrichen', shortcut: 'Strg+U' },
    { mark: 'strike', label: 'Durchgestrichen', shortcut: 'Strg+Umschalt+S' },
];

const iconButton =
    'flex size-11 shrink-0 items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:pointer-events-none disabled:opacity-40 md:size-9';
</script>

<template>
    <!--
        pointerdown/mousedown.prevent: tapping a button must not take the
        focus (and the keyboard, on phones) away from the text.
    -->
    <div class="border-b">
        <div
            role="toolbar"
            aria-label="Text-Werkzeuge"
            class="flex [scrollbar-width:none] items-center gap-0.5 overflow-x-auto px-2 py-1 md:px-4"
        >
            <button
                type="button"
                :class="[
                    iconButton,
                    formatOpen ? 'bg-accent text-foreground' : '',
                ]"
                :aria-expanded="formatOpen"
                aria-controls="format-toolbar"
                :title="
                    formatOpen
                        ? 'Formatierung ausblenden'
                        : 'Formatierung einblenden'
                "
                :aria-label="
                    formatOpen
                        ? 'Formatierung ausblenden'
                        : 'Formatierung einblenden'
                "
                :disabled="reordering"
                @pointerdown.prevent
                @mousedown.prevent
                @click="formatOpen = !formatOpen"
            >
                <ChevronDown
                    class="size-5 transition-transform"
                    :class="formatOpen ? 'rotate-180' : ''"
                />
            </button>

            <span class="mx-1 h-6 w-px shrink-0 bg-border" aria-hidden="true" />

            <button
                type="button"
                :class="iconButton"
                title="Alles markieren"
                aria-label="Alles markieren"
                :disabled="reordering"
                @pointerdown.prevent
                @mousedown.prevent
                @click="selectAll"
            >
                <SquareDashedText class="size-5" />
            </button>

            <template v-if="cursorPlaced && !reordering">
                <button
                    v-if="ranges.word"
                    type="button"
                    :class="iconButton"
                    title="Wort markieren"
                    aria-label="Wort markieren"
                    @pointerdown.prevent
                    @mousedown.prevent
                    @click="select(ranges.word)"
                >
                    <WholeWord class="size-5" />
                </button>
                <button
                    v-if="ranges.sentence"
                    type="button"
                    :class="iconButton"
                    title="Satz markieren"
                    aria-label="Satz markieren"
                    @pointerdown.prevent
                    @mousedown.prevent
                    @click="select(ranges.sentence)"
                >
                    <TextQuote class="size-5" />
                </button>
                <button
                    v-if="ranges.paragraph"
                    type="button"
                    :class="iconButton"
                    title="Absatz markieren"
                    aria-label="Absatz markieren"
                    @pointerdown.prevent
                    @mousedown.prevent
                    @click="select(ranges.paragraph)"
                >
                    <Pilcrow class="size-5" />
                </button>
            </template>

            <span class="mx-1 h-6 w-px shrink-0 bg-border" aria-hidden="true" />

            <button
                type="button"
                :class="[
                    iconButton,
                    dictating
                        ? 'bg-red-500/15 text-red-600 dark:text-red-400'
                        : '',
                ]"
                :title="dictating ? 'Diktieren beenden' : 'Diktieren'"
                :aria-label="dictating ? 'Diktieren beenden' : 'Diktieren'"
                :aria-pressed="dictating"
                :disabled="reordering"
                @pointerdown.prevent
                @mousedown.prevent
                @click="toggleDictation"
            >
                <Mic
                    class="size-5"
                    :class="dictating ? 'motion-safe:animate-pulse' : ''"
                />
            </button>
            <button
                type="button"
                :class="iconButton"
                title="Auswahl kopieren"
                aria-label="Auswahl kopieren"
                :disabled="reordering"
                @pointerdown.prevent
                @mousedown.prevent
                @click="copySelection"
            >
                <ClipboardCheck
                    v-if="justCopied"
                    class="size-5 text-green-600 dark:text-green-400"
                />
                <Copy v-else class="size-5" />
            </button>
            <button
                type="button"
                :class="[
                    iconButton,
                    reordering
                        ? 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300'
                        : '',
                ]"
                :title="
                    reordering
                        ? 'Absätze umsortieren beenden'
                        : 'Absatz-Reihenfolge tauschen'
                "
                :aria-label="
                    reordering
                        ? 'Absätze umsortieren beenden'
                        : 'Absatz-Reihenfolge tauschen'
                "
                :aria-pressed="reordering"
                @click="emit('reorder')"
            >
                <ArrowDownUp class="size-5" />
            </button>
            <button
                type="button"
                :class="iconButton"
                title="Datei oder Foto einfügen"
                aria-label="Datei oder Foto einfügen"
                data-action="attach"
                :disabled="reordering"
                @pointerdown.prevent
                @mousedown.prevent
                @click="emit('attach')"
            >
                <Paperclip class="size-5" />
            </button>
            <button
                type="button"
                :class="iconButton"
                title="Markdown-Block einfügen"
                aria-label="Markdown-Block einfügen"
                data-action="insert-markdown"
                :disabled="reordering"
                @pointerdown.prevent
                @mousedown.prevent
                @click="insertMarkdown"
            >
                <Hash class="size-5" />
            </button>
            <AddonSlot
                name="note-toolbar"
                :context="{ editor }"
                :link-class="`${iconButton} w-auto gap-1.5 px-2.5 text-sm`"
            />
        </div>

        <div
            v-show="formatOpen && !reordering"
            id="format-toolbar"
            role="toolbar"
            aria-label="Formatierung"
            class="flex [scrollbar-width:none] items-center gap-0.5 overflow-x-auto border-t bg-muted/40 px-2 py-1 md:px-4"
        >
            <button
                v-for="button in formatButtons"
                :key="button.mark"
                type="button"
                :class="[
                    iconButton,
                    marks[button.mark]
                        ? 'bg-amber-100 text-amber-900 dark:bg-amber-500/20 dark:text-amber-200'
                        : '',
                ]"
                :title="`${button.label} (${button.shortcut})`"
                :aria-label="button.label"
                :aria-pressed="marks[button.mark]"
                @pointerdown.prevent
                @mousedown.prevent
                @click="toggle(button.mark)"
            >
                <BoldIcon v-if="button.mark === 'bold'" class="size-5" />
                <Italic v-else-if="button.mark === 'italic'" class="size-5" />
                <Underline
                    v-else-if="button.mark === 'underline'"
                    class="size-5"
                />
                <Strikethrough v-else class="size-5" />
            </button>
            <span class="mx-1 h-6 w-px shrink-0 bg-border" aria-hidden="true" />
            <button
                type="button"
                data-action="checklist"
                :class="[
                    iconButton,
                    checklist
                        ? 'bg-amber-100 text-amber-900 dark:bg-amber-500/20 dark:text-amber-200'
                        : '',
                ]"
                title="Checkliste (Strg+Umschalt+9; abhaken: Strg+Enter)"
                aria-label="Checkliste"
                :aria-pressed="checklist"
                @pointerdown.prevent
                @mousedown.prevent
                @click="toggleChecklist"
            >
                <ListChecks class="size-5" />
            </button>
            <span class="mx-1 h-6 w-px shrink-0 bg-border" aria-hidden="true" />
            <button
                type="button"
                :class="iconButton"
                title="Formatierung entfernen"
                aria-label="Formatierung entfernen"
                @pointerdown.prevent
                @mousedown.prevent
                @click="clearFormatting"
            >
                <RemoveFormatting class="size-5" />
            </button>
        </div>
    </div>
</template>

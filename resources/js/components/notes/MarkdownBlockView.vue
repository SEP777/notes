<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Check, Hash, Pencil, Trash2 } from '@lucide/vue';
import { NodeViewWrapper, nodeViewProps } from '@tiptap/vue-3';
import { computed, nextTick, onMounted, ref } from 'vue';
import { sendJson } from '@/lib/http';
import { markdownPreview } from '@/routes';

/**
 * A Markdown block in the note text (`<pre data-markdown="1">`): shown
 * rendered (safe HTML from the server, App\Support\NoteMarkdown), edited as
 * source in a text field. A new, empty block starts in the text field.
 */
const props = defineProps(nodeViewProps);

const source = computed(() => (props.node.attrs.source as string) ?? '');
const editing = ref(source.value === '');
const draft = ref(source.value);
const html = ref('');
const failed = ref(false);
const field = ref<HTMLTextAreaElement | null>(null);
const editable = computed(() => props.editor.isEditable);

async function render() {
    if (source.value.trim() === '') {
        html.value = '';

        return;
    }
    try {
        const data = await sendJson<{ html: string }>(
            markdownPreview().url,
            'POST',
            { source: source.value },
        );
        html.value = data.html;
        failed.value = false;
    } catch {
        failed.value = true;
    }
}

onMounted(() => {
    void render();
    if (editing.value && editable.value) {
        void nextTick(() => field.value?.focus());
    }
});

function edit() {
    draft.value = source.value;
    editing.value = true;
    void nextTick(() => field.value?.focus());
}

function done() {
    editing.value = false;
    if (draft.value !== source.value) {
        props.updateAttributes({ source: draft.value });
    }
    void render();
}

/** [[Verweise]] in the rendered text: open the note in the app. */
function onClick(event: MouseEvent) {
    const link = (event.target as HTMLElement).closest('a[data-note]');
    if (link instanceof HTMLAnchorElement) {
        event.preventDefault();
        router.visit(link.href);
    }
}

/** Grow with the text, so long sources need no inner scrolling. */
function grow() {
    const el = field.value;
    if (el) {
        el.style.height = 'auto';
        el.style.height = `${el.scrollHeight + 2}px`;
    }
}
</script>

<template>
    <NodeViewWrapper
        as="div"
        class="note-markdown-block my-2 rounded-xl border bg-muted/20"
        :class="selected ? 'ring-2 ring-amber-500' : ''"
        contenteditable="false"
        data-markdown-block
    >
        <div
            class="flex items-center gap-1 border-b px-2 py-1 text-xs text-muted-foreground"
        >
            <Hash class="size-3.5" />
            <span class="font-medium">Markdown</span>
            <template v-if="editable">
                <button
                    v-if="editing"
                    type="button"
                    class="ml-auto inline-flex min-h-11 items-center gap-1 rounded-md px-2 hover:bg-accent md:min-h-8"
                    data-action="markdown-done"
                    @pointerdown.prevent
                    @mousedown.prevent
                    @click="done"
                >
                    <Check class="size-4" /> Fertig
                </button>
                <button
                    v-else
                    type="button"
                    class="ml-auto inline-flex min-h-11 items-center gap-1 rounded-md px-2 hover:bg-accent md:min-h-8"
                    data-action="markdown-edit"
                    @click="edit"
                >
                    <Pencil class="size-4" /> Bearbeiten
                </button>
                <button
                    type="button"
                    class="inline-flex size-11 items-center justify-center rounded-md hover:bg-accent md:size-8"
                    title="Markdown-Block entfernen"
                    aria-label="Markdown-Block entfernen"
                    @pointerdown.prevent
                    @mousedown.prevent
                    @click="deleteNode()"
                >
                    <Trash2 class="size-4" />
                </button>
            </template>
        </div>

        <textarea
            v-if="editing && editable"
            ref="field"
            v-model="draft"
            class="block min-h-32 w-full resize-none bg-transparent p-3 font-mono text-base leading-relaxed outline-none"
            aria-label="Markdown-Quelltext"
            placeholder="# Überschrift&#10;- Liste&#10;| Tabelle | … |"
            spellcheck="false"
            data-markdown-source
            @input="grow"
            @vue:mounted="grow"
            @keydown.esc.prevent="done"
            @blur="done"
        />
        <!-- safe HTML from the server (NoteMarkdown) -->
        <div
            v-else-if="html"
            class="note-markdown p-3"
            data-markdown-view
            @click="onClick"
            v-html="html"
        />
        <p v-else class="p-3 text-sm text-muted-foreground">
            {{
                failed
                    ? 'Vorschau gerade nicht verfügbar.'
                    : 'Leerer Markdown-Block – tippe auf „Bearbeiten“.'
            }}
        </p>
    </NodeViewWrapper>
</template>

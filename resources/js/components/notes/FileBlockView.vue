<script setup lang="ts">
import { NodeViewWrapper, nodeViewProps } from '@tiptap/vue-3';
import {
    Download,
    ExternalLink,
    FileSpreadsheet,
    FileText,
    FileWarning,
    Paperclip,
    Trash2,
} from '@lucide/vue';
import { computed, onMounted, ref } from 'vue';
import type { AttachmentInfo } from '@/lib/attachments';
import { formatSize } from '@/lib/attachments';
import PdfPreview from './PdfPreview.vue';
import { preview as previewRoute } from '@/routes/attachments';

/**
 * A file in the note text (`<figure data-file="ID">`): preview by kind –
 * image, PDF (embedded on wide screens, drawn by pdf.js on phones), table, text excerpt – with
 * open, download and remove. The server checks access on every request.
 */
const props = defineProps(nodeViewProps);

const info = ref<AttachmentInfo | null>(null);
const failed = ref(false);
const wide = ref(false);

onMounted(async () => {
    wide.value = window.matchMedia('(min-width: 768px)').matches;
    try {
        const res = await fetch(previewRoute(props.node.attrs.id).url, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        if (!res.ok) {
            throw new Error();
        }
        info.value = (await res.json()) as AttachmentInfo;
    } catch {
        failed.value = true;
    }
});

const name = computed(
    () => info.value?.name ?? props.node.attrs.name ?? 'Datei',
);
const editable = computed(() => props.editor.isEditable);
</script>

<template>
    <NodeViewWrapper
        as="figure"
        class="note-file my-2 overflow-hidden rounded-xl border bg-muted/30"
        :class="selected ? 'ring-2 ring-amber-500' : ''"
        contenteditable="false"
        :data-file="node.attrs.id"
    >
        <!-- Preview -->
        <template v-if="info">
            <a
                v-if="info.kind === 'image'"
                :href="info.url"
                target="_blank"
                rel="noopener"
                class="block bg-black/5"
            >
                <img
                    :src="info.url"
                    :alt="name"
                    loading="lazy"
                    class="mx-auto max-h-[28rem] w-auto max-w-full object-contain"
                />
            </a>
            <iframe
                v-else-if="info.kind === 'pdf' && wide"
                :src="info.url"
                :title="name"
                class="h-[32rem] w-full border-0 bg-white"
            />
            <PdfPreview
                v-else-if="info.kind === 'pdf'"
                :url="info.url"
                :name="name"
            />
            <div
                v-else-if="info.preview?.kind === 'table'"
                class="max-h-80 overflow-auto"
            >
                <table class="w-full border-collapse text-sm">
                    <tbody>
                        <tr
                            v-for="(row, r) in info.preview.rows"
                            :key="r"
                            :class="r === 0 ? 'bg-muted/60 font-medium' : ''"
                        >
                            <td
                                v-for="(cell, c) in row"
                                :key="c"
                                class="border-b px-2 py-1 align-top whitespace-nowrap"
                            >
                                {{ cell }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p
                v-else-if="info.preview?.kind === 'text'"
                class="max-h-60 overflow-auto px-3 py-2 text-sm whitespace-pre-line text-muted-foreground"
            >
                {{ info.preview.text }}
            </p>
        </template>

        <!-- Name, size and actions -->
        <figcaption
            class="flex min-h-12 items-center gap-2 border-t px-3 py-1 first:border-t-0"
        >
            <FileWarning
                v-if="failed"
                class="size-5 shrink-0 text-destructive"
            />
            <FileSpreadsheet
                v-else-if="info?.kind === 'table'"
                class="size-5 shrink-0 text-amber-600 dark:text-amber-400"
            />
            <FileText
                v-else-if="info?.kind === 'pdf' || info?.kind === 'text'"
                class="size-5 shrink-0 text-amber-600 dark:text-amber-400"
            />
            <Paperclip
                v-else
                class="size-5 shrink-0 text-amber-600 dark:text-amber-400"
            />
            <span class="min-w-0 flex-1">
                <span class="block truncate text-sm font-medium">{{
                    name
                }}</span>
                <span class="block text-xs text-muted-foreground">{{
                    failed
                        ? 'Nicht verfügbar'
                        : info
                          ? formatSize(info.size)
                          : 'Lädt …'
                }}</span>
            </span>
            <template v-if="info">
                <a
                    :href="info.url"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex size-11 items-center justify-center rounded-md text-muted-foreground hover:bg-accent hover:text-foreground md:size-9"
                    :title="`${name} öffnen`"
                    :aria-label="`${name} öffnen`"
                >
                    <ExternalLink class="size-4" />
                </a>
                <a
                    :href="info.download_url"
                    class="inline-flex size-11 items-center justify-center rounded-md text-muted-foreground hover:bg-accent hover:text-foreground md:size-9"
                    :title="`${name} herunterladen`"
                    :aria-label="`${name} herunterladen`"
                >
                    <Download class="size-4" />
                </a>
            </template>
            <button
                v-if="editable"
                type="button"
                class="inline-flex size-11 items-center justify-center rounded-md text-muted-foreground hover:bg-accent hover:text-destructive md:size-9"
                :title="`${name} aus der Notiz entfernen`"
                :aria-label="`${name} aus der Notiz entfernen`"
                @click="deleteNode()"
            >
                <Trash2 class="size-4" />
            </button>
        </figcaption>
    </NodeViewWrapper>
</template>

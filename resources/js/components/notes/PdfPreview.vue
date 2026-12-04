<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import type { PDFDocumentProxy, RenderTask } from 'pdfjs-dist';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

/**
 * A PDF on small screens, where browsers show no PDF in an iframe: pdf.js
 * (loaded only here) draws one page at a time into a canvas. If that fails
 * (old browser, broken file), the file block still offers open/download.
 */
const props = defineProps<{ url: string; name: string }>();

const canvas = ref<HTMLCanvasElement | null>(null);
const page = ref(1);
const pages = ref(0);
const failed = ref(false);
let doc: PDFDocumentProxy | null = null;
let task: RenderTask | null = null;

async function draw() {
    if (!doc || !canvas.value) {
        return;
    }
    task?.cancel();
    const current = await doc.getPage(page.value);
    const width = canvas.value.parentElement?.clientWidth ?? 320;
    const base = current.getViewport({ scale: 1 });
    const ratio = window.devicePixelRatio || 1;
    const viewport = current.getViewport({
        scale: (width / base.width) * ratio,
    });
    canvas.value.width = viewport.width;
    canvas.value.height = viewport.height;
    canvas.value.style.width = `${viewport.width / ratio}px`;
    task = current.render({ canvas: canvas.value, viewport });
    try {
        await task.promise;
    } catch (e) {
        if ((e as Error).name !== 'RenderingCancelledException') {
            throw e;
        }
    }
}

onMounted(async () => {
    try {
        const pdfjs = await import('pdfjs-dist');
        const worker = await import('pdfjs-dist/build/pdf.worker.min.mjs?url');
        pdfjs.GlobalWorkerOptions.workerSrc = worker.default;
        doc = await pdfjs.getDocument({ url: props.url, withCredentials: true })
            .promise;
        pages.value = doc.numPages;
        await draw();
    } catch {
        failed.value = true;
    }
});

watch(page, () => void draw().catch(() => (failed.value = true)));

onBeforeUnmount(() => {
    task?.cancel();
    void doc?.loadingTask.destroy();
});
</script>

<template>
    <div v-if="!failed" class="bg-white" data-pdf-preview>
        <canvas
            ref="canvas"
            class="mx-auto block max-w-full"
            role="img"
            :aria-label="`${name}, Seite ${page} von ${pages || '…'}`"
        />
        <div
            v-if="pages > 1"
            class="flex items-center justify-center gap-2 border-t bg-muted/30 text-sm"
        >
            <button
                type="button"
                class="inline-flex size-11 items-center justify-center rounded-md hover:bg-accent disabled:opacity-40"
                aria-label="Vorige Seite"
                :disabled="page <= 1"
                @click="page--"
            >
                <ChevronLeft class="size-5" />
            </button>
            <span
                class="min-w-24 text-center text-muted-foreground"
                aria-live="polite"
                >Seite {{ page }} von {{ pages }}</span
            >
            <button
                type="button"
                class="inline-flex size-11 items-center justify-center rounded-md hover:bg-accent disabled:opacity-40"
                aria-label="Nächste Seite"
                :disabled="page >= pages"
                @click="page++"
            >
                <ChevronRight class="size-5" />
            </button>
        </div>
    </div>
</template>

<script setup lang="ts">
import { generateHTML } from '@tiptap/core';
import type { Extensions, JSONContent } from '@tiptap/core';
import { GripVertical } from '@lucide/vue';
import { onBeforeUnmount, ref } from 'vue';
import { Button } from '@/components/ui/button';

const props = defineProps<{
    /** Top-level blocks of the note (editor.getJSON().content). */
    blocks: JSONContent[];
    extensions: Extensions;
}>();

const emit = defineEmits<{
    done: [blocks: JSONContent[]];
    cancel: [];
}>();

type Item = { key: number; node: JSONContent; html: string; empty: boolean };

const items = ref<Item[]>(
    props.blocks.map((node, index) => {
        const html = generateHTML(
            { type: 'doc', content: [node] },
            props.extensions,
        );
        const empty = !(node.content ?? []).some(
            (child) =>
                child.type === 'text' && (child.text ?? '').trim() !== '',
        );

        return { key: index, node, html, empty };
    }),
);
const changed = ref(false);

// --- Drag with the handle (mouse and touch) --------------------------------
const list = ref<HTMLElement | null>(null);
const draggingKey = ref<number | null>(null);
let pointerY = 0;
let frame = 0;

function moveItem(from: number, to: number) {
    if (from === to || to < 0 || to >= items.value.length) {
        return;
    }
    const next = [...items.value];
    const [item] = next.splice(from, 1);
    next.splice(to, 0, item);
    items.value = next;
    changed.value = true;
}

function reorderAt(y: number) {
    const index = items.value.findIndex((i) => i.key === draggingKey.value);
    const cards =
        list.value?.querySelectorAll<HTMLElement>('[data-card]') ?? [];
    let target = index;
    cards.forEach((card, i) => {
        if (i === index) {
            return;
        }
        const rect = card.getBoundingClientRect();
        const middle = rect.top + rect.height / 2;
        if (i < index && y < middle) {
            target = Math.min(target, i);
        }
        if (i > index && y > middle) {
            target = Math.max(target, i);
        }
    });
    moveItem(index, target);
}

function autoScroll() {
    if (draggingKey.value === null) {
        return;
    }
    const edge = 64;
    const speed =
        pointerY < edge
            ? -Math.ceil((edge - pointerY) / 4)
            : pointerY > window.innerHeight - edge
              ? Math.ceil((pointerY - (window.innerHeight - edge)) / 4)
              : 0;
    if (speed) {
        window.scrollBy(0, speed);
        reorderAt(pointerY);
    }
    frame = requestAnimationFrame(autoScroll);
}

function onPointerDown(event: PointerEvent, key: number) {
    if (event.button !== 0) {
        return;
    }
    event.preventDefault();
    (event.currentTarget as HTMLElement).setPointerCapture(event.pointerId);
    draggingKey.value = key;
    pointerY = event.clientY;
    navigator.vibrate?.(10);
    frame = requestAnimationFrame(autoScroll);
}

function onPointerMove(event: PointerEvent) {
    if (draggingKey.value === null) {
        return;
    }
    pointerY = event.clientY;
    reorderAt(event.clientY);
}

function onPointerUp() {
    draggingKey.value = null;
    cancelAnimationFrame(frame);
}

onBeforeUnmount(() => cancelAnimationFrame(frame));

/** Keyboard: arrow keys on the handle move the paragraph. */
function onKey(event: KeyboardEvent, index: number) {
    if (event.key === 'ArrowUp' || event.key === 'ArrowDown') {
        event.preventDefault();
        const to = event.key === 'ArrowUp' ? index - 1 : index + 1;
        moveItem(index, to);
        requestAnimationFrame(() =>
            list.value
                ?.querySelectorAll<HTMLElement>('[data-handle]')
                [Math.max(0, Math.min(to, items.value.length - 1))]?.focus(),
        );
    }
}
</script>

<template>
    <div
        class="flex flex-col gap-3 px-3 pt-3 pb-[calc(6rem+env(safe-area-inset-bottom))] md:px-6"
    >
        <p class="text-sm text-muted-foreground">
            Absätze am Griff
            <GripVertical class="inline size-4 align-text-bottom" /> ziehen, um
            die Reihenfolge zu ändern.
        </p>

        <div ref="list">
            <TransitionGroup
                tag="ol"
                name="reorder"
                class="flex flex-col gap-2"
                aria-label="Absätze"
            >
                <li
                    v-for="(item, index) in items"
                    :key="item.key"
                    data-card
                    class="flex items-stretch overflow-hidden rounded-xl border bg-card shadow-xs transition-shadow"
                    :class="[
                        draggingKey === item.key
                            ? 'z-10 border-amber-500 shadow-lg ring-2 ring-amber-500/40'
                            : '',
                        item.empty
                            ? 'border-dashed bg-transparent shadow-none'
                            : '',
                    ]"
                >
                    <button
                        type="button"
                        data-handle
                        class="flex w-11 shrink-0 cursor-grab touch-none items-center justify-center border-r bg-muted/50 text-muted-foreground hover:bg-amber-50 hover:text-amber-700 focus-visible:bg-amber-50 focus-visible:outline-none active:cursor-grabbing dark:hover:bg-amber-500/10 dark:focus-visible:bg-amber-500/10"
                        :aria-label="`Absatz ${index + 1} verschieben (Pfeiltasten hoch/runter)`"
                        @pointerdown="onPointerDown($event, item.key)"
                        @pointermove="onPointerMove"
                        @pointerup="onPointerUp"
                        @pointercancel="onPointerUp"
                        @keydown="onKey($event, index)"
                    >
                        <GripVertical class="size-5" />
                    </button>
                    <div
                        v-if="item.empty"
                        class="flex min-h-9 flex-1 items-center px-3 text-xs text-muted-foreground"
                    >
                        Leerzeile
                    </div>
                    <!-- HTML from the note's own editor schema (no raw input) -->
                    <div
                        v-else
                        class="note-content min-w-0 flex-1 px-3 py-2.5 text-base leading-relaxed break-words select-none"
                        v-html="item.html"
                    />
                </li>
            </TransitionGroup>
        </div>
    </div>

    <div
        class="fixed inset-x-0 bottom-0 z-20 flex justify-end gap-2 border-t bg-background/95 px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] backdrop-blur md:static md:border-0 md:bg-transparent md:px-6 md:pb-6"
    >
        <Button variant="ghost" size="lg" @click="emit('cancel')">
            Abbrechen
        </Button>
        <Button
            size="lg"
            class="bg-amber-500 text-zinc-950 hover:bg-amber-400"
            @click="
                emit('done', changed ? items.map((i) => i.node) : props.blocks)
            "
        >
            Fertig
        </Button>
    </div>
</template>

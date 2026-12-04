<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { X } from '@lucide/vue';
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
} from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    TOUR_STEPS,
    declineTour,
    finishTour,
    goTo,
    offerTourOnce,
    savedTour,
    startTour,
    stopTour,
    tour,
} from '@/lib/tour';

// Guided tour (lib/tour.ts): goes to the page of each step, highlights its
// element and explains it in a small card. Offered once to demo guests and
// new accounts; the "Tour" button continues or starts over.

const page = usePage();
const user = computed(() => page.props.auth?.user);
const isDemo = computed(() => user.value?.is_demo === true);

const step = computed(() => TOUR_STEPS[tour.step]);
const total = TOUR_STEPS.length;
const rect = ref<DOMRect | null>(null);
const target = ref<Element | null>(null);
const next = ref<InstanceType<typeof Button> | null>(null);
const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const resumeStep = computed(() => (savedTour()?.step ?? 0) + 1);

function visit(url: string): Promise<void> {
    return new Promise((resolve) =>
        router.visit(url, { onFinish: () => resolve() }),
    );
}

function visible(el: Element | null): el is HTMLElement {
    if (!el) {
        return false;
    }
    const r = el.getBoundingClientRect();

    return r.width > 0 && r.height > 0;
}

/** Waits for the element of the step (pages load lazily, e.g. the galaxy). */
async function find(selector: string): Promise<Element | null> {
    for (let i = 0; i < 40; i++) {
        const el = document.querySelector(selector);
        if (visible(el)) {
            return el;
        }
        await new Promise((r) => setTimeout(r, 100));
    }

    return null;
}

let shown = 0;
async function show(): Promise<void> {
    const current = ++shown;
    target.value = null;
    rect.value = null;
    const s = step.value;
    if (
        s.url &&
        new URL(s.url, location.origin).pathname !== location.pathname
    ) {
        await visit(s.url);
    }
    const el = s.target ? await find(s.target) : null;
    if (current !== shown || !tour.active) {
        return;
    }
    el?.scrollIntoView({
        block: 'center',
        behavior: reduced ? 'auto' : 'smooth',
    });
    target.value = el;
    await nextTick();
    (next.value?.$el as HTMLElement | undefined)?.focus();
}

// Follows the element while the page scrolls or moves.
let frame = 0;
function track(): void {
    rect.value = visible(target.value)
        ? target.value.getBoundingClientRect()
        : null;
    frame = requestAnimationFrame(track);
}

const spot = computed(() => {
    const r = rect.value;
    if (!r) {
        return null;
    }
    const pad = 6;

    return {
        top: `${r.top - pad}px`,
        left: `${r.left - pad}px`,
        width: `${r.width + pad * 2}px`,
        height: `${r.height + pad * 2}px`,
    };
});
// The card stays out of the way: at the top when the element is low.
const cardOnTop = computed(
    () =>
        rect.value !== null &&
        rect.value.top + rect.value.height / 2 > window.innerHeight * 0.55,
);

function onKey(event: KeyboardEvent): void {
    if (!tour.active || tour.asking) {
        return;
    }
    if (event.key === 'Escape') {
        stopTour();
    } else if (event.key === 'ArrowRight') {
        goTo(tour.step + 1);
    } else if (event.key === 'ArrowLeft') {
        goTo(tour.step - 1);
    } else {
        return;
    }
    event.preventDefault();
}

watch(
    () => [tour.active, tour.step],
    () => {
        cancelAnimationFrame(frame);
        if (tour.active) {
            show();
            frame = requestAnimationFrame(track);
        }
    },
);

onMounted(() => {
    window.addEventListener('keydown', onKey);
    const created = Date.parse(String(user.value?.created_at ?? ''));
    offerTourOnce(isDemo.value || Date.now() - created < 3 * 24 * 3600 * 1000);
    if (tour.active) {
        show();
        frame = requestAnimationFrame(track);
    }
});
onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKey);
    cancelAnimationFrame(frame);
});

function onAskingClosed(open: boolean): void {
    if (!open) {
        if (tour.asking === 'offer') {
            declineTour();
        } else {
            tour.asking = false;
        }
    }
}
</script>

<template>
    <Teleport to="body">
        <div v-if="tour.active" class="fixed inset-0 z-[70]" data-tour-overlay>
            <!-- Dim everything but the highlighted element; clicks stay with the tour. -->
            <div
                v-if="spot"
                class="pointer-events-none absolute rounded-xl ring-2 ring-amber-400 transition-all duration-300 motion-reduce:transition-none"
                :style="{
                    ...spot,
                    boxShadow: '0 0 0 9999px rgb(0 0 0 / 0.55)',
                }"
            />
            <div v-else class="absolute inset-0 bg-black/55" />

            <section
                :key="tour.step"
                role="dialog"
                aria-labelledby="tour-title"
                aria-describedby="tour-text"
                class="absolute inset-x-3 mx-auto max-w-md animate-in rounded-2xl border bg-popover p-4 text-popover-foreground shadow-2xl fade-in motion-reduce:animate-none"
                :class="
                    cardOnTop
                        ? 'top-[calc(4.5rem+env(safe-area-inset-top))]'
                        : 'bottom-[calc(1rem+env(safe-area-inset-bottom))]'
                "
                data-tour-card
            >
                <div class="flex items-start gap-2">
                    <p class="mr-auto text-xs text-muted-foreground">
                        Schritt {{ tour.step + 1 }} von {{ total }}
                    </p>
                    <button
                        type="button"
                        class="-mt-2 -mr-2 flex size-11 items-center justify-center rounded-full text-muted-foreground hover:bg-accent md:size-8"
                        aria-label="Tour beenden"
                        @click="stopTour"
                    >
                        <X class="size-4" />
                    </button>
                </div>
                <h2 id="tour-title" class="font-semibold">{{ step.title }}</h2>
                <p id="tour-text" class="mt-1 text-sm text-muted-foreground">
                    {{ step.text }}
                    <template v-if="isDemo && step.demo">
                        {{ step.demo }}</template
                    >
                </p>
                <div class="mt-4 flex items-center gap-2">
                    <div class="mr-auto flex gap-1" aria-hidden="true">
                        <span
                            v-for="n in total"
                            :key="n"
                            class="size-1.5 rounded-full"
                            :class="
                                n - 1 === tour.step
                                    ? 'bg-amber-500'
                                    : 'bg-muted-foreground/30'
                            "
                        />
                    </div>
                    <Button
                        v-if="tour.step > 0"
                        variant="ghost"
                        class="h-11 md:h-9"
                        @click="goTo(tour.step - 1)"
                    >
                        Zurück
                    </Button>
                    <Button
                        ref="next"
                        class="h-11 md:h-9"
                        data-tour-next
                        @click="
                            tour.step + 1 < total
                                ? goTo(tour.step + 1)
                                : finishTour()
                        "
                    >
                        {{ tour.step + 1 < total ? 'Weiter' : 'Fertig' }}
                    </Button>
                </div>
            </section>
        </div>
    </Teleport>

    <Dialog :open="tour.asking !== false" @update:open="onAskingClosed">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>
                    {{
                        tour.asking === 'resume'
                            ? 'Tour fortsetzen?'
                            : 'Kurze Tour starten?'
                    }}
                </DialogTitle>
                <DialogDescription>
                    {{
                        tour.asking === 'resume'
                            ? `Du hattest bei Schritt ${resumeStep} von ${total} aufgehört.`
                            : 'In zwei Minuten durch das Wichtigste von Notes. Jederzeit unter „Tour“ in der Seitenleiste.'
                    }}
                </DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2">
                <template v-if="tour.asking === 'resume'">
                    <Button
                        variant="outline"
                        class="h-11 md:h-9"
                        data-tour-restart
                        @click="startTour(0)"
                    >
                        Neu starten
                    </Button>
                    <Button
                        class="h-11 md:h-9"
                        data-tour-resume
                        @click="startTour(resumeStep - 1)"
                    >
                        Bei Schritt {{ resumeStep }} weitermachen
                    </Button>
                </template>
                <template v-else>
                    <Button
                        variant="outline"
                        class="h-11 md:h-9"
                        @click="declineTour"
                    >
                        Später
                    </Button>
                    <Button
                        class="h-11 md:h-9"
                        data-tour-start
                        @click="startTour(0)"
                    >
                        Tour starten
                    </Button>
                </template>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>

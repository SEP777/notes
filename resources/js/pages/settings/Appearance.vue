<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { Check } from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import ThemeController from '@/actions/App/Http/Controllers/Settings/ThemeController';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import Heading from '@/components/Heading.vue';
import { applyTheme, isLightOnly, THEMES } from '@/lib/themes';
import type { ThemeId } from '@/lib/themes';
import { edit } from '@/routes/appearance';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Darstellung',
                href: edit(),
            },
        ],
    },
});

const page = usePage();
const current = computed<string>(
    () => (page.props.auth.user?.theme as string | undefined) ?? 'default',
);
const saving = ref<ThemeId | null>(null);

function choose(id: ThemeId) {
    if (id === current.value) {
        return;
    }
    const previous = current.value;
    applyTheme(id);
    router.patch(
        ThemeController.update.url(),
        { theme: id },
        {
            preserveScroll: true,
            onStart: () => (saving.value = id),
            onFinish: () => (saving.value = null),
            onError: () => {
                applyTheme(previous);
                toast.error('Theme konnte nicht gespeichert werden.');
            },
        },
    );
}
</script>

<template>
    <Head title="Darstellung" />

    <h1 class="sr-only">Darstellung</h1>

    <div class="space-y-10">
        <section class="space-y-4">
            <Heading
                variant="small"
                title="Theme"
                description="Das Aussehen von Notes – gilt für dein Konto auf allen Geräten."
            />
            <div
                role="radiogroup"
                aria-label="Theme"
                class="grid gap-3 sm:grid-cols-2"
            >
                <button
                    v-for="theme in THEMES"
                    :key="theme.id"
                    type="button"
                    role="radio"
                    :aria-checked="current === theme.id"
                    :data-theme-choice="theme.id"
                    class="group grid gap-3 rounded-xl border p-3 text-left transition-colors hover:bg-accent/50 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    :class="
                        current === theme.id
                            ? 'border-amber-500 ring-2 ring-amber-500/40'
                            : ''
                    "
                    @click="choose(theme.id)"
                >
                    <!-- Small preview of the look -->
                    <div
                        v-if="theme.id === 'default'"
                        class="flex h-24 overflow-hidden rounded-lg border bg-white"
                        aria-hidden="true"
                    >
                        <div class="w-1/4 bg-zinc-50 p-2">
                            <div
                                class="mb-1.5 h-2 w-full rounded bg-zinc-200"
                            />
                            <div class="h-2 w-3/4 rounded bg-zinc-200" />
                        </div>
                        <div class="relative flex-1 p-2">
                            <div class="mb-2 h-3 w-1/2 rounded bg-zinc-800" />
                            <div class="mb-1 h-2 w-full rounded bg-zinc-200" />
                            <div class="h-2 w-2/3 rounded bg-zinc-200" />
                            <div
                                class="absolute right-2 bottom-2 h-4 w-12 rounded-full bg-[#f59e0b]"
                            />
                        </div>
                    </div>
                    <div
                        v-else
                        class="flex h-24 flex-col overflow-hidden rounded-t-lg border-2 border-[#0831d9]"
                        style="background: #ece9d8"
                        aria-hidden="true"
                    >
                        <div
                            class="flex h-5 items-center justify-between px-1.5"
                            style="
                                background: linear-gradient(
                                    #0997ff,
                                    #0053ee 15%,
                                    #0050ee 40%,
                                    #06f 85%,
                                    #003dd7
                                );
                            "
                        >
                            <div class="h-1.5 w-12 rounded bg-white/90" />
                            <div class="flex gap-0.5">
                                <span
                                    class="size-2.5 rounded-sm border border-white bg-[#2a63f2]"
                                />
                                <span
                                    class="size-2.5 rounded-sm border border-white bg-[#e2482c]"
                                />
                            </div>
                        </div>
                        <div class="flex flex-1">
                            <div
                                class="w-1/4"
                                style="
                                    background: linear-gradient(
                                        #7ba2e7,
                                        #6375d6
                                    );
                                "
                            />
                            <div class="relative flex-1 p-2">
                                <div
                                    class="mb-1 h-2 w-full rounded-sm border border-[#7f9db9] bg-white"
                                />
                                <div
                                    class="h-2 w-2/3 rounded-sm bg-[#d6dff7]"
                                />
                                <div
                                    class="absolute right-2 bottom-2 h-4 w-12 rounded-full"
                                    style="
                                        background: linear-gradient(
                                            #5eac56,
                                            #3c9a3c 50%,
                                            #2e8b2e
                                        );
                                    "
                                />
                            </div>
                        </div>
                    </div>

                    <div class="flex items-start gap-2">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">{{ theme.name }}</p>
                            <p class="text-sm text-muted-foreground">
                                {{ theme.description }}
                            </p>
                        </div>
                        <span
                            class="flex size-6 shrink-0 items-center justify-center rounded-full border"
                            :class="
                                current === theme.id
                                    ? 'border-amber-500 bg-amber-500 text-white'
                                    : ''
                            "
                        >
                            <Check v-if="current === theme.id" class="size-4" />
                        </span>
                    </div>
                </button>
            </div>
        </section>

        <section class="space-y-4">
            <Heading
                variant="small"
                title="Hell oder dunkel"
                description="Farbschema auf diesem Gerät"
            />
            <AppearanceTabs v-if="!isLightOnly(current)" />
            <p
                v-else
                class="rounded-lg border border-dashed p-3 text-sm text-muted-foreground"
            >
                Das Theme „{{ THEMES.find((t) => t.id === current)?.name }}“
                gibt es nur hell. Mit „Standard“ kannst du wieder zwischen hell
                und dunkel wählen.
            </p>
        </section>
    </div>
</template>

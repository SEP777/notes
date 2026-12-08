<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowUp,
    Check,
    Lock,
    Palette,
    Pencil,
    Plus,
    RotateCcw,
    Trash2,
} from '@lucide/vue';
import { computed, ref, watch, watchEffect } from 'vue';
import { toast } from 'vue-sonner';
import ThemeController from '@/actions/App/Http/Controllers/Settings/ThemeController';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import Heading from '@/components/Heading.vue';
import ThemeEditor from '@/components/settings/ThemeEditor.vue';
import { Button } from '@/components/ui/button';
import { CORE_ENTRIES, addonKey, sortEntries } from '@/lib/sidebarOrder';
import { applyTheme, setOwnThemeCss } from '@/lib/themes';
import type { ThemeInfo } from '@/lib/themes';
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

const props = defineProps<{
    themes: ThemeInfo[];
    tokens: Record<string, string>;
    /** CSS of all own themes, so switching shows them right away. */
    css: string;
    /** Theme the admin set for this account: shown, but locked. */
    forced: { id: string; name: string } | null;
}>();

watchEffect(() => setOwnThemeCss(props.css));

// Order of the side menu (per account).
const menu = computed(() =>
    sortEntries(
        [
            ...CORE_ENTRIES,
            ...(page.props.addonSlots?.sidebar ?? [])
                .filter((e) => e.href)
                .map((e) => ({
                    key: addonKey(e.addon, e.href!),
                    label: e.label,
                })),
        ],
        page.props.sidebarOrder ?? [],
    ),
);

function moveEntry(index: number, by: -1 | 1) {
    const keys = menu.value.map((e) => e.key);
    const target = index + by;
    if (target < 0 || target >= keys.length) {
        return;
    }
    [keys[index], keys[target]] = [keys[target], keys[index]];
    saveMenu(keys);
}

const saveMenu = (order: string[]) =>
    router.patch(
        '/settings/appearance/menue',
        { order },
        { preserveScroll: true },
    );

const page = usePage();
const current = computed<string>(
    () =>
        props.forced?.id ??
        (page.props.auth.user?.theme as string | undefined) ??
        'default',
);
const currentTheme = computed(() =>
    props.themes.find((t) => t.id === current.value),
);
const saving = ref<string | null>(null);
// A new own theme is chosen by the server: show it once it is there.
watch(
    () => currentTheme.value?.id,
    () =>
        currentTheme.value &&
        applyTheme(currentTheme.value.id, currentTheme.value.lightOnly),
);

function choose(theme: ThemeInfo) {
    const id = theme.id;
    if (props.forced || id === current.value) {
        return;
    }
    const previous = currentTheme.value;
    applyTheme(id, theme.lightOnly);
    router.patch(
        ThemeController.update.url(),
        { theme: id },
        {
            preserveScroll: true,
            onStart: () => (saving.value = id),
            onFinish: () => (saving.value = null),
            onError: () => {
                applyTheme(previous?.id, previous?.lightOnly);
                toast.error('Theme konnte nicht gespeichert werden.');
            },
        },
    );
}

const editing = ref<ThemeInfo | null>(null);
const editorOpen = ref(false);
function openEditor(theme: ThemeInfo | null) {
    editing.value = theme;
    editorOpen.value = true;
}

const removing = ref<ThemeInfo | null>(null);
function remove() {
    if (!removing.value) {
        return;
    }
    router.delete(
        ThemeController.destroy.url(Number(removing.value.id.slice(1))),
        {
            preserveScroll: true,
            onFinish: () => (removing.value = null),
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
                title="Hell oder dunkel"
                description="Farbschema auf diesem Gerät – auch über den Knopf mit Sonne/Mond oben rechts"
            />
            <AppearanceTabs v-if="!currentTheme?.lightOnly" />
            <p
                v-else
                class="rounded-lg border border-dashed p-3 text-sm text-muted-foreground"
            >
                Das Theme „{{ currentTheme?.name }}“ gibt es nur hell. Mit
                „Standard“ kannst du wieder zwischen hell und dunkel wählen.
            </p>
        </section>
        <section class="space-y-4">
            <Heading
                variant="small"
                title="Theme"
                description="Das Aussehen von Notes – gilt für dein Konto auf allen Geräten."
            />
            <p
                v-if="forced"
                class="flex items-center gap-2 rounded-lg border border-dashed p-3 text-sm text-muted-foreground"
                data-theme-forced
            >
                <Lock class="size-4 shrink-0" aria-hidden="true" />
                Dein Admin hat das Theme „{{ forced.name }}“ für dich
                festgelegt. Du kannst es nicht ändern.
            </p>
            <div
                role="radiogroup"
                aria-label="Theme"
                class="grid gap-3 sm:grid-cols-2"
            >
                <button
                    v-for="theme in themes"
                    :key="theme.id"
                    type="button"
                    role="radio"
                    :aria-checked="current === theme.id"
                    :data-theme-choice="theme.id"
                    :disabled="!!forced"
                    :aria-disabled="!!forced"
                    class="group grid gap-3 rounded-xl border p-3 text-left transition-colors hover:bg-accent/50 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-70"
                    :class="
                        current === theme.id
                            ? 'border-amber-500 ring-2 ring-amber-500/40'
                            : ''
                    "
                    @click="choose(theme)"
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
                        v-else-if="theme.own && theme.light"
                        class="flex h-24 overflow-hidden rounded-lg border"
                        aria-hidden="true"
                        :style="{ background: theme.light.background }"
                    >
                        <div
                            class="w-1/4"
                            :style="{ background: theme.light.sidebar }"
                        />
                        <div class="relative flex-1 p-2">
                            <div
                                class="mb-2 h-3 w-1/2 rounded"
                                :style="{ background: theme.light.foreground }"
                            />
                            <div
                                class="h-5 w-full rounded"
                                :style="{ background: theme.light.card }"
                            />
                            <div
                                class="absolute right-2 bottom-2 h-4 w-12 rounded-full"
                                :style="{ background: theme.light.accent }"
                            />
                        </div>
                    </div>
                    <div
                        v-else-if="theme.id !== 'xp'"
                        class="flex h-24 items-center justify-center rounded-lg border bg-muted text-muted-foreground"
                        aria-hidden="true"
                    >
                        <Palette class="size-8" />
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
                    <div v-if="theme.own" class="flex gap-1" @click.stop>
                        <Button
                            variant="ghost"
                            size="sm"
                            class="min-h-11 md:min-h-8"
                            :data-edit-theme="theme.id"
                            @click="openEditor(theme)"
                        >
                            <Pencil /> Bearbeiten
                        </Button>
                        <Button
                            variant="ghost"
                            size="sm"
                            class="min-h-11 text-destructive md:min-h-8"
                            @click="removing = theme"
                        >
                            <Trash2 /> Löschen
                        </Button>
                    </div>
                </button>
            </div>
            <Button
                v-if="!forced"
                variant="outline"
                class="min-h-11"
                data-action="new-theme"
                @click="openEditor(null)"
            >
                <Plus /> Eigenes Theme
            </Button>
        </section>

        <section class="space-y-4" data-sidebar-order>
            <Heading
                variant="small"
                title="Seitenmenü"
                description="Reihenfolge der Einträge links – gilt für dein Konto."
            />
            <ol class="divide-y rounded-lg border">
                <li
                    v-for="(entry, i) in menu"
                    :key="entry.key"
                    class="flex items-center gap-1 px-3 py-1"
                >
                    <span class="flex-1">{{ entry.label }}</span>
                    <Button
                        variant="ghost"
                        size="icon"
                        class="size-11 md:size-9"
                        :disabled="i === 0"
                        :aria-label="`${entry.label} nach oben`"
                        @click="moveEntry(i, -1)"
                    >
                        <ArrowUp />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        class="size-11 md:size-9"
                        :disabled="i === menu.length - 1"
                        :aria-label="`${entry.label} nach unten`"
                        @click="moveEntry(i, 1)"
                    >
                        <ArrowDown />
                    </Button>
                </li>
            </ol>
            <Button
                v-if="(page.props.sidebarOrder ?? []).length"
                variant="outline"
                class="min-h-11"
                @click="saveMenu([])"
            >
                <RotateCcw /> Standard-Reihenfolge
            </Button>
        </section>
    </div>

    <ThemeEditor v-model:open="editorOpen" :tokens="tokens" :theme="editing" />
    <ConfirmDialog
        :open="removing !== null"
        :title="`Theme „${removing?.name}“ löschen?`"
        description="Ist es gerade eingestellt, gilt danach wieder „Standard“."
        confirm-label="Löschen"
        @update:open="(v) => !v && (removing = null)"
        @confirm="remove"
    />
</template>

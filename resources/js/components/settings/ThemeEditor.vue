<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import ThemeController from '@/actions/App/Http/Controllers/Settings/ThemeController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { ThemeInfo } from '@/lib/themes';

/** Make or change an own theme: a name and a few colours, light and optionally dark. */
const open = defineModel<boolean>('open', { required: true });
const props = defineProps<{
    tokens: Record<string, string>;
    /** null = new theme */
    theme: ThemeInfo | null;
}>();

const LIGHT: Record<string, string> = {
    background: '#ffffff',
    foreground: '#18181b',
    card: '#ffffff',
    primary: '#18181b',
    sidebar: '#fafafa',
    accent: '#f59e0b',
};
const DARK: Record<string, string> = {
    background: '#09090b',
    foreground: '#fafafa',
    card: '#18181b',
    primary: '#fafafa',
    sidebar: '#18181b',
    accent: '#fbbf24',
};

const name = ref('');
const light = ref<Record<string, string>>({ ...LIGHT });
const dark = ref<Record<string, string>>({ ...DARK });
const withDark = ref(false);
const errors = ref<Record<string, string>>({});
const busy = ref(false);

watch(open, (isOpen) => {
    if (!isOpen) {
        return;
    }
    name.value = props.theme?.name ?? '';
    light.value = { ...LIGHT, ...props.theme?.light };
    dark.value = { ...DARK, ...props.theme?.dark };
    withDark.value = props.theme ? !!props.theme.dark : true;
    errors.value = {};
});

function save() {
    const data = {
        name: name.value,
        light: light.value,
        dark: withDark.value ? dark.value : null,
    };
    const options = {
        preserveScroll: true,
        onStart: () => (busy.value = true),
        onFinish: () => (busy.value = false),
        onSuccess: () => (open.value = false),
        onError: (e: Record<string, string>) => (errors.value = e),
    };
    if (props.theme) {
        router.patch(
            ThemeController.save.url(Number(props.theme.id.slice(1))),
            data,
            options,
        );
    } else {
        router.post(ThemeController.store.url(), data, options);
    }
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{
                    theme ? 'Theme bearbeiten' : 'Eigenes Theme'
                }}</DialogTitle>
                <DialogDescription>
                    Wähle ein paar Farben – Notes macht daraus das ganze
                    Aussehen. Achte auf genug Kontrast zwischen Hintergrund und
                    Text.
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-5" data-theme-editor @submit.prevent="save">
                <div class="grid gap-2">
                    <Label for="theme-name">Name</Label>
                    <Input
                        id="theme-name"
                        v-model="name"
                        maxlength="60"
                        required
                        placeholder="z. B. Waldgrün"
                    />
                    <InputError :message="errors.name" />
                </div>

                <template
                    v-for="mode in withDark
                        ? (['light', 'dark'] as const)
                        : (['light'] as const)"
                    :key="mode"
                >
                    <fieldset class="grid gap-3">
                        <legend class="mb-2 text-sm font-medium">
                            {{ mode === 'light' ? 'Hell' : 'Dunkel' }}
                        </legend>
                        <!-- Small preview with the chosen colours -->
                        <div
                            class="flex h-16 overflow-hidden rounded-lg border"
                            aria-hidden="true"
                            :style="{
                                background: (mode === 'light' ? light : dark)
                                    .background,
                            }"
                        >
                            <div
                                class="w-1/4"
                                :style="{
                                    background: (mode === 'light'
                                        ? light
                                        : dark
                                    ).sidebar,
                                }"
                            />
                            <div class="relative flex-1 p-2">
                                <div
                                    class="mb-1.5 h-2.5 w-1/2 rounded"
                                    :style="{
                                        background: (mode === 'light'
                                            ? light
                                            : dark
                                        ).foreground,
                                    }"
                                />
                                <div
                                    class="h-4 w-2/3 rounded"
                                    :style="{
                                        background: (mode === 'light'
                                            ? light
                                            : dark
                                        ).card,
                                    }"
                                />
                                <div
                                    class="absolute right-2 bottom-2 flex gap-1"
                                >
                                    <span
                                        class="h-3 w-8 rounded-full"
                                        :style="{
                                            background: (mode === 'light'
                                                ? light
                                                : dark
                                            ).primary,
                                        }"
                                    />
                                    <span
                                        class="h-3 w-8 rounded-full"
                                        :style="{
                                            background: (mode === 'light'
                                                ? light
                                                : dark
                                            ).accent,
                                        }"
                                    />
                                </div>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <label
                                v-for="(label, token) in tokens"
                                :key="token"
                                class="flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border px-2 text-sm"
                            >
                                <input
                                    v-if="mode === 'light'"
                                    v-model="light[token]"
                                    type="color"
                                    class="size-8 shrink-0 cursor-pointer rounded border-0 bg-transparent p-0"
                                    :data-token="`light-${token}`"
                                />
                                <input
                                    v-else
                                    v-model="dark[token]"
                                    type="color"
                                    class="size-8 shrink-0 cursor-pointer rounded border-0 bg-transparent p-0"
                                    :data-token="`dark-${token}`"
                                />
                                <span class="leading-tight">{{ label }}</span>
                            </label>
                        </div>
                    </fieldset>
                </template>

                <label class="flex min-h-11 cursor-pointer items-center gap-3">
                    <Checkbox
                        class="size-5"
                        :model-value="withDark"
                        @update:model-value="(v) => (withDark = v === true)"
                    />
                    <span class="text-sm"
                        >Auch eine dunkle Variante (folgt Hell/Dunkel des
                        Geräts)</span
                    >
                </label>

                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="ghost"
                        size="lg"
                        @click="open = false"
                        >Abbrechen</Button
                    >
                    <Button
                        type="submit"
                        size="lg"
                        :disabled="busy"
                        data-action="save-theme"
                        >Speichern</Button
                    >
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>

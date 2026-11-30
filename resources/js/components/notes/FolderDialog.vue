<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { Check, Pipette } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import FolderController from '@/actions/App/Http/Controllers/Notes/FolderController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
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
import { Spinner } from '@/components/ui/spinner';
import FolderIcon from '@/components/notes/FolderIcon.vue';
import {
    DEFAULT_FOLDER_COLOR,
    FOLDER_COLORS,
    isPaletteColor,
} from '@/lib/folderColors';
import type { FolderRef } from '@/types';

const open = defineModel<boolean>('open', { required: true });

const props = defineProps<{
    /** Folder being renamed; null when creating a new one. */
    folder:
        | (FolderRef & { parent_id: number | null; color: string | null })
        | null;
    /** Parent for a new folder (null = top level). */
    parent: FolderRef | null;
}>();

const color = ref<string | null>(null);
watch(
    open,
    (isOpen) => {
        if (isOpen) {
            color.value = props.folder?.color ?? null;
        }
    },
    { immediate: true },
);

const customColor = computed(() =>
    isPaletteColor(color.value)
        ? DEFAULT_FOLDER_COLOR
        : (color.value as string),
);

const title = computed(() => {
    if (props.folder) {
        return 'Ordner bearbeiten';
    }

    return props.parent
        ? `Neuer Ordner in „${props.parent.name}“`
        : 'Neuer Ordner';
});

const formAction = computed(() =>
    props.folder
        ? FolderController.update.form(props.folder.id)
        : FolderController.store.form(),
);
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <Form
                :key="`${folder?.id ?? 'new'}-${parent?.id ?? 'root'}`"
                v-bind="formAction"
                :options="{ preserveScroll: true }"
                class="grid gap-5"
                v-slot="{ errors, processing }"
                @success="open = false"
            >
                <DialogHeader>
                    <DialogTitle>{{ title }}</DialogTitle>
                    <DialogDescription class="sr-only">
                        Name des Ordners
                    </DialogDescription>
                </DialogHeader>

                <input
                    v-if="folder?.parent_id || (!folder && parent)"
                    type="hidden"
                    name="parent_id"
                    :value="folder ? folder.parent_id : parent?.id"
                />

                <div class="grid gap-1.5">
                    <Label for="folder-name">Name</Label>
                    <Input
                        id="folder-name"
                        name="name"
                        required
                        maxlength="120"
                        autocomplete="off"
                        :default-value="folder?.name ?? ''"
                        placeholder="z. B. Rezepte"
                        class="h-11 text-base md:h-9 md:text-sm"
                        v-focus
                    />
                    <InputError :message="errors.name" />
                    <InputError :message="errors.parent_id" />
                </div>

                <fieldset class="grid gap-2">
                    <legend
                        class="mb-1.5 flex items-center gap-2 text-sm font-medium"
                    >
                        Farbe
                        <FolderIcon :color="color" class="size-5" />
                    </legend>
                    <input type="hidden" name="color" :value="color ?? ''" />
                    <div
                        class="flex flex-wrap gap-2"
                        role="radiogroup"
                        aria-label="Ordnerfarbe"
                    >
                        <button
                            type="button"
                            role="radio"
                            :aria-checked="color === null"
                            aria-label="Standard (Bernstein)"
                            title="Standard"
                            class="relative flex size-10 items-center justify-center rounded-full ring-offset-2 ring-offset-background transition focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            :class="
                                color === null ? 'ring-2 ring-foreground' : ''
                            "
                            :style="{ backgroundColor: DEFAULT_FOLDER_COLOR }"
                            @click="color = null"
                        >
                            <Check
                                v-if="color === null"
                                class="size-5 text-white drop-shadow"
                            />
                        </button>
                        <button
                            v-for="option in FOLDER_COLORS"
                            :key="option.value"
                            type="button"
                            role="radio"
                            :aria-checked="color === option.value"
                            :aria-label="option.name"
                            :title="option.name"
                            class="relative flex size-10 items-center justify-center rounded-full ring-offset-2 ring-offset-background transition focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            :class="
                                color === option.value
                                    ? 'ring-2 ring-foreground'
                                    : ''
                            "
                            :style="{ backgroundColor: option.value }"
                            @click="color = option.value"
                        >
                            <Check
                                v-if="color === option.value"
                                class="size-5 text-white drop-shadow"
                            />
                        </button>
                        <!-- Any colour: the system colour picker -->
                        <label
                            class="relative flex size-10 cursor-pointer items-center justify-center rounded-full border-2 border-dashed ring-offset-2 ring-offset-background focus-within:ring-2 focus-within:ring-ring"
                            :class="
                                !isPaletteColor(color)
                                    ? 'border-solid ring-2 ring-foreground'
                                    : 'border-muted-foreground/50'
                            "
                            :style="
                                !isPaletteColor(color)
                                    ? { backgroundColor: color as string }
                                    : undefined
                            "
                            title="Eigene Farbe wählen"
                        >
                            <Pipette
                                class="size-4"
                                :class="
                                    !isPaletteColor(color)
                                        ? 'text-white drop-shadow'
                                        : 'text-muted-foreground'
                                "
                            />
                            <span class="sr-only">Eigene Farbe wählen</span>
                            <input
                                type="color"
                                class="absolute inset-0 size-full cursor-pointer opacity-0"
                                :value="customColor"
                                @input="
                                    color = (
                                        $event.target as HTMLInputElement
                                    ).value.toLowerCase()
                                "
                            />
                        </label>
                    </div>
                    <InputError :message="errors.color" />
                </fieldset>

                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="ghost"
                        size="lg"
                        @click="open = false"
                        >Abbrechen</Button
                    >
                    <Button type="submit" size="lg" :disabled="processing">
                        <Spinner v-if="processing" />
                        {{ folder ? 'Speichern' : 'Anlegen' }}
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>

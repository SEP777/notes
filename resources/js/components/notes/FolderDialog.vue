<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { computed } from 'vue';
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
import type { FolderRef } from '@/types';

const open = defineModel<boolean>('open', { required: true });

const props = defineProps<{
    /** Folder being renamed; null when creating a new one. */
    folder: (FolderRef & { parent_id: number | null }) | null;
    /** Parent for a new folder (null = top level). */
    parent: FolderRef | null;
}>();

const title = computed(() => {
    if (props.folder) {
        return 'Ordner umbenennen';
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

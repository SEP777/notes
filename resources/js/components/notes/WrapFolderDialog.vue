<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { FolderUp } from '@lucide/vue';
import { computed, watch } from 'vue';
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

const open = defineModel<boolean>('open', { required: true });

const props = defineProps<{
    /** The note or folder that moves into the new folder. */
    item: { type: 'note' | 'folder'; id: number; name: string };
    /** Runs before sending, e.g. the editor saves its text first. */
    beforeSubmit?: () => Promise<void>;
}>();

const form = useForm<{
    name: string;
    note_id: number | null;
    folder_id: number | null;
}>({ name: '', note_id: null, folder_id: null });

watch(open, (isOpen) => {
    if (isOpen) {
        form.reset();
        form.clearErrors();
    }
});

const description = computed(() =>
    props.item.type === 'note'
        ? `Der neue Ordner entsteht an der Stelle der Notiz, „${props.item.name}“ wandert hinein.`
        : `Der neue Ordner entsteht an der Stelle von „${props.item.name}“, der Ordner wandert hinein.`,
);

async function submit() {
    await props.beforeSubmit?.();
    form.note_id = props.item.type === 'note' ? props.item.id : null;
    form.folder_id = props.item.type === 'folder' ? props.item.id : null;
    form.submit(FolderController.wrap(), {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <form class="grid gap-5" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2">
                        <FolderUp
                            class="size-5 text-amber-600 dark:text-amber-400"
                        />
                        Überordner erstellen
                    </DialogTitle>
                    <DialogDescription>{{ description }}</DialogDescription>
                </DialogHeader>

                <div class="grid gap-1.5">
                    <Label for="wrap-name">Name des neuen Ordners</Label>
                    <Input
                        id="wrap-name"
                        v-model="form.name"
                        required
                        maxlength="120"
                        autocomplete="off"
                        placeholder="z. B. Projekte"
                        class="h-11 text-base md:h-9 md:text-sm"
                        v-focus
                    />
                    <InputError :message="form.errors.name" />
                    <InputError
                        :message="form.errors.note_id || form.errors.folder_id"
                    />
                </div>

                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="ghost"
                        size="lg"
                        @click="open = false"
                        >Abbrechen</Button
                    >
                    <Button type="submit" size="lg" :disabled="form.processing">
                        <Spinner v-if="form.processing" />
                        Erstellen und verschieben
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>

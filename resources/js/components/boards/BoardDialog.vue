<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { computed } from 'vue';
import BoardController from '@/actions/App/Http/Controllers/Boards/BoardController';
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
    /** Board being renamed; null when creating one. */
    board: { id: number; name: string } | null;
    /** Folder for a new board (null = top level). */
    folder: { id: number; name: string } | null;
}>();

const formAction = computed(() =>
    props.board
        ? BoardController.update.form(props.board.id)
        : BoardController.store.form(),
);
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <Form
                :key="board?.id ?? `new-${folder?.id ?? 'root'}`"
                v-bind="formAction"
                :options="{ preserveScroll: true }"
                class="grid gap-5"
                v-slot="{ errors, processing }"
                @success="open = false"
            >
                <DialogHeader>
                    <DialogTitle>{{
                        board ? 'Pinwand umbenennen' : 'Neue Pinwand'
                    }}</DialogTitle>
                    <DialogDescription v-if="!board">
                        Die Pinwand zeigt alle Notizen
                        {{
                            folder
                                ? `aus „${folder.name}“ und seinen Unterordnern`
                                : 'aus allen Ordnern'
                        }}.
                    </DialogDescription>
                    <DialogDescription v-else class="sr-only">
                        Name der Pinwand
                    </DialogDescription>
                </DialogHeader>

                <input
                    v-if="!board && folder"
                    type="hidden"
                    name="folder_id"
                    :value="folder.id"
                />

                <div class="grid gap-1.5">
                    <Label for="board-name">Name</Label>
                    <Input
                        id="board-name"
                        name="name"
                        required
                        maxlength="120"
                        autocomplete="off"
                        :default-value="board?.name ?? ''"
                        placeholder="z. B. Ermittlung"
                        class="h-11 text-base md:h-9 md:text-sm"
                        v-focus
                    />
                    <InputError :message="errors.name" />
                    <InputError :message="errors.folder_id" />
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
                        {{ board ? 'Speichern' : 'Anlegen' }}
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>

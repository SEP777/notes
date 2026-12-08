<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import NoteTypeController from '@/actions/App/Http/Controllers/Admin/NoteTypeController';
import type { Account } from '@/components/admin/AddonAccessDialog.vue';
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

export type TypeAccess = 'all' | 'some' | 'none';

export interface SystemTypeAccess {
    id: number;
    label: string;
    access: TypeAccess;
    users: number[];
}

const open = defineModel<boolean>('open', { required: true });
const props = defineProps<{
    type: SystemTypeAccess | null;
    accounts: Account[];
}>();

const CHOICES: { value: TypeAccess; label: string; hint: string }[] = [
    { value: 'all', label: 'Alle Konten', hint: 'auch neue Konten' },
    {
        value: 'some',
        label: 'Nur ausgewählte Konten',
        hint: 'die du unten ankreuzt',
    },
    {
        value: 'none',
        label: 'Niemand',
        hint: 'vorhandene Notizen behalten den Typ, neue bekommen ihn nicht',
    },
];

const access = ref<TypeAccess>('all');
const users = ref<number[]>([]);
const filter = ref('');
const saving = ref(false);

// Start from the saved state each time the dialog opens.
watch(open, (isOpen) => {
    if (isOpen && props.type) {
        access.value = props.type.access;
        users.value = [...props.type.users];
        filter.value = '';
    }
});

const shown = computed(() => {
    const q = filter.value.trim().toLowerCase();

    return q
        ? props.accounts.filter((a) =>
              `${a.name} ${a.email}`.toLowerCase().includes(q),
          )
        : props.accounts;
});

function toggleUser(id: number, on: boolean) {
    users.value = on
        ? [...users.value, id]
        : users.value.filter((u) => u !== id);
}

function save() {
    if (!props.type) {
        return;
    }
    router.patch(
        NoteTypeController.access.url(props.type.id),
        {
            access: access.value,
            users: access.value === 'some' ? users.value : [],
        },
        {
            preserveScroll: true,
            onStart: () => (saving.value = true),
            onFinish: () => (saving.value = false),
            onSuccess: () => (open.value = false),
        },
    );
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Freigabe: {{ type?.label }}</DialogTitle>
                <DialogDescription
                    >Wer diesen Typ neuen Notizen geben darf. Lesen können ihn
                    alle, deren Notizen ihn schon haben.</DialogDescription
                >
            </DialogHeader>

            <fieldset class="grid gap-1">
                <legend class="mb-1 text-sm font-medium">Nutzen dürfen</legend>
                <label
                    v-for="choice in CHOICES"
                    :key="choice.value"
                    class="flex min-h-11 cursor-pointer items-center gap-3"
                >
                    <input
                        v-model="access"
                        type="radio"
                        :value="choice.value"
                        class="size-5 accent-amber-600"
                        :data-access="choice.value"
                    />
                    <span class="grid text-sm">
                        <span>{{ choice.label }}</span>
                        <span class="text-xs text-muted-foreground">{{
                            choice.hint
                        }}</span>
                    </span>
                </label>
            </fieldset>

            <div v-if="access === 'some'" class="grid gap-2">
                <Input
                    v-model="filter"
                    type="search"
                    placeholder="Konten filtern"
                    aria-label="Konten filtern"
                    class="h-11 text-base"
                />
                <div
                    class="max-h-60 divide-y overflow-y-auto rounded-lg border"
                >
                    <label
                        v-for="account in shown"
                        :key="account.id"
                        class="flex min-h-11 cursor-pointer items-center gap-3 px-3 py-2"
                        :data-account="account.id"
                    >
                        <Checkbox
                            class="size-5"
                            :model-value="users.includes(account.id)"
                            @update:model-value="
                                (value) =>
                                    toggleUser(account.id, value === true)
                            "
                        />
                        <span class="grid min-w-0 text-sm">
                            <span class="truncate">{{ account.name }}</span>
                            <span
                                class="truncate text-xs text-muted-foreground"
                                >{{ account.email }}</span
                            >
                        </span>
                    </label>
                </div>
                <p class="text-xs text-muted-foreground">
                    {{ users.length }} ausgewählt
                </p>
            </div>

            <DialogFooter class="gap-2">
                <Button variant="ghost" size="lg" @click="open = false"
                    >Abbrechen</Button
                >
                <Button size="lg" :disabled="saving" @click="save"
                    >Speichern</Button
                >
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>

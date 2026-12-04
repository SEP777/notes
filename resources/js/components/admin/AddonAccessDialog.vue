<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import SystemController from '@/actions/App/Http/Controllers/Admin/SystemController';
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

export interface AddonAccess {
    id: string;
    name: string;
    per_user: boolean;
    access: 'all' | 'some';
    forced: boolean;
    forced_theme: string | null;
    users: number[];
    themes: { id: string; name: string }[];
}

export interface Account {
    id: number;
    name: string;
    email: string;
}

const open = defineModel<boolean>('open', { required: true });
const props = defineProps<{ addon: AddonAccess | null; accounts: Account[] }>();

const access = ref<'all' | 'some'>('all');
const forced = ref(false);
const forcedTheme = ref<string | null>(null);
const users = ref<number[]>([]);
const filter = ref('');
const saving = ref(false);

// Start from the saved state each time the dialog opens.
watch(open, (isOpen) => {
    if (isOpen && props.addon) {
        access.value = props.addon.access;
        forced.value = props.addon.forced;
        forcedTheme.value = props.addon.forced_theme;
        users.value = [...props.addon.users];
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
    if (!props.addon) {
        return;
    }
    router.patch(
        SystemController.access.url(props.addon.id),
        {
            access: access.value,
            forced: forced.value,
            forced_theme: forcedTheme.value,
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
                <DialogTitle>Freigabe: {{ addon?.name }}</DialogTitle>
                <DialogDescription
                    >Wer dieses Addon nutzen darf und was fest eingestellt
                    ist.</DialogDescription
                >
            </DialogHeader>

            <fieldset class="grid gap-1">
                <legend class="mb-1 text-sm font-medium">Nutzen dürfen</legend>
                <label class="flex min-h-11 cursor-pointer items-center gap-3">
                    <input
                        v-model="access"
                        type="radio"
                        value="all"
                        class="size-5 accent-amber-600"
                        data-access="all"
                    />
                    <span class="text-sm">Alle Konten</span>
                </label>
                <label class="flex min-h-11 cursor-pointer items-center gap-3">
                    <input
                        v-model="access"
                        type="radio"
                        value="some"
                        class="size-5 accent-amber-600"
                        data-access="some"
                    />
                    <span class="text-sm">Nur ausgewählte Konten</span>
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

            <label
                v-if="addon?.per_user"
                class="flex min-h-11 cursor-pointer items-start gap-3"
            >
                <Checkbox
                    v-model="forced"
                    class="mt-0.5 size-5"
                    data-action="forced"
                />
                <span class="grid gap-0.5">
                    <span class="text-sm font-medium">Erzwingen</span>
                    <span class="text-xs text-muted-foreground"
                        >Für diese Konten immer an, sie können es nicht
                        ausschalten.</span
                    >
                </span>
            </label>

            <div v-if="addon?.themes.length" class="grid gap-1.5">
                <label for="forced-theme" class="text-sm font-medium"
                    >Theme festlegen</label
                >
                <select
                    id="forced-theme"
                    v-model="forcedTheme"
                    class="h-11 rounded-md border bg-background px-3 text-base md:h-9 md:text-sm"
                >
                    <option :value="null">Nicht festlegen</option>
                    <option
                        v-for="theme in addon.themes"
                        :key="theme.id"
                        :value="theme.id"
                    >
                        {{ theme.name }}
                    </option>
                </select>
                <p class="text-xs text-muted-foreground">
                    Ein festgelegtes Theme gilt für diese Konten fest; sie sehen
                    es unter Darstellung als gesperrt.
                </p>
            </div>

            <DialogFooter class="gap-2">
                <Button variant="ghost" size="lg" @click="open = false"
                    >Abbrechen</Button
                >
                <Button
                    size="lg"
                    :disabled="saving"
                    data-action="save-access"
                    @click="save"
                    >Speichern</Button
                >
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>

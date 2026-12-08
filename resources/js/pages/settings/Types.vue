<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Pencil, Plus, Shapes, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import NoteTypeController from '@/actions/App/Http/Controllers/Settings/NoteTypeController';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import Heading from '@/components/Heading.vue';
import TypeForm from '@/components/types/TypeForm.vue';
import { Button } from '@/components/ui/button';
import { fieldNames } from '@/lib/typeEditor';
import type { FieldPayload, TypeField } from '@/lib/typeEditor';
import { index } from '@/routes/note-types';

type OwnType = {
    id: number;
    key: string;
    label: string;
    fields: Record<string, TypeField>;
    notes: number;
};

defineProps<{
    types: OwnType[];
    kinds: Record<string, string>;
    allowed: boolean;
    max: number;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Eigene Typen', href: index() }],
    },
});

/** The type being edited; null with open = a new one. */
const editing = ref<OwnType | null>(null);
const open = ref(false);
const errors = ref<Record<string, string>>({});
const busy = ref(false);

function start(type: OwnType | null) {
    editing.value = type;
    errors.value = {};
    open.value = true;
}

function save(data: { label?: string; fields: FieldPayload[] }) {
    const options = {
        preserveScroll: true,
        onStart: () => (busy.value = true),
        onFinish: () => (busy.value = false),
        onSuccess: () => (open.value = false),
        onError: (e: Record<string, string>) => (errors.value = e),
    };
    if (editing.value) {
        router.patch(
            NoteTypeController.update.url(editing.value.id),
            data,
            options,
        );
    } else {
        router.post(NoteTypeController.store.url(), data, options);
    }
}

const deleting = ref<OwnType | null>(null);
const deleteOpen = computed({
    get: () => deleting.value !== null,
    set: (v: boolean) => {
        if (!v) {
            deleting.value = null;
        }
    },
});
function confirmDelete() {
    if (!deleting.value) {
        return;
    }
    router.delete(NoteTypeController.destroy.url(deleting.value.id), {
        preserveScroll: true,
        onFinish: () => (deleting.value = null),
    });
}
</script>

<template>
    <Head title="Eigene Typen" />

    <div class="space-y-6">
        <Heading
            variant="small"
            title="Eigene Typen"
            description="Lege eigene Notiz-Typen mit eigenen Feldern an, z. B. Rezept, Buch oder Pflanze. Sie gelten nur für dein Konto."
            help="notizen"
        />

        <p
            v-if="!allowed"
            class="rounded-md border border-amber-500/40 bg-amber-500/10 p-3 text-sm"
        >
            Dein Admin hat eigene Typen für dein Konto gesperrt. Vorhandene
            Typen bleiben an ihren Notizen, du kannst sie aber nicht ändern oder
            neuen Notizen geben.
        </p>

        <ul v-if="types.length" class="divide-y rounded-md border">
            <li
                v-for="t in types"
                :key="t.id"
                class="flex items-center gap-3 p-3"
                data-type-row
            >
                <Shapes class="size-5 shrink-0 text-muted-foreground" />
                <div class="min-w-0 flex-1">
                    <p class="font-medium">{{ t.label }}</p>
                    <p class="truncate text-sm text-muted-foreground">
                        {{ fieldNames(t.fields) }} ·
                        {{ t.notes === 1 ? '1 Notiz' : `${t.notes} Notizen` }}
                    </p>
                </div>
                <Button
                    v-if="allowed"
                    variant="ghost"
                    size="icon"
                    class="size-11"
                    :aria-label="`${t.label} bearbeiten`"
                    @click="start(t)"
                >
                    <Pencil />
                </Button>
                <Button
                    variant="ghost"
                    size="icon"
                    class="size-11"
                    :aria-label="`${t.label} löschen`"
                    @click="deleting = t"
                >
                    <Trash2 />
                </Button>
            </li>
        </ul>
        <p v-else class="text-sm text-muted-foreground">
            Noch keine eigenen Typen.
        </p>

        <Button
            v-if="allowed && !open && types.length < max"
            data-action="new-type"
            @click="start(null)"
        >
            <Plus /> Neuer Typ
        </Button>

        <TypeForm
            v-if="open"
            :key="editing?.id ?? 'new'"
            :kinds="kinds"
            :label="editing?.label ?? ''"
            :fields="editing?.fields ?? {}"
            :busy="busy"
            :errors="errors"
            :hint="
                editing
                    ? 'Entfernte Felder verschwinden aus den Notizen dieses Typs beim nächsten Speichern.'
                    : ''
            "
            @save="save"
            @cancel="open = false"
        />

        <ConfirmDialog
            v-model:open="deleteOpen"
            title="Typ löschen?"
            :description="
                deleting
                    ? `„${deleting.label}“ wird gelöscht. ${deleting.notes} Notiz(en) behalten ihren Text, verlieren aber Typ und Eigenschaften.`
                    : ''
            "
            confirm-label="Löschen"
            @confirm="confirmDelete"
        />
    </div>
</template>

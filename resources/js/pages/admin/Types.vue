<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    Lock,
    Pencil,
    Plus,
    Puzzle,
    Shapes,
    Trash2,
    UsersRound,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import NoteTypeController from '@/actions/App/Http/Controllers/Admin/NoteTypeController';
import type { Account } from '@/components/admin/AddonAccessDialog.vue';
import SystemTypeAccessDialog from '@/components/admin/SystemTypeAccessDialog.vue';
import type { TypeAccess } from '@/components/admin/SystemTypeAccessDialog.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import Heading from '@/components/Heading.vue';
import TypeForm from '@/components/types/TypeForm.vue';
import { Button } from '@/components/ui/button';
import { typeIcon } from '@/lib/noteTypeIcons';
import { fieldNames } from '@/lib/typeEditor';
import type { FieldPayload, TypeField } from '@/lib/typeEditor';
import { system, types as typesRoute } from '@/routes/admin';

type SystemType = {
    id: number;
    key: string;
    label: string;
    fields: Record<string, TypeField>;
    access: TypeAccess;
    users: number[];
    notes: number;
};

type BuiltInType = {
    key: string;
    label: string;
    /** Fields of the type itself: nobody can change them. */
    fixed: Record<string, TypeField>;
    /** Fields addons added. */
    addon: Record<string, TypeField & { addon: string | null }>;
    /** The admin's extra fields (keys "x_…"). */
    extra: Record<string, TypeField>;
};

const props = defineProps<{
    systemTypes: SystemType[];
    builtIn: BuiltInType[];
    kinds: Record<string, string>;
    max: number;
    accounts: Account[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'System', href: system() },
            { title: 'Notiz-Typen', href: typesRoute() },
        ],
    },
});

const busy = ref(false);
const errors = ref<Record<string, string>>({});

/** Which form is open: a system type (id or "new") or extra fields of a built-in type. */
const form = ref<
    | { kind: 'system'; type: SystemType | null }
    | { kind: 'extra'; type: BuiltInType }
    | null
>(null);

function openForm(next: NonNullable<typeof form.value>) {
    errors.value = {};
    form.value = next;
}

const requestOptions = {
    preserveScroll: true,
    onStart: () => (busy.value = true),
    onFinish: () => (busy.value = false),
    onSuccess: () => (form.value = null),
    onError: (e: Record<string, string>) => (errors.value = e),
};

function saveSystem(
    type: SystemType | null,
    data: { label?: string; fields: FieldPayload[] },
) {
    if (type) {
        router.patch(
            NoteTypeController.update.url(type.id),
            data,
            requestOptions,
        );
    } else {
        router.post(NoteTypeController.store.url(), data, requestOptions);
    }
}

function saveExtra(type: BuiltInType, data: { fields: FieldPayload[] }) {
    router.put(
        NoteTypeController.fields.url(type.key),
        { fields: data.fields },
        requestOptions,
    );
}

function accessText(type: SystemType): string {
    if (type.access === 'all') {
        return 'für alle Konten';
    }
    if (type.access === 'none') {
        return 'für niemanden';
    }

    return type.users.length === 1
        ? 'für 1 ausgewähltes Konto'
        : `für ${type.users.length} ausgewählte Konten`;
}

const notesText = (n: number) => (n === 1 ? '1 Notiz' : `${n} Notizen`);

const accessType = ref<SystemType | null>(null);
const accessOpen = ref(false);
function openAccess(type: SystemType) {
    accessType.value = type;
    accessOpen.value = true;
}

const deleting = ref<SystemType | null>(null);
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

const canAdd = computed(
    () => form.value === null && props.systemTypes.length < props.max,
);
</script>

<template>
    <Head title="Notiz-Typen" />

    <div class="mx-auto grid w-full max-w-3xl gap-8 p-4">
        <Heading
            title="Notiz-Typen"
            help="administration"
            description="Typen für alle Konten anlegen und die eingebauten Typen um Felder ergänzen."
        />

        <!-- Step 97: system types -->
        <section class="grid gap-4" aria-labelledby="system-types">
            <div>
                <h2 id="system-types" class="text-base font-semibold">
                    Systemtypen
                </h2>
                <p class="text-sm text-muted-foreground">
                    Typen, die du für alle, niemanden oder ausgewählte Konten
                    freigibst – z. B. „Kunde“ oder „Gerät“. Jedes Konto sieht
                    sie neben Person, Termin, Aufgabe und Projekt.
                </p>
            </div>

            <ul v-if="systemTypes.length" class="divide-y rounded-md border">
                <li
                    v-for="t in systemTypes"
                    :key="t.id"
                    class="flex items-center gap-3 p-3"
                    :data-system-type="t.key"
                >
                    <Shapes class="size-5 shrink-0 text-muted-foreground" />
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">{{ t.label }}</p>
                        <p class="truncate text-sm text-muted-foreground">
                            {{ fieldNames(t.fields) }}
                        </p>
                        <p class="text-sm text-muted-foreground">
                            {{ accessText(t) }} · {{ notesText(t.notes) }}
                        </p>
                    </div>
                    <Button
                        variant="ghost"
                        size="icon"
                        class="size-11"
                        :aria-label="`Freigabe für ${t.label}`"
                        data-action="access"
                        @click="openAccess(t)"
                    >
                        <UsersRound />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        class="size-11"
                        :aria-label="`${t.label} bearbeiten`"
                        @click="openForm({ kind: 'system', type: t })"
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
                Noch keine Systemtypen.
            </p>

            <TypeForm
                v-if="form?.kind === 'system'"
                :key="form.type?.id ?? 'new'"
                id-prefix="system-type"
                :kinds="kinds"
                :label="form.type?.label ?? ''"
                :fields="form.type?.fields ?? {}"
                :busy="busy"
                :errors="errors"
                :hint="
                    form.type
                        ? 'Entfernte Felder verschwinden aus den Notizen dieses Typs – in allen Konten – beim nächsten Speichern.'
                        : 'Ein neuer Systemtyp gilt zuerst für alle Konten; die Freigabe änderst du danach.'
                "
                @save="
                    (data) =>
                        saveSystem(
                            form?.kind === 'system' ? form.type : null,
                            data,
                        )
                "
                @cancel="form = null"
            />

            <div v-if="canAdd">
                <Button
                    data-action="new-system-type"
                    @click="openForm({ kind: 'system', type: null })"
                >
                    <Plus /> Neuer Systemtyp
                </Button>
            </div>
        </section>

        <!-- Step 98: extra fields on built-in types -->
        <section class="grid gap-4" aria-labelledby="extra-fields">
            <div>
                <h2 id="extra-fields" class="text-base font-semibold">
                    Felder ergänzen
                </h2>
                <p class="text-sm text-muted-foreground">
                    Ergänze die eingebauten Typen um eigene Felder, z. B.
                    „Spitzname“ bei Personen. Die festen Felder
                    <Lock class="inline size-3.5" aria-label="fest" /> bleiben
                    immer, wie sie sind.
                </p>
            </div>

            <article
                v-for="t in builtIn"
                :key="t.key"
                class="grid gap-3 rounded-md border p-3"
                :data-built-in="t.key"
            >
                <header class="flex items-center gap-3">
                    <component
                        :is="typeIcon(t.key)"
                        class="size-5 shrink-0 text-muted-foreground"
                    />
                    <h3 class="flex-1 font-medium">{{ t.label }}</h3>
                    <Button
                        v-if="form?.kind !== 'extra' || form.type.key !== t.key"
                        variant="outline"
                        data-action="edit-extra"
                        @click="openForm({ kind: 'extra', type: t })"
                    >
                        <Pencil /> Zusatzfelder
                    </Button>
                </header>

                <ul class="flex flex-wrap gap-1.5 text-sm">
                    <li
                        v-for="(f, key) in t.fixed"
                        :key="key"
                        class="inline-flex items-center gap-1 rounded-full bg-muted px-2.5 py-1 text-muted-foreground"
                    >
                        <Lock class="size-3" aria-hidden="true" />
                        {{ f.label }}
                    </li>
                    <li
                        v-for="(f, key) in t.addon"
                        :key="key"
                        class="inline-flex items-center gap-1 rounded-full bg-muted px-2.5 py-1 text-muted-foreground"
                        :title="`Von der Erweiterung ${f.addon ?? 'Kern'}`"
                    >
                        <Puzzle class="size-3" aria-hidden="true" />
                        {{ f.label }}
                    </li>
                    <li
                        v-for="(f, key) in t.extra"
                        :key="key"
                        class="inline-flex items-center rounded-full border border-amber-500/50 px-2.5 py-1"
                        data-extra-field
                    >
                        {{ f.label }}
                    </li>
                </ul>

                <TypeForm
                    v-if="form?.kind === 'extra' && form.type.key === t.key"
                    :id-prefix="`extra-${t.key}`"
                    :kinds="kinds"
                    :label="null"
                    :fields="t.extra"
                    :min-fields="0"
                    :busy="busy"
                    :errors="errors"
                    hint="Gilt für alle Konten. Entfernte Zusatzfelder verschwinden aus den Notizen beim nächsten Speichern."
                    @save="(data) => saveExtra(t, data)"
                    @cancel="form = null"
                />
            </article>
        </section>

        <SystemTypeAccessDialog
            v-model:open="accessOpen"
            :type="accessType"
            :accounts="accounts"
        />

        <ConfirmDialog
            v-model:open="deleteOpen"
            title="Systemtyp löschen?"
            :description="
                deleting
                    ? `„${deleting.label}“ wird gelöscht. ${notesText(deleting.notes)} in allen Konten behalten ihren Text, verlieren aber Typ und Eigenschaften.`
                    : ''
            "
            confirm-label="Löschen"
            @confirm="confirmDelete"
        />
    </div>
</template>

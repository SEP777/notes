<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowUp,
    Pencil,
    Plus,
    Shapes,
    Trash2,
    X,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import NoteTypeController from '@/actions/App/Http/Controllers/Settings/NoteTypeController';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/note-types';

type Field = { label: string; kind: string; options?: string[] };
type OwnType = {
    id: number;
    key: string;
    label: string;
    fields: Record<string, Field>;
    notes: number;
};
/** A field in the editor; key is empty for new fields (the server makes one). */
type DraftField = { key: string; label: string; kind: string; options: string };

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

const editing = ref<OwnType | null>(null);
const open = ref(false);
const label = ref('');
const fields = ref<DraftField[]>([]);
const errors = ref<Record<string, string>>({});
const busy = ref(false);

const withOptions = (kind: string) => kind === 'choice' || kind === 'choices';

function start(type: OwnType | null) {
    editing.value = type;
    label.value = type?.label ?? '';
    fields.value = type
        ? Object.entries(type.fields).map(([key, f]) => ({
              key,
              label: f.label,
              kind: f.kind,
              options: (f.options ?? []).join(', '),
          }))
        : [{ key: '', label: '', kind: 'text', options: '' }];
    errors.value = {};
    open.value = true;
}

function addField() {
    fields.value.push({ key: '', label: '', kind: 'text', options: '' });
}

function move(i: number, by: number) {
    const list = fields.value;
    const [f] = list.splice(i, 1);
    list.splice(i + by, 0, f);
}

function save() {
    const data = {
        label: label.value,
        fields: fields.value.map((f) => ({
            key: f.key || null,
            label: f.label,
            kind: f.kind,
            options: withOptions(f.kind)
                ? f.options
                      .split(',')
                      .map((o) => o.trim())
                      .filter(Boolean)
                : [],
        })),
    };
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

const errorList = computed(() => Object.values(errors.value));
const fieldSummary = (t: OwnType) =>
    Object.values(t.fields)
        .map((f) => f.label)
        .join(', ');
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
                        {{ fieldSummary(t) }} ·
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

        <form
            v-if="open"
            class="space-y-4 rounded-md border p-4"
            @submit.prevent="save"
        >
            <div class="grid gap-2">
                <Label for="type-label">Name</Label>
                <Input
                    id="type-label"
                    v-model="label"
                    maxlength="60"
                    placeholder="z. B. Rezept"
                    class="text-base"
                    required
                />
            </div>

            <fieldset class="space-y-3">
                <legend class="text-sm font-medium">Felder</legend>
                <div
                    v-for="(f, i) in fields"
                    :key="i"
                    class="space-y-2 rounded-md bg-muted/40 p-3"
                    data-field-row
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <Input
                            v-model="f.label"
                            maxlength="60"
                            placeholder="Feldname"
                            :aria-label="`Feldname ${i + 1}`"
                            class="min-w-40 flex-1 text-base"
                            required
                        />
                        <select
                            v-model="f.kind"
                            :aria-label="`Feldart ${i + 1}`"
                            class="h-11 rounded-md border bg-background px-2 text-base"
                        >
                            <option
                                v-for="(name, kind) in kinds"
                                :key="kind"
                                :value="kind"
                            >
                                {{ name }}
                            </option>
                        </select>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="size-11"
                            :disabled="i === 0"
                            aria-label="Nach oben"
                            @click="move(i, -1)"
                        >
                            <ArrowUp />
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="size-11"
                            :disabled="i === fields.length - 1"
                            aria-label="Nach unten"
                            @click="move(i, 1)"
                        >
                            <ArrowDown />
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="size-11"
                            :disabled="fields.length === 1"
                            aria-label="Feld entfernen"
                            @click="fields.splice(i, 1)"
                        >
                            <X />
                        </Button>
                    </div>
                    <Input
                        v-if="withOptions(f.kind)"
                        v-model="f.options"
                        placeholder="Vorschläge, mit Komma getrennt"
                        :aria-label="`Vorschläge ${i + 1}`"
                        class="text-base"
                    />
                </div>
                <Button
                    type="button"
                    variant="outline"
                    :disabled="fields.length >= 30"
                    @click="addField"
                >
                    <Plus /> Feld
                </Button>
            </fieldset>

            <ul
                v-if="errorList.length"
                class="list-disc pl-5 text-sm text-red-600 dark:text-red-400"
            >
                <li v-for="e in errorList" :key="e">{{ e }}</li>
            </ul>

            <p v-if="editing" class="text-sm text-muted-foreground">
                Entfernte Felder verschwinden aus den Notizen dieses Typs beim
                nächsten Speichern.
            </p>

            <div class="flex gap-2">
                <Button type="submit" :disabled="busy">Speichern</Button>
                <Button type="button" variant="ghost" @click="open = false"
                    >Abbrechen</Button
                >
            </div>
        </form>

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

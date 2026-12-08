<script setup lang="ts">
import { ArrowDown, ArrowUp, Plus, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    MAX_FIELDS,
    hasOptions,
    newField,
    toDrafts,
    toPayload,
} from '@/lib/typeEditor';
import type { FieldPayload, TypeField } from '@/lib/typeEditor';

/**
 * Form for a note type: name (optional) and fields with their kind. Used for
 * own types, the admin's system types and extra fields on built-in types.
 * Starts from the given values each time it is shown (mount it with v-if).
 */
const props = withDefaults(
    defineProps<{
        kinds: Record<string, string>;
        /** Name of the type; null = the form has no name (extra fields). */
        label?: string | null;
        fields?: Record<string, TypeField>;
        /** At least this many fields (0 = all may be removed). */
        minFields?: number;
        busy?: boolean;
        errors?: Record<string, string>;
        /** Short note above the buttons. */
        hint?: string;
        idPrefix?: string;
    }>(),
    {
        label: '',
        fields: () => ({}),
        minFields: 1,
        busy: false,
        errors: () => ({}),
        hint: '',
        idPrefix: 'type',
    },
);

const emit = defineEmits<{
    save: [data: { label?: string; fields: FieldPayload[] }];
    cancel: [];
}>();

const name = ref(props.label ?? '');
const drafts = ref(
    Object.keys(props.fields).length > 0
        ? toDrafts(props.fields)
        : props.minFields > 0
          ? [newField()]
          : [],
);

function move(i: number, by: number) {
    const [field] = drafts.value.splice(i, 1);
    drafts.value.splice(i + by, 0, field);
}

function submit() {
    emit('save', {
        ...(props.label !== null ? { label: name.value } : {}),
        fields: toPayload(drafts.value),
    });
}

const errorList = computed(() => Object.values(props.errors));
</script>

<template>
    <form class="space-y-4 rounded-md border p-4" @submit.prevent="submit">
        <div v-if="label !== null" class="grid gap-2">
            <Label :for="`${idPrefix}-label`">Name</Label>
            <Input
                :id="`${idPrefix}-label`"
                v-model="name"
                maxlength="60"
                placeholder="z. B. Rezept"
                class="text-base"
                required
            />
        </div>

        <fieldset class="space-y-3">
            <legend class="text-sm font-medium">Felder</legend>
            <p v-if="drafts.length === 0" class="text-sm text-muted-foreground">
                Keine Felder.
            </p>
            <div
                v-for="(f, i) in drafts"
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
                            v-for="(kindName, kind) in kinds"
                            :key="kind"
                            :value="kind"
                        >
                            {{ kindName }}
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
                        :disabled="i === drafts.length - 1"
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
                        :disabled="drafts.length <= minFields"
                        aria-label="Feld entfernen"
                        @click="drafts.splice(i, 1)"
                    >
                        <X />
                    </Button>
                </div>
                <Input
                    v-if="hasOptions(f.kind)"
                    v-model="f.options"
                    placeholder="Vorschläge, mit Komma getrennt"
                    :aria-label="`Vorschläge ${i + 1}`"
                    class="text-base"
                />
            </div>
            <Button
                type="button"
                variant="outline"
                :disabled="drafts.length >= MAX_FIELDS"
                data-action="add-field"
                @click="drafts.push(newField())"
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

        <p v-if="hint" class="text-sm text-muted-foreground">{{ hint }}</p>

        <div class="flex gap-2">
            <Button type="submit" :disabled="busy">Speichern</Button>
            <Button type="button" variant="ghost" @click="emit('cancel')"
                >Abbrechen</Button
            >
        </div>
    </form>
</template>

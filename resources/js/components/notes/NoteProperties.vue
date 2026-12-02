<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CalendarClock, Mail, Plus, UserRound, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Checkbox } from '@/components/ui/checkbox';
import { show as showNote, suggest } from '@/routes/notes';
import type { NoteTypeDefinition, NoteTypeField } from '@/types';

/**
 * Properties of a typed note (person, event, e-mail). Field definitions
 * come from the server (App\Support\NoteTypes); every change is emitted
 * with the whole properties object, the page saves it.
 */
const props = defineProps<{
    noteId: number;
    type: string;
    definition: NoteTypeDefinition;
    properties: Record<string, unknown>;
    /** Titles of the notes the properties point to. */
    refs: Record<string, string>;
}>();

const emit = defineEmits<{
    change: [properties: Record<string, unknown>];
}>();

const icons: Record<string, typeof UserRound> = {
    person: UserRound,
    event: CalendarClock,
    email: Mail,
};

const fields = computed(() => Object.entries(props.definition.fields));

function set(key: string, value: unknown) {
    const next = { ...props.properties };
    const empty =
        value === null ||
        value === '' ||
        value === false ||
        (Array.isArray(value) && value.length === 0);
    if (empty) {
        delete next[key];
    } else {
        next[key] = value;
    }
    emit('change', next);
}

const text = (key: string) => {
    const v = props.properties[key];

    return typeof v === 'string' ? v : '';
};
const values = (key: string): string[] => {
    const v = props.properties[key];

    return Array.isArray(v) ? v.map(String) : typeof v === 'string' ? [v] : [];
};
const ids = (key: string): number[] => {
    const v = props.properties[key];

    return (Array.isArray(v) ? v : v != null ? [v] : []).map(Number);
};

// --- Choices and lists: chips plus an input for own values -----------------
const drafts = ref<Record<string, string>>({});

function addValue(key: string, field: NoteTypeField, value: string) {
    const clean = value.trim();
    if (clean === '') {
        return;
    }
    if (field.kind === 'choice') {
        set(key, clean);
    } else if (!values(key).includes(clean)) {
        set(key, [...values(key), clean]);
    }
    drafts.value[key] = '';
}

function removeValue(key: string, field: NoteTypeField, value: string) {
    set(
        key,
        field.kind === 'choice' ? null : values(key).filter((v) => v !== value),
    );
}

function onDraftKey(event: KeyboardEvent, key: string, field: NoteTypeField) {
    if (event.key === 'Enter' || event.key === ',') {
        event.preventDefault();
        addValue(key, field, drafts.value[key] ?? '');
    }
}

const suggestions = (key: string, field: NoteTypeField) =>
    (field.options ?? []).filter((o) => !values(key).includes(o));

// --- References to other notes: search own notes ---------------------------
const titles = ref<Record<string, string>>({ ...props.refs });
const search = ref<{
    key: string;
    query: string;
    items: Array<{ id: number; title: string }>;
} | null>(null);
let searchTimer: ReturnType<typeof setTimeout> | undefined;

function onSearch(key: string, query: string) {
    search.value = {
        key,
        query,
        items: search.value?.key === key ? search.value.items : [],
    };
    clearTimeout(searchTimer);
    searchTimer = setTimeout(async () => {
        try {
            const res = await fetch(
                suggest({ query: { q: query, except: props.noteId } }).url,
                {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                },
            );
            const items = res.ok
                ? ((await res.json()) as Array<{ id: number; title: string }>)
                : [];
            if (search.value?.key === key) {
                search.value.items = items.filter(
                    (i) => !ids(key).includes(i.id),
                );
            }
        } catch {
            // Offline: no suggestions.
        }
    }, 150);
}

function closeSearch(key: string) {
    setTimeout(() => {
        if (search.value?.key === key) {
            search.value = null;
        }
    }, 200);
}

function addRef(
    key: string,
    field: NoteTypeField,
    item: { id: number; title: string },
) {
    titles.value[item.id] = item.title;
    set(key, field.kind === 'note' ? item.id : [...ids(key), item.id]);
    search.value = null;
}

function removeRef(key: string, field: NoteTypeField, id: number) {
    set(key, field.kind === 'note' ? null : ids(key).filter((i) => i !== id));
}

// --- Dates -------------------------------------------------------------------
function age(birthday: string): string {
    const born = new Date(birthday);
    if (Number.isNaN(born.getTime())) {
        return '';
    }
    const now = new Date();
    let years = now.getFullYear() - born.getFullYear();
    if (
        now.getMonth() < born.getMonth() ||
        (now.getMonth() === born.getMonth() && now.getDate() < born.getDate())
    ) {
        years--;
    }

    return years >= 0 ? `${years} Jahre` : '';
}

function readable(field: NoteTypeField, value: unknown): string {
    if (value == null) {
        return '–';
    }
    if (field.kind === 'bool') {
        return value ? 'ja' : 'nein';
    }
    if (field.kind === 'datetime' && typeof value === 'string') {
        const d = new Date(value);

        return Number.isNaN(d.getTime())
            ? value
            : d.toLocaleString('de-DE', {
                  dateStyle: 'medium',
                  timeStyle: 'short',
              });
    }

    return Array.isArray(value) ? value.join(', ') : String(value);
}

const inputClass =
    'h-11 w-full min-w-0 rounded-lg border border-input bg-transparent px-3 text-base outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';
const chipClass =
    'inline-flex min-h-9 items-center gap-1 rounded-full border px-3 text-sm';
</script>

<template>
    <section
        class="mx-4 mt-3 rounded-2xl border bg-muted/30 md:mx-6"
        :aria-label="`Eigenschaften: ${definition.label}`"
        data-note-properties
    >
        <h2
            class="flex items-center gap-2 border-b px-4 py-2.5 text-sm font-semibold"
        >
            <component
                :is="icons[type] ?? UserRound"
                class="size-4 text-amber-600 dark:text-amber-400"
            />
            {{ definition.label }}
        </h2>
        <dl class="divide-y">
            <div
                v-for="[key, field] in fields"
                :key="key"
                class="grid gap-1.5 px-4 py-2.5 sm:grid-cols-[8rem_1fr] sm:items-center sm:gap-3"
            >
                <dt class="text-sm text-muted-foreground">
                    <label :for="`prop-${key}`">{{ field.label }}</label>
                </dt>
                <dd class="min-w-0">
                    <!-- Read-only (e-mail): just the value -->
                    <span v-if="field.readonly" class="text-sm">{{
                        readable(field, properties[key])
                    }}</span>

                    <input
                        v-else-if="
                            field.kind === 'text' || field.kind === 'email'
                        "
                        :id="`prop-${key}`"
                        :type="
                            field.kind === 'email'
                                ? 'email'
                                : key === 'phone'
                                  ? 'tel'
                                  : 'text'
                        "
                        :value="text(key)"
                        :class="inputClass"
                        autocomplete="off"
                        @change="
                            set(
                                key,
                                (
                                    $event.target as HTMLInputElement
                                ).value.trim(),
                            )
                        "
                    />

                    <span
                        v-else-if="field.kind === 'date'"
                        class="flex items-center gap-3"
                    >
                        <input
                            :id="`prop-${key}`"
                            type="date"
                            :value="text(key)"
                            :class="[inputClass, 'max-w-48']"
                            @change="
                                set(
                                    key,
                                    ($event.target as HTMLInputElement).value,
                                )
                            "
                        />
                        <span
                            v-if="key === 'birthday' && text(key)"
                            class="text-sm text-muted-foreground"
                            >{{ age(text(key)) }}</span
                        >
                    </span>

                    <input
                        v-else-if="field.kind === 'datetime'"
                        :id="`prop-${key}`"
                        type="datetime-local"
                        :value="text(key)"
                        :class="[inputClass, 'max-w-60']"
                        @change="
                            set(key, ($event.target as HTMLInputElement).value)
                        "
                    />

                    <label
                        v-else-if="field.kind === 'bool'"
                        class="flex min-h-11 cursor-pointer items-center gap-3"
                    >
                        <Checkbox
                            :id="`prop-${key}`"
                            class="size-5"
                            :model-value="properties[key] === true"
                            @update:model-value="(v) => set(key, v === true)"
                        />
                        <span class="text-sm">{{ field.label }}</span>
                    </label>

                    <!-- Choice(s) and lists: chips, suggestions, own values -->
                    <div
                        v-else-if="
                            ['choice', 'choices', 'list'].includes(field.kind)
                        "
                        class="flex flex-wrap items-center gap-1.5"
                    >
                        <span
                            v-for="value in values(key)"
                            :key="value"
                            :class="[
                                chipClass,
                                'border-amber-500/40 bg-amber-500/15 pr-1 text-amber-900 dark:text-amber-100',
                            ]"
                        >
                            {{ value }}
                            <button
                                type="button"
                                class="inline-flex size-7 items-center justify-center rounded-full hover:bg-amber-500/20"
                                :aria-label="`${value} entfernen`"
                                @click="removeValue(key, field, value)"
                            >
                                <X class="size-3.5" />
                            </button>
                        </span>
                        <button
                            v-for="option in suggestions(key, field)"
                            :key="option"
                            type="button"
                            :class="[
                                chipClass,
                                'border-dashed text-muted-foreground hover:bg-accent',
                            ]"
                            @click="addValue(key, field, option)"
                        >
                            <Plus class="size-3.5" /> {{ option }}
                        </button>
                        <input
                            :id="`prop-${key}`"
                            v-model="drafts[key]"
                            type="text"
                            :placeholder="
                                field.kind === 'list'
                                    ? 'Hinzufügen …'
                                    : 'Eigener Wert …'
                            "
                            :class="[inputClass, 'h-9 w-36 flex-1 basis-36']"
                            enterkeyhint="done"
                            @keydown="onDraftKey($event, key, field)"
                            @blur="addValue(key, field, drafts[key] ?? '')"
                        />
                    </div>

                    <!-- References to own notes -->
                    <div
                        v-else-if="
                            field.kind === 'note' || field.kind === 'notes'
                        "
                        class="relative flex flex-wrap items-center gap-1.5"
                    >
                        <span
                            v-for="id in ids(key)"
                            :key="id"
                            :class="[
                                chipClass,
                                'border-violet-500/40 bg-violet-500/10 pr-1',
                            ]"
                        >
                            <Link
                                :href="showNote(id)"
                                class="text-violet-700 underline decoration-dotted underline-offset-4 dark:text-violet-300"
                                >{{ titles[id] ?? 'Notiz' }}</Link
                            >
                            <button
                                type="button"
                                class="inline-flex size-7 items-center justify-center rounded-full hover:bg-violet-500/20"
                                :aria-label="`${titles[id] ?? 'Notiz'} entfernen`"
                                @click="removeRef(key, field, id)"
                            >
                                <X class="size-3.5" />
                            </button>
                        </span>
                        <input
                            v-if="
                                field.kind === 'notes' || ids(key).length === 0
                            "
                            :id="`prop-${key}`"
                            type="search"
                            placeholder="Notiz suchen …"
                            :class="[inputClass, 'h-9 w-40 flex-1 basis-40']"
                            autocomplete="off"
                            @input="
                                onSearch(
                                    key,
                                    ($event.target as HTMLInputElement).value,
                                )
                            "
                            @focus="
                                onSearch(
                                    key,
                                    ($event.target as HTMLInputElement).value,
                                )
                            "
                            @blur="closeSearch(key)"
                        />
                        <ul
                            v-if="search?.key === key && search.items.length"
                            class="absolute top-full right-0 left-0 z-20 mt-1 max-h-60 overflow-y-auto rounded-xl border bg-popover p-1 shadow-lg"
                            role="listbox"
                            :aria-label="`${field.label} wählen`"
                        >
                            <li v-for="item in search.items" :key="item.id">
                                <button
                                    type="button"
                                    class="flex min-h-11 w-full items-center rounded-lg px-3 text-left text-sm hover:bg-accent"
                                    @mousedown.prevent="
                                        addRef(key, field, item)
                                    "
                                >
                                    {{ item.title }}
                                </button>
                            </li>
                        </ul>
                    </div>
                </dd>
            </div>
        </dl>
    </section>
</template>

<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { BookOpen, Search } from '@lucide/vue';
import { computed, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import { Input } from '@/components/ui/input';
import { index, show } from '@/routes/help';

type Chapter = {
    slug: string;
    title: string;
    description: string;
    text: string;
};

const props = defineProps<{
    chapters: Chapter[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Anleitung', href: index() }],
    },
});

const query = ref('');

const terms = computed(() =>
    query.value
        .toLocaleLowerCase('de-DE')
        .split(/\s+/)
        .filter((term) => term.length > 1),
);

/** Textausschnitt rund um den ersten Treffer. */
function snippet(text: string): string {
    const position = text.toLocaleLowerCase('de-DE').indexOf(terms.value[0]);
    const start = Math.max(position - 60, 0);

    return `${start > 0 ? '… ' : ''}${text.slice(start, start + 180).trim()} …`;
}

const results = computed(() =>
    props.chapters
        .map((chapter) => {
            if (terms.value.length === 0) {
                return { ...chapter, snippet: null };
            }

            const haystack =
                `${chapter.title} ${chapter.description} ${chapter.text}`.toLocaleLowerCase(
                    'de-DE',
                );

            return terms.value.every((term) => haystack.includes(term))
                ? {
                      ...chapter,
                      snippet: chapter.text
                          .toLocaleLowerCase('de-DE')
                          .includes(terms.value[0])
                          ? snippet(chapter.text)
                          : null,
                  }
                : null;
        })
        .filter((chapter) => chapter !== null),
);
</script>

<template>
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <Head title="Anleitung" />

        <Heading
            title="Anleitung"
            description="Die Anleitung zu Notes: was die App kann und wie du sie benutzt."
        />

        <div class="relative max-w-xl">
            <Search
                class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                aria-hidden="true"
            />
            <Input
                v-model="query"
                type="search"
                class="pl-9"
                placeholder="Suchen, z. B. „Titel“ oder „verschieben“"
                aria-label="In der Anleitung suchen"
            />
        </div>

        <p
            v-if="results.length === 0"
            class="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground"
            role="status"
        >
            Nichts gefunden. Versuche ein anderes Wort.
        </p>

        <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <li v-for="chapter in results" :key="chapter.slug">
                <Link
                    :href="show(chapter.slug)"
                    class="flex h-full flex-col gap-1 rounded-xl border p-4 transition-colors hover:bg-muted/40 focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                >
                    <span class="flex items-center gap-2 font-medium">
                        <BookOpen
                            class="size-4 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                        {{ chapter.title }}
                    </span>
                    <span class="text-sm text-muted-foreground">
                        {{ chapter.snippet ?? chapter.description }}
                    </span>
                </Link>
            </li>
        </ul>
    </div>
</template>

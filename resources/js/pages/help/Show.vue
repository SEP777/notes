<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { cn } from '@/lib/utils';
import { index, show } from '@/routes/help';

type ChapterLink = { slug: string; title: string };

defineProps<{
    chapter: {
        slug: string;
        title: string;
        html: string;
        sections: { id: string; title: string }[];
    };
    previous: ChapterLink | null;
    next: ChapterLink | null;
    chapters: ChapterLink[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Anleitung', href: index() }],
    },
});
</script>

<template>
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <Head :title="`Anleitung: ${chapter.title}`" />

        <div class="grid gap-8 lg:grid-cols-[13rem_minmax(0,1fr)]">
            <nav aria-label="Kapitel" class="hidden lg:block">
                <ul class="sticky top-4 flex flex-col gap-0.5 text-sm">
                    <li v-for="item in chapters" :key="item.slug">
                        <Link
                            :href="show(item.slug)"
                            :aria-current="
                                item.slug === chapter.slug ? 'page' : undefined
                            "
                            :class="
                                cn(
                                    'block rounded-md px-2 py-1.5 hover:bg-muted focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none',
                                    item.slug === chapter.slug &&
                                        'bg-muted font-medium',
                                )
                            "
                        >
                            {{ item.title }}
                        </Link>
                    </li>
                </ul>
            </nav>

            <article class="flex min-w-0 flex-col gap-6">
                <Heading :title="chapter.title" />

                <nav
                    v-if="chapter.sections.length > 1"
                    aria-label="Inhalt dieses Kapitels"
                    class="-mt-6 flex flex-wrap gap-x-4 gap-y-1 text-sm"
                >
                    <a
                        v-for="section in chapter.sections"
                        :key="section.id"
                        :href="`#${section.id}`"
                        class="text-muted-foreground underline-offset-4 hover:text-foreground hover:underline"
                    >
                        {{ section.title }}
                    </a>
                </nav>

                <!-- Inhalt aus den Markdown-Dateien des Repositorys (HTML entfernt). -->
                <div class="handbook" v-html="chapter.html" />

                <nav
                    aria-label="Weitere Kapitel"
                    class="flex flex-wrap justify-between gap-3 border-t pt-4 text-sm"
                >
                    <Link
                        v-if="previous"
                        :href="show(previous.slug)"
                        class="flex items-center gap-1 underline-offset-4 hover:underline"
                    >
                        <ChevronLeft class="size-4" aria-hidden="true" />
                        {{ previous.title }}
                    </Link>
                    <span v-else />
                    <Link
                        v-if="next"
                        :href="show(next.slug)"
                        class="flex items-center gap-1 underline-offset-4 hover:underline"
                    >
                        {{ next.title }}
                        <ChevronRight class="size-4" aria-hidden="true" />
                    </Link>
                </nav>
            </article>
        </div>
    </div>
</template>

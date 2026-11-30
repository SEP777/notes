<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CircleHelp } from '@lucide/vue';
import { show as helpChapter } from '@/routes/help';

type Props = {
    title: string;
    description?: string;
    variant?: 'default' | 'small';
    /** Slug eines Handbuch-Kapitels – zeigt ein „?“ neben dem Titel. */
    help?: string;
};

withDefaults(defineProps<Props>(), {
    variant: 'default',
});
</script>

<template>
    <header :class="variant === 'small' ? '' : 'mb-8 space-y-0.5'">
        <div class="flex items-center gap-2">
            <component
                :is="variant === 'small' ? 'h2' : 'h1'"
                :class="
                    variant === 'small'
                        ? 'mb-0.5 text-base font-medium'
                        : 'text-xl font-semibold tracking-tight'
                "
            >
                {{ title }}
            </component>
            <Link
                v-if="help"
                :href="helpChapter(help)"
                class="rounded-full text-muted-foreground hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                :aria-label="`Anleitung: ${title}`"
                title="Anleitung zu dieser Seite"
            >
                <CircleHelp class="size-4" aria-hidden="true" />
            </Link>
        </div>
        <p v-if="description" class="text-sm text-muted-foreground">
            {{ description }}
        </p>
    </header>
</template>

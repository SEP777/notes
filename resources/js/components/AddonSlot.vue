<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Puzzle } from '@lucide/vue';
import { computed } from 'vue';
import { addonComponent } from '@/lib/addons';

/**
 * A named place where switched-on addons add things (App\Addons\Addon::slot).
 * Entries with a component render it (with `context`), link entries a link.
 */
const props = withDefaults(
    defineProps<{
        name: string;
        context?: Record<string, unknown>;
        linkClass?: string;
    }>(),
    { context: () => ({}), linkClass: '' },
);

const page = usePage();
const entries = computed(() => page.props.addonSlots?.[props.name] ?? []);
</script>

<template>
    <template
        v-for="(entry, i) in entries"
        :key="`${entry.addon}-${entry.component ?? entry.href}-${i}`"
    >
        <component
            :is="addonComponent(entry)"
            v-if="addonComponent(entry)"
            :context="context"
            :data-addon-slot="name"
        />
        <Link
            v-else-if="entry.href"
            :href="entry.href"
            :class="linkClass"
            :data-addon-slot="name"
        >
            <Puzzle class="size-4 shrink-0" />
            <span>{{ entry.label }}</span>
        </Link>
    </template>
</template>

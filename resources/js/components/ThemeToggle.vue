<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Moon, Sun } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { useAppearance } from '@/composables/useAppearance';

const page = usePage();
const { resolvedAppearance, updateAppearance } = useAppearance();

// Themes that only exist in light have nothing to switch.
const lightOnly = computed(
    () =>
        (page.props.theme as { lightOnly?: boolean } | undefined)?.lightOnly ===
        true,
);
const dark = computed(() => resolvedAppearance.value === 'dark');
const label = computed(() =>
    dark.value ? 'Zu hell wechseln' : 'Zu dunkel wechseln',
);
</script>

<template>
    <Button
        v-if="!lightOnly"
        variant="ghost"
        size="icon"
        class="size-10 md:size-9"
        :aria-label="label"
        :title="label"
        data-theme-toggle
        @click="updateAppearance(dark ? 'light' : 'dark')"
    >
        <Sun v-if="dark" />
        <Moon v-else />
    </Button>
</template>

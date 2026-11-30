<script setup lang="ts">
import { Folder, FolderOpen } from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps<{
    color?: string | null;
    open?: boolean;
}>();

/** Own colour: outline in the colour, filling as a light tint of it. */
const style = computed(() =>
    props.color
        ? {
              color: props.color,
              fill: `color-mix(in oklab, ${props.color} 28%, transparent)`,
          }
        : undefined,
);
</script>

<template>
    <component
        :is="open ? FolderOpen : Folder"
        :style="style"
        :class="
            color ? '' : 'fill-amber-400/30 text-amber-600 dark:text-amber-400'
        "
        aria-hidden="true"
    />
</template>

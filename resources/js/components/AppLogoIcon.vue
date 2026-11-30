<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 40 40"
        :class="className"
        v-bind="$attrs"
    >
        <!-- note sheet with folded corner: the Notes mark -->
        <path
            fill="currentColor"
            fill-rule="evenodd"
            d="M9 3h16l9 9v21a4 4 0 0 1-4 4H9a4 4 0 0 1-4-4V7a4 4 0 0 1 4-4Zm15 2.5V11a2 2 0 0 0 2 2h5.5ZM11 18.5a1.5 1.5 0 0 0 0 3h18a1.5 1.5 0 0 0 0-3Zm0 6a1.5 1.5 0 0 0 0 3h18a1.5 1.5 0 0 0 0-3Zm0 6a1.5 1.5 0 0 0 0 3h11a1.5 1.5 0 0 0 0-3Z"
        />
    </svg>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { requestTour } from '@/lib/tour';

// Demo accounts (App\Support\Demo): a slim hint with the tour button.
const page = usePage();
const isDemo = computed(() => page.props.auth?.user?.is_demo === true);
</script>

<template>
    <div
        v-if="isDemo"
        class="flex flex-wrap items-center gap-x-3 gap-y-1 border-b border-amber-500/30 bg-amber-500/10 px-4 py-1.5 text-sm"
        data-demo-banner
    >
        <span class="mr-auto"
            ><strong>Demo</strong> – Daten werden nach 24 h gelöscht.</span
        >
        <button
            type="button"
            class="min-h-11 rounded-md px-2 font-medium text-amber-700 underline-offset-4 hover:underline md:min-h-8 dark:text-amber-400"
            @click="requestTour"
        >
            Tour
        </button>
    </div>
</template>

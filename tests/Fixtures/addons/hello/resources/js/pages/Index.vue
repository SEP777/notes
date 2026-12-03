<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';

defineProps<{ greeting: string }>();
</script>

<template>
    <Head title="Hallo" />
    <div class="p-4" data-hello-page>
        <Heading :title="greeting" description="Eine Seite aus einem Addon." />
    </div>
</template>

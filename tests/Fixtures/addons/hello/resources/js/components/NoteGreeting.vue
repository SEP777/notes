<script setup lang="ts">
defineProps<{ context: { note?: { id: number; title: string } } }>();
</script>

<template>
    <p class="px-2 py-2.5 text-sm" data-hello-greeting>
        Hallo, {{ context.note?.title || 'Notiz' }}!
    </p>
</template>

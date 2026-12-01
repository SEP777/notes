<script setup lang="ts">
import { onBeforeUnmount, onMounted } from 'vue';
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import CommandPalette from '@/components/CommandPalette.vue';
import QuickNote from '@/components/QuickNote.vue';
import { Toaster } from '@/components/ui/sonner';
import { startRemotePolling } from '@/lib/remoteCommands';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

// Claude can open or show things in this window (see lib/remoteCommands.ts).
let stopPolling: (() => void) | null = null;
onMounted(() => (stopPolling = startRemotePolling()));
onBeforeUnmount(() => stopPolling?.());
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent variant="sidebar" class="min-w-0 overflow-x-clip">
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />
            <slot />
            <QuickNote />
        </AppContent>
        <CommandPalette />
        <Toaster position="top-center" :duration="2500" />
    </AppShell>
</template>

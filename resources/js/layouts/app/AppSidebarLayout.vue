<script setup lang="ts">
import { onBeforeUnmount, onMounted } from 'vue';
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import CalendarRequestsHint from '@/components/calendar/CalendarRequestsHint.vue';
import CommandPalette from '@/components/CommandPalette.vue';
import DemoBanner from '@/components/DemoBanner.vue';
import GuidedTour from '@/components/GuidedTour.vue';
import QuickNote from '@/components/QuickNote.vue';
import { Toaster } from '@/components/ui/sonner';
import { forwardPaletteKey } from '@/lib/commandPalette';
import { startRemotePolling } from '@/lib/remoteCommands';
import {
    interceptBesideClicks,
    isEmbedded,
    reportNavigation,
} from '@/lib/workspace';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

// Claude can open or show things in this window (see lib/remoteCommands.ts)
// – only the top window listens, not the columns of the workspace.
const stops: Array<() => void> = [];
onMounted(() => {
    stops.push(isEmbedded ? forwardPaletteKey() : startRemotePolling());
    stops.push(interceptBesideClicks(), reportNavigation());
});
onBeforeUnmount(() => stops.forEach((stop) => stop()));
</script>

<template>
    <!-- A column of the workspace: just the page, no sidebar or header. -->
    <AppShell v-if="isEmbedded" variant="sidebar">
        <AppContent variant="sidebar" class="min-w-0 overflow-x-clip">
            <slot />
        </AppContent>
        <Toaster position="top-center" :duration="2500" />
    </AppShell>
    <AppShell v-else variant="sidebar">
        <AppSidebar />
        <AppContent variant="sidebar" class="min-w-0 overflow-x-clip">
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />
            <DemoBanner />
            <CalendarRequestsHint />
            <slot />
            <QuickNote />
        </AppContent>
        <CommandPalette />
        <GuidedTour />
        <Toaster position="top-center" :duration="2500" />
    </AppShell>
</template>

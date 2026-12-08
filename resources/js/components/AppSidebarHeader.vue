<script setup lang="ts">
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import VoiceCommand from '@/components/VoiceCommand.vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);
</script>

<template>
    <header
        data-app-titlebar
        class="flex h-14 shrink-0 items-center gap-2 border-b border-sidebar-border/70 px-3 pt-[env(safe-area-inset-top)] transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:h-16 md:px-4 md:px-6"
    >
        <div class="flex min-w-0 items-center gap-2">
            <SidebarTrigger class="-ml-1 size-10 md:size-7" />
            <!-- Phones get the back link inside the page instead of crumbs. -->
            <span class="font-medium md:hidden">{{ $page.props.name }}</span>
            <div
                v-if="breadcrumbs && breadcrumbs.length > 0"
                class="hidden min-w-0 md:block"
            >
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </div>
        </div>
        <div class="ml-auto flex shrink-0 items-center gap-2">
            <VoiceCommand />
            <ThemeToggle />
            <!-- Window buttons, only shown by the Windows XP theme (decoration) -->
            <div class="xp-window-buttons hidden" aria-hidden="true">
                <span class="xp-min" />
                <span class="xp-max" />
                <span class="xp-close" />
            </div>
        </div>
    </header>
</template>

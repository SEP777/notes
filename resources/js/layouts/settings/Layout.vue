<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl } from '@/lib/utils';
import { show as showAddons } from '@/routes/addons';
import { edit as editAppearance } from '@/routes/appearance';
import { index as typesIndex } from '@/routes/note-types';
import { show as showConnector } from '@/routes/connector';
import { show as showDevices } from '@/routes/devices';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

const page = usePage();
const sidebarNavItems = computed<NavItem[]>(() => [
    {
        title: 'Profil',
        href: editProfile(),
    },
    {
        title: 'Sicherheit',
        href: editSecurity(),
    },
    {
        title: 'Darstellung',
        href: editAppearance(),
    },
    {
        title: 'Eigene Typen',
        href: typesIndex(),
    },
    {
        title: 'Geräte (Kalender)',
        href: showDevices(),
    },
    {
        title: 'Claude verbinden',
        href: showConnector(),
    },
    {
        title: 'Erweiterungen',
        href: showAddons(),
    },
    // Settings pages of switched-on addons (slot "settings").
    ...(page.props.addonSlots?.settings ?? [])
        .filter((entry) => entry.href && entry.label)
        .map((entry) => ({ title: entry.label!, href: entry.href! })),
]);

const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <div class="px-4 py-6">
        <Heading
            title="Einstellungen"
            description="Profil, Sicherheit, Darstellung und Verbindungen"
        />

        <div class="flex flex-col lg:flex-row lg:space-x-12">
            <aside class="w-full max-w-xl lg:w-48">
                <nav
                    class="flex flex-col space-y-1 space-x-0"
                    aria-label="Einstellungen"
                >
                    <Button
                        v-for="item in sidebarNavItems"
                        :key="toUrl(item.href)"
                        variant="ghost"
                        :class="[
                            'w-full justify-start',
                            { 'bg-muted': isCurrentOrParentUrl(item.href) },
                        ]"
                        as-child
                    >
                        <Link :href="item.href">
                            <component :is="item.icon" class="h-4 w-4" />
                            {{ item.title }}
                        </Link>
                    </Button>
                </nav>
            </aside>

            <Separator class="my-6 lg:hidden" />

            <div class="flex-1 md:max-w-2xl">
                <section class="max-w-xl space-y-12">
                    <slot />
                </section>
            </div>
        </div>
    </div>
</template>

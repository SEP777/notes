<script setup lang="ts">
import { Head, router, setLayoutProps, usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, ref } from 'vue';
import GalaxyView from '@/components/galaxy/GalaxyView.vue';
import type { GalaxyFolder, GalaxyNote } from '@/lib/galaxyLayout';
import { onAppCommand } from '@/lib/remoteCommands';
import { galaxy } from '@/routes';

const props = defineProps<{
    folders: GalaxyFolder[];
    notes: GalaxyNote[];
    links: Array<[number, number]>;
    speed: number;
}>();

setLayoutProps({ breadcrumbs: [{ title: 'Galaxie', href: galaxy() }] });

// Something changed (voice command, Claude): load the data again and rebuild
// the galaxy where the camera was.
const version = ref(0);
const page = usePage();
onBeforeUnmount(
    onAppCommand((command) => {
        if (command.action !== 'changed') {
            return false;
        }
        router.reload({
            only: ['folders', 'notes', 'links', 'speed'],
            onSuccess: () => version.value++,
        });

        return true;
    }),
);
</script>

<template>
    <Head title="Galaxie" />
    <GalaxyView
        :key="`${version}:${page.url}`"
        :folders="props.folders"
        :notes="props.notes"
        :links="props.links"
        :keep-view="version > 0"
        :speed="props.speed"
    />
</template>

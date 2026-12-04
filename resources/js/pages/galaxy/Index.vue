<script setup lang="ts">
import { Head, router, setLayoutProps, usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, ref } from 'vue';
import GalaxyView from '@/components/galaxy/GalaxyView.vue';
import StarMap from '@/components/galaxy/StarMap.vue';
import type { GalaxyFolder, GalaxyNote } from '@/lib/galaxyLayout';
import { sendJson } from '@/lib/http';
import { onAppCommand } from '@/lib/remoteCommands';
import type { MapBoard } from '@/lib/starMap';
import { galaxy } from '@/routes';
import { view as galaxyViewRoute } from '@/routes/galaxy';

const props = defineProps<{
    folders: GalaxyFolder[];
    notes: GalaxyNote[];
    links: Array<[number, number]>;
    boards: MapBoard[];
    speed: number;
    /** What was used last: the 3D galaxy or the 2D star map. */
    view: 'galaxy' | 'map';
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
            only: ['folders', 'notes', 'links', 'boards', 'speed'],
            onSuccess: () => version.value++,
        });

        return true;
    }),
);

const iconButton =
    'flex size-11 items-center justify-center rounded-full border border-white/15 bg-black/45 text-white/85 backdrop-blur transition hover:bg-white/15 focus-visible:ring-2 focus-visible:ring-white/60 focus-visible:outline-none md:size-10';

const mode = ref(props.view);
/** Switch between galaxy and map; the choice is remembered for the next visit. */
function switchTo(next: 'galaxy' | 'map', show?: string) {
    mode.value = next;
    void sendJson(galaxyViewRoute().url, 'PATCH', { view: next }).catch(
        () => {},
    );
    if (show && next === 'galaxy') {
        // The galaxy reads ?zeige= when it is built.
        window.history.replaceState(
            window.history.state,
            '',
            galaxy({ query: { zeige: show } }).url,
        );
    }
}
</script>

<template>
    <Head title="Galaxie" />
    <StarMap
        v-if="mode === 'map'"
        :key="version"
        :folders="props.folders"
        :notes="props.notes"
        :boards="props.boards"
        :icon-button="iconButton"
        @switch-view="(show) => switchTo('galaxy', show)"
    />
    <GalaxyView
        v-else
        :key="`${version}:${page.url}:${mode}`"
        :folders="props.folders"
        :notes="props.notes"
        :links="props.links"
        :keep-view="version > 0"
        :speed="props.speed"
        @switch-view="switchTo('map')"
    />
</template>

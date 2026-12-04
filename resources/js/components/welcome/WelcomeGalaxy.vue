<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, shallowRef } from 'vue';
import type { GalaxyFolder, GalaxyNote } from '@/lib/galaxyLayout';
import { buildLayout } from '@/lib/galaxyLayout';
import type { GalaxyScene } from '@/lib/galaxyScene';

// The real galaxy of the app, with made-up sample data – loaded only once
// the section scrolls into view (three.js is a big chunk).

const day = '2026-11-01 10:00:00';
const folder = (
    id: number,
    name: string,
    parent: number | null,
    color: string,
): GalaxyFolder => ({ id, name, parent_id: parent, color, created_at: day });
const folders: GalaxyFolder[] = [
    folder(1, 'Eingang', null, '#f59e0b'),
    folder(2, 'Projekte', null, '#3b82f6'),
    folder(3, 'Garten', 2, '#22c55e'),
    folder(4, 'Reise nach Lissabon', 2, '#f97316'),
    folder(5, 'Rezepte', null, '#ef4444'),
    folder(6, 'Wissen', null, '#8b5cf6'),
    folder(7, 'Bücher', 6, '#eab308'),
    folder(8, 'Personen', null, '#14b8a6'),
];

let nextId = 1;
const note = (
    folderId: number | null,
    title: string,
    excerpt: string,
    type: string | null = null,
): GalaxyNote => ({
    id: nextId++,
    title,
    folder_id: folderId,
    excerpt,
    pinned: false,
    type_label: type,
    created_at: day,
    updated_at: day,
});
const notes: GalaxyNote[] = [
    note(1, 'Einkauf', 'Milch, Brot, Tomaten'),
    note(1, 'Idee: Fahrradtour', 'Route an der Isar entlang'),
    note(3, 'Hochbeet anlegen', 'Holz bestellen, Erde und Kompost besorgen'),
    note(3, 'Pflanzplan', 'Hochbeet: Tomaten, Basilikum ab Mai'),
    note(3, 'Gartentag', '9.–10. Dezember', 'Termin'),
    note(4, 'Packliste Lissabon', 'Reisepass, bequeme Schuhe'),
    note(4, 'Ideen vor Ort', 'Tram 28, Miradouro da Graça'),
    note(4, 'Flug nach Lissabon', '16. Dezember, 07:30', 'Termin'),
    note(2, 'Projekt-Besprechung', 'Sonntags 10:00', 'Termin'),
    note(5, 'Pasta mit Zitrone', 'Zitrone, Parmesan, Pfeffer'),
    note(5, 'Brot backen', 'Sauerteig, 60 % Wasser'),
    note(6, 'Zettelkasten-Methode', 'Jede Idee eine Notiz, verknüpft'),
    note(7, 'Atomic Habits', 'Kleine Gewohnheiten, große Wirkung'),
    note(7, 'Leseliste', 'Drei Bücher für den Winter'),
    note(8, 'Anna Berger', 'Freundin, Geburtstag 13. Dezember', 'Person'),
    note(8, 'Tom Keller', 'Arbeitskollege', 'Person'),
];
// Strings between notes (the purple threads of the galaxy board).
const links: Array<[number, number]> = [
    [3, 4],
    [3, 15],
    [7, 15],
    [6, 8],
    [12, 13],
    [5, 3],
];

const layout = buildLayout(folders, notes, null);
const folderName = new Map(folders.map((f) => [f.id, f.name]));

const root = ref<HTMLElement>();
const container = ref<HTMLElement>();
const scene = shallowRef<GalaxyScene | null>(null);
const failed = ref(false);
const labelEls = ref<HTMLElement[]>([]);
const selected = ref<{
    title: string;
    text: string;
    meta: string;
} | null>(null);

function updateLabels() {
    const s = scene.value;
    layout.folders.forEach((f, i) => {
        const el = labelEls.value[i];
        const p = s?.project(f.position);
        if (!el) {
            return;
        }
        el.style.opacity = p ? '1' : '0';
        if (!p) {
            return;
        }
        el.style.transform = `translate(${p.x}px, ${p.y}px) translate(-50%, 0.8rem)`;
    });
}

let observer: IntersectionObserver | undefined;
async function start() {
    if (!container.value || scene.value) {
        return;
    }
    try {
        const { GalaxyScene } = await import('@/lib/galaxyScene');
        const s = new GalaxyScene(container.value);
        s.setLayout(layout, links);
        // The page must keep scrolling: no wheel zoom here.
        s.controls.enableZoom = false;
        s.onFrame = updateLabels;
        scene.value = s;
    } catch {
        failed.value = true;
    }
}

onMounted(() => {
    if (typeof IntersectionObserver === 'undefined') {
        void start();

        return;
    }
    observer = new IntersectionObserver(
        (entries) => {
            if (entries.some((e) => e.isIntersecting)) {
                observer?.disconnect();
                void start();
            }
        },
        { rootMargin: '200px' },
    );
    if (root.value) {
        observer.observe(root.value);
    }
});
onBeforeUnmount(() => {
    observer?.disconnect();
    scene.value?.dispose();
});

let down: { x: number; y: number; t: number } | null = null;
function onPointerDown(event: PointerEvent) {
    down = { x: event.clientX, y: event.clientY, t: performance.now() };
}
function onPointerUp(event: PointerEvent) {
    const s = scene.value;
    if (!down || !s || !container.value) {
        return;
    }
    const moved = Math.hypot(event.clientX - down.x, event.clientY - down.y);
    const quick = performance.now() - down.t < 500;
    down = null;
    if (moved > 6 || !quick) {
        return;
    }
    const rect = container.value.getBoundingClientRect();
    const pick = s.pick(
        event.clientX - rect.left,
        event.clientY - rect.top,
        event.pointerType === 'touch' ? 32 : 22,
    );
    if (pick?.type === 'note') {
        const n = layout.notes.find((x) => x.id === pick.id)!;
        selected.value = {
            title: n.title,
            text: n.excerpt,
            meta: [n.type_label, folderName.get(n.folder_id ?? 0)]
                .filter(Boolean)
                .join(' · '),
        };
        s.select(n.position, 2.6);
        s.focus(n.position, 28);
    } else if (pick?.type === 'folder') {
        const f = layout.folders.find((x) => x.id === pick.id)!;
        selected.value = {
            title: f.name,
            text: `${f.noteCount} Notizen in diesem Ordner`,
            meta: 'Ordner',
        };
        s.select(f.position, 6);
        s.focus(f.position, 70);
    } else {
        close();
    }
}

function close() {
    selected.value = null;
    scene.value?.select(null);
    scene.value?.focus(null);
}
</script>

<template>
    <div
        ref="root"
        class="relative h-[26rem] overflow-hidden rounded-3xl bg-[#05060b] bg-[radial-gradient(ellipse_at_50%_35%,#1a1440_0%,#0b0b24_38%,#05060b_75%)] text-white ring-1 ring-white/10 md:h-[34rem]"
        data-welcome="galaxy"
    >
        <div
            ref="container"
            class="absolute inset-0 cursor-grab active:cursor-grabbing"
            role="img"
            aria-label="Beispiel-Galaxie: Ordner als Sterne, Notizen kreisen um sie, Verbindungen als Fäden"
            @pointerdown="onPointerDown"
            @pointerup="onPointerUp"
        />
        <div
            class="pointer-events-none absolute inset-0 overflow-hidden"
            aria-hidden="true"
        >
            <span
                v-for="f in layout.folders"
                :key="f.id"
                ref="labelEls"
                class="absolute top-0 left-0 text-[0.7rem] font-medium tracking-wide whitespace-nowrap text-white/80 uppercase"
                >{{ f.name }}</span
            >
        </div>
        <p
            v-if="failed"
            class="absolute inset-0 grid place-items-center p-6 text-center text-sm text-white/70"
        >
            Die 3D-Ansicht braucht WebGL – dein Browser bietet es gerade nicht
            an.
        </p>
        <p
            v-else-if="!selected"
            class="pointer-events-none absolute inset-x-0 bottom-3 text-center text-xs tracking-wide text-white/60"
        >
            Ziehen: drehen · Antippen: Details
        </p>
        <div
            v-if="selected"
            class="absolute inset-x-3 bottom-3 rounded-2xl border border-white/10 bg-zinc-950/80 p-4 backdrop-blur md:inset-x-auto md:right-4 md:bottom-4 md:w-72"
            role="status"
        >
            <p class="text-xs text-white/60">{{ selected.meta }}</p>
            <p class="mt-0.5 font-medium">{{ selected.title }}</p>
            <p class="mt-1 text-sm text-white/75">{{ selected.text }}</p>
            <button
                type="button"
                class="absolute top-1 right-1 grid size-11 place-items-center rounded-full text-white/60 hover:text-white"
                aria-label="Schließen"
                @click="close"
            >
                ×
            </button>
        </div>
    </div>
</template>

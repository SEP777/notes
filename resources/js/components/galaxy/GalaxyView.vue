<script setup lang="ts">
import AddonSlot from '@/components/AddonSlot.vue';
import { isEmbedded } from '@/lib/workspace';
import { Link, router } from '@inertiajs/vue3';
import {
    ChevronRight,
    ChevronsDownUp,
    ChevronsUpDown,
    FileText,
    Folder,
    History,
    Map as MapIcon,
    Maximize2,
    Minimize2,
    Pause,
    Play,
    Scan,
    Search,
    Sparkles,
    Spline,
    X,
} from '@lucide/vue';
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    shallowRef,
    watch,
} from 'vue';
import {
    buildLayout,
    galaxyPassage,
    savedGalaxyView,
} from '@/lib/galaxyLayout';
import type {
    GalaxyFolder,
    GalaxyNote,
    FolderNode,
    NoteNode,
} from '@/lib/galaxyLayout';
import type { GalaxyScene, Pick } from '@/lib/galaxyScene';
import { typeOut } from '@/lib/typeOut';
import { onAppCommand, provideViewContext } from '@/lib/remoteCommands';
import { formatListDate } from '@/lib/date';
import { show as showFolder } from '@/routes/folders';
import { note as galaxyNote, speed as galaxySpeed } from '@/routes/galaxy';
import { sendJson } from '@/lib/http';
import { index as notesIndex, show as showNote } from '@/routes/notes';
import { galaxy } from '@/routes';

const props = defineProps<{
    folders: GalaxyFolder[];
    notes: GalaxyNote[];
    links: Array<[number, number, boolean?]>;
    /** Rebuilt after a change: keep camera and toggles. */
    keepView?: boolean;
    /** Tempo of the orbits, saved with the account (1, 2, 5, 10). */
    speed?: number;
}>();
const emit = defineEmits<{ switchView: [] }>();

// The whole tree (also folders merged into a system or outside the root).
const treeById = new Map(props.folders.map((f) => [f.id, f]));
// A folder as its own galaxy (/galaxie?ordner=12): for very deep trees.
const rootId = (() => {
    const id = Number(
        new URLSearchParams(window.location.search).get('ordner'),
    );

    return treeById.has(id) ? id : null;
})();
const rootFolder = rootId !== null ? treeById.get(rootId)! : null;
const layout = buildLayout(props.folders, props.notes, rootId);
const folderById = new Map(layout.folders.map((f) => [f.id, f]));
const noteById = new Map(layout.notes.map((n) => [n.id, n]));
/** Notes behind a wormhole → the folder whose wormhole leads to them. */
const beyondOf = new Map(
    [...layout.beyond].flatMap(([gate, list]) =>
        list.map((n) => [n.id, gate] as const),
    ),
);
const reducedMotion = window.matchMedia(
    '(prefers-reduced-motion: reduce)',
).matches;
// The top galaxy needs no way back.
if (rootId === null) {
    galaxyPassage.trail = [];
}
/** Arrived through a wormhole (or back out of one): the view starts dark. */
const arriving = galaxyPassage.mode;
/** The dark veil while switching galaxies. */
const veil = ref(arriving !== null);
let passing = false;

/**
 * Switch to another galaxy without loading the page: the view darkens, the
 * new galaxy is built behind the veil and appears ('in': from afar, 'out':
 * out of the wormhole we came through).
 */
function passTo(root: number | null, mode: 'in' | 'out', show?: string) {
    if (passing) {
        return;
    }
    passing = true;
    if (mode === 'in') {
        galaxyPassage.trail.push(rootId);
    }
    galaxyPassage.mode = mode;
    galaxyPassage.from = rootId;
    galaxyPassage.fullscreen = fullscreen.value;
    veil.value = true;
    const query: Record<string, string | number> = {};
    if (root !== null) {
        query.ordner = root;
    }
    if (show) {
        query.zeige = show;
    }
    window.setTimeout(
        () => router.push({ url: galaxy({ query }).url, preserveState: true }),
        reducedMotion ? 0 : 450,
    );
}

/** The galaxies above this one: null (the whole galaxy) and the ancestors of the root folder. */
function aboveGalaxies(): Set<number | null> {
    const above = new Set<number | null>([null]);
    let id = rootFolder?.parent_id ?? null;
    while (id !== null && !above.has(id)) {
        above.add(id);
        id = treeById.get(id)?.parent_id ?? null;
    }

    return above;
}

/** Zoomed far out of a folder's galaxy: back the way we came. */
function leave() {
    let back = galaxyPassage.trail.pop();
    // Only a galaxy above this one (the trail may be from other visits).
    if (back === undefined || !aboveGalaxies().has(back)) {
        galaxyPassage.trail = [];
        back = rootFolder?.parent_id ?? null;
    }
    passTo(back, 'out');
}

/**
 * Breadcrumbs: the galaxies we came through (wormholes), from the whole
 * galaxy down to this one. A click goes straight back to that galaxy.
 */
const crumbs = (() => {
    if (!rootFolder) {
        return [];
    }
    const above = aboveGalaxies();
    const via = galaxyPassage.trail.filter(
        (id, i, all) => above.has(id) && all.indexOf(id) === i,
    );
    if (via[0] !== null) {
        via.unshift(null);
    }

    return via.map((id) => ({
        id,
        name: id === null ? 'Galaxie' : (treeById.get(id)?.name ?? ''),
    }));
})();

function goCrumb(index: number) {
    galaxyPassage.trail = crumbs.slice(0, index).map((c) => c.id);
    passTo(crumbs[index].id, 'out');
}

/** Wormhole to pass when the dive arrives, and what to show behind it. */
let diving: { gate: number; show?: string } | null = null;

/**
 * Into a folder's own galaxy. A wormhole is flown into first (zooming into
 * it does the rest), other folders just switch.
 */
function enter(gate: number, show?: string) {
    const folder = folderById.get(gate);
    const s = scene.value;
    if (folder && folder.mergedCount > 0 && s && !reducedMotion) {
        diving = { gate, show };
        s.focus(folder.position, 1, 0, 1600);

        return;
    }
    passTo(gate, 'in', show);
}

/** „Durch das Wurmloch“ / „Als eigene Galaxie“: a plain click passes. */
function onDrill(event: MouseEvent, gate: number) {
    if (
        event.button !== 0 ||
        event.ctrlKey ||
        event.metaKey ||
        event.shiftKey
    ) {
        return;
    }
    event.preventDefault();
    enter(gate);
}

/**
 * Something behind a wormhole: fly through it, i.e. open the folder as its
 * own galaxy and show it there (it may lie behind the next wormhole).
 */
function throughWormhole(
    gate: number,
    pick: { type: 'note' | 'folder'; id: number },
) {
    enter(gate, `${pick.type}-${pick.id}`);
}

function path(folderId: number | null): string {
    const names: string[] = [];
    let id = folderId;
    let guard = 0;
    while (id !== null && guard++ < 50) {
        const folder = treeById.get(id);
        if (!folder) {
            break;
        }
        names.unshift(folder.name);
        id = folder.parent_id;
    }

    // Deep trees: first / … / the last two, so the card stays readable.
    if (names.length > 4) {
        names.splice(1, names.length - 3, '…');
    }

    return names.length ? names.join(' / ') : 'Notizen';
}

// --- Collapsed folders: their notes (incl. subfolders) are hidden ----------------
const COLLAPSED_KEY = 'notes.galaxy.collapsed';
function loadCollapsed(): Set<number> {
    try {
        const ids = JSON.parse(localStorage.getItem(COLLAPSED_KEY) ?? '[]');

        return new Set(
            Array.isArray(ids) ? ids.filter((id) => treeById.has(id)) : [],
        );
    } catch {
        return new Set();
    }
}
const collapsed = ref(loadCollapsed());
watch(collapsed, (ids) => {
    try {
        localStorage.setItem(COLLAPSED_KEY, JSON.stringify([...ids]));
    } catch {
        // Private mode etc.: collapsing still works for this visit.
    }
});

/** Is this folder or one of its parents collapsed? */
function isCollapsed(folderId: number | null): boolean {
    let id = folderId;
    let guard = 0;
    while (id !== null && guard++ < 50) {
        if (collapsed.value.has(id)) {
            return true;
        }
        id = treeById.get(id)?.parent_id ?? null;
    }

    return false;
}
const hiddenNotes = computed(
    () =>
        new Set(
            layout.notes
                .filter((n) => isCollapsed(n.folder_id))
                .map((n) => n.id),
        ),
);

function toggleCollapsed(folderId: number) {
    const next = new Set(collapsed.value);
    if (!next.delete(folderId)) {
        next.add(folderId);
    }
    collapsed.value = next;
}

/** Open every collapsed folder above this one (to show a note in it). */
function expandTo(folderId: number | null) {
    const next = new Set(collapsed.value);
    let id = folderId;
    let guard = 0;
    while (id !== null && guard++ < 50) {
        next.delete(id);
        id = treeById.get(id)?.parent_id ?? null;
    }
    collapsed.value = next;
}

/** Notes in this folder and all its subfolders. */
function notesBelow(folderId: number): number {
    return layout.notes.filter((n) => {
        let id = n.folder_id;
        let guard = 0;
        while (id !== null && guard++ < 50) {
            if (id === folderId) {
                return true;
            }
            id = treeById.get(id)?.parent_id ?? null;
        }

        return false;
    }).length;
}

// --- Scene ---------------------------------------------------------------------
const container = ref<HTMLElement | null>(null);
const scene = shallowRef<GalaxyScene | null>(null);
const failed = ref(false);
/** What went wrong (shown small, helps to tell WebGL from other causes). */
const failure = ref('');
const labelEls = ref<HTMLElement[]>([]);
const card = ref<HTMLElement | null>(null);

// --- Full screen: covers sidebar and header; uses the browser's full screen
// where it exists (not on iPhone), otherwise just fills the window.
const root = ref<HTMLElement | null>(null);
// Kept when passing to another galaxy (in-page; the browser's full screen
// ends with the old view).
const fullscreen = ref(arriving !== null && galaxyPassage.fullscreen);
/** Until then the old view's full screen ending is not ours to follow. */
const ignoreExitUntil = arriving !== null ? performance.now() + 2000 : 0;
async function setFullscreen(on: boolean) {
    fullscreen.value = on;
    try {
        if (
            on &&
            root.value?.requestFullscreen &&
            !document.fullscreenElement
        ) {
            await root.value.requestFullscreen();
        } else if (!on && document.fullscreenElement) {
            await document.exitFullscreen();
        }
    } catch {
        // Not allowed here: the in-page full screen still works.
    }
}
function onFullscreenChange() {
    // Left with the browser's own gesture (Esc, back): leave ours too.
    if (
        !document.fullscreenElement &&
        fullscreen.value &&
        performance.now() > ignoreExitUntil
    ) {
        fullscreen.value = false;
    }
}
function onFullscreenKey(event: KeyboardEvent) {
    if (
        event.key === 'Escape' &&
        fullscreen.value &&
        !document.fullscreenElement
    ) {
        void setFullscreen(false);
    }
}
document.addEventListener('fullscreenchange', onFullscreenChange);
window.addEventListener('keydown', onFullscreenKey);
onBeforeUnmount(() => {
    document.removeEventListener('fullscreenchange', onFullscreenChange);
    window.removeEventListener('keydown', onFullscreenKey);
    if (document.fullscreenElement) {
        void document.exitFullscreen().catch(() => {});
    }
});

// On phones the card covers the lower part of the view: keep the selected
// star (and its threads) above it.
const timeBar = ref<HTMLElement | null>(null);
let cardObserver: ResizeObserver | null = null;
watch([card, timeBar, scene], ([cardEl, barEl, s]) => {
    cardObserver?.disconnect();
    cardObserver = null;
    if (!s) {
        return;
    }
    const panels = [cardEl, barEl].filter((el) => el !== null);
    if (panels.length === 0) {
        s.setBottomInset(0);

        return;
    }
    const update = () => {
        const narrow = window.matchMedia('(max-width: 767px)').matches;
        const height = root.value?.clientHeight ?? 0;
        const top = Math.min(...panels.map((el) => el.offsetTop));
        s.setBottomInset(narrow && height ? height - top + 12 : 0);
    };
    cardObserver = new ResizeObserver(update);
    panels.forEach((el) => cardObserver?.observe(el));
});
onBeforeUnmount(() => cardObserver?.disconnect());
const labelFolders = layout.folders
    .slice()
    .sort((a, b) => a.depth - b.depth)
    .slice(0, 250);

function updateLabels() {
    const s = scene.value;
    if (!s) {
        return;
    }
    labelFolders.forEach((folder, i) => {
        const el = labelEls.value[i];
        if (!el) {
            return;
        }
        const p = s.project(folder.position);
        // Deeper rings only get names when you come closer.
        const visibleUntil =
            folder.depth === 1
                ? layout.radius * 4
                : (layout.radius * 2.2) / folder.depth;
        if (
            !p ||
            p.distance > visibleUntil ||
            timeHidden.value.folders.has(folder.id)
        ) {
            el.style.opacity = '0';

            return;
        }
        el.style.opacity = String(
            Math.min(1, (visibleUntil - p.distance) / (visibleUntil * 0.35)),
        );
        el.style.transform = `translate(${p.x}px, ${p.y}px) translate(-50%, 0.9rem)`;
    });
}

onMounted(async () => {
    if (!container.value) {
        return;
    }
    try {
        const { GalaxyScene } = await import('@/lib/galaxyScene');
        const s = new GalaxyScene(container.value);
        s.setLayout(layout, props.links);
        const { position, target } = savedGalaxyView;
        if (props.keepView && position && target) {
            s.camera.position.set(position.x, position.y, position.z);
            s.controls.target.set(target.x, target.y, target.z);
            s.controls.update();
        }
        s.setAutoRotate(autoRotate.value);
        s.setOrbits(motion.value);
        s.setSpeed(speed.value);
        s.setLinksVisible(showLinks.value);
        s.onFrame = updateLabels;
        s.onWormhole = (id) =>
            passTo(id, 'in', diving?.gate === id ? diving.show : undefined);
        if (rootId !== null) {
            s.onLeave = leave;
        }
        scene.value = s;
        sessionStorage.removeItem('notes.galaxy.reloaded');

        galaxyPassage.mode = null;
        if (arriving === 'in') {
            s.arrive();
        } else if (arriving === 'out' && galaxyPassage.from !== null) {
            const from = galaxyPassage.from;
            const folder = folderById.get(layout.mergedInto.get(from) ?? from);
            if (folder) {
                selected.value = { type: 'folder', folder };
                s.select(folder.position, 6);
                s.emerge(folder.position);
            }
        }
        // Lift the veil once the new galaxy is drawn.
        requestAnimationFrame(() => (veil.value = false));

        // „Vollbild“ from another page: ?vollbild=1
        const params = new URLSearchParams(window.location.search);
        // Drop the one-off parameters, keep ?ordner=.
        const dropParam = (name: string) => {
            const url = new URL(window.location.href);
            url.searchParams.delete(name);
            window.history.replaceState(window.history.state, '', url);
        };
        if (params.get('vollbild') === '1') {
            void setFullscreen(true);
            dropParam('vollbild');
        }

        // „Öffne Motor auf der Karte“ from another page: ?zeige=note-12
        const wanted = params.get('zeige');
        const match = wanted?.match(/^(note|folder)-(\d+)$/);
        if (match) {
            const id = Number(match[2]);
            pendingFly =
                match[1] === 'note'
                    ? { type: 'note', id }
                    : { type: 'folder', id };
            dropParam('zeige');
        }
        if (pendingFly) {
            const pick = pendingFly;
            pendingFly = null;
            choose(pick, true);
        }
    } catch (error) {
        console.error(error);
        const message = error instanceof Error ? error.message : String(error);
        // After an update an open tab may ask for files that are gone: load
        // the page once more (only once, so a real fault does not loop).
        if (
            /dynamically imported module|Importing a module script failed|Failed to fetch/i.test(
                message,
            ) &&
            !sessionStorage.getItem('notes.galaxy.reloaded')
        ) {
            sessionStorage.setItem('notes.galaxy.reloaded', '1');
            window.location.reload();

            return;
        }
        failure.value = message;
        failed.value = true;
    }
});

onBeforeUnmount(() => {
    const s = scene.value;
    if (s) {
        savedGalaxyView.position = s.camera.position.clone();
        savedGalaxyView.target = s.controls.target.clone();
        savedGalaxyView.autoRotate = autoRotate.value;
        savedGalaxyView.showLinks = showLinks.value;
        s.dispose();
    }
});

// --- Picking (tap / click without dragging) ----------------------------------------
type Selected =
    | { type: 'core' }
    | { type: 'folder'; folder: FolderNode }
    | { type: 'note'; note: NoteNode };
const selected = shallowRef<Selected | null>(null);
let down: { x: number; y: number; t: number; button: number } | null = null;

function onPointerDown(event: PointerEvent) {
    down = {
        x: event.clientX,
        y: event.clientY,
        t: performance.now(),
        button: event.button,
    };
}

function onPointerUp(event: PointerEvent) {
    if (!down || !scene.value || !container.value) {
        return;
    }
    const moved = Math.hypot(event.clientX - down.x, event.clientY - down.y);
    const quick = performance.now() - down.t < 500;
    const button = down.button;
    down = null;
    // Only a plain left click / tap selects (the middle button moves the view).
    if (moved > 6 || !quick || button !== 0) {
        return;
    }
    const rect = container.value.getBoundingClientRect();
    const pick = scene.value.pick(
        event.clientX - rect.left,
        event.clientY - rect.top,
        event.pointerType === 'touch' ? 32 : 22,
    );
    // Double tap / double click: into a wormhole, or out at the black hole.
    const now = performance.now();
    const twice =
        lastTap !== null &&
        now - lastTap.t < 400 &&
        Math.hypot(event.clientX - lastTap.x, event.clientY - lastTap.y) < 30;
    lastTap = twice ? null : { x: event.clientX, y: event.clientY, t: now };
    if (twice && pick?.type === 'folder') {
        const gate = layout.mergedInto.get(pick.id) ?? pick.id;
        if ((folderById.get(gate)?.mergedCount ?? 0) > 0) {
            enter(gate);

            return;
        }
    }
    if (twice && pick?.type === 'core' && rootId !== null) {
        leave();

        return;
    }
    choose(pick, true);
}
let lastTap: { x: number; y: number; t: number } | null = null;

/** A flight asked for before the 3D scene was ready. */
let pendingFly: Pick | null = null;

/**
 * Select a star. With fly the camera flies there and the star becomes the
 * pivot: dragging circles around it until it is deselected.
 */
function choose(pick: Pick | null, fly: boolean) {
    const s = scene.value;
    if (!s && pick && fly) {
        pendingFly = pick;
    }
    if (!pick) {
        selected.value = null;
        s?.select(null);
        s?.focus(null);

        return;
    }
    if (pick.type === 'core') {
        selected.value = { type: 'core' };
        s?.select({ x: 0, y: 0, z: 0 }, 9);
        if (fly) {
            s?.focus({ x: 0, y: 0, z: 0 }, layout.radius * 1.2);
        }
    } else if (pick.type === 'folder') {
        const gate = layout.mergedInto.get(pick.id);
        if (gate !== undefined && fly) {
            throughWormhole(gate, pick);

            return;
        }
        const folder = folderById.get(gate ?? pick.id);
        if (!folder) {
            return;
        }
        selected.value = { type: 'folder', folder };
        s?.select(folder.position, 6);
        if (fly) {
            s?.focus(folder.position, 70);
        }
    } else {
        const note = noteById.get(pick.id);
        const gate = beyondOf.get(pick.id);
        if (!note && gate !== undefined) {
            throughWormhole(gate, pick);

            return;
        }
        if (!note) {
            return;
        }
        if (hiddenNotes.value.has(note.id)) {
            expandTo(note.folder_id);
        }
        // Not created yet on the day shown: back to today.
        if (timeHidden.value.notes.has(note.id)) {
            travelDay.value = null;
        }
        selected.value = { type: 'note', note };
        s?.select(note.position, 2.6);
        if (fly) {
            // Back off far enough to see the neighbours as well.
            const reach = Math.max(
                0,
                ...neighbours.value.map((n) =>
                    Math.hypot(
                        n.position.x - note.position.x,
                        n.position.y - note.position.y,
                        n.position.z - note.position.z,
                    ),
                ),
            );
            s?.focus(note.position, 28, reach * 2.4);
        }
    }
    if (fly) {
        autoRotate.value = false;
    }
}

// --- Search ----------------------------------------------------------------------
const query = ref('');
const listOpen = ref(false);
const terms = computed(() => query.value.trim().toLocaleLowerCase('de-DE'));
const results = computed(() => {
    const t = terms.value;
    if (t.length < 2) {
        return [];
    }
    // Also what lies behind wormholes: choosing it flies through.
    const merged = [...layout.mergedInto.keys()].map((id) => treeById.get(id)!);
    const folders = [...layout.folders, ...merged]
        .filter((f) => f.name.toLocaleLowerCase('de-DE').includes(t))
        .map((f) => ({
            key: `f${f.id}`,
            pick: { type: 'folder', id: f.id } as Pick,
            title: f.name,
            sub: path(f.parent_id),
            folder: true,
        }));
    const notes = [...layout.notes, ...[...layout.beyond.values()].flat()]
        .filter((n) =>
            `${n.title} ${n.excerpt}`.toLocaleLowerCase('de-DE').includes(t),
        )
        .map((n) => ({
            key: `n${n.id}`,
            pick: { type: 'note', id: n.id } as Pick,
            title: n.title || 'Neue Notiz',
            sub: path(n.folder_id),
            folder: false,
        }));

    return [...folders, ...notes];
});

// --- Side panel (desktop): the whole text of the selected note ------------------
const noteHtml = ref<string | null>(null);
const htmlCache = new Map<number, string>();
watch(selected, async (current) => {
    if (
        current?.type !== 'note' ||
        !window.matchMedia('(min-width: 768px)').matches
    ) {
        noteHtml.value = null;

        return;
    }
    const id = current.note.id;
    if (htmlCache.has(id)) {
        noteHtml.value = htmlCache.get(id)!;

        return;
    }
    noteHtml.value = null;
    try {
        const res = await fetch(galaxyNote(id).url, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        if (res.ok) {
            const data = (await res.json()) as { html: string };
            htmlCache.set(id, data.html);
            if (
                selected.value?.type === 'note' &&
                selected.value.note.id === id
            ) {
                noteHtml.value = data.html;
            }
        }
    } catch {
        noteHtml.value = '';
    }
});

// The note's text appears as if typed (phone: excerpt, desktop: panel).
const typedExcerpt = ref<HTMLElement | null>(null);
const typedHtml = ref<HTMLElement | null>(null);
let stopTyping = () => {};
watch([typedExcerpt, typedHtml, noteHtml], async () => {
    stopTyping();
    await nextTick();
    const el =
        typedHtml.value ??
        (window.matchMedia('(max-width: 767px)').matches
            ? typedExcerpt.value
            : null);
    stopTyping = el ? typeOut(el) : () => {};
});
onBeforeUnmount(() => stopTyping());

/** A [[link]] in the panel flies to that note instead of leaving the page. */
function onPanelClick(event: MouseEvent) {
    const link = (event.target as HTMLElement).closest('a[data-note]');
    const id = Number(link?.getAttribute('data-note'));
    if (id && noteById.has(id)) {
        event.preventDefault();
        choose({ type: 'note', id }, true);
    }
}

// --- Neighbours: notes connected to the selected note by a thread ----------------
const neighbourLinks = computed(() => {
    const current = selected.value;

    return current?.type === 'note'
        ? props.links.filter(
              ([a, b]) => a === current.note.id || b === current.note.id,
          )
        : [];
});
const neighbours = computed(() => {
    const current = selected.value;
    if (current?.type !== 'note') {
        return [];
    }

    return neighbourLinks.value
        .map(([a, b, galaxy]) => {
            const note = noteById.get(a === current.note.id ? b : a);

            return note ? { ...note, galaxy: galaxy === true } : undefined;
        })
        .filter((n) => n !== undefined)
        .sort((x, y) => (x.title || '').localeCompare(y.title || '', 'de-DE'));
});

// --- Time travel: the galaxy as it was on a past day (by creation date) ---------
const DAY = 86_400_000;
const today = Math.floor(Date.now() / DAY) * DAY;
const firstDay = Math.min(
    today,
    ...[...layout.notes, ...layout.folders]
        .map((item) => Date.parse(item.created_at ?? ''))
        .filter((t) => !Number.isNaN(t))
        .map((t) => Math.floor(t / DAY) * DAY),
);
/** The day shown, or null when time travel is off. */
const travelDay = ref<number | null>(null);
const bornAfter = (createdAt: string | null) =>
    travelDay.value !== null &&
    Date.parse(createdAt ?? '') >= travelDay.value + DAY;
const timeHidden = computed(() => ({
    notes: new Set(
        layout.notes.filter((n) => bornAfter(n.created_at)).map((n) => n.id),
    ),
    folders: new Set(
        layout.folders.filter((f) => bornAfter(f.created_at)).map((f) => f.id),
    ),
}));
const travelCount = computed(
    () => layout.notes.length - timeHidden.value.notes.size,
);
const dayLabel = (day: number) =>
    new Date(day).toLocaleDateString('de-DE', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    });
const travelLabel = computed(() =>
    travelDay.value === null ? '' : dayLabel(travelDay.value),
);
function toggleTimeTravel() {
    travelDay.value = travelDay.value === null ? today : null;
    if (travelDay.value !== null) {
        choose(null, false);
    }
}

watch([hiddenNotes, timeHidden, scene], ([collapsedIds, time, s]) =>
    s?.hide(new Set([...collapsedIds, ...time.notes]), time.folders),
);

// A selected note with threads shows its neighbourhood; otherwise the search
// results light up.
watch([results, neighbours, scene], () => {
    const s = scene.value;
    if (!s) {
        return;
    }
    const current = selected.value;
    s.emphasizeLinks(neighbourLinks.value);
    if (current?.type === 'note' && neighbours.value.length > 0) {
        const ids = new Set([
            current.note.id,
            ...neighbours.value.map((n) => n.id),
        ]);
        s.highlight((pick) => pick.type === 'note' && ids.has(pick.id), true);

        return;
    }
    const keys = new Set(results.value.map((r) => r.key));
    s.highlight(
        (pick) =>
            pick.type !== 'core' &&
            keys.has(`${pick.type === 'folder' ? 'f' : 'n'}${pick.id}`),
        terms.value.length >= 2,
    );
});

function jump(pick: Pick) {
    listOpen.value = false;
    choose(pick, true);
}

// --- Toggles ----------------------------------------------------------------------
const autoRotate = ref(
    props.keepView
        ? savedGalaxyView.autoRotate
        : !window.matchMedia('(prefers-reduced-motion: reduce)').matches,
);
const showLinks = ref(props.keepView ? savedGalaxyView.showLinks : true);
watch(autoRotate, (on) => scene.value?.setAutoRotate(on));
// The pause button stops all motion: camera turning and systems circling.
// Tapping a star only stops the camera (it then follows the star).
const motion = ref(autoRotate.value);
watch(motion, (on) => {
    autoRotate.value = on;
    scene.value?.setOrbits(on);
});
watch(showLinks, (on) => scene.value?.setLinksVisible(on));
// Tempo button: 0.5× → 1× → 2× → 5× → 10× → 0.5×, saved with the account.
const SPEEDS = [0.5, 1, 2, 5, 10];
const speedLabel = computed(() => speed.value.toLocaleString('de-DE'));
const speed = ref(SPEEDS.includes(props.speed ?? 1) ? (props.speed ?? 1) : 1);
function nextSpeed() {
    speed.value = SPEEDS[(SPEEDS.indexOf(speed.value) + 1) % SPEEDS.length];
    scene.value?.setSpeed(speed.value);
    void sendJson(galaxySpeed().url, 'PATCH', { speed: speed.value }).catch(
        () => {},
    );
}

function overview() {
    selected.value = null;
    scene.value?.select(null);
    scene.value?.focus(null);
    scene.value?.flyTo({ x: 0, y: 0, z: 0 }, layout.radius * 1.42);
}

// Voice: „dieser Ordner“ / „diese Notiz“ mean the selected star.
onBeforeUnmount(
    provideViewContext(() => {
        const current = selected.value;
        if (current?.type === 'folder') {
            return { folder_id: current.folder.id, note_id: null };
        }
        if (current?.type === 'note') {
            return {
                folder_id: current.note.folder_id,
                note_id: current.note.id,
            };
        }

        return { folder_id: null, note_id: null };
    }),
);

// Voice and Claude: "show" flies to the star instead of opening the page.
const stopCommands = onAppCommand((command) => {
    if (command.action === 'search') {
        query.value = command.text ?? '';
        listOpen.value = true;

        return true;
    }
    if (command.action === 'view') {
        switch (command.text) {
            case 'zoom-in':
                scene.value?.zoom(0.5);
                break;
            case 'zoom-out':
                scene.value?.zoom(2);
                break;
            case 'overview':
                overview();
                break;
            case 'rotate-on':
            case 'rotate-off':
                motion.value = command.text === 'rotate-on';
                break;
            case 'links-on':
            case 'links-off':
                showLinks.value = command.text === 'links-on';
                break;
            case 'close':
                choose(null, false);
                break;
            case 'fullscreen-on':
            case 'fullscreen-off':
                void setFullscreen(command.text === 'fullscreen-on');
                break;
            default:
                return false;
        }

        return true;
    }
    if (command.action !== 'show') {
        return false;
    }
    if (command.type === 'galaxy' || command.type === 'home') {
        overview();

        return true;
    }
    const id = command.target_id;
    if (
        command.type === 'folder' &&
        id !== null &&
        (folderById.has(id) || layout.mergedInto.has(id))
    ) {
        choose({ type: 'folder', id }, true);

        return true;
    }
    if (
        command.type === 'note' &&
        id !== null &&
        (noteById.has(id) || beyondOf.has(id))
    ) {
        choose({ type: 'note', id }, true);

        return true;
    }

    return false;
});
onBeforeUnmount(stopCommands);

const empty = props.folders.length === 0 && props.notes.length === 0;

const iconButton =
    'flex size-11 items-center justify-center rounded-full border border-white/15 bg-black/45 text-white/85 backdrop-blur transition hover:bg-white/15 focus-visible:ring-2 focus-visible:ring-white/60 focus-visible:outline-none md:size-10';
</script>

<template>
    <div
        ref="root"
        class="overflow-hidden bg-[#05060b] bg-[radial-gradient(ellipse_at_50%_35%,#1a1440_0%,#0b0b24_38%,#05060b_75%)] text-white"
        :class="
            fullscreen
                ? 'fixed inset-0 z-50 h-dvh'
                : isEmbedded
                  ? 'relative h-dvh'
                  : 'relative h-[calc(100dvh-3.5rem)] md:h-[calc(100dvh-5rem)]'
        "
        data-galaxy-root
    >
        <!-- 3D canvas -->
        <div
            ref="container"
            class="absolute inset-0"
            role="img"
            :aria-label="`Galaxie mit ${folders.length} Ordnern und ${notes.length} Notizen`"
            @pointerdown="onPointerDown"
            @pointerup="onPointerUp"
        />

        <!-- Darkness while passing to another galaxy -->
        <div
            class="pointer-events-none absolute inset-0 z-40 bg-[radial-gradient(circle_at_50%_50%,#000_0%,#020109_55%,#0b0726_100%)] transition-opacity ease-in-out motion-reduce:transition-none"
            :class="
                veil
                    ? 'opacity-100 duration-500'
                    : 'opacity-0 duration-[1400ms]'
            "
            data-galaxy-veil
            aria-hidden="true"
        />

        <!-- Folder names, moved by the scene each frame -->
        <div
            class="pointer-events-none absolute inset-0 overflow-hidden"
            aria-hidden="true"
        >
            <span
                v-for="(folder, i) in labelFolders"
                :key="folder.id"
                :ref="
                    (el) => {
                        if (el) labelEls[i] = el as HTMLElement;
                    }
                "
                class="absolute top-0 left-0 max-w-40 truncate rounded px-1.5 py-0.5 text-[11px] font-medium tracking-wide whitespace-nowrap text-white/90 opacity-0 [text-shadow:0_0_6px_rgba(0,0,0,0.9)]"
                :class="folder.depth === 1 ? 'text-xs uppercase' : ''"
                >{{ folder.name }}</span
            >
        </div>

        <!-- A folder as its own galaxy: breadcrumbs back through the wormholes -->
        <nav
            v-if="rootFolder"
            aria-label="Galaxien"
            data-galaxy-root-chip
            class="absolute top-[4.25rem] left-3 z-10 flex max-w-[calc(100%-1.5rem)] flex-wrap items-center gap-x-1 rounded-2xl border border-white/15 bg-black/45 px-3 py-1 text-sm text-white/85 backdrop-blur md:top-[4.75rem] md:left-4"
            :class="fullscreen ? 'mt-[env(safe-area-inset-top)]' : ''"
        >
            <template v-for="(crumb, i) in crumbs" :key="`${i}-${crumb.id}`">
                <button
                    type="button"
                    class="min-h-11 max-w-40 truncate rounded px-1.5 hover:bg-white/15 md:min-h-9"
                    data-galaxy-crumb
                    @click="goCrumb(i)"
                >
                    {{ crumb.name }}
                </button>
                <ChevronRight class="size-3.5 shrink-0 text-white/50" />
            </template>
            <span class="max-w-40 truncate px-1.5 font-medium text-white">{{
                rootFolder.name
            }}</span>
        </nav>

        <!-- Search and controls -->
        <div
            class="absolute inset-x-0 top-0 flex items-start gap-2 p-3 md:p-4"
            :class="
                fullscreen ? 'pt-[max(0.75rem,env(safe-area-inset-top))]' : ''
            "
        >
            <div class="relative min-w-0 flex-1 md:max-w-sm">
                <Search
                    class="pointer-events-none absolute top-3 left-3 z-10 size-4 text-white/60"
                />
                <input
                    v-model="query"
                    @input="listOpen = true"
                    @focus="listOpen = true"
                    type="search"
                    data-galaxy-search
                    placeholder="Suchen"
                    aria-label="In der Galaxie suchen"
                    class="h-11 w-full rounded-full border border-white/15 bg-black/45 pr-10 pl-9 text-base text-white backdrop-blur outline-none placeholder:text-white/50 focus:border-white/40 md:h-10 md:text-sm [&::-webkit-search-cancel-button]:hidden"
                    @keydown.enter="results[0] && jump(results[0].pick)"
                />
                <button
                    v-if="query"
                    type="button"
                    class="absolute top-1.5 right-1.5 flex size-8 items-center justify-center rounded-full text-white/70 hover:bg-white/10"
                    aria-label="Suche leeren"
                    @click="query = ''"
                >
                    <X class="size-4" />
                </button>
                <ul
                    v-if="listOpen && terms.length >= 2"
                    class="mt-2 max-h-[40dvh] overflow-y-auto rounded-2xl border border-white/15 bg-black/70 p-1 backdrop-blur"
                >
                    <li
                        v-if="results.length === 0"
                        class="px-3 py-2 text-sm text-white/60"
                    >
                        Nichts gefunden.
                    </li>
                    <li v-for="r in results.slice(0, 30)" :key="r.key">
                        <button
                            type="button"
                            class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-left hover:bg-white/10"
                            @click="jump(r.pick)"
                        >
                            <Folder
                                v-if="r.folder"
                                class="size-4 shrink-0 text-amber-300"
                            />
                            <FileText
                                v-else
                                class="size-4 shrink-0 text-white/70"
                            />
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm">{{
                                    r.title
                                }}</span>
                                <span
                                    class="block truncate text-xs text-white/50"
                                    >{{ r.sub }}</span
                                >
                            </span>
                        </button>
                    </li>
                </ul>
            </div>
            <div class="flex shrink-0 flex-col items-end gap-2">
                <div class="flex shrink-0 gap-2">
                    <button
                        type="button"
                        :class="iconButton"
                        :aria-pressed="motion"
                        :aria-label="
                            motion ? 'Bewegung anhalten' : 'Bewegung starten'
                        "
                        :title="
                            motion ? 'Bewegung anhalten' : 'Bewegung starten'
                        "
                        @click="motion = !motion"
                    >
                        <Pause v-if="motion" class="size-5" />
                        <Play v-else class="size-5" />
                    </button>
                    <button
                        type="button"
                        :class="[iconButton, showLinks ? '' : 'opacity-50']"
                        :aria-pressed="showLinks"
                        aria-label="Verbindungen der Pinwände zeigen"
                        title="Verbindungen der Pinwände zeigen"
                        @click="showLinks = !showLinks"
                    >
                        <Spline class="size-5" />
                    </button>
                    <button
                        type="button"
                        :class="iconButton"
                        aria-label="Ganze Galaxie zeigen"
                        title="Ganze Galaxie zeigen"
                        @click="overview"
                    >
                        <Scan class="size-5" />
                    </button>
                    <button
                        type="button"
                        data-galaxy-fullscreen
                        :class="iconButton"
                        :aria-pressed="fullscreen"
                        :aria-label="
                            fullscreen ? 'Vollbild beenden' : 'Vollbild'
                        "
                        :title="fullscreen ? 'Vollbild beenden' : 'Vollbild'"
                        @click="setFullscreen(!fullscreen)"
                    >
                        <Minimize2 v-if="fullscreen" class="size-5" />
                        <Maximize2 v-else class="size-5" />
                    </button>
                </div>
                <div class="flex shrink-0 gap-2">
                    <button
                        type="button"
                        data-galaxy-speed
                        :class="[
                            iconButton,
                            'text-sm font-semibold tabular-nums',
                        ]"
                        :aria-label="`Tempo: ${speedLabel}-fach`"
                        :title="`Tempo: ${speedLabel}-fach (tippen zum Ändern)`"
                        @click="nextSpeed"
                    >
                        {{ speedLabel }}×
                    </button>
                    <button
                        type="button"
                        data-galaxy-switch
                        :class="iconButton"
                        aria-label="Zur Sternenkarte wechseln"
                        title="Sternenkarte: das ganze System flach und kompakt"
                        @click="emit('switchView')"
                    >
                        <MapIcon class="size-5" />
                    </button>
                    <button
                        type="button"
                        data-galaxy-timetravel
                        :class="[
                            iconButton,
                            travelDay !== null
                                ? 'border-amber-400/70 text-amber-300'
                                : '',
                        ]"
                        :aria-pressed="travelDay !== null"
                        aria-label="Zeitreise"
                        title="Zeitreise: die Galaxie an einem früheren Tag"
                        @click="toggleTimeTravel"
                    >
                        <History class="size-5" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Time travel -->
        <div
            v-if="travelDay !== null"
            ref="timeBar"
            class="absolute inset-x-3 bottom-[calc(0.75rem+env(safe-area-inset-bottom))] mx-auto max-w-md rounded-2xl border border-white/15 bg-black/70 px-4 py-3 backdrop-blur md:right-4 md:left-auto md:mx-0 md:w-96"
        >
            <div class="flex items-center gap-3">
                <label for="galaxy-time" class="min-w-0 flex-1 text-sm">
                    <span class="font-semibold">Stand {{ travelLabel }}</span>
                    <span class="text-white/60">
                        · {{ travelCount }}
                        {{ travelCount === 1 ? 'Notiz' : 'Notizen' }}</span
                    >
                </label>
                <button
                    type="button"
                    class="flex size-11 shrink-0 items-center justify-center rounded-full text-white/60 hover:bg-white/10"
                    aria-label="Zeitreise beenden"
                    @click="travelDay = null"
                >
                    <X class="size-4" />
                </button>
            </div>
            <input
                id="galaxy-time"
                v-model.number="travelDay"
                data-galaxy-time
                type="range"
                class="h-11 w-full accent-amber-500"
                :min="firstDay"
                :max="today"
                :step="DAY"
                :aria-valuetext="`Stand ${travelLabel}, ${travelCount} Notizen`"
            />
            <div class="flex justify-between text-[11px] text-white/45">
                <span>{{ dayLabel(firstDay) }}</span>
                <span>heute</span>
            </div>
        </div>

        <!-- Details of the selected star -->
        <div
            v-if="selected"
            :key="
                selected.type === 'core'
                    ? 'core'
                    : selected.type === 'folder'
                      ? `f${selected.folder.id}`
                      : `n${selected.note.id}`
            "
            ref="card"
            :class="[
                travelDay !== null
                    ? 'bottom-[calc(8.5rem+env(safe-area-inset-bottom))]'
                    : 'bottom-[calc(0.75rem+env(safe-area-inset-bottom))]',
                selected.type === 'note'
                    ? 'md:top-20 md:flex md:w-[26rem] md:max-w-none md:flex-col'
                    : '',
            ]"
            class="absolute inset-x-3 mx-auto max-w-md animate-in rounded-2xl border border-white/15 bg-black/70 p-4 backdrop-blur duration-300 zoom-in-95 fade-in slide-in-from-bottom-3 motion-reduce:animate-none md:inset-x-auto md:right-4 md:bottom-4"
            data-galaxy-card
        >
            <button
                type="button"
                class="absolute top-2 right-2 flex size-9 items-center justify-center rounded-full text-white/60 hover:bg-white/10"
                aria-label="Schließen"
                @click="choose(null, false)"
            >
                <X class="size-4" />
            </button>
            <template v-if="selected.type === 'core'">
                <p class="text-xs tracking-wide text-white/50 uppercase">
                    Zentrum
                </p>
                <p class="font-display text-lg font-semibold">
                    {{ rootFolder?.name ?? 'Notizen' }}
                </p>
                <p class="mt-1 text-sm text-white/70">
                    {{ layout.folders.length }} Ordner ·
                    {{ layout.notes.length }} Notizen
                    <template v-if="!rootFolder">
                        · {{ links.length }} Verbindungen</template
                    >
                </p>
                <Link
                    v-if="rootFolder"
                    :href="galaxy()"
                    class="mt-3 inline-flex h-10 items-center rounded-full bg-amber-500 px-4 text-sm font-medium text-zinc-950 hover:bg-amber-400"
                >
                    Ganze Galaxie zeigen
                </Link>
                <Link
                    v-else
                    :href="notesIndex()"
                    class="mt-3 inline-flex h-10 items-center rounded-full bg-amber-500 px-4 text-sm font-medium text-zinc-950 hover:bg-amber-400"
                >
                    Startseite öffnen
                </Link>
            </template>
            <template v-else-if="selected.type === 'folder'">
                <p class="text-xs tracking-wide text-white/50 uppercase">
                    {{
                        selected.folder.mergedCount > 0
                            ? 'Wurmloch'
                            : selected.folder.cluster
                              ? 'Kugelsternhaufen'
                              : 'Ordner'
                    }}
                    · Ebene {{ selected.folder.depth }}
                </p>
                <p class="truncate pr-8 font-display text-lg font-semibold">
                    {{ selected.folder.name }}
                </p>
                <p class="mt-1 text-sm text-white/70">
                    {{ path(selected.folder.parent_id) }} ·
                    {{ selected.folder.noteCount }}
                    {{ selected.folder.noteCount === 1 ? 'Notiz' : 'Notizen' }}
                    · {{ selected.folder.childCount }} Unterordner
                </p>
                <p
                    v-if="selected.folder.mergedCount > 0"
                    class="mt-1 text-xs text-white/50"
                >
                    Dahinter liegen {{ selected.folder.mergedCount }} tiefere
                    Ordner mit {{ selected.folder.beyondCount }} Notizen – zu
                    tief für diese Galaxie. Flieg hindurch, um sie zu sehen.
                </p>
                <p
                    v-if="isCollapsed(selected.folder.id)"
                    class="mt-1 text-xs text-white/50"
                >
                    Zugeklappt – {{ notesBelow(selected.folder.id) }}
                    {{
                        notesBelow(selected.folder.id) === 1
                            ? 'Notiz ist'
                            : 'Notizen sind'
                    }}
                    ausgeblendet.
                </p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <Link
                        :href="showFolder(selected.folder.id)"
                        class="inline-flex h-11 items-center rounded-full bg-amber-500 px-4 text-sm font-medium text-zinc-950 hover:bg-amber-400"
                    >
                        Ordner öffnen
                    </Link>
                    <a
                        v-if="
                            selected.folder.childCount > 0 ||
                            selected.folder.mergedCount > 0
                        "
                        :href="
                            galaxy({ query: { ordner: selected.folder.id } })
                                .url
                        "
                        data-galaxy-drill
                        @click="onDrill($event, selected.folder.id)"
                        class="inline-flex h-11 items-center gap-1.5 rounded-full border border-white/20 px-4 text-sm text-white hover:bg-white/10"
                    >
                        <Sparkles class="size-4" />
                        {{
                            selected.folder.mergedCount > 0
                                ? 'Durch das Wurmloch'
                                : 'Als eigene Galaxie'
                        }}
                    </a>
                    <button
                        v-if="notesBelow(selected.folder.id) > 0"
                        type="button"
                        data-galaxy-collapse
                        class="inline-flex h-11 items-center gap-1.5 rounded-full border border-white/20 px-4 text-sm text-white hover:bg-white/10"
                        :aria-pressed="collapsed.has(selected.folder.id)"
                        @click="toggleCollapsed(selected.folder.id)"
                    >
                        <component
                            :is="
                                collapsed.has(selected.folder.id)
                                    ? ChevronsUpDown
                                    : ChevronsDownUp
                            "
                            class="size-4"
                        />
                        {{
                            collapsed.has(selected.folder.id)
                                ? 'Aufklappen'
                                : 'Zuklappen'
                        }}
                    </button>
                </div>
            </template>
            <template v-else>
                <p class="text-xs tracking-wide text-white/50 uppercase">
                    {{ selected.note.type_label ?? 'Notiz' }} ·
                    {{ path(selected.note.folder_id) }}
                </p>
                <p class="truncate pr-8 font-display text-lg font-semibold">
                    {{ selected.note.title || 'Neue Notiz' }}
                </p>
                <p
                    ref="typedExcerpt"
                    class="mt-1 line-clamp-3 text-sm text-white/70 md:hidden"
                >
                    {{ selected.note.excerpt || 'Kein weiterer Text' }}
                </p>
                <!-- Desktop: the whole note, read-only (server-cleaned HTML) -->
                <div
                    class="galaxy-note note-content mt-3 hidden min-h-0 flex-1 overflow-y-auto rounded-xl bg-white/5 p-3 text-sm leading-relaxed text-white/85 md:block"
                    data-galaxy-note-text
                    @click="onPanelClick"
                >
                    <div
                        v-if="noteHtml !== null"
                        ref="typedHtml"
                        v-html="noteHtml || '<p>Leer</p>'"
                    />
                    <p v-else class="text-white/40">Lädt …</p>
                </div>
                <p class="mt-1 text-xs text-white/40">
                    geändert {{ formatListDate(selected.note.updated_at) }}
                </p>
                <div v-if="neighbours.length" class="mt-3">
                    <p class="text-xs tracking-wide text-white/50 uppercase">
                        Verbunden mit {{ neighbours.length }}
                        {{ neighbours.length === 1 ? 'Notiz' : 'Notizen' }}
                    </p>
                    <ul
                        class="mt-1 max-h-36 overflow-y-auto"
                        data-galaxy-neighbours
                    >
                        <li v-for="n in neighbours" :key="n.id">
                            <button
                                type="button"
                                class="flex min-h-11 w-full items-center gap-2 rounded-lg px-2 text-left text-sm hover:bg-white/10 focus-visible:bg-white/10 focus-visible:outline-none"
                                @click="jump({ type: 'note', id: n.id })"
                            >
                                <span
                                    class="size-1.5 shrink-0 rounded-full"
                                    :class="
                                        n.galaxy
                                            ? 'bg-violet-400'
                                            : 'bg-red-400'
                                    "
                                    :title="
                                        n.galaxy
                                            ? 'Faden der Galaxie-Pinwand'
                                            : 'Faden einer Pinwand'
                                    "
                                />
                                <span class="truncate">{{
                                    n.title || 'Neue Notiz'
                                }}</span>
                                <span
                                    class="ml-auto shrink-0 truncate text-xs text-white/40"
                                    >{{ path(n.folder_id) }}</span
                                >
                            </button>
                        </li>
                    </ul>
                </div>
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <Link
                        :href="showNote(selected.note.id)"
                        class="inline-flex h-10 items-center rounded-full bg-amber-500 px-4 text-sm font-medium text-zinc-950 hover:bg-amber-400"
                    >
                        Notiz öffnen
                    </Link>
                    <AddonSlot
                        name="galaxy-card"
                        :context="{
                            note: {
                                id: selected.note.id,
                                title: selected.note.title,
                            },
                        }"
                        link-class="inline-flex h-10 items-center gap-1.5 rounded-full bg-white/10 px-4 text-sm text-white hover:bg-white/20"
                    />
                </div>
            </template>
        </div>

        <p
            v-else-if="!empty && !failed && travelDay === null"
            class="pointer-events-none absolute inset-x-0 bottom-[calc(0.75rem+env(safe-area-inset-bottom))] px-4 text-center text-[11px] tracking-wide text-white/45 uppercase"
        >
            Ziehen: drehen · Zwei Finger / Mausrad: zoomen · Antippen: Details
        </p>

        <div
            v-if="empty || failed"
            class="absolute inset-0 flex items-center justify-center p-6"
        >
            <div
                class="max-w-sm rounded-2xl border border-white/15 bg-black/60 p-6 text-center backdrop-blur"
            >
                <Sparkles class="mx-auto mb-3 size-8 text-amber-300" />
                <p v-if="failed" class="text-sm text-white/80">
                    Die 3D-Ansicht konnte nicht geladen werden. Meist fehlt
                    WebGL oder ist im Browser abgeschaltet.
                </p>
                <p
                    v-if="failed && failure"
                    class="mt-2 text-xs break-words text-white/50"
                    data-galaxy-failure
                >
                    Fehler: {{ failure }}
                </p>
                <p v-else class="text-sm text-white/80">
                    Noch leer. Sobald du Ordner und Notizen anlegst, entsteht
                    hier deine Galaxie.
                </p>
            </div>
        </div>
    </div>
</template>

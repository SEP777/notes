<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Bot,
    CalendarDays,
    ChevronRight,
    Download,
    FileText,
    Folder,
    FolderOpen,
    FolderTree,
    Mail,
    Mic,
    Orbit,
    Pin,
    Puzzle,
    Search,
    Waypoints,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import type { Directive } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { login, register } from '@/routes';
import { start as startDemo } from '@/routes/demo';

const props = defineProps<{
    canRegister?: boolean;
    canDemo?: boolean;
    addonFeatures?: Array<{ title: string; text: string }>;
}>();

// "Die Demo ist gerade voll" (DemoController).
const demoError = computed(() => usePage().props.errors?.demo);

// Public landing page for guests (see CLAUDE.md: keep it in step with the
// features). Texts short and true; motion only without "reduce motion".

const coreFeatures = [
    {
        icon: FolderTree,
        title: 'Ordner und Notizen',
        text: 'Ordner beliebig tief, mit Farben und Vorlagen; Wichtiges angeheftet in der Seitenleiste. Notizen mit Formatierung, Checklisten, Markdown-Blöcken, Fotos und Dateien samt Vorschau; Personen und Termine mit Eigenschaften.',
    },
    {
        icon: Waypoints,
        title: 'Verknüpfen',
        text: 'Mit [[Verweisen]] im Text und auf Pinwänden, auf denen Fäden Zusammenhänge zeigen.',
    },
    {
        icon: Orbit,
        title: 'Galaxie',
        text: 'Alle Ordner und Notizen als 3D-Galaxie: Ordner sind Sonnen und Planeten, Notizen kreisen um sie, Verbindungen leuchten – auch für große Ablagen mit Wurmlöchern. Dazu eine flache Sternenkarte als kompakter Überblick.',
    },
    {
        icon: Mic,
        title: 'Schnell erfasst',
        text: 'Schnellnotiz mit einem Tipp, vom Handy aus teilen und die App per Sprache steuern.',
    },
    {
        icon: Bot,
        title: 'Claude-Connector',
        text: 'Claude liest deine Notizen, trägt Termine ein, pflegt Personen und legt Dateien ab – ändern und löschen nur, wenn du es erlaubst.',
    },
    {
        icon: Download,
        title: 'Deine Daten',
        text: 'Selbst gehostet. Export als JSON (mit Fotos und Dateien als ZIP), Markdown oder Text, Import jederzeit möglich.',
    },
    {
        icon: CalendarDays,
        title: 'Kalender',
        text: 'Termine sind Notizen vom Typ Termin – der Kalender zeigt sie im Monat, dazu die Geburtstage deiner Personen. Wiederholungen und Erinnerungen; per Abo oder CalDAV (DAVx⁵) auch im Kalender des Handys – per CalDAV auf Wunsch in beide Richtungen, jede Änderung mit Rückfrage.',
    },
    {
        icon: Search,
        title: 'Suche und Übersicht',
        text: 'Die Suche findet Text, Titel und Eigenschaften; Strg+K öffnet alles, eine geführte Tour zeigt das Wichtigste. Eine Übersicht zeigt Notizen, Ordner und Kalender in einem frei anordenbaren Raster.',
    },
];
// Plus what the addons the admin switched on bring along.
const features = computed(() => [
    ...coreFeatures,
    ...(props.addonFeatures ?? []).map((f) => ({ ...f, icon: Puzzle })),
]);

// --- Interactive example tree (made-up sample content) ----------------------
type DemoNote = {
    id: string;
    title: string;
    lines: Array<{ text: string; check?: boolean; link?: string }>;
    pinned?: boolean;
};
type DemoFolder = {
    id: string;
    name: string;
    color: string;
    folders?: DemoFolder[];
    notes?: DemoNote[];
};

const demoTree: DemoFolder[] = [
    {
        id: 'projekte',
        name: 'Projekte',
        color: '#8b5cf6',
        folders: [
            {
                id: 'auto',
                name: 'Oldtimer',
                color: '#ef4444',
                folders: [
                    {
                        id: 'garage',
                        name: 'Garage',
                        color: '#14b8a6',
                        notes: [
                            {
                                id: 'einkauf',
                                title: 'Einkaufsliste Werkstatt',
                                lines: [
                                    { text: 'Zündkerzen', check: true },
                                    { text: 'Motoröl 10W-40', check: false },
                                    { text: 'Bremsenreiniger', check: false },
                                ],
                            },
                        ],
                    },
                ],
                notes: [
                    {
                        id: 'wartung',
                        title: 'Wartungsplan',
                        pinned: true,
                        lines: [
                            { text: 'Ölwechsel alle 7 500 km.' },
                            {
                                text: 'Teile stehen in der ',
                                link: 'Einkaufsliste Werkstatt',
                            },
                        ],
                    },
                ],
            },
        ],
    },
    {
        id: 'haushalt',
        name: 'Haushalt',
        color: '#f59e0b',
        folders: [
            {
                id: 'rezepte',
                name: 'Rezepte',
                color: '#f43f5e',
                notes: [
                    {
                        id: 'kuchen',
                        title: 'Schokokuchen',
                        lines: [
                            {
                                text: 'Zutaten: 200 g Zartbitter, 4 Eier, 150 g Butter',
                            },
                            { text: '25 Minuten bei 180 °C.' },
                        ],
                    },
                ],
            },
        ],
    },
    {
        id: 'wissen',
        name: 'Wissen',
        color: '#0ea5e9',
        notes: [
            {
                id: 'formate',
                title: 'Formate für Termine',
                lines: [{ text: 'TT.MM. – Uhrzeit – Was – Wo' }],
            },
        ],
    },
];

const openFolders = ref(new Set(['projekte', 'auto']));
const selected = ref<DemoNote>(demoTree[0].folders![0].notes![0]);
const selectedPath = ref(['Projekte', 'Oldtimer']);

type Row =
    | { kind: 'folder'; folder: DemoFolder; depth: number; path: string[] }
    | { kind: 'note'; note: DemoNote; depth: number; path: string[] };

/** The tree as visible rows (children only of open folders). */
const rows = computed(() => {
    const out: Row[] = [];
    const walk = (folders: DemoFolder[], depth: number, path: string[]) => {
        for (const folder of folders) {
            out.push({ kind: 'folder', folder, depth, path });
            if (!openFolders.value.has(folder.id)) {
                continue;
            }
            const inner = [...path, folder.name];
            walk(folder.folders ?? [], depth + 1, inner);
            for (const note of folder.notes ?? []) {
                out.push({ kind: 'note', note, depth: depth + 1, path: inner });
            }
        }
    };
    walk(demoTree, 0, []);

    return out;
});

function toggleFolder(id: string) {
    const next = new Set(openFolders.value);
    if (next.has(id)) {
        next.delete(id);
    } else {
        next.add(id);
    }
    openFolders.value = next;
}

function pick(note: DemoNote, path: string[]) {
    selected.value = note;
    selectedPath.value = path;
}

const outlook = [
    {
        icon: CalendarDays,
        title: 'Kalender aufs Handy',
        text: 'Abgleich mit dem Handy in beide Richtungen – Termine auch am Handy anlegen und ändern.',
    },
    {
        icon: Puzzle,
        title: 'Erweiterungen',
        text: 'Addons ergänzen Notes um neue Funktionen und Themes, ohne den Kern umzubauen.',
    },
    {
        icon: Mail,
        title: 'E-Mail',
        text: 'Als erstes Addon: Postfach-Ordner werden Ordner in Notes, jede Mail eine Notiz vom Typ E-Mail.',
    },
];

const stack = [
    'Laravel 13',
    'PHP 8.4',
    'Vue.js 3',
    'TypeScript',
    'Inertia',
    'Tailwind CSS',
    'three.js',
    'PostgreSQL',
];

/** Small twinkling stars of the hero (fixed positions, no randomness per load). */
const stars = Array.from({ length: 36 }, (_, i) => ({
    left: (i * 37.3) % 100,
    top: (i * 61.7) % 100,
    size: 1 + (i % 3),
    delay: (i * 0.37) % 4,
}));

/** Fades sections in once they scroll into view. */
const vReveal: Directive<HTMLElement> = {
    mounted(el) {
        if (
            typeof IntersectionObserver === 'undefined' ||
            window.matchMedia('(prefers-reduced-motion: reduce)').matches
        ) {
            return;
        }
        el.classList.add('reveal');
        const observer = new IntersectionObserver(
            (entries) => {
                if (entries.some((e) => e.isIntersecting)) {
                    el.classList.add('is-visible');
                    observer.disconnect();
                }
            },
            { threshold: 0.15 },
        );
        observer.observe(el);
    },
};
</script>

<template>
    <Head title="Notes – Notizen, sortiert und verknüpft" />

    <div
        class="min-h-dvh bg-amber-50/60 text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100"
    >
        <!-- Header -->
        <header
            class="sticky top-0 z-20 border-b border-zinc-900/5 bg-amber-50/70 backdrop-blur dark:border-white/5 dark:bg-zinc-950/70"
        >
            <div
                class="mx-auto flex h-16 max-w-5xl items-center gap-3 px-4 md:px-6"
            >
                <AppLogoIcon class="size-8 text-amber-500" />
                <span class="font-display text-lg font-semibold">Notes</span>
                <Link
                    :href="login()"
                    class="ml-auto inline-flex min-h-11 items-center rounded-full bg-zinc-900 px-5 text-sm font-medium text-white transition hover:bg-zinc-700 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200"
                    data-welcome="login"
                >
                    Anmelden
                </Link>
            </div>
        </header>

        <main>
            <!-- Hero -->
            <section
                class="mx-auto grid max-w-5xl items-center gap-10 px-4 pt-12 pb-16 md:grid-cols-[1.1fr_1fr] md:px-6 md:pt-20 md:pb-24"
            >
                <div class="hero-text">
                    <p
                        class="text-sm font-medium tracking-wide text-amber-700 uppercase dark:text-amber-400"
                    >
                        Selbst gehostete Notiz-App
                    </p>
                    <h1
                        class="mt-3 font-display text-4xl leading-tight font-semibold tracking-tight md:text-5xl"
                    >
                        Notizen, sortiert und verknüpft.
                    </h1>
                    <p
                        class="mt-4 max-w-md text-lg text-zinc-600 dark:text-zinc-400"
                    >
                        Für das Handy gebaut, am Rechner genauso schnell.
                        Ordner, Pinwände und eine Galaxie, die zeigt, wie dein
                        Wissen zusammenhängt.
                    </p>
                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        <Link
                            :href="login()"
                            class="inline-flex min-h-12 items-center rounded-full bg-amber-500 px-6 font-medium text-zinc-950 shadow-lg shadow-amber-500/20 transition hover:-translate-y-0.5 hover:bg-amber-400"
                        >
                            Anmelden
                        </Link>
                        <Link
                            v-if="canDemo"
                            :href="startDemo()"
                            as="button"
                            class="inline-flex min-h-12 items-center rounded-full border border-zinc-300 px-6 font-medium transition hover:-translate-y-0.5 hover:bg-zinc-100 dark:border-zinc-700 dark:hover:bg-zinc-900"
                            data-welcome="demo"
                        >
                            Demo ausprobieren
                        </Link>
                        <Link
                            v-if="canRegister"
                            :href="register()"
                            class="inline-flex min-h-12 items-center rounded-full px-4 text-sm font-medium text-zinc-700 underline-offset-4 hover:underline dark:text-zinc-300"
                        >
                            Konto anlegen
                        </Link>
                    </div>
                    <p
                        v-if="canDemo"
                        class="mt-3 text-sm text-zinc-500 dark:text-zinc-400"
                    >
                        Ohne Anmeldung, mit Beispieldaten und geführter Tour.
                    </p>
                    <p
                        v-if="demoError"
                        class="mt-2 text-sm text-red-600"
                        role="alert"
                    >
                        {{ demoError }}
                    </p>
                </div>

                <!-- A small galaxy: systems circling a black hole -->
                <div
                    class="hero-galaxy relative mx-auto aspect-square w-full max-w-sm overflow-hidden rounded-[2rem] bg-[radial-gradient(circle_at_50%_45%,#1e1b4b_0%,#0b0a1a_60%,#05050c_100%)] shadow-2xl shadow-indigo-950/30"
                    aria-hidden="true"
                >
                    <span
                        v-for="(star, i) in stars"
                        :key="i"
                        class="star absolute rounded-full bg-white"
                        :style="{
                            left: `${star.left}%`,
                            top: `${star.top}%`,
                            width: `${star.size}px`,
                            height: `${star.size}px`,
                            animationDelay: `${star.delay}s`,
                        }"
                    />
                    <div class="arms absolute inset-[12%] rounded-full" />
                    <div class="system absolute inset-0">
                        <div class="orbit orbit-1">
                            <span class="planet bg-sky-400" />
                        </div>
                        <div class="orbit orbit-2">
                            <span class="planet bg-rose-400" />
                        </div>
                        <div class="orbit orbit-3">
                            <span class="planet bg-emerald-400" />
                        </div>
                    </div>
                    <div
                        class="core absolute top-1/2 left-1/2 size-10 -translate-x-1/2 -translate-y-1/2 rounded-full bg-black"
                    />
                </div>
            </section>

            <!-- Features -->
            <section class="mx-auto max-w-5xl px-4 pb-16 md:px-6 md:pb-24">
                <h2
                    v-reveal
                    class="font-display text-2xl font-semibold tracking-tight md:text-3xl"
                >
                    Was Notes kann
                </h2>
                <ul class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <li
                        v-for="(feature, i) in features"
                        :key="feature.title"
                        v-reveal
                        :style="{ transitionDelay: `${(i % 3) * 80}ms` }"
                        class="feature rounded-2xl border border-zinc-900/5 bg-white/70 p-5 transition hover:-translate-y-1 hover:shadow-lg dark:border-white/10 dark:bg-white/5"
                    >
                        <span
                            class="inline-flex size-10 items-center justify-center rounded-xl bg-amber-500/15 text-amber-700 dark:text-amber-400"
                        >
                            <component :is="feature.icon" class="size-5" />
                        </span>
                        <h3 class="mt-4 font-semibold">{{ feature.title }}</h3>
                        <p
                            class="mt-1.5 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400"
                        >
                            {{ feature.text }}
                        </p>
                    </li>
                </ul>
            </section>

            <!-- Interactive example tree -->
            <section class="mx-auto max-w-5xl px-4 pb-16 md:px-6 md:pb-24">
                <div v-reveal>
                    <h2
                        class="font-display text-2xl font-semibold tracking-tight md:text-3xl"
                    >
                        Probier es aus
                    </h2>
                    <p class="mt-2 text-zinc-600 dark:text-zinc-400">
                        Ein Beispiel, wie Notes Ordner und Notizen ordnet. Tippe
                        auf Ordner und Notizen.
                    </p>
                </div>
                <div
                    v-reveal
                    class="mt-6 grid overflow-hidden rounded-3xl border border-zinc-900/5 bg-white/70 md:grid-cols-[1fr_1.2fr] dark:border-white/10 dark:bg-white/5"
                >
                    <TransitionGroup
                        tag="ul"
                        name="tree"
                        class="relative border-b border-zinc-900/5 p-2 md:border-r md:border-b-0 dark:border-white/10"
                        aria-label="Beispiel-Ordner"
                    >
                        <li
                            v-for="row in rows"
                            :key="
                                row.kind === 'folder'
                                    ? 'f-' + row.folder.id
                                    : 'n-' + row.note.id
                            "
                        >
                            <button
                                v-if="row.kind === 'folder'"
                                type="button"
                                class="flex min-h-11 w-full items-center gap-2 rounded-xl pr-3 text-left transition hover:bg-zinc-900/5 dark:hover:bg-white/5"
                                :style="{
                                    paddingLeft: `${8 + row.depth * 20}px`,
                                }"
                                :aria-expanded="openFolders.has(row.folder.id)"
                                @click="toggleFolder(row.folder.id)"
                            >
                                <ChevronRight
                                    class="size-4 shrink-0 text-zinc-400 transition-transform duration-200"
                                    :class="
                                        openFolders.has(row.folder.id)
                                            ? 'rotate-90'
                                            : ''
                                    "
                                />
                                <component
                                    :is="
                                        openFolders.has(row.folder.id)
                                            ? FolderOpen
                                            : Folder
                                    "
                                    class="size-5 shrink-0"
                                    :style="{ color: row.folder.color }"
                                />
                                <span class="truncate font-medium">{{
                                    row.folder.name
                                }}</span>
                            </button>
                            <button
                                v-else
                                type="button"
                                class="flex min-h-11 w-full items-center gap-2 rounded-xl pr-3 text-left text-sm transition"
                                :class="
                                    selected.id === row.note.id
                                        ? 'bg-amber-500/15 text-amber-800 dark:text-amber-300'
                                        : 'hover:bg-zinc-900/5 dark:hover:bg-white/5'
                                "
                                :style="{
                                    paddingLeft: `${30 + row.depth * 20}px`,
                                }"
                                :aria-pressed="selected.id === row.note.id"
                                @click="pick(row.note, row.path)"
                            >
                                <FileText class="size-4 shrink-0 opacity-70" />
                                <span class="truncate">{{
                                    row.note.title
                                }}</span>
                            </button>
                        </li>
                    </TransitionGroup>

                    <Transition name="note" mode="out-in">
                        <article
                            :key="selected.id"
                            class="p-5 md:p-8"
                            aria-live="polite"
                        >
                            <p class="text-xs text-zinc-500">
                                {{ selectedPath.join(' / ') }}
                            </p>
                            <h3
                                class="mt-1 flex items-center gap-2 font-display text-xl font-semibold"
                            >
                                {{ selected.title }}
                                <Pin
                                    v-if="selected.pinned"
                                    class="size-4 fill-current text-amber-500"
                                    aria-label="angeheftet"
                                />
                            </h3>
                            <ul class="mt-4 space-y-2">
                                <li
                                    v-for="(line, i) in selected.lines"
                                    :key="i"
                                    class="flex items-start gap-2 text-zinc-700 dark:text-zinc-300"
                                >
                                    <span
                                        v-if="line.check !== undefined"
                                        class="mt-1 inline-flex size-4 shrink-0 items-center justify-center rounded border border-zinc-400 text-[10px] leading-none dark:border-zinc-500"
                                        :class="
                                            line.check
                                                ? 'border-amber-500 bg-amber-500 text-zinc-950'
                                                : ''
                                        "
                                        aria-hidden="true"
                                        >{{ line.check ? '✓' : '' }}</span
                                    >
                                    <span
                                        :class="
                                            line.check
                                                ? 'text-zinc-400 line-through'
                                                : ''
                                        "
                                        >{{ line.text
                                        }}<span
                                            v-if="line.link"
                                            class="text-violet-700 underline decoration-dotted underline-offset-4 dark:text-violet-300"
                                            >{{ line.link }}</span
                                        ></span
                                    >
                                </li>
                            </ul>
                            <p
                                v-if="selected.lines.some((l) => l.link)"
                                class="mt-6 text-xs text-zinc-500"
                            >
                                Verweise werden zu Fäden – auf der Pinwand und
                                in der Galaxie.
                            </p>
                        </article>
                    </Transition>
                </div>
            </section>

            <!-- Tech -->
            <section
                v-reveal
                class="mx-auto max-w-5xl px-4 pb-16 md:px-6 md:pb-24"
            >
                <div
                    class="rounded-3xl border border-zinc-900/5 bg-white/70 p-6 md:p-10 dark:border-white/10 dark:bg-white/5"
                >
                    <h2
                        class="font-display text-2xl font-semibold tracking-tight"
                    >
                        Gebaut mit Laravel und Vue.js
                    </h2>
                    <p class="mt-3 max-w-2xl text-zinc-600 dark:text-zinc-400">
                        Laravel kümmert sich um Daten, Anmeldung und Rechte –
                        jedes Konto sieht nur seine eigenen Notizen. Vue.js
                        sorgt über Inertia für eine Oberfläche, die sich wie
                        eine App anfühlt. Die Galaxie zeichnet three.js.
                    </p>
                    <ul class="mt-6 flex flex-wrap gap-2">
                        <li
                            v-for="item in stack"
                            :key="item"
                            class="rounded-full border border-zinc-900/10 px-3 py-1 text-sm text-zinc-700 dark:border-white/15 dark:text-zinc-300"
                        >
                            {{ item }}
                        </li>
                    </ul>
                </div>
            </section>

            <!-- Outlook: planned, not built yet -->
            <section class="mx-auto max-w-5xl px-4 pb-16 md:px-6 md:pb-24">
                <div v-reveal class="flex flex-wrap items-baseline gap-3">
                    <h2
                        class="font-display text-2xl font-semibold tracking-tight md:text-3xl"
                    >
                        Ausblick
                    </h2>
                    <span
                        class="rounded-full bg-amber-500/15 px-2.5 py-0.5 text-xs font-medium text-amber-800 dark:text-amber-300"
                        >in Planung</span
                    >
                </div>
                <ul class="mt-6 grid gap-4 md:grid-cols-2">
                    <li
                        v-for="(item, i) in outlook"
                        :key="item.title"
                        v-reveal
                        :style="{ transitionDelay: `${i * 80}ms` }"
                        class="rounded-2xl border border-dashed border-zinc-900/15 p-5 dark:border-white/15"
                    >
                        <component
                            :is="item.icon"
                            class="size-5 text-zinc-500 dark:text-zinc-400"
                        />
                        <h3 class="mt-3 font-semibold">{{ item.title }}</h3>
                        <p
                            class="mt-1.5 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400"
                        >
                            {{ item.text }}
                        </p>
                    </li>
                </ul>
            </section>
        </main>

        <footer
            class="border-t border-zinc-900/5 py-8 text-center text-sm text-zinc-500 dark:border-white/5"
        >
            Notes · privat betrieben auf notes.sep-7.de ·
            <Link
                :href="login()"
                class="underline underline-offset-4 hover:text-zinc-700 dark:hover:text-zinc-300"
                >Anmelden</Link
            >
        </footer>
    </div>
</template>

<style scoped>
.hero-text {
    animation: rise 0.8s cubic-bezier(0.2, 0.7, 0.2, 1) both;
}
.hero-galaxy {
    animation: rise 1s 0.15s cubic-bezier(0.2, 0.7, 0.2, 1) both;
}
.reveal {
    opacity: 0;
    transform: translateY(16px);
    transition:
        opacity 0.7s ease,
        transform 0.7s cubic-bezier(0.2, 0.7, 0.2, 1);
}
.reveal.is-visible {
    opacity: 1;
    transform: none;
}
.star {
    opacity: 0.5;
    animation: twinkle 4s ease-in-out infinite;
}
/* Soft spiral arms around the core. */
.arms {
    background: conic-gradient(
        from 0deg,
        transparent 0deg,
        rgb(147 197 253 / 0.35) 40deg,
        transparent 110deg,
        transparent 180deg,
        rgb(196 181 253 / 0.35) 220deg,
        transparent 290deg
    );
    mask: radial-gradient(
        circle,
        #000 8%,
        rgb(0 0 0 / 0.6) 40%,
        transparent 70%
    );
    filter: blur(10px);
    animation: spin 40s linear infinite;
}
/* Orbits seen from the side, each with a planet riding it. */
.system {
    transform: perspective(600px) rotateX(64deg);
}
.orbit {
    position: absolute;
    top: 50%;
    left: 50%;
    border: 1px solid rgb(165 180 252 / 0.25);
    border-radius: 9999px;
    animation: spin linear infinite;
}
.orbit-1 {
    width: 34%;
    height: 34%;
    margin: -17% 0 0 -17%;
    animation-duration: 9s;
}
.orbit-2 {
    width: 58%;
    height: 58%;
    margin: -29% 0 0 -29%;
    animation-duration: 16s;
}
.orbit-3 {
    width: 82%;
    height: 82%;
    margin: -41% 0 0 -41%;
    animation-duration: 26s;
}
.planet {
    position: absolute;
    top: -5px;
    left: calc(50% - 5px);
    width: 10px;
    height: 10px;
    border-radius: 9999px;
    box-shadow: 0 0 14px 3px currentColor;
    color: rgb(255 255 255 / 0.5);
}
.core {
    box-shadow:
        0 0 0 3px rgb(254 243 199 / 0.9),
        0 0 24px 10px rgb(251 191 36 / 0.55),
        0 0 70px 30px rgb(245 158 11 / 0.25);
    animation: breathe 5s ease-in-out infinite;
}
@keyframes rise {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
}
@keyframes spin {
    to {
        transform: rotate(360deg);
    }
}
@keyframes twinkle {
    50% {
        opacity: 1;
    }
}
@keyframes breathe {
    50% {
        box-shadow:
            0 0 0 3px rgb(254 243 199 / 0.9),
            0 0 30px 12px rgb(251 191 36 / 0.65),
            0 0 90px 36px rgb(245 158 11 / 0.3);
    }
}
.tree-enter-active,
.tree-leave-active {
    transition:
        opacity 0.22s ease,
        transform 0.22s ease;
}
.tree-enter-from,
.tree-leave-to {
    opacity: 0;
    transform: translateY(-6px);
}
.tree-leave-active {
    position: absolute;
    width: calc(100% - 1rem);
}
.tree-move {
    transition: transform 0.22s ease;
}
.note-enter-active,
.note-leave-active {
    transition:
        opacity 0.2s ease,
        transform 0.2s ease;
}
.note-enter-from {
    opacity: 0;
    transform: translateX(8px);
}
.note-leave-to {
    opacity: 0;
}
@media (prefers-reduced-motion: reduce) {
    .tree-enter-active,
    .tree-leave-active,
    .tree-move,
    .note-enter-active,
    .note-leave-active {
        transition: none;
    }
    .hero-text,
    .hero-galaxy,
    .star,
    .arms,
    .orbit,
    .core {
        animation: none;
    }
}
</style>

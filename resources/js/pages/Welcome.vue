<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Bot,
    Check,
    Download,
    Inbox,
    LayoutGrid,
    Mail,
    Mic,
    Palette,
    Puzzle,
    Search,
    Shapes,
    Smartphone,
    Tags,
    Waypoints,
} from '@lucide/vue';
import { computed } from 'vue';
import type { Directive } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import WelcomeGalaxy from '@/components/welcome/WelcomeGalaxy.vue';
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
// The screenshots in public/images/welcome are real pages of the app with
// sample data.

/** What Notes is for: capture, sort, connect. */
const pillars = [
    {
        icon: Inbox,
        title: 'Erfassen',
        text: 'Schnellnotiz mit einem Tipp, Teilen vom Handy, Diktieren und Sprachbefehle. Alles landet erst im Eingang.',
    },
    {
        icon: Tags,
        title: 'Ordnen',
        text: 'Ordner in beliebiger Tiefe, mit Farben und Vorlagen; beim Schreiben schlägt Notes den passenden Ordner vor. Personen, Termine, Aufgaben und Projekte sind Notizen mit Eigenschaften.',
    },
    {
        icon: Waypoints,
        title: 'Verbinden',
        text: '[[Verweise]] im Text, Fäden auf Pinwänden und die Galaxie zeigen, was zusammengehört.',
    },
];

/** Feature rows with a real screenshot each. */
const showcase = [
    {
        id: 'notizen',
        eyebrow: 'Notizen',
        title: 'Schreiben, abhaken, verweisen.',
        text: 'Ein schneller Editor mit Formatierung, Checklisten, Markdown-Blöcken, Fotos und Dateien samt Vorschau. Ein [[Verweis]] auf eine andere Notiz wird zum Link, mit Rückverweisen.',
        points: [
            'Speichert automatisch',
            'Bilder, PDFs und Office-Dateien',
            'Export als Markdown, Text oder JSON',
        ],
        image: '/images/welcome/phone-note.webp',
        phone: true,
        alt: 'Notiz „Hochbeet anlegen“ mit Checkliste und einem Verweis auf Anna Berger, am Handy',
    },
    {
        id: 'pinwaende',
        eyebrow: 'Pinwände',
        title: 'Zusammenhänge sichtbar machen.',
        text: 'Eine Pinwand zeigt alle Notizen ihres Ordners als Karten. Fäden verbinden, was zusammengehört, und laufen um andere Karten herum.',
        points: [
            'Immer aktuell: neue Notizen erscheinen von selbst',
            'Karten frei verschieben und vergrößern',
            'Eine Galaxie-Pinwand für das ganze Konto',
        ],
        image: '/images/welcome/desktop-board.webp',
        phone: false,
        alt: 'Projekt-Pinwand mit Notiz-Karten, einer Tabelle und einem roten Faden',
    },
    {
        id: 'kalender',
        eyebrow: 'Kalender',
        title: 'Termine sind auch nur Notizen.',
        text: 'Notizen vom Typ Termin erscheinen im Kalender, dazu die Geburtstage deiner Personen. Mehrtägiges als durchgehender Balken, Wiederholungen und Erinnerungen inklusive.',
        points: [
            'Per Abo oder CalDAV im Kalender des Handys',
            'Änderungen vom Handy nur mit deiner Zustimmung',
            'Alter wird aus dem Geburtstag berechnet',
        ],
        image: '/images/welcome/desktop-calendar.webp',
        phone: false,
        alt: 'Monatsansicht Dezember mit Terminen und Geburtstagen',
    },
    {
        id: 'karte',
        eyebrow: 'Sternenkarte',
        title: 'Die ganze Ablage auf einen Blick.',
        text: 'Ordner als Ringe, Notizen als Äste, Verbindungen als Linien. Die Sternenkarte ist der kompakte Überblick neben der 3D-Galaxie.',
        points: [
            'Tiefe wählbar, Rest als „+N“ zusammengefasst',
            'Doppelklick öffnet Notiz oder Ordner',
            'Jeder Ordner als eigene Galaxie',
        ],
        image: '/images/welcome/desktop-map.webp',
        phone: false,
        alt: 'Sternenkarte mit Ordnern und Notizen als Radialbaum',
    },
];

const coreFeatures = [
    {
        icon: Smartphone,
        title: 'Geräte gezielt steuern',
        text: '„Auf dem Handy dies, am Rechner das“ – per Sprache oder Claude.',
    },
    {
        icon: Mail,
        title: 'Update-Newsletter',
        text: 'Neue Funktionen kurz per E-Mail, höchstens einmal pro Woche und jederzeit abbestellbar.',
    },
    {
        icon: Bot,
        title: 'Claude-Connector',
        text: 'Claude liest Notizen, trägt Termine ein, pflegt Personen und legt Dateien ab. Ändern und Löschen nur, wenn du es erlaubst.',
    },
    {
        icon: Mic,
        title: 'Sprachsteuerung',
        text: '„Öffne Garten“, „Neue Notiz …“, „Zeig den Dezember“: die App folgt ganzen Sätzen, Löschen nur mit Rückfrage.',
    },
    {
        icon: Search,
        title: 'Suche und Befehle',
        text: 'Findet Titel, Text und Eigenschaften. Strg+K öffnet jede Notiz und jeden Befehl.',
    },
    {
        icon: LayoutGrid,
        title: 'Übersicht',
        text: 'Notizen, Ordner und Kalender nebeneinander in einem frei anordenbaren Raster.',
    },
    {
        icon: Smartphone,
        title: 'Mobil zuerst',
        text: 'Als App installierbar, große Tippflächen, Wischen zurück und wieder vorwärts, Teilen aus anderen Apps, Vorlese-Link für Handy-Automationen.',
    },
    {
        icon: Download,
        title: 'Deine Daten',
        text: 'Selbst gehostet. Export als JSON (mit Dateien als ZIP), Markdown oder Text; Import jederzeit.',
    },
    {
        icon: Palette,
        title: 'Themes',
        text: 'Hell und dunkel, mehrere Themes und eigene Farbschemata pro Konto.',
    },
    {
        icon: Shapes,
        title: 'Eigene Typen',
        text: 'Eigene Notiztypen mit eigenen Feldern – etwa Rezept, Buch oder Pflanze. Admins geben Typen für alle oder ausgewählte Konten frei und ergänzen die eingebauten um Felder.',
    },
    {
        icon: Puzzle,
        title: 'Erweiterungen',
        text: 'Addons bringen Notiztypen, Themes, Seiten und Claude-Werkzeuge mit, ohne den Kern zu ändern.',
    },
];
// Plus what the addons the admin switched on bring along.
const features = computed(() => [
    ...coreFeatures,
    ...(props.addonFeatures ?? []).map((f) => ({ ...f, icon: Puzzle })),
]);

/** Planned, not built yet (same as ROADMAP.md). */
const outlook = [
    {
        icon: Mic,
        title: 'Sprechertrennung',
        text: 'Im Sprachgespräch erkennen, wer gerade spricht.',
    },
    {
        icon: Mail,
        title: 'E-Mail-Postfach',
        text: 'Mails abholen: Postfach-Ordner werden Ordner, jede Mail eine Notiz.',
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
        class="min-h-dvh bg-white text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100"
    >
        <!-- Header -->
        <header
            class="sticky top-0 z-20 border-b border-zinc-900/5 bg-white/80 backdrop-blur dark:border-white/5 dark:bg-zinc-950/80"
        >
            <div
                class="mx-auto flex h-16 max-w-6xl items-center gap-3 px-4 md:px-6"
            >
                <AppLogoIcon class="size-8 text-amber-500" />
                <span class="font-display text-lg font-semibold">Notes</span>
                <nav
                    class="ml-8 hidden gap-6 text-sm text-zinc-600 md:flex dark:text-zinc-400"
                    aria-label="Abschnitte"
                >
                    <a
                        href="#funktionen"
                        class="hover:text-zinc-900 dark:hover:text-white"
                        >Funktionen</a
                    >
                    <a
                        href="#galaxie"
                        class="hover:text-zinc-900 dark:hover:text-white"
                        >Galaxie</a
                    >
                    <a
                        href="#technik"
                        class="hover:text-zinc-900 dark:hover:text-white"
                        >Technik</a
                    >
                    <a
                        href="#ausblick"
                        class="hover:text-zinc-900 dark:hover:text-white"
                        >Ausblick</a
                    >
                </nav>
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
            <section class="relative overflow-hidden">
                <div
                    class="pointer-events-none absolute inset-x-0 top-0 h-[36rem] bg-[radial-gradient(60%_60%_at_50%_0%,rgb(245_158_11/0.16),transparent)]"
                    aria-hidden="true"
                />
                <div
                    class="hero-text relative mx-auto max-w-3xl px-4 pt-14 text-center md:px-6 md:pt-24"
                >
                    <p
                        class="text-sm font-medium tracking-wide text-amber-700 uppercase dark:text-amber-400"
                    >
                        Selbst gehostete Notiz-App
                    </p>
                    <h1
                        class="mt-4 font-display text-4xl leading-[1.1] font-semibold tracking-tight text-balance md:text-6xl"
                    >
                        Notizen, sortiert und verknüpft.
                    </h1>
                    <p
                        class="mx-auto mt-5 max-w-2xl text-lg text-pretty text-zinc-600 md:text-xl dark:text-zinc-400"
                    >
                        Gedanken, Aufgaben, Termine und Kontakte an einem Ort –
                        in Ordnern sortiert, mit Verweisen verbunden und als
                        Galaxie sichtbar. Für das Handy gebaut, am Rechner
                        genauso schnell.
                    </p>
                    <div
                        class="mt-8 flex flex-wrap items-center justify-center gap-3"
                    >
                        <Link
                            v-if="canDemo"
                            :href="startDemo()"
                            as="button"
                            class="inline-flex min-h-12 items-center rounded-full bg-amber-500 px-6 font-medium text-zinc-950 shadow-lg shadow-amber-500/25 transition hover:bg-amber-400"
                            data-welcome="demo"
                        >
                            Demo ausprobieren
                        </Link>
                        <Link
                            :href="login()"
                            class="inline-flex min-h-12 items-center rounded-full px-6 font-medium transition"
                            :class="
                                canDemo
                                    ? 'border border-zinc-300 hover:bg-zinc-100 dark:border-zinc-700 dark:hover:bg-zinc-900'
                                    : 'bg-amber-500 text-zinc-950 shadow-lg shadow-amber-500/25 hover:bg-amber-400'
                            "
                        >
                            Anmelden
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

                <!-- Real screenshots: desktop with the phone in front -->
                <div
                    class="hero-shot relative mx-auto mt-12 max-w-6xl px-4 pb-6 md:mt-16 md:px-6"
                >
                    <figure
                        class="overflow-hidden rounded-xl border border-zinc-900/10 bg-zinc-100 shadow-2xl shadow-zinc-900/15 md:rounded-2xl dark:border-white/10 dark:bg-zinc-900 dark:shadow-black/50"
                    >
                        <div
                            class="flex h-7 items-center gap-1.5 border-b border-zinc-900/5 px-3 md:h-9 dark:border-white/5"
                            aria-hidden="true"
                        >
                            <span
                                class="size-2.5 rounded-full bg-zinc-300 dark:bg-zinc-700"
                            />
                            <span
                                class="size-2.5 rounded-full bg-zinc-300 dark:bg-zinc-700"
                            />
                            <span
                                class="size-2.5 rounded-full bg-zinc-300 dark:bg-zinc-700"
                            />
                        </div>
                        <img
                            src="/images/welcome/desktop-notes.webp"
                            width="1600"
                            height="1000"
                            alt="Notes am Rechner: Seitenleiste, Ordner und Notizliste"
                            class="block w-full"
                            fetchpriority="high"
                        />
                    </figure>
                    <figure
                        class="phone absolute right-6 -bottom-2 w-[28%] max-w-[15rem] md:right-12 md:-bottom-8"
                    >
                        <img
                            src="/images/welcome/phone-notes.webp"
                            width="640"
                            height="1090"
                            alt="Notes am Handy"
                            class="block w-full"
                        />
                    </figure>
                </div>
            </section>

            <!-- What for / what we want -->
            <section class="mx-auto max-w-6xl px-4 py-20 md:px-6 md:py-28">
                <div v-reveal class="max-w-2xl">
                    <h2
                        class="font-display text-3xl font-semibold tracking-tight md:text-4xl"
                    >
                        Ein Ort für alles, was man sich merken will.
                    </h2>
                    <p class="mt-4 text-lg text-zinc-600 dark:text-zinc-400">
                        Notes soll Erfassen so schnell machen wie einen Zettel
                        und Wiederfinden so leicht wie eine Suche – auf dem
                        eigenen Server, mit Export jederzeit.
                    </p>
                </div>
                <ul class="mt-12 grid gap-8 md:grid-cols-3">
                    <li
                        v-for="(item, i) in pillars"
                        :key="item.title"
                        v-reveal
                        :style="{ transitionDelay: `${i * 80}ms` }"
                    >
                        <div
                            class="grid size-11 place-items-center rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400"
                        >
                            <component :is="item.icon" class="size-5" />
                        </div>
                        <h3 class="mt-4 text-lg font-semibold">
                            {{ item.title }}
                        </h3>
                        <p
                            class="mt-1.5 leading-relaxed text-zinc-600 dark:text-zinc-400"
                        >
                            {{ item.text }}
                        </p>
                    </li>
                </ul>
            </section>

            <!-- Feature rows with screenshots -->
            <section
                id="funktionen"
                class="scroll-mt-16 border-t border-zinc-900/5 bg-zinc-50 dark:border-white/5 dark:bg-zinc-900/40"
            >
                <div
                    class="mx-auto flex max-w-6xl flex-col gap-20 px-4 py-20 md:gap-28 md:px-6 md:py-28"
                >
                    <article
                        v-for="(row, i) in showcase"
                        :key="row.id"
                        v-reveal
                        class="grid items-center gap-8 md:grid-cols-[2fr_3fr] md:gap-14"
                        :data-welcome="row.id"
                    >
                        <div :class="i % 2 ? 'md:order-2' : ''">
                            <p
                                class="text-sm font-medium text-amber-700 dark:text-amber-400"
                            >
                                {{ row.eyebrow }}
                            </p>
                            <h3
                                class="mt-2 font-display text-2xl font-semibold tracking-tight md:text-3xl"
                            >
                                {{ row.title }}
                            </h3>
                            <p
                                class="mt-3 leading-relaxed text-zinc-600 dark:text-zinc-400"
                            >
                                {{ row.text }}
                            </p>
                            <ul class="mt-5 space-y-2">
                                <li
                                    v-for="point in row.points"
                                    :key="point"
                                    class="flex gap-2.5 text-sm text-zinc-700 dark:text-zinc-300"
                                >
                                    <Check
                                        class="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400"
                                    />
                                    {{ point }}
                                </li>
                            </ul>
                        </div>
                        <figure
                            v-if="row.phone"
                            class="phone mx-auto w-full max-w-[17rem]"
                        >
                            <img
                                :src="row.image"
                                width="640"
                                height="1090"
                                :alt="row.alt"
                                loading="lazy"
                                decoding="async"
                                class="block w-full"
                            />
                        </figure>
                        <figure
                            v-else
                            class="overflow-hidden rounded-xl border border-zinc-900/10 shadow-xl shadow-zinc-900/10 dark:border-white/10 dark:shadow-black/40"
                        >
                            <img
                                :src="row.image"
                                width="1600"
                                height="1000"
                                :alt="row.alt"
                                loading="lazy"
                                decoding="async"
                                class="block w-full"
                            />
                        </figure>
                    </article>
                </div>
            </section>

            <!-- Live galaxy -->
            <section id="galaxie" class="scroll-mt-16 bg-[#05060b] text-white">
                <div class="mx-auto max-w-6xl px-4 py-20 md:px-6 md:py-28">
                    <div v-reveal class="max-w-2xl">
                        <p class="text-sm font-medium text-amber-400">
                            Galaxie
                        </p>
                        <h2
                            class="mt-2 font-display text-3xl font-semibold tracking-tight md:text-4xl"
                        >
                            Dein Wissen als Galaxie.
                        </h2>
                        <p class="mt-4 text-lg text-white/70">
                            Ordner sind Sonnen und Planeten, Notizen kreisen um
                            sie, Verbindungen leuchten als Fäden. Große Ablagen
                            fasst die Galaxie in Wurmlöchern zusammen. Probier
                            es aus – das ist die echte Ansicht mit
                            Beispieldaten.
                        </p>
                    </div>
                    <div class="mt-10">
                        <WelcomeGalaxy />
                    </div>
                </div>
            </section>

            <!-- More features -->
            <section class="mx-auto max-w-6xl px-4 py-20 md:px-6 md:py-28">
                <h2
                    v-reveal
                    class="font-display text-3xl font-semibold tracking-tight md:text-4xl"
                >
                    Außerdem
                </h2>
                <ul
                    class="mt-10 grid gap-px overflow-hidden rounded-2xl border border-zinc-900/10 bg-zinc-900/10 sm:grid-cols-2 lg:grid-cols-4 dark:border-white/10 dark:bg-white/10"
                >
                    <li
                        v-for="item in features"
                        :key="item.title"
                        class="bg-white p-6 dark:bg-zinc-950"
                    >
                        <component
                            :is="item.icon"
                            class="size-5 text-amber-600 dark:text-amber-400"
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

            <!-- Tech -->
            <section
                id="technik"
                class="mx-auto max-w-6xl scroll-mt-16 px-4 pb-20 md:px-6 md:pb-28"
            >
                <div
                    v-reveal
                    class="grid gap-8 rounded-3xl bg-zinc-50 p-6 md:grid-cols-2 md:p-10 dark:bg-zinc-900/60"
                >
                    <div>
                        <h2
                            class="font-display text-2xl font-semibold tracking-tight md:text-3xl"
                        >
                            Technik
                        </h2>
                        <p
                            class="mt-3 leading-relaxed text-zinc-600 dark:text-zinc-400"
                        >
                            Laravel verwaltet Daten, Anmeldung und Rechte –
                            jedes Konto sieht nur seine eigenen Notizen, geprüft
                            auf dem Server. Vue.js sorgt über Inertia für eine
                            Oberfläche, die sich wie eine App anfühlt; die
                            Galaxie zeichnet three.js. Notiztext wird beim
                            Speichern bereinigt, Skripte laden nur vom eigenen
                            Server.
                        </p>
                    </div>
                    <ul class="flex flex-wrap content-start gap-2">
                        <li
                            v-for="item in stack"
                            :key="item"
                            class="rounded-full border border-zinc-900/10 bg-white px-3 py-1.5 text-sm text-zinc-700 dark:border-white/15 dark:bg-zinc-950 dark:text-zinc-300"
                        >
                            {{ item }}
                        </li>
                    </ul>
                </div>
            </section>

            <!-- Outlook: planned, not built yet -->
            <section
                id="ausblick"
                class="mx-auto max-w-6xl scroll-mt-16 px-4 pb-20 md:px-6 md:pb-28"
            >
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
                <ul class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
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

            <!-- Closing call to action -->
            <section class="px-4 pb-20 md:px-6 md:pb-28">
                <div
                    v-reveal
                    class="mx-auto max-w-3xl rounded-3xl bg-zinc-900 px-6 py-12 text-center text-white md:py-16 dark:bg-white/5 dark:ring-1 dark:ring-white/10"
                >
                    <h2
                        class="font-display text-2xl font-semibold tracking-tight md:text-3xl"
                    >
                        Selbst ansehen.
                    </h2>
                    <p class="mx-auto mt-3 max-w-md text-white/70">
                        {{
                            canDemo
                                ? 'Die Demo zeigt die echte App mit Beispieldaten. Nach 24 Stunden wird sie gelöscht.'
                                : 'Melde dich an, um deine Notizen zu öffnen.'
                        }}
                    </p>
                    <div
                        class="mt-8 flex flex-wrap items-center justify-center gap-3"
                    >
                        <Link
                            v-if="canDemo"
                            :href="startDemo()"
                            as="button"
                            class="inline-flex min-h-12 items-center rounded-full bg-amber-500 px-6 font-medium text-zinc-950 transition hover:bg-amber-400"
                        >
                            Demo ausprobieren
                        </Link>
                        <Link
                            :href="login()"
                            class="inline-flex min-h-12 items-center rounded-full border border-white/20 px-6 font-medium transition hover:bg-white/10"
                        >
                            Anmelden
                        </Link>
                    </div>
                </div>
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
.hero-shot {
    animation: rise 1s 0.15s cubic-bezier(0.2, 0.7, 0.2, 1) both;
}
/* A phone frame around a phone screenshot. */
.phone {
    padding: 0.45rem;
    border-radius: 2.2rem;
    background: #18181b;
    box-shadow:
        0 0 0 1px rgb(255 255 255 / 0.08) inset,
        0 30px 60px -15px rgb(0 0 0 / 0.45);
}
.phone img {
    border-radius: 1.8rem;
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
@keyframes rise {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
}
@media (prefers-reduced-motion: reduce) {
    .hero-text,
    .hero-shot {
        animation: none;
    }
}
</style>

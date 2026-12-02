<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Bot, Download, FolderTree, Mic, Orbit, Waypoints } from '@lucide/vue';
import type { Directive } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { login, register } from '@/routes';

defineProps<{ canRegister?: boolean }>();

// Public landing page for guests (see CLAUDE.md: keep it in step with the
// features). Texts short and true; motion only without "reduce motion".

const features = [
    {
        icon: FolderTree,
        title: 'Ordner und Notizen',
        text: 'Beliebig tief verschachtelt, mit Farben und Vorlagen. Formatierung, Checklisten und Markdown – gespeichert wird automatisch.',
    },
    {
        icon: Waypoints,
        title: 'Verknüpfen',
        text: 'Mit [[Verweisen]] im Text und auf Pinwänden, auf denen Fäden Zusammenhänge zeigen.',
    },
    {
        icon: Orbit,
        title: 'Galaxie',
        text: 'Alle Ordner und Notizen als 3D-Sternenkarte: Systeme kreisen um ihre Ordner, Verbindungen leuchten.',
    },
    {
        icon: Mic,
        title: 'Schnell erfasst',
        text: 'Schnellnotiz mit einem Tipp, vom Handy aus teilen und die App per Sprache steuern.',
    },
    {
        icon: Bot,
        title: 'Claude-Connector',
        text: 'Claude liest deine Notizen und legt auf Wunsch neue an – ändern und löschen nur, wenn du es erlaubst.',
    },
    {
        icon: Download,
        title: 'Deine Daten',
        text: 'Selbst gehostet. Export als JSON, Markdown oder Text, Import jederzeit möglich.',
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
                            v-if="canRegister"
                            :href="register()"
                            class="inline-flex min-h-12 items-center rounded-full px-4 text-sm font-medium text-zinc-700 underline-offset-4 hover:underline dark:text-zinc-300"
                        >
                            Konto anlegen
                        </Link>
                    </div>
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
                <ul class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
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
@media (prefers-reduced-motion: reduce) {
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

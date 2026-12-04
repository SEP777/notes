<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    CalendarPlus,
    Cake,
    ChevronLeft,
    ChevronRight,
    MapPin,
    Repeat,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import CalendarRequests from '@/components/calendar/CalendarRequests.vue';
import type { CalendarRequest } from '@/components/calendar/CalendarRequests.vue';
import CalendarSubscribe from '@/components/calendar/CalendarSubscribe.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { calendar } from '@/routes';
import { store as storeEvent } from '@/routes/calendar';
import { show as showNote } from '@/routes/notes';

type CalendarEvent = {
    id: number;
    title: string;
    start: string;
    end: string | null;
    all_day: boolean;
    location: string | null;
    calendar: string | null;
    /** Repetition ("Wöchentlich" …); each occurrence is its own entry. */
    repeat: string | null;
};
type Birthday = { id: number; title: string; date: string; age: number };

const props = defineProps<{
    month: string;
    /** Day to select (voice/Claude: „Kalender am 24. Dezember“). */
    day: string | null;
    from: string;
    to: string;
    events: CalendarEvent[];
    birthdays: Birthday[];
    /** Since when the phone subscription exists (null = none). */
    subscription: string | null;
    /** Changes from the phone waiting for "Erlauben". */
    requests: CalendarRequest[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Kalender', href: calendar() }] },
});

// Dates as "Y-m-d" strings in local time – no time zones involved.
const pad = (n: number) => String(n).padStart(2, '0');
const isoDate = (d: Date) =>
    `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
const parse = (iso: string) => {
    const [y, m, d] = iso.split('-').map(Number);

    return new Date(y, m - 1, d);
};

const today = isoDate(new Date());
const monthDate = computed(() => parse(`${props.month}-01`));
const monthLabel = computed(() =>
    monthDate.value.toLocaleDateString('de-DE', {
        month: 'long',
        year: 'numeric',
    }),
);
const weekdays = ['Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'];

/** Initially today (in this month), otherwise the 1st. */
const selected = ref(
    props.day ?? (today.startsWith(props.month) ? today : `${props.month}-01`),
);
// A new visit (e.g. a voice command while the calendar is open) picks its day.
watch(
    () => [props.month, props.day] as const,
    ([month, day]) =>
        (selected.value =
            day ?? (today.startsWith(month) ? today : `${month}-01`)),
);

/** Events and birthdays per day (multi-day events on every day). */
const byDay = computed(() => {
    const map = new Map<
        string,
        { events: CalendarEvent[]; birthdays: Birthday[] }
    >();
    const entry = (day: string) => {
        if (!map.has(day)) {
            map.set(day, { events: [], birthdays: [] });
        }

        return map.get(day)!;
    };
    for (const event of props.events) {
        const first = parse(event.start.slice(0, 10));
        const last = parse((event.end ?? event.start).slice(0, 10));
        for (
            let d = new Date(first), guard = 0;
            d <= last && guard < 62;
            d.setDate(d.getDate() + 1), guard++
        ) {
            entry(isoDate(d)).events.push(event);
        }
    }
    for (const birthday of props.birthdays) {
        entry(birthday.date).birthdays.push(birthday);
    }

    return map;
});

const days = computed(() => {
    const out: string[] = [];
    for (
        let d = parse(props.from);
        isoDate(d) <= props.to;
        d.setDate(d.getDate() + 1)
    ) {
        out.push(isoDate(d));
    }

    return out;
});

const selectedLabel = computed(() =>
    parse(selected.value).toLocaleDateString('de-DE', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
    }),
);
const selectedItems = computed(
    () => byDay.value.get(selected.value) ?? { events: [], birthdays: [] },
);

function go(offset: number) {
    const d = new Date(monthDate.value);
    d.setMonth(d.getMonth() + offset);
    const month = `${d.getFullYear()}-${pad(d.getMonth() + 1)}`;
    router.get(
        calendar({ query: { monat: month } }).url,
        {},
        {
            preserveScroll: true,
            onSuccess: () => (selected.value = `${month}-01`),
        },
    );
}

function goToday() {
    router.get(
        calendar().url,
        {},
        { onSuccess: () => (selected.value = today) },
    );
}

function time(event: CalendarEvent, day: string): string {
    if (event.all_day) {
        return 'ganztägig';
    }
    const startsToday = event.start.startsWith(day);
    const endsToday = (event.end ?? event.start).startsWith(day);
    const start = startsToday ? event.start.slice(11, 16) : '';
    const end = event.end && endsToday ? event.end.slice(11, 16) : '';
    if (!startsToday && !endsToday) {
        return 'ganztägig';
    }

    return [start, end].filter(Boolean).join(' – ') || 'ganztägig';
}

/** Now, rounded up to the next half hour (13:34 → 14:00, 14:01 → 14:30). */
function nextHalfHour(): string {
    const now = new Date();
    const minutes = Math.min(
        Math.ceil((now.getHours() * 60 + now.getMinutes()) / 30) * 30,
        23 * 60 + 30,
    );
    const pad = (n: number) => String(n).padStart(2, '0');

    return `${pad(Math.floor(minutes / 60))}:${pad(minutes % 60)}`;
}

const creating = ref(false);
function newEvent(day = selected.value) {
    if (creating.value) {
        return;
    }
    router.post(
        storeEvent().url,
        { date: day, time: nextHalfHour() },
        {
            onStart: () => (creating.value = true),
            onFinish: () => (creating.value = false),
        },
    );
}
</script>

<template>
    <Head title="Kalender" />

    <div class="mx-auto w-full max-w-4xl px-4 py-6 md:px-6">
        <Heading
            title="Kalender"
            description="Deine Termine und die Geburtstage deiner Personen."
            help="kalender"
        />
        <CalendarRequests :requests="requests" />

        <!-- Month navigation -->
        <div class="mt-2 flex items-center gap-1">
            <h2
                class="mr-auto font-display text-xl font-semibold capitalize"
                aria-live="polite"
            >
                {{ monthLabel }}
            </h2>
            <CalendarSubscribe :since="subscription" />
            <Button variant="outline" class="h-11 md:h-9" @click="goToday"
                >Heute</Button
            >
            <Button
                variant="ghost"
                size="icon"
                class="size-11 md:size-9"
                aria-label="Vorheriger Monat"
                @click="go(-1)"
            >
                <ChevronLeft class="size-5" />
            </Button>
            <Button
                variant="ghost"
                size="icon"
                class="size-11 md:size-9"
                aria-label="Nächster Monat"
                @click="go(1)"
            >
                <ChevronRight class="size-5" />
            </Button>
        </div>

        <!-- Month grid -->
        <div
            class="mt-3 grid grid-cols-7 overflow-hidden rounded-2xl border text-sm"
            role="grid"
            :aria-label="monthLabel"
        >
            <div
                v-for="w in weekdays"
                :key="w"
                class="border-b bg-muted/40 py-2 text-center text-xs font-medium text-muted-foreground"
                role="columnheader"
            >
                {{ w }}
            </div>
            <button
                v-for="day in days"
                :key="day"
                type="button"
                class="flex min-h-14 flex-col items-stretch gap-0.5 border-b border-l p-1 text-left transition-colors first-of-type:border-l-0 hover:bg-accent/60 md:min-h-24 [&:nth-child(7n+1)]:border-l-0"
                :class="[
                    day.startsWith(month)
                        ? ''
                        : 'bg-muted/30 text-muted-foreground',
                    selected === day
                        ? 'bg-amber-500/10 ring-2 ring-amber-500 ring-inset'
                        : '',
                ]"
                role="gridcell"
                :aria-selected="selected === day"
                :aria-label="
                    parse(day).toLocaleDateString('de-DE', {
                        weekday: 'long',
                        day: 'numeric',
                        month: 'long',
                    }) +
                    ((byDay.get(day)?.events.length ?? 0) +
                        (byDay.get(day)?.birthdays.length ?? 0) >
                    0
                        ? `, ${(byDay.get(day)?.events.length ?? 0) + (byDay.get(day)?.birthdays.length ?? 0)} Einträge`
                        : '')
                "
                :data-day="day"
                @click="selected = day"
                @dblclick="newEvent(day)"
            >
                <span
                    class="inline-flex size-7 items-center justify-center self-center rounded-full text-sm tabular-nums md:self-start"
                    :class="
                        day === today
                            ? 'bg-amber-500 font-semibold text-zinc-950'
                            : ''
                    "
                    >{{ Number(day.slice(8)) }}</span
                >
                <!-- Phone: dots; computer: short titles -->
                <span
                    class="flex flex-wrap justify-center gap-0.5 md:hidden"
                    aria-hidden="true"
                >
                    <span
                        v-for="e in (byDay.get(day)?.events ?? []).slice(0, 3)"
                        :key="`${e.id}-${e.start}`"
                        class="size-1.5 rounded-full bg-amber-500"
                    />
                    <span
                        v-if="byDay.get(day)?.birthdays.length"
                        class="size-1.5 rounded-full bg-rose-500"
                    />
                </span>
                <span class="hidden min-w-0 flex-col gap-0.5 md:flex">
                    <span
                        v-for="b in (byDay.get(day)?.birthdays ?? []).slice(
                            0,
                            1,
                        )"
                        :key="'b' + b.id"
                        class="truncate rounded bg-rose-500/15 px-1 text-xs text-rose-800 dark:text-rose-200"
                        >🎂 {{ b.title }}</span
                    >
                    <span
                        v-for="e in (byDay.get(day)?.events ?? []).slice(0, 2)"
                        :key="`${e.id}-${e.start}`"
                        class="truncate rounded bg-amber-500/15 px-1 text-xs text-amber-900 dark:text-amber-100"
                        >{{ e.all_day ? '' : time(e, day).slice(0, 5) + ' '
                        }}{{ e.title }}</span
                    >
                    <span
                        v-if="
                            (byDay.get(day)?.events.length ?? 0) +
                                Math.min(
                                    1,
                                    byDay.get(day)?.birthdays.length ?? 0,
                                ) >
                            3
                        "
                        class="px-1 text-xs text-muted-foreground"
                        >+ weitere</span
                    >
                </span>
            </button>
        </div>

        <!-- Selected day -->
        <section class="mt-6" aria-live="polite">
            <div class="flex items-center gap-2">
                <h2 class="mr-auto font-semibold">{{ selectedLabel }}</h2>
                <Button
                    class="h-11 md:h-9"
                    :disabled="creating"
                    data-action="new-event"
                    @click="newEvent()"
                >
                    <CalendarPlus class="size-4" /> Termin
                </Button>
            </div>
            <ul
                v-if="
                    selectedItems.events.length ||
                    selectedItems.birthdays.length
                "
                class="mt-3 divide-y overflow-hidden rounded-xl border"
            >
                <li v-for="b in selectedItems.birthdays" :key="'b' + b.id">
                    <Link
                        :href="showNote(b.id)"
                        class="flex min-h-14 items-center gap-3 px-4 py-2 hover:bg-accent/60"
                    >
                        <Cake class="size-5 shrink-0 text-rose-500" />
                        <span class="min-w-0 flex-1 truncate font-medium">{{
                            b.title
                        }}</span>
                        <span class="shrink-0 text-sm text-muted-foreground"
                            >wird {{ b.age }}</span
                        >
                    </Link>
                </li>
                <li
                    v-for="e in selectedItems.events"
                    :key="`${e.id}-${e.start}`"
                >
                    <Link
                        :href="showNote(e.id)"
                        class="flex min-h-14 items-center gap-3 px-4 py-2 hover:bg-accent/60"
                    >
                        <span
                            class="w-24 shrink-0 text-sm text-muted-foreground tabular-nums"
                            >{{ time(e, selected) }}</span
                        >
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-1.5 font-medium">
                                <span class="truncate">{{ e.title }}</span>
                                <Repeat
                                    v-if="e.repeat"
                                    class="size-3.5 shrink-0 text-muted-foreground"
                                    :aria-label="`Wiederholt sich: ${e.repeat}`"
                                />
                            </span>
                            <span
                                v-if="e.location || e.calendar"
                                class="flex items-center gap-1 truncate text-sm text-muted-foreground"
                            >
                                <MapPin
                                    v-if="e.location"
                                    class="size-3.5 shrink-0"
                                />{{
                                    [e.location, e.calendar]
                                        .filter(Boolean)
                                        .join(' · ')
                                }}
                            </span>
                        </span>
                    </Link>
                </li>
            </ul>
            <p
                v-else
                class="mt-3 rounded-xl border border-dashed p-4 text-sm text-muted-foreground"
            >
                Keine Termine an diesem Tag.
            </p>
        </section>
    </div>
</template>

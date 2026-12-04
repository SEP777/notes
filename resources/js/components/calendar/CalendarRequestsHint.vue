<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Smartphone } from '@lucide/vue';
import { computed } from 'vue';
import { calendar } from '@/routes';

/** On every page: changes from the phone wait for "Erlauben" (Step 86). */
const page = usePage<{ calendarRequests?: number }>();
const count = computed(() => page.props.calendarRequests ?? 0);
</script>

<template>
    <Link
        v-if="count > 0 && page.component !== 'calendar/Index'"
        :href="calendar()"
        class="mx-4 mt-2 flex min-h-11 items-center gap-2 rounded-xl border border-amber-500/50 bg-amber-500/10 px-4 py-2 text-sm hover:bg-amber-500/20 md:mx-6"
        data-calendar-requests-hint
    >
        <Smartphone
            class="size-4 shrink-0 text-amber-600 dark:text-amber-400"
        />
        <span class="min-w-0 flex-1"
            >Dein Handy möchte
            {{ count === 1 ? 'einen Termin' : `${count} Termine` }}
            ändern.</span
        >
        <span class="font-medium">Ansehen</span>
    </Link>
</template>

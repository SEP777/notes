<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { login, register } from '@/routes';

defineProps<{ canRegister?: boolean }>();
</script>

<template>
    <Head title="Willkommen" />

    <div
        class="flex min-h-dvh flex-col items-center justify-center gap-8 bg-amber-50 p-6 text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100"
    >
        <AppLogoIcon class="size-16 text-amber-500" />
        <div class="max-w-xl text-center">
            <h1 class="font-display text-4xl font-semibold tracking-tight">
                Notes
            </h1>
            <p class="mt-3 text-lg text-zinc-600 dark:text-zinc-400">
                Deine Notizen, in Ordnern sortiert. Am Handy genauso schnell wie
                am Rechner.
            </p>
        </div>
        <Link
            :href="login()"
            class="rounded-full bg-amber-500 px-6 py-3 font-medium text-zinc-950 hover:bg-amber-400"
        >
            Anmelden
        </Link>
        <Link
            v-if="canRegister"
            :href="register()"
            class="text-sm text-zinc-600 underline underline-offset-4 dark:text-zinc-400"
        >
            Erstes Konto anlegen
        </Link>
    </div>
</template>

<script lang="ts">
/**
 * Changes from the phone (CalDAV, Step 86) that wait for the user:
 * "Erlauben" carries them out, "Ablehnen" gives the phone Notes' version back.
 */
export type CalendarRequest = {
    id: number;
    action: 'create' | 'update' | 'delete';
    title: string;
    start: string | null;
    all_day: boolean;
    device: string | null;
    note_id: number | null;
};
</script>

<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Smartphone } from '@lucide/vue';
import { computed, ref } from 'vue';
import CalendarRequestController from '@/actions/App/Http/Controllers/CalendarRequestController';
import { Button } from '@/components/ui/button';
import { show as showNote } from '@/routes/notes';

const props = defineProps<{ requests: CalendarRequest[] }>();

const busy = ref<number | null>(null);
const verbs = {
    create: 'möchte einen neuen Termin anlegen',
    update: 'möchte einen Termin ändern',
    delete: 'möchte einen Termin löschen',
};

function when(request: CalendarRequest): string {
    if (!request.start) {
        return '';
    }
    const date = new Date(request.start);

    return request.all_day
        ? date.toLocaleDateString('de-DE', { dateStyle: 'full' })
        : date.toLocaleString('de-DE', {
              dateStyle: 'full',
              timeStyle: 'short',
          });
}

function approve(request: CalendarRequest, always = false) {
    router.post(
        CalendarRequestController.approve.url(request.id),
        { always },
        {
            preserveScroll: true,
            onStart: () => (busy.value = request.id),
            onFinish: () => (busy.value = null),
        },
    );
}

const allBusy = ref(false);
// Many deletions at once look like an accident (CalendarBackend::MASS_DELETE).
const deletions = computed(
    () => props.requests.filter((r) => r.action === 'delete').length,
);

function all(approve: boolean) {
    const url = approve
        ? CalendarRequestController.approveAll.url()
        : CalendarRequestController.rejectAll.url();
    const options = {
        preserveScroll: true,
        onStart: () => (allBusy.value = true),
        onFinish: () => (allBusy.value = false),
    };
    if (approve) {
        router.post(url, {}, options);
    } else {
        router.delete(url, options);
    }
}

function reject(request: CalendarRequest) {
    router.delete(CalendarRequestController.reject.url(request.id), {
        preserveScroll: true,
        onStart: () => (busy.value = request.id),
        onFinish: () => (busy.value = null),
    });
}
</script>

<template>
    <section
        v-if="requests.length"
        class="mt-4 grid gap-2"
        aria-label="Anfragen vom Handy"
        data-calendar-requests
    >
        <div
            v-if="requests.length > 1"
            class="grid gap-3 rounded-xl border border-amber-500/50 bg-amber-500/10 p-4 text-sm"
            data-requests-all
        >
            <p>
                <strong>{{ requests.length }} Anfragen vom Handy.</strong>
                <template v-if="deletions > 5">
                    Darunter {{ deletions }} Löschungen auf einmal – das sieht
                    nach einem Versehen aus. Bitte prüfen, bevor du alle
                    erlaubst.
                </template>
            </p>
            <div class="flex flex-wrap gap-2">
                <Button
                    class="h-11 md:h-9"
                    :disabled="allBusy"
                    data-action="requests-approve-all"
                    @click="all(true)"
                    >Alle erlauben</Button
                >
                <Button
                    variant="outline"
                    class="h-11 md:h-9"
                    :disabled="allBusy"
                    data-action="requests-reject-all"
                    @click="all(false)"
                    >Alle ablehnen</Button
                >
            </div>
        </div>
        <article
            v-for="request in requests"
            :key="request.id"
            class="grid gap-3 rounded-xl border border-amber-500/50 bg-amber-500/10 p-4"
            :data-request="request.id"
        >
            <div class="flex items-start gap-3">
                <Smartphone
                    class="mt-0.5 size-5 shrink-0 text-amber-600 dark:text-amber-400"
                />
                <div class="min-w-0 text-sm">
                    <p>
                        <strong>{{ request.device ?? 'Dein Handy' }}</strong>
                        {{ verbs[request.action] }}:
                    </p>
                    <p class="truncate font-medium">
                        <Link
                            v-if="
                                request.note_id && request.action !== 'create'
                            "
                            :href="showNote(request.note_id)"
                            class="underline-offset-2 hover:underline"
                            >{{ request.title || 'Termin' }}</Link
                        >
                        <template v-else>{{
                            request.title || 'Termin'
                        }}</template>
                    </p>
                    <p
                        v-if="request.action !== 'delete' && when(request)"
                        class="text-muted-foreground"
                    >
                        {{ when(request) }}
                    </p>
                    <p
                        v-if="request.action === 'delete'"
                        class="text-xs text-muted-foreground"
                    >
                        Nur der Termin wird entfernt – die Notiz bleibt.
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button
                    class="h-11 md:h-9"
                    :disabled="busy === request.id"
                    data-action="request-approve"
                    @click="approve(request)"
                    >Erlauben</Button
                >
                <Button
                    variant="outline"
                    class="h-11 md:h-9"
                    :disabled="busy === request.id"
                    data-action="request-reject"
                    @click="reject(request)"
                    >Ablehnen</Button
                >
                <Button
                    variant="ghost"
                    class="h-11 md:h-9"
                    :disabled="busy === request.id"
                    data-action="request-always"
                    @click="approve(request, true)"
                    >Immer erlauben</Button
                >
            </div>
        </article>
    </section>
</template>

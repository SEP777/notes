<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Check, Copy, Smartphone } from '@lucide/vue';
import { ref } from 'vue';
import CalendarFeedController from '@/actions/App/Http/Controllers/CalendarFeedController';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { copyText } from '@/lib/clipboard';
import { sendJson } from '@/lib/http';

/**
 * Calendar subscription for the phone: a secret address per account (read
 * only). The server keeps only a hash, so the addresses are shown once,
 * right after they were made; a new address ends the old one.
 */
defineProps<{ since: string | null }>();

const urls = ref<{ termine: string; geburtstage: string } | null>(null);
const busy = ref(false);
const failed = ref(false);
const copied = ref<string | null>(null);

async function create() {
    busy.value = true;
    failed.value = false;
    try {
        urls.value = await sendJson(CalendarFeedController.store.url(), 'POST');
        router.reload({ only: ['subscription'] });
    } catch {
        failed.value = true;
    } finally {
        busy.value = false;
    }
}

async function end() {
    busy.value = true;
    try {
        await sendJson(CalendarFeedController.destroy.url(), 'DELETE');
        urls.value = null;
        router.reload({ only: ['subscription'] });
    } catch {
        failed.value = true;
    } finally {
        busy.value = false;
    }
}

async function copy(key: string, url: string) {
    if (await copyText(url)) {
        copied.value = key;
        setTimeout(() => (copied.value = null), 2000);
    }
}

const date = (iso: string) => new Date(iso).toLocaleDateString('de-DE');
</script>

<template>
    <Dialog @update:open="(open: boolean) => !open && (urls = null)">
        <DialogTrigger as-child>
            <Button
                variant="outline"
                class="h-11 md:h-9"
                data-action="calendar-subscribe"
            >
                <Smartphone class="size-4" /> Aufs Handy
            </Button>
        </DialogTrigger>
        <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Kalender aufs Handy</DialogTitle>
                <DialogDescription>
                    Eine geheime Adresse, die dein Handy abonniert. Es sieht
                    Titel, Zeit und Ort deiner Termine – nicht den Notiztext.
                    Änderungen holt es von selbst nach.
                </DialogDescription>
            </DialogHeader>

            <div v-if="urls" class="grid gap-3" data-feed-urls>
                <p class="text-sm font-medium">
                    Kopiere die Adressen jetzt – sie werden nur dieses eine Mal
                    angezeigt.
                </p>
                <div
                    v-for="(url, key) in urls"
                    :key="key"
                    class="grid gap-1 rounded-lg border p-3"
                >
                    <span class="text-sm font-semibold">{{
                        key === 'termine' ? 'Termine' : 'Geburtstage'
                    }}</span>
                    <div class="flex items-center gap-2">
                        <code
                            class="min-w-0 flex-1 truncate text-xs text-muted-foreground"
                            >{{ url }}</code
                        >
                        <Button
                            variant="outline"
                            size="sm"
                            class="h-11 shrink-0 md:h-9"
                            @click="copy(key, url)"
                        >
                            <Check v-if="copied === key" class="size-4" />
                            <Copy v-else class="size-4" />
                            {{ copied === key ? 'Kopiert' : 'Kopieren' }}
                        </Button>
                    </div>
                </div>
                <ul class="list-disc space-y-1 pl-5 text-sm">
                    <li>
                        <strong>Android</strong> (Google/Samsung Kalender,
                        kostenlos): <strong>calendar.google.com</strong> im
                        Browser öffnen (am Handy in Chrome über ⋮ →
                        „Desktopwebsite“), links bei „Weitere Kalender“ auf „+“
                        → „Per URL“, Adresse einfügen. Danach in der
                        Google-Kalender-App unter Einstellungen den Kalender
                        antippen und „Synchronisieren“ einschalten. Google holt
                        Änderungen nur alle paar Stunden ab.
                    </li>
                    <li>
                        <strong>iPhone</strong>: Einstellungen → Kalender →
                        Accounts → Account hinzufügen → Andere → Kalenderabo
                        hinzufügen, Adresse einfügen.
                    </li>
                </ul>
            </div>

            <div v-else class="grid gap-3 text-sm">
                <p v-if="since">
                    Das Abo ist aktiv seit {{ date(since) }}. Die Adresse kann
                    nicht noch einmal angezeigt werden – erzeuge bei Bedarf eine
                    neue (die alte funktioniert dann nicht mehr).
                </p>
                <p v-else>Noch kein Abo eingerichtet.</p>
            </div>

            <p v-if="failed" class="text-sm text-red-600 dark:text-red-400">
                Das hat nicht geklappt. Bitte versuche es noch einmal.
            </p>

            <div class="flex flex-wrap gap-2">
                <Button
                    class="h-11 md:h-9"
                    :disabled="busy"
                    data-action="feed-create"
                    @click="create"
                >
                    {{ since ? 'Neue Adresse erzeugen' : 'Adresse erzeugen' }}
                </Button>
                <Button
                    v-if="since"
                    variant="ghost"
                    class="h-11 text-red-600 md:h-9 dark:text-red-400"
                    :disabled="busy"
                    data-action="feed-end"
                    @click="end"
                >
                    Abo beenden
                </Button>
            </div>
        </DialogContent>
    </Dialog>
</template>

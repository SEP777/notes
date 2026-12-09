<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Check, Copy, Smartphone, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import DeviceController from '@/actions/App/Http/Controllers/Settings/DeviceController';
import CalendarSubscribe from '@/components/calendar/CalendarSubscribe.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { copyText } from '@/lib/clipboard';
import { formatLongDate } from '@/lib/date';
import { sendJson } from '@/lib/http';
import { deviceId } from '@/lib/remoteCommands';
import { show } from '@/routes/devices';

type Device = {
    id: number;
    name: string;
    created_at: string | null;
    last_used_at: string | null;
};

const props = defineProps<{
    davUrl: string;
    username: string;
    devices: Device[];
    write: boolean;
    autoApprove: boolean;
    /** Since when the calendar subscription exists (null = none). */
    subscription: string | null;
    /** Windows open right now (from their polling). */
    open: { id: string; name: string; label: string }[];
}>();

const thisDevice = deviceId();

const savingRights = ref(false);
function setRights(write: boolean, autoApprove: boolean) {
    router.patch(
        DeviceController.update.url(),
        { write, auto_approve: write && autoApprove },
        {
            preserveScroll: true,
            onStart: () => (savingRights.value = true),
            onFinish: () => (savingRights.value = false),
        },
    );
}

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Geräte (Kalender)', href: show() }],
    },
});

const name = ref('');
const busy = ref(false);
const error = ref<string | null>(null);
/** The new password: shown once, right after it was made. */
const created = ref<{ name: string; password: string } | null>(null);

async function create() {
    busy.value = true;
    error.value = null;
    try {
        const data = await sendJson<{ password: string }>(
            DeviceController.store.url(),
            'POST',
            { name: name.value },
        );
        created.value = { name: name.value, password: data.password };
        name.value = '';
        router.reload({ only: ['devices'] });
    } catch {
        error.value =
            'Das hat nicht geklappt. Gib einen Namen an (höchstens 60 Zeichen); es gehen höchstens 20 Geräte.';
    } finally {
        busy.value = false;
    }
}

const copied = ref<string | null>(null);
async function copy(key: string, value: string) {
    if (await copyText(value)) {
        copied.value = key;
        setTimeout(() => (copied.value = null), 1500);
        toast.success('Kopiert.');
    }
}

const removing = ref<Device | null>(null);
const removeOpen = ref(false);
function askRemove(device: Device) {
    removing.value = device;
    removeOpen.value = true;
}
function confirmRemove() {
    if (removing.value) {
        router.delete(DeviceController.destroy.url(removing.value.id), {
            preserveScroll: true,
            onSuccess: () => (removeOpen.value = false),
        });
    }
}
</script>

<template>
    <Head title="Geräte (Kalender)" />

    <div class="space-y-8">
        <Heading
            variant="small"
            title="Geräte (Kalender)"
            description="Verbinde den Kalender deines Handys direkt mit Notes (CalDAV, z. B. mit DAVx⁵). Jedes Gerät bekommt ein eigenes App-Passwort – dein Konto-Passwort bleibt geheim."
            help="kalender"
        />

        <section class="grid gap-2" data-open-devices>
            <h3 class="text-sm font-medium">Gerade offen</h3>
            <p class="text-sm text-muted-foreground">
                Wo Notes gerade offen ist. Per Sprache oder Claude steuerst du
                ein Gerät gezielt: „auf dem Handy öffne Garten, am PC die
                Galaxie“.
            </p>
            <ul class="grid gap-1">
                <li
                    v-for="d in open"
                    :key="d.id"
                    class="flex min-h-11 items-center gap-3 rounded-lg border px-3 py-2 text-sm"
                >
                    <Smartphone
                        class="size-4 shrink-0 text-amber-600 dark:text-amber-400"
                    />
                    <span class="font-medium">{{ d.name }}</span>
                    <span class="text-muted-foreground">{{ d.label }}</span>
                    <span
                        v-if="d.id === thisDevice"
                        class="ml-auto rounded bg-muted px-1.5 py-0.5 text-xs"
                        >dieses Gerät</span
                    >
                </li>
                <li
                    v-if="props.open.length === 0"
                    class="text-sm text-muted-foreground"
                >
                    Gerade kein Fenster erkannt – lade die Seite in ein paar
                    Sekunden neu.
                </li>
            </ul>
        </section>

        <section class="grid gap-2">
            <h3 class="text-sm font-medium">Kalender-Abo (nur lesen)</h3>
            <p class="text-sm text-muted-foreground">
                {{
                    subscription
                        ? 'Das Abo ist eingerichtet (z. B. im Google Kalender). Hier erzeugst du eine neue Adresse oder beendest es.'
                        : 'Ohne App: eine geheime Adresse, die z. B. der Google Kalender abonniert. Termine kommen nur von Notes zum Handy.'
                }}
            </p>
            <div>
                <CalendarSubscribe :since="subscription" />
            </div>
        </section>

        <section class="grid gap-3">
            <h3 class="text-sm font-medium">Zugangsdaten für die App</h3>
            <div
                v-for="row in [
                    { key: 'url', label: 'Server-Adresse', value: davUrl },
                    { key: 'user', label: 'Benutzername', value: username },
                ]"
                :key="row.key"
                class="grid gap-1"
            >
                <span class="text-xs text-muted-foreground">{{
                    row.label
                }}</span>
                <div class="flex items-center gap-2">
                    <code
                        class="min-w-0 flex-1 truncate rounded-lg border bg-muted/50 px-3 py-2.5 text-sm"
                        >{{ row.value }}</code
                    >
                    <Button
                        variant="outline"
                        size="icon"
                        class="size-11 shrink-0 md:size-10"
                        :aria-label="`${row.label} kopieren`"
                        @click="copy(row.key, row.value)"
                    >
                        <Check v-if="copied === row.key" class="size-4" />
                        <Copy v-else class="size-4" />
                    </Button>
                </div>
            </div>
            <p class="text-sm text-muted-foreground">
                Als Passwort trägst du in der App ein App-Passwort von unten
                ein.
            </p>
        </section>

        <section class="grid gap-3">
            <h3 class="text-sm font-medium">Was das Handy darf</h3>
            <p class="text-sm text-muted-foreground">
                Lesen darf das Handy immer. Termine anlegen, ändern und löschen
                schaltest du hier frei. Löscht das Handy viele Termine auf
                einmal, wartet das immer auf deine Bestätigung – so kann es nie
                aus Versehen den ganzen Kalender leeren. Geburtstage bleiben nur
                zum Lesen.
            </p>
            <div class="divide-y overflow-hidden rounded-xl border">
                <label
                    class="flex min-h-14 cursor-pointer items-start gap-3 px-4 py-3"
                >
                    <Checkbox
                        class="mt-0.5 size-5"
                        :model-value="props.write"
                        :disabled="savingRights"
                        data-setting="calendar-write"
                        @update:model-value="
                            (value) =>
                                setRights(value === true, props.autoApprove)
                        "
                    />
                    <span class="grid gap-0.5">
                        <span class="text-sm font-medium"
                            >Handy darf Termine ändern</span
                        >
                        <span class="text-xs text-muted-foreground"
                            >Neue Termine landen im Eingang. Jede Änderung
                            wartet, bis du sie im Kalender erlaubst. Löschen am
                            Handy nimmt nur den Termin weg – die Notiz
                            bleibt.</span
                        >
                    </span>
                </label>
                <label
                    class="flex min-h-14 items-start gap-3 px-4 py-3"
                    :class="props.write ? 'cursor-pointer' : 'opacity-50'"
                >
                    <Checkbox
                        class="mt-0.5 size-5"
                        :model-value="props.autoApprove"
                        :disabled="savingRights || !props.write"
                        data-setting="calendar-auto-approve"
                        @update:model-value="
                            (value) => setRights(true, value === true)
                        "
                    />
                    <span class="grid gap-0.5">
                        <span class="text-sm font-medium"
                            >Immer erlauben (ohne Rückfrage)</span
                        >
                        <span class="text-xs text-muted-foreground"
                            >Änderungen vom Handy gelten sofort. Die Grenze von
                            einem Termin pro Abgleich bleibt.</span
                        >
                    </span>
                </label>
            </div>
        </section>

        <section class="grid gap-3">
            <h3 class="text-sm font-medium">Neues Gerät</h3>
            <form class="flex flex-wrap gap-2" @submit.prevent="create">
                <Input
                    v-model="name"
                    class="h-11 min-w-0 flex-1 text-base md:h-10"
                    placeholder="z. B. Samsung-Handy"
                    maxlength="60"
                    aria-label="Name des Geräts"
                    required
                />
                <Button
                    type="submit"
                    class="h-11 md:h-10"
                    :disabled="busy || name.trim() === ''"
                    data-action="device-create"
                    >App-Passwort erzeugen</Button
                >
            </form>
            <p v-if="error" class="text-sm text-red-600 dark:text-red-400">
                {{ error }}
            </p>

            <div
                v-if="created"
                class="grid gap-2 rounded-xl border border-amber-500/50 bg-amber-500/10 p-4"
                data-app-password
            >
                <p class="text-sm font-medium">
                    App-Passwort für „{{ created.name }}“ – kopiere es jetzt, es
                    wird nur dieses eine Mal angezeigt:
                </p>
                <div class="flex items-center gap-2">
                    <code
                        class="min-w-0 flex-1 rounded-lg border bg-background px-3 py-2.5 font-mono text-base tracking-wide"
                        >{{ created.password }}</code
                    >
                    <Button
                        variant="outline"
                        size="icon"
                        class="size-11 shrink-0 md:size-10"
                        aria-label="App-Passwort kopieren"
                        @click="copy('password', created.password)"
                    >
                        <Check v-if="copied === 'password'" class="size-4" />
                        <Copy v-else class="size-4" />
                    </Button>
                </div>
            </div>
        </section>

        <section class="grid gap-2">
            <h3 class="text-sm font-medium">Verbundene Geräte</h3>
            <p
                v-if="devices.length === 0"
                class="text-sm text-muted-foreground"
            >
                Noch kein Gerät.
            </p>
            <ul class="grid gap-2">
                <li
                    v-for="device in devices"
                    :key="device.id"
                    class="flex items-center gap-3 rounded-xl border p-3"
                    :data-device="device.id"
                >
                    <Smartphone class="size-5 shrink-0 text-muted-foreground" />
                    <div class="min-w-0 flex-1 text-sm">
                        <p class="truncate font-medium">{{ device.name }}</p>
                        <p class="text-xs text-muted-foreground">
                            angelegt {{ formatLongDate(device.created_at) }} ·
                            {{
                                device.last_used_at
                                    ? `zuletzt ${formatLongDate(device.last_used_at)}`
                                    : 'noch nie benutzt'
                            }}
                        </p>
                    </div>
                    <Button
                        variant="ghost"
                        size="icon"
                        class="size-11 shrink-0 md:size-10"
                        :aria-label="`${device.name} entfernen`"
                        @click="askRemove(device)"
                    >
                        <Trash2 class="size-4" />
                    </Button>
                </li>
            </ul>
        </section>

        <ConfirmDialog
            v-model:open="removeOpen"
            title="Gerät entfernen?"
            :description="`„${removing?.name}“ kann sich danach nicht mehr mit Notes verbinden.`"
            confirm-label="Entfernen"
            @confirm="confirmRemove"
        />
    </div>
</template>

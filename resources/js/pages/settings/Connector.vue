<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Bot, Check, Copy, PlugZap, Unplug } from '@lucide/vue';
import { Checkbox } from '@/components/ui/checkbox';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import ConnectorController from '@/actions/App/Http/Controllers/Settings/ConnectorController';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { copyText } from '@/lib/clipboard';
import { formatLongDate } from '@/lib/date';
import { show } from '@/routes/connector';
import { show as showFolder } from '@/routes/folders';

type App = {
    id: string;
    name: string;
    connected_at: string | null;
    last_used_at: string | null;
};

const props = defineProps<{
    mcpUrl: string;
    apps: App[];
    permissions: { write: boolean; delete: boolean };
    claudeFolder: { id: number; path: string } | null;
}>();

const savingRights = ref(false);

function setRights(write: boolean, remove: boolean) {
    router.patch(
        ConnectorController.permissions.url(),
        { write, delete: write && remove },
        {
            preserveScroll: true,
            onStart: () => (savingRights.value = true),
            onFinish: () => (savingRights.value = false),
        },
    );
}

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Claude verbinden', href: show() }],
    },
});

const copied = ref(false);

async function copy(url: string) {
    if (await copyText(url)) {
        copied.value = true;
        setTimeout(() => (copied.value = false), 1500);
        toast.success('Adresse kopiert.');
    }
}

const disconnecting = ref<App | null>(null);
const busy = ref(false);

function disconnect() {
    if (!disconnecting.value) {
        return;
    }
    router.delete(ConnectorController.destroy.url(disconnecting.value.id), {
        preserveScroll: true,
        onStart: () => (busy.value = true),
        onFinish: () => {
            busy.value = false;
            disconnecting.value = null;
        },
    });
}
</script>

<template>
    <Head title="Claude verbinden" />

    <div class="space-y-8">
        <Heading
            variant="small"
            title="Claude verbinden"
            description="Claude kann deine Notizen lesen, auf Wunsch in deiner offenen App etwas zeigen und – wenn du es erlaubst – Notizen und Ordner anlegen, ändern und löschen."
            help="claude-connector"
        />

        <section class="grid gap-2">
            <h3 class="text-sm font-medium">Connector-Adresse</h3>
            <div class="flex items-center gap-2">
                <code
                    class="min-w-0 flex-1 truncate rounded-lg border bg-muted/50 px-3 py-2.5 text-sm"
                    >{{ mcpUrl }}</code
                >
                <Button
                    variant="outline"
                    size="icon"
                    class="size-11 shrink-0 md:size-10"
                    aria-label="Adresse kopieren"
                    title="Adresse kopieren"
                    @click="copy(mcpUrl)"
                >
                    <Check v-if="copied" class="text-green-600" />
                    <Copy v-else />
                </Button>
            </div>
        </section>

        <section class="grid gap-3">
            <h3 class="text-sm font-medium">So richtest du es ein</h3>
            <ol
                class="grid list-decimal gap-2 pl-5 text-sm text-muted-foreground marker:text-foreground"
            >
                <li>
                    In Claude die Connector-Einstellungen öffnen:
                    <a
                        href="https://claude.ai/customize/connectors"
                        target="_blank"
                        rel="noopener"
                        class="text-amber-700 underline underline-offset-4 dark:text-amber-400"
                        >claude.ai/customize/connectors</a
                    >.
                </li>
                <li>
                    Einen eigenen (benutzerdefinierten) Connector hinzufügen,
                    Name z. B. <strong class="text-foreground">Notes</strong>,
                    als URL die Adresse oben eintragen.
                </li>
                <li>
                    <strong class="text-foreground">Verbinden</strong> wählen.
                    Es öffnet sich Notes: anmelden (falls nötig) und
                    <strong class="text-foreground">Erlauben</strong> tippen.
                </li>
                <li>
                    Fertig. Frag Claude z. B. „Was steht in meinen Notizen zum
                    Ölwechsel?“
                </li>
            </ol>
        </section>

        <section class="grid gap-3">
            <h3 class="text-sm font-medium">Was Claude darf</h3>
            <p class="text-sm text-muted-foreground">
                Lesen und in deiner offenen App etwas öffnen oder zeigen darf
                Claude immer. Ändern und Löschen schaltest du hier frei; Claude
                fragt außerdem vor jeder Änderung nach.
            </p>
            <div class="divide-y overflow-hidden rounded-xl border">
                <label
                    class="flex min-h-14 cursor-pointer items-start gap-3 px-4 py-3"
                >
                    <Checkbox
                        class="mt-0.5 size-5"
                        :model-value="props.permissions.write"
                        :disabled="savingRights"
                        @update:model-value="
                            (value) =>
                                setRights(
                                    value === true,
                                    props.permissions.delete,
                                )
                        "
                    />
                    <span class="grid gap-0.5">
                        <span class="text-sm font-medium"
                            >Claude darf ändern</span
                        >
                        <span class="text-xs text-muted-foreground"
                            >Notizen und Ordner anlegen, Text ändern oder
                            ergänzen, umbenennen, verschieben, anheften.</span
                        >
                    </span>
                </label>
                <label
                    class="flex min-h-14 items-start gap-3 px-4 py-3"
                    :class="
                        props.permissions.write
                            ? 'cursor-pointer'
                            : 'opacity-50'
                    "
                >
                    <Checkbox
                        class="mt-0.5 size-5"
                        :model-value="props.permissions.delete"
                        :disabled="savingRights || !props.permissions.write"
                        @update:model-value="
                            (value) => setRights(true, value === true)
                        "
                    />
                    <span class="grid gap-0.5">
                        <span class="text-sm font-medium"
                            >Claude darf löschen</span
                        >
                        <span class="text-xs text-muted-foreground"
                            >Notizen endgültig löschen und Ordner löschen (deren
                            Inhalt wandert eine Ebene nach oben). Nur zusammen
                            mit „ändern“.</span
                        >
                    </span>
                </label>
            </div>
        </section>

        <section class="grid gap-3">
            <h3 class="text-sm font-medium">Claude-Ordner</h3>
            <p class="text-sm text-muted-foreground">
                Was in diesem Ordner steht, liest Claude in jedem Chat zuerst
                und hält sich daran – Regeln, was Begriffe bedeuten, Formate und
                was Claude über dich wissen soll. Du darfst ihn umbenennen und
                verschieben.
            </p>
            <Link
                v-if="claudeFolder"
                :href="showFolder(claudeFolder.id)"
                class="flex min-h-14 items-center gap-3 rounded-xl border px-4 py-3 text-sm font-medium hover:bg-muted"
            >
                <Bot class="size-5 shrink-0 text-amber-500" />
                <span class="min-w-0 truncate">{{ claudeFolder.path }}</span>
            </Link>
            <p
                v-else
                class="rounded-lg border border-dashed p-4 text-sm text-muted-foreground"
            >
                Entsteht, sobald Claude verbunden ist. Gibt es schon einen
                Ordner namens „Claude“, nimmt Notes diesen.
            </p>
        </section>

        <section class="grid gap-3">
            <h3 class="text-sm font-medium">Verbundene Anwendungen</h3>
            <p
                v-if="apps.length === 0"
                class="rounded-lg border border-dashed p-4 text-sm text-muted-foreground"
            >
                Noch keine. Sobald du Claude den Zugriff erlaubt hast, steht die
                Verbindung hier.
            </p>
            <ul v-else class="divide-y overflow-hidden rounded-xl border">
                <li
                    v-for="app in apps"
                    :key="app.id"
                    class="flex items-center gap-3 px-4 py-3"
                >
                    <PlugZap
                        class="size-5 shrink-0 text-amber-600 dark:text-amber-400"
                    />
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium">{{ app.name }}</p>
                        <p class="text-xs text-muted-foreground">
                            Verbunden seit
                            {{ formatLongDate(app.connected_at) }}
                            <template v-if="app.last_used_at">
                                · zuletzt aktiv
                                {{ formatLongDate(app.last_used_at) }}
                            </template>
                        </p>
                    </div>
                    <Button
                        variant="outline"
                        class="h-11 shrink-0 md:h-9"
                        @click="disconnecting = app"
                    >
                        <Unplug /> Trennen
                    </Button>
                </li>
            </ul>
        </section>
    </div>

    <ConfirmDialog
        :open="disconnecting !== null"
        :title="`„${disconnecting?.name}“ trennen?`"
        description="Die Anwendung verliert sofort den Zugriff auf deine Notizen. Du kannst sie später wieder verbinden."
        confirm-label="Trennen"
        :processing="busy"
        @update:open="(value: boolean) => !value && (disconnecting = null)"
        @confirm="disconnect"
    />
</template>

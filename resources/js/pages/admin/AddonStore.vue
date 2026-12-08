<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Download,
    ExternalLink,
    Puzzle,
    RefreshCw,
    Trash2,
    TriangleAlert,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import AddonStoreController from '@/actions/App/Http/Controllers/Admin/AddonStoreController';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { addonStore, system } from '@/routes/admin';

type StoreAddon = {
    /** Repository name after the prefix – what the buttons send. */
    key: string;
    /** "id" from its addon.json = folder in addons/ (null if unreadable). */
    id: string | null;
    folder: string | null;
    repo: string;
    description: string;
    url: string;
    updated_at: string | null;
    installed: boolean;
    name: string;
    version: string | null;
    error: string | null;
    enabled: boolean;
};

const props = defineProps<{
    owner: string;
    prefix: string;
    /** null = GitHub could not be reached. */
    addons: StoreAddon[] | null;
    pending: Array<{ action: 'install' | 'uninstall'; id: string }>;
    busy: boolean;
    last: {
        state?: 'running' | 'success' | 'failed';
        message?: string;
        finished_at?: string | null;
    };
}>();

const installed = computed(() =>
    (props.addons ?? []).filter((a) => a.installed),
);
const available = computed(() =>
    (props.addons ?? []).filter((a) => !a.installed),
);

function pendingAction(addon: StoreAddon) {
    return (
        props.pending.find((p) => p.id === addon.id || p.id === addon.folder)
            ?.action ?? null
    );
}

function fmt(iso: string): string {
    return new Date(iso).toLocaleString('de-DE', {
        dateStyle: 'short',
        timeStyle: 'short',
    });
}

function changed(addon: StoreAddon): string {
    return addon.updated_at
        ? new Date(addon.updated_at).toLocaleDateString('de-DE')
        : '–';
}

const sending = ref<string | null>(null);
const options = {
    preserveScroll: true,
    onFinish: () => (sending.value = null),
};

function install(addon: StoreAddon) {
    sending.value = addon.key;
    router.post(AddonStoreController.install.url(addon.key), {}, options);
}

const removing = ref<StoreAddon | null>(null);
const removeOpen = computed({
    get: () => removing.value !== null,
    set: (open: boolean) => {
        if (!open) {
            removing.value = null;
        }
    },
});

function confirmRemove() {
    const addon = removing.value;
    if (!addon) {
        return;
    }
    sending.value = addon.key;
    removing.value = null;
    router.delete(AddonStoreController.uninstall.url(addon.key), options);
}

// While the server works, look again every few seconds. Once the update puts
// Notes into maintenance mode, the reload shows its progress page instead.
let timer: number | undefined;
watch(
    () => props.busy,
    (busy) => {
        window.clearInterval(timer);
        if (busy) {
            timer = window.setInterval(
                () =>
                    router.reload({
                        only: ['busy', 'pending', 'addons', 'last'],
                    }),
                4000,
            );
        }
    },
    { immediate: true },
);
onBeforeUnmount(() => window.clearInterval(timer));

const refreshing = ref(false);
function refresh() {
    router.get(
        addonStore({ query: { neu: 1 } }).url,
        {},
        {
            preserveScroll: true,
            onStart: () => (refreshing.value = true),
            onFinish: () => (refreshing.value = false),
        },
    );
}
</script>

<template>
    <Head title="Addon-Store" />

    <div class="mx-auto grid w-full max-w-3xl gap-6 p-4">
        <Heading
            title="Addon-Store"
            help="administration"
            :description="`Alle Addons von GitHub (${owner}, Repositories ${prefix}…) – mit einem Tipp installieren oder entfernen.`"
        />

        <p class="-mt-6 text-sm text-muted-foreground">
            Installieren und Entfernen bringt Notes dabei auf den neuesten Stand
            (wie „Jetzt aktualisieren“); Notes ist dafür ein bis zwei Minuten im
            Wartungsmodus. Ein installiertes Addon schaltest du danach unter
            <Link
                :href="system()"
                class="font-medium text-foreground underline underline-offset-4"
                >System → Erweiterungen</Link
            >
            ein.
        </p>

        <div
            v-if="busy"
            class="flex items-center gap-3 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm dark:border-amber-700 dark:bg-amber-950/40"
            role="status"
            data-busy
        >
            <Spinner class="size-5 shrink-0 text-amber-600" />
            <span
                >Der Server arbeitet gerade. Diese Seite aktualisiert sich von
                selbst.</span
            >
        </div>

        <p
            v-if="!busy && last.state && last.state !== 'running'"
            class="rounded-xl border p-4 text-sm"
            :class="
                last.state === 'failed'
                    ? 'border-red-300 bg-red-50 text-red-800 dark:border-red-800 dark:bg-red-950/40 dark:text-red-300'
                    : 'text-muted-foreground'
            "
            data-last
        >
            <span class="font-semibold"
                >Letzter Server-Auftrag
                {{ last.state === 'failed' ? 'fehlgeschlagen' : 'erledigt'
                }}{{
                    last.finished_at ? ` (${fmt(last.finished_at)})` : ''
                }}:</span
            >
            {{ last.message }}
            <Link
                v-if="last.state === 'failed'"
                :href="system()"
                class="font-medium underline underline-offset-4"
                >Protokoll unter System</Link
            >
        </p>

        <div
            v-if="addons === null"
            class="grid gap-3 rounded-xl border p-4 text-sm"
            data-offline
        >
            <p class="flex items-center gap-2 font-semibold">
                <TriangleAlert class="size-5 text-amber-600" />
                GitHub ist gerade nicht erreichbar.
            </p>
            <p class="text-muted-foreground">
                Installierte Addons laufen weiter. Versuche es gleich noch
                einmal.
            </p>
        </div>

        <p
            v-else-if="addons.length === 0"
            class="rounded-xl border p-4 text-sm text-muted-foreground"
        >
            Im Store gibt es noch keine Addons. Ein Addon erscheint hier, sobald
            es bei {{ owner }} ein öffentliches Repository
            <code class="rounded bg-muted px-1">{{ prefix }}&lt;id&gt;</code>
            gibt.
        </p>

        <template v-else>
            <section
                v-for="group in [
                    { key: 'installed', title: 'Installiert', list: installed },
                    { key: 'available', title: 'Verfügbar', list: available },
                ]"
                :key="group.key"
                class="grid gap-3"
                :data-group="group.key"
            >
                <h2 class="text-sm font-semibold">
                    {{ group.title }}
                    <span class="font-normal text-muted-foreground"
                        >({{ group.list.length }})</span
                    >
                </h2>
                <p
                    v-if="group.list.length === 0"
                    class="text-sm text-muted-foreground"
                >
                    {{
                        group.key === 'installed'
                            ? 'Noch keins installiert.'
                            : 'Alle Addons sind installiert.'
                    }}
                </p>

                <article
                    v-for="addon in group.list"
                    :key="addon.key"
                    class="flex flex-col gap-4 rounded-xl border p-4 sm:flex-row sm:items-start"
                    :data-addon="addon.key"
                >
                    <div
                        class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-400"
                    >
                        <Puzzle class="size-5" />
                    </div>

                    <div class="grid min-w-0 flex-1 gap-1 text-sm">
                        <p class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold">{{ addon.name }}</span>
                            <span
                                v-if="addon.version"
                                class="rounded bg-muted px-1.5 py-0.5 text-xs text-muted-foreground"
                                >{{ addon.version }}</span
                            >
                            <span
                                v-if="addon.error"
                                class="rounded bg-red-100 px-1.5 py-0.5 text-xs text-red-700 dark:bg-red-950 dark:text-red-400"
                                >Fehler</span
                            >
                            <span
                                v-else-if="addon.installed"
                                class="rounded px-1.5 py-0.5 text-xs"
                                :class="
                                    addon.enabled
                                        ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-400'
                                        : 'bg-muted text-muted-foreground'
                                "
                                >{{
                                    addon.enabled
                                        ? 'Eingeschaltet'
                                        : 'Ausgeschaltet'
                                }}</span
                            >
                        </p>
                        <p v-if="addon.description">{{ addon.description }}</p>
                        <p
                            v-if="addon.error"
                            class="text-red-700 dark:text-red-400"
                        >
                            {{ addon.error }}
                        </p>
                        <p
                            class="flex flex-wrap items-center gap-x-2 text-xs text-muted-foreground"
                        >
                            <span>{{ addon.repo }}</span>
                            <span aria-hidden="true">·</span>
                            <span>geändert {{ changed(addon) }}</span>
                            <span aria-hidden="true">·</span>
                            <a
                                :href="addon.url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-11 items-center gap-1 underline underline-offset-4 sm:min-h-0"
                                >GitHub
                                <ExternalLink class="size-3" />
                                <span class="sr-only"
                                    >(öffnet in neuem Tab)</span
                                ></a
                            >
                        </p>
                    </div>

                    <Button
                        v-if="pendingAction(addon) || sending === addon.key"
                        variant="outline"
                        class="min-h-11 sm:w-44"
                        disabled
                    >
                        <Spinner />
                        {{
                            (pendingAction(addon) ??
                                (addon.installed ? 'uninstall' : 'install')) ===
                            'install'
                                ? 'Wird installiert …'
                                : 'Wird entfernt …'
                        }}
                    </Button>
                    <Button
                        v-else-if="addon.installed"
                        variant="outline"
                        class="min-h-11 sm:w-44"
                        :disabled="busy"
                        data-action="uninstall"
                        @click="removing = addon"
                    >
                        <Trash2 />
                        Deinstallieren
                    </Button>
                    <Button
                        v-else
                        class="min-h-11 sm:w-44"
                        :disabled="busy || !!addon.error"
                        data-action="install"
                        @click="install(addon)"
                    >
                        <Download />
                        Installieren
                    </Button>
                </article>
            </section>
        </template>

        <Button
            v-if="addons !== null"
            variant="ghost"
            class="min-h-11 justify-self-start"
            :disabled="refreshing"
            data-action="refresh"
            @click="refresh"
        >
            <RefreshCw :class="{ 'animate-spin': refreshing }" />
            Liste von GitHub neu laden
        </Button>
        <Button
            v-else
            variant="outline"
            class="min-h-11 justify-self-start"
            :disabled="refreshing"
            @click="refresh"
        >
            <RefreshCw :class="{ 'animate-spin': refreshing }" />
            Erneut versuchen
        </Button>

        <ConfirmDialog
            v-model:open="removeOpen"
            title="Addon deinstallieren?"
            :description="
                removing
                    ? `„${removing.name}“ wird ausgeschaltet und vom Server entfernt. Seine Daten bleiben in der Datenbank und sind nach einer neuen Installation wieder da.`
                    : ''
            "
            confirm-label="Deinstallieren"
            @confirm="confirmRemove"
        />
    </div>
</template>

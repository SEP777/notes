<script setup lang="ts">
import { Form, Head, Link, router } from '@inertiajs/vue3';
import {
    BookOpen,
    Download,
    Mail,
    RefreshCw,
    Shapes,
    Users,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import SystemController from '@/actions/App/Http/Controllers/Admin/SystemController';
import AddonAccessDialog from '@/components/admin/AddonAccessDialog.vue';
import type { Account } from '@/components/admin/AddonAccessDialog.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { addonStore, newsletter, system, types, users } from '@/routes/admin';
import { show as helpChapter } from '@/routes/help';
import { status as systemStatus } from '@/routes/admin/system';

interface UpdateStatus {
    state?: 'queued' | 'running' | 'success' | 'failed';
    started_at?: string;
    finished_at?: string;
    from?: string;
    to?: string;
    message?: string;
}

interface AddonInfo {
    id: string;
    name: string;
    description: string;
    version: string | null;
    enabled: boolean;
    per_user: boolean;
    permissions: string[];
    error: string | null;
    installed: boolean;
    access: 'all' | 'some';
    forced: boolean;
    forced_theme: string | null;
    users: number[];
    themes: { id: string; name: string }[];
}

interface Payload {
    version: {
        commit?: string;
        date?: string;
        subject?: string;
        branch?: string;
    };
    update: {
        pending: boolean;
        status: UpdateStatus;
        log: string;
        progress: {
            running: boolean;
            step: number;
            total: number;
            label: string;
        };
    };
    registration: boolean;
    demo: boolean;
    addons: AddonInfo[];
    accounts: Account[];
    environment: string;
    php: string;
    laravel: string;
}

const props = defineProps<Payload>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'System', href: system() }] },
});

const data = ref<Payload>({ ...props });
// Fresh props arrive after the update request redirects back here.
watch(
    () => [props.update, props.registration, props.demo, props.addons],
    () => (data.value = { ...props }),
);
const busy = computed(
    () =>
        data.value.update.pending ||
        data.value.update.status.state === 'running',
);

const percent = computed(() => {
    const { step, total } = data.value.update.progress;

    return Math.min(100, Math.round((step / total) * 100));
});

const savingRegistration = ref(false);
const savingDemo = ref(false);

const accessFor = ref<AddonInfo | null>(null);
const accessOpen = ref(false);
function openAccess(addon: AddonInfo) {
    accessFor.value = addon;
    accessOpen.value = true;
}

function accessSummary(addon: AddonInfo): string {
    const parts = [
        addon.access === 'some'
            ? `Nur ${addon.users.length} ausgewählte ${addon.users.length === 1 ? 'Konto' : 'Konten'}`
            : 'Alle Konten',
    ];
    if (addon.forced) {
        parts.push('erzwungen');
    }
    const theme = addon.themes.find((t) => t.id === addon.forced_theme);
    if (theme) {
        parts.push(`Theme „${theme.name}“ festgelegt`);
    }

    return parts.join(' · ');
}
const savingAddon = ref<string | null>(null);

function setAddon(addon: AddonInfo, enabled: boolean) {
    router.patch(
        SystemController.addon.url(addon.id),
        { enabled },
        {
            preserveScroll: true,
            onStart: () => (savingAddon.value = addon.id),
            onFinish: () => (savingAddon.value = null),
        },
    );
}

function setRegistration(open: boolean) {
    router.patch(
        SystemController.registration.url(),
        { open },
        {
            preserveScroll: true,
            onStart: () => (savingRegistration.value = true),
            onFinish: () => (savingRegistration.value = false),
        },
    );
}

function setDemo(open: boolean) {
    router.patch(
        SystemController.demo.url(),
        { open },
        {
            preserveScroll: true,
            onStart: () => (savingDemo.value = true),
            onFinish: () => (savingDemo.value = false),
        },
    );
}

let timer: ReturnType<typeof setInterval> | undefined;

async function poll() {
    const res = await fetch(systemStatus().url, {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    });
    if (res.ok) {
        data.value = (await res.json()) as Payload;
    }
}

onMounted(() => {
    timer = setInterval(() => {
        if (busy.value) {
            void poll();
        }
    }, 3000);
});
onBeforeUnmount(() => clearInterval(timer));

const stateLabel: Record<string, string> = {
    queued: 'wartet',
    running: 'läuft …',
    success: 'erfolgreich',
    failed: 'fehlgeschlagen',
};

const fmt = (iso?: string) =>
    iso
        ? new Date(iso).toLocaleString('de-DE', {
              dateStyle: 'short',
              timeStyle: 'medium',
          })
        : '–';
</script>

<template>
    <Head title="System" />

    <div class="mx-auto grid w-full max-w-3xl gap-6 p-4">
        <Heading
            title="System & Updates"
            help="administration"
            description="Holt den aktuellen Stand von main aus GitHub, baut das Frontend neu und migriert die Datenbank."
        />

        <section class="grid gap-2 rounded-xl border p-4 text-sm">
            <h2 class="font-semibold">Installierte Version</h2>
            <p v-if="data.version.commit">
                <code class="rounded bg-muted px-1.5 py-0.5">{{
                    data.version.commit.slice(0, 10)
                }}</code>
                {{ data.version.subject }}
                <span class="text-muted-foreground"
                    >· {{ fmt(data.version.date) }}</span
                >
            </p>
            <p v-else class="text-muted-foreground">
                Unbekannt (noch kein Update über den Server gelaufen).
            </p>
            <p class="text-muted-foreground">
                PHP {{ data.php }} · Laravel {{ data.laravel }} ·
                {{ data.environment }}
            </p>
        </section>

        <Link
            :href="helpChapter('architektur')"
            class="flex min-h-11 items-center gap-3 rounded-xl border p-4 text-sm hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        >
            <BookOpen
                class="size-5 shrink-0 text-amber-600 dark:text-amber-400"
            />
            <span class="grid gap-0.5">
                <span class="font-semibold">System-Architektur</span>
                <span class="text-muted-foreground"
                    >Wie Notes unter der Haube funktioniert</span
                >
            </span>
        </Link>

        <Link
            :href="types()"
            class="flex min-h-11 items-center gap-3 rounded-xl border p-4 text-sm hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            data-link="types"
        >
            <Shapes
                class="size-5 shrink-0 text-amber-600 dark:text-amber-400"
            />
            <span class="grid gap-0.5">
                <span class="font-semibold">Notiz-Typen</span>
                <span class="text-muted-foreground"
                    >Systemtypen freigeben, eingebaute Typen um Felder
                    ergänzen</span
                >
            </span>
        </Link>

        <Link
            :href="users()"
            class="flex min-h-11 items-center gap-3 rounded-xl border p-4 text-sm hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            data-link="users"
        >
            <Users class="size-5 shrink-0 text-amber-600 dark:text-amber-400" />
            <span class="grid gap-0.5">
                <span class="font-semibold">Benutzer</span>
                <span class="text-muted-foreground"
                    >Konten ansehen, bestätigen, Admin-Rechte, löschen</span
                >
            </span>
        </Link>

        <Link
            :href="newsletter()"
            class="flex min-h-11 items-center gap-3 rounded-xl border p-4 text-sm hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            data-link="newsletter"
        >
            <Mail class="size-5 shrink-0 text-amber-600 dark:text-amber-400" />
            <span class="grid gap-0.5">
                <span class="font-semibold">E-Mail &amp; Newsletter</span>
                <span class="text-muted-foreground"
                    >Mailversand, Bestätigungs-Mails, Update-Newsletter</span
                >
            </span>
        </Link>

        <section class="grid gap-3 rounded-xl border p-4">
            <h2 class="text-sm font-semibold">Registrierung</h2>
            <label class="flex min-h-11 cursor-pointer items-start gap-3">
                <Checkbox
                    class="mt-0.5 size-5"
                    data-action="registration"
                    :model-value="data.registration"
                    :disabled="savingRegistration"
                    @update:model-value="
                        (value) => setRegistration(value === true)
                    "
                />
                <span class="grid gap-0.5">
                    <span class="text-sm font-medium"
                        >Neue Konten erlauben</span
                    >
                    <span class="text-xs text-muted-foreground"
                        >Ist das aus, kann sich niemand neu registrieren.
                        Bestehende Konten bleiben, wie sie sind.</span
                    >
                </span>
            </label>
            <label class="flex min-h-11 cursor-pointer items-start gap-3">
                <Checkbox
                    class="mt-0.5 size-5"
                    data-action="demo"
                    :model-value="data.demo"
                    :disabled="savingDemo"
                    @update:model-value="(value) => setDemo(value === true)"
                />
                <span class="grid gap-0.5">
                    <span class="text-sm font-medium">Demo für Gäste</span>
                    <span class="text-xs text-muted-foreground"
                        >„Demo ausprobieren“ auf der Startseite: Jeder Gast
                        bekommt ein eigenes Konto mit Beispieldaten, das nach 24
                        Stunden gelöscht wird. Claude, Geräte und
                        Konto-Einstellungen sind dort gesperrt.</span
                    >
                </span>
            </label>
        </section>

        <section class="grid gap-3 rounded-xl border p-4" data-addons>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-semibold">Erweiterungen (Addons)</h2>
                <Button
                    as-child
                    variant="outline"
                    class="min-h-11"
                    data-link="addon-store"
                >
                    <Link :href="addonStore()">
                        <Download />
                        Addon-Store
                    </Link>
                </Button>
            </div>
            <p class="text-xs text-muted-foreground">
                Addons liegen auf dem Server im Ordner
                <code class="rounded bg-muted px-1">addons/</code>. Sie laufen
                mit allen Rechten der App – nur einschalten, was aus sicherer
                Quelle stammt. Beim Einschalten werden ihre Tabellen angelegt;
                Ausschalten lässt die Daten stehen.
            </p>
            <p
                v-if="data.addons.length === 0"
                class="text-sm text-muted-foreground"
            >
                Keine Addons gefunden.
            </p>
            <div
                v-for="addon in data.addons"
                :key="addon.id"
                class="flex flex-wrap items-start gap-2"
                :data-addon="addon.id"
            >
                <label
                    class="flex min-h-11 flex-1 items-start gap-3"
                    :class="addon.error ? 'opacity-70' : 'cursor-pointer'"
                >
                    <Checkbox
                        class="mt-0.5 size-5"
                        :model-value="addon.enabled"
                        :disabled="savingAddon === addon.id || !!addon.error"
                        @update:model-value="
                            (value) => setAddon(addon, value === true)
                        "
                    />
                    <span class="grid gap-0.5">
                        <span class="text-sm font-medium"
                            >{{ addon.name }}
                            <span
                                v-if="addon.version"
                                class="font-normal text-muted-foreground"
                                >{{ addon.version }}</span
                            ></span
                        >
                        <span
                            v-if="addon.error"
                            class="text-xs text-red-600 dark:text-red-400"
                            >{{ addon.error }}</span
                        >
                        <template v-else>
                            <span
                                v-if="addon.description"
                                class="text-xs text-muted-foreground"
                                >{{ addon.description }}</span
                            >
                            <span
                                v-if="addon.permissions.length"
                                class="text-xs text-muted-foreground"
                                >Darf: {{ addon.permissions.join(', ') }}</span
                            >
                            <span class="text-xs text-muted-foreground">{{
                                addon.per_user
                                    ? 'Jeder Nutzer schaltet es unter Einstellungen → Erweiterungen selbst ein.'
                                    : 'Gilt für alle Nutzer.'
                            }}</span>
                            <span
                                v-if="addon.installed"
                                class="text-xs text-muted-foreground"
                                data-access-summary
                                >Freigabe: {{ accessSummary(addon) }}</span
                            >
                        </template>
                    </span>
                </label>
                <Button
                    v-if="addon.installed && !addon.error"
                    variant="outline"
                    class="min-h-11"
                    data-action="addon-access"
                    @click="openAccess(addon)"
                    >Freigabe …</Button
                >
            </div>
        </section>

        <AddonAccessDialog
            v-model:open="accessOpen"
            :addon="accessFor"
            :accounts="data.accounts"
        />

        <section class="grid gap-3 rounded-xl border p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="text-sm">
                    <p class="font-semibold">Letztes Update</p>
                    <p v-if="data.update.pending" class="text-muted-foreground">
                        Angefordert, startet gleich …
                    </p>
                    <p v-else-if="data.update.status.state">
                        <span
                            :class="{
                                'text-green-600':
                                    data.update.status.state === 'success',
                                'text-red-600':
                                    data.update.status.state === 'failed',
                            }"
                            >{{ stateLabel[data.update.status.state] }}</span
                        >
                        <span class="text-muted-foreground">
                            · gestartet {{ fmt(data.update.status.started_at) }}
                            <template v-if="data.update.status.finished_at">
                                · fertig
                                {{ fmt(data.update.status.finished_at) }}
                            </template>
                        </span>
                    </p>
                    <p v-else class="text-muted-foreground">Noch keins.</p>
                    <p
                        v-if="data.update.status.message"
                        class="text-muted-foreground"
                    >
                        {{ data.update.status.message }}
                    </p>
                </div>
                <Form
                    v-bind="SystemController.update.form()"
                    v-slot="{ processing }"
                >
                    <Button
                        type="submit"
                        :disabled="processing || busy"
                        data-action="update"
                    >
                        <RefreshCw :class="busy ? 'animate-spin' : ''" />
                        {{ busy ? 'Update läuft …' : 'Jetzt aktualisieren' }}
                    </Button>
                </Form>
            </div>
            <div v-if="data.update.progress.running" class="grid gap-1.5">
                <div
                    class="h-2.5 overflow-hidden rounded-full bg-muted"
                    role="progressbar"
                    aria-label="Fortschritt des Updates"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    :aria-valuenow="percent"
                >
                    <div
                        class="h-full rounded-full bg-amber-500 transition-[width] duration-500 motion-reduce:transition-none"
                        :style="{ width: `${percent}%` }"
                    />
                </div>
                <p class="text-sm text-muted-foreground" aria-live="polite">
                    Schritt {{ data.update.progress.step }} von
                    {{ data.update.progress.total
                    }}<template v-if="data.update.progress.label"
                        >: {{ data.update.progress.label }}</template
                    >
                </p>
            </div>
            <p class="text-xs text-muted-foreground">
                Während des Updates ist Notes kurz im Wartungsmodus (meist unter
                einer Minute). Deine Notizen bleiben erhalten.
            </p>
            <pre
                v-if="data.update.log"
                class="max-h-96 overflow-auto rounded-lg bg-slate-950 p-3 text-xs text-slate-100"
                >{{ data.update.log }}</pre>
        </section>
    </div>
</template>

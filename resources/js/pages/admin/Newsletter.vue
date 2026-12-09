<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { computed, ref } from 'vue';
import NewsletterController from '@/actions/App/Http/Controllers/Admin/NewsletterController';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { newsletter as newsletterRoute, system } from '@/routes/admin';

interface Item {
    step: number;
    title: string;
    text: string;
    /** Only admin accounts get it. */
    admin: boolean;
}

interface Account {
    id: number;
    name: string;
    email: string;
    newsletter: boolean;
    verified: boolean;
}

type SettingKey = 'mail_enabled' | 'verification_mail' | 'newsletter_auto';

const props = defineProps<{
    settings: Record<SettingKey, boolean>;
    items: Item[];
    lastStep: number;
    sentAt: string | null;
    recipients: number;
    me: string | null;
    accounts: Account[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'System', href: system() },
            { title: 'E-Mail & Newsletter', href: newsletterRoute() },
        ],
    },
});

const switches: { key: SettingKey; title: string; text: string }[] = [
    {
        key: 'mail_enabled',
        title: 'E-Mails verschicken',
        text: 'Aus = Notes verschickt gar keine Mails mehr (auch keine Passwort-Links).',
    },
    {
        key: 'verification_mail',
        title: 'Bestätigungs-Mail bei neuen Konten',
        text: 'Aus = neue Konten gelten sofort als bestätigt.',
    },
    {
        key: 'newsletter_auto',
        title: 'Newsletter jede Woche von selbst',
        text: 'Montags um 9 Uhr, nur wenn es seit dem letzten etwas Neues gibt.',
    },
];

const busy = ref(false);
const options = {
    preserveScroll: true,
    onStart: () => (busy.value = true),
    onFinish: () => (busy.value = false),
};

const setSetting = (key: SettingKey, on: boolean) =>
    router.patch(NewsletterController.settings.url(), { key, on }, options);
const setAccount = (a: Account, on: boolean) =>
    router.patch(
        NewsletterController.account.url(a.id),
        { newsletter: on },
        options,
    );

const sendOpen = ref(false);
function send() {
    router.post(
        NewsletterController.send.url(),
        {},
        { ...options, onSuccess: () => (sendOpen.value = false) },
    );
}

const query = ref('');
const shown = computed(() => {
    const q = query.value.trim().toLowerCase();

    return q
        ? props.accounts.filter(
              (a) =>
                  a.name.toLowerCase().includes(q) ||
                  a.email.toLowerCase().includes(q),
          )
        : props.accounts;
});

const sentAtText = computed(() =>
    props.sentAt
        ? new Date(props.sentAt).toLocaleString('de-DE', {
              dateStyle: 'medium',
              timeStyle: 'short',
          })
        : null,
);
</script>

<template>
    <Head title="E-Mail & Newsletter" />

    <div class="mx-auto grid w-full max-w-3xl gap-6 p-4">
        <Heading
            title="E-Mail & Newsletter"
            help="administration"
            description="Was Notes per Mail verschickt – und der Newsletter über neue Funktionen."
        />

        <section class="grid gap-1 rounded-xl border p-2">
            <label
                v-for="s in switches"
                :key="s.key"
                class="flex min-h-14 cursor-pointer items-start gap-3 rounded-lg px-2 py-3"
                :data-setting="s.key"
            >
                <Checkbox
                    class="mt-0.5 size-5"
                    :model-value="settings[s.key]"
                    :disabled="busy"
                    @update:model-value="
                        (value) => setSetting(s.key, value === true)
                    "
                />
                <span class="grid gap-0.5">
                    <span class="text-sm font-medium">{{ s.title }}</span>
                    <span class="text-xs text-muted-foreground">{{
                        s.text
                    }}</span>
                </span>
            </label>
        </section>

        <section class="grid gap-3 rounded-xl border p-4" data-pending>
            <h2 class="text-sm font-semibold">Nächster Newsletter</h2>
            <p class="text-sm text-muted-foreground">
                <template v-if="sentAtText"
                    >Zuletzt verschickt am {{ sentAtText }} (bis Step
                    {{ lastStep }}).</template
                >
                <template v-else
                    >Noch keiner verschickt – neu ist alles nach Step
                    {{ lastStep }}.</template
                >
                Geht an {{ recipients }}
                {{ recipients === 1 ? 'Konto' : 'Konten' }}.
            </p>
            <p v-if="items.length === 0" class="text-sm">
                Seit dem letzten Newsletter ist nichts Neues fertig geworden.
            </p>
            <ul v-else class="grid gap-2">
                <li
                    v-for="item in items"
                    :key="item.step"
                    class="rounded-lg bg-muted/50 p-3 text-sm"
                >
                    <p class="flex flex-wrap items-center gap-2 font-medium">
                        {{ item.title }}
                        <span
                            v-if="item.admin"
                            class="rounded bg-amber-100 px-1.5 py-0.5 text-xs font-normal text-amber-900 dark:bg-amber-900/40 dark:text-amber-100"
                            >nur Admins</span
                        >
                    </p>
                    <p class="text-muted-foreground">{{ item.text }}</p>
                </li>
            </ul>
            <div class="flex flex-wrap gap-2">
                <Button as-child variant="outline" class="min-h-11">
                    <a
                        :href="NewsletterController.preview.url()"
                        target="_blank"
                        rel="noopener"
                        >Vorschau</a
                    >
                </Button>
                <Button
                    class="min-h-11"
                    :disabled="
                        busy || items.length === 0 || !settings.mail_enabled
                    "
                    data-send
                    @click="sendOpen = true"
                    >Jetzt verschicken</Button
                >
            </div>
        </section>

        <section class="grid gap-3 rounded-xl border p-4">
            <h2 class="text-sm font-semibold">Testversand</h2>
            <Form
                v-bind="NewsletterController.test.form()"
                class="grid gap-2"
                :options="{ preserveScroll: true }"
                v-slot="{ errors, processing }"
            >
                <label for="test-emails" class="text-sm text-muted-foreground"
                    >An bis zu 5 Adressen (mit Komma getrennt), zählt nicht als
                    Versand.</label
                >
                <div class="flex flex-wrap gap-2">
                    <Input
                        id="test-emails"
                        name="emails"
                        :default-value="me ?? ''"
                        class="h-11 min-w-0 flex-1 text-base"
                        autocomplete="off"
                    />
                    <Button
                        type="submit"
                        variant="outline"
                        class="min-h-11"
                        :disabled="processing"
                        >Test senden</Button
                    >
                </div>
                <InputError :message="errors.emails ?? errors['emails.0']" />
            </Form>
        </section>

        <section class="grid gap-3">
            <h2 class="text-sm font-semibold">Wer ihn bekommt</h2>
            <label class="relative block">
                <span class="sr-only">Konten suchen</span>
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="query"
                    type="search"
                    placeholder="Name oder E-Mail suchen"
                    class="h-11 pl-9 text-base"
                />
            </label>
            <ul class="grid gap-1 rounded-xl border p-2">
                <li v-for="a in shown" :key="a.id">
                    <label
                        class="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg px-2 py-2"
                        :data-account="a.id"
                    >
                        <Checkbox
                            class="size-5"
                            :model-value="a.newsletter"
                            :disabled="busy"
                            @update:model-value="
                                (value) => setAccount(a, value === true)
                            "
                        />
                        <span class="grid min-w-0 text-sm">
                            <span class="truncate font-medium">{{
                                a.name
                            }}</span>
                            <span class="truncate text-xs text-muted-foreground"
                                >{{ a.email
                                }}<template v-if="!a.verified">
                                    · nicht bestätigt, bekommt nichts</template
                                ></span
                            >
                        </span>
                    </label>
                </li>
                <li
                    v-if="shown.length === 0"
                    class="px-2 py-3 text-sm text-muted-foreground"
                >
                    Keine Konten gefunden.
                </li>
            </ul>
        </section>
    </div>

    <ConfirmDialog
        v-model:open="sendOpen"
        title="Newsletter verschicken?"
        :description="`${items.length} ${items.length === 1 ? 'Neuerung geht' : 'Neuerungen gehen'} an ${recipients} ${recipients === 1 ? 'Konto' : 'Konten'}.`"
        confirm-label="Verschicken"
        :processing="busy"
        @confirm="send"
    />
</template>

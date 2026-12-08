<script setup lang="ts">
import { Check, Copy } from '@lucide/vue';
import { ref } from 'vue';
import NoteReadLinkController from '@/actions/App/Http/Controllers/Notes/NoteReadLinkController';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { copyText } from '@/lib/clipboard';
import { sendJson } from '@/lib/http';

/**
 * Read-aloud link: a secret address that returns this note as plain text, for
 * phone automations (MacroDroid, Kurzbefehle). The server keeps only a hash, so
 * the address is shown once; a new one ends the old.
 */
const open = defineModel<boolean>('open', { required: true });
const props = defineProps<{ noteId: number; since: string | null }>();

// Kept locally: reloading the note prop could disturb unsaved editor text.
const since = ref(props.since);
const url = ref<string | null>(null);
const busy = ref(false);
const failed = ref(false);
const copied = ref(false);

async function run(action: () => Promise<void>) {
    busy.value = true;
    failed.value = false;
    try {
        await action();
    } catch {
        failed.value = true;
    } finally {
        busy.value = false;
    }
}

const create = () =>
    run(async () => {
        url.value = (
            await sendJson<{ url: string }>(
                NoteReadLinkController.store.url(props.noteId),
                'POST',
            )
        ).url;
        since.value = new Date().toISOString();
    });

const end = () =>
    run(async () => {
        await sendJson(
            NoteReadLinkController.destroy.url(props.noteId),
            'DELETE',
        );
        url.value = null;
        since.value = null;
    });

async function copy() {
    if (url.value && (await copyText(url.value))) {
        copied.value = true;
        setTimeout(() => (copied.value = false), 2000);
    }
}

const date = (iso: string) => new Date(iso).toLocaleDateString('de-DE');
</script>

<template>
    <Dialog
        v-model:open="open"
        @update:open="(o: boolean) => !o && (url = null)"
    >
        <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Vorlese-Link</DialogTitle>
                <DialogDescription>
                    Eine geheime Adresse, die diese Notiz als reinen Text
                    liefert – ohne Anmeldung. Damit kann dein Handy sie
                    vorlesen, z. B. per MacroDroid oder Kurzbefehl. Wer die
                    Adresse kennt, kann die Notiz lesen.
                </DialogDescription>
            </DialogHeader>

            <div v-if="url" class="grid gap-2" data-read-link>
                <p class="text-sm font-medium">
                    Kopiere die Adresse jetzt – sie wird nur dieses eine Mal
                    angezeigt.
                </p>
                <div class="flex items-center gap-2 rounded-lg border p-3">
                    <code
                        class="min-w-0 flex-1 truncate text-xs text-muted-foreground"
                        >{{ url }}</code
                    >
                    <Button
                        variant="outline"
                        size="sm"
                        class="h-11 shrink-0 md:h-9"
                        @click="copy"
                    >
                        <Check v-if="copied" class="size-4" />
                        <Copy v-else class="size-4" />
                        {{ copied ? 'Kopiert' : 'Kopieren' }}
                    </Button>
                </div>
                <p class="text-sm text-muted-foreground">
                    Mit <code>?heute=1</code> am Ende kommt der Text nur, wenn
                    die Notiz heute geändert wurde – sonst ein kurzer Hinweis.
                </p>
            </div>

            <p v-else class="text-sm">
                <template v-if="since">
                    Aktiv seit {{ date(since) }}. Die Adresse kann nicht noch
                    einmal angezeigt werden – erzeuge bei Bedarf eine neue (die
                    alte funktioniert dann nicht mehr).
                </template>
                <template v-else>Noch kein Vorlese-Link.</template>
            </p>

            <p v-if="failed" class="text-sm text-red-600 dark:text-red-400">
                Das hat nicht geklappt. Bitte versuche es noch einmal.
            </p>

            <div class="flex flex-wrap gap-2">
                <Button
                    class="h-11 md:h-9"
                    :disabled="busy"
                    data-action="read-link-create"
                    @click="create"
                >
                    {{ since ? 'Neue Adresse erzeugen' : 'Adresse erzeugen' }}
                </Button>
                <Button
                    v-if="since"
                    variant="ghost"
                    class="h-11 text-red-600 md:h-9 dark:text-red-400"
                    :disabled="busy"
                    data-action="read-link-end"
                    @click="end"
                >
                    Link beenden
                </Button>
            </div>
        </DialogContent>
    </Dialog>
</template>

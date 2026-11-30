<script setup lang="ts">
import { Loader2, Mic, Send, X } from '@lucide/vue';
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { sendJson } from '@/lib/http';
import { runCommand, viewContext } from '@/lib/remoteCommands';
import type { AppCommand } from '@/lib/remoteCommands';
import { perform as performRoute, voice } from '@/routes/remote';

/**
 * Spoken (or typed) commands: „Öffne Notiz Motor“, „Zeig mir Ordner Technik“,
 * „Zoom rein“, „Suche Ölwechsel“. The browser turns speech into text (Web
 * Speech API), the server finds the matching note or folder. A small panel
 * at the top keeps the page visible – the galaxy flies while you talk.
 */

type Recognition = {
    lang: string;
    interimResults: boolean;
    continuous: boolean;
    maxAlternatives: number;
    start(): void;
    abort(): void;
    onresult:
        | ((event: {
              resultIndex: number;
              results: ArrayLike<
                  ArrayLike<{ transcript: string }> & { isFinal: boolean }
              >;
          }) => void)
        | null;
    onerror: ((event: { error: string }) => void) | null;
    onend: (() => void) | null;
};

type Perform = Record<string, unknown>;
type Choice = {
    label: string;
    detail: string;
    command: AppCommand | null;
    perform: Perform | null;
    confirm: string | null;
};
type VoiceResult = {
    ok: boolean;
    message: string;
    command: AppCommand | null;
    perform: Perform | null;
    confirm: string | null;
    choices: Choice[];
};

const speechApi = window as unknown as {
    SpeechRecognition?: new () => Recognition;
    webkitSpeechRecognition?: new () => Recognition;
};
// Brave offers the API but never delivers results (no Google speech service).
const isBrave =
    typeof (navigator as unknown as { brave?: unknown }).brave === 'object';
const Recognizer = isBrave
    ? null
    : (speechApi.SpeechRecognition ??
      speechApi.webkitSpeechRecognition ??
      null);
const canListen = ref(Recognizer !== null);
const noSpeechHint = isBrave
    ? 'Brave kann keine Sprache erkennen. Tippe ins Feld und nutze das Mikrofon deiner Tastatur – oder öffne Notes in Chrome.'
    : 'Dein Browser kann hier nicht zuhören. Tippe ins Feld und nutze das Mikrofon deiner Tastatur.';

const STAY_KEY = 'notes.voice.stay';
function readStay(): boolean {
    try {
        return localStorage.getItem(STAY_KEY) === '1';
    } catch {
        return false;
    }
}

const open = ref(false);
const listening = ref(false);
const busy = ref(false);
const text = ref('');
const stayOn = ref(readStay());
const message = ref<{ ok: boolean; text: string } | null>(null);
const choices = ref<Choice[]>([]);
/** A change waiting for „Ja“ (deleting). */
const pending = ref<{ perform: Perform; question: string } | null>(null);
const input = ref<InstanceType<typeof Input> | null>(null);
let recognition: Recognition | null = null;
let wantListening = false;
let restartTimer: number | undefined;

watch(stayOn, (value) => {
    try {
        localStorage.setItem(STAY_KEY, value ? '1' : '0');
    } catch {
        // Private mode – the setting just isn't remembered.
    }
});

function focusInput() {
    void nextTick(() =>
        (input.value?.$el as HTMLInputElement | undefined)?.focus(),
    );
}

function toggle() {
    if (open.value) {
        close();

        return;
    }
    open.value = true;
    message.value = null;
    choices.value = [];
    text.value = '';
    if (canListen.value) {
        listen();
    } else {
        message.value = { ok: false, text: noSpeechHint };
        focusInput();
    }
}

function close() {
    open.value = false;
    stopListening();
    choices.value = [];
    pending.value = null;
}

function listen() {
    if (!Recognizer || listening.value) {
        return;
    }
    window.clearTimeout(restartTimer);
    wantListening = true;
    const current = new Recognizer();
    recognition = current;
    current.lang = 'de-DE';
    current.interimResults = true;
    current.continuous = false;
    current.maxAlternatives = 1;
    let handled = false;
    current.onresult = (event) => {
        let interim = '';
        let final = '';
        for (let i = 0; i < event.results.length; i++) {
            const result = event.results[i];
            if (result.isFinal) {
                final += result[0].transcript;
            } else {
                interim += result[0].transcript;
            }
        }
        text.value = (final || interim).trim();
        // Act as soon as the browser is sure – don't wait for "end".
        if (final.trim() !== '' && !handled) {
            handled = true;
            void submit(final.trim());
        }
    };
    current.onerror = (event) => {
        if (
            event.error === 'not-allowed' ||
            event.error === 'service-not-allowed'
        ) {
            wantListening = false;
            message.value = {
                ok: false,
                text: 'Kein Zugriff aufs Mikrofon. Erlaube es in den Browser-Einstellungen oder tippe den Befehl ein.',
            };
        } else if (event.error === 'network') {
            // No speech service behind the API (e.g. some Chromium browsers).
            wantListening = false;
            canListen.value = false;
            message.value = { ok: false, text: noSpeechHint };
            focusInput();
        } else if (event.error === 'no-speech' && !stayOn.value) {
            wantListening = false;
            message.value = {
                ok: false,
                text: 'Ich habe nichts gehört. Tippe aufs Mikrofon und sprich noch einmal.',
            };
        }
    };
    current.onend = () => {
        if (recognition === current) {
            recognition = null;
        }
        listening.value = false;
        // "Weiter zuhören": start the next round right away.
        if (open.value && wantListening && stayOn.value) {
            restartTimer = window.setTimeout(listen, 250);
        }
    };
    listening.value = true;
    try {
        current.start();
    } catch {
        listening.value = false;
    }
}

function stopListening() {
    wantListening = false;
    window.clearTimeout(restartTimer);
    recognition?.abort();
    recognition = null;
    listening.value = false;
}

const ORDINALS: Record<string, number> = {
    erste: 0,
    ersten: 0,
    eins: 0,
    '1': 0,
    oberste: 0,
    zweite: 1,
    zweiten: 1,
    zwei: 1,
    '2': 1,
    dritte: 2,
    dritten: 2,
    drei: 2,
    '3': 2,
    vierte: 3,
    vierten: 3,
    vier: 3,
    '4': 3,
    fünfte: 4,
    fünften: 4,
    fünf: 4,
    '5': 4,
    letzte: -1,
    letzten: -1,
};

/** „die zweite“, „Nummer 3“ or the name itself picks one of the choices. */
function pickChoice(said: string): Choice | null {
    if (choices.value.length === 0) {
        return null;
    }
    const words = said
        .toLocaleLowerCase('de-DE')
        .replace(/[.,!?]/g, '')
        .split(/\s+/);
    for (const word of words) {
        if (word in ORDINALS) {
            const index = ORDINALS[word];

            return choices.value.at(index === -1 ? -1 : index) ?? null;
        }
    }
    const lower = said.toLocaleLowerCase('de-DE').trim();

    return (
        choices.value.find((choice) =>
            choice.label.toLocaleLowerCase('de-DE').includes(lower),
        ) ?? null
    );
}

function listenForAnswer() {
    if (canListen.value && !listening.value) {
        listen();
    }
}

function choose(choice: Choice) {
    if (choice.perform) {
        choices.value = [];
        if (choice.confirm) {
            ask(choice.perform, choice.confirm);
        } else {
            void doPerform(choice.perform);
        }
    } else if (choice.command) {
        execute(choice.command, choice.label);
    }
}

function ask(change: Perform, question: string) {
    pending.value = { perform: change, question };
    message.value = null;
    listenForAnswer();
}

function cancel() {
    pending.value = null;
    message.value = { ok: true, text: 'Abgebrochen – nichts gelöscht.' };
}

async function doPerform(change: Perform) {
    pending.value = null;
    busy.value = true;
    try {
        const result = await sendJson<{
            ok: boolean;
            message: string;
            command: AppCommand | null;
        }>(performRoute.url(), 'POST', { perform: change });
        message.value = { ok: result.ok, text: result.message };
        text.value = '';
        if (result.ok && result.command) {
            runCommand(result.command);
            if (!stayOn.value && result.command.action === 'open') {
                close();
            }
        }
    } catch {
        message.value = {
            ok: false,
            text: 'Das hat nicht geklappt. Bitte noch einmal versuchen.',
        };
    } finally {
        busy.value = false;
    }
}

function execute(command: AppCommand, label: string) {
    choices.value = [];
    if (command.action === 'stop') {
        message.value = { ok: true, text: label };
        close();

        return;
    }
    if (!runCommand(command)) {
        message.value = {
            ok: false,
            text: 'Das geht nur in der Galaxie.',
        };

        return;
    }
    message.value = { ok: true, text: label };
    if (!stayOn.value) {
        close();
    }
}

async function submit(spoken?: string) {
    const said = (spoken ?? text.value).trim();
    if (said === '' || busy.value) {
        return;
    }
    if (!stayOn.value) {
        stopListening();
    }

    // Answer to „… löschen?“
    if (pending.value) {
        const answer = said.toLocaleLowerCase('de-DE').replace(/[.,!?]/g, '');
        if (
            /^(ja|jawohl|jep|ok(ay)?|klar|bestätigen?|lösch\w*|ja\s.*)$/.test(
                answer,
            )
        ) {
            void doPerform(pending.value.perform);

            return;
        }
        if (
            /^(nein|nö|abbrechen|abbruch|stopp?|nicht|lieber nicht|nein\s.*)$/.test(
                answer,
            )
        ) {
            cancel();

            return;
        }
        pending.value = null;
    }

    const picked = pickChoice(said);
    if (picked) {
        choose(picked);

        return;
    }

    busy.value = true;
    message.value = null;
    try {
        const result = await sendJson<VoiceResult>(voice.url(), 'POST', {
            text: said,
            context: viewContext(),
        });
        choices.value = result.choices ?? [];
        if (result.ok && result.perform) {
            if (result.confirm) {
                ask(result.perform, result.confirm);
            } else {
                message.value = { ok: true, text: result.message };
                await doPerform(result.perform);
            }
        } else if (result.ok && result.command) {
            execute(result.command, result.message);
        } else {
            message.value = { ok: false, text: result.message };
            // Let the user answer the question by voice.
            if (
                choices.value.length > 0 &&
                canListen.value &&
                !listening.value
            ) {
                listen();
            }
        }
    } catch {
        message.value = {
            ok: false,
            text: 'Das hat nicht geklappt. Bitte noch einmal versuchen.',
        };
    } finally {
        busy.value = false;
        if (!stayOn.value || !canListen.value) {
            text.value = message.value?.ok ? '' : text.value;
        }
    }
}

function onKeydown(event: KeyboardEvent) {
    if (open.value && event.key === 'Escape') {
        close();
    }
}
window.addEventListener('keydown', onKeydown);

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
    stopListening();
});
</script>

<template>
    <Button
        variant="ghost"
        size="icon"
        class="relative size-10 md:size-9"
        :aria-label="open ? 'Sprachbefehl schließen' : 'Sprachbefehl'"
        :aria-expanded="open"
        title="Sprachbefehl"
        @click="toggle"
    >
        <Mic class="size-5" />
        <span
            v-if="listening"
            class="absolute top-1.5 right-1.5 size-2.5 rounded-full bg-red-500 motion-safe:animate-pulse"
        />
    </Button>

    <Teleport to="body">
        <div
            v-if="open"
            role="dialog"
            aria-label="Sprachbefehl"
            data-slot="voice-panel"
            class="fixed inset-x-3 top-[calc(3.75rem+env(safe-area-inset-top))] z-50 mx-auto max-w-md rounded-2xl border bg-popover p-3 text-popover-foreground shadow-xl md:top-[4.5rem]"
        >
            <div class="flex items-center gap-3">
                <button
                    v-if="canListen"
                    type="button"
                    class="relative flex size-12 shrink-0 items-center justify-center rounded-full text-white transition focus-visible:ring-4 focus-visible:ring-amber-300 focus-visible:outline-none"
                    :class="
                        listening
                            ? 'bg-red-500 ring-4 ring-red-500/30 motion-safe:animate-pulse'
                            : 'bg-amber-500 hover:bg-amber-600'
                    "
                    :aria-label="listening ? 'Zuhören beenden' : 'Zuhören'"
                    @click="listening ? stopListening() : listen()"
                >
                    <Mic class="relative size-6" />
                </button>
                <p
                    class="min-w-0 flex-1 text-sm"
                    :class="text ? '' : 'text-muted-foreground'"
                    aria-live="polite"
                >
                    <template v-if="busy">…</template>
                    <template v-else-if="listening && text"
                        >„{{ text }}“</template
                    >
                    <template v-else-if="listening">Ich höre zu …</template>
                    <template v-else-if="canListen"
                        >Mikrofon antippen und sprechen</template
                    >
                    <template v-else>Befehl eintippen oder diktieren</template>
                </p>
                <Button
                    variant="ghost"
                    size="icon"
                    class="size-10 shrink-0"
                    aria-label="Schließen"
                    @click="close"
                >
                    <X />
                </Button>
            </div>

            <form class="mt-3 flex gap-2" @submit.prevent="submit()">
                <Input
                    ref="input"
                    v-model="text"
                    class="h-11 text-base"
                    placeholder="z. B. Zeig mir Ordner Technik"
                    aria-label="Befehl"
                    autocomplete="off"
                    enterkeyhint="go"
                    @focus="stopListening"
                />
                <Button
                    type="submit"
                    size="icon"
                    class="size-11 shrink-0"
                    :disabled="busy || text.trim() === ''"
                    aria-label="Ausführen"
                >
                    <Loader2 v-if="busy" class="animate-spin" />
                    <Send v-else />
                </Button>
            </form>

            <p
                v-if="message"
                class="mt-2 rounded-lg px-3 py-2 text-sm"
                :class="
                    message.ok
                        ? 'bg-amber-500/10 text-amber-800 dark:text-amber-300'
                        : choices.length
                          ? 'bg-muted text-foreground'
                          : 'bg-destructive/10 text-destructive'
                "
                role="status"
            >
                {{ message.text }}
            </p>

            <div
                v-if="pending"
                class="mt-2 rounded-lg border border-destructive/40 bg-destructive/5 p-3"
                role="alertdialog"
                aria-label="Löschen bestätigen"
            >
                <p class="text-sm font-medium">{{ pending.question }}</p>
                <p class="mt-1 text-xs text-muted-foreground">
                    Sag „Ja“ oder „Nein“ – oder tippe.
                </p>
                <div class="mt-3 flex gap-2">
                    <Button
                        variant="destructive"
                        class="h-11 flex-1"
                        :disabled="busy"
                        @click="pending && doPerform(pending.perform)"
                        >Ja, löschen</Button
                    >
                    <Button
                        variant="outline"
                        class="h-11 flex-1"
                        :disabled="busy"
                        @click="cancel"
                        >Abbrechen</Button
                    >
                </div>
            </div>

            <ol v-if="choices.length" class="mt-2 grid gap-1">
                <li v-for="(choice, i) in choices" :key="i">
                    <button
                        type="button"
                        class="flex min-h-11 w-full items-center gap-3 rounded-lg border px-3 py-2 text-left hover:bg-muted"
                        @click="choose(choice)"
                    >
                        <span
                            class="flex size-6 shrink-0 items-center justify-center rounded-full bg-amber-500/15 text-xs font-semibold text-amber-800 dark:text-amber-300"
                            >{{ i + 1 }}</span
                        >
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-medium">{{
                                choice.label
                            }}</span>
                            <span
                                class="block truncate text-xs text-muted-foreground"
                                >{{ choice.detail }}</span
                            >
                        </span>
                    </button>
                </li>
            </ol>

            <label
                v-if="canListen"
                class="mt-2 flex min-h-11 cursor-pointer items-center gap-2 text-sm text-muted-foreground"
            >
                <Checkbox
                    :model-value="stayOn"
                    @update:model-value="(value) => (stayOn = value === true)"
                />
                Weiter zuhören (mehrere Befehle, „Stopp“ beendet)
            </label>
        </div>
    </Teleport>
</template>

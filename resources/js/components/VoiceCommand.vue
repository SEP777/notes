<script setup lang="ts">
import { Check, Loader2, Mic, Send, X } from '@lucide/vue';
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { sendJson } from '@/lib/http';
import { runCommand, settle, viewContext } from '@/lib/remoteCommands';
import type { AppCommand } from '@/lib/remoteCommands';
import { createRecognition, noSpeechHint, Recognizer } from '@/lib/speech';
import type { Recognition } from '@/lib/speech';
import { perform as performRoute, voice } from '@/routes/remote';

/**
 * Spoken (or typed) commands – also several in one sentence:
 * „Lösche Ordner Test, öffne Audi 80 und erstelle drei Notizen Öl, Motor und
 * Kosten und öffne Motor auf der Karte“. The server understands the first
 * command and hands back the rest; each step runs after the one before has
 * finished (page loaded, change saved), so „Audi 80“ is open when the notes
 * are created. Questions („wirklich löschen?“, „welche meinst du?“) pause the
 * chain until answered.
 */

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
    rest: string | null;
};
type PerformResult = {
    ok: boolean;
    message: string;
    command: AppCommand | null;
    subject?: { type: string; id: number };
};
type Subject = { type: string; id: number };

const canListen = ref(Recognizer !== null);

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
/** Steps of the current sentence that are done. */
const log = ref<string[]>([]);
const choices = ref<Choice[]>([]);
/** A change waiting for „Ja“ (deleting). */
const pending = ref<{ perform: Perform; question: string } | null>(null);
const input = ref<InstanceType<typeof Input> | null>(null);
/** The rest of the sentence while a question is open. */
let queued: string | null = null;
/** What „ihn“, „sie“, „dahin“ refer to. */
let lastSubject: Subject | null = null;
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
    reset();
    text.value = '';
    if (canListen.value) {
        listen();
    } else {
        message.value = { ok: false, text: noSpeechHint };
        focusInput();
    }
}

function reset() {
    message.value = null;
    choices.value = [];
    pending.value = null;
    queued = null;
    log.value = [];
}

function close() {
    open.value = false;
    stopListening();
    reset();
}

function listen() {
    if (listening.value) {
        return;
    }
    const current = createRecognition();
    if (!current) {
        return;
    }
    window.clearTimeout(restartTimer);
    wantListening = true;
    recognition = current;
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
        } else if (
            event.error === 'no-speech' &&
            !stayOn.value &&
            !pending.value &&
            choices.value.length === 0
        ) {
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
        // "Weiter zuhören" or an open question: start the next round right away.
        if (
            open.value &&
            wantListening &&
            (stayOn.value || pending.value || choices.value.length > 0)
        ) {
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

function listenForAnswer() {
    if (canListen.value && !listening.value) {
        listen();
    }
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

function done(line: string) {
    log.value = [...log.value, line];
    message.value = { ok: true, text: line };
}

function failed(line: string) {
    message.value = { ok: false, text: line };
}

/** Remember what the step was about, for „ihn“ / „sie“ / „dahin“. */
function remember(subject: Subject | null) {
    if (subject) {
        lastSubject = subject;
    }
}

function subjectOf(
    command: AppCommand | null,
    change?: Perform,
): Subject | null {
    if (
        command?.target_id &&
        (command.type === 'note' ||
            command.type === 'folder' ||
            command.type === 'board')
    ) {
        return { type: command.type, id: command.target_id };
    }
    if (
        change &&
        typeof change.id === 'number' &&
        typeof change.type === 'string'
    ) {
        return { type: change.type, id: change.id };
    }

    return null;
}

/** Runs a navigation/view command. False if it can't run here. */
async function runStep(command: AppCommand, label: string): Promise<boolean> {
    if (command.action === 'stop') {
        done(label);
        close();

        return false;
    }
    if (!runCommand(command)) {
        failed('Das geht nur in der Galaxie.');

        return false;
    }
    remember(subjectOf(command));
    done(label);
    await settle();

    return true;
}

/** Saves a change (create, delete, rename, move). */
async function performStep(change: Perform): Promise<boolean> {
    try {
        const result = await sendJson<PerformResult>(
            performRoute.url(),
            'POST',
            { perform: change },
        );
        if (!result.ok) {
            failed(result.message);

            return false;
        }
        remember(result.subject ?? subjectOf(null, change));
        done(result.message);
        if (result.command) {
            runCommand(result.command);
            await settle();
        }

        return true;
    } catch {
        failed('Das hat nicht geklappt. Bitte noch einmal versuchen.');

        return false;
    }
}

/**
 * Works through a sentence step by step. Stops at a question (the rest waits
 * in `queued`) or at an error.
 */
async function run(sentence: string): Promise<void> {
    let remaining: string | null = sentence;
    busy.value = true;
    try {
        while (remaining && open.value) {
            const context = viewContext();
            const result: VoiceResult = await sendJson<VoiceResult>(
                voice.url(),
                'POST',
                {
                    text: remaining,
                    context: {
                        ...context,
                        last_type: lastSubject?.type ?? null,
                        last_id: lastSubject?.id ?? null,
                    },
                },
            );
            remaining = result.rest;
            choices.value = result.choices ?? [];

            if (result.ok && result.perform && result.confirm) {
                queued = remaining;
                pending.value = {
                    perform: result.perform,
                    question: result.confirm,
                };
                message.value = null;
                listenForAnswer();

                return;
            }
            if (choices.value.length > 0) {
                queued = remaining;
                failed(result.message);
                listenForAnswer();

                return;
            }
            let ok = false;
            if (result.ok && result.perform) {
                ok = await performStep(result.perform);
            } else if (result.ok && result.command) {
                ok = await runStep(result.command, result.message);
            } else {
                failed(result.message);
            }
            if (!ok) {
                return;
            }
        }
        // All done.
        text.value = '';
        if (!stayOn.value && open.value) {
            window.setTimeout(
                () => {
                    if (
                        !busy.value &&
                        !pending.value &&
                        choices.value.length === 0
                    ) {
                        close();
                    }
                },
                log.value.length > 1 ? 1800 : 600,
            );
        }
    } catch {
        failed('Das hat nicht geklappt. Bitte noch einmal versuchen.');
    } finally {
        busy.value = false;
    }
}

/** Continue the sentence after a question was answered. */
async function resume() {
    const rest = queued;
    queued = null;
    if (rest) {
        await run(rest);
    } else if (!stayOn.value) {
        window.setTimeout(close, 900);
    }
}

async function choose(choice: Choice) {
    choices.value = [];
    if (choice.perform && choice.confirm) {
        pending.value = { perform: choice.perform, question: choice.confirm };
        message.value = null;
        listenForAnswer();

        return;
    }
    busy.value = true;
    const ok = choice.perform
        ? await performStep(choice.perform)
        : choice.command
          ? await runStep(choice.command, choice.label)
          : false;
    busy.value = false;
    if (ok) {
        await resume();
    }
}

async function confirmPending() {
    const change = pending.value;
    if (!change) {
        return;
    }
    pending.value = null;
    busy.value = true;
    const ok = await performStep(change.perform);
    busy.value = false;
    if (ok) {
        await resume();
    }
}

async function cancel() {
    pending.value = null;
    done('Abgebrochen – nichts gelöscht.');
    // The other steps of the sentence still run.
    await resume();
}

async function submit(spoken?: string) {
    const said = (spoken ?? text.value).trim();
    if (said === '' || busy.value) {
        return;
    }
    if (!stayOn.value && !pending.value && choices.value.length === 0) {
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
            await confirmPending();

            return;
        }
        if (
            /^(nein|nö|abbrechen|abbruch|stopp?|nicht|lieber nicht|nein\s.*)$/.test(
                answer,
            )
        ) {
            await cancel();

            return;
        }
        // Something else: forget the question, treat it as a new command.
        pending.value = null;
        queued = null;
    }

    const picked = pickChoice(said);
    if (picked) {
        await choose(picked);

        return;
    }
    choices.value = [];
    queued = null;
    log.value = [];
    message.value = null;
    await run(said);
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

            <ol
                v-if="log.length > 1"
                class="mt-2 grid gap-0.5 text-xs text-muted-foreground"
                aria-label="Erledigt"
            >
                <li
                    v-for="(line, i) in log.slice(0, -1)"
                    :key="i"
                    class="flex items-start gap-1.5"
                >
                    <Check class="mt-0.5 size-3.5 shrink-0 text-amber-600" />
                    <span>{{ line }}</span>
                </li>
            </ol>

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
                        @click="confirmPending"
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

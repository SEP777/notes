<script setup lang="ts">
import { Loader2, Mic, Send } from '@lucide/vue';
import { nextTick, onBeforeUnmount, ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { sendJson } from '@/lib/http';
import { runCommand } from '@/lib/remoteCommands';
import type { AppCommand } from '@/lib/remoteCommands';
import { voice } from '@/routes/remote';

/**
 * Spoken (or typed) commands: „Öffne Notiz Motor“, „Zeig mir Ordner Technik“,
 * „Suche Ölwechsel“. The browser turns speech into text (Web Speech API),
 * the server finds the matching note or folder.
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
              results: ArrayLike<
                  ArrayLike<{ transcript: string }> & { isFinal: boolean }
              >;
          }) => void)
        | null;
    onerror: ((event: { error: string }) => void) | null;
    onend: (() => void) | null;
};

const SpeechRecognitionClass = window as unknown as {
    SpeechRecognition?: new () => Recognition;
    webkitSpeechRecognition?: new () => Recognition;
};
const Recognizer =
    SpeechRecognitionClass.SpeechRecognition ??
    SpeechRecognitionClass.webkitSpeechRecognition ??
    null;
const canListen = Recognizer !== null;

const open = ref(false);
const listening = ref(false);
const busy = ref(false);
const text = ref('');
const message = ref<{ ok: boolean; text: string } | null>(null);
const input = ref<InstanceType<typeof Input> | null>(null);
let recognition: Recognition | null = null;
let closeTimer: number | undefined;

function start() {
    window.clearTimeout(closeTimer);
    open.value = true;
    message.value = null;
    text.value = '';
    if (canListen) {
        listen();
    } else {
        void nextTick(() =>
            (input.value?.$el as HTMLInputElement | undefined)?.focus(),
        );
    }
}

function listen() {
    if (!Recognizer || listening.value) {
        return;
    }
    recognition = new Recognizer();
    recognition.lang = 'de-DE';
    recognition.interimResults = true;
    recognition.continuous = false;
    recognition.maxAlternatives = 1;
    let finalText = '';
    recognition.onresult = (event) => {
        let interim = '';
        for (let i = 0; i < event.results.length; i++) {
            const result = event.results[i];
            if (result.isFinal) {
                finalText += result[0].transcript;
            } else {
                interim += result[0].transcript;
            }
        }
        text.value = (finalText + interim).trim();
    };
    recognition.onerror = (event) => {
        listening.value = false;
        if (
            event.error === 'not-allowed' ||
            event.error === 'service-not-allowed'
        ) {
            message.value = {
                ok: false,
                text: 'Kein Zugriff aufs Mikrofon. Erlaube es in den Browser-Einstellungen oder tippe den Befehl ein.',
            };
        } else if (event.error === 'no-speech') {
            message.value = {
                ok: false,
                text: 'Ich habe nichts gehört. Tippe aufs Mikrofon und sprich noch einmal.',
            };
        } else if (event.error !== 'aborted') {
            message.value = {
                ok: false,
                text: 'Die Spracherkennung ist gerade nicht verfügbar. Tippe den Befehl ein.',
            };
        }
    };
    recognition.onend = () => {
        listening.value = false;
        recognition = null;
        if (finalText.trim() !== '' && open.value) {
            void submit();
        }
    };
    listening.value = true;
    try {
        recognition.start();
    } catch {
        listening.value = false;
    }
}

function stopListening() {
    recognition?.abort();
    recognition = null;
    listening.value = false;
}

async function submit() {
    const said = text.value.trim();
    if (said === '' || busy.value) {
        return;
    }
    stopListening();
    busy.value = true;
    message.value = null;
    try {
        const result = await sendJson<{
            ok: boolean;
            message: string;
            command: AppCommand | null;
        }>(voice.url(), 'POST', { text: said });
        message.value = { ok: result.ok, text: result.message };
        if (result.ok && result.command) {
            const command = result.command;
            closeTimer = window.setTimeout(() => {
                open.value = false;
                runCommand(command);
            }, 700);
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

function onOpenChange(value: boolean) {
    open.value = value;
    if (!value) {
        stopListening();
    }
}

onBeforeUnmount(() => {
    stopListening();
    window.clearTimeout(closeTimer);
});
</script>

<template>
    <Button
        variant="ghost"
        size="icon"
        class="size-10 md:size-9"
        aria-label="Sprachbefehl"
        title="Sprachbefehl"
        @click="start"
    >
        <Mic class="size-5" />
    </Button>

    <Dialog :open="open" @update:open="onOpenChange">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Sprachbefehl</DialogTitle>
                <DialogDescription>
                    {{
                        canListen
                            ? 'Sag z. B. „Öffne Notiz Motor“, „Zeig mir Ordner Technik“ oder „Suche Ölwechsel“.'
                            : 'Dein Browser kann hier nicht zuhören. Tippe den Befehl ein, z. B. „Öffne Notiz Motor“.'
                    }}
                </DialogDescription>
            </DialogHeader>

            <div v-if="canListen" class="flex flex-col items-center gap-2 py-2">
                <button
                    type="button"
                    class="relative flex size-20 items-center justify-center rounded-full text-white transition focus-visible:ring-4 focus-visible:ring-amber-300 focus-visible:outline-none"
                    :class="
                        listening
                            ? 'bg-red-500'
                            : 'bg-amber-500 hover:bg-amber-600'
                    "
                    :aria-label="listening ? 'Zuhören beenden' : 'Zuhören'"
                    @click="listening ? stopListening() : listen()"
                >
                    <span
                        v-if="listening"
                        class="absolute inset-0 animate-ping rounded-full bg-red-500/40 motion-reduce:hidden"
                    />
                    <Mic class="relative size-9" />
                </button>
                <p class="text-sm text-muted-foreground" aria-live="polite">
                    {{ listening ? 'Ich höre zu …' : 'Tippen zum Sprechen' }}
                </p>
            </div>

            <form class="flex gap-2" @submit.prevent="submit">
                <Input
                    ref="input"
                    v-model="text"
                    class="h-11 text-base"
                    placeholder="Befehl eintippen"
                    aria-label="Befehl"
                    autocomplete="off"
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
                class="rounded-lg px-3 py-2 text-sm"
                :class="
                    message.ok
                        ? 'bg-amber-500/10 text-amber-800 dark:text-amber-300'
                        : 'bg-destructive/10 text-destructive'
                "
                role="status"
            >
                {{ message.text }}
            </p>
        </DialogContent>
    </Dialog>
</template>

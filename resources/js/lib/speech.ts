/**
 * Browser speech recognition (Web Speech API) for the voice commands and
 * dictation. Brave offers the API but never delivers results, so it counts
 * as "not available" – users get the keyboard microphone hint instead.
 */
export type SpeechResultList = ArrayLike<
    ArrayLike<{ transcript: string }> & { isFinal: boolean }
>;

export type Recognition = {
    lang: string;
    interimResults: boolean;
    continuous: boolean;
    maxAlternatives: number;
    start(): void;
    stop(): void;
    abort(): void;
    onresult:
        | ((event: { resultIndex: number; results: SpeechResultList }) => void)
        | null;
    onerror: ((event: { error: string }) => void) | null;
    onend: (() => void) | null;
};

const api = window as unknown as {
    SpeechRecognition?: new () => Recognition;
    webkitSpeechRecognition?: new () => Recognition;
};

export const isBrave =
    typeof (navigator as unknown as { brave?: unknown }).brave === 'object';

export const Recognizer: (new () => Recognition) | null = isBrave
    ? null
    : (api.SpeechRecognition ?? api.webkitSpeechRecognition ?? null);

export const noSpeechHint = isBrave
    ? 'Brave kann keine Sprache erkennen. Tippe ins Feld und nutze das Mikrofon deiner Tastatur – oder öffne Notes in Chrome.'
    : 'Dein Browser kann hier nicht zuhören. Tippe ins Feld und nutze das Mikrofon deiner Tastatur.';

/** A German recognizer, or null if the browser can't listen. */
export function createRecognition(continuous = false): Recognition | null {
    if (!Recognizer) {
        return null;
    }
    const recognition = new Recognizer();
    recognition.lang = 'de-DE';
    recognition.interimResults = true;
    recognition.continuous = continuous;
    recognition.maxAlternatives = 1;

    return recognition;
}

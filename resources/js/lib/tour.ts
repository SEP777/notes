import { reactive } from 'vue';
import { calendar, galaxy, galaxyBoard } from '@/routes';
import { index as notesIndex } from '@/routes/notes';
import { show as connector } from '@/routes/connector';

/**
 * Guided tour through the essentials (GuidedTour.vue). The step lives in the
 * browser (localStorage `notes.tour`), so a tour left in the middle can be
 * continued later – the button asks whether to continue or start over.
 */
export type TourStep = {
    title: string;
    text: string;
    /** Page of the step; the tour goes there first. */
    url?: string;
    /** Element to highlight (CSS selector); without one the card stands alone. */
    target?: string;
    /** Added in the demo, e.g. what does not work there. */
    demo?: string;
};

export const TOUR_STEPS: TourStep[] = [
    {
        title: 'Willkommen bei Notes',
        text: 'Das Wichtigste in neun kurzen Schritten. Weiter mit dem Knopf oder den Pfeiltasten – beenden kannst du jederzeit und später fortsetzen.',
    },
    {
        title: 'Suchen',
        text: 'Findet Titel, Text und Eigenschaften aller Notizen. Am Rechner öffnet Strg + K von überall die Befehlspalette.',
        url: notesIndex().url,
        target: '[data-tour="search"]',
    },
    {
        title: 'Ordner',
        text: 'Ordner sagen, wo etwas liegt – beliebig tief, mit Farbe und Vorlage. Mit der Pinnnadel landen wichtige Ordner in der Seitenleiste.',
        url: notesIndex().url,
        target: '[data-tour="folders"]',
    },
    {
        title: 'Notizen',
        text: 'Formatierung, Checklisten, Markdown, Fotos und Dateien. [[Titel]] verweist auf eine andere Notiz und verbindet beide.',
        url: notesIndex().url,
        target: '[data-tour="notes"]',
    },
    {
        title: 'Neue Notiz',
        text: 'Legt eine Notiz am aktuellen Ort an. Auf anderen Seiten schreibt der Stift unten rechts eine Schnellnotiz in den Eingang. Beim Schreiben schlägt Notes passende Ordner vor – ein Tipp verschiebt die Notiz.',
        url: notesIndex().url,
        target: '.new-note-fab',
    },
    {
        title: 'Pinwände',
        text: 'Notizen frei anordnen und mit Fäden verbinden. Die Galaxie-Pinwand enthält alle Notizen – ihre violetten Fäden sind die Verbindungen der Galaxie.',
        url: galaxyBoard().url,
    },
    {
        title: 'Galaxie',
        text: 'Alle Notizen als Sternsystem: Ordner sind Sonnen und Planeten, Notizen kreisen um sie. Antippen zeigt Details; dieser Knopf wechselt zur flachen Sternenkarte.',
        url: galaxy({ query: { ansicht: 'galaxie' } }).url,
        target: '[data-galaxy-switch]',
    },
    {
        title: 'Kalender',
        text: 'Termine sind Notizen vom Typ Termin, dazu die Geburtstage deiner Personen. Per Abo oder CalDAV auch im Kalender des Handys.',
        url: calendar().url,
        target: '[data-action="new-event"]',
    },
    {
        title: 'Sprachbefehle',
        text: 'Mikrofon antippen und sprechen, z. B. „Öffne Ordner Rezepte“. Lang drücken hört dauerhaft zu.',
        target: '[aria-label^="Sprachbefehl"]',
    },
    {
        title: 'Claude verbinden',
        text: 'Über den Connector liest und pflegt Claude deine Notizen – Schreiben und Löschen nur mit deiner Erlaubnis.',
        demo: 'In der Demo nur zum Ansehen.',
        url: connector().url,
    },
    {
        title: 'Fertig',
        text: 'Die Tour findest du jederzeit unter „Tour“ in der Seitenleiste, alle Details in der Anleitung.',
        url: notesIndex().url,
    },
];

const KEY = 'notes.tour';

type Saved = { step: number; done: boolean };

export const tour = reactive({
    active: false,
    step: 0,
    /** Question before starting: continue/start over, or the first offer. */
    asking: false as false | 'resume' | 'offer',
});

export function savedTour(): Saved | null {
    try {
        const saved = JSON.parse(localStorage.getItem(KEY) ?? 'null');

        return saved && typeof saved.step === 'number' ? saved : null;
    } catch {
        return null;
    }
}

function save(step: number, done: boolean): void {
    try {
        localStorage.setItem(KEY, JSON.stringify({ step, done }));
    } catch {
        // Private mode: the tour still works, it just cannot be continued later.
    }
}

/** The "Tour" button: asks when a tour was left in the middle. */
export function requestTour(): void {
    const saved = savedTour();
    if (saved && !saved.done && saved.step > 0) {
        tour.asking = 'resume';
    } else {
        startTour(0);
    }
}

export function startTour(step = 0): void {
    tour.asking = false;
    goTo(step);
    tour.active = true;
}

export function goTo(step: number): void {
    if (step >= TOUR_STEPS.length) {
        finishTour();

        return;
    }
    tour.step = Math.max(0, step);
    save(tour.step, false);
}

/** Leaves the tour; the step stays saved for "continue". */
export function stopTour(): void {
    tour.active = false;
    tour.asking = false;
}

export function finishTour(): void {
    tour.active = false;
    save(0, true);
}

/** "Later" on the first offer: not offered again, the button still works. */
export function declineTour(): void {
    tour.asking = false;
    save(0, true);
}

/** First visit of a demo or a new account: offer the tour once. */
export function offerTourOnce(isNew: boolean): void {
    if (isNew && !tour.active && savedTour() === null) {
        tour.asking = 'offer';
    }
}

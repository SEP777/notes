import { router } from '@inertiajs/vue3';
import { calendar, galaxy } from '@/routes';
import { poll as remotePoll } from '@/routes/remote';
import { show as showBoard } from '@/routes/boards';
import { show as showFolder } from '@/routes/folders';
import { index as notesIndex, show as showNote } from '@/routes/notes';

/**
 * Commands for the open app window – from Claude (polled from the server) or
 * from a spoken command. Pages can take a command over (the galaxy flies to a
 * star instead of opening it); otherwise the window navigates there.
 */
export type AppCommand = {
    id?: number;
    action:
        | 'open'
        | 'show'
        | 'search'
        | 'view'
        | 'back'
        | 'stop'
        | 'append'
        | 'changed';
    type:
        | 'note'
        | 'folder'
        | 'board'
        | 'galaxy'
        | 'starmap'
        | 'home'
        | 'calendar'
        | 'page'
        | null;
    target_id: number | null;
    text: string | null;
};

type Handler = (command: AppCommand) => boolean;

/** What the user is looking at – voice commands like „diese Notiz“ refer to it. */
export type ViewContext = { folder_id: number | null; note_id: number | null };

let contextProvider: (() => ViewContext) | null = null;

/** Pages tell the voice input what is open. Returns the unregister function. */
export function provideViewContext(provider: () => ViewContext): () => void {
    contextProvider = provider;

    return () => {
        if (contextProvider === provider) {
            contextProvider = null;
        }
    };
}

export function viewContext(): ViewContext {
    return contextProvider?.() ?? { folder_id: null, note_id: null };
}

const handlers: Handler[] = [];

/** Lets the current page handle commands first. Returns the unregister function. */
export function onAppCommand(handler: Handler): () => void {
    handlers.push(handler);

    return () => {
        const index = handlers.indexOf(handler);
        if (index >= 0) {
            handlers.splice(index, 1);
        }
    };
}

/** Runs a command; false if nothing could handle it (e.g. zooming outside the galaxy). */
export function runCommand(command: AppCommand): boolean {
    for (const handler of [...handlers].reverse()) {
        if (handler(command)) {
            return true;
        }
    }

    const id = command.target_id;
    if (command.action === 'changed') {
        // Only pages that registered a handler react (lists reload, the editor asks).
        return true;
    }
    // „Vollbild“ from another page: open the galaxy in full screen.
    if (command.action === 'view' && command.text === 'fullscreen-on') {
        router.visit(galaxy({ query: { vollbild: '1' } }));

        return true;
    }
    if (
        command.action === 'view' ||
        command.action === 'stop' ||
        command.action === 'append'
    ) {
        return false;
    }
    if (command.action === 'back') {
        window.history.back();

        return true;
    }
    if (command.action === 'search') {
        router.visit(notesIndex({ query: { q: command.text ?? '' } }));

        return true;
    }
    // „… auf der Karte“ from another page: open the galaxy, it flies there.
    if (
        command.action === 'show' &&
        command.text === 'galaxy' &&
        (command.type === 'note' || command.type === 'folder') &&
        id !== null
    ) {
        router.visit(galaxy({ query: { zeige: `${command.type}-${id}` } }));

        return true;
    }
    switch (command.type) {
        case 'note':
            if (id !== null) {
                router.visit(showNote(id));
            }
            break;
        case 'folder':
            if (id !== null) {
                router.visit(showFolder(id));
            }
            break;
        case 'board':
            if (id !== null) {
                router.visit(showBoard(id));
            }
            break;
        // The galaxy page remembers its last view: name it, so both always open what was asked.
        case 'galaxy':
            router.visit(galaxy({ query: { ansicht: 'galaxie' } }));
            break;
        case 'starmap':
            router.visit(galaxy({ query: { ansicht: 'karte' } }));
            break;
        case 'home':
            router.visit(notesIndex());
            break;
        case 'calendar':
            // text: a month (2026-12) or a day (2026-12-24), or nothing.
            router.visit(
                calendar({
                    query: !command.text
                        ? {}
                        : command.text.length === 7
                          ? { monat: command.text }
                          : { tag: command.text },
                }),
            );
            break;
        case 'page':
            // An addon's page: only paths inside Notes.
            if (!command.text?.match(/^\/(?!\/)/)) {
                return false;
            }
            router.visit(command.text);
            break;
        default:
            return false;
    }

    return true;
}

const INTERVAL = 3000;

/** What kind of device this window runs on (Meilenstein 10: „auf dem Handy …“). */
export function deviceKind(): 'phone' | 'tablet' | 'computer' {
    if (!window.matchMedia('(pointer: coarse)').matches) {
        return 'computer';
    }

    return Math.min(window.screen.width, window.screen.height) < 600
        ? 'phone'
        : 'tablet';
}

/** Which browser this is – Brave only says so itself (to the server it looks like Chrome). */
export function browserName(): string | null {
    if ('brave' in navigator) {
        return 'brave';
    }
    const ua = navigator.userAgent;
    if (/Edg\//.test(ua)) {
        return 'edge';
    }
    if (/OPR\//.test(ua)) {
        return 'opera';
    }
    if (/SamsungBrowser/.test(ua)) {
        return 'samsung';
    }
    if (/Firefox\/|FxiOS/.test(ua)) {
        return 'firefox';
    }
    if (/Chrome\/|CriOS/.test(ua)) {
        return 'chrome';
    }

    return /Safari\//.test(ua) ? 'safari' : null;
}

/** Random id of this browser, kept in localStorage – only to tell open windows apart. */
export function deviceId(): string {
    const key = 'notes.device';
    let id = localStorage.getItem(key);
    if (!id || !/^[A-Za-z0-9-]{8,40}$/.test(id)) {
        id = crypto.randomUUID();
        localStorage.setItem(key, id);
    }

    return id;
}

/** Polls for commands while the window is visible. Returns a stop function. */
export function startRemotePolling(): () => void {
    let after: number | null = null;
    let timer: number | undefined;
    let stopped = false;
    let busy = false;

    async function poll() {
        window.clearTimeout(timer);
        if (stopped || busy || document.visibilityState !== 'visible') {
            return;
        }
        busy = true;
        try {
            const url = remotePoll.url({
                query: {
                    ...(after === null ? {} : { after }),
                    device: deviceId(),
                    kind: deviceKind(),
                    ...(browserName() ? { browser: browserName() } : {}),
                },
            });
            const response = await fetch(url, {
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (response.ok) {
                const data = (await response.json()) as {
                    last_id: number;
                    commands: AppCommand[];
                };
                after = data.last_id;
                data.commands.forEach((command) => runCommand(command));
            }
        } catch {
            // Offline for a moment – try again next round.
        } finally {
            busy = false;
            if (!stopped) {
                timer = window.setTimeout(poll, INTERVAL);
            }
        }
    }

    const onVisibility = () => {
        if (document.visibilityState === 'visible') {
            void poll();
        }
    };
    document.addEventListener('visibilitychange', onVisibility);
    void poll();

    return () => {
        stopped = true;
        window.clearTimeout(timer);
        document.removeEventListener('visibilitychange', onVisibility);
    };
}

// --- Waiting for a page change (voice commands run one after another) -----
let visiting = false;
const waiting: Array<() => void> = [];
router.on('start', () => {
    visiting = true;
});
router.on('finish', () => {
    visiting = false;
    // Give the new page a moment to mount and register its handlers.
    window.setTimeout(
        () => waiting.splice(0).forEach((resolve) => resolve()),
        300,
    );
});

/** Resolves once a page change started by a command has finished. */
export function settle(): Promise<void> {
    return new Promise((resolve) => {
        window.setTimeout(() => {
            if (!visiting) {
                resolve();

                return;
            }
            waiting.push(resolve);
            window.setTimeout(resolve, 8000);
        }, 150);
    });
}

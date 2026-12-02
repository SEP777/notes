import { router } from '@inertiajs/vue3';
import { reactive, watch } from 'vue';
import { workspace as workspaceRoute } from '@/routes';

/**
 * The workspace ("Arbeitsbereich"): several pages side by side. Every tab
 * is an app address (note, folder, calendar, galaxy, pinboard …); columns
 * show one tab each, the rest wait in the tab bar. Each column is the
 * normal page in an iframe without sidebar (see AppSidebarLayout), so
 * everything works there as usual. Kept per device in localStorage.
 */
export type WorkspaceTab = {
    key: string;
    /** Current address (follows navigation inside the column). */
    url: string;
    title: string;
};

type State = {
    tabs: WorkspaceTab[];
    /** Tab key per column, left to right. */
    columns: string[];
    /** Column that receives a clicked tab. */
    focus: number;
};

const STORAGE = 'notes.workspace';

/** Pages that may open in the workspace (same app, real pages). */
const PAGE =
    /^\/(?:notes(?:\/\d+)?|folders\/\d+|boards\/\d+|kalender|galaxie|galaxie-pinwand)(?:[?#].*)?$/;

export const isEmbedded =
    typeof window !== 'undefined' && window.self !== window.top;

function load(): State {
    try {
        const saved = JSON.parse(
            localStorage.getItem(STORAGE) ?? 'null',
        ) as State | null;
        if (
            saved &&
            Array.isArray(saved.tabs) &&
            Array.isArray(saved.columns)
        ) {
            const keys = new Set(saved.tabs.map((t) => t.key));

            return {
                tabs: saved.tabs.filter((t) => isWorkspacePage(t.url)),
                columns: saved.columns.filter((k) => keys.has(k)),
                focus: Number(saved.focus) || 0,
            };
        }
    } catch {
        // private mode or broken data: start empty
    }

    return { tabs: [], columns: [], focus: 0 };
}

export const workspace = reactive<State>(load());

watch(
    workspace,
    (state) => {
        try {
            localStorage.setItem(STORAGE, JSON.stringify(state));
        } catch {
            // nothing to do: the workspace just is not remembered
        }
    },
    { deep: true },
);

/** Relative app address, or null for anything else (other sites, files …). */
export function appPath(href: string): string | null {
    try {
        const url = new URL(href, window.location.origin);
        if (url.origin !== window.location.origin) {
            return null;
        }
        const path = url.pathname + url.search;

        return isWorkspacePage(path) ? path : null;
    } catch {
        return null;
    }
}

export function isWorkspacePage(path: string): boolean {
    return PAGE.test(path);
}

/** How many columns fit: phone 1, laptop 2, wide screens 3. */
export function maxColumns(width = window.innerWidth): number {
    return width >= 1536 ? 3 : width >= 1024 ? 2 : 1;
}

const APP = import.meta.env.VITE_APP_NAME || 'Laravel';

/** "Max - Notes" → "Max"; just the app name = no page title yet. */
function pageTitle(): string {
    const title = document.title;

    return title === APP
        ? ''
        : title.endsWith(` - ${APP}`)
          ? title.slice(0, -APP.length - 3)
          : title;
}

let counter = 0;
const newKey = () => `t${Date.now().toString(36)}${(counter++).toString(36)}`;

export function addTab(url: string, title = ''): WorkspaceTab {
    const tab = { key: newKey(), url, title };
    workspace.tabs.push(tab);

    return tab;
}

/** Shows a tab in a column (focused one by default; a new one if asked). */
export function showTab(key: string, column = workspace.focus): void {
    const already = workspace.columns.indexOf(key);
    if (already !== -1) {
        workspace.focus = already;

        return;
    }
    if (column >= workspace.columns.length) {
        workspace.columns.push(key);
        workspace.focus = workspace.columns.length - 1;
    } else {
        workspace.columns[column] = key;
        workspace.focus = column;
    }
}

export function closeTab(key: string): void {
    const index = workspace.tabs.findIndex((t) => t.key === key);
    if (index === -1) {
        return;
    }
    workspace.tabs.splice(index, 1);
    const column = workspace.columns.indexOf(key);
    if (column !== -1) {
        // The column shows the next tab that is not visible yet – or goes.
        const next = workspace.tabs.find(
            (t) => !workspace.columns.includes(t.key),
        );
        if (next) {
            workspace.columns[column] = next.key;
        } else {
            workspace.columns.splice(column, 1);
        }
    }
    workspace.focus = Math.min(
        workspace.focus,
        Math.max(0, workspace.columns.length - 1),
    );
}

export function closeColumn(column: number): void {
    workspace.columns.splice(column, 1);
    workspace.focus = Math.min(
        workspace.focus,
        Math.max(0, workspace.columns.length - 1),
    );
}

/** Drag and drop in the tab bar: changes the order. */
export function moveTab(from: number, to: number): void {
    if (
        from === to ||
        from < 0 ||
        to < 0 ||
        from >= workspace.tabs.length ||
        to >= workspace.tabs.length
    ) {
        return;
    }
    const [tab] = workspace.tabs.splice(from, 1);
    workspace.tabs.splice(to, 0, tab);
}

export function updateTab(
    key: string,
    data: Partial<Pick<WorkspaceTab, 'url' | 'title'>>,
): void {
    const tab = workspace.tabs.find((t) => t.key === key);
    if (tab) {
        Object.assign(tab, data);
    }
}

/**
 * Opens a page beside the current one: inside a column the workspace takes
 * it (message to the parent window), otherwise the current page and the new
 * one become tabs and the workspace opens.
 */
export function openBeside(path: string, title = ''): void {
    if (isEmbedded) {
        window.parent.postMessage(
            { type: 'notes:open-beside', url: path, title },
            window.location.origin,
        );

        return;
    }
    const current = window.location.pathname + window.location.search;
    if (
        isWorkspacePage(current) &&
        current !== path &&
        !workspace.tabs.some((t) => t.url === current)
    ) {
        const tab = addTab(current, pageTitle());
        showTab(tab.key, workspace.columns.length);
    }
    const tab = addTab(path, title);
    if (workspace.columns.length < maxColumns()) {
        showTab(tab.key, workspace.columns.length);
    } else {
        showTab(tab.key);
    }
    router.visit(workspaceRoute());
}

/**
 * Ctrl/Cmd + click or middle click on a link to an app page opens it
 * beside (like a new browser tab, but inside Notes). Returns a remover.
 */
export function interceptBesideClicks(): () => void {
    const handler = (event: MouseEvent) => {
        const beside = event.ctrlKey || event.metaKey || event.button === 1;
        if (!beside) {
            return;
        }
        const link = (event.target as HTMLElement | null)?.closest('a[href]');
        const path = link ? appPath(link.getAttribute('href') ?? '') : null;
        if (!link || !path) {
            return;
        }
        event.preventDefault();
        event.stopPropagation();
        openBeside(path, (link.textContent ?? '').trim().slice(0, 60));
    };
    document.addEventListener('click', handler, true);
    document.addEventListener('auxclick', handler, true);

    return () => {
        document.removeEventListener('click', handler, true);
        document.removeEventListener('auxclick', handler, true);
    };
}

/** Inside a column: tell the workspace where this column is now. */
export function reportNavigation(): () => void {
    if (!isEmbedded) {
        return () => {};
    }
    const send = () =>
        window.parent.postMessage(
            {
                type: 'notes:navigated',
                url: window.location.pathname + window.location.search,
                title: pageTitle(),
            },
            window.location.origin,
        );
    // The title is set a moment after each visit (Head component), and the
    // <title> element may be replaced: watch the whole head.
    const later = () => [0, 150, 600].forEach((ms) => setTimeout(send, ms));
    later();
    const stop = router.on('navigate', later);
    const observer = new MutationObserver(send);
    observer.observe(document.head, {
        childList: true,
        subtree: true,
        characterData: true,
    });

    return () => {
        stop();
        observer.disconnect();
    };
}

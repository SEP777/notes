/** Main entries of the side menu; addon pages are added as `addon:<id>:<href>`. */
export const CORE_ENTRIES: { key: string; label: string }[] = [
    { key: 'folders', label: 'Ordner' },
    { key: 'galaxy', label: 'Galaxie' },
    { key: 'calendar', label: 'Kalender' },
    { key: 'workspace', label: 'Übersicht' },
];

export type MenuEntry = { key: string; label: string };

export const addonKey = (addon: string, href: string) =>
    `addon:${addon}:${href}`;

/** Own order first; entries missing from it (new addons) follow in the default order, unknown keys are dropped. */
export function sortEntries<T extends { key: string }>(
    entries: T[],
    order: string[],
): T[] {
    const rank = (key: string) => {
        const i = order.indexOf(key);

        return i === -1
            ? order.length + entries.findIndex((e) => e.key === key)
            : i;
    };

    return [...entries].sort((a, b) => rank(a.key) - rank(b.key));
}

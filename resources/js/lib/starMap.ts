/**
 * Star map: the whole system as a flat, radial tree. The centre is the top
 * level ("Notizen"); every ring further out is one more folder layer. A
 * folder's notes, pinboards and subfolders branch off it, each branch gets
 * as much of the circle as it has leaves. Pure functions – the view only
 * draws what is returned.
 */
export type MapFolder = {
    id: number;
    name: string;
    parent_id: number | null;
    color: string | null;
};
export type MapNote = {
    id: number;
    title: string;
    folder_id: number | null;
    /** "person", "event", "email" … (null = plain note). */
    type?: string | null;
    type_label?: string | null;
};
export type MapBoard = {
    id: number;
    name: string;
    folder_id: number | null;
    is_galaxy?: boolean;
};

export type MapNode = {
    key: string;
    kind: 'root' | 'folder' | 'note' | 'board';
    /** null for the centre. */
    id: number | null;
    label: string;
    x: number;
    y: number;
    /** Ring: 0 = centre. */
    level: number;
    parent: string | null;
    color: string | null;
    type: string | null;
    /** Name of the type from the server (NoteTypes), null = plain note. */
    typeLabel: string | null;
    /** Folder layers hidden below this folder (badge), 0 = none. */
    more: number;
    isGalaxy: boolean;
};

export type StarMap = {
    nodes: MapNode[];
    /** Radius of each ring (index = level). */
    rings: number[];
    /** Radius of the whole map. */
    radius: number;
    /** Deepest folder layer of the whole tree. */
    totalDepth: number;
};

/** Room one node needs along its ring, and the least distance between rings. */
export const SPACING = 56;
export const RING_GAP = 120;

export const nodeKey = (kind: MapNode['kind'], id: number | null) =>
    kind === 'root' ? 'root' : `${kind}-${id}`;

const byText = (a: string, b: string) => a.localeCompare(b, 'de');

type Item = {
    node: Omit<MapNode, 'x' | 'y' | 'level'>;
    children: Item[];
    weight: number;
};

/**
 * @param maxDepth how many folder layers are shown (the rest is folded into a
 *                 badge on the last shown folder); null = all
 */
export function buildStarMap(
    folders: MapFolder[],
    notes: MapNote[],
    boards: MapBoard[],
    maxDepth: number | null = null,
): StarMap {
    const known = new Set(folders.map((f) => f.id));
    const parentOf = (id: number | null) =>
        id !== null && known.has(id) ? id : null;

    const subfolders = new Map<number | null, MapFolder[]>();
    for (const folder of folders) {
        const parent = parentOf(folder.parent_id);
        subfolders.set(parent, [...(subfolders.get(parent) ?? []), folder]);
    }
    const group = <T extends { folder_id: number | null }>(list: T[]) => {
        const map = new Map<number | null, T[]>();
        for (const item of list) {
            const key = parentOf(item.folder_id);
            map.set(key, [...(map.get(key) ?? []), item]);
        }

        return map;
    };
    const notesIn = group(notes);
    const boardsIn = group(boards);

    // Layers below a folder (0 = no subfolders); also the depth of the tree.
    const height = new Map<number, number>();
    const measure = (id: number, guard = 0): number => {
        if (height.has(id)) {
            return height.get(id)!;
        }
        let h = 0;
        for (const child of guard < 80 ? (subfolders.get(id) ?? []) : []) {
            h = Math.max(h, 1 + measure(child.id, guard + 1));
        }
        height.set(id, h);

        return h;
    };
    let totalDepth = 0;
    for (const top of subfolders.get(null) ?? []) {
        totalDepth = Math.max(totalDepth, 1 + measure(top.id));
    }
    const limit = maxDepth === null ? Infinity : Math.max(1, maxDepth);

    const make = (
        kind: MapNode['kind'],
        id: number | null,
        label: string,
        extra: Partial<MapNode> = {},
    ): Item['node'] => ({
        key: nodeKey(kind, id),
        kind,
        id,
        label,
        parent: null,
        color: null,
        type: null,
        typeLabel: null,
        more: 0,
        isGalaxy: false,
        ...extra,
    });

    // Items below one folder (null = the centre): subfolders, boards, notes.
    const grow = (id: number | null, depth: number, from: string): Item[] => {
        const items: Item[] = [];
        if (id === null || depth < limit) {
            for (const folder of [...(subfolders.get(id) ?? [])].sort((a, b) =>
                byText(a.name, b.name),
            )) {
                const below = depth + 1;
                const node = make('folder', folder.id, folder.name, {
                    parent: from,
                    color: folder.color,
                    more: below >= limit ? measure(folder.id) : 0,
                });
                const children = grow(folder.id, below, node.key);
                items.push({
                    node,
                    children,
                    weight: Math.max(
                        1,
                        children.reduce((sum, c) => sum + c.weight, 0),
                    ),
                });
            }
        }
        for (const board of [...(boardsIn.get(id) ?? [])].sort(
            (a, b) =>
                Number(b.is_galaxy ?? false) - Number(a.is_galaxy ?? false) ||
                byText(a.name, b.name),
        )) {
            items.push({
                node: make('board', board.id, board.name, {
                    parent: from,
                    isGalaxy: board.is_galaxy ?? false,
                }),
                children: [],
                weight: 1,
            });
        }
        for (const note of [...(notesIn.get(id) ?? [])].sort((a, b) =>
            byText(a.title, b.title),
        )) {
            items.push({
                node: make('note', note.id, note.title, {
                    parent: from,
                    type: note.type ?? null,
                    typeLabel: note.type_label ?? null,
                }),
                children: [],
                weight: 1,
            });
        }

        return items;
    };

    // The folder layer of a folder is its ring; its notes sit one ring further out.
    const tops = grow(null, 0, 'root');
    const nodes: MapNode[] = [];
    const counts: number[] = [];
    const angled: Array<{ node: Item['node']; level: number; angle: number }> =
        [];
    const place = (items: Item[], level: number, from: number, to: number) => {
        const total = items.reduce((sum, i) => sum + i.weight, 0) || 1;
        let at = from;
        for (const item of items) {
            const share = ((to - from) * item.weight) / total;
            angled.push({
                node: item.node,
                level,
                angle: at + share / 2,
            });
            counts[level] = (counts[level] ?? 0) + 1;
            place(item.children, level + 1, at, at + share);
            at += share;
        }
    };
    place(tops, 1, 0, Math.PI * 2);

    // Ring radii: far enough apart, and wide enough for the nodes on them.
    const rings = [0];
    for (let level = 1; level < counts.length; level++) {
        rings[level] = Math.max(
            rings[level - 1] + RING_GAP,
            ((counts[level] ?? 0) * SPACING) / (Math.PI * 2),
        );
    }

    nodes.push({
        ...make('root', null, 'Notizen'),
        x: 0,
        y: 0,
        level: 0,
    });
    for (const { node, level, angle } of angled) {
        // 12 o'clock first, clockwise.
        nodes.push({
            ...node,
            level,
            x: Math.sin(angle) * rings[level],
            y: -Math.cos(angle) * rings[level],
        });
    }

    return {
        nodes,
        rings,
        radius: rings[rings.length - 1] ?? 0,
        totalDepth,
    };
}

/**
 * Galaxy layout: the top level ("Notizen") is the core, every folder depth
 * is a ring around it (top-level folders on ring 1, their subfolders on
 * ring 2 …). Subfolders stay in the angular sector of their parent, the
 * rings are twisted a little to form spiral arms. Notes are a small cloud
 * of stars around their folder. Everything is seeded by ids, so the galaxy
 * looks the same on every visit.
 */
export type GalaxyFolder = {
    id: number;
    name: string;
    parent_id: number | null;
    color: string | null;
    created_at: string | null;
};

export type GalaxyNote = {
    id: number;
    title: string;
    folder_id: number | null;
    excerpt: string;
    pinned: boolean;
    created_at: string | null;
    updated_at: string | null;
};

export type Vec3 = { x: number; y: number; z: number };

export type FolderNode = GalaxyFolder & {
    depth: number;
    position: Vec3;
    noteCount: number;
    childCount: number;
};
export type NoteNode = GalaxyNote & { position: Vec3 };

export type GalaxyLayout = {
    folders: FolderNode[];
    notes: NoteNode[];
    ringRadii: number[];
    radius: number;
};

export const RING_GAP = 70;
const TWIST = 0.55;

/** Small deterministic random generator (mulberry32). */
export function seeded(seed: number): () => number {
    let a = seed >>> 0;

    return () => {
        a = (a + 0x6d2b79f5) >>> 0;
        let t = a;
        t = Math.imul(t ^ (t >>> 15), t | 1);
        t ^= t + Math.imul(t ^ (t >>> 7), t | 61);

        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}

export function buildLayout(
    folders: GalaxyFolder[],
    notes: GalaxyNote[],
): GalaxyLayout {
    const byId = new Map(folders.map((f) => [f.id, f]));
    const children = new Map<number | null, GalaxyFolder[]>();
    for (const folder of folders) {
        // A parent that does not exist (should not happen) counts as top level.
        const parent =
            folder.parent_id !== null && byId.has(folder.parent_id)
                ? folder.parent_id
                : null;
        children.set(parent, [...(children.get(parent) ?? []), folder]);
    }
    const notesIn = new Map<number | null, GalaxyNote[]>();
    for (const note of notes) {
        const key =
            note.folder_id !== null && byId.has(note.folder_id)
                ? note.folder_id
                : null;
        notesIn.set(key, [...(notesIn.get(key) ?? []), note]);
    }

    // Weight of a subtree decides how much of the ring it gets.
    const weight = new Map<number, number>();
    const weigh = (folder: GalaxyFolder, guard = 0): number => {
        const own = 1 + Math.sqrt(notesIn.get(folder.id)?.length ?? 0) * 0.5;
        const sub =
            guard > 40
                ? 0
                : (children.get(folder.id) ?? []).reduce(
                      (sum, c) => sum + weigh(c, guard + 1),
                      0,
                  );
        const total = own + sub;
        weight.set(folder.id, total);

        return total;
    };
    const roots = children.get(null) ?? [];
    roots.forEach((f) => weigh(f));

    const folderNodes: FolderNode[] = [];
    const place = (
        list: GalaxyFolder[],
        from: number,
        to: number,
        depth: number,
    ) => {
        const total =
            list.reduce((sum, f) => sum + (weight.get(f.id) ?? 1), 0) || 1;
        let start = from;
        for (const folder of list) {
            const share = ((weight.get(folder.id) ?? 1) / total) * (to - from);
            const angle = start + share / 2 + depth * TWIST;
            const random = seeded(folder.id * 7919);
            const radius = depth * RING_GAP + (random() - 0.5) * 14;
            folderNodes.push({
                ...folder,
                depth,
                position: {
                    x: Math.cos(angle) * radius,
                    y: (random() - 0.5) * 10,
                    z: Math.sin(angle) * radius,
                },
                noteCount: notesIn.get(folder.id)?.length ?? 0,
                childCount: children.get(folder.id)?.length ?? 0,
            });
            if (depth < 40) {
                place(
                    children.get(folder.id) ?? [],
                    start,
                    start + share,
                    depth + 1,
                );
            }
            start += share;
        }
    };
    place(roots, 0, Math.PI * 2, 1);

    const positionOf = new Map(folderNodes.map((f) => [f.id, f.position]));
    const noteNodes: NoteNode[] = [];
    for (const [folderId, list] of notesIn) {
        const center =
            folderId === null
                ? { x: 0, y: 0, z: 0 }
                : positionOf.get(folderId)!;
        const cloud =
            folderId === null
                ? 26 + Math.sqrt(list.length) * 3
                : 7 + Math.sqrt(list.length) * 2.4;
        for (const note of list) {
            const random = seeded(note.id * 104729 + 17);
            // Loose notes circle the core; others form a flat cloud around their folder.
            const angle = random() * Math.PI * 2;
            const distance =
                folderId === null
                    ? cloud * (0.55 + random() * 0.45)
                    : cloud * Math.sqrt(0.08 + random() * 0.92);
            noteNodes.push({
                ...note,
                position: {
                    x: center.x + Math.cos(angle) * distance,
                    y: center.y + (random() - 0.5) * cloud * 0.45,
                    z: center.z + Math.sin(angle) * distance,
                },
            });
        }
    }

    const maxDepth = folderNodes.reduce((max, f) => Math.max(max, f.depth), 0);
    const ringRadii = Array.from(
        { length: maxDepth },
        (_, i) => (i + 1) * RING_GAP,
    );

    return {
        folders: folderNodes,
        notes: noteNodes,
        ringRadii,
        radius: Math.max(RING_GAP * 1.5, (maxDepth + 0.6) * RING_GAP),
    };
}

/**
 * Camera and toggles of the last galaxy view, so it can be rebuilt after a
 * change (new folder, deleted note …) without jumping back to the overview.
 */
export const savedGalaxyView: {
    position: Vec3 | null;
    target: Vec3 | null;
    autoRotate: boolean;
    showLinks: boolean;
} = { position: null, target: null, autoRotate: true, showLinks: true };

/**
 * How brightly a note glows by its last change: 1 within the last day,
 * fading on a log scale to 0.4 after half a year (old notes stay visible).
 */
export function ageGlow(updatedAt: string | null, now = Date.now()): number {
    if (!updatedAt) {
        return 0.4;
    }
    const days = Math.max(0, (now - Date.parse(updatedAt)) / 86_400_000);
    if (days <= 1) {
        return 1;
    }

    return Math.max(0.4, 1 - (0.6 * Math.log(days)) / Math.log(180));
}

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
    /** Radius of the folder's whole system (notes, subfolders, theirs …). */
    extent: number;
    position: Vec3;
    noteCount: number;
    childCount: number;
};
export type NoteNode = GalaxyNote & { position: Vec3 };

export type GalaxyLayout = {
    folders: FolderNode[];
    notes: NoteNode[];
    /** Orbits to draw: every folder with subfolders (and the core) has one. */
    orbits: Array<{ center: Vec3; radius: number }>;
    radius: number;
};

/** Space between neighbouring systems on an orbit. */
export const SYSTEM_GAP = 14;
/** The core keeps more room around it. */
const CORE_GAP = 40;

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

/**
 * Total angle the child systems (radii) take on an orbit: each one fills
 * a wedge of 2·asin((r + gap/2) / orbit) seen from the centre. Wedges that
 * don't overlap mean systems that don't touch.
 */
export function wedges(radii: number[], gap: number, orbit: number): number {
    return radii.reduce((sum, r) => {
        const w = (r + gap / 2) / orbit;

        return sum + (w >= 1 ? Math.PI * 2 : 2 * Math.asin(w));
    }, 0);
}

/** Radius of the note cloud around a folder (or the core). */
const cloudRadius = (count: number, core = false) =>
    core ? 26 + Math.sqrt(count) * 3 : 7 + Math.sqrt(count) * 2.4;

/**
 * Nested systems: every folder is a small "solar system" – its notes form a
 * cloud around it, its subfolders circle it on its own orbit, their
 * subfolders circle them, and so on. The core is the top level with the
 * top-level folders on its orbit.
 *
 * First every system is measured from the inside out (cloud, orbit, the
 * biggest child system); an orbit is made wide enough that all child
 * systems fit side by side without touching. Big systems therefore push
 * their orbit – and everything around them – further out.
 */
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

    // --- Measure: system radius and orbit radius per folder (null = core) ---
    const systemR = new Map<number | null, number>();
    const orbitR = new Map<number | null, number>();
    const measure = (id: number | null, guard = 0): number => {
        const kids = guard > 40 ? [] : (children.get(id) ?? []);
        const cloud = cloudRadius(notesIn.get(id)?.length ?? 0, id === null);
        if (kids.length === 0) {
            const r = cloud + 4;
            systemR.set(id, r);

            return r;
        }
        const gap = id === null ? CORE_GAP : SYSTEM_GAP;
        const sizes = kids.map((k) => measure(k.id, guard + 1));
        const biggest = Math.max(...sizes);
        // Wide enough to clear the cloud, and so that the wedges the child
        // systems take (seen from the folder) fit around without overlap.
        let orbit = cloud + biggest + gap;
        while (wedges(sizes, gap, orbit) > Math.PI * 2) {
            orbit *= 1.05;
        }
        orbitR.set(id, orbit);
        systemR.set(id, orbit + biggest);

        return orbit + biggest;
    };
    measure(null);

    // --- Place: children on their parent's orbit, each its share of the circle ---
    const folderNodes: FolderNode[] = [];
    const orbits: GalaxyLayout['orbits'] = [];
    const place = (id: number | null, center: Vec3, depth: number) => {
        const kids = depth > 40 ? [] : (children.get(id) ?? []);
        if (kids.length === 0) {
            return;
        }
        const orbit = orbitR.get(id) ?? 0;
        orbits.push({ center, radius: orbit });
        const gap = id === null ? CORE_GAP : SYSTEM_GAP;
        // Each child gets its wedge, spare room is shared out evenly.
        const shares = kids.map((k) =>
            wedges([systemR.get(k.id) ?? 0], gap, orbit),
        );
        const total = shares.reduce((a, b) => a + b, 0) || 1;
        // Each system starts its children at its own angle: less regular.
        let angle = seeded((id ?? 0) * 7919 + 11)() * Math.PI * 2;
        kids.forEach((folder, i) => {
            const share = (shares[i] / total) * Math.PI * 2;
            const a = angle + share / 2;
            angle += share;
            const random = seeded(folder.id * 7919);
            const position = {
                x: center.x + Math.cos(a) * orbit,
                y: center.y + (random() - 0.5) * 6,
                z: center.z + Math.sin(a) * orbit,
            };
            folderNodes.push({
                ...folder,
                depth,
                position,
                extent: systemR.get(folder.id) ?? 10,
                noteCount: notesIn.get(folder.id)?.length ?? 0,
                childCount: children.get(folder.id)?.length ?? 0,
            });
            place(folder.id, position, depth + 1);
        });
    };
    place(null, { x: 0, y: 0, z: 0 }, 1);

    // --- Notes: a cloud around their folder (loose notes around the core) ---
    const positionOf = new Map(folderNodes.map((f) => [f.id, f.position]));
    const noteNodes: NoteNode[] = [];
    for (const [folderId, list] of notesIn) {
        const center =
            folderId === null
                ? { x: 0, y: 0, z: 0 }
                : positionOf.get(folderId)!;
        const cloud = cloudRadius(list.length, folderId === null);
        for (const note of list) {
            const random = seeded(note.id * 104729 + 17);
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

    return {
        folders: folderNodes,
        notes: noteNodes,
        orbits,
        radius: Math.max(105, systemR.get(null) ?? 0),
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

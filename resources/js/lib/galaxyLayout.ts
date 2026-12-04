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
    /** "Person", "Termin" … (App\Support\NoteTypes), null = plain note. */
    type_label?: string | null;
    created_at: string | null;
    updated_at: string | null;
};

export type Vec3 = { x: number; y: number; z: number };

export type FolderNode = GalaxyFolder & {
    depth: number;
    /** Radius of the folder's whole system (notes, subfolders, theirs …). */
    extent: number;
    /** Where it circles: parent (null = core), orbit radius, start angle, height. */
    orbit: {
        parent: number | null;
        radius: number;
        angle: number;
        lift: number;
    };
    position: Vec3;
    noteCount: number;
    childCount: number;
    /** Mass of the whole system (notes, subfolders …): how strongly it pulls. */
    mass: number;
    /**
     * Deeper folders merged into this system (very deep trees, see
     * buildLayout): it is drawn as a wormhole, their notes lie behind it.
     */
    mergedCount: number;
    /** Notes behind the wormhole (in the merged folders). */
    beyondCount: number;
    /** So many notes that they form a globular cluster (a ball), not a disc. */
    cluster: boolean;
};
export type NoteNode = GalaxyNote & {
    position: Vec3;
    /** Folder whose cloud it circles: its own, or the system it was merged into. */
    system: number | null;
    /**
     * Its own little orbit around its folder (or the core), in a plane
     * tilted by tilt: speed from the folder's mass (Kepler, inner = faster).
     */
    orbit: {
        distance: number;
        angle: number;
        lift: number;
        tilt: number;
        speed: number;
    };
};

export type GalaxyLayout = {
    folders: FolderNode[];
    notes: NoteNode[];
    /**
     * Orbits: every folder with subfolders (and the core) has one. center is
     * the live position of that folder. All children on an orbit turn
     * together (speed in rad/s, negative = the other way round) in a plane
     * tilted by tilt – so they never run into each other.
     */
    orbits: Array<{
        id: number | null;
        center: Vec3;
        radius: number;
        speed: number;
        tilt: number;
    }>;
    radius: number;
    /** Mass of everything (plus the black hole): pulls the loose notes. */
    mass: number;
    /** Folders too deep for an own system → the folder they were merged into. */
    mergedInto: Map<number, number>;
    /** Notes of merged folders, behind the wormhole of this folder (not drawn). */
    beyond: Map<number, GalaxyNote[]>;
};

/** From this many notes a folder's cloud becomes a globular cluster. */
export const CLUSTER_NOTES = 150;

/**
 * Every folder level doubles a system's size (its children circle outside
 * it), so a deep tree would grow beyond what the scene can show. Above this
 * radius the deepest levels are merged into their parents, level by level.
 */
export const MAX_RADIUS = 1200;

/**
 * Gravity, tuned for calm motion: angular speed of a body at distance r
 * around mass m is G·√m / r^1.5 (Kepler). Heavy systems pull harder, so
 * whatever circles them runs faster.
 */
const G_SYSTEMS = 12;
export const G_NOTES = 2;
export const kepler = (g: number, mass: number, r: number) =>
    (g * Math.sqrt(mass)) / Math.pow(Math.max(r, 1), 1.5);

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

/** Point on a (tilted) orbit around center, written into target. */
function onOrbit(
    target: Vec3,
    center: Vec3,
    radius: number,
    angle: number,
    tilt: number,
    lift: number,
): void {
    target.x = center.x + Math.cos(angle) * radius;
    target.y = center.y + lift + Math.sin(angle) * radius * Math.sin(tilt);
    target.z = center.z + Math.sin(angle) * radius * Math.cos(tilt);
}

/**
 * Let the systems circle their folders: positions at time t (seconds),
 * updated in place – everything holding a position object sees it move.
 * Folders are in placement order (parents first), so one pass is enough.
 */
export function advance(layout: GalaxyLayout, t: number): void {
    const orbitOf = new Map(layout.orbits.map((o) => [o.id, o]));
    const folderPos = new Map<number, Vec3>();
    for (const folder of layout.folders) {
        const o = orbitOf.get(folder.orbit.parent);
        if (o) {
            onOrbit(
                folder.position,
                o.center,
                folder.orbit.radius,
                folder.orbit.angle + o.speed * t,
                o.tilt,
                folder.orbit.lift,
            );
        }
        folderPos.set(folder.id, folder.position);
    }
    for (const note of layout.notes) {
        const center =
            note.system !== null ? folderPos.get(note.system) : undefined;
        const o = note.orbit;
        onOrbit(
            note.position,
            center ?? ORIGIN,
            o.distance,
            o.angle + o.speed * t,
            o.tilt,
            o.lift,
        );
    }
}

const ORIGIN: Vec3 = { x: 0, y: 0, z: 0 };

/**
 * Notes circle their folder on ring orbits like planets around a sun: ring k
 * has a fixed radius and room for as many notes as fit along it. Ring
 * plan = how many notes sit on each ring (loose notes around the core start
 * outside its disc and are spaced wider).
 */
const ringRadius = (k: number, core: boolean) =>
    core ? CORE_CLEAR + 8 + k * 7 : 8 + k * 5.5;
const ringRoom = (k: number, core: boolean) =>
    Math.max(
        3,
        Math.floor((Math.PI * 2 * ringRadius(k, core)) / (core ? 9 : 7)),
    );

function ringPlan(count: number, core: boolean): number[] {
    const plan: number[] = [];
    for (let left = count; left > 0;) {
        const n = Math.min(left, ringRoom(plan.length, core));
        plan.push(n);
        left -= n;
    }

    return plan;
}

/**
 * Radius of the note system around a folder (or the core). A globular
 * cluster packs its notes into a ball, so it grows with the cube root.
 */
const cloudRadius = (count: number, core = false) => {
    if (count >= CLUSTER_NOTES && !core) {
        return 6 + Math.cbrt(count) * 3.2;
    }
    const rings = ringPlan(count, core).length;

    return core
        ? CORE_CLEAR + 20 + (rings > 0 ? rings * 7 : 0)
        : rings > 0
          ? ringRadius(rings - 1, false) + 5
          : 7;
};

/** Radius of the black hole at the centre (its disc reaches 5× as far). */
export const CORE_HOLE = 12;
/** Loose notes and the first orbit stay outside the accretion disc. */
const CORE_CLEAR = CORE_HOLE * 5 + 12;

/**
 * The largest wormhole: half the black hole as it is seen (horizon with its
 * photon ring, drawn CORE_HOLE * 3.1 wide).
 */
export const WORMHOLE_MAX = (CORE_HOLE * 3.1) / 2;

/**
 * Diameter of a wormhole by what lies behind it (folders + notes), in four
 * steps – never larger than WORMHOLE_MAX.
 */
export function wormholeSize(behind: number): number {
    const step =
        behind < 25 ? 0.45 : behind < 250 ? 0.6 : behind < 2500 ? 0.8 : 1;

    return WORMHOLE_MAX * step;
}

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
    allFolders: GalaxyFolder[],
    allNotes: GalaxyNote[],
    /** Show only this folder's content, the folder itself as the core. */
    root: number | null = null,
): GalaxyLayout {
    const tree = new Map(allFolders.map((f) => [f.id, f]));
    const inRoot = (id: number | null): boolean => {
        for (let guard = 0; id !== null && guard < 60; guard++) {
            if (id === root) {
                return true;
            }
            id = tree.get(id)?.parent_id ?? null;
        }

        return root === null;
    };
    const folders = allFolders.filter(
        (f) => f.id !== root && inRoot(f.parent_id),
    );
    const notes = allNotes.filter((n) => inRoot(n.folder_id));
    const byId = new Map(folders.map((f) => [f.id, f]));
    // A parent that does not exist (or the root) counts as top level.
    const parentOf = (f: GalaxyFolder) =>
        f.parent_id !== null && byId.has(f.parent_id) ? f.parent_id : null;
    const depthOf = new Map<number, number>();
    for (const folder of folders) {
        let depth = 1;
        let id = parentOf(folder);
        while (id !== null && depth < 60) {
            depth++;
            id = parentOf(byId.get(id)!);
        }
        depthOf.set(folder.id, depth);
    }
    // The folder that stands for this one when only `limit` levels are shown.
    const shownAs = (id: number, limit: number): number => {
        let folder = byId.get(id)!;
        while ((depthOf.get(folder.id) ?? 1) > limit) {
            folder = byId.get(parentOf(folder)!)!;
        }

        return folder.id;
    };

    // --- Measure: system radius and orbit radius per folder (null = core) ---
    const measureAll = (limit: number) => {
        const children = new Map<number | null, GalaxyFolder[]>();
        for (const folder of folders) {
            if ((depthOf.get(folder.id) ?? 1) <= limit) {
                const parent = parentOf(folder);
                children.set(parent, [...(children.get(parent) ?? []), folder]);
            }
        }
        const notesIn = new Map<number | null, GalaxyNote[]>();
        const beyond = new Map<number, GalaxyNote[]>();
        for (const note of notes) {
            const own =
                note.folder_id !== null && byId.has(note.folder_id)
                    ? note.folder_id
                    : null;
            const key = own !== null ? shownAs(own, limit) : null;
            // In a merged folder: behind the wormhole, not in the cloud.
            const into = key !== own && key !== null ? beyond : notesIn;
            into.set(key!, [...(into.get(key!) ?? []), note]);
        }
        const systemR = new Map<number | null, number>();
        const orbitR = new Map<number | null, number>();
        const massOf = new Map<number | null, number>();
        const measure = (id: number | null): number => {
            const kids = children.get(id) ?? [];
            const cloud = cloudRadius(
                notesIn.get(id)?.length ?? 0,
                id === null,
            );
            // Mass: the folder itself, its notes and everything below it; the
            // black hole in the middle weighs as much as a big folder.
            massOf.set(
                id,
                (id === null ? 30 : 2) +
                    (notesIn.get(id)?.length ?? 0) +
                    (id !== null ? (beyond.get(id)?.length ?? 0) : 0),
            );
            if (kids.length === 0) {
                const r = cloud + 4;
                systemR.set(id, r);

                return r;
            }
            const gap = id === null ? CORE_GAP : SYSTEM_GAP;
            const sizes = kids.map((k) => measure(k.id));
            massOf.set(
                id,
                (massOf.get(id) ?? 0) +
                    kids.reduce((sum, k) => sum + (massOf.get(k.id) ?? 0), 0),
            );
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

        return { limit, children, notesIn, beyond, systemR, orbitR, massOf };
    };
    let measured = measureAll(Math.max(1, ...depthOf.values()));
    while (
        (measured.systemR.get(null) ?? 0) > MAX_RADIUS &&
        measured.limit > 1
    ) {
        measured = measureAll(measured.limit - 1);
    }
    const { limit, children, notesIn, beyond, systemR, orbitR, massOf } =
        measured;
    const mergedInto = new Map<number, number>();
    const mergedCount = new Map<number, number>();
    for (const folder of folders) {
        const into = shownAs(folder.id, limit);
        if (into !== folder.id) {
            mergedInto.set(folder.id, into);
            mergedCount.set(into, (mergedCount.get(into) ?? 0) + 1);
        }
    }

    // --- Place: children on their parent's orbit, each its share of the circle ---
    const folderNodes: FolderNode[] = [];
    const orbits: GalaxyLayout['orbits'] = [];
    const place = (id: number | null, center: Vec3, depth: number) => {
        const kids = children.get(id) ?? [];
        if (kids.length === 0) {
            return;
        }
        const orbit = orbitR.get(id) ?? 0;
        // Kepler: the heavier the folder, the faster its children circle it;
        // inner orbits run faster. Every system a little different, most turn
        // the same way as the dust (a few the other way round).
        const feel = seeded((id ?? 0) * 6151 + 29);
        const pull = Math.min(
            0.08,
            Math.max(
                0.004,
                kepler(G_SYSTEMS, massOf.get(id) ?? 1, orbit) / Math.sqrt(1.5),
            ),
        );
        const speed = -pull * (0.75 + feel() * 0.5) * (feel() < 0.12 ? -1 : 1);
        const tilt = id === null ? 0 : (feel() - 0.5) * 0.35;
        orbits.push({ id, center, radius: orbit, speed, tilt });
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
            const lift = (random() - 0.5) * 6;
            const position = { x: 0, y: 0, z: 0 };
            onOrbit(position, center, orbit, a, tilt, lift);
            folderNodes.push({
                ...folder,
                depth,
                position,
                extent: systemR.get(folder.id) ?? 10,
                orbit: { parent: id, radius: orbit, angle: a, lift },
                noteCount: notesIn.get(folder.id)?.length ?? 0,
                childCount: children.get(folder.id)?.length ?? 0,
                mass: massOf.get(folder.id) ?? 1,
                mergedCount: mergedCount.get(folder.id) ?? 0,
                beyondCount: beyond.get(folder.id)?.length ?? 0,
                cluster: (notesIn.get(folder.id)?.length ?? 0) >= CLUSTER_NOTES,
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
        const mass = massOf.get(folderId) ?? 1;
        const cluster = folderId !== null && list.length >= CLUSTER_NOTES;
        // Ring orbits (planets); a cluster is a ball instead.
        const plan = cluster ? [] : ringPlan(list.length, folderId === null);
        const slot: Array<{ ring: number; index: number }> = [];
        plan.forEach((n, ring) => {
            for (let index = 0; index < n; index++) {
                slot.push({ ring, index });
            }
        });
        const ringTilt = plan.map(
            (_, ring) =>
                (seeded((folderId ?? 0) * 6029 + ring * 131 + 5)() - 0.5) * 0.5,
        );
        const ringTurn = plan.map(
            (_, ring) =>
                seeded((folderId ?? 0) * 4093 + ring * 17 + 3)() * Math.PI * 2,
        );
        list.forEach((note, i) => {
            const random = seeded(note.id * 104729 + 17);
            const at = slot[i];
            // Even along its ring, a little loose so rings do not look drawn.
            const angle = at
                ? ringTurn[at.ring] +
                  ((at.index + (random() - 0.5) * 0.3) / plan[at.ring]) *
                      Math.PI *
                      2
                : random() * Math.PI * 2;
            const distance = at
                ? ringRadius(at.ring, folderId === null) +
                  (random() - 0.5) * 1.2
                : // A ball, denser towards the middle.
                  cloud * (0.15 + 0.85 * Math.pow(random(), 0.6));
            const orbit = {
                distance,
                angle,
                lift: 0,
                tilt: at
                    ? ringTilt[at.ring]
                    : Math.acos(2 * random() - 1) - Math.PI / 2,
                speed: -Math.min(0.35, kepler(G_NOTES, mass, distance)),
            };
            const position = { x: 0, y: 0, z: 0 };
            onOrbit(position, center, distance, angle, orbit.tilt, orbit.lift);
            noteNodes.push({ ...note, system: folderId, orbit, position });
        });
    }

    return {
        folders: folderNodes,
        notes: noteNodes,
        orbits,
        radius: Math.max(105, systemR.get(null) ?? 0),
        mass: massOf.get(null) ?? 30,
        mergedInto,
        beyond,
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
 * A seamless switch to another galaxy: 'in' arrives through a wormhole (the
 * new galaxy grows out of the dark), 'out' comes back out of the wormhole of
 * `from`. `trail` holds the galaxies (root folder, null = all) the user came
 * through, so zooming far out leads back the same way.
 */
export const galaxyPassage: {
    mode: 'in' | 'out' | null;
    from: number | null;
    fullscreen: boolean;
    trail: Array<number | null>;
} = { mode: null, from: null, fullscreen: false, trail: [] };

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

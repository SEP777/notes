import * as THREE from 'three';
import { CORE_HOLE, G_NOTES, seeded } from '@/lib/galaxyLayout';
import type { FolderNode, GalaxyLayout } from '@/lib/galaxyLayout';

/*
 * The stars of the galaxy as plain data (where, which colour, how big), no
 * three.js objects: GalaxyScene turns them into points. Seeded, so the same
 * notes always give the same sky.
 */

export type DiscStar = {
    r: number;
    angle: number;
    y: number;
    young: boolean;
    /** Turns as a whole with the arm pattern (the central bar). */
    rigid?: boolean;
    color: THREE.Color;
    size: number;
};

/** How a disc turns (see DUST_VERTEX in galaxyScene.ts). */
export type DiscMotion = {
    speed: number;
    softCore: number;
    pattern: number;
    squash?: number;
    /** Soft blobs: added glow (haze) or dark dust (lanes). */
    look?: 'haze' | 'lanes';
};

/**
 * Galaxy dust: like the Milky Way – a warm yellow bulge of old
 * stars around the black hole, a smooth old disc, blue-white young
 * stars and pink star-forming knots in the spiral arms, dark dust
 * lanes on their inner edge. Grows with the galaxy.
 * `random` continues the scene's sequence, so the sky stays as it was.
 */
export function milkyWay(
    layout: GalaxyLayout,
    random: () => number,
): {
    stars: DiscStar[];
    lanes: DiscStar[];
    haze: DiscStar[];
    motion: DiscMotion;
} {
    const r = layout.radius;
    const outer = r + 80;
    const bulgeColor = new THREE.Color(1, 0.82, 0.52);
    const oldColor = new THREE.Color(1, 0.9, 0.74);
    const youngColor = new THREE.Color(0.62, 0.76, 1);
    const knotColor = new THREE.Color(1, 0.42, 0.62);
    // Like the Milky Way: a bar through the centre, two strong main
    // arms starting at its ends, two weaker arms in between, and short
    // spurs branching off (like the Orion spur we live in).
    const barLength = r * 0.24;
    const barAngle = random() * Math.PI;
    const ARMS = [
        { base: barAngle, weight: 0.32 },
        { base: barAngle + Math.PI, weight: 0.32 },
        { base: barAngle + Math.PI / 2, weight: 0.18 },
        { base: barAngle + (Math.PI * 3) / 2, weight: 0.18 },
    ];
    // Logarithmic spiral with a pitch of about 13°.
    const PITCH = 1 / Math.tan((13 * Math.PI) / 180);
    const armAngle = (arm: number, rr: number) =>
        ARMS[arm].base +
        Math.log(Math.max(rr, barLength) / barLength) * PITCH * 0.42;
    const pickArm = () => {
        let x = random();
        for (let a = 0; a < ARMS.length; a++) {
            x -= ARMS[a].weight;
            if (x <= 0) {
                return a;
            }
        }

        return 0;
    };
    const spurs = Array.from({ length: 7 }, () => ({
        arm: Math.floor(random() * ARMS.length),
        from: barLength + random() * (outer - barLength) * 0.7,
        length: outer * (0.12 + random() * 0.14),
        turn: (random() < 0.5 ? 1 : -1) * (0.25 + random() * 0.3),
    }));
    /** Angle of a star on an arm – sometimes on one of its spurs. */
    const onArm = (arm: number, rr: number) => {
        const spur = spurs.find(
            (s) => s.arm === arm && rr >= s.from && rr <= s.from + s.length,
        );
        const branch =
            spur && random() < 0.35
                ? (spur.turn * (rr - spur.from)) / spur.length
                : 0;

        return armAngle(arm, rr) + branch;
    };
    const stars: DiscStar[] = [];
    const total = Math.min(
        70000,
        36000 + layout.notes.length * 20 + Math.round(r * 24),
    );
    const thickness = (rr: number) =>
        (random() - 0.5) * (4 + rr * 0.04) * (random() + 0.3);
    // Bulge: dense, warm, round – the bright heart around the hole.
    for (let i = 0; i < total * 0.12; i++) {
        const rr = CORE_HOLE * 1.4 + Math.pow(random(), 2.4) * r * 0.28;
        const light = 0.55 + random() * 0.45;
        stars.push({
            r: rr,
            angle: random() * Math.PI * 2,
            y: (random() - 0.5) * 22 * (1 - rr / (r * 0.3)),
            young: false,
            color: bulgeColor.clone().multiplyScalar(light),
            size: 1 + random() * 2,
        });
    }
    // The bar: an elongated cloud of old warm stars through the centre.
    for (let i = 0; i < total * 0.1; i++) {
        const along = (random() + random() + random() - 1.5) * barLength * 1.1;
        const across = (random() + random() - 1) * barLength * 0.22;
        const rr = Math.max(CORE_HOLE * 1.5, Math.hypot(along, across));
        const light = 0.6 + random() * 0.4;
        stars.push({
            r: rr,
            angle: barAngle + Math.atan2(across, along),
            y: (random() - 0.5) * 10 * (1 - Math.min(1, rr / barLength) * 0.6),
            young: false,
            rigid: true,
            color: bulgeColor
                .clone()
                .lerp(new THREE.Color(1, 0.95, 0.85), random() * 0.4)
                .multiplyScalar(light),
            size: 1 + random() * 2,
        });
    }
    // Old disc: smooth, thins out to the edge.
    for (let i = 0; i < total * 0.2; i++) {
        const rr = CORE_HOLE * 1.4 + Math.pow(random(), 1.5) * outer;
        const t = rr / outer;
        const light = (0.4 + random() * 0.4) * (1 - t * 0.4);
        stars.push({
            r: rr,
            angle: random() * Math.PI * 2,
            y: thickness(rr),
            young: false,
            color: oldColor
                .clone()
                .lerp(new THREE.Color(1, 1, 1), t)
                .multiplyScalar(light),
            size: 1 + random() * 2,
        });
    }
    // Spiral arms: young stars, born in the arm and drifting out of it.
    for (let i = 0; i < total * 0.58; i++) {
        const arm = pickArm();
        const rr =
            barLength * 0.9 +
            Math.pow(random(), 1.05) * (outer - barLength * 0.9);
        const t = rr / outer;
        // Arm width in space (not angle): a dense core plus a wide skirt, so
        // neighbouring arms touch – a full disc with dense arms.
        const skirt = random() < 0.4;
        const width =
            (skirt ? 30 + rr * 0.38 : 14 + rr * 0.14) *
            (ARMS[arm].weight > 0.2 ? 1 : 0.85);
        const spread = ((random() + random() + random() - 1.5) * width) / rr;
        const light =
            (0.65 + random() * 0.35) *
            (1 - t * 0.25) *
            (ARMS[arm].weight > 0.2 ? 1 : 0.8);
        stars.push({
            r: rr,
            angle: onArm(arm, rr) + spread,
            y: thickness(rr) * 0.6,
            young: true,
            color: youngColor
                .clone()
                .lerp(new THREE.Color(1, 1, 1), 0.35 + random() * 0.3)
                .multiplyScalar(light),
            size: 1.2 + random() * 2.6,
        });
    }
    // Star-forming knots: little pink clumps along the arms.
    const knots = Math.round(Math.min(150, 24 + r / 10));
    for (let k = 0; k < knots; k++) {
        const arm = pickArm();
        const rr = barLength + random() * (outer - barLength) * 0.95;
        const a = onArm(arm, rr) + (random() - 0.5) * 0.12;
        for (let i = 0; i < 24; i++) {
            const dr = (random() - 0.5) * 6;
            stars.push({
                r: rr + dr,
                angle: a + ((random() - 0.5) * 6) / rr,
                y: (random() - 0.5) * 2,
                young: true,
                color: (random() < 0.3 ? youngColor : knotColor)
                    .clone()
                    .multiplyScalar(0.8 + random() * 0.4),
                size: 1.4 + random() * 2.4,
            });
        }
    }
    // Mixed order: drawing only the first part (close up, see fadeDust)
    // thins every part of the galaxy evenly.
    for (let i = stars.length - 1; i > 0; i--) {
        const k = Math.floor(random() * (i + 1));
        [stars[i], stars[k]] = [stars[k], stars[i]];
    }
    // Rotation from the mass of everything: the flat rotation curve.
    const galaxySpeed = Math.sqrt(layout.mass / outer) * G_NOTES * 1.3;
    const galaxyMotion = {
        speed: galaxySpeed,
        softCore: CORE_HOLE * 2,
        // The arm pattern turns with the stars at 60 % of the radius.
        pattern: galaxySpeed / (outer * 0.6),
    };
    // Dark dust lanes along the inner edge of the arms.
    const lanes: DiscStar[] = [];
    const laneColor = new THREE.Color(0.03, 0.02, 0.04);
    for (let i = 0; i < Math.round(total * 0.2); i++) {
        const arm = pickArm();
        const rr =
            barLength + Math.pow(random(), 0.9) * (outer - barLength) * 0.85;
        lanes.push({
            r: rr,
            angle:
                armAngle(arm, rr) +
                (-(8 + rr * 0.04) + (random() - 0.5) * (6 + rr * 0.03)) / rr,
            y: (random() - 0.5) * 2,
            young: true,
            color: laneColor,
            size: 7 + random() * 8,
        });
    }
    // Glowing haze along the arms: what makes them look like a galaxy
    // from far away (single stars are just dots there). The bulge glow
    // is the warm sprite around the core.
    const haze: DiscStar[] = [];
    for (let i = 0; i < 7000; i++) {
        const arm = pickArm();
        const rr =
            barLength * 0.9 +
            Math.pow(random(), 1.1) * (outer - barLength * 0.9);
        haze.push({
            r: rr,
            angle:
                onArm(arm, rr) +
                ((random() + random() - 1) * (24 + rr * 0.2)) / rr,
            y: (random() - 0.5) * 4,
            young: true,
            color: (random() < 0.12 ? knotColor : youngColor)
                .clone()
                .multiplyScalar(0.4),
            size: 12 + random() * 14,
        });
    }

    return { stars, lanes, haze, motion: galaxyMotion };
}

/**
 * The small galaxy around one folder: its stars and a little haze in the
 * folder colour. `scale` thins all folders evenly when there are many.
 * Every system has its own character (fixed by the folder id): number of
 * arms (0 = elliptical cloud), winding, thickness, density and a related
 * second colour next to the folder colour.
 */
export function folderSystem(
    folder: FolderNode,
    base: THREE.Color,
    scale: number,
): { stars: DiscStar[]; haze: DiscStar[]; motion: DiscMotion } {
    const feel = seeded(folder.id * 4421 + 9);
    const arms = feel() < 0.15 ? 0 : 2 + Math.floor(feel() * 5);
    const winding = 2 + feel() * 5;
    const looseness = 0.5 + feel() * 1.1;
    const flatness = 0.04 + feel() * 0.1;
    const density = 0.6 + feel() * 1;
    const count = Math.round(
        Math.min(1600, 320 + folder.noteCount * 20 + folder.childCount * 100) *
            scale *
            density,
    );
    const disc = folder.childCount > 0 ? folder.extent : folder.extent * 1.8;
    const rnd = seeded(folder.id * 977 + 5);
    const tint = base.clone().lerp(new THREE.Color(1, 1, 1), 0.6);
    // Companion colour: the folder hue shifted a little (still clearly
    // that folder), plus a warm white core like real galaxies.
    const hsl = { h: 0, s: 0, l: 0 };
    base.getHSL(hsl);
    const companion = new THREE.Color()
        .setHSL(
            (hsl.h + (feel() < 0.5 ? 1 : -1) * (0.06 + feel() * 0.08) + 1) % 1,
            Math.min(1, hsl.s * 0.9 + 0.1),
            0.68,
        )
        .lerp(new THREE.Color(1, 1, 1), 0.3);
    const core = new THREE.Color(1, 0.88, 0.66);
    const companionShare = 0.15 + feel() * 0.25;
    const folderStars: DiscStar[] = [];
    for (let i = 0; i < count; i++) {
        const rr = 0.5 + Math.pow(rnd(), 1.6) * disc;
        const t = rr / disc;
        // Inner fifth: warm bulge of old stars. Elliptical systems
        // are all old. Otherwise young stars in the arms.
        const inBulge = t < 0.18 && rnd() < 0.7;
        const young = arms > 0 && !inBulge && rnd() < 0.75;
        const angle = young
            ? ((i % arms) / arms) * Math.PI * 2 +
              t * winding +
              (rnd() - 0.5) * looseness
            : rnd() * Math.PI * 2;
        const c = inBulge ? core : rnd() < companionShare ? companion : tint;
        folderStars.push({
            r: rr,
            angle,
            y: (rnd() - 0.5) * (2 + rr * flatness),
            young,
            color: c.clone().multiplyScalar(0.75 + rnd() * 0.25),
            size: 1.2 + rnd() * 2.8,
        });
    }
    // Mass of the folder (and all below) sets how fast it turns.
    const speed = Math.sqrt(folder.mass / disc) * G_NOTES;
    const motion = {
        speed,
        softCore: Math.max(2, disc * 0.08),
        pattern: speed / (disc * 0.6),
        squash: arms === 0 ? 0.6 : 1,
    };
    // A little haze in the folder colour: a small galaxy from afar.
    const folderHaze: DiscStar[] = [];
    for (let i = 0; i < 40 + Math.min(80, count / 10); i++) {
        const rr = 0.5 + Math.pow(rnd(), 1.3) * disc * 0.8;
        const young = arms > 0 && rr > disc * 0.15;
        folderHaze.push({
            r: rr,
            angle: young
                ? ((i % arms) / arms) * Math.PI * 2 +
                  (rr / disc) * winding +
                  (rnd() - 0.5) * looseness * 0.6
                : rnd() * Math.PI * 2,
            y: (rnd() - 0.5) * (1 + rr * flatness),
            young,
            color: (young ? tint : core).clone().multiplyScalar(0.25),
            size: 8 + rnd() * 14,
        });
    }

    return { stars: folderStars, haze: folderHaze, motion };
}

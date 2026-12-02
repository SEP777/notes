import * as THREE from 'three';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';
import { DEFAULT_FOLDER_COLOR } from '@/lib/folderColors';
import {
    advance,
    ageGlow,
    CORE_HOLE,
    G_NOTES,
    seeded,
} from '@/lib/galaxyLayout';
import type { GalaxyLayout, Vec3 } from '@/lib/galaxyLayout';

export type Pick =
    | { type: 'core' }
    | { type: 'folder'; id: number }
    | { type: 'note'; id: number };

const STAR_VERTEX = /* glsl */ `
    attribute float size;
    attribute vec3 color;
    attribute float phase;
    attribute float highlight;
    attribute float kind; // 0 = core/background, 1 = folder, 2 = note
    uniform float time;
    uniform float pixelRatio;
    uniform float dim;
    uniform float twinkle;
    varying vec3 vColor;
    varying float vAlpha;
    varying float vNear;
    void main() {
        // Size 0 = hidden (notes of a collapsed folder).
        if (size <= 0.0) {
            gl_Position = vec4(2.0, 2.0, 2.0, 1.0);
            gl_PointSize = 0.0;
            return;
        }
        vec4 mv = modelViewMatrix * vec4(position, 1.0);
        // Notes come forward when the camera is near: crisper and a bit larger.
        vNear = kind > 1.5 ? smoothstep(90.0, 12.0, -mv.z) : 0.0;
        float tw = mix(1.0, 0.72 + 0.28 * sin(time * 1.6 + phase), twinkle * (1.0 - vNear));
        float s = size * (1.0 + highlight * 1.6) * (1.0 + vNear * 0.7);
        gl_PointSize = clamp(s * pixelRatio * (320.0 / -mv.z), 1.0, 140.0);
        gl_Position = projectionMatrix * mv;
        vColor = color;
        vAlpha = tw * mix(dim, 1.0, max(highlight, vNear * 0.5));
    }
`;

const STAR_FRAGMENT = /* glsl */ `
    varying vec3 vColor;
    varying float vAlpha;
    #ifdef NOTE_EMPHASIS
    varying float vNear;
    #endif
    void main() {
        float d = length(gl_PointCoord - 0.5);
        if (d > 0.5) discard;
        float glow = pow(smoothstep(0.5, 0.0, d), 2.2);
        float core = smoothstep(0.16, 0.0, d);
        vec3 rgb = vColor * (0.55 + glow) + core * 0.6;
        float a = glow * vAlpha;
        #ifdef NOTE_EMPHASIS
        // Close-up note: a crisp bright core and a thin halo ring.
        float crisp = smoothstep(0.1, 0.07, d) * vNear;
        float ring = smoothstep(0.02, 0.0, abs(d - 0.38)) * vNear * vNear * 0.3;
        rgb += vec3(crisp * 0.9) + vColor * ring * 1.4;
        a = max(a, max(crisp, ring) * vAlpha);
        #endif
        gl_FragColor = vec4(rgb, a);
    }
`;

/**
 * Star dust of a galaxy disc. Every star circles the centre on its own:
 * inner stars faster than outer ones (flat rotation curve, like real
 * galaxies). Old stars (orbit.w = 0) just circle. Young stars (orbit.w = 1)
 * are born in a spiral arm, drift out of it and fade – the arm pattern turns
 * slower and stays (density wave), so the arms never wind up.
 */
const DUST_VERTEX = /* glsl */ `
    attribute float size;
    attribute vec3 color;
    attribute float phase;
    attribute vec4 orbit; // radius, start angle, height, young
    uniform float time;
    uniform float spin;
    uniform float pixelRatio;
    uniform float dim;
    uniform float twinkle;
    uniform float speed;
    uniform float softCore;
    uniform float pattern;
    uniform float squash;
    varying vec3 vColor;
    varying float vAlpha;
    void main() {
        float r = orbit.x;
        float w = speed / sqrt(r * r + softCore * softCore);
        float a;
        float life = 1.0;
        if (orbit.w > 1.5) {
            // The bar in the middle turns as a whole with the arm pattern.
            a = orbit.y - pattern * spin;
        } else if (orbit.w > 0.5) {
            float rel = w - pattern;
            float span = clamp(0.4 / max(abs(rel), 0.0001), 10.0, 600.0);
            float age = mod(spin + fract(phase * 0.618) * span, span);
            a = orbit.y - pattern * spin - rel * age;
            float k = age / span;
            life = smoothstep(0.0, 0.1, k) * (1.0 - k * 0.85);
        } else {
            a = orbit.y - w * spin;
        }
        vec3 p = vec3(cos(a) * r, orbit.z, sin(a) * r * squash);
        vec4 mv = modelViewMatrix * vec4(p, 1.0);
        float tw = mix(1.0, 0.72 + 0.28 * sin(time * 1.6 + phase), twinkle);
        gl_PointSize = clamp(size * pixelRatio * (320.0 / -mv.z), 1.0, 60.0);
        gl_Position = projectionMatrix * mv;
        vColor = color;
        vAlpha = tw * dim * life;
    }
`;

/**
 * Soft blobs without a bright centre: glowing haze of the arms (added) and
 * dark dust lanes (drawn normally, so they hide the light behind them).
 */
const SOFT_FRAGMENT = /* glsl */ `
    uniform float strength;
    varying vec3 vColor;
    varying float vAlpha;
    void main() {
        float d = length(gl_PointCoord - 0.5);
        if (d > 0.5) discard;
        float soft = smoothstep(0.5, 0.0, d);
        gl_FragColor = vec4(vColor * soft, soft * vAlpha * strength);
    }
`;

type DiscStar = {
    r: number;
    angle: number;
    y: number;
    young: boolean;
    /** Turns as a whole with the arm pattern (the central bar). */
    rigid?: boolean;
    color: THREE.Color;
    size: number;
};

/** A soft round glow (drawn once), used for nebulae, the core and pulses. */
let glowCache: THREE.CanvasTexture | null = null;
function glowTexture(): THREE.CanvasTexture {
    if (glowCache) {
        return glowCache;
    }
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = 128;
    const ctx = canvas.getContext('2d')!;
    const g = ctx.createRadialGradient(64, 64, 0, 64, 64, 64);
    g.addColorStop(0, 'rgba(255,255,255,1)');
    g.addColorStop(0.25, 'rgba(255,255,255,0.55)');
    g.addColorStop(0.6, 'rgba(255,255,255,0.12)');
    g.addColorStop(1, 'rgba(255,255,255,0)');
    ctx.fillStyle = g;
    ctx.fillRect(0, 0, 128, 128);
    glowCache = new THREE.CanvasTexture(canvas);

    return glowCache;
}

/**
 * A wispy nebula cloud (drawn once per look, 256 px): domain-warped value
 * noise with a ridged part for filaments, two colours mixed by the warp,
 * fading out to the edge. No images – all generated here.
 */
const nebulaCache = new Map<number, THREE.CanvasTexture>();
function nebulaTexture(
    seed: number,
    a: [number, number, number],
    b: [number, number, number],
): THREE.CanvasTexture {
    const cached = nebulaCache.get(seed);
    if (cached) {
        return cached;
    }
    const rnd = seeded(seed);
    const grid = Array.from({ length: 64 * 64 }, () => rnd());
    const noise = (x: number, y: number): number => {
        const xi = Math.floor(x),
            yi = Math.floor(y);
        const fx = x - xi,
            fy = y - yi;
        const v = (i: number, j: number) => grid[((j & 63) << 6) | (i & 63)];
        const sx = fx * fx * (3 - 2 * fx),
            sy = fy * fy * (3 - 2 * fy);
        const top = v(xi, yi) + (v(xi + 1, yi) - v(xi, yi)) * sx;
        const bottom = v(xi, yi + 1) + (v(xi + 1, yi + 1) - v(xi, yi + 1)) * sx;

        return top + (bottom - top) * sy;
    };
    const fbm = (x: number, y: number): number => {
        let sum = 0,
            amp = 0.5;
        for (let o = 0; o < 4; o++) {
            sum += noise(x, y) * amp;
            x = x * 2.03 + 17.1;
            y = y * 2.03 + 5.7;
            amp *= 0.5;
        }

        return sum / 0.9375;
    };
    const size = 256;
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = size;
    const ctx = canvas.getContext('2d')!;
    const image = ctx.createImageData(size, size);
    for (let y = 0; y < size; y++) {
        for (let x = 0; x < size; x++) {
            const u = (x / size) * 2 - 1,
                v = (y / size) * 2 - 1;
            const q = fbm(u * 2 + 3, v * 2 + 7);
            const w = fbm(u * 2 + q * 3, v * 2 - q * 3);
            const density = fbm(u * 3 + w * 2.5, v * 3 + w * 2.5);
            const ridge = Math.pow(1 - Math.abs(2 * w - 1), 4);
            const edge = Math.hypot(u, v) + (q - 0.5) * 0.6;
            const falloff = Math.max(0, Math.min(1, (0.95 - edge) / 0.7));
            const alpha = Math.min(
                1,
                (Math.pow(density, 2.2) * 1.8 + ridge * 0.45) *
                    falloff *
                    falloff,
            );
            const m = Math.min(1, Math.max(0, w * 1.6 - 0.3));
            const i = (y * size + x) * 4;
            image.data[i] = a[0] + (b[0] - a[0]) * m;
            image.data[i + 1] = a[1] + (b[1] - a[1]) * m;
            image.data[i + 2] = a[2] + (b[2] - a[2]) * m;
            image.data[i + 3] = alpha * 255;
        }
    }
    ctx.putImageData(image, 0, 0);
    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    nebulaCache.set(seed, texture);

    return texture;
}

/** Looks of the cosmic nebulae: emission (red/magenta), reflection (blue/teal). */
const NEBULA_LOOKS: Array<
    [number, [number, number, number], [number, number, number]]
> = [
    [5901, [255, 70, 95], [150, 60, 210]],
    [5902, [70, 130, 255], [60, 200, 200]],
    [5903, [235, 80, 200], [70, 180, 210]],
];

/** A thin bright ring with soft edges (photon ring of the black hole). */
function ringTexture(): THREE.CanvasTexture {
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = 256;
    const ctx = canvas.getContext('2d')!;
    const g = ctx.createRadialGradient(128, 128, 0, 128, 128, 128);
    g.addColorStop(0, 'rgba(255,255,255,0)');
    g.addColorStop(0.6, 'rgba(255,255,255,0)');
    g.addColorStop(0.7, 'rgba(255,255,255,0.35)');
    g.addColorStop(0.75, 'rgba(255,255,255,1)');
    g.addColorStop(0.8, 'rgba(255,255,255,0.4)');
    g.addColorStop(1, 'rgba(255,255,255,0)');
    ctx.fillStyle = g;
    ctx.fillRect(0, 0, 256, 256);

    return new THREE.CanvasTexture(canvas);
}

/** Strings of the galaxy board are violet, those of other boards red. */
const GALAXY_STRING = new THREE.Color('#a78bfa');
const BOARD_STRING = new THREE.Color('#f87171');

type StarLayer = {
    points: THREE.Points;
    picks: Pick[];
    highlight: THREE.BufferAttribute;
    /** Sizes as built, to restore stars after hiding them. */
    sizes: number[];
};

/**
 * The three.js side of the galaxy view: scene, controls, picking and
 * camera flights. The Vue page owns the data and the UI around it.
 */
export class GalaxyScene {
    readonly renderer: THREE.WebGLRenderer;
    readonly camera: THREE.PerspectiveCamera;
    readonly controls: OrbitControls;
    private readonly scene = new THREE.Scene();
    private readonly clock = new THREE.Clock();
    private readonly raycaster = new THREE.Raycaster();
    private readonly materials: THREE.ShaderMaterial[] = [];
    private stars: StarLayer | null = null;
    private linkLines: THREE.LineSegments | null = null;
    /** Brighter copies of the links of the selected note. */
    private activeLinks: THREE.LineSegments | null = null;
    private notePositions = new Map<number, Vec3>();
    private links: Array<[number, number, boolean?]> = [];
    /** Soft coloured clouds around folders (hidden with the folder). */
    private nebulae = new Map<number, THREE.Sprite[]>();
    /** Spiral-arm dust around the core and its dark lanes. */
    private galaxyDust: THREE.Points | null = null;
    /** Haze and dark lanes of the galaxy (fade like its dust). */
    private galaxyExtras: THREE.ShaderMaterial[] = [];
    /** Materials whose stars circle (time of the orbits, stops with pause). */
    private readonly discMaterials: THREE.ShaderMaterial[] = [];
    /** Dust disc per folder, circling it. */
    private folderDust = new Map<
        number,
        {
            group: THREE.Group;
            materials: THREE.ShaderMaterial[];
            extent: number;
        }
    >();
    private corona: THREE.Sprite | null = null;
    /** Cosmic nebulae: far ones move with the camera (sky), others in the disc. */
    private skyNebulae: THREE.Group | null = null;
    private discNebulae: THREE.Sprite[] = [];
    private cosmicNebulae: Array<{ sprite: THREE.Sprite; turn: number }> = [];
    /** Light pulses travelling along the strings. */
    private pulses: {
        points: THREE.Points;
        paths: Array<{ a: number; b: number; offset: number; speed: number }>;
    } | null = null;
    private shootingStar: {
        line: THREE.Line;
        from: THREE.Vector3;
        dir: THREE.Vector3;
        start: number;
    } | null = null;
    private nextShootingStar = 6;
    private radius = 300;
    // --- Moving systems: everything that follows the folders ------------------
    private layout: GalaxyLayout | null = null;
    private orbitTime = 0;
    private orbitsRunning = true;
    /** Tempo of the orbits (1×, 2×, 5×, 10×), saved with the account. */
    private speed = 1;
    private lastTime = 0;
    private rings: Array<{ ring: THREE.Object3D; center: Vec3 }> = [];
    private spokeLines: THREE.LineSegments | null = null;
    private spokePairs: Array<[Vec3, Vec3]> = [];
    /** Live positions in the order of the pickable stars. */
    private starRefs: Vec3[] = [];
    private nebulaRefs: Array<{
        sprite: THREE.Sprite;
        at: Vec3;
        dx: number;
        dy: number;
        dz: number;
    }> = [];
    private dustRefs: Array<{ group: THREE.Group; at: Vec3 }> = [];
    /** The selected star's live position (ring and pivot follow it). */
    private selectedRef: Vec3 | null = null;
    private anchorRef: Vec3 | null = null;
    private hiddenNotes = new Set<number>();
    private hiddenFolders = new Set<number>();
    /** Height of a panel covering the bottom of the view (phone card). */
    private bottomInset = 0;
    private selection: THREE.Mesh;
    private frame = 0;
    /** The selected star the camera circles, if any. */
    private anchor: THREE.Vector3 | null = null;
    private flight: {
        from: THREE.Vector3;
        to: THREE.Vector3;
        fromTarget: THREE.Vector3;
        toTarget: THREE.Vector3;
        start: number;
        duration: number;
        /** Only the pivot moves; the user may keep turning meanwhile. */
        pivotOnly?: boolean;
    } | null = null;
    private readonly reducedMotion: boolean;
    private readonly resizeObserver: ResizeObserver;
    onFrame: (() => void) | null = null;

    constructor(private readonly container: HTMLElement) {
        this.reducedMotion = window.matchMedia(
            '(prefers-reduced-motion: reduce)',
        ).matches;
        this.orbitsRunning = !this.reducedMotion;
        this.renderer = new THREE.WebGLRenderer({
            antialias: true,
            alpha: true,
        });
        this.renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        // Transparent: the deep-space gradient behind comes from CSS.
        this.renderer.setClearColor(0x000000, 0);
        container.appendChild(this.renderer.domElement);
        this.renderer.domElement.style.display = 'block';
        this.renderer.domElement.style.touchAction = 'none';

        this.camera = new THREE.PerspectiveCamera(55, 1, 0.5, 8000);
        this.controls = new OrbitControls(
            this.camera,
            this.renderer.domElement,
        );
        this.controls.enableDamping = true;
        this.controls.dampingFactor = 0.08;
        this.controls.zoomToCursor = true;
        this.controls.autoRotate = !this.reducedMotion;
        this.controls.autoRotateSpeed = 0.35;
        this.controls.touches = {
            ONE: THREE.TOUCH.ROTATE,
            TWO: THREE.TOUCH.DOLLY_PAN,
        };
        // Any user interaction stops a running camera flight – but the pivot
        // stays on the anchored star, so dragging still circles it.
        this.controls.addEventListener('start', () => {
            // The pivot gliding back to the centre must finish, or it would
            // stay somewhere in empty space.
            if (this.flight?.pivotOnly) {
                return;
            }
            if (this.flight && this.anchor) {
                this.controls.target.copy(this.anchor);
            }
            this.flight = null;
        });

        this.selection = new THREE.Mesh(
            new THREE.RingGeometry(1, 1.07, 64),
            new THREE.MeshBasicMaterial({
                color: 0xffffff,
                transparent: true,
                opacity: 0.6,
                side: THREE.DoubleSide,
                depthWrite: false,
            }),
        );
        this.selection.visible = false;
        this.scene.add(this.selection);

        this.resizeObserver = new ResizeObserver(() => this.resize());
        this.resizeObserver.observe(container);
        this.resize();
        this.loop();
    }

    private starMaterial(): THREE.ShaderMaterial {
        const material = new THREE.ShaderMaterial({
            uniforms: {
                time: { value: 0 },
                pixelRatio: { value: this.renderer.getPixelRatio() },
                dim: { value: 1 },
                twinkle: { value: this.reducedMotion ? 0 : 1 },
            },
            vertexShader: STAR_VERTEX,
            fragmentShader: STAR_FRAGMENT,
            defines: { NOTE_EMPHASIS: '' },
            transparent: true,
            depthWrite: false,
            blending: THREE.AdditiveBlending,
        });
        this.materials.push(material);

        return material;
    }

    private pointsOf(
        positions: number[],
        colors: number[],
        sizes: number[],
        phases: number[],
        material: THREE.ShaderMaterial,
        kinds: number[] = sizes.map(() => 0),
    ): { points: THREE.Points; highlight: THREE.BufferAttribute } {
        const geometry = new THREE.BufferGeometry();
        geometry.setAttribute(
            'position',
            new THREE.Float32BufferAttribute(positions, 3),
        );
        geometry.setAttribute(
            'color',
            new THREE.Float32BufferAttribute(colors, 3),
        );
        geometry.setAttribute(
            'size',
            new THREE.Float32BufferAttribute(sizes, 1),
        );
        geometry.setAttribute(
            'phase',
            new THREE.Float32BufferAttribute(phases, 1),
        );
        const highlight = new THREE.Float32BufferAttribute(
            Array.from({ length: sizes.length }, () => 0),
            1,
        );
        geometry.setAttribute('highlight', highlight);
        geometry.setAttribute(
            'kind',
            new THREE.Float32BufferAttribute(kinds, 1),
        );

        return { points: new THREE.Points(geometry, material), highlight };
    }

    /**
     * A galaxy disc of single stars that circle on their own (see
     * DUST_VERTEX). speed = orbital velocity of the flat rotation curve,
     * pattern = turning speed of the spiral arms.
     */
    private discOf(
        stars: DiscStar[],
        o: {
            speed: number;
            softCore: number;
            pattern: number;
            squash?: number;
            /** Soft blobs: added glow (haze) or dark dust (lanes). */
            look?: 'haze' | 'lanes';
        },
    ): THREE.Points {
        const geometry = new THREE.BufferGeometry();
        const position: number[] = [],
            orbit: number[] = [],
            color: number[] = [],
            size: number[] = [],
            phase: number[] = [];
        stars.forEach((s, i) => {
            position.push(
                Math.cos(s.angle) * s.r,
                s.y,
                Math.sin(s.angle) * s.r,
            );
            orbit.push(s.r, s.angle, s.y, s.rigid ? 2 : s.young ? 1 : 0);
            color.push(s.color.r, s.color.g, s.color.b);
            size.push(s.size);
            phase.push((i * 7.31) % 10);
        });
        geometry.setAttribute(
            'position',
            new THREE.Float32BufferAttribute(position, 3),
        );
        geometry.setAttribute(
            'orbit',
            new THREE.Float32BufferAttribute(orbit, 4),
        );
        geometry.setAttribute(
            'color',
            new THREE.Float32BufferAttribute(color, 3),
        );
        geometry.setAttribute(
            'size',
            new THREE.Float32BufferAttribute(size, 1),
        );
        geometry.setAttribute(
            'phase',
            new THREE.Float32BufferAttribute(phase, 1),
        );
        const material = new THREE.ShaderMaterial({
            uniforms: {
                time: { value: 0 },
                spin: { value: this.orbitTime },
                pixelRatio: { value: this.renderer.getPixelRatio() },
                dim: { value: 1 },
                twinkle: { value: this.reducedMotion || o.look ? 0 : 1 },
                speed: { value: o.speed },
                softCore: { value: o.softCore },
                pattern: { value: o.pattern },
                squash: { value: o.squash ?? 1 },
                strength: { value: o.look === 'lanes' ? 0.1 : 1 },
            },
            vertexShader: DUST_VERTEX,
            fragmentShader: o.look ? SOFT_FRAGMENT : STAR_FRAGMENT,
            transparent: true,
            depthWrite: false,
            blending:
                o.look === 'lanes'
                    ? THREE.NormalBlending
                    : THREE.AdditiveBlending,
        });
        this.materials.push(material);
        this.discMaterials.push(material);
        const points = new THREE.Points(geometry, material);
        // Positions are computed in the shader: never cull by the start ones.
        points.frustumCulled = false;
        points.renderOrder = o.look === 'lanes' ? 1 : 0;

        return points;
    }

    /** Builds everything from the layout (call once). */
    setLayout(
        layout: GalaxyLayout,
        links: Array<[number, number, boolean?]>,
    ): void {
        const r = layout.radius;
        this.layout = layout;
        const folderColor = new Map<number, THREE.Color>();
        for (const folder of layout.folders) {
            folderColor.set(
                folder.id,
                new THREE.Color(folder.color ?? DEFAULT_FOLDER_COLOR),
            );
        }

        // --- Background: far stars and dust in spiral arms -----------------
        const bg: number[] = [],
            bgC: number[] = [],
            bgS: number[] = [],
            bgP: number[] = [];
        const random = seeded(42);
        for (let i = 0; i < 3200; i++) {
            const u = random() * 2 - 1,
                t = random() * Math.PI * 2,
                d = 2500 + random() * 1500;
            const s = Math.sqrt(1 - u * u);
            bg.push(Math.cos(t) * s * d, u * d, Math.sin(t) * s * d);
            const c = 0.5 + random() * 0.5;
            bgC.push(c * 0.85, c * 0.9, c);
            bgS.push(random() * 3 + 1.5);
            bgP.push(random() * 10);
        }
        this.scene.add(
            this.pointsOf(bg, bgC, bgS, bgP, this.starMaterial()).points,
        );

        // --- Galaxy dust: like the Milky Way – a warm yellow bulge of old
        // stars around the black hole, a smooth old disc, blue-white young
        // stars and pink star-forming knots in the spiral arms, dark dust
        // lanes on their inner edge. Grows with the galaxy.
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
            const along =
                (random() + random() + random() - 1.5) * barLength * 1.1;
            const across = (random() + random() - 1) * barLength * 0.22;
            const rr = Math.max(CORE_HOLE * 1.5, Math.hypot(along, across));
            const light = 0.6 + random() * 0.4;
            stars.push({
                r: rr,
                angle: barAngle + Math.atan2(across, along),
                y:
                    (random() - 0.5) *
                    10 *
                    (1 - Math.min(1, rr / barLength) * 0.6),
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
            const spread =
                ((random() + random() + random() - 1.5) * width) / rr;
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
        const knots = Math.round(24 + r / 10);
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
        this.galaxyDust = this.discOf(stars, galaxyMotion);
        this.scene.add(this.galaxyDust);
        // Dark dust lanes along the inner edge of the arms.
        const lanes: DiscStar[] = [];
        const laneColor = new THREE.Color(0.03, 0.02, 0.04);
        for (let i = 0; i < Math.round(total * 0.2); i++) {
            const arm = pickArm();
            const rr =
                barLength +
                Math.pow(random(), 0.9) * (outer - barLength) * 0.85;
            lanes.push({
                r: rr,
                angle:
                    armAngle(arm, rr) +
                    (-(8 + rr * 0.04) + (random() - 0.5) * (6 + rr * 0.03)) /
                        rr,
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
        for (const [extra, look] of [
            [haze, 'haze'],
            [lanes, 'lanes'],
        ] as const) {
            const points = this.discOf(extra, { ...galaxyMotion, look });
            this.galaxyExtras.push(points.material as THREE.ShaderMaterial);
            this.scene.add(points);
        }

        // --- Folder dust: every system is a small galaxy around its folder –
        // seen when you come closer. Same physics: its stars circle the
        // folder, the heavier the folder, the faster.
        const totalWanted = layout.folders.reduce(
            (sum, f) =>
                sum +
                Math.min(1600, 320 + f.noteCount * 20 + f.childCount * 100),
            0,
        );
        const scale = Math.min(1, 20000 / Math.max(1, totalWanted));
        for (const folder of layout.folders) {
            // Every system its own character (fixed by the folder id):
            // number of arms (0 = elliptical cloud), winding, thickness,
            // density and a related second colour next to the folder colour.
            const feel = seeded(folder.id * 4421 + 9);
            const arms = feel() < 0.15 ? 0 : 2 + Math.floor(feel() * 5);
            const winding = 2 + feel() * 5;
            const looseness = 0.5 + feel() * 1.1;
            const flatness = 0.04 + feel() * 0.1;
            const density = 0.6 + feel() * 1;
            const count = Math.round(
                Math.min(
                    1600,
                    320 + folder.noteCount * 20 + folder.childCount * 100,
                ) *
                    scale *
                    density,
            );
            const disc =
                folder.childCount > 0 ? folder.extent : folder.extent * 1.8;
            const rnd = seeded(folder.id * 977 + 5);
            const base = folderColor.get(folder.id) ?? new THREE.Color(1, 1, 1);
            const tint = base.clone().lerp(new THREE.Color(1, 1, 1), 0.6);
            // Companion colour: the folder hue shifted a little (still clearly
            // that folder), plus a warm white core like real galaxies.
            const hsl = { h: 0, s: 0, l: 0 };
            base.getHSL(hsl);
            const companion = new THREE.Color()
                .setHSL(
                    (hsl.h +
                        (feel() < 0.5 ? 1 : -1) * (0.06 + feel() * 0.08) +
                        1) %
                        1,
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
                const c = inBulge
                    ? core
                    : rnd() < companionShare
                      ? companion
                      : tint;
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
            const points = this.discOf(folderStars, motion);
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
            const hazePoints = this.discOf(folderHaze, {
                ...motion,
                look: 'haze',
            });
            const group = new THREE.Group();
            group.position.set(
                folder.position.x,
                folder.position.y,
                folder.position.z,
            );
            group.add(points, hazePoints);
            this.scene.add(group);
            this.dustRefs.push({ group, at: folder.position });
            this.folderDust.set(folder.id, {
                group,
                materials: [points, hazePoints].map(
                    (p) => p.material as THREE.ShaderMaterial,
                ),
                extent: Math.max(8, folder.extent),
            });
        }

        // --- Orbits: every system has its own, around its folder ---------------
        for (const orbit of layout.orbits) {
            const curve = new THREE.EllipseCurve(
                0,
                0,
                orbit.radius,
                orbit.radius,
                0,
                Math.PI * 2,
            );
            // Around the origin, in the orbit's tilted plane; moved with its folder.
            const pts = curve
                .getPoints(Math.min(160, 48 + Math.round(orbit.radius)))
                .map(
                    (p) =>
                        new THREE.Vector3(
                            p.x,
                            p.y * Math.sin(orbit.tilt),
                            p.y * Math.cos(orbit.tilt),
                        ),
                );
            const ring = new THREE.LineLoop(
                new THREE.BufferGeometry().setFromPoints(pts),
                new THREE.LineBasicMaterial({
                    color: 0x9fb4ff,
                    transparent: true,
                    // Inner orbits a little brighter than the big outer ones.
                    opacity: orbit.radius > r * 0.6 ? 0.1 : 0.15,
                    depthWrite: false,
                }),
            );
            ring.position.set(orbit.center.x, orbit.center.y, orbit.center.z);
            this.scene.add(ring);
            this.rings.push({ ring, center: orbit.center });
        }

        // --- Structure: faint spokes from each folder to its parent ----------
        const positionOf = new Map(
            layout.folders.map((f) => [f.id, f.position]),
        );
        const spokes: number[] = [];
        const origin = { x: 0, y: 0, z: 0 };
        for (const folder of layout.folders) {
            const parent =
                folder.parent_id !== null
                    ? positionOf.get(folder.parent_id)
                    : origin;
            if (parent) {
                this.spokePairs.push([parent, folder.position]);
                spokes.push(
                    parent.x,
                    parent.y,
                    parent.z,
                    folder.position.x,
                    folder.position.y,
                    folder.position.z,
                );
            }
        }
        const spokeGeometry = new THREE.BufferGeometry();
        spokeGeometry.setAttribute(
            'position',
            new THREE.Float32BufferAttribute(spokes, 3),
        );
        this.spokeLines = new THREE.LineSegments(
            spokeGeometry,
            new THREE.LineBasicMaterial({
                color: 0xffffff,
                transparent: true,
                opacity: 0.12,
                depthWrite: false,
                blending: THREE.AdditiveBlending,
            }),
        );
        this.scene.add(this.spokeLines);

        // --- Links of the pinboards -------------------------------------------
        const notePos = new Map(layout.notes.map((n) => [n.id, n.position]));
        this.notePositions = notePos;
        this.links = links;
        this.linkLines = new THREE.LineSegments(
            this.linkGeometry(links),
            new THREE.LineBasicMaterial({
                vertexColors: true,
                transparent: true,
                opacity: 0.4,
                depthWrite: false,
                blending: THREE.AdditiveBlending,
            }),
        );
        this.scene.add(this.linkLines);
        this.activeLinks = new THREE.LineSegments(
            new THREE.BufferGeometry(),
            new THREE.LineBasicMaterial({
                vertexColors: true,
                transparent: true,
                opacity: 1,
                depthWrite: false,
                blending: THREE.AdditiveBlending,
            }),
        );
        this.scene.add(this.activeLinks);

        // --- Core, folders, notes (pickable) ------------------------------------
        const pos: number[] = [],
            col: number[] = [],
            size: number[] = [],
            phase: number[] = [];
        const picks: Pick[] = [];
        pos.push(0, 0, 0);
        // The centre is a black hole: its pick star stays invisible.
        col.push(0, 0, 0);
        size.push(60);
        phase.push(0);
        picks.push({ type: 'core' });
        for (const folder of layout.folders) {
            const c = folderColor
                .get(folder.id)!
                .clone()
                .lerp(new THREE.Color(1, 1, 1), 0.25);
            pos.push(folder.position.x, folder.position.y, folder.position.z);
            col.push(c.r, c.g, c.b);
            size.push(
                Math.max(11, 22 - folder.depth * 3) +
                    Math.min(
                        8,
                        Math.sqrt(folder.noteCount + folder.childCount) * 1.6,
                    ),
            );
            phase.push(folder.id);
            picks.push({ type: 'folder', id: folder.id });
        }
        for (const note of layout.notes) {
            const base =
                note.folder_id !== null && folderColor.has(note.folder_id)
                    ? folderColor.get(note.folder_id)!
                    : new THREE.Color(0xfff1d6);
            // Recently changed notes glow brighter and a little bigger.
            const glow = ageGlow(note.updated_at);
            const c = base
                .clone()
                .lerp(new THREE.Color(1, 1, 1), 0.4)
                .multiplyScalar(glow);
            pos.push(note.position.x, note.position.y, note.position.z);
            col.push(c.r, c.g, c.b);
            size.push((note.pinned ? 9 : 6.5) * (0.85 + glow * 0.3));
            phase.push(note.id * 1.37);
            picks.push({ type: 'note', id: note.id });
        }
        const { points, highlight } = this.pointsOf(
            pos,
            col,
            size,
            phase,
            this.starMaterial(),
            picks.map((p) =>
                p.type === 'note' ? 2 : p.type === 'folder' ? 1 : 0,
            ),
        );
        points.renderOrder = 2;
        this.scene.add(points);
        this.stars = { points, picks, highlight, sizes: size };
        this.starRefs = [
            { x: 0, y: 0, z: 0 },
            ...layout.folders.map((f) => f.position),
            ...layout.notes.map((n) => n.position),
        ];
        this.radius = r;

        // --- Atmosphere: nebula per folder, glowing core ------------------------
        const glow = glowTexture();
        for (const folder of layout.folders) {
            const c = folderColor.get(folder.id)!;
            const size =
                (34 + Math.sqrt(folder.noteCount + folder.childCount) * 14) /
                Math.max(1, folder.depth * 0.7);
            const rnd = seeded(folder.id * 7 + 3);
            const sprites: THREE.Sprite[] = [];
            // Two overlapping clouds, slightly apart: looks less like a disc.
            for (let i = 0; i < 2; i++) {
                const sprite = new THREE.Sprite(
                    new THREE.SpriteMaterial({
                        map: glow,
                        color: c,
                        transparent: true,
                        opacity: i === 0 ? 0.2 : 0.12,
                        depthWrite: false,
                        blending: THREE.AdditiveBlending,
                    }),
                );
                const dx = (rnd() - 0.5) * size * 0.35;
                const dy = (rnd() - 0.5) * size * 0.15;
                const dz = (rnd() - 0.5) * size * 0.35;
                sprite.position.set(
                    folder.position.x + dx,
                    folder.position.y + dy,
                    folder.position.z + dz,
                );
                this.nebulaRefs.push({
                    sprite,
                    at: folder.position,
                    dx,
                    dy,
                    dz,
                });
                sprite.scale.setScalar(size * (i === 0 ? 1 : 1.6));
                this.scene.add(sprite);
                sprites.push(sprite);
            }
            this.nebulae.set(folder.id, sprites);
        }
        const coreGlow = new THREE.Sprite(
            new THREE.SpriteMaterial({
                map: glow,
                color: new THREE.Color(1, 0.78, 0.45),
                transparent: true,
                opacity: 0.55,
                depthWrite: false,
                blending: THREE.AdditiveBlending,
            }),
        );
        coreGlow.scale.setScalar(r * 0.34);
        (coreGlow.material as THREE.SpriteMaterial).opacity = 0.45;
        this.scene.add(coreGlow);
        this.addBlackHole(CORE_HOLE, glow);
        this.corona = new THREE.Sprite(
            new THREE.SpriteMaterial({
                map: glow,
                color: new THREE.Color(1, 0.55, 0.3),
                transparent: true,
                opacity: 0.18,
                depthWrite: false,
                blending: THREE.AdditiveBlending,
            }),
        );
        this.corona.scale.setScalar(r * 0.7);
        (this.corona.material as THREE.SpriteMaterial).opacity = 0.12;
        this.scene.add(this.corona);

        this.addCosmicNebulae(r);

        // --- Light pulses along the strings (not with reduced motion) ---------
        if (!this.reducedMotion) {
            const geometry = new THREE.BufferGeometry();
            geometry.setAttribute(
                'position',
                new THREE.Float32BufferAttribute([], 3),
            );
            this.pulses = {
                points: new THREE.Points(
                    geometry,
                    new THREE.PointsMaterial({
                        map: glow,
                        size: 5,
                        vertexColors: true,
                        transparent: true,
                        depthWrite: false,
                        blending: THREE.AdditiveBlending,
                    }),
                ),
                paths: [],
            };
            this.scene.add(this.pulses.points);
            this.buildPulses();
        }

        // --- Camera: tilted view on the whole galaxy, like a telescope ----------
        this.camera.position.set(0, r * 0.75, r * 1.2);
        this.controls.target.set(0, 0, 0);
        this.controls.minDistance = 8;
        this.controls.maxDistance = r * 6;
        this.controls.update();
    }

    /**
     * Kosmische Nebel: a few large, very faint clouds far behind everything
     * (they move with the camera like the sky) and a few glowing star-forming
     * regions in the galaxy disc. Few sprites, textures drawn once.
     */
    private addCosmicNebulae(r: number): void {
        const rnd = seeded(59);
        const sprite = (look: number, opacity: number): THREE.Sprite => {
            const [seed, a, b] = NEBULA_LOOKS[look];
            const material = new THREE.SpriteMaterial({
                map: nebulaTexture(seed, a, b),
                transparent: true,
                opacity,
                depthWrite: false,
                blending: THREE.AdditiveBlending,
                rotation: rnd() * Math.PI * 2,
            });
            const s = new THREE.Sprite(material);
            this.cosmicNebulae.push({
                sprite: s,
                turn: (rnd() - 0.5) * 0.004,
            });

            return s;
        };
        this.skyNebulae = new THREE.Group();
        for (let i = 0; i < 10; i++) {
            const s = sprite(i % 3, 0.28 + rnd() * 0.17);
            const u = rnd() * 2 - 1,
                t = rnd() * Math.PI * 2;
            const k = Math.sqrt(1 - u * u) * 3000;
            s.position.set(Math.cos(t) * k, u * 3000, Math.sin(t) * k);
            s.scale.setScalar(2600 + rnd() * 2000);
            s.renderOrder = -1;
            this.skyNebulae.add(s);
        }
        this.scene.add(this.skyNebulae);
        for (let i = 0; i < 5; i++) {
            // Mostly red/pink emission regions, one bluish reflection cloud.
            const s = sprite(i === 2 ? 1 : i % 2 === 0 ? 0 : 2, 0);
            const rr = r * (0.35 + rnd() * 0.6),
                t = rnd() * Math.PI * 2;
            s.position.set(
                Math.cos(t) * rr,
                (rnd() - 0.5) * 8,
                Math.sin(t) * rr,
            );
            s.scale.setScalar(r * (0.16 + rnd() * 0.18));
            s.userData.opacity = 0.3 + rnd() * 0.15;
            this.scene.add(s);
            this.discNebulae.push(s);
        }
    }

    /** Highlights the given picks and dims the rest (empty = normal view). */
    highlight(match: (pick: Pick) => boolean, active: boolean): void {
        if (!this.stars) {
            return;
        }
        const { picks, highlight } = this.stars;
        for (let i = 0; i < picks.length; i++) {
            highlight.setX(i, active && match(picks[i]) ? 1 : 0);
        }
        highlight.needsUpdate = true;
        const material = this.stars.points.material as THREE.ShaderMaterial;
        material.uniforms.dim.value = active ? 0.18 : 1;
    }

    setLinksVisible(visible: boolean): void {
        if (this.linkLines) {
            this.linkLines.visible = visible;
        }
        if (this.pulses) {
            this.pulses.points.visible = visible;
        }
    }

    /**
     * Draw these links brightly (the selected note's threads) and fade the
     * others; empty = all links normal again.
     */
    emphasizeLinks(links: Array<[number, number, boolean?]>): void {
        if (!this.activeLinks || !this.linkLines) {
            return;
        }
        this.activeLinks.geometry.dispose();
        this.activeLinks.geometry = this.linkGeometry(links);
        const shown = this.activeLinks.geometry.getAttribute('position').count;
        (this.linkLines.material as THREE.LineBasicMaterial).opacity =
            shown > 0 ? 0.12 : 0.4;
    }

    /**
     * Hide these notes and folders, and the threads of hidden notes
     * (collapsed folders, time travel).
     */
    hide(notes: Set<number>, folders: Set<number> = new Set()): void {
        this.hiddenNotes = notes;
        this.hiddenFolders = folders;
        for (const [id, sprites] of this.nebulae) {
            sprites.forEach((s) => (s.visible = !folders.has(id)));
        }
        for (const [id, dust] of this.folderDust) {
            dust.group.visible = !folders.has(id);
        }
        this.buildPulses();
        if (this.stars) {
            const { picks, sizes, points } = this.stars;
            const size = points.geometry.getAttribute('size');
            for (let i = 0; i < picks.length; i++) {
                size.setX(i, this.isHidden(picks[i]) ? 0 : sizes[i]);
            }
            size.needsUpdate = true;
        }
        if (this.linkLines) {
            this.linkLines.geometry.dispose();
            this.linkLines.geometry = this.linkGeometry(this.links);
        }
    }

    private isHidden(pick: Pick | undefined): boolean {
        return (
            (pick?.type === 'note' && this.hiddenNotes.has(pick.id)) ||
            (pick?.type === 'folder' && this.hiddenFolders.has(pick.id))
        );
    }

    /**
     * The centre of the galaxy: a black hole (like Sagittarius A* in the
     * Milky Way) – a dark sphere, a glowing accretion disc that swirls,
     * and a bright photon ring around it.
     */
    private addBlackHole(h: number, glow: THREE.Texture): void {
        const horizon = new THREE.Mesh(
            new THREE.SphereGeometry(h, 48, 32),
            new THREE.MeshBasicMaterial({ color: 0x000000 }),
        );
        horizon.renderOrder = -1;
        this.scene.add(horizon);

        const disc = new THREE.Mesh(
            new THREE.RingGeometry(h * 1.25, h * 5, 160, 1),
            new THREE.ShaderMaterial({
                uniforms: {
                    time: { value: 0 },
                    spin: { value: this.reducedMotion ? 0 : 1 },
                    inner: { value: h * 1.25 },
                    outer: { value: h * 5 },
                },
                vertexShader: /* glsl */ `
                    varying vec2 vPos;
                    void main() {
                        vPos = position.xy;
                        gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
                    }
                `,
                fragmentShader: /* glsl */ `
                    uniform float time;
                    uniform float spin;
                    uniform float inner;
                    uniform float outer;
                    varying vec2 vPos;
                    void main() {
                        float r = length(vPos);
                        float t = clamp((r - inner) / (outer - inner), 0.0, 1.0);
                        // Inner parts orbit faster: swirling streaks.
                        float a = atan(vPos.y, vPos.x) + spin * time * (0.9 / (0.25 + t));
                        float streaks = 0.65 + 0.35 * sin(a * 9.0 + t * 30.0) * sin(a * 3.0 - t * 12.0);
                        float glow = pow(1.0 - t, 2.4) * streaks;
                        vec3 hot = vec3(1.0, 0.96, 0.88);
                        vec3 warm = vec3(1.0, 0.62, 0.22);
                        vec3 col = mix(hot, warm, smoothstep(0.0, 0.45, t));
                        float edge = smoothstep(0.0, 0.04, t);
                        gl_FragColor = vec4(col * glow * 1.6, glow * edge);
                    }
                `,
                transparent: true,
                depthWrite: false,
                side: THREE.DoubleSide,
                blending: THREE.AdditiveBlending,
            }),
        );
        disc.rotation.x = -Math.PI / 2 + 0.12;
        this.materials.push(disc.material as THREE.ShaderMaterial);
        this.scene.add(disc);

        // Bright photon ring, always facing the camera (light bent around it).
        const ring = new THREE.Sprite(
            new THREE.SpriteMaterial({
                map: ringTexture(),
                color: new THREE.Color(1, 0.86, 0.66),
                transparent: true,
                opacity: 0.95,
                depthWrite: false,
                blending: THREE.AdditiveBlending,
            }),
        );
        ring.scale.setScalar(h * 3.1);
        this.scene.add(ring);
        const halo = new THREE.Sprite(
            new THREE.SpriteMaterial({
                map: glow,
                color: new THREE.Color(1, 0.7, 0.4),
                transparent: true,
                opacity: 0.35,
                depthWrite: false,
                blending: THREE.AdditiveBlending,
            }),
        );
        halo.scale.setScalar(h * 9);
        this.scene.add(halo);
    }

    /** One travelling pulse per visible string (at most 400). */
    private buildPulses(): void {
        if (!this.pulses) {
            return;
        }
        const paths: Array<{
            a: number;
            b: number;
            offset: number;
            speed: number;
        }> = [];
        const colors: number[] = [];
        for (const [a, b, galaxy] of this.links) {
            if (
                paths.length >= 400 ||
                this.hiddenNotes.has(a) ||
                this.hiddenNotes.has(b)
            ) {
                continue;
            }
            if (!this.notePositions.has(a) || !this.notePositions.has(b)) {
                continue;
            }
            const rnd = seeded(a * 31 + b);
            paths.push({ a, b, offset: rnd(), speed: 0.12 + rnd() * 0.12 });
            const c = (galaxy ? GALAXY_STRING : BOARD_STRING)
                .clone()
                .lerp(new THREE.Color(1, 1, 1), 0.35);
            colors.push(c.r, c.g, c.b);
        }
        const geometry = this.pulses.points.geometry;
        geometry.setAttribute(
            'position',
            new THREE.Float32BufferAttribute(
                new Float32Array(paths.length * 3),
                3,
            ),
        );
        geometry.setAttribute(
            'color',
            new THREE.Float32BufferAttribute(colors, 3),
        );
        this.pulses.paths = paths;
    }

    /** Pulses move, the core breathes, now and then a shooting star. */
    private animate(time: number): void {
        this.fadeDust();
        if (this.reducedMotion) {
            return;
        }
        if (this.corona) {
            this.corona.scale.setScalar(
                this.radius * (0.7 + Math.sin(time * 0.8) * 0.05),
            );
        }
        if (this.pulses && this.pulses.points.visible) {
            const position =
                this.pulses.points.geometry.getAttribute('position');
            this.pulses.paths.forEach((path, i) => {
                const pa = this.notePositions.get(path.a)!;
                const pb = this.notePositions.get(path.b)!;
                const t = (time * path.speed + path.offset) % 1;
                position.setXYZ(
                    i,
                    pa.x + (pb.x - pa.x) * t,
                    pa.y + (pb.y - pa.y) * t,
                    pa.z + (pb.z - pa.z) * t,
                );
            });
            position.needsUpdate = true;
        }
        this.updateShootingStar(time);
    }

    /**
     * Seen from far, the spiral arms around the core; coming closer to a
     * folder, its own dust disc; very close to a star, less dust.
     */
    private fadeDust(): void {
        const near = this.camera.position.distanceTo(this.controls.target);
        if (this.galaxyDust) {
            const material = this.galaxyDust.material as THREE.ShaderMaterial;
            material.uniforms.dim.value = THREE.MathUtils.clamp(
                (near - 12) / 140,
                0.12,
                1,
            );
            // Close up only part of the (mixed) stars: plenty for the eye, less
            // work for the phone. Far away all of them.
            const geometry = this.galaxyDust.geometry;
            const all = geometry.getAttribute('position').count;
            const share = THREE.MathUtils.clamp((near - 40) / 400, 0.3, 1);
            geometry.setDrawRange(0, Math.round(all * share));
            // Haze and lanes only from afar: close up they would be blurry discs.
            for (const extra of this.galaxyExtras) {
                extra.uniforms.dim.value = THREE.MathUtils.clamp(
                    (near - 150) / 350,
                    0,
                    1,
                );
            }
        }
        // Disc nebulae only from afar: close up they would be blurry patches.
        const far = THREE.MathUtils.clamp((near - 120) / 300, 0, 1);
        for (const s of this.discNebulae) {
            (s.material as THREE.SpriteMaterial).opacity =
                s.userData.opacity * far;
        }
        const camera = this.camera.position;
        for (const dust of this.folderDust.values()) {
            const d = camera.distanceTo(dust.group.position);
            const e = dust.extent;
            // Fade in from far away, fade out when (almost) at the folder.
            const comeCloser = 1 - THREE.MathUtils.smoothstep(d, e * 6, e * 20);
            const notTooClose = THREE.MathUtils.smoothstep(
                d,
                e * 0.12,
                e * 0.55,
            );
            // Very close to a single star (e.g. a note): thin the dust out.
            const zoomedIn = THREE.MathUtils.clamp((near - 10) / 50, 0.2, 1);
            const [stars, haze] = dust.materials;
            stars.uniforms.dim.value = comeCloser * notTooClose * zoomedIn;
            // The haze only from afar (a small galaxy), gone close up.
            haze.uniforms.dim.value =
                Math.max(comeCloser, 0.5) *
                THREE.MathUtils.smoothstep(d, e * 1.5, e * 5);
        }
    }

    private updateShootingStar(time: number): void {
        if (!this.shootingStar && time > this.nextShootingStar) {
            const rnd = Math.random;
            const angle = rnd() * Math.PI * 2;
            const from = new THREE.Vector3(
                Math.cos(angle) * this.radius * (1.6 + rnd()),
                this.radius * (0.4 + rnd() * 0.8),
                Math.sin(angle) * this.radius * (1.6 + rnd()),
            );
            const dir = new THREE.Vector3(
                rnd() - 0.5,
                -0.35 - rnd() * 0.3,
                rnd() - 0.5,
            ).normalize();
            const geometry = new THREE.BufferGeometry().setFromPoints([
                from.clone(),
                from.clone(),
            ]);
            geometry.setAttribute(
                'color',
                new THREE.Float32BufferAttribute([1, 1, 1, 0, 0, 0], 3),
            );
            const line = new THREE.Line(
                geometry,
                new THREE.LineBasicMaterial({
                    vertexColors: true,
                    transparent: true,
                    depthWrite: false,
                    blending: THREE.AdditiveBlending,
                }),
            );
            this.scene.add(line);
            this.shootingStar = { line, from, dir, start: time };
        }
        const star = this.shootingStar;
        if (!star) {
            return;
        }
        const t = (time - star.start) / 1.1;
        if (t >= 1) {
            this.scene.remove(star.line);
            star.line.geometry.dispose();
            (star.line.material as THREE.Material).dispose();
            this.shootingStar = null;
            this.nextShootingStar = time + 7 + Math.random() * 12;

            return;
        }
        const travel = this.radius * 1.4;
        const head = star.from.clone().addScaledVector(star.dir, travel * t);
        const tail = star.from
            .clone()
            .addScaledVector(star.dir, travel * Math.max(0, t - 0.18));
        const position = star.line.geometry.getAttribute('position');
        position.setXYZ(0, head.x, head.y, head.z);
        position.setXYZ(1, tail.x, tail.y, tail.z);
        position.needsUpdate = true;
        (star.line.material as THREE.LineBasicMaterial).opacity = Math.sin(
            t * Math.PI,
        );
    }

    /** Line segments between notes, leaving out hidden ones. */
    private linkGeometry(
        links: Array<[number, number, boolean?]>,
    ): THREE.BufferGeometry {
        const pts: number[] = [];
        const colors: number[] = [];
        const pairs: Array<[Vec3, Vec3]> = [];
        for (const [a, b, galaxy] of links) {
            const pa = this.notePositions.get(a),
                pb = this.notePositions.get(b);
            if (
                pa &&
                pb &&
                !this.hiddenNotes.has(a) &&
                !this.hiddenNotes.has(b)
            ) {
                pts.push(pa.x, pa.y, pa.z, pb.x, pb.y, pb.z);
                const c = galaxy ? GALAXY_STRING : BOARD_STRING;
                colors.push(c.r, c.g, c.b, c.r, c.g, c.b);
                pairs.push([pa, pb]);
            }
        }
        const geometry = new THREE.BufferGeometry();
        geometry.userData.pairs = pairs;
        geometry.setAttribute(
            'position',
            new THREE.Float32BufferAttribute(pts, 3),
        );
        geometry.setAttribute(
            'color',
            new THREE.Float32BufferAttribute(colors, 3),
        );

        return geometry;
    }

    setAutoRotate(on: boolean): void {
        this.controls.autoRotate = on;
    }

    /** Let the systems circle their folders (off: everything stands still). */
    setOrbits(on: boolean): void {
        this.orbitsRunning = on && !this.reducedMotion;
    }

    /** How fast orbits run: 1 = normal (not the camera auto-rotation). */
    setSpeed(speed: number): void {
        this.speed = speed;
    }

    /** Move every system along its orbit and let everything follow. */
    private moveSystems(dt: number): void {
        if (!this.layout || !this.orbitsRunning || dt <= 0) {
            return;
        }
        this.orbitTime += Math.min(dt, 0.1) * this.speed;
        advance(this.layout, this.orbitTime);
        for (const { sprite, turn } of this.cosmicNebulae) {
            sprite.material.rotation += turn * Math.min(dt, 0.1) * this.speed;
        }
        for (const material of this.discMaterials) {
            material.uniforms.spin.value = this.orbitTime;
        }

        if (this.stars) {
            const position =
                this.stars.points.geometry.getAttribute('position');
            this.starRefs.forEach((p, i) => position.setXYZ(i, p.x, p.y, p.z));
            position.needsUpdate = true;
            this.stars.points.geometry.computeBoundingSphere();
        }
        for (const { ring, center } of this.rings) {
            ring.position.set(center.x, center.y, center.z);
        }
        for (const n of this.nebulaRefs) {
            n.sprite.position.set(n.at.x + n.dx, n.at.y + n.dy, n.at.z + n.dz);
        }
        for (const d of this.dustRefs) {
            d.group.position.set(d.at.x, d.at.y, d.at.z);
        }
        if (this.spokeLines) {
            const position = this.spokeLines.geometry.getAttribute('position');
            this.spokePairs.forEach(([a, b], i) => {
                position.setXYZ(i * 2, a.x, a.y, a.z);
                position.setXYZ(i * 2 + 1, b.x, b.y, b.z);
            });
            position.needsUpdate = true;
        }
        for (const lines of [this.linkLines, this.activeLinks]) {
            const pairs = lines?.geometry.userData.pairs as
                | Array<[Vec3, Vec3]>
                | undefined;
            if (!lines || !pairs?.length) {
                continue;
            }
            const position = lines.geometry.getAttribute('position');
            pairs.forEach(([a, b], i) => {
                position.setXYZ(i * 2, a.x, a.y, a.z);
                position.setXYZ(i * 2 + 1, b.x, b.y, b.z);
            });
            position.needsUpdate = true;
        }
        if (this.selectedRef) {
            const p = this.selectedRef;
            this.selection.position.set(p.x, p.y, p.z);
        }
        // The camera travels along with the selected star.
        if (this.anchorRef && this.anchor) {
            const delta = new THREE.Vector3(
                this.anchorRef.x,
                this.anchorRef.y,
                this.anchorRef.z,
            ).sub(this.anchor);
            if (delta.lengthSq() > 0) {
                this.anchor.add(delta);
                this.camera.position.add(delta);
                this.controls.target.add(delta);
                if (this.flight) {
                    this.flight.from.add(delta);
                    this.flight.to.add(delta);
                    this.flight.fromTarget.add(delta);
                    this.flight.toTarget.add(delta);
                }
            }
        }
    }

    /** The star under a screen point (CSS pixels relative to the canvas). */
    pick(x: number, y: number): Pick | null {
        if (!this.stars) {
            return null;
        }
        const rect = this.renderer.domElement.getBoundingClientRect();
        const ndc = new THREE.Vector2(
            (x / rect.width) * 2 - 1,
            -(y / rect.height) * 2 + 1,
        );
        this.raycaster.setFromCamera(ndc, this.camera);
        const distance = this.camera.position.distanceTo(this.controls.target);
        this.raycaster.params.Points = {
            threshold: Math.max(0.8, distance * 0.018),
        };
        const picks = this.stars.picks;
        const hits = this.raycaster
            .intersectObject(this.stars.points)
            .filter((hit) => {
                const pick = picks[hit.index ?? 0];

                return !this.isHidden(pick);
            });
        if (hits.length === 0) {
            return null;
        }
        // Prefer the star closest to the ray; folders win over notes when close.
        hits.sort((a, b) => (a.distanceToRay ?? 0) - (b.distanceToRay ?? 0));

        return this.stars.picks[hits[0].index ?? 0] ?? null;
    }

    select(position: Vec3 | null, radius = 4): void {
        if (!position) {
            this.selection.visible = false;
            this.selectedRef = null;

            return;
        }
        this.selection.visible = true;
        this.selectedRef = position;
        this.selection.position.set(position.x, position.y, position.z);
        this.selection.scale.setScalar(radius);
    }

    /**
     * Make a star the anchor: fly there and orbit around it while it stays
     * selected. Panning is off and zooming goes towards the star (not the
     * cursor), so dragging always circles the star. null releases the anchor:
     * the centre of the galaxy becomes the pivot again.
     */
    focus(position: Vec3 | null, distance = 40, atLeast = 0): void {
        this.anchor = position
            ? new THREE.Vector3(position.x, position.y, position.z)
            : null;
        this.anchorRef = position;
        if (position) {
            const current = this.camera.position.distanceTo(
                this.controls.target,
            );
            this.controls.enablePan = false;
            this.controls.zoomToCursor = false;
            this.controls.minDistance = 3;
            // Already closer? Stay that close – but keep atLeast in view.
            this.flyTo(
                position,
                Math.max(Math.min(current, distance), atLeast),
            );

            return;
        }
        this.controls.enablePan = true;
        this.controls.zoomToCursor = true;
        this.controls.minDistance = 8;
        const centre = new THREE.Vector3(0, 0, 0);
        if (this.controls.target.distanceTo(centre) < 0.01) {
            return;
        }
        // Keep the camera where it is, turn the pivot back to the centre.
        this.flight = {
            from: this.camera.position.clone(),
            to: this.camera.position.clone(),
            fromTarget: this.controls.target.clone(),
            toTarget: centre,
            start: performance.now(),
            duration: this.reducedMotion ? 1 : 700,
            pivotOnly: true,
        };
    }

    /** Zoom towards (factor < 1) or away from (factor > 1) the current centre. */
    zoom(factor: number): void {
        const target = this.controls.target;
        const distance = this.camera.position.distanceTo(target);
        const next = Math.min(
            this.controls.maxDistance,
            Math.max(this.controls.minDistance, distance * factor),
        );
        this.flyTo({ x: target.x, y: target.y, z: target.z }, next);
    }

    /** Smooth flight to a point, keeping the current viewing direction. */
    flyTo(position: Vec3, distance: number): void {
        const target = new THREE.Vector3(position.x, position.y, position.z);
        const direction = this.camera.position
            .clone()
            .sub(this.controls.target)
            .normalize();
        this.flight = {
            from: this.camera.position.clone(),
            to: target.clone().add(direction.multiplyScalar(distance)),
            fromTarget: this.controls.target.clone(),
            toTarget: target,
            start: performance.now(),
            duration: this.reducedMotion ? 1 : 1100,
        };
    }

    /** Screen position of a world point, or null when behind the camera. */
    project(position: Vec3): { x: number; y: number; distance: number } | null {
        const v = new THREE.Vector3(position.x, position.y, position.z);
        const distance = v.distanceTo(this.camera.position);
        v.project(this.camera);
        if (v.z > 1) {
            return null;
        }
        const rect = this.renderer.domElement.getBoundingClientRect();

        return {
            x: ((v.x + 1) / 2) * rect.width,
            y: ((1 - v.y) / 2) * rect.height,
            distance,
        };
    }

    private resize(): void {
        const { clientWidth: w, clientHeight: h } = this.container;
        if (w === 0 || h === 0) {
            return;
        }
        this.renderer.setSize(w, h, false);
        this.renderer.domElement.style.width = '100%';
        this.renderer.domElement.style.height = '100%';
        this.camera.aspect = w / h;
        // Shift the image up so the pivot sits in the middle of the part
        // that is not covered by the card.
        if (this.bottomInset > 0) {
            this.camera.setViewOffset(w, h, 0, this.bottomInset / 2, w, h);
        } else {
            this.camera.clearViewOffset();
        }
        this.camera.updateProjectionMatrix();
    }

    /** Keep the pivot visible above a panel of this height (0 = none). */
    setBottomInset(px: number): void {
        this.bottomInset = Math.max(0, Math.round(px));
        this.resize();
    }

    private loop = (): void => {
        this.frame = requestAnimationFrame(this.loop);
        const time = this.clock.getElapsedTime();
        this.moveSystems(time - this.lastTime);
        this.lastTime = time;
        for (const material of this.materials) {
            material.uniforms.time.value = time;
        }

        if (this.flight) {
            const t = Math.min(
                1,
                (performance.now() - this.flight.start) / this.flight.duration,
            );
            const e = t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
            if (!this.flight.pivotOnly) {
                this.camera.position.lerpVectors(
                    this.flight.from,
                    this.flight.to,
                    e,
                );
            }
            this.controls.target.lerpVectors(
                this.flight.fromTarget,
                this.flight.toTarget,
                e,
            );
            if (t >= 1) {
                this.flight = null;
            }
        }

        this.animate(time);
        this.controls.update();
        this.skyNebulae?.position.copy(this.camera.position);
        this.selection.lookAt(this.camera.position);
        this.renderer.render(this.scene, this.camera);
        this.onFrame?.();
    };

    dispose(): void {
        cancelAnimationFrame(this.frame);
        this.resizeObserver.disconnect();
        this.controls.dispose();
        this.scene.traverse((object) => {
            const mesh = object as THREE.Mesh;
            mesh.geometry?.dispose();
            const material = mesh.material as
                | THREE.Material
                | THREE.Material[]
                | undefined;
            (Array.isArray(material)
                ? material
                : material
                  ? [material]
                  : []
            ).forEach((m) => m.dispose());
        });
        this.renderer.dispose();
        this.renderer.domElement.remove();
    }
}

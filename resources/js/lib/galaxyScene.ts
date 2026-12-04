import * as THREE from 'three';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';
import { DEFAULT_FOLDER_COLOR } from '@/lib/folderColors';
import { folderSystem, milkyWay } from '@/lib/galaxyDust';
import type { DiscMotion, DiscStar } from '@/lib/galaxyDust';
import {
    advance,
    ageGlow,
    CORE_HOLE,
    seeded,
    wormholeSize,
} from '@/lib/galaxyLayout';
import type { GalaxyLayout, Vec3 } from '@/lib/galaxyLayout';

export type Pick =
    | { type: 'core' }
    | { type: 'folder'; id: number }
    | { type: 'note'; id: number };

/**
 * Many soft glows (folder nebulae, cluster halos) in one draw call: one
 * camera-facing quad per instance, sized in world units like a sprite.
 */
const GLOW_VERTEX = /* glsl */ `
attribute vec3 center;
attribute float size;
attribute vec4 tint;
varying vec2 vUv;
varying vec4 vTint;
void main() {
    vUv = uv;
    vTint = tint;
    vec4 mv = modelViewMatrix * vec4(center, 1.0);
    mv.xy += position.xy * size;
    gl_Position = projectionMatrix * mv;
}
`;
const GLOW_FRAGMENT = /* glsl */ `
uniform sampler2D map;
varying vec2 vUv;
varying vec4 vTint;
void main() {
    vec4 t = texture2D(map, vUv);
    gl_FragColor = vec4(vTint.rgb * t.rgb, t.a * vTint.a);
    #include <colorspace_fragment>
}
`;

const STAR_VERTEX = /* glsl */ `
    attribute float size;
    attribute vec3 color;
    attribute float phase;
    attribute float highlight;
    attribute float kind; // 0 = core/background, 1 = sun (top folder), 2 = note, 3 = planet (2nd level), 4 = moon (deeper)
    uniform float time;
    uniform float pixelRatio;
    uniform float dim;
    uniform float twinkle;
    varying vec3 vColor;
    varying float vAlpha;
    varying float vNear;
    varying float vKind;
    void main() {
        vKind = kind;
        // Size 0 = hidden (notes of a collapsed folder).
        if (size <= 0.0) {
            gl_Position = vec4(2.0, 2.0, 2.0, 1.0);
            gl_PointSize = 0.0;
            return;
        }
        vec4 mv = modelViewMatrix * vec4(position, 1.0);
        // Notes come forward when the camera is near: crisper and a bit larger.
        vNear = kind > 1.5 && kind < 2.5 ? smoothstep(90.0, 12.0, -mv.z) : 0.0;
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
    // Only the star points (STAR_VERTEX) have these; the dust (DUST_VERTEX) shares this shader.
    varying float vNear;
    varying float vKind;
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
        #ifdef NOTE_EMPHASIS
        // Folders are solid balls inside their soft glow: a sun (top level)
        // glows, planets and moons are lit from one side – unlike the notes,
        // which stay small points of light.
        if (vKind > 0.5 && vKind < 1.5 || vKind > 2.5) {
            bool sun = vKind < 1.5;
            float rb = sun ? 0.2 : (vKind < 3.5 ? 0.16 : 0.12);
            if (sun) {
                rgb += vColor * 0.6 * pow(smoothstep(0.5, 0.0, d), 3.0);
            }
            if (d < rb) {
                vec2 p = (gl_PointCoord - 0.5) / rb;
                float z = sqrt(max(0.0, 1.0 - dot(p, p)));
                vec3 n = vec3(p.x, -p.y, z);
                float diff = max(dot(n, normalize(vec3(-0.55, 0.5, 0.67))), 0.0);
                vec3 ball = sun
                    ? mix(vColor * 1.3, vec3(1.0, 0.96, 0.82), pow(z, 1.5))
                    : vColor * (0.18 + 1.05 * diff) + vec3(pow(diff, 24.0) * 0.18);
                float edge = smoothstep(rb, rb * 0.88, d);
                rgb = mix(rgb, ball, edge);
                a = max(a, edge * max(vAlpha, 0.55));
            }
        }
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
 * A wormhole, always facing the camera. Through the throat lies the sky of
 * the other side: lensing squeezes it towards the rim, so its stars crowd
 * and stretch there. A thin Einstein ring of bent light (a little brighter
 * on one side), a fainter second image of it and a soft glow of lensed
 * light around. Turns with the orbits (time = orbitTime).
 */
const WORMHOLE_VERTEX = /* glsl */ `
    uniform float size;
    varying vec2 vUv;
    void main() {
        vUv = position.xy * 2.0;
        vec4 mv = modelViewMatrix * vec4(0.0, 0.0, 0.0, 1.0);
        mv.xy += position.xy * size;
        gl_Position = projectionMatrix * mv;
    }
`;
const WORMHOLE_FRAGMENT = /* glsl */ `
    uniform float time;
    uniform vec3 tint;
    varying vec2 vUv;
    float hash(vec2 p) {
        return fract(sin(dot(p, vec2(127.1, 311.7))) * 43758.5453);
    }
    void main() {
        float r = length(vUv);
        if (r > 1.0) discard;
        float a = atan(vUv.y, vUv.x);
        const float throat = 0.45;
        float q = min(r / throat, 0.999);
        // The other side: depth grows without end towards the rim.
        float depth = q / sqrt(1.0 - q * q);
        float turn = a + time * 0.12 + depth * 0.25;
        vec2 sky = vec2(cos(turn), sin(turn)) * depth * 6.0;
        vec2 cell = floor(sky);
        vec2 f = fract(sky) - 0.5;
        float h = hash(cell);
        vec2 off = vec2(hash(cell + 3.1), hash(cell + 7.7)) - 0.5;
        float star = step(0.8, h) * smoothstep(0.22, 0.0, length(f - off * 0.5)) * (h - 0.8) * 6.0;
        float core = exp(-depth * depth * 2.5);
        vec3 far = vec3(0.008, 0.01, 0.025) + (tint * 0.12 + vec3(0.1, 0.1, 0.15)) * core;
        vec3 inside = (far + vec3(star) * (0.5 + 0.5 * core)) * (0.35 + 0.65 * smoothstep(1.0, 0.75, q));
        float isInside = step(r, throat);

        // x * x, not pow(): pow of a negative number is undefined in GLSL.
        float dr = (r - throat) / 0.03;
        float ring = exp(-dr * dr);
        float dr2 = (r - throat * 1.13) / 0.014;
        float second = exp(-dr2 * dr2) * 0.3;
        float doppler = 0.5 + 0.5 * cos(a - 0.7);
        float outer = (1.0 - isInside) * pow(1.0 - (r - throat) / (1.0 - throat), 3.0);
        vec3 ringCol = mix(vec3(0.72, 0.82, 1.0), vec3(1.0, 0.96, 0.88), doppler);
        vec3 glowCol = tint * 0.35 + vec3(0.25, 0.3, 0.45);
        vec3 col = inside * isInside
            + ringCol * (ring * (0.5 + 1.3 * doppler) + second)
            + glowCol * outer * 0.3;
        float alpha = max(isInside, clamp(ring + second + outer * 0.25, 0.0, 1.0));
        gl_FragColor = vec4(col, alpha);
    }
`;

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
    private readonly materials: THREE.ShaderMaterial[] = [];
    private stars: StarLayer | null = null;
    private linkLines: THREE.LineSegments | null = null;
    /** Brighter copies of the links of the selected note. */
    private activeLinks: THREE.LineSegments | null = null;
    private notePositions = new Map<number, Vec3>();
    private links: Array<[number, number, boolean?]> = [];
    /** Soft coloured clouds around folders (hidden with the folder). */
    private nebulae = new Map<number, THREE.Object3D[]>();
    /** Wormholes (folders with merged deeper levels): zoom in to pass. */
    private wormholes: Array<{
        mesh: THREE.Mesh;
        material: THREE.ShaderMaterial;
        folder: number;
        size: number;
        /** Only after the camera was away: no pass right after coming out. */
        armed: boolean;
    }> = [];
    /** Zoomed far out (only set for a folder's own galaxy): leave it. */
    private leaveArmed = false;
    /** The camera came close enough to pass through this folder's wormhole. */
    onWormhole: ((folderId: number) => void) | null = null;
    /** The camera went far out of the galaxy. */
    onLeave: (() => void) | null = null;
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
            stars: THREE.Points;
            haze: THREE.Points;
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
        sprite: THREE.Object3D;
        at: Vec3;
        dx: number;
        dy: number;
        dz: number;
    }> = [];
    /** Folder nebulae and cluster halos, all in one instanced mesh. */
    private glows: {
        mesh: THREE.Mesh;
        refs: Array<{
            at: Vec3;
            dx: number;
            dy: number;
            dz: number;
            size: number;
            folder: number;
        }>;
    } | null = null;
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
        // On sharp screens (phones) edge smoothing is invisible but costs the
        // phone GPUs a lot of memory and bandwidth.
        this.renderer = new THREE.WebGLRenderer({
            antialias: window.devicePixelRatio < 2,
            alpha: true,
            powerPreference: 'high-performance',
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
        // Left turns, middle (wheel pressed) and right move freely.
        this.controls.mouseButtons = {
            LEFT: THREE.MOUSE.ROTATE,
            MIDDLE: THREE.MOUSE.PAN,
            RIGHT: THREE.MOUSE.PAN,
        };
        // Panning is off while a star is the pivot – except with the middle button.
        const dom = this.renderer.domElement;
        dom.addEventListener(
            'pointerdown',
            (event) => {
                if (event.button === 1) {
                    this.controls.enablePan = true;
                }
            },
            true,
        );
        dom.addEventListener('pointerup', () => {
            this.controls.enablePan = this.anchor === null;
        });
        // No autoscroll cross on a middle click.
        dom.addEventListener('mousedown', (event) => {
            if (event.button === 1) {
                event.preventDefault();
            }
        });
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
    private discOf(stars: DiscStar[], o: DiscMotion): THREE.Points {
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

        // --- Galaxy dust: the Milky Way around the centre (see galaxyDust.ts).
        const milky = milkyWay(layout, random);
        this.galaxyDust = this.discOf(milky.stars, milky.motion);
        this.scene.add(this.galaxyDust);
        for (const [extra, look] of [
            [milky.haze, 'haze'],
            [milky.lanes, 'lanes'],
        ] as const) {
            const points = this.discOf(extra, { ...milky.motion, look });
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
            // A globular cluster is its own notes, no dust disc around it.
            if (folder.cluster) {
                continue;
            }
            const system = folderSystem(
                folder,
                folderColor.get(folder.id) ?? new THREE.Color(1, 1, 1),
                scale,
            );
            const points = this.discOf(system.stars, system.motion);
            const hazePoints = this.discOf(system.haze, {
                ...system.motion,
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
                stars: points,
                haze: hazePoints,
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
        const folderOf = new Map(layout.folders.map((f) => [f.id, f]));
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
            // A wormhole's star is only a faint glint in its throat.
            const hole = folder.mergedCount > 0 ? 0.3 : 1;
            pos.push(folder.position.x, folder.position.y, folder.position.z);
            col.push(c.r * hole, c.g * hole, c.b * hole);
            size.push(
                (Math.max(11, 22 - folder.depth * 3) +
                    Math.min(
                        8,
                        Math.sqrt(folder.noteCount + folder.childCount) * 1.6,
                    )) *
                    (hole < 1 ? 0.5 : 1) *
                    // Suns bigger than planets, planets bigger than moons.
                    (folder.depth === 1 ? 1.35 : folder.depth === 2 ? 1 : 0.85),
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
            picks.map((p) => {
                if (p.type === 'note') {
                    return 2;
                }
                const folder = p.type === 'folder' ? folderOf.get(p.id) : null;
                // A wormhole's star stays a faint glint (kind 0).
                if (!folder || folder.mergedCount > 0) {
                    return 0;
                }

                return folder.depth === 1 ? 1 : folder.depth === 2 ? 3 : 4;
            }),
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
        const glows: Array<{
            at: Vec3;
            dx: number;
            dy: number;
            dz: number;
            size: number;
            folder: number;
            color: THREE.Color;
            opacity: number;
        }> = [];
        for (const folder of layout.folders) {
            const c = folderColor.get(folder.id)!;
            const size =
                (34 + Math.sqrt(folder.noteCount + folder.childCount) * 14) /
                Math.max(1, folder.depth * 0.7);
            const rnd = seeded(folder.id * 7 + 3);
            // Two overlapping clouds, slightly apart: looks less like a disc.
            for (let i = 0; i < 2; i++) {
                glows.push({
                    at: folder.position,
                    dx: (rnd() - 0.5) * size * 0.35,
                    dy: (rnd() - 0.5) * size * 0.15,
                    dz: (rnd() - 0.5) * size * 0.35,
                    size: size * (i === 0 ? 1 : 1.6),
                    folder: folder.id,
                    color: c,
                    // Dimmer around a wormhole, so its dark throat shows.
                    opacity:
                        (i === 0 ? 0.2 : 0.12) *
                        (folder.mergedCount > 0 ? 0.35 : 1),
                });
            }
            // Globular cluster: a warm halo of old stars around the ball.
            if (folder.cluster) {
                glows.push({
                    at: folder.position,
                    dx: 0,
                    dy: 0,
                    dz: 0,
                    size: folder.extent * 2.6,
                    folder: folder.id,
                    color: c.clone().lerp(new THREE.Color(1, 0.85, 0.6), 0.6),
                    opacity: 0.32,
                });
            }
            // Wormhole: the way to the levels too deep for this galaxy.
            if (folder.mergedCount > 0) {
                const size = wormholeSize(
                    folder.beyondCount + folder.mergedCount,
                );
                const material = new THREE.ShaderMaterial({
                    uniforms: {
                        time: { value: this.orbitTime },
                        size: { value: size },
                        tint: { value: c.clone() },
                    },
                    vertexShader: WORMHOLE_VERTEX,
                    fragmentShader: WORMHOLE_FRAGMENT,
                    transparent: true,
                    premultipliedAlpha: true,
                    depthWrite: false,
                });
                const hole = new THREE.Mesh(
                    new THREE.PlaneGeometry(1, 1),
                    material,
                );
                // The plane is only 1 wide, the shader makes it `size`.
                hole.frustumCulled = false;
                // Over the stars (they write no depth): the folder's own
                // star must not shine out of the throat.
                hole.renderOrder = 5;
                hole.position.set(
                    folder.position.x,
                    folder.position.y,
                    folder.position.z,
                );
                this.nebulaRefs.push({
                    sprite: hole,
                    at: folder.position,
                    dx: 0,
                    dy: 0,
                    dz: 0,
                });
                this.scene.add(hole);
                this.nebulae.set(folder.id, [hole]);
                this.wormholes.push({
                    mesh: hole,
                    material,
                    folder: folder.id,
                    size,
                    armed: false,
                });
            }
        }
        if (glows.length) {
            const geometry = new THREE.InstancedBufferGeometry();
            const quad = new THREE.PlaneGeometry(1, 1);
            geometry.index = quad.index;
            geometry.setAttribute('position', quad.getAttribute('position'));
            geometry.setAttribute('uv', quad.getAttribute('uv'));
            geometry.instanceCount = glows.length;
            const centers = new Float32Array(glows.length * 3);
            const tints = new Float32Array(glows.length * 4);
            glows.forEach((g, i) => {
                centers.set(
                    [g.at.x + g.dx, g.at.y + g.dy, g.at.z + g.dz],
                    i * 3,
                );
                tints.set([g.color.r, g.color.g, g.color.b, g.opacity], i * 4);
            });
            geometry.setAttribute(
                'center',
                new THREE.InstancedBufferAttribute(centers, 3),
            );
            geometry.setAttribute(
                'size',
                new THREE.InstancedBufferAttribute(
                    new Float32Array(glows.map((g) => g.size)),
                    1,
                ),
            );
            geometry.setAttribute(
                'tint',
                new THREE.InstancedBufferAttribute(tints, 4),
            );
            const mesh = new THREE.Mesh(
                geometry,
                new THREE.ShaderMaterial({
                    uniforms: { map: { value: glow } },
                    vertexShader: GLOW_VERTEX,
                    fragmentShader: GLOW_FRAGMENT,
                    transparent: true,
                    depthWrite: false,
                    blending: THREE.AdditiveBlending,
                }),
            );
            mesh.frustumCulled = false;
            this.scene.add(mesh);
            this.glows = { mesh, refs: glows };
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
        if (this.glows) {
            const size = this.glows.mesh.geometry.getAttribute('size');
            this.glows.refs.forEach((g, i) =>
                size.setX(i, folders.has(g.folder) ? 0 : g.size),
            );
            size.needsUpdate = true;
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
            // Faded out completely: not drawn at all (two draw calls per folder).
            dust.stars.visible = stars.uniforms.dim.value > 0.001;
            dust.haze.visible = haze.uniforms.dim.value > 0.001;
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
        for (const hole of this.wormholes) {
            hole.material.uniforms.time.value = this.orbitTime;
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
        if (this.glows) {
            const center = this.glows.mesh.geometry.getAttribute('center');
            this.glows.refs.forEach((g, i) =>
                center.setXYZ(i, g.at.x + g.dx, g.at.y + g.dy, g.at.z + g.dz),
            );
            center.needsUpdate = true;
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

    /**
     * The star under a screen point (CSS pixels relative to the canvas):
     * the one closest on the SCREEN within `reach` pixels, whatever its
     * distance from the camera (a world-space threshold missed far stars).
     * Folders win over notes when close; the black hole counts its whole disc.
     */
    pick(x: number, y: number, reach = 22): Pick | null {
        if (!this.stars) {
            return null;
        }
        const rect = this.renderer.domElement.getBoundingClientRect();
        const { points, picks } = this.stars;
        const position = points.geometry.getAttribute('position');
        const focal =
            rect.height / 2 / Math.tan((this.camera.fov * Math.PI) / 360);
        const v = new THREE.Vector3();
        let best: Pick | null = null;
        let bestScore = Infinity;
        for (let i = 0; i < picks.length; i++) {
            const pick = picks[i];
            if (this.isHidden(pick)) {
                continue;
            }
            v.fromBufferAttribute(position, i)
                .applyMatrix4(points.matrixWorld)
                .applyMatrix4(this.camera.matrixWorldInverse);
            const depth = -v.z;
            if (depth < 0.5) {
                continue; // behind the camera
            }
            const dist = Math.hypot(
                rect.width / 2 + (v.x / depth) * focal - x,
                rect.height / 2 - (v.y / depth) * focal - y,
            );
            const disc = pick.type === 'core' ? (CORE_HOLE / depth) * focal : 0;
            const score =
                Math.max(0, dist - disc) - (pick.type === 'folder' ? 6 : 0);
            if (score <= reach && score < bestScore) {
                bestScore = score;
                best = pick;
            }
        }

        return best;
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
    focus(
        position: Vec3 | null,
        distance = 40,
        atLeast = 0,
        duration = 1100,
    ): void {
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
                duration,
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
    flyTo(position: Vec3, distance: number, duration = 1100): void {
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
            duration: this.reducedMotion ? 1 : duration,
        };
    }

    /**
     * Arrived through a wormhole: the galaxy starts small in the dark and
     * the camera slowly comes closer to the overview.
     */
    arrive(): void {
        const to = new THREE.Vector3(0, this.radius * 0.75, this.radius * 1.2);
        this.camera.position.copy(to).multiplyScalar(5.5 / 1.42);
        this.controls.target.set(0, 0, 0);
        this.flight = {
            from: this.camera.position.clone(),
            to,
            fromTarget: new THREE.Vector3(),
            toTarget: new THREE.Vector3(),
            start: performance.now(),
            duration: this.reducedMotion ? 1 : 3600,
        };
    }

    /** Came back out of a wormhole: start in its throat and back away. */
    emerge(position: Vec3): void {
        const direction = this.camera.position
            .clone()
            .sub(this.controls.target)
            .normalize();
        this.controls.target.set(position.x, position.y, position.z);
        this.camera.position
            .copy(this.controls.target)
            .add(direction.multiplyScalar(2));
        this.focus(position, 70, 70, 2600);
    }

    /** Pass through a wormhole or out of the galaxy, by zooming. */
    private checkPassages(): void {
        const camera = this.camera.position;
        for (const hole of this.wormholes) {
            if (!hole.mesh.visible) {
                continue;
            }
            const distance = camera.distanceTo(hole.mesh.position);
            // About where the throat fills the view.
            const near = Math.max(hole.size * 0.45, 3.5);
            if (distance > near * 3) {
                hole.armed = true;
            } else if (hole.armed && distance < near && this.onWormhole) {
                hole.armed = false;
                this.onWormhole(hole.folder);

                return;
            }
        }
        if (!this.onLeave) {
            return;
        }
        const distance = camera.distanceTo(this.controls.target);
        if (distance < this.radius * 4) {
            this.leaveArmed = true;
        } else if (this.leaveArmed && distance > this.radius * 5.2) {
            this.leaveArmed = false;
            this.onLeave();
        }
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
        this.checkPassages();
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

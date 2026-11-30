import { router } from '@inertiajs/vue3';
import { updateTheme } from '@/composables/useAppearance';
import type { Appearance } from '@/types';

/**
 * Looks of the app (per account, App\Support\Themes on the server).
 * The CSS for each lives in resources/css/app.css under [data-theme="…"].
 */
export type ThemeId = 'default' | 'xp';

export const THEMES: Array<{
    id: ThemeId;
    name: string;
    description: string;
    /** Only a light version exists. */
    lightOnly: boolean;
}> = [
    {
        id: 'default',
        name: 'Standard',
        description: 'Schlicht mit Bernstein-Akzenten, hell und dunkel.',
        lightOnly: false,
    },
    {
        id: 'xp',
        name: 'Windows XP',
        description:
            'Blaue Fenster mit Titelleiste, beige Flächen, grüner Start-Knopf – im Stil von 2001.',
        lightOnly: true,
    },
];

export function isLightOnly(theme: string | undefined): boolean {
    return THEMES.some((t) => t.id === theme && t.lightOnly);
}

/** Switches the look right away (the server stores it separately). */
export function applyTheme(theme: string | undefined): void {
    if (typeof document === 'undefined') {
        return;
    }
    const id = THEMES.some((t) => t.id === theme)
        ? (theme as ThemeId)
        : 'default';
    document.documentElement.dataset.theme = id;

    let appearance: Appearance = 'system';
    try {
        appearance =
            (localStorage.getItem('appearance') as Appearance) || 'system';
    } catch {
        // private mode
    }
    updateTheme(appearance);
}

/** After login/logout Inertia does not reload the page: follow the account's theme. */
export function initializeThemes(): void {
    router.on('navigate', (event) => {
        const user = event.detail.page.props.auth?.user as
            | { theme?: string }
            | null
            | undefined;
        const theme = user?.theme ?? 'default';
        if (document.documentElement.dataset.theme !== theme) {
            applyTheme(theme);
        }
    });
}

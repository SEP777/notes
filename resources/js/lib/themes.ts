import { router } from '@inertiajs/vue3';
import { updateTheme } from '@/composables/useAppearance';
import type { Appearance } from '@/types';

/**
 * Looks of the app (per account). The list comes from the server
 * (App\Support\Themes: core, addons, own themes); core and addon CSS lives
 * under [data-theme="…"], own themes get their CSS from the server.
 */
export type ThemeInfo = {
    id: string;
    name: string;
    description: string;
    /** Only a light version exists. */
    lightOnly: boolean;
    own: boolean;
    light?: Record<string, string>;
    dark?: Record<string, string> | null;
};

/** Switches the look right away (the server stores it separately). */
export function applyTheme(theme: string | undefined, lightOnly = false): void {
    if (typeof document === 'undefined') {
        return;
    }
    document.documentElement.dataset.theme = theme || 'default';
    document.documentElement.dataset.lightOnly = lightOnly ? '1' : '0';

    let appearance: Appearance = 'system';
    try {
        appearance =
            (localStorage.getItem('appearance') as Appearance) || 'system';
    } catch {
        // private mode
    }
    updateTheme(appearance);
}

/** CSS of the user's own themes (made by the server, colour values only). */
export function setOwnThemeCss(css: string): void {
    const style = document.getElementById('user-themes');
    if (style && style.textContent !== css) {
        style.textContent = css;
    }
}

/** After login/logout Inertia does not reload the page: follow the account's theme. */
export function initializeThemes(): void {
    router.on('navigate', (event) => {
        const current = event.detail.page.props.theme as
            | { id: string; lightOnly: boolean; css: string }
            | undefined;
        if (!current) {
            return;
        }
        const { id: theme, lightOnly, css } = current;
        // The settings page puts the CSS of all own themes there itself.
        const style = document.getElementById('user-themes');
        if (style && css && !style.textContent?.includes(css)) {
            style.textContent = css;
        }
        if (
            document.documentElement.dataset.theme !== theme ||
            (document.documentElement.dataset.lightOnly === '1') !== lightOnly
        ) {
            applyTheme(theme, lightOnly);
        }
    });
}

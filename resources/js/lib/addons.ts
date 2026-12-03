import type { Component, DefineComponent } from 'vue';
import { defineAsyncComponent } from 'vue';

/**
 * Addons bring their own Vue files in addons/<id>/resources/js; they are
 * bundled at build time (an addon needs a build, like an update). Pages are
 * named "<id>::<Page>" (Inertia::render('hello::Index')), components for
 * slots "<Name>" inside the addon (see App\Addons\Addon::slot).
 */
type Module = { default: DefineComponent };

const pages = import.meta.glob<Module>('../pages/**/*.vue');
const addonPages = import.meta.glob<Module>(
    '../../../addons/*/resources/js/pages/**/*.vue',
);
const addonComponents = import.meta.glob<Module>(
    '../../../addons/*/resources/js/components/**/*.vue',
);

/** One entry in a named place of the UI. */
export type AddonSlotEntry = {
    addon: string;
    slot: string;
    label?: string;
    href?: string;
    component?: string;
};

export type AddonSlots = Partial<Record<string, AddonSlotEntry[]>>;

export async function resolvePage(name: string): Promise<DefineComponent> {
    const [addon, page] = name.includes('::') ? name.split('::') : [];
    const load = addon
        ? addonPages[`../../../addons/${addon}/resources/js/pages/${page}.vue`]
        : pages[`../pages/${name}.vue`];
    if (!load) {
        throw new Error(`Page not found: ${name}`);
    }

    return (await load()).default;
}

const loaded = new Map<string, Component>();

/** The component of a slot entry, or null if the addon has no such file. */
export function addonComponent(entry: AddonSlotEntry): Component | null {
    const key = `../../../addons/${entry.addon}/resources/js/components/${entry.component}.vue`;
    const load = addonComponents[key];
    if (!entry.component || !load) {
        return null;
    }
    if (!loaded.has(key)) {
        loaded.set(
            key,
            defineAsyncComponent(async () => (await load()).default),
        );
    }

    return loaded.get(key) ?? null;
}

/**
 * Folder colours that fit the app's amber look. null = default (amber).
 * Any other #rrggbb can be picked with the colour picker.
 */
export const FOLDER_COLORS: Array<{ value: string; name: string }> = [
    { value: '#f97316', name: 'Orange' },
    { value: '#ef4444', name: 'Rot' },
    { value: '#ec4899', name: 'Pink' },
    { value: '#a855f7', name: 'Lila' },
    { value: '#6366f1', name: 'Indigo' },
    { value: '#3b82f6', name: 'Blau' },
    { value: '#0ea5e9', name: 'Himmelblau' },
    { value: '#14b8a6', name: 'Türkis' },
    { value: '#22c55e', name: 'Grün' },
    { value: '#84cc16', name: 'Limette' },
    { value: '#78716c', name: 'Stein' },
];

export const DEFAULT_FOLDER_COLOR = '#f59e0b';

export function isPaletteColor(color: string | null): boolean {
    return color === null || FOLDER_COLORS.some((c) => c.value === color);
}

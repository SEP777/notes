import { ref } from 'vue';

/** Open state of the command palette (Ctrl+K), shared with the sidebar button. */
export const paletteOpen = ref(false);

export const isPaletteKey = (event: KeyboardEvent) =>
    (event.ctrlKey || event.metaKey) &&
    !event.altKey &&
    event.key.toLowerCase() === 'k';

/** Opens or closes the palette; real fullscreen would hide the dialog. */
export function togglePalette(): void {
    if (!paletteOpen.value && document.fullscreenElement) {
        void document.exitFullscreen().catch(() => {});
    }
    paletteOpen.value = !paletteOpen.value;
}

/**
 * Inside a field of the overview (iframe) there is no palette: Ctrl+K is
 * handed to the overview, so it is the same search everywhere.
 */
export function forwardPaletteKey(): () => void {
    const handler = (event: KeyboardEvent) => {
        if (isPaletteKey(event)) {
            event.preventDefault();
            event.stopPropagation();
            window.parent.postMessage(
                { type: 'notes:palette' },
                window.location.origin,
            );
        }
    };
    window.addEventListener('keydown', handler, true);

    return () => window.removeEventListener('keydown', handler, true);
}

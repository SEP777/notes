/**
 * Copies text. The Clipboard API needs HTTPS (true on the server); the old
 * execCommand path covers plain-HTTP setups like a local test on a phone.
 * `source` is the field that holds the selection for the fallback.
 */
export async function copyText(
    text: string,
    source?: HTMLTextAreaElement | HTMLInputElement,
): Promise<boolean> {
    try {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(text);

            return true;
        }
    } catch {
        // fall through to the fallback
    }

    if (!source) {
        return false;
    }

    const { selectionStart, selectionEnd } = source;
    source.focus();
    const ok = document.execCommand('copy');
    source.setSelectionRange(selectionStart, selectionEnd);

    return ok;
}

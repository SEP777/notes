import { linkPreview } from '@/routes';

export type LinkPreview = { title: string | null; description: string | null };

/** The text is nothing but one web address. */
export function loneUrl(text: string): string | null {
    const trimmed = text.trim();

    return /^https?:\/\/\S+$/i.test(trimmed) ? trimmed : null;
}

/** The first web address in a text. */
export function firstUrl(text: string): string | null {
    return text.match(/https?:\/\/\S+/i)?.[0] ?? null;
}

/** Title and description of the page; null if it can't be read. */
export async function fetchLinkPreview(
    url: string,
): Promise<LinkPreview | null> {
    try {
        const res = await fetch(linkPreview({ query: { url } }).url, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        if (!res.ok) {
            return null;
        }
        const data = (await res.json()) as LinkPreview;

        return data.title || data.description ? data : null;
    } catch {
        return null;
    }
}

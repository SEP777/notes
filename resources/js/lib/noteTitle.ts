/**
 * Same rule as App\Models\Note::cleanTitle(): spaces around the title are
 * dropped, a title of only spaces counts as no title.
 */
export function cleanTitle(value: string | null | undefined): string | null {
    const trimmed = (value ?? '').replace(/^[\s  -​ 　﻿]+|[\s  -​ 　﻿]+$/g, '');

    return trimmed === '' ? null : trimmed;
}

/** First non-empty line of a text; a Markdown heading loses its "#". */
export function firstLine(text: string): string {
    return (
        text
            .split(/\r?\n/)
            .map((line) => line.replace(/^\s*#{1,6}\s+/, '').trim())
            .find((line) => line !== '') ?? ''
    );
}

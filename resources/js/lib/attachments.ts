import { store as storeAttachment } from '@/routes/attachments';

/** A file in a note (App\Http\Controllers\Notes\AttachmentController). */
export type AttachmentInfo = {
    id: number;
    name: string;
    mime: string;
    size: number;
    kind: 'image' | 'pdf' | 'table' | 'text' | 'file';
    url: string;
    download_url: string;
    preview?:
        | { kind: 'table'; rows: string[][] }
        | { kind: 'text'; text: string }
        | null;
};

/** What the file picker offers (same list as Attachment::KINDS). */
export const ACCEPT =
    'image/jpeg,image/png,image/gif,image/webp,.pdf,.csv,.xlsx,.xls,.docx,.doc,.pptx,.ppt,.odt,.ods,.odp,.txt,.md';

function xsrfToken(): string {
    const cookie = document.cookie
        .split('; ')
        .find((c) => c.startsWith('XSRF-TOKEN='));

    return cookie ? decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) : '';
}

/**
 * Uploads one file into a note; onProgress gets 0…1. Rejects with a German
 * message (from the server where there is one).
 */
export function uploadAttachment(
    noteId: number,
    file: File,
    onProgress?: (share: number) => void,
): Promise<AttachmentInfo> {
    return new Promise((resolve, reject) => {
        const request = new XMLHttpRequest();
        request.open('POST', storeAttachment(noteId).url);
        request.setRequestHeader('Accept', 'application/json');
        request.setRequestHeader('X-XSRF-TOKEN', xsrfToken());
        request.withCredentials = true;
        request.upload.onprogress = (event) => {
            if (event.lengthComputable) {
                onProgress?.(event.loaded / event.total);
            }
        };
        request.onload = () => {
            let data: Record<string, unknown> = {};
            try {
                data = JSON.parse(request.responseText);
            } catch {
                // not JSON (e.g. 413 from the web server)
            }
            if (request.status === 201) {
                resolve(data as AttachmentInfo);

                return;
            }
            const errors = data.errors as Record<string, string[]> | undefined;
            reject(
                new Error(
                    errors?.file?.[0] ??
                        (request.status === 413
                            ? 'Die Datei ist zu groß.'
                            : `„${file.name}“ konnte nicht hochgeladen werden.`),
                ),
            );
        };
        request.onerror = () =>
            reject(new Error('Keine Verbindung – bitte später noch einmal.'));
        const body = new FormData();
        body.append('file', file);
        request.send(body);
    });
}

export function formatSize(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }
    if (bytes < 1024 * 1024) {
        return `${Math.round(bytes / 1024)} KB`;
    }

    return `${(bytes / 1024 / 1024).toLocaleString('de-DE', { maximumFractionDigits: 1 })} MB`;
}

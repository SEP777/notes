/**
 * Small JSON helper for background requests (autosave) next to Inertia.
 * Laravel accepts the XSRF-TOKEN cookie value as X-XSRF-TOKEN header.
 */
function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : '';
}

export async function sendJson<T = unknown>(
    url: string,
    method: 'PATCH' | 'POST' | 'PUT' | 'DELETE',
    data?: Record<string, unknown>,
    options: { keepalive?: boolean } = {},
): Promise<T> {
    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        keepalive: options.keepalive,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrfToken(),
        },
        body: data ? JSON.stringify(data) : undefined,
    });

    if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
    }

    return (response.status === 204 ? null : await response.json()) as T;
}

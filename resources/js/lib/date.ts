const time = new Intl.DateTimeFormat('de-DE', {
    hour: '2-digit',
    minute: '2-digit',
});
const weekday = new Intl.DateTimeFormat('de-DE', { weekday: 'long' });
const short = new Intl.DateTimeFormat('de-DE', {
    day: '2-digit',
    month: '2-digit',
    year: '2-digit',
});
const long = new Intl.DateTimeFormat('de-DE', {
    dateStyle: 'long',
    timeStyle: 'short',
});

function startOfDay(d: Date): number {
    return new Date(d.getFullYear(), d.getMonth(), d.getDate()).getTime();
}

/** "14:03", "Gestern", "Montag" or "12.11.26" – like the usual note apps. */
export function formatListDate(iso: string | null): string {
    if (!iso) {
        return '';
    }

    const date = new Date(iso);
    const days = Math.round(
        (startOfDay(new Date()) - startOfDay(date)) / 86_400_000,
    );

    if (days <= 0) {
        return time.format(date);
    }

    if (days === 1) {
        return 'Gestern';
    }

    if (days < 7) {
        return weekday.format(date);
    }

    return short.format(date);
}

export function formatLongDate(iso: string | null): string {
    return iso ? long.format(new Date(iso)) : '';
}

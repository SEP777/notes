<?php

namespace App\Support;

use App\Models\Note;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Calendar entries of one user between two days (Y-m-d, inclusive): notes
 * of type "event" that touch the range, and the birthdays of persons.
 * Times are local ("Y-m-d\TH:i"), no time zone. Used by the calendar page
 * and Claude (list-events).
 */
final class Calendar
{
    private const WEEKDAYS = ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'];

    private const MONTHS = ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];

    /** "Fr, 11.12.2026" – or long: "Freitag, 11. Dezember 2026" (no server locale needed). */
    public static function germanDay(string $date, bool $long = false): string
    {
        $d = CarbonImmutable::parse($date);

        return $long
            ? self::WEEKDAYS[$d->dayOfWeek].', '.$d->day.'. '.self::MONTHS[$d->month - 1].' '.$d->year
            : mb_substr(self::WEEKDAYS[$d->dayOfWeek], 0, 2).', '.$d->format('j.n.Y');
    }

    /**
     * Repeating events (see Recurrence) appear once per occurrence in the
     * range; $expand = false keeps one entry per note (for the phone feed,
     * which sends the rule itself).
     *
     * @return Collection<int, array{id: int, title: string, folder_id: int|null, start: string, end: string|null, all_day: bool, location: mixed, calendar: mixed, repeat: string|null, repeat_until: string|null, reminder: int|null, stamp: string}>
     */
    public static function events(User $user, string $from, string $to, bool $expand = true): Collection
    {
        return $user->notes()->where('type', 'event')->get(['id', 'title', 'folder_id', 'properties', 'updated_at'])
            ->flatMap(function (Note $note) use ($from, $to, $expand) {
                $p = $note->properties ?? [];
                $start = is_string($p['start'] ?? null) ? $p['start'] : null;
                if ($start === null) {
                    return [];
                }
                $end = is_string($p['end'] ?? null) && $p['end'] >= $start ? $p['end'] : null;
                $repeat = is_string($p['repeat'] ?? null) && isset(Recurrence::RULES[$p['repeat']]) ? $p['repeat'] : null;
                $until = is_string($p['repeat_until'] ?? null) ? $p['repeat_until'] : null;
                $event = [
                    'id' => $note->id,
                    'title' => $note->title,
                    'folder_id' => $note->folder_id,
                    'start' => $start,
                    'end' => $end,
                    'all_day' => (bool) ($p['all_day'] ?? false),
                    'location' => $p['location'] ?? null,
                    'calendar' => $p['calendar'] ?? null,
                    'repeat' => $repeat,
                    'repeat_until' => $repeat !== null ? $until : null,
                    'reminder' => Recurrence::reminder($p['reminder'] ?? null),
                    // Last change (UTC, iCalendar), for the phone.
                    'stamp' => ICalendar::stamp($note->updated_at),
                ];

                return $expand
                    ? array_map(fn (array $at) => [...$event, ...$at], Recurrence::occurrences($start, $end, $repeat, $until, $from, $to))
                    : [$event];
            })
            ->filter(fn (array $e) => substr($e['start'], 0, 10) <= $to
                && substr($e['end'] ?? $e['start'], 0, 10) >= $from)
            ->sortBy('start')->values();
    }

    /** @return Collection<int, array{id: int, title: string, date: string, age: int}> */
    public static function birthdays(User $user, string $from, string $to): Collection
    {
        $years = range((int) substr($from, 0, 4), (int) substr($to, 0, 4));

        return $user->notes()->where('type', 'person')->get(['id', 'title', 'properties'])
            ->flatMap(function (Note $note) use ($from, $to, $years) {
                $birthday = $note->properties['birthday'] ?? null;
                if (! is_string($birthday) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $birthday, $m)) {
                    return [];
                }
                $out = [];
                foreach ($years as $year) {
                    if (! checkdate((int) $m[2], (int) $m[3], $year)) {
                        continue; // 29 February in other years
                    }
                    $date = sprintf('%04d-%s-%s', $year, $m[2], $m[3]);
                    if ($date >= $from && $date <= $to && $year >= (int) $m[1]) {
                        $out[] = ['id' => $note->id, 'title' => $note->title, 'date' => $date, 'age' => $year - (int) $m[1]];
                    }
                }

                return $out;
            })->sortBy('date')->values();
    }
}

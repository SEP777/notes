<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Repeating events and reminders (properties "repeat", "repeat_until" and
 * "reminder" of the type "event"). The values are the German options from
 * NoteTypes; anything else means "no repetition" / "no reminder". Times are
 * local ("Y-m-d\TH:i"), no time zone. A date that does not exist in a month
 * (31st, 29 February) is skipped, as in iCalendar.
 */
final class Recurrence
{
    /** Option → [iCalendar RRULE, step]. */
    public const RULES = [
        'Täglich' => ['FREQ=DAILY', [1, 'day']],
        'Wöchentlich' => ['FREQ=WEEKLY', [1, 'week']],
        'Alle 2 Wochen' => ['FREQ=WEEKLY;INTERVAL=2', [2, 'week']],
        'Monatlich' => ['FREQ=MONTHLY', [1, 'month']],
        'Jährlich' => ['FREQ=YEARLY', [1, 'year']],
    ];

    /** Option → minutes before the start. */
    public const REMINDERS = [
        'Zu Beginn' => 0,
        '5 Minuten vorher' => 5,
        '15 Minuten vorher' => 15,
        '30 Minuten vorher' => 30,
        '1 Stunde vorher' => 60,
        '1 Tag vorher' => 1440,
        '1 Woche vorher' => 10080,
    ];

    /** Most occurrences listed for one event and range (a daily event over a month view is ~42). */
    private const MAX = 400;

    /**
     * Start and end ("Y-m-d\TH:i") of every occurrence that touches the days
     * $from … $to (Y-m-d, inclusive). Without a known rule: just the event.
     *
     * @return list<array{start: string, end: string|null}>
     */
    public static function occurrences(string $start, ?string $end, mixed $repeat, mixed $until, string $from, string $to): array
    {
        $rule = is_string($repeat) ? (self::RULES[$repeat][1] ?? null) : null;
        if ($rule === null) {
            return [['start' => $start, 'end' => $end]];
        }
        [$count, $unit] = $rule;
        $first = CarbonImmutable::parse($start);
        $length = $end !== null ? (int) $first->diffInMinutes(CarbonImmutable::parse($end)) : null;
        $last = is_string($until) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $until) === 1 ? min($until, $to) : $to;

        // Days and weeks: jump close to the range instead of walking there.
        $n = 0;
        if ($unit === 'day' || $unit === 'week') {
            $step = $count * ($unit === 'week' ? 7 : 1);
            $behind = (int) $first->startOfDay()->diffInDays(CarbonImmutable::parse($from), false) - intdiv($length ?? 0, 1440) - 1;
            $n = max(0, intdiv($behind, $step));
        }

        $out = [];
        for ($i = 0; count($out) < self::MAX && $i < 3000; $i++, $n++) {
            $at = match ($unit) {
                'day' => $first->addDays($n * $count),
                'week' => $first->addWeeks($n * $count),
                'month' => $first->addMonthsNoOverflow($n * $count),
                default => $first->addYearsNoOverflow($n * $count),
            };
            if ($at->toDateString() > $last) {
                break;
            }
            if (($unit === 'month' || $unit === 'year') && $at->day !== $first->day) {
                continue; // 31st or 29 February: not in this month/year
            }
            $endAt = $length !== null ? $at->addMinutes($length) : null;
            if (($endAt ?? $at)->toDateString() >= $from) {
                $out[] = ['start' => $at->format('Y-m-d\TH:i'), 'end' => $endAt?->format('Y-m-d\TH:i')];
            }
        }

        return $out;
    }

    /** iCalendar RRULE line, or null. */
    public static function rrule(mixed $repeat, mixed $until, bool $allDay): ?string
    {
        $rule = is_string($repeat) ? (self::RULES[$repeat][0] ?? null) : null;
        if ($rule === null) {
            return null;
        }
        if (is_string($until) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $until, $m) === 1) {
            $rule .= ';UNTIL='.$m[1].$m[2].$m[3].($allDay ? '' : 'T235959');
        }

        return 'RRULE:'.$rule;
    }

    /** Minutes before the start, or null. */
    public static function reminder(mixed $value): ?int
    {
        return is_string($value) ? (self::REMINDERS[$value] ?? null) : null;
    }
}

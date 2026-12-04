<?php

namespace App\Support;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Sabre\VObject\Component\VCalendar;
use Sabre\VObject\Component\VEvent;
use Sabre\VObject\DateTimeParser;
use Sabre\VObject\Property;
use Sabre\VObject\Property\ICalendar\DateTime;
use Sabre\VObject\Property\ICalendar\Duration;
use Sabre\VObject\Property\ICalendar\Recur;
use Sabre\VObject\Reader;
use Throwable;

/**
 * Reads an event the phone sent (CalDAV, Step 86) into the fields of a note
 * of type "event" – the reverse of App\Support\ICalendar. Times become local
 * "Y-m-d\TH:i" without zone; repetition and reminder only as far as Notes
 * knows them (App\Support\Recurrence), everything else is dropped.
 */
final class ICalendarImport
{
    /** shortcut: one zone for times the phone sends with a zone (UTC, TZID), make it a user setting if Notes gets users elsewhere. */
    public const ZONE = 'Europe/Berlin';

    /** Longest text of a new event that becomes the note text. */
    private const MAX_TEXT = 20000;

    /**
     * Title, the event fields and the description – or null for no usable event.
     *
     * @return array{title: string, properties: array<string, mixed>, description: string}|null
     */
    public static function event(string $ics): ?array
    {
        try {
            $calendar = Reader::read($ics);
        } catch (Throwable) {
            return null;
        }
        $event = $calendar instanceof VCalendar ? ($calendar->select('VEVENT')[0] ?? null) : null;
        $startProperty = $event instanceof VEvent ? self::prop($event, 'DTSTART') : null;
        if (! $event instanceof VEvent || ! $startProperty instanceof DateTime) {
            return null;
        }

        $allDay = ! $startProperty->hasTime();
        $start = self::local($startProperty);
        $end = null;
        $endProperty = self::prop($event, 'DTEND');
        $duration = self::prop($event, 'DURATION');
        if ($endProperty instanceof DateTime) {
            $end = self::local($endProperty);
        } elseif ($duration instanceof Duration) {
            $end = $start->add($duration->getDateInterval());
        }
        if ($allDay) {
            // iCalendar ends whole days exclusive, Notes on the last day.
            $end = $end !== null && $end > $start ? $end->modify('-1 day') : $start;
        }

        $categoryProperty = self::prop($event, 'CATEGORIES');
        $categories = $categoryProperty instanceof Property ? $categoryProperty->getParts() : [];
        $calendarChoice = array_values(array_intersect(array_map('strval', $categories), ['Privat', 'Arbeit']))[0] ?? null;

        return [
            'title' => mb_substr(trim((string) ($event->SUMMARY ?? '')), 0, 255),
            'properties' => [
                'start' => $start->format($allDay ? 'Y-m-d\T00:00' : 'Y-m-d\TH:i'),
                'end' => $end?->format($allDay ? 'Y-m-d\T00:00' : 'Y-m-d\TH:i'),
                'all_day' => $allDay ? true : null,
                'location' => mb_substr(trim((string) ($event->LOCATION ?? '')), 0, 500) ?: null,
                ...self::repeat(self::prop($event, 'RRULE')),
                'reminder' => self::reminder($event),
                ...($calendarChoice !== null ? ['calendar' => $calendarChoice] : []),
            ],
            'description' => mb_substr((string) ($event->DESCRIPTION ?? ''), 0, self::MAX_TEXT),
        ];
    }

    /** The first property of that name (VObject's magic properties are unknown to static analysis). */
    private static function prop(VEvent $event, string $name): ?Property
    {
        $found = $event->select($name)[0] ?? null;

        return $found instanceof Property ? $found : null;
    }

    /** Wall-clock time: floating and whole days as they are, zoned times in Notes' zone. */
    private static function local(DateTime $property): DateTimeImmutable
    {
        $time = DateTimeImmutable::createFromInterface($property->getDateTime());

        return $property->isFloating() || ! $property->hasTime() ? $time : $time->setTimezone(new DateTimeZone(self::ZONE));
    }

    /**
     * Repetition as one of Notes' options; others are dropped (no repetition).
     *
     * @return array{repeat: string|null, repeat_until: string|null}
     */
    private static function repeat(mixed $rule): array
    {
        if (! $rule instanceof Recur) {
            return ['repeat' => null, 'repeat_until' => null];
        }
        $parts = array_change_key_case($rule->getParts(), CASE_UPPER);
        $interval = (int) ($parts['INTERVAL'] ?? 1);
        $key = 'FREQ='.strtoupper((string) ($parts['FREQ'] ?? '')).($interval > 1 ? ';INTERVAL='.$interval : '');
        $extra = array_diff(array_keys($parts), ['FREQ', 'INTERVAL', 'UNTIL', 'WKST', 'BYDAY', 'BYMONTHDAY', 'BYMONTH']);
        $repeat = $extra === [] ? (array_search($key, array_map(fn (array $r) => $r[0], Recurrence::RULES), true) ?: null) : null;
        $until = is_string($parts['UNTIL'] ?? null) && preg_match('/^(\d{4})(\d{2})(\d{2})/', $parts['UNTIL'], $m) === 1 ? "{$m[1]}-{$m[2]}-{$m[3]}" : null;

        return ['repeat' => $repeat, 'repeat_until' => $repeat !== null ? $until : null];
    }

    /** The first reminder before the start, as the nearest option of Notes. */
    private static function reminder(VEvent $event): ?string
    {
        foreach ($event->select('VALARM') as $alarm) {
            $trigger = $alarm->TRIGGER ?? null;
            if ($trigger === null || strtoupper((string) ($trigger['VALUE'] ?? 'DURATION')) !== 'DURATION') {
                continue;
            }
            try {
                $interval = DateTimeParser::parseDuration((string) $trigger);
            } catch (Throwable) {
                continue;
            }
            if (! $interval instanceof DateInterval) {
                continue;
            }
            $minutes = ($interval->days === false ? $interval->d : $interval->days) * 1440 + $interval->h * 60 + $interval->i;
            if ($interval->invert === 0 && $minutes > 0) {
                continue;
            }
            $best = null;
            foreach (Recurrence::REMINDERS as $label => $value) {
                if ($best === null || abs($value - $minutes) < abs(Recurrence::REMINDERS[$best] - $minutes)) {
                    $best = $label;
                }
            }

            return $best;
        }

        return null;
    }
}

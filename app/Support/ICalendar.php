<?php

namespace App\Support;

use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Calendar subscription (iCalendar, RFC 5545) for phones: the own notes of
 * type "event", or the birthdays of persons, read only. Times are local
 * without time zone, so they stay "floating" (the phone shows them in its
 * own zone – like the calendar page). Only title, times, place and a link
 * go out, never the note text.
 */
final class ICalendar
{
    public const FEEDS = ['termine' => 'Notes', 'geburtstage' => 'Notes – Geburtstage'];

    public static function feed(User $user, string $feed): string
    {
        $lines = [...self::head(), 'X-WR-CALNAME:'.self::text(self::FEEDS[$feed]), 'REFRESH-INTERVAL;VALUE=DURATION:PT1H', 'X-PUBLISHED-TTL:PT1H'];
        foreach (self::events($user, $feed) as $event) {
            $lines = [...$lines, ...$event];
        }

        return self::lines([...$lines, 'END:VCALENDAR']);
    }

    /**
     * One event as its own calendar file (CalDAV object).
     *
     * @param  list<string>  $event
     */
    public static function single(array $event): string
    {
        return self::lines([...self::head(), ...$event, 'END:VCALENDAR']);
    }

    /**
     * The VEVENT lines per object name ("note-12.ics", "birthday-7.ics").
     * DTSTAMP is the note's last change, so an unchanged note stays byte for
     * byte the same (stable ETags for CalDAV).
     *
     * @return array<string, list<string>>
     */
    public static function events(User $user, string $feed): array
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'notes';
        $out = [];
        if ($feed === 'geburtstage') {
            foreach (self::birthdays($user) as $b) {
                $out["birthday-{$b['id']}.ics"] = ['BEGIN:VEVENT', "UID:birthday-{$b['id']}@{$host}", "DTSTAMP:{$b['stamp']}",
                    'DTSTART;VALUE=DATE:'.$b['start'], 'DTEND;VALUE=DATE:'.$b['end'], 'RRULE:FREQ=YEARLY',
                    'SUMMARY:'.self::text("🎂 {$b['title']}"), 'TRANSP:TRANSPARENT',
                    'URL:'.route('notes.show', $b['id']), 'END:VEVENT'];
            }

            return $out;
        }
        foreach (Calendar::events($user, '0000-01-01', '9999-12-31', expand: false) as $e) {
            $title = $e['title'] !== '' ? $e['title'] : 'Termin';
            $out["note-{$e['id']}.ics"] = ['BEGIN:VEVENT', "UID:note-{$e['id']}@{$host}", "DTSTAMP:{$e['stamp']}",
                ...self::times($e['start'], $e['end'], $e['all_day']),
                'SUMMARY:'.self::text($title),
                ...(is_string($e['location']) && $e['location'] !== '' ? ['LOCATION:'.self::text($e['location'])] : []),
                ...(is_string($e['calendar']) && $e['calendar'] !== '' ? ['CATEGORIES:'.self::text($e['calendar'])] : []),
                ...array_filter([Recurrence::rrule($e['repeat'], $e['repeat_until'], $e['all_day'])]),
                'URL:'.route('notes.show', $e['id']),
                ...($e['reminder'] !== null ? ['BEGIN:VALARM', 'ACTION:DISPLAY', 'DESCRIPTION:'.self::text($title),
                    'TRIGGER:'.($e['reminder'] === 0 ? 'PT0S' : '-PT'.$e['reminder'].'M'), 'END:VALARM'] : []),
                'END:VEVENT'];
        }

        return $out;
    }

    /** @return list<string> */
    private static function head(): array
    {
        return ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//sep7//Notes//DE', 'CALSCALE:GREGORIAN'];
    }

    /** @param list<string> $lines */
    private static function lines(array $lines): string
    {
        return implode("\r\n", array_map(self::fold(...), $lines))."\r\n";
    }

    /**
     * DTSTART/DTEND: whole days as dates (end exclusive), otherwise floating local times.
     *
     * @return list<string>
     */
    private static function times(string $start, ?string $end, bool $allDay): array
    {
        $from = CarbonImmutable::parse($start);
        if ($allDay) {
            $until = CarbonImmutable::parse(substr($end ?? $start, 0, 10))->addDay();

            return ['DTSTART;VALUE=DATE:'.$from->format('Ymd'), 'DTEND;VALUE=DATE:'.$until->format('Ymd')];
        }
        $until = $end !== null ? CarbonImmutable::parse($end) : $from->addHour();

        return ['DTSTART:'.$from->format('Ymd\THis'), 'DTEND:'.$until->format('Ymd\THis')];
    }

    /** @return list<array{id: int, title: string, start: string, end: string, stamp: string}> */
    private static function birthdays(User $user): array
    {
        $out = [];
        foreach ($user->notes()->where('type', 'person')->get(['id', 'title', 'properties', 'updated_at']) as $note) {
            $birthday = $note->properties['birthday'] ?? null;
            if (is_string($birthday) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthday) === 1) {
                $day = CarbonImmutable::parse($birthday);
                $out[] = ['id' => $note->id, 'title' => $note->title, 'start' => $day->format('Ymd'), 'end' => $day->addDay()->format('Ymd'), 'stamp' => self::stamp($note->updated_at)];
            }
        }

        return $out;
    }

    /** UTC time stamp of a note change. */
    public static function stamp(?DateTimeInterface $at): string
    {
        return CarbonImmutable::instance($at ?? now())->utc()->format('Ymd\THis\Z');
    }

    /** TEXT value: backslash, semicolon, comma and line breaks escaped. */
    public static function text(string $value): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\;', '\,', '\n', '\n', '\n'], $value);
    }

    /** Lines longer than 75 octets continue on the next line after a space (never inside a UTF-8 character). */
    public static function fold(string $line): string
    {
        $out = '';
        $length = 0;
        foreach (mb_str_split($line) as $char) {
            $bytes = strlen($char);
            if ($length + $bytes > 75) {
                $out .= "\r\n ";
                $length = 1;
            }
            $out .= $char;
            $length += $bytes;
        }

        return $out;
    }
}

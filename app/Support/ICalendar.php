<?php

namespace App\Support;

use App\Models\User;
use Carbon\CarbonImmutable;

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
        $stamp = now()->utc()->format('Ymd\THis\Z');
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'notes';
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//sep7//Notes//DE', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
            'X-WR-CALNAME:'.self::text(self::FEEDS[$feed]), 'REFRESH-INTERVAL;VALUE=DURATION:PT1H', 'X-PUBLISHED-TTL:PT1H'];

        if ($feed === 'geburtstage') {
            foreach (self::birthdays($user) as $b) {
                $lines = [...$lines, 'BEGIN:VEVENT', "UID:birthday-{$b['id']}@{$host}", "DTSTAMP:{$stamp}",
                    'DTSTART;VALUE=DATE:'.$b['start'], 'DTEND;VALUE=DATE:'.$b['end'], 'RRULE:FREQ=YEARLY',
                    'SUMMARY:'.self::text("🎂 {$b['title']}"), 'TRANSP:TRANSPARENT',
                    'URL:'.route('notes.show', $b['id']), 'END:VEVENT'];
            }
        } else {
            foreach (Calendar::events($user, '0000-01-01', '9999-12-31', expand: false) as $e) {
                $lines = [...$lines, 'BEGIN:VEVENT', "UID:note-{$e['id']}@{$host}", "DTSTAMP:{$stamp}",
                    ...self::times($e['start'], $e['end'], $e['all_day']),
                    'SUMMARY:'.self::text($e['title'] !== '' ? $e['title'] : 'Termin'),
                    ...(is_string($e['location']) && $e['location'] !== '' ? ['LOCATION:'.self::text($e['location'])] : []),
                    ...(is_string($e['calendar']) && $e['calendar'] !== '' ? ['CATEGORIES:'.self::text($e['calendar'])] : []),
                    ...array_filter([Recurrence::rrule($e['repeat'], $e['repeat_until'], $e['all_day'])]),
                    'URL:'.route('notes.show', $e['id']),
                    ...($e['reminder'] !== null ? ['BEGIN:VALARM', 'ACTION:DISPLAY', 'DESCRIPTION:'.self::text($e['title'] !== '' ? $e['title'] : 'Termin'),
                        'TRIGGER:'.($e['reminder'] === 0 ? 'PT0S' : '-PT'.$e['reminder'].'M'), 'END:VALARM'] : []),
                    'END:VEVENT'];
            }
        }
        $lines[] = 'END:VCALENDAR';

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

    /** @return list<array{id: int, title: string, start: string, end: string}> */
    private static function birthdays(User $user): array
    {
        $out = [];
        foreach ($user->notes()->where('type', 'person')->get(['id', 'title', 'properties']) as $note) {
            $birthday = $note->properties['birthday'] ?? null;
            if (is_string($birthday) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthday) === 1) {
                $day = CarbonImmutable::parse($birthday);
                $out[] = ['id' => $note->id, 'title' => $note->title, 'start' => $day->format('Ymd'), 'end' => $day->addDay()->format('Ymd')];
            }
        }

        return $out;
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

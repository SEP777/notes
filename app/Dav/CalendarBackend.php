<?php

namespace App\Dav;

use App\Models\User;
use App\Support\ICalendar;
use Sabre\CalDAV\Backend\AbstractBackend;
use Sabre\CalDAV\Xml\Property\SupportedCalendarComponentSet;
use Sabre\DAV\Exception\Forbidden;

/**
 * The calendars of the signed-in account over CalDAV: "termine" (notes of
 * type event) and "geburtstage" (persons) – the same data as the
 * subscription (App\Support\ICalendar). Read only for now (Step 85):
 * every change is refused.
 */
final class CalendarBackend extends AbstractBackend
{
    /** @var array<string, array<string, list<string>>> objects per calendar, built once per request */
    private array $cache = [];

    public function __construct(private readonly User $user) {}

    /** @return list<array<string, mixed>> */
    public function getCalendarsForUser($principalUri): array
    {
        if ($principalUri !== 'principals/u'.$this->user->id) {
            return [];
        }

        return array_map(fn (string $feed) => [
            'id' => $feed,
            'uri' => $feed,
            'principaluri' => $principalUri,
            '{DAV:}displayname' => ICalendar::FEEDS[$feed],
            '{http://calendarserver.org/ns/}getctag' => $this->ctag($feed),
            '{urn:ietf:params:xml:ns:caldav}supported-calendar-component-set' => new SupportedCalendarComponentSet(['VEVENT']),
            '{http://apple.com/ns/ical/}calendar-color' => $feed === 'termine' ? '#F59E0B' : '#F43F5E',
            '{http://sabredav.org/ns}read-only' => 1,
        ], array_keys(ICalendar::FEEDS));
    }

    /** @return list<array<string, mixed>> */
    public function getCalendarObjects($calendarId): array
    {
        return array_map(
            fn (string $uri) => $this->object((string) $calendarId, $uri),
            array_keys($this->objects((string) $calendarId)),
        );
    }

    /** @return array<string, mixed>|null */
    public function getCalendarObject($calendarId, $objectUri): ?array
    {
        return isset($this->objects((string) $calendarId)[$objectUri]) ? $this->object((string) $calendarId, (string) $objectUri) : null;
    }

    /** @param array<string, mixed> $properties */
    public function createCalendar($principalUri, $calendarUri, array $properties): never
    {
        throw new Forbidden('Notes legt keine weiteren Kalender an.');
    }

    public function deleteCalendar($calendarId): never
    {
        throw new Forbidden('Dieser Kalender lässt sich nicht löschen.');
    }

    public function createCalendarObject($calendarId, $objectUri, $calendarData): never
    {
        throw new Forbidden('Der Kalender ist nur zum Lesen.');
    }

    public function updateCalendarObject($calendarId, $objectUri, $calendarData): never
    {
        throw new Forbidden('Der Kalender ist nur zum Lesen.');
    }

    public function deleteCalendarObject($calendarId, $objectUri): never
    {
        throw new Forbidden('Der Kalender ist nur zum Lesen.');
    }

    /** @return array<string, list<string>> */
    private function objects(string $calendarId): array
    {
        if (! isset(ICalendar::FEEDS[$calendarId])) {
            return [];
        }

        return $this->cache[$calendarId] ??= ICalendar::events($this->user, $calendarId);
    }

    /** @return array<string, mixed> */
    private function object(string $calendarId, string $uri): array
    {
        $event = $this->objects($calendarId)[$uri];
        $data = ICalendar::single($event);
        $stamp = preg_grep('/^DTSTAMP:/', $event);

        return [
            'id' => $uri,
            'uri' => $uri,
            'calendarid' => $calendarId,
            'etag' => '"'.md5($data).'"',
            'size' => strlen($data),
            // sabre reads it without a check (Last-Modified on GET): the note's last change.
            'lastmodified' => $stamp !== [] && $stamp !== false ? (int) strtotime(substr((string) reset($stamp), 8)) : null,
            'calendardata' => $data,
            'component' => 'vevent',
        ];
    }

    /** Changes whenever an object is added, changed or removed. */
    private function ctag(string $calendarId): string
    {
        return md5(implode('|', array_map(
            fn (string $uri) => $uri.':'.md5(ICalendar::single($this->objects($calendarId)[$uri])),
            array_keys($this->objects($calendarId)),
        )));
    }
}

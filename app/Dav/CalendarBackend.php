<?php

namespace App\Dav;

use App\Actions\Calendar\ApplyCalendarChange;
use App\Models\AppPassword;
use App\Models\CalendarChange;
use App\Models\User;
use App\Support\ICalendar;
use App\Support\ICalendarImport;
use Illuminate\Support\Facades\Cache;
use Sabre\CalDAV\Backend\AbstractBackend;
use Sabre\CalDAV\Xml\Property\SupportedCalendarComponentSet;
use Sabre\DAV\Exception\BadRequest;
use Sabre\DAV\Exception\Forbidden;

/**
 * The calendars of the signed-in account over CalDAV: "termine" (notes of
 * type event) and "geburtstage" (persons) – the same data as the
 * subscription (App\Support\ICalendar). Birthdays are read only. Events
 * can be changed from the phone once the user allowed it (Step 86): every
 * change becomes a request (CalendarChange) that waits for "Erlauben"
 * unless "always allow" is on; meanwhile the phone sees its own version.
 * A phone that deletes many events at once (more than MASS_DELETE and
 * over half of them within WINDOW seconds) looks like an accident: those
 * deletions always wait for "Erlauben", even with "always allow".
 */
final class CalendarBackend extends AbstractBackend
{
    /** Deletions from the phone are counted over this many seconds (about one sync). */
    public const WINDOW = 120;

    /** More deletions than this within WINDOW – and over half of the events – are held back. */
    public const MASS_DELETE = 5;

    /** Most open requests per account. */
    public const MAX_OPEN = 100;

    /** @var array<string, array<string, array{data: string, modified: int|null}>> objects per calendar, built once per request */
    private array $cache = [];

    public function __construct(private readonly User $user, private readonly ?AppPassword $device = null) {}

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
            '{http://sabredav.org/ns}read-only' => $this->writable($feed) ? 0 : 1,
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

    public function createCalendarObject($calendarId, $objectUri, $calendarData): ?string
    {
        $this->guard((string) $calendarId);

        return $this->request('create', (string) $objectUri, $this->data($calendarData), null);
    }

    public function updateCalendarObject($calendarId, $objectUri, $calendarData): ?string
    {
        $this->guard((string) $calendarId);
        $data = $this->data($calendarData);
        $open = $this->open((string) $objectUri);
        if ($open?->action === 'create') {
            // A new event that is still waiting: just the newer version.
            return $this->request('create', (string) $objectUri, $data, null);
        }

        return $this->request('update', (string) $objectUri, $data, $this->noteId((string) $objectUri));
    }

    public function deleteCalendarObject($calendarId, $objectUri): void
    {
        $this->guard((string) $calendarId);
        $open = $this->open((string) $objectUri);
        if ($open?->action === 'create') {
            $open->delete();

            return;
        }

        $this->request('delete', (string) $objectUri, null, $this->noteId((string) $objectUri));
    }

    private function writable(string $calendarId): bool
    {
        return $calendarId === 'termine' && $this->user->calendar_write;
    }

    private function guard(string $calendarId): void
    {
        if (! $this->writable($calendarId)) {
            throw new Forbidden('Der Kalender ist nur zum Lesen.');
        }
    }

    /** The phone's data as text. */
    private function data(mixed $calendarData): string
    {
        return is_resource($calendarData) ? (string) stream_get_contents($calendarData) : (string) $calendarData;
    }

    private function open(string $uri): ?CalendarChange
    {
        return $this->user->calendarChanges()->where('uri', $uri)->first();
    }

    /** The note behind an object name – only own events. */
    private function noteId(string $uri): int
    {
        $id = preg_match('/^note-(\d+)\.ics$/', $uri, $m) === 1 ? (int) $m[1] : 0;
        if (! $this->user->notes()->where('type', 'event')->whereKey($id)->exists()) {
            throw new Forbidden('Diesen Termin gibt es in Notes nicht.');
        }

        return $id;
    }

    /**
     * Records the change (or carries it out with "always allow"). Changing
     * or deleting is refused while another event waits or right after one
     * was changed: one per sync. The answer is the ETag of what the phone
     * sees now – none when Notes made its own version.
     */
    private function request(string $action, string $uri, ?string $data, ?int $noteId): ?string
    {
        $event = null;
        if ($data !== null) {
            $event = ICalendarImport::event($data) ?? throw new BadRequest('Kein gültiger Termin.');
        }

        $open = $this->open($uri);
        if ($open === null && $this->user->calendarChanges()->count() >= self::MAX_OPEN) {
            throw new Forbidden('Zu viele offene Anfragen – bitte zuerst in Notes bestätigen oder ablehnen.');
        }
        $held = $action === 'delete' && $this->massDelete();

        $change = $open ?? new CalendarChange;
        $change->forceFill([
            'user_id' => $this->user->id,
            'app_password_id' => $this->device?->id,
            'note_id' => $noteId,
            'action' => $action,
            'uri' => $uri,
            'title' => $event['title'] ?? ($open->title ?? $this->user->notes()->whereKey($noteId)->value('title') ?? ''),
            'properties' => $event['properties'] ?? null,
            'description' => $event['description'] ?? null,
            'data' => $data,
        ])->save();
        $this->cache = [];

        if ($this->user->calendar_auto_approve && ! $held) {
            app(ApplyCalendarChange::class)->handle($change);

            return null;
        }

        return $data !== null ? '"'.md5($data).'"' : null;
    }

    /**
     * Notes' events, overlaid with what waits for "Erlauben": the phone
     * keeps seeing its own version until the user decides.
     *
     * @return array<string, array{data: string, modified: int|null}>
     */
    private function objects(string $calendarId): array
    {
        if (! isset(ICalendar::FEEDS[$calendarId])) {
            return [];
        }
        if (isset($this->cache[$calendarId])) {
            return $this->cache[$calendarId];
        }

        $objects = [];
        foreach (ICalendar::events($this->user, $calendarId) as $uri => $event) {
            $stamp = preg_grep('/^DTSTAMP:/', $event);
            $objects[$uri] = [
                'data' => ICalendar::single($event),
                'modified' => $stamp !== [] && $stamp !== false ? (int) strtotime(substr((string) reset($stamp), 8)) : null,
            ];
        }
        if ($calendarId === 'termine') {
            foreach ($this->user->calendarChanges()->get() as $change) {
                if ($change->action !== 'create' && ! isset($objects[$change->uri])) {
                    // Notes removed the event meanwhile: it goes from the phone, too.
                    continue;
                }
                if ($change->action === 'delete') {
                    unset($objects[$change->uri]);
                } elseif ($change->data !== null) {
                    $objects[$change->uri] = ['data' => $change->data, 'modified' => $change->updated_at?->getTimestamp()];
                }
            }
        }

        return $this->cache[$calendarId] = $objects;
    }

    /**
     * Counts this deletion: true once the phone deleted more than
     * MASS_DELETE events and over half of them within WINDOW seconds.
     */
    private function massDelete(): bool
    {
        $key = 'dav-deletes:'.$this->user->id;
        Cache::add($key, 0, self::WINDOW);
        $deleted = (int) Cache::increment($key);
        // What is left plus what this burst already took away.
        $before = count($this->objects('termine')) + $deleted - 1;

        return $deleted > self::MASS_DELETE && $deleted * 2 > $before;
    }

    /** @return array<string, mixed> */
    private function object(string $calendarId, string $uri): array
    {
        $object = $this->objects($calendarId)[$uri];

        return [
            'id' => $uri,
            'uri' => $uri,
            'calendarid' => $calendarId,
            'etag' => '"'.md5($object['data']).'"',
            'size' => strlen($object['data']),
            // sabre reads it without a check (Last-Modified on GET).
            'lastmodified' => $object['modified'],
            'calendardata' => $object['data'],
            'component' => 'vevent',
        ];
    }

    /** Changes whenever an object is added, changed or removed. */
    private function ctag(string $calendarId): string
    {
        return md5(implode('|', array_map(
            fn (string $uri, array $object) => $uri.':'.md5($object['data']),
            array_keys($this->objects($calendarId)),
            $this->objects($calendarId),
        )));
    }
}

<?php

declare(strict_types=1);

use App\Dav\CalendarBackend;
use App\Models\AppPassword;
use App\Models\CalendarChange;
use App\Models\Note;
use App\Models\User;
use App\Support\ICalendarImport;
use Illuminate\Testing\TestResponse;

/** Step 85: app passwords and the calendar over CalDAV (read only). */
function devicePassword(User $user, string $password = 'abcd-efgh-ijkl-mnop'): string
{
    $device = new AppPassword;
    $device->forceFill(['user_id' => $user->id, 'name' => 'Handy', 'password' => $password])->save();

    return $password;
}

function dav(string $method, string $uri, ?User $user = null, ?string $password = null, string $body = '', array $headers = []): TestResponse
{
    $server = ['CONTENT_TYPE' => 'application/xml; charset=utf-8'];
    if ($user !== null) {
        $server['HTTP_AUTHORIZATION'] = 'Basic '.base64_encode($user->email.':'.$password);
    }
    foreach ($headers as $name => $value) {
        $server[$name === 'Content-Type' ? 'CONTENT_TYPE' : 'HTTP_'.strtoupper(str_replace('-', '_', $name))] = $value;
    }

    return test()->call($method, $uri, [], [], [], $server, $body);
}

function propfind(string ...$props): string
{
    return '<?xml version="1.0"?><d:propfind xmlns:d="DAV:" xmlns:c="urn:ietf:params:xml:ns:caldav" xmlns:cs="http://calendarserver.org/ns/"><d:prop>'
        .implode('', array_map(fn ($p) => "<{$p}/>", $props)).'</d:prop></d:propfind>';
}

function davEvent(User $user, string $title, array $properties): Note
{
    $note = Note::factory()->for($user)->create(['custom_title' => $title, 'body' => '<p>Geheimer Text</p>']);
    $note->forceFill(['type' => 'event', 'properties' => $properties])->save();

    return $note;
}

it('asks for e-mail and app password – the account password does not work', function () {
    $user = User::factory()->create(['password' => 'konto-passwort']);
    devicePassword($user);

    dav('PROPFIND', '/dav/')->assertStatus(401)->assertHeader('WWW-Authenticate');
    dav('PROPFIND', '/dav/', $user, 'konto-passwort')->assertStatus(401);
    dav('PROPFIND', '/dav/', $user, 'abcd-efgh-ijkl-mnop', propfind('d:current-user-principal'), ['Depth' => '0'])
        ->assertStatus(207)->assertSee("/dav/principals/u{$user->id}/", false);
    expect($user->appPasswords()->sole()->last_used_at)->not->toBeNull();
});

it('finds the calendars of the account and nothing of others', function () {
    $user = User::factory()->create();
    $password = devicePassword($user);
    $other = User::factory()->create();

    dav('PROPFIND', "/dav/principals/u{$user->id}/", $user, $password, propfind('c:calendar-home-set'), ['Depth' => '0'])
        ->assertStatus(207)->assertSee("/dav/calendars/u{$user->id}/", false);

    dav('PROPFIND', "/dav/calendars/u{$user->id}/", $user, $password, propfind('d:displayname', 'cs:getctag', 'd:resourcetype'), ['Depth' => '1'])
        ->assertStatus(207)
        ->assertSee("/dav/calendars/u{$user->id}/termine/", false)
        ->assertSee("/dav/calendars/u{$user->id}/geburtstage/", false)
        ->assertSee('Notes – Geburtstage');

    expect(dav('PROPFIND', "/dav/calendars/u{$other->id}/", $user, $password, propfind('d:displayname'), ['Depth' => '1'])->status())->toBeIn([403, 404]);
    expect(dav('PROPFIND', "/dav/principals/u{$other->id}/", $user, $password, propfind('d:displayname'), ['Depth' => '0'])->status())->toBeIn([403, 404]);
});

it('lists and serves own events, never the note text', function () {
    $user = User::factory()->create();
    $password = devicePassword($user);
    $dentist = davEvent($user, 'Zahnarzt', ['start' => '2026-12-02T15:30', 'end' => '2026-12-02T16:15', 'reminder' => '15 Minuten vorher']);
    $foreign = davEvent(User::factory()->create(), 'Fremd', ['start' => '2026-12-03T10:00']);

    dav('PROPFIND', "/dav/calendars/u{$user->id}/termine/", $user, $password, propfind('d:getetag'), ['Depth' => '1'])
        ->assertStatus(207)->assertSee("note-{$dentist->id}.ics")->assertDontSee("note-{$foreign->id}.ics");

    $get = dav('GET', "/dav/calendars/u{$user->id}/termine/note-{$dentist->id}.ics", $user, $password)->assertOk();
    expect($get->getContent())->toContain('SUMMARY:Zahnarzt', 'DTSTART:20261202T153000', 'TRIGGER:-PT15M')->not->toContain('Geheimer')
        ->and($get->headers->get('ETag'))->not->toBeNull();

    // The same event again: the same ETag (DTSTAMP is the note's change).
    $again = dav('GET', "/dav/calendars/u{$user->id}/termine/note-{$dentist->id}.ics", $user, $password);
    expect($again->headers->get('ETag'))->toBe($get->headers->get('ETag'));

    dav('GET', "/dav/calendars/u{$user->id}/termine/note-{$foreign->id}.ics", $user, $password)->assertNotFound();

    $multiget = '<?xml version="1.0"?><c:calendar-multiget xmlns:d="DAV:" xmlns:c="urn:ietf:params:xml:ns:caldav"><d:prop><d:getetag/><c:calendar-data/></d:prop>'
        ."<d:href>/dav/calendars/u{$user->id}/termine/note-{$dentist->id}.ics</d:href></c:calendar-multiget>";
    dav('REPORT', "/dav/calendars/u{$user->id}/termine/", $user, $password, $multiget, ['Depth' => '1'])
        ->assertStatus(207)->assertSee('SUMMARY:Zahnarzt');
});

function phoneEvent(string $uid, string $summary, string $start, array $extra = []): string
{
    return implode("\r\n", ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Handy//DE', 'BEGIN:VEVENT', "UID:{$uid}", 'DTSTAMP:20261201T080000Z',
        (str_contains($start, ':') ? "DTSTART;{$start}" : "DTSTART:{$start}"), "SUMMARY:{$summary}", ...$extra, 'END:VEVENT', 'END:VCALENDAR'])."\r\n";
}

function allowPhone(User $user, bool $always = false): void
{
    $user->forceFill(['calendar_write' => true, 'calendar_auto_approve' => $always])->save();
}

it('refuses every change until the phone may write – birthdays always', function () {
    $user = User::factory()->create();
    $password = devicePassword($user);
    $note = davEvent($user, 'Zahnarzt', ['start' => '2026-12-02T15:30']);
    $ics = phoneEvent('x', 'Neu', '20261205T100000');

    dav('PUT', "/dav/calendars/u{$user->id}/termine/neu.ics", $user, $password, $ics, ['Content-Type' => 'text/calendar'])->assertForbidden();
    dav('DELETE', "/dav/calendars/u{$user->id}/termine/note-{$note->id}.ics", $user, $password)->assertForbidden();

    allowPhone($user, always: true);
    dav('PUT', "/dav/calendars/u{$user->id}/geburtstage/neu.ics", $user, $password, $ics, ['Content-Type' => 'text/calendar'])->assertForbidden();

    expect($user->notes()->count())->toBe(1)->and($note->fresh()->type)->toBe('event')->and($user->calendarChanges()->count())->toBe(0);
});

it('asks before a new event from the phone lands in the inbox', function () {
    $user = User::factory()->create();
    $password = devicePassword($user);
    allowPhone($user);
    $ics = phoneEvent('handy-1', 'Friseur', '20261210T140000', ['DTEND:20261210T150000', 'LOCATION:Salon', 'DESCRIPTION:Spitzen schneiden']);

    dav('PUT', "/dav/calendars/u{$user->id}/termine/handy-1.ics", $user, $password, $ics, ['Content-Type' => 'text/calendar'])->assertCreated();

    // Not yet in Notes – but the phone keeps seeing its own version.
    expect($user->notes()->count())->toBe(0);
    dav('GET', "/dav/calendars/u{$user->id}/termine/handy-1.ics", $user, $password)->assertOk()->assertSee('SUMMARY:Friseur');
    $this->actingAs($user)->get(route('calendar'))->assertInertia(fn ($page) => $page
        ->where('requests.0.action', 'create')->where('requests.0.title', 'Friseur')->where('requests.0.device', 'Handy')
        ->where('calendarRequests', 1));

    $change = $user->calendarChanges()->sole();
    $this->actingAs(User::factory()->create())->post(route('calendar.requests.approve', $change->id))->assertNotFound();
    $this->actingAs($user)->post(route('calendar.requests.approve', $change->id))->assertRedirect();

    $note = $user->notes()->sole();
    expect($note->title)->toBe('Friseur')->and($note->type)->toBe('event')->and($note->folder_id)->toBe($user->inbox()->id)
        ->and($note->properties)->toMatchArray(['start' => '2026-12-10T14:00', 'end' => '2026-12-10T15:00', 'location' => 'Salon'])
        ->and($note->body_text)->toContain('Spitzen schneiden')
        ->and($user->calendarChanges()->count())->toBe(0);
    dav('PROPFIND', "/dav/calendars/u{$user->id}/termine/", $user, $password, propfind('d:getetag'), ['Depth' => '1'])
        ->assertSee("note-{$note->id}.ics")->assertDontSee('handy-1.ics');
});

it('changes several events in one sync and keeps what the phone does not know', function () {
    $user = User::factory()->create();
    $password = devicePassword($user);
    allowPhone($user);
    $a = davEvent($user, 'Zahnarzt', ['start' => '2026-12-02T15:30', 'calendar' => 'Arbeit']);
    $b = davEvent($user, 'Sport', ['start' => '2026-12-03T18:00']);
    $c = davEvent($user, 'Kino', ['start' => '2026-12-04T20:00']);
    $put = fn (Note $note, string $title, string $start) => dav('PUT', "/dav/calendars/u{$user->id}/termine/note-{$note->id}.ics", $user, $password,
        phoneEvent("note-{$note->id}@x", $title, $start), ['Content-Type' => 'text/calendar']);

    $put($a, 'Zahnarzt neu', '20261202T163000')->assertNoContent();
    $put($a, 'Zahnarzt ganz neu', '20261202T170000')->assertNoContent(); // the same event again: one request
    $put($b, 'Sport anders', '20261203T190000')->assertNoContent();
    dav('DELETE', "/dav/calendars/u{$user->id}/termine/note-{$c->id}.ics", $user, $password)->assertNoContent();
    expect($user->calendarChanges()->count())->toBe(3);

    $this->actingAs($user)->post(route('calendar.requests.approve-all'))->assertRedirect();
    expect($a->fresh()->title)->toBe('Zahnarzt ganz neu')
        ->and($a->fresh()->properties)->toMatchArray(['start' => '2026-12-02T17:00', 'calendar' => 'Arbeit'])
        ->and($b->fresh()->title)->toBe('Sport anders')
        ->and($c->fresh()->type)->toBeNull()
        ->and($user->calendarChanges()->count())->toBe(0);
});

it('holds back a mass deletion from the phone even with "always allow"', function () {
    $user = User::factory()->create();
    $password = devicePassword($user);
    allowPhone($user, always: true);
    $events = collect(range(1, 10))->map(fn ($i) => davEvent($user, "Termin {$i}", ['start' => sprintf('2026-12-%02dT10:00', $i)]));
    $delete = fn (Note $note) => dav('DELETE', "/dav/calendars/u{$user->id}/termine/note-{$note->id}.ics", $user, $password)->assertNoContent();

    // A few deletions are fine and happen at once.
    $events->take(CalendarBackend::MASS_DELETE)->each($delete);
    expect($user->notes()->where('type', 'event')->count())->toBe(10 - CalendarBackend::MASS_DELETE)
        ->and($user->calendarChanges()->count())->toBe(0);

    // More within one sync, and over half the calendar: they wait for "Erlauben".
    $events->slice(CalendarBackend::MASS_DELETE)->each($delete);
    expect($user->notes()->where('type', 'event')->count())->toBe(10 - CalendarBackend::MASS_DELETE)
        ->and($user->calendarChanges()->where('action', 'delete')->count())->toBe(10 - CalendarBackend::MASS_DELETE);

    // Rejecting all brings them back to the phone.
    $this->actingAs(User::factory()->create())->delete(route('calendar.requests.reject-all'))->assertRedirect();
    expect($user->calendarChanges()->count())->toBe(10 - CalendarBackend::MASS_DELETE);
    $this->actingAs($user)->delete(route('calendar.requests.reject-all'))->assertRedirect();
    expect($user->calendarChanges()->count())->toBe(0);

    // Later, deleting works normally again.
    $this->travel(CalendarBackend::WINDOW + 1)->seconds();
    $delete($events->last());
    expect($events->last()->fresh()->type)->toBeNull();
});

it('deleting on the phone only takes the event away – rejecting brings it back', function () {
    $user = User::factory()->create();
    $password = devicePassword($user);
    allowPhone($user);
    $note = davEvent($user, 'Zahnarzt', ['start' => '2026-12-02T15:30']);
    $list = fn () => dav('PROPFIND', "/dav/calendars/u{$user->id}/termine/", $user, $password, propfind('d:getetag'), ['Depth' => '1']);

    dav('DELETE', "/dav/calendars/u{$user->id}/termine/note-{$note->id}.ics", $user, $password)->assertNoContent();
    $list()->assertDontSee("note-{$note->id}.ics");

    $this->actingAs($user)->delete(route('calendar.requests.reject', $user->calendarChanges()->sole()->id))->assertRedirect();
    $list()->assertSee("note-{$note->id}.ics");
    expect($note->fresh()->type)->toBe('event');

    $this->travel(3)->minutes();
    dav('DELETE', "/dav/calendars/u{$user->id}/termine/note-{$note->id}.ics", $user, $password)->assertNoContent();
    $this->actingAs($user)->post(route('calendar.requests.approve', $user->calendarChanges()->sole()->id))->assertRedirect();

    expect($note->fresh())->not->toBeNull()->and($note->fresh()->type)->toBeNull()->and($note->fresh()->body_text)->toContain('Geheimer Text');
});

it('takes an event off the phone once Notes removes it – even while a change from the phone waits', function () {
    $user = User::factory()->create();
    $password = devicePassword($user);
    allowPhone($user);
    $typed = davEvent($user, 'Zahnarzt', ['start' => '2026-12-02T15:30']);
    $deleted = davEvent($user, 'Sport', ['start' => '2026-12-03T18:00']);
    $list = fn () => dav('PROPFIND', "/dav/calendars/u{$user->id}/termine/", $user, $password, propfind('d:getetag'), ['Depth' => '1']);

    dav('PUT', "/dav/calendars/u{$user->id}/termine/note-{$typed->id}.ics", $user, $password,
        phoneEvent("note-{$typed->id}@x", 'Zahnarzt (Handy)', '20261202T163000'), ['Content-Type' => 'text/calendar'])->assertNoContent();
    $list()->assertSee("note-{$typed->id}.ics");

    // Type taken away in Notes: the waiting change goes, and the phone loses the event.
    $typed->forceFill(['type' => null, 'properties' => null])->save();
    expect($user->calendarChanges()->count())->toBe(0);
    $list()->assertDontSee("note-{$typed->id}.ics");
    // Deleting it on the phone is no longer refused: it is gone (404 = done for DAVx⁵).
    dav('DELETE', "/dav/calendars/u{$user->id}/termine/note-{$typed->id}.ics", $user, $password)->assertNotFound();

    // A change left over from before is ignored, too.
    $stale = new CalendarChange;
    $stale->forceFill(['user_id' => $user->id, 'note_id' => $deleted->id, 'action' => 'update', 'uri' => "note-{$deleted->id}.ics",
        'title' => 'Sport', 'data' => phoneEvent("note-{$deleted->id}@x", 'Sport', '20261203T190000')])->save();
    $deleted->forceFill(['type' => 'person', 'properties' => []])->saveQuietly();
    $list()->assertDontSee("note-{$deleted->id}.ics");
});

it('applies changes at once with "always allow" and never touches other accounts', function () {
    $user = User::factory()->create();
    $password = devicePassword($user);
    allowPhone($user, always: true);
    $foreign = davEvent(User::factory()->create(), 'Fremd', ['start' => '2026-12-03T10:00']);

    dav('PUT', "/dav/calendars/u{$user->id}/termine/neu.ics", $user, $password, phoneEvent('neu', 'Kino', '20261212T200000'), ['Content-Type' => 'text/calendar'])->assertCreated();
    expect($user->notes()->sole()->title)->toBe('Kino')->and($user->calendarChanges()->count())->toBe(0);

    // A foreign note's name is just a new event of one's own.
    dav('PUT', "/dav/calendars/u{$user->id}/termine/note-{$foreign->id}.ics", $user, $password, phoneEvent('f', 'Übernommen', '20261213T100000'), ['Content-Type' => 'text/calendar']);
    expect($foreign->fresh()->title)->toBe('Fremd')->and($foreign->fresh()->type)->toBe('event');
});

it('locks a removed device out at once', function () {
    $user = User::factory()->create();
    $password = devicePassword($user);
    dav('PROPFIND', '/dav/', $user, $password, propfind('d:current-user-principal'), ['Depth' => '0'])->assertStatus(207);

    $user->appPasswords()->delete();

    dav('PROPFIND', '/dav/', $user, $password, propfind('d:current-user-principal'), ['Depth' => '0'])->assertStatus(401);
});

it('slows down guessing', function () {
    $user = User::factory()->create();
    devicePassword($user);
    foreach (range(1, 20) as $i) {
        dav('PROPFIND', '/dav/', $user, "falsch-{$i}");
    }

    dav('PROPFIND', '/dav/', $user, 'abcd-efgh-ijkl-mnop')->assertStatus(429);
});

it('points calendar apps from the well-known address to the server', function () {
    $this->get('/.well-known/caldav')->assertStatus(301)->assertRedirect('/dav/');
});

it('makes, lists and removes app passwords – own only, after the password check', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('devices.show'))->assertRedirect(route('password.confirm'));

    $this->withSession(['auth.password_confirmed_at' => time()]);
    $password = $this->postJson(route('devices.store'), ['name' => 'Samsung'])->assertOk()->json('password');
    expect($password)->toMatch('/^[a-z0-9]{4}(-[a-z0-9]{4}){3}$/');

    $device = $user->appPasswords()->sole();
    expect($device->password)->not->toBe($password);
    $this->get(route('devices.show'))->assertInertia(fn ($page) => $page
        ->component('settings/Devices')
        ->where('devices.0.name', 'Samsung')
        ->missing('devices.0.password')
        ->where('davUrl', url('/dav/')));

    dav('PROPFIND', '/dav/', $user, $password, propfind('d:current-user-principal'), ['Depth' => '0'])->assertStatus(207);

    $stranger = User::factory()->create();
    $this->actingAs($stranger)->delete(route('devices.destroy', $device->id))->assertNotFound();
    $this->actingAs($user)->delete(route('devices.destroy', $device->id))->assertRedirect();
    expect($user->appPasswords()->count())->toBe(0);
});

it('switches writing from the phone on and off – off drops waiting requests', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

    $this->patch(route('devices.update'), ['write' => true, 'auto_approve' => true])->assertRedirect();
    expect($user->fresh()->calendar_write)->toBeTrue()->and($user->fresh()->calendar_auto_approve)->toBeTrue();

    $change = new CalendarChange;
    $change->forceFill(['user_id' => $user->id, 'action' => 'create', 'uri' => 'x.ics', 'title' => 'X'])->save();
    $this->patch(route('devices.update'), ['write' => false, 'auto_approve' => true])->assertRedirect();
    expect($user->fresh()->calendar_write)->toBeFalse()->and($user->fresh()->calendar_auto_approve)->toBeFalse()
        ->and($user->calendarChanges()->count())->toBe(0);

    $this->patch(route('devices.update'), ['user_id' => 99, 'write' => 'x', 'auto_approve' => false])->assertSessionHasErrors('write');
});

it('reads times, whole days, repetition and reminders from the phone', function () {
    $event = ICalendarImport::event(phoneEvent('a', 'Sport', '20261103T170000Z', ['DTEND;TZID=Europe/Berlin:20261103T190000',
        'RRULE:FREQ=WEEKLY;INTERVAL=2;UNTIL=20270331T225959Z', 'CATEGORIES:Privat', 'BEGIN:VALARM', 'ACTION:DISPLAY', 'TRIGGER:-PT15M', 'END:VALARM']));
    expect($event['properties'])->toMatchArray(['start' => '2026-11-03T18:00', 'end' => '2026-11-03T19:00', 'repeat' => 'Alle 2 Wochen',
        'repeat_until' => '2027-03-31', 'reminder' => '15 Minuten vorher', 'calendar' => 'Privat', 'all_day' => null]);

    $day = ICalendarImport::event(phoneEvent('b', 'Urlaub', 'VALUE=DATE:20261228', ['DTEND;VALUE=DATE:20261231', 'RRULE:FREQ=MONTHLY;BYSETPOS=-1']));
    expect($day['properties'])->toMatchArray(['start' => '2026-12-28T00:00', 'end' => '2026-12-30T00:00', 'all_day' => true, 'repeat' => null]);

    expect(ICalendarImport::event('kein Kalender'))->toBeNull();
});

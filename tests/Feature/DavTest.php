<?php

declare(strict_types=1);

use App\Models\AppPassword;
use App\Models\Note;
use App\Models\User;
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

it('refuses every change for now', function () {
    $user = User::factory()->create();
    $password = devicePassword($user);
    $note = davEvent($user, 'Zahnarzt', ['start' => '2026-12-02T15:30']);
    $ics = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nBEGIN:VEVENT\r\nUID:x\r\nDTSTART:20261205T100000\r\nSUMMARY:Neu\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";

    dav('PUT', "/dav/calendars/u{$user->id}/termine/neu.ics", $user, $password, $ics, ['Content-Type' => 'text/calendar'])->assertForbidden();
    dav('DELETE', "/dav/calendars/u{$user->id}/termine/note-{$note->id}.ics", $user, $password)->assertForbidden();

    expect($user->notes()->count())->toBe(1)->and($note->fresh())->not->toBeNull();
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

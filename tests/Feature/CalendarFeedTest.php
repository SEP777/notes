<?php

declare(strict_types=1);

use App\Models\Note;
use App\Models\User;
use App\Support\ICalendar;

/** Step 83: the calendar as a read-only subscription for the phone. */
function subscribe(User $user): array
{
    return test()->actingAs($user)->postJson(route('calendar.subscribe'))->assertOk()->json();
}

/** The feed as unfolded lines. */
function feedLines(string $url): array
{
    auth()->logout();
    $response = test()->get($url)->assertOk()->assertHeader('content-type', 'text/calendar; charset=utf-8');

    return explode("\r\n", str_replace("\r\n ", '', $response->getContent()));
}

function feedEvent(User $user, string $title, array $properties, string $body = '<p>Geheimer Text</p>'): Note
{
    $note = Note::factory()->for($user)->create(['custom_title' => $title, 'body' => $body]);
    $note->forceFill(['type' => 'event', 'properties' => $properties])->save();

    return $note;
}

it('serves own events with times, place and link – never the note text', function () {
    $user = User::factory()->create();
    $dentist = feedEvent($user, 'Zahnarzt; Kontrolle, kurz', ['start' => '2026-12-02T15:30', 'end' => '2026-12-02T16:15', 'location' => 'Praxis', 'calendar' => 'Privat']);
    feedEvent($user, 'Urlaub', ['start' => '2026-12-28T00:00', 'end' => '2026-12-30T00:00', 'all_day' => true]);
    feedEvent($user, 'Ohne Ende', ['start' => '2027-01-05T09:00']);
    feedEvent(User::factory()->create(), 'Fremd', ['start' => '2026-12-03T10:00']);

    $lines = feedLines(subscribe($user)['termine']);
    $text = implode("\n", $lines);

    expect($lines)->toContain('BEGIN:VCALENDAR', 'END:VCALENDAR', 'X-WR-CALNAME:Notes')
        ->toContain('SUMMARY:Zahnarzt\; Kontrolle\, kurz', 'DTSTART:20261202T153000', 'DTEND:20261202T161500', 'LOCATION:Praxis', 'CATEGORIES:Privat')
        ->toContain('URL:'.route('notes.show', $dentist))
        ->toContain('DTSTART;VALUE=DATE:20261228', 'DTEND;VALUE=DATE:20261231')
        ->toContain('DTSTART:20270105T090000', 'DTEND:20270105T100000')
        ->and(substr_count($text, 'BEGIN:VEVENT'))->toBe(3)
        ->and($text)->not->toContain('Fremd')->not->toContain('Geheimer');
});

it('serves birthdays as a yearly calendar of their own', function () {
    $user = User::factory()->create();
    $anna = Note::factory()->for($user)->create(['custom_title' => 'Anna']);
    $anna->forceFill(['type' => 'person', 'properties' => ['birthday' => '1988-12-15']])->save();
    feedEvent($user, 'Zahnarzt', ['start' => '2026-12-02T15:30']);

    $lines = feedLines(subscribe($user)['geburtstage']);

    expect($lines)->toContain('SUMMARY:🎂 Anna', 'DTSTART;VALUE=DATE:19881215', 'DTEND;VALUE=DATE:19881216', 'RRULE:FREQ=YEARLY')
        ->and(implode("\n", $lines))->not->toContain('Zahnarzt');
});

it('only works with the current secret address', function () {
    $user = User::factory()->create();
    $old = subscribe($user)['termine'];
    $new = subscribe($user)['termine'];

    expect($user->fresh()->calendar_token)->toHaveLength(64)->not->toContain(basename(dirname($new)));
    $this->get($old)->assertNotFound();
    $this->get($new)->assertOk();
    $this->get(route('calendar.feed', ['token' => str_repeat('a', 40), 'feed' => 'termine']))->assertNotFound();

    $this->actingAs($user)->deleteJson(route('calendar.unsubscribe'))->assertOk();
    auth()->logout();
    $this->get($new)->assertNotFound();
    expect($user->fresh()->calendar_token)->toBeNull();
});

it('needs a login to make an address and shows since when it exists', function () {
    $this->postJson(route('calendar.subscribe'))->assertUnauthorized();

    $user = User::factory()->create();
    $this->actingAs($user)->get(route('calendar'))->assertInertia(fn ($page) => $page->where('subscription', null)->where('connected', false));
    subscribe($user);
    $this->actingAs($user)->get(route('calendar'))->assertInertia(fn ($page) => $page->whereType('subscription', 'string')->where('connected', true));
    expect($user->fresh()->toArray())->not->toHaveKey('calendar_token');
});

it('escapes text and folds long lines', function () {
    expect(ICalendar::text("a\\b;c,d\ne"))->toBe('a\\\\b\;c\,d\ne')
        ->and(ICalendar::fold(str_repeat('ä', 50)))->toBe(str_repeat('ä', 37)."\r\n ".str_repeat('ä', 13));
});

it('sends repetition and reminder to the phone', function () {
    $user = User::factory()->create();
    feedEvent($user, 'Sport', ['start' => '2026-11-03T18:00', 'repeat' => 'Alle 2 Wochen', 'repeat_until' => '2027-03-31', 'reminder' => '15 Minuten vorher']);
    feedEvent($user, 'Feiertag', ['start' => '2026-12-25T00:00', 'all_day' => true, 'repeat' => 'Jährlich', 'reminder' => 'Zu Beginn']);

    $lines = feedLines(subscribe($user)['termine']);

    expect($lines)->toContain('RRULE:FREQ=WEEKLY;INTERVAL=2;UNTIL=20270331T235959', 'TRIGGER:-PT15M', 'BEGIN:VALARM', 'ACTION:DISPLAY')
        ->toContain('RRULE:FREQ=YEARLY', 'TRIGGER:PT0S')
        ->and(substr_count(implode("\n", $lines), 'BEGIN:VEVENT'))->toBe(2);
});

<?php

declare(strict_types=1);

use App\Models\Note;
use App\Models\User;
use App\Support\Recurrence;

function calendarEvent(User $user, string $title, array $properties): Note
{
    $note = Note::factory()->for($user)->create(['custom_title' => $title]);
    $note->forceFill(['type' => 'event', 'properties' => $properties])->save();

    return $note;
}

it('shows own events and birthdays of the month, whole weeks', function () {
    $user = User::factory()->create();
    calendarEvent($user, 'Zahnarzt', ['start' => '2026-12-02T15:30', 'end' => '2026-12-02T16:15', 'location' => 'Praxis']);
    calendarEvent($user, 'Urlaub', ['start' => '2026-11-28T00:00', 'end' => '2026-12-01T00:00', 'all_day' => true]);
    calendarEvent($user, 'Februar', ['start' => '2027-02-10T10:00']);
    calendarEvent($user, 'Ohne Beginn', ['location' => 'irgendwo']);
    $anna = Note::factory()->for($user)->create(['custom_title' => 'Anna']);
    $anna->forceFill(['type' => 'person', 'properties' => ['birthday' => '1988-12-15']])->save();
    calendarEvent(User::factory()->create(), 'Fremd', ['start' => '2026-12-03T10:00']);

    $this->actingAs($user)->get(route('calendar', ['monat' => '2026-12']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('calendar/Index')
            ->where('month', '2026-12')
            ->where('from', '2026-11-30')
            ->where('to', '2027-01-03')
            ->has('events', 2)
            ->where('events.0.title', 'Urlaub')
            ->where('events.1.title', 'Zahnarzt')
            ->where('events.1.location', 'Praxis')
            ->has('birthdays', 1)
            ->where('birthdays.0.date', '2026-12-15')
            ->where('birthdays.0.age', 38));
});

it('falls back to the current month for nonsense', function () {
    $this->travelTo('2026-12-02');
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('calendar', ['monat' => '2026-13']))
        ->assertInertia(fn ($page) => $page->where('month', '2026-12'));
});

it('creates an event on a day and opens it', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('calendar.store'), ['date' => '2026-12-24']);

    $note = Note::where('user_id', $user->id)->where('type', 'event')->sole();
    $response->assertRedirect(route('notes.show', $note));
    expect($note->properties)->toBe(['start' => '2026-12-24T09:00', 'end' => '2026-12-24T10:00'])
        ->and($note->folder_id)->toBe($user->inbox()->id);

    $this->actingAs($user)->post(route('calendar.store'), ['date' => 'morgen'])->assertSessionHasErrors('date');
});

it('starts a new event at the time the app suggests, for one hour', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('calendar.store'), ['date' => '2026-12-24', 'time' => '23:30']);
    expect(Note::where('user_id', $user->id)->sole()->properties)
        ->toBe(['start' => '2026-12-24T23:30', 'end' => '2026-12-25T00:30']);

    $this->actingAs($user)->post(route('calendar.store'), ['date' => '2026-12-24', 'time' => '25:00'])
        ->assertSessionHasErrors('time');
});

it('is only for signed-in users', function () {
    $this->get(route('calendar'))->assertRedirect(route('login'));
});

it('opens a given day', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('calendar', ['tag' => '2027-01-03']))
        ->assertInertia(fn ($page) => $page->where('month', '2027-01')->where('day', '2027-01-03'));
    $this->actingAs($user)->get(route('calendar', ['tag' => '2027-02-30']))
        ->assertInertia(fn ($page) => $page->where('day', null));
});

/** Step 84: repeating events and reminders. */
it('shows every occurrence of a repeating event in the month', function () {
    $user = User::factory()->create();
    calendarEvent($user, 'Sport', ['start' => '2026-11-03T18:00', 'end' => '2026-11-03T19:30', 'repeat' => 'Wöchentlich', 'repeat_until' => '2026-12-22']);
    calendarEvent($user, 'Miete', ['start' => '2026-01-31T09:00', 'repeat' => 'Monatlich']);
    calendarEvent($user, 'Unbekannt', ['start' => '2026-12-05T09:00', 'repeat' => 'Alle 3 Tage']);

    $this->actingAs($user)->get(route('calendar', ['monat' => '2026-12']))
        ->assertInertia(fn ($page) => $page->where('events', fn ($events) => collect($events)->map(fn ($e) => $e['title'].' '.$e['start'])->values()->all() === [
            'Sport 2026-12-01T18:00', 'Unbekannt 2026-12-05T09:00', 'Sport 2026-12-08T18:00', 'Sport 2026-12-15T18:00',
            'Sport 2026-12-22T18:00', 'Miete 2026-12-31T09:00',
        ]));

    // 31st: no occurrence in months without it.
    $this->actingAs($user)->get(route('calendar', ['monat' => '2027-02']))
        ->assertInertia(fn ($page) => $page->where('events', fn ($events) => collect($events)->where('title', 'Miete')->pluck('start')->values()->all() === ['2027-01-31T09:00']));
});

it('finds a daily event that started long ago without walking every day', function () {
    expect(Recurrence::occurrences('1990-01-01T07:00', '1990-01-01T07:30', 'Täglich', null, '2026-12-01', '2026-12-03'))
        ->toBe([
            ['start' => '2026-12-01T07:00', 'end' => '2026-12-01T07:30'],
            ['start' => '2026-12-02T07:00', 'end' => '2026-12-02T07:30'],
            ['start' => '2026-12-03T07:00', 'end' => '2026-12-03T07:30'],
        ]);
});

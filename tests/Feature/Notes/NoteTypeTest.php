<?php

declare(strict_types=1);

use App\Models\Note;
use App\Models\User;
use App\Support\NoteTypes;

function person(User $user, array $properties = []): Note
{
    $note = Note::factory()->for($user)->create(['custom_title' => 'Max Mustermann']);
    $note->forceFill(['type' => 'person', 'properties' => $properties])->save();

    return $note->fresh();
}

it('gives a note a type with cleaned properties', function () {
    $user = User::factory()->create();
    $firma = Note::factory()->for($user)->create(['custom_title' => 'Firma XY']);
    $note = Note::factory()->for($user)->create(['custom_title' => 'Max Mustermann']);

    $this->actingAs($user)->patchJson(route('notes.update', $note), [
        'type' => 'person',
        'properties' => [
            'relation' => ['Freund', ' Arbeitskollege ', 'Freund', ''],
            'birthday' => '1991-03-12',
            'likes' => ['Farbe Blau', 'Autos'],
            'works_at' => $firma->id,
            'unknown' => 'weg',
            'phone' => '',
        ],
    ])->assertOk()->assertJsonPath('type', 'person')
        ->assertJsonPath('properties.relation', ['Freund', 'Arbeitskollege']);

    $note->refresh();
    expect($note->properties)->toBe([
        'relation' => ['Freund', 'Arbeitskollege'],
        'birthday' => '1991-03-12',
        'likes' => ['Farbe Blau', 'Autos'],
        'works_at' => $firma->id,
    ])->and($note->properties_text)
        ->toContain('Beziehung: Freund, Arbeitskollege')
        ->toContain('Geburtstag: 12.03.1991 (')
        ->toContain('Arbeitet bei: [[Firma XY]]');

    // The reference is a string on the galaxy board.
    expect($user->galaxyBoard()->links()->where('from_note_id', min($note->id, $firma->id))->where('to_note_id', max($note->id, $firma->id))->exists())->toBeTrue();
});

it('validates properties by the type', function () {
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create();

    $this->actingAs($user)->patchJson(route('notes.update', $note), [
        'type' => 'person', 'properties' => ['birthday' => '12.03.1991', 'email' => 'keine-mail'],
    ])->assertJsonValidationErrors(['properties.birthday', 'properties.email']);

    $this->actingAs($user)->patchJson(route('notes.update', $note), [
        'type' => 'event', 'properties' => ['start' => '2026-12-24T18:00', 'all_day' => 'nein'],
    ])->assertJsonValidationErrors(['properties.all_day']);

    $this->actingAs($user)->patchJson(route('notes.update', $note), ['type' => 'rezept'])
        ->assertJsonValidationErrors(['type']);
});

it('never references another account’s notes', function () {
    $user = User::factory()->create();
    $foreign = Note::factory()->create();
    $note = Note::factory()->for($user)->create();

    $this->actingAs($user)->patchJson(route('notes.update', $note), [
        'type' => 'event', 'properties' => ['attendees' => [$foreign->id]],
    ])->assertJsonValidationErrors(['properties.attendees.0']);

    // Also on the model level (e.g. Claude, import): dropped.
    $note->forceFill(['type' => 'event', 'properties' => ['attendees' => [$foreign->id, $note->id]]])->save();
    expect($note->fresh()->properties)->toBeNull();
});

it('lets nobody choose e-mail by hand or change its read-only fields', function () {
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create();

    $this->actingAs($user)->patchJson(route('notes.update', $note), ['type' => 'email'])
        ->assertJsonValidationErrors(['type']);

    // Made by the mailbox: the request cannot change the sender.
    $note->forceFill(['type' => 'email', 'properties' => ['from' => 'chef@example.com', 'read' => true]])->save();
    $this->actingAs($user)->patchJson(route('notes.update', $note), [
        'properties' => ['from' => 'faelschung@example.com', 'read' => false],
    ])->assertOk();

    expect($note->fresh()->properties)->toBe(['from' => 'chef@example.com', 'read' => true]);
});

it('keeps properties when the type stays and drops foreign fields when it changes', function () {
    $user = User::factory()->create();
    $note = person($user, ['relation' => ['Freund'], 'address' => 'Hauptstr. 1']);

    $this->actingAs($user)->patchJson(route('notes.update', $note), ['pinned' => true])->assertOk();
    expect($note->fresh()->properties)->toBe(['relation' => ['Freund'], 'address' => 'Hauptstr. 1']);

    $this->actingAs($user)->patchJson(route('notes.update', $note), ['type' => 'event'])->assertOk();
    expect($note->fresh()->type)->toBe('event')->and($note->fresh()->properties)->toBeNull();

    $this->actingAs($user)->patchJson(route('notes.update', $note), ['type' => null])->assertOk();
    expect($note->fresh()->type)->toBeNull()->and($note->fresh()->properties_text)->toBeNull();
});

it('finds notes by their properties', function () {
    $user = User::factory()->create();
    person($user, ['likes' => ['Oldtimer']]);

    $this->actingAs($user)->get(route('notes.index', ['q' => 'oldtimer']))
        ->assertInertia(fn ($page) => $page->has('notes', 1)->where('notes.0.title', 'Max Mustermann')->where('notes.0.type', 'person'));
});

it('works out the age, never stores it', function () {
    $this->travelTo('2026-12-02');
    $lines = NoteTypes::lines('person', ['birthday' => '1991-03-12'], 0);

    expect($lines)->toBe(['Geburtstag: 12.03.1991 (35 Jahre)']);
});

it('gives the editor the types and the titles of referenced own notes', function () {
    $user = User::factory()->create();
    $firma = Note::factory()->for($user)->create(['custom_title' => 'Firma XY']);
    $note = person($user, ['works_at' => $firma->id]);

    $this->actingAs($user)->get(route('notes.show', $note))
        ->assertInertia(fn ($page) => $page
            ->where('note.type', 'person')
            ->where('note.properties.works_at', $firma->id)
            ->where('noteTypes.person.label', 'Person')
            ->where('noteTypes.email.selectable', false)
            ->where('refs.'.$firma->id, 'Firma XY'));

    $this->actingAs(User::factory()->create())->get(route('notes.show', $note))->assertForbidden();
});

it('has tasks and projects with references to own notes only', function () {
    $user = User::factory()->create();
    $project = Note::factory()->for($user)->create(['custom_title' => 'Umzug']);
    $max = person($user);
    $foreign = Note::factory()->create();
    $task = Note::factory()->for($user)->create(['custom_title' => 'Kartons kaufen']);

    $this->actingAs($user)->patchJson(route('notes.update', $project), [
        'type' => 'project', 'properties' => ['status' => 'Aktiv', 'due' => '2027-03-31', 'members' => [$max->id]],
    ])->assertOk();
    $this->actingAs($user)->patchJson(route('notes.update', $task), [
        'type' => 'task', 'properties' => ['status' => 'Offen', 'due' => '2027-01-15', 'priority' => 'Hoch', 'project' => $project->id, 'assignee' => $max->id],
    ])->assertOk();

    expect($task->fresh()->properties)->toBe(['status' => 'Offen', 'due' => '2027-01-15', 'priority' => 'Hoch', 'project' => $project->id, 'assignee' => $max->id])
        ->and($task->fresh()->properties_text)->toContain('Projekt: [[Umzug]]')
        ->and($user->galaxyBoard()->links()->where('from_note_id', min($task->id, $project->id))->where('to_note_id', max($task->id, $project->id))->exists())->toBeTrue();

    $this->actingAs($user)->patchJson(route('notes.update', $task), [
        'type' => 'task', 'properties' => ['due' => '15.01.2027', 'project' => $foreign->id],
    ])->assertJsonValidationErrors(['properties.due', 'properties.project']);

    expect(NoteTypes::selectable($user))->toContain('task', 'project')->not->toContain('email');
});

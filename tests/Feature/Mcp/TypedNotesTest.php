<?php

declare(strict_types=1);

use App\Mcp\Servers\NotesServer;
use App\Mcp\Tools\CreateNote;
use App\Mcp\Tools\GetNote;
use App\Mcp\Tools\ListEvents;
use App\Mcp\Tools\SearchNotes;
use App\Mcp\Tools\UpdateNote;
use App\Models\Note;
use App\Models\User;
use Laravel\Mcp\Server\Transport\FakeTransporter;

function typedWriter(): User
{
    return tap(User::factory()->create()->forceFill(['claude_can_write' => true]))->save();
}

it('lets Claude create a person with properties and read them back', function () {
    $user = typedWriter();
    $firma = Note::factory()->for($user)->create(['custom_title' => 'Firma XY']);

    NotesServer::actingAs($user)->tool(CreateNote::class, [
        'title' => 'Max Mustermann',
        'type' => 'person',
        'properties' => ['relation' => ['Freund', 'Arbeitskollege'], 'likes' => ['Farbe Blau', 'Autos'], 'works_at' => $firma->id],
    ])->assertOk()->assertSee('Typ: Person (person)')->assertSee('Beziehung: Freund, Arbeitskollege');

    $max = Note::where('title', 'Max Mustermann')->sole();
    expect($max->type)->toBe('person')->and($max->properties['works_at'])->toBe($firma->id);

    NotesServer::actingAs($user)->tool(GetNote::class, ['id' => $max->id])
        ->assertSee('Arbeitet bei: [[Firma XY]]')
        ->assertSee('Eigenschaften (JSON): {"relation":["Freund","Arbeitskollege"]');
});

it('checks properties from Claude like the app does', function () {
    $user = typedWriter();
    $foreign = Note::factory()->create();

    NotesServer::actingAs($user)->tool(CreateNote::class, ['title' => 'X', 'type' => 'person', 'properties' => ['birthday' => '12.03.1991']])
        ->assertHasErrors(['Geburtstag']);
    NotesServer::actingAs($user)->tool(CreateNote::class, ['title' => 'X', 'type' => 'event', 'properties' => ['attendees' => [$foreign->id]]])
        ->assertHasErrors();
    NotesServer::actingAs($user)->tool(CreateNote::class, ['title' => 'X', 'type' => 'email'])->assertHasErrors();
    NotesServer::actingAs($user)->tool(CreateNote::class, ['title' => 'X', 'properties' => ['phone' => '1']])->assertHasErrors(['nur mit type']);

    expect(Note::where('user_id', $user->id)->where('title', 'X')->exists())->toBeFalse();
});

it('merges properties on update, null removes, a new type starts empty', function () {
    $user = typedWriter();
    $max = Note::factory()->for($user)->create(['custom_title' => 'Max']);
    $max->forceFill(['type' => 'person', 'properties' => ['relation' => ['Freund'], 'phone' => '0171']])->save();

    NotesServer::actingAs($user)->tool(UpdateNote::class, ['id' => $max->id, 'properties' => ['likes' => ['Autos'], 'phone' => null]])->assertOk();
    expect($max->fresh()->properties)->toBe(['relation' => ['Freund'], 'likes' => ['Autos']]);

    NotesServer::actingAs($user)->tool(UpdateNote::class, ['id' => $max->id, 'type' => 'event'])->assertOk();
    expect($max->fresh()->type)->toBe('event')->and($max->fresh()->properties)->toBeNull();

    NotesServer::actingAs($user)->tool(UpdateNote::class, ['id' => $max->id, 'type' => ''])->assertOk();
    expect($max->fresh()->type)->toBeNull();

    NotesServer::actingAs($user)->tool(UpdateNote::class, ['id' => $max->id, 'properties' => ['phone' => '1']])->assertHasErrors(['keinen Typ']);
});

it('never lets Claude change the read-only fields of an e-mail', function () {
    $user = typedWriter();
    $mail = Note::factory()->for($user)->create();
    $mail->forceFill(['type' => 'email', 'properties' => ['from' => 'chef@example.com']])->save();

    NotesServer::actingAs($user)->tool(UpdateNote::class, ['id' => $mail->id, 'properties' => ['from' => 'falsch@example.com']]);

    expect($mail->fresh()->properties)->toBe(['from' => 'chef@example.com']);
});

it('finds persons by type and by their properties', function () {
    $user = typedWriter();
    $max = Note::factory()->for($user)->create(['custom_title' => 'Max']);
    $max->forceFill(['type' => 'person', 'properties' => ['likes' => ['Oldtimer']]])->save();
    Note::factory()->for($user)->create(['custom_title' => 'Einkauf']);

    NotesServer::actingAs($user)->tool(SearchNotes::class, ['type' => 'person'])
        ->assertSee('Max')->assertSee('Typ: Person')->assertDontSee('Einkauf');
    NotesServer::actingAs($user)->tool(SearchNotes::class, ['query' => 'oldtimer'])->assertSee('Max');
    NotesServer::actingAs($user)->tool(SearchNotes::class, [])->assertHasErrors();
});

it('lists events and birthdays of a time span, own only', function () {
    $this->travelTo('2026-12-02 10:00');
    $user = User::factory()->create();
    NotesServer::actingAs($user)->tool(ListEvents::class)->assertSee('Keine Termine');

    $zahnarzt = Note::factory()->for($user)->create(['custom_title' => 'Zahnarzt']);
    $zahnarzt->forceFill(['type' => 'event', 'properties' => ['start' => '2026-12-04T15:30', 'end' => '2026-12-04T16:15', 'location' => 'Praxis']])->save();
    $anna = Note::factory()->for($user)->create(['custom_title' => 'Anna']);
    $anna->forceFill(['type' => 'person', 'properties' => ['birthday' => '1988-12-10']])->save();
    $later = Note::factory()->for($user)->create(['custom_title' => 'Silvester']);
    $later->forceFill(['type' => 'event', 'properties' => ['start' => '2026-12-31T20:00']])->save();
    $foreign = Note::factory()->create(['custom_title' => 'Fremdtermin']);
    $foreign->forceFill(['type' => 'event', 'properties' => ['start' => '2026-12-05T10:00']])->save();

    NotesServer::actingAs($user)->tool(ListEvents::class)
        ->assertSee('Fr, 4.12.2026 15:30–16:15: [Notiz '.$zahnarzt->id.'] Zahnarzt · Ort: Praxis')
        ->assertSee('Do, 10.12.2026: Geburtstag von [Notiz '.$anna->id.'] Anna (wird 38)')
        ->assertDontSee('Silvester')
        ->assertDontSee('Fremdtermin');

    NotesServer::actingAs($user)->tool(ListEvents::class, ['from' => '2026-12-31', 'to' => '2026-12-31'])->assertSee('Silvester');
});

it('tells Claude the types, their fields and today', function () {
    $this->travelTo('2026-12-02 10:00');
    auth()->setUser(User::factory()->create());

    $instructions = app(NotesServer::class, ['transport' => new FakeTransporter])->createContext()->instructions;

    expect($instructions)->toContain('## Typen und Felder')
        ->toContain('person = Person: relation (Beziehung')
        ->toContain('Heute ist Mittwoch, 2. Dezember 2026.')
        ->toContain('search-notes (type=person');
});

it('lets Claude create all-day events with a bare date', function () {
    $user = typedWriter();

    NotesServer::actingAs($user)->tool(CreateNote::class, [
        'title' => 'Weihnachten', 'type' => 'event', 'properties' => ['start' => '2026-12-24', 'end' => '2026-12-26'],
    ])->assertOk();
    $note = Note::where('title', 'Weihnachten')->sole();
    expect($note->properties)->toMatchArray(['start' => '2026-12-24T00:00', 'end' => '2026-12-26T00:00', 'all_day' => true]);

    // A bare end on an all-day event stays all day; a bare date never sneaks into a timed one.
    NotesServer::actingAs($user)->tool(UpdateNote::class, ['id' => $note->id, 'properties' => ['end' => '2026-12-27']])->assertOk();
    expect($note->fresh()->properties['end'])->toBe('2026-12-27T00:00');

    NotesServer::actingAs($user)->tool(CreateNote::class, [
        'title' => 'X', 'type' => 'event', 'properties' => ['start' => '2026-12-24T10:00', 'end' => '2026-12-24'],
    ])->assertHasErrors();
});

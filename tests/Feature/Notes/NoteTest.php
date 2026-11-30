<?php

declare(strict_types=1);

use App\Models\Folder;
use App\Models\Note;
use App\Models\User;

it('redirects guests to the login', function () {
    $this->get(route('notes.index'))->assertRedirect(route('login'));
});

it('sends signed-in users from home and dashboard to their notes', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('home'))->assertRedirect(route('notes.index'));
    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('notes.index'));
});

it('lists top-level folders and loose notes, pinned first', function () {
    $user = User::factory()->create();
    $folder = Folder::factory()->for($user)->create(['name' => 'Arbeit']);
    Note::factory()->in($folder)->create(['body' => 'Im Ordner']);
    Note::factory()->for($user)->create(['body' => 'Normal']);
    Note::factory()->for($user)->create(['body' => 'Angeheftet', 'pinned' => true]);

    $this->actingAs($user)->get(route('notes.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('notes/Index')
            ->where('folder', null)
            ->has('subfolders', 1)
            ->has('notes', 2)
            ->where('notes.0.title', 'Angeheftet'));
});

it('searches across all folders, case-insensitive', function () {
    $user = User::factory()->create();
    $folder = Folder::factory()->for($user)->create();
    Note::factory()->in($folder)->create(['body' => "Einkauf\nMilch und Brot"]);
    Note::factory()->for($user)->create(['body' => 'Etwas anderes']);
    Note::factory()->create(['body' => 'Milch von jemand anderem']);

    $this->actingAs($user)->get(route('notes.index', ['q' => 'milch']))
        ->assertInertia(fn ($page) => $page
            ->where('search', 'milch')
            ->has('notes', 1)
            ->where('notes.0.title', 'Einkauf'));
});

it('creates a note in a folder and opens the editor', function () {
    $folder = Folder::factory()->create();

    $response = $this->actingAs($folder->user)->post(route('notes.store'), ['folder_id' => $folder->id]);

    $note = $folder->notes()->sole();
    $response->assertRedirect(route('notes.show', $note));

    $this->actingAs($folder->user)->get(route('notes.show', $note))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('notes/Edit')
            ->where('note.folder_id', $folder->id)
            ->where('trail.0.id', $folder->id));
});

it('autosaves the text as JSON and derives the title from the first line', function () {
    $note = Note::factory()->create();

    $this->actingAs($note->user)
        ->patchJson(route('notes.update', $note), ['body' => "\n\n  Einkaufsliste  \n- Eier\n- Mehl"])
        ->assertOk()
        ->assertJson(['title' => 'Einkaufsliste']);

    expect($note->fresh()->body)->toBe("\n\n  Einkaufsliste  \n- Eier\n- Mehl")
        ->and($note->fresh()->excerpt())->toBe('- Eier - Mehl');
});

it('accepts an empty text', function () {
    $note = Note::factory()->create();

    $this->actingAs($note->user)->patchJson(route('notes.update', $note), ['body' => null])->assertOk();

    expect($note->fresh()->body)->toBe('')->and($note->fresh()->title)->toBe('');
});

it('moves and pins a note', function () {
    $note = Note::factory()->create();
    $folder = Folder::factory()->for($note->user)->create();

    $this->actingAs($note->user)
        ->patch(route('notes.update', $note), ['folder_id' => $folder->id, 'pinned' => true])
        ->assertRedirect();

    expect($note->fresh()->folder_id)->toBe($folder->id)->and($note->fresh()->pinned)->toBeTrue();

    $this->actingAs($note->user)->patch(route('notes.update', $note), ['folder_id' => null])->assertRedirect();
    expect($note->fresh()->folder_id)->toBeNull();
});

it('does not move a note into a foreign folder', function () {
    $note = Note::factory()->create();
    $foreign = Folder::factory()->create();

    $this->actingAs($note->user)
        ->patch(route('notes.update', $note), ['folder_id' => $foreign->id])
        ->assertSessionHasErrors('folder_id');
});

it('deletes a note and returns to its folder', function () {
    $folder = Folder::factory()->create();
    $note = Note::factory()->in($folder)->create();

    $this->actingAs($folder->user)->delete(route('notes.destroy', $note))
        ->assertRedirect(route('folders.show', $folder));

    expect(Note::find($note->id))->toBeNull();
});

it('keeps notes private', function () {
    $note = Note::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($other)->get(route('notes.show', $note))->assertForbidden();
    $this->actingAs($other)->patchJson(route('notes.update', $note), ['body' => 'x'])->assertForbidden();
    $this->actingAs($other)->delete(route('notes.destroy', $note))->assertForbidden();
});

it('removes an empty note in the background', function () {
    $note = Note::factory()->create(['body' => '']);

    $this->actingAs($note->user)->deleteJson(route('notes.destroy', $note))->assertNoContent();

    expect(Note::find($note->id))->toBeNull();
});

it('stores an optional own title, trimmed', function () {
    $note = Note::factory()->create(['body' => "Erste Zeile\nZweite Zeile"]);

    $this->actingAs($note->user)
        ->patchJson(route('notes.update', $note), ['title' => "  Mein Titel \u{00A0} "])
        ->assertOk()
        ->assertJson(['title' => 'Mein Titel', 'custom_title' => 'Mein Titel']);

    $note->refresh();
    expect($note->custom_title)->toBe('Mein Titel')
        ->and($note->title)->toBe('Mein Titel')
        ->and($note->excerpt())->toBe('Erste Zeile Zweite Zeile');

    $this->actingAs($note->user)->get(route('notes.show', $note))
        ->assertInertia(fn ($page) => $page->where('note.title', 'Mein Titel'));
});

it('treats a title of only spaces as no title', function (?string $input) {
    $note = Note::factory()->create(['body' => "Erste Zeile\nRest", 'custom_title' => 'Alt']);

    $this->actingAs($note->user)
        ->patchJson(route('notes.update', $note), ['title' => $input])
        ->assertOk()
        ->assertJson(['title' => 'Erste Zeile', 'custom_title' => null]);

    expect($note->fresh()->custom_title)->toBeNull();
})->with(['spaces' => '     ', 'tabs and nbsp' => "\t\u{00A0} ", 'empty' => '', 'null' => null]);

it('finds notes by their own title', function () {
    $note = Note::factory()->create(['body' => 'Inhalt', 'custom_title' => 'Urlaubsplanung']);

    $this->actingAs($note->user)->get(route('notes.index', ['q' => 'urlaub']))
        ->assertInertia(fn ($page) => $page->has('notes', 1));
});

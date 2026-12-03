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

it('takes % and _ in the search literally', function () {
    $user = User::factory()->create();
    Note::factory()->for($user)->create(['body' => 'Rabatt 50% auf alles']);
    Note::factory()->for($user)->create(['body' => 'Rabatt 500 Euro']);
    Note::factory()->for($user)->create(['body' => 'datei_neu']);
    Note::factory()->for($user)->create(['body' => 'dateixneu']);

    $this->actingAs($user)->get(route('notes.index', ['q' => '50%']))
        ->assertInertia(fn ($page) => $page->has('notes', 1)->where('notes.0.title', 'Rabatt 50% auf alles'));
    $this->get(route('notes.index', ['q' => 'datei_']))
        ->assertInertia(fn ($page) => $page->has('notes', 1)->where('notes.0.title', 'datei_neu'));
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
        ->patchJson(route('notes.update', $note), ['body' => '<p></p><p>  Einkaufsliste  </p><p>- <strong>Eier</strong></p><p>- Mehl</p>'])
        ->assertOk()
        ->assertJson(['title' => 'Einkaufsliste']);

    $note->refresh();
    expect($note->body)->toBe('<p></p><p>  Einkaufsliste  </p><p>- <strong>Eier</strong></p><p>- Mehl</p>')
        ->and($note->body_text)->toBe("\n  Einkaufsliste  \n- Eier\n- Mehl")
        ->and($note->excerpt())->toBe('- Eier - Mehl');
});

it('strips everything but the allowed formatting from the text', function () {
    $note = Note::factory()->create();

    $this->actingAs($note->user)->patchJson(route('notes.update', $note), [
        'body' => '<p onclick="x()">Hi <b>fett</b><script>alert(1)</script><img src=x onerror=alert(1)></p><h1 style="color:red">Kopf</h1><a href="javascript:alert(1)">Link</a>',
    ])->assertOk();

    expect($note->fresh()->body)->toBe('<p>Hi <strong>fett</strong></p><p>Kopf</p><p>Link</p>');
});

it('searches the plain text, not the markup', function () {
    $note = Note::factory()->create(['body' => '<p><strong>Werk</strong>statt</p>']);

    $this->actingAs($note->user)->get(route('notes.index', ['q' => 'werkstatt']))
        ->assertInertia(fn ($page) => $page->has('notes', 1));
    $this->actingAs($note->user)->get(route('notes.index', ['q' => 'strong']))
        ->assertInertia(fn ($page) => $page->has('notes', 0));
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
    $note = Note::factory()->create(['body' => '<p>Erste Zeile</p><p>Zweite Zeile</p>']);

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

it('puts quick notes into the top-level folder "Eingang", created once', function () {
    $user = User::factory()->create();
    // A subfolder with the same name is not the inbox.
    Folder::factory()->in(Folder::factory()->for($user)->create())->create(['name' => 'Eingang']);

    $this->actingAs($user)->post(route('notes.store'), ['inbox' => true]);
    $this->actingAs($user)->post(route('notes.store'), ['inbox' => true]);

    $inbox = $user->folders()->whereNull('parent_id')->where('name', 'Eingang')->sole();
    expect($inbox->notes()->count())->toBe(2);

    // A renamed-by-case existing inbox is reused, other accounts are not touched.
    $other = User::factory()->create();
    $theirs = Folder::factory()->for($other)->create(['name' => 'eingang']);
    $this->actingAs($other)->post(route('notes.store'), ['inbox' => true]);
    expect($theirs->notes()->count())->toBe(1)
        ->and($user->folders()->whereNull('parent_id')->count())->toBe(2);
});

it('takes shared text into the inbox only after one tap', function () {
    $user = User::factory()->create();

    // Opening the share page (from Android's share menu) creates nothing.
    $this->actingAs($user)
        ->get(route('share.show', ['title' => 'Rezept', 'text' => 'Schokokuchen <b>lecker</b>', 'url' => 'https://example.org/kuchen']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('share/Index')
            ->where('title', 'Rezept')
            ->where('text', "Schokokuchen <b>lecker</b>\nhttps://example.org/kuchen"));
    expect($user->notes()->count())->toBe(0);

    $this->actingAs($user)->post(route('share.store'), [
        'title' => '  Rezept  ',
        'text' => "Schokokuchen <b>lecker</b>\nhttps://example.org/kuchen",
    ])->assertRedirect();

    $note = $user->notes()->sole();
    expect($note->folder_id)->toBe($user->inbox()->id)
        ->and($note->custom_title)->toBe('Rezept')
        // Shared text stays plain text: no markup is taken over.
        ->and($note->body)->toBe('<p>Schokokuchen &lt;b&gt;lecker&lt;/b&gt;</p><p>https://example.org/kuchen</p>');
});

it('needs a login and some content to share', function () {
    $this->get(route('share.show', ['text' => 'x']))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())
        ->post(route('share.store'), ['title' => '', 'text' => ''])
        ->assertSessionHasErrors('text');
});

it('takes a renamed inbox like "00 Eingang" and keeps it when renamed again', function () {
    $user = User::factory()->create();
    Folder::factory()->for($user)->create(['name' => 'Eingangsrechnungen']); // not an inbox
    $inbox = Folder::factory()->for($user)->create(['name' => '00 Eingang']);
    Folder::factory()->create(['name' => 'Eingang']); // someone else's

    $this->actingAs($user)->post(route('notes.store'), ['inbox' => 1]);
    expect(Note::where('user_id', $user->id)->sole()->folder_id)->toBe($inbox->id)
        ->and($user->fresh()->inbox_folder_id)->toBe($inbox->id);

    $inbox->update(['name' => 'Posteingang Notizen', 'parent_id' => Folder::factory()->for($user)->create()->id]);
    expect($user->fresh()->inbox()->id)->toBe($inbox->id)
        ->and(Folder::where('user_id', $user->id)->where('name', 'Eingang')->exists())->toBeFalse();
});

it('never uses another account\'s folder as inbox', function () {
    $user = User::factory()->create();
    $foreign = Folder::factory()->create(['name' => 'Eingang']);
    $user->forceFill(['inbox_folder_id' => $foreign->id])->save();

    expect($user->fresh()->inbox()->user_id)->toBe($user->id)
        ->and($user->fresh()->inbox()->id)->not->toBe($foreign->id);
});

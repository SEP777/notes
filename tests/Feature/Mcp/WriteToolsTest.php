<?php

declare(strict_types=1);

use App\Mcp\Servers\NotesServer;
use App\Mcp\Tools\CreateFolder;
use App\Mcp\Tools\CreateNote;
use App\Mcp\Tools\DeleteFolder;
use App\Mcp\Tools\DeleteNote;
use App\Mcp\Tools\UpdateFolder;
use App\Mcp\Tools\UpdateNote;
use App\Models\Folder;
use App\Models\Note;
use App\Models\RemoteCommand;
use App\Models\User;

function writer(bool $delete = false): User
{
    return User::factory()->create()->forceFill(['claude_can_write' => true, 'claude_can_delete' => $delete]);
}

it('refuses to change anything until the user allows it', function () {
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create(['body' => '<p>Alt</p>']);

    NotesServer::actingAs($user)->tool(CreateNote::class, ['text' => 'Neu'])
        ->assertHasErrors(['Ändern ist für Claude in Notes ausgeschaltet']);
    NotesServer::actingAs($user)->tool(UpdateNote::class, ['id' => $note->id, 'text' => 'Neu'])
        ->assertHasErrors();
    NotesServer::actingAs($user)->tool(CreateFolder::class, ['name' => 'X'])->assertHasErrors();

    expect(Note::count())->toBe(1)->and($note->fresh()->body)->toBe('<p>Alt</p>')->and(Folder::count())->toBe(0);
});

it('needs the separate delete permission to delete', function () {
    $user = writer();
    $note = Note::factory()->for($user)->create();
    $folder = Folder::factory()->for($user)->create();

    NotesServer::actingAs($user)->tool(DeleteNote::class, ['id' => $note->id])
        ->assertHasErrors(['Löschen ist für Claude in Notes ausgeschaltet']);
    NotesServer::actingAs($user)->tool(DeleteFolder::class, ['id' => $folder->id])->assertHasErrors();

    expect($note->fresh())->not->toBeNull()->and($folder->fresh())->not->toBeNull();
});

it('creates a note with formatting in a folder', function () {
    $user = writer();
    $folder = Folder::factory()->for($user)->create(['name' => 'Audi']);

    NotesServer::actingAs($user)->tool(CreateNote::class, [
        'text' => "Ölwechsel\n**5W-40**, *4 Liter*\n\n<script>x</script>",
        'folder_id' => $folder->id,
    ])->assertOk()->assertSee('Notiz angelegt')->assertSee('Ordner: Audi');

    $note = Note::sole();
    expect($note->user_id)->toBe($user->id)
        ->and($note->folder_id)->toBe($folder->id)
        ->and($note->title)->toBe('Ölwechsel')
        ->and($note->body)->toBe('<p>Ölwechsel</p><p><strong>5W-40</strong>, <em>4 Liter</em></p><p></p><p>&lt;script&gt;x&lt;/script&gt;</p>')
        // Open app windows learn about it.
        ->and(RemoteCommand::sole()->only(['action', 'target_type', 'target_id']))
        ->toBe(['action' => 'changed', 'target_type' => 'note', 'target_id' => $note->id]);
});

it('updates, appends to, moves and retitles a note', function () {
    $user = writer();
    $folder = Folder::factory()->for($user)->create();
    $note = Note::factory()->in($folder)->create(['body' => '<p>Eins</p>']);

    NotesServer::actingAs($user)->tool(UpdateNote::class, ['id' => $note->id, 'append' => 'Zwei'])->assertOk();
    expect($note->fresh()->body)->toBe('<p>Eins</p><p>Zwei</p>');

    NotesServer::actingAs($user)->tool(UpdateNote::class, ['id' => $note->id, 'text' => 'Neu', 'title' => '  Titel ', 'folder_id' => 0, 'pinned' => true])->assertOk();
    $note->refresh();
    expect($note->body)->toBe('<p>Neu</p>')
        ->and($note->custom_title)->toBe('Titel')
        ->and($note->folder_id)->toBeNull()
        ->and($note->pinned)->toBeTrue();

    NotesServer::actingAs($user)->tool(UpdateNote::class, ['id' => $note->id, 'title' => ''])->assertOk();
    expect($note->fresh()->custom_title)->toBeNull();
});

it('never touches another account\'s notes or folders', function () {
    $user = writer(delete: true);
    $foreignFolder = Folder::factory()->create();
    $foreign = Note::factory()->in($foreignFolder)->create(['body' => '<p>Fremd</p>']);

    NotesServer::actingAs($user)->tool(UpdateNote::class, ['id' => $foreign->id, 'text' => 'Gehackt'])->assertHasErrors();
    NotesServer::actingAs($user)->tool(DeleteNote::class, ['id' => $foreign->id])->assertHasErrors();
    NotesServer::actingAs($user)->tool(CreateNote::class, ['text' => 'x', 'folder_id' => $foreignFolder->id])->assertHasErrors();
    NotesServer::actingAs($user)->tool(UpdateNote::class, ['id' => Note::factory()->for($user)->create()->id, 'folder_id' => $foreignFolder->id])->assertHasErrors();
    NotesServer::actingAs($user)->tool(CreateFolder::class, ['name' => 'x', 'parent_id' => $foreignFolder->id])->assertHasErrors();
    NotesServer::actingAs($user)->tool(UpdateFolder::class, ['id' => $foreignFolder->id, 'name' => 'x'])->assertHasErrors();
    NotesServer::actingAs($user)->tool(DeleteFolder::class, ['id' => $foreignFolder->id])->assertHasErrors();

    expect($foreign->fresh()->body)->toBe('<p>Fremd</p>')->and($foreignFolder->fresh()->name)->not->toBe('x')
        ->and(Folder::where('user_id', $user->id)->count())->toBe(0);
});

it('creates, renames, moves and colours folders without cycles', function () {
    $user = writer();

    NotesServer::actingAs($user)->tool(CreateFolder::class, ['name' => ' Auto ', 'color' => '#EF4444'])->assertOk();
    $auto = Folder::sole();
    expect($auto->name)->toBe('Auto')->and($auto->color)->toBe('#ef4444');

    NotesServer::actingAs($user)->tool(CreateFolder::class, ['name' => 'Technik', 'parent_id' => $auto->id])
        ->assertOk()->assertSee('Auto / Technik');
    $technik = Folder::where('name', 'Technik')->sole();

    NotesServer::actingAs($user)->tool(UpdateFolder::class, ['id' => $auto->id, 'parent_id' => $technik->id])
        ->assertHasErrors(['nicht in sich selbst']);
    NotesServer::actingAs($user)->tool(UpdateFolder::class, ['id' => $technik->id, 'name' => 'Motor', 'parent_id' => 0, 'color' => ''])->assertOk();

    $technik->refresh();
    expect($technik->name)->toBe('Motor')->and($technik->parent_id)->toBeNull()->and($technik->color)->toBeNull()
        ->and($auto->fresh()->color)->toBe('#ef4444');
});

it('deletes notes and folders when allowed, folder content moves up', function () {
    $user = writer(delete: true);
    $top = Folder::factory()->for($user)->create();
    $folder = Folder::factory()->in($top)->create();
    $inside = Note::factory()->in($folder)->create();
    $note = Note::factory()->for($user)->create();

    NotesServer::actingAs($user)->tool(DeleteNote::class, ['id' => $note->id])->assertOk()->assertSee('gelöscht');
    NotesServer::actingAs($user)->tool(DeleteFolder::class, ['id' => $folder->id])->assertOk();

    expect($note->fresh())->toBeNull()
        ->and($folder->fresh())->toBeNull()
        ->and($inside->fresh()->folder_id)->toBe($top->id)
        ->and(RemoteCommand::where('text', 'deleted')->count())->toBe(2);
});

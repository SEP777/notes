<?php

declare(strict_types=1);

use App\Mcp\Servers\NotesServer;
use App\Mcp\Tools\ListFolders;
use App\Mcp\Tools\UpdateFolder;
use App\Models\Folder;
use App\Models\Note;
use App\Models\User;
use Illuminate\Http\UploadedFile;

it('makes a note the template and starts new notes in the folder with it', function () {
    $user = User::factory()->create();
    $folder = Folder::factory()->for($user)->create(['name' => 'Rezepte']);
    $model = Note::factory()->in($folder)->create(['body' => '<p><strong>Zutaten</strong></p><p data-check="0">…</p><p></p><p><strong>Zubereitung</strong></p>']);

    $this->actingAs($user)->post(route('folders.template', $folder), ['note_id' => $model->id])->assertRedirect();
    expect($folder->fresh()->template)->toBe($model->body);

    $this->actingAs($user)->get(route('folders.show', $folder))
        ->assertInertia(fn ($page) => $page->where('folder.has_template', true));

    $this->actingAs($user)->post(route('notes.store'), ['folder_id' => $folder->id]);
    $new = $user->notes()->latest('id')->first();
    expect($new->body)->toBe($model->body)->and($new->folder_id)->toBe($folder->id);

    // Other folders and the top level stay empty.
    $this->actingAs($user)->post(route('notes.store'), []);
    expect($user->notes()->latest('id')->first()->body)->toBe('');

    $this->actingAs($user)->post(route('folders.template', $folder), [])->assertRedirect();
    expect($folder->fresh()->template)->toBeNull();
});

it('keeps templates private', function () {
    $user = User::factory()->create();
    $foreignFolder = Folder::factory()->create();
    $foreignNote = Note::factory()->create(['body' => '<p>Geheim</p>']);
    $ownFolder = Folder::factory()->for($user)->create();

    $this->actingAs($user)->post(route('folders.template', $foreignFolder), [])->assertForbidden();
    $this->actingAs($user)->post(route('folders.template', $ownFolder), ['note_id' => $foreignNote->id])
        ->assertSessionHasErrors('note_id');
    expect($ownFolder->fresh()->template)->toBeNull();
});

it('lets Claude set and see a template', function () {
    $user = User::factory()->create()->forceFill(['claude_can_write' => true]);
    $user->save();
    $folder = Folder::factory()->for($user)->create(['name' => 'Rezepte']);

    NotesServer::actingAs($user)->tool(UpdateFolder::class, ['id' => $folder->id, 'template' => "**Zutaten**\n- [ ] "]);
    expect($folder->fresh()->template)->toBe('<p><strong>Zutaten</strong></p><p data-check="0"></p>');
    NotesServer::actingAs($user)->tool(ListFolders::class)->assertSee('mit Vorlage');

    NotesServer::actingAs($user)->tool(UpdateFolder::class, ['id' => $folder->id, 'template' => '']);
    expect($folder->fresh()->template)->toBeNull();
});

it('exports and imports folder templates', function () {
    $user = User::factory()->create();
    $folder = Folder::factory()->for($user)->create(['name' => 'Rezepte']);
    $folder->template = '<p><strong>Zutaten</strong></p>';
    $folder->save();

    $data = $this->actingAs($user)->get(route('transfer.export'))->streamedContent();
    $other = User::factory()->create();
    $this->actingAs($other)->post(route('transfer.import'), [
        'file' => UploadedFile::fake()->createWithContent('n.json', $data),
    ])->assertSessionHasNoErrors();

    expect($other->folders()->where('name', 'Rezepte')->sole()->template)->toBe('<p><strong>Zutaten</strong></p>');
});

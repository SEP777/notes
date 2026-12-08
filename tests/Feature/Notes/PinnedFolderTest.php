<?php

declare(strict_types=1);

use App\Mcp\Servers\NotesServer;
use App\Mcp\Tools\ListFolders;
use App\Mcp\Tools\UpdateFolder;
use App\Models\Folder;
use App\Models\Note;
use App\Models\User;
use Illuminate\Http\UploadedFile;

it('pins and unpins own folders, foreign ones are forbidden', function () {
    $user = User::factory()->create();
    $parent = Folder::factory()->for($user)->create(['color' => '#ef4444']);
    $folder = Folder::factory()->for($user)->create(['parent_id' => $parent->id, 'name' => 'Rezepte']);

    $this->actingAs($user)->patch(route('folders.update', $folder), ['name' => 'Rezepte', 'parent_id' => $parent->id, 'pinned' => true])
        ->assertRedirect();
    expect($folder->fresh()->pinned)->toBeTrue()->and($folder->fresh()->parent_id)->toBe($parent->id);

    $this->actingAs($user)->patch(route('folders.update', $folder), ['name' => 'Rezepte', 'parent_id' => $parent->id, 'pinned' => false]);
    expect($folder->fresh()->pinned)->toBeFalse();

    // Renaming without "pinned" keeps it.
    $folder->forceFill(['pinned' => true])->save();
    $this->actingAs($user)->patch(route('folders.update', $folder), ['name' => 'Essen', 'parent_id' => $parent->id]);
    expect($folder->fresh()->pinned)->toBeTrue();

    $foreign = Folder::factory()->create();
    $this->actingAs($user)->patch(route('folders.update', $foreign), ['name' => 'x', 'pinned' => true])->assertForbidden();
    expect($foreign->fresh()->pinned)->toBeFalse();
});

it('shares only own pinned folders and notes for the sidebar', function () {
    $user = User::factory()->create();
    Folder::factory()->for($user)->create(['name' => 'Zebra', 'pinned' => true]);
    Folder::factory()->for($user)->create(['name' => 'Auto', 'pinned' => true, 'color' => '#ef4444']);
    Folder::factory()->for($user)->create(['name' => 'Lose']);
    $note = Note::factory()->for($user)->create(['custom_title' => 'Einkauf', 'pinned' => true]);
    Note::factory()->for($user)->create(['custom_title' => 'Nicht angeheftet']);
    Folder::factory()->create(['name' => 'Fremd', 'pinned' => true]);
    Note::factory()->create(['custom_title' => 'Fremde Notiz', 'pinned' => true]);

    $this->actingAs($user)->get(route('notes.index'))
        ->assertInertia(fn ($page) => $page
            ->where('pinned.folders.0.name', 'Auto')
            ->where('pinned.folders.0.color', '#ef4444')
            ->where('pinned.folders.1.name', 'Zebra')
            ->count('pinned.folders', 2)
            ->count('pinned.notes', 1)
            ->where('pinned.notes.0', ['id' => $note->id, 'title' => 'Einkauf', 'type' => null]));
});

it('keeps pinned folders in export and import', function () {
    $user = User::factory()->create();
    Folder::factory()->for($user)->create(['name' => 'Oben', 'pinned' => true]);
    Folder::factory()->for($user)->create(['name' => 'Normal']);

    $response = $this->actingAs($user)->get(route('transfer.export'));
    $data = json_decode($response->streamedContent(), true);
    expect($data['version'])->toBe(10)
        ->and(collect($data['folders'])->firstWhere('name', 'Oben')['pinned'])->toBeTrue();

    $other = User::factory()->create();
    $this->actingAs($other)->post(route('transfer.import'), [
        'file' => UploadedFile::fake()->createWithContent('import.json', json_encode($data)),
    ])->assertRedirect();

    expect($other->folders()->where('name', 'Oben')->sole()->pinned)->toBeTrue()
        ->and($other->folders()->where('name', 'Normal')->sole()->pinned)->toBeFalse();
});

it('lets Claude pin folders and shows them in list-folders', function () {
    $user = User::factory()->create()->forceFill(['claude_can_write' => true]);
    $user->save();
    $folder = Folder::factory()->for($user)->create(['name' => 'Projekte']);

    NotesServer::actingAs($user)->tool(UpdateFolder::class, ['id' => $folder->id, 'pinned' => true])->assertOk();
    expect($folder->fresh()->pinned)->toBeTrue()->and($folder->fresh()->name)->toBe('Projekte');

    NotesServer::actingAs($user)->tool(ListFolders::class)->assertSee('Projekte (Ordner '.$folder->id.', 0 Notizen, angeheftet)');
});

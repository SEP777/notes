<?php

declare(strict_types=1);

use App\Mcp\Servers\NotesServer;
use App\Mcp\Tools\AttachFile;
use App\Mcp\Tools\CreateFolder;
use App\Mcp\Tools\CreateNote;
use App\Mcp\Tools\DeleteFolder;
use App\Mcp\Tools\DeleteNote;
use App\Mcp\Tools\GetBoard;
use App\Mcp\Tools\GetNote;
use App\Mcp\Tools\LinkNotes;
use App\Mcp\Tools\ListNotes;
use App\Mcp\Tools\SearchNotes;
use App\Mcp\Tools\ShowInApp;
use App\Mcp\Tools\UpdateFolder;
use App\Mcp\Tools\UpdateNote;
use App\Models\Attachment;
use App\Models\Board;
use App\Models\BoardLink;
use App\Models\Folder;
use App\Models\Note;
use App\Models\RemoteCommand;
use App\Models\User;

// Pentest (Step 68): an account with every Claude right tries every tool on someone else's data.
it('never lets a tool read or change data of another account', function () {
    $victim = User::factory()->create();
    $folder = Folder::factory()->for($victim)->create(['name' => 'Opferordner']);
    $note = Note::factory()->for($victim)->create(['body' => '<p>Geheimnis</p>', 'folder_id' => $folder->id]);
    $other = Note::factory()->for($victim)->create(['body' => '<p>Zweites Geheimnis</p>']);
    $board = Board::factory()->for($victim)->create(['name' => 'Opferwand']);

    $attacker = User::factory()->create()->forceFill(['claude_can_write' => true, 'claude_can_delete' => true]);
    $mine = Note::factory()->for($attacker)->create(['body' => '<p>meins</p>']);
    $secrets = ['Geheimnis', 'Opferordner', 'Opferwand'];
    $as = fn (string $tool, array $input) => NotesServer::actingAs($attacker)->tool($tool, $input)->assertDontSee($secrets);

    $as(GetNote::class, ['id' => $note->id]);
    $as(GetBoard::class, ['id' => $board->id]);
    $as(GetBoard::class, ['id' => $victim->galaxyBoard()->id]);
    $as(ListNotes::class, ['folder_id' => $folder->id]);
    $as(SearchNotes::class, ['query' => 'heimnis']);
    $as(SearchNotes::class, ['query' => 'meins', 'folder_id' => $folder->id]);
    $as(ShowInApp::class, ['action' => 'show', 'type' => 'note', 'id' => $note->id]);
    $as(UpdateNote::class, ['id' => $note->id, 'text' => 'pwned']);
    $as(UpdateNote::class, ['id' => $mine->id, 'folder_id' => $folder->id]);
    $as(UpdateNote::class, ['id' => $mine->id, 'type' => 'person', 'properties' => ['works_at' => $note->id]]);
    $as(DeleteNote::class, ['id' => $note->id]);
    $as(CreateNote::class, ['text' => 'x', 'folder_id' => $folder->id]);
    $as(CreateFolder::class, ['name' => 'x', 'parent_id' => $folder->id]);
    $as(UpdateFolder::class, ['id' => $folder->id, 'name' => 'pwned', 'template' => 'pwned']);
    $as(DeleteFolder::class, ['id' => $folder->id]);
    $as(LinkNotes::class, ['from_id' => $mine->id, 'to_id' => $note->id]);
    $as(LinkNotes::class, ['from_id' => $note->id, 'to_id' => $other->id, 'board' => (string) $board->id]);
    $as(AttachFile::class, ['note_id' => $note->id, 'text' => 'pwned', 'name' => 'x.txt']);

    expect($note->fresh()->body)->toBe('<p>Geheimnis</p>')
        ->and($folder->fresh()->name)->toBe('Opferordner')
        ->and($folder->fresh()->template)->toBeNull()
        ->and($mine->fresh()->folder_id)->toBeNull()
        ->and($mine->fresh()->properties)->toBeNull()
        ->and($folder->children()->count())->toBe(0)
        ->and($folder->notes()->count())->toBe(1)
        ->and(BoardLink::query()->whereIn('board_id', $victim->boards()->select('id'))->count())->toBe(0)
        ->and(Attachment::query()->where('note_id', $note->id)->count())->toBe(0)
        ->and(RemoteCommand::query()->where('user_id', $victim->id)->count())->toBe(0);
});

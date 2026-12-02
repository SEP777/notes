<?php

declare(strict_types=1);

use App\Mcp\Servers\NotesServer;
use App\Mcp\Tools\ClaudeContext;
use App\Models\Folder;
use App\Models\Note;
use App\Models\User;
use Laravel\Mcp\Server\Transport\FakeTransporter;

function instructionsFor(User $user): string
{
    auth()->setUser($user);

    return app(NotesServer::class, ['transport' => new FakeTransporter])->createContext()->instructions;
}

it('creates the Claude folder with subfolders and a guide note on first use', function () {
    $user = User::factory()->create();

    $folder = $user->claudeFolder();

    expect($folder->name)->toBe('Claude')
        ->and($folder->parent_id)->toBeNull()
        ->and($user->fresh()->claude_folder_id)->toBe($folder->id)
        ->and(Folder::where('parent_id', $folder->id)->pluck('name')->all())
        ->toEqualCanonicalizing(array_keys(User::CLAUDE_SUBFOLDERS))
        ->and(Note::where('folder_id', $folder->id)->where('pinned', true)->count())->toBe(1);

    // Second call: the same folder, nothing new.
    expect($user->fresh()->claudeFolder()->id)->toBe($folder->id)
        ->and(Folder::where('user_id', $user->id)->count())->toBe(5);
});

it('takes over an existing Claude folder anywhere and keeps it when renamed or moved', function () {
    $user = User::factory()->create();
    $wissen = Folder::factory()->for($user)->create(['name' => '04 Wissen']);
    $own = Folder::factory()->in($wissen)->create(['name' => 'claude']);
    Folder::factory()->create(['name' => 'Claude']); // someone else's

    expect($user->claudeFolder()->id)->toBe($own->id)
        ->and(Folder::where('parent_id', $own->id)->count())->toBe(0);

    $own->update(['name' => 'KI-Wissen', 'parent_id' => null]);
    expect($user->fresh()->claudeFolder()->id)->toBe($own->id);
});

it('never takes another account’s folder as Claude folder', function () {
    $user = User::factory()->create();
    $foreign = Folder::factory()->create(['name' => 'Claude']);
    $user->forceFill(['claude_folder_id' => $foreign->id])->save();

    $folder = $user->fresh()->claudeFolder();

    expect($folder->id)->not->toBe($foreign->id)
        ->and($folder->user_id)->toBe($user->id);
});

it('makes a new one after the Claude folder was deleted', function () {
    $user = User::factory()->create();
    $first = $user->claudeFolder();
    Folder::where('parent_id', $first->id)->delete();
    Note::where('folder_id', $first->id)->delete();
    $first->delete();

    expect($user->fresh()->claude_folder_id)->toBeNull()
        ->and($user->fresh()->claudeFolder()->id)->not->toBe($first->id);
});

it('puts the Claude folder into the server instructions of every chat', function () {
    $user = User::factory()->create();
    $folder = $user->claudeFolder();
    $begriffe = Folder::where('parent_id', $folder->id)->where('name', 'Begriffe')->firstOrFail();
    Note::factory()->in($begriffe)->create(['custom_title' => 'Wecker', 'body' => '<p>Motivierender Wecker = Spotify-Weckton</p>']);
    Note::factory()->create(['custom_title' => 'Fremd', 'body' => '<p>Geheimnis</p>']);

    $instructions = instructionsFor($user);

    expect($instructions)->toContain('Inhalt des Claude-Ordners')
        ->toContain('# Wecker')
        ->toContain('Motivierender Wecker = Spotify-Weckton')
        ->toContain('Claude / Begriffe')
        ->not->toContain('Geheimnis');
});

it('reads the Claude folder with claude-context, only own notes', function () {
    $user = User::factory()->create();
    $folder = $user->claudeFolder();
    Note::factory()->in($folder)->create(['custom_title' => 'Termine', 'body' => '<p>Format: TT.MM. – Uhrzeit – Was</p>']);
    $other = User::factory()->create();
    Note::factory()->in($other->claudeFolder())->create(['custom_title' => 'Fremde Regel']);

    NotesServer::actingAs($user)->tool(ClaudeContext::class)
        ->assertOk()
        ->assertSee('# Termine')
        ->assertSee('Format: TT.MM. – Uhrzeit – Was')
        ->assertSee('So nutzt Claude diesen Ordner')
        ->assertDontSee('Fremde Regel');
});

it('names notes that do not fit instead of cutting them', function () {
    $user = User::factory()->create();
    $folder = $user->claudeFolder();
    Note::factory()->in($folder)->create(['custom_title' => 'Sehr lang', 'body' => '<p>'.str_repeat('a', 30000).'</p>']);

    NotesServer::actingAs($user)->tool(ClaudeContext::class)
        ->assertSee('bei Bedarf mit get-note lesen')
        ->assertSee('Sehr lang');
});

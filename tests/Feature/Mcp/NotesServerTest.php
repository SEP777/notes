<?php

declare(strict_types=1);

use App\Mcp\Servers\NotesServer;
use App\Mcp\Tools\GetBoard;
use App\Mcp\Tools\GetNote;
use App\Mcp\Tools\ListBoards;
use App\Mcp\Tools\ListFolders;
use App\Mcp\Tools\ListNotes;
use App\Mcp\Tools\SearchNotes;
use App\Models\Board;
use App\Models\Folder;
use App\Models\Note;
use App\Models\User;
use Laravel\Passport\Passport;

function audiNotes(): array
{
    $user = User::factory()->create();
    $audi = Folder::factory()->for($user)->create(['name' => 'Audi']);
    $technik = Folder::factory()->in($audi)->create(['name' => 'Technik']);
    $motor = Note::factory()->in($technik)->create(['custom_title' => 'Motor DS', 'body' => '<p><strong>Hubraum:</strong> 1781 cm³</p><p></p><p>Vergaser <em>Pierburg</em> 2E2</p>']);
    $stand = Note::factory()->in($audi)->create(['custom_title' => 'Stand', 'body' => '<p>Motor zerlegt</p>', 'pinned' => true]);
    $loose = Note::factory()->for($user)->create(['body' => '<p>Einkaufsliste</p><p>Milch</p>']);

    return compact('user', 'audi', 'technik', 'motor', 'stand', 'loose');
}

it('searches title and text with all words, case-insensitive', function () {
    ['user' => $user, 'motor' => $motor] = audiNotes();
    Note::factory()->create(['body' => '<p>Pierburg Vergaser vom Nachbarn</p>']); // someone else's

    NotesServer::actingAs($user)->tool(SearchNotes::class, ['query' => 'pierburg VERGASER'])
        ->assertOk()
        ->assertSee("[Notiz {$motor->id}] Motor DS")
        ->assertSee('Ordner: Audi / Technik')
        ->assertDontSee('Nachbarn');

    NotesServer::actingAs($user)->tool(SearchNotes::class, ['query' => 'pierburg milch'])
        ->assertSee('Keine Notiz');
});

it('limits a search to a folder and its subfolders', function () {
    ['user' => $user, 'audi' => $audi] = audiNotes();

    NotesServer::actingAs($user)->tool(SearchNotes::class, ['query' => 'motor', 'folder_id' => $audi->id])
        ->assertSee('Motor DS')->assertSee('Stand');
    NotesServer::actingAs($user)->tool(SearchNotes::class, ['query' => 'milch', 'folder_id' => $audi->id])
        ->assertSee('Keine Notiz');
});

it('reads a whole note as Markdown', function () {
    ['user' => $user, 'motor' => $motor] = audiNotes();

    NotesServer::actingAs($user)->tool(GetNote::class, ['id' => $motor->id])
        ->assertOk()
        ->assertSee('# Motor DS')
        ->assertSee('Ordner: Audi / Technik')
        ->assertSee('**Hubraum:** 1781 cm³')
        ->assertSee('Vergaser *Pierburg* 2E2');
});

it('lists folders as a tree and notes of a folder', function () {
    ['user' => $user, 'audi' => $audi, 'technik' => $technik] = audiNotes();

    NotesServer::actingAs($user)->tool(ListFolders::class)
        ->assertSee("- Audi (Ordner {$audi->id}, 1 Notizen)")
        ->assertSee("  - Technik (Ordner {$technik->id}, 1 Notizen)")
        ->assertSee('(ohne Ordner): 1 Notizen');

    NotesServer::actingAs($user)->tool(ListNotes::class, ['folder_id' => $audi->id])
        ->assertSee('Stand')->assertDontSee('Motor DS');
    NotesServer::actingAs($user)->tool(ListNotes::class, ['folder_id' => $audi->id, 'include_subfolders' => true])
        ->assertSee('Stand')->assertSee('Motor DS');
});

it('shows boards with their connections', function () {
    ['user' => $user, 'audi' => $audi, 'motor' => $motor, 'stand' => $stand] = audiNotes();
    $board = Board::factory()->in($audi)->create(['name' => 'Übersicht']);
    $board->links()->create(['from_note_id' => min($motor->id, $stand->id), 'to_note_id' => max($motor->id, $stand->id)]);

    NotesServer::actingAs($user)->tool(ListBoards::class)->assertSee("Übersicht (Pinwand {$board->id})")->assertSee('1 Verbindungen');
    NotesServer::actingAs($user)->tool(GetBoard::class, ['id' => $board->id])
        ->assertSee('## Notizen (2)')
        ->assertSee('↔');
});

it('never shows another account\'s data', function () {
    ['user' => $user] = audiNotes();
    $other = User::factory()->create();
    $foreignNote = Note::factory()->for($other)->create(['custom_title' => 'Geheim']);
    $foreignFolder = Folder::factory()->for($other)->create(['name' => 'Fremd']);
    $foreignBoard = Board::factory()->for($other)->create();

    NotesServer::actingAs($user)->tool(GetNote::class, ['id' => $foreignNote->id])->assertHasErrors();
    NotesServer::actingAs($user)->tool(ListNotes::class, ['folder_id' => $foreignFolder->id])->assertHasErrors();
    NotesServer::actingAs($user)->tool(SearchNotes::class, ['query' => 'geheim'])->assertSee('Keine Notiz');
    NotesServer::actingAs($user)->tool(GetBoard::class, ['id' => $foreignBoard->id])->assertHasErrors();
    NotesServer::actingAs($user)->tool(ListFolders::class)->assertDontSee('Fremd');
});

it('requires an OAuth token for the connector endpoint', function () {
    $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])
        ->assertUnauthorized()
        ->assertHeader('WWW-Authenticate');

    // A browser session is not enough – only Passport tokens count.
    $this->actingAs(User::factory()->create())
        ->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])
        ->assertUnauthorized();
});

it('answers MCP requests with a token', function () {
    $user = User::factory()->create();
    Passport::actingAs($user, ['mcp:use']);

    $this->postJson('/mcp', [
        'jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize',
        'params' => ['protocolVersion' => '2025-06-18', 'capabilities' => (object) [], 'clientInfo' => ['name' => 'test', 'version' => '1']],
    ])->assertOk()->assertJsonPath('result.serverInfo.name', 'Notes');
});

it('publishes OAuth discovery metadata', function () {
    $this->getJson('/.well-known/oauth-authorization-server')
        ->assertOk()
        ->assertJsonPath('registration_endpoint', url('/oauth/register'));
    $this->getJson('/.well-known/oauth-protected-resource/mcp')->assertOk();
});

it('lets only Claude register as a client', function (string $redirect, int $status) {
    $this->postJson('/oauth/register', [
        'client_name' => 'Test',
        'redirect_uris' => [$redirect],
    ])->assertStatus($status);
})->with([
    'claude.ai' => ['https://claude.ai/api/mcp/auth_callback', 201],
    'claude.com' => ['https://claude.com/api/mcp/auth_callback', 201],
    'localhost (Claude Code)' => ['http://localhost:33418/callback', 201],
    'foreign site' => ['https://evil.example/callback', 400],
    'look-alike' => ['https://claude.ai.evil.example/callback', 400],
]);

it('leaves Inertia with a full page load when the login was started by the OAuth approval', function () {
    $user = User::factory()->create(['email' => 'a@example.com', 'password' => 'password']);

    $this->withSession(['url.intended' => url('/oauth/authorize?client_id=x')])
        ->post(route('login.store'), ['email' => 'a@example.com', 'password' => 'password'], ['X-Inertia' => 'true'])
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', url('/oauth/authorize?client_id=x'));
});

it('keeps normal logins as Inertia redirects', function () {
    User::factory()->create(['email' => 'b@example.com', 'password' => 'password']);

    $this->post(route('login.store'), ['email' => 'b@example.com', 'password' => 'password'], ['X-Inertia' => 'true'])
        ->assertRedirect(route('dashboard', absolute: false));
});

it('tells Claude which board is the galaxy board', function () {
    $user = User::factory()->create();
    $galaxy = $user->galaxyBoard();

    NotesServer::actingAs($user)->tool(ListBoards::class)->assertSee("Galaxie (Pinwand {$galaxy->id}, Galaxie-Pinwand)");
    NotesServer::actingAs($user)->tool(GetBoard::class, ['id' => $galaxy->id])->assertSee('Art: Galaxie-Pinwand');
});

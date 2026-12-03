<?php

declare(strict_types=1);

use App\Actions\Help\LoadHandbook;
use App\Actions\Transfer\ImportNotes;
use App\Events\FolderDeleted;
use App\Events\ImportFinished;
use App\Events\NoteDeleted;
use App\Events\NoteSaved;
use App\Mcp\Servers\NotesServer;
use App\Models\Folder;
use App\Models\Note;
use App\Models\User;
use App\Support\NoteTypes;
use App\Support\Registry;
use App\Support\Themes;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Event;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('registry-echo')]
class RegistryEchoTool extends Tool
{
    public function handle(Request $request): Response
    {
        return Response::text('Echo aus einem Addon');
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}

it('adds note types without replacing the core ones', function () {
    NoteTypes::register('recipe', ['label' => 'Rezept', 'selectable' => true, 'fields' => ['servings' => ['label' => 'Portionen', 'kind' => 'text']]]);
    NoteTypes::register('person', ['label' => 'Falsch', 'selectable' => false, 'fields' => []]);

    expect(NoteTypes::label('recipe'))->toBe('Rezept')
        ->and(NoteTypes::label('person'))->toBe('Person')
        ->and(NoteTypes::selectable())->toContain('recipe');

    $note = Note::factory()->create(['type' => 'recipe', 'properties' => ['servings' => '4', 'other' => 'x']]);
    expect($note->fresh()->properties)->toBe(['servings' => '4']);
});

it('adds themes and handbook chapters', function () {
    Themes::register('sea', 'Meer', lightOnly: true);
    expect(Themes::all())->toBe(['default', 'xp', 'sea'])
        ->and(Themes::current(User::factory()->create(['theme' => 'sea']))['lightOnly'])->toBeTrue()
        ->and(Themes::current(null)['lightOnly'])->toBeFalse();

    $file = tempnam(sys_get_temp_dir(), 'chapter');
    file_put_contents($file, "# Rezepte\n\n## Anlegen\n\nSo geht's.");
    LoadHandbook::register('rezepte', 'Rezepte', 'Kochen mit Notes', $file);

    $this->actingAs(User::factory()->create())->get(route('help.show', 'rezepte'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('chapter.title', 'Rezepte')->where('chapter.sections.0.title', 'Anlegen'));
});

it('starts every request with only the core entries', function () {
    expect(NoteTypes::label('recipe'))->toBeNull()
        ->and(Themes::all())->toBe(['default', 'xp'])
        ->and(LoadHandbook::all())->not->toHaveKey('rezepte');
});

it('offers registered Claude tools', function () {
    NotesServer::register(RegistryEchoTool::class);

    NotesServer::actingAs(User::factory()->create())->tool(RegistryEchoTool::class)
        ->assertOk()
        ->assertSee('Echo aus einem Addon');
});

it('hides tools of addons the user has not switched on', function () {
    Registry::$owner = 'ghost';
    NotesServer::register(RegistryEchoTool::class);
    Registry::$owner = null;

    NotesServer::actingAs(User::factory()->create())->tool(RegistryEchoTool::class)
        ->assertDontSee('Echo aus einem Addon');
});

it('announces core events', function () {
    Event::fake([NoteSaved::class, NoteDeleted::class, FolderDeleted::class, ImportFinished::class]);
    $user = User::factory()->create();
    $folder = Folder::factory()->for($user)->create();
    $note = Note::factory()->in($folder)->create();

    Event::assertDispatched(NoteSaved::class, fn (NoteSaved $e) => $e->note->is($note));

    $note->delete();
    Event::assertDispatched(NoteDeleted::class, fn (NoteDeleted $e) => $e->note->id === $note->id);

    $folder->delete();
    Event::assertDispatched(FolderDeleted::class, fn (FolderDeleted $e) => $e->folder->id === $folder->id);

    app(ImportNotes::class)->handle($user, ['format' => 'sep7-notes', 'version' => 6, 'folders' => [], 'notes' => [], 'boards' => []]);
    Event::assertDispatched(ImportFinished::class, fn (ImportFinished $e) => $e->user->is($user) && $e->counts['notes'] === 0);
});

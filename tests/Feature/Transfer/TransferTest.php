<?php

declare(strict_types=1);

use App\Models\Board;
use App\Models\Folder;
use App\Models\Note;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

function exportOf(User $user, ?Folder $folder = null): array
{
    $response = test()->actingAs($user)->get(route('transfer.export', $folder ? ['folder' => $folder->id] : []));
    $response->assertOk()->assertHeader('content-type', 'application/json; charset=utf-8');

    return json_decode($response->streamedContent(), true);
}

function importFile(array|string $data): UploadedFile
{
    return UploadedFile::fake()->createWithContent('import.json', is_string($data) ? $data : json_encode($data));
}

it('shows the page with counts', function () {
    $user = User::factory()->create();
    Note::factory()->for($user)->count(2)->create();

    $this->actingAs($user)->get(route('transfer.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('transfer/Index')->where('counts.notes', 2));
});

it('exports everything with folders, notes and boards', function () {
    $user = User::factory()->create();
    $top = Folder::factory()->for($user)->create(['name' => 'Audi', 'color' => '#ef4444']);
    $child = Folder::factory()->in($top)->create(['name' => 'Motor']);
    $a = Note::factory()->in($child)->create(['body' => '<p><strong>DS</strong></p>', 'custom_title' => 'Motor', 'pinned' => true]);
    $b = Note::factory()->for($user)->create(['body' => '<p>Lose</p>']);
    $board = Board::factory()->in($top)->create(['name' => 'Wand']);
    $board->items()->create(['note_id' => $a->id, 'x' => 5, 'y' => 6, 'width' => 300, 'height' => 200]);
    Note::factory()->create(); // someone else's

    $data = exportOf($user);

    expect($data['format'])->toBe('sep7-notes')
        ->and($data['version'])->toBe(11)
        ->and($data['folders'])->toHaveCount(2)
        ->and($data['folders'][0])->toBe(['id' => "f{$top->id}", 'parent' => null, 'name' => 'Audi', 'color' => '#ef4444', 'template' => null, 'pinned' => false])
        ->and($data['folders'][1]['parent'])->toBe("f{$top->id}")
        ->and($data['notes'])->toHaveCount(2)
        ->and($data['notes'][0])->toMatchArray(['folder' => "f{$child->id}", 'title' => 'Motor', 'body' => '<p><strong>DS</strong></p>', 'pinned' => true])
        ->and($data['notes'][1]['folder'])->toBeNull()
        // The galaxy board comes first (created with the account).
        ->and($data['boards'][0])->toMatchArray(['folder' => null, 'name' => 'Galaxie', 'galaxy' => true])
        ->and($data['boards'][1])->toMatchArray(['folder' => "f{$top->id}", 'name' => 'Wand', 'galaxy' => false])
        ->and($data['boards'][1]['cards'][0])->toBe(['note' => "n{$a->id}", 'x' => 5, 'y' => 6, 'width' => 300, 'height' => 200]);
});

it('exports one folder with its subfolders as a top-level tree', function () {
    $user = User::factory()->create();
    $outer = Folder::factory()->for($user)->create();
    $folder = Folder::factory()->in($outer)->create(['name' => 'Audi']);
    $sub = Folder::factory()->in($folder)->create();
    Note::factory()->in($sub)->create();
    Note::factory()->in($outer)->create();
    Note::factory()->for($user)->create();

    $data = exportOf($user, $folder);

    expect(array_column($data['folders'], 'name'))->toHaveCount(2)
        ->and($data['folders'][0])->toMatchArray(['name' => 'Audi', 'parent' => null])
        ->and($data['notes'])->toHaveCount(1);
});

it('does not export foreign folders', function () {
    $folder = Folder::factory()->create();

    $this->actingAs(User::factory()->create())->get(route('transfer.export', ['folder' => $folder->id]))->assertForbidden();
});

it('round-trips an export into another account', function () {
    $user = User::factory()->create();
    $top = Folder::factory()->for($user)->create(['name' => 'Audi', 'color' => '#ef4444']);
    $child = Folder::factory()->in($top)->create(['name' => 'Motor']);
    $a = Note::factory()->in($child)->create(['body' => '<p>A <em>kursiv</em></p>', 'custom_title' => 'Titel A']);
    $b = Note::factory()->in($top)->create(['body' => '<p>B</p>']);
    $board = Board::factory()->in($top)->create(['name' => 'Wand']);
    $board->items()->create(['note_id' => $a->id, 'x' => 10, 'y' => 20, 'width' => 300, 'height' => 200]);
    $board->links()->create(['from_note_id' => min($a->id, $b->id), 'to_note_id' => max($a->id, $b->id)]);

    $file = importFile(exportOf($user));
    $other = User::factory()->create();
    $this->actingAs($other)->post(route('transfer.import'), ['file' => $file])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('notes.index'));

    $newTop = $other->folders()->where('name', 'Audi')->sole();
    $newChild = $other->folders()->where('name', 'Motor')->sole();
    $newA = $other->notes()->where('custom_title', 'Titel A')->sole();
    $newBoard = $other->boards()->where('is_galaxy', false)->sole();

    expect($newTop->color)->toBe('#ef4444')
        ->and($newChild->parent_id)->toBe($newTop->id)
        ->and($newA->folder_id)->toBe($newChild->id)
        ->and($newA->body)->toBe('<p>A <em>kursiv</em></p>')
        ->and($newA->created_at->toIso8601String())->toBe($a->created_at->toIso8601String())
        ->and($newBoard->folder_id)->toBe($newTop->id)
        ->and($newBoard->items()->sole()->only(['note_id', 'x', 'y']))->toBe(['note_id' => $newA->id, 'x' => 10, 'y' => 20])
        ->and($newBoard->links()->count())->toBe(1)
        ->and($user->notes()->count())->toBe(2);
});

it('imports into a chosen folder and never touches existing data', function () {
    $user = User::factory()->create();
    $target = Folder::factory()->for($user)->create();
    $existing = Note::factory()->for($user)->create(['body' => '<p>Bleibt</p>']);

    $this->actingAs($user)->post(route('transfer.import'), [
        'folder_id' => $target->id,
        'file' => importFile([
            'format' => 'sep7-notes', 'version' => 1,
            'folders' => [['id' => 'a', 'parent' => null, 'name' => 'Neu', 'color' => null]],
            'notes' => [
                ['id' => 'x', 'folder' => 'a', 'title' => null, 'body' => "Zeile 1\nZeile 2"],
                ['id' => 'y', 'folder' => null, 'title' => '  Lose  ', 'body' => '<p>lose</p>'],
            ],
        ]),
    ])->assertRedirect(route('folders.show', $target));

    $neu = $user->folders()->where('name', 'Neu')->sole();
    expect($neu->parent_id)->toBe($target->id)
        ->and($neu->notes()->sole()->body)->toBe('<p>Zeile 1</p><p>Zeile 2</p>')
        ->and($user->notes()->where('custom_title', 'Lose')->sole()->folder_id)->toBe($target->id)
        ->and($existing->fresh()->body)->toBe('<p>Bleibt</p>');
});

it('cleans HTML from imported notes', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('transfer.import'), ['file' => importFile([
        'format' => 'sep7-notes', 'version' => 1,
        'notes' => [['id' => 'x', 'body' => '<p>ok<script>alert(1)</script><img src=x onerror=alert(1)></p>']],
    ])]);

    expect($user->notes()->sole()->body)->toBe('<p>ok</p>');
});

it('rejects broken or foreign files and creates nothing', function (string|array $file, string $message) {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('transfer.import'), ['file' => importFile($file)])
        ->assertSessionHasErrors('file');
    expect(session('errors')->first('file'))->toContain($message);

    expect($user->folders()->count())->toBe(0)->and($user->notes()->count())->toBe(0);
})->with([
    'no json' => ['das ist kein json', 'kein JSON'],
    'other format' => [['format' => 'evernote', 'version' => 1], 'keine Notes-Exportdatei'],
    'future version' => [['format' => 'sep7-notes', 'version' => 99], 'neueren Version'],
    'unknown parent' => [['format' => 'sep7-notes', 'version' => 1, 'folders' => [['id' => 'a', 'parent' => 'zz', 'name' => 'A']]], 'unbekannten Überordner'],
    'cycle' => [['format' => 'sep7-notes', 'version' => 1, 'folders' => [['id' => 'a', 'parent' => 'b', 'name' => 'A'], ['id' => 'b', 'parent' => 'a', 'name' => 'B']]], 'im Kreis'],
    'unknown note folder' => [['format' => 'sep7-notes', 'version' => 1, 'notes' => [['id' => 'n', 'folder' => 'zz', 'body' => 'x']]], 'unbekannten Ordner'],
    'unknown board note' => [['format' => 'sep7-notes', 'version' => 1, 'boards' => [['name' => 'W', 'cards' => [['note' => 'zz', 'x' => 0, 'y' => 0, 'width' => 300, 'height' => 200]]]]], 'unbekannte Notiz'],
    'bad color' => [['format' => 'sep7-notes', 'version' => 1, 'folders' => [['id' => 'a', 'parent' => null, 'name' => 'A', 'color' => 'red']]], 'folders.0.color'],
    'name too long' => [['format' => 'sep7-notes', 'version' => 1, 'folders' => [['id' => 'a', 'parent' => null, 'name' => str_repeat('x', 121)]]], 'folders.0.name'],
]);

it('rolls back everything when the import fails halfway', function () {
    $user = User::factory()->create();

    // Valid structure, but a card that is too small to be a valid size.
    $this->actingAs($user)->post(route('transfer.import'), ['file' => importFile([
        'format' => 'sep7-notes', 'version' => 1,
        'folders' => [['id' => 'a', 'parent' => null, 'name' => 'A']],
        'notes' => [['id' => 'n', 'folder' => 'a', 'body' => 'x']],
        'boards' => [['name' => 'W', 'folder' => 'a', 'cards' => [['note' => 'n', 'x' => 0, 'y' => 0, 'width' => 10, 'height' => 200]]]],
    ])])->assertSessionHasErrors('file');

    expect($user->folders()->count())->toBe(0);
});

it('does not import into a foreign folder', function () {
    $foreign = Folder::factory()->create();

    $this->actingAs(User::factory()->create())->post(route('transfer.import'), [
        'folder_id' => $foreign->id,
        'file' => importFile(['format' => 'sep7-notes', 'version' => 1]),
    ])->assertSessionHasErrors('folder_id');
});

it('requires a login', function () {
    $this->get(route('transfer.index'))->assertRedirect(route('login'));
    $this->get(route('transfer.export'))->assertRedirect(route('login'));
    $this->post(route('transfer.import'))->assertRedirect(route('login'));
});

it('adds the strings of an imported galaxy board to the own galaxy board', function () {
    $user = User::factory()->create();
    $folder = Folder::factory()->for($user)->create(['name' => 'Rezepte']);
    [$a, $b] = Note::factory()->in($folder)->count(2)->create()->all();
    $user->galaxyBoard()->links()->create(['from_note_id' => $a->id, 'to_note_id' => $b->id]);

    // Even a single exported folder takes its galaxy strings along.
    $data = exportOf($user, $folder);
    expect(collect($data['boards'])->firstWhere('galaxy', true)['links'])->toBe([["n{$a->id}", "n{$b->id}"]]);

    $other = User::factory()->create();
    $this->actingAs($other)->post(route('transfer.import'), ['file' => importFile($data)])->assertSessionHasNoErrors();

    expect($other->boards()->where('is_galaxy', true)->count())->toBe(1)
        ->and($other->galaxyBoard()->links()->count())->toBe(1);
});

it('still reads files of format version 1', function () {
    $user = User::factory()->create();
    $file = importFile([
        'format' => 'sep7-notes', 'version' => 1,
        'folders' => [], 'notes' => [['id' => 'n1', 'body' => 'Alt'], ['id' => 'n2', 'body' => 'Auch alt']],
        'boards' => [['id' => 'b1', 'folder' => null, 'name' => 'Alte Wand', 'links' => [['n1', 'n2']]]],
    ]);

    $this->actingAs($user)->post(route('transfer.import'), ['file' => $file])->assertSessionHasNoErrors();

    expect($user->boards()->where('name', 'Alte Wand')->sole()->is_galaxy)->toBeFalse()
        ->and($user->boards()->where('name', 'Alte Wand')->sole()->links()->count())->toBe(1);
});

it('exports and imports types and properties, references remapped', function () {
    $user = User::factory()->create();
    $firma = Note::factory()->for($user)->create(['custom_title' => 'Firma XY']);
    $max = Note::factory()->for($user)->create(['custom_title' => 'Max']);
    $max->forceFill(['type' => 'person', 'properties' => ['relation' => ['Freund'], 'birthday' => '1991-03-12', 'works_at' => $firma->id]])->save();
    $meeting = Note::factory()->for($user)->create(['custom_title' => 'Meeting']);
    $meeting->forceFill(['type' => 'event', 'properties' => ['start' => '2026-12-24T18:00', 'attendees' => [$max->id]]])->save();

    $data = exportOf($user);
    $row = collect($data['notes'])->firstWhere('title', 'Max');
    expect($data['version'])->toBe(11)
        ->and($row['type'])->toBe('person')
        ->and($row['properties']['works_at'])->toBe("n{$firma->id}");

    $other = User::factory()->create();
    $this->actingAs($other)->post(route('transfer.import'), ['file' => importFile($data)])->assertRedirect();

    $newMax = Note::where('user_id', $other->id)->where('title', 'Max')->sole();
    $newFirma = Note::where('user_id', $other->id)->where('title', 'Firma XY')->sole();
    $newMeeting = Note::where('user_id', $other->id)->where('title', 'Meeting')->sole();
    expect($newMax->type)->toBe('person')
        ->and($newMax->properties)->toBe(['relation' => ['Freund'], 'birthday' => '1991-03-12', 'works_at' => $newFirma->id])
        ->and($newMeeting->properties['attendees'])->toBe([$newMax->id])
        ->and($newMax->properties_text)->toContain('Arbeitet bei: [[Firma XY]]');
});

it('refuses imported properties the app would refuse', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('transfer.import'), ['file' => importFile([
        'format' => 'sep7-notes', 'version' => 5,
        'notes' => [['id' => 'n1', 'title' => 'Max', 'body' => 'x', 'type' => 'person', 'properties' => ['birthday' => 'gestern']]],
    ])])->assertSessionHasErrors('file');

    expect(Note::where('user_id', $user->id)->count())->toBe(0);
});

it('drops references to notes outside a single-note export', function () {
    $user = User::factory()->create();
    $firma = Note::factory()->for($user)->create(['custom_title' => 'Firma']);
    $max = Note::factory()->for($user)->create(['custom_title' => 'Max', 'body' => '<p>Kollege</p>']);
    $max->forceFill(['type' => 'person', 'properties' => ['likes' => ['Autos'], 'works_at' => $firma->id]])->save();

    $json = json_decode($this->actingAs($user)->get(route('transfer.note', [$max, 'json']))->streamedContent(), true);
    expect($json['notes'][0]['properties'])->toBe(['likes' => ['Autos']]);

    $this->actingAs($user)->get(route('transfer.note', [$max, 'md']))
        ->assertStreamedContent("# Max\n\n- Vorlieben: Autos\n- Arbeitet bei: [[Firma]]\n\nKollege");
    $this->actingAs($user)->get(route('transfer.note', [$max, 'txt']))
        ->assertStreamedContent("Max\n\nVorlieben: Autos\nArbeitet bei: [[Firma]]\n\nKollege");
});

it('exports and imports the own data of switched-on addons', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    useFixtureAddon('hello', $user, $other);
    DB::table('hello_greetings')->insert(['text' => 'Moin']);
    $note = Note::factory()->for($user)->create(['body' => '<p>A</p>']);

    $file = exportOf($user);
    expect($file['version'])->toBe(11)
        ->and($file['addons']['hello'])->toBe(['texts' => ['Moin'], 'notes' => ["n{$note->id}"]]);

    $this->actingAs($other)->post(route('transfer.import'), ['file' => importFile($file)])->assertSessionHasNoErrors();
    expect(DB::table('hello_greetings')->orderBy('id')->pluck('text')->all())->toBe(['Moin', 'Moin', 'Notizen: 1']);
});

it('skips blocks of addons the user has not switched on, and says so', function () {
    $user = User::factory()->create();
    useFixtureAddon('hello');
    $file = ['format' => 'sep7-notes', 'version' => 7, 'notes' => [['id' => 'n1', 'body' => '<p>A</p>']], 'addons' => ['hello' => ['texts' => ['X']], 'unknown' => [1]]];

    $this->actingAs($user)->post(route('transfer.import'), ['file' => importFile($file)])
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast.message', 'Importiert: 0 Ordner, 1 Notiz, 0 Pinwände. Übersprungen (Erweiterung nicht eingeschaltet): hello, unknown.');
    expect(DB::table('hello_greetings')->count())->toBe(0)->and($user->notes()->count())->toBe(1);
});

it('rolls back the whole import when an addon rejects its block', function () {
    $user = User::factory()->create();
    useFixtureAddon('hello', $user);
    $file = ['format' => 'sep7-notes', 'version' => 7, 'notes' => [['id' => 'n1', 'body' => '<p>A</p>']], 'addons' => ['hello' => 'kaputt']];

    $this->actingAs($user)->post(route('transfer.import'), ['file' => importFile($file)])
        ->assertSessionHasErrors(['file' => 'Der Hallo-Block ist kaputt.']);
    expect($user->notes()->count())->toBe(0);
});

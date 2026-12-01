<?php

declare(strict_types=1);

use App\Actions\Remote\RemoteControl;
use App\Mcp\Servers\NotesServer;
use App\Mcp\Tools\ShowInApp;
use App\Models\Board;
use App\Models\Folder;
use App\Models\Note;
use App\Models\User;

it('requires a login', function () {
    $this->getJson(route('remote.poll'))->assertUnauthorized();
    $this->postJson(route('remote.voice'), ['text' => 'öffne galaxie'])->assertUnauthorized();
});

it('delivers new commands to open windows, but never old ones or another account\'s', function () {
    $user = User::factory()->create();
    $remote = app(RemoteControl::class);
    $remote->send($user, 'open', 'galaxy'); // before the window opened

    $start = $this->actingAs($user)->getJson(route('remote.poll'))->assertOk()->assertJsonPath('commands', []);
    $after = $start->json('last_id');

    $folder = Folder::factory()->for($user)->create();
    $remote->send($user, 'show', 'folder', $folder->id);
    $remote->send(User::factory()->create(), 'open', 'home');

    $this->actingAs($user)->getJson(route('remote.poll', ['after' => $after]))
        ->assertJsonCount(1, 'commands')
        ->assertJsonPath('commands.0.action', 'show')
        ->assertJsonPath('commands.0.type', 'folder')
        ->assertJsonPath('commands.0.target_id', $folder->id);

    // Stale commands are not replayed when a window wakes up later.
    $this->travel(2)->minutes();
    $this->actingAs($user)->getJson(route('remote.poll', ['after' => $after]))->assertJsonPath('commands', []);
});

it('lets Claude show things in the open app and tells whether it is open', function () {
    $user = User::factory()->create();
    $folder = Folder::factory()->for($user)->create(['name' => 'Technik']);

    NotesServer::actingAs($user)->tool(ShowInApp::class, ['action' => 'show', 'type' => 'folder', 'id' => $folder->id])
        ->assertOk()->assertSee('auf keinem Gerät geöffnet');

    $this->actingAs($user)->getJson(route('remote.poll'));

    NotesServer::actingAs($user)->tool(ShowInApp::class, ['action' => 'show', 'type' => 'folder', 'id' => $folder->id])
        ->assertOk()->assertSee('Erledigt: Notes zeigt jetzt den Ordner „Technik“');
    NotesServer::actingAs($user)->tool(ShowInApp::class, ['action' => 'search', 'text' => 'Öl'])->assertOk();
    NotesServer::actingAs($user)->tool(ShowInApp::class, ['action' => 'open', 'type' => 'note', 'id' => Note::factory()->create()->id])
        ->assertHasErrors(['gibt es nicht']);

    expect($user->remoteCommands()->pluck('action')->all())->toBe(['show', 'show', 'search']);
});

it('understands spoken commands', function (string $said, array $expected) {
    $user = User::factory()->create();
    $audi = Folder::factory()->for($user)->create(['name' => 'Audi 80 Coupé']);
    $technik = Folder::factory()->in($audi)->create(['name' => 'Technik']);
    $motor = Note::factory()->in($technik)->create(['custom_title' => 'Motor DS', 'body' => '<p>Vergaser Pierburg 2E2</p>']);
    Note::factory()->in($technik)->create(['custom_title' => 'Technik-Daten']);
    $board = Board::factory()->for($user)->create(['name' => 'Ermittlung']);
    $ids = ['audi' => $audi->id, 'technik' => $technik->id, 'motor' => $motor->id, 'board' => $board->id];

    $response = $this->actingAs($user)->postJson(route('remote.voice'), ['text' => $said])->assertOk();

    if ($expected === []) {
        $response->assertJsonPath('ok', false)->assertJsonPath('command', null);

        return;
    }
    $response->assertJsonPath('ok', true)
        ->assertJsonPath('command.action', $expected[0])
        ->assertJsonPath('command.type', $expected[1])
        ->assertJsonPath('command.target_id', isset($expected[2]) ? ($ids[$expected[2]] ?? null) : null);
    if (isset($expected[3])) {
        $response->assertJsonPath('command.text', $expected[3]);
    }
})->with([
    'open note' => ['Öffne Notiz Motor DS', ['open', 'note', 'motor']],
    'open note, partial and lowercase' => ['öffne notiz motor', ['open', 'note', 'motor']],
    'show folder' => ['Zeig mir den Ordner Technik', ['show', 'folder', 'technik']],
    'cluster means folder' => ['Zeige Cluster Audi 80 Coupe', ['show', 'folder', 'audi']],
    'without type the folder wins on a tie' => ['zeige technik', ['show', 'folder', 'technik']],
    'speech error' => ['Öffne Notiz Moto DS.', ['open', 'note', 'motor']],
    'board' => ['Öffne die Pinwand Ermittlung', ['open', 'board', 'board']],
    'galaxy' => ['Öffne die Galaxie', ['open', 'galaxy']],
    'home' => ['Geh zur Startseite', ['open', 'home']],
    'search' => ['Suche nach Ölwechsel', ['search', null, null, 'ölwechsel']],
    'polite' => ['Hey Claude, kannst du mir bitte Notiz Motor DS zeigen', ['show', 'note', 'motor']],
    'zoom in' => ['Zoom rein', ['view', null, null, 'zoom-in']],
    'zoom out' => ['bitte rauszoomen', ['view', null, null, 'zoom-out']],
    'overview' => ['Zeig mir alles', ['view', null, null, 'overview']],
    'rotate off' => ['Drehen aus', ['view', null, null, 'rotate-off']],
    'rotate on' => ['Drehen an', ['view', null, null, 'rotate-on']],
    'links off' => ['Fäden ausblenden', ['view', null, null, 'links-off']],
    'close card' => ['Schließen', ['view', null, null, 'close']],
    'fullscreen on' => ['Vollbild', ['view', null, null, 'fullscreen-on']],
    'fullscreen on, sentence' => ['Mach das Vollbild an', ['view', null, null, 'fullscreen-on']],
    'galaxy in fullscreen' => ['Galaxie im Vollbild', ['view', null, null, 'fullscreen-on']],
    'fullscreen off' => ['Vollbild beenden', ['view', null, null, 'fullscreen-off']],
    'normal view' => ['Normale Ansicht', ['view', null, null, 'fullscreen-off']],
    'back' => ['Geh zurück', ['back', null]],
    'stop listening' => ['Stopp', ['stop', null]],
    'note by its text' => ['Öffne die Notiz über den Vergaser', ['open', 'note', 'motor']],
    'nothing found' => ['Öffne Notiz Fahrradschloss', []],
    'no name' => ['Zeige Ordner', []],
]);

it('never finds another account\'s notes by voice', function () {
    $user = User::factory()->create();
    Note::factory()->create(['custom_title' => 'Geheimplan']);

    $this->actingAs($user)->postJson(route('remote.voice'), ['text' => 'öffne notiz geheimplan'])
        ->assertJsonPath('ok', false);
});

it('offers choices when several names fit equally well', function () {
    $user = User::factory()->create();
    $a = Folder::factory()->for($user)->create(['name' => 'Audi']);
    $b = Folder::factory()->for($user)->create(['name' => 'BMW']);
    Note::factory()->in($a)->create(['custom_title' => 'Ölwechsel']);
    Note::factory()->in($b)->create(['custom_title' => 'Ölwechsel']);

    $response = $this->actingAs($user)->postJson(route('remote.voice'), ['text' => 'öffne notiz ölwechsel'])
        ->assertJsonPath('ok', false)
        ->assertJsonCount(2, 'choices')
        ->assertJsonPath('choices.0.label', 'Ölwechsel')
        ->assertJsonPath('choices.0.command.action', 'open')
        ->assertJsonPath('choices.0.command.type', 'note');

    expect(collect($response->json('choices'))->pluck('detail')->sort()->values()->all())
        ->toBe(['Notiz · Audi', 'Notiz · BMW']);
});

it('lets Claude zoom the galaxy and go back', function () {
    $user = User::factory()->create();

    NotesServer::actingAs($user)->tool(ShowInApp::class, ['action' => 'view', 'text' => 'zoom-in'])->assertOk();
    NotesServer::actingAs($user)->tool(ShowInApp::class, ['action' => 'back'])->assertOk();
    NotesServer::actingAs($user)->tool(ShowInApp::class, ['action' => 'view', 'text' => 'explode'])->assertHasErrors();

    expect($user->remoteCommands()->get(['action', 'text'])->toArray())->toBe([
        ['action' => 'view', 'text' => 'zoom-in'],
        ['action' => 'back', 'text' => null],
    ]);
});

it('opens the galaxy board by its name, not the 3D view', function (string $said) {
    $user = User::factory()->create();
    Board::factory()->for($user)->create(['name' => 'Pinwand Ideen']);

    $this->actingAs($user)->postJson(route('remote.voice'), ['text' => $said])
        ->assertOk()
        ->assertJsonPath('command.action', 'open')
        ->assertJsonPath('command.type', 'board')
        ->assertJsonPath('command.target_id', $user->galaxyBoard()->id);
})->with(['Öffne die Galaxie-Pinwand', 'Öffne Galaxie Pinnwand', 'zeig mir die Galaxie Pinwand']);

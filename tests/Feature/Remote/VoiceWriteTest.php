<?php

declare(strict_types=1);

use App\Models\Board;
use App\Models\Folder;
use App\Models\Note;
use App\Models\User;
use Illuminate\Testing\TestResponse;

function voiceUser(): array
{
    $user = User::factory()->create();
    $audi = Folder::factory()->for($user)->create(['name' => 'Audi']);
    $technik = Folder::factory()->in($audi)->create(['name' => 'Technik']);
    $testen = Folder::factory()->for($user)->create(['name' => 'Testen']);
    $motor = Note::factory()->in($technik)->create(['custom_title' => 'Motor DS']);
    Note::factory()->in($testen)->count(2)->create();

    return compact('user', 'audi', 'technik', 'testen', 'motor');
}

function say(User $user, string $text, array $context = []): TestResponse
{
    return test()->actingAs($user)->postJson(route('remote.voice'), ['text' => $text, 'context' => $context])->assertOk();
}

function perform(User $user, array $perform): TestResponse
{
    return test()->actingAs($user)->postJson(route('remote.perform'), ['perform' => $perform])->assertOk();
}

it('asks before deleting a folder and then deletes it, keeping its notes', function () {
    ['user' => $user, 'testen' => $testen] = voiceUser();

    $response = say($user, 'Lösche den Ordner Testen')
        ->assertJsonPath('perform.kind', 'delete')
        ->assertJsonPath('perform.type', 'folder')
        ->assertJsonPath('perform.id', $testen->id)
        ->assertJsonPath('confirm', 'Ordner „Testen“ löschen? Seine 2 Notizen und 0 Unterordner wandern auf die Startseite.');

    expect($testen->fresh())->not->toBeNull(); // nothing happens before „Ja“

    perform($user, $response->json('perform'))
        ->assertJsonPath('ok', true)
        ->assertJsonPath('command.action', 'changed')
        ->assertJsonPath('command.text', 'deleted');

    expect($testen->fresh())->toBeNull()
        ->and(Note::where('user_id', $user->id)->whereNull('folder_id')->count())->toBe(2);
});

it('understands „lösche testen“ as deleting, not showing', function () {
    ['user' => $user] = voiceUser();

    say($user, 'lösche testen')->assertJsonPath('perform.kind', 'delete')->assertJsonPath('command', null);
    say($user, 'Ordner Testen löschen')->assertJsonPath('perform.type', 'folder');
});

it('creates a note in a named or the current folder, keeping the spoken text', function () {
    ['user' => $user, 'technik' => $technik, 'audi' => $audi] = voiceUser();

    $response = say($user, 'Neue Notiz in Technik Ölwechsel bei 120.000 km, 5W-40')
        ->assertJsonPath('perform.kind', 'create-note')
        ->assertJsonPath('perform.folder_id', $technik->id)
        ->assertJsonPath('perform.text', 'Ölwechsel bei 120.000 km, 5W-40')
        ->assertJsonPath('confirm', null);

    $result = perform($user, $response->json('perform'))->assertJsonPath('command.action', 'open');
    $note = Note::findOrFail($result->json('command.target_id'));
    expect($note->user_id)->toBe($user->id)->and($note->folder_id)->toBe($technik->id)->and($note->title)->toBe('Ölwechsel bei 120.000 km, 5W-40');

    say($user, 'Notiere Reifen bestellen', ['folder_id' => $audi->id])
        ->assertJsonPath('perform.folder_id', $audi->id)
        ->assertJsonPath('perform.text', 'Reifen bestellen');
    say($user, 'Neue Notiz')->assertJsonPath('perform.folder_id', null)->assertJsonPath('perform.text', '');
});

it('creates folders, also inside another folder', function () {
    ['user' => $user, 'audi' => $audi] = voiceUser();

    $response = say($user, 'Neuer Ordner Reifen in Audi')
        ->assertJsonPath('perform.kind', 'create-folder')
        ->assertJsonPath('perform.name', 'Reifen')
        ->assertJsonPath('perform.parent_id', $audi->id);
    perform($user, $response->json('perform'))->assertJsonPath('ok', true);

    expect(Folder::where('name', 'Reifen')->sole()->parent_id)->toBe($audi->id);

    say($user, 'lege einen Ordner Werkstatt an')->assertJsonPath('perform.name', 'Werkstatt')->assertJsonPath('perform.parent_id', null);
    say($user, 'Neuer Ordner')->assertJsonPath('ok', false);
});

it('appends dictated text to the open note, otherwise makes a new one', function () {
    ['user' => $user, 'motor' => $motor] = voiceUser();

    say($user, 'Schreib dazu Zündkerzen gewechselt.', ['note_id' => $motor->id])
        ->assertJsonPath('command.action', 'append')
        ->assertJsonPath('command.target_id', $motor->id)
        ->assertJsonPath('command.text', 'Zündkerzen gewechselt');

    say($user, 'Schreib Zündkerzen gewechselt')->assertJsonPath('perform.kind', 'create-note');
});

it('renames and moves by voice, with „dieser Ordner“ as the current one', function () {
    ['user' => $user, 'technik' => $technik, 'testen' => $testen, 'motor' => $motor] = voiceUser();

    $rename = say($user, 'Benenne Ordner Testen in Probe um')
        ->assertJsonPath('perform.kind', 'rename')
        ->assertJsonPath('perform.id', $testen->id)
        ->assertJsonPath('perform.name', 'Probe');
    perform($user, $rename->json('perform'));
    expect($testen->fresh()->name)->toBe('Probe');

    $move = say($user, 'Verschiebe Notiz Motor nach Probe')
        ->assertJsonPath('perform.kind', 'move')
        ->assertJsonPath('perform.id', $motor->id)
        ->assertJsonPath('perform.folder_id', $testen->id);
    perform($user, $move->json('perform'));
    expect($motor->fresh()->folder_id)->toBe($testen->id);

    say($user, 'Verschiebe diesen Ordner nach oben', ['folder_id' => $technik->id])
        ->assertJsonPath('perform.type', 'folder')
        ->assertJsonPath('perform.id', $technik->id)
        ->assertJsonPath('perform.folder_id', null);
    say($user, 'Lösche diese Notiz', ['note_id' => $motor->id])->assertJsonPath('perform.id', $motor->id);
});

it('never lets a folder move into itself', function () {
    ['user' => $user, 'audi' => $audi, 'technik' => $technik] = voiceUser();

    perform($user, ['kind' => 'move', 'type' => 'folder', 'id' => $audi->id, 'folder_id' => $technik->id])
        ->assertJsonPath('ok', false);
    expect($audi->fresh()->parent_id)->toBeNull();
});

it('never touches another account\'s data', function () {
    ['user' => $user, 'audi' => $audi] = voiceUser();
    $foreignFolder = Folder::factory()->create(['name' => 'Fremd']);
    $foreignNote = Note::factory()->in($foreignFolder)->create();
    $foreignBoard = Board::factory()->create();

    foreach ([
        ['kind' => 'delete', 'type' => 'note', 'id' => $foreignNote->id],
        ['kind' => 'delete', 'type' => 'folder', 'id' => $foreignFolder->id],
        ['kind' => 'delete', 'type' => 'board', 'id' => $foreignBoard->id],
        ['kind' => 'rename', 'type' => 'folder', 'id' => $foreignFolder->id, 'name' => 'X'],
        ['kind' => 'move', 'type' => 'note', 'id' => $foreignNote->id, 'folder_id' => $audi->id],
        ['kind' => 'move', 'type' => 'note', 'id' => Note::factory()->for($user)->create()->id, 'folder_id' => $foreignFolder->id],
        ['kind' => 'create-note', 'folder_id' => $foreignFolder->id, 'text' => 'x'],
        ['kind' => 'create-folder', 'name' => 'x', 'parent_id' => $foreignFolder->id],
    ] as $payload) {
        perform($user, $payload)->assertJsonPath('ok', false);
    }

    expect($foreignNote->fresh())->not->toBeNull()
        ->and($foreignFolder->fresh()->name)->toBe('Fremd')
        ->and($foreignBoard->fresh())->not->toBeNull()
        ->and(Folder::where('user_id', $user->id)->where('name', 'x')->exists())->toBeFalse();

    // A foreign context is ignored.
    say($user, 'Lösche diesen Ordner', ['folder_id' => $foreignFolder->id])->assertJsonPath('ok', false);
});

it('requires a login to perform', function () {
    $this->postJson(route('remote.perform'), ['perform' => ['kind' => 'create-note']])->assertUnauthorized();
});

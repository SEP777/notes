<?php

declare(strict_types=1);

use App\Actions\Remote\ParseVoiceCommand;
use App\Actions\Remote\RemoteControl;
use App\Mcp\Servers\NotesServer;
use App\Mcp\Tools\ShowInApp;
use App\Models\Folder;
use App\Models\User;

const DEVICE_TEST_PHONE = 'Mozilla/5.0 (Linux; Android 14; SM-S918B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36';
const DEVICE_TEST_PC = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36';

/** Opens a window on a device: first poll, returns where it starts. */
function openDeviceWindow(User $user, string $id, string $kind, string $agent): int
{
    return (int) test()->actingAs($user)->withHeader('User-Agent', $agent)
        ->getJson(route('remote.poll', ['device' => $id, 'kind' => $kind]))->assertOk()->json('last_id');
}

function pollDeviceWindow(User $user, string $id, string $kind, int $after, ?string $browser = null): array
{
    return test()->actingAs($user)->getJson(route('remote.poll', array_filter(['device' => $id, 'kind' => $kind, 'after' => $after, 'browser' => $browser], fn ($v) => $v !== null)))->json('commands');
}

it('knows which windows are open on which device, only for the own account', function () {
    $user = User::factory()->create();
    openDeviceWindow($user, 'phone-0001', 'phone', DEVICE_TEST_PHONE);
    openDeviceWindow($user, 'pc-000001', 'computer', DEVICE_TEST_PC);
    openDeviceWindow(User::factory()->create(), 'other-001', 'tablet', DEVICE_TEST_PC);

    $devices = app(RemoteControl::class)->devices($user);

    expect(collect($devices)->pluck('kind')->sort()->values()->all())->toBe(['computer', 'phone'])
        ->and(collect($devices)->firstWhere('kind', 'phone')['label'])->toBe('Android, Chrome')
        ->and(collect($devices)->firstWhere('kind', 'computer')['name'])->toBe('Rechner');

    $this->travel(RemoteControl::ONLINE_SECONDS + 1)->seconds();
    expect(app(RemoteControl::class)->devices($user))->toBe([]);
});

it('rejects made-up device ids and kinds', function () {
    $this->actingAs(User::factory()->create());

    $this->getJson(route('remote.poll', ['device' => '<script>', 'kind' => 'phone']))->assertUnprocessable();
    $this->getJson(route('remote.poll', ['device' => 'abcdefgh', 'kind' => 'toaster']))->assertUnprocessable();
});

it('delivers a command only to the device it is meant for', function () {
    $user = User::factory()->create();
    $phone = openDeviceWindow($user, 'phone-0001', 'phone', DEVICE_TEST_PHONE);
    $pc = openDeviceWindow($user, 'pc-000001', 'computer', DEVICE_TEST_PC);
    $remote = app(RemoteControl::class);

    $remote->send($user, 'open', 'galaxy', device: 'computer');
    $remote->send($user, 'open', 'home');

    expect(array_column(pollDeviceWindow($user, 'phone-0001', 'phone', $phone), 'type'))->toBe(['home'])
        ->and(array_column(pollDeviceWindow($user, 'pc-000001', 'computer', $pc), 'type'))->toBe(['galaxy', 'home']);
});

it('lets Claude target a device and says where Notes is open', function () {
    $user = User::factory()->create();
    $folder = Folder::factory()->for($user)->create(['name' => 'Garten']);
    openDeviceWindow($user, 'pc-000001', 'computer', DEVICE_TEST_PC);

    NotesServer::actingAs($user)->tool(ShowInApp::class, ['action' => 'open', 'type' => 'folder', 'id' => $folder->id, 'device' => 'phone'])
        ->assertHasErrors(['„Handy“ ist Notes gerade nicht offen']);
    NotesServer::actingAs($user)->tool(ShowInApp::class, ['action' => 'open', 'type' => 'folder', 'id' => $folder->id, 'device' => 'computer'])
        ->assertOk()->assertSee('auf dem Gerät „Rechner“')->assertSee('Rechner (Windows, Chrome)');

    expect($user->remoteCommands()->pluck('device')->all())->toBe(['computer']);
});

it('understands „auf dem Handy …, am PC …“ by voice', function () {
    $user = User::factory()->create();
    $garten = Folder::factory()->for($user)->create(['name' => 'Garten']);
    openDeviceWindow($user, 'phone-0001', 'phone', DEVICE_TEST_PHONE);

    $this->actingAs($user)->postJson(route('remote.voice'), ['text' => 'auf dem Handy öffne Garten, am PC öffne die Galaxie'])
        ->assertJsonPath('ok', true)
        ->assertJsonPath('remote', true)
        ->assertJsonPath('command', null)
        ->assertJsonPath('rest', 'am PC öffne die Galaxie');

    $command = $user->remoteCommands()->sole();
    expect($command->device)->toBe('phone')->and($command->target_type)->toBe('folder')->and($command->target_id)->toBe($garten->id);

    // No window on a computer: say so, send nothing.
    $this->actingAs($user)->postJson(route('remote.voice'), ['text' => 'am PC öffne die Galaxie'])
        ->assertJsonPath('ok', false);
    expect($user->remoteCommands()->count())->toBe(1);
});

it('finds the device only at the start or end of a step', function (string $said, string $clause, ?string $kind) {
    expect(app(ParseVoiceCommand::class)->deviceOf($said))->toBe([$clause, $kind]);
})->with([
    ['auf dem Handy öffne Garten', 'öffne Garten', 'phone'],
    ['öffne Garten am Rechner', 'öffne Garten', 'computer'],
    ['auf dem Tablet Garten öffnen', 'öffne Garten', 'tablet'],
    ['am PC die Galaxie zeigen', 'zeig die Galaxie', 'computer'],
    ['öffne Galaxie in Firefox', 'öffne Galaxie', 'firefox'],
    ['im Brave Garten öffnen', 'öffne Garten', 'brave'],
    ['notiere am PC arbeiten heute', 'notiere am PC arbeiten heute', null],
]);

it('targets one browser on the same computer („in Firefox …“)', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->getJson(route('remote.poll', ['device' => 'brave-0001', 'kind' => 'computer', 'browser' => 'brave']));
    $this->actingAs($user)->withHeader('User-Agent', 'Mozilla/5.0 (X11; Linux x86_64; rv:133.0) Gecko/20100101 Firefox/133.0')
        ->getJson(route('remote.poll', ['device' => 'fox-00001', 'kind' => 'computer', 'browser' => 'firefox']));

    // Brave names itself; the server would only see Chrome.
    expect(collect(app(RemoteControl::class)->devices($user))->pluck('label')->sort()->values()->all())
        ->toBe(['Brave', 'Linux, Firefox']);

    $this->actingAs($user)->postJson(route('remote.voice'), ['text' => 'Öffne Galaxie in Firefox'])
        ->assertJsonPath('ok', true)->assertJsonPath('remote', true);
    expect($user->remoteCommands()->sole()->device)->toBe('firefox')
        ->and(pollDeviceWindow($user, 'brave-0001', 'computer', 0, 'brave'))->toBe([])
        ->and(array_column(pollDeviceWindow($user, 'fox-00001', 'computer', 0, 'firefox'), 'type'))->toBe(['galaxy']);

    $this->actingAs($user)->postJson(route('remote.voice'), ['text' => 'öffne Galaxie in Safari'])->assertJsonPath('ok', false);
    NotesServer::actingAs($user)->tool(ShowInApp::class, ['action' => 'open', 'type' => 'galaxy', 'device' => 'brave'])
        ->assertOk()->assertSee('im Browser „Brave“');
    $this->getJson(route('remote.poll', ['device' => 'abcdefgh', 'kind' => 'computer', 'browser' => 'netscape']))->assertUnprocessable();
});

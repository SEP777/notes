<?php

declare(strict_types=1);

use App\Addons\Addons;
use App\Addons\AddonStore;
use App\Addons\Manifest;
use App\Models\User;
use App\System\ServerTasks;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->dir = sys_get_temp_dir().'/notes-tasks-'.uniqid();
    config(['notes.tasks_dir' => $this->dir, 'notes.addons_path' => base_path('tests/Fixtures/addons')]);
    app()->forgetInstance(ServerTasks::class);
    app()->forgetInstance(Addons::class);

    $repo = fn (string $name, array $extra = []) => $extra + [
        'name' => $name, 'description' => "Beschreibung {$name}", 'archived' => false, 'private' => false,
        'default_branch' => 'main', 'pushed_at' => '2026-12-01T10:00:00Z', 'html_url' => 'https://evil.example/'.$name,
    ];
    $manifest = fn (string $id, string $name, string $requires = '^1.0') => json_encode([
        'id' => $id, 'name' => $name, 'description' => "Addon {$name}", 'version' => '1.0.0', 'requires' => $requires,
    ]);

    // Closures, so a test can swap the answers (a second Http::fake would only append).
    $this->github = Http::response([
        $repo('notes_addon_neu'),                         // id differs from the repository name
        $repo('notes_addon_hello'),                       // installed, id = name
        $repo('notes_addon_statistics'),                  // installed as addons/everyone
        $repo('notes_addon_broken'),                      // first store version cloned it to addons/broken
        $repo('notes_addon_zukunft'),                     // needs a newer interface
        $repo('notes_addon_leer'),                        // no addon.json
        $repo('notes'),                                   // not an addon
        $repo('notes-addon-starter'),                     // wrong prefix
        $repo('notes_addon_Bad_Name'),                    // not a valid name
        $repo('notes_addon_alt', ['archived' => true]),   // archived
    ]);
    $this->raw = [
        'notes_addon_neu' => $manifest('neues-addon', 'Neues Addon'),
        'notes_addon_hello' => $manifest('hello', 'Hallo'),
        'notes_addon_statistics' => $manifest('everyone', 'Für alle'),
        'notes_addon_broken' => $manifest('repariert', 'Repariert'),
        'notes_addon_zukunft' => $manifest('zukunft', 'Zukunft', '^2.0'),
    ];
    Http::fake([
        'api.github.com/*' => fn () => $this->github,
        'raw.githubusercontent.com/*' => function (Request $request) {
            $repo = explode('/', parse_url($request->url(), PHP_URL_PATH) ?: '')[2] ?? '';

            return isset($this->raw[$repo]) ? Http::response($this->raw[$repo]) : Http::response('404: Not Found', 404);
        },
    ]);

    $this->admin = User::factory()->create(['is_admin' => true]);
});

afterEach(fn () => File::deleteDirectory($this->dir));

function storePage(): TestResponse
{
    return test()->actingAs(test()->admin)->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('admin.addon-store'));
}

/** @return Collection<string, array<string, mixed>> store entries by repository key */
function storeAddons(): Collection
{
    $addons = collect();
    // Not an arrow function: it would copy $addons instead of passing the reference on.
    storePage()->assertOk()->assertInertia(function ($page) use (&$addons) {
        $page->component('admin/AddonStore')->where('addons', function ($list) use (&$addons) {
            $addons = collect($list)->keyBy('key');

            return true;
        });
    });

    return $addons;
}

it('is only for admins and asks for the password first', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('admin.addon-store'))->assertForbidden();
    $this->actingAs($user)->post(route('admin.addon-store.install', 'neu'))->assertForbidden();
    $this->actingAs($user)->delete(route('admin.addon-store.uninstall', 'hello'))->assertForbidden();
    expect(File::exists($this->dir.'/requests'))->toBeFalse();

    $this->actingAs($this->admin)->get(route('admin.addon-store'))->assertRedirect(route('password.confirm'));
});

it('lists only notes_addon_ repositories with the id from their addon.json', function () {
    $addons = storeAddons();

    expect($addons->keys()->sort()->values()->all())->toBe(['broken', 'hello', 'leer', 'neu', 'statistics', 'zukunft'])
        ->and($addons['neu'])->toMatchArray(['id' => 'neues-addon', 'name' => 'Neues Addon', 'description' => 'Addon Neues Addon',
            'installed' => false, 'error' => null, 'repo' => 'notes_addon_neu'])
        // Links are built from the owner, never taken from GitHub's answer.
        ->and($addons['neu']['url'])->toBe('https://github.com/'.AddonStore::OWNER.'/notes_addon_neu')
        ->and($addons['hello'])->toMatchArray(['installed' => true, 'folder' => 'hello', 'version' => '1.2.0'])
        // Installed by hand under its id, although the repository is named differently.
        ->and($addons['statistics'])->toMatchArray(['id' => 'everyone', 'installed' => true, 'folder' => 'everyone'])
        // Found under the repository name, so it can be removed.
        ->and($addons['broken'])->toMatchArray(['installed' => true, 'folder' => 'broken'])
        ->and($addons['broken']['error'])->toBeString()
        ->and($addons['zukunft'])->toMatchArray(['installed' => false, 'error' => 'Braucht die Addon-Schnittstelle ^2.0, Notes bietet '.Addons::API.'.'])
        ->and($addons['leer'])->toMatchArray(['id' => null, 'name' => 'Leer', 'description' => 'Beschreibung notes_addon_leer'])
        ->and($addons['leer']['error'])->toBeString();
});

it('shows a notice when GitHub cannot be reached', function () {
    $this->github = Http::response('down', 503);

    storePage()->assertOk()->assertInertia(fn ($page) => $page->where('addons', null));
});

it('installs into the folder named like the id in addon.json, once', function () {
    $this->actingAs($this->admin)->post(route('admin.addon-store.install', 'neu'))
        ->assertRedirect(route('admin.addon-store'));

    expect(File::exists($this->dir.'/requests/addon-install.neues-addon.neu.request'))->toBeTrue()
        ->and(app(ServerTasks::class)->pendingAddons())->toBe([['action' => 'install', 'id' => 'neues-addon']]);

    // One task at a time: neither a second addon nor an update is queued.
    $this->actingAs($this->admin)->post(route('admin.addon-store.install', 'neu'));
    expect(app(ServerTasks::class)->request('update', 'x'))->toBeFalse()
        ->and(glob($this->dir.'/requests/*.request'))->toHaveCount(1);

    storePage()->assertInertia(fn ($page) => $page->where('busy', true)->where('pending.0.id', 'neues-addon'));
});

it('installs only listed, valid and not yet installed addons', function () {
    $this->actingAs($this->admin)->post(route('admin.addon-store.install', 'everyone'))->assertNotFound();
    $this->actingAs($this->admin)->post(route('admin.addon-store.install', 'Bad_Name'))->assertNotFound();
    $this->actingAs($this->admin)->post(route('admin.addon-store.install', 'alt'))->assertNotFound();
    $this->actingAs($this->admin)->post(route('admin.addon-store.install', 'zukunft'))->assertRedirect();
    $this->actingAs($this->admin)->post(route('admin.addon-store.install', 'leer'))->assertRedirect();
    $this->actingAs($this->admin)->post(route('admin.addon-store.install', 'statistics'))->assertRedirect();
    $this->actingAs($this->admin)->post(route('admin.addon-store.install', 'hello'))->assertRedirect();

    expect(File::exists($this->dir.'/requests'))->toBeFalse();
});

it('switches an addon off before removing its folder and keeps its row', function () {
    useFixtureAddon('everyone');

    $this->actingAs($this->admin)->delete(route('admin.addon-store.uninstall', 'statistics'))
        ->assertRedirect(route('admin.addon-store'));

    app()->forgetInstance(Addons::class);
    expect(app(Addons::class)->installed()['everyone']->enabled)->toBeFalse()
        ->and(File::exists($this->dir.'/requests/addon-uninstall.everyone.request'))->toBeTrue();
});

it('removes a folder named after the repository', function () {
    $this->actingAs($this->admin)->delete(route('admin.addon-store.uninstall', 'broken'))->assertRedirect();

    expect(app(ServerTasks::class)->pendingAddons())->toBe([['action' => 'uninstall', 'id' => 'broken']]);
});

it('removes only installed addons the store lists', function () {
    $this->actingAs($this->admin)->delete(route('admin.addon-store.uninstall', 'neu'))->assertNotFound();
    $this->actingAs($this->admin)->delete(route('admin.addon-store.uninstall', 'everyone'))->assertNotFound();
    $this->actingAs($this->admin)->delete(route('admin.addon-store.uninstall', 'future'))->assertNotFound();

    expect(File::exists($this->dir.'/requests'))->toBeFalse();
});

it('shows the outcome of the last server task', function () {
    File::ensureDirectoryExists($this->dir.'/status');
    File::put($this->dir.'/status/update.json', json_encode(['state' => 'failed', 'message' => 'Ungültiger Auftrag – Details im Log.',
        'finished_at' => '2026-12-08T15:06:00+01:00', 'from' => 'abc']));

    storePage()->assertInertia(fn ($page) => $page
        ->where('last', ['state' => 'failed', 'message' => 'Ungültiger Auftrag – Details im Log.', 'finished_at' => '2026-12-08T15:06:00+01:00']));
});

it('waits while an update runs', function () {
    File::ensureDirectoryExists($this->dir.'/status');
    File::put($this->dir.'/status/update.json', json_encode(['state' => 'running']));

    $this->actingAs($this->admin)->post(route('admin.addon-store.install', 'neu'))->assertRedirect();

    expect(File::exists($this->dir.'/requests'))->toBeFalse();
});

it('accepts only valid addon tasks', function (string $action, string $id, ?string $key) {
    app(ServerTasks::class)->requestAddon($action, $id, 'x', $key);
})->with([
    ['remove', 'neu', null],
    ['install', '../etc', 'etc'],
    ['install', 'a b', 'ab'],
    ['install', 'Neu', 'neu'],
    ['install', 'neu', null],
    ['install', 'neu', '../x'],
    ['install', 'neu', 'a.b'],
    ['uninstall', 'neu', 'neu'],
])->throws(InvalidArgumentException::class);

it('reads the store name from the repository name', function () {
    expect(AddonStore::keyOf('notes_addon_statistics'))->toBe('statistics')
        ->and(AddonStore::keyOf('notes_addon_my_stats'))->toBe('my_stats')
        ->and(AddonStore::keyOf('notes_addon_'))->toBeNull()
        ->and(AddonStore::keyOf('notes_addon_Stats'))->toBeNull()
        ->and(AddonStore::keyOf('notes-addon-starter'))->toBeNull();
});

it('uses the same owner and patterns as the root update script', function () {
    $script = (string) file_get_contents(base_path('deploy/bin/notes-update'));

    expect($script)->toContain('STORE_OWNER='.AddonStore::OWNER."\n")
        ->toContain('[[ $ADDON_ID =~ '.trim(Manifest::ID, '/').' ]]')
        ->toContain('[[ $ADDON_REPO =~ '.trim(AddonStore::KEY, '/').' ]]')
        // Arguments are checked only after the status file is set up, so a refused task is reported.
        ->and(strpos($script, 'usage() {'))->toBeGreaterThan((int) strpos($script, 'status() {'));
});

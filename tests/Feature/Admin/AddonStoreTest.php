<?php

declare(strict_types=1);

use App\Addons\Addons;
use App\Addons\AddonStore;
use App\Addons\Manifest;
use App\Models\User;
use App\System\ServerTasks;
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
        'pushed_at' => '2026-12-01T10:00:00Z', 'html_url' => 'https://evil.example/'.$name,
    ];
    // A closure, so a test can swap the answer (a second Http::fake would only append).
    Http::fake(['api.github.com/*' => fn () => $this->github]);
    $this->github = Http::response([
        $repo('notes_addon_neu'),
        $repo('notes_addon_hello'),
        $repo('notes_addon_broken'),
        $repo('notes'),                                   // not an addon
        $repo('notes-addon-starter'),                     // wrong prefix
        $repo('notes_addon_Bad_Name'),                    // not a valid id
        $repo('notes_addon_alt', ['archived' => true]),   // archived
    ]);

    $this->admin = User::factory()->create(['is_admin' => true]);
});

afterEach(fn () => File::deleteDirectory($this->dir));

function storePage(): TestResponse
{
    return test()->actingAs(test()->admin)->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('admin.addon-store'));
}

it('is only for admins and asks for the password first', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('admin.addon-store'))->assertForbidden();
    $this->actingAs($user)->post(route('admin.addon-store.install', 'neu'))->assertForbidden();
    $this->actingAs($user)->delete(route('admin.addon-store.uninstall', 'hello'))->assertForbidden();
    expect(File::exists($this->dir.'/requests'))->toBeFalse();

    $this->actingAs($this->admin)->get(route('admin.addon-store'))->assertRedirect(route('password.confirm'));
});

it('lists only notes_addon_ repositories and marks the installed ones', function () {
    storePage()->assertOk()->assertInertia(fn ($page) => $page
        ->component('admin/AddonStore')
        ->where('owner', AddonStore::OWNER)
        ->has('addons', 3)
        ->where('addons.0.id', 'broken')
        ->where('addons.0.installed', true)
        ->where('addons.0.error', fn ($error) => is_string($error))
        ->where('addons.1.id', 'hello')
        ->where('addons.1.installed', true)
        ->where('addons.1.name', 'Hallo')
        ->where('addons.1.repo', 'notes_addon_hello')
        // Links are built from the owner, never taken from GitHub's answer.
        ->where('addons.1.url', 'https://github.com/'.AddonStore::OWNER.'/notes_addon_hello')
        ->where('addons.2.id', 'neu')
        ->where('addons.2.installed', false)
        ->where('addons.2.description', 'Beschreibung notes_addon_neu')
        ->where('busy', false));
});

it('shows a notice when GitHub cannot be reached', function () {
    $this->github = Http::response('down', 503);

    storePage()->assertOk()->assertInertia(fn ($page) => $page->where('addons', null));
});

it('requests the installation of a store addon once', function () {
    $this->actingAs($this->admin)->post(route('admin.addon-store.install', 'neu'))
        ->assertRedirect(route('admin.addon-store'));

    expect(File::exists($this->dir.'/requests/addon-install.neu.request'))->toBeTrue()
        ->and(app(ServerTasks::class)->pendingAddons())->toBe([['action' => 'install', 'id' => 'neu']]);

    // One task at a time: neither a second addon nor an update is queued.
    $this->actingAs($this->admin)->post(route('admin.addon-store.install', 'neu'));
    expect(app(ServerTasks::class)->request('update', 'x'))->toBeFalse()
        ->and(glob($this->dir.'/requests/*.request'))->toHaveCount(1);

    storePage()->assertInertia(fn ($page) => $page->where('busy', true)->where('pending.0.id', 'neu'));
});

it('installs only addons the store lists and only into a free folder', function () {
    $this->actingAs($this->admin)->post(route('admin.addon-store.install', 'everyone'))->assertNotFound();
    $this->actingAs($this->admin)->post(route('admin.addon-store.install', 'Bad_Name'))->assertNotFound();
    $this->actingAs($this->admin)->post(route('admin.addon-store.install', 'alt'))->assertNotFound();
    $this->actingAs($this->admin)->post(route('admin.addon-store.install', 'hello'))->assertRedirect();

    expect(File::exists($this->dir.'/requests'))->toBeFalse();
});

it('switches an addon off before removing it and keeps its row', function () {
    useFixtureAddon('hello');

    $this->actingAs($this->admin)->delete(route('admin.addon-store.uninstall', 'hello'))
        ->assertRedirect(route('admin.addon-store'));

    app()->forgetInstance(Addons::class);
    expect(app(Addons::class)->installed()['hello']->enabled)->toBeFalse()
        ->and(File::exists($this->dir.'/requests/addon-uninstall.hello.request'))->toBeTrue();
});

it('removes only installed addons the store lists', function () {
    $this->actingAs($this->admin)->delete(route('admin.addon-store.uninstall', 'neu'))->assertNotFound();
    $this->actingAs($this->admin)->delete(route('admin.addon-store.uninstall', 'everyone'))->assertNotFound();

    expect(File::exists($this->dir.'/requests'))->toBeFalse();
});

it('waits while an update runs', function () {
    File::ensureDirectoryExists($this->dir.'/status');
    File::put($this->dir.'/status/update.json', json_encode(['state' => 'running']));

    $this->actingAs($this->admin)->post(route('admin.addon-store.install', 'neu'))->assertRedirect();

    expect(File::exists($this->dir.'/requests'))->toBeFalse();
});

it('accepts only valid addon tasks', function (string $action, string $id) {
    app(ServerTasks::class)->requestAddon($action, $id, 'x');
})->with([
    ['remove', 'neu'],
    ['install', '../etc'],
    ['install', 'a b'],
    ['install', 'Neu'],
])->throws(InvalidArgumentException::class);

it('reads the addon id from the repository name', function () {
    expect(AddonStore::idOf('notes_addon_statistics'))->toBe('statistics')
        ->and(AddonStore::idOf('notes_addon_my-stats'))->toBe('my-stats')
        ->and(AddonStore::idOf('notes_addon_'))->toBeNull()
        ->and(AddonStore::idOf('notes_addon_Stats'))->toBeNull()
        ->and(AddonStore::idOf('notes-addon-starter'))->toBeNull();
});

it('uses the same owner and id pattern as the root update script', function () {
    $script = (string) file_get_contents(base_path('deploy/bin/notes-update'));

    expect($script)->toContain('STORE_OWNER='.AddonStore::OWNER."\n")
        ->toContain('[[ $ADDON_ID =~ '.trim(Manifest::ID, '/').' ]]');
});

<?php

declare(strict_types=1);

use App\Actions\Fortify\CreateNewUser;
use App\Models\User;
use App\System\ServerTasks;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->dir = sys_get_temp_dir().'/notes-tasks-'.uniqid();
    config(['notes.tasks_dir' => $this->dir]);
    app()->forgetInstance(ServerTasks::class);
});

afterEach(function () {
    File::deleteDirectory($this->dir);
    app()->maintenanceMode()->deactivate();
});

it('is only reachable for admins', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.system'))->assertForbidden();
    $this->actingAs(User::factory()->create())->post(route('admin.system.update'))->assertForbidden();
});

it('asks admins to confirm their password first', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)->get(route('admin.system'))->assertRedirect(route('password.confirm'));
});

it('shows version and update status', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    File::ensureDirectoryExists($this->dir.'/status');
    File::put($this->dir.'/status/version.json', json_encode(['commit' => 'abc1234def', 'subject' => 'Test']));
    File::put($this->dir.'/status/update.json', json_encode(['state' => 'success']));
    File::put($this->dir.'/status/update.log', "line 1\nline 2");

    $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('admin.system'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/System')
            ->where('version.commit', 'abc1234def')
            ->where('update.status.state', 'success')
            ->where('update.log', "line 1\nline 2"));
});

it('writes an update request file and does not queue it twice', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)->post(route('admin.system.update'))->assertRedirect(route('admin.system'));
    expect(File::exists($this->dir.'/requests/update.request'))->toBeTrue();

    $request = json_decode(File::get($this->dir.'/requests/update.request'), true);
    expect($request['task'])->toBe('update')->and($request['requested_by'])->toBe($admin->email);

    expect(app(ServerTasks::class)->request('update', 'x'))->toBeFalse();
});

it('refuses tasks that are not allow-listed', function () {
    app(ServerTasks::class)->request('rm -rf /', 'x');
})->throws(InvalidArgumentException::class);

it('grants admin rights from the console', function () {
    $user = User::factory()->unverified()->create();

    $this->artisan('notes:make-admin', ['email' => $user->email])->assertSuccessful();

    expect($user->fresh()->is_admin)->toBeTrue()
        ->and($user->fresh()->email_verified_at)->not->toBeNull();
});

it('reports update progress from the step lines of the log', function () {
    File::ensureDirectoryExists($this->dir.'/status');
    File::put($this->dir.'/status/update.json', json_encode(['state' => 'running']));
    File::put($this->dir.'/status/update.log', "== Notes-Update gestartet 2026-12-01T10:00:00+01:00\n== Wartungsmodus an\n   Details\n== Code holen (main)\n   abc -> def");

    expect(app(ServerTasks::class)->progress())->toBe([
        'running' => true, 'step' => 3, 'total' => ServerTasks::UPDATE_STEPS, 'label' => 'Code holen (main)',
    ]);

    File::put($this->dir.'/status/update.json', json_encode(['state' => 'success']));
    expect(app(ServerTasks::class)->progress())->toMatchArray(['running' => false, 'step' => 0, 'label' => '']);
});

it('shows a German maintenance page with live progress during an update', function () {
    $this->app->maintenanceMode()->activate([]);
    File::ensureDirectoryExists($this->dir.'/status');
    File::put($this->dir.'/status/update.json', json_encode(['state' => 'running']));
    File::put($this->dir.'/status/update.log', "== Notes-Update gestartet 2026-12-01T10:00:00+01:00\n== Wartungsmodus an");

    $this->get('/')->assertStatus(503)->assertSee('Notes wird gerade aktualisiert');

    // Inertia visits reload the whole page instead of showing an error modal.
    $this->get(route('help.index'), ['X-Inertia' => 'true'])
        ->assertStatus(409)->assertHeader('X-Inertia-Location', route('help.index'));

    // Saving must not be turned into a reload (unsaved input would be lost).
    $this->post('/login', [], ['X-Inertia' => 'true'])->assertStatus(503);

    $this->getJson(route('update.status'))->assertOk()
        ->assertJson(['down' => true, 'running' => true, 'step' => 2, 'label' => 'Wartungsmodus an']);

    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAs($admin)->getJson(route('admin.system.status'))->assertOk()
        ->assertJsonPath('update.progress.step', 2);

    $this->app->maintenanceMode()->deactivate();
    $this->getJson(route('update.status'))->assertJson(['down' => false, 'running' => true]);
});

it('lets admins open and close the registration', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)->patch(route('admin.system.registration'), ['open' => true])
        ->assertRedirect(route('admin.system'));
    $this->assertTrue(CreateNewUser::registrationOpen());

    $this->actingAs($admin)->patch(route('admin.system.registration'), ['open' => false]);
    $this->assertFalse(CreateNewUser::registrationOpen());

    $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('admin.system'))
        ->assertInertia(fn ($page) => $page->where('registration', false));
});

it('does not let other accounts change the registration', function () {
    $this->actingAs(User::factory()->create())
        ->patch(route('admin.system.registration'), ['open' => true])
        ->assertForbidden();
    $this->assertFalse(CreateNewUser::registrationOpen());
});

it('does not count other polling against the update button limit', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    // Open windows poll for remote commands every few seconds.
    for ($i = 0; $i < 10; $i++) {
        $this->actingAs($admin)->getJson(route('remote.poll'))->assertOk();
    }

    $this->actingAs($admin)->post(route('admin.system.update'))->assertRedirect(route('admin.system'));
});

it('counts the same update steps as the update script has', function () {
    $script = (string) file_get_contents(base_path('deploy/bin/notes-update'));

    expect(preg_match_all('/^echo "== /m', $script))->toBe(ServerTasks::UPDATE_STEPS);
});

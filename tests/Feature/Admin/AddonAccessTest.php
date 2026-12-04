<?php

declare(strict_types=1);

use App\Addons\Addons;
use App\Models\User;
use App\Support\Themes;

/** Step 78: the admin decides who may use an addon and what is forced. */
beforeEach(function () {
    $this->admin = User::factory()->create(['is_admin' => true]);
    $this->anna = User::factory()->create();
    $this->bert = User::factory()->create();
    useFixtureAddon('hello', $this->anna, $this->bert);
});

/** Save the access as the admin, then load the addons as the next request would. */
function saveAccess(User $admin, array $data): Addons
{
    test()->actingAs($admin)
        ->patch(route('admin.system.addon-access', 'hello'), $data + ['forced' => false, 'forced_theme' => null, 'users' => []])
        ->assertSessionHasNoErrors()->assertRedirect(route('admin.system'));
    app()->forgetInstance(Addons::class);
    $addons = app(Addons::class);
    $addons->load();
    app('router')->getRoutes()->refreshNameLookups();

    return $addons;
}

it('lets only the admin change the access', function () {
    $this->actingAs($this->anna)
        ->patch(route('admin.system.addon-access', 'hello'), ['access' => 'some', 'forced' => false, 'users' => [$this->anna->id]])
        ->assertForbidden();

    expect(app(Addons::class)->accessUsers('hello'))->toBe([]);
});

it('opens an addon to selected accounts only – everywhere', function () {
    $addons = saveAccess($this->admin, ['access' => 'some', 'users' => [$this->anna->id]]);

    expect($addons->allows($this->anna, 'hello'))->toBeTrue()
        ->and($addons->allows($this->bert, 'hello'))->toBeFalse();

    $this->actingAs($this->anna)->get('/hallo/seite')->assertOk();
    $this->actingAs($this->bert)->get('/hallo/seite')->assertNotFound();
    expect($this->actingAs($this->bert)->get(route('help.show', 'hallo'))->status())->toBeIn([403, 404]);
    $this->actingAs($this->bert)->get(route('addons.show'))
        ->assertInertia(fn ($page) => $page->has('addons', 0));
    $this->actingAs($this->bert)->patch(route('addons.update', 'hello'), ['enabled' => true])->assertNotFound();

    // Back to all accounts.
    $addons = saveAccess($this->admin, ['access' => 'all']);
    expect($addons->allows($this->bert, 'hello'))->toBeTrue()->and($addons->accessUsers('hello'))->toBe([]);
});

it('keeps a forced addon on and its switch locked', function () {
    $carl = User::factory()->create(); // never switched it on
    $addons = saveAccess($this->admin, ['access' => 'all', 'forced' => true]);

    expect($addons->allows($carl, 'hello'))->toBeTrue();
    $this->actingAs($carl)->get(route('addons.show'))
        ->assertInertia(fn ($page) => $page->where('addons.0.forced', true)->where('addons.0.enabled', true));
    $this->actingAs($carl)->patch(route('addons.update', 'hello'), ['enabled' => false])->assertForbidden();
});

it('forces an addon theme and locks the choice', function () {
    $this->anna->forceFill(['theme' => 'xp'])->save();
    $addons = saveAccess($this->admin, ['access' => 'some', 'users' => [$this->anna->id], 'forced_theme' => 'hallo-theme']);

    expect($addons->forcedTheme($this->anna))->toBe('hallo-theme')
        ->and(Themes::current($this->anna)['id'])->toBe('hallo-theme')
        ->and(Themes::current($this->bert)['id'])->toBe('default');

    $this->actingAs($this->anna)->get(route('appearance.edit'))
        ->assertInertia(fn ($page) => $page->where('forced', ['id' => 'hallo-theme', 'name' => 'Hallo-Theme']));
    $this->actingAs($this->anna)->patch(route('appearance.theme'), ['theme' => 'default'])->assertForbidden();

    // Lifted: the own choice is back.
    saveAccess($this->admin, ['access' => 'all']);
    expect(Themes::current($this->anna->fresh())['id'])->toBe('xp');
});

it('drops an addon theme the account may no longer use', function () {
    $this->bert->forceFill(['theme' => 'hallo-theme'])->save();
    expect(Themes::current($this->bert)['id'])->toBe('hallo-theme');

    saveAccess($this->admin, ['access' => 'some', 'users' => [$this->anna->id]]);

    expect(Themes::current($this->bert)['id'])->toBe('default');
});

it('refuses unknown themes, accounts and access values', function () {
    $this->actingAs($this->admin);
    $this->patch(route('admin.system.addon-access', 'hello'), ['access' => 'all', 'forced' => false, 'forced_theme' => 'xp'])
        ->assertSessionHasErrors('forced_theme');
    $this->patch(route('admin.system.addon-access', 'hello'), ['access' => 'some', 'forced' => false, 'users' => [999999]])
        ->assertSessionHasErrors('users.0');
    $this->patch(route('admin.system.addon-access', 'hello'), ['access' => 'none', 'forced' => false])
        ->assertSessionHasErrors('access');
    $this->patch(route('admin.system.addon-access', 'nope'), ['access' => 'all', 'forced' => false])
        ->assertNotFound();
});

it('shows access, accounts and themes on the system page', function () {
    saveAccess($this->admin, ['access' => 'some', 'users' => [$this->bert->id]]);

    $this->actingAs($this->admin)->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('admin.system'))
        ->assertInertia(fn ($page) => $page
            ->has('accounts', 3)
            ->where('addons.3.id', 'hello')
            ->where('addons.3.access', 'some')
            ->where('addons.3.users', [$this->bert->id])
            ->where('addons.3.themes', [['id' => 'hallo-theme', 'name' => 'Hallo-Theme']]));
});

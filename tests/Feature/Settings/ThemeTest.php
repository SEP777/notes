<?php

declare(strict_types=1);

use App\Addons\Addons;
use App\Models\User;

it('stores the theme of the account', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patch(route('appearance.theme'), ['theme' => 'xp'])->assertRedirect();

    expect($user->fresh()->theme)->toBe('xp');
});

it('rejects unknown themes', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patch(route('appearance.theme'), ['theme' => 'vista'])->assertSessionHasErrors('theme');

    expect($user->fresh()->theme)->toBe('default');
});

it('renders the page with the theme and keeps Windows XP light', function () {
    $user = User::factory()->create(['theme' => 'xp']);

    $this->actingAs($user)->withUnencryptedCookie('appearance', 'dark')->get(route('notes.index'))
        ->assertOk()
        ->assertSee('data-theme="xp"', false)
        ->assertDontSee('class="dark"', false);

    $user->forceFill(['theme' => 'default'])->save();
    $this->actingAs($user)->withUnencryptedCookie('appearance', 'dark')->get(route('notes.index'))
        ->assertSee('data-theme="default"', false)
        ->assertSee('class="dark"', false);
});

it('shows the default theme to guests', function () {
    $this->get(route('login'))->assertSee('data-theme="default"', false);
});

function themeColours(string $accent = '#16a34a'): array
{
    return ['background' => '#ffffff', 'foreground' => '#111111', 'card' => '#fafafa', 'primary' => '#14532d', 'sidebar' => '#052e16', 'accent' => $accent];
}

it('makes own themes from colours and uses them right away', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('appearance.themes.store'), ['name' => 'Wald', 'light' => themeColours()])
        ->assertRedirect(route('appearance.edit'));

    $theme = $user->themes()->sole();
    expect($user->fresh()->theme)->toBe('u'.$theme->id);

    $this->get(route('notes.index'))
        ->assertSee('data-theme="u'.$theme->id.'"', false)
        ->assertSee('data-light-only="1"', false)
        ->assertSee(":root[data-theme='u{$theme->id}']{color-scheme:light;--background:#ffffff;", false)
        ->assertSee('--sidebar-foreground:#fff;', false)
        ->assertSee('--color-amber-500:#16a34a;', false);

    $this->get(route('appearance.edit'))->assertInertia(fn ($page) => $page
        ->component('settings/Appearance')
        ->where('themes.2.id', 'u'.$theme->id)
        ->where('themes.2.own', true)
        ->where('themes.2.lightOnly', true)
        ->has('tokens', 6));

    // With dark colours it follows the device's dark mode.
    $this->patch(route('appearance.themes.update', $theme), ['name' => 'Wald', 'light' => themeColours(), 'dark' => themeColours('#4ade80')])->assertRedirect();
    $this->withUnencryptedCookie('appearance', 'dark')->get(route('notes.index'))
        ->assertSee('data-light-only="0"', false)
        ->assertSee(":root.dark[data-theme='u{$theme->id}']", false)
        ->assertSee('class="dark"', false);
});

it('accepts only colour values, never CSS', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('appearance.themes.store'), ['name' => 'Böse', 'light' => themeColours('red;}body{background:url(//evil)')])
        ->assertSessionHasErrors('light.accent');
    $this->actingAs($user)->post(route('appearance.themes.store'), ['name' => 'Halb', 'light' => ['background' => '#ffffff']])
        ->assertSessionHasErrors('light.foreground');

    expect($user->themes()->count())->toBe(0);
});

it('keeps own themes private', function () {
    $owner = User::factory()->create();
    $theme = $owner->themes()->create(['name' => 'Privat', 'light' => themeColours()]);
    $other = User::factory()->create();

    $this->actingAs($other)->patch(route('appearance.theme'), ['theme' => 'u'.$theme->id])->assertSessionHasErrors('theme');
    $this->actingAs($other)->patch(route('appearance.themes.update', $theme), ['name' => 'X', 'light' => themeColours()])->assertForbidden();
    $this->actingAs($other)->delete(route('appearance.themes.destroy', $theme))->assertForbidden();
    $this->actingAs($other)->get(route('appearance.edit'))->assertInertia(fn ($page) => $page->has('themes', 2));

    // Even if users.theme pointed there, no foreign CSS is shown.
    $other->forceFill(['theme' => 'u'.$theme->id])->save();
    $this->actingAs($other)->get(route('notes.index'))->assertSee('data-theme="default"', false)->assertDontSee("data-theme='u{$theme->id}'", false);

    expect($theme->fresh()->name)->toBe('Privat');
});

it('falls back to the standard theme when the chosen own theme is deleted', function () {
    $user = User::factory()->create();
    $theme = $user->themes()->create(['name' => 'Weg', 'light' => themeColours()]);
    $user->forceFill(['theme' => 'u'.$theme->id])->save();

    $this->actingAs($user)->delete(route('appearance.themes.destroy', $theme))->assertRedirect();

    expect($user->fresh()->theme)->toBe('default')->and($user->themes()->count())->toBe(0);
});

it('offers themes of addons only to users who switched them on', function () {
    config(['notes.addons_path' => base_path('tests/Fixtures/addons')]);
    app()->forgetInstance(Addons::class);
    $user = User::factory()->create();
    $other = User::factory()->create();
    $addons = app(Addons::class);
    $addons->setEnabled('hello', true);
    $addons->setMine($user, 'hello', true);
    app()->forgetInstance(Addons::class);
    app(Addons::class)->load();

    $this->actingAs($user)->get(route('appearance.edit'))->assertInertia(fn ($page) => $page->where('themes.2.id', 'hallo-theme'));
    $this->actingAs($user)->patch(route('appearance.theme'), ['theme' => 'hallo-theme'])->assertSessionHasNoErrors();
    $this->actingAs($other)->patch(route('appearance.theme'), ['theme' => 'hallo-theme'])->assertSessionHasErrors('theme');
});

it('stores the own order of the side menu and shares it', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patch(route('appearance.menu'), ['order' => ['calendar', 'folders', 'galaxy']])->assertRedirect();
    expect($user->fresh()->sidebar_order)->toBe(['calendar', 'folders', 'galaxy']);

    $this->actingAs($user)->get(route('notes.index'))
        ->assertInertia(fn ($page) => $page->where('sidebarOrder', ['calendar', 'folders', 'galaxy']));

    // Empty = back to the default order; doubles are refused.
    $this->actingAs($user)->patch(route('appearance.menu'), ['order' => []])->assertRedirect();
    expect($user->fresh()->sidebar_order)->toBeNull();
    $this->actingAs($user)->patch(route('appearance.menu'), ['order' => ['galaxy', 'galaxy']])->assertSessionHasErrors('order.0');
});

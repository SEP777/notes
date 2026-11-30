<?php

declare(strict_types=1);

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

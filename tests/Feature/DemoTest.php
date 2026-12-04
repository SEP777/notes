<?php

declare(strict_types=1);

use App\Actions\Fortify\CreateNewUser;
use App\Models\User;
use App\Support\Demo;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\Passport;

function startDemo($test)
{
    Demo::setEnabled(true);
    $test->post(route('demo.start'))->assertRedirect(route('notes.index'));

    return User::query()->where('is_demo', true)->latest('id')->firstOrFail();
}

it('is closed until the admin opens it', function () {
    $this->post(route('demo.start'))->assertNotFound();
    $this->get('/')->assertInertia(fn ($page) => $page->where('canDemo', false));

    Demo::setEnabled(true);
    $this->get('/')->assertInertia(fn ($page) => $page->where('canDemo', true));
});

it('lets only admins open and close it', function () {
    $this->actingAs(User::factory()->create())->patch(route('admin.system.demo'), ['open' => true])->assertForbidden();
    expect(Demo::enabled())->toBeFalse();

    $this->actingAs(User::factory()->create(['is_admin' => true]))->patch(route('admin.system.demo'), ['open' => true])
        ->assertRedirect(route('admin.system'));
    expect(Demo::enabled())->toBeTrue();
});

it('starts a signed-in demo account with sample data', function () {
    $demo = startDemo($this);

    $this->assertAuthenticatedAs($demo);
    expect($demo->is_admin)->toBeFalse()
        ->and($demo->hasVerifiedEmail())->toBeTrue()
        ->and($demo->folders()->count())->toBeGreaterThan(3)
        ->and($demo->notes()->where('type', 'person')->count())->toBe(2)
        ->and($demo->notes()->where('type', 'event')->count())->toBe(3)
        ->and($demo->notes()->where('body', 'like', '%data-note=%')->exists())->toBeTrue()
        ->and($demo->galaxyBoard()->links()->count())->toBeGreaterThan(0);

    $this->get(route('notes.index'))->assertOk()->assertInertia(fn ($page) => $page->where('auth.user.is_demo', true));
    $this->get(route('galaxy'))->assertOk();
    $this->get(route('calendar'))->assertOk();
});

it('never counts demo accounts as the first account or in the admin lists', function () {
    startDemo($this);
    auth()->logout();

    // No real account yet: the registration stays open and the first real account becomes admin.
    expect(CreateNewUser::registrationOpen())->toBeTrue();
    $user = app(CreateNewUser::class)->create(['name' => 'Erste', 'email' => 'erste@example.org', 'password' => 'geheim-Passwort-123', 'password_confirmation' => 'geheim-Passwort-123']);
    expect($user->is_admin)->toBeTrue();
    $user->markEmailAsVerified();

    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])->get(route('admin.users'))
        ->assertInertia(fn ($page) => $page->has('users', 1));
});

it('refuses what reaches outside the demo account', function () {
    $demo = startDemo($this);

    $this->patch(route('profile.update'), ['name' => 'X', 'email' => 'x@example.org'])->assertRedirect();
    $this->put(route('user-password.update'), ['current_password' => 'a', 'password' => 'b', 'password_confirmation' => 'b'])->assertRedirect();
    $this->delete(route('profile.destroy'), ['password' => 'a'])->assertRedirect();
    $this->patch(route('connector.permissions'), ['write' => true])->assertRedirect();
    $this->post(route('calendar.subscribe'))->assertRedirect();
    $this->get(route('devices.show'))->assertRedirect(route('notes.index'));
    $this->postJson(route('two-factor.enable'))->assertForbidden();

    $demo->refresh();
    expect($demo->name)->toBe('Demo')
        ->and($demo->claude_can_write)->toBeFalse()
        ->and($demo->calendar_token)->toBeNull()
        ->and(User::find($demo->id))->not->toBeNull();

    // The pages themselves can be looked at.
    $this->get(route('connector.show'))->assertOk();
    $this->get(route('profile.edit'))->assertOk();
});

it('does not limit real accounts', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->patch(route('profile.update'), ['name' => 'Neu', 'email' => $user->email])->assertSessionHasNoErrors();
    expect($user->fresh()->name)->toBe('Neu');
});

it('deletes demo accounts after a day, with their files', function () {
    Storage::fake('local');
    $old = startDemo($this);
    $old->forceFill(['created_at' => now()->subHours(Demo::LIFETIME_HOURS + 1)])->save();
    Storage::disk('local')->put("attachments/{$old->id}/x.txt", 'x');
    auth()->logout();
    $fresh = startDemo($this);
    $real = User::factory()->create(['created_at' => now()->subYear()]);

    $this->artisan('notes:prune-demo')->assertSuccessful();

    expect(User::find($old->id))->toBeNull()
        ->and(User::find($fresh->id))->not->toBeNull()
        ->and(User::find($real->id))->not->toBeNull();
    Storage::disk('local')->assertMissing("attachments/{$old->id}/x.txt");
});

it('limits how many demos run at once and how often one IP starts them', function () {
    Demo::setEnabled(true);
    for ($i = 0; $i < 5; $i++) {
        $this->post(route('demo.start'))->assertRedirect();
        auth()->logout();
    }
    $this->post(route('demo.start'))->assertTooManyRequests();
});

it('never connects Claude to a demo account', function () {
    $demo = User::factory()->create(['is_demo' => true]);
    Passport::actingAs($demo, ['mcp:use']);

    $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->assertForbidden();
});

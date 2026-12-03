<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

// A mail server that refuses the connection, like one with a wrong password.
beforeEach(function () {
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);
    Mail::purge('smtp');
});

it('finishes registration and says the verification mail failed', function () {
    $this->post(route('register.store'), [
        'name' => 'Test',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect();

    $this->assertAuthenticated();

    $this->get(route('verification.notice'))
        ->assertInertia(fn ($page) => $page->where('mailFailed', true));
    $this->get(route('verification.notice'))
        ->assertInertia(fn ($page) => $page->where('mailFailed', false));
});

it('says so when resending the verification mail fails', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->from(route('verification.notice'))
        ->post(route('verification.send'))->assertRedirect(route('verification.notice'));

    $this->get(route('verification.notice'))
        ->assertInertia(fn ($page) => $page->where('mailFailed', true));
});

it('shows a message instead of an error when the reset mail fails', function () {
    $user = User::factory()->create();

    $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => $user->email])
        ->assertRedirect(route('password.request'))
        ->assertSessionHasErrors(['email' => 'Die E-Mail konnte gerade nicht gesendet werden. Bitte später erneut versuchen.']);

    $this->postJson(route('password.email'), ['email' => User::factory()->create()->email])->assertStatus(503);
});

it('sends someone with a link for another account to the login, then verifies', function () {
    $admin = User::factory()->create();
    $new = User::factory()->unverified()->create();
    $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $new->id, 'hash' => sha1($new->email)]);

    $this->actingAs($admin)->get($url)->assertRedirect(route('login'))
        ->assertSessionHas('status', fn ($s) => str_contains($s, 'anderen Konto'));
    $this->assertGuest();

    $this->post(route('login.store'), ['email' => $new->email, 'password' => 'password'])->assertRedirect($url);
    $this->get($url);
    expect($new->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('asks for a new link when the verification link is outdated', function () {
    $user = User::factory()->unverified()->create();
    $expired = URL::temporarySignedRoute('verification.verify', now()->subMinute(), ['id' => $user->id, 'hash' => sha1($user->email)]);
    $stale = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1('alt@example.com')]);

    foreach ([$expired, $stale] as $url) {
        $this->actingAs($user)->get($url)
            ->assertRedirect(route('verification.notice'))->assertSessionHas('status', 'verification-link-invalid');
    }
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

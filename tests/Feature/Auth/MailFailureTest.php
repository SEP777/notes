<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Mail;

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

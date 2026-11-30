<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;

it('speaks German in validation messages', function () {
    $this->post(route('register.store'), [])
        ->assertSessionHasErrors(['email' => 'E-Mail-Adresse muss ausgefüllt werden.']);
})->skip(fn () => ! Route::has('register.store'), 'Registrierung nicht aktiv');

it('sends German e-mails', function () {
    $user = User::factory()->create();

    $verify = (new VerifyEmail)->toMail($user);
    $reset = (new ResetPassword('token'))->toMail($user);

    expect($verify->subject)->toBe('E-Mail-Adresse bestätigen')
        ->and($verify->actionText)->toBe('E-Mail-Adresse bestätigen')
        ->and($reset->subject)->toBe('Passwort zurücksetzen')
        ->and($reset->introLines[0])->toContain('neues Passwort angefordert');
});

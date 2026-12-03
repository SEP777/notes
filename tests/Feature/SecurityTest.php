<?php

declare(strict_types=1);

use App\Models\User;

it('sends a content security policy whose nonce is on the inline script', function () {
    $response = $this->actingAs(User::factory()->create())->get(route('notes.index'))->assertOk();

    $policy = (string) $response->headers->get('Content-Security-Policy');
    expect($policy)->toContain("object-src 'none'")->toContain("frame-ancestors 'self'");
    expect(preg_match("/script-src 'self' 'nonce-([^']+)'/", $policy, $m))->toBe(1);
    expect($response->getContent())->toContain('<script nonce="'.$m[1].'">');
});

it('only passes known appearance values from the unencrypted cookie to the page', function () {
    $this->actingAs(User::factory()->create())
        ->withUnencryptedCookie('appearance', "\\';alert(1)//")
        ->get(route('notes.index'))
        ->assertOk()
        ->assertSee("const appearance = 'system';", false)
        ->assertDontSee('alert(1)', false);
});

it('limits password confirmation attempts, also for the right password', function () {
    $this->actingAs(User::factory()->create());

    foreach (range(1, 6) as $i) {
        $this->post(route('password.confirm.store'), ['password' => "falsch{$i}"])->assertSessionHasErrors('password');
    }

    $this->post(route('password.confirm.store'), ['password' => 'password'])->assertSessionHasErrors('password');
    expect(session('errors')->first('password'))->toStartWith('Zu viele');
});

it('confirms the right password', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('password.confirm.store'), ['password' => 'password'])
        ->assertSessionHasNoErrors();
});

it('limits account deletion attempts', function () {
    $this->actingAs(User::factory()->create());

    foreach (range(1, 6) as $i) {
        $this->delete(route('profile.destroy'), ['password' => "falsch{$i}"])->assertSessionHasErrors('password');
    }

    $this->delete(route('profile.destroy'), ['password' => 'password'])->assertTooManyRequests();
});

it('sends the same content security policy on pages of addons', function () {
    $user = User::factory()->create();
    useFixtureAddon('hello', $user);

    foreach (['/hallo/seite', '/hallo', '/notes'] as $url) {
        $policy = (string) $this->actingAs($user)->get($url)->assertOk()->headers->get('Content-Security-Policy');
        expect($policy)->toContain("script-src 'self' 'nonce-")->toContain("object-src 'none'")->not->toContain('unsafe-eval');
    }
});

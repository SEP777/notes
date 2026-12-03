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

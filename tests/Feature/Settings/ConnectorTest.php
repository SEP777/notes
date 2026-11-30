<?php

declare(strict_types=1);

use App\Models\User;
use Laravel\Passport\Client;
use Laravel\Passport\RefreshToken;
use Laravel\Passport\Token;

function connectedClient(User $user, string $name = 'Claude'): Client
{
    $client = Client::query()->forceCreate([
        'name' => $name, 'secret' => null, 'provider' => null,
        'redirect_uris' => ['https://claude.ai/api/mcp/auth_callback'],
        'grant_types' => ['authorization_code', 'refresh_token'], 'revoked' => false,
    ]);
    $token = Token::query()->forceCreate([
        'id' => bin2hex(random_bytes(20)), 'user_id' => $user->id, 'client_id' => $client->id,
        'name' => null, 'scopes' => ['mcp:use'], 'revoked' => false, 'expires_at' => now()->addDay(),
    ]);
    RefreshToken::query()->forceCreate([
        'id' => bin2hex(random_bytes(20)), 'access_token_id' => $token->id, 'revoked' => false, 'expires_at' => now()->addDays(90),
    ]);

    return $client;
}

it('shows the connector address and the connected apps', function () {
    $user = User::factory()->create();
    connectedClient($user, 'Claude');
    connectedClient(User::factory()->create(), 'Fremd');

    $this->actingAs($user)->get(route('connector.show'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('settings/Connector')
            ->where('mcpUrl', url('/mcp'))
            ->has('apps', 1)
            ->where('apps.0.name', 'Claude'));
});

it('disconnects an app by revoking its tokens', function () {
    $user = User::factory()->create();
    $client = connectedClient($user);

    $this->actingAs($user)->delete(route('connector.destroy', $client->id))->assertRedirect(route('connector.show'));

    expect(Token::query()->where('client_id', $client->id)->value('revoked'))->toBeTrue()
        ->and(RefreshToken::query()->value('revoked'))->toBeTrue();
    $this->actingAs($user)->get(route('connector.show'))->assertInertia(fn ($page) => $page->has('apps', 0));
});

it('cannot disconnect another account\'s app', function () {
    $owner = User::factory()->create();
    $client = connectedClient($owner);

    $this->actingAs(User::factory()->create())->delete(route('connector.destroy', $client->id));

    expect(Token::query()->where('user_id', $owner->id)->value('revoked'))->toBeFalse();
});

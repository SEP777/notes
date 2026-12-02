<?php

declare(strict_types=1);

use App\Models\User;

it('shows the workspace page to signed-in users only', function () {
    $this->actingAs(User::factory()->create())->get(route('workspace'))
        ->assertOk()->assertInertia(fn ($page) => $page->component('workspace/Index'));
    auth()->logout();
    $this->get(route('workspace'))->assertRedirect(route('login'));
});

it('allows only Notes itself to embed its pages (columns, PDF preview)', function () {
    $vhost = file_get_contents(base_path('deploy/apache/notes.conf'));

    expect($vhost)->toContain('X-Frame-Options "SAMEORIGIN"')->not->toContain('X-Frame-Options "DENY"');
});

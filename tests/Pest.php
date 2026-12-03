<?php

declare(strict_types=1);

use App\Addons\Addons;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature', '../addons');

/**
 * Switch on an addon from tests/Fixtures/addons (admin) and for the given
 * users, and load it as the next request would. Its migrations run.
 */
function useFixtureAddon(string $id, User ...$users): Addons
{
    config(['notes.addons_path' => base_path('tests/Fixtures/addons')]);

    return useAddon($id, ...$users);
}

/**
 * Switch on an addon from the configured addons/ folder for the given users
 * and load it as the next request would – for an addon's own tests.
 */
function useAddon(string $id, User ...$users): Addons
{
    app()->forgetInstance(Addons::class);
    $addons = app(Addons::class);
    $addons->setEnabled($id, true);
    foreach ($users as $user) {
        $addons->setMine($user, $id, true);
    }
    app()->forgetInstance(Addons::class);
    $addons = app(Addons::class);
    $addons->load();
    app('router')->getRoutes()->refreshNameLookups();

    return $addons;
}

/** No addons at all – for tests that must not see installed ones. */
function withoutAddons(): void
{
    config(['notes.addons_path' => base_path('tests/Fixtures/no-addons')]);
    app()->forgetInstance(Addons::class);
}

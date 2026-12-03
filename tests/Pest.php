<?php

declare(strict_types=1);

use App\Addons\Addons;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');

/**
 * Switch on an addon from tests/Fixtures/addons (admin) and for the given
 * users, and load it as the next request would. Its migrations run.
 */
function useFixtureAddon(string $id, User ...$users): Addons
{
    config(['notes.addons_path' => base_path('tests/Fixtures/addons')]);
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

<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

// Production runs "php artisan optimize" during every update, while an addon
// is often switched on later. Its routes must work with that route cache.
// Separate processes with their own database and cache file, like the server.
it('serves the routes of an addon switched on after the route cache was built', function () {
    $dir = sys_get_temp_dir().'/notes-route-cache-'.uniqid();
    File::ensureDirectoryExists($dir);
    touch($dir.'/db.sqlite');
    $env = [
        'APP_ENV' => 'production',
        'DB_CONNECTION' => 'sqlite',
        'DB_DATABASE' => $dir.'/db.sqlite',
        'DB_URL' => '',
        'NOTES_ADDONS_PATH' => base_path('tests/Fixtures/addons'),
        'APP_ROUTES_CACHE' => $dir.'/routes.php',
        'APP_CONFIG_CACHE' => $dir.'/config.php',
    ];
    $artisan = fn (string $command) => Process::path(base_path())->env($env)->run('php artisan '.$command);

    try {
        expect($artisan('migrate --force')->successful())->toBeTrue()
            ->and($artisan('route:cache')->successful())->toBeTrue()
            ->and(File::exists($dir.'/routes.php'))->toBeTrue();

        // The admin switches the addon on afterwards (no new cache).
        $pdo = new PDO('sqlite:'.$dir.'/db.sqlite');
        $pdo->exec("INSERT INTO addons (id, version, enabled, created_at, updated_at) VALUES ('hello', '1.2.0', 1, '2026-12-08', '2026-12-08')");

        $routes = $artisan('route:list --path=hallo --json');
        expect($routes->successful())->toBeTrue($routes->errorOutput())
            ->and(collect(json_decode($routes->output(), true))->pluck('uri')->all())->toContain('hallo', 'hallo/seite');
    } finally {
        File::deleteDirectory($dir);
    }
});

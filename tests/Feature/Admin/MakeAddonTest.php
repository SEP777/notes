<?php

declare(strict_types=1);

use App\Addons\Addons;
use App\Addons\Manifest;
use App\Models\User;
use Illuminate\Support\Facades\File;

beforeEach(fn () => $this->dir = sys_get_temp_dir().'/notes-addons-'.uniqid());
afterEach(fn () => File::deleteDirectory($this->dir));

it('creates a complete addon skeleton that Notes accepts', function () {
    $this->artisan('notes:make-addon', ['id' => 'lese-liste', '--name' => 'Leseliste', '--path' => $this->dir])->assertSuccessful();

    $root = $this->dir.'/lese-liste';
    $manifest = Manifest::read($root);
    expect($manifest->name)->toBe('Leseliste')
        ->and($manifest->compatible(Addons::API))->toBeTrue()
        ->and(File::get($root.'/src/LeseListeAddon.php'))->toContain('class LeseListeAddon extends Addon')
        ->and(File::get($root.'/routes/web.php'))->toContain("Inertia::render('lese-liste::Index'")->toContain('lese_liste_items')
        ->and(File::exists($root.'/resources/js/pages/Index.vue'))->toBeTrue()
        ->and(File::exists($root.'/tests/LeseListeTest.php'))->toBeTrue()
        ->and(File::glob($root.'/database/migrations/*_create_lese_liste_items_table.php'))->toHaveCount(1);

    // Switches on and works like any addon.
    config(['notes.addons_path' => $this->dir]);
    $user = User::factory()->create();
    useAddon('lese-liste', $user);
    $this->actingAs($user)->post('/lese-liste', ['text' => 'Buch'])->assertRedirect();
    $this->actingAs($user)->get('/lese-liste')->assertInertia(fn ($page) => $page->where('items', ['Buch']));
});

it('refuses bad ids and existing folders', function () {
    $this->artisan('notes:make-addon', ['id' => 'Böse Id', '--path' => $this->dir])->assertFailed();
    $this->artisan('notes:make-addon', ['id' => 'doppelt', '--path' => $this->dir])->assertSuccessful();
    $this->artisan('notes:make-addon', ['id' => 'doppelt', '--path' => $this->dir])->assertFailed();
});

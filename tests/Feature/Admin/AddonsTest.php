<?php

declare(strict_types=1);

use App\Actions\Remote\ParseVoiceCommand;
use App\Addons\Addons;
use App\Models\Note;
use App\Models\User;
use App\Support\NoteTypes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    config(['notes.addons_path' => base_path('tests/Fixtures/addons')]);
    app()->forgetInstance(Addons::class);
});

/** What the next request would do: load the addons the admin switched on. */
function reloadAddons(): Addons
{
    app()->forgetInstance(Addons::class);
    $addons = app(Addons::class);
    $addons->load();
    app('router')->getRoutes()->refreshNameLookups();

    return $addons;
}

it('lists addons with their state and errors for the admin', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('admin.system'))
        ->assertInertia(fn ($page) => $page
            ->where('addons.0.id', 'broken')
            ->where('addons.0.error', '„id“ fehlt, ist ungültig oder passt nicht zum Ordnernamen.')
            ->where('addons.2.id', 'future')
            ->where('addons.2.error', 'Braucht die Addon-Schnittstelle ^2.0, Notes bietet 1.0.')
            ->where('addons.3.id', 'hello')
            ->where('addons.3.version', '1.2.0')
            ->where('addons.3.enabled', false)
            ->where('addons.3.permissions', ['Notizen und Ordner lesen']));
});

it('lets only the admin switch addons on, running their migrations', function () {
    $this->actingAs(User::factory()->create())
        ->patch(route('admin.system.addon', 'hello'), ['enabled' => true])->assertForbidden();
    expect(Schema::hasTable('hello_greetings'))->toBeFalse();

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->patch(route('admin.system.addon', 'hello'), ['enabled' => true])->assertRedirect(route('admin.system'));

    expect(Schema::hasTable('hello_greetings'))->toBeTrue()
        ->and(DB::table('addons')->where('id', 'hello')->first())->enabled->toBeTruthy()->version->toBe('1.2.0');
});

it('drops the route cache when an addon is switched on or off', function () {
    // The cache is loaded after the addons and would hide the routes of one switched on later.
    $cache = app()->getCachedRoutesPath();
    file_put_contents($cache, '<?php');

    try {
        app(Addons::class)->setEnabled('hello', true);
        expect(file_exists($cache))->toBeFalse();
    } finally {
        @unlink($cache);
    }
});

it('refuses broken, incompatible and unknown addons', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)->patch(route('admin.system.addon', 'future'), ['enabled' => true])
        ->assertRedirect()->assertInertiaFlash('toast.type', 'error');
    $this->actingAs($admin)->patch(route('admin.system.addon', 'broken'), ['enabled' => true])
        ->assertInertiaFlash('toast.type', 'error');
    $this->actingAs($admin)->patch(route('admin.system.addon', 'nope'), ['enabled' => true])->assertNotFound();

    expect(DB::table('addons')->count())->toBe(0);
});

it('loads switched-on addons and lets each user opt in', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    reloadAddons();
    expect(NoteTypes::label('hello'))->toBeNull();
    $this->actingAs($user)->get(route('addons.show'))->assertInertia(fn ($page) => $page->component('settings/Addons')->has('addons', 0));
    $this->actingAs($user)->patch(route('addons.update', 'hello'), ['enabled' => true])->assertNotFound();

    app(Addons::class)->setEnabled('hello', true);
    reloadAddons();
    expect(NoteTypes::label('hello'))->toBe('Gruß');

    // Not switched on by the user yet: the addon's pages stay closed.
    $this->actingAs($user)->get('/hallo')->assertNotFound();

    $this->actingAs($user)->patch(route('addons.update', 'hello'), ['enabled' => true])->assertRedirect(route('addons.show'));
    $this->actingAs($user)->get(route('addons.show'))->assertInertia(fn ($page) => $page
        ->where('addons.0.id', 'hello')->where('addons.0.enabled', true));
    $this->actingAs($user)->get('/hallo')->assertOk()->assertSee('Hallo '.$user->name);
    $this->actingAs($other)->get('/hallo')->assertNotFound();

    $this->actingAs($user)->patch(route('addons.update', 'hello'), ['enabled' => false]);
    $this->actingAs($user)->get('/hallo')->assertNotFound();
});

it('turns addons off for everyone when the admin switches them off', function () {
    $user = User::factory()->create();
    $addons = app(Addons::class);
    $addons->setEnabled('hello', true);
    $addons->setMine($user, 'hello', true);
    $addons->setEnabled('everyone', true);
    expect($addons->enabledFor($user, 'everyone'))->toBeTrue();

    $addons->setEnabled('hello', false);
    $addons = reloadAddons();

    expect($addons->enabledFor($user, 'hello'))->toBeFalse()
        ->and(NoteTypes::label('hello'))->toBeNull()
        ->and(Schema::hasTable('hello_greetings'))->toBeTrue(); // data stays
    $this->actingAs($user)->get('/hallo')->assertNotFound();
});

it('starts without any query when there are no addons', function () {
    withoutAddons();
    DB::enableQueryLog();
    app(Addons::class)->load();

    expect(DB::getQueryLog())->toBe([]);
});

it('shows what an addon adds only to users who switched it on', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $addons = app(Addons::class);
    $addons->setEnabled('hello', true);
    $addons->setMine($user, 'hello', true);
    reloadAddons();

    $this->actingAs($user)->get(route('notes.index'))->assertInertia(fn ($page) => $page
        ->where('addonSlots.sidebar.0', ['addon' => 'hello', 'slot' => 'sidebar', 'label' => 'Hallo', 'href' => '/hallo/seite'])
        ->where('addonSlots.note-menu.0.component', 'NoteGreeting')
        ->has('addonSlots.palette', 1));
    $this->actingAs($other)->get(route('notes.index'))->assertInertia(fn ($page) => $page->where('addonSlots', []));

    // Handbook chapter
    $this->actingAs($user)->get(route('help.show', 'hallo'))->assertOk();
    $this->actingAs($other)->get(route('help.show', 'hallo'))->assertStatus(403);

    // Note type: readable for everyone, choosable only with the addon
    $note = Note::factory()->for($other)->create();
    $this->actingAs($other)->patchJson(route('notes.update', $note), ['type' => 'hello'])->assertUnprocessable();
    $mine = Note::factory()->for($user)->create();
    $this->actingAs($user)->patchJson(route('notes.update', $mine), ['type' => 'hello'])->assertSuccessful();
    expect($mine->fresh()->type)->toBe('hello');

    // Voice
    expect(app(ParseVoiceCommand::class)->handle($user, 'öffne hallo')['command'])
        ->toMatchArray(['action' => 'open', 'type' => 'page', 'text' => '/hallo/seite'])
        ->and(app(ParseVoiceCommand::class)->handle($other, 'öffne hallo')['command']['type'] ?? null)->not->toBe('page');

    // The addon's own Inertia page
    $this->actingAs($user)->get('/hallo/seite')->assertInertia(fn ($page) => $page->component('hello::Index', false)->where('greeting', 'Hallo aus dem Addon'));

    // Welcome page for guests
    auth()->logout();
    $this->get('/')->assertInertia(fn ($page) => $page->where('addonFeatures', [['title' => 'Grüße', 'text' => 'Sagt Hallo.']]));
});

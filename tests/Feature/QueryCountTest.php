<?php

declare(strict_types=1);

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Board;
use App\Models\BoardLink;
use App\Models\Folder;
use App\Models\Note;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;

/**
 * Step 70: no page may need more database queries for more data (N+1).
 * Same pages, a small and a bigger account: the counts must be equal.
 */
function queriesPerPage(int $notes, int $folders, bool $addon = false): array
{
    withoutAddons();
    $user = User::factory()->create();
    if ($addon) {
        useFixtureAddon('hello', $user);
    }
    $ids = [];
    for ($i = 0; $i < $folders; $i++) {
        $folder = (new Folder)->forceFill([
            'user_id' => $user->id,
            'parent_id' => $i < 2 ? null : $ids[intdiv($i - 2, 2)],
            'name' => "Ordner {$i}",
            'pinned' => $i < 2,
        ]);
        $folder->save();
        $ids[] = $folder->id;
    }
    $noteIds = [];
    for ($i = 0; $i < $notes; $i++) {
        $attrs = ['folder_id' => $i % 4 === 0 ? null : $ids[$i % $folders], 'body' => "<p>Notiz {$i}</p>", 'pinned' => $i < 2];
        if ($i % 5 === 1) {
            $attrs += ['type' => 'person', 'properties' => ['birthday' => '1990-05-01']];
        }
        if ($i % 5 === 2) {
            $attrs += ['type' => 'event', 'properties' => ['start' => now()->format('Y-m-d').'T10:00', 'end' => now()->format('Y-m-d').'T11:00']];
        }
        $noteIds[] = Note::factory()->for($user)->create($attrs)->id;
    }
    $galaxy = $user->galaxyBoard();
    for ($i = 0; $i + 1 < $notes; $i += 2) {
        (new BoardLink)->forceFill(['board_id' => $galaxy->id, 'from_note_id' => $noteIds[$i], 'to_note_id' => $noteIds[$i + 1]])->save();
    }
    $board = Board::factory()->for($user)->create(['folder_id' => $ids[0]]);

    // Same visit history for both accounts ("Zuletzt" lives in the session).
    test()->flushSession();
    test()->actingAs($user);
    $version = (string) app(HandleInertiaRequests::class)->version(request());
    $counts = [];
    foreach ([
        'Ordner' => '/notes',
        'Ordner-Seite' => "/folders/{$ids[0]}",
        'Notiz' => "/notes/{$noteIds[3]}",
        'Galaxie' => '/galaxie',
        'Pinwand' => "/boards/{$board->id}",
        'Galaxie-Pinwand' => "/boards/{$galaxy->id}",
        'Kalender' => '/kalender',
        'Suche' => '/notes?q=Notiz',
        'Palette' => '/palette?q=Notiz',
        'Export' => '/export',
        'Erweiterungen' => '/settings/erweiterungen',
        'Darstellung' => '/settings/appearance',
        'Eigene Typen' => '/settings/typen',
        ...($addon ? ['Addon-Seite' => '/hallo/seite'] : []),
    ] as $name => $url) {
        $count = 0;
        DB::listen(function () use (&$count) {
            $count++;
        });
        test()->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => $version])->get($url)->assertOk();
        app('events')->forget(QueryExecuted::class);
        $counts[$name] = $count;
    }

    return $counts;
}

it('needs no more queries per page for more notes and folders', function () {
    expect(queriesPerPage(40, 16))->toBe(queriesPerPage(4, 4));
});

it('needs no more queries per page with an addon switched on', function () {
    expect(queriesPerPage(40, 16, addon: true))->toBe(queriesPerPage(4, 4, addon: true));
});

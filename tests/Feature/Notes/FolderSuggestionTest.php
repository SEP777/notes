<?php

declare(strict_types=1);

use App\Models\Folder;
use App\Models\Note;
use App\Models\User;

/** A user with a recipe folder, a garage folder and an inbox full of recipes. */
function recipeAccount(): array
{
    $user = User::factory()->create();
    $recipes = Folder::factory()->for($user)->create(['name' => 'Rezepte']);
    $garage = Folder::factory()->for($user)->create(['name' => 'Garage']);
    $inbox = $user->inbox();

    foreach (['Kuchen mit Zucker und Mehl backen', 'Brot aus Mehl, Hefe und Wasser', 'Pfannkuchen: Zucker, Mehl, Eier', 'Plätzchen mit Zucker, Mehl und Butter'] as $text) {
        Note::factory()->in($recipes)->create(['body' => "<p>{$text}</p>"]);
    }
    foreach (['Ölwechsel beim Audi', 'Reifenwechsel Audi Winterreifen'] as $text) {
        Note::factory()->in($garage)->create(['body' => "<p>{$text}</p>"]);
    }
    // The inbox is a place to collect, never a suggestion.
    foreach (['Mehl und Zucker kaufen', 'Zucker, Mehl, Milch'] as $text) {
        Note::factory()->in($inbox)->create(['body' => "<p>{$text}</p>"]);
    }

    return [$user, $recipes, $garage, $inbox];
}

it('suggests the folder whose notes share the keywords', function () {
    [$user, $recipes] = recipeAccount();
    $note = Note::factory()->for($user)->create(['body' => '<p>Marmorkuchen</p><p>Mehl, Zucker, Kakao</p>']);

    $hints = $this->actingAs($user)->getJson(route('notes.folder-suggestions', $note))->assertOk()->json();

    expect($hints)->toHaveCount(1)
        ->and($hints[0]['id'])->toBe($recipes->id)
        ->and($hints[0]['path'])->toBe('Rezepte')
        ->and($hints[0]['reason'])->toContain('mehl')->toContain('zucker');
});

it('suggests nothing when the note already fits its folder', function () {
    [$user, $recipes] = recipeAccount();
    $note = Note::factory()->in($recipes)->create(['body' => '<p>Marmorkuchen</p><p>Mehl, Zucker, Kakao</p>']);

    $this->actingAs($user)->getJson(route('notes.folder-suggestions', $note))->assertOk()->assertExactJson([]);
});

it('suggests nothing for an empty note or unrelated text', function () {
    [$user] = recipeAccount();
    $empty = Note::factory()->for($user)->create(['body' => '']);
    $other = Note::factory()->for($user)->create(['body' => '<p>Urlaub planen</p>']);

    $this->actingAs($user)->getJson(route('notes.folder-suggestions', $empty))->assertExactJson([]);
    $this->actingAs($user)->getJson(route('notes.folder-suggestions', $other))->assertExactJson([]);
});

it('uses the note type and links', function () {
    $user = User::factory()->create();
    $friends = Folder::factory()->for($user)->create(['name' => 'Freunde']);
    $projects = Folder::factory()->for($user)->create(['name' => 'Projekte']);
    Note::factory()->in($friends)->count(2)->create(['type' => 'person']);
    $plan = Note::factory()->in($projects)->create(['custom_title' => 'Bauplan']);

    $person = Note::factory()->for($user)->create(['type' => 'person', 'body' => '<p>Anna</p>']);
    $linked = Note::factory()->for($user)->create(['body' => '<p>Siehe <a data-note="'.$plan->id.'">Bauplan</a></p>']);

    $forPerson = collect($this->actingAs($user)->getJson(route('notes.folder-suggestions', $person))->json());
    $forLinked = collect($this->actingAs($user)->getJson(route('notes.folder-suggestions', $linked))->json());

    expect($forPerson->firstWhere('id', $friends->id)['reason'] ?? null)->toContain('gleichen Typs')
        ->and($forLinked->firstWhere('id', $projects->id)['reason'] ?? null)->toContain('verknüpfte');
});

it('shows the folder path of subfolders', function () {
    [$user, $recipes] = recipeAccount();
    $cakes = Folder::factory()->for($user)->create(['name' => 'Kuchen', 'parent_id' => $recipes->id]);
    $recipes->notes()->update(['folder_id' => $cakes->id]);
    $note = Note::factory()->for($user)->create(['body' => '<p>Mehl, Zucker, Kakao</p>']);

    $hints = $this->actingAs($user)->getJson(route('notes.folder-suggestions', $note))->json();

    expect($hints[0]['path'])->toBe('Rezepte › Kuchen');
});

it('never suggests folders or uses notes of other accounts', function () {
    [$owner, $recipes] = recipeAccount();
    $stranger = User::factory()->create();
    $note = Note::factory()->for($stranger)->create(['body' => '<p>Mehl, Zucker, Kakao</p>']);

    // The stranger has no matching notes of their own: nothing to suggest.
    $this->actingAs($stranger)->getJson(route('notes.folder-suggestions', $note))->assertOk()->assertExactJson([]);

    // And nobody may ask about another account's note.
    $own = Note::factory()->for($owner)->create(['body' => '<p>Mehl, Zucker</p>']);
    $this->actingAs($stranger)->getJson(route('notes.folder-suggestions', $own))->assertForbidden();
});

it('needs a login', function () {
    $note = Note::factory()->create();

    $this->getJson(route('notes.folder-suggestions', $note))->assertUnauthorized();
});

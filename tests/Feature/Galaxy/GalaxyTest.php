<?php

declare(strict_types=1);

use App\Models\Board;
use App\Models\Folder;
use App\Models\Note;
use App\Models\User;

it('requires login', function () {
    $this->get(route('galaxy'))->assertRedirect(route('login'));
});

it('shows only the own folders, notes and strings', function () {
    $user = User::factory()->create();
    $folder = Folder::factory()->for($user)->create(['name' => 'Auto', 'color' => '#ef4444']);
    $child = Folder::factory()->in($folder)->create(['name' => 'Motor']);
    $a = Note::factory()->in($child)->create(['custom_title' => 'Zündung']);
    $b = Note::factory()->for($user)->create();
    $board = Board::factory()->for($user)->create();
    $board->links()->create(['from_note_id' => $a->id, 'to_note_id' => $b->id]);
    // The same pair on a second board is listed only once.
    Board::factory()->for($user)->create()->links()->create(['from_note_id' => $a->id, 'to_note_id' => $b->id]);

    $stranger = User::factory()->create();
    $foreignFolder = Folder::factory()->for($stranger)->create();
    $x = Note::factory()->in($foreignFolder)->create();
    $y = Note::factory()->in($foreignFolder)->create();
    Board::factory()->for($stranger)->create()->links()->create(['from_note_id' => $x->id, 'to_note_id' => $y->id]);

    $this->actingAs($user)->get(route('galaxy'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('galaxy/Index')
            ->has('folders', 2)
            ->where('folders.0.name', 'Auto')
            ->where('folders.0.color', '#ef4444')
            ->where('folders.1.parent_id', $folder->id)
            ->has('notes', 2)
            ->where('notes.0.title', 'Zündung')
            ->where('notes.0.folder_id', $child->id)
            // Creation dates drive the time-travel slider.
            ->where('notes.0.created_at', $a->created_at->toIso8601String())
            ->where('folders.0.created_at', $folder->created_at->toIso8601String())
            ->where('links', [[$a->id, $b->id, false]]));
});

it('works for an empty account', function () {
    $this->actingAs(User::factory()->create())->get(route('galaxy'))
        ->assertInertia(fn ($page) => $page->has('folders', 0)->has('notes', 0)->has('links', 0));
});

it('marks the strings of the galaxy board', function () {
    $user = User::factory()->create();
    [$a, $b, $c] = Note::factory()->for($user)->count(3)->create()->all();
    $user->galaxyBoard()->links()->create(['from_note_id' => $a->id, 'to_note_id' => $b->id]);
    // The same pair also on a normal board: still a galaxy string.
    Board::factory()->for($user)->create()->links()->create(['from_note_id' => $a->id, 'to_note_id' => $b->id]);
    Board::factory()->for($user)->create()->links()->create(['from_note_id' => $b->id, 'to_note_id' => $c->id]);

    $this->actingAs($user)->get(route('galaxy'))
        ->assertInertia(fn ($page) => $page->where('links', [[$a->id, $b->id, true], [$b->id, $c->id, false]]));
});

it('gives the side panel the full text of own notes only', function () {
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create(['body' => '<p><strong>Motor</strong> läuft</p>']);
    $foreign = Note::factory()->create();

    $this->actingAs($user)->getJson(route('galaxy.note', $note))
        ->assertOk()->assertExactJson(['id' => $note->id, 'html' => '<p><strong>Motor</strong> läuft</p>']);
    $this->actingAs($user)->getJson(route('galaxy.note', $foreign))->assertForbidden();
});

it('tells the galaxy which notes have a type', function () {
    $user = User::factory()->create();
    $max = Note::factory()->for($user)->create(['custom_title' => 'Max']);
    $max->forceFill(['type' => 'person'])->save();

    $this->actingAs($user)->get(route('galaxy'))
        ->assertInertia(fn ($page) => $page->where('notes.0.type_label', 'Person'));
});

it('keeps the first line in the excerpt of notes with their own title', function () {
    $user = User::factory()->create();
    Note::factory()->for($user)->create(['custom_title' => 'Max', 'body' => '<p>Kennen uns vom Fußball.</p>']);

    $this->actingAs($user)->get(route('galaxy'))
        ->assertInertia(fn ($page) => $page->where('notes.0.excerpt', 'Kennen uns vom Fußball.'));
});

it('saves the tempo with the account and delivers it', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('galaxy'))
        ->assertInertia(fn ($page) => $page->where('speed', 1));

    $this->actingAs($user)->patchJson(route('galaxy.speed'), ['speed' => 5])->assertNoContent();
    expect($user->fresh()->galaxy_speed)->toBe(5.0);

    $this->actingAs($user)->patchJson(route('galaxy.speed'), ['speed' => 0.5])->assertNoContent();
    $this->actingAs($user)->get(route('galaxy'))
        ->assertInertia(fn ($page) => $page->where('speed', 0.5));
});

it('rejects an invalid tempo', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patchJson(route('galaxy.speed'), ['speed' => 3])->assertUnprocessable();
    expect($user->fresh()->galaxy_speed)->toBe(1.0);
});

it('does not let guests set the tempo', function () {
    $this->patch(route('galaxy.speed'), ['speed' => 2])->assertRedirect(route('login'));
});

it('never mass assigns the tempo', function () {
    expect((new User)->isFillable('galaxy_speed'))->toBeFalse();
});

it('remembers the view used last (galaxy or star map) per account', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('galaxy'))->assertInertia(fn ($page) => $page->where('view', 'galaxy'));

    $this->actingAs($user)->patch(route('galaxy.view'), ['view' => 'map'])->assertNoContent();
    $this->actingAs($user)->get(route('galaxy'))->assertInertia(fn ($page) => $page->where('view', 'map'));

    // A link from a folder can ask for the 3D view; it is kept as well.
    $this->actingAs($user)->get(route('galaxy', ['ansicht' => 'galaxie']))->assertInertia(fn ($page) => $page->where('view', 'galaxy'));
    expect($user->fresh()->galaxy_view)->toBe('galaxy');

    $this->actingAs($user)->patch(route('galaxy.view'), ['view' => 'x'])->assertSessionHasErrors('view');
});

it('lists only the own pinboards and the type of notes for the star map', function () {
    $user = User::factory()->create();
    $folder = Folder::factory()->for($user)->create();
    $board = Board::factory()->for($user)->create(['name' => 'Plan', 'folder_id' => $folder->id]);
    Board::factory()->create(['name' => 'Fremd']);
    Note::factory()->for($user)->create(['type' => 'person']);

    $this->actingAs($user)->get(route('galaxy'))
        ->assertInertia(fn ($page) => $page
            ->where('notes.0.type', 'person')
            // the galaxy board always exists, plus the own board
            ->has('boards', 2)
            ->where('boards', fn ($boards) => collect($boards)->contains(fn ($b) => $b['id'] === $board->id && $b['folder_id'] === $folder->id)
                && ! collect($boards)->contains('name', 'Fremd')));
});

<?php

declare(strict_types=1);

use App\Models\Board;
use App\Models\BoardLink;
use App\Models\Folder;
use App\Models\Note;
use App\Models\User;
use Illuminate\Database\QueryException;

it('creates a board in a folder and opens it', function () {
    $folder = Folder::factory()->create();

    $response = $this->actingAs($folder->user)->post(route('boards.store'), ['name' => ' Ermittlung ', 'folder_id' => $folder->id]);

    $board = $folder->boards()->sole();
    $response->assertRedirect(route('boards.show', $board));
    expect($board->name)->toBe('Ermittlung')->and($board->user_id)->toBe($folder->user_id);
});

it('lists boards next to notes in folders and at the top', function () {
    $folder = Folder::factory()->create();
    Board::factory()->in($folder)->create(['name' => 'Im Ordner']);
    Board::factory()->for($folder->user)->create(['name' => 'Oben']);
    Note::factory()->in($folder)->count(2)->create();

    $this->actingAs($folder->user)->get(route('folders.show', $folder))
        ->assertInertia(fn ($page) => $page->has('boards', 1)->where('boards.0.name', 'Im Ordner')->where('boards.0.notes_count', 2));

    $this->actingAs($folder->user)->get(route('notes.index'))
        ->assertInertia(fn ($page) => $page->has('boards', 2)
            // The galaxy board always comes first.
            ->where('boards.0.name', 'Galaxie')->where('boards.0.is_galaxy', true)
            ->where('boards.1.name', 'Oben')->where('boards.1.notes_count', 2)->where('boards.1.is_galaxy', false));
});

it('shows the notes of its folder and all subfolders, but not of sibling folders', function () {
    $user = User::factory()->create();
    $top = Folder::factory()->for($user)->create();
    $child = Folder::factory()->in($top)->create(['name' => 'Kind', 'color' => '#ef4444']);
    $grandchild = Folder::factory()->in($child)->create();
    $sibling = Folder::factory()->for($user)->create();

    $inTop = Note::factory()->in($top)->create(['body' => '<p>Oben</p>']);
    $inChild = Note::factory()->in($child)->create(['body' => '<p>Kind <strong>fett</strong></p>']);
    $inGrandchild = Note::factory()->in($grandchild)->create();
    Note::factory()->in($sibling)->create();
    Note::factory()->for($user)->create();

    $board = Board::factory()->in($child)->create();

    $this->actingAs($user)->get(route('boards.show', $board))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('boards/Show')
            ->has('notes', 2)
            ->where('notes.0.id', $inChild->id)
            ->where('notes.0.folder', 'Kind')
            ->where('notes.0.folder_color', '#ef4444')
            ->where('notes.0.html', '<p>Kind <strong>fett</strong></p>')
            ->where('notes.1.id', $inGrandchild->id));

    $topBoard = Board::factory()->for($user)->create();
    $this->actingAs($user)->get(route('boards.show', $topBoard))
        ->assertInertia(fn ($page) => $page->has('notes', 5));

    expect($board->shows($inTop))->toBeFalse();
});

it('lays out new notes in a grid below placed ones', function () {
    $folder = Folder::factory()->create();
    [$a, $b] = Note::factory()->in($folder)->count(2)->create();
    $board = Board::factory()->in($folder)->create();
    $board->items()->create(['note_id' => $a->id, 'x' => 50, 'y' => 40, 'width' => 300, 'height' => 200]);

    $this->actingAs($folder->user)->get(route('boards.show', $board))
        ->assertInertia(fn ($page) => $page
            ->where('notes.0.x', 50)->where('notes.0.y', 40)->where('notes.0.width', 300)
            ->where('notes.1.x', 0)->where('notes.1.y', 330)->where('notes.1.width', 280));
});

it('stores position and size of a note', function () {
    $folder = Folder::factory()->create();
    $note = Note::factory()->in($folder)->create();
    $board = Board::factory()->in($folder)->create();

    $place = fn (array $data) => $this->actingAs($folder->user)->putJson(route('boards.notes.place', [$board, $note]), $data);

    $place(['x' => 120, 'y' => -40, 'width' => 400, 'height' => 260])->assertNoContent();
    $place(['x' => 10, 'y' => 20, 'width' => 400, 'height' => 260])->assertNoContent();

    expect($board->items()->sole()->only(['x', 'y', 'width', 'height']))
        ->toBe(['x' => 10, 'y' => 20, 'width' => 400, 'height' => 260]);

    $place(['x' => 0, 'y' => 0, 'width' => 20, 'height' => 5000])->assertUnprocessable();
});

it('does not place notes that are not on the board', function () {
    $folder = Folder::factory()->create();
    $board = Board::factory()->in($folder)->create();
    $outside = Note::factory()->for($folder->user)->create();

    $this->actingAs($folder->user)
        ->putJson(route('boards.notes.place', [$board, $outside]), ['x' => 0, 'y' => 0, 'width' => 300, 'height' => 200])
        ->assertNotFound();
});

it('links two notes once and unlinks them', function () {
    $folder = Folder::factory()->create();
    [$a, $b] = Note::factory()->in($folder)->count(2)->create();
    $board = Board::factory()->in($folder)->create();

    $first = $this->actingAs($folder->user)->postJson(route('boards.links.store', $board), ['from' => $b->id, 'to' => $a->id])
        ->assertOk()->assertJson(['from' => $a->id, 'to' => $b->id]);
    $this->actingAs($folder->user)->postJson(route('boards.links.store', $board), ['from' => $a->id, 'to' => $b->id])
        ->assertJson(['id' => $first->json('id')]);
    expect($board->links()->count())->toBe(1);

    $this->actingAs($folder->user)->get(route('boards.show', $board))
        ->assertInertia(fn ($page) => $page->where('links.0.from', $a->id)->where('links.0.to', $b->id));

    $this->actingAs($folder->user)->deleteJson(route('boards.links.destroy', [$board, $first->json('id')]))->assertNoContent();
    expect($board->links()->count())->toBe(0);
});

it('refuses links to itself or to notes outside the board', function () {
    $folder = Folder::factory()->create();
    $note = Note::factory()->in($folder)->create();
    $outside = Note::factory()->for($folder->user)->create();
    $foreign = Note::factory()->create();
    $board = Board::factory()->in($folder)->create();

    $link = fn (int $from, int $to) => $this->actingAs($folder->user)->postJson(route('boards.links.store', $board), ['from' => $from, 'to' => $to]);

    $link($note->id, $note->id)->assertUnprocessable();
    $link($note->id, $outside->id)->assertUnprocessable();
    $link($note->id, $foreign->id)->assertUnprocessable();
    expect(BoardLink::count())->toBe(0);
});

it('hides links whose notes left the board', function () {
    $folder = Folder::factory()->create();
    [$a, $b] = Note::factory()->in($folder)->count(2)->create();
    $board = Board::factory()->in($folder)->create();
    $board->links()->create(['from_note_id' => $a->id, 'to_note_id' => $b->id]);

    $b->update(['folder_id' => null]);

    $this->actingAs($folder->user)->get(route('boards.show', $board))
        ->assertInertia(fn ($page) => $page->has('notes', 1)->has('links', 0));
});

it('renames and deletes a board without touching notes', function () {
    $folder = Folder::factory()->create();
    $note = Note::factory()->in($folder)->create();
    $board = Board::factory()->in($folder)->create();

    $this->actingAs($folder->user)->patch(route('boards.update', $board), ['name' => 'Neu'])->assertRedirect();
    expect($board->fresh()->name)->toBe('Neu');

    $this->actingAs($folder->user)->delete(route('boards.destroy', $board))->assertRedirect(route('folders.show', $folder));
    expect(Board::find($board->id))->toBeNull()->and($note->fresh())->not->toBeNull();
});

it('moves boards up when their folder is deleted', function () {
    $parent = Folder::factory()->create();
    $folder = Folder::factory()->in($parent)->create();
    $board = Board::factory()->in($folder)->create();

    $this->actingAs($parent->user)->delete(route('folders.destroy', $folder));

    expect($board->fresh()->folder_id)->toBe($parent->id);
});

it('keeps boards private', function () {
    $folder = Folder::factory()->create();
    $note = Note::factory()->in($folder)->create();
    $board = Board::factory()->in($folder)->create();
    $link = $board->links()->create(['from_note_id' => $note->id, 'to_note_id' => Note::factory()->in($folder)->create()->id]);
    $other = User::factory()->create();

    $this->actingAs($other)->get(route('boards.show', $board))->assertForbidden();
    $this->actingAs($other)->patch(route('boards.update', $board), ['name' => 'x'])->assertForbidden();
    $this->actingAs($other)->delete(route('boards.destroy', $board))->assertForbidden();
    $this->actingAs($other)->putJson(route('boards.notes.place', [$board, $note]), ['x' => 0, 'y' => 0, 'width' => 300, 'height' => 200])->assertForbidden();
    $this->actingAs($other)->postJson(route('boards.links.store', $board), ['from' => 1, 'to' => 2])->assertForbidden();
    $this->actingAs($other)->deleteJson(route('boards.links.destroy', [$board, $link]))->assertForbidden();
    $this->actingAs($other)->post(route('boards.store'), ['name' => 'x', 'folder_id' => $folder->id])->assertSessionHasErrors('folder_id');
});

it('does not delete a link through another board', function () {
    $folder = Folder::factory()->create();
    [$a, $b] = Note::factory()->in($folder)->count(2)->create();
    $board = Board::factory()->in($folder)->create();
    $otherBoard = Board::factory()->in($folder)->create();
    $link = $board->links()->create(['from_note_id' => $a->id, 'to_note_id' => $b->id]);

    $this->actingAs($folder->user)->deleteJson(route('boards.links.destroy', [$otherBoard, $link]))->assertNotFound();
    expect($link->fresh())->not->toBeNull();
});

it('offers the way back to the board in the editor', function () {
    $folder = Folder::factory()->create();
    $note = Note::factory()->in($folder)->create();
    $board = Board::factory()->in($folder)->create(['name' => 'Fall 1']);
    $foreignBoard = Board::factory()->create();
    $otherFolderBoard = Board::factory()->in(Folder::factory()->for($folder->user)->create())->create();

    $this->actingAs($folder->user)->get(route('notes.show', [$note, 'board' => $board->id]))
        ->assertInertia(fn ($page) => $page->where('board', ['id' => $board->id, 'name' => 'Fall 1']));

    foreach ([$foreignBoard, $otherFolderBoard] as $wrong) {
        $this->actingAs($folder->user)->get(route('notes.show', [$note, 'board' => $wrong->id]))
            ->assertInertia(fn ($page) => $page->where('board', null));
    }
});

it('gives every account exactly one galaxy board that shows all notes', function () {
    $user = User::factory()->create();
    $galaxy = $user->boards()->sole();
    expect($galaxy->is_galaxy)->toBeTrue()
        ->and($galaxy->name)->toBe('Galaxie')
        ->and($galaxy->folder_id)->toBeNull()
        ->and($user->galaxyBoard()->id)->toBe($galaxy->id);

    $note = Note::factory()->in(Folder::factory()->in(Folder::factory()->for($user)->create())->create())->create();
    expect($galaxy->shows($note))->toBeTrue();

    // A second galaxy board for the same account is refused by the database.
    $second = new Board(['name' => 'Noch eine']);
    $second->user_id = $user->id;
    $second->is_galaxy = true;
    expect(fn () => $second->save())->toThrow(QueryException::class);
});

it('never deletes the galaxy board, but other boards', function () {
    $user = User::factory()->create();
    $galaxy = $user->galaxyBoard();

    $this->actingAs($user)->delete(route('boards.destroy', $galaxy))->assertForbidden();
    expect($galaxy->fresh())->not->toBeNull();

    $this->actingAs($user)->get(route('boards.show', $galaxy))
        ->assertInertia(fn ($page) => $page->where('board.is_galaxy', true));

    $other = Board::factory()->for($user)->create();
    $this->actingAs($user)->delete(route('boards.destroy', $other))->assertRedirect();
    expect($other->fresh())->toBeNull();
});

it('keeps is_galaxy out of reach of requests', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('boards.store'), ['name' => 'Fake', 'is_galaxy' => true]);

    expect($user->boards()->where('is_galaxy', true)->count())->toBe(1)
        ->and($user->boards()->where('name', 'Fake')->sole()->is_galaxy)->toBeFalse();
});

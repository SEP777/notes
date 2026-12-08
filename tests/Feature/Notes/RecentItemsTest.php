<?php

declare(strict_types=1);

use App\Models\Board;
use App\Models\Note;
use App\Models\User;

it('lists the last three opened notes and pinboards, newest first, with fresh titles', function () {
    $user = User::factory()->create();
    [$a, $b, $c] = Note::factory()->for($user)->count(3)->sequence(
        ['custom_title' => 'A'], ['custom_title' => 'B'], ['custom_title' => 'C'],
    )->create();
    $board = Board::factory()->for($user)->create(['name' => 'Ermittlung']);

    $this->actingAs($user);
    $this->get(route('notes.show', $a));
    $this->get(route('notes.show', $b));
    $this->get(route('boards.show', $board));
    $this->get(route('notes.show', $c));
    $this->get(route('notes.show', $b)); // again: moves to the front, no duplicate

    $b->update(['custom_title' => 'B neu']);

    $this->get(route('notes.index'))
        ->assertInertia(fn ($page) => $page
            ->count('recent', 3)
            ->where('recent.0', ['kind' => 'note', 'id' => $b->id, 'title' => 'B neu', 'type' => null])
            ->where('recent.1.id', $c->id)
            ->where('recent.2', ['kind' => 'board', 'id' => $board->id, 'title' => 'Ermittlung', 'type' => null]));
});

it('drops deleted and foreign items from the list', function () {
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create();
    $foreign = Note::factory()->create();

    $this->actingAs($user);
    $this->get(route('notes.show', $note));
    // A foreign id smuggled into the session never shows up.
    session()->put('recent', ['n'.$foreign->id, 'n'.$note->id, 'x1']);
    $note->delete();

    $this->get(route('notes.index'))
        ->assertInertia(fn ($page) => $page->count('recent', 0));
});

it('does not track notes that may not be opened', function () {
    $user = User::factory()->create();
    $foreign = Note::factory()->create();

    $this->actingAs($user)->get(route('notes.show', $foreign))->assertForbidden();

    expect(session('recent'))->toBeNull();
});

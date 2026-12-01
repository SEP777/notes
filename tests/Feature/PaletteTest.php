<?php

declare(strict_types=1);

use App\Models\Board;
use App\Models\Folder;
use App\Models\Note;
use App\Models\User;

it('finds own notes, folders and boards only', function () {
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create(['custom_title' => 'Rezept Kuchen']);
    $folder = Folder::factory()->for($user)->create(['name' => 'Rezepte']);
    $board = Board::factory()->for($user)->create(['name' => 'Rezept-Wand']);
    Note::factory()->create(['custom_title' => 'Rezept fremd']);
    Folder::factory()->create(['name' => 'Rezepte fremd']);

    $this->actingAs($user)->getJson(route('palette', ['q' => 'REZEPT']))
        ->assertOk()
        ->assertExactJson([
            'notes' => [['id' => $note->id, 'title' => 'Rezept Kuchen']],
            'folders' => [['id' => $folder->id, 'name' => 'Rezepte']],
            'boards' => [['id' => $board->id, 'name' => 'Rezept-Wand']],
        ]);
});

it('needs a login', function () {
    $this->getJson(route('palette', ['q' => 'x']))->assertUnauthorized();
});

it('opens the own galaxy board', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('galaxy-board'))->assertRedirect(route('boards.show', $user->galaxyBoard()));
});

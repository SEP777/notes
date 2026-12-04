<?php

declare(strict_types=1);

use App\Models\Folder;
use App\Models\Note;
use App\Models\User;

it('creates top-level and nested folders', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('folders.store'), ['name' => '  Arbeit  '])
        ->assertRedirect();
    $parent = $user->folders()->sole();
    expect($parent->name)->toBe('Arbeit');

    $this->actingAs($user)->post(route('folders.store'), ['name' => 'Projekte', 'parent_id' => $parent->id])
        ->assertRedirect();
    expect($user->folders()->where('parent_id', $parent->id)->value('name'))->toBe('Projekte');
});

it('shows a folder with subfolders, notes and breadcrumb trail', function () {
    $parent = Folder::factory()->create(['name' => 'Privat']);
    $child = Folder::factory()->in($parent)->create(['name' => 'Rezepte']);
    Folder::factory()->in($child)->create(['name' => 'Kuchen']);
    Note::factory()->in($child)->create(['body' => "Pizzateig\n500 g Mehl"]);

    $this->actingAs($parent->user)->get(route('folders.show', $child))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('notes/Index')
            ->where('folder.name', 'Rezepte')
            ->where('trail.0.name', 'Privat')
            ->where('trail.1.name', 'Rezepte')
            ->where('subfolders.0.name', 'Kuchen')
            ->where('notes.0.title', 'Pizzateig')
            ->where('notes.0.excerpt', '500 g Mehl'));
});

it('renames a folder', function () {
    $folder = Folder::factory()->create(['name' => 'Alt']);

    $this->actingAs($folder->user)->patch(route('folders.update', $folder), ['name' => 'Neu'])->assertRedirect();

    expect($folder->fresh()->name)->toBe('Neu');
});

it('does not move a folder into itself or below itself', function () {
    $parent = Folder::factory()->create();
    $child = Folder::factory()->in($parent)->create();

    $this->actingAs($parent->user)
        ->patch(route('folders.update', $parent), ['name' => $parent->name, 'parent_id' => $child->id])
        ->assertSessionHasErrors('parent_id');

    $this->actingAs($parent->user)
        ->patch(route('folders.update', $parent), ['name' => $parent->name, 'parent_id' => $parent->id])
        ->assertSessionHasErrors('parent_id');

    expect($parent->fresh()->parent_id)->toBeNull();
});

it('keeps notes and subfolders when a folder is deleted', function () {
    $parent = Folder::factory()->create();
    $folder = Folder::factory()->in($parent)->create();
    $sub = Folder::factory()->in($folder)->create();
    $note = Note::factory()->in($folder)->create();

    $this->actingAs($parent->user)->delete(route('folders.destroy', $folder))
        ->assertRedirect(route('folders.show', $parent));

    expect(Folder::find($folder->id))->toBeNull()
        ->and($note->fresh()->folder_id)->toBe($parent->id)
        ->and($sub->fresh()->parent_id)->toBe($parent->id);
});

it('deletes subfolders too on request but keeps every note', function () {
    $parent = Folder::factory()->create();
    $folder = Folder::factory()->in($parent)->create();
    $sub = Folder::factory()->in($folder)->create();
    $deep = Folder::factory()->in($sub)->create();
    $note = Note::factory()->in($deep)->create();
    $other = Note::factory()->in($folder)->create();

    $this->actingAs($parent->user)->delete(route('folders.destroy', $folder), ['with_subfolders' => 1])
        ->assertRedirect(route('folders.show', $parent));

    expect(Folder::whereIn('id', [$folder->id, $sub->id, $deep->id])->count())->toBe(0)
        ->and($note->fresh()->folder_id)->toBe($parent->id)
        ->and($other->fresh()->folder_id)->toBe($parent->id)
        ->and(Folder::find($parent->id))->not->toBeNull();
});

it('keeps folders private', function () {
    $folder = Folder::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($other)->get(route('folders.show', $folder))->assertForbidden();
    $this->actingAs($other)->patch(route('folders.update', $folder), ['name' => 'x'])->assertForbidden();
    $this->actingAs($other)->delete(route('folders.destroy', $folder))->assertForbidden();
    $this->actingAs($other)->post(route('folders.store'), ['name' => 'x', 'parent_id' => $folder->id])
        ->assertSessionHasErrors('parent_id');
});

it('shares the folder list with every page', function () {
    $folder = Folder::factory()->create(['name' => 'Ideen']);
    Note::factory()->in($folder)->count(2)->create();

    $this->actingAs($folder->user)->get(route('notes.index'))
        ->assertInertia(fn ($page) => $page
            ->where('folders.0.name', 'Ideen')
            ->where('folders.0.notes_count', 2));
});

it('moves a folder into another folder and back to the top level', function () {
    $user = User::factory()->create();
    $target = Folder::factory()->for($user)->create();
    $folder = Folder::factory()->for($user)->create(['name' => 'Garage']);

    $this->actingAs($user)->post(route('folders.move', $folder), ['parent_id' => $target->id])->assertRedirect();
    expect($folder->fresh()->parent_id)->toBe($target->id)->and($folder->fresh()->name)->toBe('Garage');

    $this->actingAs($user)->post(route('folders.move', $folder), ['parent_id' => null])->assertRedirect();
    expect($folder->fresh()->parent_id)->toBeNull();
});

it('refuses to move a folder below itself or into a foreign folder', function () {
    $parent = Folder::factory()->create();
    $child = Folder::factory()->in($parent)->create();
    $foreign = Folder::factory()->create();

    $this->actingAs($parent->user)->post(route('folders.move', $parent), ['parent_id' => $child->id])
        ->assertSessionHasErrors('parent_id');
    $this->actingAs($parent->user)->post(route('folders.move', $parent), ['parent_id' => $foreign->id])
        ->assertSessionHasErrors('parent_id');
    $this->actingAs($foreign->user)->post(route('folders.move', $parent), ['parent_id' => null])
        ->assertForbidden();

    expect($parent->fresh()->parent_id)->toBeNull();
});

it('wraps a note in a new folder at its current place', function () {
    $parent = Folder::factory()->create();
    $note = Note::factory()->in($parent)->create();

    $this->actingAs($parent->user)->post(route('folders.wrap'), ['name' => 'Neu', 'note_id' => $note->id])
        ->assertRedirect(route('notes.show', $note));

    $wrapper = Folder::query()->where('name', 'Neu')->sole();
    expect($wrapper->parent_id)->toBe($parent->id)
        ->and($wrapper->user_id)->toBe($parent->user_id)
        ->and($note->fresh()->folder_id)->toBe($wrapper->id);
});

it('wraps a loose note in a new top-level folder', function () {
    $note = Note::factory()->create();

    $this->actingAs($note->user)->post(route('folders.wrap'), ['name' => 'Neu', 'note_id' => $note->id]);

    $wrapper = Folder::query()->where('name', 'Neu')->sole();
    expect($wrapper->parent_id)->toBeNull()->and($note->fresh()->folder_id)->toBe($wrapper->id);
});

it('wraps a folder in a new folder at its current place', function () {
    $top = Folder::factory()->create();
    $folder = Folder::factory()->in($top)->create();

    $this->actingAs($top->user)->post(route('folders.wrap'), ['name' => 'Zwischen', 'folder_id' => $folder->id])
        ->assertRedirect(route('folders.show', $folder));

    $wrapper = Folder::query()->where('name', 'Zwischen')->sole();
    expect($wrapper->parent_id)->toBe($top->id)
        ->and($folder->fresh()->parent_id)->toBe($wrapper->id);
});

it('does not wrap foreign items', function () {
    $note = Note::factory()->create();
    $folder = Folder::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($other)->post(route('folders.wrap'), ['name' => 'x', 'note_id' => $note->id])
        ->assertSessionHasErrors('note_id');
    $this->actingAs($other)->post(route('folders.wrap'), ['name' => 'x', 'folder_id' => $folder->id])
        ->assertSessionHasErrors('folder_id');
    $this->actingAs($other)->post(route('folders.wrap'), ['name' => 'x'])
        ->assertSessionHasErrors(['note_id', 'folder_id']);

    expect(Folder::query()->where('name', 'x')->exists())->toBeFalse();
});

it('stores a folder colour and keeps it when the folder is moved', function () {
    $user = User::factory()->create();
    $target = Folder::factory()->for($user)->create();

    $this->actingAs($user)->post(route('folders.store'), ['name' => 'Bunt', 'color' => '#0EA5E9'])->assertRedirect();
    $folder = $user->folders()->where('name', 'Bunt')->sole();
    expect($folder->color)->toBe('#0ea5e9');

    $this->actingAs($user)->post(route('folders.move', $folder), ['parent_id' => $target->id]);
    expect($folder->fresh()->color)->toBe('#0ea5e9');

    $this->actingAs($user)->get(route('folders.show', $target))
        ->assertInertia(fn ($page) => $page->where('subfolders.0.color', '#0ea5e9'));

    $this->actingAs($user)->patch(route('folders.update', $folder), ['name' => 'Bunt', 'color' => null]);
    expect($folder->fresh()->color)->toBeNull();
});

it('rejects colours that are not #rrggbb', function (string $color) {
    $folder = Folder::factory()->create();

    $this->actingAs($folder->user)->patch(route('folders.update', $folder), ['name' => 'x', 'color' => $color])
        ->assertSessionHasErrors('color');
})->with(['red', '#fff', 'url(javascript:x)', '#12345g']);

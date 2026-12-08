<?php

declare(strict_types=1);

use App\Actions\Transfer\ExportNotes;
use App\Actions\Transfer\ImportNotes;
use App\Mcp\Servers\NotesServer;
use App\Mcp\Tools\CreateNote;
use App\Models\Note;
use App\Models\NoteType;
use App\Models\User;
use App\Support\NoteTypes;
use Laravel\Mcp\Server\Transport\FakeTransporter;

function recipeType(User $user): NoteType
{
    test()->actingAs($user)->post(route('note-types.store'), [
        'label' => 'Rezept',
        'fields' => [
            ['label' => 'Zutaten', 'kind' => 'list'],
            ['label' => 'Küche', 'kind' => 'choice', 'options' => ['Italienisch', 'Deutsch', '']],
            ['label' => 'Vegetarisch', 'kind' => 'bool'],
        ],
    ])->assertRedirect(route('note-types.index'));

    return $user->noteTypes()->latest('id')->firstOrFail();
}

it('creates an own type with keys from the field names', function () {
    $user = User::factory()->create();
    $type = recipeType($user);

    expect($type->label)->toBe('Rezept')
        ->and($type->fields)->toBe([
            'zutaten' => ['label' => 'Zutaten', 'kind' => 'list'],
            'kueche' => ['label' => 'Küche', 'kind' => 'choice', 'options' => ['Italienisch', 'Deutsch']],
            'vegetarisch' => ['label' => 'Vegetarisch', 'kind' => 'bool'],
        ]);

    $this->actingAs($user)->get(route('note-types.index'))->assertOk()
        ->assertInertia(fn ($page) => $page->component('settings/Types')->where('types.0.key', $type->key())->where('allowed', true));
});

it('keeps field keys when a field is renamed, so properties stay', function () {
    $user = User::factory()->create();
    $type = recipeType($user);
    $note = Note::factory()->for($user)->create();
    $note->forceFill(['type' => $type->key(), 'properties' => ['zutaten' => ['Mehl'], 'vegetarisch' => true]])->save();

    $this->actingAs($user)->patch(route('note-types.update', $type), [
        'label' => 'Rezept',
        'fields' => [
            ['key' => 'zutaten', 'label' => 'Was rein muss', 'kind' => 'list'],
            ['key' => 'gibts_nicht', 'label' => 'Dauer', 'kind' => 'text'],
        ],
    ])->assertRedirect();

    expect(array_keys($type->fresh()->fields))->toBe(['zutaten', 'dauer']);
    $note->forceFill(['properties' => [...$note->fresh()->properties, 'dauer' => '20 min']])->save();
    expect($note->fresh()->properties)->toBe(['zutaten' => ['Mehl'], 'dauer' => '20 min']);
});

it('lets notes use own types like the built-in ones', function () {
    $user = User::factory()->create();
    $type = recipeType($user);
    $note = Note::factory()->for($user)->create();

    $this->actingAs($user)->patchJson(route('notes.update', $note), [
        'type' => $type->key(),
        'properties' => ['zutaten' => ['Mehl', 'Eier'], 'kueche' => 'Italienisch', 'unbekannt' => 'weg'],
    ])->assertOk();

    expect($note->fresh()->properties)->toBe(['zutaten' => ['Mehl', 'Eier'], 'kueche' => 'Italienisch'])
        ->and($note->fresh()->properties_text)->toContain('Zutaten: Mehl, Eier');
});

it('hides own types from other accounts', function () {
    $owner = User::factory()->create();
    $type = recipeType($owner);
    $other = User::factory()->create();
    $note = Note::factory()->for($other)->create();

    expect(NoteTypes::forUser($other))->not->toHaveKey($type->key())
        ->and(NoteTypes::selectable($other))->not->toContain($type->key())
        ->and(NoteTypes::forUser($owner))->toHaveKey($type->key());

    $this->actingAs($other)->patchJson(route('notes.update', $note), ['type' => $type->key()])
        ->assertJsonValidationErrors('type');
    // Even saved directly, a foreign type does not stick.
    $note->forceFill(['type' => $type->key()])->save();
    expect($note->fresh()->type)->toBeNull();

    $this->actingAs($other)->patch(route('note-types.update', $type), ['label' => 'X', 'fields' => [['label' => 'A', 'kind' => 'text']]])->assertForbidden();
    $this->actingAs($other)->delete(route('note-types.destroy', $type))->assertForbidden();
    expect($type->fresh())->not->toBeNull();
});

it('removes the type from its notes when deleted, keeping their text', function () {
    $user = User::factory()->create();
    $type = recipeType($user);
    $note = Note::factory()->for($user)->create(['body' => '<p>Pizza</p>']);
    $note->forceFill(['type' => $type->key(), 'properties' => ['zutaten' => ['Mehl']]])->save();

    $this->actingAs($user)->delete(route('note-types.destroy', $type))->assertRedirect();

    $note->refresh();
    expect(NoteType::count())->toBe(0)
        ->and($note->type)->toBeNull()
        ->and($note->properties)->toBeNull()
        ->and($note->body_text)->toContain('Pizza');
});

it('limits own types per account', function () {
    $user = User::factory()->create();
    foreach (range(1, 20) as $i) {
        $user->noteTypes()->create(['label' => "Typ {$i}", 'fields' => ['a' => ['label' => 'A', 'kind' => 'text']]]);
    }

    $this->actingAs($user)->post(route('note-types.store'), ['label' => 'Zu viel', 'fields' => [['label' => 'A', 'kind' => 'text']]])
        ->assertStatus(422);
});

it('lets the admin switch own types off per account', function () {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->forceFill(['is_admin' => true])->save();
    $user = User::factory()->create();
    $type = recipeType($user);

    $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
        ->patch(route('admin.users.types', $user), ['allowed' => false])->assertRedirect();
    $user->refresh();
    expect($user->can_create_types)->toBeFalse();

    $this->actingAs($user)->post(route('note-types.store'), ['label' => 'Neu', 'fields' => [['label' => 'A', 'kind' => 'text']]])->assertForbidden();
    $this->actingAs($user)->patch(route('note-types.update', $type), ['label' => 'X', 'fields' => [['label' => 'A', 'kind' => 'text']]])->assertForbidden();
    // Existing types stay readable, but no longer selectable.
    expect(NoteTypes::forUser($user))->toHaveKey($type->key())
        ->and(NoteTypes::selectable($user))->not->toContain($type->key());

    // Only admins may switch it.
    $this->actingAs($user)->patch(route('admin.users.types', $user), ['allowed' => true])->assertForbidden();
});

it('tells Claude only the own types of the account', function () {
    $owner = User::factory()->create();
    $type = recipeType($owner);
    $other = tap(User::factory()->create()->forceFill(['claude_can_write' => true]))->save();

    auth()->setUser($owner);
    $mine = app(NotesServer::class, ['transport' => new FakeTransporter])->createContext()->instructions;
    auth()->setUser($other);
    $theirs = app(NotesServer::class, ['transport' => new FakeTransporter])->createContext()->instructions;

    expect($mine)->toContain('Rezept')->toContain("- {$type->key()} = Rezept")
        ->and($theirs)->not->toContain("- {$type->key()} = Rezept");

    NotesServer::actingAs($other)->tool(CreateNote::class, ['title' => 'Pizza', 'type' => $type->key()])->assertHasErrors();
});

it('exports own types and imports them into another account', function () {
    $user = User::factory()->create();
    $type = recipeType($user);
    $note = Note::factory()->for($user)->create(['custom_title' => 'Pizza']);
    $note->forceFill(['type' => $type->key(), 'properties' => ['zutaten' => ['Mehl'], 'vegetarisch' => true]])->save();

    $data = app(ExportNotes::class)->handle($user);
    expect($data['types'])->toBe([['id' => $type->key(), 'label' => 'Rezept', 'fields' => $type->fields]]);

    $other = User::factory()->create();
    app(ImportNotes::class)->handle($other, json_decode(json_encode($data), true));
    $newType = $other->noteTypes()->sole();
    $copy = $other->notes()->where('title', 'Pizza')->sole();
    expect($copy->type)->toBe($newType->key())
        ->and($copy->properties)->toBe(['zutaten' => ['Mehl'], 'vegetarisch' => true]);

    // A second import reuses the type.
    app(ImportNotes::class)->handle($other, json_decode(json_encode($data), true));
    expect($other->noteTypes()->count())->toBe(1);

    // Without own types the notes come without type.
    $locked = tap(User::factory()->create()->forceFill(['can_create_types' => false]))->save();
    $result = app(ImportNotes::class)->handle($locked, json_decode(json_encode($data), true));
    expect($result['untyped'])->toBe(['Rezept'])
        ->and($locked->noteTypes()->count())->toBe(0)
        ->and($locked->notes()->where('title', 'Pizza')->sole()->type)->toBeNull();
});

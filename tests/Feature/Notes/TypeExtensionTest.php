<?php

declare(strict_types=1);

use App\Mcp\Servers\NotesServer;
use App\Models\Note;
use App\Models\TypeExtension;
use App\Models\User;
use App\Support\NoteTypes;
use Laravel\Mcp\Server\Transport\FakeTransporter;

/** Step 98: extra fields on the built-in types; their fixed fields stay untouchable. */
function extraFieldsAdmin(): User
{
    $admin = User::factory()->create(['is_admin' => true]);
    test()->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()]);

    return $admin;
}

function putExtraFields(string $type, array $fields): void
{
    extraFieldsAdmin();
    test()->put(route('admin.types.fields', $type), ['fields' => $fields])->assertRedirect(route('admin.types'));
}

it('adds extra fields after the fixed fields of a built-in type', function () {
    $fixed = array_keys(NoteTypes::TYPES['person']['fields']);

    putExtraFields('person', [
        ['label' => 'Spitzname', 'kind' => 'text'],
        ['label' => 'Lieblingsessen', 'kind' => 'choices', 'options' => ['Pizza', 'Sushi']],
    ]);

    expect(array_keys(NoteTypes::fields('person')))->toBe([...$fixed, 'x_spitzname', 'x_lieblingsessen'])
        ->and(NoteTypes::fields('person')['x_lieblingsessen'])->toBe(['label' => 'Lieblingsessen', 'kind' => 'choices', 'options' => ['Pizza', 'Sushi']])
        ->and(NoteTypes::adminFields('person'))->toHaveKeys(['x_spitzname', 'x_lieblingsessen']);
});

it('stores extra fields on notes like any other property', function () {
    putExtraFields('person', [['label' => 'Spitzname', 'kind' => 'text']]);
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create();

    $this->actingAs($user)->patchJson(route('notes.update', $note), [
        'type' => 'person',
        'properties' => ['birthday' => '1990-01-02', 'x_spitzname' => 'Maxi'],
    ])->assertOk();

    expect($note->fresh()->properties)->toBe(['birthday' => '1990-01-02', 'x_spitzname' => 'Maxi'])
        ->and($note->fresh()->properties_text)->toContain('Spitzname: Maxi');
    // Found by the search like the fixed fields.
    expect(Note::query()->where('user_id', $user->id)->containing('Maxi')->count())->toBe(1);
});

it('never changes or replaces a fixed field', function () {
    $before = NoteTypes::TYPES['person']['fields']['birthday'];

    // Sending the key of a fixed field makes a new extra field instead.
    putExtraFields('person', [['key' => 'birthday', 'label' => 'Geburtstag (neu)', 'kind' => 'text']]);

    expect(NoteTypes::fields('person')['birthday'])->toBe($before)
        ->and(NoteTypes::adminFields('person'))->toBe(['x_geburtstag_neu' => ['label' => 'Geburtstag (neu)', 'kind' => 'text']]);

    // Addons cannot replace a fixed field either.
    NoteTypes::addField('person', 'birthday', ['label' => 'Anders', 'kind' => 'text']);
    expect(NoteTypes::fields('person')['birthday'])->toBe($before);
});

it('keeps keys when renaming and removes the row when all extra fields go', function () {
    putExtraFields('task', [['label' => 'Aufwand', 'kind' => 'text']]);
    putExtraFields('task', [['key' => 'x_aufwand', 'label' => 'Aufwand in Stunden', 'kind' => 'text']]);

    expect(NoteTypes::adminFields('task'))->toBe(['x_aufwand' => ['label' => 'Aufwand in Stunden', 'kind' => 'text']]);

    putExtraFields('task', []);
    expect(TypeExtension::query()->count())->toBe(0)
        ->and(NoteTypes::adminFields('task'))->toBe([]);
});

it('only extends built-in and addon types', function () {
    $user = User::factory()->create();
    $own = $user->noteTypes()->create(['label' => 'Rezept', 'fields' => ['a' => ['label' => 'A', 'kind' => 'text']]]);
    extraFieldsAdmin();

    $this->put(route('admin.types.fields', 'gibtsnicht'), ['fields' => []])->assertNotFound();
    $this->put(route('admin.types.fields', $own->key()), ['fields' => []])->assertNotFound();
    $this->put(route('admin.types.fields', 'person'), ['fields' => [['label' => 'X', 'kind' => 'script']]])
        ->assertSessionHasErrors('fields.0.kind');
});

it('lets addons add fields to built-in types', function () {
    NoteTypes::addField('event', 'room', ['label' => 'Raum', 'kind' => 'text']);

    expect(NoteTypes::fields('event'))->toHaveKey('room')
        ->and(NoteTypes::addonFields('event'))->toBe(['room' => ['field' => ['label' => 'Raum', 'kind' => 'text'], 'addon' => null]]);

    // The admin's extra fields come after them and cannot take their key.
    putExtraFields('event', [['key' => 'room', 'label' => 'Raum', 'kind' => 'text']]);
    expect(array_keys(NoteTypes::adminFields('event')))->toBe(['x_raum']);
});

it('tells Claude about extra fields', function () {
    putExtraFields('person', [['label' => 'Spitzname', 'kind' => 'text']]);
    $user = User::factory()->create();
    auth()->setUser($user);

    $instructions = app(NotesServer::class, ['transport' => new FakeTransporter])->createContext()->instructions;

    expect($instructions)->toContain('x_spitzname (Spitzname: Text)');
});

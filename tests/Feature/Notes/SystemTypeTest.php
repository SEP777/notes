<?php

declare(strict_types=1);

use App\Actions\Transfer\ExportNotes;
use App\Actions\Transfer\ImportNotes;
use App\Mcp\Servers\NotesServer;
use App\Mcp\Tools\CreateNote;
use App\Models\Note;
use App\Models\SystemType;
use App\Models\User;
use App\Support\NoteTypes;
use Laravel\Mcp\Server\Transport\FakeTransporter;

/** Step 97: note types the admin makes for all, no or chosen accounts. */
function typesAdmin(): User
{
    $admin = User::factory()->create(['is_admin' => true]);
    test()->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()]);

    return $admin;
}

/** Creates the system type "Kunde" through the admin page. */
function customerType(): SystemType
{
    typesAdmin();
    test()->post(route('admin.types.store'), [
        'label' => 'Kunde',
        'fields' => [
            ['label' => 'Kundennummer', 'kind' => 'text'],
            ['label' => 'Status', 'kind' => 'choice', 'options' => ['Neu', 'Aktiv']],
            ['label' => 'Ansprechpartner', 'kind' => 'note'],
        ],
    ])->assertRedirect(route('admin.types'));

    return SystemType::query()->latest('id')->firstOrFail();
}

function setAccess(SystemType $type, string $access, array $users = []): void
{
    typesAdmin();
    test()->patch(route('admin.types.access', $type), ['access' => $access, 'users' => $users])
        ->assertRedirect(route('admin.types'));
}

it('is closed to non-admins', function () {
    $type = SystemType::query()->create(['label' => 'Kunde', 'fields' => ['a' => ['label' => 'A', 'kind' => 'text']]]);
    $this->actingAs(User::factory()->create())->withSession(['auth.password_confirmed_at' => time()]);

    $this->get(route('admin.types'))->assertForbidden();
    $this->post(route('admin.types.store'), ['label' => 'X', 'fields' => [['label' => 'A', 'kind' => 'text']]])->assertForbidden();
    $this->patch(route('admin.types.update', $type), ['label' => 'X', 'fields' => [['label' => 'A', 'kind' => 'text']]])->assertForbidden();
    $this->patch(route('admin.types.access', $type), ['access' => 'none'])->assertForbidden();
    $this->delete(route('admin.types.destroy', $type))->assertForbidden();
    $this->put(route('admin.types.fields', 'person'), ['fields' => []])->assertForbidden();

    expect($type->fresh()->label)->toBe('Kunde')->and($type->fresh()->access)->toBe('all');
});

it('shows the admin page with system types and built-in types', function () {
    $type = customerType();

    $this->get(route('admin.types'))->assertOk()->assertInertia(fn ($page) => $page
        ->component('admin/Types')
        ->where('systemTypes.0.key', $type->key())
        ->where('systemTypes.0.access', 'all')
        ->where('builtIn.0.key', 'person')
        ->has('builtIn.0.fixed.birthday')
        ->has('accounts'));
});

it('makes a system type that every account can use by default', function () {
    $type = customerType();
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create();

    expect($type->key())->toStartWith('s')
        ->and(array_keys($type->fields))->toBe(['kundennummer', 'status', 'ansprechpartner'])
        ->and(NoteTypes::selectable($user))->toContain($type->key());

    $this->actingAs($user)->patchJson(route('notes.update', $note), [
        'type' => $type->key(),
        'properties' => ['kundennummer' => 'K-17', 'status' => 'Aktiv'],
    ])->assertOk();

    expect($note->fresh()->properties)->toBe(['kundennummer' => 'K-17', 'status' => 'Aktiv'])
        ->and($note->fresh()->properties_text)->toContain('Kundennummer: K-17');
});

it('opens a system type only to the chosen accounts', function () {
    $type = customerType();
    $chosen = User::factory()->create();
    $other = User::factory()->create();
    setAccess($type, 'some', [$chosen->id]);

    expect($type->fresh()->access)->toBe('some')
        ->and($type->users()->pluck('users.id')->all())->toBe([$chosen->id])
        ->and(NoteTypes::selectable($chosen))->toContain($type->key())
        ->and(NoteTypes::selectable($other))->not->toContain($type->key());

    $note = Note::factory()->for($other)->create();
    $this->actingAs($other)->patchJson(route('notes.update', $note), ['type' => $type->key()])
        ->assertJsonValidationErrors('type');

    // Others see neither who may use it nor how it is shared.
    expect(NoteTypes::forUser($other)[$type->key()])->not->toHaveKeys(['users', 'access']);
});

it('keeps the type readable on existing notes when the admin closes it', function () {
    $type = customerType();
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create();
    $note->forceFill(['type' => $type->key(), 'properties' => ['kundennummer' => 'K-1']])->save();

    setAccess($type, 'none');

    expect(NoteTypes::selectable($user))->not->toContain($type->key())
        ->and(NoteTypes::forUser($user))->toHaveKey($type->key());

    // Editing the properties of the existing note still works.
    $this->actingAs($user)->patchJson(route('notes.update', $note), ['properties' => ['kundennummer' => 'K-2']])->assertOk();
    expect($note->fresh()->type)->toBe($type->key())
        ->and($note->fresh()->properties)->toBe(['kundennummer' => 'K-2']);

    // Back to all, the chosen accounts are forgotten.
    setAccess($type, 'all', [$user->id]);
    expect($type->users()->count())->toBe(0)->and(NoteTypes::selectable($user))->toContain($type->key());
});

it('checks the accounts of a shared type', function () {
    $type = customerType();

    $this->patch(route('admin.types.access', $type), ['access' => 'some', 'users' => [999999]])
        ->assertSessionHasErrors('users.0');
    $this->patch(route('admin.types.access', $type), ['access' => 'alle'])
        ->assertSessionHasErrors('access');
});

it('removes a deleted system type from the notes of all accounts', function () {
    $type = customerType();
    $notes = collect([User::factory()->create(), User::factory()->create()])->map(function (User $user) use ($type) {
        $note = Note::factory()->for($user)->create(['body' => '<p>Firma Müller</p>']);
        $note->forceFill(['type' => $type->key(), 'properties' => ['kundennummer' => 'K-1']])->save();

        return $note;
    });

    typesAdmin();
    $this->delete(route('admin.types.destroy', $type))->assertRedirect(route('admin.types'));

    expect(SystemType::count())->toBe(0);
    foreach ($notes as $note) {
        $note->refresh();
        expect($note->type)->toBeNull()->and($note->properties)->toBeNull()->and($note->body_text)->toContain('Firma Müller');
    }
});

it('limits the number of system types', function () {
    foreach (range(1, 50) as $i) {
        SystemType::query()->create(['label' => "Typ {$i}", 'fields' => ['a' => ['label' => 'A', 'kind' => 'text']]]);
    }
    typesAdmin();

    $this->post(route('admin.types.store'), ['label' => 'Zu viel', 'fields' => [['label' => 'A', 'kind' => 'text']]])->assertStatus(422);
});

it('tells Claude about system types and lets only allowed accounts use them', function () {
    $type = customerType();
    $chosen = tap(User::factory()->create()->forceFill(['claude_can_write' => true]))->save();
    $other = tap(User::factory()->create()->forceFill(['claude_can_write' => true]))->save();
    setAccess($type, 'some', [$chosen->id]);

    $instructions = function (User $user): string {
        auth()->setUser($user);

        return app(NotesServer::class, ['transport' => new FakeTransporter])->createContext()->instructions;
    };

    expect($instructions($chosen))->toContain("- {$type->key()} = Kunde: kundennummer (Kundennummer: Text)")
        ->and($instructions($other))->toContain("- {$type->key()} = Kunde (nur lesen, nicht anlegen)");

    NotesServer::actingAs($chosen)->tool(CreateNote::class, ['title' => 'Firma Müller', 'type' => $type->key(), 'properties' => ['kundennummer' => 'K-9']])
        ->assertOk()->assertSee('Kundennummer: K-9');
    NotesServer::actingAs($other)->tool(CreateNote::class, ['title' => 'Firma Meier', 'type' => $type->key()])->assertHasErrors();
});

it('exports system types and finds them again on import', function () {
    $type = customerType();
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create(['custom_title' => 'Firma Müller']);
    $note->forceFill(['type' => $type->key(), 'properties' => ['kundennummer' => 'K-1']])->save();

    $data = json_decode(json_encode(app(ExportNotes::class)->handle($user)), true);
    expect($data['types'])->toBe([['id' => $type->key(), 'label' => 'Kunde', 'fields' => $type->fields]]);

    // Same server: the note gets the same system type, no own type is made.
    $other = User::factory()->create();
    app(ImportNotes::class)->handle($other, $data);
    expect($other->notes()->where('title', 'Firma Müller')->sole()->type)->toBe($type->key())
        ->and($other->noteTypes()->count())->toBe(0);

    // Without the system type (e.g. another server) it becomes an own type.
    $type->delete();
    $third = User::factory()->create();
    app(ImportNotes::class)->handle($third, $data);
    $own = $third->noteTypes()->sole();
    expect($own->label)->toBe('Kunde')
        ->and($third->notes()->where('title', 'Firma Müller')->sole()->type)->toBe($own->key())
        ->and($third->notes()->where('title', 'Firma Müller')->sole()->properties)->toBe(['kundennummer' => 'K-1']);
});

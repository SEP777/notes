<?php

declare(strict_types=1);

use App\Mcp\Servers\NotesServer;
use App\Mcp\Tools\GetNote;
use App\Models\Folder;
use App\Models\Note;
use App\Models\User;
use App\Support\NoteHtml;
use Illuminate\Http\UploadedFile;

it('keeps links to own notes and adds a galaxy string', function () {
    $user = User::factory()->create();
    $target = Note::factory()->for($user)->create(['custom_title' => 'Ölwechsel']);

    $note = Note::factory()->for($user)->create([
        'body' => '<p>Siehe <a data-note="'.$target->id.'" href="javascript:alert(1)" onclick="x()">Ölwechsel</a> heute</p>',
    ]);

    expect($note->body)->toBe('<p>Siehe <a data-note="'.$target->id.'">Ölwechsel</a> heute</p>')
        ->and($note->body_text)->toBe('Siehe Ölwechsel heute')
        ->and($user->galaxyBoard()->links()->where([
            'from_note_id' => min($note->id, $target->id),
            'to_note_id' => max($note->id, $target->id),
        ])->exists())->toBeTrue();
});

it('turns links to foreign or missing notes into plain text', function () {
    $user = User::factory()->create();
    $foreign = Note::factory()->create(['custom_title' => 'Geheim']);

    $note = Note::factory()->for($user)->create([
        'body' => '<p><a data-note="'.$foreign->id.'">Geheim</a> und <a data-note="999999">Weg</a></p>',
    ]);

    expect($note->body)->toBe('<p>Geheim und Weg</p>')
        ->and($user->galaxyBoard()->links()->count())->toBe(0)
        ->and($foreign->user->galaxyBoard()->links()->count())->toBe(0);
});

it('links [[Titel]] when exactly one own note has that title', function () {
    $user = User::factory()->create();
    $motor = Note::factory()->for($user)->create(['custom_title' => 'Motor']);
    Note::factory()->for($user)->count(2)->create(['custom_title' => 'Doppelt']);
    Note::factory()->create(['custom_title' => 'Fremd']);

    $note = Note::factory()->for($user)->create(['body' => '<p>[[motor]], [[Doppelt]], [[Fremd]], [[Gibt es nicht]]</p>']);

    expect($note->body)->toBe('<p><a data-note="'.$motor->id.'">motor</a>, [[Doppelt]], [[Fremd]], [[Gibt es nicht]]</p>');
});

it('shows backlinks and suggests own notes only', function () {
    $user = User::factory()->create();
    $target = Note::factory()->for($user)->create(['custom_title' => 'Rezept Schokokuchen']);
    $source = Note::factory()->for($user)->create(['custom_title' => 'Einkauf', 'body' => '<p>[[Rezept Schokokuchen]]</p>']);
    Note::factory()->create(['custom_title' => 'Rezept fremd']);

    $this->actingAs($user)->get(route('notes.show', $target))
        ->assertInertia(fn ($page) => $page->where('backlinks', [['id' => $source->id, 'title' => 'Einkauf']]));

    $this->actingAs($user)->getJson(route('notes.suggest', ['q' => 'rezept', 'except' => $source->id]))
        ->assertOk()
        ->assertExactJson([['id' => $target->id, 'title' => 'Rezept Schokokuchen']]);
});

it('gives Claude links as [[Titel]] and resolves them when Claude writes', function () {
    $user = User::factory()->create();
    $target = Note::factory()->for($user)->create(['custom_title' => 'Motor']);
    $note = Note::factory()->for($user)->create(['body' => '<p>Siehe <a data-note="'.$target->id.'">Motor</a></p>']);

    NotesServer::actingAs($user)->tool(GetNote::class, ['id' => $note->id])->assertSee('Siehe [[Motor]]');

    // Writing the Markdown back keeps the link.
    $note->body = NoteHtml::fromMarkdown('Siehe [[Motor]]');
    $note->save();
    expect($note->body)->toBe('<p>Siehe <a data-note="'.$target->id.'">Motor</a></p>');
});

it('re-points links when importing an export into another account', function () {
    $user = User::factory()->create();
    $folder = Folder::factory()->for($user)->create();
    $target = Note::factory()->in($folder)->create(['custom_title' => 'Ziel']);
    Note::factory()->in($folder)->create(['custom_title' => 'Quelle', 'body' => '<p>Zu [[Ziel]]</p>']);

    $data = $this->actingAs($user)->get(route('transfer.export'))->streamedContent();
    $other = User::factory()->create();
    $this->actingAs($other)->post(route('transfer.import'), [
        'file' => UploadedFile::fake()->createWithContent('n.json', $data),
    ])->assertSessionHasNoErrors();

    $newTarget = $other->notes()->where('title', 'Ziel')->sole();
    $newSource = $other->notes()->where('title', 'Quelle')->sole();
    expect($newSource->body)->toBe('<p>Zu <a data-note="'.$newTarget->id.'">Ziel</a></p>')
        ->and($other->galaxyBoard()->links()->count())->toBe(1)
        ->and($target->fresh())->not->toBeNull();
});

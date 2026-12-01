<?php

declare(strict_types=1);

use App\Mcp\Servers\NotesServer;
use App\Mcp\Tools\GetNote;
use App\Models\Note;
use App\Models\User;
use App\Support\NoteHtml;

it('keeps checklist lines and nothing else on the paragraph', function () {
    expect(NoteHtml::sanitize('<p data-check="0" class="x" onclick="y()">Milch</p><p data-check="1">Eier</p><p data-check="2">Mehl</p><div data-check="1">Zucker</div>'))
        ->toBe('<p data-check="0">Milch</p><p data-check="1">Eier</p><p>Mehl</p><p>Zucker</p>');
});

it('keeps titles and search text free of boxes', function () {
    $note = Note::factory()->for(User::factory()->create())->create([
        'body' => '<p data-check="0">Milch</p><p data-check="1">Eier</p>',
    ]);

    expect($note->title)->toBe('Milch')->and($note->body_text)->toBe("Milch\nEier");
});

it('gives Claude checklists as Markdown and reads them back', function () {
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create(['body' => '<p>Einkauf</p><p data-check="0">Milch</p><p data-check="1">Eier</p>']);

    NotesServer::actingAs($user)->tool(GetNote::class, ['id' => $note->id])
        ->assertSee("Einkauf\n- [ ] Milch\n- [x] Eier");

    expect(NoteHtml::fromMarkdown("Einkauf\n- [ ] Milch\n* [X] Eier\n-[ ] kein Punkt"))
        ->toBe('<p>Einkauf</p><p data-check="0">Milch</p><p data-check="1">Eier</p><p>-[ ] kein Punkt</p>');
});

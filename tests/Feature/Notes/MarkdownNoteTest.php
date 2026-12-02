<?php

declare(strict_types=1);

use App\Actions\Transfer\ExportNotes;
use App\Mcp\Servers\NotesServer;
use App\Mcp\Tools\CreateNote;
use App\Mcp\Tools\GetNote;
use App\Mcp\Tools\UpdateNote;
use App\Models\Note;
use App\Models\User;
use App\Support\NoteHtml;
use Illuminate\Http\UploadedFile;

function markdownNote(User $user, string $source): Note
{
    $note = new Note(['body' => NoteHtml::fromPlainText($source), 'markdown' => true]);
    $note->user_id = $user->id;
    $note->save();

    return $note;
}

it('switches a note to Markdown and back', function () {
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create(['body' => '<p># Titel</p>']);

    $this->actingAs($user)->patch(route('notes.update', $note), ['markdown' => true])->assertRedirect();
    expect($note->fresh()->markdown)->toBeTrue();

    $this->actingAs($user)->get(route('notes.show', $note))
        ->assertInertia(fn ($page) => $page->where('note.markdown', true)
            ->where('note.markdown_html', fn (string $html) => str_contains($html, '<h1>Titel</h1>')));

    $this->actingAs($user)->patch(route('notes.update', $note), ['markdown' => false]);
    $this->actingAs($user)->get(route('notes.show', $note))
        ->assertInertia(fn ($page) => $page->where('note.markdown', false)->where('note.markdown_html', null));
});

it('renders Markdown safely: tables, task lists, no raw HTML, no javascript links', function () {
    $user = User::factory()->create();
    $target = Note::factory()->for($user)->create(['custom_title' => 'Ziel']);
    $note = markdownNote($user, implode("\n", [
        '## Teile', '', '| Teil | Preis |', '| --- | --- |', '| Vergaser | 80 € |', '',
        '- [x] bestellt', '- [ ] eingebaut', '',
        '<script>alert(1)</script>', '[böse](javascript:alert(1))', 'Siehe [[Ziel]]',
    ]));

    $this->actingAs($user)->get(route('notes.show', $note))
        ->assertInertia(fn ($page) => $page->where('note.markdown_html', function (string $html) use ($target) {
            expect($html)->toContain('<h2>Teile</h2>')
                ->toContain('<td>Vergaser</td>')
                ->toContain('type="checkbox"')
                ->not->toContain('<script>')
                ->toContain('&lt;script&gt;')
                ->not->toContain('javascript:')
                ->toContain('data-note="'.$target->id.'"');

            return true;
        }));
});

it('exports one note as md, txt and json – only own notes', function () {
    $user = User::factory()->create();
    $plain = Note::factory()->for($user)->create(['custom_title' => 'Ölwechsel', 'body' => '<p><strong>5W-40</strong></p><p data-check="1">Filter</p>']);
    $md = markdownNote($user, "# Plan\n\n- eins");
    expect($md->title)->toBe('Plan');

    $this->actingAs($user)->get(route('transfer.note', [$plain, 'md']))
        ->assertOk()->assertDownload('olwechsel.md')
        ->assertStreamedContent("# Ölwechsel\n\n**5W-40**\n- [x] Filter");
    $this->actingAs($user)->get(route('transfer.note', [$plain, 'txt']))
        ->assertOk()->assertDownload('olwechsel.txt')
        ->assertStreamedContent("Ölwechsel\n\n5W-40\nFilter");
    $this->actingAs($user)->get(route('transfer.note', [$md, 'md']))
        ->assertStreamedContent("# Plan\n\n- eins");

    $json = json_decode($this->actingAs($user)->get(route('transfer.note', [$md, 'json']))->assertOk()->streamedContent(), true);
    expect($json['format'])->toBe('sep7-notes')->and($json['version'])->toBe(6)
        ->and($json['notes'])->toHaveCount(1)
        ->and($json['notes'][0]['markdown'])->toBeTrue();

    $this->actingAs(User::factory()->create())->get(route('transfer.note', [$plain, 'md']))->assertForbidden();
    $this->actingAs($user)->get('/notes/'.$plain->id.'/export/pdf')->assertNotFound();
});

it('imports a single-note export with its Markdown flag', function () {
    $user = User::factory()->create();
    $data = app(ExportNotes::class)->note(markdownNote($user, "# Plan\n\n| a |\n| - |"));
    $other = User::factory()->create();

    $this->actingAs($other)->post(route('transfer.import'), [
        'file' => UploadedFile::fake()->createWithContent('n.json', json_encode($data)),
    ])->assertRedirect();

    $copy = Note::where('user_id', $other->id)->sole();
    expect($copy->markdown)->toBeTrue()->and($copy->body_text)->toContain('# Plan');
});

it('lets Claude write Markdown notes literally and tells it which notes are Markdown', function () {
    $user = User::factory()->create()->forceFill(['claude_can_write' => true]);
    $user->save();

    NotesServer::actingAs($user)->tool(CreateNote::class, ['text' => "# Plan\n**fett**", 'markdown' => true])->assertOk();
    $note = Note::where('user_id', $user->id)->where('markdown', true)->sole();
    expect($note->body)->toBe('<p># Plan</p><p>**fett**</p>');

    NotesServer::actingAs($user)->tool(GetNote::class, ['id' => $note->id])
        ->assertSee('Markdown-Notiz: ja')->assertSee('# Plan');

    NotesServer::actingAs($user)->tool(UpdateNote::class, ['id' => $note->id, 'append' => '## Mehr'])->assertOk();
    expect($note->fresh()->body)->toEndWith('<p>## Mehr</p>');

    NotesServer::actingAs($user)->tool(UpdateNote::class, ['id' => $note->id, 'markdown' => false])->assertOk();
    expect($note->fresh()->markdown)->toBeFalse();
});

it('shows Markdown notes rendered in the galaxy panel', function () {
    $user = User::factory()->create();
    $note = markdownNote($user, '## Hallo');

    $this->actingAs($user)->getJson(route('galaxy.note', $note))
        ->assertOk()->assertJsonPath('markdown', true)
        ->assertJsonPath('html', fn (string $html) => str_contains($html, '<h2>Hallo</h2>'));
});

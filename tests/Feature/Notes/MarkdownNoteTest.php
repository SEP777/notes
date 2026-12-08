<?php

declare(strict_types=1);

use App\Mcp\Servers\NotesServer;
use App\Mcp\Tools\CreateNote;
use App\Mcp\Tools\GetNote;
use App\Mcp\Tools\UpdateNote;
use App\Models\Note;
use App\Models\User;
use App\Support\NoteHtml;
use Illuminate\Http\UploadedFile;

/** Step 82: Markdown is a block inside the note, no longer a switch for the whole note. */
function noteWithBlock(User $user, string $source, string $before = '<p>Vorher</p>'): Note
{
    $note = new Note(['body' => $before.NoteHtml::markdownBlock($source)]);
    $note->user_id = $user->id;
    $note->save();

    return $note->refresh();
}

it('keeps the source of a block, escaped, with nothing but note links inside', function () {
    $html = NoteHtml::sanitize('<p>A</p><pre data-markdown="1" onclick="x"># Plan'."\n".'&lt;b&gt;fett&lt;/b&gt; <b>weg</b> <a data-note="5" href="javascript:x">Ziel</a> <script>alert(1)</script></pre>');

    expect($html)->toBe('<p>A</p><pre data-markdown="1"># Plan'."\n".'&lt;b&gt;fett&lt;/b&gt; weg <a data-note="5">Ziel</a> alert(1)</pre>')
        ->and(NoteHtml::toPlainText($html))->toBe("A\n# Plan\n<b>fett</b> weg Ziel alert(1)")
        ->and(NoteHtml::toMarkdown($html))->toBe("A\n:::markdown\n# Plan\n<b>fett</b> weg [[Ziel]] alert(1)\n:::")
        ->and(NoteHtml::toMarkdown($html, fences: false))->toBe("A\n# Plan\n<b>fett</b> weg [[Ziel]] alert(1)");

    // A plain <pre> from pasted HTML stays a paragraph.
    expect(NoteHtml::sanitize('<pre>Code</pre>'))->toBe('<p>Code</p>');
});

it('reads blocks back from Claude\'s text', function () {
    $html = NoteHtml::fromMarkdown("**Fett**\n:::markdown\n| a | b |\n| - | - |\n:::\nDanach");

    expect($html)->toBe('<p><strong>Fett</strong></p><pre data-markdown="1">| a | b |'."\n".'| - | - |</pre><p>Danach</p>')
        ->and(NoteHtml::fromMarkdown(NoteHtml::toMarkdown($html)))->toBe($html);
});

it('links [[Titel]] in a block and renders it safely in the galaxy panel and on boards', function () {
    $user = User::factory()->create();
    $target = Note::factory()->for($user)->create(['custom_title' => 'Ziel']);
    $note = noteWithBlock($user, implode("\n", [
        '## Teile', '', '| Teil | Preis |', '| --- | --- |', '| Vergaser | 80 € |', '',
        '- [x] bestellt', '', '<script>alert(1)</script>', '[böse](javascript:alert(1))', 'Siehe [[Ziel]]',
    ]));

    expect($note->body)->toContain('<a data-note="'.$target->id.'">Ziel</a>');

    $this->actingAs($user)->getJson(route('galaxy.note', $note))->assertOk()
        ->assertJsonPath('html', function (string $html) use ($target) {
            expect($html)->toStartWith('<p>Vorher</p><div class="note-markdown"')
                ->toContain('<h2>Teile</h2>')->toContain('<td>Vergaser</td>')->toContain('type="checkbox"')
                ->not->toContain('<script>')->toContain('&lt;script&gt;')
                ->not->toContain('javascript:')
                ->toContain('data-note="'.$target->id.'"');

            return true;
        });

    $board = $user->galaxyBoard();
    $this->actingAs($user)->get(route('boards.show', $board))
        ->assertInertia(fn ($page) => $page->where('notes', fn ($cards) => collect($cards)->contains(fn ($c) => str_contains($c['html'], '<h2>Teile</h2>'))));
});

it('renders a block for the editor, linking only own notes', function () {
    $user = User::factory()->create();
    $own = Note::factory()->for($user)->create(['custom_title' => 'Meins']);
    Note::factory()->for(User::factory()->create())->create(['custom_title' => 'Fremd']);

    $this->actingAs($user)->postJson(route('markdown-preview'), ['source' => "# Hallo\n[[Meins]] [[Fremd]]"])
        ->assertOk()
        ->assertJsonPath('html', fn (string $html) => str_contains($html, '<h1>Hallo</h1>')
            && str_contains($html, 'data-note="'.$own->id.'"') && str_contains($html, '[[Fremd]]'));

    auth()->logout();
    $this->postJson(route('markdown-preview'), ['source' => '# x'])->assertUnauthorized();
});

it('takes "# Titel" as title without the hashes', function () {
    $note = noteWithBlock(User::factory()->create(), "# Plan\n\n- eins", before: '');

    expect($note->title)->toBe('Plan');
});

it('exports blocks as Markdown source and as importable JSON', function () {
    $user = User::factory()->create();
    $note = noteWithBlock($user, "# Plan\n\n- eins");
    $note->update(['custom_title' => 'Ölwechsel']);

    $this->actingAs($user)->get(route('transfer.note', [$note, 'md']))
        ->assertOk()->assertDownload('olwechsel.md')
        ->assertStreamedContent("# Ölwechsel\n\nVorher\n# Plan\n\n- eins");

    $json = json_decode($this->actingAs($user)->get(route('transfer.note', [$note, 'json']))->streamedContent(), true);
    expect($json['version'])->toBe(10)
        ->and($json['notes'][0])->not->toHaveKey('markdown')
        ->and($json['notes'][0]['body'])->toContain('<pre data-markdown="1"># Plan');
});

it('imports old Markdown notes as one block, links included', function () {
    $user = User::factory()->create();
    $data = ['format' => 'sep7-notes', 'version' => 8, 'notes' => [
        ['id' => 'n1', 'title' => 'Ziel', 'body' => '<p>Text</p>'],
        ['id' => 'n2', 'body' => '<p># Plan</p><p>Siehe <a data-note="1">Ziel</a></p><p>**fett**</p>', 'markdown' => true],
    ]];

    $this->actingAs($user)->post(route('transfer.import'), [
        'file' => UploadedFile::fake()->createWithContent('n.json', json_encode($data)),
    ])->assertSessionHasNoErrors();

    $target = $user->notes()->where('custom_title', 'Ziel')->sole();
    $copy = $user->notes()->whereNull('custom_title')->sole();
    expect($copy->body)->toBe('<pre data-markdown="1"># Plan'."\n".'Siehe <a data-note="'.$target->id.'">Ziel</a>'."\n".'**fett**</pre>')
        ->and($copy->title)->toBe('Plan');
});

it('lets Claude write Markdown blocks', function () {
    $user = User::factory()->create()->forceFill(['claude_can_write' => true]);
    $user->save();

    NotesServer::actingAs($user)->tool(CreateNote::class, ['text' => "# Plan\n**fett**", 'markdown' => true])->assertOk();
    $note = Note::where('user_id', $user->id)->where('title', 'Plan')->sole();
    expect($note->body)->toBe('<pre data-markdown="1"># Plan'."\n".'**fett**</pre>');

    NotesServer::actingAs($user)->tool(GetNote::class, ['id' => $note->id])
        ->assertSee(":::markdown\n# Plan");

    NotesServer::actingAs($user)->tool(UpdateNote::class, ['id' => $note->id, 'append' => "Normal\n:::markdown\n## Mehr\n:::"])->assertOk();
    expect($note->fresh()->body)->toEndWith('<p>Normal</p><pre data-markdown="1">## Mehr</pre>');
});

<?php

declare(strict_types=1);

use App\Mcp\Servers\NotesServer;
use App\Mcp\Tools\AttachFile;
use App\Models\Attachment;
use App\Models\Note;
use App\Models\User;
use App\Support\LinkPreview;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

const TINY_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

beforeEach(fn () => Storage::fake('local'));

function attacher(): User
{
    return User::factory()->create()->forceFill(['claude_can_write' => true]);
}

it('needs the write permission', function () {
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create();

    NotesServer::actingAs($user)->tool(AttachFile::class, ['note_id' => $note->id, 'name' => 'a.txt', 'text' => 'x'])
        ->assertHasErrors(['Ändern ist für Claude in Notes ausgeschaltet']);
    expect(Attachment::count())->toBe(0);
});

it('puts an image from base64 into the note', function () {
    $user = attacher();
    $note = Note::factory()->for($user)->create(['body' => '<p>Auto</p>']);

    NotesServer::actingAs($user)->tool(AttachFile::class, ['note_id' => $note->id, 'name' => 'Foto.png', 'base64' => TINY_PNG])
        ->assertOk()->assertSee('Foto.png');

    $attachment = Attachment::sole();
    expect($attachment->user_id)->toBe($user->id)
        ->and($attachment->note_id)->toBe($note->id)
        ->and($attachment->mime)->toBe('image/png')
        ->and($note->fresh()->body)->toBe('<p>Auto</p><figure data-file="'.$attachment->id.'" data-name="Foto.png"></figure>');
    Storage::disk('local')->assertExists($attachment->path);
});

it('writes text files and checks the content of images', function () {
    $user = attacher();
    $note = Note::factory()->for($user)->create();

    NotesServer::actingAs($user)->tool(AttachFile::class, ['note_id' => $note->id, 'name' => 'Liste.csv', 'text' => "a;b\n1;2"])->assertOk();
    NotesServer::actingAs($user)->tool(AttachFile::class, ['note_id' => $note->id, 'name' => 'fake.pdf', 'base64' => base64_encode('kein pdf')])
        ->assertHasErrors(['passt nicht zu ihrer Endung']);
    NotesServer::actingAs($user)->tool(AttachFile::class, ['note_id' => $note->id, 'name' => 'x.html', 'text' => '<script>'])
        ->assertHasErrors();
    NotesServer::actingAs($user)->tool(AttachFile::class, ['note_id' => $note->id, 'name' => 'x.txt', 'text' => 'a', 'base64' => 'YQ=='])
        ->assertHasErrors(['Genau eine Quelle']);

    expect(Attachment::pluck('name')->all())->toBe(['Liste.csv']);
});

it('never touches notes of others', function () {
    $user = attacher();
    $foreign = Note::factory()->create(['body' => '<p>Fremd</p>']);

    NotesServer::actingAs($user)->tool(AttachFile::class, ['note_id' => $foreign->id, 'name' => 'a.txt', 'text' => 'x'])
        ->assertHasErrors(['gibt es nicht']);
    expect(Attachment::count())->toBe(0)->and($foreign->fresh()->body)->toBe('<p>Fremd</p>');
});

it('downloads public links only', function () {
    app()->instance(LinkPreview::class, new LinkPreview(fn (string $host) => ['example.org' => ['93.184.215.14']][$host] ?? []));
    Http::fake(['example.org/*' => Http::response(base64_decode(TINY_PNG), 200, ['Content-Type' => 'image/png'])]);
    $user = attacher();
    $note = Note::factory()->for($user)->create();

    NotesServer::actingAs($user)->tool(AttachFile::class, ['note_id' => $note->id, 'url' => 'https://example.org/bilder/Motor%20Foto.png'])
        ->assertOk();
    NotesServer::actingAs($user)->tool(AttachFile::class, ['note_id' => $note->id, 'url' => 'http://127.0.0.1/geheim.pdf', 'name' => 'g.pdf'])
        ->assertHasErrors(['ließ sich nicht laden']);

    expect(Attachment::sole()->name)->toBe('Motor Foto.png');
    Http::assertSentCount(1);
});

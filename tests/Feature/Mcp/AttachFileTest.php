<?php

declare(strict_types=1);

use App\Http\Controllers\Notes\UploadLinkController;
use App\Mcp\Servers\NotesServer;
use App\Mcp\Tools\AttachFile;
use App\Models\Attachment;
use App\Models\Note;
use App\Models\User;
use App\Support\LinkPreview;
use Illuminate\Http\UploadedFile;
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
        ->assertHasErrors(['Höchstens eine Quelle']);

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

it('gives a one-time upload link for files Claude cannot send', function () {
    $user = attacher();
    $note = Note::factory()->for($user)->create(['body' => '<p>CV</p>']);

    NotesServer::actingAs($user)->tool(AttachFile::class, ['note_id' => $note->id])
        ->assertOk()->assertSee(['/hochladen/'.$note->id.'?', 'curl']);
    $url = UploadLinkController::make($note);
    $curl = ['Accept' => '*/*'];
    $png = UploadedFile::fake()->createWithContent('Lebenslauf.png', base64_decode(TINY_PNG));

    // GET only shows the form.
    $this->get($url)->assertOk()->assertInertia(fn ($page) => $page->component('auth/UploadFile')->where('used', false));
    expect(Attachment::count())->toBe(0);

    // Like curl: no session, no CSRF token.
    $this->withHeaders($curl)->post($url, ['file' => $png])->assertStatus(201)->assertSee('Gespeichert');
    expect(Attachment::sole()->note_id)->toBe($note->id)
        ->and($note->fresh()->body)->toContain('data-name="Lebenslauf.png"');

    // Used once only; a changed link is refused.
    $this->withHeaders($curl)->post($url, ['file' => $png])->assertStatus(410);
    $this->withHeaders($curl)->post(str_replace('hochladen/'.$note->id, 'hochladen/'.($note->id + 1), $url), ['file' => $png])->assertForbidden();
    expect(Attachment::count())->toBe(1);
});

it('gives the link back after a failed upload', function () {
    $user = attacher();
    $note = Note::factory()->for($user)->create();
    $url = UploadLinkController::make($note);

    $this->withHeaders(['Accept' => '*/*'])->post($url, ['file' => UploadedFile::fake()->createWithContent('x.pdf', 'kein pdf')])
        ->assertStatus(422)->assertSee('passt nicht');
    // In the browser: back to the form with the message, then home to the note.
    $this->withHeaders(['Accept' => 'text/html'])->post($url, ['file' => UploadedFile::fake()->createWithContent('x.pdf', 'kein pdf')])
        ->assertSessionHasErrors('file');
    $this->post($url, ['file' => UploadedFile::fake()->createWithContent('a.txt', 'Hallo')])->assertRedirect(route('notes.show', $note));
});

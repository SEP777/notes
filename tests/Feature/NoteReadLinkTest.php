<?php

declare(strict_types=1);

use App\Models\Note;
use App\Models\User;
use App\Support\ReadAudio;
use Illuminate\Support\Facades\Storage;

/** Read-aloud link: a secret address that returns one note as plain text. */
function makeReadLink(User $user, Note $note): string
{
    return test()->actingAs($user)->postJson(route('notes.read-link', $note))->assertOk()->json('url');
}

it('serves the note as plain text without login, only the hash is stored', function () {
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create(['body' => '<p>Guten Morgen, <strong>Schlafmütze</strong></p><p>- Sport</p>']);

    $url = makeReadLink($user, $note);
    auth()->logout();

    $response = test()->get($url)->assertOk()->assertHeader('content-type', 'text/plain; charset=utf-8');
    expect($response->getContent())->toContain('Guten Morgen, Schlafmütze')->not->toContain('<strong>')
        ->and($note->fresh()->read_token)->toHaveLength(64)->not->toContain(basename($url, '.txt'))
        ->and($note->fresh()->toArray())->not->toHaveKey('read_token');
});

it('keeps updated_at, so ?heute=1 only answers for a note changed today', function () {
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create(['body' => '<p>Briefing</p>']);
    $note->forceFill(['updated_at' => now()->subDays(2)])->saveQuietly();

    $url = makeReadLink($user, $note);
    expect($note->fresh()->updated_at->isToday())->toBeFalse();

    auth()->logout();
    expect(test()->get($url.'?heute=1')->assertOk()->getContent())->toContain('Heute gibt es noch keine neue Fassung')->not->toContain('Briefing</p>');

    $note->update(['body' => '<p>Neues Briefing</p>']);
    expect(test()->get($url.'?heute=1')->getContent())->toContain('Neues Briefing');
});

it('ends the old address with a new one or on request', function () {
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create();

    $old = makeReadLink($user, $note);
    $new = makeReadLink($user, $note);
    test()->get($old)->assertNotFound();
    test()->get($new)->assertOk();

    test()->actingAs($user)->deleteJson(route('notes.read-link.end', $note))->assertOk();
    test()->get($new)->assertNotFound();
    expect($note->fresh()->read_token_at)->toBeNull();
});

it('refuses foreign notes and unknown tokens', function () {
    $note = Note::factory()->for(User::factory()->create())->create();
    $other = User::factory()->create();

    test()->actingAs($other)->postJson(route('notes.read-link', $note))->assertForbidden();
    test()->actingAs($other)->deleteJson(route('notes.read-link.end', $note))->assertForbidden();
    test()->get(route('notes.read', ['token' => str_repeat('a', 40), 'format' => 'txt']))->assertNotFound();
    test()->get(route('notes.read', ['token' => 'kurz', 'format' => 'txt']))->assertNotFound();
    expect($note->fresh()->read_token)->toBeNull();
});

it('serves the audio version only while it matches the current text', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create(['body' => '<p>Briefing</p>']);
    $wav = str_replace('.txt', '.wav', makeReadLink($user, $note));
    auth()->logout();

    test()->get($wav)->assertNotFound();

    ReadAudio::put($note, 'RIFF-Audio');
    test()->get($wav)->assertOk()->assertHeader('content-type', 'audio/wav');

    $this->travel(5)->seconds();
    $note->update(['body' => '<p>Neuer Text</p>']);
    test()->get($wav)->assertNotFound();

    ReadAudio::put($note, 'RIFF-Audio');
    $note->delete();
    expect(Storage::disk('local')->exists(ReadAudio::path($note)))->toBeFalse();
});

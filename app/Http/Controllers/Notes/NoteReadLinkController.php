<?php

namespace App\Http\Controllers\Notes;

use App\Http\Controllers\Controller;
use App\Models\Note;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Read-aloud link: a secret address that returns one note as plain text, so a
 * phone automation (MacroDroid, Kurzbefehle) can speak it – e.g. a morning
 * briefing Claude rewrites daily. Like the calendar subscription, only the
 * SHA-256 of the token is stored; the address is shown once, a new one ends the old.
 */
class NoteReadLinkController extends Controller
{
    /** No login, the token is the key. `?heute=1`: only if the note was changed today. */
    public function show(Request $request, string $token): Response
    {
        $note = strlen($token) === 40
            ? Note::query()->where('read_token', hash('sha256', $token))->first()
            : null;
        abort_if($note === null, 404);

        $today = $note->updated_at?->timezone('Europe/Berlin')->isSameDay(now('Europe/Berlin'));
        $text = $request->boolean('heute') && ! $today
            ? 'Heute gibt es noch keine neue Fassung von „'.$note->title.'“.'
            : $note->body_text;

        return response($text, 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Cache-Control' => 'private, no-cache',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    /** New secret address (the old one stops working). */
    public function store(Note $note): JsonResponse
    {
        Gate::authorize('update', $note);
        $token = Str::random(40);
        $this->keep($note, hash('sha256', $token), now());

        return response()->json(['url' => route('notes.read', ['token' => $token])]);
    }

    /** End the link: the address stops working. */
    public function destroy(Note $note): JsonResponse
    {
        Gate::authorize('update', $note);
        $this->keep($note, null, null);

        return response()->json(['ended' => true]);
    }

    /** Without touching updated_at: `?heute=1` must still mean "the text changed today". */
    private function keep(Note $note, ?string $hash, ?CarbonInterface $at): void
    {
        $note->timestamps = false;
        $note->forceFill(['read_token' => $hash, 'read_token_at' => $at])->saveQuietly();
    }
}

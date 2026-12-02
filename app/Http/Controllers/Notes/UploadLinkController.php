<?php

namespace App\Http\Controllers\Notes;

use App\Actions\Notes\StoreAttachment;
use App\Actions\Remote\RemoteControl;
use App\Http\Controllers\Controller;
use App\Models\Note;
use App\Support\NoteHtml;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * One-time upload link for one note (made by Claude's attach-file): Claude
 * can send a file there with curl from its sandbox, or the person opens the
 * link and picks the file. The signature is the permission – valid 30
 * minutes, used once, only for that note. GET never stores anything.
 */
class UploadLinkController extends Controller
{
    public const MINUTES = 30;

    public static function make(Note $note): string
    {
        return URL::temporarySignedRoute('upload-link', now()->addMinutes(self::MINUTES), [
            'note' => $note->id,
            'nonce' => Str::random(32),
        ]);
    }

    public function show(Request $request, Note $note): InertiaResponse
    {
        return Inertia::render('auth/UploadFile', [
            'noteTitle' => $note->title,
            'action' => $request->fullUrl(),
            'used' => Cache::has($this->key($request)),
        ]);
    }

    public function store(Request $request, Note $note, StoreAttachment $store): Response|RedirectResponse
    {
        $html = str_contains((string) $request->header('Accept'), 'text/html');
        $fail = fn (string $message, int $status) => $html
            ? back()->withErrors(['file' => $message])
            : response($message."\n", $status)->header('Content-Type', 'text/plain; charset=utf-8');

        // Atomic: the first upload takes the link, a failed one gives it back.
        if (! Cache::add($this->key($request), true, now()->addMinutes(self::MINUTES + 1))) {
            return $fail('Dieser Link wurde schon benutzt. Bitte Claude um einen neuen.', 410);
        }
        try {
            $request->validate(['file' => ['required', 'file']], [], ['file' => 'Datei']);
            $upload = $request->file('file');
            $attachment = $store->handle($note->user, $note, $upload->getClientOriginalName(), (string) $upload->getRealPath());
        } catch (ValidationException $e) {
            Cache::forget($this->key($request));

            return $fail((string) (collect($e->errors())->flatten()->first() ?? 'Die Datei geht nicht.'), 422);
        }

        $note->body .= NoteHtml::figure($attachment->id, $attachment->name);
        $note->save();
        app(RemoteControl::class)->send($note->user, 'changed', 'note', $note->id);

        return $html
            ? redirect()->route('notes.show', $note)
            : response("Gespeichert: {$attachment->name} liegt jetzt unten in der Notiz „{$note->title}“.\n", 201)
                ->header('Content-Type', 'text/plain; charset=utf-8');
    }

    private function key(Request $request): string
    {
        return 'upload-link:'.$request->query('nonce');
    }
}

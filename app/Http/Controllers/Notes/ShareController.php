<?php

namespace App\Http\Controllers\Notes;

use App\Http\Controllers\Controller;
use App\Models\Note;
use App\Support\NoteHtml;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Teilen an Notes": target of the Android share menu (PWA share_target)
 * and of the app shortcut "Schnellnotiz". Shows what was shared; saving
 * needs one tap, so a link alone can never create notes.
 */
class ShareController extends Controller
{
    public function show(Request $request): Response
    {
        $text = trim((string) $request->query('text', ''));
        $url = trim((string) $request->query('url', ''));
        // Many apps put the link into "text" already.
        if ($url !== '' && ! str_contains($text, $url)) {
            $text = trim($text."\n".$url);
        }

        return Inertia::render('share/Index', [
            'title' => mb_substr(trim((string) $request->query('title', '')), 0, 255),
            'text' => mb_substr($text, 0, 50000),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'text' => ['nullable', 'string', 'max:50000', 'required_without:title'],
        ]);

        $note = new Note([
            'custom_title' => Note::cleanTitle($data['title'] ?? null),
            // Shared text is plain text, even if it contains "<…>".
            'body' => NoteHtml::fromPlainText($data['text'] ?? ''),
            'folder_id' => $request->user()->inbox()->id,
        ]);
        $note->user_id = $request->user()->id;
        $note->save();

        return to_route('notes.show', $note);
    }
}

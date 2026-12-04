<?php

namespace App\Http\Controllers\Notes;

use App\Http\Controllers\Controller;
use App\Models\Note;
use App\Support\NoteHtml;
use App\Support\NoteLinks;
use App\Support\NoteMarkdown;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Rendered view of a Markdown block in the editor ([[Titel]] linked to own notes only). */
class MarkdownPreviewController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $source = (string) $request->validate([
            'source' => ['present', 'nullable', 'string', 'max:100000'],
        ])['source'];

        // An unsaved note of this account, only to link [[Titel]] like saving would.
        $note = new Note(['body' => NoteHtml::markdownBlock($source)]);
        $note->user_id = (int) $request->user()?->id;
        NoteLinks::prepare($note);
        preg_match('#<pre data-markdown="1">(.*)</pre>#s', $note->body, $m);

        return response()->json(['html' => NoteMarkdown::render($m[1] ?? '')]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\BoardLink;
use App\Models\Folder;
use App\Models\Note;
use App\Support\NoteMarkdown;
use App\Support\NoteTypes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Galaxie": all folders and notes of the account as a 3D star map.
 * Only what the view needs – titles, short excerpts, structure, links.
 */
class GalaxyController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $folders = $user->folders()->orderBy('name')->get(['id', 'name', 'parent_id', 'color', 'created_at'])
            ->map(fn (Folder $folder) => [
                'id' => $folder->id,
                'name' => $folder->name,
                'parent_id' => $folder->parent_id,
                'color' => $folder->color,
                'created_at' => $folder->created_at?->toIso8601String(),
            ]);

        $notes = $user->notes()->orderBy('id')->get(['id', 'title', 'custom_title', 'folder_id', 'body_text', 'pinned', 'type', 'created_at', 'updated_at'])
            ->map(fn (Note $note) => [
                'id' => $note->id,
                'title' => $note->title,
                'folder_id' => $note->folder_id,
                'excerpt' => $note->excerpt(120),
                'pinned' => $note->pinned,
                'type_label' => $note->type !== null ? (NoteTypes::TYPES[$note->type]['label'] ?? null) : null,
                'created_at' => $note->created_at?->toIso8601String(),
                'updated_at' => $note->updated_at?->toIso8601String(),
            ]);

        // Every string of every pinboard, once per pair of notes; the third
        // value says whether it is on the galaxy board (violet) or not (red).
        $galaxyBoardId = $user->galaxyBoard()->id;
        $links = BoardLink::query()
            ->whereIn('board_id', $user->boards()->select('id'))
            ->get(['board_id', 'from_note_id', 'to_note_id'])
            ->groupBy(fn (BoardLink $link) => $link->from_note_id.'-'.$link->to_note_id)
            ->map(fn ($pair) => [
                $pair->first()->from_note_id,
                $pair->first()->to_note_id,
                $pair->contains('board_id', $galaxyBoardId),
            ])
            ->values();

        return Inertia::render('galaxy/Index', [
            'folders' => $folders,
            'notes' => $notes,
            'links' => $links,
            'speed' => $user->galaxy_speed,
        ]);
    }

    /** Tempo of the orbits, saved with the account. */
    public function speed(Request $request): HttpResponse
    {
        $data = $request->validate(['speed' => ['required', 'numeric', 'in:0.5,1,2,5,10']]);
        $request->user()->forceFill(['galaxy_speed' => (float) $data['speed']])->save();

        return response()->noContent();
    }

    /** Full text of one note for the side panel (desktop). */
    public function note(Note $note): JsonResponse
    {
        Gate::authorize('view', $note);

        return response()->json([
            'id' => $note->id,
            'html' => $note->markdown ? NoteMarkdown::render($note) : $note->body,
            'markdown' => $note->markdown,
        ]);
    }
}

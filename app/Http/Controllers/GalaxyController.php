<?php

namespace App\Http\Controllers;

use App\Models\Board;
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
                'type' => $note->type,
                'type_label' => NoteTypes::label($note->type),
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

        // ?ansicht=galaxie|karte (links from folders, the map) picks the view and keeps it.
        $asked = ['galaxie' => 'galaxy', 'karte' => 'map'][(string) $request->query('ansicht')] ?? null;
        if ($asked !== null && $asked !== $user->galaxy_view) {
            $user->forceFill(['galaxy_view' => $asked])->save();
        }

        return Inertia::render('galaxy/Index', [
            'folders' => $folders,
            'notes' => $notes,
            'links' => $links,
            // Pinboards: only the star map shows them.
            'boards' => $user->boards()->orderBy('name')->get(['id', 'name', 'folder_id', 'is_galaxy'])
                ->map(fn (Board $board) => ['id' => $board->id, 'name' => $board->name, 'folder_id' => $board->folder_id, 'is_galaxy' => $board->is_galaxy]),
            'speed' => $user->galaxy_speed,
            'view' => $user->galaxy_view,
        ]);
    }

    /** The view used last (3D galaxy or 2D star map) becomes the one opened next time. */
    public function view(Request $request): HttpResponse
    {
        $data = $request->validate(['view' => ['required', 'in:galaxy,map']]);
        $request->user()->forceFill(['galaxy_view' => $data['view']])->save();

        return response()->noContent();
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
            'html' => NoteMarkdown::expand($note->body),
        ]);
    }
}

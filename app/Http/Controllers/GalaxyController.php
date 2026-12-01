<?php

namespace App\Http\Controllers;

use App\Models\BoardLink;
use App\Models\Folder;
use App\Models\Note;
use Illuminate\Http\Request;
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

        $notes = $user->notes()->orderBy('id')->get(['id', 'title', 'folder_id', 'body_text', 'pinned', 'created_at', 'updated_at'])
            ->map(fn (Note $note) => [
                'id' => $note->id,
                'title' => $note->title,
                'folder_id' => $note->folder_id,
                'excerpt' => $note->excerpt(120),
                'pinned' => $note->pinned,
                'created_at' => $note->created_at?->toIso8601String(),
                'updated_at' => $note->updated_at?->toIso8601String(),
            ]);

        // Every string of every pinboard, once per pair of notes.
        $links = BoardLink::query()
            ->whereIn('board_id', $user->boards()->select('id'))
            ->get(['from_note_id', 'to_note_id'])
            ->map(fn (BoardLink $link) => [$link->from_note_id, $link->to_note_id])
            ->unique(fn (array $pair) => $pair[0].'-'.$pair[1])
            ->values();

        return Inertia::render('galaxy/Index', [
            'folders' => $folders,
            'notes' => $notes,
            'links' => $links,
        ]);
    }
}

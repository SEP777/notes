<?php

namespace App\Http\Controllers\Boards;

use App\Http\Controllers\Controller;
use App\Http\Requests\Boards\BoardRequest;
use App\Models\Board;
use App\Models\BoardLink;
use App\Models\BoardNote;
use App\Models\Folder;
use App\Models\Note;
use App\Support\NoteMarkdown;
use App\Support\RecentItems;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BoardController extends Controller
{
    /** Default card size and spacing for notes that have no place yet. */
    private const CARD_WIDTH = 280;

    private const CARD_HEIGHT = 220;

    private const GAP = 90;

    private const COLUMNS = 4;

    public function store(BoardRequest $request): RedirectResponse
    {
        $board = new Board([
            'name' => $request->validated('name'),
            'folder_id' => $request->validated('folder_id'),
        ]);
        $board->user_id = $request->user()->id;
        $board->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pinwand angelegt.']);

        return to_route('boards.show', $board);
    }

    public function show(Request $request, Board $board): Response
    {
        Gate::authorize('view', $board);
        RecentItems::push($request, $board);

        $folders = $request->user()->folders()->get(['id', 'name', 'color', 'parent_id'])->keyBy('id');
        $notes = $board->notesQuery()->orderBy('id')->get();
        $items = $board->items()->get()->keyBy('note_id');

        // Notes without a place go into a grid below everything placed so far.
        $nextY = $items->isEmpty() ? 0 : $items->max(fn (BoardNote $item) => $item->y + $item->height) + self::GAP;
        $slot = 0;

        $cards = $notes->map(function (Note $note) use ($items, $folders, &$slot, $nextY) {
            $item = $items->get($note->id);
            if ($item instanceof BoardNote) {
                $place = ['x' => $item->x, 'y' => $item->y, 'width' => $item->width, 'height' => $item->height];
            } else {
                $place = [
                    'x' => ($slot % self::COLUMNS) * (self::CARD_WIDTH + self::GAP),
                    'y' => $nextY + intdiv($slot, self::COLUMNS) * (self::CARD_HEIGHT + self::GAP),
                    'width' => self::CARD_WIDTH,
                    'height' => self::CARD_HEIGHT,
                ];
                $slot++;
            }
            /** @var Folder|null $folder */
            $folder = $note->folder_id ? $folders->get($note->folder_id) : null;

            return [
                'id' => $note->id,
                'title' => $note->title,
                'folder' => $folder?->name,
                'folder_color' => $folder?->color,
                'html' => NoteMarkdown::expand($note->body),
                ...$place,
            ];
        });

        $visible = $notes->pluck('id')->all();
        $links = $board->links()->get()
            ->filter(fn (BoardLink $link) => in_array($link->from_note_id, $visible, true) && in_array($link->to_note_id, $visible, true))
            ->map(fn (BoardLink $link) => ['id' => $link->id, 'from' => $link->from_note_id, 'to' => $link->to_note_id])
            ->values();

        $folder = $board->folder;

        return Inertia::render('boards/Show', [
            'board' => [
                'id' => $board->id,
                'name' => $board->name,
                'folder_id' => $board->folder_id,
                'is_galaxy' => $board->is_galaxy,
            ],
            'trail' => $folder
                ? collect($folder->ancestry())->map(fn (Folder $f) => ['id' => $f->id, 'name' => $f->name])->all()
                : [],
            'notes' => $cards->values(),
            'links' => $links,
        ]);
    }

    public function update(BoardRequest $request, Board $board): RedirectResponse
    {
        Gate::authorize('update', $board);

        $board->name = (string) $request->validated('name');
        $board->save();

        return back();
    }

    public function destroy(Board $board): RedirectResponse
    {
        Gate::authorize('delete', $board);

        $folderId = $board->folder_id;
        $board->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pinwand gelöscht. Die Notizen sind noch da.']);

        return $folderId ? to_route('folders.show', $folderId) : to_route('notes.index');
    }

    /**
     * Position and size of a note on the board (after dragging/resizing).
     */
    public function placeNote(Request $request, Board $board, Note $note): JsonResponse
    {
        Gate::authorize('update', $board);
        abort_unless($board->shows($note), 404);

        $data = $request->validate([
            'x' => ['required', 'integer', 'between:-100000,100000'],
            'y' => ['required', 'integer', 'between:-100000,100000'],
            'width' => ['required', 'integer', 'between:160,1200'],
            'height' => ['required', 'integer', 'between:100,1200'],
        ]);

        $board->items()->updateOrCreate(['note_id' => $note->id], $data);

        return response()->json(null, 204);
    }

    public function storeLink(Request $request, Board $board): JsonResponse
    {
        Gate::authorize('update', $board);

        $data = $request->validate([
            'from' => ['required', 'integer', 'different:to'],
            'to' => ['required', 'integer'],
        ]);

        $ids = $board->notesQuery()->whereKey([$data['from'], $data['to']])->pluck('id');
        abort_unless($ids->count() === 2, 422, 'Beide Notizen müssen auf dieser Pinwand liegen.');

        $link = $board->links()->firstOrCreate([
            'from_note_id' => min($data['from'], $data['to']),
            'to_note_id' => max($data['from'], $data['to']),
        ]);

        return response()->json(['id' => $link->id, 'from' => $link->from_note_id, 'to' => $link->to_note_id]);
    }

    public function destroyLink(Board $board, BoardLink $link): JsonResponse
    {
        Gate::authorize('update', $board);

        $link->delete();

        return response()->json(null, 204);
    }
}

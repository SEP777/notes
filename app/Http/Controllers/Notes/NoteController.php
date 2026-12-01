<?php

namespace App\Http\Controllers\Notes;

use App\Http\Controllers\Boards\BoardList;
use App\Http\Controllers\Controller;
use App\Http\Requests\Notes\NoteRequest;
use App\Models\Board;
use App\Models\Folder;
use App\Models\Note;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class NoteController extends Controller
{
    /** Name of the folder quick notes land in. */
    public const INBOX = 'Eingang';

    /**
     * Start page: top-level folders and notes without folder. With ?q= it
     * searches all of the user's notes instead.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));

        $notes = $user->notes()
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($search)).'%';
                $query->where(fn ($q) => $q
                    ->whereRaw('LOWER(body_text) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(title) LIKE ?', [$like]));
            }, fn ($query) => $query->whereNull('folder_id'))
            ->orderByDesc('pinned')
            ->orderByDesc('updated_at')
            ->limit($search !== '' ? 100 : 500)
            ->get()
            ->map(fn (Note $note) => $note->toListItem());

        return Inertia::render('notes/Index', [
            'folder' => null,
            'trail' => [],
            'subfolders' => $search !== '' ? [] : $user->folders()->whereNull('parent_id')->withCount('notes')->orderBy('name')->get()
                ->map(fn (Folder $f) => ['id' => $f->id, 'name' => $f->name, 'color' => $f->color, 'notes_count' => $f->notes_count]),
            'notes' => $notes,
            'boards' => $search !== '' ? [] : BoardList::for($user->boards()->whereNull('folder_id')->orderBy('name')->get()),
            'search' => $search !== '' ? $search : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'folder_id' => ['nullable', 'integer', Rule::exists('folders', 'id')->where('user_id', $request->user()->id)],
            'inbox' => ['sometimes', 'boolean'],
        ]);

        // Quick note: always into the top-level folder "Eingang" (created on demand).
        $folderId = $request->boolean('inbox')
            ? $this->inbox($request->user())->id
            : ($data['folder_id'] ?? null);

        $note = new Note(['folder_id' => $folderId]);
        $note->user_id = $request->user()->id;
        $note->save();

        return to_route('notes.show', $note);
    }

    private function inbox(User $user): Folder
    {
        $inbox = $user->folders()->whereNull('parent_id')
            ->whereRaw('lower(name) = ?', [mb_strtolower(self::INBOX)])
            ->orderBy('id')
            ->first();
        if ($inbox instanceof Folder) {
            return $inbox;
        }

        $inbox = new Folder(['name' => self::INBOX]);
        $inbox->user_id = $user->id;
        $inbox->save();

        return $inbox;
    }

    public function show(Request $request, Note $note): Response
    {
        Gate::authorize('view', $note);

        // Opened from a pinboard: the editor offers "back to the board".
        $board = $request->integer('board')
            ? $request->user()->boards()->find($request->integer('board'))
            : null;
        if ($board instanceof Board && ! $board->shows($note)) {
            $board = null;
        }

        return Inertia::render('notes/Edit', [
            'note' => [
                'id' => $note->id,
                'body' => $note->body,
                'title' => $note->custom_title,
                'pinned' => $note->pinned,
                'folder_id' => $note->folder_id,
                'created_at' => $note->created_at?->toIso8601String(),
                'updated_at' => $note->updated_at?->toIso8601String(),
            ],
            'trail' => $note->folder
                ? collect($note->folder->ancestry())->map(fn (Folder $f) => ['id' => $f->id, 'name' => $f->name])->all()
                : [],
            'board' => $board ? ['id' => $board->id, 'name' => $board->name] : null,
        ]);
    }

    /**
     * Used by the editor's autosave (JSON) and by plain form posts.
     */
    public function update(NoteRequest $request, Note $note): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $note);

        $data = $request->validated();
        if (array_key_exists('body', $data)) {
            $data['body'] = (string) ($data['body'] ?? '');
        }
        if (array_key_exists('title', $data)) {
            $data['custom_title'] = $data['title'];
            unset($data['title']);
        }

        $note->fill($data)->save();

        if ($request->wantsJson() && ! $request->header('X-Inertia')) {
            return response()->json([
                'id' => $note->id,
                'title' => $note->title,
                'custom_title' => $note->custom_title,
                'folder_id' => $note->folder_id,
                'pinned' => $note->pinned,
                'updated_at' => $note->updated_at?->toIso8601String(),
            ]);
        }

        return back();
    }

    public function destroy(Request $request, Note $note): RedirectResponse|JsonResponse
    {
        Gate::authorize('delete', $note);

        $folderId = $note->folder_id;
        $wasEmpty = trim($note->body_text) === '' && $note->custom_title === null;
        $note->delete();

        // The editor removes notes that were left empty in the background.
        if ($request->wantsJson() && ! $request->header('X-Inertia')) {
            return response()->json(null, 204);
        }

        if (! $wasEmpty && ! $request->boolean('silent')) {
            Inertia::flash('toast', ['type' => 'success', 'message' => 'Notiz gelöscht.']);
        }

        return $folderId ? to_route('folders.show', $folderId) : to_route('notes.index');
    }
}

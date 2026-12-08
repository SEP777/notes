<?php

namespace App\Http\Controllers\Notes;

use App\Http\Controllers\Boards\BoardList;
use App\Http\Controllers\Controller;
use App\Http\Requests\Notes\NoteRequest;
use App\Models\Board;
use App\Models\Folder;
use App\Models\Note;
use App\Support\FolderSuggestions;
use App\Support\Like;
use App\Support\NoteLinks;
use App\Support\NoteTypes;
use App\Support\RecentItems;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class NoteController extends Controller
{
    /**
     * Start page: top-level folders and notes without folder. With ?q= it
     * searches all of the user's notes instead.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));

        $notes = $user->notes()
            ->when($search !== '', fn ($query) => $query->containing($search), fn ($query) => $query->whereNull('folder_id'))
            ->orderByDesc('pinned')
            ->orderByDesc('updated_at')
            ->limit($search !== '' ? 100 : 500)
            ->get()
            ->map(fn (Note $note) => $note->toListItem());

        return Inertia::render('notes/Index', [
            'folder' => null,
            'trail' => [],
            'subfolders' => $search !== '' ? [] : $user->folders()->whereNull('parent_id')->withCount('notes')->orderBy('name')->get()
                ->map(fn (Folder $f) => ['id' => $f->id, 'name' => $f->name, 'color' => $f->color, 'notes_count' => $f->notes_count, 'pinned' => $f->pinned]),
            'notes' => $notes,
            'boards' => $search !== '' ? [] : BoardList::for($user->boards()->whereNull('folder_id')->orderByDesc('is_galaxy')->orderBy('name')->get()),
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
            ? $request->user()->inbox()->id
            : ($data['folder_id'] ?? null);

        // A folder template is where a new note starts.
        $template = $folderId !== null ? $request->user()->folders()->whereKey($folderId)->value('template') : null;
        $note = new Note(['folder_id' => $folderId, 'body' => (string) ($template ?? '')]);
        $note->user_id = $request->user()->id;
        $note->save();

        return to_route('notes.show', $note);
    }

    /** Own notes for the [[…]] link picker in the editor. */
    public function suggest(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'except' => ['nullable', 'integer'],
        ]);
        $term = trim((string) ($data['q'] ?? ''));

        $notes = $request->user()->notes()
            ->when($term !== '', fn ($q) => Like::where($q, ['title'], $term))
            ->when(isset($data['except']), fn ($q) => $q->whereKeyNot((int) $data['except']))
            ->where('title', '!=', '')
            ->orderByDesc('updated_at')
            ->limit(8)
            ->get(['id', 'title', 'folder_id']);

        return response()->json($notes->map(fn (Note $n) => ['id' => $n->id, 'title' => $n->title])->values());
    }

    /** Folders that fit this note better than its current one (editor hint). */
    public function folderSuggestions(Note $note): JsonResponse
    {
        Gate::authorize('view', $note);

        return response()->json(FolderSuggestions::for($note));
    }

    public function show(Request $request, Note $note): Response
    {
        Gate::authorize('view', $note);
        RecentItems::push($request, $note);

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
                'type' => $note->type,
                'properties' => $note->properties ?? (object) [],
                'folder_id' => $note->folder_id,
                'created_at' => $note->created_at?->toIso8601String(),
                'updated_at' => $note->updated_at?->toIso8601String(),
                'read_link_at' => $note->read_token_at?->toIso8601String(),
            ],
            'trail' => $note->folder
                ? collect($note->folder->ancestry())->map(fn (Folder $f) => ['id' => $f->id, 'name' => $f->name])->all()
                : [],
            'board' => $board ? ['id' => $board->id, 'name' => $board->name] : null,
            // Types and their fields (single source: NoteTypes) and the titles
            // of notes the properties point to.
            'noteTypes' => NoteTypes::forUser($note->user),
            'refs' => (object) $note->user->notes()
                ->whereIn('id', NoteTypes::targets($note->type, $note->properties ?? []))
                ->pluck('title', 'id')->all(),
            // Other notes that link here with [[…]].
            'backlinks' => NoteLinks::backlinks($note)->map(fn (Note $n) => ['id' => $n->id, 'title' => $n->title])->values(),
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
        // Type and properties: only the fields of the type; read-only
        // fields (e-mail) keep their stored values.
        if (array_key_exists('type', $data) || array_key_exists('properties', $data)) {
            $type = $request->targetType();
            $data['type'] = $type;
            $data['properties'] = NoteTypes::clean(
                $type,
                (array) ($data['properties'] ?? ($type === $note->type ? $note->properties : []) ?? []),
                $note->user_id,
                $note->id,
                keep: $note->properties ?? [],
            );
        }

        $note->fill($data)->save();

        if ($request->wantsJson() && ! $request->header('X-Inertia')) {
            return response()->json([
                'id' => $note->id,
                'title' => $note->title,
                'custom_title' => $note->custom_title,
                'folder_id' => $note->folder_id,
                'pinned' => $note->pinned,
                'type' => $note->type,
                'properties' => $note->properties ?? (object) [],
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

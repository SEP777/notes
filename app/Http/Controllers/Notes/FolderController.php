<?php

namespace App\Http\Controllers\Notes;

use App\Actions\Folders\DeleteFolder;
use App\Actions\Folders\SaveFolder;
use App\Actions\Folders\WrapInNewFolder;
use App\Http\Controllers\Boards\BoardList;
use App\Http\Controllers\Controller;
use App\Http\Requests\Notes\FolderRequest;
use App\Http\Requests\Notes\WrapFolderRequest;
use App\Models\Folder;
use App\Models\Note;
use App\Support\NoteHtml;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FolderController extends Controller
{
    public function show(Request $request, Folder $folder): Response
    {
        Gate::authorize('view', $folder);

        $notes = $folder->notes()
            ->orderByDesc('pinned')
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn (Note $note) => $note->toListItem());

        return Inertia::render('notes/Index', [
            'folder' => [
                'id' => $folder->id,
                'name' => $folder->name,
                'color' => $folder->color,
                'parent_id' => $folder->parent_id,
                'has_template' => $folder->template !== null,
                'pinned' => $folder->pinned,
            ],
            'trail' => collect($folder->ancestry())
                ->map(fn (Folder $f) => ['id' => $f->id, 'name' => $f->name])
                ->all(),
            'subfolders' => $folder->children()->withCount('notes')->orderBy('name')->get()
                ->map(fn (Folder $f) => ['id' => $f->id, 'name' => $f->name, 'color' => $f->color, 'notes_count' => $f->notes_count, 'pinned' => $f->pinned]),
            'notes' => $notes,
            'boards' => BoardList::for($folder->boards()->orderBy('name')->get()),
            'search' => null,
        ]);
    }

    public function store(FolderRequest $request, SaveFolder $save): RedirectResponse
    {
        /** @var array{name: string, parent_id?: int|null, color?: string|null} $data */
        $data = $request->validated();
        $folder = $save->handle($request->user(), $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ordner angelegt.']);

        return to_route('folders.show', $folder);
    }

    public function update(FolderRequest $request, Folder $folder, SaveFolder $save): RedirectResponse
    {
        Gate::authorize('update', $folder);

        /** @var array{name: string, parent_id?: int|null, color?: string|null, pinned?: bool} $data */
        $data = $request->validated();
        $save->handle($request->user(), $data, $folder);

        return back();
    }

    /**
     * Drag & drop: put the folder into another folder (null = top level).
     */
    public function move(Request $request, Folder $folder, SaveFolder $save): RedirectResponse
    {
        Gate::authorize('update', $folder);

        $data = $request->validate([
            'parent_id' => ['nullable', 'integer', Rule::exists('folders', 'id')->where('user_id', $request->user()->id)],
        ], [], ['parent_id' => 'Zielordner']);

        $save->handle($request->user(), [
            'name' => $folder->name,
            'parent_id' => isset($data['parent_id']) ? (int) $data['parent_id'] : null,
        ], $folder);

        return back();
    }

    /**
     * "Überordner erstellen": new folder at the current place, then the
     * note or folder moves into it. The user stays where they were.
     */
    public function wrap(WrapFolderRequest $request, WrapInNewFolder $wrap): RedirectResponse
    {
        $user = $request->user();

        $item = $request->filled('note_id')
            ? $user->notes()->findOrFail($request->integer('note_id'))
            : $user->folders()->findOrFail($request->integer('folder_id'));

        $wrapper = $wrap->handle($user, (string) $request->validated('name'), $item);

        Inertia::flash('toast', ['type' => 'success', 'message' => "In den neuen Ordner „{$wrapper->name}“ verschoben."]);

        return $item instanceof Note
            ? to_route('notes.show', $item)
            : to_route('folders.show', $item);
    }

    public function destroy(Request $request, Folder $folder, DeleteFolder $delete): RedirectResponse
    {
        Gate::authorize('delete', $folder);

        $parentId = $folder->parent_id;
        $delete->handle($folder, $request->boolean('with_subfolders'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ordner gelöscht. Die Notizen sind noch da.']);

        return $parentId ? to_route('folders.show', $parentId) : to_route('notes.index');
    }

    /**
     * Make a note the template of a folder (its text is copied), or remove
     * the template (no note_id).
     */
    public function template(Request $request, Folder $folder): RedirectResponse
    {
        Gate::authorize('update', $folder);
        $data = $request->validate([
            'note_id' => ['nullable', 'integer', Rule::exists('notes', 'id')->where('user_id', $request->user()->id)],
        ]);

        $note = isset($data['note_id']) ? $request->user()->notes()->findOrFail((int) $data['note_id']) : null;
        $folder->template = $note !== null && $note->body !== '' ? NoteHtml::sanitize($note->body) : null;
        $folder->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => $folder->template !== null
            ? "Vorlage für „{$folder->name}“ gespeichert. Neue Notizen dort starten damit."
            : "Vorlage für „{$folder->name}“ entfernt."]);

        return back();
    }
}

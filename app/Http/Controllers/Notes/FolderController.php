<?php

namespace App\Http\Controllers\Notes;

use App\Actions\Folders\DeleteFolder;
use App\Actions\Folders\SaveFolder;
use App\Http\Controllers\Controller;
use App\Http\Requests\Notes\FolderRequest;
use App\Models\Folder;
use App\Models\Note;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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
                'parent_id' => $folder->parent_id,
            ],
            'trail' => collect($folder->ancestry())
                ->map(fn (Folder $f) => ['id' => $f->id, 'name' => $f->name])
                ->all(),
            'subfolders' => $folder->children()->withCount('notes')->orderBy('name')->get()
                ->map(fn (Folder $f) => ['id' => $f->id, 'name' => $f->name, 'notes_count' => $f->notes_count]),
            'notes' => $notes,
            'search' => null,
        ]);
    }

    public function store(FolderRequest $request, SaveFolder $save): RedirectResponse
    {
        /** @var array{name: string, parent_id?: int|null} $data */
        $data = $request->validated();
        $folder = $save->handle($request->user(), $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ordner angelegt.']);

        return to_route('folders.show', $folder);
    }

    public function update(FolderRequest $request, Folder $folder, SaveFolder $save): RedirectResponse
    {
        Gate::authorize('update', $folder);

        /** @var array{name: string, parent_id?: int|null} $data */
        $data = $request->validated();
        $save->handle($request->user(), $data, $folder);

        return back();
    }

    public function destroy(Folder $folder, DeleteFolder $delete): RedirectResponse
    {
        Gate::authorize('delete', $folder);

        $parentId = $folder->parent_id;
        $delete->handle($folder);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ordner gelöscht. Die Notizen sind noch da.']);

        return $parentId ? to_route('folders.show', $parentId) : to_route('notes.index');
    }
}

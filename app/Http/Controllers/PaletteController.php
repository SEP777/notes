<?php

namespace App\Http\Controllers;

use App\Models\Board;
use App\Models\Folder;
use App\Models\Note;
use App\Support\Like;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Search for the command palette (Ctrl+K): own notes, folders and boards
 * whose title/name contains the term – a few of each.
 */
class PaletteController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $term = trim((string) $request->validate(['q' => ['nullable', 'string', 'max:100']])['q']);
        $user = $request->user();

        $notes = $user->notes()
            ->when($term !== '', fn ($q) => Like::where($q, ['title'], $term))
            ->where('title', '!=', '')
            ->orderByDesc('updated_at')->limit(6)->get(['id', 'title']);
        $folders = $term === '' ? collect() : $user->folders()
            ->where(fn ($q) => Like::where($q, ['name'], $term))->orderBy('name')->limit(4)->get(['id', 'name']);
        $boards = $term === '' ? collect() : $user->boards()
            ->where(fn ($q) => Like::where($q, ['name'], $term))->orderBy('name')->limit(3)->get(['id', 'name']);

        return response()->json([
            'notes' => $notes->map(fn (Note $n) => ['id' => $n->id, 'title' => $n->title])->values(),
            'folders' => $folders->map(fn (Folder $f) => ['id' => $f->id, 'name' => $f->name])->values(),
            'boards' => $boards->map(fn (Board $b) => ['id' => $b->id, 'name' => $b->name])->values(),
        ]);
    }
}

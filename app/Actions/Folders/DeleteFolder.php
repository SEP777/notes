<?php

namespace App\Actions\Folders;

use App\Models\Board;
use App\Models\Folder;
use App\Models\Note;
use Illuminate\Support\Facades\DB;

/**
 * Deleting a folder never deletes notes: its notes, boards and subfolders move one
 * level up (or to "Ohne Ordner" for a top-level folder). With `$withSubfolders` the
 * subfolders go too – their notes and boards still land in the parent of the folder.
 */
class DeleteFolder
{
    public function handle(Folder $folder, bool $withSubfolders = false): void
    {
        if ($withSubfolders) {
            $this->withSubfolders($folder);

            return;
        }

        DB::transaction(function () use ($folder) {
            $folder->notes()->update(['folder_id' => $folder->parent_id]);
            $folder->boards()->update(['folder_id' => $folder->parent_id]);
            $folder->children()->update(['parent_id' => $folder->parent_id]);
            $folder->delete();
        });
    }

    private function withSubfolders(Folder $folder): void
    {
        DB::transaction(function () use ($folder) {
            // Folder plus all below it, deepest last in the list (parents come first).
            $all = [$folder];
            for ($i = 0; $i < count($all); $i++) {
                array_push($all, ...$all[$i]->children()->get()->all());
            }
            $ids = array_map(fn (Folder $f) => $f->id, $all);

            Note::query()->whereIn('folder_id', $ids)->update(['folder_id' => $folder->parent_id]);
            Board::query()->whereIn('folder_id', $ids)->update(['folder_id' => $folder->parent_id]);
            foreach (array_reverse($all) as $f) {
                $f->delete();
            }
        });
    }
}

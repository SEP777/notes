<?php

namespace App\Actions\Folders;

use App\Models\Folder;
use Illuminate\Support\Facades\DB;

/**
 * Deleting a folder never deletes notes: its notes, boards and subfolders move one
 * level up (or to "Ohne Ordner" for a top-level folder).
 */
class DeleteFolder
{
    public function handle(Folder $folder): void
    {
        DB::transaction(function () use ($folder) {
            $folder->notes()->update(['folder_id' => $folder->parent_id]);
            $folder->boards()->update(['folder_id' => $folder->parent_id]);
            $folder->children()->update(['parent_id' => $folder->parent_id]);
            $folder->delete();
        });
    }
}

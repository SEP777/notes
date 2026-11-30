<?php

namespace App\Actions\Folders;

use App\Models\Folder;
use App\Models\Note;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * "Überordner erstellen": creates a folder where the note or folder lives
 * right now and moves it into the new folder.
 */
class WrapInNewFolder
{
    public function handle(User $user, string $name, Note|Folder $item): Folder
    {
        return DB::transaction(function () use ($user, $name, $item) {
            $wrapper = new Folder([
                'name' => $name,
                'parent_id' => $item instanceof Note ? $item->folder_id : $item->parent_id,
            ]);
            $wrapper->user_id = $user->id;
            $wrapper->save();

            if ($item instanceof Note) {
                $item->folder_id = $wrapper->id;
            } else {
                $item->parent_id = $wrapper->id;
            }
            $item->save();

            return $wrapper;
        });
    }
}

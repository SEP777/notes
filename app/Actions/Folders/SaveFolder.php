<?php

namespace App\Actions\Folders;

use App\Models\Folder;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class SaveFolder
{
    /** @param  array{name: string, parent_id?: int|null, color?: string|null, pinned?: bool}  $data */
    public function handle(User $user, array $data, ?Folder $folder = null): Folder
    {
        $folder ??= new Folder(['user_id' => $user->id]);
        $folder->user_id = $user->id;

        $parentId = isset($data['parent_id']) ? (int) $data['parent_id'] : null;

        if ($folder->exists && $parentId !== null) {
            $parent = Folder::query()->whereKey($parentId)->where('user_id', $user->id)->firstOrFail();
            if ($folder->containsOrIs($parent)) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Ein Ordner kann nicht in sich selbst oder einen seiner Unterordner verschoben werden.',
                ]);
            }
        }

        $folder->name = $data['name'];
        // Only touched when sent, so moving a folder keeps its colour.
        if (array_key_exists('color', $data)) {
            $folder->color = $data['color'];
        }
        if (array_key_exists('pinned', $data)) {
            $folder->pinned = (bool) $data['pinned'];
        }
        $folder->parent_id = $parentId;
        $folder->save();

        return $folder;
    }
}

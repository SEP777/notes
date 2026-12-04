<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes an account with everything in it. The database cascades notes,
 * folders, boards …; the files of its attachments go with it, too.
 */
class DeleteUser
{
    public function __invoke(User $user): void
    {
        $user->delete();
        Storage::disk('local')->deleteDirectory("attachments/{$user->id}");
    }
}

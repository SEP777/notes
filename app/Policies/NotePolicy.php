<?php

namespace App\Policies;

use App\Models\Note;
use App\Models\User;

/**
 * Notes are private: only the owner sees or changes them.
 */
class NotePolicy
{
    public function view(User $user, Note $note): bool
    {
        return $note->user_id === $user->id;
    }

    public function update(User $user, Note $note): bool
    {
        return $note->user_id === $user->id;
    }

    public function delete(User $user, Note $note): bool
    {
        return $note->user_id === $user->id;
    }
}

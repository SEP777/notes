<?php

namespace App\Policies;

use App\Models\NoteType;
use App\Models\User;

/** Own note types are private and only changed while the admin allows own types. */
class NoteTypePolicy
{
    public function create(User $user): bool
    {
        return $user->can_create_types;
    }

    public function update(User $user, NoteType $type): bool
    {
        return $type->user_id === $user->id && $user->can_create_types;
    }

    public function delete(User $user, NoteType $type): bool
    {
        return $type->user_id === $user->id;
    }
}

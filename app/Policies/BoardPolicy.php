<?php

namespace App\Policies;

use App\Models\Board;
use App\Models\User;

/**
 * Boards are private: only the owner sees or changes them.
 */
class BoardPolicy
{
    public function view(User $user, Board $board): bool
    {
        return $board->user_id === $user->id;
    }

    public function update(User $user, Board $board): bool
    {
        return $board->user_id === $user->id;
    }

    /** The galaxy board is fixed: it can never be deleted. */
    public function delete(User $user, Board $board): bool
    {
        return $board->user_id === $user->id && ! $board->is_galaxy;
    }
}

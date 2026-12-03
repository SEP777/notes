<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserTheme;

/** Own themes are private: only the owner uses, changes or deletes them. */
class UserThemePolicy
{
    public function update(User $user, UserTheme $theme): bool
    {
        return $theme->user_id === $user->id;
    }

    public function delete(User $user, UserTheme $theme): bool
    {
        return $theme->user_id === $user->id;
    }
}

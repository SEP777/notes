<?php

namespace App\Policies;

use App\Models\User;

/** What an admin may do with other accounts (Step 77). */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->is_admin;
    }

    /** Mark the e-mail verified, send a password reset mail, make admin. */
    public function update(User $actor, User $user): bool
    {
        return $actor->is_admin;
    }

    /** Take admin rights away: never from yourself, never from the last admin. */
    public function demote(User $actor, User $user): bool
    {
        return $actor->is_admin && $actor->isNot($user) && ! self::lastAdmin($user);
    }

    /** Never your own account, never the last admin. */
    public function delete(User $actor, User $user): bool
    {
        return $actor->is_admin && $actor->isNot($user) && ! self::lastAdmin($user);
    }

    private static function lastAdmin(User $user): bool
    {
        return $user->is_admin && User::query()->where('is_admin', true)->count() <= 1;
    }
}

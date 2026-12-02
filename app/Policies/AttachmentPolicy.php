<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\User;

/** Files are private: only the owner sees or removes them. */
class AttachmentPolicy
{
    public function view(User $user, Attachment $attachment): bool
    {
        return $attachment->user_id === $user->id;
    }
}

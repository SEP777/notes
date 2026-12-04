<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A password for one device (e.g. DAVx⁵ on the phone): only for the
 * calendar (CalDAV), never for logging in. Stored as hash, shown once,
 * revoked by deleting it. Nothing is mass assignable.
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $password
 * @property Carbon|null $last_used_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Hidden(['password'])]
class AppPassword extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['last_used_at' => 'datetime', 'password' => 'hashed'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

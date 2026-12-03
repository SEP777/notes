<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A theme a user made from colour values (App\Support\Themes::TOKENS).
 * Its id in users.theme is "u<id>".
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property array<string, string> $light
 * @property array<string, string>|null $dark
 */
#[Fillable(['name', 'light', 'dark'])]
class UserTheme extends Model
{
    protected function casts(): array
    {
        return ['light' => 'array', 'dark' => 'array'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function key(): string
    {
        return 'u'.$this->id;
    }
}

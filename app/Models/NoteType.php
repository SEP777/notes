<?php

namespace App\Models;

use App\Support\NoteTypes;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A note type a user made (Step 96), next to the system types in
 * App\Support\NoteTypes. Its key in notes.type is "u<id>".
 *
 * @property int $id
 * @property int $user_id
 * @property string $label
 * @property array<string, array{label: string, kind: string, options?: list<string>}> $fields
 */
#[Fillable(['label', 'fields'])]
class NoteType extends Model
{
    protected static function booted(): void
    {
        // NoteTypes keeps the list for the request: changes must show at once.
        static::saved(fn () => NoteTypes::flush());
        static::deleted(fn () => NoteTypes::flush());
    }

    protected function casts(): array
    {
        return ['fields' => 'array'];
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

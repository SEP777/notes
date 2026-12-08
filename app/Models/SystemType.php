<?php

namespace App\Models;

use App\Support\NoteTypes;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A note type the admin made (Step 97). Its key in notes.type is "s<id>".
 * Who may give it to notes: access "all", "none" or "some" (the accounts
 * in system_type_user). Everybody can still read it on existing notes.
 *
 * @property int $id
 * @property string $label
 * @property array<string, array{label: string, kind: string, options?: list<string>}> $fields
 * @property string $access
 */
#[Fillable(['label', 'fields'])]
class SystemType extends Model
{
    public const ACCESS = ['all', 'some', 'none'];

    protected $attributes = ['access' => 'all'];

    protected static function booted(): void
    {
        static::saved(fn () => NoteTypes::flush());
        static::deleted(fn () => NoteTypes::flush());
    }

    protected function casts(): array
    {
        return ['fields' => 'array'];
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    public function key(): string
    {
        return 's'.$this->id;
    }
}

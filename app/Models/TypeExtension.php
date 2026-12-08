<?php

namespace App\Models;

use App\Support\NoteTypes;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Extra fields the admin added to a built-in or addon type (Step 98). Their
 * keys start with "x_", so they never clash with the type's fixed fields.
 *
 * @property int $id
 * @property string $type
 * @property array<string, array{label: string, kind: string, options?: list<string>}> $fields
 */
#[Fillable(['type', 'fields'])]
class TypeExtension extends Model
{
    protected static function booted(): void
    {
        static::saved(fn () => NoteTypes::flush());
        static::deleted(fn () => NoteTypes::flush());
    }

    protected function casts(): array
    {
        return ['fields' => 'array'];
    }
}

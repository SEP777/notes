<?php

namespace App\Models;

use App\Events\FolderDeleted;
use Database\Factories\FolderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $parent_id
 * @property string $name
 * @property string|null $color
 * @property string|null $template
 * @property bool $pinned
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Folder|null $parent
 */
#[Fillable(['name', 'color', 'parent_id', 'pinned'])]
class Folder extends Model
{
    /** @use HasFactory<FolderFactory> */
    use HasFactory;

    protected $attributes = [
        'pinned' => false,
    ];

    protected function casts(): array
    {
        return ['pinned' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::deleted(fn (Folder $folder) => FolderDeleted::dispatch($folder));
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Folder, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Folder::class, 'parent_id');
    }

    /** @return HasMany<Folder, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(Folder::class, 'parent_id');
    }

    /** @return HasMany<Board, $this> */
    public function boards(): HasMany
    {
        return $this->hasMany(Board::class);
    }

    /** @return HasMany<Note, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    /**
     * The chain from the top-level folder down to this one.
     *
     * @return list<Folder>
     */
    public function ancestry(): array
    {
        $chain = [$this];
        $current = $this;
        $guard = 0;

        while ($current->parent_id !== null && $guard++ < 50) {
            $parent = $current->parent;
            if ($parent === null) {
                break;
            }
            array_unshift($chain, $parent);
            $current = $parent;
        }

        return $chain;
    }

    /** True if $folder is this folder or lies somewhere below it. */
    public function containsOrIs(Folder $folder): bool
    {
        foreach ($folder->ancestry() as $node) {
            if ($node->id === $this->id) {
                return true;
            }
        }

        return false;
    }
}

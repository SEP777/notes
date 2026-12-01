<?php

namespace App\Models;

use Database\Factories\BoardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $folder_id
 * @property string $name
 * @property bool $is_galaxy
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Folder|null $folder
 * @property-read User $user
 */
#[Fillable(['name', 'folder_id'])]
class Board extends Model
{
    /** @use HasFactory<BoardFactory> */
    use HasFactory;

    /** Name of the fixed board whose strings are the galaxy connections. */
    public const GALAXY_NAME = 'Galaxie';

    protected function casts(): array
    {
        return ['is_galaxy' => 'boolean'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Folder, $this> */
    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class);
    }

    /** @return HasMany<BoardNote, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(BoardNote::class);
    }

    /** @return HasMany<BoardLink, $this> */
    public function links(): HasMany
    {
        return $this->hasMany(BoardLink::class);
    }

    /**
     * Ids of the folders whose notes appear: the board's folder and all its
     * subfolders. null = the board is at the top and shows every note.
     *
     * @return list<int>|null
     */
    public function folderScope(): ?array
    {
        if ($this->folder_id === null) {
            return null;
        }

        /** @var array<int, int|null> $parents */
        $parents = Folder::query()->where('user_id', $this->user_id)->pluck('parent_id', 'id')->all();
        $ids = [$this->folder_id];

        for ($i = 0; $i < count($ids); $i++) {
            foreach ($parents as $id => $parentId) {
                if ($parentId === $ids[$i] && ! in_array($id, $ids, true)) {
                    $ids[] = $id;
                }
            }
        }

        return $ids;
    }

    /**
     * The notes shown on this board.
     *
     * @return Builder<Note>
     */
    public function notesQuery(): Builder
    {
        $scope = $this->folderScope();

        return Note::query()
            ->where('user_id', $this->user_id)
            ->when($scope !== null, fn ($query) => $query->whereIn('folder_id', $scope));
    }

    public function shows(Note $note): bool
    {
        return $this->notesQuery()->whereKey($note->id)->exists();
    }
}

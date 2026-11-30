<?php

namespace App\Models;

use Database\Factories\NoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $folder_id
 * @property string $title
 * @property string $body
 * @property bool $pinned
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Folder|null $folder
 */
#[Fillable(['body', 'folder_id', 'pinned'])]
class Note extends Model
{
    /** @use HasFactory<NoteFactory> */
    use HasFactory;

    protected $attributes = [
        'title' => '',
        'body' => '',
        'pinned' => false,
    ];

    protected static function booted(): void
    {
        // The first non-empty line is the title, like in most note apps.
        static::saving(function (Note $note) {
            $note->title = self::titleFrom($note->body);
        });
    }

    protected function casts(): array
    {
        return [
            'pinned' => 'boolean',
        ];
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

    public static function titleFrom(string $body): string
    {
        foreach (preg_split('/\R/u', $body) ?: [] as $line) {
            $line = trim($line);
            if ($line !== '') {
                return Str::limit($line, 197, '…');
            }
        }

        return '';
    }

    /** Text after the title line, flattened to one line for lists. */
    public function excerpt(int $length = 140): string
    {
        $lines = preg_split('/\R/u', $this->body) ?: [];
        $rest = [];
        $titleSeen = false;

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (! $titleSeen) {
                $titleSeen = true;

                continue;
            }
            $rest[] = $line;
            if (mb_strlen(implode(' ', $rest)) > $length) {
                break;
            }
        }

        return Str::limit(implode(' ', $rest), $length, '…');
    }

    /** @return array<string, mixed> */
    public function toListItem(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'excerpt' => $this->excerpt(),
            'pinned' => $this->pinned,
            'folder_id' => $this->folder_id,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

<?php

namespace App\Models;

use App\Events\NoteDeleted;
use App\Events\NoteSaved;
use App\Support\Like;
use App\Support\NoteHtml;
use App\Support\NoteLinks;
use App\Support\NoteTypes;
use App\Support\ReadAudio;
use Database\Factories\NoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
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
 * @property string|null $custom_title
 * @property string $body
 * @property string $body_text
 * @property bool $pinned
 * @property string|null $type
 * @property array<string, mixed>|null $properties
 * @property string|null $properties_text
 * @property string|null $read_token SHA-256 of the secret read-aloud link
 * @property Carbon|null $read_token_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Folder|null $folder
 */
#[Fillable(['body', 'custom_title', 'folder_id', 'pinned', 'type', 'properties'])]
#[Hidden(['read_token'])]
class Note extends Model
{
    /** @use HasFactory<NoteFactory> */
    use HasFactory;

    protected $attributes = [
        'title' => '',
        'body' => '',
        'body_text' => '',
        'pinned' => false,
    ];

    protected static function booted(): void
    {
        // Display title: the user's own title, otherwise the first non-empty line.
        static::saving(function (Note $note) {
            if ($note->isDirty('body')) {
                $note->body = NoteHtml::sanitize($note->body);
                NoteLinks::prepare($note);
                $note->body_text = NoteHtml::toPlainText($note->body);
            }
            // Typed notes: only the fields of their type, plus a readable form for search.
            if ($note->isDirty('type') || $note->isDirty('properties')) {
                if (! NoteTypes::exists($note->type, $note->user_id)) {
                    $note->type = null;
                }
                $properties = NoteTypes::clean($note->type, $note->properties ?? [], $note->user_id, $note->id, system: true);
                $note->properties = $properties === [] ? null : $properties;
                $text = implode("\n", NoteTypes::lines($note->type, $properties, $note->user_id));
                $note->properties_text = $text === '' ? null : $text;
            }
            $note->title = $note->custom_title ?? self::titleFrom($note->body_text);
        });
        // Its files go with the note – unless another own note still shows them.
        static::deleting(function (Note $note) {
            foreach (Attachment::query()->where('note_id', $note->id)->get() as $file) {
                $other = Note::query()->where('user_id', $note->user_id)->whereKeyNot($note->id)
                    ->where('body', 'like', '%data-file="'.$file->id.'"%')->value('id');
                if ($other !== null) {
                    $file->note_id = $other;
                    $file->save();
                } else {
                    $file->delete();
                }
            }
        });
        // Links in the text are strings on the galaxy board.
        static::saved(function (Note $note) {
            if ($note->wasChanged('body') || $note->wasChanged('properties') || $note->wasRecentlyCreated) {
                NoteLinks::sync($note);
            }
            // No longer an event: what the phone asked for it is moot.
            if ($note->wasChanged('type') && $note->type !== 'event') {
                CalendarChange::query()->where('note_id', $note->id)->delete();
            }
            NoteSaved::dispatch($note);
        });
        static::deleted(function (Note $note) {
            ReadAudio::forget($note);
            NoteDeleted::dispatch($note);
        });
    }

    protected function casts(): array
    {
        return [
            'pinned' => 'boolean',
            'properties' => 'array',
            'read_token_at' => 'datetime',
        ];
    }

    /**
     * Spaces around the title are dropped; a title of only spaces is no title.
     *
     * @return Attribute<string|null, string|null>
     */
    protected function customTitle(): Attribute
    {
        return Attribute::make(set: fn (?string $value): ?string => self::cleanTitle($value));
    }

    public static function cleanTitle(?string $value): ?string
    {
        $value = preg_replace('/^[\s\x{00A0}\x{2000}-\x{200B}\x{202F}\x{3000}\x{FEFF}]+|[\s\x{00A0}\x{2000}-\x{200B}\x{202F}\x{3000}\x{FEFF}]+$/u', '', (string) $value) ?? '';

        return $value === '' ? null : $value;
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
            // A Markdown heading ("# Plan") gives the title "Plan".
            $line = trim((string) preg_replace('/^\s*#{1,6}\s+/u', '', $line));
            if ($line !== '') {
                return Str::limit($line, 197, '…');
            }
        }

        return '';
    }

    /**
     * Text after the title line, flattened to one line for lists. With an own
     * title the text starts at its first line.
     */
    public function excerpt(int $length = 140): string
    {
        $lines = preg_split('/\R/u', $this->body_text) ?: [];
        $rest = [];
        $titleSeen = $this->custom_title !== null;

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

    /**
     * Notes whose title, text or properties contain the term (the search everywhere).
     *
     * @param  Builder<Note>  $query
     */
    #[Scope]
    protected function containing(Builder $query, string $term): void
    {
        Like::where($query, ['title', 'body_text', 'properties_text'], $term);
    }

    /** @return array<string, mixed> */
    public function toListItem(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'excerpt' => $this->excerpt(),
            'pinned' => $this->pinned,
            'type' => $this->type,
            'type_label' => NoteTypes::label($this->type),
            'folder_id' => $this->folder_id,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

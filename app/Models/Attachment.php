<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * A file in a note. Stored privately (disk "local", attachments/{user}/…),
 * served only to its owner (AttachmentController). The note text holds a
 * block `<figure data-file="ID" data-name="Name">` that points here.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $note_id
 * @property string $path
 * @property string $name
 * @property string $mime
 * @property int $size
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Attachment extends Model
{
    /** Nothing is mass assignable: every field is set on purpose. */
    protected $guarded = ['*'];

    /** Extensions that may be uploaded, and what Notes shows for them. */
    public const KINDS = [
        'jpg' => 'image', 'jpeg' => 'image', 'png' => 'image', 'gif' => 'image', 'webp' => 'image',
        'pdf' => 'pdf',
        'csv' => 'table', 'xlsx' => 'table',
        'docx' => 'text', 'pptx' => 'text', 'odt' => 'text', 'odp' => 'text', 'txt' => 'text', 'md' => 'text',
        'doc' => 'file', 'xls' => 'file', 'ppt' => 'file', 'ods' => 'file',
    ];

    /** Largest single file in KB, and all files of an account together in bytes. */
    public const MAX_KB = 20 * 1024;

    public const QUOTA = 500 * 1024 * 1024;

    protected static function booted(): void
    {
        // The file goes with the record.
        static::deleted(fn (Attachment $a) => Storage::disk('local')->delete($a->path));
    }

    /** @return BelongsTo<Note, $this> */
    public function note(): BelongsTo
    {
        return $this->belongsTo(Note::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function extension(): string
    {
        return strtolower(pathinfo($this->name, PATHINFO_EXTENSION));
    }

    /** image, pdf, table, text or file. */
    public function kind(): string
    {
        return self::KINDS[$this->extension()] ?? 'file';
    }

    public function absolutePath(): string
    {
        return Storage::disk('local')->path($this->path);
    }
}

<?php

namespace App\Actions\Notes;

use App\Models\Attachment;
use App\Models\Note;
use App\Models\User;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Stores a file for a note – from the upload in the app and from Claude.
 * The type is decided by the extension (allowlist) and checked against the
 * real content (finfo, never the sender): images and PDFs are shown inline,
 * so they must really be one.
 */
class StoreAttachment
{
    /** Real content types we accept per kind. */
    private const MIMES = [
        'image' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
        'pdf' => ['application/pdf'],
    ];

    public const KINDS_MESSAGE = 'Diese Dateiart geht nicht. Erlaubt: Bilder (JPG, PNG, GIF, WebP), PDF, CSV, Excel, Word, PowerPoint, OpenOffice, Text.';

    /** Safe file name (no paths, max. 190 characters). */
    public static function cleanName(string $name): string
    {
        return Str::limit(trim(str_replace(['/', '\\', "\0", "\r", "\n"], '-', $name)), 190, '') ?: 'datei';
    }

    /** @param  string  $file  local path of the content (upload or temp file) */
    public function handle(User $user, Note $note, string $name, string $file, string $field = 'file'): Attachment
    {
        $name = self::cleanName($name);
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (! isset(Attachment::KINDS[$extension])) {
            throw ValidationException::withMessages([$field => self::KINDS_MESSAGE]);
        }
        $size = (int) filesize($file);
        if ($size === 0) {
            throw ValidationException::withMessages([$field => 'Die Datei ist leer.']);
        }
        if ($size > Attachment::MAX_KB * 1024) {
            throw ValidationException::withMessages([$field => 'Die Datei ist zu groß (höchstens 20 MB).']);
        }
        $kind = Attachment::KINDS[$extension];
        $mime = (string) ((new \finfo(FILEINFO_MIME_TYPE))->file($file) ?: 'application/octet-stream');
        if (isset(self::MIMES[$kind]) && ! in_array($mime, self::MIMES[$kind], true)) {
            throw ValidationException::withMessages([$field => 'Der Inhalt der Datei passt nicht zu ihrer Endung.']);
        }
        if ($user->attachments()->sum('size') + $size > Attachment::QUOTA) {
            throw ValidationException::withMessages([$field => 'Dein Speicher für Dateien ist voll (500 MB). Lösche alte Dateien aus Notizen.']);
        }

        $path = Storage::disk('local')->putFileAs("attachments/{$user->id}", new File($file), Str::uuid().'.'.$extension);
        if ($path === false) {
            throw ValidationException::withMessages([$field => 'Die Datei ließ sich nicht speichern.']);
        }

        $attachment = new Attachment;
        $attachment->user_id = $user->id;
        $attachment->note_id = $note->id;
        $attachment->name = $name;
        $attachment->mime = $mime;
        $attachment->size = $size;
        $attachment->path = $path;
        $attachment->save();

        return $attachment;
    }
}

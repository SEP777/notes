<?php

namespace App\Support;

use App\Models\Note;
use Illuminate\Support\Facades\Storage;

/**
 * Audio version of a note with a read-aloud link (NoteReadLinkController,
 * `vorlesen/{token}.wav`). The core only stores and serves it; an addon makes
 * it (Addons::API 1.2). It counts only while it is newer than the note text.
 */
class ReadAudio
{
    public static function path(Note $note): string
    {
        return 'read-audio/'.$note->user_id.'/'.$note->id.'.wav';
    }

    /** Store a WAV file for the note as it is now. */
    public static function put(Note $note, string $wav): void
    {
        Storage::disk('local')->put(self::path($note), $wav);
    }

    /** Absolute path of an audio file that matches the current text, else null. */
    public static function fresh(Note $note): ?string
    {
        $disk = Storage::disk('local');
        $path = self::path($note);
        if (! $disk->exists($path) || $disk->lastModified($path) < ($note->updated_at?->getTimestamp() ?? 0)) {
            return null;
        }

        return $disk->path($path);
    }

    public static function forget(Note $note): void
    {
        Storage::disk('local')->delete(self::path($note));
    }
}

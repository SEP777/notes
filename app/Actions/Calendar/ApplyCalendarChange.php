<?php

namespace App\Actions\Calendar;

use App\Models\CalendarChange;
use App\Models\Note;
use App\Support\NoteHtml;
use Illuminate\Support\Facades\DB;

/**
 * Carries out a change from the phone once it is allowed (Step 86): a new
 * event becomes a note in the inbox, a change updates the event fields and
 * the title, a deletion only takes the type "event" away – the note and its
 * text stay. Afterwards the request is gone.
 */
final class ApplyCalendarChange
{
    public function handle(CalendarChange $change): ?Note
    {
        return DB::transaction(function () use ($change) {
            $user = $change->user;
            $title = $change->title !== '' ? $change->title : 'Termin';
            $note = null;

            if ($change->action === 'create') {
                $note = new Note([
                    'body' => NoteHtml::fromPlainText($change->description ?? ''),
                    'custom_title' => $title,
                    'folder_id' => $user->inbox()->id,
                    'type' => 'event',
                    'properties' => $change->properties ?? [],
                ]);
                $note->user_id = $user->id;
                $note->save();
            } elseif ($change->note_id !== null) {
                // Only own notes that are still events.
                $note = $user->notes()->where('type', 'event')->find($change->note_id);
                if ($note instanceof Note && $change->action === 'update') {
                    $note->forceFill([
                        'custom_title' => $title,
                        'properties' => array_merge($note->properties ?? [], $change->properties ?? []),
                    ])->save();
                } elseif ($note instanceof Note && $change->action === 'delete') {
                    $note->forceFill(['type' => null, 'properties' => null])->save();
                }
            }

            $change->delete();

            return $note;
        });
    }
}

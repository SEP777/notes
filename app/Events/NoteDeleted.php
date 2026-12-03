<?php

namespace App\Events;

use App\Models\Note;
use Illuminate\Foundation\Events\Dispatchable;

/** Kern-Ereignis für Addons: Eine Notiz wurde gelöscht; das Model ist der Stand davor. */
class NoteDeleted
{
    use Dispatchable;

    public function __construct(public Note $note) {}
}

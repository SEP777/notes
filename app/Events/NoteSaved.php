<?php

namespace App\Events;

use App\Models\Note;
use Illuminate\Foundation\Events\Dispatchable;

/** Kern-Ereignis für Addons: Eine Notiz wurde angelegt oder geändert (nach Bereinigung und Verweisen). */
class NoteSaved
{
    use Dispatchable;

    public function __construct(public Note $note) {}
}

<?php

namespace App\Events;

use App\Models\Folder;
use Illuminate\Foundation\Events\Dispatchable;

/** Kern-Ereignis für Addons: Ein Ordner wurde gelöscht; sein Inhalt ist schon eine Ebene höher (DeleteFolder). */
class FolderDeleted
{
    use Dispatchable;

    public function __construct(public Folder $folder) {}
}

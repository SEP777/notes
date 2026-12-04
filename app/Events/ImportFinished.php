<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/** Kern-Ereignis für Addons: ein Import ist fertig (nach der Transaktion). */
class ImportFinished
{
    use Dispatchable;

    /** @param array{folders: int, notes: int, boards: int, files: int, skipped: list<string>} $counts */
    public function __construct(public User $user, public array $counts) {}
}

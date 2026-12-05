<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Changes from the phone for events Notes no longer has kept those events
 * on the phone (fixed in CalendarBackend): drop the ones left over.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('calendar_changes')
            ->whereIn('action', ['update', 'delete'])
            ->where(fn ($q) => $q->whereNull('note_id')
                ->orWhereNotExists(fn ($n) => $n->select(DB::raw(1))->from('notes')
                    ->whereColumn('notes.id', 'calendar_changes.note_id')->where('notes.type', 'event')))
            ->delete();
    }

    public function down(): void {}
};

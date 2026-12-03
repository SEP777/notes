<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PostgreSQL does not index foreign keys by itself: without these, every
 * deleted note or folder scans the whole referencing table (Step 70).
 */
return new class extends Migration
{
    /** @var array<string, list<string>> */
    private const INDEXES = [
        'board_links' => ['from_note_id', 'to_note_id'],
        'board_notes' => ['note_id'],
        'attachments' => ['note_id'],
        'notes' => ['folder_id'],
        'folders' => ['parent_id'],
        'boards' => ['folder_id'],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns) {
                foreach ($columns as $column) {
                    $blueprint->index($column);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns) {
                foreach ($columns as $column) {
                    $blueprint->dropIndex([$column]);
                }
            });
        }
    }
};

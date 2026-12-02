<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Show the note's text rendered as Markdown (see App\Support\NoteMarkdown). */
    public function up(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->boolean('markdown')->default(false)->after('pinned');
        });
    }

    public function down(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->dropColumn('markdown');
        });
    }
};

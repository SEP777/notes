<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pinboards: a board lives in a folder (or at the top) and shows every
     * note of that folder and its subfolders. Only positions/sizes and the
     * links between notes are stored; which notes appear is always live.
     */
    public function up(): void
    {
        Schema::create('boards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('folder_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->timestamps();

            $table->index(['user_id', 'folder_id']);
        });

        Schema::create('board_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('board_id')->constrained()->cascadeOnDelete();
            $table->foreignId('note_id')->constrained()->cascadeOnDelete();
            $table->integer('x');
            $table->integer('y');
            $table->integer('width');
            $table->integer('height');
            $table->timestamps();

            $table->unique(['board_id', 'note_id']);
        });

        Schema::create('board_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('board_id')->constrained()->cascadeOnDelete();
            // Stored with from_note_id < to_note_id, so a pair exists only once.
            $table->foreignId('from_note_id')->constrained('notes')->cascadeOnDelete();
            $table->foreignId('to_note_id')->constrained('notes')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['board_id', 'from_note_id', 'to_note_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('board_links');
        Schema::dropIfExists('board_notes');
        Schema::dropIfExists('boards');
    }
};

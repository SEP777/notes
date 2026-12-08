<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Secret read-aloud link per note (NoteReadLinkController): only the SHA-256 of the token is stored. */
    public function up(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->string('read_token', 64)->nullable()->unique();
            $table->timestamp('read_token_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->dropUnique(['read_token']);
            $table->dropColumn(['read_token', 'read_token_at']);
        });
    }
};

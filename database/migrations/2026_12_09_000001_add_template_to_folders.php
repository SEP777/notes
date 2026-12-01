<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Template text a new note in this folder starts with (note HTML, see NoteHtml). */
    public function up(): void
    {
        Schema::table('folders', function (Blueprint $table) {
            $table->text('template')->nullable()->after('color');
        });
    }

    public function down(): void
    {
        Schema::table('folders', function (Blueprint $table) {
            $table->dropColumn('template');
        });
    }
};

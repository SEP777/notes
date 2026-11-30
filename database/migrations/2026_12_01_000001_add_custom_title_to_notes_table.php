<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            // Optional title typed by the user; "title" stays the display title
            // (this one, or the first line of the text when it is empty).
            $table->string('custom_title', 200)->nullable()->after('title');
        });
    }

    public function down(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->dropColumn('custom_title');
        });
    }
};

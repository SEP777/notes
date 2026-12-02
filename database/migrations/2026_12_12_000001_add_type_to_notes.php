<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Notes with a type (person, event, email) and its properties, see
     * App\Support\NoteTypes. properties_text is the readable form for search.
     */
    public function up(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->string('type', 20)->nullable()->after('markdown')->index();
            $table->json('properties')->nullable()->after('type');
            $table->text('properties_text')->nullable()->after('properties');
        });
    }

    public function down(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->dropColumn(['type', 'properties', 'properties_text']);
        });
    }
};

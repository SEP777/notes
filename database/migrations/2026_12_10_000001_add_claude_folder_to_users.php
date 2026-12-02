<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The folder with what Claude should know (rules, terms, formats), see User::claudeFolder(). */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('claude_folder_id')->nullable()->after('claude_can_delete')
                ->constrained('folders')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('claude_folder_id');
        });
    }
};

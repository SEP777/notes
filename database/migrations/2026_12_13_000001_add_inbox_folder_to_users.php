<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The inbox folder, remembered by id (it may be renamed, e.g. "00 Eingang"). */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('inbox_folder_id')->nullable()->after('claude_folder_id')
                ->constrained('folders')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('inbox_folder_id');
        });
    }
};

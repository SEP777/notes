<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Pinned folders are listed under "Ordner" in the sidebar. */
    public function up(): void
    {
        Schema::table('folders', function (Blueprint $table) {
            $table->boolean('pinned')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('folders', function (Blueprint $table) {
            $table->dropColumn('pinned');
        });
    }
};

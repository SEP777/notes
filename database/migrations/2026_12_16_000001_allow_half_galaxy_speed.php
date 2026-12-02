<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tempo also 0.5× (half speed): a number with one decimal. */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('galaxy_speed', 3, 1)->default(1)->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('galaxy_speed')->default(1)->change();
        });
    }
};

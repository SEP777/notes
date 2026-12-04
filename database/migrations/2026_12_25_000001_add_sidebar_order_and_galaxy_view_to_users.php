<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Own order of the side menu and the last used galaxy view ("galaxy" or "map"). */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('sidebar_order')->nullable();
            $table->string('galaxy_view', 10)->default('galaxy');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['sidebar_order', 'galaxy_view']);
        });
    }
};

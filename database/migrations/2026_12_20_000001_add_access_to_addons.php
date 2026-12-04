<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Who may use an addon (all or selected accounts), forced on, forced theme.
        Schema::table('addons', function (Blueprint $table) {
            $table->string('access', 8)->default('all');
            $table->boolean('forced')->default(false);
            $table->string('forced_theme', 20)->nullable();
        });

        // The selected accounts of an addon with access "some".
        Schema::create('addon_access', function (Blueprint $table) {
            $table->string('addon_id', 32);
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreign('addon_id')->references('id')->on('addons')->cascadeOnDelete();
            $table->primary(['addon_id', 'user_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addon_access');
        Schema::table('addons', function (Blueprint $table) {
            $table->dropColumn(['access', 'forced', 'forced_theme']);
        });
    }
};

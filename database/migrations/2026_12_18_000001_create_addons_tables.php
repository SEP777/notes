<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Addons the admin has installed (switched on at least once).
        Schema::create('addons', function (Blueprint $table) {
            $table->string('id', 32)->primary();
            $table->string('version', 32);
            $table->boolean('enabled')->default(false);
            $table->timestamps();
        });

        // Who has switched an addon on for themselves.
        Schema::create('addon_user', function (Blueprint $table) {
            $table->string('addon_id', 32);
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreign('addon_id')->references('id')->on('addons')->cascadeOnDelete();
            $table->primary(['addon_id', 'user_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addon_user');
        Schema::dropIfExists('addons');
    }
};

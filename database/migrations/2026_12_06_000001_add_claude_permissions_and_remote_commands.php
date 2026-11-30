<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // What Claude may change through the connector – off until the user allows it.
            $table->boolean('claude_can_write')->default(false);
            $table->boolean('claude_can_delete')->default(false);
        });

        // Short-lived "open / show this" commands for the user's open app windows.
        Schema::create('remote_commands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('action', 16);
            $table->string('target_type', 16)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('text', 200)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['user_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('remote_commands');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['claude_can_write', 'claude_can_delete']);
        });
    }
};

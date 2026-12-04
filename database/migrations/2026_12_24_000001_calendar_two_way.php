<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Step 86: changes from the phone (CalDAV) – switched on per account, each one confirmed unless "always allow". */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('calendar_write')->default(false);
            $table->boolean('calendar_auto_approve')->default(false);
        });

        Schema::create('calendar_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('app_password_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->foreignId('note_id')->nullable()->index()->constrained()->cascadeOnDelete();
            $table->string('action', 10);
            $table->string('uri');
            $table->string('title');
            $table->json('properties')->nullable();
            $table->text('description')->nullable();
            $table->longText('data')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'uri']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_changes');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['calendar_write', 'calendar_auto_approve']);
        });
    }
};

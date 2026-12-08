<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Own note types per account (Step 96); the admin may switch creating them off per account. */
    public function up(): void
    {
        Schema::create('note_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->index()->constrained()->cascadeOnDelete();
            $table->string('label', 60);
            $table->json('fields');
            $table->timestamps();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('can_create_types')->default(true);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('note_types');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('can_create_types');
        });
    }
};

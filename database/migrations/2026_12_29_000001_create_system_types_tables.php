<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Step 97: note types the admin makes for all, no or chosen accounts.
     * Step 98: extra fields the admin adds to the built-in and addon types.
     */
    public function up(): void
    {
        Schema::create('system_types', function (Blueprint $table) {
            $table->id();
            $table->string('label', 60);
            $table->json('fields');
            // all | some (only the accounts in system_type_user) | none
            $table->string('access', 10)->default('all');
            $table->timestamps();
        });
        Schema::create('system_type_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('system_type_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->index()->constrained()->cascadeOnDelete();
            $table->unique(['system_type_id', 'user_id']);
        });
        Schema::create('type_extensions', function (Blueprint $table) {
            $table->id();
            // Key of a built-in or addon type, e.g. "person".
            $table->string('type', 40)->unique();
            $table->json('fields');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('type_extensions');
        Schema::dropIfExists('system_type_user');
        Schema::dropIfExists('system_types');
    }
};

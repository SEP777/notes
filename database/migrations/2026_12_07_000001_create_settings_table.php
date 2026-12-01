<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Installation-wide switches the admin sets under "System". */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 50)->primary();
            $table->text('value');
            $table->timestamps();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};

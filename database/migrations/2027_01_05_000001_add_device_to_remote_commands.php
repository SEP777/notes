<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Meilenstein 10: a command can be meant for one kind of device (phone, tablet, computer). */
    public function up(): void
    {
        Schema::table('remote_commands', function (Blueprint $table) {
            $table->string('device', 16)->nullable()->after('text');
        });
    }

    public function down(): void
    {
        Schema::table('remote_commands', function (Blueprint $table) {
            $table->dropColumn('device');
        });
    }
};

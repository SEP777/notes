<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Update-Newsletter (Meilenstein 9): wer ihn bekommt, bis zu welchem Step er schon verschickt ist.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('newsletter')->default(true);
        });

        // Everything up to Step 109 was there before the newsletter: the first one starts after it.
        DB::table('settings')->updateOrInsert(['key' => 'newsletter_last_step'], ['value' => '109', 'updated_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('newsletter');
        });
        DB::table('settings')->where('key', 'newsletter_last_step')->delete();
    }
};

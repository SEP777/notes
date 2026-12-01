<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every account gets one fixed top-level board, the "Galaxie" board:
     * its strings are the connections shown in the galaxy.
     */
    public function up(): void
    {
        Schema::table('boards', function (Blueprint $table) {
            $table->boolean('is_galaxy')->default(false)->after('name');
        });
        // At most one galaxy board per account (partial index: SQLite and PostgreSQL).
        DB::statement('CREATE UNIQUE INDEX boards_one_galaxy_per_user ON boards (user_id) WHERE is_galaxy');

        $now = now();
        foreach (DB::table('users')->pluck('id') as $userId) {
            DB::table('boards')->insert([
                'user_id' => $userId,
                'folder_id' => null,
                'name' => 'Galaxie',
                'is_galaxy' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('boards')->where('is_galaxy', true)->delete();
        DB::statement('DROP INDEX boards_one_galaxy_per_user');
        Schema::table('boards', function (Blueprint $table) {
            $table->dropColumn('is_galaxy');
        });
    }
};

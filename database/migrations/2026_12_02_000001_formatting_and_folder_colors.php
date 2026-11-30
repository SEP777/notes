<?php

use App\Support\NoteHtml;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Notes get formatting: "body" now holds a small HTML subset, the new
     * "body_text" the plain text for titles, excerpts and search. Existing
     * plain-text notes become one paragraph per line. Folders get a colour.
     */
    public function up(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->text('body_text')->default('')->after('body');
        });

        DB::table('notes')->orderBy('id')->chunkById(200, function ($notes) {
            foreach ($notes as $note) {
                $html = $note->body === '' ? '' : NoteHtml::fromPlainText($note->body);
                DB::table('notes')->where('id', $note->id)->update([
                    'body' => $html,
                    'body_text' => NoteHtml::toPlainText($html),
                ]);
            }
        });

        Schema::table('folders', function (Blueprint $table) {
            $table->string('color', 7)->nullable()->after('name');
        });
    }

    public function down(): void
    {
        DB::table('notes')->orderBy('id')->chunkById(200, function ($notes) {
            foreach ($notes as $note) {
                DB::table('notes')->where('id', $note->id)->update(['body' => $note->body_text]);
            }
        });

        Schema::table('notes', function (Blueprint $table) {
            $table->dropColumn('body_text');
        });

        Schema::table('folders', function (Blueprint $table) {
            $table->dropColumn('color');
        });
    }
};

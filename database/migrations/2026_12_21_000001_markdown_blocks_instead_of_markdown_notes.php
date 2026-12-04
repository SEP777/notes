<?php

use App\Support\NoteHtml;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Markdown notes become notes with one Markdown block (see NoteHtml::markdownBlock). */
    public function up(): void
    {
        DB::table('notes')->where('markdown', true)->orderBy('id')->each(function (object $note) {
            $body = NoteHtml::asMarkdownBlock((string) $note->body);
            DB::table('notes')->where('id', $note->id)->update([
                'body' => $body,
                'body_text' => NoteHtml::toPlainText($body),
            ]);
        });

        Schema::table('notes', function (Blueprint $table) {
            $table->dropColumn('markdown');
        });
    }

    /** The column comes back; blocks stay blocks. */
    public function down(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->boolean('markdown')->default(false)->after('pinned');
        });
    }
};

<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\DB;

it('converts plain-text notes into paragraphs', function () {
    $migration = require database_path('migrations/2026_12_02_000001_formatting_and_folder_colors.php');
    $migration->down();

    $user = User::factory()->create();
    DB::table('notes')->insert([
        'user_id' => $user->id, 'title' => 'Alt', 'body' => "Alt\n<b>keine</b> & Formatierung", 'pinned' => false,
        'created_at' => now(), 'updated_at' => now(),
    ]);

    $migration->up();

    $note = DB::table('notes')->sole();
    expect($note->body)->toBe('<p>Alt</p><p>&lt;b&gt;keine&lt;/b&gt; &amp; Formatierung</p>')
        ->and($note->body_text)->toBe("Alt\n<b>keine</b> & Formatierung");
});

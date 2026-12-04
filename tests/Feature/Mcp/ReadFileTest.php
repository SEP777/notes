<?php

declare(strict_types=1);

use App\Mcp\Servers\NotesServer;
use App\Mcp\Tools\ReadFile;
use App\Models\Attachment;
use App\Models\Note;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/** Step 81: Claude reads what is in a file. */
beforeEach(fn () => Storage::fake('local'));

function storedFile(User $user, string $name, string $content, string $mime = 'text/plain'): Attachment
{
    $note = Note::factory()->for($user)->create(['custom_title' => 'Ablage']);
    Storage::disk('local')->put("attachments/{$user->id}/{$name}", $content);
    $file = new Attachment;
    $file->forceFill(['user_id' => $user->id, 'note_id' => $note->id, 'name' => $name, 'path' => "attachments/{$user->id}/{$name}", 'mime' => $mime, 'size' => strlen($content)])->save();

    return $file;
}

/** A one-page PDF with the given text (correct cross-reference table). */
function tinyPdf(string $text): string
{
    $stream = "BT /F1 12 Tf 72 720 Td ({$text}) Tj ET";
    $objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
        '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    ];
    $pdf = "%PDF-1.4\n";
    $offsets = [];
    foreach ($objects as $i => $object) {
        $offsets[] = strlen($pdf);
        $pdf .= ($i + 1)." 0 obj\n{$object}\nendobj\n";
    }
    $xref = strlen($pdf);
    $pdf .= "xref\n0 6\n0000000000 65535 f \n";
    foreach ($offsets as $offset) {
        $pdf .= sprintf("%010d 00000 n \n", $offset);
    }

    return $pdf."trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
}

it('reads a table as tab-separated lines', function () {
    $user = User::factory()->create();
    $file = storedFile($user, 'Kosten.csv', "Posten;Betrag\nMiete;800\nStrom;60");

    NotesServer::actingAs($user)->tool(ReadFile::class, ['id' => $file->id])
        ->assertOk()
        ->assertSee("Datei {$file->id}: Kosten.csv")
        ->assertSee('Ablage')
        ->assertSee("Strom\t60");
});

it('reads the text of a PDF', function () {
    $user = User::factory()->create();
    $file = storedFile($user, 'Rechnung.pdf', tinyPdf('Rechnung Nummer 4711'), 'application/pdf');

    NotesServer::actingAs($user)->tool(ReadFile::class, ['id' => $file->id])
        ->assertOk()->assertSee('Rechnung Nummer 4711');
});

it('says when there is no text to read', function () {
    $user = User::factory()->create();
    $file = storedFile($user, 'Alt.doc', 'binär', 'application/msword');

    NotesServer::actingAs($user)->tool(ReadFile::class, ['id' => $file->id])
        ->assertOk()->assertSee('Kein lesbarer Text');
});

it('hands over a picture as an image', function () {
    $user = User::factory()->create();
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
    $file = storedFile($user, 'Foto.png', $png, 'image/png');

    NotesServer::actingAs($user)->tool(ReadFile::class, ['id' => $file->id])
        ->assertOk()->assertSee('Foto.png')->assertSee(base64_encode($png));
});

it('never reads files of other accounts', function () {
    $file = storedFile(User::factory()->create(), 'Geheim.txt', 'geheim');

    NotesServer::actingAs(User::factory()->create())->tool(ReadFile::class, ['id' => $file->id])
        ->assertHasErrors(["Datei {$file->id} gibt es nicht."])
        ->assertDontSee('geheim');
});

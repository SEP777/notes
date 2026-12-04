<?php

declare(strict_types=1);

use App\Models\Attachment;
use App\Models\Note;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Step 79: exports with files are ZIPs, and the import brings the files back. */
beforeEach(fn () => Storage::fake('local'));

function noteWithFile(User $user, string $name = 'liste.txt', string $content = 'Milch, Brot'): array
{
    Storage::disk('local')->put("attachments/{$user->id}/x-{$name}", $content);
    $note = Note::factory()->for($user)->create(['body' => '<p>Einkauf</p>']);
    $file = new Attachment;
    $file->forceFill(['user_id' => $user->id, 'note_id' => $note->id, 'name' => $name, 'path' => "attachments/{$user->id}/x-{$name}", 'mime' => 'text/plain', 'size' => strlen($content)])->save();
    $note->update(['body' => '<p>Einkauf</p><figure data-file="'.$file->id.'" data-name="'.$name.'"></figure>']);

    return [$note, $file];
}

/** @param array<string, string> $entries */
function zipOf(array $entries): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'zip-test');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::OVERWRITE);
    foreach ($entries as $name => $content) {
        $zip->addFromString($name, $content);
    }
    $zip->close();

    return UploadedFile::fake()->createWithContent('export.zip', (string) file_get_contents($path));
}

it('exports notes with files as a ZIP with notizen.json and the files', function () {
    $user = User::factory()->create();
    [, $file] = noteWithFile($user);

    $response = $this->actingAs($user)->get(route('transfer.export'))->assertOk()->assertHeader('content-type', 'application/zip');
    $zip = new ZipArchive;
    $zip->open($response->baseResponse->getFile()->getPathname());
    $data = json_decode((string) $zip->getFromName('notizen.json'), true);

    expect($data['version'])->toBe(8)
        ->and($data['files'])->toBe([['id' => "a{$file->id}", 'name' => 'liste.txt', 'path' => "dateien/{$file->id}-liste.txt"]])
        ->and($zip->getFromName("dateien/{$file->id}-liste.txt"))->toBe('Milch, Brot');
});

it('stays a JSON without files', function () {
    $user = User::factory()->create();
    Note::factory()->for($user)->create();

    $this->actingAs($user)->get(route('transfer.export'))->assertHeader('content-type', 'application/json; charset=utf-8');
});

it('imports a ZIP into another account with new files', function () {
    $user = User::factory()->create();
    [, $file] = noteWithFile($user);
    $response = $this->actingAs($user)->get(route('transfer.export'));
    $upload = UploadedFile::fake()->createWithContent('export.zip', (string) file_get_contents($response->baseResponse->getFile()->getPathname()));

    $other = User::factory()->create();
    $this->actingAs($other)->post(route('transfer.import'), ['file' => $upload])
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast.message', 'Importiert: 0 Ordner, 1 Notiz, 0 Pinwände. Dazu 1 Datei.');

    $copy = $other->attachments()->sole();
    $note = $other->notes()->sole();
    expect($copy->id)->not->toBe($file->id)
        ->and($copy->note_id)->toBe($note->id)
        ->and(Storage::disk('local')->get($copy->path))->toBe('Milch, Brot')
        ->and($note->body)->toContain('<figure data-file="'.$copy->id.'"');
});

it('rejects a file whose content does not fit, and leaves nothing behind', function () {
    $user = User::factory()->create();
    $data = ['format' => 'sep7-notes', 'version' => 8,
        'notes' => [['id' => 'n1', 'body' => '<p>A</p><figure data-file="5" data-name="foto.jpg"></figure>']],
        'files' => [['id' => 'a5', 'name' => 'foto.jpg', 'path' => 'dateien/5-foto.jpg']]];

    $this->actingAs($user)->post(route('transfer.import'), ['file' => zipOf(['notizen.json' => json_encode($data), 'dateien/5-foto.jpg' => 'kein Bild'])])
        ->assertSessionHasErrors(['file' => 'Der Inhalt der Datei passt nicht zu ihrer Endung.']);

    expect($user->notes()->count())->toBe(0)
        ->and($user->attachments()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

it('rejects a ZIP without notizen.json', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('transfer.import'), ['file' => zipOf(['anderes.txt' => 'x'])])
        ->assertSessionHasErrors('file');
    expect($user->notes()->count())->toBe(0);
});

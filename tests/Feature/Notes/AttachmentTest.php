<?php

declare(strict_types=1);

use App\Models\Attachment;
use App\Models\Note;
use App\Models\User;
use App\Support\NoteHtml;
use App\Support\NoteMarkdown;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('local'));

/** A small office file (zip) with the given parts. */
function officeFile(string $name, array $parts): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'office');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::OVERWRITE);
    foreach ($parts as $part => $content) {
        $zip->addFromString($part, $content);
    }
    $zip->close();

    return new UploadedFile($path, $name, null, null, true);
}

function upload(User $user, Note $note, UploadedFile $file)
{
    return test()->actingAs($user)->post(route('attachments.store', $note), ['file' => $file], ['Accept' => 'application/json']);
}

it('uploads an image into an own note and serves it inline to the owner only', function () {
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create();

    $response = upload($user, $note, UploadedFile::fake()->image('Foto vom Motor.png', 40, 30))
        ->assertCreated()->assertJsonPath('kind', 'image')->assertJsonPath('name', 'Foto vom Motor.png');
    $file = Attachment::sole();
    Storage::disk('local')->assertExists($file->path);
    expect($file->user_id)->toBe($user->id)->and($file->note_id)->toBe($note->id)
        ->and($file->path)->toStartWith("attachments/{$user->id}/");

    $this->actingAs($user)->get($response->json('url'))->assertOk()
        ->assertHeader('content-type', 'image/png')
        ->assertHeader('x-content-type-options', 'nosniff');
    expect($this->actingAs($user)->get($response->json('download_url'))->headers->get('content-disposition'))->toStartWith('attachment');

    $this->actingAs(User::factory()->create())->get($response->json('url'))->assertForbidden();
    $this->actingAs(User::factory()->create())->getJson(route('attachments.preview', $file))->assertForbidden();
});

it('never uploads into another account\'s note', function () {
    upload(User::factory()->create(), Note::factory()->create(), UploadedFile::fake()->image('x.png'))->assertForbidden();
    expect(Attachment::count())->toBe(0);
});

it('refuses other file types, fakes and too big files', function () {
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create();

    upload($user, $note, UploadedFile::fake()->create('virus.exe', 10))->assertJsonValidationErrors('file');
    upload($user, $note, UploadedFile::fake()->create('bild.svg', 1, 'image/svg+xml'))->assertJsonValidationErrors('file');
    upload($user, $note, UploadedFile::fake()->createWithContent('bild.png', '<script>alert(1)</script>'))
        ->assertJsonValidationErrors(['file' => 'passt nicht']);
    upload($user, $note, UploadedFile::fake()->create('riesig.pdf', Attachment::MAX_KB + 1, 'application/pdf'))->assertJsonValidationErrors('file');

    expect(Attachment::count())->toBe(0);
});

it('previews CSV, Excel, Word and PowerPoint', function () {
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create();

    $csv = upload($user, $note, UploadedFile::fake()->createWithContent('teile.csv', "Teil;Preis\nVergaser;80 €\nKerzen;24 €\n"))->json('id');
    $this->actingAs($user)->getJson(route('attachments.preview', $csv))
        ->assertJsonPath('preview.kind', 'table')
        ->assertJsonPath('preview.rows', [['Teil', 'Preis'], ['Vergaser', '80 €'], ['Kerzen', '24 €']]);

    $xlsx = upload($user, $note, officeFile('liste.xlsx', [
        'xl/sharedStrings.xml' => '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><si><t>Name</t></si><si><t>Anna</t></si></sst>',
        'xl/worksheets/sheet1.xml' => '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            .'<row r="1"><c r="A1" t="s"><v>0</v></c><c r="C1"><v>42</v></c></row>'
            .'<row r="2"><c r="A2" t="s"><v>1</v></c></row></sheetData></worksheet>',
    ]))->json('id');
    $this->actingAs($user)->getJson(route('attachments.preview', $xlsx))
        ->assertJsonPath('preview.rows', [['Name', '', '42'], ['Anna']]);

    $docx = upload($user, $note, officeFile('brief.docx', [
        'word/document.xml' => '<w:document xmlns:w="x"><w:body><w:p><w:r><w:t>Sehr geehrte Damen</w:t></w:r></w:p><w:p><w:r><w:t>Gruß &amp; Dank</w:t></w:r></w:p></w:body></w:document>',
    ]))->json('id');
    $this->actingAs($user)->getJson(route('attachments.preview', $docx))
        ->assertJsonPath('preview.kind', 'text')
        ->assertJsonPath('preview.text', "Sehr geehrte Damen\nGruß & Dank");

    $pptx = upload($user, $note, officeFile('vortrag.pptx', [
        'ppt/slides/slide2.xml' => '<p:sld><a:t>Zweite</a:t></p:sld>',
        'ppt/slides/slide1.xml' => '<p:sld><a:t>Erste</a:t><a:t>Folie</a:t></p:sld>',
    ]))->json('id');
    $this->actingAs($user)->getJson(route('attachments.preview', $pptx))
        ->assertJsonPath('preview.text', "Folie 1: Erste Folie\n\nFolie 2: Zweite");

    // Office files are never shown inline.
    expect($this->actingAs($user)->get(route('attachments.show', $docx))->headers->get('content-disposition'))->toStartWith('attachment');
});

it('keeps file blocks in the text and shows them to search and Claude', function () {
    $html = NoteHtml::sanitize('<p>Rechnung</p><figure data-file="12" data-name="R&quot;1.pdf" onclick="x"><img src=x onerror=alert(1)></figure><figure data-file="abc"></figure>');

    expect($html)->toBe('<p>Rechnung</p><figure data-file="12" data-name="R&quot;1.pdf"></figure>')
        ->and(NoteHtml::toPlainText($html))->toBe("Rechnung\n📎 R\"1.pdf")
        ->and(NoteHtml::toMarkdown($html))->toBe("Rechnung\n📎 [Datei 12: R\"1.pdf]")
        ->and(NoteHtml::fromMarkdown(NoteHtml::toMarkdown($html)))->toBe($html);
});

it('deletes files with their note unless another note still shows them', function () {
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create();
    $a = upload($user, $note, UploadedFile::fake()->image('a.png'))->json('id');
    $b = upload($user, $note, UploadedFile::fake()->image('b.png'))->json('id');
    $copy = Note::factory()->for($user)->create(['body' => NoteHtml::figure($b, 'b.png')]);
    $pathA = Attachment::find($a)->path;

    $note->delete();

    Storage::disk('local')->assertMissing($pathA);
    expect(Attachment::find($a))->toBeNull()->and(Attachment::find($b)->note_id)->toBe($copy->id);
});

it('prunes files no note shows any more, after a day', function () {
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create();
    $used = upload($user, $note, UploadedFile::fake()->image('used.png'))->json('id');
    upload($user, $note, UploadedFile::fake()->image('removed.png'));
    $note->update(['body' => NoteHtml::figure($used, 'used.png')]);

    $this->artisan('notes:prune-attachments')->expectsOutputToContain('0 nicht mehr');
    $this->travel(2)->days();
    $this->artisan('notes:prune-attachments')->expectsOutputToContain('1 nicht mehr');

    expect(Attachment::pluck('name')->all())->toBe(['used.png']);
});

it('links files in Markdown notes', function () {
    $user = User::factory()->create();
    $note = new Note(['body' => '<p># Plan</p>'.NoteHtml::figure(7, 'Skizze.png'), 'markdown' => true]);
    $note->user_id = $user->id;
    $note->save();

    expect(NoteMarkdown::render($note))->toContain('<a href="/dateien/7" target="_blank" rel="noopener" data-file="7">📎 Skizze.png</a>');
});

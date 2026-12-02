<?php

namespace App\Mcp\Tools;

use App\Actions\Notes\StoreAttachment;
use App\Mcp\NotesKnowledge;
use App\Models\Attachment;
use App\Support\LinkPreview;
use App\Support\NoteHtml;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('attach-file')]
#[Description('Legt eine Datei (Bild, PDF, Word, Excel, PowerPoint, OpenOffice, CSV, Text, Markdown) unten in eine Notiz – nur wenn die Person Ändern in Notes erlaubt hat. Inhalt genau eine Quelle: url (öffentlicher Link, Notes lädt die Datei selbst – bevorzugt für Bilder/PDFs aus dem Netz), base64 (Dateiinhalt, nur für kleine Dateien) oder text (für .txt, .md, .csv, die du selbst schreibst). name mit Endung, z. B. "Rechnung.pdf". Höchstens 20 MB. Danach steht in der Notiz eine Zeile „📎 [Datei ID: Name]“ – beim Ersetzen des Textes unverändert lassen.')]
#[IsReadOnly(false)]
class AttachFile extends WriteTool
{
    private const TEXT_TYPES = ['txt', 'md', 'csv'];

    public function handle(Request $request, StoreAttachment $store, LinkPreview $web): Response
    {
        $user = $this->user($request);
        if ($denied = $this->denied($user)) {
            return $denied;
        }

        $data = $request->validate([
            'note_id' => ['required', 'integer'],
            'name' => ['nullable', 'string', 'max:190'],
            'url' => ['nullable', 'string', 'max:2000'],
            // 20 MB as base64 (4/3) plus a little.
            'base64' => ['nullable', 'string', 'max:28000000'],
            'text' => ['nullable', 'string', 'max:2000000'],
        ]);
        $sources = array_filter([$data['url'] ?? null, $data['base64'] ?? null, $data['text'] ?? null], fn ($v) => $v !== null && $v !== '');
        if (count($sources) !== 1) {
            return Response::error('Genau eine Quelle angeben: url, base64 oder text.');
        }

        $note = (new NotesKnowledge($user))->notes()->find((int) $data['note_id']);
        if ($note === null) {
            return Response::error("Notiz {$data['note_id']} gibt es nicht.");
        }

        $name = trim((string) ($data['name'] ?? ''));
        if (isset($data['url']) && $data['url'] !== '') {
            $file = $web->download($data['url'], Attachment::MAX_KB * 1024);
            if ($file === null) {
                return Response::error('Die Datei unter diesem Link ließ sich nicht laden (nur öffentliche http(s)-Links, höchstens 20 MB).');
            }
            $content = $file['body'];
            $name = $name !== '' ? $name : $file['name'];
        } elseif (isset($data['base64']) && $data['base64'] !== '') {
            $content = base64_decode(preg_replace('/^data:[^,]*,|\s+/', '', $data['base64']) ?? '', true);
            if ($content === false) {
                return Response::error('base64 ist kein gültiger Base64-Text.');
            }
        } else {
            $content = (string) $data['text'];
            if (! in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), self::TEXT_TYPES, true)) {
                return Response::error('text geht nur für .txt, .md oder .csv – name entsprechend wählen.');
            }
        }
        if ($name === '') {
            return Response::error('name mit Endung angeben, z. B. "Rechnung.pdf".');
        }

        $tmp = tempnam(sys_get_temp_dir(), 'notes-');
        try {
            file_put_contents($tmp, $content);
            $attachment = $store->handle($user, $note, $name, $tmp, 'name');
        } catch (ValidationException $e) {
            return Response::error(collect($e->errors())->flatten()->first() ?? 'Die Datei geht nicht.');
        } finally {
            @unlink($tmp);
        }

        $note->body .= NoteHtml::figure($attachment->id, $attachment->name);
        $note->save();
        $this->announce($user, 'note', $note->id);

        return Response::text("Datei „{$attachment->name}“ ({$this->size($attachment->size)}) liegt jetzt unten in der Notiz {$note->id} „{$note->title}“ – im Text als 📎 [Datei {$attachment->id}: {$attachment->name}].");
    }

    private function size(int $bytes): string
    {
        return $bytes >= 1048576 ? round($bytes / 1048576, 1).' MB' : max(1, (int) round($bytes / 1024)).' KB';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'note_id' => $schema->integer()->description('Notiz, in die die Datei kommt.')->required(),
            'name' => $schema->string()->description('Dateiname mit Endung (jpg, png, gif, webp, pdf, docx, xlsx, pptx, odt, odp, ods, doc, xls, ppt, csv, txt, md). Bei url optional (sonst aus dem Link).'),
            'url' => $schema->string()->description('Öffentlicher http(s)-Link zur Datei; Notes lädt sie selbst.'),
            'base64' => $schema->string()->description('Dateiinhalt als Base64 (nur kleine Dateien).'),
            'text' => $schema->string()->description('Inhalt einer Text-Datei (.txt, .md, .csv).'),
        ];
    }
}

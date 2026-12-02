<?php

namespace App\Mcp\Tools;

use App\Actions\Notes\StoreAttachment;
use App\Http\Controllers\Notes\UploadLinkController;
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
#[Description('Legt eine Datei (Bild, PDF, Word, Excel, PowerPoint, OpenOffice, CSV, Text, Markdown) unten in eine Notiz – nur wenn die Person Ändern in Notes erlaubt hat. Quellen: url (öffentlicher Link, Notes lädt die Datei selbst), text (für .txt, .md, .csv, die du selbst schreibst) oder base64 (nur sehr kleine Dateien, unter ca. 10 KB). Für eine Datei, die du selbst erzeugt hast oder aus dem Chat hast (z. B. eine PDF in deiner Code-Umgebung), ohne Quelle aufrufen: Du bekommst einen einmaligen Upload-Link (30 Minuten) – lade die Datei damit per curl hoch; geht das nicht (kein Netz), gib der Person den Link, sie öffnet ihn und wählt die Datei. Nie große Dateien als base64 abtippen. Höchstens 20 MB. Danach steht in der Notiz eine Zeile „📎 [Datei ID: Name]“ – beim Ersetzen des Textes unverändert lassen.')]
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
        if (count($sources) > 1) {
            return Response::error('Höchstens eine Quelle angeben: url, base64 oder text.');
        }

        $note = (new NotesKnowledge($user))->notes()->find((int) $data['note_id']);
        if ($note === null) {
            return Response::error("Notiz {$data['note_id']} gibt es nicht.");
        }
        if ($sources === []) {
            $link = UploadLinkController::make($note);

            return Response::text("Einmaliger Upload-Link für die Notiz {$note->id} „{$note->title}“ (".UploadLinkController::MINUTES." Minuten gültig):\n{$link}\n\n"
                ."Mit Netz in deiner Code-Umgebung:\ncurl -sS -F 'file=@/pfad/zur/Datei.pdf' '{$link}'\n"
                .'Die Antwort sagt, ob es geklappt hat. Ohne Netz: Gib der Person genau diesen Link – sie tippt ihn an, wählt die Datei (z. B. nach dem Herunterladen aus dem Chat) und tippt auf „Hochladen“.');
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

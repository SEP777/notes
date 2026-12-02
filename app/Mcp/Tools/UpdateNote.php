<?php

namespace App\Mcp\Tools;

use App\Mcp\NotesKnowledge;
use App\Support\NoteHtml;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('update-note')]
#[Description('Ändert eine Notiz (nur wenn die Person Ändern in Notes erlaubt hat): Text ersetzen (text) oder unten anhängen (append), Titel setzen oder entfernen (title = ""), in einen anderen Ordner verschieben (folder_id, 0 = Startseite), anheften. Nur angegebene Felder ändern sich. Vorher get-note lesen, damit beim Ersetzen nichts verloren geht.')]
#[IsReadOnly(false)]
#[IsDestructive]
class UpdateNote extends WriteTool
{
    public function handle(Request $request): Response
    {
        $user = $this->user($request);
        if ($denied = $this->denied($user)) {
            return $denied;
        }

        $data = $request->validate([
            'id' => ['required', 'integer'],
            'text' => ['nullable', 'string', 'max:100000'],
            'append' => ['nullable', 'string', 'max:100000'],
            'title' => ['nullable', 'string', 'max:255'],
            'folder_id' => ['nullable', 'integer', 'min:0'],
            'pinned' => ['nullable', 'boolean'],
            'markdown' => ['nullable', 'boolean'],
        ]);

        $knowledge = new NotesKnowledge($user);
        $note = $knowledge->notes()->find((int) $data['id']);
        if ($note === null) {
            return Response::error("Notiz {$data['id']} gibt es nicht.");
        }
        if (isset($data['text'], $data['append'])) {
            return Response::error('Entweder text (ersetzen) oder append (anhängen) angeben, nicht beides.');
        }

        if (isset($data['markdown'])) {
            $note->markdown = (bool) $data['markdown'];
        }
        // Markdown notes keep the text literally (it is the source).
        $convert = fn (string $text): string => $note->markdown ? NoteHtml::fromPlainText($text) : NoteHtml::fromMarkdown($text);
        if (isset($data['text'])) {
            $note->body = $convert($data['text']);
        }
        if (isset($data['append'])) {
            $note->body .= $convert($data['append']);
        }
        if (array_key_exists('title', $data)) {
            $note->custom_title = $data['title'];
        }
        if (isset($data['folder_id'])) {
            $folderId = (int) $data['folder_id'];
            if ($folderId !== 0 && $knowledge->folder($folderId) === null) {
                return Response::error("Ordner {$folderId} gibt es nicht.");
            }
            $note->folder_id = $folderId === 0 ? null : $folderId;
        }
        if (isset($data['pinned'])) {
            $note->pinned = (bool) $data['pinned'];
        }

        if (! $note->isDirty()) {
            return Response::text('Nichts geändert – keine Felder angegeben.');
        }
        $note->save();
        $this->announce($user, 'note', $note->id);

        return Response::text("Notiz geändert.\n\n".$knowledge->document($note->refresh()));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('Notiz-ID.')->required(),
            'text' => $schema->string()->description('Neuer vollständiger Text (ersetzt den alten).'),
            'append' => $schema->string()->description('Text, der unten angehängt wird.'),
            'title' => $schema->string()->description('Eigener Titel; leerer Text entfernt ihn.'),
            'folder_id' => $schema->integer()->description('Ziel-Ordner; 0 = Startseite (ohne Ordner).'),
            'pinned' => $schema->boolean()->description('Angeheftet ja/nein.'),
            'markdown' => $schema->boolean()->description('Als Markdown-Notiz anzeigen ja/nein. Bei Markdown-Notizen ist text/append Markdown-Quelltext.'),
        ];
    }
}

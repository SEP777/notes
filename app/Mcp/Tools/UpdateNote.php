<?php

namespace App\Mcp\Tools;

use App\Mcp\NotesKnowledge;
use App\Support\NoteHtml;
use App\Support\NoteTypes;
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
            'type' => ['nullable', 'string'],
            'properties' => ['nullable', 'array'],
        ]);

        $knowledge = new NotesKnowledge($user);
        $note = $knowledge->notes()->find((int) $data['id']);
        if ($note === null) {
            return Response::error("Notiz {$data['id']} gibt es nicht.");
        }
        if (isset($data['text'], $data['append'])) {
            return Response::error('Entweder text (ersetzen) oder append (anhängen) angeben, nicht beides.');
        }

        // Type: "" removes it; the e-mail type can only stay as it is.
        if (array_key_exists('type', $data)) {
            $type = in_array($data['type'], ['', null], true) ? null : $data['type'];
            if ($type !== null && $type !== $note->type && ! in_array($type, NoteTypes::selectable($user), true)) {
                return Response::error('Typ nur '.implode(', ', NoteTypes::selectable($user)).' oder "" (keiner).');
            }
            if ($type !== $note->type) {
                $note->type = $type;
                $note->properties = null;
            }
        }
        // Properties are merged: given fields change, null removes one.
        if (isset($data['properties'])) {
            if ($note->type === null) {
                return Response::error('Die Notiz hat keinen Typ – erst type setzen (z. B. person, event, task oder project).');
            }
            $merged = NoteTypes::allDayDates($note->type, array_filter(
                array_replace($note->properties ?? [], (array) $data['properties']),
                fn ($value) => $value !== null,
            ));
            if (($error = NoteTypes::error($note->type, $merged, $user->id)) !== null) {
                return Response::error($error);
            }
            $note->properties = NoteTypes::clean($note->type, $merged, $user->id, $note->id, keep: $note->getOriginal('properties') ?? []);
        }
        // markdown: text/append is one Markdown block (kept literally).
        $convert = fn (string $text): string => ($data['markdown'] ?? false) ? NoteHtml::markdownBlock($text) : NoteHtml::fromMarkdown($text);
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
            'type' => $schema->string()->description('Typ ändern: person, event, task, project, ein Systemtyp (s3), ein eigener Typ (u12) oder "" (keiner). Beim Wechsel fallen die alten Eigenschaften weg.'),
            'properties' => $schema->object()->description('Eigenschaften ändern (werden ergänzt, nicht ersetzt; null entfernt ein Feld). Listen werden als ganze Liste gesetzt – vorher get-note lesen.'),
            'markdown' => $schema->boolean()->description('text/append ist Markdown-Quelltext und wird ein Markdown-Block (statt :::markdown … ::: zu schreiben).'),
        ];
    }
}

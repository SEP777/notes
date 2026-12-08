<?php

namespace App\Mcp\Tools;

use App\Mcp\NotesKnowledge;
use App\Models\Note;
use App\Support\NoteHtml;
use App\Support\NoteTypes;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('create-note')]
#[Description('Legt eine neue Notiz an (nur wenn die Person Ändern in Notes erlaubt hat). Text zeilenweise; erlaubt sind **fett**, *kursiv*, ~~durchgestrichen~~ und <u>unterstrichen</u>. Eine Leerzeile trennt Absätze. Ohne folder_id landet die Notiz auf der Startseite.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
class CreateNote extends WriteTool
{
    public function handle(Request $request): Response
    {
        $user = $this->user($request);
        if ($denied = $this->denied($user)) {
            return $denied;
        }

        $data = $request->validate([
            'text' => ['nullable', 'string', 'max:100000'],
            'title' => ['nullable', 'string', 'max:255'],
            'folder_id' => ['nullable', 'integer'],
            'pinned' => ['nullable', 'boolean'],
            'markdown' => ['nullable', 'boolean'],
            'type' => ['nullable', 'string', 'in:'.implode(',', NoteTypes::selectable($user))],
            'properties' => ['nullable', 'array'],
        ]);
        $text = (string) ($data['text'] ?? '');
        $type = $data['type'] ?? null;
        $properties = (array) ($data['properties'] ?? []);
        if ($text === '' && ($data['title'] ?? '') === '') {
            return Response::error('Bitte text oder title angeben.');
        }
        if ($type === null && $properties !== []) {
            return Response::error('Eigenschaften gehen nur mit type (z. B. person, event, task oder project).');
        }
        if ($type !== null) {
            $properties = NoteTypes::allDayDates($type, $properties);
        }
        if ($type !== null && ($error = NoteTypes::error($type, $properties, $user->id)) !== null) {
            return Response::error($error);
        }
        $markdown = (bool) ($data['markdown'] ?? false);

        $knowledge = new NotesKnowledge($user);
        $folderId = isset($data['folder_id']) ? (int) $data['folder_id'] : null;
        if ($folderId !== null && $knowledge->folder($folderId) === null) {
            return Response::error("Ordner {$folderId} gibt es nicht.");
        }

        $note = new Note([
            // markdown: the whole text is one Markdown block (kept literally).
            'body' => $markdown ? NoteHtml::markdownBlock($text) : NoteHtml::fromMarkdown($text),
            'custom_title' => $data['title'] ?? null,
            'folder_id' => $folderId,
            'pinned' => (bool) ($data['pinned'] ?? false),
            'type' => $type,
            'properties' => NoteTypes::clean($type, $properties, $user->id),
        ]);
        $note->user_id = $user->id;
        $note->save();
        $this->announce($user, 'note', $note->id);

        return Response::text("Notiz angelegt.\n\n".$knowledge->document($note->refresh()));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'text' => $schema->string()->description('Inhalt der Notiz (bei Terminen/Personen optional, dann title angeben).'),
            'type' => $schema->string()->description('Typ der Notiz: person (Person), event (Termin), task (Aufgabe), project (Projekt) oder ein Systemtyp (s3) bzw. eigener Typ (u12) aus den Server-Anweisungen. Ohne = normale Notiz.'),
            'properties' => $schema->object()->description('Eigenschaften des Typs, z. B. {"relation": ["Freund"], "birthday": "1991-03-12"} oder {"start": "2026-12-11T15:00", "end": "2026-12-11T16:00", "location": "Praxis"}; ganztägig nur mit Datum, z. B. {"start": "2026-12-24", "end": "2026-12-26"}. Felder siehe Server-Anweisungen.'),
            'title' => $schema->string()->description('Eigener Titel. Ohne Titel gilt die erste Zeile als Titel.'),
            'folder_id' => $schema->integer()->description('Ordner-ID aus list-folders.'),
            'pinned' => $schema->boolean()->description('Oben anheften.'),
            'markdown' => $schema->boolean()->description('Der ganze text ist Markdown-Quelltext (Überschriften, Listen, Tabellen, Code, Links …) und kommt als ein Markdown-Block in die Notiz, gerendert angezeigt. Für strukturierte Notizen. Einzelne Blöcke gehen auch ohne: :::markdown … ::: im text.'),
        ];
    }
}

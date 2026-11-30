<?php

namespace App\Mcp\Tools;

use App\Mcp\NotesKnowledge;
use App\Models\Note;
use App\Support\NoteHtml;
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
            'text' => ['required', 'string', 'max:100000'],
            'title' => ['nullable', 'string', 'max:255'],
            'folder_id' => ['nullable', 'integer'],
            'pinned' => ['nullable', 'boolean'],
        ]);

        $knowledge = new NotesKnowledge($user);
        $folderId = isset($data['folder_id']) ? (int) $data['folder_id'] : null;
        if ($folderId !== null && $knowledge->folder($folderId) === null) {
            return Response::error("Ordner {$folderId} gibt es nicht.");
        }

        $note = new Note([
            'body' => NoteHtml::fromMarkdown($data['text']),
            'custom_title' => $data['title'] ?? null,
            'folder_id' => $folderId,
            'pinned' => (bool) ($data['pinned'] ?? false),
        ]);
        $note->user_id = $user->id;
        $note->save();
        $this->announce($user, 'note', $note->id);

        return Response::text("Notiz angelegt.\n\n".$knowledge->document($note->refresh()));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'text' => $schema->string()->description('Inhalt der Notiz.')->required(),
            'title' => $schema->string()->description('Eigener Titel. Ohne Titel gilt die erste Zeile als Titel.'),
            'folder_id' => $schema->integer()->description('Ordner-ID aus list-folders.'),
            'pinned' => $schema->boolean()->description('Oben anheften.'),
        ];
    }
}

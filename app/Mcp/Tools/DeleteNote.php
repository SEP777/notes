<?php

namespace App\Mcp\Tools;

use App\Mcp\NotesKnowledge;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('delete-note')]
#[Description('Löscht eine Notiz endgültig (nur wenn die Person Löschen in Notes erlaubt hat). Nicht rückgängig zu machen – vorher mit der Person klären.')]
#[IsReadOnly(false)]
#[IsDestructive]
class DeleteNote extends WriteTool
{
    public function handle(Request $request): Response
    {
        $user = $this->user($request);
        if ($denied = $this->denied($user, deleting: true)) {
            return $denied;
        }

        $data = $request->validate(['id' => ['required', 'integer']]);
        $note = (new NotesKnowledge($user))->notes()->find((int) $data['id']);
        if ($note === null) {
            return Response::error("Notiz {$data['id']} gibt es nicht.");
        }

        $title = $note->title !== '' ? $note->title : '(ohne Titel)';
        $id = $note->id;
        $note->delete();
        $this->announce($user, 'note', $id, deleted: true);

        return Response::text("Notiz {$id} „{$title}“ gelöscht.");
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('Notiz-ID.')->required(),
        ];
    }
}

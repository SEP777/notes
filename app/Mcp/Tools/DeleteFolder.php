<?php

namespace App\Mcp\Tools;

use App\Actions\Folders\DeleteFolder as DeleteFolderAction;
use App\Mcp\NotesKnowledge;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('delete-folder')]
#[Description('Löscht einen Ordner (nur wenn die Person Löschen in Notes erlaubt hat). Notizen gehen dabei nie verloren: Notizen, Pinwände und Unterordner wandern eine Ebene nach oben.')]
#[IsReadOnly(false)]
#[IsDestructive]
class DeleteFolder extends WriteTool
{
    public function handle(Request $request, DeleteFolderAction $delete): Response
    {
        $user = $this->user($request);
        if ($denied = $this->denied($user, deleting: true)) {
            return $denied;
        }

        $data = $request->validate(['id' => ['required', 'integer']]);
        $knowledge = new NotesKnowledge($user);
        $folder = $knowledge->folder((int) $data['id']);
        if ($folder === null) {
            return Response::error("Ordner {$data['id']} gibt es nicht.");
        }

        $path = $knowledge->path($folder->id);
        $target = $knowledge->path($folder->parent_id);
        $id = $folder->id;
        $delete->handle($folder);
        $this->announce($user, 'folder', $id, deleted: true);

        return Response::text("Ordner „{$path}“ gelöscht. Sein Inhalt liegt jetzt in „{$target}“.");
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('Ordner-ID.')->required(),
        ];
    }
}

<?php

namespace App\Mcp\Tools;

use App\Actions\Folders\SaveFolder;
use App\Mcp\NotesKnowledge;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('create-folder')]
#[Description('Legt einen Ordner an (nur wenn die Person Ändern in Notes erlaubt hat), optional als Unterordner (parent_id) und mit Farbe (#rrggbb).')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
class CreateFolder extends WriteTool
{
    public function handle(Request $request, SaveFolder $save): Response
    {
        $user = $this->user($request);
        if ($denied = $this->denied($user)) {
            return $denied;
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'integer'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);
        $name = trim($data['name']);
        if ($name === '') {
            return Response::error('Der Ordner braucht einen Namen.');
        }

        $knowledge = new NotesKnowledge($user);
        $parentId = isset($data['parent_id']) ? (int) $data['parent_id'] : null;
        if ($parentId !== null && $knowledge->folder($parentId) === null) {
            return Response::error("Ordner {$parentId} gibt es nicht.");
        }

        $folder = $save->handle($user, [
            'name' => $name,
            'parent_id' => $parentId,
            'color' => isset($data['color']) ? strtolower($data['color']) : null,
        ]);
        $this->announce($user, 'folder', $folder->id);

        return Response::text("Ordner angelegt: [Ordner {$folder->id}] ".(new NotesKnowledge($user))->path($folder->id));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description('Name des Ordners.')->required(),
            'parent_id' => $schema->integer()->description('Überordner-ID; ohne = oberste Ebene.'),
            'color' => $schema->string()->description('Farbe als #rrggbb, z. B. #ef4444.'),
        ];
    }
}

<?php

namespace App\Mcp\Tools;

use App\Actions\Folders\SaveFolder;
use App\Mcp\NotesKnowledge;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('update-folder')]
#[Description('Benennt einen Ordner um, verschiebt ihn (parent_id, 0 = oberste Ebene) oder ändert die Farbe (#rrggbb, "" = Standard). Nur wenn die Person Ändern in Notes erlaubt hat.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
class UpdateFolder extends WriteTool
{
    public function handle(Request $request, SaveFolder $save): Response
    {
        $user = $this->user($request);
        if ($denied = $this->denied($user)) {
            return $denied;
        }

        $data = $request->validate([
            'id' => ['required', 'integer'],
            'name' => ['nullable', 'string', 'max:120'],
            'parent_id' => ['nullable', 'integer', 'min:0'],
            'color' => ['nullable', 'string', 'regex:/^(#[0-9a-fA-F]{6})?$/'],
        ]);

        $knowledge = new NotesKnowledge($user);
        $folder = $knowledge->folder((int) $data['id']);
        if ($folder === null) {
            return Response::error("Ordner {$data['id']} gibt es nicht.");
        }

        $parentId = $folder->parent_id;
        if (isset($data['parent_id'])) {
            $parentId = (int) $data['parent_id'] === 0 ? null : (int) $data['parent_id'];
            if ($parentId !== null && $knowledge->folder($parentId) === null) {
                return Response::error("Ordner {$parentId} gibt es nicht.");
            }
        }
        $name = isset($data['name']) ? trim($data['name']) : $folder->name;
        if ($name === '') {
            return Response::error('Der Ordner braucht einen Namen.');
        }

        $values = ['name' => $name, 'parent_id' => $parentId];
        if (array_key_exists('color', $data)) {
            $values['color'] = ($data['color'] ?? '') === '' ? null : strtolower((string) $data['color']);
        }

        try {
            $save->handle($user, $values, $folder);
        } catch (ValidationException $exception) {
            return Response::error(collect($exception->errors())->flatten()->first() ?? 'Ungültige Angaben.');
        }
        $this->announce($user, 'folder', $folder->id);

        return Response::text("Ordner geändert: [Ordner {$folder->id}] ".(new NotesKnowledge($user))->path($folder->id));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('Ordner-ID.')->required(),
            'name' => $schema->string()->description('Neuer Name.'),
            'parent_id' => $schema->integer()->description('Neuer Überordner; 0 = oberste Ebene.'),
            'color' => $schema->string()->description('Farbe #rrggbb; leer = Standardfarbe.'),
        ];
    }
}

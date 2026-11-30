<?php

namespace App\Mcp\Tools;

use App\Mcp\NotesKnowledge;
use App\Models\Note;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-notes')]
#[Description('Listet Notizen mit ID, Titel, Ordner, Datum und Anfang des Textes. Ohne folder_id: die zuletzt geänderten Notizen aller Ordner.')]
#[IsReadOnly]
class ListNotes extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'folder_id' => ['nullable', 'integer'],
            'include_subfolders' => ['nullable', 'boolean'],
            'limit' => ['nullable', 'integer', 'between:1,200'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $knowledge = new NotesKnowledge($user);
        $query = $knowledge->notes();

        if (isset($data['folder_id'])) {
            $folderId = (int) $data['folder_id'];
            if ($knowledge->folder($folderId) === null) {
                return Response::error("Ordner {$folderId} gibt es nicht.");
            }
            ($data['include_subfolders'] ?? false)
                ? $query->whereIn('folder_id', $knowledge->subtree($folderId))
                : $query->where('folder_id', $folderId);
        }

        $notes = $query->orderByDesc('pinned')->orderByDesc('updated_at')->limit((int) ($data['limit'] ?? 50))->get();

        if ($notes->isEmpty()) {
            return Response::text('Keine Notizen.');
        }

        return Response::text($notes->map(fn (Note $note) => $knowledge->line($note))->implode("\n"));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'folder_id' => $schema->integer()->description('Optional: Ordner-ID aus list-folders.'),
            'include_subfolders' => $schema->boolean()->description('Mit Unterordnern (nur zusammen mit folder_id).'),
            'limit' => $schema->integer()->description('Höchstzahl (1–200, Standard 50).'),
        ];
    }
}

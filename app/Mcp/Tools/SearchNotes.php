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

#[Name('search-notes')]
#[Description('Durchsucht Titel und Text aller Notizen. Alle Wörter müssen vorkommen, Groß-/Kleinschreibung egal. Liefert Notiz-IDs mit Ordner und Textausschnitt; den vollen Text gibt es mit get-note.')]
#[IsReadOnly]
class SearchNotes extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'query' => ['required', 'string', 'max:200'],
            'folder_id' => ['nullable', 'integer'],
            'limit' => ['nullable', 'integer', 'between:1,50'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $knowledge = new NotesKnowledge($user);

        $terms = array_values(array_filter(preg_split('/\s+/u', mb_strtolower(trim($data['query']))) ?: []));
        if ($terms === []) {
            return Response::error('Bitte mindestens ein Suchwort angeben.');
        }

        $query = $knowledge->notes();
        if (isset($data['folder_id'])) {
            if ($knowledge->folder((int) $data['folder_id']) === null) {
                return Response::error("Ordner {$data['folder_id']} gibt es nicht.");
            }
            $query->whereIn('folder_id', $knowledge->subtree((int) $data['folder_id']));
        }
        foreach ($terms as $term) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
            $query->where(fn ($q) => $q->whereRaw('LOWER(title) LIKE ?', [$like])->orWhereRaw('LOWER(body_text) LIKE ?', [$like])->orWhereRaw('LOWER(properties_text) LIKE ?', [$like]));
        }

        $notes = $query->orderByDesc('updated_at')->limit((int) ($data['limit'] ?? 20))->get();

        if ($notes->isEmpty()) {
            return Response::text("Keine Notiz enthält „{$data['query']}“.");
        }

        $lines = $notes->map(fn (Note $note) => $knowledge->line($note, NotesKnowledge::snippet($note->body_text, $terms[0])));

        return Response::text("{$notes->count()} Treffer für „{$data['query']}“:\n".$lines->implode("\n"));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('Suchwörter, z. B. "Ölwechsel Filter".')->required(),
            'folder_id' => $schema->integer()->description('Optional: nur in diesem Ordner und seinen Unterordnern suchen (ID aus list-folders).'),
            'limit' => $schema->integer()->description('Höchstzahl Treffer (1–50, Standard 20).'),
        ];
    }
}

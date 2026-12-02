<?php

namespace App\Mcp\Tools;

use App\Mcp\NotesKnowledge;
use App\Models\Note;
use App\Models\User;
use App\Support\NoteTypes;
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
            'query' => ['nullable', 'string', 'max:200'],
            'type' => ['nullable', 'string', 'in:'.implode(',', array_keys(NoteTypes::TYPES))],
            'folder_id' => ['nullable', 'integer'],
            'limit' => ['nullable', 'integer', 'between:1,50'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $knowledge = new NotesKnowledge($user);

        $terms = array_values(array_filter(preg_split('/\s+/u', mb_strtolower(trim((string) ($data['query'] ?? '')))) ?: []));
        if ($terms === [] && ! isset($data['type'])) {
            return Response::error('Bitte mindestens ein Suchwort oder einen type angeben.');
        }

        $query = $knowledge->notes();
        if (isset($data['type'])) {
            $query->where('type', $data['type']);
        }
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

        $what = trim(($data['query'] ?? '').(isset($data['type']) ? ' (Typ '.$data['type'].')' : ''));
        if ($notes->isEmpty()) {
            return Response::text("Keine Notiz gefunden für „{$what}“.");
        }

        // Snippet from text and properties (persons are found by what they like …).
        $lines = $notes->map(fn (Note $note) => $knowledge->line(
            $note,
            $terms === []
                ? ($note->properties_text !== null ? str_replace("\n", ' · ', $note->properties_text) : null)
                : NotesKnowledge::snippet(trim($note->body_text.' '.str_replace("\n", ' · ', (string) $note->properties_text)), $terms[0]),
        ));

        return Response::text("{$notes->count()} Treffer für „{$what}“:\n".$lines->implode("\n"));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('Suchwörter, z. B. "Ölwechsel Filter". Durchsucht auch Eigenschaften (Beziehung, Vorlieben, Ort …).'),
            'type' => $schema->string()->enum(array_keys(NoteTypes::TYPES))->description('Nur Notizen dieses Typs, z. B. person (ohne query = alle Personen).'),
            'folder_id' => $schema->integer()->description('Optional: nur in diesem Ordner und seinen Unterordnern suchen (ID aus list-folders).'),
            'limit' => $schema->integer()->description('Höchstzahl Treffer (1–50, Standard 20).'),
        ];
    }
}

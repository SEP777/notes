<?php

namespace App\Mcp\Tools;

use App\Mcp\NotesKnowledge;
use App\Models\BoardLink;
use App\Models\Note;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get-board')]
#[Description('Zeigt eine Pinwand: welche Notizen darauf liegen und welche miteinander verbunden sind (Zusammenhänge).')]
#[IsReadOnly]
class GetBoard extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate(['id' => ['required', 'integer']]);

        /** @var User $user */
        $user = $request->user();
        $board = $user->boards()->find((int) $data['id']);
        if ($board === null) {
            return Response::error("Pinwand {$data['id']} gibt es nicht.");
        }

        $knowledge = new NotesKnowledge($user);
        $notes = $board->notesQuery()->orderBy('title')->get()->keyBy('id');
        $title = fn (int $id): string => ($notes->get($id)?->title ?: '(ohne Titel)')." [Notiz {$id}]";

        $links = $board->links()->get()
            ->filter(fn (BoardLink $link) => $notes->has($link->from_note_id) && $notes->has($link->to_note_id))
            ->map(fn (BoardLink $link) => '- '.$title($link->from_note_id).' ↔ '.$title($link->to_note_id));

        return Response::text(implode("\n", [
            "# Pinwand: {$board->name}",
            ...($board->is_galaxy
                ? ['Art: Galaxie-Pinwand (fest, nicht löschbar) – ihre Fäden sind die Verbindungen in der Galaxie (violett).']
                : ['Art: normale Pinwand (Fäden rot)']),
            'Ordner: '.($board->folder_id ? $knowledge->path($board->folder_id).' (mit Unterordnern)' : 'ganz oben (alle Notizen)'),
            '',
            "## Notizen ({$notes->count()})",
            ...$notes->map(fn (Note $note) => $knowledge->line($note))->all(),
            '',
            "## Verbindungen ({$links->count()})",
            ...($links->isEmpty() ? ['(keine)'] : $links->all()),
        ]));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('Pinwand-ID aus list-boards.')->required(),
        ];
    }
}

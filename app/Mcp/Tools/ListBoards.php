<?php

namespace App\Mcp\Tools;

use App\Mcp\NotesKnowledge;
use App\Models\Board;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-boards')]
#[Description('Listet die Pinwände mit ID, Ordner, Anzahl Notizen und Verbindungen. Die Galaxie-Pinwand (fest, alle Notizen) steht zuerst; ihre Fäden sind die Galaxie-Verbindungen.')]
#[IsReadOnly]
class ListBoards extends Tool
{
    public function handle(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $knowledge = new NotesKnowledge($user);
        $boards = $user->boards()->orderByDesc('is_galaxy')->orderBy('name')->get();

        if ($boards->isEmpty()) {
            return Response::text('Keine Pinwände.');
        }

        return Response::text($boards->map(fn (Board $board) => sprintf(
            '- %s (Pinwand %d%s) · Ordner: %s · %d Notizen · %d Verbindungen',
            $board->name,
            $board->id,
            $board->is_galaxy ? ', Galaxie-Pinwand' : '',
            $board->folder_id ? $knowledge->path($board->folder_id) : 'ganz oben (alle Notizen)',
            $board->notesQuery()->count(),
            $board->links()->count(),
        ))->implode("\n"));
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}

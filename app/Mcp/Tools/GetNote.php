<?php

namespace App\Mcp\Tools;

use App\Mcp\NotesKnowledge;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get-note')]
#[Description('Liest eine Notiz vollständig: Titel, Ordner, Datum und den ganzen Text als Markdown.')]
#[IsReadOnly]
class GetNote extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate(['id' => ['required', 'integer']]);

        /** @var User $user */
        $user = $request->user();
        $knowledge = new NotesKnowledge($user);
        $note = $knowledge->notes()->find((int) $data['id']);

        if ($note === null) {
            return Response::error("Notiz {$data['id']} gibt es nicht.");
        }

        return Response::text($knowledge->document($note));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('Notiz-ID (aus search-notes oder list-notes).')->required(),
        ];
    }
}

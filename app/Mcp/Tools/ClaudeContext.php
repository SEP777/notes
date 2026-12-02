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

#[Name('claude-context')]
#[Description('Liest den Claude-Ordner der Person: ihre festen Anweisungen an dich – Regeln, was Begriffe und Wünsche bedeuten, Formate (z. B. für Termine) und was du über sie wissen sollst. Zu Beginn jedes Chats und vor jeder Aufgabe lesen, die davon abhängen kann.')]
#[IsReadOnly]
class ClaudeContext extends Tool
{
    public function handle(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Response::text((new NotesKnowledge($user))->claudeContext());
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}

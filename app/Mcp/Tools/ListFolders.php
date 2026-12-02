<?php

namespace App\Mcp\Tools;

use App\Mcp\NotesKnowledge;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-folders')]
#[Description('Zeigt alle Ordner als Baum mit ID und Anzahl der Notizen direkt darin; angeheftete Ordner (in der Seitenleiste) sind markiert.')]
#[IsReadOnly]
class ListFolders extends Tool
{
    public function handle(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $knowledge = new NotesKnowledge($user);
        $counts = $knowledge->notes()->selectRaw('folder_id, count(*) as total')->groupBy('folder_id')->pluck('total', 'folder_id');
        $folders = $knowledge->folders();

        $lines = [];
        $walk = function (?int $parent, int $depth) use (&$walk, &$lines, $folders, $counts): void {
            foreach ($folders->filter(fn (Folder $f) => $f->parent_id === $parent) as $folder) {
                $lines[] = str_repeat('  ', $depth)."- {$folder->name} (Ordner {$folder->id}, ".((int) ($counts[$folder->id] ?? 0)).' Notizen'.($folder->template !== null ? ', mit Vorlage' : '').($folder->pinned ? ', angeheftet' : '').')';
                $walk($folder->id, $depth + 1);
            }
        };
        $walk(null, 0);

        $loose = (int) $knowledge->notes()->whereNull('folder_id')->count();
        $lines[] = "- (ohne Ordner): {$loose} Notizen";

        return Response::text(implode("\n", $lines));
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}

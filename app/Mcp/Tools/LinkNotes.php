<?php

namespace App\Mcp\Tools;

use App\Mcp\NotesKnowledge;
use App\Models\Board;
use App\Models\Note;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('link-notes')]
#[Description('Verbindet zwei Notizen mit einem Faden. board = "galaxy" (Galaxie-Pinwand, violett), eine Pinwand-ID, oder weglassen/"auto": dann auf der nächstliegenden Pinwand in einem Ordner, auf der beide liegen, sonst auf der Galaxie-Pinwand. Sagt die Person ausdrücklich „in der Galaxie“ oder nennt eine Pinwand, das immer angeben. Nur wenn die Person Ändern in Notes erlaubt hat.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
class LinkNotes extends WriteTool
{
    public function handle(Request $request): Response
    {
        $user = $this->user($request);
        if ($denied = $this->denied($user)) {
            return $denied;
        }

        $data = $request->validate([
            'from_id' => ['required', 'integer'],
            'to_id' => ['required', 'integer', 'different:from_id'],
            'board' => ['nullable', 'string', 'max:20'],
        ]);

        $from = $user->notes()->find((int) $data['from_id']);
        $to = $user->notes()->find((int) $data['to_id']);
        if (! $from instanceof Note || ! $to instanceof Note) {
            return Response::error('Mindestens eine der Notizen gibt es nicht.');
        }

        $wanted = strtolower(trim((string) ($data['board'] ?? 'auto')));
        $board = match (true) {
            in_array($wanted, ['galaxy', 'galaxie'], true) => $user->galaxyBoard(),
            ctype_digit($wanted) => $user->boards()->find((int) $wanted),
            default => self::nearestBoard($user, $from, $to) ?? $user->galaxyBoard(),
        };
        if (! $board instanceof Board) {
            return Response::error("Pinwand {$wanted} gibt es nicht.");
        }
        if (! $board->shows($from) || ! $board->shows($to)) {
            return Response::error("Auf der Pinwand „{$board->name}“ liegen nicht beide Notizen (sie zeigt nur ihren Ordner samt Unterordnern). Nimm board=\"galaxy\" oder eine andere Pinwand.");
        }

        $link = $board->links()->firstOrCreate([
            'from_note_id' => min($from->id, $to->id),
            'to_note_id' => max($from->id, $to->id),
        ]);
        $this->announce($user, 'board', $board->id);

        $where = $board->is_galaxy ? 'auf der Galaxie-Pinwand (violett, in der Galaxie sichtbar)' : "auf der Pinwand „{$board->name}“ [Pinwand {$board->id}] (rot)";
        $knowledge = new NotesKnowledge($user);

        return Response::text(($link->wasRecentlyCreated ? 'Verbunden ' : 'War schon verbunden ').$where.': '
            .$knowledge->line($from).' ↔ '.$knowledge->line($to));
    }

    /**
     * The board inside a folder that shows both notes, the deepest first.
     * Boards at the top show everything, so they only count when named.
     */
    private static function nearestBoard(User $user, Note $a, Note $b): ?Board
    {
        return $user->boards()->whereNotNull('folder_id')->where('is_galaxy', false)->get()
            ->filter(fn (Board $board) => $board->shows($a) && $board->shows($b))
            ->sortByDesc(fn (Board $board) => count($board->folder?->ancestry() ?? []))
            ->first();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'from_id' => $schema->integer()->description('ID der ersten Notiz.')->required(),
            'to_id' => $schema->integer()->description('ID der zweiten Notiz.')->required(),
            'board' => $schema->string()->description('"galaxy" (Galaxie-Pinwand), eine Pinwand-ID, oder "auto"/weglassen.'),
        ];
    }
}

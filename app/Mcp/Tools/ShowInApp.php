<?php

namespace App\Mcp\Tools;

use App\Actions\Remote\RemoteControl;
use App\Mcp\NotesKnowledge;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('show-in-app')]
#[Description('Steuert die gerade geöffnete Notes-App der Person (Handy oder Rechner): öffnet eine Notiz, einen Ordner, eine Pinwand, die Galaxie oder die Startseite (action "open"), zeigt sie (action "show": ist die Galaxie offen, fliegt sie zu dem Punkt, sonst wird geöffnet) oder startet eine Suche (action "search" mit text). Ändert keine Daten.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
class ShowInApp extends Tool
{
    public function handle(Request $request, RemoteControl $remote): Response
    {
        $data = $request->validate([
            'action' => ['required', 'string', 'in:open,show,search'],
            'type' => ['nullable', 'string', 'in:note,folder,board,galaxy,home'],
            'id' => ['nullable', 'integer'],
            'text' => ['nullable', 'string', 'max:200'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $knowledge = new NotesKnowledge($user);
        $type = $data['type'] ?? null;
        $id = isset($data['id']) ? (int) $data['id'] : null;

        if ($data['action'] === 'search') {
            if (trim((string) ($data['text'] ?? '')) === '') {
                return Response::error('Für eine Suche bitte text angeben.');
            }
            $type = null;
            $id = null;
            $label = 'die Suche nach „'.trim((string) $data['text']).'“';
        } else {
            if ($type === null) {
                return Response::error('Bitte type angeben (note, folder, board, galaxy oder home).');
            }
            if (in_array($type, ['note', 'folder', 'board'], true) && $id === null) {
                return Response::error('Bitte die id angeben.');
            }
            $label = match ($type) {
                'note' => ($note = $knowledge->notes()->find($id)) ? 'die Notiz „'.($note->title ?: '(ohne Titel)').'“' : null,
                'folder' => ($folder = $knowledge->folder((int) $id)) ? "den Ordner „{$knowledge->path($folder->id)}“" : null,
                'board' => ($board = $user->boards()->find($id)) ? "die Pinwand „{$board->name}“" : null,
                'galaxy' => 'die Galaxie',
                default => 'die Startseite',
            };
            if ($label === null) {
                return Response::error("Das Ziel {$type} {$id} gibt es nicht.");
            }
            if (! in_array($type, ['note', 'folder', 'board'], true)) {
                $id = null;
            }
        }

        $online = $remote->isOnline($user);
        $remote->send($user, $data['action'], $type, $id, $data['action'] === 'search' ? trim((string) $data['text']) : null);

        return Response::text($online
            ? "Erledigt: Notes zeigt jetzt {$label}."
            : "Gesendet, aber Notes ist gerade auf keinem Gerät geöffnet. Öffnet die Person Notes in den nächsten Sekunden, erscheint {$label} nicht automatisch – dann bitte erneut senden.");
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'action' => $schema->string()->enum(['open', 'show', 'search'])->description('open = öffnen, show = zeigen (Galaxie fliegt hin), search = suchen.')->required(),
            'type' => $schema->string()->enum(['note', 'folder', 'board', 'galaxy', 'home'])->description('Art des Ziels (nicht bei search).'),
            'id' => $schema->integer()->description('ID von Notiz, Ordner oder Pinwand.'),
            'text' => $schema->string()->description('Suchbegriff (nur bei search).'),
        ];
    }
}

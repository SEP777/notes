<?php

namespace App\Mcp\Tools;

use App\Actions\Remote\RemoteControl;
use App\Mcp\NotesKnowledge;
use App\Models\RemoteCommand;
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
#[Description('Steuert die gerade geöffnete Notes-App der Person (Handy oder Rechner): öffnet eine Notiz, einen Ordner, eine Pinwand, die Galaxie oder die Startseite (action "open"), zeigt sie (action "show": ist die Galaxie offen, fliegt sie zu dem Punkt, sonst wird geöffnet), startet eine Suche (action "search" mit text), bedient die Galaxie (action "view" mit text zoom-in, zoom-out, overview, rotate-on, rotate-off, links-on, links-off, close) oder geht eine Seite zurück (action "back"). Ändert keine Daten.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
class ShowInApp extends Tool
{
    public function handle(Request $request, RemoteControl $remote): Response
    {
        $data = $request->validate([
            'action' => ['required', 'string', 'in:open,show,search,view,back'],
            'type' => ['nullable', 'string', 'in:note,folder,board,galaxy,home'],
            'id' => ['nullable', 'integer'],
            'text' => ['nullable', 'string', 'max:200'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $knowledge = new NotesKnowledge($user);
        $type = $data['type'] ?? null;
        $id = isset($data['id']) ? (int) $data['id'] : null;

        if ($data['action'] === 'back') {
            $type = null;
            $id = null;
            $label = 'die vorige Seite';
        } elseif ($data['action'] === 'view') {
            if (! in_array($data['text'] ?? null, RemoteCommand::VIEW_ACTIONS, true)) {
                return Response::error('Für view bitte text angeben: '.implode(', ', RemoteCommand::VIEW_ACTIONS).'.');
            }
            $type = null;
            $id = null;
            $label = match ($data['text']) {
                'zoom-in' => 'die Galaxie näher herangezoomt',
                'zoom-out' => 'die Galaxie weiter weg gezoomt',
                'overview' => 'die ganze Galaxie',
                'rotate-on' => 'die Galaxie drehend',
                'rotate-off' => 'die Galaxie ohne Drehen',
                'links-on' => 'die Fäden der Pinwände',
                'links-off' => 'die Galaxie ohne Fäden',
                default => 'die Galaxie ohne Detailkarte',
            }.' (wirkt nur, wenn die Galaxie offen ist)';
        } elseif ($data['action'] === 'search') {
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
        $remote->send($user, $data['action'], $type, $id, in_array($data['action'], ['search', 'view'], true) ? trim((string) $data['text']) : null);

        return Response::text($online
            ? "Erledigt: Notes zeigt jetzt {$label}."
            : "Gesendet, aber Notes ist gerade auf keinem Gerät geöffnet. Öffnet die Person Notes in den nächsten Sekunden, erscheint {$label} nicht automatisch – dann bitte erneut senden.");
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'action' => $schema->string()->enum(['open', 'show', 'search', 'view', 'back'])->description('open = öffnen, show = zeigen (Galaxie fliegt hin), search = suchen, view = Galaxie bedienen, back = eine Seite zurück.')->required(),
            'type' => $schema->string()->enum(['note', 'folder', 'board', 'galaxy', 'home'])->description('Art des Ziels (nur bei open und show).'),
            'id' => $schema->integer()->description('ID von Notiz, Ordner oder Pinwand.'),
            'text' => $schema->string()->description('Suchbegriff bei search; bei view: zoom-in, zoom-out, overview, rotate-on, rotate-off, links-on, links-off, close, fullscreen-on (Galaxie im Vollbild, öffnet sie bei Bedarf) oder fullscreen-off (normale Ansicht).'),
        ];
    }
}

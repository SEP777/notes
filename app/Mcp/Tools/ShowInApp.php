<?php

namespace App\Mcp\Tools;

use App\Actions\Remote\ParseVoiceCommand;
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
#[Description('Steuert die gerade geöffnete Notes-App der Person (Handy oder Rechner): öffnet eine Notiz, einen Ordner, eine Pinwand, die Galaxie, die Sternenkarte (type "starmap", 2D-Karte der Galaxie), den Kalender (type "calendar", optional text = Monat 2026-12 oder Tag 2026-12-24) oder die Startseite (action "open"), zeigt sie (action "show": ist die Galaxie offen, fliegt sie zu dem Punkt, sonst wird geöffnet), startet eine Suche (action "search" mit text), bedient die Galaxie (action "view" mit text zoom-in, zoom-out, overview, rotate-on, rotate-off, links-on, links-off, close) oder geht eine Seite zurück (action "back"). Mit device (phone, tablet, computer oder ein Browser wie firefox, brave) nur dort, z. B. „auf dem Handy X, am Rechner Y“ = zwei Aufrufe. Die Antwort nennt, wo Notes gerade offen ist. Ändert keine Daten.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
class ShowInApp extends Tool
{
    public function handle(Request $request, RemoteControl $remote): Response
    {
        $data = $request->validate([
            'action' => ['required', 'string', 'in:open,show,search,view,back'],
            'type' => ['nullable', 'string', 'in:note,folder,board,galaxy,starmap,home,calendar'],
            'id' => ['nullable', 'integer'],
            'text' => ['nullable', 'string', 'max:200'],
            'device' => ['nullable', 'string', 'in:'.implode(',', [...array_keys(RemoteControl::DEVICES), ...array_keys(RemoteControl::BROWSERS)])],
        ]);

        /** @var User $user */
        $user = $request->user();
        $knowledge = new NotesKnowledge($user);
        $type = $data['type'] ?? null;
        $id = isset($data['id']) ? (int) $data['id'] : null;
        $when = null;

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
                return Response::error('Bitte type angeben (note, folder, board, galaxy, starmap, calendar oder home).');
            }
            if (in_array($type, ['note', 'folder', 'board'], true) && $id === null) {
                return Response::error('Bitte die id angeben.');
            }
            // Calendar: text may name a month (Y-m) or a day (Y-m-d).
            if ($type === 'calendar' && trim((string) ($data['text'] ?? '')) !== '') {
                $when = trim((string) $data['text']);
                if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])(-\d{2})?$/', $when) || (strlen($when) === 10 && ! checkdate((int) substr($when, 5, 2), (int) substr($when, 8, 2), (int) substr($when, 0, 4)))) {
                    return Response::error('Für den Kalender text als Monat (2026-12) oder Tag (2026-12-24) angeben.');
                }
            }
            $label = match ($type) {
                'note' => ($note = $knowledge->notes()->find($id)) ? 'die Notiz „'.($note->title ?: '(ohne Titel)').'“' : null,
                'folder' => ($folder = $knowledge->folder((int) $id)) ? "den Ordner „{$knowledge->path($folder->id)}“" : null,
                'board' => ($board = $user->boards()->find($id)) ? "die Pinwand „{$board->name}“" : null,
                'galaxy' => 'die Galaxie',
                'starmap' => 'die Sternenkarte',
                'calendar' => 'den Kalender'.($when !== null ? ' ('.ParseVoiceCommand::calendarLabel($when).')' : ''),
                default => 'die Startseite',
            };
            if ($label === null) {
                return Response::error("Das Ziel {$type} {$id} gibt es nicht.");
            }
            if (! in_array($type, ['note', 'folder', 'board'], true)) {
                $id = null;
            }
        }

        $device = $data['device'] ?? null;
        $open = $remote->devices($user);
        $where = $open === [] ? '' : ' Offen auf: '.implode(', ', array_map(fn (array $d) => RemoteControl::describe($d), $open)).'.';
        if ($device !== null && ! $remote->isOnline($user, $device)) {
            return Response::error(ucfirst(RemoteControl::target($device)).' ist Notes gerade nicht offen.'.($where !== '' ? $where : ' Notes ist auf keinem Gerät offen.'));
        }

        $online = $remote->isOnline($user);
        $remote->send($user, $data['action'], $type, $id, in_array($data['action'], ['search', 'view'], true) ? trim((string) $data['text']) : ($type === 'calendar' ? $when : null), $device);
        $on = $device !== null ? ' '.RemoteControl::target($device) : '';

        return Response::text($online
            ? "Erledigt: Notes zeigt{$on} jetzt {$label}.{$where}"
            : "Gesendet, aber Notes ist gerade auf keinem Gerät geöffnet. Öffnet die Person Notes in den nächsten Sekunden, erscheint {$label} nicht automatisch – dann bitte erneut senden.");
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'action' => $schema->string()->enum(['open', 'show', 'search', 'view', 'back'])->description('open = öffnen, show = zeigen (Galaxie fliegt hin), search = suchen, view = Galaxie bedienen, back = eine Seite zurück.')->required(),
            'type' => $schema->string()->enum(['note', 'folder', 'board', 'galaxy', 'starmap', 'calendar', 'home'])->description('Art des Ziels (nur bei open und show). starmap: Sternenkarte (2D-Karte der Galaxie). calendar: Kalender, optional text = Monat (2026-12) oder Tag (2026-12-24).'),
            'id' => $schema->integer()->description('ID von Notiz, Ordner oder Pinwand.'),
            'device' => $schema->string()->enum([...array_keys(RemoteControl::DEVICES), ...array_keys(RemoteControl::BROWSERS)])->description('Nur auf dieser Art Gerät: phone (Handy), tablet, computer (Rechner/PC) – oder nur in diesem Browser: firefox, chrome, brave, edge, safari, opera, samsung. Weglassen = überall, wo Notes offen ist.'),
            'text' => $schema->string()->description('Suchbegriff bei search; bei open/show calendar optional Monat (2026-12) oder Tag (2026-12-24); bei view: zoom-in, zoom-out, overview, rotate-on, rotate-off, links-on, links-off, close, fullscreen-on (Galaxie im Vollbild, öffnet sie bei Bedarf) oder fullscreen-off (normale Ansicht).'),
        ];
    }
}

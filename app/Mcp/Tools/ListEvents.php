<?php

namespace App\Mcp\Tools;

use App\Mcp\NotesKnowledge;
use App\Models\User;
use App\Support\Calendar;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-events')]
#[Description('Termine (Notizen vom Typ event, aus allen Ordnern) und Geburtstage der Personen in einem Zeitraum, nach Datum sortiert. Für Fragen wie „Was habe ich nächste Woche?“ oder „Wann ist der Zahnarzt?“. Ohne Angabe: heute und die nächsten 14 Tage.')]
#[IsReadOnly]
class ListEvents extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $knowledge = new NotesKnowledge($user);
        $from = $data['from'] ?? now()->toDateString();
        $to = $data['to'] ?? CarbonImmutable::parse($from)->addDays(14)->toDateString();
        if (CarbonImmutable::parse($from)->diffInDays(CarbonImmutable::parse($to)) > 400) {
            return Response::error('Bitte höchstens etwa ein Jahr auf einmal abfragen.');
        }

        $de = fn (string $date) => Calendar::germanDay($date);
        $lines = [];
        foreach (Calendar::events($user, $from, $to) as $event) {
            $when = $event['all_day']
                ? $de(substr($event['start'], 0, 10)).' ganztägig'
                : $de(substr($event['start'], 0, 10)).' '.substr($event['start'], 11, 5);
            if ($event['end'] !== null && substr($event['end'], 0, 10) !== substr($event['start'], 0, 10)) {
                $when .= ' bis '.$de(substr($event['end'], 0, 10));
            } elseif ($event['end'] !== null && ! $event['all_day']) {
                $when .= '–'.substr($event['end'], 11, 5);
            }
            $lines[$event['start'].'#'.$event['id']] = "- {$when}: [Notiz {$event['id']}] {$event['title']}"
                .($event['location'] ? " · Ort: {$event['location']}" : '')
                .($event['calendar'] ? " · Kalender: {$event['calendar']}" : '')
                .($event['repeat'] ? " · wiederholt sich: {$event['repeat']}" : '')
                .' · Ordner: '.$knowledge->path($event['folder_id']);
        }
        foreach (Calendar::birthdays($user, $from, $to) as $birthday) {
            $lines[$birthday['date'].'T00:00#b'.$birthday['id']] = "- {$de($birthday['date'])}: Geburtstag von [Notiz {$birthday['id']}] {$birthday['title']} (wird {$birthday['age']})";
        }
        ksort($lines);

        $range = $de($from).' bis '.$de($to);

        return Response::text($lines === []
            ? "Keine Termine und Geburtstage von {$range}."
            : "Termine und Geburtstage von {$range}:\n".implode("\n", $lines));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'from' => $schema->string()->description('Erster Tag JJJJ-MM-TT (Standard: heute).'),
            'to' => $schema->string()->description('Letzter Tag JJJJ-MM-TT (Standard: 14 Tage nach from).'),
        ];
    }
}

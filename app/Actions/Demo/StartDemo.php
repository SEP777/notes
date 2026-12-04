<?php

namespace App\Actions\Demo;

use App\Models\Board;
use App\Models\BoardLink;
use App\Models\Folder;
use App\Models\Note;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * A fresh demo account with sample data: folders, notes with checklists,
 * links and Markdown, people, events this month, a pinboard with a string.
 */
class StartDemo
{
    public function handle(): User
    {
        return DB::transaction(function () {
            $user = new User(['name' => 'Demo', 'email' => 'demo-'.Str::uuid().'@demo.invalid', 'password' => Str::random(40)]);
            $user->forceFill(['is_demo' => true, 'email_verified_at' => now()])->save();
            $user->galaxyBoard();
            $this->seed($user);

            return $user;
        });
    }

    private function seed(User $user): void
    {
        $folder = function (string $name, ?Folder $parent = null, ?string $color = null, bool $pinned = false) use ($user): Folder {
            $folder = new Folder(['name' => $name, 'parent_id' => $parent?->id, 'color' => $color, 'pinned' => $pinned]);
            $folder->user_id = $user->id;
            $folder->save();

            return $folder;
        };
        /** @param array<string, mixed> $attributes */
        $note = function (?Folder $folder, string $body, array $attributes = []) use ($user): Note {
            $note = new Note(['folder_id' => $folder?->id, 'body' => $body, ...$attributes]);
            $note->user_id = $user->id;
            $note->save();

            return $note;
        };
        $day = fn (int $days, string $time) => now()->addDays($days)->format('Y-m-d').'T'.$time;

        $inbox = $folder('00 Eingang');
        $user->forceFill(['inbox_folder_id' => $inbox->id])->save();
        $projects = $folder('Projekte', color: '#3b82f6', pinned: true);
        $garden = $folder('Garten', $projects, '#22c55e');
        $trip = $folder('Reise nach Lissabon', $projects, '#f97316');
        $recipes = $folder('Rezepte', color: '#ef4444');
        $knowledge = $folder('Wissen', color: '#8b5cf6');
        $books = $folder('Bücher', $knowledge);
        $people = $folder('Personen', color: '#14b8a6');

        // Targets of [[links]] first: links resolve when the note is saved.
        $anna = $note($people, '<p>Anna Berger</p><p>Kennt sich mit Pflanzen aus, hilft beim Hochbeet.</p>', ['type' => 'person', 'properties' => [
            'relation' => ['Freund'], 'birthday' => now()->addDays(9)->subYears(34)->format('Y-m-d'), 'phone' => '0170 1234567', 'likes' => ['Kräuter', 'Fado'],
        ]]);
        $tom = $note($people, '<p>Tom Keller</p><p>Kollege, plant die Lissabon-Reise mit.</p>', ['type' => 'person', 'properties' => [
            'relation' => ['Arbeitskollege'], 'birthday' => now()->addDays(20)->subYears(41)->format('Y-m-d'), 'email' => 'tom@example.org',
        ]]);
        $note($garden, '<p>Hochbeet anlegen</p><p data-check="1">Holz bestellen</p><p data-check="1">Standort mit [[Anna Berger]] klären</p><p data-check="0">Erde und Kompost besorgen</p><p data-check="0">Tomaten und Basilikum pflanzen</p>', ['pinned' => true]);
        $note($garden, '<p>Pflanzplan</p><pre data-markdown="1">| Beet | Pflanzen | Ab |
|---|---|---|
| Hochbeet | Tomaten, Basilikum | Mai |
| Rand | Kräuter | April |</pre>');
        $note($trip, '<p>Packliste Lissabon</p><p data-check="1">Reisepass</p><p data-check="0">Adapter? (nein, gleiche Steckdosen)</p><p data-check="0">Bequeme Schuhe – viele Hügel</p>');
        $note($trip, '<p>Ideen vor Ort</p><p>Tram 28 früh morgens, Aussichtspunkte <strong>Miradouro da Graça</strong> und <strong>Senhora do Monte</strong>. Abends Fado in der Alfama – Tipp von [[Anna Berger]].</p>');
        $note($recipes, '<p>Pasta mit Zitrone</p><p><strong>Zutaten</strong></p><p>200 g Spaghetti, 1 Bio-Zitrone, 40 g Parmesan, Butter, Pfeffer</p><p></p><p><strong>Zubereitung</strong></p><p>Nudeln kochen, Zitronenschale in Butter schwenken, mit etwas Nudelwasser und Parmesan cremig rühren.</p>');
        $note($books, '<p>Atomic Habits</p><p>Kleine Gewohnheiten, die sich aufsummieren. <em>Mach es offensichtlich, attraktiv, einfach, befriedigend.</em></p>');
        $note($knowledge, '<p>Zettelkasten-Methode</p><p>Eine Idee pro Notiz, Notizen untereinander verweisen – genau dafür gibt es Verweise mit doppelten eckigen Klammern und die Galaxie.</p>');
        $note($inbox, '<p>Idee: Fahrradtour am Wochenende</p>');
        $note(null, '<p>Willkommen in der Demo</p><p>Alles hier funktioniert wie in Notes – probier es aus. Die Demo-Daten werden nach 24 Stunden gelöscht.</p><p data-check="0">Eine Notiz anlegen</p><p data-check="0">Die Galaxie öffnen</p><p data-check="0">Einen Termin im Kalender eintragen</p>', ['pinned' => true]);
        $note(null, '<p>Einkauf</p><p data-check="0">Milch</p><p data-check="0">Brot</p><p data-check="1">Kaffee</p>');

        $note($trip, '<p>Flug nach Lissabon</p>', ['type' => 'event', 'properties' => [
            'start' => $day(12, '07:30'), 'end' => $day(12, '10:05'), 'location' => 'Flughafen', 'calendar' => 'Privat', 'attendees' => [$tom->id],
        ]]);
        $note($projects, '<p>Projekt-Besprechung</p>', ['type' => 'event', 'properties' => [
            'start' => $day(2, '10:00'), 'end' => $day(2, '11:00'), 'calendar' => 'Arbeit', 'repeat' => 'Wöchentlich', 'attendees' => [$tom->id],
        ]]);
        $note($garden, '<p>Gartentag</p>', ['type' => 'event', 'properties' => [
            'start' => $day(5, '00:00'), 'end' => $day(6, '23:59'), 'all_day' => true, 'attendees' => [$anna->id],
        ]]);

        // A pinboard of the projects with a red string.
        $board = new Board(['name' => 'Projekt-Pinwand', 'folder_id' => $projects->id]);
        $board->user_id = $user->id;
        $board->save();
        $ids = $user->notes()->whereIn('folder_id', [$garden->id, $trip->id])->whereNull('type')->orderBy('id')->limit(3)->pluck('id')->all();
        if (count($ids) === 3) {
            $link = new BoardLink;
            $link->forceFill(['board_id' => $board->id, 'from_note_id' => min($ids[0], $ids[2]), 'to_note_id' => max($ids[0], $ids[2])])->save();
        }
    }
}

<?php

namespace App\Actions\Remote;

use App\Mcp\NotesKnowledge;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Turns a spoken (or typed) sentence into an app command:
 *
 * - „Öffne Notiz Motor DS“            → open note
 * - „Zeig mir den Ordner Technik“     → show folder (galaxy: fly there)
 * - „Zeige Cluster Audi“              → show folder
 * - „Öffne die Notiz über Ölwechsel“  → title first, then the note text
 * - „Suche Ölwechsel“                 → search
 * - „Zoom rein“, „Alles zeigen“, „Drehen aus“, „Fäden aus“, „Zurück“ → view commands
 * - „Öffne die Galaxie“ / „Startseite“ → open the view
 *
 * Names are matched loosely against the user's own folders, notes and boards
 * (case, accents and small speech errors don't matter). If several fit about
 * equally well, the result lists them as choices.
 */
class ParseVoiceCommand
{
    private const OPEN = '(?:öffne|öffnen|öffnet|oeffne|mach(?:e)?(?:\s+mal)?(?:\s+auf)?|geh(?:e)?\s+(?:zu|zum|zur|in|ins|auf)|wechsle\s+(?:zu|zum|zur|in)|navigiere\s+(?:zu|zum|zur)|lade|starte)';

    private const SHOW = '(?:zeig(?:e)?(?:\s+mir)?|zoom(?:e)?\s+(?:zu|zum|zur|auf|an)|flieg(?:e)?\s+(?:zu|zum|zur)|wo\s+ist|finde|markiere|springe?\s+(?:zu|zum|zur))';

    private const SEARCH = '(?:such(?:e)?(?:\s+nach)?|durchsuche(?:\s+nach)?)';

    private const TYPES = [
        'notiz' => 'note', 'notizen' => 'note', 'note' => 'note', 'eintrag' => 'note',
        'ordner' => 'folder', 'cluster' => 'folder', 'unterordner' => 'folder', 'sternhaufen' => 'folder',
        'pinwand' => 'board', 'pinnwand' => 'board', 'board' => 'board',
    ];

    /** Commands that act on the current view – pattern => [action, text, message]. */
    private const VIEW = [
        '/^(?:zoom(?:e)?\s*(?:rein|hinein|ran|heran|näher|in)|(?:rein|hinein|heran|ran)\s*zoomen|reinzoomen|heranzoomen|ranzoomen|näher(?:\s+ran)?|vergrößer(?:n|e)?|größer)$/u' => ['view', 'zoom-in', 'Zoome rein'],
        '/^(?:zoom(?:e)?\s*(?:raus|heraus|hinaus|weg|out)|(?:raus|heraus)\s*zoomen|rauszoomen|herauszoomen|weiter\s+weg|verkleiner(?:n|e)?|kleiner)$/u' => ['view', 'zoom-out', 'Zoome raus'],
        '/^(?:alles(?:\s+zeigen)?|zeig(?:e)?\s+(?:mir\s+)?alles|gesamtansicht|ganze\s+galaxie|(?:die\s+)?ganze\s+ansicht|zentrieren|mitte)$/u' => ['view', 'overview', 'Zeige alles'],
        '/^(?:(?:drehen|drehung|rotation)\s+(?:aus|stopp|stop|anhalten|beenden)|(?:stopp|stop|halt)\s+(?:drehen|drehung|rotation)|nicht\s+(?:mehr\s+)?drehen|anhalten|pause)$/u' => ['view', 'rotate-off', 'Drehen aus'],
        '/^(?:dreh(?:en|e)?(?:\s+ein)?|drehung|rotation|(?:weiter|wieder)\s+drehen|starte?\s+(?:das\s+)?drehen)$/u' => ['view', 'rotate-on', 'Drehen an'],
        '/^(?:(?:fäden|faeden|verbindungen|linien)\s+(?:aus|weg|ausblenden|verstecken)|keine\s+(?:fäden|verbindungen|linien))$/u' => ['view', 'links-off', 'Fäden aus'],
        '/^(?:fäden|faeden|verbindungen|linien)(?:\s+(?:ein|zeigen|einblenden))?$/u' => ['view', 'links-on', 'Fäden an'],
        '/^(?:schließ(?:en|e)?|karte\s+(?:schließen|zu)|zu(?:machen)?)$/u' => ['view', 'close', 'Schließe die Karte'],
        '/^(?:zurück|geh(?:e)?\s+zurück|eine\s+seite\s+zurück|vorherige\s+seite)$/u' => ['back', null, 'Zurück'],
        '/^(?:stopp|stop|fertig|ende|beenden|aufhören|danke|tschüss|nicht\s+mehr\s+zuhören)$/u' => ['stop', null, 'Zuhören beendet'],
    ];

    /** Words that don't help finding a note by its text. */
    private const STOPWORDS = ['der', 'die', 'das', 'den', 'dem', 'des', 'ein', 'eine', 'einen', 'einem', 'einer', 'und', 'oder', 'mit', 'von', 'vom', 'zum', 'zur', 'für', 'über', 'ueber', 'auf', 'aus', 'bei', 'mein', 'meine', 'meinen', 'meinem', 'meiner', 'ich', 'mir', 'wo', 'was', 'wie', 'steht', 'drin', 'notiz', 'ordner'];

    private ?NotesKnowledge $knowledge = null;

    /**
     * @return array{ok: bool, message: string, command: array{action: string, type: string|null, target_id: int|null, text: string|null}|null, choices: list<array{label: string, detail: string, command: array{action: string, type: string|null, target_id: int|null, text: string|null}}>}
     */
    public function handle(User $user, string $sentence): array
    {
        $this->knowledge = new NotesKnowledge($user);
        $said = $this->clean($sentence);
        if ($said === '') {
            return $this->fail('Ich habe nichts verstanden.');
        }

        foreach (self::VIEW as $pattern => [$viewAction, $text, $message]) {
            if (preg_match($pattern, $said)) {
                return $this->ok($message, $viewAction, null, null, $text);
            }
        }

        $action = 'show';
        if (preg_match('/^'.self::SEARCH.'\s+(.+)$/u', $said, $m)) {
            $term = trim((string) preg_replace('/^(?:den|die|das|dem|der|meine?[nrm]?)\s+/u', '', $m[1]));

            return $term === ''
                ? $this->fail('Wonach soll ich suchen?')
                : $this->ok("Suche nach „{$term}“", 'search', null, null, $term);
        }
        if (preg_match('/^'.self::OPEN.'\s+(.+)$/u', $said, $m)) {
            $action = 'open';
            $said = $m[1];
        } elseif (preg_match('/^'.self::SHOW.'\s+(.+)$/u', $said, $m)) {
            $said = $m[1];
        }

        // Articles and fillers between verb and name.
        $said = trim((string) preg_replace('/^(?:(?:mir|mal|bitte|den|die|das|dem|der|zum|zur|meine?[nrm]?)\s+)+/u', '', $said));

        if (preg_match('/^(?:galaxie|galaxy|sternenkarte|3d[- ]?ansicht)$/u', $said)) {
            return $this->ok('Öffne die Galaxie', 'open', 'galaxy');
        }
        if (preg_match('/^(?:startseite|start|übersicht|alle\s+notizen|home)$/u', $said)) {
            return $this->ok('Öffne die Startseite', 'open', 'home');
        }

        $type = null;
        $words = preg_split('/\s+/u', $said) ?: [];
        if (isset($words[0], self::TYPES[$words[0]])) {
            $type = self::TYPES[array_shift($words)];
            $said = implode(' ', $words);
        }
        // „Ordner namens Technik“, „Notiz über den Motor“, „Notiz mit dem Titel …“
        $said = (string) preg_replace('/^(?:namens|genannt|mit\s+dem\s+(?:namen|titel)|zu(?:m|r)?|über|von|vom|für|wegen)\s+/u', '', $said);
        $said = trim((string) preg_replace('/^(?:den|die|das|dem|der)\s+/u', '', $said));

        if ($said === '') {
            return $this->fail('Welche '.match ($type) {
                'folder' => 'Ordner',
                'board' => 'Pinwand',
                default => 'Notiz',
            }.' meinst du?');
        }

        $matches = $this->rank($user, $said, $type);
        if ($matches === [] && ($type === null || $type === 'note')) {
            $matches = $this->searchText($user, $said);
        }
        if ($matches === []) {
            return $this->fail("Nichts gefunden zu „{$said}“.");
        }

        $best = $matches[0];
        $close = array_values(array_filter(
            $matches,
            fn (array $match) => $match['score'] >= $best['score'] - 6,
        ));
        $verb = $action === 'open' ? 'Öffne' : 'Zeige';

        if (count($close) > 1 && ($best['score'] < 95 || $close[1]['score'] >= $best['score'] - 0.5)) {
            $choices = array_map(fn (array $match) => [
                'label' => $match['name'],
                'detail' => $this->label($match['type']).' · '.$this->path($match),
                'command' => ['action' => $action, 'type' => $match['type'], 'target_id' => $match['id'], 'text' => null],
            ], array_slice($close, 0, 5));

            return [
                'ok' => false,
                'message' => 'Mehrere passen – welche meinst du? (z. B. „die erste“)',
                'command' => null,
                'choices' => $choices,
            ];
        }

        return $this->ok("{$verb} {$this->label($best['type'])} „{$best['name']}“", $action, $best['type'], $best['id']);
    }

    /**
     * The user's folders, boards and notes whose name fits, best first.
     *
     * @return list<array{type: string, id: int, name: string, parent: int|null, score: float}>
     */
    public function rank(User $user, string $query, ?string $type = null): array
    {
        $needle = $this->normalize($query);
        if ($needle === '') {
            return [];
        }

        $candidates = [];
        if ($type === null || $type === 'folder') {
            foreach ($user->folders()->get(['id', 'name', 'parent_id']) as $folder) {
                $candidates[] = ['type' => 'folder', 'id' => $folder->id, 'name' => $folder->name, 'parent' => $folder->parent_id, 'rank' => 3];
            }
        }
        if ($type === null || $type === 'board') {
            foreach ($user->boards()->get(['id', 'name', 'folder_id']) as $board) {
                $candidates[] = ['type' => 'board', 'id' => $board->id, 'name' => $board->name, 'parent' => $board->folder_id, 'rank' => 2];
            }
        }
        if ($type === null || $type === 'note') {
            foreach ($user->notes()->where('title', '!=', '')->latest('updated_at')->limit(5000)->get(['id', 'title', 'folder_id']) as $note) {
                $candidates[] = ['type' => 'note', 'id' => $note->id, 'name' => $note->title, 'parent' => $note->folder_id, 'rank' => 1];
            }
        }

        $matches = [];
        foreach ($candidates as $candidate) {
            $score = $this->score($needle, $this->normalize($candidate['name']));
            if ($score <= 0) {
                continue;
            }
            // Same score: folders before boards before notes, as the bigger "places".
            $matches[] = [
                'type' => $candidate['type'],
                'id' => $candidate['id'],
                'name' => $candidate['name'],
                'parent' => $candidate['parent'],
                'score' => $score + $candidate['rank'] / 100,
            ];
        }
        usort($matches, fn (array $a, array $b) => $b['score'] <=> $a['score']);

        return array_slice($matches, 0, 8);
    }

    /**
     * Notes whose text contains all the meaningful words – „Notiz über den Ölwechsel“.
     *
     * @return list<array{type: string, id: int, name: string, parent: int|null, score: float}>
     */
    private function searchText(User $user, string $query): array
    {
        $words = array_values(array_filter(
            preg_split('/\s+/u', mb_strtolower($query)) ?: [],
            fn (string $word) => mb_strlen($word) >= 3 && ! in_array($word, self::STOPWORDS, true),
        ));
        if ($words === []) {
            return [];
        }

        $notes = $user->notes();
        foreach (array_slice($words, 0, 6) as $word) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $word).'%';
            $notes->where(fn ($q) => $q->whereRaw('lower(body_text) like ?', [$like])->orWhereRaw('lower(title) like ?', [$like]));
        }

        $matches = [];
        foreach ($notes->latest('updated_at')->limit(5)->get(['id', 'title', 'folder_id']) as $note) {
            $matches[] = [
                'type' => 'note',
                'id' => $note->id,
                'name' => $note->title !== '' ? $note->title : 'Neue Notiz',
                'parent' => $note->folder_id,
                'score' => 60.0,
            ];
        }

        return $matches;
    }

    /** 0 = no match, up to 100 = identical. */
    private function score(string $needle, string $name): float
    {
        if ($name === '') {
            return 0;
        }
        if ($name === $needle) {
            return 100;
        }
        if (str_starts_with($name, $needle)) {
            return 90 - min(10, (mb_strlen($name) - mb_strlen($needle)) / 4);
        }
        if (str_contains($name, $needle)) {
            return 80 - min(10, (mb_strlen($name) - mb_strlen($needle)) / 4);
        }

        $words = array_values(array_filter(explode(' ', $needle)));
        $nameWords = array_filter(explode(' ', $name));
        $hits = 0;
        foreach ($words as $word) {
            foreach ($nameWords as $nameWord) {
                if ($nameWord === $word || (mb_strlen($word) >= 4 && (str_starts_with($nameWord, $word) || levenshtein($word, $nameWord) <= 1))) {
                    $hits++;
                    break;
                }
            }
        }
        if ($words !== [] && $hits === count($words)) {
            return 70;
        }

        // Speech recognition often mishears a letter or two.
        similar_text($needle, $name, $percent);
        if ($percent >= 72) {
            return $percent * 0.8;
        }
        if (count($words) >= 2 && $hits / count($words) >= 0.5) {
            return 50 * $hits / count($words);
        }

        return 0;
    }

    /** @param  array{type: string, parent: int|null}  $match */
    private function path(array $match): string
    {
        $path = $this->knowledge?->path($match['parent']) ?? '';

        return $path === '(ohne Ordner)' ? 'Startseite' : $path;
    }

    private function label(string $type): string
    {
        return match ($type) {
            'folder' => 'Ordner',
            'board' => 'Pinwand',
            default => 'Notiz',
        };
    }

    /** Lowercase, no accents, no punctuation, single spaces. */
    private function normalize(string $text): string
    {
        $text = Str::lower(Str::ascii(str_replace(['ß', 'ẞ'], 'ss', $text)));

        return trim((string) preg_replace(['/[^a-z0-9]+/', '/\s+/'], [' ', ' '], $text));
    }

    private function clean(string $sentence): string
    {
        $text = mb_strtolower(trim($sentence));
        $text = (string) preg_replace('/[.!?,;:„“"»«]+/u', ' ', $text);
        $text = (string) preg_replace('/^(?:hey\s+|hallo\s+|ok(?:ay)?\s+)?(?:claude|notes)\s+/u', '', trim($text));
        $text = (string) preg_replace('/^(?:bitte|kannst\s+du(?:\s+mir)?|könntest\s+du(?:\s+mir)?|und\s+jetzt|jetzt|dann|noch)\s+/u', '', $text);
        $text = (string) preg_replace('/\s+(?:bitte|an|auf|mal)$/u', '', trim($text));

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /** @return array{ok: true, message: string, command: array{action: string, type: string|null, target_id: int|null, text: string|null}, choices: list<never>} */
    private function ok(string $message, string $action, ?string $type = null, ?int $id = null, ?string $text = null): array
    {
        return ['ok' => true, 'message' => $message, 'command' => ['action' => $action, 'type' => $type, 'target_id' => $id, 'text' => $text], 'choices' => []];
    }

    /** @return array{ok: false, message: string, command: null, choices: list<never>} */
    private function fail(string $message): array
    {
        return ['ok' => false, 'message' => $message, 'command' => null, 'choices' => []];
    }
}

<?php

namespace App\Actions\Remote;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * Turns a spoken (or typed) sentence into an app command:
 *
 * - „Öffne Notiz Motor DS“            → open note
 * - „Zeig mir den Ordner Technik“     → show folder (galaxy: fly there)
 * - „Zeige Cluster Audi“              → show folder
 * - „Suche Ölwechsel“                 → search
 * - „Öffne die Galaxie“ / „Startseite“ → open the view
 *
 * Names are matched loosely against the user's own folders, notes and boards
 * (case, accents and small speech errors don't matter).
 */
class ParseVoiceCommand
{
    private const OPEN = '(?:öffne|öffnen|öffnet|oeffne|mach(?:e)?(?:\s+mal)?(?:\s+auf)?|geh(?:e)?\s+(?:zu|zum|zur|in|ins|auf)|wechsle\s+(?:zu|zum|zur|in)|navigiere\s+(?:zu|zum|zur)|lade|starte)';

    private const SHOW = '(?:zeig(?:e)?(?:\s+mir)?|zoom(?:e)?\s+(?:zu|auf|in|an)|flieg(?:e)?\s+(?:zu|zum|zur)|wo\s+ist|finde|markiere|springe?\s+zu)';

    private const SEARCH = '(?:such(?:e)?(?:\s+nach)?|durchsuche(?:\s+nach)?)';

    private const TYPES = [
        'notiz' => 'note', 'notizen' => 'note', 'note' => 'note', 'eintrag' => 'note',
        'ordner' => 'folder', 'cluster' => 'folder', 'unterordner' => 'folder', 'sternhaufen' => 'folder',
        'pinwand' => 'board', 'pinnwand' => 'board', 'board' => 'board',
    ];

    /**
     * @return array{ok: bool, message: string, command: array{action: string, type: string|null, target_id: int|null, text: string|null}|null}
     */
    public function handle(User $user, string $sentence): array
    {
        $said = $this->clean($sentence);
        if ($said === '') {
            return $this->fail('Ich habe nichts verstanden.');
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
            // „Ordner namens Technik“, „Notiz über den Motor“, „Notiz mit dem Titel …“
            $rest = implode(' ', $words);
            $rest = (string) preg_replace('/^(?:namens|genannt|mit\s+dem\s+(?:namen|titel)|zu(?:m|r)?|über|von|vom|für)\s+/u', '', $rest);
            $said = trim((string) preg_replace('/^(?:den|die|das|dem|der)\s+/u', '', $rest));
        }

        if ($said === '') {
            return $this->fail('Welche '.match ($type) {
                'folder' => 'Ordner',
                'board' => 'Pinwand',
                default => 'Notiz',
            }.' meinst du?');
        }

        $target = $this->find($user, $said, $type);
        if ($target === null) {
            return $this->fail("Nichts gefunden zu „{$said}“.");
        }

        $label = match ($target['type']) {
            'folder' => 'Ordner',
            'board' => 'Pinwand',
            default => 'Notiz',
        };
        $verb = $action === 'open' ? 'Öffne' : 'Zeige';

        return $this->ok("{$verb} {$label} „{$target['name']}“", $action, $target['type'], $target['id']);
    }

    /**
     * Best match among the user's folders, boards and notes.
     *
     * @return array{type: string, id: int, name: string}|null
     */
    public function find(User $user, string $query, ?string $type = null): ?array
    {
        $needle = $this->normalize($query);
        if ($needle === '') {
            return null;
        }

        $candidates = [];
        if ($type === null || $type === 'folder') {
            foreach ($user->folders()->get(['id', 'name']) as $folder) {
                $candidates[] = ['type' => 'folder', 'id' => $folder->id, 'name' => $folder->name, 'rank' => 3];
            }
        }
        if ($type === null || $type === 'board') {
            foreach ($user->boards()->get(['id', 'name']) as $board) {
                $candidates[] = ['type' => 'board', 'id' => $board->id, 'name' => $board->name, 'rank' => 2];
            }
        }
        if ($type === null || $type === 'note') {
            foreach ($user->notes()->where('title', '!=', '')->latest('updated_at')->limit(5000)->get(['id', 'title']) as $note) {
                $candidates[] = ['type' => 'note', 'id' => $note->id, 'name' => $note->title, 'rank' => 1];
            }
        }

        $best = null;
        $bestScore = 0.0;
        foreach ($candidates as $candidate) {
            $score = $this->score($needle, $this->normalize($candidate['name']));
            if ($score <= 0) {
                continue;
            }
            // Same score: folders before boards before notes, as the bigger "places".
            $score += $candidate['rank'] / 100;
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $candidate;
            }
        }

        return $best === null ? null : ['type' => $best['type'], 'id' => $best['id'], 'name' => $best['name']];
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

        $words = array_filter(explode(' ', $needle));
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
        if ($words !== [] && $hits / count($words) >= 0.5 && count($words) >= 2) {
            return 50 * $hits / count($words);
        }

        return 0;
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
        $text = (string) preg_replace('/^(?:hey\s+|hallo\s+|ok(?:ay)?\s+)?(?:claude|notes)\s+/u', '', $text);
        $text = (string) preg_replace('/^(?:bitte|kannst\s+du(?:\s+mir)?|könntest\s+du(?:\s+mir)?)\s+/u', '', $text);
        $text = (string) preg_replace('/\s+(?:bitte|an|auf)$/u', '', trim($text));

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /** @return array{ok: true, message: string, command: array{action: string, type: string|null, target_id: int|null, text: string|null}} */
    private function ok(string $message, string $action, ?string $type = null, ?int $id = null, ?string $text = null): array
    {
        return ['ok' => true, 'message' => $message, 'command' => ['action' => $action, 'type' => $type, 'target_id' => $id, 'text' => $text]];
    }

    /** @return array{ok: false, message: string, command: null} */
    private function fail(string $message): array
    {
        return ['ok' => false, 'message' => $message, 'command' => null];
    }
}

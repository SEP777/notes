<?php

namespace App\Support;

use App\Models\Folder;
use App\Models\Note;

/**
 * Folder suggestions while writing (milestone 8): which of the user's own
 * folders fits a note better than the one it is in? Purely algorithmic:
 *
 * - keywords: words of the note that several notes of a folder also use
 *   (weighted by how rare the word is across all notes),
 * - type: share of notes of the same type in the folder,
 * - links: notes this one links to (text or properties) or is linked from.
 *
 * Only folders that score clearly and better than the current folder are
 * suggested; the inbox is never a target.
 */
class FolderSuggestions
{
    public const MAX = 3;

    /** Below this a folder is not suggested (roughly: two keywords shared by several notes). */
    public const MIN_SCORE = 1.0;

    /** shortcut: only the most recent notes are compared, raise if large accounts miss folders. */
    private const SAMPLE = 3000;

    private const TYPE_WEIGHT = 2.0;

    private const LINK_WEIGHT = 1.5;

    private const STOPWORDS = ['aber', 'alle', 'allem', 'allen', 'aller', 'alles', 'also', 'andere', 'anderen', 'anderer', 'auch', 'bevor', 'bitte', 'bist', 'dann', 'darum', 'dass', 'dein', 'deine', 'deinen', 'dich', 'dies', 'diese', 'diesem', 'diesen', 'dieser', 'dieses', 'doch', 'dort', 'durch', 'eine', 'einem', 'einen', 'einer', 'eines', 'einfach', 'etwa', 'etwas', 'euch', 'euer', 'gegen', 'gestern', 'gibt', 'habe', 'haben', 'hast', 'hatte', 'heute', 'hier', 'hinter', 'http', 'https', 'ihre', 'ihren', 'ihrer', 'immer', 'jede', 'jeden', 'jeder', 'jedes', 'jetzt', 'kann', 'kein', 'keine', 'können', 'machen', 'mehr', 'mein', 'meine', 'meinem', 'meinen', 'mich', 'morgen', 'muss', 'nach', 'neben', 'nicht', 'noch', 'nur', 'oder', 'ohne', 'okay', 'schon', 'sehr', 'sein', 'seine', 'seinen', 'sich', 'sind', 'soll', 'sollte', 'über', 'unter', 'viel', 'viele', 'wann', 'warum', 'weil', 'wenn', 'werden', 'wieder', 'wird', 'wurde', 'zwischen'];

    /**
     * @return list<array{id: int, name: string, path: string, color: string|null, reason: string}>
     */
    public static function for(Note $note): array
    {
        $user = $note->user;
        $words = self::words($note->title.' '.$note->body_text);
        $linked = array_flip([
            ...NoteLinks::targets($note->body),
            ...NoteTypes::targets($note->type, $note->properties ?? []),
            ...NoteLinks::backlinks($note)->modelKeys(),
        ]);
        if ($words === [] && $note->type === null && $linked === []) {
            return [];
        }

        $others = $user->notes()->whereKeyNot($note->id)->whereNotNull('folder_id')
            ->orderByDesc('updated_at')->limit(self::SAMPLE)
            ->get(['id', 'folder_id', 'type', 'title', 'body_text']);

        $size = [];      // folder => notes
        $hits = [];      // folder => word => notes using it
        $df = [];        // word => notes using it (all folders)
        $sameType = [];  // folder => notes of the note's type
        $links = [];     // folder => linked notes
        foreach ($others as $other) {
            $f = (int) $other->folder_id;
            $size[$f] = ($size[$f] ?? 0) + 1;
            foreach (array_intersect_key(array_flip(self::words($other->title.' '.$other->body_text)), $words) as $word => $_) {
                $hits[$f][$word] = ($hits[$f][$word] ?? 0) + 1;
                $df[$word] = ($df[$word] ?? 0) + 1;
            }
            if ($note->type !== null && $other->type === $note->type) {
                $sameType[$f] = ($sameType[$f] ?? 0) + 1;
            }
            if (isset($linked[$other->id])) {
                $links[$f] = ($links[$f] ?? 0) + 1;
            }
        }

        $total = max(1, $others->count());
        $scores = [];
        $reasons = [];
        foreach ($size as $f => $n) {
            $byWord = [];
            foreach ($hits[$f] ?? [] as $word => $count) {
                // A word used by a single note of the folder is chance, not a theme.
                if ($count >= 2) {
                    $byWord[$word] = $count / ($n + 1) * log(1 + $total / $df[$word]);
                }
            }
            arsort($byWord);
            $type = isset($sameType[$f]) ? self::TYPE_WEIGHT * $sameType[$f] / $n : 0.0;
            $link = self::LINK_WEIGHT * ($links[$f] ?? 0);
            $scores[$f] = array_sum($byWord) + $type + $link;

            $reasons[$f] = array_values(array_filter([
                $byWord !== [] ? 'Stichworte: '.implode(', ', array_slice(array_keys($byWord), 0, 3)) : null,
                $type >= 1 ? 'viele Notizen gleichen Typs' : null,
                $link > 0 ? 'verknüpfte Notizen' : null,
            ]));
        }

        $current = $note->folder_id !== null ? ($scores[$note->folder_id] ?? 0.0) : 0.0;
        $candidates = array_filter(
            $scores,
            fn (float $score, int $f) => $score >= self::MIN_SCORE && $score > $current
                && $f !== $note->folder_id && $f !== $user->inbox_folder_id,
            ARRAY_FILTER_USE_BOTH,
        );
        arsort($candidates);
        $candidates = array_slice($candidates, 0, self::MAX, true);
        if ($candidates === []) {
            return [];
        }

        $folders = $user->folders()->get(['id', 'name', 'color', 'parent_id'])->keyBy('id');

        return array_values(array_map(fn (int $f) => [
            'id' => $f,
            'name' => $folders[$f]->name,
            'path' => self::path($folders->all(), $f),
            'color' => $folders[$f]->color,
            'reason' => implode(' · ', $reasons[$f]),
        ], array_keys($candidates)));
    }

    /**
     * Lower-case words of at least four letters, without common filler words.
     *
     * @return array<string, true>
     */
    public static function words(string $text): array
    {
        preg_match_all('/\p{L}[\p{L}\p{N}]{3,}/u', mb_strtolower(mb_substr($text, 0, 20000)), $m);
        $words = array_fill_keys($m[0], true);

        return array_diff_key($words, array_flip(self::STOPWORDS));
    }

    /** @param  array<int, Folder>  $folders */
    private static function path(array $folders, int $id): string
    {
        $names = [];
        $f = $folders[$id] ?? null;
        while ($f !== null && count($names) < 50) {
            array_unshift($names, $f->name);
            $f = $f->parent_id !== null ? ($folders[$f->parent_id] ?? null) : null;
        }

        return implode(' › ', $names);
    }
}

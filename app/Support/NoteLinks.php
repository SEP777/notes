<?php

namespace App\Support;

use App\Models\Note;
use Illuminate\Database\Eloquent\Collection;

/**
 * Links between notes inside the text: `<a data-note="ID">Titel</a>`
 * (written as [[Titel]]). Every link is also a string on the owner's galaxy
 * board, so it shows up in the galaxy.
 *
 * - Links only ever point to notes of the same account (others are unwrapped).
 * - Plain "[[Titel]]" in the text becomes a link when exactly one own note
 *   has that title (from the editor, Claude, sharing, imports).
 * - Strings are only added, never removed: a string may also have been drawn
 *   by hand on the galaxy board.
 */
class NoteLinks
{
    private const LINK = '#<a data-note="(\d+)">(.*?)</a>#s';

    /** Clean and resolve the links of a note's body (before saving). */
    public static function prepare(Note $note): void
    {
        $body = $note->body;
        if (! str_contains($body, 'data-note=') && ! str_contains($body, '[[')) {
            return;
        }

        $own = self::ownNotes($note);

        // Links to notes of other accounts (or deleted ones) become plain text.
        $body = (string) preg_replace_callback(self::LINK, fn (array $m) => isset($own['ids'][(int) $m[1]]) && (int) $m[1] !== $note->id
            ? $m[0]
            : $m[2], $body);

        // [[Titel]] in the text: link it when the title is unique.
        $body = (string) preg_replace_callback('/\[\[([^\[\]<>]{1,200})\]\]/u', function (array $m) use ($own, $note) {
            $key = mb_strtolower(trim(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            $ids = $own['titles'][$key] ?? [];
            $ids = array_values(array_filter($ids, fn (int $id) => $id !== $note->id));

            return count($ids) === 1
                ? '<a data-note="'.$ids[0].'">'.htmlspecialchars(trim(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8')), ENT_QUOTES | ENT_HTML5, 'UTF-8').'</a>'
                : $m[0];
        }, $body);

        $note->body = $body;
    }

    /**
     * Ids of the notes this body links to.
     *
     * @return list<int>
     */
    public static function targets(string $body): array
    {
        preg_match_all(self::LINK, $body, $m);

        return array_values(array_unique(array_map('intval', $m[1])));
    }

    /** Add a galaxy-board string for every link (after saving). */
    public static function sync(Note $note): void
    {
        // [[Verweise]] in the text and note references in the properties.
        $targets = array_filter(
            array_unique([...self::targets($note->body), ...NoteTypes::targets($note->type, $note->properties ?? [])]),
            fn (int $id) => $id !== $note->id,
        );
        if ($targets === []) {
            return;
        }
        $board = $note->user->galaxyBoard();
        foreach ($targets as $target) {
            $board->links()->firstOrCreate([
                'from_note_id' => min($note->id, $target),
                'to_note_id' => max($note->id, $target),
            ]);
        }
    }

    /**
     * Own notes that link to this one.
     *
     * @return Collection<int, Note>
     */
    public static function backlinks(Note $note): Collection
    {
        return Note::query()
            ->where('user_id', $note->user_id)
            ->whereKeyNot($note->id)
            ->where('body', 'like', '%data-note="'.$note->id.'"%')
            ->orderBy('title')
            ->get(['id', 'title', 'folder_id']);
    }

    /**
     * Replace link targets by a map (import); unknown targets become text.
     *
     * @param  array<int, int>  $map
     */
    public static function remap(string $body, array $map): string
    {
        return (string) preg_replace_callback(self::LINK, fn (array $m) => isset($map[(int) $m[1]])
            ? '<a data-note="'.$map[(int) $m[1]].'">'.$m[2].'</a>'
            : $m[2], $body);
    }

    /** @return array{ids: array<int, true>, titles: array<string, list<int>>} */
    private static function ownNotes(Note $note): array
    {
        $ids = [];
        $titles = [];
        foreach (Note::query()->where('user_id', $note->user_id)->get(['id', 'title']) as $row) {
            $ids[$row->id] = true;
            $titles[mb_strtolower(trim((string) $row->title))][] = $row->id;
        }

        return ['ids' => $ids, 'titles' => $titles];
    }
}

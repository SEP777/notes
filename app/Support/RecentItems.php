<?php

namespace App\Support;

use App\Models\Board;
use App\Models\Note;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * "Zuletzt" in the sidebar: the last opened notes and pinboards, per session (= per device).
 * Only ids live in the session; titles are looked up fresh, so renamed items show their new
 * name and deleted or foreign ones simply drop out.
 */
class RecentItems
{
    public const KEY = 'recent';

    public const MAX = 3;

    public static function push(Request $request, Note|Board $item): void
    {
        $key = ($item instanceof Note ? 'n' : 'b').$item->id;
        $list = array_values(array_diff((array) $request->session()->get(self::KEY, []), [$key]));
        array_unshift($list, $key);
        $request->session()->put(self::KEY, array_slice($list, 0, self::MAX));
    }

    /**
     * @return list<array{kind: 'note'|'board', id: int, title: string, type: string|null}>
     */
    public static function for(User $user, Request $request): array
    {
        $keys = array_slice((array) $request->session()->get(self::KEY, []), 0, self::MAX);
        $ids = ['n' => [], 'b' => []];
        foreach ($keys as $key) {
            if (is_string($key) && preg_match('/^([nb])(\d+)$/', $key, $m)) {
                $ids[$m[1]][] = (int) $m[2];
            }
        }

        $notes = $ids['n'] ? $user->notes()->whereIn('id', $ids['n'])->get(['id', 'title', 'type'])->keyBy('id') : collect();
        $boards = $ids['b'] ? $user->boards()->whereIn('id', $ids['b'])->get(['id', 'name'])->keyBy('id') : collect();

        $items = [];
        foreach ($keys as $key) {
            $id = is_string($key) ? (int) substr($key, 1) : 0;
            if (is_string($key) && str_starts_with($key, 'n') && ($note = $notes->get($id)) instanceof Note) {
                $items[] = ['kind' => 'note', 'id' => $note->id, 'title' => $note->title, 'type' => $note->type];
            } elseif (is_string($key) && str_starts_with($key, 'b') && ($board = $boards->get($id)) instanceof Board) {
                $items[] = ['kind' => 'board', 'id' => $board->id, 'title' => $board->name, 'type' => null];
            }
        }

        return $items;
    }
}

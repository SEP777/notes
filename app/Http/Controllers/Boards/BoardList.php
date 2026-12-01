<?php

namespace App\Http\Controllers\Boards;

use App\Models\Board;
use Illuminate\Support\Collection;

/**
 * Boards as shown in a folder list.
 */
class BoardList
{
    /**
     * @param  Collection<int, Board>  $boards
     * @return list<array{id: int, name: string, notes_count: int, is_galaxy: bool}>
     */
    public static function for(Collection $boards): array
    {
        return array_values($boards->map(fn (Board $board) => [
            'id' => $board->id,
            'name' => $board->name,
            'notes_count' => $board->notesQuery()->count(),
            'is_galaxy' => $board->is_galaxy,
        ])->all());
    }
}

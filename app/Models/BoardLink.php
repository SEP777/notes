<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A string between two notes on a board (from_note_id < to_note_id).
 *
 * @property int $id
 * @property int $board_id
 * @property int $from_note_id
 * @property int $to_note_id
 */
#[Fillable(['from_note_id', 'to_note_id'])]
class BoardLink extends Model
{
    /** @return BelongsTo<Board, $this> */
    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Position and size of a note on one board.
 *
 * @property int $id
 * @property int $board_id
 * @property int $note_id
 * @property int $x
 * @property int $y
 * @property int $width
 * @property int $height
 */
#[Fillable(['note_id', 'x', 'y', 'width', 'height'])]
class BoardNote extends Model
{
    /** @return BelongsTo<Board, $this> */
    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }

    protected function casts(): array
    {
        return ['x' => 'integer', 'y' => 'integer', 'width' => 'integer', 'height' => 'integer'];
    }
}

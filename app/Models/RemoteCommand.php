<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A command for the user's open app windows ("open note 12", "show folder 3").
 * Lives only for a few minutes; windows fetch new ones by polling.
 *
 * @property int $id
 * @property int $user_id
 * @property string $action open|show|search|view|back|changed
 * @property string|null $target_type note|folder|board|galaxy|starmap|home|calendar
 * @property int|null $target_id
 * @property string|null $text
 * @property string|null $device phone|tablet|computer, null = every open window
 * @property Carbon|null $created_at
 */
#[Fillable(['action', 'target_type', 'target_id', 'text'])]
class RemoteCommand extends Model
{
    public const UPDATED_AT = null;

    public const ACTIONS = ['open', 'show', 'search', 'view', 'back', 'changed'];

    /** What a "view" command does in the current view (mainly the galaxy). */
    public const VIEW_ACTIONS = ['zoom-in', 'zoom-out', 'overview', 'rotate-on', 'rotate-off', 'links-on', 'links-off', 'close', 'fullscreen-on', 'fullscreen-off'];

    public const TYPES = ['note', 'folder', 'board', 'galaxy', 'starmap', 'home', 'calendar'];

    protected function casts(): array
    {
        return ['target_id' => 'integer'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array{id: int, action: string, type: string|null, target_id: int|null, text: string|null} */
    public function toClient(): array
    {
        return [
            'id' => $this->id,
            'action' => $this->action,
            'type' => $this->target_type,
            'target_id' => $this->target_id,
            'text' => $this->text,
        ];
    }
}

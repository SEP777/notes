<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A change from the phone (CalDAV) that waits for the user's "Erlauben"
 * (Step 86): a new event, a changed one or a deleted one. Until then the
 * phone is served the proposed version (`data`); rejecting it brings the
 * old one back. Nothing is mass assignable.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $app_password_id
 * @property int|null $note_id
 * @property string $action create|update|delete
 * @property string $uri object name on the phone ("note-12.ics" or the phone's own)
 * @property string $title
 * @property array<string, mixed>|null $properties proposed event fields
 * @property string|null $description text of a new event
 * @property string|null $data the iCalendar the phone sent
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class CalendarChange extends Model
{
    public const ACTIONS = ['create', 'update', 'delete'];

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['properties' => 'array'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Note, $this> */
    public function note(): BelongsTo
    {
        return $this->belongsTo(Note::class);
    }

    /** @return BelongsTo<AppPassword, $this> */
    public function device(): BelongsTo
    {
        return $this->belongsTo(AppPassword::class, 'app_password_id');
    }
}

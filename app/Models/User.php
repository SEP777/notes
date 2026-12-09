<?php

namespace App\Models;

use App\Support\MailSettings;
use App\Support\NoteHtml;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property bool $is_admin
 * @property string $theme
 * @property bool $claude_can_write
 * @property bool $claude_can_delete
 * @property string|null $calendar_token SHA-256 of the secret calendar address
 * @property Carbon|null $calendar_token_at
 * @property bool $calendar_write changes from the phone (CalDAV) allowed
 * @property bool $calendar_auto_approve changes from the phone without asking
 * @property int|null $claude_folder_id
 * @property int|null $inbox_folder_id
 * @property float $galaxy_speed
 * @property bool $is_demo guest account of the demo (App\Support\Demo)
 * @property list<string>|null $sidebar_order
 * @property string $galaxy_view "galaxy" or "map": what was used last
 * @property bool $can_create_types own note types allowed (the admin can switch it off)
 * @property bool $newsletter gets the update newsletter (Meilenstein 9)
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'calendar_token'])]
class User extends Authenticatable implements MustVerifyEmail, OAuthenticatable, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /** @var array<string, mixed> Defaults also before a fresh load (same as the columns). */
    protected $attributes = ['galaxy_speed' => 1, 'galaxy_view' => 'galaxy', 'can_create_types' => true, 'newsletter' => true];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'is_admin' => 'boolean',
            'is_demo' => 'boolean',
            'claude_can_write' => 'boolean',
            'claude_can_delete' => 'boolean',
            'galaxy_speed' => 'float',
            'sidebar_order' => 'array',
            'calendar_token_at' => 'datetime',
            'calendar_write' => 'boolean',
            'calendar_auto_approve' => 'boolean',
            'can_create_types' => 'boolean',
            'newsletter' => 'boolean',
        ];
    }

    /**
     * A broken mail server must not break registration halfway (account
     * created, but not logged in): the verify page says what went wrong.
     */
    public function sendEmailVerificationNotification(): void
    {
        // The admin switched the mail off (MailSettings): nothing to confirm then.
        if (! MailSettings::verifies()) {
            $this->markEmailAsVerified();

            return;
        }
        try {
            parent::sendEmailVerificationNotification();
        } catch (TransportExceptionInterface $e) {
            report($e);
            session()->put('mail_failed', true);
        }
    }

    /** @return HasMany<UserTheme, $this> */
    public function themes(): HasMany
    {
        return $this->hasMany(UserTheme::class);
    }

    /** @return HasMany<NoteType, $this> */
    public function noteTypes(): HasMany
    {
        return $this->hasMany(NoteType::class);
    }

    /** @return HasMany<Folder, $this> */
    public function folders(): HasMany
    {
        return $this->hasMany(Folder::class);
    }

    /** Name of the top-level folder quick and shared notes land in. */
    public const INBOX = 'Eingang';

    /**
     * The inbox for quick notes, shares and new events. Remembered by id, so
     * it may be renamed and moved. Without one, a top-level folder whose
     * name ends in "Eingang" ("Eingang", "00 Eingang") is taken over;
     * otherwise "Eingang" is created.
     */
    public function inbox(): Folder
    {
        $inbox = $this->inbox_folder_id !== null ? $this->folders()->find($this->inbox_folder_id) : null;
        if ($inbox instanceof Folder) {
            return $inbox;
        }

        $inbox = $this->folders()->whereNull('parent_id')->orderBy('id')->get(['id', 'name', 'parent_id'])
            ->first(fn (Folder $f) => preg_match('/(?:^|[\s\d._-])'.preg_quote(mb_strtolower(self::INBOX), '/').'$/u', mb_strtolower(trim($f->name))) === 1);
        if ($inbox instanceof Folder) {
            $this->forceFill(['inbox_folder_id' => $inbox->id])->save();

            return $inbox;
        }

        $inbox = new Folder(['name' => self::INBOX]);
        $inbox->user_id = $this->id;
        $inbox->save();
        $this->forceFill(['inbox_folder_id' => $inbox->id])->save();

        return $inbox;
    }

    /** Name of the folder with what Claude should know about this account. */
    public const CLAUDE_FOLDER = 'Claude';

    /** Subfolders of a new Claude folder: name => what goes in. */
    public const CLAUDE_SUBFOLDERS = [
        'Regeln' => 'wie Claude arbeiten und antworten soll',
        'Begriffe' => 'was bestimmte Wörter und Wünsche bedeuten',
        'Formate' => 'wie Termine, Listen, Rezepte … aussehen sollen',
        'Über mich' => 'was Claude über dich wissen soll',
    ];

    /**
     * The Claude folder: what is in it, Claude reads in every chat (like a
     * CLAUDE.md). Remembered by id, so it may be renamed and moved. Without
     * one, an existing folder called "Claude" is taken over (anywhere in the
     * tree); otherwise a new one with subfolders and a guide note is made.
     */
    public function claudeFolder(): Folder
    {
        $folder = $this->claude_folder_id !== null
            ? $this->folders()->find($this->claude_folder_id)
            : null;
        if ($folder instanceof Folder) {
            return $folder;
        }

        $folder = $this->folders()
            ->whereRaw('lower(name) = ?', [mb_strtolower(self::CLAUDE_FOLDER)])
            ->orderBy('id')
            ->first();
        if (! $folder instanceof Folder) {
            $folder = DB::transaction(fn () => $this->createClaudeFolder());
        }
        $this->forceFill(['claude_folder_id' => $folder->id])->save();

        return $folder;
    }

    private function createClaudeFolder(): Folder
    {
        $folder = new Folder(['name' => self::CLAUDE_FOLDER]);
        $folder->user_id = $this->id;
        $folder->save();

        $lines = [];
        foreach (self::CLAUDE_SUBFOLDERS as $name => $purpose) {
            $sub = new Folder(['name' => $name, 'parent_id' => $folder->id]);
            $sub->user_id = $this->id;
            $sub->save();
            $lines[] = "{$name} – {$purpose}";
        }

        $note = new Note([
            'custom_title' => 'So nutzt Claude diesen Ordner',
            'pinned' => true,
            'folder_id' => $folder->id,
            'body' => NoteHtml::fromPlainText(implode("\n", [
                'Alles in diesem Ordner liest Claude in jedem Chat zuerst und hält sich daran – wie an Anweisungen von dir.',
                '',
                ...$lines,
                '',
                'Beispiel für Begriffe: „Motivierender Wecker“ = Wecker in der Uhr-App mit meinem Spotify-Weckton.',
                'Sagst du Claude „Merk dir …“, legt Claude es hier ab (wenn Ändern erlaubt ist).',
            ])),
        ]);
        $note->user_id = $this->id;
        $note->save();

        return $folder;
    }

    /** @return HasMany<AppPassword, $this> */
    public function appPasswords(): HasMany
    {
        return $this->hasMany(AppPassword::class);
    }

    /** @return HasMany<CalendarChange, $this> */
    public function calendarChanges(): HasMany
    {
        return $this->hasMany(CalendarChange::class);
    }

    /** @return HasMany<Attachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    /** @return HasMany<Board, $this> */
    public function boards(): HasMany
    {
        return $this->hasMany(Board::class);
    }

    /** The fixed galaxy board (created with the account, or on demand). */
    public function galaxyBoard(): Board
    {
        $board = $this->boards()->where('is_galaxy', true)->first();
        if ($board instanceof Board) {
            return $board;
        }

        $board = new Board(['name' => Board::GALAXY_NAME, 'folder_id' => null]);
        $board->user_id = $this->id;
        $board->is_galaxy = true;
        $board->save();

        return $board;
    }

    protected static function booted(): void
    {
        static::created(fn (User $user) => $user->galaxyBoard());
    }

    /** @return HasMany<RemoteCommand, $this> */
    public function remoteCommands(): HasMany
    {
        return $this->hasMany(RemoteCommand::class);
    }

    /** @return HasMany<Note, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }
}

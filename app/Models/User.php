<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;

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
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, OAuthenticatable, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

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
            'claude_can_write' => 'boolean',
            'claude_can_delete' => 'boolean',
        ];
    }

    /** @return HasMany<Folder, $this> */
    public function folders(): HasMany
    {
        return $this->hasMany(Folder::class);
    }

    /** Name of the top-level folder quick and shared notes land in. */
    public const INBOX = 'Eingang';

    /** The top-level folder "Eingang" (found by name, created on demand). */
    public function inbox(): Folder
    {
        $inbox = $this->folders()->whereNull('parent_id')
            ->whereRaw('lower(name) = ?', [mb_strtolower(self::INBOX)])
            ->orderBy('id')
            ->first();
        if ($inbox instanceof Folder) {
            return $inbox;
        }

        $inbox = new Folder(['name' => self::INBOX]);
        $inbox->user_id = $this->id;
        $inbox->save();

        return $inbox;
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

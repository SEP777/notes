<?php

namespace App\Support;

use App\Actions\Users\DeleteUser;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Guest demo: every visitor gets an own short-lived account with sample data
 * (App\Actions\Demo\StartDemo), so everything works like the real app.
 * Things that reach outside the account (Claude, phones, e-mail, password,
 * deleting the account) are refused for demo accounts (BlockInDemo).
 */
final class Demo
{
    /** Hours until a demo account is deleted (notes:prune-demo). */
    public const LIFETIME_HOURS = 24;

    /** At most this many demo accounts at once. */
    public const MAX_ACCOUNTS = 100;

    /** Routes a demo account may see but not use. */
    public const BLOCKED_ROUTES = [
        'profile.update', 'profile.newsletter', 'profile.destroy', 'user-password.update',
        'two-factor.*', 'passkey.store', 'passkey.registration-options', 'passkey.destroy',
        'verification.send', 'password.confirm.store',
        'connector.permissions', 'connector.destroy',
        'devices.*',
        'calendar.subscribe', 'calendar.unsubscribe', 'notes.read-link',
        'passport.*', 'mcp.*',
    ];

    public const MESSAGE = 'In der Demo nicht verfügbar.';

    public static function enabled(): bool
    {
        return DB::table('settings')->where('key', 'demo_enabled')->value('value') === '1';
    }

    public static function setEnabled(bool $enabled): void
    {
        DB::table('settings')->updateOrInsert(
            ['key' => 'demo_enabled'],
            ['value' => $enabled ? '1' : '0', 'updated_at' => now()],
        );
    }

    /** Deletes expired demo accounts with everything in them; returns how many. */
    public static function prune(): int
    {
        $count = 0;
        User::query()->where('is_demo', true)
            ->where('created_at', '<', now()->subHours(self::LIFETIME_HOURS))
            ->each(function (User $user) use (&$count) {
                app(DeleteUser::class)($user);
                $count++;
            });

        return $count;
    }
}

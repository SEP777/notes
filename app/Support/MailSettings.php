<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Schalter des Admins für E-Mails (System → Newsletter): Mailversand
 * allgemein, Bestätigungs-Mail bei der Registrierung, Newsletter jede Woche
 * von selbst. Gespeichert in `settings`, Standard wie vor Meilenstein 9.
 */
final class MailSettings
{
    /** Schlüssel => Standard. */
    public const DEFAULTS = [
        'mail_enabled' => true,
        'verification_mail' => true,
        'newsletter_auto' => false,
    ];

    public static function on(string $key): bool
    {
        $value = DB::table('settings')->where('key', $key)->value('value');

        return $value === null ? self::DEFAULTS[$key] : $value === '1';
    }

    public static function set(string $key, bool $on): void
    {
        DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $on ? '1' : '0', 'updated_at' => now()]);
    }

    /** @return array<string, bool> */
    public static function all(): array
    {
        $stored = DB::table('settings')->whereIn('key', array_keys(self::DEFAULTS))->pluck('value', 'key');

        return array_map(fn (string $key) => isset($stored[$key]) ? $stored[$key] === '1' : self::DEFAULTS[$key],
            array_combine(array_keys(self::DEFAULTS), array_keys(self::DEFAULTS)));
    }

    /** Neue Konten müssen ihre E-Mail nur bestätigen, wenn Notes die Mail dafür auch verschickt. */
    public static function verifies(): bool
    {
        $all = self::all();

        return $all['mail_enabled'] && $all['verification_mail'];
    }
}

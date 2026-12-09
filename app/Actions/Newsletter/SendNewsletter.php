<?php

namespace App\Actions\Newsletter;

use App\Mail\Newsletter;
use App\Models\User;
use App\Support\Changelog;
use App\Support\MailSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Verschickt den Update-Newsletter an alle, die ihn wollen – mit allen
 * Steps seit dem letzten Versand. Danach zählt der Versand als erledigt,
 * auch wenn die Warteschlange einzelne Mails erst später zustellt.
 */
class SendNewsletter
{
    /** @return int Empfänger; 0, wenn nichts Neues da ist oder Mails aus sind */
    public function __invoke(): int
    {
        $items = Changelog::since(self::lastStep());
        if ($items === [] || ! MailSettings::on('mail_enabled')) {
            return 0;
        }

        $count = 0;
        self::recipients()->orderBy('id')->each(function (User $user) use ($items, &$count) {
            // Admin items only for admins; nothing left for this account = no mail.
            $mine = Changelog::for($items, $user->is_admin);
            if ($mine !== []) {
                Mail::to($user)->queue(new Newsletter($mine, $user));
                $count++;
            }
        });

        self::remember('newsletter_last_step', (string) end($items)['step']);
        self::remember('newsletter_sent_at', now()->toIso8601String());
        // Counts only, never addresses or contents.
        Log::info('Newsletter sent', ['recipients' => $count, 'items' => count($items)]);

        return $count;
    }

    /** @return Builder<User> */
    public static function recipients(): Builder
    {
        return User::query()->where('newsletter', true)->where('is_demo', false)->whereNotNull('email_verified_at');
    }

    public static function lastStep(): int
    {
        return (int) DB::table('settings')->where('key', 'newsletter_last_step')->value('value');
    }

    public static function sentAt(): ?string
    {
        $value = DB::table('settings')->where('key', 'newsletter_sent_at')->value('value');

        return is_string($value) ? $value : null;
    }

    /**
     * Was im nächsten Newsletter steht – oder, wenn nichts Neues da ist, die letzten drei als Beispiel.
     *
     * @return list<array{step: int, title: string, text: string, admin: bool}>
     */
    public static function preview(): array
    {
        $items = Changelog::since(self::lastStep());

        return $items !== [] ? $items : array_slice(Changelog::since(0), -3);
    }

    private static function remember(string $key, string $value): void
    {
        DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $value, 'updated_at' => now()]);
    }
}

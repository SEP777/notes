<?php

use App\Models\Attachment;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('notes:make-admin {email}', function (string $email) {
    $user = User::query()->where('email', $email)->first();

    if ($user === null) {
        $this->error("Kein Konto mit der E-Mail {$email}. Bitte zuerst registrieren.");

        return 1;
    }

    $user->forceFill([
        'is_admin' => true,
        'email_verified_at' => $user->email_verified_at ?? now(),
    ])->save();

    $this->info("{$user->name} ist jetzt Admin.");

    return 0;
})->purpose('Grant admin rights (and mark the e-mail as verified)');

Artisan::command('notes:verify-email {email}', function (string $email) {
    $count = User::query()->where('email', $email)->whereNull('email_verified_at')->update(['email_verified_at' => now()]);
    $this->info($count ? 'E-Mail als bestätigt markiert.' : 'Nichts zu tun.');
})->purpose('Mark an e-mail address as verified, e.g. when mail is not configured yet');

// Files whose block was removed from every note (after a day, so undo still
// works) – and files of a note that is gone.
Artisan::command('notes:prune-attachments', function () {
    $removed = 0;
    Attachment::query()->where('created_at', '<', now()->subDay())->orderBy('id')
        ->each(function (Attachment $file) use (&$removed) {
            $used = $file->user->notes()->where('body', 'like', '%data-file="'.$file->id.'"%')->exists();
            if (! $used) {
                $file->delete();
                $removed++;
            }
        });
    $this->info("{$removed} nicht mehr verwendete Dateien gelöscht.");
})->purpose('Delete attached files that no note uses any more');

Schedule::command('notes:prune-attachments')->dailyAt('04:10');

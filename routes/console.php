<?php

use App\Actions\Newsletter\SendNewsletter;
use App\Addons\Addons;
use App\Models\Attachment;
use App\Models\User;
use App\Support\Demo;
use App\Support\MailSettings;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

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

Artisan::command('notes:prune-demo', function () {
    $this->info(Demo::prune().' abgelaufene Demo-Konten gelöscht.');
})->purpose('Delete demo accounts older than a day');

Schedule::command('notes:prune-demo')->hourly();

// Update newsletter (Meilenstein 9): weekly, if the admin switched it on – only when there is something new.
Artisan::command('notes:newsletter {--force : auch ohne den Schalter „jede Woche von selbst“}', function (SendNewsletter $send) {
    if (! $this->option('force') && ! MailSettings::on('newsletter_auto')) {
        $this->info('Der wöchentliche Newsletter ist ausgeschaltet.');

        return 0;
    }
    $this->info($send().' Newsletter verschickt.');

    return 0;
})->purpose('Send the update newsletter with all steps since the last one');

Schedule::command('notes:newsletter')->weeklyOn(1, '9:00')->timezone('Europe/Berlin');

Artisan::command('notes:make-addon {id : a–z, 0–9 und -, z. B. lesezeichen} {--name= : Anzeigename} {--path= : Zielordner (Standard: addons/)}', function (string $id) {
    if (! preg_match('/^[a-z][a-z0-9-]{1,30}$/', $id)) {
        $this->error('Die ID darf nur a–z, 0–9 und - enthalten (2–31 Zeichen, mit Buchstabe vorn).');

        return 1;
    }
    $path = $this->option('path');
    $dir = rtrim(is_string($path) && $path !== '' ? $path : (string) config('notes.addons_path'), '/').'/'.$id;
    if (file_exists($dir)) {
        $this->error("{$dir} gibt es schon.");

        return 1;
    }
    $studly = Str::studly($id);
    $name = $this->option('name');
    $name = is_string($name) && trim($name) !== '' ? trim($name) : Str::headline($id);
    $vars = ['{{id}}' => $id, '{{Studly}}' => $studly, '{{name}}' => $name, '{{voice}}' => mb_strtolower($name), '{{prefix}}' => str_replace('-', '_', $id).'_', '{{api}}' => Addons::API];
    $files = [
        'addon.json' => 'addon.json.stub',
        "src/{$studly}Addon.php" => 'Addon.php.stub',
        'routes/web.php' => 'web.php.stub',
        'database/migrations/'.now()->format('Y_m_d').'_000000_create_'.$vars['{{prefix}}'].'items_table.php' => 'migration.php.stub',
        'resources/js/pages/Index.vue' => 'Index.vue.stub',
        "tests/{$studly}Test.php" => 'Test.php.stub',
        'README.md' => 'README.md.stub',
    ];
    foreach ($files as $target => $stub) {
        File::ensureDirectoryExists(dirname("{$dir}/{$target}"));
        File::put("{$dir}/{$target}", strtr((string) file_get_contents(base_path("stubs/addon/{$stub}")), $vars));
        $this->line("  {$target}");
    }
    $this->info("Addon „{$name}“ angelegt in {$dir}.");
    $this->line('Nächste Schritte: eigenes Git-Repository daraus machen, `npm run build`, unter System → Erweiterungen einschalten.');

    return 0;
})->purpose('Create the skeleton of a new addon (see handbook: Eigenes Addon entwickeln)');

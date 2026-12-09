<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Newsletter\SendNewsletter;
use App\Http\Controllers\Controller;
use App\Mail\Newsletter;
use App\Models\User;
use App\Support\Changelog;
use App\Support\MailSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/** System → Newsletter: Mail-Schalter, Vorschau, Testversand, Versand, wer ihn bekommt (Meilenstein 9). */
class NewsletterController extends Controller
{
    /** Höchstens so viele Adressen pro Testversand. */
    public const MAX_TEST = 5;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        return Inertia::render('admin/Newsletter', [
            'settings' => MailSettings::all(),
            'items' => Changelog::since(SendNewsletter::lastStep()),
            'lastStep' => SendNewsletter::lastStep(),
            'sentAt' => SendNewsletter::sentAt(),
            'recipients' => SendNewsletter::recipients()->count(),
            'me' => $request->user()?->email,
            // shortcut: all accounts at once, fine for a private server; paginate past a few hundred.
            'accounts' => User::query()->where('is_demo', false)->orderBy('name')
                ->get(['id', 'name', 'email', 'newsletter', 'email_verified_at'])
                ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email,
                    'newsletter' => $u->newsletter, 'verified' => $u->email_verified_at !== null])->values(),
        ]);
    }

    public function settings(Request $request): RedirectResponse
    {
        Gate::authorize('viewAny', User::class);
        $data = $request->validate(['key' => ['required', Rule::in(array_keys(MailSettings::DEFAULTS))], 'on' => ['required', 'boolean']]);
        MailSettings::set($data['key'], (bool) $data['on']);
        Log::info('Mail setting changed', ['user_id' => $request->user()?->id, 'key' => $data['key'], 'on' => (bool) $data['on']]);

        return $this->back('Gespeichert.');
    }

    /** Die Mail, wie sie verschickt würde – für die Vorschau im Admin-Bereich. */
    public function preview(Request $request): HttpResponse
    {
        Gate::authorize('viewAny', User::class);

        return response((new Newsletter(SendNewsletter::preview(), $request->user()))->render());
    }

    public function test(Request $request): RedirectResponse
    {
        Gate::authorize('viewAny', User::class);
        $raw = (string) $request->validate(['emails' => ['required', 'string', 'max:500']])['emails'];
        $emails = array_values(array_unique(array_filter(array_map('trim', preg_split('/[,;\s]+/', $raw) ?: []))));
        validator(['emails' => $emails], ['emails' => ['required', 'array', 'max:'.self::MAX_TEST], 'emails.*' => ['email']],
            ['emails.max' => 'Höchstens '.self::MAX_TEST.' Adressen auf einmal.', 'emails.*.email' => 'Das ist keine gültige E-Mail-Adresse: :input'])->validate();
        if (! MailSettings::on('mail_enabled')) {
            return $this->back('Der Mailversand ist ausgeschaltet.', 'error');
        }

        try {
            // Right away (not queued), so a broken mail server shows here.
            Mail::to($emails)->sendNow(new Newsletter(SendNewsletter::preview()));
        } catch (TransportExceptionInterface $e) {
            report($e);

            return $this->back('Die E-Mail konnte gerade nicht gesendet werden.', 'error');
        }
        Log::info('Newsletter test sent', ['user_id' => $request->user()?->id, 'recipients' => count($emails)]);

        return $this->back('Testversand an '.count($emails).(count($emails) === 1 ? ' Adresse' : ' Adressen').' verschickt.');
    }

    public function send(Request $request, SendNewsletter $send): RedirectResponse
    {
        Gate::authorize('viewAny', User::class);
        if (! MailSettings::on('mail_enabled')) {
            return $this->back('Der Mailversand ist ausgeschaltet.', 'error');
        }
        if (Changelog::since(SendNewsletter::lastStep()) === []) {
            return $this->back('Seit dem letzten Newsletter gibt es nichts Neues.', 'info');
        }
        $count = $send();

        return $this->back("Newsletter an {$count} ".($count === 1 ? 'Konto' : 'Konten').' verschickt.');
    }

    public function account(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);
        abort_if($user->is_demo, 404);
        $on = (bool) $request->validate(['newsletter' => ['required', 'boolean']])['newsletter'];
        $user->forceFill(['newsletter' => $on])->save();

        return $this->back($on ? 'Newsletter für dieses Konto an.' : 'Newsletter für dieses Konto aus.');
    }

    private function back(string $message, string $type = 'success'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return to_route('admin.newsletter');
    }
}

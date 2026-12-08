<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Users\DeleteUser;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Like;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/** Accounts for the admin (Step 77). Logs only ids, never mail contents or passwords. */
class UserController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);
        $q = trim((string) $request->query('q', ''));

        // shortcut: no pagination, fine for a private server; paginate past a few hundred accounts.
        $users = User::query()
            ->where('is_demo', false)
            ->withCount('notes')
            ->addSelect(['last_seen' => DB::table('sessions')->selectRaw('max(last_activity)')->whereColumn('sessions.user_id', 'users.id')])
            ->when($q !== '', fn ($query) => Like::where($query, ['name', 'email'], $q))
            ->orderBy('name')
            ->get();

        $actor = $request->user();
        $admins = User::query()->where('is_admin', true)->count();

        return Inertia::render('admin/Users', [
            'q' => $q,
            'users' => $users->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'verified' => $u->email_verified_at !== null,
                'is_admin' => $u->is_admin,
                'can_create_types' => $u->can_create_types,
                'created_at' => $u->created_at?->toIso8601String(),
                // Last request of a session, else the last change to the account.
                'last_seen' => $u->getAttribute('last_seen') !== null
                    ? Carbon::createFromTimestamp((int) $u->getAttribute('last_seen'))->toIso8601String()
                    : $u->updated_at?->toIso8601String(),
                'notes' => (int) $u->getAttribute('notes_count'),
                'me' => $actor?->is($u) ?? false,
                // Same rules as UserPolicy, without a query per row.
                'can_demote' => $u->is_admin && ! $actor?->is($u) && $admins > 1,
                'can_delete' => ! $actor?->is($u) && (! $u->is_admin || $admins > 1),
            ])->values(),
        ]);
    }

    public function verify(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);
        if ($user->email_verified_at === null) {
            $user->markEmailAsVerified();
            $this->log($request, 'E-mail verified by admin', $user);
        }

        return $this->back('E-Mail als bestätigt markiert.');
    }

    public function passwordReset(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);
        try {
            $status = Password::broker()->sendResetLink(['email' => $user->email]);
        } catch (TransportExceptionInterface $e) {
            report($e);

            return $this->back('Die E-Mail konnte gerade nicht gesendet werden.', 'error');
        }
        $this->log($request, 'Password reset mail by admin', $user);

        return $status === Password::RESET_LINK_SENT
            ? $this->back('Mail zum Zurücksetzen des Passworts gesendet.')
            : $this->back('Bitte warte, bevor du es erneut versuchst.', 'error');
    }

    public function admin(Request $request, User $user): RedirectResponse
    {
        $admin = (bool) $request->validate(['admin' => ['required', 'boolean']])['admin'];
        Gate::authorize($admin ? 'update' : 'demote', $user);
        $user->forceFill(['is_admin' => $admin])->save();
        $this->log($request, 'Admin rights changed', $user, ['admin' => $admin]);

        return $this->back($admin ? 'Konto ist jetzt Admin.' : 'Admin-Rechte entzogen.');
    }

    /** Whether the account may create own note types (Step 96); existing ones stay usable. */
    public function types(Request $request, User $user): RedirectResponse
    {
        $allowed = (bool) $request->validate(['allowed' => ['required', 'boolean']])['allowed'];
        Gate::authorize('update', $user);
        $user->forceFill(['can_create_types' => $allowed])->save();
        $this->log($request, 'Own note types switched', $user, ['allowed' => $allowed]);

        return $this->back($allowed ? 'Eigene Typen erlaubt.' : 'Eigene Typen gesperrt.');
    }

    public function destroy(Request $request, User $user, DeleteUser $delete): RedirectResponse
    {
        Gate::authorize('delete', $user);
        $delete($user);
        $this->log($request, 'Account deleted by admin', $user);

        return $this->back('Konto gelöscht.');
    }

    /** @param array<string, mixed> $extra */
    private function log(Request $request, string $message, User $user, array $extra = []): void
    {
        Log::channel('stack')->info($message, ['admin_id' => $request->user()?->id, 'user_id' => $user->id, ...$extra]);
    }

    private function back(string $message, string $type = 'success'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return back();
    }
}

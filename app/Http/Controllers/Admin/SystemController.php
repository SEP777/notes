<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Fortify\CreateNewUser;
use App\Http\Controllers\Controller;
use App\System\ServerTasks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class SystemController extends Controller
{
    public function __construct(private readonly ServerTasks $tasks) {}

    public function show(): Response
    {
        return Inertia::render('admin/System', $this->payload());
    }

    public function status(): JsonResponse
    {
        return response()->json($this->payload());
    }

    public function update(Request $request): RedirectResponse
    {
        $queued = $this->tasks->request('update', (string) $request->user()?->email);

        Log::channel('stack')->info('Update requested', ['user_id' => $request->user()?->id, 'queued' => $queued]);

        Inertia::flash('toast', $queued
            ? ['type' => 'success', 'message' => 'Update angefordert. Es startet in wenigen Sekunden.']
            : ['type' => 'info', 'message' => 'Ein Update läuft bereits oder ist schon angefordert.']);

        return to_route('admin.system');
    }

    /** Open or close the registration of new accounts. */
    public function registration(Request $request): RedirectResponse
    {
        $open = (bool) $request->validate(['open' => ['required', 'boolean']])['open'];
        CreateNewUser::setRegistrationOpen($open);

        Inertia::flash('toast', ['type' => 'success', 'message' => $open
            ? 'Registrierung geöffnet: Neue Konten können sich anmelden.'
            : 'Registrierung geschlossen.']);

        return to_route('admin.system');
    }

    /** @return array<string, mixed> */
    private function payload(): array
    {
        return [
            'version' => $this->tasks->version(),
            'update' => [
                'pending' => $this->tasks->isPending('update'),
                'status' => $this->tasks->status('update'),
                'log' => $this->tasks->log('update'),
                'progress' => $this->tasks->progress(),
            ],
            'registration' => CreateNewUser::registrationOpen(),
            'environment' => app()->environment(),
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
        ];
    }
}

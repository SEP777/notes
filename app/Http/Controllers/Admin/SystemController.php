<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Fortify\CreateNewUser;
use App\Addons\Addons;
use App\Addons\Manifest;
use App\Http\Controllers\Controller;
use App\System\ServerTasks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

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

    /** Switch an addon on (runs its migrations) or off for the whole installation. */
    public function addon(Request $request, Addons $addons, string $addon): RedirectResponse
    {
        $enabled = (bool) $request->validate(['enabled' => ['required', 'boolean']])['enabled'];
        abort_unless(isset($addons->found()[$addon]), 404);

        try {
            $addons->setEnabled($addon, $enabled);
        } catch (Throwable $e) {
            report($e);
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Das Addon ließ sich nicht einschalten: '.$e->getMessage()]);

            return to_route('admin.system');
        }
        Log::channel('stack')->info('Addon switched', ['user_id' => $request->user()?->id, 'addon' => $addon, 'enabled' => $enabled]);

        Inertia::flash('toast', ['type' => 'success', 'message' => $enabled ? 'Addon eingeschaltet.' : 'Addon ausgeschaltet. Seine Daten bleiben erhalten.']);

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
            'addons' => $this->addonList(),
            'environment' => app()->environment(),
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function addonList(): array
    {
        $addons = app(Addons::class);
        $installed = $addons->installed();
        $list = [];
        foreach ($addons->found() as $id => $manifest) {
            $row = $installed[$id] ?? null;
            $list[] = $manifest instanceof Manifest ? [
                'id' => $id,
                'name' => $manifest->name,
                'description' => $manifest->description,
                'version' => $manifest->version,
                'enabled' => $row !== null && $row->enabled,
                'per_user' => $manifest->perUser,
                'permissions' => array_map(fn (string $p) => Addons::PERMISSIONS[$p], $manifest->permissions),
                'error' => null,
            ] : ['id' => $id, 'name' => $id, 'description' => '', 'version' => null,
                'enabled' => false, 'per_user' => false, 'permissions' => [], 'error' => $manifest];
        }

        return $list;
    }
}

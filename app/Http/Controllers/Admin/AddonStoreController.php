<?php

namespace App\Http\Controllers\Admin;

use App\Addons\Addons;
use App\Addons\AddonStore;
use App\Addons\Manifest;
use App\Http\Controllers\Controller;
use App\System\ServerTasks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

/** Admin → System → Addon-Store: install and remove addons of the store account. */
class AddonStoreController extends Controller
{
    public function __construct(private readonly AddonStore $store, private readonly ServerTasks $tasks) {}

    public function index(Request $request, Addons $addons): Response
    {
        $found = $addons->found();
        $installed = $addons->installed();
        $available = $this->store->available($request->boolean('neu'));

        return Inertia::render('admin/AddonStore', [
            'owner' => AddonStore::OWNER,
            'prefix' => AddonStore::PREFIX,
            'addons' => $available === null ? null : array_map(function (array $addon) use ($found, $installed) {
                $manifest = $found[$addon['id']] ?? null;

                return $addon + [
                    'installed' => $manifest !== null,
                    'name' => $manifest instanceof Manifest ? $manifest->name : null,
                    'version' => $manifest instanceof Manifest ? $manifest->version : null,
                    'error' => is_string($manifest) ? $manifest : null,
                    'enabled' => $installed[$addon['id']]->enabled ?? false,
                ];
            }, $available),
            'pending' => $this->tasks->pendingAddons(),
            'busy' => $this->tasks->busy(),
        ]);
    }

    public function install(Request $request, Addons $addons, string $addon): RedirectResponse
    {
        // Only what the store lists, and only into a free folder.
        abort_unless(in_array($addon, array_column($this->store->available() ?? [], 'id'), true), 404);
        if (isset($addons->found()[$addon])) {
            return $this->back('info', 'Dieses Addon ist schon installiert.');
        }

        return $this->queue($request, 'install', $addon);
    }

    public function uninstall(Request $request, Addons $addons, string $addon): RedirectResponse
    {
        $manifest = $addons->found()[$addon] ?? null;
        abort_unless($manifest !== null && in_array($addon, array_column($this->store->available() ?? [], 'id'), true), 404);

        // Off first, so a later reinstall does not switch it on by itself. Its data stays.
        if ($manifest instanceof Manifest && ($addons->installed()[$addon]->enabled ?? false)) {
            $addons->setEnabled($addon, false);
        }

        return $this->queue($request, 'uninstall', $addon);
    }

    private function queue(Request $request, string $action, string $addon): RedirectResponse
    {
        $queued = $this->tasks->requestAddon($action, $addon, (string) $request->user()?->email);
        Log::channel('stack')->info('Addon store task requested', ['user_id' => $request->user()?->id,
            'action' => $action, 'addon' => $addon, 'queued' => $queued]);

        if (! $queued) {
            return $this->back('info', 'Der Server arbeitet gerade (Update oder anderes Addon). Bitte gleich noch einmal versuchen.');
        }

        return $this->back('success', $action === 'install'
            ? 'Installation angefordert. Notes ist dafür gleich kurz im Wartungsmodus.'
            : 'Deinstallation angefordert. Notes ist dafür gleich kurz im Wartungsmodus.');
    }

    private function back(string $type, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return to_route('admin.addon-store');
    }
}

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
            'addons' => $available === null ? null : array_map(function (array $addon) use ($addons, $found, $installed) {
                $folder = $this->folder($addons, $addon);
                $local = $folder !== null ? $found[$folder] : null;

                return array_merge($addon, [
                    'folder' => $folder,
                    'installed' => $folder !== null,
                    'version' => $local instanceof Manifest ? $local->version : $addon['version'],
                    // A broken local copy matters more than what GitHub says.
                    'error' => is_string($local) ? $local : ($folder === null ? $addon['error'] : null),
                    'enabled' => $folder !== null && ($installed[$folder]->enabled ?? false),
                ]);
            }, $available),
            'pending' => $this->tasks->pendingAddons(),
            'busy' => $this->tasks->busy(),
            // Outcome of the last server task (update or addon), so a failure does not go unnoticed.
            'last' => array_intersect_key($this->tasks->status('update'), array_flip(['state', 'message', 'finished_at'])),
        ]);
    }

    public function install(Request $request, Addons $addons, string $addon): RedirectResponse
    {
        $entry = $this->store->find($addon);
        abort_if($entry === null, 404); // only what the store lists
        if ($this->folder($addons, $entry) !== null) {
            return $this->back('info', 'Dieses Addon ist schon installiert.');
        }
        if ($entry['id'] === null || $entry['error'] !== null) {
            return $this->back('error', 'Dieses Addon lässt sich nicht installieren: '.$entry['error']);
        }

        return $this->queue($request, 'install', $entry['id'], $entry['key']);
    }

    public function uninstall(Request $request, Addons $addons, string $addon): RedirectResponse
    {
        $entry = $this->store->find($addon);
        $folder = $entry !== null ? $this->folder($addons, $entry) : null;
        abort_if($folder === null, 404);

        // Off first, so a later reinstall does not switch it on by itself. Its data stays.
        if ($addons->found()[$folder] instanceof Manifest && ($addons->installed()[$folder]->enabled ?? false)) {
            $addons->setEnabled($folder, false);
        }

        return $this->queue($request, 'uninstall', $folder);
    }

    /**
     * The folder in addons/ that holds this store addon: named after its id,
     * else after the repository (how the first store version installed it).
     *
     * @param  array{key: string, id: string|null}  $addon
     */
    private function folder(Addons $addons, array $addon): ?string
    {
        foreach ([$addon['id'], $addon['key']] as $folder) {
            if ($folder !== null && isset($addons->found()[$folder])) {
                return $folder;
            }
        }

        return null;
    }

    private function queue(Request $request, string $action, string $addon, ?string $key = null): RedirectResponse
    {
        $queued = $this->tasks->requestAddon($action, $addon, (string) $request->user()?->email, $key);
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

<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Remote\RemoteControl;
use App\Http\Controllers\Controller;
use App\Http\Controllers\DavController;
use App\Models\AppPassword;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Geräte": app passwords for the calendar on the phone (CalDAV). Each
 * device gets its own password, shown once, revoked by deleting it.
 */
class DeviceController extends Controller
{
    /** At most this many app passwords per account. */
    public const MAX = 20;

    public function show(Request $request, RemoteControl $remote): Response
    {
        return Inertia::render('settings/Devices', [
            // Windows open right now (Meilenstein 10): targets for „auf dem Handy …“.
            'open' => array_map(fn (array $d) => ['id' => $d['id'], 'name' => $d['name'], 'label' => $d['label']], $remote->devices($request->user())),
            'davUrl' => url(DavController::BASE),
            'username' => $request->user()->email,
            'write' => $request->user()->calendar_write,
            'autoApprove' => $request->user()->calendar_auto_approve,
            'subscription' => $request->user()->calendar_token_at?->toIso8601String(),
            'devices' => $request->user()->appPasswords()->latest('id')->get()->map(fn (AppPassword $device) => [
                'id' => $device->id,
                'name' => $device->name,
                'created_at' => $device->created_at?->toIso8601String(),
                'last_used_at' => $device->last_used_at?->toIso8601String(),
            ]),
        ]);
    }

    /** A new app password; the answer is the only time it is shown. */
    public function store(Request $request): JsonResponse
    {
        $name = trim((string) $request->validate(['name' => ['required', 'string', 'max:60']])['name']);
        $user = $request->user();
        if ($user->appPasswords()->count() >= self::MAX) {
            throw ValidationException::withMessages(['name' => 'Höchstens '.self::MAX.' Geräte – lösche zuerst ein altes.']);
        }

        $password = implode('-', str_split(Str::lower(Str::random(16)), 4));
        $device = new AppPassword;
        $device->forceFill(['user_id' => $user->id, 'name' => $name !== '' ? $name : 'Gerät', 'password' => $password])->save();

        return response()->json(['password' => $password]);
    }

    /**
     * Changes from the phone (Step 86): allowed at all, and without asking.
     * Switching them off drops the requests that still wait.
     */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['write' => ['required', 'boolean'], 'auto_approve' => ['required', 'boolean']]);
        $user = $request->user();
        $write = (bool) $data['write'];
        $user->forceFill(['calendar_write' => $write, 'calendar_auto_approve' => $write && (bool) $data['auto_approve']])->save();
        if (! $write) {
            $user->calendarChanges()->delete();
        }
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Gespeichert.']);

        return back();
    }

    /** Revoke: the device can no longer sign in. */
    public function destroy(Request $request, int $device): RedirectResponse
    {
        $request->user()->appPasswords()->findOrFail($device)->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Gerät entfernt – es kann sich nicht mehr anmelden.']);

        return back();
    }
}

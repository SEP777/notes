<?php

namespace App\Http\Controllers\Settings;

use App\Addons\Addons;
use App\Addons\Manifest;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Each user switches the addons the admin offers on or off for themselves. */
class AddonController extends Controller
{
    public function show(Request $request, Addons $addons): Response
    {
        /** @var User $user */
        $user = $request->user();
        $mine = $addons->mine($user);

        return Inertia::render('settings/Addons', [
            'addons' => array_map(fn (Manifest $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'description' => $m->description,
                'permissions' => array_map(fn (string $p) => Addons::PERMISSIONS[$p], $m->permissions),
                'enabled' => in_array($m->id, $mine, true) || $addons->forced($user, $m->id),
                'forced' => $addons->forced($user, $m->id),
            ], $addons->available($user)),
        ]);
    }

    public function update(Request $request, Addons $addons, string $addon): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $on = (bool) $request->validate(['enabled' => ['required', 'boolean']])['enabled'];
        $offered = array_map(fn (Manifest $m) => $m->id, $addons->available($user));
        abort_unless(in_array($addon, $offered, true), 404);
        abort_if($addons->forced($user, $addon), 403, 'Dieses Addon hat dein Admin für dich eingeschaltet.');

        $addons->setMine($user, $addon, $on);

        return to_route('addons.show');
    }
}

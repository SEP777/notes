<?php

namespace App\Http\Middleware;

use App\Addons\Addons;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Routes of an addon: only for users who have it switched on (`addon:<id>`). */
class EnsureAddonEnabled
{
    public function __construct(private readonly Addons $addons) {}

    public function handle(Request $request, Closure $next, string $addon): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User && $this->addons->enabledFor($user, $addon), 404);

        return $next($request);
    }
}

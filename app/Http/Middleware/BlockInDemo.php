<?php

namespace App\Http\Middleware;

use App\Support\Demo;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/** Demo accounts see these pages, but using them is refused (Demo::BLOCKED_ROUTES). */
class BlockInDemo
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->is_demo || ! $request->routeIs(...Demo::BLOCKED_ROUTES)) {
            return $next($request);
        }

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json(['message' => Demo::MESSAGE], 403);
        }
        Inertia::flash('toast', ['type' => 'error', 'message' => Demo::MESSAGE]);

        return $request->isMethod('GET') ? redirect()->route('notes.index') : back();
    }
}

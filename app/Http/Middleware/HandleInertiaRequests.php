<?php

namespace App\Http\Middleware;

use App\Models\Folder;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            // Flat folder list for the sidebar tree and the "move to" picker.
            'folders' => fn () => $request->user()
                ? $request->user()->folders()->withCount('notes')->orderBy('name')->get(['id', 'name', 'color', 'parent_id'])
                    ->map(fn (Folder $folder) => [
                        'id' => $folder->id,
                        'name' => $folder->name,
                        'color' => $folder->color,
                        'parent_id' => $folder->parent_id,
                        'notes_count' => $folder->notes_count,
                    ])
                : [],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}

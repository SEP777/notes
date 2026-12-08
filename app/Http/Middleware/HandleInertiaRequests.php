<?php

namespace App\Http\Middleware;

use App\Addons\Addons;
use App\Models\Folder;
use App\Models\Note;
use App\Support\RecentItems;
use App\Support\Themes;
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
            // Pinned folders and notes, listed under "Ordner" in the sidebar.
            'pinned' => fn () => $request->user() ? [
                'folders' => $request->user()->folders()->where('pinned', true)->orderBy('name')->limit(20)->get(['id', 'name', 'color'])
                    ->map(fn (Folder $folder) => ['id' => $folder->id, 'name' => $folder->name, 'color' => $folder->color]),
                'notes' => $request->user()->notes()->where('pinned', true)->orderBy('title')->limit(20)->get(['id', 'title', 'type'])
                    ->map(fn (Note $note) => ['id' => $note->id, 'title' => $note->title, 'type' => $note->type]),
            ] : ['folders' => [], 'notes' => []],
            // Last opened notes and pinboards on this device ("Zuletzt" in the sidebar).
            'recent' => fn () => $request->user() ? RecentItems::for($request->user(), $request) : [],
            // What switched-on addons add to named places in the UI (AddonSlot.vue).
            'addonSlots' => fn () => $request->user() ? (object) app(Addons::class)->slotsFor($request->user()) : (object) [],
            // Light-only themes (Windows XP, own themes without dark colours) ignore the dark mode;
            // own themes bring their CSS (lib/themes.ts).
            'theme' => fn () => Themes::current($request->user()),
            // Changes from the phone waiting for "Erlauben" (Step 86): a hint on every page.
            'calendarRequests' => fn () => $request->user()?->calendar_write ? $request->user()->calendarChanges()->count() : 0,
            'sidebarOrder' => fn () => $request->user()->sidebar_order ?? [],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}

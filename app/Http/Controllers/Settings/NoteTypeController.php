<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\NoteType;
use App\Models\User;
use App\Support\CustomTypes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Own note types per account (Step 96); the admin can switch creating them off per account. */
class NoteTypeController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $types = $user->noteTypes()->orderBy('label')->get();
        $counts = $user->notes()->whereIn('type', $types->map->key())->groupBy('type')->selectRaw('type, count(*) as n')->pluck('n', 'type');

        return Inertia::render('settings/Types', [
            'types' => $types->map(fn (NoteType $t) => [
                'id' => $t->id,
                'key' => $t->key(),
                'label' => $t->label,
                'fields' => $t->fields,
                'notes' => (int) ($counts[$t->key()] ?? 0),
            ]),
            'kinds' => CustomTypes::KINDS,
            'allowed' => $user->can_create_types,
            'max' => CustomTypes::MAX_TYPES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', NoteType::class);
        /** @var User $user */
        $user = $request->user();
        abort_if($user->noteTypes()->count() >= CustomTypes::MAX_TYPES, 422, 'Höchstens '.CustomTypes::MAX_TYPES.' eigene Typen.');
        $data = $request->validate(CustomTypes::rules(), [], CustomTypes::attributes());
        $user->noteTypes()->create(['label' => trim($data['label']), 'fields' => CustomTypes::fields($data['fields'])]);

        return to_route('note-types.index');
    }

    public function update(Request $request, NoteType $type): RedirectResponse
    {
        Gate::authorize('update', $type);
        $data = $request->validate(CustomTypes::rules(), [], CustomTypes::attributes());
        $type->update(['label' => trim($data['label']), 'fields' => CustomTypes::fields($data['fields'], $type->fields)]);

        return to_route('note-types.index');
    }

    /** Notes of the type keep their text and lose only type and properties. */
    public function destroy(Request $request, NoteType $type): RedirectResponse
    {
        Gate::authorize('delete', $type);
        /** @var User $user */
        $user = $request->user();
        $user->notes()->where('type', $type->key())->update(['type' => null, 'properties' => null, 'properties_text' => null]);
        $type->delete();

        return to_route('note-types.index');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Note;
use App\Models\SystemType;
use App\Models\TypeExtension;
use App\Models\User;
use App\Support\CustomTypes;
use App\Support\NoteTypes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The admin's note types (Step 97: system types for all, no or chosen
 * accounts; Step 98: extra fields on the built-in and addon types, whose
 * fixed fields stay untouchable). Logs only ids, never note contents.
 */
class NoteTypeController extends Controller
{
    public function index(): Response
    {
        $types = SystemType::query()->with('users:users.id')->orderBy('label')->get();
        $counts = Note::query()->whereIn('type', $types->map->key())->groupBy('type')->selectRaw('type, count(*) as n')->pluck('n', 'type');

        $builtIn = [];
        foreach (NoteTypes::builtIn() as $key => $type) {
            $builtIn[] = [
                'key' => $key,
                'label' => $type['label'],
                'fixed' => $type['fields'],
                'addon' => array_map(fn (array $entry) => [...$entry['field'], 'addon' => $entry['addon']], NoteTypes::addonFields($key)),
                'extra' => NoteTypes::adminFields($key),
            ];
        }

        return Inertia::render('admin/Types', [
            'systemTypes' => $types->map(fn (SystemType $t) => [
                'id' => $t->id,
                'key' => $t->key(),
                'label' => $t->label,
                'fields' => $t->fields,
                'access' => $t->access,
                'users' => $t->access === 'some' ? $t->users->pluck('id')->map(fn ($id) => (int) $id)->values() : [],
                'notes' => (int) ($counts[$t->key()] ?? 0),
            ])->values(),
            'builtIn' => $builtIn,
            'kinds' => CustomTypes::KINDS,
            'max' => CustomTypes::MAX_SYSTEM_TYPES,
            // For choosing who may use a system type.
            'accounts' => User::query()->where('is_demo', false)->orderBy('name')->get(['id', 'name', 'email'])
                ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email])->values(),
        ]);
    }

    /** A new system type is open to all accounts until the admin says otherwise. */
    public function store(Request $request): RedirectResponse
    {
        abort_if(SystemType::query()->count() >= CustomTypes::MAX_SYSTEM_TYPES, 422, 'Höchstens '.CustomTypes::MAX_SYSTEM_TYPES.' Systemtypen.');
        $data = $request->validate(CustomTypes::rules(), [], CustomTypes::attributes());
        $type = SystemType::query()->create(['label' => trim($data['label']), 'fields' => CustomTypes::fields($data['fields'])]);
        $this->log($request, 'System type created', ['type' => $type->key()]);

        return $this->back('Systemtyp angelegt.');
    }

    public function update(Request $request, SystemType $type): RedirectResponse
    {
        $data = $request->validate(CustomTypes::rules(), [], CustomTypes::attributes());
        $type->update(['label' => trim($data['label']), 'fields' => CustomTypes::fields($data['fields'], $type->fields)]);
        $this->log($request, 'System type changed', ['type' => $type->key()]);

        return $this->back('Systemtyp gespeichert.');
    }

    /** Notes of the type – in every account – keep their text and lose only type and properties. */
    public function destroy(Request $request, SystemType $type): RedirectResponse
    {
        $cleared = Note::query()->where('type', $type->key())->update(['type' => null, 'properties' => null, 'properties_text' => null]);
        $type->delete();
        $this->log($request, 'System type deleted', ['type' => $type->key(), 'notes' => $cleared]);

        return $this->back('Systemtyp gelöscht.');
    }

    /** Who may give the type to notes: all, none or the chosen accounts. */
    public function access(Request $request, SystemType $type): RedirectResponse
    {
        $data = $request->validate([
            'access' => ['required', Rule::in(SystemType::ACCESS)],
            'users' => ['array'],
            'users.*' => ['integer', 'distinct', Rule::exists('users', 'id')->where('is_demo', false)],
        ], [], ['access' => 'Freigabe', 'users' => 'Konten']);

        $type->forceFill(['access' => $data['access']])->save();
        /** @var list<int> $users */
        $users = $data['access'] === 'some' ? array_map('intval', $data['users'] ?? []) : [];
        $type->users()->sync($users);
        NoteTypes::flush(); // sync() fires no model event
        $this->log($request, 'System type access changed', ['type' => $type->key(), 'access' => $data['access'], 'users' => count($users)]);

        return $this->back('Freigabe gespeichert.');
    }

    /** The admin's extra fields of a built-in or addon type; its fixed fields cannot be touched here. */
    public function fields(Request $request, string $type): RedirectResponse
    {
        $builtIn = NoteTypes::builtIn();
        abort_unless(isset($builtIn[$type]), 404);
        $data = $request->validate(CustomTypes::rules(label: false), [], CustomTypes::attributes());

        $reserved = [...array_keys($builtIn[$type]['fields']), ...array_keys(NoteTypes::addonFields($type))];
        $fields = CustomTypes::fields($data['fields'], NoteTypes::adminFields($type), 'x_', $reserved);
        if ($fields === []) {
            TypeExtension::query()->where('type', $type)->first()?->delete();
        } else {
            TypeExtension::query()->updateOrCreate(['type' => $type], ['fields' => $fields]);
        }
        $this->log($request, 'Extra fields changed', ['type' => $type, 'fields' => count($fields)]);

        return $this->back('Zusatzfelder gespeichert.');
    }

    /** @param array<string, mixed> $extra */
    private function log(Request $request, string $message, array $extra): void
    {
        Log::channel('stack')->info($message, ['admin_id' => $request->user()?->id, ...$extra]);
    }

    private function back(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('admin.types');
    }
}

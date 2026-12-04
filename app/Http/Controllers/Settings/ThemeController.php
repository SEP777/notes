<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserTheme;
use App\Support\Themes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ThemeController extends Controller
{
    /** At most this many own themes per account. */
    private const MAX_OWN = 20;

    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('settings/Appearance', [
            'themes' => Themes::for($user),
            'tokens' => Themes::TOKENS,
            'css' => Themes::css(...$user->themes()->get()->all()),
            'forced' => Themes::forced($user),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_if(Themes::forced($user) !== null, 403, 'Dein Admin hat das Theme festgelegt.');
        $data = $request->validate([
            'theme' => ['required', 'string', Rule::in(Themes::ids($user))],
        ], [], ['theme' => 'Theme']);

        $user->forceFill(['theme' => $data['theme']])->save();

        return back();
    }

    /** Own order of the side menu (keys are checked loosely: unknown ones are ignored by the menu). */
    public function menu(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'order' => ['present', 'array', 'max:40'],
            'order.*' => ['string', 'max:255', 'distinct'],
        ]);
        $request->user()->forceFill(['sidebar_order' => $data['order'] === [] ? null : array_values($data['order'])])->save();

        return back();
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_if($user->themes()->count() >= self::MAX_OWN, 422, 'Höchstens '.self::MAX_OWN.' eigene Themes.');
        $theme = $user->themes()->create($request->validate(Themes::rules(), [], $this->attributes()));
        // A new theme is meant to be used right away.
        $user->forceFill(['theme' => $theme->key()])->save();

        return to_route('appearance.edit');
    }

    public function save(Request $request, UserTheme $theme): RedirectResponse
    {
        Gate::authorize('update', $theme);
        $data = $request->validate(Themes::rules(), [], $this->attributes());
        $theme->update(['dark' => null, ...$data]);

        return to_route('appearance.edit');
    }

    public function destroy(Request $request, UserTheme $theme): RedirectResponse
    {
        Gate::authorize('delete', $theme);
        /** @var User $user */
        $user = $request->user();
        if ($user->theme === $theme->key()) {
            $user->forceFill(['theme' => Themes::DEFAULT])->save();
        }
        $theme->delete();

        return to_route('appearance.edit');
    }

    /** @return array<string, string> */
    private function attributes(): array
    {
        $names = ['name' => 'Name'];
        foreach (Themes::TOKENS as $token => $label) {
            $names["light.{$token}"] = $label.' (hell)';
            $names["dark.{$token}"] = $label.' (dunkel)';
        }

        return $names;
    }
}

<?php

namespace App\Http\Controllers;

use App\Actions\Calendar\ApplyCalendarChange;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * "Erlauben" / "Ablehnen" for changes from the phone (Step 86). Allowing
 * carries the change out, optionally switching on "always allow"; rejecting
 * drops it – the phone gets Notes' version back with its next sync.
 */
class CalendarRequestController extends Controller
{
    public function approve(Request $request, int $change, ApplyCalendarChange $apply): RedirectResponse
    {
        $always = $request->validate(['always' => ['sometimes', 'boolean']])['always'] ?? false;
        $user = $request->user();
        $apply->handle($user->calendarChanges()->findOrFail($change));
        if ($always) {
            $user->forceFill(['calendar_auto_approve' => true])->save();
        }
        Inertia::flash('toast', ['type' => 'success', 'message' => $always ? 'Erlaubt – künftige Änderungen vom Handy gelten ohne Rückfrage.' : 'Erlaubt.']);

        return back();
    }

    /** Every waiting request at once. */
    public function approveAll(Request $request, ApplyCalendarChange $apply): RedirectResponse
    {
        $changes = $request->user()->calendarChanges()->oldest('id')->get();
        $changes->each(fn ($change) => $apply->handle($change));
        Inertia::flash('toast', ['type' => 'success', 'message' => $changes->count().' Anfragen erlaubt.']);

        return back();
    }

    public function rejectAll(Request $request): RedirectResponse
    {
        $count = $request->user()->calendarChanges()->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => $count.' Anfragen abgelehnt – das Handy bekommt beim nächsten Abgleich wieder die Version aus Notes.']);

        return back();
    }

    public function reject(Request $request, int $change): RedirectResponse
    {
        $request->user()->calendarChanges()->findOrFail($change)->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Abgelehnt – das Handy bekommt beim nächsten Abgleich wieder die Version aus Notes.']);

        return back();
    }
}

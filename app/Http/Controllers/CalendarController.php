<?php

namespace App\Http\Controllers;

use App\Models\CalendarChange;
use App\Models\Note;
use App\Support\Calendar;
use App\Support\NoteHtml;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Calendar: a view on the notes of type "event" (and the birthdays of
 * persons) – own notes only. Times are local ("Y-m-d\TH:i"), no time zone.
 */
class CalendarController extends Controller
{
    public function index(Request $request): Response
    {
        // ?tag=2026-12-24 opens that day (voice, Claude), ?monat=2026-12 a month.
        $day = (string) $request->query('tag', '');
        $day = preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) && checkdate((int) substr($day, 5, 2), (int) substr($day, 8, 2), (int) substr($day, 0, 4)) ? $day : null;
        $month = $this->month($day !== null ? substr($day, 0, 7) : (string) $request->query('monat', ''));
        // The grid shows whole weeks (Monday to Sunday) around the month.
        $from = $month->copy()->startOfMonth()->startOfWeek(CarbonImmutable::MONDAY);
        $to = $month->copy()->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY);
        $user = $request->user();

        $events = Calendar::events($user, $from->toDateString(), $to->toDateString())
            ->map(fn (array $e) => array_diff_key($e, ['folder_id' => true]));
        $birthdays = Calendar::birthdays($user, $from->toDateString(), $to->toDateString());

        return Inertia::render('calendar/Index', [
            'month' => $month->format('Y-m'),
            'day' => $day,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'events' => $events,
            'birthdays' => $birthdays,
            'subscription' => $user->calendar_token_at?->toIso8601String(),
            // Phone already connected (subscription or a device): no "Aufs Handy" button, managed under settings.
            'connected' => $user->calendar_token_at !== null || $user->appPasswords()->exists(),
            // Changes from the phone waiting for "Erlauben" (Step 86).
            'requests' => $user->calendarChanges()->with('device:id,name')->oldest('id')->get()->map(fn (CalendarChange $c) => [
                'id' => $c->id,
                'action' => $c->action,
                'title' => $c->title,
                'start' => $c->properties['start'] ?? null,
                'all_day' => (bool) ($c->properties['all_day'] ?? false),
                'device' => $c->device?->name,
                'note_id' => $c->note_id,
            ]),
        ]);
    }

    /** New event on a day: lands in the inbox, opens in the editor. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['nullable', 'date_format:H:i'],
        ]);
        $start = CarbonImmutable::parse($data['date'].' '.($data['time'] ?? '09:00'));
        $user = $request->user();

        $note = new Note([
            'body' => NoteHtml::fromPlainText(''),
            'custom_title' => 'Neuer Termin',
            'folder_id' => $user->inbox()->id,
            'type' => 'event',
            'properties' => ['start' => $start->format('Y-m-d\\TH:i'), 'end' => $start->addHour()->format('Y-m-d\\TH:i')],
        ]);
        $note->user_id = $user->id;
        $note->save();

        return to_route('notes.show', $note);
    }

    private function month(string $value): CarbonImmutable
    {
        if (preg_match('/^(\d{4})-(\d{2})$/', $value, $m) && (int) $m[2] >= 1 && (int) $m[2] <= 12 && (int) $m[1] >= 1900 && (int) $m[1] <= 2200) {
            return CarbonImmutable::create((int) $m[1], (int) $m[2], 1)->startOfDay();
        }

        return now()->startOfMonth();
    }
}

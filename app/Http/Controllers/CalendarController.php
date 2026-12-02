<?php

namespace App\Http\Controllers;

use App\Models\Note;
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

        $events = $user->notes()->where('type', 'event')->get(['id', 'title', 'folder_id', 'properties'])
            ->map(function (Note $note) {
                $p = $note->properties ?? [];
                $start = is_string($p['start'] ?? null) ? $p['start'] : null;

                return $start === null ? null : [
                    'id' => $note->id,
                    'title' => $note->title,
                    'start' => $start,
                    'end' => is_string($p['end'] ?? null) && $p['end'] >= $start ? $p['end'] : null,
                    'all_day' => (bool) ($p['all_day'] ?? false),
                    'location' => $p['location'] ?? null,
                    'calendar' => $p['calendar'] ?? null,
                ];
            })
            ->filter(fn (?array $e) => $e !== null
                && substr($e['start'], 0, 10) <= $to->toDateString()
                && substr($e['end'] ?? $e['start'], 0, 10) >= $from->toDateString())
            ->sortBy('start')->values();

        // Birthdays of persons, in every year shown.
        $birthdays = $user->notes()->where('type', 'person')->get(['id', 'title', 'properties'])
            ->flatMap(function (Note $note) use ($from, $to) {
                $birthday = $note->properties['birthday'] ?? null;
                if (! is_string($birthday) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $birthday, $m)) {
                    return [];
                }
                $out = [];
                foreach (array_unique([$from->year, $to->year]) as $year) {
                    if (! checkdate((int) $m[2], (int) $m[3], $year)) {
                        continue; // 29 February in other years
                    }
                    $date = sprintf('%04d-%s-%s', $year, $m[2], $m[3]);
                    if ($date >= $from->toDateString() && $date <= $to->toDateString() && $year >= (int) $m[1]) {
                        $out[] = ['id' => $note->id, 'title' => $note->title, 'date' => $date, 'age' => $year - (int) $m[1]];
                    }
                }

                return $out;
            })->values();

        return Inertia::render('calendar/Index', [
            'month' => $month->format('Y-m'),
            'day' => $day,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'events' => $events,
            'birthdays' => $birthdays,
        ]);
    }

    /** New event on a day: lands in the inbox, opens in the editor. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d']]);
        $user = $request->user();

        $note = new Note([
            'body' => NoteHtml::fromPlainText(''),
            'custom_title' => 'Neuer Termin',
            'folder_id' => $user->inbox()->id,
            'type' => 'event',
            'properties' => ['start' => $data['date'].'T09:00', 'end' => $data['date'].'T10:00'],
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

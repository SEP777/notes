<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\ICalendar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Calendar subscription for phones: a secret address per account, read
 * only (Google Calendar "from URL", directly on the iPhone). Only the SHA-256 of the
 * token is stored, so the address is shown once; a new one ends the old.
 */
class CalendarFeedController extends Controller
{
    /** The feed itself: no login, the token is the key. */
    public function show(string $token, string $feed): Response
    {
        $user = strlen($token) === 40
            ? User::query()->where('calendar_token', hash('sha256', $token))->first()
            : null;
        abort_if($user === null, 404);

        return response(ICalendar::feed($user, $feed), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="'.$feed.'.ics"',
            'Cache-Control' => 'private, no-cache',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    /** New secret address (the old one stops working). */
    public function store(Request $request): JsonResponse
    {
        $token = Str::random(40);
        $user = $request->user();
        $user->forceFill(['calendar_token' => hash('sha256', $token), 'calendar_token_at' => now()])->save();

        return response()->json(array_map(
            fn (string $feed) => route('calendar.feed', ['token' => $token, 'feed' => $feed]),
            array_combine(array_keys(ICalendar::FEEDS), array_keys(ICalendar::FEEDS)),
        ));
    }

    /** End the subscription: the address stops working. */
    public function destroy(Request $request): JsonResponse
    {
        $request->user()->forceFill(['calendar_token' => null, 'calendar_token_at' => null])->save();

        return response()->json(['ended' => true]);
    }
}

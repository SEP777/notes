<?php

use App\Actions\Fortify\CreateNewUser;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CalendarFeedController;
use App\Http\Controllers\CalendarRequestController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\GalaxyController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\NewsletterUnsubscribeController;
use App\Http\Controllers\PaletteController;
use App\Http\Controllers\RemoteController;
use App\Support\Demo;
use App\Support\Registry;
use App\System\ServerTasks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn (Request $request) => $request->user()
    ? to_route('notes.index')
    : Inertia::render('Welcome', [
        'canRegister' => CreateNewUser::registrationOpen(),
        'canDemo' => Demo::enabled(),
        // Features of the addons the admin switched on.
        'addonFeatures' => array_values(Registry::get('features')),
    ])
)->name('home');

// Guest demo: an own short-lived account with sample data.
Route::post('demo', DemoController::class)->middleware(['guest', 'throttle:5,10,demo'])->name('demo.start');

// Unsubscribe link of the update newsletter: signed, no login needed.
Route::middleware(['signed', 'throttle:20,1,newsletter-unsubscribe'])->group(function () {
    Route::get('newsletter/abbestellen/{user}', [NewsletterUnsubscribeController::class, 'show'])->name('newsletter.unsubscribe');
    Route::post('newsletter/abbestellen/{user}', [NewsletterUnsubscribeController::class, 'store'])->name('newsletter.unsubscribe.store');
});

// Read by the maintenance page while an update runs (allowed in maintenance
// mode, see bootstrap/app.php). Public: only step names, nothing personal.
Route::get('update-status', fn (ServerTasks $tasks) => response()->json([
    'down' => app()->isDownForMaintenance(),
    ...$tasks->progress(),
]))->middleware('throttle:60,1,update-status')->name('update.status');

// Fortify sends users to /dashboard after login; the notes list is the home screen.
Route::middleware(['auth', 'verified'])->get('dashboard', fn () => to_route('notes.index'))->name('dashboard');

// Calendar subscription for phones: no session, the secret token is the key.
Route::get('kalender/abo/{token}/{feed}.ics', [CalendarFeedController::class, 'show'])
    ->where('feed', 'termine|geburtstage')->middleware('throttle:60,1,calendar-feed')->name('calendar.feed');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('galaxie', GalaxyController::class)->name('galaxy');
    Route::get('kalender', [CalendarController::class, 'index'])->name('calendar');
    // Overview: a 3×3 grid of app pages (layout lives in the browser, lib/workspace.ts).
    Route::get('uebersicht', fn () => Inertia::render('workspace/Index'))->name('workspace');
    Route::post('kalender/termin', [CalendarController::class, 'store'])->middleware('throttle:30,1,calendar-store')->name('calendar.store');
    Route::post('kalender/abo', [CalendarFeedController::class, 'store'])->middleware('throttle:10,1,calendar-feed-token')->name('calendar.subscribe');
    Route::delete('kalender/abo', [CalendarFeedController::class, 'destroy'])->middleware('throttle:10,1,calendar-feed-token')->name('calendar.unsubscribe');
    Route::post('kalender/anfragen/alle', [CalendarRequestController::class, 'approveAll'])->middleware('throttle:20,1,calendar-requests-all')->name('calendar.requests.approve-all');
    Route::delete('kalender/anfragen/alle', [CalendarRequestController::class, 'rejectAll'])->middleware('throttle:20,1,calendar-requests-all')->name('calendar.requests.reject-all');
    Route::post('kalender/anfragen/{change}', [CalendarRequestController::class, 'approve'])->whereNumber('change')->middleware('throttle:60,1,calendar-requests')->name('calendar.requests.approve');
    Route::delete('kalender/anfragen/{change}', [CalendarRequestController::class, 'reject'])->whereNumber('change')->middleware('throttle:60,1,calendar-requests')->name('calendar.requests.reject');
    Route::patch('galaxie/ansicht', [GalaxyController::class, 'view'])->middleware('throttle:30,1,galaxy-view')->name('galaxy.view');
    Route::patch('galaxie/tempo', [GalaxyController::class, 'speed'])->middleware('throttle:30,1,galaxy-speed')->name('galaxy.speed');
    Route::get('galaxie/notiz/{note}', [GalaxyController::class, 'note'])->middleware('throttle:120,1,galaxy-note')->name('galaxy.note');
    Route::get('galaxie-pinwand', fn (Request $request) => to_route('boards.show', $request->user()->galaxyBoard()))->name('galaxy-board');
    Route::get('palette', PaletteController::class)->middleware('throttle:120,1,palette')->name('palette');
    Route::get('fernsteuerung', [RemoteController::class, 'poll'])->middleware('throttle:90,1,remote-poll')->name('remote.poll');
    Route::post('sprachbefehl', [RemoteController::class, 'voice'])->middleware('throttle:60,1,voice')->name('remote.voice');
    Route::post('sprachbefehl/ausfuehren', [RemoteController::class, 'perform'])->middleware('throttle:30,1,voice-perform')->name('remote.perform');
    Route::get('anleitung', [HelpController::class, 'index'])->name('help.index');
    Route::get('anleitung/{chapter}', [HelpController::class, 'show'])->where('chapter', '[a-z-]+')->name('help.show');
});

require __DIR__.'/settings.php';
require __DIR__.'/notes.php';
require __DIR__.'/boards.php';
require __DIR__.'/transfer.php';
require __DIR__.'/admin.php';

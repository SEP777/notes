<?php

use App\Http\Controllers\Settings\AddonController;
use App\Http\Controllers\Settings\ConnectorController;
use App\Http\Controllers\Settings\DeviceController;
use App\Http\Controllers\Settings\NoteTypeController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Settings\ThemeController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('settings/newsletter', [ProfileController::class, 'newsletter'])->middleware('throttle:20,1,newsletter')->name('profile.newsletter');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->middleware('throttle:6,1,profile-destroy')->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware([RequirePassword::class])
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1,password')
        ->name('user-password.update');

    Route::get('settings/appearance', [ThemeController::class, 'edit'])->name('appearance.edit');
    Route::patch('settings/appearance/theme', [ThemeController::class, 'update'])->name('appearance.theme');
    Route::patch('settings/appearance/menue', [ThemeController::class, 'menu'])->middleware('throttle:30,1,sidebar-order')->name('appearance.menu');
    Route::post('settings/appearance/themes', [ThemeController::class, 'store'])->middleware('throttle:30,1,themes')->name('appearance.themes.store');
    Route::patch('settings/appearance/themes/{theme}', [ThemeController::class, 'save'])->middleware('throttle:30,1,themes')->name('appearance.themes.update');
    Route::delete('settings/appearance/themes/{theme}', [ThemeController::class, 'destroy'])->name('appearance.themes.destroy');

    Route::get('settings/erweiterungen', [AddonController::class, 'show'])->name('addons.show');
    Route::patch('settings/erweiterungen/{addon}', [AddonController::class, 'update'])->name('addons.update');

    Route::get('settings/typen', [NoteTypeController::class, 'index'])->name('note-types.index');
    Route::middleware('throttle:30,1,note-types')->group(function () {
        Route::post('settings/typen', [NoteTypeController::class, 'store'])->name('note-types.store');
        Route::patch('settings/typen/{type}', [NoteTypeController::class, 'update'])->name('note-types.update');
        Route::delete('settings/typen/{type}', [NoteTypeController::class, 'destroy'])->name('note-types.destroy');
    });

    Route::get('settings/claude', [ConnectorController::class, 'show'])->name('connector.show');
    Route::patch('settings/claude/rechte', [ConnectorController::class, 'permissions'])->name('connector.permissions');
    Route::delete('settings/claude/{client}', [ConnectorController::class, 'destroy'])->name('connector.destroy');

    // App passwords for the calendar on the phone (CalDAV).
    Route::get('settings/geraete', [DeviceController::class, 'show'])->middleware([RequirePassword::class])->name('devices.show');
    Route::post('settings/geraete', [DeviceController::class, 'store'])->middleware([RequirePassword::class, 'throttle:10,1,devices'])->name('devices.store');
    Route::patch('settings/geraete', [DeviceController::class, 'update'])->middleware([RequirePassword::class, 'throttle:20,1,devices-settings'])->name('devices.update');
    Route::delete('settings/geraete/{device}', [DeviceController::class, 'destroy'])->whereNumber('device')->name('devices.destroy');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');

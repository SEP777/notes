<?php

use App\Http\Controllers\Admin\AddonStoreController;
use App\Http\Controllers\Admin\NewsletterController;
use App\Http\Controllers\Admin\NoteTypeController;
use App\Http\Controllers\Admin\SystemController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', EnsureAdmin::class])->prefix('admin')->name('admin.')->group(function () {
    // Re-enter the password before managing the server (like FinSight's admin area).
    Route::get('system', [SystemController::class, 'show'])->middleware('password.confirm')->name('system');
    Route::get('system/status', [SystemController::class, 'status'])->name('system.status');
    Route::post('system/update', [SystemController::class, 'update'])
        ->middleware('throttle:6,1,system-update')
        ->name('system.update');
    Route::patch('system/registration', [SystemController::class, 'registration'])->name('system.registration');
    Route::patch('system/demo', [SystemController::class, 'demo'])->name('system.demo');
    Route::patch('system/addons/{addon}', [SystemController::class, 'addon'])
        ->middleware('throttle:20,1,system-addon')
        ->name('system.addon');
    Route::patch('system/addons/{addon}/access', [SystemController::class, 'access'])
        ->middleware('throttle:20,1,system-addon-access')
        ->name('system.addon-access');
    Route::get('addon-store', [AddonStoreController::class, 'index'])->middleware('password.confirm')->name('addon-store');
    Route::middleware('throttle:10,1,addon-store')->group(function () {
        Route::post('addon-store/{addon}', [AddonStoreController::class, 'install'])->name('addon-store.install');
        Route::delete('addon-store/{addon}', [AddonStoreController::class, 'uninstall'])->name('addon-store.uninstall');
    });

    // Note types for everyone (Step 97) and extra fields on built-in types (Step 98).
    Route::get('typen', [NoteTypeController::class, 'index'])->middleware('password.confirm')->name('types');
    Route::middleware('throttle:30,1,admin-types')->group(function () {
        Route::post('typen', [NoteTypeController::class, 'store'])->name('types.store');
        Route::put('typen/felder/{type}', [NoteTypeController::class, 'fields'])->where('type', '[a-z0-9_-]{1,40}')->name('types.fields');
        Route::patch('typen/{type}', [NoteTypeController::class, 'update'])->whereNumber('type')->name('types.update');
        Route::patch('typen/{type}/freigabe', [NoteTypeController::class, 'access'])->whereNumber('type')->name('types.access');
        Route::delete('typen/{type}', [NoteTypeController::class, 'destroy'])->whereNumber('type')->name('types.destroy');
    });

    // Update newsletter and the switches for e-mail (Meilenstein 9).
    Route::get('newsletter', [NewsletterController::class, 'index'])->middleware('password.confirm')->name('newsletter');
    Route::get('newsletter/vorschau', [NewsletterController::class, 'preview'])->name('newsletter.preview');
    Route::middleware('throttle:30,1,admin-newsletter')->group(function () {
        Route::patch('newsletter/schalter', [NewsletterController::class, 'settings'])->name('newsletter.settings');
        Route::patch('newsletter/konten/{user}', [NewsletterController::class, 'account'])->name('newsletter.account');
    });
    Route::post('newsletter/test', [NewsletterController::class, 'test'])->middleware('throttle:5,1,admin-newsletter-test')->name('newsletter.test');
    Route::post('newsletter/senden', [NewsletterController::class, 'send'])->middleware('throttle:3,1,admin-newsletter-send')->name('newsletter.send');

    Route::get('users', [UserController::class, 'index'])->middleware('password.confirm')->name('users');
    Route::middleware('throttle:30,1,admin-users')->group(function () {
        Route::patch('users/{user}/verify', [UserController::class, 'verify'])->name('users.verify');
        Route::post('users/{user}/password-reset', [UserController::class, 'passwordReset'])->name('users.password-reset');
        Route::patch('users/{user}/types', [UserController::class, 'types'])->name('users.types');
        Route::patch('users/{user}/admin', [UserController::class, 'admin'])->name('users.admin');
        Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
});

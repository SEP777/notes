<?php

use App\Http\Controllers\Admin\SystemController;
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
    Route::patch('system/addons/{addon}', [SystemController::class, 'addon'])
        ->middleware('throttle:20,1,system-addon')
        ->name('system.addon');
});

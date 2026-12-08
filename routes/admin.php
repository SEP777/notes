<?php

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

    Route::get('users', [UserController::class, 'index'])->middleware('password.confirm')->name('users');
    Route::middleware('throttle:30,1,admin-users')->group(function () {
        Route::patch('users/{user}/verify', [UserController::class, 'verify'])->name('users.verify');
        Route::post('users/{user}/password-reset', [UserController::class, 'passwordReset'])->name('users.password-reset');
        Route::patch('users/{user}/types', [UserController::class, 'types'])->name('users.types');
        Route::patch('users/{user}/admin', [UserController::class, 'admin'])->name('users.admin');
        Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
});

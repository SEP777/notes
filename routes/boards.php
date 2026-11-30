<?php

use App\Http\Controllers\Boards\BoardController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('boards', [BoardController::class, 'store'])->name('boards.store');
    Route::get('boards/{board}', [BoardController::class, 'show'])->name('boards.show');
    Route::patch('boards/{board}', [BoardController::class, 'update'])->name('boards.update');
    Route::delete('boards/{board}', [BoardController::class, 'destroy'])->name('boards.destroy');

    Route::put('boards/{board}/notes/{note}', [BoardController::class, 'placeNote'])->name('boards.notes.place');
    Route::post('boards/{board}/links', [BoardController::class, 'storeLink'])->name('boards.links.store');
    // Scoped: a link of another board is a 404.
    Route::delete('boards/{board}/links/{link}', [BoardController::class, 'destroyLink'])->scopeBindings()->name('boards.links.destroy');
});

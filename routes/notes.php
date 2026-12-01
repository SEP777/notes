<?php

use App\Http\Controllers\Notes\FolderController;
use App\Http\Controllers\Notes\LinkPreviewController;
use App\Http\Controllers\Notes\NoteController;
use App\Http\Controllers\Notes\ShareController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('notes', [NoteController::class, 'index'])->name('notes.index');
    Route::get('notes/vorschlaege', [NoteController::class, 'suggest'])->middleware('throttle:120,1,note-suggest')->name('notes.suggest');
    Route::get('link-vorschau', LinkPreviewController::class)->middleware('throttle:30,1,link-preview')->name('link-preview');
    // Android share menu / app shortcut (see public/manifest.webmanifest).
    Route::get('teilen', [ShareController::class, 'show'])->name('share.show');
    Route::post('teilen', [ShareController::class, 'store'])->middleware('throttle:30,1,share')->name('share.store');
    Route::post('notes', [NoteController::class, 'store'])->name('notes.store');
    Route::get('notes/{note}', [NoteController::class, 'show'])->name('notes.show');
    Route::patch('notes/{note}', [NoteController::class, 'update'])->name('notes.update');
    Route::delete('notes/{note}', [NoteController::class, 'destroy'])->name('notes.destroy');

    Route::post('folders', [FolderController::class, 'store'])->name('folders.store');
    Route::post('folders/wrap', [FolderController::class, 'wrap'])->name('folders.wrap');
    Route::post('folders/{folder}/move', [FolderController::class, 'move'])->name('folders.move');
    Route::post('folders/{folder}/vorlage', [FolderController::class, 'template'])->name('folders.template');
    Route::get('folders/{folder}', [FolderController::class, 'show'])->name('folders.show');
    Route::patch('folders/{folder}', [FolderController::class, 'update'])->name('folders.update');
    Route::delete('folders/{folder}', [FolderController::class, 'destroy'])->name('folders.destroy');
});

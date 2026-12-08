<?php

use App\Http\Controllers\Notes\AttachmentController;
use App\Http\Controllers\Notes\FolderController;
use App\Http\Controllers\Notes\LinkPreviewController;
use App\Http\Controllers\Notes\MarkdownPreviewController;
use App\Http\Controllers\Notes\NoteController;
use App\Http\Controllers\Notes\NoteReadLinkController;
use App\Http\Controllers\Notes\ShareController;
use App\Http\Controllers\Notes\UploadLinkController;
use Illuminate\Support\Facades\Route;

// Read-aloud link for phone automations: no session, the secret token is the key.
Route::get('vorlesen/{token}.{format}', [NoteReadLinkController::class, 'show'])->where('format', 'txt|wav')->middleware('throttle:60,1,note-read')->name('notes.read');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('notes', [NoteController::class, 'index'])->name('notes.index');
    Route::get('notes/vorschlaege', [NoteController::class, 'suggest'])->middleware('throttle:120,1,note-suggest')->name('notes.suggest');
    Route::get('link-vorschau', LinkPreviewController::class)->middleware('throttle:30,1,link-preview')->name('link-preview');
    Route::post('markdown-vorschau', MarkdownPreviewController::class)->middleware('throttle:120,1,markdown-preview')->name('markdown-preview');
    // Android share menu / app shortcut (see public/manifest.webmanifest).
    Route::get('teilen', [ShareController::class, 'show'])->name('share.show');
    Route::post('teilen', [ShareController::class, 'store'])->middleware('throttle:30,1,share')->name('share.store');
    Route::post('notes', [NoteController::class, 'store'])->name('notes.store');
    Route::get('notes/{note}', [NoteController::class, 'show'])->name('notes.show');
    Route::get('notes/{note}/ordner-vorschlaege', [NoteController::class, 'folderSuggestions'])->middleware('throttle:60,1,folder-suggestions')->name('notes.folder-suggestions');
    Route::patch('notes/{note}', [NoteController::class, 'update'])->name('notes.update');
    Route::delete('notes/{note}', [NoteController::class, 'destroy'])->name('notes.destroy');
    Route::post('notes/{note}/vorlesen', [NoteReadLinkController::class, 'store'])->middleware('throttle:10,1,note-read-link')->name('notes.read-link');
    Route::delete('notes/{note}/vorlesen', [NoteReadLinkController::class, 'destroy'])->middleware('throttle:10,1,note-read-link')->name('notes.read-link.end');
    Route::post('notes/{note}/dateien', [AttachmentController::class, 'store'])->middleware('throttle:60,1,attachment-upload')->name('attachments.store');
    Route::get('dateien/{attachment}', [AttachmentController::class, 'show'])->middleware('throttle:300,1,attachment-show')->name('attachments.show');
    Route::get('dateien/{attachment}/vorschau', [AttachmentController::class, 'preview'])->middleware('throttle:120,1,attachment-preview')->name('attachments.preview');

    Route::post('folders', [FolderController::class, 'store'])->name('folders.store');
    Route::post('folders/wrap', [FolderController::class, 'wrap'])->name('folders.wrap');
    Route::post('folders/{folder}/move', [FolderController::class, 'move'])->name('folders.move');
    Route::post('folders/{folder}/vorlage', [FolderController::class, 'template'])->name('folders.template');
    Route::get('folders/{folder}', [FolderController::class, 'show'])->name('folders.show');
    Route::patch('folders/{folder}', [FolderController::class, 'update'])->name('folders.update');
    Route::delete('folders/{folder}', [FolderController::class, 'destroy'])->name('folders.destroy');
});

// One-time upload link from Claude (attach-file): the signature is the permission.
Route::middleware(['signed', 'throttle:20,1,upload-link'])->group(function () {
    Route::get('hochladen/{note}', [UploadLinkController::class, 'show'])->name('upload-link');
    Route::post('hochladen/{note}', [UploadLinkController::class, 'store'])->name('upload-link.store');
});

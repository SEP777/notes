<?php

use App\Http\Controllers\Transfer\TransferController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('import-export', [TransferController::class, 'index'])->name('transfer.index');
    Route::get('export', [TransferController::class, 'export'])->middleware('throttle:20,1,export')->name('transfer.export');
    Route::post('import', [TransferController::class, 'import'])->middleware('throttle:10,1,import')->name('transfer.import');
});

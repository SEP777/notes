<?php

use Illuminate\Support\Facades\Route;

Route::get('hallo', fn () => 'Hallo '.auth()->user()?->name)->name('hello.index');

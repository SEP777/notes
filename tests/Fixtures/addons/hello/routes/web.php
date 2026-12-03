<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('hallo', fn () => 'Hallo '.auth()->user()?->name)->name('hello.index');
Route::get('hallo/seite', fn () => Inertia::render('hello::Index', ['greeting' => 'Hallo aus dem Addon']))->name('hello.page');

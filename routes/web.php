<?php

use App\Actions\Fortify\CreateNewUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn (Request $request) => $request->user()
    ? to_route('notes.index')
    : Inertia::render('Welcome', ['canRegister' => CreateNewUser::registrationOpen()])
)->name('home');

// Fortify sends users to /dashboard after login; the notes list is the home screen.
Route::middleware(['auth', 'verified'])->get('dashboard', fn () => to_route('notes.index'))->name('dashboard');

require __DIR__.'/settings.php';
require __DIR__.'/notes.php';
require __DIR__.'/admin.php';

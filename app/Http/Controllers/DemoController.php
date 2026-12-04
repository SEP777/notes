<?php

namespace App\Http\Controllers;

use App\Actions\Demo\StartDemo;
use App\Models\User;
use App\Support\Demo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DemoController extends Controller
{
    /** Starts a demo: a fresh account with sample data, signed in right away. */
    public function __invoke(Request $request, StartDemo $start): RedirectResponse
    {
        abort_unless(Demo::enabled(), 404);

        Demo::prune();
        if (User::query()->where('is_demo', true)->count() >= Demo::MAX_ACCOUNTS) {
            return back()->withErrors(['demo' => 'Die Demo ist gerade voll. Bitte später noch einmal versuchen.']);
        }

        Auth::login($start->handle());
        $request->session()->regenerate();

        return to_route('notes.index');
    }
}

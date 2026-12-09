<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Abmelde-Link aus dem Newsletter: signiert, ohne Anmeldung. GET fragt nur
 * nach (Mail-Programme öffnen Links manchmal von selbst), erst POST meldet ab.
 */
class NewsletterUnsubscribeController extends Controller
{
    public function show(Request $request, User $user): View
    {
        return view('newsletter.unsubscribe', ['done' => false, 'action' => $request->fullUrl()]);
    }

    public function store(User $user): View
    {
        $user->forceFill(['newsletter' => false])->save();

        return view('newsletter.unsubscribe', ['done' => true, 'action' => null]);
    }
}

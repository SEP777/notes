<?php

use App\Http\Controllers\DavController;
use Illuminate\Support\Facades\Route;

/*
 * CalDAV for the phone (DAVx⁵, iPhone): no session, no CSRF – login with
 * e-mail and app password on every request (see DavController).
 */
Route::permanentRedirect('.well-known/caldav', DavController::BASE);
Route::match(DavController::METHODS, 'dav/{path?}', DavController::class)->where('path', '.*')->name('dav');

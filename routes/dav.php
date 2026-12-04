<?php

use App\Http\Controllers\DavController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
 * CalDAV for the phone (DAVx⁵, iPhone): no session, no CSRF – login with
 * e-mail and app password on every request (see DavController).
 */
Route::permanentRedirect('.well-known/caldav', DavController::BASE);
// A closure without a name: Wayfinder would otherwise type the WebDAV methods, which TypeScript does not know.
Route::match(DavController::METHODS, 'dav/{path?}', fn (Request $request) => app(DavController::class)($request))->where('path', '.*');

<?php

use App\Http\Middleware\BlockInDemo;
use App\Http\Middleware\ContentSecurityPolicy;
use App\Http\Middleware\EnsureAddonEnabled;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // CalDAV (routes/dav.php) runs without the web group: no session, no CSRF.
        then: fn () => Route::group([], base_path('routes/dav.php')),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        // Note text is stored exactly as typed (leading blank lines, trailing spaces).
        $middleware->trimStrings(except: ['body']);

        // Claude's sandbox posts files there with curl; the signed URL is the protection.
        $middleware->validateCsrfTokens(except: ['hochladen/*']);

        // During an update the maintenance page and the System page keep showing progress.
        $middleware->preventRequestsDuringMaintenance(except: ['update-status', 'admin/system/status']);

        $middleware->alias(['addon' => EnsureAddonEnabled::class]);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            ContentSecurityPolicy::class,
            BlockInDemo::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Mail server down or credentials wrong (e.g. password reset): a message, not a 500.
        $exceptions->render(function (TransportExceptionInterface $e, Request $request) {
            report($e);
            $message = 'Die E-Mail konnte gerade nicht gesendet werden. Bitte später erneut versuchen.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 503)
                : back()->withInput($request->only('email'))->withErrors(['email' => $message]);
        });

        // Verification link from the mail: say what is wrong instead of a bare 403.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 403 || ! $request->routeIs('verification.verify') || ! $request->user()) {
                return null;
            }

            // Link for another account (e.g. still logged in as admin): log in as that one, then it verifies.
            if ((string) $request->user()->getKey() !== (string) $request->route('id')) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                $request->session()->put('url.intended', $request->fullUrl());

                return to_route('login')->with('status', 'Dieser Bestätigungslink gehört zu einem anderen Konto. Melde dich mit diesem Konto an, dann wird die E-Mail bestätigt.');
            }

            // Expired, or the address changed since: a new link helps.
            return to_route('verification.notice')->with('status', 'verification-link-invalid');
        });

        // Inertia would show the maintenance page in a modal; a full page load
        // shows it properly. Only for GET: other requests keep the page (and
        // unsaved input) as it is.
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            if ($response->getStatusCode() === 503 && $request->isMethod('GET') && $request->header('X-Inertia')) {
                return Inertia::location($request->fullUrl());
            }

            return $response;
        });
    })->create();

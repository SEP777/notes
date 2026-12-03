<?php

use App\Http\Middleware\ContentSecurityPolicy;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        // Note text is stored exactly as typed (leading blank lines, trailing spaces).
        $middleware->trimStrings(except: ['body']);

        // Claude's sandbox posts files there with curl; the signed URL is the protection.
        $middleware->validateCsrfTokens(except: ['hochladen/*']);

        // During an update the maintenance page and the System page keep showing progress.
        $middleware->preventRequestsDuringMaintenance(except: ['update-status', 'admin/system/status']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            ContentSecurityPolicy::class,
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

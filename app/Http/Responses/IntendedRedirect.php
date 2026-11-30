<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;

/**
 * After login, back to where the user wanted to go. The OAuth approval page
 * of the Claude connector (/oauth/…) is a plain Blade page: an Inertia login
 * form must leave the app with a full page load to get there, otherwise the
 * page would open inside Inertia's error modal.
 */
class IntendedRedirect implements LoginResponse, TwoFactorLoginResponse
{
    public function toResponse($request): Response
    {
        if ($request->wantsJson() && ! $request->header('X-Inertia')) {
            return new JsonResponse(['two_factor' => false]);
        }

        $target = redirect()->intended(Fortify::redirects('login'))->getTargetUrl();

        if ($request->header('X-Inertia') && self::leavesInertia($target)) {
            return Inertia::location($target);
        }

        return redirect()->to($target);
    }

    public static function leavesInertia(string $url): bool
    {
        return str_starts_with((string) parse_url($url, PHP_URL_PATH), '/oauth/');
    }
}

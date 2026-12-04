<?php

namespace App\Dav;

use Sabre\HTTP\Request;
use Sabre\HTTP\ResponseInterface;
use Sabre\HTTP\Sapi as BaseSapi;

/**
 * Hands sabre/dav the request Laravel received and keeps the response
 * instead of echoing it (DavController turns it into a Laravel response).
 */
final class Sapi extends BaseSapi
{
    public static ?Request $request = null;

    public static ?ResponseInterface $response = null;

    public static function getRequest(): Request
    {
        return self::$request ?? new Request('GET', '/');
    }

    public static function sendResponse(ResponseInterface $response): void
    {
        self::$response = $response;
    }
}

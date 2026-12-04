<?php

namespace App\Dav;

use App\Models\User;
use Sabre\DAV\Auth\Backend\BackendInterface;
use Sabre\HTTP\RequestInterface;
use Sabre\HTTP\ResponseInterface;

/**
 * The login is checked by DavController (app password) before sabre runs;
 * here it only becomes the principal of that account.
 */
final class AuthBackend implements BackendInterface
{
    public function __construct(private readonly User $user) {}

    /** @return array{bool, string} */
    public function check(RequestInterface $request, ResponseInterface $response): array
    {
        return [true, 'principals/u'.$this->user->id];
    }

    public function challenge(RequestInterface $request, ResponseInterface $response): void
    {
        $response->addHeader('WWW-Authenticate', 'Basic realm="Notes", charset="UTF-8"');
    }
}

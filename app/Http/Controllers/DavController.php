<?php

namespace App\Http\Controllers;

use App\Dav\AuthBackend;
use App\Dav\CalendarBackend;
use App\Dav\PrincipalBackend;
use App\Dav\Sapi;
use App\Models\AppPassword;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Sabre\CalDAV\CalendarRoot;
use Sabre\CalDAV\Plugin as CalDavPlugin;
use Sabre\CalDAV\Principal\Collection as PrincipalCollection;
use Sabre\DAV\Auth\Plugin as AuthPlugin;
use Sabre\DAV\Server;
use Sabre\DAVACL\Plugin as AclPlugin;
use Sabre\HTTP\Request as DavRequest;

/**
 * Notes as CalDAV server for the phone (DAVx⁵, iPhone): login with e-mail
 * and an app password (never the account password), then sabre/dav answers
 * with the calendars of exactly that account (App\Dav\CalendarBackend).
 */
class DavController extends Controller
{
    /** Methods a CalDAV client sends. */
    public const METHODS = ['GET', 'HEAD', 'POST', 'PUT', 'DELETE', 'OPTIONS', 'PROPFIND', 'PROPPATCH', 'REPORT', 'MKCOL', 'MKCALENDAR', 'MOVE', 'COPY', 'LOCK', 'UNLOCK'];

    public const BASE = '/dav/';

    public function __invoke(Request $request): Response
    {
        $device = $this->login($request);
        if (! $device instanceof AppPassword) {
            return $device;
        }

        $server = $this->server($device->user, $device, $request);
        $server->start();
        $answer = Sapi::$response;
        Sapi::$request = Sapi::$response = null;
        abort_if($answer === null, 500);

        return response($answer->getBodyAsString(), $answer->getStatus(), $answer->getHeaders());
    }

    /** The app password (with its account), or the answer to send instead. */
    private function login(Request $request): AppPassword|Response
    {
        $key = 'dav-login:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 20)) {
            return response('Zu viele Versuche. Bitte später erneut.', 429, ['Retry-After' => (string) RateLimiter::availableIn($key)]);
        }

        $email = (string) $request->getUser();
        $password = (string) $request->getPassword();
        $user = $email !== '' && $password !== '' ? User::query()->whereRaw('lower(email) = ?', [mb_strtolower($email)])->first() : null;
        $device = $user !== null ? $this->device($user, $password) : null;
        if ($device === null) {
            RateLimiter::hit($key, 60);

            return response('Anmeldung mit E-Mail und App-Passwort nötig.', 401, ['WWW-Authenticate' => 'Basic realm="Notes", charset="UTF-8"']);
        }

        if ($device->last_used_at === null || $device->last_used_at->lt(now()->subMinutes(5))) {
            $device->forceFill(['last_used_at' => now()])->saveQuietly();
        }

        return $device->setRelation('user', $user);
    }

    /** The app password that matches (hash checks are slow: a match is remembered for a few minutes). */
    private function device(User $user, string $password): ?AppPassword
    {
        $cacheKey = 'dav-device:'.hash('sha256', $user->id.'|'.$password);
        $id = Cache::get($cacheKey);
        if (is_int($id)) {
            // Still there? A deleted app password stops working at once.
            return $user->appPasswords()->find($id);
        }
        foreach ($user->appPasswords()->get() as $device) {
            if (Hash::check($password, $device->password)) {
                Cache::put($cacheKey, $device->id, now()->addMinutes(5));

                return $device;
            }
        }

        return null;
    }

    private function server(User $user, AppPassword $device, Request $request): Server
    {
        $principals = new PrincipalBackend($user);
        $davRequest = new DavRequest($request->getMethod(), $request->getRequestUri(), $request->headers->all(), $request->getContent());
        $davRequest->setAbsoluteUrl($request->getSchemeAndHttpHost().$request->getRequestUri());
        Sapi::$request = $davRequest;

        $server = new Server([
            new PrincipalCollection($principals),
            new CalendarRoot($principals, new CalendarBackend($user, $device)),
        ], new Sapi);
        $server->setBaseUri(self::BASE);
        $server->addPlugin(new AuthPlugin(new AuthBackend($user)));
        $acl = new AclPlugin;
        $acl->allowUnauthenticatedAccess = false;
        $acl->hideNodesFromListings = true;
        $server->addPlugin($acl);
        $server->addPlugin(new CalDavPlugin);

        return $server;
    }
}

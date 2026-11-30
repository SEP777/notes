<?php

namespace App\Mcp\Tools;

use App\Actions\Remote\RemoteControl;
use App\Models\User;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

/**
 * Base for tools that change notes or folders. They only work after the user
 * has switched writing (or deleting) on under "Claude verbinden" in Notes;
 * Claude itself additionally asks before each call.
 */
abstract class WriteTool extends Tool
{
    protected function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }

    /** An error response when the user hasn't allowed this, otherwise null. */
    protected function denied(User $user, bool $deleting = false): ?Response
    {
        if (! $user->claude_can_write) {
            return Response::error('Ändern ist für Claude in Notes ausgeschaltet. Die Person kann es in Notes unter Einstellungen → „Claude verbinden“ → „Claude darf ändern“ einschalten.');
        }
        if ($deleting && ! $user->claude_can_delete) {
            return Response::error('Löschen ist für Claude in Notes ausgeschaltet. Die Person kann es in Notes unter Einstellungen → „Claude verbinden“ → „Claude darf löschen“ einschalten.');
        }

        return null;
    }

    /** Lets open app windows reload what Claude just changed. */
    protected function announce(User $user, string $type, int $id, bool $deleted = false): void
    {
        app(RemoteControl::class)->send($user, 'changed', $type, $id, $deleted ? 'deleted' : null);
    }
}

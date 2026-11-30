<?php

namespace App\Actions\Remote;

use App\Models\RemoteCommand;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Sends "open / show" commands to the user's open app windows. The windows
 * poll for new commands while they are visible; that poll also tells us
 * whether any window is open at all.
 */
class RemoteControl
{
    /** Commands older than this are never executed (a window that wakes up later ignores them). */
    public const FRESH_SECONDS = 30;

    /** A window counts as open if it polled within this time. */
    public const ONLINE_SECONDS = 20;

    public function send(User $user, string $action, ?string $type = null, ?int $targetId = null, ?string $text = null): RemoteCommand
    {
        $user->remoteCommands()->where('created_at', '<', now()->subMinutes(10))->delete();

        return $user->remoteCommands()->create([
            'action' => $action,
            'target_type' => $type,
            'target_id' => $targetId,
            'text' => $text !== null ? mb_substr($text, 0, 200) : null,
        ]);
    }

    /**
     * New commands after the given id. Without an id the window has just opened:
     * it only learns where to start, so nothing old is replayed.
     *
     * @return array{last_id: int, commands: array<int, array{id: int, action: string, type: string|null, target_id: int|null, text: string|null}>}
     */
    public function poll(User $user, ?int $after): array
    {
        Cache::put($this->heartbeatKey($user), now()->getTimestamp(), self::ONLINE_SECONDS * 3);

        $lastId = (int) $user->remoteCommands()->max('id');
        if ($after === null) {
            return ['last_id' => $lastId, 'commands' => []];
        }

        $commands = $user->remoteCommands()
            ->where('id', '>', $after)
            ->where('created_at', '>=', now()->subSeconds(self::FRESH_SECONDS))
            ->orderBy('id')
            ->limit(20)
            ->get()
            ->map(fn (RemoteCommand $command) => $command->toClient())
            ->values()
            ->all();

        return ['last_id' => max($lastId, $after), 'commands' => $commands];
    }

    public function isOnline(User $user): bool
    {
        $seen = Cache::get($this->heartbeatKey($user));

        return is_int($seen) && $seen >= now()->getTimestamp() - self::ONLINE_SECONDS;
    }

    private function heartbeatKey(User $user): string
    {
        return "remote-online:{$user->id}";
    }
}

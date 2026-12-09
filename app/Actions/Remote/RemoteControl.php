<?php

namespace App\Actions\Remote;

use App\Models\RemoteCommand;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Sends "open / show" commands to the user's open app windows. The windows
 * poll for new commands while they are visible; that poll also tells us
 * which windows are open, and on which kind of device (Meilenstein 10).
 */
class RemoteControl
{
    /** Commands older than this are never executed (a window that wakes up later ignores them). */
    public const FRESH_SECONDS = 30;

    /** A window counts as open if it polled within this time. */
    public const ONLINE_SECONDS = 20;

    /** Kinds of device a command can be meant for. */
    public const DEVICES = ['phone' => 'Handy', 'tablet' => 'Tablet', 'computer' => 'Rechner'];

    /** Browsers a command can be meant for („in Firefox …“). The window says which it is (Brave looks like Chrome to the server). */
    public const BROWSERS = ['firefox' => 'Firefox', 'chrome' => 'Chrome', 'brave' => 'Brave', 'edge' => 'Edge', 'safari' => 'Safari', 'opera' => 'Opera', 'samsung' => 'Samsung Internet'];

    /** „auf dem Gerät „Handy““ / „im Browser „Firefox““ – where a command goes. */
    public static function target(string $target): string
    {
        return isset(self::BROWSERS[$target]) ? 'im Browser „'.self::BROWSERS[$target].'“' : 'auf dem Gerät „'.(self::DEVICES[$target] ?? $target).'“';
    }

    /** @param  string|null  $device  kind from DEVICES or a browser from BROWSERS, null = every open window */
    public function send(User $user, string $action, ?string $type = null, ?int $targetId = null, ?string $text = null, ?string $device = null): RemoteCommand
    {
        $user->remoteCommands()->where('created_at', '<', now()->subMinutes(10))->delete();

        $command = $user->remoteCommands()->make([
            'action' => $action,
            'target_type' => $type,
            'target_id' => $targetId,
            'text' => $text !== null ? mb_substr($text, 0, 200) : null,
        ]);
        $command->device = isset(self::DEVICES[$device ?? '']) || isset(self::BROWSERS[$device ?? '']) ? $device : null;
        $command->save();

        return $command;
    }

    /**
     * New commands after the given id. Without an id the window has just opened:
     * it only learns where to start, so nothing old is replayed. A window that
     * names its device also gets the commands meant for that kind of device.
     *
     * @param  array{id: string, kind: string, browser: string|null, label: string}|null  $window
     * @return array{last_id: int, commands: array<int, array{id: int, action: string, type: string|null, target_id: int|null, text: string|null}>}
     */
    public function poll(User $user, ?int $after, ?array $window = null): array
    {
        $this->seen($user, $window);

        $lastId = (int) $user->remoteCommands()->max('id');
        if ($after === null) {
            return ['last_id' => $lastId, 'commands' => []];
        }

        $mine = array_values(array_filter([$window['kind'] ?? null, $window['browser'] ?? null]));
        $commands = $user->remoteCommands()
            ->where('id', '>', $after)
            ->where('created_at', '>=', now()->subSeconds(self::FRESH_SECONDS))
            ->where(fn ($q) => $q->whereNull('device')->when($mine !== [], fn ($q) => $q->orWhereIn('device', $mine)))
            ->orderBy('id')
            ->limit(20)
            ->get()
            ->map(fn (RemoteCommand $command) => $command->toClient())
            ->values()
            ->all();

        return ['last_id' => max($lastId, $after), 'commands' => $commands];
    }

    /** Is a window open – on any device, or on one kind of device / in one browser? */
    public function isOnline(User $user, ?string $target = null): bool
    {
        if ($target === null) {
            $seen = Cache::get($this->heartbeatKey($user));

            return is_int($seen) && $seen >= now()->getTimestamp() - self::ONLINE_SECONDS;
        }

        return collect($this->devices($user))->contains(fn (array $d) => $d['kind'] === $target || $d['browser'] === $target);
    }

    /**
     * The windows open right now, newest first. Kept only in the cache: never stored.
     *
     * @return list<array{id: string, kind: string, browser: string|null, name: string, label: string, seen: int}>
     */
    public function devices(User $user): array
    {
        $since = now()->getTimestamp() - self::ONLINE_SECONDS;
        $devices = array_filter((array) Cache::get($this->devicesKey($user), []), fn ($d) => is_array($d) && ($d['seen'] ?? 0) >= $since);
        usort($devices, fn (array $a, array $b) => $b['seen'] <=> $a['seen']);

        return array_map(fn (array $d) => [
            'id' => (string) $d['id'],
            'kind' => (string) $d['kind'],
            'browser' => isset($d['browser']) ? (string) $d['browser'] : null,
            'name' => self::DEVICES[$d['kind']] ?? 'Gerät',
            'label' => (string) $d['label'],
            'seen' => (int) $d['seen'],
        ], $devices);
    }

    /**
     * „Handy (Android, Chrome)“ – for messages to Claude and the voice bar.
     *
     * @param  array{name: string, label: string}  $device
     */
    public static function describe(array $device): string
    {
        return $device['name'].($device['label'] !== '' ? " ({$device['label']})" : '');
    }

    /** Short "system, browser" from a User-Agent, e.g. „Android, Chrome“; the browser the window named wins. Only for display. */
    public static function labelFor(?string $agent, ?string $browser = null): string
    {
        $agent = (string) $agent;
        $system = match (true) {
            str_contains($agent, 'Android') => 'Android',
            (bool) preg_match('/iPhone|iPad|iPod/', $agent) => 'iOS',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Mac OS') => 'macOS',
            str_contains($agent, 'CrOS') => 'ChromeOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => null,
        };
        $browser = self::BROWSERS[$browser ?? ''] ?? match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'Firefox/') || str_contains($agent, 'FxiOS') => 'Firefox',
            str_contains($agent, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($agent, 'Chrome/') || str_contains($agent, 'CriOS') => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari',
            default => null,
        };

        return implode(', ', array_filter([$system, $browser]));
    }

    /** @param  array{id: string, kind: string, browser: string|null, label: string}|null  $window */
    private function seen(User $user, ?array $window): void
    {
        $now = now()->getTimestamp();
        Cache::put($this->heartbeatKey($user), $now, self::ONLINE_SECONDS * 3);
        if ($window === null) {
            return;
        }

        // shortcut: read-modify-write without a lock; two windows polling in the same instant can drop one entry until its next poll (3 s later).
        $devices = array_filter((array) Cache::get($this->devicesKey($user), []), fn ($d) => is_array($d) && ($d['seen'] ?? 0) >= $now - self::ONLINE_SECONDS);
        $devices[$window['id']] = $window + ['seen' => $now];
        // Never more than a handful: a user does not have 20 windows open at once.
        uasort($devices, fn (array $a, array $b) => $b['seen'] <=> $a['seen']);
        Cache::put($this->devicesKey($user), array_slice($devices, 0, 20, true), self::ONLINE_SECONDS * 3);
    }

    private function heartbeatKey(User $user): string
    {
        return "remote-online:{$user->id}";
    }

    private function devicesKey(User $user): string
    {
        return "remote-devices:{$user->id}";
    }
}

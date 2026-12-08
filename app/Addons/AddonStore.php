<?php

namespace App\Addons;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * The addon store: every public repository notes_addon_<id> of one GitHub
 * account. Only lists them; installing and removing runs as a server task
 * (ServerTasks::requestAddon → deploy/bin/notes-update).
 */
class AddonStore
{
    /** Keep equal to STORE_OWNER in deploy/bin/notes-update. */
    public const OWNER = 'SEP777';

    public const PREFIX = 'notes_addon_';

    private const CACHE_KEY = 'addon-store';

    /**
     * Addons in the store, sorted by id, or null when GitHub cannot be reached.
     *
     * @return list<array{id: string, repo: string, description: string, url: string, updated_at: string|null}>|null
     */
    public function available(bool $fresh = false): ?array
    {
        if ($fresh) {
            Cache::forget(self::CACHE_KEY);
        }
        /** @var list<array{id: string, repo: string, description: string, url: string, updated_at: string|null}>|null $cached only fetch() writes it */
        $cached = Cache::get(self::CACHE_KEY);
        if ($cached !== null) {
            return $cached;
        }

        $list = $this->fetch();
        if ($list !== null) {
            Cache::put(self::CACHE_KEY, $list, now()->addMinutes(10)); // GitHub allows 60 calls per hour without a token
        }

        return $list;
    }

    /** notes_addon_<id> → <id>, null for other or invalid names. */
    public static function idOf(string $repo): ?string
    {
        if (! str_starts_with($repo, self::PREFIX)) {
            return null;
        }
        $id = substr($repo, strlen(self::PREFIX));

        return preg_match(Manifest::ID, $id) ? $id : null;
    }

    /** @return list<array{id: string, repo: string, description: string, url: string, updated_at: string|null}>|null */
    private function fetch(): ?array
    {
        try {
            // shortcut: only the first 100 repositories of the account, add paging when it has more.
            $response = Http::acceptJson()->timeout(5)
                ->get('https://api.github.com/users/'.self::OWNER.'/repos', ['per_page' => 100, 'type' => 'owner']);
        } catch (Throwable) {
            return null;
        }
        if (! $response->successful() || ! is_array($response->json())) {
            return null;
        }

        $list = [];
        foreach ($response->json() as $repo) {
            if (! is_array($repo) || ! is_string($repo['name'] ?? null)) {
                continue;
            }
            $id = self::idOf($repo['name']);
            if ($id === null || ($repo['archived'] ?? false) || ($repo['private'] ?? false)) {
                continue;
            }
            $list[] = [
                'id' => $id,
                'repo' => $repo['name'],
                'description' => is_string($repo['description'] ?? null) ? $repo['description'] : '',
                'url' => 'https://github.com/'.self::OWNER.'/'.$repo['name'],
                'updated_at' => is_string($repo['pushed_at'] ?? null) ? $repo['pushed_at'] : null,
            ];
        }
        usort($list, fn (array $a, array $b) => strcmp($a['id'], $b['id']));

        return $list;
    }
}

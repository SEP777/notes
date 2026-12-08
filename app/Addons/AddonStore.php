<?php

namespace App\Addons;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Throwable;

/**
 * The addon store: every public repository notes_addon_<name> of one GitHub
 * account. The repository name only marks it as an addon; the addon id (and so
 * the folder it is installed into) comes from its addon.json. Only lists them;
 * installing and removing runs as a server task (ServerTasks::requestAddon →
 * deploy/bin/notes-update).
 *
 * @phpstan-type StoreAddon array{key: string, repo: string, id: string|null, name: string, description: string, version: string|null, error: string|null, url: string, updated_at: string|null}
 */
class AddonStore
{
    /** Keep equal to STORE_OWNER in deploy/bin/notes-update. */
    public const OWNER = 'SEP777';

    public const PREFIX = 'notes_addon_';

    /** What may follow the prefix; deploy/bin/notes-update checks the same pattern. */
    public const KEY = '/^[a-z0-9][a-z0-9_-]{0,50}$/';

    private const CACHE_KEY = 'addon-store';

    /**
     * Addons in the store, sorted by name, or null when GitHub cannot be reached.
     *
     * @return list<StoreAddon>|null
     */
    public function available(bool $fresh = false): ?array
    {
        if ($fresh) {
            Cache::forget(self::CACHE_KEY);
        }
        /** @var list<StoreAddon>|null $cached only fetch() writes it */
        $cached = Cache::get(self::CACHE_KEY);
        if ($cached !== null) {
            return $cached;
        }

        $list = $this->fetch();
        if ($list !== null) {
            Cache::put(self::CACHE_KEY, $list, now()->addMinutes(10)); // GitHub allows 60 API calls per hour without a token
        }

        return $list;
    }

    /** @return StoreAddon|null */
    public function find(string $key): ?array
    {
        foreach ($this->available() ?? [] as $addon) {
            if ($addon['key'] === $key) {
                return $addon;
            }
        }

        return null;
    }

    /** notes_addon_<name> → <name>, null for other or invalid names. */
    public static function keyOf(string $repo): ?string
    {
        $key = str_starts_with($repo, self::PREFIX) ? substr($repo, strlen(self::PREFIX)) : '';

        return preg_match(self::KEY, $key) ? $key : null;
    }

    /** @return list<StoreAddon>|null */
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

        /** @var array<string, array{name: string, branch: string, description: string, pushed_at: string|null}> $repos */
        $repos = [];
        foreach ($response->json() as $repo) {
            if (! is_array($repo) || ! is_string($repo['name'] ?? null) || ($repo['archived'] ?? false) || ($repo['private'] ?? false)) {
                continue;
            }
            $key = self::keyOf($repo['name']);
            if ($key !== null) {
                $repos[$key] = [
                    'name' => $repo['name'],
                    'branch' => is_string($repo['default_branch'] ?? null) ? $repo['default_branch'] : 'main',
                    'description' => is_string($repo['description'] ?? null) ? $repo['description'] : '',
                    'pushed_at' => is_string($repo['pushed_at'] ?? null) ? $repo['pushed_at'] : null,
                ];
            }
        }

        // The addon.json of each, in parallel (raw files do not count against the API limit).
        $manifests = $repos === [] ? [] : Http::pool(function (Pool $pool) use ($repos) {
            foreach ($repos as $key => $repo) {
                $pool->as((string) $key)->timeout(5)->get('https://raw.githubusercontent.com/'.self::OWNER.'/'
                    .$repo['name'].'/'.rawurlencode($repo['branch']).'/addon.json');
            }
        });

        $list = [];
        foreach ($repos as $key => $repo) {
            $key = (string) $key;
            $answer = $manifests[$key] ?? null;
            $manifest = null;
            $error = null;
            try {
                $manifest = Manifest::parse($answer instanceof Response && $answer->successful() ? $answer->body() : '');
                if (! $manifest->compatible(Addons::API)) {
                    $error = "Braucht die Addon-Schnittstelle {$manifest->requires}, Notes bietet ".Addons::API.'.';
                }
            } catch (InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
            $list[] = [
                'key' => $key,
                'repo' => $repo['name'],
                'id' => $manifest?->id,
                'name' => $manifest !== null ? $manifest->name : ucfirst(str_replace(['_', '-'], ' ', $key)),
                'description' => $manifest !== null && $manifest->description !== '' ? $manifest->description : $repo['description'],
                'version' => $manifest?->version,
                'error' => $error,
                // Built from the owner, never taken from GitHub's answer.
                'url' => 'https://github.com/'.self::OWNER.'/'.$repo['name'],
                'updated_at' => $repo['pushed_at'],
            ];
        }
        usort($list, fn (array $a, array $b) => strcasecmp($a['name'], $b['name']));

        return $list;
    }
}

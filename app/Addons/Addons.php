<?php

namespace App\Addons;

use App\Models\User;
use App\Support\Registry;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Finds addons in addons/<id>/ (config notes.addons_path), loads those the
 * admin switched on and knows who uses them. Code addons run with full
 * rights in this process, so only the admin installs them; a broken addon
 * is skipped (and reported), never takes the app down.
 */
class Addons
{
    /**
     * Version of the addon interface; addons ask for it with "requires": "^1.1".
     * Minor = something was added (older addons keep working), major = something
     * changed or went away. History and rules: resources/handbook/addon-entwicklung.md.
     */
    public const API = '1.1';

    /** What an addon may declare in "permissions" (shown to the admin; PHP has no sandbox). */
    public const PERMISSIONS = [
        'notes.read' => 'Notizen und Ordner lesen',
        'notes.write' => 'Notizen und Ordner anlegen und ändern',
        'network' => 'Andere Server im Internet erreichen',
        'mail' => 'E-Mails senden und abrufen',
    ];

    /** @var array<string, Manifest|string>|null id => manifest or German error */
    private ?array $found = null;

    /** @var array<string, object{id: string, version: string, enabled: bool, access: string, forced: bool, forced_theme: string|null}>|null */
    private ?array $installed = null;

    /** @var array<int, list<string>> user id => addon ids they switched on */
    private array $mine = [];

    /** @var array<int, list<string>> user id => addon ids the admin opened to them */
    private array $granted = [];

    /** @var array<string, true> */
    private array $autoloaded = [];

    public function __construct(private readonly Application $app, private readonly string $path) {}

    /** @return array<string, Manifest|string> */
    public function found(): array
    {
        if ($this->found === null) {
            $this->found = [];
            foreach (glob($this->path.'/*', GLOB_ONLYDIR) ?: [] as $dir) {
                try {
                    $manifest = Manifest::read($dir);
                    $this->found[$manifest->id] = $manifest->compatible(self::API)
                        ? $manifest
                        : "Braucht die Addon-Schnittstelle {$manifest->requires}, Notes bietet ".self::API.'.';
                } catch (InvalidArgumentException $e) {
                    $this->found[basename($dir)] = $e->getMessage();
                }
            }
            ksort($this->found);
        }

        return $this->found;
    }

    /** @return array<string, object{id: string, version: string, enabled: bool, access: string, forced: bool, forced_theme: string|null}> */
    public function installed(): array
    {
        if ($this->installed === null) {
            /** @var array<string, object{id: string, version: string, enabled: bool, access: string, forced: bool, forced_theme: string|null}> $rows */
            $rows = DB::table('addons')->orderBy('id')->get()
                ->map(fn (object $row) => (object) ['id' => (string) $row->id, 'version' => (string) $row->version, 'enabled' => (bool) $row->enabled,
                    'access' => (string) $row->access, 'forced' => (bool) $row->forced, 'forced_theme' => $row->forced_theme !== null ? (string) $row->forced_theme : null])
                ->keyBy('id')->all();
            $this->installed = $rows;
        }

        return $this->installed;
    }

    /** Register the providers, migrations and routes of the addons the admin switched on. */
    public function load(): void
    {
        if ($this->found() === []) {
            return; // no addons on disk: not even a query
        }
        try {
            $installed = $this->installed();
        } catch (Throwable) {
            return; // table not there yet (first migration)
        }
        foreach ($installed as $row) {
            $manifest = $this->found()[$row->id] ?? null;
            if (! $row->enabled || ! $manifest instanceof Manifest) {
                continue;
            }
            try {
                $this->register($manifest);
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    /** Admin: switch an addon on (runs its migrations first) or off (its data stays). */
    public function setEnabled(string $id, bool $enabled): void
    {
        $manifest = $this->found()[$id] ?? null;
        if (! $manifest instanceof Manifest) {
            throw new RuntimeException(is_string($manifest) ? $manifest : 'Dieses Addon gibt es nicht.');
        }
        if ($enabled) {
            $this->autoload($manifest);
            if (! is_subclass_of($manifest->provider(), Addon::class)) {
                throw new RuntimeException("Die Klasse {$manifest->provider()} fehlt oder erbt nicht von App\\Addons\\Addon.");
            }
            if (is_dir($manifest->path.'/database/migrations')) {
                Artisan::call('migrate', ['--path' => $manifest->path.'/database/migrations', '--realpath' => true, '--force' => true]);
            }
        }
        $values = ['enabled' => $enabled, 'updated_at' => now()];
        DB::table('addons')->updateOrInsert(['id' => $id], $enabled ? $values + ['version' => $manifest->version] : $values);
        $this->installed = null;
    }

    /**
     * Switched on by the admin, open to this user, and (if it is per user)
     * switched on by the user or forced by the admin. Everything that asks
     * "may this user use the addon" ends here (allows, routes, slots …).
     */
    public function enabledFor(User $user, string $id): bool
    {
        $manifest = $this->found()[$id] ?? null;
        if (! $manifest instanceof Manifest || ! $this->permitted($user, $id)) {
            return false;
        }
        $row = $this->installed()[$id];

        return ! $manifest->perUser || $row->forced || in_array($id, $this->mine($user), true);
    }

    /** Switched on by the admin and open to this user (all accounts or one of the selected). */
    public function permitted(User $user, string $id): bool
    {
        $row = $this->installed()[$id] ?? null;
        if ($row === null || ! $row->enabled) {
            return false;
        }

        return $row->access !== 'some' || in_array($id, $this->granted[$user->id] ??= array_values(
            DB::table('addon_access')->where('user_id', $user->id)->pluck('addon_id')->map(fn ($id) => (string) $id)->all(),
        ), true);
    }

    /** Forced by the admin on the user (their own on/off switch is locked). */
    public function forced(User $user, string $id): bool
    {
        return ($this->installed()[$id]->forced ?? false) && $this->permitted($user, $id);
    }

    /** The theme an addon forces on this user, if any (first addon by id wins). */
    public function forcedTheme(User $user): ?string
    {
        if ($this->found() === []) {
            return null;
        }
        foreach ($this->installed() as $row) {
            if ($row->forced_theme !== null && Registry::owner('themes', $row->forced_theme) === $row->id && $this->permitted($user, $row->id)) {
                return $row->forced_theme;
            }
        }

        return null;
    }

    /** @return list<int> the selected accounts of an addon */
    public function accessUsers(string $id): array
    {
        return array_values(DB::table('addon_access')->where('addon_id', $id)->orderBy('user_id')
            ->pluck('user_id')->map(fn ($id) => (int) $id)->all());
    }

    /**
     * Admin: who may use an installed addon, whether it is forced on, which of its themes is forced.
     *
     * @param  list<int>  $users  the selected accounts, for access "some"
     */
    public function setAccess(string $id, string $access, bool $forced, ?string $forcedTheme, array $users): void
    {
        DB::transaction(function () use ($id, $access, $forced, $forcedTheme, $users) {
            DB::table('addons')->where('id', $id)->update([
                'access' => $access, 'forced' => $forced, 'forced_theme' => $forcedTheme, 'updated_at' => now(),
            ]);
            DB::table('addon_access')->where('addon_id', $id)->delete();
            if ($access === 'some') {
                DB::table('addon_access')->insert(array_map(fn (int $user) => ['addon_id' => $id, 'user_id' => $user], array_values(array_unique($users))));
            }
        });
        $this->installed = null;
        $this->granted = [];
    }

    /** May the user see what this registry entry's owner added? The core (null) always. */
    public function allows(?User $user, ?string $owner): bool
    {
        return $owner === null || ($user !== null && $this->enabledFor($user, $owner));
    }

    /**
     * What the user's switched-on addons add to the UI: slot name => entries.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function slotsFor(User $user): array
    {
        $slots = [];
        foreach (Registry::get('slots') as $name => $entry) {
            $owner = Registry::owner('slots', $name);
            if (is_array($entry) && $this->allows($user, $owner)) {
                $slots[(string) $entry['slot']][] = ['addon' => $owner] + $entry;
            }
        }

        return $slots;
    }

    /**
     * Addons the user can switch on for themselves (or sees forced on).
     *
     * @return list<Manifest>
     */
    public function available(User $user): array
    {
        return array_values(array_filter(
            $this->found(),
            fn (Manifest|string $m) => $m instanceof Manifest && $m->perUser && $this->permitted($user, $m->id),
        ));
    }

    /** @return list<string> */
    public function mine(User $user): array
    {
        return $this->mine[$user->id] ??= array_values(DB::table('addon_user')->where('user_id', $user->id)
            ->pluck('addon_id')->map(fn ($id) => (string) $id)->all());
    }

    public function setMine(User $user, string $id, bool $on): void
    {
        $on
            ? DB::table('addon_user')->insertOrIgnore(['addon_id' => $id, 'user_id' => $user->id])
            : DB::table('addon_user')->where(['addon_id' => $id, 'user_id' => $user->id])->delete();
        unset($this->mine[$user->id]);
    }

    private function register(Manifest $manifest): void
    {
        $this->autoload($manifest);
        $class = $manifest->provider();
        $provider = new $class($this->app);
        if (! $provider instanceof Addon) {
            throw new RuntimeException("{$class} erbt nicht von App\\Addons\\Addon.");
        }
        $provider->manifest = $manifest;

        $migrations = $manifest->path.'/database/migrations';
        if (is_dir($migrations)) {
            $this->app->afterResolving('migrator', fn (Migrator $migrator) => $migrator->path($migrations));
            if ($this->app->resolved('migrator')) {
                $this->app->make('migrator')->path($migrations);
            }
        }
        $routes = $manifest->path.'/routes/web.php';
        // Also with a route cache (php artisan optimize): an addon switched on
        // later must work without a new cache; cached duplicates match first.
        // Needs the cache loaded before this (AppServiceProvider::register).
        if (is_file($routes)) {
            Route::middleware(['web', 'auth', 'verified', 'addon:'.$manifest->id])->group($routes);
        }

        Registry::$owner = $manifest->id;
        try {
            $this->app->register($provider);
        } finally {
            Registry::$owner = null;
        }
    }

    private function autoload(Manifest $manifest): void
    {
        if (isset($this->autoloaded[$manifest->id])) {
            return;
        }
        $this->autoloaded[$manifest->id] = true;
        $prefix = $manifest->namespace();
        $dir = $manifest->path.'/src/';
        spl_autoload_register(function (string $class) use ($prefix, $dir) {
            if (str_starts_with($class, $prefix)) {
                $file = $dir.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
                if (is_file($file)) {
                    require $file;
                }
            }
        });
    }
}

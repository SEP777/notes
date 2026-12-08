<?php

namespace App\Addons;

use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * The addon.json of an addon in addons/<id>/:
 *
 *     {
 *         "id": "hello",                     // = folder name, a-z, 0-9, -
 *         "name": "Hallo",
 *         "description": "Was es tut",
 *         "version": "1.0.0",
 *         "requires": "^1.0",                // Addon-Schnittstelle (Addons::API)
 *         "permissions": ["notes.read"],     // Addons::PERMISSIONS, nur zur Information
 *         "per_user": true                   // Nutzer schalten es selbst ein (Standard)
 *     }
 *
 * The provider is Addons\<Studly>\<Studly>Addon in src/<Studly>Addon.php.
 */
final class Manifest
{
    /** Allowed addon ids (= folder name); deploy/bin/notes-update checks the same pattern. */
    public const ID = '/^[a-z][a-z0-9-]{1,30}$/';

    /** @param list<string> $permissions */
    private function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $description,
        public readonly string $version,
        public readonly string $requires,
        public readonly array $permissions,
        public readonly bool $perUser,
        public readonly string $path,
    ) {}

    /** @throws InvalidArgumentException with a German message */
    public static function read(string $path): self
    {
        $file = $path.'/addon.json';
        $manifest = self::parse(is_file($file) ? (string) file_get_contents($file) : '', $path);
        if ($manifest->id !== basename($path)) {
            throw new InvalidArgumentException("„id“ ist „{$manifest->id}“, der Ordner heißt aber „".basename($path).'“.');
        }

        return $manifest;
    }

    /**
     * Check an addon.json (also one read from GitHub for the addon store).
     *
     * @throws InvalidArgumentException with a German message
     */
    public static function parse(string $json, string $path = ''): self
    {
        $data = json_decode($json, true);
        if (! is_array($data)) {
            throw new InvalidArgumentException('addon.json fehlt oder ist kein gültiges JSON.');
        }

        $id = $data['id'] ?? null;
        if (! is_string($id) || ! preg_match(self::ID, $id)) {
            throw new InvalidArgumentException('„id“ fehlt oder ist ungültig (erlaubt: a–z, 0–9, -).');
        }
        foreach (['name', 'version', 'requires'] as $key) {
            if (! is_string($data[$key] ?? null) || trim($data[$key]) === '') {
                throw new InvalidArgumentException("„{$key}“ fehlt.");
            }
        }
        if (! preg_match('/^\d+\.\d+\.\d+$/', $data['version'])) {
            throw new InvalidArgumentException('„version“ muss die Form 1.2.3 haben.');
        }
        if (! preg_match('/^\^\d+\.\d+$/', $data['requires'])) {
            throw new InvalidArgumentException('„requires“ muss die Form ^1.0 haben.');
        }
        $permissions = $data['permissions'] ?? [];
        if (! is_array($permissions) || array_diff($permissions, array_keys(Addons::PERMISSIONS)) !== []) {
            throw new InvalidArgumentException('„permissions“ enthält unbekannte Rechte.');
        }

        return new self(
            id: $id,
            name: trim($data['name']),
            description: is_string($data['description'] ?? null) ? $data['description'] : '',
            version: $data['version'],
            requires: $data['requires'],
            permissions: array_values(array_map('strval', $permissions)),
            perUser: ($data['per_user'] ?? true) !== false,
            path: $path,
        );
    }

    /** Does the addon work with this version of the addon interface? */
    public function compatible(string $api): bool
    {
        [$major, $minor] = array_map('intval', explode('.', ltrim($this->requires, '^')));
        [$apiMajor, $apiMinor] = array_map('intval', explode('.', $api));

        return $major === $apiMajor && $minor <= $apiMinor;
    }

    public function namespace(): string
    {
        return 'Addons\\'.Str::studly($this->id).'\\';
    }

    public function provider(): string
    {
        return $this->namespace().Str::studly($this->id).'Addon';
    }
}

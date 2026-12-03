<?php

namespace App\Support;

/**
 * Lists the core fills itself and addons can add to (note types, themes,
 * handbook chapters, Claude tools, UI slots, voice words, welcome features).
 * Entries live in the container, so every request – and every test – starts
 * with only the core's own. Entries added while an addon boots remember it
 * as their owner, so per-user addons only show for users who switched them on.
 */
final class Registry
{
    /** The addon booting right now (set by App\Addons\Addons). */
    public static ?string $owner = null;

    /** @return array<string, mixed> */
    public static function get(string $list): array
    {
        $key = 'registry.'.$list;

        /** @var array<string, mixed> */
        return app()->bound($key) ? app($key) : [];
    }

    /** Add (or replace) an entry; the core's own entries cannot be replaced. */
    public static function add(string $list, string $name, mixed $entry): void
    {
        app()->instance('registry.'.$list, [...self::get($list), $name => $entry]);
        app()->instance('registry-owners.'.$list, [...self::owners($list), $name => self::$owner]);
    }

    /** The addon that added the entry, null for the core. */
    public static function owner(string $list, string $name): ?string
    {
        return self::owners($list)[$name] ?? null;
    }

    /** @return array<string, string|null> */
    private static function owners(string $list): array
    {
        $key = 'registry-owners.'.$list;

        /** @var array<string, string|null> */
        return app()->bound($key) ? app($key) : [];
    }
}

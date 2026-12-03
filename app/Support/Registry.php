<?php

namespace App\Support;

/**
 * Lists the core fills itself and addons can add to (note types, themes,
 * handbook chapters, Claude tools). Entries live in the container, so every
 * request – and every test – starts with only the core's own.
 */
final class Registry
{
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
    }
}

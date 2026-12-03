<?php

namespace App\Support;

/**
 * Available looks. The CSS lives in resources/css/app.css under
 * [data-theme="…"], the picker in resources/js/lib/themes.ts.
 * Addons add theirs with register().
 */
final class Themes
{
    public const DEFAULT = 'default';

    /** The core's own themes => always light? */
    private const CORE = [self::DEFAULT => false, 'xp' => true];

    /** @return list<string> */
    public static function all(): array
    {
        return array_keys(self::themes());
    }

    /** Themes that always use the light colour scheme. */
    public static function lightOnly(string $theme): bool
    {
        return self::themes()[$theme] ?? false;
    }

    public static function register(string $id, bool $lightOnly = false): void
    {
        Registry::add('themes', $id, $lightOnly);
    }

    /** @return array<string, bool> */
    private static function themes(): array
    {
        /** @var array<string, bool> $added */
        $added = Registry::get('themes');

        return [...self::CORE, ...array_diff_key($added, self::CORE)];
    }
}

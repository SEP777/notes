<?php

namespace App\Support;

/**
 * Available looks. The CSS lives in resources/css/app.css under
 * [data-theme="…"], the picker in resources/js/lib/themes.ts.
 */
final class Themes
{
    public const DEFAULT = 'default';

    /** Themes that always use the light colour scheme. */
    public const LIGHT_ONLY = ['xp'];

    /** @var list<string> */
    public const ALL = [self::DEFAULT, 'xp'];
}

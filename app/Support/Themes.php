<?php

namespace App\Support;

use App\Addons\Addons;
use App\Models\User;
use App\Models\UserTheme;

/**
 * Available looks. Core and addon themes bring their own CSS under
 * [data-theme="…"] (core: resources/css/app.css, addons: their
 * resources/css/*.css, bundled at build time). Own themes of users are only
 * colour values; their CSS is made here and never contains anything else.
 */
final class Themes
{
    public const DEFAULT = 'default';

    /** The core's own themes: id => [name, description, always light?]. */
    private const CORE = [
        self::DEFAULT => ['Standard', 'Schlicht mit Bernstein-Akzenten, hell und dunkel.', false],
        'xp' => ['Windows XP', 'Blaue Fenster mit Titelleiste, beige Flächen, grüner Start-Knopf – im Stil von 2001.', true],
    ];

    /** Colours of an own theme: key => label. */
    public const TOKENS = [
        'background' => 'Hintergrund',
        'foreground' => 'Text',
        'card' => 'Karten und Felder',
        'primary' => 'Knöpfe',
        'sidebar' => 'Seitenleiste',
        'accent' => 'Akzent (Links, Markierungen)',
    ];

    /**
     * Core and addon theme ids (not the users' own).
     *
     * @return list<string>
     */
    public static function all(): array
    {
        return array_keys(self::themes());
    }

    /**
     * The account's look for the page: always light? and the CSS of an own theme.
     *
     * @return array{id: string, lightOnly: bool, css: string}
     */
    public static function current(?User $user): array
    {
        $forced = $user !== null ? app(Addons::class)->forcedTheme($user) : null;
        if ($forced !== null) {
            return ['id' => $forced, 'lightOnly' => self::themes()[$forced][2] ?? false, 'css' => ''];
        }
        $id = $user !== null ? $user->theme : self::DEFAULT;
        if ($user !== null && preg_match('/^u(\d+)$/', $id, $m)) {
            $own = $user->themes()->whereKey((int) $m[1])->first();
            if ($own === null) {
                return ['id' => self::DEFAULT, 'lightOnly' => false, 'css' => ''];
            }

            return ['id' => $id, 'lightOnly' => $own->dark === null, 'css' => self::css($own)];
        }

        // An addon theme the account may no longer use (addon off, not opened to it) falls back.
        if (! isset(self::themes()[$id]) || ($user !== null && ! app(Addons::class)->allows($user, Registry::owner('themes', $id)))) {
            $id = self::DEFAULT;
        }

        return ['id' => $id, 'lightOnly' => self::themes()[$id][2], 'css' => ''];
    }

    /**
     * The theme the admin forced on the account (shown locked in the settings).
     *
     * @return array{id: string, name: string}|null
     */
    public static function forced(User $user): ?array
    {
        $id = app(Addons::class)->forcedTheme($user);

        return $id !== null ? ['id' => $id, 'name' => self::themes()[$id][0] ?? $id] : null;
    }

    /**
     * Ids of an addon's themes with their names (for the admin).
     *
     * @return list<array{id: string, name: string}>
     */
    public static function ofAddon(string $addon): array
    {
        $list = [];
        foreach (self::themes() as $id => [$name]) {
            if (Registry::owner('themes', $id) === $addon) {
                $list[] = ['id' => $id, 'name' => $name];
            }
        }

        return $list;
    }

    /** An addon's theme; its CSS goes into the addon's resources/css. */
    public static function register(string $id, string $name, string $description = '', bool $lightOnly = false): void
    {
        if (! preg_match('/^[a-z][a-z0-9-]{1,19}$/', $id)) {
            throw new \InvalidArgumentException('Theme-ID: a–z, 0–9 und -, höchstens 20 Zeichen.');
        }
        Registry::add('themes', $id, [$name, $description, $lightOnly]);
    }

    /**
     * What the user can choose: core, addons they use, their own.
     *
     * @return list<array{id: string, name: string, description: string, lightOnly: bool, own: bool, light?: array<string, string>, dark?: array<string, string>|null}>
     */
    public static function for(User $user): array
    {
        $addons = app(Addons::class);
        $list = [];
        foreach (self::themes() as $id => [$name, $description, $lightOnly]) {
            if ($addons->allows($user, Registry::owner('themes', $id))) {
                $list[] = ['id' => $id, 'name' => $name, 'description' => $description, 'lightOnly' => $lightOnly, 'own' => false];
            }
        }
        foreach ($user->themes()->orderBy('name')->get() as $theme) {
            $list[] = ['id' => $theme->key(), 'name' => $theme->name, 'description' => 'Eigenes Theme', 'lightOnly' => $theme->dark === null,
                'own' => true, 'light' => $theme->light, 'dark' => $theme->dark];
        }

        return $list;
    }

    /** @return list<string> */
    public static function ids(User $user): array
    {
        return array_column(self::for($user), 'id');
    }

    /** CSS of own themes – only colour values checked by rules(), nothing else. */
    public static function css(UserTheme ...$themes): string
    {
        $css = '';
        foreach ($themes as $theme) {
            $id = $theme->key();
            $css .= ":root[data-theme='{$id}']{color-scheme:light;".self::variables($theme->light).'}';
            if ($theme->dark !== null) {
                $css .= ":root.dark[data-theme='{$id}']{color-scheme:dark;".self::variables($theme->dark).'}';
            }
        }

        return $css;
    }

    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        $rules = ['name' => ['required', 'string', 'max:60'], 'light' => ['required', 'array'], 'dark' => ['nullable', 'array']];
        foreach (array_keys(self::TOKENS) as $token) {
            $rules["light.{$token}"] = ['required', 'string', 'regex:/^#[0-9a-f]{6}$/i'];
            $rules["dark.{$token}"] = ['required_with:dark', 'string', 'regex:/^#[0-9a-f]{6}$/i'];
        }

        return $rules;
    }

    /** @param array<string, string> $c */
    private static function variables(array $c): string
    {
        $hex = fn (string $key) => preg_match('/^#[0-9a-f]{6}$/i', $c[$key] ?? '') ? strtolower($c[$key]) : '#808080';
        [$bg, $fg, $card, $primary, $sidebar, $accent] = array_map($hex, array_keys(self::TOKENS));
        $mix = fn (string $a, int $percent, string $b) => "color-mix(in oklab,{$a} {$percent}%,{$b})";
        $vars = [
            'background' => $bg, 'foreground' => $fg,
            'card' => $card, 'card-foreground' => $fg, 'popover' => $card, 'popover-foreground' => $fg,
            'primary' => $primary, 'primary-foreground' => self::onColour($primary),
            'secondary' => $mix($fg, 6, $bg), 'secondary-foreground' => $fg,
            'muted' => $mix($fg, 6, $bg), 'muted-foreground' => $mix($fg, 62, $bg),
            'accent' => $mix($accent, 14, $bg), 'accent-foreground' => $fg,
            'border' => $mix($fg, 16, $bg), 'input' => $mix($fg, 22, $bg), 'ring' => $accent,
            'sidebar' => $sidebar, 'sidebar-foreground' => self::onColour($sidebar),
            'sidebar-primary' => $accent, 'sidebar-primary-foreground' => self::onColour($accent),
            'sidebar-accent' => $mix(self::onColour($sidebar), 10, $sidebar), 'sidebar-accent-foreground' => self::onColour($sidebar),
            'sidebar-border' => $mix(self::onColour($sidebar), 14, $sidebar), 'sidebar-ring' => $accent,
        ];
        // The app's amber accents follow the accent colour.
        foreach ([50 => 10, 100 => 20, 200 => 40, 300 => 60, 400 => 80] as $step => $p) {
            $vars["color-amber-{$step}"] = $mix($accent, $p, '#fff');
        }
        $vars['color-amber-500'] = $accent;
        foreach ([600 => 80, 700 => 65, 800 => 50, 900 => 35, 950 => 20] as $step => $p) {
            $vars["color-amber-{$step}"] = $mix($accent, $p, '#000');
        }

        return implode('', array_map(fn ($k, $v) => "--{$k}:{$v};", array_keys($vars), $vars));
    }

    /** Black or white, whichever reads better on the colour. */
    private static function onColour(string $hex): string
    {
        [$r, $g, $b] = array_map(fn ($i) => hexdec(substr($hex, $i, 2)) / 255, [1, 3, 5]);
        $lin = fn (float $v) => $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        $luminance = 0.2126 * $lin($r) + 0.7152 * $lin($g) + 0.0722 * $lin($b);

        return $luminance > 0.179 ? '#000' : '#fff';
    }

    /** @return array<string, array{0: string, 1: string, 2: bool}> */
    private static function themes(): array
    {
        /** @var array<string, array{0: string, 1: string, 2: bool}> $added */
        $added = Registry::get('themes');

        return [...self::CORE, ...array_diff_key($added, self::CORE)];
    }
}

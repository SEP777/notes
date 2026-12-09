<?php

namespace App\Support;

/**
 * Neue Funktionen für den Update-Newsletter: die abgehakten Steps aus
 * ROADMAP.md („- [x] **Step N – Titel:** Text“). Die Liste pflegt sich damit
 * von selbst – wer einen Step abhakt, schreibt den Newsletter mit. Steht
 * „(Admin)“ am Ende des Titels („**Step N – Titel (Admin):**“), ist es eine
 * Neuerung nur für Admins: die bekommen nur Admin-Konten.
 */
final class Changelog
{
    /** Längere Beschreibungen werden am Satzende gekürzt. */
    public const MAX_TEXT = 320;

    /** @return list<array{step: int, title: string, text: string, admin: bool}> nach Step sortiert */
    public static function since(int $step, ?string $file = null): array
    {
        $items = array_filter(self::all($file), fn (array $item) => $item['step'] > $step);
        usort($items, fn (array $a, array $b) => $a['step'] <=> $b['step']);

        return $items;
    }

    public static function latest(?string $file = null): int
    {
        return max([0, ...array_column(self::all($file), 'step')]);
    }

    /** @return list<array{step: int, title: string, text: string, admin: bool}> */
    public static function all(?string $file = null): array
    {
        $content = @file_get_contents($file ?? base_path('ROADMAP.md'));
        $items = [];
        foreach (preg_split('/\R/u', $content === false ? '' : $content) ?: [] as $line) {
            if (! preg_match('/^- \[x\] \*\*Step (\d+)(?:\.\d+)? – (.+?)\*\*(.*)$/u', $line, $m)) {
                continue;
            }
            $title = rtrim(self::plain($m[2]), ' :.');
            $admin = (bool) preg_match('/\s*\(Admin\)$/u', $title);
            $title = (string) preg_replace('/\s*\(Admin\)$/u', '', $title);
            // Only what the step does for people, not how it was built.
            $text = self::plain(ltrim((preg_split('/_Gebaut:_|_Offen:_/u', $m[3]) ?: [''])[0], ' :.'));
            $items[(int) $m[1]] = ['step' => (int) $m[1], 'title' => $title, 'text' => self::shorten($text), 'admin' => $admin];
        }

        return array_values($items);
    }

    /** Markdown raus: Links zu Text, Code in Klammern weg, Hervorhebungen weg. */
    /**
     * What one account gets: admins everything, everyone else no admin items.
     *
     * @param  list<array{step: int, title: string, text: string, admin: bool}>  $items
     * @return list<array{step: int, title: string, text: string, admin: bool}>
     */
    public static function for(array $items, bool $admin): array
    {
        return $admin ? $items : array_values(array_filter($items, fn (array $item) => ! $item['admin']));
    }

    private static function plain(string $text): string
    {
        $text = (string) preg_replace('/\[([^\]]+)\]\([^)]*\)/u', '$1', $text);
        $text = (string) preg_replace('/\s*\([^()]*`[^()]*\)/u', '', $text);
        $text = str_replace(['**', '`'], '', $text);
        $text = (string) preg_replace('/(?<![\w])_([^_]+)_(?![\w])/u', '$1', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    private static function shorten(string $text): string
    {
        if (mb_strlen($text) <= self::MAX_TEXT) {
            return $text;
        }
        $cut = mb_substr($text, 0, self::MAX_TEXT);
        $end = max((int) mb_strrpos($cut, '. '), (int) mb_strrpos($cut, '; '));

        return $end > 80 ? rtrim(mb_substr($cut, 0, $end + 1), ';').(str_ends_with(mb_substr($cut, 0, $end + 1), ';') ? '.' : '') : rtrim($cut).' …';
    }
}

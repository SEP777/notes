<?php

namespace App\Actions\Help;

use App\Addons\Addons;
use App\Models\User;
use App\Support\Registry;
use Illuminate\Support\Str;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\Extension\Table\TableExtension;

/**
 * Das Handbuch: Kapitel als Markdown-Dateien in resources/handbook.
 *
 * Die Texte stammen aus dem Repository (keine Nutzereingaben); trotzdem wird
 * HTML im Markdown entfernt und unsichere Links werden nicht zugelassen.
 */
class LoadHandbook
{
    /**
     * Kapitel in Lesereihenfolge: Slug => [Titel, Kurzbeschreibung, nur für Admins].
     *
     * @var array<string, array{0: string, 1: string, 2: bool}>
     */
    public const CHAPTERS = [
        'erste-schritte' => ['Erste Schritte', 'Anmelden, erste Notiz, als App auf den Home-Bildschirm', false],
        'notizen' => ['Notizen schreiben', 'Titel, Zeilen und Absätze, Werkzeugleiste, Formatieren, Umsortieren, Anheften', false],
        'ordner' => ['Ordner', 'Anlegen, Unterordner, Name und Farbe, löschen', false],
        'verschieben' => ['Verschieben und Ordnen', 'Drag & Drop, Verschieben-Dialog, Überordner erstellen', false],
        'pinwaende' => ['Pinwände', 'Notizen anordnen, Größe ändern, mit Fäden verbinden', false],
        'kalender' => ['Kalender', 'Termine und Geburtstage im Monat, Termin anlegen', false],
        'uebersicht' => ['Übersicht', 'Notizen, Ordner, Kalender oder Galaxie in einem Raster mit 9 Feldern anordnen', false],
        'galaxie' => ['Galaxie', 'Alle Ordner und Notizen als 3D-Sternenkarte, drehen, zoomen, suchen', false],
        'sprachbefehle' => ['Sprachbefehle', 'Per Sprache – auch mehrere Befehle in einem Satz – öffnen, anlegen, diktieren, verschieben, löschen, auf der Karte zeigen', false],
        'suche' => ['Suchen', 'In allen Notizen nach Wörtern suchen', false],
        'import-export' => ['Import & Export', 'Notizen als Datei sichern und übernehmen', false],
        'claude-connector' => ['Claude verbinden', 'Claude lesen, ändern und in der App zeigen lassen, Rechte, Verbindung trennen', false],
        'konto-und-sicherheit' => ['Konto und Sicherheit', 'Profil, Passwort, Passkeys, 2FA, Theme und Darstellung', false],
        'administration' => ['Administration', 'Updates per Knopfdruck, Admin-Rechte, Backups', true],
        'architektur' => ['System-Architektur', 'Wie Notes unter der Haube funktioniert: Aufbau, Datenmodell, Sicherheit, Claude, Server', true],
        'addon-entwicklung' => ['Eigenes Addon entwickeln', 'Gerüst anlegen, Manifest, Andockstellen, Regeln, Tests, veröffentlichen', true],
    ];

    /**
     * Alle Kapitel: die des Kerns, dahinter die per register() hinzugefügten.
     *
     * @return array<string, array{0: string, 1: string, 2: bool, 3?: string}>
     */
    public static function all(): array
    {
        /** @var array<string, array{0: string, 1: string, 2: bool, 3: string}> $added */
        $added = Registry::get('handbook');

        return [...self::CHAPTERS, ...array_diff_key($added, self::CHAPTERS)];
    }

    /** Ein weiteres Kapitel, z. B. aus einem Addon: $file ist der Pfad zur Markdown-Datei. */
    public static function register(string $slug, string $title, string $description, string $file, bool $adminOnly = false): void
    {
        Registry::add('handbook', $slug, [$title, $description, $adminOnly, $file]);
    }

    /**
     * Kapitel, die der Nutzer sehen darf – mit reinem Text für die Suche.
     *
     * @return list<array{slug: string, title: string, description: string, text: string}>
     */
    public function chapters(User $user): array
    {
        $chapters = [];

        foreach (self::all() as $slug => [$title, $description, $adminOnly]) {
            if (($adminOnly && ! $user->is_admin) || ! self::allowed($user, $slug)) {
                continue;
            }

            $chapters[] = [
                'slug' => $slug,
                'title' => $title,
                'description' => $description,
                'text' => trim(preg_replace('/\s+/u', ' ', strip_tags($this->html($slug))) ?? ''),
            ];
        }

        return $chapters;
    }

    /**
     * Ein Kapitel als HTML mit Inhaltsverzeichnis; null, wenn es das Kapitel
     * nicht gibt oder der Nutzer es nicht sehen darf.
     *
     * @return array{slug: string, title: string, html: string, sections: list<array{id: string, title: string}>}|null
     */
    public function chapter(User $user, string $slug): ?array
    {
        $meta = self::all()[$slug] ?? null;

        if ($meta === null || ($meta[2] && ! $user->is_admin) || ! self::allowed($user, $slug)) {
            return null;
        }

        $html = $this->html($slug);
        preg_match_all('/<h2 id="([^"]+)">(.*?)<\/h2>/u', $html, $matches, PREG_SET_ORDER);

        return [
            'slug' => $slug,
            'title' => $meta[0],
            // Die erste Überschrift zeigt die Seite selbst an.
            'html' => preg_replace('/<h1[^>]*>.*?<\/h1>\s*/u', '', $html, 1) ?? $html,
            'sections' => array_map(fn (array $match): array => [
                'id' => $match[1],
                'title' => html_entity_decode(strip_tags($match[2])),
            ], $matches),
        ];
    }

    /** Chapters of addons only for users who switched the addon on. */
    private static function allowed(User $user, string $slug): bool
    {
        return app(Addons::class)->allows($user, Registry::owner('handbook', $slug));
    }

    private function html(string $slug): string
    {
        return Str::markdown(
            (string) file_get_contents(self::all()[$slug][3] ?? resource_path("handbook/{$slug}.md")),
            [
                'html_input' => 'strip',
                'allow_unsafe_links' => false,
                'heading_permalink' => [
                    'insert' => 'none',
                    'apply_id_to_heading' => true,
                    'id_prefix' => '',
                    'fragment_prefix' => '',
                    'min_heading_level' => 2,
                    'max_heading_level' => 2,
                ],
            ],
            [new HeadingPermalinkExtension, new TableExtension],
        );
    }
}

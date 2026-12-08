# Notes

Intuitive Notiz-App, fürs Handy optimiert. Geplante Adresse: `https://notes.sep-7.de`

## Funktionen

- **Ordner** anlegen, umbenennen, löschen, beliebig verschachteln. Löschen verliert nie Notizen: Inhalt und Unterordner wandern eine Ebene nach oben.
- **Notizen** als Text mit **optionalem Titel** (ohne eigenen Titel ist die erste Zeile der Titel), gespeichert wird automatisch beim Tippen (auch beim App-Wechsel am Handy). Leer verlassene Notizen verschwinden von selbst.
- Notizen **anheften**, in einen anderen Ordner **verschieben**, **löschen**.
- **Werkzeugleiste** über dem Text: Alles markieren, Wort/Satz/Absatz markieren, Auswahl kopieren, Absätze per Drag & Drop umsortieren.
- **Formatieren**: fett, kursiv, unterstrichen, durchgestrichen (zweite Leiste, auch per Tastenkürzel).
- **Ordnerfarben** aus einer Palette oder frei per Farbauswahl.
- **Themes**: Standard (hell/dunkel) und Windows XP, pro Konto unter Einstellungen → Darstellung.
- **Claude-Connector**: Claude kann die Notizen lesen, in der offenen App etwas öffnen/zeigen und – nur nach Freigabe unter Einstellungen → Claude verbinden – Notizen und Ordner anlegen, ändern und löschen (MCP mit OAuth).
- **Sprachbefehle**: Mikrofon in der Kopfzeile – „Öffne Notiz …“, „Zeig mir Ordner …“ (in der Galaxie fliegt die Ansicht hin), „Zoom rein/raus“, „Zurück“, „Suche …“, „Neue Notiz in … “, „Schreib dazu …“, „Verschiebe … nach …“, „Lösche …“ (mit Rückfrage), „Öffne … auf der Karte“, mehrere Befehle in einem Satz, Diktieren im Editor; sucht auch im Notiztext, Auswahl bei mehreren Treffern, auf Wunsch dauerhaft zuhören.
- **Import & Export**: alles oder einzelne Ordner als JSON-Datei sichern und wieder einspielen (legt immer neu an).
- **Pinwände**: alle Notizen eines Ordners (samt Unterordnern) als Karten auf einer Korkwand – verschieben, Größe ändern, mit roten Fäden verbinden, die um andere Notizen herumlaufen.
- **Galaxie**: alle Ordner und Notizen als drehbare 3D-Sternenkarte – Hauptordner im inneren Ring, jede Ordnerebene ein weiterer Ring, Notizen als Punkte; zoomen, suchen, antippen.
- **Suche** über alle Notizen (Titel und Text).
- **Drag & Drop**: Notizen und Ordner auf einen Ordner ziehen (Liste oder Seitenleiste), auf den Zurück-Link für eine Ebene höher, auf „Notizen“ in der Seitenleiste für ganz oben. Am Handy: gedrückt halten, dann ziehen.
- **Überordner erstellen** (Icon in der Notiz und im Ordner): legt an der aktuellen Stelle einen neuen Ordner an und schiebt die Notiz bzw. den Ordner hinein.
- Mobile: großer „Neue Notiz“-Knopf in Daumenreichweite, Ordnerbaum in der Seitenleiste, zum Home-Bildschirm hinzufügbar (Web-App-Manifest).

**Anleitung** in der App (Seitenleiste → Anleitung), Kapitel in `resources/handbook/`. Sie wird bei jeder Änderung mitgepflegt (siehe `CLAUDE.md`).

## Addons

Erweiterungen sind eigene Git-Repositories unter `addons/<id>`. Startpunkt: das Starter-Projekt [SEP777/notes-addon-starter](https://github.com/SEP777/notes-addon-starter) (Beispiel-Addon mit Tests und CI) oder `php artisan notes:make-addon <id>`. Die Schnittstelle (aktuell 1.1) beschreibt [resources/handbook/addon-entwicklung.md](resources/handbook/addon-entwicklung.md).

## Stack

Derselbe Stack wie FinSight, Hexaria und BuildLog:

- PHP 8.4, Laravel 13, Fortify, Inertia 3, Wayfinder
- Vue 3.5 mit TypeScript, Tailwind 4, shadcn-vue (reka-ui), Vite (vite-plus)
- PostgreSQL 16 in Produktion, SQLite lokal und in Tests
- Pest, Pint, Larastan (Level 7)

Deployment und Update-Button (Menü _System_, nur Admins): siehe [deploy/README.md](deploy/README.md).

## Lokal starten

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm install
composer run dev
```

Das erste registrierte Konto wird Admin. Danach ist die Registrierung geschlossen (als Admin unter **System** wieder öffnen).

## Prüfen

```bash
php artisan test          # Pest
vendor/bin/pint --test    # Code-Stil
vendor/bin/phpstan analyse
```

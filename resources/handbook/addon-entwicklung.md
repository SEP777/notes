# Eigenes Addon entwickeln

Addons erweitern Notes um Funktionen, die nicht zum Kern gehören. Jedes Addon ist ein eigenes Git-Repository, das der Admin nach `addons/<id>` auf dem Server klont. Dieses Kapitel zeigt, wie man eines baut.

## Schnellstart

Im Notes-Ordner (lokale Entwicklung):

```
php artisan notes:make-addon lesezeichen --name=Lesezeichen
```

Das legt `addons/lesezeichen/` mit einem funktionierenden Gerüst an: Manifest, Provider, Route, Seite, Tabelle und Test. Danach:

1. `npm run build` (Addon-Seiten werden mitgebaut).
2. Unter **System → Erweiterungen** einschalten – dabei laufen die Migrationen des Addons.
3. Unter **Einstellungen → Erweiterungen** für das eigene Konto einschalten.
4. `php artisan test` – die Tests des Addons laufen in der Testsuite „Addons“ mit.

## Aufbau

```
addons/lesezeichen/
  addon.json                     Manifest
  src/LesezeichenAddon.php       Provider (Klassen unter Addons\Lesezeichen\)
  routes/web.php                 Routen
  database/migrations/           eigene Tabellen
  resources/js/pages/Index.vue   Seiten
  resources/js/components/       Komponenten für Slots
  resources/css/*.css            CSS (z. B. für ein Theme)
  resources/handbook/*.md        eigenes Anleitungs-Kapitel
  tests/                         Pest-Tests
```

## Manifest `addon.json`

- `id`: gleich dem Ordnernamen, a–z, 0–9 und `-`.
- `name`, `description`: für die Listen unter System und Einstellungen.
- `version`: `x.y.z`.
- `requires`: Schnittstelle von Notes, z. B. `^1.0`. Passt sie nicht, lädt Notes das Addon nicht.
- `permissions`: was das Addon tut – `notes.read`, `notes.write`, `network`, `mail`. Das ist eine Angabe für den Admin, keine Sandbox: PHP-Code läuft mit vollen Rechten. Darum installiert nur der Admin Code-Addons.
- `per_user`: Nutzer schalten das Addon selbst ein und aus.

## Der Provider

`src/<Name>Addon.php` erbt von `App\Addons\Addon` (ein normaler Laravel-Service-Provider). In `boot()` meldet das Addon an, was es beisteuert:

- `$this->slot('sidebar' | 'palette' | 'settings', ['label' => …, 'href' => …])` – Links in Seitenleiste, Befehlspalette, Einstellungen.
- `$this->slot('note-menu' | 'note-toolbar' | 'galaxy-card', ['component' => 'Name'])` – eine Vue-Komponente aus `resources/js/components`, sie bekommt die Prop `context` (Notiz, Editor bzw. Stern).
- `$this->voice('wort', '/pfad', 'Name')` – „öffne Wort“ per Sprache.
- `$this->feature('Titel', 'Ein Satz')` – auf der Startseite für Gäste.
- Registries: `NoteTypes::register` (Notiztypen), `NoteTypes::addField('person', 'schluessel', ['label' => …, 'kind' => …])` (ein Feld an einem eingebauten oder Addon-Typ – vorhandene Felder lassen sich so nicht ersetzen), `Themes::register` (Theme, CSS in `resources/css`), `LoadHandbook::register` (Kapitel), `NotesServer::register` (Claude-Werkzeuge), `NotesFormat::register` (eigener Block in Export/Import).
- Ereignisse: `NoteSaved`, `NoteDeleted`, `FolderDeleted`, `ImportFinished` – normale Laravel-Listener.

Was ein Addon anmeldet, sieht nur, wer es eingeschaltet hat. Notiztypen bleiben für alle lesbar, damit keine Daten verloren gehen.

## Routen und Seiten

`routes/web.php` läuft automatisch hinter Anmeldung, bestätigter E-Mail und der Prüfung, ob der Nutzer das Addon eingeschaltet hat. Seiten heißen `<id>::<Seite>`, z. B. `Inertia::render('lesezeichen::Index')` für `resources/js/pages/Index.vue`. Rate-Limits immer mit eigenem Schlüssel: `throttle:30,1,lesezeichen`.

## Tabellen

Nur eigene Tabellen mit dem Addon als Präfix (`lesezeichen_items`), jede mit `user_id` und Index. Kerntabellen ändert ein Addon nie.

## Regeln

Für Addons gelten dieselben Regeln wie für den Kern:

- Jede Abfrage auf den angemeldeten Nutzer begrenzen; fremde Daten per Test als gesperrt nachweisen.
- Notiztext nur über `NoteHtml` speichern, nie ungeprüftes HTML ausgeben.
- Keine Shell-Befehle; Server-Aufgaben gibt es nur im Kern.
- Content-Security-Policy: keine fremden Skripte, keine Inline-Handler.
- Texte auf Deutsch, mobil zuerst, alle Themes.
- Keine Passwörter oder Notizinhalte in Logs.

## Tests

Tests liegen in `tests/` des Addons und laufen mit `php artisan test`. `useAddon('lesezeichen', $user)` schaltet das Addon für den Test ein (Admin und Nutzer) und lädt es samt Migrationen.

## Veröffentlichen und installieren

1. Aus dem Addon-Ordner ein eigenes Git-Repository machen und pushen.
2. Auf dem Server als Nutzer `notes`: `git clone <url> /var/www/notes/addons/<id>`.
3. Update unter **System** auslösen (baut das Frontend neu), dann unter **System → Erweiterungen** einschalten.

Jedes spätere Update von Notes zieht auch die Addons nach („Addons holen“).

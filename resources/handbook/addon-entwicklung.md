# Eigenes Addon entwickeln

Addons erweitern Notes um Funktionen, die nicht zum Kern gehören. Jedes Addon ist ein eigenes Git-Repository, das der Admin nach `addons/<id>` auf dem Server klont. Dieses Kapitel ist die verbindliche Beschreibung der **Addon-Schnittstelle** – für Menschen und für eine KI, die ein Addon baut. Was hier nicht steht, gehört nicht zur Schnittstelle.

**Aktuelle Schnittstelle: 1.3** (`App\Addons\Addons::API`)

## Schnellstart

Es gibt zwei Wege:

- **Starter-Projekt** (empfohlen zum Lernen): [github.com/SEP777/notes-addon-starter](https://github.com/SEP777/notes-addon-starter) ist ein vollständiges Beispiel-Addon „Lesezeichen“ mit je einem Beispiel für Seite, eigene Tabelle, Notiztyp, Zusatzfeld, Claude-Werkzeug, Export-Block, Anleitungs-Kapitel und Tests. Seine README erklärt, wie daraus ein eigenes Addon wird.
- **Leeres Gerüst**: im Notes-Ordner

```
php artisan notes:make-addon lesezeichen --name=Lesezeichen
```

Das legt `addons/lesezeichen/` mit Manifest, Provider, Route, Seite, Tabelle und Test an. Danach:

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

## Versionen der Schnittstelle

Ein Addon sagt im Manifest, welche Schnittstelle es braucht: `"requires": "^1.1"`. Notes lädt es nur, wenn die Hauptversion gleich ist und die Nebenversion mindestens so hoch. Passt sie nicht, bleibt das Addon aus, und **System → Erweiterungen** zeigt den Grund.

- **Nebenversion** (1.0 → 1.1): Es kam etwas dazu. Ältere Addons laufen unverändert weiter.
- **Hauptversion** (1.x → 2.0): Etwas wurde geändert oder entfernt. Addons müssen angepasst werden und ihr `requires` anheben.
- Innerhalb einer Hauptversion wird nichts, was in diesem Kapitel steht, entfernt oder inkompatibel geändert.

| Version | Seit     | Neu                                                                                                                                                                                                                |
| ------- | -------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| 1.0     | Step 78  | Manifest, Provider mit Slots, Sprachbefehlen und Startseiten-Funktionen, Registries für Notiztypen, Themes, Anleitung, Claude-Werkzeuge und Export/Import, Kern-Ereignisse, Routen, Seiten, eigene Tabellen, Tests |
| 1.1     | Step 98  | `NoteTypes::addField`; die Typ-Liste enthält Systemtypen (`s…`) und eigene Typen (`u…`) – Addons, die über Typen laufen, müssen mit ihnen rechnen                                                                  |
| 1.2     | Step 108 | `ReadAudio::put`: Audiofassung für Notizen mit Vorlese-Link (`vorlesen/{token}.wav`); `config('services.huggingface.token')`                                                                                       |
| 1.3     | Step 118 | `RemoteControl`: offene Notes-Fenster auf eine Seite des Addons schicken (Kommando-Typ `page`)                                                                                                                     |

Wer ein Addon schreibt, trägt die niedrigste Version ein, deren Funktionen es nutzt.

## Manifest `addon.json`

- `id`: gleich dem Ordnernamen, mit Buchstabe vorn, dann a–z, 0–9 und `-` (2–31 Zeichen).
- `name`, `description`: für die Listen unter System und Einstellungen.
- `version`: Version des Addons, `x.y.z`.
- `requires`: Schnittstelle von Notes, z. B. `^1.1` (siehe oben).
- `permissions`: was das Addon tut – `notes.read`, `notes.write`, `network`, `mail`. Das ist eine Angabe für den Admin, keine Sandbox: PHP-Code läuft mit vollen Rechten. Darum installiert nur der Admin Code-Addons.
- `per_user`: Nutzer schalten das Addon selbst ein und aus. Ohne gilt es für alle, die der Admin freigibt.

## Was ein Addon nutzen darf

### Der Provider

`src/<Name>Addon.php` erbt von `App\Addons\Addon` (ein normaler Laravel-Service-Provider). In `boot()` meldet das Addon an, was es beisteuert. `$this->manifest` enthält das gelesene Manifest (`id`, `name`, `path` …).

- `$this->slot('sidebar' | 'palette' | 'settings', ['label' => …, 'href' => '/pfad'])` – Links in Seitenleiste, Befehlspalette, Einstellungen. `href` ist immer ein Pfad in Notes.
- `$this->slot('note-menu' | 'note-toolbar' | 'galaxy-card', ['component' => 'Name'])` – eine Vue-Komponente aus `resources/js/components`; sie bekommt die Prop `context` (Notiz, Editor bzw. Stern).
- `$this->voice('wort', '/pfad', 'Name')` – „öffne Wort“ / „zeig Wort“ per Sprache.
- `$this->feature('Titel', 'Ein Satz')` – auf der Startseite für Gäste.

### Registries

| Aufruf                                                                    | Wofür                                                                                                                                   |
| ------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------- |
| `NoteTypes::register('schluessel', ['label', 'selectable', 'fields'])`    | ein eigener Notiztyp; Feldarten wie im Kern (`text`, `email`, `date`, `datetime`, `bool`, `choice`, `choices`, `list`, `note`, `notes`) |
| `NoteTypes::addField('person', 'schluessel', ['label', 'kind'])` (ab 1.1) | ein Feld an einem eingebauten oder Addon-Typ; vorhandene Felder lassen sich so nicht ersetzen – den Schlüssel mit der Addon-ID beginnen |
| `Themes::register('id', 'Name', 'Beschreibung', $nurHell)`                | ein Theme, CSS in `resources/css`                                                                                                       |
| `LoadHandbook::register('slug', 'Titel', 'Beschreibung', $datei)`         | ein Kapitel der Anleitung                                                                                                               |
| `NotesServer::register(Tools\MeinWerkzeug::class)`                        | ein Claude-Werkzeug (siehe unten)                                                                                                       |
| `NotesFormat::register('id', $export, $import)`                           | ein eigener Block in Export/Import (siehe unten)                                                                                        |

Was ein Addon anmeldet, sieht nur, wer es eingeschaltet hat. Notiztypen und Felder bleiben für alle lesbar, damit keine Daten verloren gehen. Einträge des Kerns lassen sich nicht überschreiben.

### Kern-Ereignisse

Normale Laravel-Listener (`Event::listen(...)` in `boot()`):

- `App\Events\NoteSaved` (`$note`), `App\Events\NoteDeleted` (`$note`)
- `App\Events\FolderDeleted` (`$folder`)
- `App\Events\ImportFinished` (`$user`, `$counts`)

### Routen und Seiten

`routes/web.php` läuft automatisch hinter Anmeldung, bestätigter E-Mail und der Prüfung, ob der Nutzer das Addon eingeschaltet hat (`addon:<id>`). Seiten heißen `<id>::<Seite>`, z. B. `Inertia::render('lesezeichen::Index')` für `resources/js/pages/Index.vue`. Rate-Limits immer mit eigenem Schlüssel: `throttle:30,1,lesezeichen`.

In Vue-Dateien darf ein Addon die Bausteine des Kerns nutzen: `@/components/ui/*` (Button, Input, Dialog …), `@/components/Heading.vue`, `@/components/InputError.vue`, Icons aus `@lucide/vue` und Inertia (`@inertiajs/vue3`).

### Daten des Kerns

- **Lesen und schreiben nur über den angemeldeten Nutzer**: `$user->notes()`, `$user->folders()`, `$user->boards()` bzw. `Note`, `Folder`, `Board` mit `where('user_id', …)`. Beim Speichern einer Notiz bereinigen die Hooks des Kerns Text und Eigenschaften selbst.
- **Text**: `NoteHtml::fromPlainText($text)` macht aus Klartext Notiz-HTML, `NoteHtml::toPlainText($html)` umgekehrt; fremdes HTML nur über `NoteHtml::sanitize`.
- **Typen**: `NoteTypes::forUser($user)` bzw. `NoteTypes::selectable($user)` – nie die Konstante `NoteTypes::TYPES`.
- **Suchen**: `Like::where($query, ['spalte'], $begriff)` statt eigenem `LIKE`.
- **Vorlese-Audio** (ab 1.2): `ReadAudio::put($note, $wav)` legt eine WAV-Datei zur Notiz ab; der Vorlese-Link liefert sie unter `….wav` aus, solange sie neuer ist als der Text (`ReadAudio::fresh`). Nur für Notizen mit Vorlese-Link (`read_token` nicht leer) und nur für Nutzer, die das Addon eingeschaltet haben. Schlüssel für Sprachdienste stehen in `config('services.huggingface.token')` und `config('services.gemini.*')` (`key`, `tts_model`, `tts_voice`, Step 109).

### Fernsteuerung (ab 1.3)

`app(RemoteControl::class)` (`App\Actions\Remote\RemoteControl`) schickt offene Notes-Fenster des Nutzers auf eine Seite: `->send($user, 'open', 'page', null, '/pfad', $device)`. `/pfad` ist immer ein Pfad in Notes; `$device` ist `null` (alle Fenster), eine Geräteart aus `RemoteControl::DEVICES` (`phone`, `tablet`, `computer`) oder ein Browser aus `RemoteControl::BROWSERS`. `->isOnline($user, $device)` sagt, ob dort ein Fenster offen ist, `->devices($user)` mit `RemoteControl::describe($d)` nennt die offenen Fenster. Kommandos gelten nur 30 Sekunden. Typisch in einem Claude-Werkzeug („zeig mir …“, „spiel …“).

### Befehle und Zeitpläne

Der Provider ist ein Laravel-Service-Provider: Artisan-Befehle per `$this->commands([...])`, Zeitpläne per `$this->callAfterResolving(Schedule::class, fn (Schedule $s) => $s->command('…')->everyFiveMinutes()->withoutOverlapping())`. Lange Läufe gehören in einen Zeitplan oder Befehl, nicht in eine Web-Anfrage.

### Claude-Werkzeuge

Ein Werkzeug erbt von `Laravel\Mcp\Server\Tool` (nur lesen, mit `#[IsReadOnly]`) oder von `App\Mcp\Tools\WriteTool` (ändert etwas: `$this->denied($user)` prüft, ob der Nutzer Claude das Schreiben erlaubt hat). Name per `#[Name('mein-werkzeug')]`, Beschreibung per `#[Description('…')]` auf Deutsch. Jede Abfrage auf `$request->user()` begrenzen.

### Export und Import

`NotesFormat::register('id', $export, $import)`:

- `$export(User $user, ?Folder $root, array $noteRefs): mixed` – die Daten als JSON-fähiger Wert (`null` = nichts). `$noteRefs` übersetzt Notiz-IDs in die IDs der Datei (`n12`).
- `$import(User $user, mixed $block, array $notes): void` – läuft in der Transaktion des Imports; `$notes` ist Datei-ID → neue Notiz. Der Block wird selbst geprüft; eine `ValidationException` mit deutscher Meldung bricht den ganzen Import ab.

Blöcke von Addons, die der Nutzer nicht eingeschaltet hat, überspringt der Import und meldet sie.

### Tabellen

Nur eigene Tabellen mit der Addon-ID als Präfix (`lesezeichen_links`), jede mit `user_id`, Fremdschlüssel auf `users` mit `cascadeOnDelete` und eigenem Index. Migrationen liegen in `database/migrations` und laufen beim Einschalten.

### Tests

Tests liegen in `tests/` des Addons und laufen mit `php artisan test` (Testsuite „Addons“). `useAddon('lesezeichen', $user)` schaltet das Addon für den Test ein (Admin und Nutzer) und lädt es samt Migrationen. Die Factories des Kerns (`User::factory()`, `Note::factory()`) stehen zur Verfügung.

## Was ein Addon nicht darf

- **Kerntabellen ändern**: keine Spalten, Indizes oder Migrationen an Tabellen des Kerns – nur eigene Tabellen mit Präfix.
- **Kern-Dateien ändern** oder Klassen des Kerns ersetzen. Alles unter `App\`, was oben nicht genannt ist, ist intern und kann sich ohne Versionssprung ändern.
- **Rechte umgehen**: keine Daten anderer Konten lesen oder schreiben, keine eigene Anmeldung, keine Routen außerhalb von `routes/web.php`, Prüfungen nie nur im Frontend.
- **Shell-Befehle** oder Server-Aufgaben ausführen – die gibt es nur im Kern.
- **Ungeprüftes HTML** speichern oder ausgeben, fremde Skripte laden, Inline-Handler (`onclick=`) oder die Content-Security-Policy aufweichen.
- **Freies CSS von Nutzern** übernehmen; Themes nur als eigene CSS-Datei des Addons.
- **Notizinhalte, Passwörter oder Tokens loggen.**
- **Die App zum Absturz bringen**: Fehler im Addon dürfen den Kern nicht mitreißen; Netzwerkzugriffe mit kurzer Zeitgrenze.

## Regeln wie im Kern

- Texte auf Deutsch, mobil zuerst (Tippflächen ab 44 px, Eingaben mit 16 px Schrift), Hell- und Dunkelmodus, alle Themes; Akzentfarben über `amber`.
- Zu jeder Route ein Test, der fremde Daten als gesperrt nachweist.
- Jede Änderung des Addons in seiner eigenen Anleitung beschreiben.

## Kurz für eine KI

Wer mit einer KI ein Addon baut, gibt ihr dieses Kapitel mit. Die wichtigsten Punkte:

1. `requires` = niedrigste Schnittstelle, deren Funktionen genutzt werden (zurzeit höchstens `^1.3`).
2. Nur die oben genannten Klassen und Aufrufe nutzen; alles andere unter `App\` ist intern.
3. Eigene Tabellen mit Präfix und `user_id`, jede Abfrage auf den angemeldeten Nutzer begrenzt, Tests für fremde Daten.
4. Keine Änderungen am Kern, keine Shell, kein ungeprüftes HTML, keine Notizinhalte in Logs.
5. Deutsche Texte, mobil zuerst, mit Tests und eigenem Anleitungs-Kapitel.

## Veröffentlichen und installieren

1. Aus dem Addon-Ordner ein eigenes Git-Repository machen und pushen.
2. Auf dem Server als Nutzer `notes`: `git clone <url> /var/www/notes/addons/<id>`.
3. Update unter **System** auslösen (baut das Frontend neu), dann unter **System → Erweiterungen** einschalten.

Jedes spätere Update von Notes zieht auch die Addons nach („Addons holen“).

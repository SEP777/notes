# System-Architektur

Dieses Kapitel sehen nur Admins. Es beschreibt, wie Notes unter der Haube funktioniert – als Einstieg in den Code. Die verbindlichen Regeln für Änderungen stehen in `CLAUDE.md` im Repository.

## Überblick

Notes ist eine klassische Server-App mit modernem Frontend:

| Schicht    | Technik                                           | Wo im Code                                      |
| ---------- | ------------------------------------------------- | ----------------------------------------------- |
| Server     | PHP 8.4, Laravel 13                               | `app/`, `routes/`                               |
| Anmeldung  | Fortify (Passwort, 2FA, Passkeys)                 | `app/Actions/Fortify`, `FortifyServiceProvider` |
| Brücke     | Inertia 3, Wayfinder (typisierte Routen)          | `HandleInertiaRequests`, `resources/js/routes`  |
| Oberfläche | Vue 3.5, TypeScript, Tailwind 4, shadcn-vue       | `resources/js/pages`, `components`, `lib`       |
| Editor     | Tiptap                                            | `resources/js/lib/noteEditor.ts`                |
| 3D         | three.js (nur auf der Galaxie-Seite geladen)      | `lib/galaxyLayout.ts`, `lib/galaxyScene.ts`     |
| Datenbank  | PostgreSQL 16 (Produktion), SQLite (lokal, Tests) | `database/migrations`                           |

Es gibt keine eigene API für die Oberfläche: Ein Seitenaufruf geht an einen Laravel-Controller, der Daten als **Props** an eine Vue-Seite gibt (`Inertia::render('notes/Index', …)`). Inertia tauscht danach beim Klicken nur noch die Seite aus, ohne komplettes Neuladen. Daten, die jede Seite braucht (angemeldeter Nutzer, Ordnerliste, Angeheftetes), kommen als **geteilte Props** aus `HandleInertiaRequests`.

Die Routen sind nach Bereichen aufgeteilt: `routes/web.php` (Galaxie, Kalender, Übersicht, Sprache, Anleitung), `notes.php`, `boards.php`, `transfer.php`, `settings.php`, `admin.php` und `ai.php` (Claude-Connector).

## Datenmodell

| Tabelle                                | Inhalt                                                                                                                |
| -------------------------------------- | --------------------------------------------------------------------------------------------------------------------- |
| `users`                                | Konto, Admin-Flag, Theme, Claude-Rechte, Eingang- und Claude-Ordner, Galaxie-Tempo, Kalender-Abo (Hash), Handy-Rechte |
| `folders`                              | Ordnerbaum über `parent_id`, Farbe, Vorlage, angeheftet                                                               |
| `notes`                                | Text (`body` als HTML, `body_text` als Klartext), Titel, Typ und Eigenschaften                                        |
| `app_passwords`                        | App-Passwörter für Geräte (nur Hash, nur für CalDAV)                                                                  |
| `calendar_changes`                     | Änderungen vom Handy (CalDAV), die auf „Erlauben“ warten                                                              |
| `attachments`                          | Dateien in Notizen (die Datei selbst liegt unter `storage/app/private/attachments/{user}/`)                           |
| `boards`, `board_notes`, `board_links` | Pinwände: nur Position/Größe der Karten und die Fäden                                                                 |
| `remote_commands`                      | Kommandos der Fernsteuerung (30 s gültig)                                                                             |
| `settings`                             | Systemweite Schalter, z. B. offene Registrierung                                                                      |
| `oauth_*`                              | Zugänge des Claude-Connectors (Passport)                                                                              |
| `sessions`, `cache`, `jobs`            | Laravel-intern, alles in der Datenbank                                                                                |

Grundsätze:

- **Alles gehört einem Nutzer** (`user_id`). Zugriff prüfen die Policies (`NotePolicy`, `FolderPolicy`, `BoardPolicy`, `AttachmentPolicy`); IDs aus Anfragen werden per `Rule::exists(...)->where('user_id', …)` auf eigene Daten begrenzt. `user_id`, `is_admin` und ähnliche Felder sind nie massenzuweisbar.
- **Ordner sagen wo, Eigenschaften sagen was:** Eine Notiz liegt in genau einem Ordner. Typen (Person, Termin, E-Mail) und ihre Felder stehen nur in `App\Support\NoteTypes`.
- **Ordner löschen löscht nie Notizen** – der Inhalt wandert eine Ebene nach oben (`DeleteFolder`).
- **Pinwände speichern keine Notizen:** Sie zeigen live alles aus ihrem Ordner (`Board::notesQuery()`). Die Galaxie-Pinwand gibt es genau einmal pro Konto; ihre Fäden sind die Verbindungen in der Galaxie.

## Weg eines Notiztexts

1. **Editor:** Tiptap erzeugt HTML, aber nur eine feste Teilmenge (Absätze, fett, kursiv, unterstrichen, durchgestrichen, Checklisten, Notiz-Verweise, Datei-Blöcke). Die Erweiterungen stehen in `lib/noteEditor.ts`.
2. **Speichern:** `NoteController` validiert. Der Notiztext wird nie getrimmt (Ausnahme in `bootstrap/app.php`).
3. **Bereinigung:** Der Model-Hook `saving` von `Note` schickt jeden Text durch `App\Support\NoteHtml::sanitize` – alles außerhalb der Teilmenge fliegt raus. Dazu kommen `NoteTypes::clean` (nur Felder des Typs, Verweise nur auf eigene Notizen) und `NoteLinks` (`[[Titel]]` wird zum Verweis, jeder Verweis zum Faden auf der Galaxie-Pinwand).
4. **Ableitungen:** `body_text` (Klartext), `title` (eigener Titel oder erste Zeile) und `properties_text` entstehen beim Speichern.
5. **Suche:** Die Suche vergleicht `title`, `body_text` und `properties_text` per `LIKE` (ohne Groß/Klein), überall über `Note::containing` bzw. `App\Support\Like`.
6. **Anzeige:** Gespeichertes HTML ist bereits bereinigt. Markdown-Blöcke (`<pre data-markdown="1">`) werden nur auf dem Server gerendert (`NoteMarkdown`, HTML im Markdown wird maskiert; der Editor holt die Ansicht über `/markdown-vorschau`).

Neue Formatierungen kommen immer an drei Stellen gleichzeitig dazu: Editor, `NoteHtml`, Anleitung.

## Dateien

Hochladen, das Claude-Werkzeug `attach-file` und der einmalige Upload-Link laufen alle über `App\Actions\Notes\StoreAttachment`:

- erlaubte Endungen in `Attachment::KINDS`, Inhalt zusätzlich per `finfo` geprüft (ein Bild muss ein echtes Bild sein), nie SVG oder HTML;
- 20 MB je Datei, 500 MB je Konto;
- ausgeliefert nur über `AttachmentController` mit `AttachmentPolicy`; nur Bilder und PDF werden direkt angezeigt (PDF am Handy über pdf.js, nur dort geladen, Worker aus den eigenen Build-Dateien), alles andere als Download mit `nosniff` und CSP-Sandbox;
- Vorschauen (Tabellen, Text aus Office-Dateien) baut `App\Support\FilePreview` ohne externe Programme.

Nicht mehr benutzte Dateien löscht `notes:prune-attachments` täglich um 4:10 Uhr (nach einem Tag, damit Rückgängig noch geht).

## Rechte und Sicherheit

- **Anmeldung:** Fortify mit Passwort, Zwei-Faktor und Passkeys. Das erste Konto wird Admin, danach ist die Registrierung zu (umschaltbar unter **System**).
- **Admin-Bereich:** Middleware `EnsureAdmin`; die Seite **System** fragt das Passwort erneut ab.
- **Rate-Limits:** jede Route mit eigenem Zähler (`throttle:N,1,<name>`). Passwort-Bestätigung und Konto-Löschen höchstens 6 Versuche pro Minute (sonst ließe sich mit einer fremden, offenen Sitzung das Passwort erraten); die Bestätigung läuft dafür über `Fortify::confirmPasswordsUsing`.
- **Externe Abrufe** (Link-Vorschau, Dateien per Link) nur über `App\Support\LinkPreview`: nur http/https, nur öffentliche IP-Adressen (`FILTER_FLAG_GLOBAL_RANGE`, also auch kein `::ffff:127.0.0.1` oder `100.64.0.0/10`), jede Weiterleitung neu geprüft, Verbindung fest auf die geprüfte IP, 5 Sekunden, 512 KB.
- **Header** (Apache, `deploy/apache/notes.conf`): `nosniff`, `Referrer-Policy`, `X-Frame-Options: SAMEORIGIN` (nötig für die Übersicht), `Permissions-Policy`, HSTS. Dazu setzt die App selbst eine **Content-Security-Policy** (`App\Http\Middleware\ContentSecurityPolicy`): Skripte nur aus eigenen Dateien oder mit dem Nonce der Anfrage, keine fremden Adressen, keine Plugins. Ausgelieferte Dateien behalten ihre eigene, strengere Policy.
- **Logs** enthalten weder Passwörter noch Notizinhalte; erkannte Sprache wird nie gespeichert.

## Claude-Connector

Claude spricht Notes über das Model Context Protocol an (`/mcp`, `routes/ai.php`, Server `App\Mcp\Servers\NotesServer`):

- **Anmeldung per OAuth** (Laravel Passport). Rücksprung nur an die Adressen in `NOTES_MCP_REDIRECT_DOMAINS`; eine Browser-Sitzung reicht nie.
- **Werkzeuge** in `app/Mcp/Tools`: lesen (Notizen, Ordner, Pinwände, Termine, Suche), in der App zeigen, schreiben und löschen. Alle Abfragen laufen über `App\Mcp\NotesKnowledge` und sehen nur das eigene Konto.
- **Rechte:** Schreibende Werkzeuge erben von `WriteTool` und prüfen `claude_can_write`, löschende zusätzlich `claude_can_delete`. Beides ist aus, bis der Nutzer es unter „Claude verbinden“ einschaltet.
- **Claude-Ordner:** Sein Inhalt wird jedem Chat als Anweisung mitgegeben (`NotesKnowledge::claudeContext`).

## Fernsteuerung und Sprache

Claude, Sprachbefehle und andere Geräte steuern offene Fenster über **Kommandos** (`open`, `show`, `search`, `view`, `back`, `changed`):

1. `App\Actions\Remote\RemoteControl` legt ein Kommando in `remote_commands` ab (30 s gültig).
2. Jedes sichtbare Fenster fragt regelmäßig nach (`lib/remoteCommands.ts`, Route `fernsteuerung`).
3. Die Seite übernimmt das Kommando selbst (`onAppCommand`, z. B. die Galaxie fliegt hin) oder es wird navigiert.

Sprache wird im Browser zu Text (Web Speech API). Den Text deutet `ParseVoiceCommand` auf dem Server – nur mit eigenen Daten. Änderungen führt ausschließlich `PerformVoiceAction` aus und prüft dabei alles erneut; Löschen immer erst nach Rückfrage.

## Galaxie

Die Galaxie ist nur lesend. `GalaxyController` liefert Ordner, Notizen und Fäden des eigenen Kontos; die Berechnung läuft vollständig im Browser:

- `lib/galaxyLayout.ts` – Anordnung: verschachtelte Systeme (jeder Ordner mit eigener Umlaufbahn für Unterordner), Umlaufgeschwindigkeit nach Masse (Kepler), Leuchten nach Alter.
- `lib/galaxyDust.ts` – die Sterne von Milchstraße und Ordner-Systemen als reine Daten (fester Zufalls-Startwert: gleiche Notizen, gleicher Himmel).
- `lib/galaxyScene.ts` – Darstellung mit three.js: Sterne und Staub als Shader, schwarzes Loch, Nebel, Fäden mit Lichtimpulsen. Wird nur auf dieser Seite nachgeladen.

**Große Datenmengen:** Jede Ordnerebene verdoppelt etwa den Platzbedarf. Ab einer Größe (`MAX_RADIUS`) fasst das Layout die tiefsten Ebenen zusammen; der Ordner davor wird zum **Wurmloch**, seine tieferen Notizen liegen „dahinter“ (`layout.beyond`) und werden erst gezeichnet, wenn man den Ordner als eigene Galaxie öffnet (`/galaxie?ordner=ID`). Ordner ab 150 Notizen werden **Kugelsternhaufen** (Kugel statt Scheibe, ohne Staubscheibe). Für das Handy zählt vor allem die Zahl der Zeichenaufrufe: Alle Ordner-Nebel liegen in einem einzigen instanzierten Mesh, unsichtbarer Staub wird gar nicht gezeichnet, und auf scharfen Displays entfällt die Kantenglättung.

„Bewegung reduzieren“ im System schaltet alle Animationen ab.

## Import und Export

Das Format `sep7-notes` (`App\Actions\Transfer\NotesFormat`, derzeit Version 6) enthält Ordner, Notizen, Pinwände und Fäden. Ältere Versionen bleiben lesbar. Der Import legt immer neu an, überschreibt nie, läuft in einer Transaktion und prüft jede Referenz. Dateien selbst werden noch nicht exportiert, nur ihre Blöcke.

## Server und Betrieb

Alles für den Server steht in `deploy/` (Anleitung: `deploy/README.md`):

| Baustein                | Aufgabe                                                 |
| ----------------------- | ------------------------------------------------------- |
| Apache-vHost            | HTTPS, Sicherheits-Header, leitet PHP an PHP-FPM        |
| PHP-FPM-Pool `notes`    | eigener Systemnutzer, Upload-Limit 20 MB                |
| `notes-queue.service`   | Warteschlange (`queue:work`, Datenbank)                 |
| `notes-scheduler.timer` | Laravel-Scheduler jede Minute (z. B. Dateien aufräumen) |
| `notes-backup.timer`    | Datenbank-Backup jede Nacht nach `/var/backups/notes/`  |
| `notes-tasks.path`      | startet den Aufgaben-Runner, sobald ein Auftrag da ist  |

**Die Web-App führt nie selbst Shell-Befehle aus.** Der Knopf **Jetzt aktualisieren** schreibt nur eine Auftragsdatei (`App\System\ServerTasks`, feste Allowlist). systemd bemerkt sie und startet den Runner (`deploy/bin/notes-run-tasks`, als root), der `deploy/bin/notes-update` ausführt:

1. Wartungsmodus an
2. Code von `origin/main` holen
3. Composer-Pakete
4. Caches leeren
5. Frontend bauen
6. Datenbank migrieren
7. Caches neu aufbauen
8. Dienste neu starten
9. Wartungsmodus aus

Während des Updates zeigt jede Seite die eigenständige Wartungsseite (`resources/views/errors/503.blade.php`, ohne Vite) mit Fortschritt aus `/update-status`.

## Leistung

Gemessen in Step 70 (Konten mit 40 bis 3.000 Notizen):

- **Datenbank:** Jede Seite braucht gleich viele Abfragen, egal wie viele Notizen es gibt – der Test `QueryCountTest` hält das fest (N+1 fällt sofort auf). Alle Fremdschlüssel haben einen eigenen Index; PostgreSQL legt die nicht selbst an, ohne sie durchsucht jedes Löschen einer Notiz oder eines Ordners ganze Tabellen.
- **Übertragung:** `public/.htaccess` komprimiert auch JSON (Inertia-Seitenwechsel; Debians Standard lässt JSON aus) und lässt die Build-Dateien ein Jahr im Browser-Cache (Dateinamen mit Hash, ändern sich bei jedem Build).
- **Bundles:** Schwere Teile werden nur dort geladen, wo sie gebraucht werden: three.js nur in der Galaxie, der Editor nur in der Notiz.

## Erweiterbarkeit (im Aufbau)

Notes wird addon-fähig (Meilenstein 2 in `ROADMAP.md`). Der Plan:

- **Deklarative Addons** bestehen nur aus Daten, zum Beispiel ein Theme als Satz von Farbwerten. Das CSS erzeugt der Server, darum dürfen solche Addons auch von Nutzern kommen.
- **Code-Addons** sind Laravel-Pakete unter `addons/<name>/` (Manifest `addon.json`, ServiceProvider, eigene Migrationen, Routen, Vue-Seiten, Anleitung). Sie laufen mit vollen Rechten im selben Prozess – PHP kennt keine Sandbox –, darum installiert sie nur der Admin; Nutzer schalten sie für sich ein und aus.
- **Andockstellen:** Feste Listen des Kerns (Notiztypen, Themes, Anleitungs-Kapitel, Claude-Werkzeuge, Seitenleiste, Befehlspalette, Sprachbefehle) werden Registries, an denen sich Kern und Addons gleich anmelden. Dazu Ereignisse des Kerns und benannte Slots in der Oberfläche.
- **Was im Kern bleibt:** Rechte (Policies, `user_id`), die Bereinigung des Notiztexts (`NoteHtml`), Server-Aufgaben (`ServerTasks`) und die Content-Security-Policy. Addons halten sich an dieselben Regeln, haben eigene Tabellen und ändern keine Kerntabellen.
- **E-Mail** wird das erste Code-Addon; an ihm entsteht die Schnittstelle (`notes ^1.0`).

**Schon gebaut:**

- **Registries:** Notiztypen (`NoteTypes::register`), Themes (`Themes::register`), Anleitungs-Kapitel (`LoadHandbook::register`, mit eigener Markdown-Datei) und Claude-Werkzeuge (`NotesServer::register`) lassen sich erweitern. Die Einträge des Kerns stehen immer vorn und können nicht überschrieben werden; jede Anfrage beginnt nur mit ihnen (`App\Support\Registry` hält Zusätze im Service-Container).
- **Ereignisse des Kerns:** `NoteSaved` (nach Bereinigung und Verweisen), `NoteDeleted`, `FolderDeleted` (Inhalt ist schon eine Ebene höher) und `ImportFinished` (nach der Transaktion, mit den Anzahlen). Addons hören darauf mit normalen Laravel-Listenern.
- **Addon-Lader** (`App\Addons\Addons`): sucht `addons/<id>/addon.json` (`App\Addons\Manifest`: id = Ordnername, Version, `requires` gegen die Schnittstelle `Addons::API` = 1.0, Rechte aus `Addons::PERMISSIONS`, `per_user`). Eingeschaltete Addons (Tabelle `addons`) lädt er bei jeder Anfrage: Klassen unter `Addons\<Name>\` aus `src/`, der Provider `<Name>Addon` erbt von `App\Addons\Addon` (normaler Service-Provider), dazu `database/migrations` und `routes/web.php` (hinter `auth` und der Middleware `addon:<id>`). Ein kaputtes Addon wird übersprungen und gemeldet, die App läuft weiter; ohne Addons kostet der Lader keine Abfrage. Einschalten durch den Admin führt die Migrationen des Addons aus; wer es nutzt, steht in `addon_user`. Freigaben pro Addon (Spalten `access` = all/some, `forced`, `forced_theme` in `addons`, ausgewählte Konten in `addon_access`) prüft `Addons::permitted`; `enabledFor` (und damit `allows`, Routen, Slots, Werkzeuge, Export/Import) baut darauf auf, `forcedTheme` setzt ein festgelegtes Theme in `Themes::current` durch.
- **Wem was gehört:** Was ein Addon beim Start in eine Registry einträgt, merkt sich sein Addon (`Registry::owner`). Nutzer, die es nicht eingeschaltet haben, sehen davon nichts – weder Anleitungs-Kapitel, Claude-Werkzeuge, Sprachbefehle noch Slots; seine Notiztypen bleiben für alle lesbar (keine Daten gehen verloren), wählbar sind sie nur mit dem Addon.
- **Oberfläche:** Addon-Seiten liegen in `addons/<id>/resources/js/pages` und heißen `<id>::<Seite>` (`Inertia::render('hallo::Index')`); sie werden beim Bauen mit eingebunden (`lib/addons.ts`), ein neues Addon braucht also ein Update bzw. einen Build. Benannte Slots (`Addon::slot`): `sidebar`, `palette`, `settings` (Links) sowie `note-menu`, `note-toolbar`, `galaxy-card` (Vue-Komponenten des Addons, Prop `context`), gerendert von `AddonSlot.vue` aus dem geteilten Prop `addonSlots`. Dazu Sprachbefehle („öffne …“, `Addon::voice`) und Funktionen auf der Startseite für Gäste (`Addon::feature`).
- **Eigene Repositories:** Jedes Addon ist ein eigenes Git-Repository, geklont nach `addons/<id>` (im Notes-Repository per `.gitignore` ausgenommen); `deploy/bin/notes-update` zieht sie bei jedem Update nach („Addons holen“). Addon-Routen werden auch bei Routen-Cache geladen.
- **Für Entwickler:** `php artisan notes:make-addon <id>` legt ein lauffähiges Gerüst an (Vorlagen in `stubs/addon`), Tests eines Addons laufen mit `php artisan test` in der Testsuite „Addons“ (Hilfe `useAddon()`). Details im Kapitel „Eigenes Addon entwickeln“.
- **Export/Import:** Format 7 hat einen Abschnitt `addons` mit einem Block je Addon (`NotesFormat::register(addon, export, import)`); exportiert und importiert werden nur Blöcke von Addons, die der Nutzer eingeschaltet hat, in derselben Transaktion; andere werden übersprungen und gemeldet.
- **Tests mit Addons:** Test-Addons in `tests/Fixtures/addons`, Hilfe `useFixtureAddon('hello', $user)` in `tests/Pest.php`; `QueryCountTest` und die CSP-Prüfung laufen auch mit eingeschaltetem Addon.
- **Themes:** Die Liste kommt vom Server (`Themes::for($user)`: Kern, Addons, eigene). Kern- und Addon-Themes bringen CSS unter `[data-theme="…"]` mit (Addons in `resources/css/*.css`, beim Bauen eingebunden, `Themes::register`). Eigene Themes der Nutzer (`user_themes`, Policy `UserThemePolicy`, Id `u<n>`) bestehen nur aus sechs geprüften Farbwerten (`Themes::TOKENS`, je `#rrggbb`, hell und optional dunkel); das CSS erzeugt `Themes::css` – daraus abgeleitet werden alle Variablen samt Bernstein-Skala, lesbare Schriftfarbe per Leuchtdichte. Kein freies CSS, keine URLs, keine Lücke in der Content-Security-Policy.

Dieser Abschnitt wird mit jedem Schritt zur Beschreibung dessen, was gebaut ist.

## Qualität und Werkzeuge

- **Tests:** Pest (`php artisan test`, SQLite im Speicher), zu jeder Ressource auch Tests, dass fremde Daten gesperrt sind.
- **Code-Stil und Analyse:** Pint, Larastan (Level 7), Vite+ (`npm run check:fix`), `vue-tsc` (`npm run types:check`).
- **Oberfläche:** mobil zuerst, im Browser in Handygröße geprüft, alle Themes und Hell/Dunkel.

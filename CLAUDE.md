# CLAUDE.md – Notes

Intuitive Notiz-App, mobil optimiert. Läuft neben FinSight, Hexaria und BuildLog auf demselben Server (`https://notes.sep-7.de`).

## Stack

- PHP 8.4, Laravel 13, Fortify, Inertia 3, Wayfinder; Vue 3.5 + TypeScript, Tailwind 4, shadcn-vue (reka-ui), Vite (vite-plus)
- PostgreSQL 16 in Produktion, SQLite lokal und in Tests; Pest, Pint, Larastan (Level 7)
- Deployment: `deploy/` (eigener Systemnutzer `notes`, PHP-FPM-Pool, vHost, systemd). Updates über den Button unter **System** (holt `origin/main`).

## Befehle

- `composer run dev` – Server, Queue, Vite
- `php artisan test` – Tests (Pest, SQLite in-memory)
- `vendor/bin/pint` – PHP-Code-Stil, `vendor/bin/phpstan analyse` – statische Analyse
- `npm run check:fix`, `npm run types:check`, `npm run build` – Frontend

## Regeln

- **Anleitung immer mitpflegen:** Jede neue oder geänderte Funktion wird im selben Commit in der Anleitung beschrieben (`resources/handbook/*.md`, Kapitel-Liste in `App\Actions\Help\LoadHandbook::CHAPTERS`). Entfällt eine Funktion, fliegt sie auch aus der Anleitung. Neue Kapitel brauchen Datei **und** Eintrag in `CHAPTERS` (der Test `HelpTest` prüft beides). Seiten können ihr Kapitel über `<Heading help="…">` verlinken.
- Notizen und Ordner gehören immer einem Nutzer (`user_id`). Zugriff serverseitig über Policies (`NotePolicy`, `FolderPolicy`) absichern, nie nur im Frontend. Fremdschlüssel aus Anfragen (`folder_id`, `parent_id`, `note_id`) per `Rule::exists(...)->where('user_id', …)` auf den Nutzer begrenzen. Zu jeder Ressource Tests, die fremde Daten als gesperrt nachweisen.
- `user_id` ist nie massenzuweisbar.
- Ordner löschen löscht nie Notizen: Inhalt wandert eine Ebene nach oben. Ordner dürfen nie in sich selbst oder einen eigenen Unterordner (Zyklus-Prüfung in `SaveFolder`).
- Titel: `notes.title` ist der Anzeige-Titel (eigener Titel `custom_title` oder sonst die erste Textzeile). Eigene Titel werden vorn und hinten getrimmt, nur Leerzeichen = kein Titel (`Note::cleanTitle`, im Frontend `lib/noteTitle.ts` – beide gleich halten). Der Notiztext (`body`) wird nie getrimmt.
- Notiztext: `notes.body` ist HTML aus dem Tiptap-Editor, aber nur eine feste Teilmenge: `<p>`, `<br>`, `<strong>`, `<em>`, `<u>`, `<s>`. Der Server bereinigt jeden gespeicherten Text mit `App\Support\NoteHtml::sanitize` (Model-Hook `saving`) – nie HTML ungeprüft speichern oder ausgeben. `notes.body_text` ist der Klartext dazu (Titel, Auszug, Suche). Neue Formatierungen immer an drei Stellen gleichzeitig: Editor-Erweiterungen (`lib/noteEditor.ts`), `NoteHtml`, Anleitung.
- Absatz-Begriff: Jede Zeile ist im Editor ein `<p>`, aber ein **Absatz** ist ein Block aufeinanderfolgender nicht-leerer Zeilen; erst eine Leerzeile (2× Enter) trennt Absätze, mehrere Leerzeilen sind ein Absatzwechsel plus Abstand. Logik zentral in `lib/noteEditor.ts` (`paragraphGroups`, `joinParagraphs`, `ParagraphMarks` mit ¶); alles, was „Absatz“ meint, nutzt diese Funktionen.
- Pinwände (`boards`): zeigen live alle Notizen ihres Ordners samt Unterordnern (`Board::notesQuery()`, oben = alle). Gespeichert werden nur Position/Größe (`board_notes`) und Fäden (`board_links`, `from_note_id < to_note_id`). Jede Pinwand-Anfrage prüft per `Board::shows()`, dass die Notiz auf der Pinwand liegt. Linienführung in `lib/boardRouting.ts`: Fäden dürfen keine fremde Notiz kreuzen, außer es gibt keinen Weg; Änderungen daran mit vielen zufälligen Anordnungen gegenprüfen.
- Galaxie (`/galaxie`, `GalaxyController`): 3D-Ansicht mit three.js, nur lesend. Layout in `lib/galaxyLayout.ts` (Mitte = oberste Ebene, Ring pro Ordnertiefe, Notizen als Wolke um ihren Ordner), Darstellung in `lib/galaxyScene.ts` (wird nur auf dieser Seite dynamisch geladen). Daten nur des angemeldeten Nutzers; Fäden aus `board_links`. Bewegung reduzieren respektieren. Ein angetippter Stern wird per `GalaxyScene::focus()` zum Drehpunkt (Kamera kreist darum, kein Verschieben, Zoom zum Stern); Abwählen gibt die Mitte als Drehpunkt zurück. Eine angetippte Notiz zeigt ihre Nachbarn (Fäden hell per `emphasizeLinks`, Nachbarn per `highlight`, Liste in der Karte); am Handy hält `setBottomInset` den Stern über der Karte. Helligkeit der Notizen nach letzter Änderung: `ageGlow()` in `lib/galaxyLayout.ts`. Zugeklappte Ordner (`localStorage` `notes.galaxy.collapsed`, nur Komfort) blenden ihre Notizen samt Unterordnern und Fäden aus (`GalaxyScene::hideNotes`, Größe 0); Hinfliegen zu einer ausgeblendeten Notiz klappt auf. Vollbild: `fixed inset-0 z-50` über Seitenleiste/Kopfzeile, zusätzlich die Fullscreen-API, wo vorhanden (nicht iPhone); Esc/`fullscreenchange` beenden; per Sprache/Claude `view` `fullscreen-on`/`fullscreen-off` (von anderen Seiten `/galaxie?vollbild=1`, ohne Nutzergeste nur das In-Page-Vollbild). Zeitreise: Regler nach `created_at` (Notizen und Ordner, vom `GalaxyController` geliefert), ausgeblendet über `GalaxyScene::hide(notes, folders)`.
- Import/Export: Format `sep7-notes` (`App\Actions\Transfer\NotesFormat`, Beschreibung dort). Import legt immer neu an, nie überschreiben, alles in einer Transaktion, jede Referenz geprüft. Ändert sich das Format: `VERSION` erhöhen und ältere Versionen weiter lesen können. Neue Datenfelder (z. B. neue Spalten an Notizen/Ordnern/Pinwänden) immer auch in Export und Import aufnehmen.
- Claude-Connector (MCP, `routes/ai.php`, `App\Mcp\…`): jede Abfrage über `App\Mcp\NotesKnowledge` bzw. Beziehungen des angemeldeten Nutzers begrenzt; Zugriff nur mit Passport-Token (`auth:api`), nie per Browser-Session. OAuth-Rücksprung nur an `NOTES_MCP_REDIRECT_DOMAINS` (Claude). Neue Datenarten (Felder, Pinwand-Infos) auch in den Werkzeugen ausgeben, damit Claude sie kennt. Lesen und `show-in-app` immer; schreibende Werkzeuge erben von `App\Mcp\Tools\WriteTool` und prüfen `users.claude_can_write`, löschende zusätzlich `claude_can_delete` (beides aus, bis der Nutzer es unter „Claude verbinden“ einschaltet; nie massenzuweisbar). Löschen von Ordnern immer über `DeleteFolder` (Inhalt wandert hoch). Jede Änderung meldet ein `changed`-Kommando an offene Fenster.
- Fernsteuerung/Sprachbefehle: Kommandos (`open`, `show`, `search`, `view` mit `RemoteCommand::VIEW_ACTIONS`, `back`, `changed`; `stop` nur lokal) in `remote_commands` über `App\Actions\Remote\RemoteControl`, nur 30 s gültig; offene Fenster holen sie per Polling (`lib/remoteCommands.ts`, nur sichtbar). Seiten übernehmen Kommandos mit `onAppCommand` (Galaxie fliegt bei `show`), sonst wird navigiert. Sprache → Text macht der Browser (Web Speech API); Bedienung: Mikrofon in der Kopfzeile (Tippen = zuhören, lang drücken = dauerhaft), schmale Ergebniszeile, Panel nur bei Rückfragen oder auf Wunsch, die Deutung `App\Actions\Remote\ParseVoiceCommand` (nur eigene Daten; Titel/Namen zuerst, dann Notiztext, bei mehreren gleich guten Treffern `choices`). Änderungen per Sprache liefert der Parser als `perform` (Löschen immer mit `confirm`-Rückfrage), ausgeführt nur von `App\Actions\Remote\PerformVoiceAction`, das alles erneut gegen den Nutzer prüft; Seiten melden per `provideViewContext` den offenen Ordner/die offene Notiz. Ganze Sätze: `ParseVoiceCommand::splitFirst` trennt nur vor einem Befehlswort (`STARTERS`), der Rest kommt als `rest` zurück; die App arbeitet Schritt für Schritt ab (`settle()` wartet auf Seitenwechsel), Rückfragen pausieren die Kette. „ihn/sie/dahin“ über `context.last_*`. Diktieren im Editor: `EditorToolbar` mit `lib/speech.ts`. Erkannten Text nie speichern oder loggen.
- Themes: pro Konto in `users.theme` (`App\Support\Themes`, Frontend `lib/themes.ts` – beide Listen gleich halten). Das Theme setzt `data-theme` auf `<html>` (Blade, ohne Flackern); das CSS steht in `resources/css/app.css` unter `[data-theme="…"]` und überschreibt nur Variablen bzw. Bausteine über `data-slot`. Neue Oberflächen müssen in allen Themes funktionieren (im Browser prüfen); Akzentfarben über die Tailwind-Farbe `amber` laufen lassen, damit Themes sie umfärben können. Keine fremden Bilder, Logos oder Schriftdateien für Themes.
- UI-Texte nur auf Deutsch, auch in Fehlermeldungen (`lang/de/*.php`, `lang/de.json`) und E-Mails.
- Schnellnotiz: `QuickNote` (schwebender Stift-Knopf, nicht auf Seiten mit eigenem Neu-Knopf/Editor/Canvas) postet `notes.store` mit `inbox=1`; die Notiz landet im obersten Ordner „Eingang“ (`User::inbox()`, per Name gefunden, bei Bedarf angelegt). Teilen an Notes: `share_target`/Verknüpfung „Schnellnotiz“ in `public/manifest.webmanifest` → `/teilen` (`ShareController`); GET legt nie etwas an, gespeichert wird erst per POST, geteilter Text immer als Klartext (`NoteHtml::fromPlainText`). Link-Vorschau: `/link-vorschau` → `App\Support\LinkPreview` (SSRF-Schutz: nur http/https, jede Weiterleitung neu prüfen, nur öffentliche IPs, Verbindung per `CURLOPT_RESOLVE` auf die geprüfte IP, 5 s, 512 KB – nie aufweichen); Frontend `lib/linkPreview.ts` füllt nur Leeres.
- Ordnerfarben: `folders.color` ist `#rrggbb` oder `null` (Standard Bernstein); Palette in `lib/folderColors.ts`, Darstellung über `FolderIcon`.
- Registrierung: das erste Konto wird Admin, danach ist sie zu, außer der Admin öffnet sie unter **System** (Tabelle `settings`, Schlüssel `open_registration`, `CreateNewUser::registrationOpen()`/`setRegistrationOpen()`).
- Server-Aufgaben aus dem Admin-Bereich nur über `App\System\ServerTasks` (Auftragsdatei, feste Allowlist) – die Web-App führt nie selbst Shell-Befehle aus.
- Wartungsmodus beim Update: `resources/views/errors/503.blade.php` ist eigenständig (kein Vite, das Frontend wird gerade gebaut) und fragt `/update-status` ab; der Fortschritt zählt die `== …`-Zeilen aus `deploy/bin/notes-update` (`ServerTasks::progress()`, `UPDATE_STEPS` mitpflegen, wenn sich die Schritte ändern). `update-status` und `admin/system/status` sind vom Wartungsmodus ausgenommen; Inertia-GETs im Wartungsmodus laden die ganze Seite neu.
- UI auf Deutsch, Datum im Format de-DE. Mobil zuerst: große Tippflächen (min. 44 px), Eingaben mit 16 px Schrift (kein Zoom auf iOS), Listen statt Tabellen, tastaturbedienbar, ausreichende Kontraste, Hell- und Dunkelmodus.
- Rate-Limits immer mit eigenem Schlüssel: `throttle:N,1,<name>` – ohne den dritten Wert teilen sich alle Routen einen Zähler pro Konto, und z. B. das Polling sperrt den Update-Knopf (429).
- Keine Passwörter oder Notizinhalte in Logs. Geheimnisse nur in `.env` (nie committen).

## Arbeitsweise

- Vor dem Commit: Tests, Pint, PHPStan, `npm run check:fix`, `npm run types:check`, `npm run build` grün.
- Oberflächenänderungen im Browser in Handygröße prüfen (Playwright, iPhone-Profil).
- Commit-Nachrichten auf Deutsch, pro Schritt ein Commit („Step N: …“).

## graphify

This project has a knowledge graph at graphify-out/ with god nodes, community structure, and cross-file relationships.

Einrichtung (Entwicklungswerkzeug, nicht Teil der App, wird nicht deployt):

- CLI: `uv tool install "graphifyy==0.9.111"` (PyPI-Name mit Doppel-y, Repo Graphify-Labs/graphify; Versionen nur bewusst anheben). Danach `graphify claude install` – schreibt die Hooks nach `.claude/settings.json` (lokal, gitignored).
- Eingecheckt sind nur `graphify-out/graph.json` und `GRAPH_REPORT.md`; Cache, Manifest und `graph.html` entstehen lokal. Komplett neu bauen: `graphify extract . --code-only` (nur lokale AST-Analyse) und `graphify label . --backend=claude-cli` für die Community-Namen.
- `graphify query` mit Code-Namen/englischen Begriffen fragen (z. B. „PerformVoiceAction delete“), deutsche Freitext-Fragen finden meist nichts.

Rules:

- When graphify-out/graph.json exists, run `graphify query "<question>"` before your first grep, search or source-file read for a codebase question, and put this rule in every subagent prompt that explores code. Read raw files only for lines the graph or an earlier read already located. Use `graphify path "<A>" "<B>"` for relationships and `graphify explain "<concept>"` for focused concepts. When the answer is under a Markdown heading, `graphify section "<heading>"` prints that section's text, so the .md need not be opened. These return a scoped subgraph, usually much smaller than GRAPH_REPORT.md or raw grep output.
- If graphify-out/wiki/index.md exists, use it for broad navigation instead of raw source browsing.
- Read graphify-out/GRAPH_REPORT.md only for broad architecture review or when query/path/explain do not surface enough context.
- After modifying code, run `graphify update .` to keep the graph current (AST-only, no API cost).
- A committed graphify-out/graph.json is rewritten whole on every build, so a large diff to it in a pull request is expected. Do not flag it as churn or suggest skipping the graph rebuild or its hooks.

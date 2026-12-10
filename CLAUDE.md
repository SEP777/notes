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
- UI-Texte nur auf Deutsch, auch in Fehlermeldungen (`lang/de/*.php`, `lang/de.json`) und E-Mails.
- UI auf Deutsch, Datum im Format de-DE. Mobil zuerst: große Tippflächen (min. 44 px), Eingaben mit 16 px Schrift (kein Zoom auf iOS), Listen statt Tabellen, tastaturbedienbar, ausreichende Kontraste, Hell- und Dunkelmodus.
- Suchen per LIKE immer über `App\Support\Like::where` (bzw. `Note::containing` für Titel/Text/Eigenschaften): escaped `%`/`_` und setzt `ESCAPE '\'` (SQLite kennt sonst kein Escape-Zeichen).
- Rate-Limits immer mit eigenem Schlüssel: `throttle:N,1,<name>` – ohne den dritten Wert teilen sich alle Routen einen Zähler pro Konto, und z. B. das Polling sperrt den Update-Knopf (429).
- Keine Passwörter oder Notizinhalte in Logs. Geheimnisse nur in `.env` (nie committen).

## Themen-Regeln (vor der Arbeit am Bereich lesen)

Die ausführlichen Regeln stehen in `docs/claude/`. Sie sind genauso verbindlich wie diese Datei, werden aber nur gelesen, wenn ein Bereich berührt wird. **Vor jeder Änderung in einem Bereich die passende Datei ganz lesen**; ändert sich eine Regel, dort mitpflegen.

| Datei | Bereich (Stichworte, Dateien) |
|-------|-------------------------------|
| `docs/claude/notizen.md` | Titel, Notiztext/HTML (`NoteHtml`, `lib/noteEditor.ts`, Checklisten, Verweise `NoteLinks`, Markdown-Blöcke `NoteMarkdown`), Dateien (`Attachment`, `StoreAttachment`, `FilePreview`), Absatz-Begriff, Ordner-Vorlagen/-Vorschläge/-Farben, Import/Export `NotesFormat` |
| `docs/claude/typen-kalender.md` | Notiztypen (`NoteTypes`, `CustomTypes`, eigene/System-Typen, Zusatzfelder), Eigenschaften, Kalender, Abo (`ICalendar`), CalDAV (`App\Dav\*`, Schreiben vom Handy) |
| `docs/claude/galaxie-pinwaende.md` | Pinwände (`Board`, `boardRouting.ts`), Galaxie-Pinwand, Galaxie 3D (`galaxyLayout.ts`, `galaxyScene.ts`, `galaxyDust.ts`), Sternenkarte |
| `docs/claude/claude-sprache.md` | Claude-Connector (`App\Mcp\…`, `WriteTool`, Claude-Ordner), Fernsteuerung (`RemoteControl`), Sprachbefehle (`ParseVoiceCommand`, `PerformVoiceAction`) |
| `docs/claude/oberflaeche.md` | Startseite `Welcome.vue`, Seitenmenü-Reihenfolge, Themes, Schnellnotiz/Teilen/Wischen/Link-Vorschau, Übersicht, Befehlspalette, Seitenleiste, Tour |
| `docs/claude/betrieb.md` | Demo, E-Mail/Newsletter, Registrierung, `ServerTasks`/Addon-Store, Wartungsmodus, Leistung/N+1, CSP |
| `docs/claude/addons.md` | Addons, Registries, Addon-Schnittstelle |

Kurzfassung der wichtigsten Invarianten daraus (Details in den Dateien):

- Notiztext nur über `NoteHtml::sanitize` speichern/ausgeben; neue Formatierung immer gleichzeitig in Editor, `NoteHtml` und Anleitung.
- Typen/Felder nur aus `NoteTypes` (einzige Quelle), Speichern über `NoteTypes::clean`.
- Import legt nur neu an, eine Transaktion, jede Referenz geprüft; Formatänderung = `VERSION` erhöhen, alte weiter lesbar; neue Datenfelder auch in Export/Import.
- Neue Datenarten auch in den Claude-Werkzeugen ausgeben; schreibende Werkzeuge über `WriteTool` (`claude_can_write`/`claude_can_delete`).
- Galaxie- und Pinwand-Layouts nach Änderungen mit vielen zufälligen Anordnungen gegenprüfen; „Bewegung reduzieren“ respektieren.
- Neue Funktion → Startseite `Welcome.vue` (falls erwähnenswert) und Tour-Text mitpflegen.
- Keine neuen festen Listen im Kern, wo Addons beitragen sollen – Registries nutzen; Addon-Zugriff nur über `Addons::permitted`/`enabledFor`/`allows`.
- Server-Aufgaben nur über `ServerTasks`, nie Shell aus der Web-App; neue kontoübergreifende Routen in `Demo::BLOCKED_ROUTES`.
- Keine N+1-Abfragen (neue Seiten in `QueryCountTest`), jeder neue Fremdschlüssel bekommt einen Index.
- CSP: Inline-`<script>` nur mit Nonce, kein `eval`, keine Inline-Handler, keine fremden Hosts.
- Neue Oberflächen in allen Themes; Akzentfarben über Tailwind `amber`.

## Arbeitsweise

- Vor dem Commit: Tests, Pint, PHPStan, `npm run check:fix`, `npm run types:check`, `npm run build` grün.
- Oberflächenänderungen im Browser in Handygröße prüfen (Playwright, iPhone-Profil).
- Commit-Nachrichten auf Deutsch, pro Schritt ein Commit („Step N: …“).
- Arbeit mit Agents (Subagents, parallele Sitzungen): jeder Auftrag enthält die Regeln aus dieser Datei und die passenden Dateien aus `docs/claude/` (inkl. graphify-Regel für alles, was Code erkundet). Parallel nur mit getrennten Dateien und eigenem Worktree; Änderungen an gemeinsamen Schnittstellen (Registries, Addon-Manifest, Slots, `NotesFormat`) macht nur ein Agent zur Zeit. Ergebnisse von Agents vor dem Commit selbst prüfen (Diff lesen, alle Prüfungen grün).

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

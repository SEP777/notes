# Roadmap

So wird gearbeitet: Arbeit ist in **Meilensteine** gebündelt, die der Reihe nach abgearbeitet werden. Jeder umgesetzte Punkt wird ein **Step** mit fortlaufender Nummer (Commit „Step N: …“) und wird hier abgehakt. Punkte ohne Nummer sind geplant und werden erst beim Start ihres Meilensteins in Steps zerlegt.

Arbeitsweise mit Agents: Kern und Addon sind getrennte Arbeitsbereiche. Parallel arbeitende Agents bekommen nur Aufgaben mit getrennten Dateien (eigener Worktree), jeder Auftrag enthält die Regeln aus `CLAUDE.md` (samt passender Dateien aus `docs/claude/`) – auch die graphify-Regel für alles, was Code erkundet. Änderungen an der Addon-Schnittstelle (Registries, Manifest, Slots) macht nur ein Agent zur Zeit; zusammengeführt wird erst, wenn Tests, Pint, PHPStan, Typprüfung und Build grün sind.

## Überblick

| Meilenstein | Inhalt                                                                    | Stand            |
| ----------- | ------------------------------------------------------------------------- | ---------------- |
| 11          | Sprechertrennung                                                          | **als Nächstes** |
| 12          | Wischen vorwärts (Step 117)                                               | erledigt         |
| –           | Später: Ansichten, Übersichten, E-Mail-Postfach, Admin-Galaxie, Web-Suche | ohne Termin      |
| 10          | Geräte-Sessions (Step 113–115)                                            | erledigt         |
| 9           | Update-Newsletter (Step 110–112, 116)                                     | erledigt         |
| 8           | Ordner-Vorschläge beim Schreiben (Step 106–107)                           | erledigt         |
| –           | Zwischendurch: Vorlesen (Step 105, 108–109, 118)                          | erledigt         |
| –           | Zwischendurch: Addon-Store (Step 101–104)                                 | erledigt         |
| 7           | Addon-Doku und Starter-Projekt (Step 99–100)                              | erledigt         |
| 6           | Typen-System (Step 95–98)                                                 | erledigt         |
| 5           | Quick Wins (Step 90–94)                                                   | erledigt         |
| 4           | Kalender aufs Handy (Step 83–86, 89)                                      | erledigt         |
| 3           | Dateien vollständig (Step 79–82)                                          | erledigt         |
| 2           | Addon-Fähigkeit (Step 71–78)                                              | erledigt         |
| 1           | System-Architektur (Step 66–70)                                           | erledigt         |
| –           | Grundlagen bis Step 65, Demo und Tour (Step 87)                           | erledigt         |

---

# Geplant

## Meilenstein 11 – Sprechertrennung

- Live-Sprechertrennung im Sprachgespräch (Speaker Diarization).

## Später (ohne Termin)

- Ansichten/Filter über Eigenschaften (z. B. „alle Freunde“).
- Mehrere benannte Übersichten, auf dem Server gespeichert (geräteübergreifend).
- E-Mail-Postfach (IMAP abholen, später senden): Postfach-Ordner werden Ordner in Notes, jede Mail eine Notiz vom Typ E-Mail.
- **Admin-Galaxie „Server“:** eigene Galaxie nur für Admins mit allen Anwendungen auf dem Server (Notes, FinSight, Hexaria, BuildLog …) als Sterne – öffnen per Antippen, dazu Laufzeit, Prozesse, Benutzer, RAM, CPU und Speicher. Daten nur über eine feste Allowlist (wie `ServerTasks`), die Web-App führt selbst keine Shell-Befehle aus.
- Web-Suche direkt in Notes per Mikrofon (braucht Claude-API-Schlüssel). Bis dahin über die Claude-App mit dem Connector.

---

# Erledigt

Neueste zuerst.

## Meilenstein 12 – Wischen vorwärts

- [x] **Step 117 – Wischen vorwärts:** Am Handy merkt sich Notes den Weg, den du zurückwischst. Ein Wisch von rechts nach links bringt dich Schritt für Schritt wieder dorthin zurück – z. B. von ganz oben über Ordner 1, 2 und 3 bis in die Notiz.

## Meilenstein 10 – Geräte-Sessions

- [x] **Step 115 – Nach Browser steuern:** Laufen auf einem Rechner mehrere Browser, geht „Öffne Galaxie in Firefox“ nur an Firefox – per Sprache und über Claude. Brave wird jetzt als Brave erkannt statt als Chrome.
- [x] **Step 113 – Offene Geräte erkennen:** Jedes offene Notes-Fenster meldet, ob es auf einem Handy, Tablet oder Rechner läuft. Unter Einstellungen → Geräte steht, wo Notes gerade offen ist (mit System und Browser), das eigene Gerät ist markiert. Nichts davon wird gespeichert.
- [x] **Step 114 – Geräte gezielt steuern:** „Auf dem Handy öffne Garten, am PC die Galaxie“ – per Sprache und über Claude geht ein Befehl nur an diese Art Gerät. Ist Notes dort nicht offen, kommt ein Hinweis statt eines Befehls ins Leere.

## Meilenstein 9 – Update-Newsletter

- [x] **Step 116 – Admin-Neuerungen getrennt (Admin):** Neuerungen nur für den Admin-Bereich stehen im Newsletter in einem eigenen Abschnitt „Nur für Admins“ und gehen nur an Admin-Konten.
- [x] **Step 110 – Mail-Schalter (Admin):** Unter System → E-Mail & Newsletter schaltet der Admin den Mailversand ganz aus, die Bestätigungs-Mail für neue Konten (aus = sofort bestätigt) und den wöchentlichen Newsletter getrennt ein und aus.
- [x] **Step 111 – Update-Newsletter:** Die Liste der Neuerungen pflegt sich selbst aus den abgehakten Steps dieser Roadmap. Montags um 9 Uhr (wenn eingeschaltet) oder per Knopf geht alles seit dem letzten Newsletter an bestätigte Konten; Vorschau und Testversand an bis zu fünf Adressen.
- [x] **Step 112 – Abbestellen:** Jede Mail hat einen Abmelde-Link (ohne Anmeldung, mit Rückfrage), in Einstellungen → Profil lässt sich der Newsletter ab- und wieder anwählen, und der Admin sieht und ändert ihn pro Konto in einer durchsuchbaren Liste.

## Zwischendurch – Vorlesen

- [x] **Step 118 – Addons steuern die App (Admin):** Addons dürfen offene Notes-Fenster auf eine ihrer Seiten schicken (Schnittstelle 1.3, `RemoteControl`) – etwa damit Claude auf „spiel mein Morgen-Briefing“ das Vorlese-Audio in der App abspielen lässt.
- [x] **Step 105 – Vorlese-Link:** Im Notiz-Menü „Vorlese-Link …“ erzeugt eine geheime Adresse, unter der die Notiz als reiner Text abrufbar ist – ohne Anmeldung, z. B. für eine Vorlese-App am Handy. Mit `?heute=1` nur, wenn die Notiz heute geändert wurde. Neu erzeugen beendet den alten Link.
- [x] **Step 108 – Vorlesen als Audio:** Derselbe Link liefert mit `.wav` am Ende eine Audiofassung, die ein Addon erzeugt (Schnittstelle 1.2, `ReadAudio`). Das Addon „Vorlesen“ spricht Notizen mit einer KI-Stimme.
- [x] **Step 109 – Gemini-Stimme:** Das Addon „Vorlesen“ spricht über die Gemini-Sprachausgabe (kostenloser Schlüssel aus Google AI Studio); unter Einstellungen → Vorlesen wählst du aus rund 30 Sprechern und hörst Proben.

## Meilenstein 8 – Ordner-Vorschläge beim Schreiben

- [x] **Step 106 – Ordner-Vorschläge im Editor:** Unter der oberen Leiste einer Notiz erscheint „Passt in: …“ mit bis zu drei eigenen Ordnern, die besser passen als der aktuelle – ein Tipp verschiebt. Rein algorithmisch: gemeinsame Stichworte mit mehreren Notizen eines Ordners (seltene Wörter zählen mehr), Anteil gleichen Typs, Verweise und Rückverweise. Nie der Eingang, nie fremde Daten; aktualisiert sich nach dem Speichern, „ד blendet pro Notiz aus.
- [x] **Step 107 – Tour und Startseite:** Die Tour nennt die Ordner-Vorschläge beim Schritt „Neue Notiz“, die Startseite führt sie unter „Ordnen“ statt im Ausblick.

## Zwischendurch – Addon-Store

- [x] **Step 101 – Addon-Store für den Admin:** unter System → Erweiterungen → Addon-Store alle öffentlichen Repositories `notes_addon_<id>` von SEP777 (installiert/verfügbar, Beschreibung, letzte Änderung, Link). „Installieren“ klont das Repository nach `addons/<id>`, „Deinstallieren“ schaltet aus und entfernt den Ordner (Daten bleiben) – beides als Server-Auftrag über den root-Runner, danach das normale Update. Später denkbar: Einstellungen pro Addon.
- [x] **Step 102 – Addon-ID aus `addon.json`:** Der Store liest von jedem Repository die `addon.json` – ID (= Ordner), Name, Beschreibung, Version und Schnittstelle kommen von dort, nicht aus dem Repository-Namen. Zu neue oder kaputte Addons sind nicht installierbar; von Hand installierte Addons werden erkannt, ein unter dem Repository-Namen abgelegter Ordner lässt sich deinstallieren.
- [x] **Step 103 – Rückmeldung zu Server-Aufträgen:** Ein abgelehnter Auftrag (z. B. von einem veralteten Hilfsprogramm auf dem Server) erscheint als „fehlgeschlagen“ mit Protokoll statt still zu verschwinden; der Store zeigt das Ergebnis des letzten Auftrags.
- [x] **Step 104 – Addon-Seiten mit Routen-Cache:** Auf dem Server (mit `php artisan optimize`) lieferten Seiten eines später eingeschalteten Addons 404, weil Laravel den Routen-Cache erst nach den Addon-Routen lud und diese dabei verwarf. Notes lädt den Cache jetzt vorher; ein Test baut den Cache wie der Server in eigenen Prozessen.

## Meilenstein 7 – Addon-Doku und Starter-Projekt

Damit Entwickler und eine KI Addons bauen können, ohne den Kern zu lesen.

- [x] **Step 99 – Versionierte Addon-Doku, Schnittstelle 1.1:** `addon-entwicklung.md` beschreibt die Schnittstelle als Vertrag: was ein Addon nutzen darf (Provider-Helfer, Registries, Ereignisse, Routen, Seiten, Claude-Werkzeuge, Export/Import, Tabellen, Tests), was nicht, und eine Kurzfassung für eine KI. Versionstabelle: 1.1 bringt `NoteTypes::addField` (Step 98), `^1.0`-Addons laden weiter. `notes:make-addon` schreibt die aktuelle Schnittstelle ins Manifest.
- [x] **Step 100 – Starter-Projekt:** eigenes Repository [SEP777/notes-addon-starter](https://github.com/SEP777/notes-addon-starter) mit einem kleinen, vollständigen Beispiel-Addon (Lesezeichen: Tabelle, Seite, Notiztyp, Zusatzfeld, Claude-Werkzeug, Export/Import, Anleitung, Tests mit fremden Daten) und eigener CI gegen den aktuellen Notes-Stand.

## Meilenstein 6 – Typen-System

Grundlage für Addons, Ordner-Vorschläge und Claude.

- [x] **Step 95 – Systemtypen „Aufgabe“ und „Projekt“:** Aufgabe (Status, Fällig, Priorität, Projekt, Zuständig) und Projekt (Status, Beginn, Ziel, Beteiligte) in `NoteTypes`; Verweis-Felder werden Fäden. Symbole pro Typ an einer Stelle (`lib/noteTypeIcons.ts`), die Sternenkarte nimmt den Typ-Namen vom Server. „E-Mail“ gibt es schon als Systemtyp (vom Postfach gefüllt, nicht von Hand wählbar).
- [x] **Step 96 – Eigene Typen pro Konto:** unter Einstellungen → Eigene Typen (Name + Felder aus zehn Feldarten, Schlüssel `u<id>`, höchstens 20 Typen/30 Felder); nur für das eigene Konto sichtbar, der Admin kann sie pro Konto sperren (`users.can_create_types`). Claude, Suche, Export/Import (Format v10 mit `types`) kennen sie.
- [x] **Step 97 – Systemtypen vom Admin:** unter System → Notiz-Typen (Schlüssel `s<id>`, höchstens 50); Freigabe pro Typ für alle, niemanden oder ausgewählte Konten (`system_types.access`, `system_type_user`). Nicht freigegebene Typen bleiben auf vorhandenen Notizen lesbar und bearbeitbar, nur nicht neu wählbar; wer sie nutzen darf, sehen andere Konten nicht. Export/Import Format v11 (Systemtypen im `types`-Block, beim Import wiederverwendet oder als eigener Typ angelegt).
- [x] **Step 98 – Zusatzfelder an eingebauten Typen, Schutz und Claude:** Der Admin ergänzt Person, Termin, Aufgabe, Projekt, E-Mail und Addon-Typen um Felder (`type_extensions`, Schlüssel `x_…`), Addons per `NoteTypes::addField`. Feste Felder bleiben unantastbar: Zusatzfelder stehen immer dahinter und können keinen vorhandenen Schlüssel ersetzen, eingebaute Typen lassen sich nicht löschen oder umbenennen. Claude bekommt alle Typen beschrieben, die das Konto nutzen kann (inkl. Zusatzfeldern), Werkzeuge prüfen gegen die Typen des Kontos.

## Meilenstein 5 – Quick Wins

Kleine Verbesserungen, sofort sichtbar und von nichts anderem abhängig.

- [x] **Step 90 – Hell/Dunkel schneller umschalten:** „Hell oder dunkel“ steht ganz oben unter Darstellung; Knopf mit Sonne/Mond in der Kopfzeile rechts neben dem Mikrofon (`ThemeToggle.vue`), ausgeblendet bei Themes, die es nur hell gibt.
- [x] **Step 91 – „Zuletzt“ im Seitenmenü:** die letzten 3 geöffneten Notizen/Pinwände unter den angehefteten Einträgen, mit Trenner „Zuletzt“. Pro Gerät in der Sitzung (`App\Support\RecentItems`, nur IDs; Titel frisch, gelöschte und fremde fallen weg), geteilter Prop `recent`.
- [x] **Step 92 – Rechtschreibprüfung beim Schreiben:** die eingebaute Prüfung des Browsers (`spellcheck`) jetzt fest mit deutschem Wörterbuch (`lang="de"`) in Titel und Text, unabhängig von `APP_LOCALE`. Eigene Lösung nur, wenn die nicht reicht.
- [x] **Step 93 – Claude: ganztägige Termine:** `create-note`/`update-note` nehmen bei Terminen ein Datum ohne Uhrzeit als ganztägig (`NoteTypes::allDayDates`: Beginn/Ende 00:00, Ende = letzter Tag, `all_day`), wie der Kalender-Import.
- [x] **Step 94 – Claude: Sternenkarte öffnen:** `show-in-app` mit `type` `starmap` (`RemoteCommand::TYPES`), die App öffnet `/galaxie?ansicht=karte`; `galaxy` öffnet jetzt ausdrücklich `?ansicht=galaxie`, weil die Seite sich die letzte Ansicht merkt.

## Meilenstein 4 – Kalender aufs Handy

Ein Kalender „Notes“ am Handy (plus „Geburtstage“); wohin ein Termin innerhalb von Notes gehört (z. B. Ordner „Arbeit“), regelt eine Notiz im Claude-Ordner.

- [x] **Step 83 – Kalender-Abo (nur lesen).** _Gebaut:_ geheime Adresse pro Konto (nur SHA-256 gespeichert, einmal angezeigt, neu erzeugen beendet die alte), `kalender/abo/{token}/termine.ics` und `…/geburtstage.ics` (`ICalendar`, schwebende Ortszeiten, nur Titel/Zeit/Ort/Link, nie der Notiztext); Dialog „Aufs Handy“ auf der Kalender-Seite.
- [x] **Step 84 – Wiederholung und Erinnerung.** _Gebaut:_ Termin-Eigenschaften „Wiederholen“ (täglich … jährlich), „Wiederholen bis“ und „Erinnern“ (`App\Support\Recurrence`); der Kalender und `list-events` zeigen jede Wiederholung, das Abo sendet RRULE und VALARM; Export/Import über die Eigenschaften.
- [x] **Step 85 – App-Passwörter und CalDAV (lesen).** _Gebaut:_ App-Passwörter pro Gerät (`app_passwords`, nur Hash, einmal angezeigt, Seite Einstellungen → Geräte), Notes als CalDAV-Server unter `/dav/` (sabre/dav, `DavController` ohne Session/CSRF, Kalender „Notes“ und „Notes – Geburtstage“ nur des eigenen Kontos, alle Änderungen abgewiesen, `/.well-known/caldav`, Bremse nach falschen Passwörtern).
- [x] **Step 86 – Zwei-Wege-Abgleich (schreiben, freigegeben):** Schreiben und Löschen vom Handy erst nach Einschalten in Notes; jede Änderung wartet auf Bestätigung („Erlauben/Ablehnen“, „Immer erlauben“); pro Abgleich höchstens ein Termin bearbeitet oder gelöscht, weitere abgewiesen (ab Step 89 ersetzt durch den Schutz vor Massenlöschung); Ablehnen gibt dem Handy den alten Stand zurück; neue Termine landen im Eingang; Löschen am Handy entfernt nur den Termin, nicht die Notiz.
- [x] **Step 89 – Löschen kommt aufs Handy, Schutz vor Massenlöschung:** Termine, die in Notes gelöscht sind oder den Typ verloren haben, verschwinden vom Handy, auch wenn dazu noch eine Handy-Änderung wartet (Altlasten per Migration entfernt). Statt „ein Termin pro Abgleich“ darf das Handy mehrere Termine ändern und löschen; nur Massenlöschung (mehr als 5 und über die Hälfte in einem Abgleich) wartet immer auf „Erlauben“. „Alle erlauben/ablehnen“ im Kalender.

## Meilenstein 3 – Dateien vollständig

- [x] **Step 79 – Dateien im Export und Import:** Export mit Fotos/Dateien als ZIP (`notizen.json` + `dateien/`), Import liest ZIP und JSON. _Gebaut:_ Format 8 (`files`), `ExportNotes::attachments/zip`, Import mit denselben Prüfungen wie beim Hochladen (Allowlist, echter Inhalt, 20 MB, Speicherplatz), Größengrenzen gegen ZIP-Bomben, aufgeräumte Dateien bei Fehlern; Import bis 24 MB (Server-Grenze).
- [x] **Step 80 – PDF-Vorschau am Handy (pdf.js).** _Gebaut:_ `PdfPreview.vue` zeichnet am Handy eine Seite nach der anderen (Blättern mit ‹ ›), pdf.js samt Worker nur dort nachgeladen; am Rechner bleibt die eingebettete Ansicht.
- [x] **Step 81 – Claude kann Dateiinhalte lesen.** _Gebaut:_ Werkzeug `read-file`: Text/Office/PDF als Text (`FilePreview::content`, PDF über `smalot/pdfparser`, Größen begrenzt), Tabellen Tab-getrennt, Fotos als Bild (große per GD verkleinert); nur eigene Dateien.
- [x] **Step 82 – Markdown-Abschnitte.** _Gebaut:_ Markdown-Blöcke (`<pre data-markdown="1">`) mitten in normalen Notizen, eingefügt über # in der Werkzeugleiste, im Editor fertig dargestellt und per Textfeld bearbeitet; Galaxie-Panel und Pinwand-Karten zeigen sie gerendert; Claude schreibt sie zwischen `:::markdown` und `:::`. Der Schalter „ganze Notiz als Markdown“ entfällt: alte Markdown-Notizen werden ein Block (Migration, Import ab Format v9).

## Meilenstein 2 – Addon-Fähigkeit

Ziel: Notes wird erweiterbar, ohne dass der Kern für jede neue Funktion umgebaut werden muss. Vorbild sind die „Contribution Points“ von VS Code und die Paket-Addons im Laravel-Umfeld (Filament, Statamic): Ein Addon erklärt in einem Manifest, was es beisteuert, der Kern bietet dafür feste Andockstellen. Die Schnittstelle entsteht am ersten echten Addon (E-Mail), nicht auf Vorrat.

Entschieden:

- **Drei Arten:** deklarative Addons (nur Daten, z. B. Themes als Farbwerte – sicher, dürfen auch von Nutzern kommen), Code-Addons (Laravel-Paket mit ServiceProvider unter `addons/<name>/` – voller Zugriff, darum nur vom Admin installiert) und externe Anbindungen (Claude-Connector/MCP, später Webhooks).
- **Wer:** Code-Addons installiert nur der Admin (Seite „Erweiterungen“ unter **System**), Nutzer schalten sie für sich ein und aus.
- **Woher:** jedes Addon (auch Theme-Pakete) ist ein eigenes Git-Repository, auf dem Server nach `addons/<id>` geklont und vom Update mitgezogen; neue Repositories nur auf Wunsch des Inhabers. Composer-Pakete später.
- **Themes von Nutzern:** ja, aber nur als Farbwerte (Tokens); das CSS erzeugt der Server, nie freies CSS (kein `url()`, keine Lücke in der Content-Security-Policy).
- **Regeln gelten weiter:** Policies und `user_id`-Scope, Bereinigung des Notiztexts bleibt im Kern (`NoteHtml`), eigene Tabellen mit Präfix statt Änderungen an Kerntabellen, Server-Aufgaben nur über `ServerTasks`, Addon-Schnittstelle versioniert (`notes ^1.0`).

- [x] **Step 71 – Andockstellen im Kern (ohne sichtbare Änderung):** feste Listen werden zu Registries, an denen sich der Kern selbst anmeldet – zuerst serverseitig: Notiztypen (`NoteTypes`), Themes (`Themes`), Anleitungs-Kapitel (`LoadHandbook`), Claude-Werkzeuge (MCP). Dazu Ereignisse des Kerns (Notiz gespeichert/gelöscht, Ordner gelöscht, Import fertig). _Gebaut:_ `App\Support\Registry` (Einträge im Container, jede Anfrage startet nur mit dem Kern), `NoteTypes::register/all/label`, `Themes::register/all/lightOnly`, `LoadHandbook::register/all` (Kapitel mit eigener Datei), `NotesServer::register`; Ereignisse `App\Events\NoteSaved`, `NoteDeleted`, `FolderDeleted`, `ImportFinished`.
- [x] **Step 72 – Addon-Lader:** Manifest `addon.json` (ID, Version, benötigte Kern-Version, Rechte, Beiträge), Basisklasse `App\Addons\Addon`, Tabelle `addons` (eingeschaltet, Version), Migrationen je Addon, Seite „Erweiterungen“ unter **System**, Einschalten pro Nutzer. _Gebaut:_ `App\Addons\{Addons, Manifest, Addon}`, Tabellen `addons`/`addon_user`, Middleware `addon:<id>`, Abschnitt auf der System-Seite statt eigener Seite, Einstellungen → Erweiterungen; Test-Addons in `tests/Fixtures/addons`. Offen: Registry-Beiträge pro Nutzer (Step 73).
- [x] **Step 73 – Andockstellen in der Oberfläche:** Addon-Seiten beim Bauen einbinden (`import.meta.glob` über `addons/*/resources/js`), benannte Slots (Seitenleiste, Befehlspalette, Notiz-Werkzeugleiste, Notiz-Menü, Galaxie-Karte, Einstellungen), Sprachbefehle und Startseiten-Funktionen aus der Registry. _Gebaut:_ Seiten `<id>::<Seite>` (`lib/addons.ts`, Vite-Vorladen in `app.blade.php`), `AddonSlot.vue` + Prop `addonSlots`, `Addon::slot/voice/feature`, Besitzer je Registry-Eintrag (`Registry::owner`): Kapitel, Werkzeuge, Sprachbefehle, Slots und wählbare Notiztypen nur für Nutzer mit eingeschaltetem Addon.
- [x] **Step 74 – Themes als Addons:** die vorhandenen Themes ziehen in ein mitgeliefertes Theme-Addon um; Themes bestehen aus Farbwerten, das CSS erzeugt der Server; Nutzer können eigene Themes anlegen. _Gebaut:_ Theme-Liste vom Server (`Themes::for`, `register` mit Name/Beschreibung), Addon-CSS aus `addons/*/resources/css` beim Bauen, eigene Themes `user_themes` aus sechs Farbwerten (hell/dunkel), CSS per `Themes::css`, Editor unter Darstellung. Offen: „Windows XP“ zieht in ein eigenes Theme-Addon um, sobald Addons eigene Repositories haben.
- [x] **Step 75 – Export/Import und Prüfungen mit Addons:** eigener Datenblock pro Addon im Format `sep7-notes`, `QueryCountTest`, Sicherheits- und CSP-Prüfungen laufen mit eingeschalteten Addons. _Gebaut:_ Format 7 (`addons`-Block, `NotesFormat::register`, Übersprungenes wird gemeldet), `useFixtureAddon` als Testhilfe, Abfragen- und CSP-Prüfung mit Addon; dazu Addons als eigene Git-Repositories (`.gitignore`, Update-Schritt „Addons holen“).
- [x] **Step 76 – Für Entwickler:** Gerüst per `notes:make-addon` (lauffähiges Beispiel-Addon mit Seite, Tabelle, Test), Anleitungskapitel „Eigenes Addon entwickeln“ (nur Admins), Testhilfen.
- [x] **Step 77 – Benutzerverwaltung für den Admin:** Seite „Benutzer“ unter **System**: alle Konten als Liste (Name, E-Mail, verifiziert, Admin, angelegt, letzte Aktivität, Anzahl Notizen), Suche. Aktionen: E-Mail manuell als verifiziert markieren, Mail zum Passwort-Zurücksetzen senden, Admin-Rechte geben/nehmen, Konto löschen (mit Rückfrage; nie das eigene, nie der letzte Admin). Alles mit Policy, Tests gegen Nicht-Admins und ohne Passwörter oder Notizinhalte im Log. _Gebaut:_ Seite `admin/Users` (`Admin\UserController`, `UserPolicy` mit `demote`/`delete`), letzte Aktivität aus der Sitzungstabelle, Löschen über `App\Actions\Users\DeleteUser` (auch für das eigene Konto: Dateien gehen mit), Eintrag in der Befehlspalette.
- [x] **Step 78 – Freigaben und Vorgaben pro Nutzer:** Der Admin legt je Addon und Addon-Theme fest, wer es nutzen darf (alle oder ausgewählte Konten) und ob es erzwungen ist: ein erzwungenes Addon ist für diese Nutzer immer an und lässt sich nicht ausschalten, ein erzwungenes Theme ist fest eingestellt (Nutzer sehen es als gesperrt mit Hinweis). Gilt überall, wo Addons heute pro Nutzer geprüft werden (`Addons::allows`), auch in Export/Import und Claude-Werkzeugen. _Gebaut:_ Spalten `access`/`forced`/`forced_theme` an `addons`, Tabelle `addon_access`, `Addons::permitted`/`forced`/`forcedTheme`/`setAccess`, Dialog „Freigabe …“ auf der System-Seite, gesperrte Anzeige unter Einstellungen → Erweiterungen und Darstellung; nicht mehr freigegebene Addon-Themes fallen auf „Standard“ zurück.

## Meilenstein 1 – System-Architektur

Ziel: verstehen, absichern, schneller und aufgeräumter machen, bevor neue Funktionen dazukommen. Nach außen ändert sich nichts – nur der Admin-Bereich bekommt eine neue Seite.

- [x] **Step 66 – Architektur-Doku im Admin-Bereich:** wie Notes unter der Haube funktioniert – Aufbau (Laravel/Inertia/Vue), Datenmodell, Weg eines Notiztexts (Editor → Bereinigung → Datenbank → Suche), Rechte und Policies, Claude-Connector, Fernsteuerung/Sprache, Galaxie, Import/Export, Deployment und Update. Als Kapitel der Anleitung nur für Admins (`resources/handbook/architektur.md`), verlinkt unter **System**.
- [x] **Step 67 – Sicherheitsprüfung:** alle Routen und Claude-Werkzeuge auf Zugriffsprüfung (Policies, fremde IDs), Eingabeprüfung, HTML-/Markdown-Bereinigung, Datei-Uploads und Upload-Link, SSRF-Schutz, OAuth, Rate-Limits, Sicherheits-Header (CSP), Abhängigkeiten (`composer audit`, `npm audit`). Ergebnis als Liste, Funde direkt beheben.
    - Geprüft ohne Fund: Rechte aller Routen und Claude-Werkzeuge, fremde IDs in Anfragen, Massenzuweisung, HTML-/Markdown-Bereinigung und alle `v-html`, Datei-Uploads und Upload-Link, OAuth-Rücksprung, Sitzungs-Cookies, `composer audit`.
    - Behoben: SSRF-Umgehung über `::ffff:127.0.0.1` und `100.64.0.0/10` (jetzt `FILTER_FLAG_GLOBAL_RANGE`); `vite-plus` 1.4.0 → 1.5.1 (zwei bekannte Lücken im Build-Werkzeug); neue Content-Security-Policy mit Nonce; Cookie `appearance` nur noch mit bekannten Werten.
    - Offen, bewusst so: `http://localhost` als OAuth-Rücksprung (für Claude Code), Name des Clients auf der Zustimmungsseite kommt vom Client selbst.
- [x] **Step 68 – Pentest:** gezielte Angriffe gegen eine lokale Instanz – fremde Daten (IDOR), XSS über Notiztext/Markdown/Dateinamen/Eigenschaften, CSRF, Upload-Tricks, SSRF-Umgehung, OAuth-Rücksprung, Brute-Force. Jede gefundene Lücke bekommt einen Test, der sie dauerhaft absichert.
    - Durchgeführt mit zwei Konten (Opfer/Angreifer) gegen eine lokale Instanz, per HTTP und im Browser: 45 Routen mit fremden IDs, Sprachbefehle, Massenzuweisung, XSS in allen Textfeldern, Eigenschaften, Markdown, Dateinamen und Teilen (alle Seiten im Browser geöffnet), CSRF, Upload-Link (fremde Notiz, Signatur, Ablauf, Wiederverwendung), Uploads (SVG, HTML, PHP, Polyglot, Pfad im Namen), SSRF über 20 Adress-Schreibweisen, OAuth-Registrierung und -Rücksprung, MCP ohne/mit fremdem Token, Brute-Force, Pfad-Tricks, Gast-Zugriffe.
    - Gefunden und behoben: Passwort-Bestätigung (`/user/confirm-password`) und Konto-Löschen ohne Versuchs-Limit – mit einer offenen Sitzung ließ sich das Passwort beliebig oft raten. Jetzt 6 pro Minute.
    - Neue Dauer-Tests: `tests/Feature/SecurityTest.php` (Limits), `tests/Feature/Mcp/ForeignAccessTest.php` (jedes Claude-Werkzeug gegen fremde Daten).
- [x] **Step 69 – Aufräumen, zusammenlegen, trennen:** toten Code entfernen, doppelte Logik zusammenführen, zu große Klassen und Komponenten aufteilen. Verhalten bleibt gleich, die Tests sind das Netz.
    - Entfernt: 5 ungenutzte Komponenten/Layouts aus dem Starter-Kit (`PlaceholderPattern`, `NavMain`, `NavFooter`, `AuthCardLayout`, `AuthSplitLayout`) und 4 ungenutzte UI-Bausteine (`badge`, `collapsible`, `navigation-menu`, `select`).
    - Zusammengelegt: die Notiz-Suche (Titel/Text/Eigenschaften) stand dreimal im Code, das LIKE-Escapen fünfmal – jetzt `Note::containing` und `App\Support\Like`. Nebenbei behoben: `%` und `_` im Suchbegriff wurden lokal (SQLite) nicht als Zeichen gefunden.
    - Getrennt: die Sternen-Erzeugung der Galaxie (Milchstraße, Ordner-Systeme) aus `galaxyScene.ts` in `lib/galaxyDust.ts` – reine Daten statt three.js; per Screenshot-Vergleich pixelgleich.
    - `npm run check` läuft wieder grün (`graphify-out` ist vom Formatieren ausgenommen).
    - Bewusst gelassen: `notes/Edit.vue`, `GalaxyView.vue`, `ParseVoiceCommand.php` sind groß, aber ohne klare Trennlinie, die das Risiko lohnt; ungenutzte Pakete (`laravel/chisel`, `laravel/sail`, alte native Build-Binaries) erst, wenn ohnehin Abhängigkeiten aktualisiert werden.
- [x] **Step 70 – Leistung:** erst gemessen (Konten mit 40, 800 und 3.000 Notizen), dann gezielt verbessert.
    - Datenbank: keine N+1-Abfragen gefunden – jede Seite braucht unabhängig von der Datenmenge gleich viele Abfragen; `QueryCountTest` hält das jetzt fest. Fehlende Indizes auf allen Fremdschlüsseln ergänzt (Konto mit 2.700 Notizen löschen: 146 → 23 ms).
    - Übertragung: JSON (Inertia-Seitenwechsel, Galaxie-Daten) wurde nicht komprimiert, Build-Dateien nicht lange gecacht – beides in `public/.htaccess` (20 KB JSON → 67 Byte im Test).
    - Galaxie am Handy: Zeichenaufrufe bei 800 Notizen 461 → 198, Bilder pro Sekunde etwa verdoppelt (Messung mit Software-Rendering, nur relativ). Ordner-Nebel in einem Mesh, unsichtbarer Staub wird nicht gezeichnet, keine Kantenglättung auf scharfen Displays; Optik per Screenshot-Vergleich unverändert.
    - Große Datenmengen: zu tiefe Ordner als Wurmloch (Notizen dahinter werden erst nach dem Hindurchfliegen gezeichnet, die Suche findet sie), Ordner ab 150 Notizen als Kugelsternhaufen.
    - Bewusst gelassen: Zoomstufen wie eine Karte (erst nötig, wenn einzelne Ebenen sehr breit werden), das gemeinsame Routen-Paket (51 KB gzip, jetzt ein Jahr gecacht), Export großer Konten (1,9 s bei 3.000 Notizen, selten).

## Vor den Meilensteinen (Step 19–65, 87)

### Grundlagen

- [x] **Step 19 – Update-Meldung:** Während eines Updates eine deutsche Wartungsseite mit Fortschrittsbalken statt HTTP-Fehler auf weißem Grund; lädt danach von selbst neu.
- [x] **Step 20 – Registrierung ein/aus** im Admin-Bereich.
- [x] **Step 21 – Fix Update-Knopf (429):** Rate-Limits zählen pro Route statt gemeinsam.

### Wissen schnell reinbekommen

- [x] **Step 27 – Eingang-Ordner + Schnellnotiz-Knopf:** schwebendes „+“, neue Notiz sofort im Eingang.
- [x] **Step 28 – Teilen an Notes (PWA Share Target):** Notes im Android-Teilen-Menü; geteilte Links/Texte landen im Eingang.
- [x] **Step 29 – Link-Vorschau:** eingefügter Link holt Titel und Beschreibung der Seite.

### Verknüpfen

- [x] **Step 30 – Galaxie-Pinwand:** Jedes Konto hat auf oberster Ebene eine feste, unlöschbare Pinwand mit allen Notizen; ihre Fäden sind die Galaxie-Verbindungen (keine neue Verbindungsart). Weitere eigene Pinwände auf oberster Ebene bleiben möglich. Export/Import beachten. Farben überall (Galaxie, Pinwände): Fäden der Galaxie-Pinwand immer **violett**, Fäden normaler Pinwände in einem dazu passenden **Rot**.
- [x] **Step 31 – Pinwand-Hintergrund:** kein Muster mehr, sondern eine je nach Theme ansprechend gefärbte Fläche (in allen Themes prüfen).
- [x] **Step 32 – `[[Notiz]]`-Verweise** im Editor: legt einen Faden auf der Galaxie-Pinwand an; Rückverweise („Hier verwiesen von …“).
- [x] **Step 33 – Claude verbindet Notizen:** Liegen beide Notizen auf einer gemeinsamen eigenen Pinwand → Faden dort, sonst auf der Galaxie-Pinwand. Sagt man ausdrücklich „in der Galaxie“ / „auf der Galaxie-Pinwand“ (oder nennt eine bestimmte Pinwand), gilt das immer vor der Automatik.

### Notizen mit Typ und Eigenschaften

Grundidee: **Ordner sagen „wo“, Eigenschaften sagen „was“.** Eine Notiz bleibt immer das Hauptobjekt und liegt in genau einem Ordner. Optional hat sie einen **Typ** mit **Eigenschaften** (z. B. Person: Beziehung = Freund, Arbeitskollege). Erst Daten erfassen – Ansichten/Filter („alle Freunde“) kommen später. Kein „Notiz in mehreren Ordnern“.

**Datenmodell:** `notes.type` (`null` | `person` | `event` | `email`), `notes.properties` (JSON) und `notes.properties_text` (lesbar, für die Suche). Die drei Typen und ihre Felder fest im Code (`App\Support\NoteTypes`, das Frontend bekommt sie als Prop), serverseitig je Typ validiert. Feldarten: Text, Zahl, Datum, Datum+Uhrzeit, Auswahl (auch mehrfach, mit eigenen Werten), Liste, Verweis auf eine Notiz (= Faden auf der Galaxie-Pinwand). Notizen ohne Typ bleiben wie heute.

- **Person:** Beziehung (mehrfach: Familie, Freund, Arbeitskollege, Bekannter, Dienstleister, eigene), Geburtstag (Alter wird berechnet), Telefon, E-Mail, Adresse, Vorlieben (Liste), Arbeitet bei (Verweis).
- **Termin:** Beginn, Ende, ganztägig, Ort, Kalender (Auswahl, z. B. Privat/Arbeit), Teilnehmer (Verweise auf Personen). Später Wiederholung und Erinnerung.
- **E-Mail:** Von, An, Cc, Datum, Message-ID, gelesen – vom Postfach gefüllt, nur lesbar. Betreff = Titel, Inhalt = Notiztext.

- [x] **Step 49 – Typen und Eigenschaften:** Spalten, `NoteTypes`, Validierung je Typ, Verweise nur auf eigene Notizen (= Fäden), Eigenschaften in Suche (`properties_text`) und Notizliste.
- [x] **Step 50 – Eigenschaften in der Notiz:** Typ wählen (Notiz-Menü), Eigenschaften-Bereich oben in der Notiz, mobil bedienbar; Verweis-Felder legen Fäden an.
- [x] **Step 51 – Kalender-Ansicht:** Menüpunkt unter der Galaxie (`/kalender`, `CalendarController`): Monatsraster (ganze Wochen), Tagesliste, Termine aller Ordner und Geburtstage der Personen; „Termin“ legt eine Termin-Notiz im Eingang an. Nachtrag 51.1: per Sprache und Claude öffnen, auch bei Monat/Tag.
- [x] **Step 52 – Claude:** `type`/`properties` in create-/update-note, get-note zeigt sie, Suche nach Eigenschaft; Manuskript „Personen“ im Claude-Ordner (unbekannte Person → nach Beziehung fragen → Person-Notiz anlegen, vorhandene ergänzen statt doppeln).
- [x] **Step 53 – Fix Eingang:** fest gemerkt (`users.inbox_folder_id`), „00 Eingang“ wird übernommen statt einen neuen „Eingang“ anzulegen.
- [x] **Step 54 – Export/Import (Format v5), Galaxie** (Typ erkennbar, z. B. Symbol/Farbe in der Karte), Startseite und Anleitung.

### Bedienung

- [x] **Step 36 – Befehlspalette (Strg+K)** am PC.
- [x] **Step 57 – Werkzeugleiste bleibt sichtbar:** in langen Notizen klebt sie unter der Kopfleiste (`sticky`, Höhe der Kopfleiste per ResizeObserver).
- [x] **Step 58 – Seitenleiste: Ordner mit Angehefteten:** statt des langen Ordner-Baums ein Menüpunkt „Ordner“ (oberste Ebene), aufklappbar mit angehefteten Ordnern (neu: `folders.pinned`, „Anheften“ im Ordner-Menü) und Notizen; Ordner dort bleiben Ablageziele. Export/Import Format v6, Claude `update-folder` `pinned`.
- [x] **Step 61 – Strg+K überall, Termin per Doppelklick:** Strg+K öffnet immer die Befehlspalette (auch im Editor, im Galaxie-Vollbild und in Feldern der Übersicht); Doppelklick auf einen Kalendertag legt einen Termin ab jetzt (aufgerundet auf die halbe Stunde) für eine Stunde an.

### Komfort

- [x] **Step 34 – Checklisten** im Editor (Editor, `NoteHtml`, Anleitung).
- [x] **Step 35 – Vorlagen pro Ordner** (z. B. Rezepte: Zutaten / Zubereitung).

### Dateien

- [x] **Step 55 – Dateien in Notizen:** Datei-Block `<figure data-file>` im Editor (Büroklammer, Kamera, Einfügen, Ziehen), Dateien privat in `attachments` (20 MB je Datei, 500 MB je Konto), Vorschau: Bilder, PDF, CSV/XLSX als Tabelle, DOCX/PPTX/ODT/ODP/TXT als Text; Aufräumen täglich.
- [x] **Step 64 – Claude legt Dateien in Notizen:** Werkzeug `attach-file` – Bilder, PDFs, Office-, CSV-, Text- und Markdown-Dateien per öffentlichem Link (sicherer Download), als Text oder Base64; gleiche Prüfungen wie beim Hochladen.
- [x] **Step 65 – Upload-Link für Claude:** Ohne Quelle gibt `attach-file` einen einmaligen, signierten Upload-Link (30 Minuten, nur diese Notiz): Claude lädt per curl hoch oder gibt der Person den Link zum Antippen.

### Übersicht

- [x] **Step 56 – Übersicht:** erst als Tabs/Spalten gebaut, dann (56.1) zur Übersicht umgebaut: Raster mit 9 Feldern unter `/uebersicht`, jedes Feld eine App-Seite (Notiz, Ordner, Kalender, Galaxie, Pinwand) in einem iframe; Titel ziehen verschiebt, Ecke ziehen ändert die Größe, Einrasten mit Vorschau, Tauschen; pro Gerät gemerkt; am Handy untereinander. Server: `X-Frame-Options: SAMEORIGIN` (einmalig, `deploy/README.md`).

### Galaxie

- [x] **Step 22 – Nachbarn zeigen:** Angetippte Notiz – Fäden und verbundene Notizen leuchten, Rest gedimmt, Nachbarn in der Karte zum Weiterspringen. Dazu Fix: Drehpunkt bleibt nicht im leeren Raum hängen, wenn man direkt nach dem Abwählen zieht.
- [x] **Step 23 – Zeit-Leuchten:** Kürzlich bearbeitete Notizen leuchten heller, alte verblassen (`updated_at`).
- [x] **Step 24 – Ordner zuklappen:** Notizwolke eines Ordners ein-/ausblenden.
- [x] **Step 25 – Vollbildmodus:** Sidebar und Kopfzeile ausgeblendet, Werkzeuge schweben über der Galaxie, Knopf zum Verlassen. Nachtrag 25.1: Vollbild/normale Ansicht auch per Sprache und über Claude.
- [x] **Step 26 – Zeitreise-Regler:** Galaxie zu einem früheren Datum (nach `created_at`; gelöschte Notizen nicht darstellbar).
- [x] **Step 59 – Galaxie: Notizen hervorgehoben, kosmische Nebel, Tempo:** Notizen werden beim Heranzoomen schärfer (heller Kern, feiner Ring, etwas größer), dezente kosmische Nebel im Hintergrund und in der Scheibe (Texturen einmal erzeugt), Tempo-Knopf 1×/2×/5×/10× – mit dem Konto gespeichert.
- [x] **Step 60 – Galaxie wie die Milchstraße:** Balken in der Mitte, zwei kräftige und zwei schwächere Spiralarme mit Abzweigungen; nah gezeichnet werden weniger Sterne (Leistung); Tempo zusätzlich 0,5×.
- [x] **Step 62 – Galaxie-Arme breiter und dichter:** mehr Sterne (bis 60.000, nah weiterhin weniger), größerer Anteil in den Armen, breitere Arme und breiterer Leuchtnebel.
- [x] **Step 63 – Galaxie als volle Scheibe:** Arme mit dichtem Kern und breitem Rand, sodass sie sich berühren; bis 70.000 Sterne (nah weniger).

### Demo und Tour

- [x] **Step 87 – Demo für Gäste und geführte Tour:** „Demo ausprobieren“ auf der Startseite (vom Admin unter **System** einschaltbar): eigenes Konto mit Beispieldaten, nach 24 Stunden gelöscht, Claude/Geräte/Konto gesperrt. Geführte Tour durch das Wichtigste – für Demo und neue Konten, jederzeit über „Tour“, abgebrochen fortsetzbar oder neu startbar.

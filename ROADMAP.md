# Roadmap

Geplante Schritte, in dieser Reihenfolge. Erledigte Schritte werden abgehakt (Commit „Step N: …“).

## Grundlagen

- [x] **Step 19 – Update-Meldung:** Während eines Updates eine deutsche Wartungsseite mit Fortschrittsbalken statt HTTP-Fehler auf weißem Grund; lädt danach von selbst neu.
- [x] **Step 20 – Registrierung ein/aus** im Admin-Bereich.
- [x] **Step 21 – Fix Update-Knopf (429):** Rate-Limits zählen pro Route statt gemeinsam.

## Galaxie

- [x] **Step 22 – Nachbarn zeigen:** Angetippte Notiz – Fäden und verbundene Notizen leuchten, Rest gedimmt, Nachbarn in der Karte zum Weiterspringen. Dazu Fix: Drehpunkt bleibt nicht im leeren Raum hängen, wenn man direkt nach dem Abwählen zieht.
- [x] **Step 23 – Zeit-Leuchten:** Kürzlich bearbeitete Notizen leuchten heller, alte verblassen (`updated_at`).
- [x] **Step 24 – Ordner zuklappen:** Notizwolke eines Ordners ein-/ausblenden.
- [x] **Step 25 – Vollbildmodus:** Sidebar und Kopfzeile ausgeblendet, Werkzeuge schweben über der Galaxie, Knopf zum Verlassen. Nachtrag 25.1: Vollbild/normale Ansicht auch per Sprache und über Claude.
- [x] **Step 26 – Zeitreise-Regler:** Galaxie zu einem früheren Datum (nach `created_at`; gelöschte Notizen nicht darstellbar).

## Wissen schnell reinbekommen

- [x] **Step 27 – Eingang-Ordner + Schnellnotiz-Knopf:** schwebendes „+“, neue Notiz sofort im Eingang.
- [x] **Step 28 – Teilen an Notes (PWA Share Target):** Notes im Android-Teilen-Menü; geteilte Links/Texte landen im Eingang.
- [x] **Step 29 – Link-Vorschau:** eingefügter Link holt Titel und Beschreibung der Seite.

## Verknüpfen

- [x] **Step 30 – Galaxie-Pinwand:** Jedes Konto hat auf oberster Ebene eine feste, unlöschbare Pinwand mit allen Notizen; ihre Fäden sind die Galaxie-Verbindungen (keine neue Verbindungsart). Weitere eigene Pinwände auf oberster Ebene bleiben möglich. Export/Import beachten. Farben überall (Galaxie, Pinwände): Fäden der Galaxie-Pinwand immer **violett**, Fäden normaler Pinwände in einem dazu passenden **Rot**.
- [x] **Step 31 – Pinwand-Hintergrund:** kein Muster mehr, sondern eine je nach Theme ansprechend gefärbte Fläche (in allen Themes prüfen).
- [x] **Step 32 – `[[Notiz]]`-Verweise** im Editor: legt einen Faden auf der Galaxie-Pinwand an; Rückverweise („Hier verwiesen von …“).
- [x] **Step 33 – Claude verbindet Notizen:** Liegen beide Notizen auf einer gemeinsamen eigenen Pinwand → Faden dort, sonst auf der Galaxie-Pinwand. Sagt man ausdrücklich „in der Galaxie“ / „auf der Galaxie-Pinwand“ (oder nennt eine bestimmte Pinwand), gilt das immer vor der Automatik.

## Komfort

- [x] **Step 34 – Checklisten** im Editor (Editor, `NoteHtml`, Anleitung).
- [x] **Step 35 – Vorlagen pro Ordner** (z. B. Rezepte: Zutaten / Zubereitung).
- [x] **Step 36 – Befehlspalette (Strg+K)** am PC.

## Als Nächstes durchplanen

Stehen auch im „Ausblick“ der Startseite für Gäste (`Welcome.vue`, `outlook`) – dort entfernen bzw. zu den Funktionen verschieben, sobald gebaut.

- **E-Mail-Client:** Postfach in Notes, Mails lesen/beantworten, als Notiz ablegen.
- **Kalender-Ansicht:** Idee: Kalender = Ordner („Kalender 1“, „Kalender 2“), Termine = Notizen mit Termindaten (z. B. im iCalendar-/VEVENT-Format hinterlegt), als Notiz öffenbar und durchsuchbar wie alles andere. Technisch noch zu klären.
- **Dateien in Notizen:** PDF, CSV, Office-Dateien und Bilder hochladen, einbetten, mit Vorschau.

## Später

- **Admin-Galaxie „Server“:** eigene Galaxie nur für Admins mit allen Anwendungen auf dem Server (Notes, FinSight, Hexaria, BuildLog …) als Sterne – öffnen per Antippen, dazu Laufzeit, Prozesse, Benutzer, RAM, CPU und Speicher. Daten nur über eine feste Allowlist (wie `ServerTasks`), die Web-App führt selbst keine Shell-Befehle aus.

- Web-Suche direkt in Notes per Mikrofon (braucht Claude-API-Schlüssel). Bis dahin über die Claude-App mit dem Connector.

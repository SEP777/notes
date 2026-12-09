# Claude verbinden

Mit dem **Claude-Connector** kann Claude deine Notizen lesen und beim Antworten nutzen, zum Beispiel: „Was steht in meinen Audi-Notizen zum Hubraum?“ Claude sucht dann selbst in Notes, liest die passenden Notizen und sagt dir, woher die Angabe stammt. Wenn du es erlaubst, legt Claude auch Notizen und Ordner an, ändert oder löscht sie. Außerdem kann Claude in deiner gerade geöffneten Notes-App etwas öffnen oder zeigen.

## Was Claude darf

- **Lesen (immer):** Ordner, Notizen (mit Titel, Text und Formatierung) und Pinwände samt ihren Verbindungen durchsuchen und lesen – auch den **Inhalt von Fotos und Dateien** in deinen Notizen.
- **In der App zeigen (immer):** In deinem offenen Notes-Fenster eine Notiz, einen Ordner, eine Pinwand, die Galaxie oder eine Suche öffnen (siehe unten). Dabei ändert sich nichts an deinen Daten.
- **Ändern (nur wenn du es einschaltest):** Notizen anlegen, Text ersetzen oder unten ergänzen, Titel setzen, anheften, in einen anderen Ordner verschieben; Ordner anlegen, umbenennen, verschieben, einfärben und anheften; **Notizen mit einem Faden verbinden**.
- **Löschen (nur wenn du es zusätzlich einschaltest):** Notizen endgültig löschen und Ordner löschen. Beim Ordnerlöschen gehen keine Notizen verloren, der Inhalt wandert wie sonst auch eine Ebene nach oben.
- **Nur dein Konto:** Claude sieht ausschließlich die Notizen des Kontos, mit dem du den Zugriff erlaubt hast. Kein Zugriff auf Passwort oder Einstellungen.

Was Claude aus deinen Notizen liest, wird Teil des jeweiligen Chats in Claude.

## Der Claude-Ordner – was Claude immer wissen soll

Sobald Claude verbunden ist, legt Notes ganz oben den Ordner **Claude** an – mit den Unterordnern **Regeln**, **Begriffe**, **Formate** und **Über mich** und einer angehefteten Notiz, die das kurz erklärt. Gibt es schon einen Ordner namens „Claude“ (auch tiefer, z. B. unter „Wissen“), nimmt Notes diesen und legt nichts Neues an.

Was in diesem Ordner steht, bekommt Claude in **jedem Chat automatisch** mit, ähnlich einer Anleitung nur für Claude – du musst ihn nie erwähnen. Beispiele:

- **Begriffe:** „Motivierender Wecker = Wecker in der Uhr-App mit meinem Spotify-Weckton.“ Sagst du später „Stell mir einen motivierenden Wecker“, weiß Claude, was gemeint ist.
- **Formate:** „Termine immer so: TT.MM. – Uhrzeit – Was – Wo.“
- **Regeln:** „Antworte kurz, auf Deutsch, frag lieber nach.“
- **Über mich:** Dinge, die Claude über dich wissen soll.

Sagst du Claude „Merk dir …“ oder legst fest, wie etwas gemeint ist, schreibt Claude es selbst als Notiz in den passenden Unterordner (dafür muss **Claude darf ändern** an sein).

Den Ordner darfst du umbenennen, verschieben und beliebig füllen; Notes merkt ihn sich trotzdem. Unter **Einstellungen** → **Claude verbinden** siehst du, welcher Ordner es ist. Löschst du ihn, legt Notes beim nächsten Zugriff von Claude einen neuen an. Sehr lange Inhalte (über etwa 12 000 Zeichen) bekommt Claude nicht ganz mitgeschickt, sondern nur die Titel, und liest die Notizen dann bei Bedarf.

## Ändern und Löschen erlauben

Unter **Einstellungen** → **Claude verbinden** → **Was Claude darf** gibt es zwei Häkchen:

- **Claude darf ändern** – schaltet Anlegen und Ändern frei.
- **Claude darf löschen** – geht nur zusammen mit „ändern“.

Beides ist am Anfang aus. Solange es aus ist, bekommt Claude eine Fehlermeldung und sagt dir, wo du es einschalten kannst. Zusätzlich fragt Claude in der Regel vor jeder Änderung nach, bevor das Werkzeug läuft (das stellst du in Claude bei den Connector-Werkzeugen ein).

Bittest du um eine Notiz mit Überschriften, Tabellen oder verschachtelten Listen, schreibt Claude diese Teile als **Markdown-Block** (siehe **Notizen**, im Text zwischen `:::markdown` und `:::`); Notes zeigt sie dann fertig dargestellt. Fotos und Dateien sieht Claude zuerst als Zeile „📎 [Datei 12: Rechnung.pdf]“. Braucht die Frage ihren Inhalt („Was steht auf der Rechnung?“), liest Claude die Datei: Text-, Word-, PowerPoint- und OpenOffice-Dateien und PDFs als Text, CSV- und Excel-Tabellen Zeile für Zeile, Fotos als Bild zum Ansehen (große Fotos verkleinert). Gescannte PDFs (nur Bilder, kein Text) und alte Office-Formate (doc, xls, ppt, ods) kann Claude nicht lesen. Claude liest nur Dateien aus deinem Konto. Beim Ändern einer Notiz lässt Claude diese Zeilen stehen, damit die Datei bleibt. Normale Notizen schreibt Claude so wie beim Lesen. Formatierung dort: `**fett**`, `*kursiv*`, `~~durchgestrichen~~`, `<u>unterstrichen</u>`, Checklisten als `- [ ] offen` / `- [x] erledigt` und Verweise als `[[Titel]]`. Jede Zeile wird eine Zeile in der Notiz, eine Leerzeile trennt Absätze.

Hast du die Notiz gerade offen, während Claude sie ändert, lädt Notes sie neu. Tippst du in dem Moment selbst, gewinnt deine Eingabe; Notes weist dich darauf hin. Löscht Claude die offene Notiz, springst du zurück in ihren Ordner.

### Personen und Termine

Claude kennt alle **Typen**, die du nutzen kannst – Person, Termin, Aufgabe, Projekt, die Systemtypen deines Admins und deine eigenen Typen samt Zusatzfeldern (siehe **Notizen** → „Typ und Eigenschaften“) – und füllt ihre Eigenschaften selbst aus. Typen, die dein Admin dir nicht freigegeben hat, kann Claude nur lesen. Für Personen und Termine gelten feste Regeln:

- **Personen:** Erzählst du von jemandem („Max ist ein Freund und Arbeitskollege, er mag Autos“), sucht Claude zuerst, ob es Max schon gibt. Wenn ja, ergänzt Claude seine Notiz, statt eine zweite anzulegen. Wenn nicht, fragt Claude kurz nach der Beziehung und legt eine Person-Notiz an – in deinem Ordner für Personen, falls es einen gibt.
- **Termine eintragen:** „Trag mir Freitag 15 Uhr Zahnarzt ein“ legt eine Termin-Notiz mit Beginn, Ende (ohne Angabe eine Stunde später), Ort und Teilnehmern an. Sie erscheint sofort im **Kalender**. Ganztägige Termine gehen auch: „Trag mir vom 24. bis 26. Dezember Urlaub ein“ legt einen ganztägigen Termin über alle drei Tage an.
- **Termine abfragen:** „Was habe ich nächste Woche?“ oder „Wann ist der Zahnarzt?“ – Claude liest dafür deine Termine und die Geburtstage deiner Personen.

Willst du es anders (z. B. Personen immer in einen bestimmten Ordner), schreib es in den **Claude-Ordner** – das hat Vorrang.

### Dateien in Notizen legen lassen

Claude kann Bilder, PDFs, Word-, Excel-, PowerPoint- und OpenOffice-Dateien sowie CSV-, Text- und Markdown-Dateien in eine Notiz legen (dafür muss **Claude darf ändern** an sein). Die Datei erscheint unten in der Notiz als Block mit Vorschau – genauso, als hättest du sie selbst hochgeladen.

- **Aus dem Netz:** „Leg das PDF unter diesem Link in meine Notiz Steuer 2026“ – Notes lädt die Datei selbst herunter (nur öffentliche Links, keine Adressen aus deinem Heimnetz).
- **Von Claude geschrieben:** „Mach mir aus der Tabelle eine CSV-Datei in der Notiz“ – Claude erzeugt Text-, Markdown- oder CSV-Dateien direkt.
- **Dateien aus dem Chat oder von Claude erstellt** (z. B. eine PDF, die Claude für dich gebaut hat): Claude holt sich bei Notes einen **einmaligen Upload-Link**. Hat Claudes Code-Umgebung Internet, lädt Claude die Datei selbst hoch. Sonst gibt Claude dir den Link: Tippe ihn an, wähle die Datei (z. B. nach dem Herunterladen aus dem Chat) und tippe auf **Hochladen** – du landest direkt in der Notiz. Der Link gilt 30 Minuten, nur einmal und nur für diese eine Notiz.

Damit Claude solche Dateien ganz ohne dich hochladen kann, erlaube in Claude unter **Einstellungen** → **Fähigkeiten** bei der Code-Ausführung den Netzzugriff auf `notes.sep-7.de` (Liste der erlaubten Domains).

Es gelten dieselben Regeln wie beim Hochladen: höchstens 20 MB pro Datei, 500 MB insgesamt, und ein Bild oder PDF muss auch wirklich eines sein.

### Notizen verbinden lassen

Sag Claude z. B. „Verbinde meine Notiz Ölwechsel mit Werkstatt“. Claude legt den Faden so an:

- Sagst du ausdrücklich **„in der Galaxie“** oder **„auf der Galaxie-Pinwand“**, kommt er immer auf die **Galaxie-Pinwand** (violett).
- Nennst du eine **bestimmte Pinwand** („auf der Pinwand Ermittlung“), kommt er dorthin – sofern beide Notizen auf ihr liegen, sonst sagt Claude Bescheid.
- Sonst wählt Notes selbst: die **nächstliegende Pinwand in einem Ordner**, auf der beide Notizen liegen (bei mehreren die im tiefsten Ordner, rot). Gibt es keine, kommt der Faden auf die **Galaxie-Pinwand**. Eigene Pinwände ganz oben zählen dabei nur, wenn du sie nennst – sie zeigen ja alle Notizen.

Claude schreibt dir dazu, wo der Faden gelandet ist. Fäden löst du wie gewohnt auf der Pinwand.

## In der offenen App zeigen

Sag Claude zum Beispiel „Zeig mir in Notes den Ordner Technik“ oder „Öffne meine Notiz zum Ölwechsel“. Claude sucht die passende Notiz und schickt den Befehl an jedes Notes-Fenster, das gerade auf deinem Handy oder Rechner offen und sichtbar ist:

- **Öffnen** öffnet die Notiz, den Ordner oder die Pinwand.
- **Zeigen** fliegt in der **Galaxie** zu dem Stern, wenn sie gerade offen ist; sonst wird geöffnet.
- **Suchen** startet die Suche (in der Galaxie das Suchfeld der Galaxie).
- **Sternenkarte** öffnen, die flache Karte der Galaxie („Öffne in Notes die Sternenkarte“).
- **Kalender** öffnen, auf Wunsch gleich bei einem Monat oder Tag („Zeig mir in Notes meine Termine am Freitag“).
- **Galaxie bedienen:** näher heran- oder wegzoomen, alles zeigen, Drehen und Fäden an/aus, **Vollbild** an („Zeig mir die Galaxie im Vollbild“ – öffnet sie bei Bedarf) und wieder **normale Ansicht**.
- **Zurück** geht eine Seite zurück.

Mit **„auf dem Handy …“** oder **„am Rechner …“** schickt Claude den Befehl nur an diese Art Gerät – oder mit „in Firefox …“ nur an einen Browser – z. B. „Öffne auf dem Handy den Einkaufszettel und am PC die Galaxie“. Claude erfährt dabei, wo Notes gerade offen ist (etwa „Handy (Android, Chrome)“).

Ist Notes gerade nirgends offen, sagt Claude dir das. Ein Befehl gilt nur 30 Sekunden, damit ein später geöffnetes Fenster nicht plötzlich irgendwohin springt. Dasselbe geht auch direkt in Notes mit dem Mikrofon, siehe **Sprachbefehle**.

## Einrichten

1. In Notes **Einstellungen** → **Claude verbinden** öffnen und die **Connector-Adresse** kopieren (`https://notes.sep-7.de/mcp`).
2. In Claude die Connector-Einstellungen öffnen: `claude.ai/customize/connectors`.
3. Einen eigenen (benutzerdefinierten) Connector hinzufügen: Name z. B. **Notes**, als URL die kopierte Adresse.
4. **Verbinden** wählen. Es öffnet sich Notes: anmelden, falls nötig, und auf der Freigabe-Seite auf **Erlauben** tippen.

Danach steht Notes in Claude als Connector bereit, im Browser, in der App und in Claude Code. Bei Cloud-Sitzungen von Claude Code gilt ein neu verbundener Connector ab der nächsten neuen Sitzung.

## Die Werkzeuge im Überblick

| Werkzeug          | Wozu                                                                                                             |
| ----------------- | ---------------------------------------------------------------------------------------------------------------- |
| Claude-Ordner     | den Claude-Ordner lesen (Claude bekommt ihn ohnehin in jedem Chat; das frischt ihn auf)                          |
| Notizen suchen    | Titel, Text und Eigenschaften durchsuchen, auch nur in einem Ordner oder nur einen Typ (z. B. Personen)          |
| Termine auflisten | Termine und Geburtstage in einem Zeitraum (ohne Angabe: die nächsten 14 Tage)                                    |
| Notiz lesen       | eine Notiz vollständig mit Ordner und Datum                                                                      |
| Datei lesen       | Inhalt einer Datei aus einer Notiz: Text, Tabelle, PDF-Text oder das Foto selbst                                 |
| Ordner anzeigen   | den Ordnerbaum mit der Zahl der Notizen                                                                          |
| Notizen auflisten | die Notizen eines Ordners, auf Wunsch mit Unterordnern                                                           |
| Pinwände anzeigen | alle Pinwände                                                                                                    |
| Pinwand lesen     | welche Notizen auf einer Pinwand liegen und wie sie verbunden sind; Claude erkennt die Galaxie-Pinwand           |
| In der App zeigen | im offenen Notes-Fenster öffnen, zeigen, suchen, zurück, Galaxie zoomen/drehen                                   |
| Notiz anlegen     | neue Notiz, auf Wunsch mit Titel, Ordner, angeheftet, mit Markdown-Blöcken, als Person/Termin (nur mit „ändern“) |
| Notiz ändern      | Text ersetzen oder ergänzen, Titel, Ordner, anheften (nur mit „ändern“)                                          |
| Ordner anlegen    | neuer Ordner oder Unterordner mit Farbe (nur mit „ändern“)                                                       |
| Ordner ändern     | umbenennen, verschieben, Farbe (nur mit „ändern“)                                                                |
| Notizen verbinden | Faden zwischen zwei Notizen: Galaxie-Pinwand, eine genannte Pinwand oder automatisch (nur mit „ändern“)          |
| Notiz löschen     | endgültig löschen (nur mit „löschen“)                                                                            |
| Ordner löschen    | Ordner weg, Inhalt eine Ebene nach oben (nur mit „löschen“)                                                      |

## Verbindung trennen

Unter **Einstellungen** → **Claude verbinden** stehen alle **verbundenen Anwendungen** mit Datum. **Trennen** entzieht den Zugriff sofort. Claude kann danach nichts mehr lesen oder ändern, bis du wieder verbindest.

Ein Zugang gilt jeweils einen Tag und wird von Claude automatisch erneuert. Wird er 90 Tage nicht genutzt, läuft er ab, und du musst in Claude neu verbinden.

## Sicherheit

- Ändern und Löschen sind aus, bis du sie selbst einschaltest, und du kannst sie jederzeit wieder ausschalten. Gelöschte Notizen lassen sich nicht wiederherstellen – sichere wichtige Notizen über **Import & Export**.
- Anmelden kann sich nur Claude: Notes akzeptiert als Rücksprung-Adresse nur `claude.ai`, `claude.com` und den eigenen Rechner (für Claude Code und Claude Desktop). Andere Anwendungen werden abgewiesen.
- Die Freigabe-Seite zeigt immer, für welches Konto du den Zugriff erlaubst. Erlaube nur, wenn du die Verbindung gerade selbst in Claude gestartet hast.

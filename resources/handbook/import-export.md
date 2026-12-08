# Import & Export

Unter **Import & Export** in der Seitenleiste sicherst du deine Notizen als Datei oder übernimmst sie aus einer Datei, zum Beispiel für ein zweites Konto, als eigene Sicherung oder um vorbereitete Notizen einzuspielen.

## Exportieren

- **Alles exportieren** lädt eine Datei mit allen Ordnern, Notizen und Pinwänden herunter.
- **Einen Ordner exportieren:** im Ordner über **…** → **Ordner exportieren**. Die Datei enthält den Ordner mit allen Unterordnern, deren Notizen und Pinwänden.
- **Fotos und Dateien:** Haben die exportierten Notizen Fotos oder Dateien, lädt Notes eine **ZIP-Datei** herunter (z. B. `notizen-2026-11-30.zip`): darin die Exportdatei `notizen.json` und die Dateien im Ordner `dateien/`. Ohne Dateien bleibt es eine einzelne `.json`-Datei. Beim Export einer einzelnen Notiz sind Dateien nicht dabei, nur ihr Name.
- **Eine Notiz exportieren:** in der Notiz über **…** → **Exportieren als** – wahlweise **Markdown (.md)**, **Text (.txt)** oder **JSON (.json)**. Nur die JSON-Datei lässt sich hier wieder importieren.

In der Datei steckt alles, was dazugehört: Ordnernamen und -farben, ob ein Ordner angeheftet ist, Titel, Text mit Formatierung, ob eine Notiz angeheftet ist, ihr Typ (Person, Termin, Aufgabe, Projekt oder ein eigener Typ samt seiner Felder) mit allen Eigenschaften – Verweise wie „Arbeitet bei“ zeigen nach dem Import auf die mitimportierten Notizen –, Erstell- und Änderungsdatum, auf Pinwänden die Anordnung, Größen und Fäden. Die **Galaxie-Pinwand** ist immer dabei (beim Ordner-Export mit den Fäden zwischen den exportierten Notizen). Beim Import entsteht keine zweite Galaxie-Pinwand: Ihre Fäden und Karten kommen in deine vorhandene. Eigene Typen und Systemtypen reisen mit: Gibt es bei dir einen freigegebenen Systemtyp oder einen eigenen Typ mit gleichem Namen und gleichen Feldern, nimmt der Import diesen, sonst legt er einen eigenen Typ an. Zusatzfelder des Admins (`x_…`) kommen nur an, wenn es sie auf dem Ziel-Server auch gibt. Darf dein Konto keine eigenen Typen anlegen, kommen die Notizen ohne Typ (der Import sagt dir, welche Typen das betraf). Ältere Exportdateien lassen sich weiter importieren. Die Datei heißt z. B. `notizen-2026-11-30.json`.

## Importieren

1. **Import & Export** öffnen (oder im Ordner **…** → **Hierher importieren**).
2. **Datei auswählen** (eine `.json`- oder `.zip`-Datei aus einem Export, höchstens 24 MB – größere Ablagen ordnerweise exportieren und importieren).
3. Bei **Importieren nach** den Zielordner wählen, oder **Ganz oben**.
4. **Importieren** antippen.

Danach öffnet Notes den Zielordner und meldet, wie viele Ordner, Notizen und Pinwände übernommen wurden.

Wichtig zu wissen:

- Ein Import legt **immer alles neu an**. Bestehende Notizen und Ordner werden nie verändert oder überschrieben. Importierst du dieselbe Datei zweimal, gibt es alles doppelt.
- **Alles oder nichts:** Ist in der Datei etwas falsch, zum Beispiel ein Verweis auf einen Ordner, den es in der Datei nicht gibt, wird gar nichts importiert. Notes sagt dann, was nicht stimmt.
- Text in den Notizen wird beim Import genauso bereinigt wie beim Schreiben: Erhalten bleiben Absätze und die Formatierungen fett, kursiv, unterstrichen, durchgestrichen.
- **Erweiterungen:** Eingeschaltete Erweiterungen können ihre eigenen Daten mit in die Datei schreiben (Abschnitt `addons`). Beim Import übernimmt jede Erweiterung ihren Teil – aber nur, wenn du sie eingeschaltet hast. Sonst überspringt Notes diesen Teil und nennt ihn in der Meldung; schalte die Erweiterung ein und importiere erneut, wenn du ihn brauchst. Lehnt eine Erweiterung ihren Teil ab, wird wie sonst gar nichts importiert.
- **Fotos und Dateien aus einer ZIP** werden wie beim Hochladen geprüft (erlaubte Dateiarten, echter Inhalt, höchstens 20 MB je Datei, dein Speicher von 500 MB) und neu gespeichert; die Notizen zeigen danach auf die neuen Dateien. Passt eine Datei nicht, wird wie sonst gar nichts importiert. Eine `.json` ohne ZIP enthält keine Dateien: Fotos aus einem anderen Konto stehen dann als „Nicht verfügbar“ in der Notiz.
- Dateien aus einer neueren Notes-Version lehnt Notes mit einem Hinweis ab. Ältere Exportdateien bleiben auch nach Updates importierbar.

## Dateiformat

Die Datei ist lesbares JSON. Wer möchte, kann sie mit einem Texteditor ansehen oder selbst schreiben:

```json
{
    "format": "sep7-notes",
    "version": 1,
    "folders": [
        { "id": "auto", "parent": null, "name": "Auto", "color": "#ef4444" }
    ],
    "notes": [
        {
            "id": "n1",
            "folder": "auto",
            "title": "Ölwechsel",
            "body": "Alle 7500 km"
        }
    ],
    "boards": []
}
```

- `id` sind nur Verweise innerhalb der Datei (beliebiger Text).
- `parent` und `folder` verweisen auf die `id` eines Ordners in derselben Datei, `null` heißt ganz oben bzw. direkt im Zielordner.
- `title` ist optional. Ohne Titel wird wie gewohnt die erste Zeile zum Titel.
- `body` darf HTML sein (`<p>`, `<br>`, `<strong>`, `<em>`, `<u>`, `<s>`, Markdown-Blöcke siehe unten) oder einfacher Text: dann wird jede Zeile eine Zeile der Notiz.
- `color` ist optional, als `#rrggbb`.
- `type` und `properties` sind optional: Typ `person`, `event`, `task`, `project` oder ein System- bzw. eigener Typ (`s2`/`u3`, beschrieben in einer Liste `types` mit `id`, `label` und `fields` – wie im Export) und die Eigenschaften wie in der App (Datum als `JJJJ-MM-TT`, Termine als `JJJJ-MM-TTTHH:MM`). Verweise auf andere Notizen schreibst du mit deren `id` aus der Datei. Ungültige Angaben (z. B. ein falsches Datum) lehnt der Import ab.
- Markdown-Blöcke stehen im `body` als `<pre data-markdown="1">Quelltext</pre>`. Ältere Dateien mit `"markdown": true` an einer Notiz werden als Notiz mit einem Markdown-Block importiert.
- `pinned` bei Ordnern ist optional (`true` = angeheftet, erscheint in der Seitenleiste; fehlt es, ist der Ordner nicht angeheftet).

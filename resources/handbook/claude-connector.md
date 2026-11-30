# Claude verbinden

Mit dem **Claude-Connector** kann Claude deine Notizen lesen und beim Antworten nutzen, zum Beispiel: „Was steht in meinen Audi-Notizen zum Hubraum?“ Claude sucht dann selbst in Notes, liest die passenden Notizen und sagt dir, woher die Angabe stammt.

## Was Claude darf

- **Nur lesen:** Ordner, Notizen (mit Titel, Text und Formatierung) und Pinwände samt ihren Verbindungen durchsuchen und lesen.
- **Nichts ändern:** Claude kann keine Notiz anlegen, ändern, verschieben oder löschen.
- **Nur dein Konto:** Claude sieht ausschließlich die Notizen des Kontos, mit dem du den Zugriff erlaubt hast. Kein Zugriff auf Passwort oder Einstellungen.

Was Claude aus deinen Notizen liest, wird Teil des jeweiligen Chats in Claude.

## Einrichten

1. In Notes **Einstellungen** → **Claude verbinden** öffnen und die **Connector-Adresse** kopieren (`https://notes.sep-7.de/mcp`).
2. In Claude die Connector-Einstellungen öffnen: `claude.ai/customize/connectors`.
3. Einen eigenen (benutzerdefinierten) Connector hinzufügen: Name z. B. **Notes**, als URL die kopierte Adresse.
4. **Verbinden** wählen. Es öffnet sich Notes: anmelden, falls nötig, und auf der Seite „Claude“ Zugriff erlauben? auf **Erlauben** tippen.

Danach steht Notes in Claude als Connector bereit, im Browser, in der App und in Claude Code. Bei Cloud-Sitzungen von Claude Code gilt ein neu verbundener Connector ab der nächsten neuen Sitzung.

## Was Claude in Notes nachschlagen kann

| Werkzeug          | Wozu                                                                                |
| ----------------- | ----------------------------------------------------------------------------------- |
| Notizen suchen    | Titel und Text aller Notizen nach Stichworten durchsuchen, auch nur in einem Ordner |
| Notiz lesen       | eine Notiz vollständig mit Ordner und Datum                                         |
| Ordner anzeigen   | den Ordnerbaum mit der Zahl der Notizen                                             |
| Notizen auflisten | die Notizen eines Ordners, auf Wunsch mit Unterordnern                              |
| Pinwände anzeigen | alle Pinwände                                                                       |
| Pinwand lesen     | welche Notizen auf einer Pinwand liegen und wie sie verbunden sind                  |

## Verbindung trennen

Unter **Einstellungen** → **Claude verbinden** stehen alle **verbundenen Anwendungen** mit Datum. **Trennen** entzieht den Zugriff sofort. Claude kann danach nichts mehr lesen, bis du wieder verbindest.

Ein Zugang gilt jeweils einen Tag und wird von Claude automatisch erneuert. Wird er 90 Tage nicht genutzt, läuft er ab, und du musst in Claude neu verbinden.

## Sicherheit

- Anmelden kann sich nur Claude: Notes akzeptiert als Rücksprung-Adresse nur `claude.ai`, `claude.com` und den eigenen Rechner (für Claude Code und Claude Desktop). Andere Anwendungen werden abgewiesen.
- Die Freigabe-Seite zeigt immer, für welches Konto du den Zugriff erlaubst. Erlaube nur, wenn du die Verbindung gerade selbst in Claude gestartet hast.

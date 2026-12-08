# Notes auf den Server bringen

Notes läuft neben FinSight, Hexaria und BuildLog auf demselben IONOS-Server (Ubuntu 24.04, Apache, PHP 8.4, Postgres 16). Es gilt dasselbe Muster wie bei FinSight: eigener Systemnutzer `notes`, eigener PHP-FPM-Pool, eigene Datenbank, eigener vHost, eigenes Zertifikat. Die anderen Apps werden nicht angefasst.

## Einmalig: Installation

### 1. DNS

Bei IONOS einen **A-Record** `notes` → IP des Servers anlegen, so wie bei `finsight`, `hexaria` und `buildlog`. Das Skript prüft das vor dem Zertifikat.

### 2. Installationsskript auf den Server kopieren und starten

Das Skript braucht nur sich selbst; den Rest holt es aus dem Repository.

```bash
sudo nano /root/install-notes.sh        # Inhalt von deploy/install-server.sh einfügen
sudo bash /root/install-notes.sh
```

Beim ersten Lauf erzeugt das Skript einen **Deploy-Key** und bricht ab:

1. GitHub → `SEP777/notes` → _Settings_ → _Deploy keys_ → _Add deploy key_
2. Den ausgegebenen Schlüssel einfügen, _Allow write access_ **nicht** anhaken
3. Skript erneut starten

Danach erledigt das Skript automatisch:

- Pakete und Composer prüfen, Node (nvm) für den Nutzer `notes` installieren
- Code nach `/var/www/notes` klonen (Branch `main`)
- Postgres-Rolle und -Datenbank `notes` mit zufälligem Passwort anlegen
- `/etc/notes/notes.env` erzeugen. Die Mail-Einstellungen (SMTP) kann es von FinSight übernehmen, dafür fragt es nach.
- Composer, Frontend-Build, Migrationen
- PHP-FPM-Pool, Apache-vHost
- systemd: Queue-Worker, Scheduler, Update-Auftragsdienst, tägliches Backup (Datenbank, später auch Anhänge)
- HTTPS-Zertifikat per certbot

### 3. Konto anlegen

Auf `https://notes.sep-7.de` registrieren. **Das erste Konto wird automatisch Admin**, danach ist die Registrierung geschlossen. Wieder öffnen lässt sie sich als Admin unter **System** → **Registrierung**.

Wenn kein SMTP eingerichtet ist, die E-Mail-Adresse von Hand bestätigen:

```bash
sudo -u notes php8.4 /var/www/notes/artisan notes:verify-email deine@mail.de
```

Admin-Rechte für ein weiteres Konto vergeben:

```bash
sudo -u notes php8.4 /var/www/notes/artisan notes:make-admin andere@mail.de
```

## Claude-Connector

Notes bietet unter `https://notes.sep-7.de/mcp` einen Connector für Claude an (MCP mit OAuth über Laravel Passport; lesen, in der App zeigen und – nur nach Freigabe durch den Nutzer – ändern/löschen). Einrichten: in Notes **Einstellungen → Claude verbinden**, die Adresse in claude.ai unter _Connectors_ eintragen, dann in Notes **Erlauben**.

Auf dem Server ist dafür nichts von Hand zu tun:

- Das Schlüsselpaar `storage/oauth-private.key` / `oauth-public.key` erzeugt das erste Update (Migration) oder `install-server.sh`. Es liegt außerhalb von Git und bleibt bei `git reset --hard` erhalten. Neu erzeugen (`artisan passport:keys --force`) macht alle bestehenden Verbindungen ungültig.
- Apache reicht den `Authorization`-Header über die mitgelieferte `public/.htaccess` an PHP weiter.
- Erlaubte Rücksprung-Adressen: `NOTES_MCP_REDIRECT_DOMAINS` in `/etc/notes/notes.env` (Standard: claude.ai, claude.com, localhost). Fehlt die Zeile, gilt der Standard.

Prüfen nach dem Update:

```bash
curl -s https://notes.sep-7.de/.well-known/oauth-authorization-server | head -c 300
curl -s -o /dev/null -w "%{http_code}\n" -X POST https://notes.sep-7.de/mcp
```

Die erste Zeile zeigt JSON mit `authorization_endpoint`, die zweite `401` (ohne Anmeldung richtig so).

## PHP nach dem Update neu laden (einmalig nachziehen)

Seit Step 15 lädt `notes-update` am Ende PHP-FPM neu (`systemctl reload php8.4-fpm`), damit der PHP-Zwischenspeicher (OPcache) keinen alten Code weiterlaufen lässt. Das Update-Programm in `/usr/local/bin` wird absichtlich nicht automatisch aus dem Repository erneuert – einmalig von Hand:

```bash
sudo install -m 755 -o root -g root /var/www/notes/deploy/bin/notes-update /usr/local/bin/notes-update
```

```bash
sudo systemctl reload php8.4-fpm
```

(`install-server.sh` erneut auszuführen erledigt das ebenfalls.)

## Mikrofon für Sprachbefehle

Die Sprachbefehle brauchen das Mikrofon im Browser. Der vHost erlaubt es mit `Permissions-Policy: … microphone=(self) …`. Installationen vor Step 11 hatten `microphone=()` (gesperrt); das Update ändert den vHost bewusst nicht. Einmalig auf dem Server:

```bash
sudo sed -i 's/microphone=()/microphone=(self)/' /etc/apache2/sites-available/notes*.conf
```

```bash
sudo apache2ctl configtest && sudo systemctl reload apache2
```

(`install-server.sh` erneut auszuführen erledigt das ebenfalls.)

## Übersicht und PDF-Vorschau (Einbetten erlauben)

Die „Übersicht“ zeigt Notes-Seiten in Feldern (iframes), die PDF-Vorschau bettet PDFs ein. Installationen vor Step 56 senden `X-Frame-Options: DENY` – dann bleiben die Felder leer. `SAMEORIGIN` erlaubt das Einbetten nur durch Notes selbst. Einmalig auf dem Server:

```bash
sudo sed -i 's/X-Frame-Options "DENY"/X-Frame-Options "SAMEORIGIN"/' /etc/apache2/sites-available/notes*.conf
```

```bash
sudo apache2ctl configtest && sudo systemctl reload apache2
```

(`install-server.sh` erneut auszuführen erledigt das ebenfalls.)

## Updates

**Per Button:** Menü _System_ → _Jetzt aktualisieren_ (nur für Admins, mit erneuter Passwortabfrage).

**Per Hand:**

```bash
sudo notes-update
```

Ablauf: Wartungsmodus → `git reset --hard origin/main` → `composer install` → `npm ci && npm run build` → Migrationen → Caches → PHP-FPM neu laden, Queue neu starten → Wartungsmodus aus. Das Log steht danach in der Admin-Seite und in `/var/lib/notes/status/update.log`.

Schlägt ein Schritt fehl, wird der Wartungsmodus trotzdem beendet und der Status auf „fehlgeschlagen“ gesetzt. Dann den Fehler in `main` beheben und das Update erneut auslösen.

### Wie der Button sicher bleibt

Die Web-App läuft als `notes` und kann **keine** Befehle ausführen. Sie legt nur eine Datei `/var/lib/notes/requests/update.request` ab. Die systemd-Path-Unit `notes-tasks.path` startet daraufhin `/usr/local/bin/notes-run-tasks` als root. Dieses Programm kennt nur die Aufträge `update` und – für den Addon-Store – `addon-install.<id>.<name>`/`addon-uninstall.<id>` (ruft `notes-update install <id> <name>` bzw. `notes-update uninstall <id>` auf: klont `https://github.com/SEP777/notes_addon_<name>` nach `addons/<id>` bzw. löscht `addons/<id>`, danach das normale Update; beide Werte werden dort erneut geprüft). Alles andere wird ignoriert.

Die root-Programme in `/usr/local/bin` werden bewusst **nicht** automatisch aus dem Repository erneuert. Nur ein erneuter Lauf von `install-server.sh` aktualisiert sie. So führt root nie Dateien aus, die die Web-App verändert haben könnte.

## Wo liegt was

| Was                         | Wo                                                                              |
| --------------------------- | ------------------------------------------------------------------------------- |
| Code                        | `/var/www/notes`                                                                |
| Konfiguration               | `/etc/notes/notes.env` (verlinkt als `.env`)                                    |
| Update-Status, Version, Log | `/var/lib/notes/status/`                                                        |
| Backups (14 Tage)           | `/var/backups/notes/` (Datenbank-Dump und `files-*.tar.gz` für spätere Anhänge) |
| Anhänge (später)            | `/var/www/notes/storage/app/private/`                                           |
| Laravel-Logs                | `/var/www/notes/storage/logs/`                                                  |
| Apache-Logs                 | `/var/log/apache2/notes-*.log`                                                  |

```bash
systemctl status notes-queue notes-tasks.path
journalctl -u notes-tasks.service -n 50
```

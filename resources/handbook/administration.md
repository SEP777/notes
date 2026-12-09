# Administration

Dieses Kapitel sehen nur Admins.

## Updates per Knopfdruck

Unter **System** (Seitenleiste) siehst du die installierte Version. Mit **Jetzt aktualisieren** holt der Server den aktuellen Stand von `main` aus GitHub, baut das Frontend neu und migriert die Datenbank. Notes ist dabei kurz im Wartungsmodus, meist unter einer Minute. Notizen bleiben erhalten.

Während das Update läuft, aktualisiert sich die Seite von selbst und zeigt einen **Fortschrittsbalken** mit dem aktuellen Schritt (z. B. „Schritt 6 von 11: Frontend bauen“). Wer Notes in dieser Zeit öffnet oder darin weiterklickt – auch auf anderen Geräten –, sieht statt einer Fehlermeldung die Seite **„Notes wird gerade aktualisiert“** mit demselben Balken; sie lädt nach dem Update von selbst neu. Danach stehen Status und Protokoll darunter. Schlägt ein Schritt fehl, wird der Wartungsmodus trotzdem beendet und der Status zeigt „fehlgeschlagen“.

Am Ende lädt das Update PHP neu, damit sofort der neue Code läuft. Wirkt eine neue Funktion nach dem Update trotzdem wie die alte, prüfe unter **System**, ob die angezeigte Version die neueste ist, und lade PHP auf dem Server einmal von Hand neu: `sudo systemctl reload php8.4-fpm`.

Die Seite fragt beim Öffnen dein Passwort erneut ab.

## Benutzer verwalten

Unter **System → Benutzer** (oder in der Befehlspalette „Benutzer verwalten“) siehst du alle Konten als Liste: Name, E-Mail, ob sie bestätigt ist, Admin, wann das Konto angelegt wurde, wann es zuletzt aktiv war und wie viele Notizen es hat. Notizinhalte siehst du hier nicht. Das Suchfeld filtert nach Name oder E-Mail. Die Seite fragt beim Öffnen dein Passwort erneut ab.

Über das Menü **⋮** an einem Konto:

- **E-Mail als bestätigt markieren** – wenn die Bestätigungs-Mail nicht ankommt.
- **Mail zum Passwort-Zurücksetzen** – schickt dem Konto den üblichen Link zum Zurücksetzen. Dein Admin-Konto sieht das Passwort nie.
- **Eigene Typen sperren** bzw. **Eigene Typen erlauben** – ob das Konto eigene Notiz-Typen anlegen und ändern darf (Standard: erlaubt). Gesperrt bleiben vorhandene Typen an ihren Notizen, lassen sich aber nicht mehr ändern oder neu vergeben.
- **Zum Admin machen** bzw. **Admin-Rechte entziehen** – dir selbst kannst du sie nicht entziehen, und der letzte Admin bleibt immer Admin.
- **Konto löschen …** – nach einer Rückfrage wird das Konto mit allen Notizen, Ordnern, Pinwänden und Dateien endgültig gelöscht. Dein eigenes Konto und den letzten Admin kannst du hier nicht löschen (dein eigenes löschst du unter **Einstellungen → Profil**).

Jede dieser Aktionen steht im Log – nur mit Konto-Nummern, ohne Passwörter oder Notizinhalte.

## Notiz-Typen

Unter **System → Notiz-Typen** (oder in der Befehlspalette „Notiz-Typen verwalten“) verwaltest du Typen für alle Konten. Die Seite fragt beim Öffnen dein Passwort erneut ab.

### Systemtypen

Mit **Neuer Systemtyp** legst du einen Typ mit Name und Feldern an – genauso wie eigene Typen (siehe **Notizen** → „Eigene Typen“), z. B. „Kunde“ mit Kundennummer und Ansprechpartner. Ein neuer Systemtyp gilt zuerst für alle Konten. Über das Personen-Symbol (**Freigabe**) legst du fest, wer ihn neuen Notizen geben darf:

- **Alle Konten** – auch Konten, die später dazukommen.
- **Nur ausgewählte Konten** – du kreuzt die Konten in der Liste an (mit Suchfeld).
- **Niemand** – zum Beispiel, um einen Typ auslaufen zu lassen.

Notizen, die einen Systemtyp schon haben, behalten ihn immer und bleiben bearbeitbar; die Freigabe regelt nur, wer ihn neu vergeben kann. Wer einen Typ nutzen darf, sehen die anderen Konten nicht. Änderst du die Felder, gilt das für alle Konten; entfernte Felder verschwinden aus den Notizen beim nächsten Speichern. Löschst du einen Systemtyp, behalten seine Notizen – in allen Konten – ihren Text, verlieren aber Typ und Eigenschaften. Höchstens 50 Systemtypen.

### Felder ergänzen

Unter **Felder ergänzen** siehst du die eingebauten Typen (Person, Termin, Aufgabe, Projekt, E-Mail und Typen aus Erweiterungen) mit ihren Feldern. Feste Felder (Schloss-Symbol) und Felder aus Erweiterungen (Puzzle-Symbol) lassen sich nicht ändern oder entfernen. Mit **Zusatzfelder** ergänzt du eigene Felder, z. B. „Spitzname“ bei Personen – sie gelten für alle Konten und stehen unter den festen Feldern. Zusatzfelder kannst du umbenennen (die Werte bleiben), umsortieren und wieder entfernen.

Jede Änderung an Typen steht im Log – nur mit Nummern, ohne Notizinhalte.

## E-Mail und Newsletter

Unter **System** → **E-Mail & Newsletter** (fragt nach deinem Passwort):

- **E-Mails verschicken** – aus, und Notes verschickt gar keine Mails mehr, auch keine Links zum Zurücksetzen des Passworts.
- **Bestätigungs-Mail bei neuen Konten** – aus, und neue Konten gelten sofort als bestätigt.
- **Newsletter jede Woche von selbst** – montags um 9 Uhr geht der Newsletter raus, aber nur, wenn es seit dem letzten etwas Neues gibt.

Der **Update-Newsletter** listet alle Neuerungen seit dem letzten Versand. Die Liste pflegt sich selbst: sie stammt aus den abgehakten Schritten der Roadmap. **Vorschau** zeigt die Mail, **Test senden** schickt sie an bis zu fünf Adressen (zählt nicht als Versand), **Jetzt verschicken** sendet sie von Hand. Neuerungen, die nur den Admin-Bereich betreffen, stehen in einem eigenen Abschnitt **Nur für Admins** und gehen nur an Admin-Konten – in der Liste sind sie mit „nur Admins“ markiert. Wer nur Admin-Neuerungen bekäme, bekommt keine Mail. Er geht nur an bestätigte Konten, die ihn nicht abbestellt haben – unter **Wer ihn bekommt** siehst und änderst du das pro Konto.

## Admin-Rechte und Registrierung

Das erste Konto wird automatisch Admin, danach ist die Registrierung geschlossen.

Unter **System** → **Registrierung** schaltest du mit **Neue Konten erlauben** die Registrierung ein oder aus. Ist sie aus, zeigen Start- und Anmeldeseite keinen Link „Registrieren“ mehr, und die Registrierungsseite ist gesperrt. Bestehende Konten bleiben davon unberührt.

### Demo für Gäste

**System** → **Registrierung** → **Demo für Gäste** zeigt auf der Startseite den Knopf **Demo ausprobieren**. Jeder Gast bekommt damit ein eigenes Konto mit Beispieldaten und der geführten Tour – alles funktioniert wie echt, nur gesperrt ist, was über das Konto hinausreicht: Claude verbinden, Geräte und Kalender-Abo, Name, E-Mail, Passwort, Zwei-Faktor und Konto löschen.

- Demo-Konten werden nach **24 Stunden** samt Dateien gelöscht (stündlich, `notes:prune-demo`), höchstens 100 laufen gleichzeitig, pro Adresse 5 Starts in 10 Minuten.
- Sie zählen nicht als Konten: Sie erscheinen nicht unter **Benutzer**, werden nie Admin, und das erste echte Konto wird weiterhin Admin.

Auf dem Server (falls du dich nicht mehr anmelden kannst; sonst geht beides unter **System → Benutzer**):

- weiteres Konto zum Admin machen: `sudo -u notes php8.4 /var/www/notes/artisan notes:make-admin mail@beispiel.de`
- E-Mail von Hand bestätigen (wenn keine Mail ankommt): `sudo -u notes php8.4 /var/www/notes/artisan notes:verify-email mail@beispiel.de`

Kann Notes eine E-Mail nicht senden (Mailserver nicht erreichbar, falsches Passwort), bricht nichts ab: Die Registrierung wird trotzdem abgeschlossen, und die Seite sagt „Die Bestätigungs-Mail konnte gerade nicht gesendet werden“ bzw. beim Passwort-Zurücksetzen „Die E-Mail konnte gerade nicht gesendet werden“. Der genaue Fehler steht im Log (`storage/logs`). Dann die `MAIL_`-Werte in `/etc/notes/notes.env` prüfen und danach `sudo -u notes php8.4 /var/www/notes/artisan config:cache` ausführen.

Öffnet jemand den Bestätigungslink in einem Browser, in dem noch ein anderes Konto angemeldet ist (z. B. das Admin-Konto), meldet Notes dieses ab und bittet um die Anmeldung mit dem richtigen Konto; danach ist die E-Mail bestätigt. Ein abgelaufener Link führt zur Bitte, einen neuen anzufordern.

## Erweiterungen (Addons)

Addons bringen zusätzliche Funktionen. Jedes liegt auf dem Server in einem eigenen Ordner unter `addons/` (mit einer Datei `addon.json`). Unter **System → Erweiterungen (Addons)** siehst du alle gefundenen Addons mit Version, Beschreibung und den Rechten, die sie angeben.

- **Einschalten:** Häkchen setzen. Notes legt dabei die Tabellen des Addons an. Addons laufen mit allen Rechten der App – schalte nur ein, was aus einer sicheren Quelle stammt.
- **Ausschalten:** Das Addon ist sofort für alle aus; seine Daten bleiben stehen und sind beim erneuten Einschalten wieder da.
- **Fehler:** Ein Addon mit fehlerhafter `addon.json` oder einer zu neuen Schnittstelle (z. B. „braucht ^2.0“) wird rot angezeigt und lässt sich nicht einschalten.
- **Wer es nutzt:** Die meisten Addons schaltet danach jeder Nutzer unter **Einstellungen → Erweiterungen** für sich ein. Addons mit „Gilt für alle Nutzer“ sind gleich für alle aktiv.
- **Freigabe …** (Knopf neben jedem Addon, das schon einmal eingeschaltet war): Hier legst du fest,
    - wer es nutzen darf: **Alle Konten** oder **Nur ausgewählte Konten** (Liste mit Filter). Alle anderen sehen das Addon nirgends – weder in den Einstellungen noch in Seitenleiste, Befehlspalette, Anleitung, Export/Import oder bei den Claude-Werkzeugen.
    - ob es **erzwungen** ist (nur bei Addons, die Nutzer selbst einschalten): Für die freigegebenen Konten ist es dann immer an, sie können es nicht ausschalten.
    - ob eines seiner Themes **festgelegt** ist (nur bei Addons mit Themes, solange das Addon eingeschaltet ist): Die freigegebenen Konten haben dann fest dieses Theme und sehen es unter Darstellung als gesperrt. Legen mehrere Addons ein Theme fest, gilt das des Addons, das alphabetisch zuerst kommt.
      Unter dem Addon steht kurz, was gerade gilt (z. B. „Freigabe: Nur 2 ausgewählte Konten · erzwungen“). Wer ein Addon-Theme eingestellt hat, das er nicht mehr nutzen darf, bekommt wieder „Standard“.

### Addon-Store

Unter **System → Erweiterungen → Addon-Store** stehen alle Addons, die es bei GitHub im Konto SEP777 gibt – erkannt am Repository-Namen, der mit `notes_addon_` beginnt (z. B. `notes_addon_statistics`). Name, Beschreibung, Version und die ID des Addons liest Notes aus der `addon.json` im Repository – die ID bestimmt den Ordner auf dem Server (`notes_addon_statistics` mit der ID `statistik` landet in `addons/statistik`). Oben die installierten, darunter die verfügbaren, jeweils mit letzter Änderung und Link zu GitHub. Addons ohne gültige `addon.json` oder mit einer zu neuen Schnittstelle stehen mit dem Grund da und lassen sich nicht installieren.

- **Installieren:** lädt das Addon auf den Server (Ordner `addons/<id>` nach der ID aus `addon.json`) und führt danach das normale Update aus – Notes ist dabei ein bis zwei Minuten im Wartungsmodus und kommt auf den neuesten Stand. Anschließend schaltest du das Addon unter **System → Erweiterungen** ein.
- **Deinstallieren** (mit Rückfrage): schaltet das Addon aus, löscht seinen Ordner und aktualisiert. Seine Daten bleiben in der Datenbank und sind nach einer neuen Installation wieder da.
- Es läuft immer nur ein Auftrag: Während ein Update oder ein anderes Addon in Arbeit ist, sind die Knöpfe gesperrt, die Seite aktualisiert sich von selbst. Danach steht oben das Ergebnis des letzten Server-Auftrags; ist er fehlgeschlagen, findest du die Details im Protokoll unter **System**.
- Passiert nach „Installation angefordert“ gar nichts, sind auf dem Server meist noch die alten Hilfsprogramme installiert – siehe `deploy/README.md` (Programme in `/usr/local/bin` erneuern).
- Die Liste kommt von GitHub und wird 10 Minuten zwischengespeichert; **Liste von GitHub neu laden** holt sie sofort. Ist GitHub nicht erreichbar, laufen installierte Addons ganz normal weiter.

### Addon von Hand installieren

Jedes Addon (auch ein Theme-Paket) ist ein eigenes Git-Repository. Notes selbst enthält keine Addons; der Ordner `addons/` gehört nicht zum Notes-Repository. Addons aus anderen Quellen (oder private Repositories) installierst du von Hand:

1. Auf dem Server als Nutzer `notes` in den Addon-Ordner klonen – der Ordnername muss der `id` aus `addon.json` entsprechen:
   `sudo -u notes git clone <Repository-Adresse> /var/www/notes/addons/<id>`
   (Für private Repositories braucht der Nutzer `notes` Lesezugriff, z. B. einen Deploy-Key.)
2. Unter **System** auf **Jetzt aktualisieren** tippen – das baut die Oberfläche mit den Seiten und dem CSS des Addons neu.
3. Danach das Addon unter **System → Erweiterungen** einschalten.

**Updates:** Jedes Update holt zuerst Notes und dann den neuesten Stand jedes Addon-Repositories (Schritt „Addons holen“, nur Vorspulen). Ist ein Addon-Repository nicht erreichbar, bleibt dieses Addon auf dem alten Stand und das Update läuft weiter; das Protokoll nennt es. **Entfernen:** im Addon-Store über **Deinstallieren**, sonst von Hand: Addon ausschalten, dann seinen Ordner löschen und aktualisieren. Eigene Composer-Pakete können Addons bisher nicht mitbringen.

## Claude-Connector auf dem Server

Der Connector (`/mcp`) braucht ein Schlüsselpaar, mit dem Notes die Zugänge signiert: `storage/oauth-private.key` und `storage/oauth-public.key`. Es entsteht beim ersten Update automatisch und bleibt bei allen weiteren Updates erhalten.

- Gehen die Schlüssel verloren oder werden neu erzeugt (`sudo -u notes php8.4 /var/www/notes/artisan passport:keys --force`), werden alle bestehenden Verbindungen ungültig. Jede Person muss Claude dann neu verbinden. Notizen sind davon nicht betroffen.
- Erlaubte Rücksprung-Adressen stehen in `NOTES_MCP_REDIRECT_DOMAINS` (Standard: `https://claude.ai,https://claude.com,http://localhost,http://127.0.0.1`).

## Backups

Jede Nacht um 3:45 Uhr sichert der Server die Datenbank nach `/var/backups/notes/`. Backups werden 14 Tage aufbewahrt.

Mehr zur Installation steht in `deploy/README.md` im Repository.

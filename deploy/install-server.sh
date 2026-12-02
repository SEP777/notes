#!/usr/bin/env bash
# Notes – Server-Installation (Ubuntu 24.04, neben FinSight, Hexaria und BuildLog).
#
# Idempotent: kann beliebig oft laufen. Fasst FinSight und andere Seiten nicht an.
# Voraussetzungen (von FinSight schon vorhanden): Apache 2.4, PHP 8.4 (FPM, ondrej-PPA),
# PostgreSQL 16, certbot mit Apache-Plugin, Composer.
#
# Aufruf (als root) – die Datei reicht allein, der Rest kommt aus dem Repository:
#   sudo bash install-server.sh
#
# Optionen über Umgebungsvariablen:
#   DOMAIN=notes.sep-7.de  REPO=git@github.com:SEP777/notes.git  BRANCH=main
set -Eeuo pipefail

DOMAIN=${DOMAIN:-notes.sep-7.de}
REPO=${REPO:-git@github.com:SEP777/notes.git}
BRANCH=${BRANCH:-main}

APP_USER=notes
APP_HOME=/home/$APP_USER
APP_DIR=/var/www/notes
ENV_DIR=/etc/notes
ENV_FILE=$ENV_DIR/notes.env
STATE=/var/lib/notes
PHP=php8.4

say()  { printf '\n\033[1;34m== %s\033[0m\n' "$*"; }
warn() { printf '\033[1;33m!! %s\033[0m\n' "$*"; }
die()  { printf '\033[1;31m!! %s\033[0m\n' "$*"; exit 1; }
as_app() { runuser -u "$APP_USER" -- bash -c "export HOME=$APP_HOME PATH=$APP_HOME/.local/bin:\$PATH; export NVM_DIR=$APP_HOME/.nvm; [ -s \$NVM_DIR/nvm.sh ] && . \$NVM_DIR/nvm.sh >/dev/null; $1"; }

[ "$(id -u)" -eq 0 ] || die "Bitte als root ausführen (sudo bash $0)."
command -v apache2 >/dev/null || die "Apache fehlt."
command -v $PHP >/dev/null || die "$PHP fehlt."
command -v psql >/dev/null || die "PostgreSQL fehlt."
command -v certbot >/dev/null || die "certbot fehlt."

# Templates and helper scripts are taken from deploy/ of the checkout in $APP_DIR,
# so this file can be copied to the server on its own.
SRC_DIR=$APP_DIR/deploy

# --------------------------------------------------------------------------
say "Pakete"
# On this server FinSight already installed everything; only touch apt when a
# package is really missing. apt runs visibly, never asks (keeps existing
# config files) and waits at most 5 minutes for a lock (e.g. unattended-upgrades).
PACKAGES="git unzip curl acl $PHP-cli $PHP-fpm $PHP-pgsql $PHP-mbstring $PHP-xml $PHP-curl $PHP-zip $PHP-bcmath $PHP-intl $PHP-gd"
MISSING=""
for pkg in $PACKAGES; do
    dpkg-query -W -f='${Status}' "$pkg" 2>/dev/null | grep -q "install ok installed" || MISSING="$MISSING $pkg"
done
if [ -z "$MISSING" ]; then
    echo "Alle Pakete sind schon installiert."
else
    echo "Fehlt:$MISSING"
    APT_OPTS=(-o DPkg::Lock::Timeout=300 -o Dpkg::Options::=--force-confdef -o Dpkg::Options::=--force-confold)
    # A changed label (e.g. the PHP PPA marked "deprecated") must not stop the install.
    apt-get "${APT_OPTS[@]}" update --allow-releaseinfo-change-label
    # shellcheck disable=SC2086
    DEBIAN_FRONTEND=noninteractive apt-get "${APT_OPTS[@]}" install -y --no-upgrade $MISSING
fi

if ! command -v composer >/dev/null; then
    say "Composer installieren"
    curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
    $PHP /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer --quiet
    rm -f /tmp/composer-setup.php
fi

# --------------------------------------------------------------------------
say "Systemnutzer $APP_USER"
if ! id "$APP_USER" >/dev/null 2>&1; then
    useradd --system --create-home --home-dir "$APP_HOME" --shell /bin/bash "$APP_USER"
fi
# "php" for the app user always means PHP 8.4 (the Vite Wayfinder plugin calls "php artisan").
install -d -o "$APP_USER" -g "$APP_USER" "$APP_HOME/.local/bin"
ln -sf "/usr/bin/$PHP" "$APP_HOME/.local/bin/php"
chown -h "$APP_USER:$APP_USER" "$APP_HOME/.local/bin/php"

if [ ! -s "$APP_HOME/.nvm/nvm.sh" ]; then
    say "Node (nvm, LTS) für $APP_USER"
    as_app 'curl -fsSL https://raw.githubusercontent.com/nvm-sh/nvm/v0.40.3/install.sh | bash >/dev/null'
    as_app 'nvm install --lts >/dev/null && nvm alias default "lts/*" >/dev/null'
fi

# --------------------------------------------------------------------------
say "Deploy-Key für GitHub"
install -d -m 700 -o "$APP_USER" -g "$APP_USER" "$APP_HOME/.ssh"
if [ ! -f "$APP_HOME/.ssh/id_ed25519" ]; then
    as_app "ssh-keygen -t ed25519 -N '' -C 'notes-deploy@$(hostname)' -f $APP_HOME/.ssh/id_ed25519 >/dev/null"
fi
as_app "ssh-keyscan -t ed25519 github.com >> $APP_HOME/.ssh/known_hosts 2>/dev/null; sort -u -o $APP_HOME/.ssh/known_hosts $APP_HOME/.ssh/known_hosts"

if ! as_app "git ls-remote '$REPO' >/dev/null 2>&1"; then
    echo
    warn "Der Server kann das Repository noch nicht lesen."
    echo "Lege diesen Schlüssel auf GitHub als Deploy-Key an (nur Lesen):"
    echo "  Repository → Settings → Deploy keys → Add deploy key"
    echo
    cat "$APP_HOME/.ssh/id_ed25519.pub"
    echo
    echo "Danach dieses Skript einfach erneut starten."
    exit 2
fi

# --------------------------------------------------------------------------
say "Code nach $APP_DIR"
if [ ! -d "$APP_DIR/.git" ]; then
    install -d -o "$APP_USER" -g "$APP_USER" "$APP_DIR"
    as_app "git clone --branch '$BRANCH' '$REPO' '$APP_DIR'"
fi
chown -R "$APP_USER:$APP_USER" "$APP_DIR"

# --------------------------------------------------------------------------
say "Datenbank"
DB_PASSWORD=""
if [ -f "$ENV_FILE" ]; then
    DB_PASSWORD=$(grep -E '^DB_PASSWORD=' "$ENV_FILE" | cut -d= -f2- || true)
fi
if ! runuser -u postgres -- psql -tAc "SELECT 1 FROM pg_roles WHERE rolname='$APP_USER'" | grep -q 1; then
    DB_PASSWORD=$(openssl rand -hex 24)
    runuser -u postgres -- psql -q -c "CREATE ROLE $APP_USER LOGIN PASSWORD '$DB_PASSWORD'"
elif [ -z "$DB_PASSWORD" ]; then
    DB_PASSWORD=$(openssl rand -hex 24)
    runuser -u postgres -- psql -q -c "ALTER ROLE $APP_USER PASSWORD '$DB_PASSWORD'"
fi
if ! runuser -u postgres -- psql -tAc "SELECT 1 FROM pg_database WHERE datname='$APP_USER'" | grep -q 1; then
    runuser -u postgres -- createdb -O "$APP_USER" "$APP_USER"
fi

# --------------------------------------------------------------------------
say "Konfiguration $ENV_FILE"
install -d -m 750 -o root -g "$APP_USER" "$ENV_DIR"
if [ ! -f "$ENV_FILE" ]; then
    MAIL_BLOCK="MAIL_MAILER=log"
    if [ -f /etc/finsight/finsight.env ]; then
        read -r -p "Mail-Einstellungen (SMTP) von FinSight übernehmen? [J/n] " answer || answer=""
        if [[ ! "$answer" =~ ^[nN] ]]; then
            MAIL_BLOCK=$(grep -E '^MAIL_' /etc/finsight/finsight.env | grep -v '^MAIL_FROM_NAME=' || true)
        fi
    fi
    [ "$MAIL_BLOCK" = "MAIL_MAILER=log" ] && warn "Ohne Mail kommen keine Bestätigungs-Mails an. Nutzer dann mit 'php8.4 artisan notes:verify-email <mail>' freischalten."

    cat > "$ENV_FILE" <<ENV
APP_NAME=Notes
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://$DOMAIN
APP_LOCALE=de
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=de_DE
APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=$APP_USER
DB_USERNAME=$APP_USER
DB_PASSWORD=$DB_PASSWORD

SESSION_DRIVER=database
SESSION_LIFETIME=720
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax

CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
BROADCAST_CONNECTION=log

$MAIL_BLOCK
MAIL_FROM_NAME=Notes

VITE_APP_NAME=Notes

NOTES_TASKS_DIR=$STATE
# Claude connector: who may receive OAuth codes (comma separated)
NOTES_MCP_REDIRECT_DOMAINS=https://claude.ai,https://claude.com,http://localhost,http://127.0.0.1
ENV
fi
chown root:"$APP_USER" "$ENV_FILE"
chmod 640 "$ENV_FILE"
ln -sfn "$ENV_FILE" "$APP_DIR/.env"
chown -h "$APP_USER:$APP_USER" "$APP_DIR/.env"

# --------------------------------------------------------------------------
say "Verzeichnisse für Update-Aufträge und Backups"
install -d -m 755 -o root -g root "$STATE"
install -d -m 770 -o "$APP_USER" -g "$APP_USER" "$STATE/requests"
install -d -m 755 -o root -g root "$STATE/status"
install -d -m 700 -o root -g root /var/backups/notes
# Spätere Anhänge (storage/app/private) gehören dem App-Nutzer.
install -d -m 750 -o "$APP_USER" -g "$APP_USER" "$APP_DIR/storage/app/private"

# --------------------------------------------------------------------------
say "Root-Hilfsprogramme nach /usr/local/bin"
install -m 755 -o root -g root "$SRC_DIR/bin/notes-update" /usr/local/bin/notes-update
install -m 755 -o root -g root "$SRC_DIR/bin/notes-run-tasks" /usr/local/bin/notes-run-tasks
install -m 755 -o root -g root "$SRC_DIR/bin/notes-backup" /usr/local/bin/notes-backup

# --------------------------------------------------------------------------
say "Erster Build"
as_app "cd $APP_DIR && php8.4 \"\$(command -v composer)\" install --no-dev --no-interaction --prefer-dist --optimize-autoloader"
if ! grep -qE '^APP_KEY=base64:' "$ENV_FILE"; then
    KEY=$(as_app "cd $APP_DIR && php8.4 artisan key:generate --show")
    sed -i "s|^APP_KEY=.*|APP_KEY=$KEY|" "$ENV_FILE"
fi
as_app "cd $APP_DIR && npm ci --no-audit --no-fund && npm run build"
as_app "cd $APP_DIR && php8.4 artisan migrate --force && php8.4 artisan storage:link >/dev/null 2>&1 || true"
# Claude connector (OAuth): key pair for signing access tokens. The first
# migration creates it as well; existing keys are never replaced.
as_app "cd $APP_DIR && { [ -f storage/oauth-private.key ] || php8.4 artisan passport:keys; }"
chmod 600 "$APP_DIR/storage/oauth-private.key"
chmod 640 "$APP_DIR/storage/oauth-public.key"
as_app "cd $APP_DIR && php8.4 artisan optimize"

# --------------------------------------------------------------------------
say "PHP-FPM-Pool"
install -m 644 "$SRC_DIR/php-fpm/notes.conf" /etc/php/8.4/fpm/pool.d/notes.conf
systemctl reload $PHP-fpm

# --------------------------------------------------------------------------
say "Apache"
a2enmod -q proxy proxy_fcgi rewrite headers ssl setenvif >/dev/null
VHOST=/etc/apache2/sites-available/notes.conf
if [ ! -f /etc/apache2/sites-available/notes-le-ssl.conf ]; then
    sed -e "s/__DOMAIN__/$DOMAIN/g" "$SRC_DIR/apache/notes.conf" > "$VHOST"
    a2ensite -q notes >/dev/null
fi
# Sprachbefehle brauchen das Mikrofon (ältere Installationen hatten es gesperrt).
sed -i 's/microphone=()/microphone=(self)/' /etc/apache2/sites-available/notes*.conf
# Nebeneinander und PDF-Vorschau betten eigene Seiten ein.
sed -i 's/X-Frame-Options "DENY"/X-Frame-Options "SAMEORIGIN"/' /etc/apache2/sites-available/notes*.conf
apache2ctl configtest
systemctl reload apache2

# --------------------------------------------------------------------------
say "systemd-Dienste"
for unit in notes-queue.service notes-scheduler.service notes-scheduler.timer \
            notes-tasks.path notes-tasks.service notes-backup.service notes-backup.timer; do
    install -m 644 "$SRC_DIR/systemd/$unit" "/etc/systemd/system/$unit"
done
systemctl daemon-reload
systemctl enable --now notes-queue.service notes-scheduler.timer notes-tasks.path notes-backup.timer
systemctl restart notes-queue.service

# --------------------------------------------------------------------------
say "HTTPS-Zertifikat für $DOMAIN"
SERVER_IP=$(curl -fsS4 https://api.ipify.org || true)
DNS_IP=$(getent ahostsv4 "$DOMAIN" | awk 'NR==1{print $1}' || true)
if [ -f /etc/apache2/sites-available/notes-le-ssl.conf ]; then
    echo "Zertifikat ist schon eingerichtet."
elif [ -n "$SERVER_IP" ] && [ "$SERVER_IP" != "$DNS_IP" ]; then
    warn "$DOMAIN zeigt noch nicht auf diesen Server ($DNS_IP statt $SERVER_IP)."
    echo "Lege bei IONOS einen A-Record 'notes' -> $SERVER_IP an und starte das Skript danach erneut."
else
    certbot --apache -d "$DOMAIN" --redirect --non-interactive --agree-tos --keep-until-expiring
fi

# Mark the installed version for the admin page.
COMMIT=$(as_app "cd $APP_DIR && git rev-parse HEAD")
SUBJECT=$(as_app "cd $APP_DIR && git log -1 --pretty=%s" | sed 's/"/\\"/g')
DATE=$(as_app "cd $APP_DIR && git log -1 --pretty=%cI")
printf '{"commit":"%s","subject":"%s","date":"%s","branch":"%s"}\n' "$COMMIT" "$SUBJECT" "$DATE" "$BRANCH" > "$STATE/status/version.json"
chmod 644 "$STATE/status/version.json"

say "Fertig"
cat <<DONE
Notes läuft unter https://$DOMAIN

Nächste Schritte:
  1. Auf https://$DOMAIN registrieren. Das erste Konto wird Admin,
     danach ist die Registrierung geschlossen (öffnen unter "System").
  2. Falls keine Mail ankommt, E-Mail von Hand bestätigen:
       sudo -u $APP_USER php8.4 $APP_DIR/artisan notes:verify-email deine@mail.de
  3. Updates ab jetzt über "System" -> "Jetzt aktualisieren" (holt origin/$BRANCH)
     oder von Hand:  sudo notes-update
  4. Claude verbinden: in Notes Einstellungen -> "Claude verbinden",
     Connector-Adresse https://$DOMAIN/mcp in claude.ai eintragen.

Dienste:  systemctl status notes-queue notes-tasks.path
Logs:     $APP_DIR/storage/logs/  ·  /var/log/apache2/notes-*.log  ·  $STATE/status/update.log
DONE

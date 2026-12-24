#!/usr/bin/env bash
# One-time setup of fleet.cyberlab.co.nz on the shared Contabo server.
# Run as root. Touches only Fleet's user, database, pool, units and nginx site.
# Does not edit other vhosts, the default php, Redis config, or the firewall.
set -euo pipefail

DOMAIN=fleet.cyberlab.co.nz
BASE=/var/www/fleet
SRC="$(cd "$(dirname "$0")" && pwd)"
REDIS_PASSWORD="${REDIS_PASSWORD:-}"
: "${CERTBOT_EMAIL:?set CERTBOT_EMAIL}"
[ "$(id -u)" -eq 0 ] || { echo "run as root"; exit 1; }

echo "==> DNS check"
resolved="$(getent hosts "$DOMAIN" | awk '{print $1}' | head -n1 || true)"
[ -n "$resolved" ] || { echo "DNS for $DOMAIN is not set. Fix DNS first."; exit 1; }
[ ! -e "/etc/nginx/sites-available/$DOMAIN" ] || { echo "vhost already exists; refusing to overwrite"; exit 1; }

echo "==> Packages"
apt-get update -y --allow-releaseinfo-change
apt-get install -y postgresql-16 unzip curl certbot python3-certbot-nginx \
  php8.4-fpm php8.4-pgsql php8.4-redis php8.4-mbstring php8.4-xml php8.4-curl php8.4-zip \
  php8.4-bcmath php8.4-intl php8.4-gd
if ! command -v node >/dev/null 2>&1 || ! node -e 'process.exit(Number(process.versions.node.split(".")[0]) >= 22 ? 0 : 1)'; then
  echo "Node.js 22 or newer is required for the staff app."
  exit 1
fi

echo "==> Database"
DB_PASS="$(openssl rand -hex 24)"
sudo -u postgres psql -v ON_ERROR_STOP=1 <<SQL
DO \$\$
BEGIN
  IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'fleet') THEN
    CREATE ROLE fleet LOGIN PASSWORD '${DB_PASS}';
  END IF;
END
\$\$;
SELECT 'CREATE DATABASE fleet OWNER fleet'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'fleet')\gexec
SQL

echo "==> fleetdeploy user and folders"
id fleetdeploy >/dev/null 2>&1 || adduser --disabled-password --gecos "" fleetdeploy
install -d -o fleetdeploy -g fleetdeploy "$BASE"/{bin,incoming,releases,backups,shared}
install -d -o fleetdeploy -g fleetdeploy -m 775 \
  "$BASE"/shared/storage/{app/public,framework/cache/data,framework/sessions,framework/views,logs}
install -m 755 -o fleetdeploy -g fleetdeploy "$SRC/deploy.sh" "$BASE/bin/deploy.sh"
sudo -u fleetdeploy bash -c "echo '127.0.0.1:5432:fleet:fleet:${DB_PASS}' > ~/.pgpass && chmod 600 ~/.pgpass"
install -d -m 700 -o fleetdeploy -g fleetdeploy /home/fleetdeploy/.ssh
touch /home/fleetdeploy/.ssh/authorized_keys
chown fleetdeploy:fleetdeploy /home/fleetdeploy/.ssh/authorized_keys
chmod 600 /home/fleetdeploy/.ssh/authorized_keys

echo "==> .env (R2 and mail left blank for the owner)"
if [ ! -f "$BASE/shared/.env" ]; then
  APP_KEY="base64:$(openssl rand -base64 32)"
  cat > "$BASE/shared/.env" <<ENV
APP_NAME=Fleet
APP_ENV=production
APP_DEBUG=false
APP_KEY=${APP_KEY}
APP_URL=https://${DOMAIN}
STAFF_APP_URL=https://${DOMAIN}

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=fleet
DB_USERNAME=fleet
DB_PASSWORD=${DB_PASS}

REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=${REDIS_PASSWORD:-null}
REDIS_DB=7
REDIS_CACHE_DB=8
REDIS_PREFIX=fleet_
HORIZON_NAME=fleet
QUEUE_CONNECTION=redis
CACHE_STORE=redis
SESSION_DRIVER=redis
LOG_LEVEL=warning

FILESYSTEM_DISK=local
FILESYSTEM_FILES_DISK=r2
R2_ACCESS_KEY_ID=
R2_SECRET_ACCESS_KEY=
R2_DEFAULT_REGION=auto
R2_BUCKET=
R2_ENDPOINT=

MAIL_MAILER=log
MAIL_FROM_ADDRESS=fleet@${DOMAIN}
MAIL_FROM_NAME=Fleet
ENV
fi
chown fleetdeploy:fleetdeploy "$BASE/shared/.env"
chmod 600 "$BASE/shared/.env"

echo "==> PHP-FPM pool"
install -m 644 "$SRC/php-fpm-pool.conf" /etc/php/8.4/fpm/pool.d/fleet.conf
php-fpm8.4 -t
systemctl reload php8.4-fpm
cat > /etc/sudoers.d/fleetdeploy <<'SUDO'
fleetdeploy ALL=(root) NOPASSWD: /usr/bin/systemctl reload php8.4-fpm
fleetdeploy ALL=(root) NOPASSWD: /usr/bin/systemctl restart fleet-staff
fleetdeploy ALL=(root) NOPASSWD: /usr/bin/systemctl restart fleet-horizon
SUDO
chmod 440 /etc/sudoers.d/fleetdeploy
visudo -c

echo "==> nginx: temporary HTTP site, certificate, then the real site"
cat > "/etc/nginx/sites-available/$DOMAIN" <<NGX
server { listen 80; listen [::]:80; server_name $DOMAIN; root /var/www/html; }
NGX
ln -s "/etc/nginx/sites-available/$DOMAIN" "/etc/nginx/sites-enabled/$DOMAIN"
nginx -t && systemctl reload nginx
certbot certonly --nginx -d "$DOMAIN" -m "$CERTBOT_EMAIL" --agree-tos --non-interactive
install -m 644 "$SRC/nginx.conf" "/etc/nginx/sites-available/$DOMAIN"
if ! nginx -t; then
  echo "nginx -t failed; reverting this site to temporary HTTP so other sites stay up"
  cat > "/etc/nginx/sites-available/$DOMAIN" <<NGX
server { listen 80; listen [::]:80; server_name $DOMAIN; root /var/www/html; }
NGX
  nginx -t && systemctl reload nginx
  exit 1
fi
systemctl reload nginx

echo "==> Staff app, Horizon and scheduler"
install -m 644 "$SRC/staff.service" /etc/systemd/system/fleet-staff.service
install -m 644 "$SRC/horizon.service" /etc/systemd/system/fleet-horizon.service
systemctl daemon-reload
systemctl enable fleet-staff fleet-horizon
echo "* * * * * fleetdeploy cd $BASE/current/api && /usr/bin/php8.4 artisan schedule:run >> /dev/null 2>&1" > /etc/cron.d/fleet
chmod 644 /etc/cron.d/fleet

cat <<DONE

Setup complete. Remaining owner steps:
 1. Append the GitHub deploy public key to /home/fleetdeploy/.ssh/authorized_keys
 2. Fill R2 and mail settings in $BASE/shared/.env
 3. Add GitHub secrets: DEPLOY_HOST, DEPLOY_USER=fleetdeploy, DEPLOY_SSH_KEY, DEPLOY_KNOWN_HOSTS
 4. Set the repository variable DEPLOY_ENABLED to true
 5. Merge develop into main
DONE

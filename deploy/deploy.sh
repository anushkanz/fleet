#!/usr/bin/env bash
# Server-side deploy. Installed at /var/www/fleet/bin/deploy.sh.
# Usage: deploy.sh v1.2.3   (expects incoming/fleet-v1.2.3.tar.gz)
set -euo pipefail

VERSION="${1:?usage: deploy.sh <version>}"
[[ "$VERSION" =~ ^v[0-9]+\.[0-9]+\.[0-9]+$ ]] || { echo "bad version: $VERSION"; exit 1; }

BASE="${FLEET_ROOT:-/var/www/fleet}"
REL="$BASE/releases/$VERSION"
ARCHIVE="$BASE/incoming/fleet-$VERSION.tar.gz"
PHP_FPM_SERVICE="${PHP_FPM_SERVICE:-php8.4-fpm}"
STAFF_SERVICE="${STAFF_SERVICE:-fleet-staff}"
HORIZON_SERVICE="${HORIZON_SERVICE:-fleet-horizon}"
DB_NAME="${DB_NAME:-fleet}"
DB_USER="${DB_USER:-fleet}"
KEEP=5
PHP="${PHP_BIN:-php8.4}"
API_HEALTH="${API_HEALTH:-http://127.0.0.1:8000/api/v1/health}"
STAFF_HEALTH="${STAFF_HEALTH:-http://127.0.0.1:3000/sign-in}"
HEALTH_TRIES="${HEALTH_TRIES:-6}"
HEALTH_SLEEP="${HEALTH_SLEEP:-5}"

[ -f "$ARCHIVE" ] || { echo "missing $ARCHIVE"; exit 1; }
[ -f "$BASE/shared/.env" ] || { echo "missing $BASE/shared/.env"; exit 1; }

PREVIOUS="$(readlink "$BASE/current" 2>/dev/null || true)"

reload_units() {
  if command -v sudo >/dev/null 2>&1; then
    sudo -n systemctl reload "$PHP_FPM_SERVICE" || true
    sudo -n systemctl restart "$STAFF_SERVICE" || true
    sudo -n systemctl restart "$HORIZON_SERVICE" || true
  else
    systemctl reload "$PHP_FPM_SERVICE" || true
    systemctl restart "$STAFF_SERVICE" || true
    systemctl restart "$HORIZON_SERVICE" || true
  fi
}

echo "==> Unpack $VERSION"
rm -rf "$REL"
mkdir -p "$REL"
tar xzf "$ARCHIVE" -C "$REL"
ln -sfn "$BASE/shared/.env" "$REL/api/.env"
rm -rf "$REL/api/storage"
ln -sfn "$BASE/shared/storage" "$REL/api/storage"
cd "$REL/api"

echo "==> Backup database"
mkdir -p "$BASE/backups"
pg_dump -Fc -h 127.0.0.1 -U "$DB_USER" "$DB_NAME" > "$BASE/backups/pre-$VERSION.dump"

echo "==> Migrate"
"$PHP" artisan migrate --force

echo "==> Cache config and routes"
"$PHP" artisan optimize:clear
"$PHP" artisan config:cache
"$PHP" artisan route:cache
"$PHP" artisan fleet:scheduler-heartbeat

echo "==> Switch release"
ln -sfn "$REL" "$BASE/current.new"
python3 -c 'import os, sys; os.replace(sys.argv[1], sys.argv[2])' "$BASE/current.new" "$BASE/current"
reload_units
(cd "$BASE/current/api" && "$PHP" artisan horizon:terminate) || true

echo "==> Health check"
ok=0
for _ in $(seq 1 "$HEALTH_TRIES"); do
  if curl -fsS -m 10 "$API_HEALTH" >/dev/null && curl -fsS -m 10 "$STAFF_HEALTH" >/dev/null; then
    ok=1
    break
  fi
  sleep "$HEALTH_SLEEP"
done
if [ "$ok" -ne 1 ]; then
  echo "!! health check failed"
  if [ -n "$PREVIOUS" ] && [ -d "$PREVIOUS" ]; then
    echo "!! rolling back code to $PREVIOUS (migrations are not reverted; dump: $BASE/backups/pre-$VERSION.dump)"
    ln -sfn "$PREVIOUS" "$BASE/current.new"
    python3 -c 'import os, sys; os.replace(sys.argv[1], sys.argv[2])' "$BASE/current.new" "$BASE/current"
    reload_units
    (cd "$PREVIOUS/api" && "$PHP" artisan horizon:terminate) || true
  fi
  exit 1
fi

echo "==> Prune old releases, archives and backups (keep $KEEP)"
prune() {
  local keep="$1"
  shift
  local item
  local n=0
  for item in "$@"; do
    [ -e "$item" ] || continue
    n=$((n + 1))
    if [ "$n" -gt "$keep" ]; then
      rm -rf "$item"
    fi
  done
}
# Newest first.
prune "$KEEP" $(ls -1dt "$BASE"/releases/v* 2>/dev/null || true)
prune "$KEEP" $(ls -1t "$BASE"/incoming/*.tar.gz 2>/dev/null || true)
prune "$KEEP" $(ls -1t "$BASE"/backups/*.dump 2>/dev/null || true)

echo "==> Deployed $VERSION"

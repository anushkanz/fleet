#!/usr/bin/env bash
# Start the API and staff app for full-system tests, without Docker.
set -euo pipefail

root="$(cd "$(dirname "$0")/.." && pwd)"
run="$root/e2e/.run"
api_port="${E2E_API_PORT:-8120}"
app_port="${E2E_APP_PORT:-3120}"
db_name="${E2E_DB:-fleet_e2e}"
api_url="http://127.0.0.1:${api_port}"
app_url="http://127.0.0.1:${app_port}"

mkdir -p "$run"

stop_pid() {
  local file="$1"
  if [[ -f "$file" ]]; then
    local pid
    pid="$(cat "$file")"
    if kill -0 "$pid" 2>/dev/null; then
      kill "$pid" 2>/dev/null || true
      wait "$pid" 2>/dev/null || true
    fi
    rm -f "$file"
  fi
}

restore_env() {
  if [[ -f "$run/env.stashed" ]]; then
    mv "$run/api.env.bak" "$root/api/.env"
  elif [[ -f "$run/env.written" ]]; then
    rm -f "$root/api/.env"
  fi
  rm -f "$run/env.stashed" "$run/env.written"
}

cleanup() {
  stop_pid "$run/app.pid"
  stop_pid "$run/queue.pid"
  stop_pid "$run/scheduler.pid"
  stop_pid "$run/api.pid"
  restore_env
}

if [[ "${1:-}" == "--stop" ]]; then
  cleanup
  exit 0
fi

port_in_use() {
  local port="$1"
  if command -v lsof >/dev/null 2>&1; then
    lsof -nP -iTCP:"$port" -sTCP:LISTEN >/dev/null 2>&1
    return
  fi
  (echo >/dev/tcp/127.0.0.1/"$port") >/dev/null 2>&1
}

if port_in_use "$api_port"; then
  echo "Port ${api_port} is already in use." >&2
  exit 1
fi
if port_in_use "$app_port"; then
  echo "Port ${app_port} is already in use." >&2
  exit 1
fi

if [[ ! -d "$root/api/vendor" ]]; then
  (cd "$root/api" && composer install --no-interaction --prefer-dist --no-progress)
fi
if [[ ! -d "$root/admin/node_modules" ]]; then
  (cd "$root/admin" && pnpm install --frozen-lockfile)
fi

# Keep the developer's api/.env out of the run. The API server must see fleet_e2e.
if [[ -f "$root/api/.env" ]]; then
  cp "$root/api/.env" "$run/api.env.bak"
  touch "$run/env.stashed"
fi

if [[ ! -f "$run/app_key" ]]; then
  (cd "$root/api" && php artisan --no-ansi key:generate --show) >"$run/app_key"
fi
app_key="$(python3 -c 'import pathlib,re,sys; print(re.sub(r"\x1b\[[0-9;]*m", "", pathlib.Path(sys.argv[1]).read_text()).strip())' "$run/app_key")"

cat >"$root/api/.env" <<EOF
APP_NAME=Fleet
APP_ENV=local
APP_KEY=${app_key}
APP_DEBUG=true
APP_URL=${api_url}
STAFF_APP_URL=${app_url}
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=${db_name}
DB_USERNAME=${DB_USERNAME:-fleet}
DB_PASSWORD=${DB_PASSWORD:-fleet}
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis
CACHE_STORE=redis
REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
REDIS_DB=7
REDIS_CACHE_DB=8
REDIS_PREFIX=fleet_e2e_
MAIL_MAILER=log
FILESYSTEM_DISK=local
FILESYSTEM_FILES_DISK=local
EOF
touch "$run/env.written"
trap cleanup EXIT INT TERM

export APP_NAME=Fleet
export APP_ENV=local
export APP_KEY="$app_key"
export APP_DEBUG=true
export APP_URL="$api_url"
export STAFF_APP_URL="$app_url"
export DB_CONNECTION=pgsql
export DB_HOST=127.0.0.1
export DB_PORT=5432
export DB_DATABASE="$db_name"
export DB_USERNAME="${DB_USERNAME:-fleet}"
export DB_PASSWORD="${DB_PASSWORD:-fleet}"
export SESSION_DRIVER=redis
export QUEUE_CONNECTION=redis
export CACHE_STORE=redis
export REDIS_CLIENT=phpredis
export REDIS_HOST=127.0.0.1
export REDIS_PASSWORD=null
export REDIS_PORT=6379
export REDIS_DB=7
export REDIS_CACHE_DB=8
export REDIS_PREFIX=fleet_e2e_
export MAIL_MAILER=log
export MAIL_FROM_ADDRESS=fleet@example.test
export MAIL_FROM_NAME=Fleet
export FILESYSTEM_DISK=local
export FILESYSTEM_FILES_DISK=local
export API_BASE_URL="$api_url"
export E2E_API_URL="$api_url"
export E2E_APP_URL="$app_url"
export E2E_DB="$db_name"

if ! PGPASSWORD="$DB_PASSWORD" psql -h "$DB_HOST" -U "$DB_USERNAME" -d postgres -tc "SELECT 1 FROM pg_database WHERE datname='${db_name}'" | grep -q 1; then
  PGPASSWORD="$DB_PASSWORD" createdb -h "$DB_HOST" -U "$DB_USERNAME" -O "$DB_USERNAME" "$db_name"
fi

redis-cli -n 7 FLUSHDB >/dev/null
redis-cli -n 8 FLUSHDB >/dev/null

(
  cd "$root/api"
  php artisan --no-ansi migrate:fresh --seed --force --no-interaction
  php artisan --no-ansi fleet:scheduler-heartbeat
)

mkdir -p "$root/api/storage/logs"
: >"$root/api/storage/logs/laravel.log"

(
  cd "$root/api/public"
  php -S "127.0.0.1:${api_port}" ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
) >"$run/api.log" 2>&1 &
echo $! >"$run/api.pid"

(
  cd "$root/api"
  php artisan schedule:work
) >"$run/scheduler.log" 2>&1 &
echo $! >"$run/scheduler.pid"

(
  cd "$root/api"
  php artisan queue:work --tries=3 --no-interaction
) >"$run/queue.log" 2>&1 &
echo $! >"$run/queue.pid"

(
  cd "$root/admin/apps/admin"
  node ./scripts/copy-help.mjs
  API_BASE_URL="$api_url" pnpm exec next dev --hostname 127.0.0.1 --port "$app_port"
) >"$run/app.log" 2>&1 &
echo $! >"$run/app.pid"

ready=0
for _ in $(seq 1 60); do
  if curl -fsS "$api_url/api/v1/health" >/dev/null 2>&1 && curl -fsS "$app_url/sign-in" >/dev/null 2>&1; then
    ready=1
    break
  fi
  sleep 1
done

if [[ "$ready" != 1 ]]; then
  echo "The API or staff app did not become ready." >&2
  echo "--- api ---" >&2
  cat "$run/api.log" >&2 || true
  echo "--- app ---" >&2
  cat "$run/app.log" >&2 || true
  cleanup
  exit 1
fi

echo "API ${api_url}"
echo "Staff app ${app_url}"

if [[ "${1:-}" == "--keep" ]]; then
  trap - EXIT INT TERM
  exit 0
fi

wait

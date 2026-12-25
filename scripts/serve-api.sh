#!/usr/bin/env bash
# Start the local API on APP_PORT from api/.env. Default 8100.
set -euo pipefail

root="$(cd "$(dirname "$0")/.." && pwd)"
cd "$root/api"

port=8100
if [[ -f .env ]]; then
  value="$(grep -E '^APP_PORT=' .env | tail -n 1 | cut -d= -f2- | tr -d '"' | tr -d "'" || true)"
  if [[ -n "$value" ]]; then
    port="$value"
  fi
fi

exec php artisan serve --host=127.0.0.1 --port="$port"

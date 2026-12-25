#!/usr/bin/env bash
set -euo pipefail

root="$(cd "$(dirname "$0")/.." && pwd)"

if [[ -f "$root/api/composer.json" ]]; then
  (cd "$root/api" && composer audit --no-interaction)
fi

if [[ -f "$root/admin/package.json" ]]; then
  (cd "$root/admin" && pnpm audit)
fi

if [[ -f "$root/e2e/package.json" ]]; then
  (cd "$root/e2e" && pnpm audit)
fi

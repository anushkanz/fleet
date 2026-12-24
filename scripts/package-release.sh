#!/usr/bin/env bash
# Build the API and staff app, then write fleet-<version>.tar.gz.
set -euo pipefail

VERSION="${1:?usage: package-release.sh v1.2.3}"
[[ "$VERSION" =~ ^v[0-9]+\.[0-9]+\.[0-9]+$ ]] || { echo "bad version: $VERSION"; exit 1; }

root="$(cd "$(dirname "$0")/.." && pwd)"
stage="$(mktemp -d)"
trap 'rm -rf "$stage"' EXIT

(
  cd "$root/api"
  composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-progress
)

(
  cd "$root/admin"
  pnpm install --frozen-lockfile
  pnpm --filter @fleet/admin build
)

mkdir -p "$stage/api" "$stage/staff"
rsync -a --delete \
  --exclude '.env' --exclude '.env.*' --exclude 'storage' --exclude 'tests' --exclude 'node_modules' \
  "$root/api/" "$stage/api/"
mkdir -p "$stage/api/storage/app/public" \
  "$stage/api/storage/framework/cache/data" \
  "$stage/api/storage/framework/sessions" \
  "$stage/api/storage/framework/views" \
  "$stage/api/storage/logs"
cp "$root/api/.env.example" "$stage/api/.env.example"

standalone="$root/admin/apps/admin/.next/standalone"
mkdir -p "$stage/staff"
rsync -a "$standalone/" "$stage/staff/"
mkdir -p "$stage/staff/apps/admin/.next"
rsync -a "$root/admin/apps/admin/.next/static/" "$stage/staff/apps/admin/.next/static/"
if [[ -d "$root/admin/apps/admin/public" ]]; then
  rsync -a "$root/admin/apps/admin/public/" "$stage/staff/apps/admin/public/"
fi
if [[ -d "$root/admin/apps/admin/help-articles" ]]; then
  rsync -a "$root/admin/apps/admin/help-articles/" "$stage/staff/help-articles/"
  rsync -a "$root/admin/apps/admin/help-articles/" "$stage/staff/apps/admin/help-articles/"
fi

echo "$VERSION" >"$stage/VERSION"
tar czf "$root/fleet-${VERSION}.tar.gz" -C "$stage" .
echo "wrote $root/fleet-${VERSION}.tar.gz"

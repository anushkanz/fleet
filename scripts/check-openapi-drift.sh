#!/usr/bin/env bash
# Regenerate OpenAPI and the staff api-client and fail if committed files drift.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

php scripts/generate-openapi.php

(
  cd admin/packages/api-client
  pnpm run generate
)

if ! git diff --quiet -- docs/04-api/openapi.json admin/packages/api-client/src/generated; then
  echo "OpenAPI or api-client drift detected. Run:"
  echo "  php scripts/generate-openapi.php"
  echo "  (cd admin/packages/api-client && pnpm run generate)"
  echo "and commit the results."
  git --no-pager diff -- docs/04-api/openapi.json admin/packages/api-client/src/generated
  exit 1
fi

echo "OpenAPI and api-client are up to date."

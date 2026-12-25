#!/usr/bin/env bash
# Restore an encrypted backup. A system administrator runs this.
# Usage: bash scripts/restore-backup.sh fleet-YYYYMMDD-HHMMSS.tar.enc
set -euo pipefail

archive="${1:?usage: restore-backup.sh <archive>}"
root="$(cd "$(dirname "$0")/.." && pwd)"

cd "$root/api"
php artisan fleet:restore "$archive" --confirm

#!/usr/bin/env bash
# Deploy a fake release into a temporary folder, then check rollback.
set -euo pipefail

root="$(cd "$(dirname "$0")/.." && pwd)"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT

bin="$work/bin"
base="$work/fleet"
mkdir -p "$bin" "$base"/{bin,incoming,releases,backups,shared/storage/logs}

cat >"$bin/php8.4" <<'EOF'
#!/usr/bin/env bash
exit 0
EOF
cat >"$bin/pg_dump" <<'EOF'
#!/usr/bin/env bash
echo dump
EOF
cat >"$bin/curl" <<'EOF'
#!/usr/bin/env bash
if [[ "${FAIL_HEALTH:-}" == "1" ]]; then
  exit 1
fi
exit 0
EOF
cat >"$bin/sudo" <<'EOF'
#!/usr/bin/env bash
shift || true
"$@"
EOF
cat >"$bin/systemctl" <<'EOF'
#!/usr/bin/env bash
exit 0
EOF
chmod +x "$bin"/*

export PATH="$bin:$PATH"
export FLEET_ROOT="$base"
export PHP_BIN=php8.4
export HEALTH_SLEEP=0
export HEALTH_TRIES=2

make_release() {
  local version="$1"
  local stage="$work/stage-$version"
  rm -rf "$stage"
  mkdir -p "$stage/api/public" "$stage/staff/apps/admin"
  echo "<?php" >"$stage/api/artisan"
  echo "$version" >"$stage/VERSION"
  tar czf "$base/incoming/fleet-$version.tar.gz" -C "$stage" .
}

echo 'APP_KEY=base64:test' >"$base/shared/.env"

make_release v0.0.1
bash "$root/deploy/deploy.sh" v0.0.1
test "$(readlink "$base/current")" = "$base/releases/v0.0.1"
test -f "$base/backups/pre-v0.0.1.dump"

make_release v0.0.2
FAIL_HEALTH=1 bash "$root/deploy/deploy.sh" v0.0.2 && { echo "expected health failure"; exit 1; }
test "$(readlink "$base/current")" = "$base/releases/v0.0.1"

bash "$root/deploy/deploy.sh" not-a-version && { echo "expected bad version to fail"; exit 1; }

echo "deploy tests ok"

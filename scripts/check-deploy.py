#!/usr/bin/env python3
"""Fails when the deploy files are missing a required safeguard."""
import pathlib
import subprocess
import sys

root = pathlib.Path(__file__).resolve().parents[1]
bad: list[str] = []

required = [
    "deploy/deploy.sh",
    "deploy/server-setup.sh",
    "deploy/nginx.conf",
    "deploy/php-fpm-pool.conf",
    "deploy/horizon.service",
    "deploy/staff.service",
    ".github/workflows/deploy.yml",
    "scripts/package-release.sh",
    "scripts/test-deploy.sh",
    "docs/07-operations/deploy.md",
]
for name in required:
    if not (root / name).is_file():
        bad.append(f"missing {name}")

for script in ["deploy/deploy.sh", "deploy/server-setup.sh", "scripts/package-release.sh", "scripts/test-deploy.sh", "scripts/restore-backup.sh"]:
    path = root / script
    if path.is_file():
        check = subprocess.run(["bash", "-n", str(path)], capture_output=True, text=True)
        if check.returncode:
            bad.append(f"{script}: {check.stderr.strip() or 'bash -n failed'}")

workflow = (root / ".github/workflows/deploy.yml").read_text() if (root / ".github/workflows/deploy.yml").is_file() else ""
if "vars.DEPLOY_ENABLED == 'true'" not in workflow:
    bad.append("deploy.yml must deploy only when DEPLOY_ENABLED is true")
if "branches: [main]" not in workflow:
    bad.append("deploy.yml must run on a push to main")

nginx = (root / "deploy/nginx.conf").read_text() if (root / "deploy/nginx.conf").is_file() else ""
if "listen 127.0.0.1:8000;" not in nginx:
    bad.append("nginx must keep the API on 127.0.0.1:8000")
if "proxy_pass http://127.0.0.1:3000;" not in nginx:
    bad.append("nginx must proxy the staff app from localhost")
if "listen 5432" in nginx or "listen 6379" in nginx:
    bad.append("nginx must not publish PostgreSQL or Redis")

setup = (root / "deploy/server-setup.sh").read_text() if (root / "deploy/server-setup.sh").is_file() else ""
for needle in ["fleetdeploy", "REDIS_DB=7", "REDIS_CACHE_DB=8", "REDIS_PREFIX=fleet_"]:
    if needle not in setup:
        bad.append(f"server-setup.sh is missing {needle}")
if "FLUSHALL" in setup or "FLUSHALL" in ((root / "deploy/deploy.sh").read_text() if (root / "deploy/deploy.sh").is_file() else ""):
    bad.append("deploy scripts must not run FLUSHALL")

if not bad:
    test = subprocess.run(["bash", str(root / "scripts/test-deploy.sh")], cwd=root, capture_output=True, text=True)
    if test.returncode:
        bad.append(test.stdout.strip() or test.stderr.strip() or "deploy tests failed")

print("\n".join(bad) or "deploy ok")
sys.exit(bool(bad))

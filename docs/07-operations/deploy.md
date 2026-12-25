# Deployment

`main` is what runs at https://fleet.cyberlab.co.nz. The method is the same as blog-interface on the same Contabo server as hirednow.co.nz: GitHub builds a package, the server unpacks it, switches a link and reloads.

A push to `main` builds and tags a release. The server is updated only when the repository variable `DEPLOY_ENABLED` is `true`. Until the owner sets that, turns on the secrets, and merges `develop` into `main`, nothing is deployed.

## What GitHub does

`.github/workflows/deploy.yml`:

1. Runs the same checks as a pull request.
2. Builds `fleet-vX.Y.Z.tar.gz` with `scripts/package-release.sh`. The server never runs Composer or pnpm.
3. Creates a GitHub Release.
4. If `DEPLOY_ENABLED` is `true`, uploads the package and runs `/var/www/fleet/bin/deploy.sh`.

The package holds the API with production Composer packages, and the staff app standalone build.

## What the server does

`deploy/deploy.sh`:

1. Unpacks into `releases/vX.Y.Z`.
2. Points `api/.env` and `api/storage` at the shared copies.
3. Writes a database dump to `backups/pre-vX.Y.Z.dump`.
4. Runs migrations and caches config.
5. Switches the `current` link, reloads PHP-FPM, and restarts the staff app and Horizon.
6. Checks `http://127.0.0.1:8000/api/v1/health` and `http://127.0.0.1:3000/sign-in`.
7. If the health check fails, points `current` back at the previous release. Migrations are not reversed. The dump is kept.

## Kept separate on the shared server

| Item | Fleet uses |
| --- | --- |
| Linux user | `fleetdeploy`, no sudo except reloading PHP-FPM and restarting its own services |
| Folder | `/var/www/fleet` |
| PostgreSQL | Role and database `fleet` |
| Redis | Databases 7 and 8, prefix `fleet_`. Never `FLUSHALL` |
| PHP | Own PHP 8.4 pool. The default `php` is not changed |
| nginx | One new site file. Other site files are not edited |
| Staff app | Node on `127.0.0.1:3000` |
| API | nginx on `127.0.0.1:8000` only |

PostgreSQL, Redis and the API are not public. The browser talks only to the staff app at `fleet.cyberlab.co.nz`.

## Server layout

```text
/var/www/fleet/
  bin/deploy.sh
  incoming/
  releases/vX.Y.Z/
  current -> releases/vX.Y.Z
  shared/.env
  shared/storage/
  backups/
```

## Needed from the owner before the first deploy

1. DNS: `A` record for `fleet.cyberlab.co.nz` to the server.
2. Node.js 22 or newer on the server.
3. Run `deploy/server-setup.sh` on the server as root.
4. GitHub secrets `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_SSH_KEY`, `DEPLOY_KNOWN_HOSTS`.
5. A Cloudflare R2 bucket and an email sending account, filled in `/var/www/fleet/shared/.env`.
6. A separate R2 account for encrypted backups, with keys that cannot delete, and `BACKUP_ENCRYPTION_KEY` in the same `.env`.
7. Repository variable `DEPLOY_ENABLED` set to `true`.
8. Merge `develop` into `main`.

```bash
scp -r deploy root@SERVER:/root/fleet-deploy
ssh root@SERVER
CERTBOT_EMAIL=you@example.com bash /root/fleet-deploy/server-setup.sh
```

If Redis on the server has a password, set `REDIS_PASSWORD` as well.

## After a failed deploy

The previous code is live again. Read the dump name in the deploy log. Restoring the database and uploaded files is a separate, deliberate step: a system administrator runs `bash scripts/restore-backup.sh` as described in [backups.md](../05-modules/backups.md).

## Checks

```bash
python3 scripts/check-deploy.py
```
